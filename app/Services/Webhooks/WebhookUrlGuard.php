<?php

namespace App\Services\Webhooks;

/**
 * Decides whether the app may send a webhook to a URL.
 */
class WebhookUrlGuard
{
    /**
     * @return string|null Why the URL is not allowed, or null when it is.
     */
    public function problemWith(string $url): ?string
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return 'Enter a full http:// or https:// URL.';
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return 'Webhook URLs cannot contain a username or password.';
        }

        if (! config('extractiq.webhooks.block_private_networks') || $this->isOwnHost($host)) {
            return null;
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : $this->resolve($host);

        if ($addresses === []) {
            return 'This host name could not be found.';
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return 'Webhooks can only be sent to public internet addresses.';
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    protected function resolve(string $host): array
    {
        $ipv4 = gethostbynamel($host) ?: [];
        $ipv6 = array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');

        return array_merge($ipv4, $ipv6);
    }

    private function isOwnHost(string $host): bool
    {
        return $host === strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
    }
}
