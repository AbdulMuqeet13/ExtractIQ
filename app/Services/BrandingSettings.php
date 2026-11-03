<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class BrandingSettings
{
    private const string CACHE_KEY = 'settings.branding';

    private const string FALLBACK_PRIMARY_COLOR = '#4f46e5';

    /**
     * @var list<string>
     */
    public const array KEYS = ['brand_name', 'primary_color', 'support_email', 'logo_path'];

    /**
     * @var array{brand_name: string, primary_color: string, support_email: string, logo_path: string|null}|null
     */
    private ?array $resolved = null;

    /**
     * Get the effective branding values, falling back to the configured defaults.
     *
     * @return array{brand_name: string, primary_color: string, support_email: string, logo_path: string|null}
     */
    public function all(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        /** @var array<string, string|null> $stored */
        $stored = Cache::rememberForever(self::CACHE_KEY, fn (): array => Setting::query()
            ->whereIn('key', self::KEYS)
            ->pluck('value', 'key')
            ->all());

        /** @var array{brand_name: string, primary_color: string, support_email: string, logo_path: string|null} $resolved */
        $resolved = array_merge(
            config('extractiq.branding'),
            array_filter($stored, fn (?string $value): bool => filled($value)),
        );

        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $resolved['primary_color'])) {
            $resolved['primary_color'] = self::FALLBACK_PRIMARY_COLOR;
        }

        return $this->resolved = $resolved;
    }

    /**
     * Persist the given branding values.
     *
     * @param  array<string, string|null>  $values
     */
    public function update(array $values): void
    {
        foreach (array_intersect_key($values, array_flip(self::KEYS)) as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->flush();
    }

    /**
     * Remove all saved branding so the configured defaults apply again.
     */
    public function reset(): void
    {
        $logoPath = $this->all()['logo_path'];

        if ($logoPath !== null) {
            Storage::disk('public')->delete($logoPath);
        }

        Setting::query()->whereIn('key', self::KEYS)->delete();

        $this->flush();
    }

    public function logoUrl(): ?string
    {
        $logoPath = $this->all()['logo_path'];

        return $logoPath === null ? null : Storage::disk('public')->url($logoPath);
    }

    /**
     * Branding values in the shape the frontend consumes.
     *
     * @return array{name: string, logoUrl: string|null, primaryColor: string, primaryForeground: string, supportEmail: string}
     */
    public function toSharedProps(): array
    {
        $branding = $this->all();

        return [
            'name' => $branding['brand_name'],
            'logoUrl' => $this->logoUrl(),
            'primaryColor' => $branding['primary_color'],
            'primaryForeground' => $this->readableForeground($branding['primary_color']),
            'supportEmail' => $branding['support_email'],
        ];
    }

    /**
     * Pick black or white text for the given background using WCAG relative luminance.
     */
    public function readableForeground(string $hexColor): string
    {
        $channels = array_map(
            function (string $channel): float {
                $value = hexdec($channel) / 255;

                return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            str_split(ltrim($hexColor, '#'), 2),
        );

        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        return $luminance > 0.4 ? '#111827' : '#ffffff';
    }

    private function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->resolved = null;
    }
}
