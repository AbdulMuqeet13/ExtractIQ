<?php

namespace App\Actions\Branding;

use App\Services\BrandingSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UpdateBranding
{
    public function __construct(private BrandingSettings $branding) {}

    /**
     * @param  array{brand_name: string, primary_color: string, support_email: string}  $attributes
     */
    public function handle(array $attributes, ?UploadedFile $logo = null, bool $removeLogo = false): void
    {
        $values = $attributes;
        $previousLogoPath = $this->branding->all()['logo_path'];

        if ($logo !== null) {
            $values['logo_path'] = $logo->store('branding', 'public')
                ?: throw new RuntimeException('The logo could not be stored.');
        } elseif ($removeLogo) {
            $values['logo_path'] = null;
        }

        $this->branding->update($values);

        if (array_key_exists('logo_path', $values) && $previousLogoPath !== null) {
            Storage::disk('public')->delete($previousLogoPath);
        }
    }
}
