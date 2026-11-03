# ExtractIQ

ExtractIQ turns uploaded documents (invoices, receipts, CVs, purchase orders, or any type you define) into clean structured data. An AI extracts each field with a confidence level, business rules flag numbers that don't add up, and a person reviews and approves before the data is exported or sent to another system.

It is built as a **white-label demo**: one settings page re-skins the whole app with a client's name, logo and colour, and a public demo mode keeps costs and abuse under control.

## Contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Local setup](#local-setup)
- [Environment variables](#environment-variables)
- [Switching AI providers](#switching-ai-providers)
- [Cost notes](#cost-notes)
- [Demo mode](#demo-mode)
- [Webhooks](#webhooks)
- [Deploying to a small VPS](#deploying-to-a-small-vps)
- [Testing](#testing)
- [Project structure](#project-structure)

## Features

- **Document types.** Three built-in types (Invoice, Receipt, CV / Resume) plus a form builder for your own. Fields can be text, number, date, currency, email, list or table (line items), each with a required flag and guidance for the AI.
- **Extraction pipeline.** Batch upload of PDFs and JPG/PNG images. Each file is a queued job that:
    1. identifies the document type (when "Auto-detect" is chosen);
    2. sends the file to a vision-capable model and asks for JSON matching the type's schema;
    3. checks the answer against the schema, and retries once with the errors if it doesn't match;
    4. normalises values (amounts, dates, emails);
    5. runs required-field and business-rule checks (line items = subtotal, subtotal + tax = total, quantity × unit price = amount).
- **Review screen.** Split view with the original document on the left and the fields on the right. Low-confidence and failing fields are highlighted, there's inline editing and an editable line-item table with live totals, and approve, reject and reopen actions. Keyboard shortcuts: `A` approve and open the next document, `R` reject, `J`/`K` move between fields, `N`/`P` move between documents, `?` show all shortcuts.
- **Output.**
    - Excel export (a Documents sheet plus one sheet per table) or a zip of CSV files, with protection against spreadsheet formula injection.
    - A signed webhook per document type, with a delivery log, automatic retries and a built-in test inbox.
- **Dashboard.** Documents processed, estimated time saved, field accuracy (how often reviewers had to correct the AI), the fields corrected most often, and a per-type breakdown.
- **AI layer.** A single `AiClient` interface with Anthropic, OpenAI and Fake (offline) drivers. It retries with backoff, logs every call with tokens and estimated cost, and enforces a daily spend cap.
- **White-label.** Brand name, logo, primary colour and support email. Every shade in the UI is derived from the primary colour.

## Tech stack

- Laravel 13 (PHP 8.3+, tested on 8.4), Inertia.js v3 + React 19 + TypeScript, Tailwind CSS v4
- Laravel Fortify for authentication, Wayfinder for typed routes
- MySQL 8 in production (SQLite works for local development and tests)
- Database queue driver: no Redis needed
- `dompdf/dompdf` (sample PDFs) and `openspout/openspout` (Excel export)
- Pest for tests, Larastan for static analysis, Pint for code style

## Local setup

Requirements: PHP 8.3+ with `pdo_mysql` (or `pdo_sqlite`), `gd`, `intl`, `mbstring` and `zip`; Composer; Node 22+; MySQL 8 (or SQLite).

```bash
git clone <your-repo> extractiq && cd extractiq
composer install
cp .env.example .env
php artisan key:generate

# Create the database (MySQL), or set DB_CONNECTION=sqlite to skip this
mysql -u root -p -e "CREATE DATABASE extractiq CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

php artisan migrate --seed      # creates the admin account and 12 sample documents
php artisan storage:link        # serves uploaded logos
npm install

composer run dev                # web server, queue worker, logs and Vite together
```

Open http://localhost:8000 and log in as **admin@extractiq.test / password** (change these with `ADMIN_EMAIL` and `ADMIN_PASSWORD` before seeding).

The default `AI_PROVIDER=fake` returns simulated values, so everything works without an API key. Check your configuration with:

```bash
php artisan ai:check   # one tiny request: shows the reply, the model, tokens and estimated cost
```

> **Upload size.** PHP's own limits (`upload_max_filesize`, `post_max_size`) also cap uploads, and many installs default to 2 MB. The upload page shows the effective limit. For local development: `php -d upload_max_filesize=12M -d post_max_size=14M artisan serve`.

## Environment variables

Standard Laravel variables (`APP_*`, `DB_*`, `MAIL_*`, and so on) work as usual. These are specific to ExtractIQ:

| Variable                                                     | Default                     | Purpose                                                                                                                                        |
| ------------------------------------------------------------ | --------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------- |
| `AI_PROVIDER`                                                | `fake`                      | `anthropic`, `openai` or `fake`                                                                                                                |
| `AI_MODEL`                                                   | –                           | Model ID for extraction and classification. Required unless the provider is `fake`                                                             |
| `AI_EMBEDDING_PROVIDER`                                      | `fake`                      | `openai` or `fake` (Anthropic has no embeddings endpoint). Not used by any screen yet                                                          |
| `AI_EMBEDDING_MODEL`                                         | –                           | Embedding model ID                                                                                                                             |
| `AI_MAX_RETRIES`                                             | `3`                         | Retries on 429/5xx/timeouts, with exponential backoff that honours `retry-after`                                                               |
| `AI_TIMEOUT`                                                 | `180`                       | Seconds per AI request                                                                                                                         |
| `AI_PRICE_INPUT_PER_MTOK` / `AI_PRICE_OUTPUT_PER_MTOK`       | –                           | USD per million tokens for a model missing from `config/ai.php` (for example any OpenAI model)                                                 |
| `AI_EMBEDDING_PRICE_PER_MTOK`                                | –                           | Same, for embeddings                                                                                                                           |
| `ANTHROPIC_API_KEY`                                          | –                           | Anthropic key                                                                                                                                  |
| `ANTHROPIC_EFFORT`                                           | –                           | `low` / `medium` / `high` / `xhigh` / `max`. Empty uses the model's default                                                                    |
| `ANTHROPIC_REFUSAL_FALLBACK`                                 | `true`                      | Server-side fallback when a model declines a request. Only for Claude Opus 5.5, Opus 5, Fable 5.1 and Sonnet 5.5; set `false` for other models |
| `OPENAI_API_KEY`, `OPENAI_ORGANIZATION`                      | –                           | OpenAI credentials                                                                                                                             |
| `BRAND_NAME`, `BRAND_PRIMARY_COLOR`, `BRAND_SUPPORT_EMAIL`   | ExtractIQ, `"#4f46e5"`, …   | Branding defaults until an admin saves their own. **Quote the colour**, because `#` starts a comment in `.env`                                 |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`                | –                           | The account `db:seed` creates                                                                                                                  |
| `DOCUMENTS_DISK`                                             | `local`                     | Filesystem disk for uploads (private)                                                                                                          |
| `UPLOAD_MAX_FILE_KB`, `UPLOAD_MAX_FILES`, `UPLOAD_MAX_PAGES` | 10240, 10, 30               | Upload limits                                                                                                                                  |
| `DB_QUEUE_RETRY_AFTER`                                       | `360`                       | Must stay above the extraction job timeout (300 s), or a slow job could run twice                                                              |
| `WEBHOOKS_BLOCK_PRIVATE_NETWORKS`                            | follows `DEMO_MODE`         | Refuse webhooks to private/internal addresses                                                                                                  |
| `WEBHOOKS_TIMEOUT`                                           | `10`                        | Seconds per webhook request                                                                                                                    |
| `DEMO_*`                                                     | see [Demo mode](#demo-mode) | Public demo safety rails                                                                                                                       |

## Switching AI providers

The application only talks to `App\Services\AI\AiClient`. Each provider is a driver in `app/Services/AI/Drivers`, and model names come only from `.env`.

**Anthropic (Claude)**

```dotenv
AI_PROVIDER=anthropic
AI_MODEL=claude-opus-5-5
ANTHROPIC_API_KEY=sk-ant-...
```

PDFs go to Claude as native document blocks and images as image blocks. Structured JSON is enforced with `output_config.format`.

**OpenAI**

```dotenv
AI_PROVIDER=openai
AI_MODEL=<your OpenAI model ID>
OPENAI_API_KEY=sk-...
AI_PRICE_INPUT_PER_MTOK=<input price>
AI_PRICE_OUTPUT_PER_MTOK=<output price>
```

This uses Chat Completions with `response_format: json_schema` (strict). PDFs are sent as `file` parts and images as `image_url` parts. Set the two prices so cost tracking and the spend cap work.

After changing providers, run `php artisan config:clear`, restart the queue worker, then `php artisan ai:check`.

**Adding a provider:** implement `AiDriver` (most drivers extend `HttpDriver` for retries and SSE parsing), add a case to `AiProvider`, and wire it up in `AiManager::make()`.

## Cost notes

Each AI call is logged in `ai_usage_logs` with tokens and an estimated cost. Admins can see totals per day, per feature and per model at **AI usage** (`/admin/usage`).

Rough figures for a **one-page invoice** with the built-in Invoice type:

| Step                                      | Input tokens       | Output tokens                                            |
| ----------------------------------------- | ------------------ | -------------------------------------------------------- |
| Extraction (prompt, schema, page)         | ~3,000–5,000       | ~800–3,000 (structured answer, plus any model reasoning) |
| Auto-detect (only when no type is chosen) | ~2,500–4,000       | ~50–500                                                  |
| Schema repair (rare)                      | another extraction | another extraction                                       |

At list prices that is roughly:

- **Claude Opus 5.5** ($4 / $20 per million tokens): about **$0.03–0.08 per page**.
- **Claude Haiku 5.5** ($0.10 / $0.50): about **$0.001–0.003 per page**.

These are estimates: real costs depend on page count, how dense the document is, and how much the model reasons. Upload a few of your own documents and check `/admin/usage`.

Ways to keep costs down:

- Choose the document type instead of "Auto-detect" (this skips one call per file).
- Use a smaller model for high-volume, simple documents such as receipts.
- Keep `DEMO_MODE=true` with a `DEMO_DAILY_AI_SPEND_CAP` on public demos.
- The seeded sample documents cost nothing, because they come pre-extracted.

Running costs besides AI: a 1–2 GB VPS (about $6–12/month) runs the app, MySQL and the queue worker comfortably for demo traffic.

## Demo mode

Set `DEMO_MODE=true` on a public demo. It turns on:

| Safety rail                                                                        | Variable                                     | Default           |
| ---------------------------------------------------------------------------------- | -------------------------------------------- | ----------------- |
| **"Try the demo" button**: a throwaway account with its own 12 sample documents    | `DEMO_ACCOUNTS_PER_HOUR_PER_IP`              | 5 per IP per hour |
| Daily global AI spend cap, after which AI features pause with a friendly banner    | `DEMO_DAILY_AI_SPEND_CAP`                    | $5                |
| Rate limit on uploads, re-processing and webhook tests                             | `DEMO_ACTIONS_PER_HOUR_PER_USER` / `_PER_IP` | 30 / 60 per hour  |
| General request rate limit                                                         | `DEMO_REQUESTS_PER_MINUTE_PER_IP`            | 120 per minute    |
| Maximum file size                                                                  | `DEMO_MAX_FILE_KB`                           | 5 MB              |
| Maximum documents per account                                                      | `DEMO_MAX_DOCUMENTS_PER_USER`                | 40                |
| Webhooks only to public addresses (protection against server-side request forgery) | `WEBHOOKS_BLOCK_PRIVATE_NETWORKS`            | on                |
| Nightly reset                                                                      | `DEMO_RESET_AT`                              | 03:00             |

**`php artisan demo:reset`** deletes every non-admin account and all documents, files, webhook deliveries and custom document types, then re-seeds the sample documents for admin accounts.

- AI usage logs are kept, so the spend cap can't be bypassed.
- Branding is kept, so a client re-skin survives the night. Add `--with-branding` to restore the defaults.
- Outside demo mode the command refuses to run unless you pass `--force`.
- The scheduler runs it nightly when `DEMO_MODE=true`, so the cron entry below is required.

**Sample data.** 7 invoices, 2 receipts and 3 CVs from fictional companies and people, rendered to PDF with dompdf from `resources/views/samples`. Each is placed in a state that shows off a feature:

- a supplier whose subtotal doesn't match its line items;
- a smudged invoice number (a required field that was not found);
- a handwritten PO number with low confidence;
- an approved invoice where the reviewer corrected the AI's misread VAT;
- a rejected duplicate;
- a crumpled receipt with an uncertain total.

Edit `app/Services/Demo/SampleDocuments.php` to tailor them to a prospect's industry.

**Re-skinning for a pitch.** Log in as the admin, open **Settings → Branding**, upload the prospect's logo and pick their colour. Everything, including the login screen, follows it.

## Webhooks

Turn on a webhook on any document type (**Document types → [type] → Webhook**). Each approval sends:

```http
POST https://your-system.example/hooks/extractiq
Content-Type: application/json
X-ExtractIQ-Event: document.approved
X-ExtractIQ-Delivery: 42
X-ExtractIQ-Timestamp: 1767225600
X-ExtractIQ-Signature: sha256=<hex HMAC-SHA256 of "{timestamp}.{body}" with the type's signing secret>
```

```json
{
  "event": "document.approved",
  "document": {
    "id": 17,
    "file_name": "Halvorsen-Industrial-INV-20931.pdf",
    "document_type": { "id": 1, "name": "Invoice", "slug": "invoice" },
    "approved_at": "2026-11-03T10:15:00+00:00",
    "approved_by": "Demo Admin",
    "data": { "invoice_number": "INV-20931", "total": 1515.5, "line_items": [ ... ] },
    "fields": [ { "key": "total", "label": "Total", "type": "currency", "value": 1515.5, "confidence": "high", "edited_by_reviewer": false } ],
    "unresolved_checks": []
  }
}
```

Verifying the signature, for example in PHP:

```php
$expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
$valid = hash_equals($expected, $signatureHeader) && abs(time() - (int) $timestamp) < 300;
```

How deliveries behave:

- Any 2xx response counts as delivered.
- Failures are retried after 1, 5 and 30 minutes, then marked failed. You can retry manually from **Webhooks**.
- Redirects are not followed.
- The **Test inbox** (`/webhooks/inbox`) is a built-in receiver, so you can demo the integration without a server of your own.

## Deploying to a small VPS

These steps target Ubuntu 24.04 on a 1–2 GB VPS with Nginx, PHP-FPM 8.4, MySQL 8, Supervisor and cron.

**1. Install the packages**

```bash
sudo apt update && sudo apt install -y nginx mysql-server supervisor unzip git \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-gd php8.4-intl php8.4-bcmath
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo bash - && sudo apt install -y nodejs
```

**2. Create the database**

```bash
sudo mysql -e "CREATE DATABASE extractiq CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'extractiq'@'localhost' IDENTIFIED BY 'change-me';
  GRANT ALL ON extractiq.* TO 'extractiq'@'localhost'; FLUSH PRIVILEGES;"
```

**3. Install the app**

```bash
sudo mkdir -p /var/www/extractiq && sudo chown $USER:www-data /var/www/extractiq
git clone <your-repo> /var/www/extractiq && cd /var/www/extractiq
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
# Edit .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://demo.example.com, the DB_* values,
# AI_*, ADMIN_EMAIL/ADMIN_PASSWORD, and DEMO_MODE=true for a public demo
npm ci && npm run build
php artisan migrate --force --seed
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R $USER:www-data storage bootstrap/cache && sudo chmod -R ug+rwx storage bootstrap/cache
```

**4. Raise the PHP upload limits** in `/etc/php/8.4/fpm/conf.d/99-extractiq.ini`:

```ini
upload_max_filesize = 12M
post_max_size = 14M
memory_limit = 256M
```

**5. Configure Nginx** in `/etc/nginx/sites-available/extractiq` (then symlink it into `sites-enabled`):

```nginx
server {
    listen 80;
    server_name demo.example.com;
    root /var/www/extractiq/public;
    index index.php;
    client_max_body_size 14M;

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_read_timeout 60;
    }

    location ~ /\.(?!well-known) { deny all; }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/extractiq /etc/nginx/sites-enabled/
sudo systemctl reload nginx php8.4-fpm
sudo apt install -y certbot python3-certbot-nginx && sudo certbot --nginx -d demo.example.com
```

**6. Run the queue worker under Supervisor** with `/etc/supervisor/conf.d/extractiq-worker.conf`:

```ini
[program:extractiq-worker]
command=php /var/www/extractiq/artisan queue:work --sleep=3 --tries=2 --timeout=300 --max-time=3600
user=www-data
numprocs=2
process_name=%(program_name)s_%(process_num)02d
autostart=true
autorestart=true
stopwaitsecs=320
redirect_stderr=true
stdout_logfile=/var/www/extractiq/storage/logs/worker.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
```

**7. Add the scheduler to cron** (it runs the nightly `demo:reset` and failed-job pruning):

```bash
echo "* * * * * www-data cd /var/www/extractiq && php artisan schedule:run >> /dev/null 2>&1" | sudo tee /etc/cron.d/extractiq
```

**8. Deploying updates**

```bash
cd /var/www/extractiq && git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```

**Backups.** Dump the database nightly (`mysqldump extractiq | gzip > ...`) and back up `storage/app/private/documents`, which holds the uploaded files.

## Testing

```bash
php artisan test --compact     # Pest: every AI call is faked and real HTTP is blocked
vendor/bin/phpstan analyse     # Larastan
vendor/bin/pint                # code style
npm run check                  # frontend lint and format
npm run types:check            # TypeScript
```

Tests use in-memory SQLite and `Http::preventStrayRequests()`, so they never contact an AI provider or a webhook URL.

## Project structure

```
app/
  Actions/            Business operations (UploadDocuments, ExtractDocument, ApproveDocument, SeedSampleWorkspace…)
  Console/Commands/   ai:check, demo:reset
  Enums/              Document status, field data types, business rules, AI provider/feature…
  Http/               Thin controllers, form requests, API resources
  Jobs/               ProcessDocument (extraction), DeliverWebhook
  Policies/           Per-workspace access; other users' records return 404
  Services/
    AI/               AiClient interface, gateway (logging + spend cap), drivers, pricing
    DocumentTypes/    Built-in types, JSON-schema builder, business-rule checker
    Extraction/       Prompts, classifier, extractor, schema validator, value normaliser, review queue
    Exports/          Excel/CSV writer
    Webhooks/         URL guard, signer, payload builder
    Insights/         Dashboard and AI usage statistics
    Demo/             Sample documents and PDF renderer
resources/js/
  pages/              Inertia pages (dashboard, documents, review, document types, exports, webhooks, admin)
  components/         UI kit, review editors, charts
resources/views/samples/  PDF templates for the sample documents
```
