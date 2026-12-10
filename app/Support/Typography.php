<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Site-wide text settings ("Text & fonts" in the admin).
 *
 * Every value comes from a fixed list below and is checked again here, so
 * nothing typed in the admin can ever reach the generated CSS. The CSS only
 * sets the custom properties used by public/css/styles.css, and is written to
 * a static file (storage/app/public/theme/) so the strict Content-Security-Policy
 * (no inline styles) still holds and no PHP runs for it.
 */
class Typography
{
    /** Self-hosted fonts (see public/css/fonts.css). key => [label, CSS stack, kind] */
    public const FONTS = [
        'newsreader' => ['Newsreader (serif – original headings)', '"Newsreader", Georgia, serif', 'serif'],
        'eb-garamond' => ['EB Garamond (classic serif)', '"EB Garamond", Georgia, serif', 'serif'],
        'cormorant' => ['Cormorant Garamond (elegant serif)', '"Cormorant Garamond", Georgia, serif', 'serif'],
        'lora' => ['Lora (friendly serif)', '"Lora", Georgia, serif', 'serif'],
        'playfair' => ['Playfair Display (high-contrast serif)', '"Playfair Display", Georgia, serif', 'serif'],
        'georgia' => ['Georgia (system serif)', 'Georgia, "Times New Roman", serif', 'serif'],
        'instrument-sans' => ['Instrument Sans (sans – original text)', '"Instrument Sans", system-ui, sans-serif', 'sans'],
        'inter' => ['Inter (clean sans)', '"Inter", system-ui, sans-serif', 'sans'],
        'source-sans' => ['Source Sans 3 (readable sans)', '"Source Sans 3", system-ui, sans-serif', 'sans'],
        'noto-sans' => ['Noto Sans (neutral sans)', '"Noto Sans", system-ui, sans-serif', 'sans'],
        'open-sans' => ['Open Sans (open, friendly sans)', '"Open Sans", system-ui, sans-serif', 'sans'],
        'system' => ['System font (device default)', 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif', 'sans'],
    ];

    /** Body text size in px at desktop (the design uses 18px). */
    public const BODY_SIZES = [15 => '15 px – compact', 16 => '16 px – small', 17 => '17 px', 18 => '18 px – original', 19 => '19 px', 20 => '20 px – large', 21 => '21 px – extra large'];

    /** Heading size as a percentage of the design. */
    public const HEADING_SCALES = [80 => '80 %', 85 => '85 %', 90 => '90 %', 95 => '95 %', 100 => '100 % – original', 110 => '110 %', 120 => '120 %', 130 => '130 %'];

    public const HEADING_WEIGHTS = [
        'default' => 'Original (light large headings)',
        '300' => 'Light',
        '400' => 'Regular',
        '500' => 'Medium',
        '600' => 'Semi-bold',
    ];

    public const LINE_HEIGHTS = ['1.45' => 'Compact', '1.6' => 'Normal – original', '1.75' => 'Relaxed', '1.9' => 'Spacious'];

    /** Site name (logo text) size as a percentage of the design (24 px on desktop). */
    public const BRAND_SCALES = [80 => '80 %', 90 => '90 %', 100 => '100 % – original', 110 => '110 %', 120 => '120 %', 130 => '130 %'];

    public const BRAND_WEIGHTS = ['400' => 'Regular – original', '500' => 'Medium', '600' => 'Semi-bold', '700' => 'Bold'];

    public const DEFAULTS = [
        'type_heading_font' => 'newsreader',
        'type_body_font' => 'instrument-sans',
        'type_body_size' => 18,
        'type_heading_scale' => 100,
        'type_heading_weight' => 'default',
        'type_line_height' => '1.6',
        'type_brand_font' => 'newsreader',
        'type_brand_scale' => 100,
        'type_brand_weight' => '400',
    ];

    /** @return array<string, string> */
    public static function fontOptions(?string $kind = null): array
    {
        $options = [];
        foreach (self::FONTS as $key => [$label, , $fontKind]) {
            if ($kind === null || $kind === $fontKind) {
                $options[$key] = $label;
            }
        }

        return $options;
    }

    /**
     * Current settings, each validated against its fixed list.
     *
     * @return array{type_heading_font: string, type_body_font: string, type_body_size: int, type_heading_scale: int, type_heading_weight: string, type_line_height: string, type_brand_font: string, type_brand_scale: int, type_brand_weight: string}
     */
    public static function current(): array
    {
        $font = fn (string $key) => array_key_exists((string) Setting::get($key), self::FONTS) ? (string) Setting::get($key) : self::DEFAULTS[$key];
        $size = (int) Setting::get('type_body_size', self::DEFAULTS['type_body_size']);
        $scale = (int) Setting::get('type_heading_scale', self::DEFAULTS['type_heading_scale']);
        $weight = (string) Setting::get('type_heading_weight', self::DEFAULTS['type_heading_weight']);
        $line = (string) Setting::get('type_line_height', self::DEFAULTS['type_line_height']);
        $brandScale = (int) Setting::get('type_brand_scale', self::DEFAULTS['type_brand_scale']);
        $brandWeight = (string) Setting::get('type_brand_weight', self::DEFAULTS['type_brand_weight']);

        return [
            'type_heading_font' => $font('type_heading_font'),
            'type_body_font' => $font('type_body_font'),
            'type_body_size' => array_key_exists($size, self::BODY_SIZES) ? $size : self::DEFAULTS['type_body_size'],
            'type_heading_scale' => array_key_exists($scale, self::HEADING_SCALES) ? $scale : self::DEFAULTS['type_heading_scale'],
            'type_heading_weight' => array_key_exists($weight, self::HEADING_WEIGHTS) ? $weight : self::DEFAULTS['type_heading_weight'],
            'type_line_height' => array_key_exists($line, self::LINE_HEIGHTS) ? $line : self::DEFAULTS['type_line_height'],
            'type_brand_font' => $font('type_brand_font'),
            'type_brand_scale' => array_key_exists($brandScale, self::BRAND_SCALES) ? $brandScale : self::DEFAULTS['type_brand_scale'],
            'type_brand_weight' => array_key_exists($brandWeight, self::BRAND_WEIGHTS) ? $brandWeight : self::DEFAULTS['type_brand_weight'],
        ];
    }

    public static function isDefault(): bool
    {
        return self::current() == self::DEFAULTS;
    }

    /** CSS overriding the design's custom properties (empty when everything is default). */
    public static function css(): string
    {
        $t = self::current();
        if ($t == self::DEFAULTS) {
            return '';
        }

        $vars = [
            '--font-heading' => self::FONTS[$t['type_heading_font']][1],
            '--font-body' => self::FONTS[$t['type_body_font']][1],
            '--ts' => self::number($t['type_body_size'] / 18),
            '--hs' => self::number($t['type_heading_scale'] / 100),
            '--lh' => $t['type_line_height'],
            // Site name (logo text) is independent of the headings.
            '--font-brand' => self::FONTS[$t['type_brand_font']][1],
            '--brs' => self::number($t['type_brand_scale'] / 100),
            '--fw-brand' => $t['type_brand_weight'],
        ];
        if ($t['type_heading_weight'] !== 'default') {
            $vars['--fw-heading'] = $t['type_heading_weight'];
            $vars['--fw-display'] = $t['type_heading_weight'];
        }

        $body = '';
        foreach ($vars as $name => $value) {
            $body .= "  {$name}: {$value};\n";
        }

        return "/* Generated from Admin → Text & fonts. Do not edit. */\n.lc {\n{$body}}\n";
    }

    /** Public URL of the generated stylesheet, or null when the design defaults apply. */
    public static function stylesheetUrl(): ?string
    {
        $css = self::css();
        if ($css === '') {
            return null;
        }

        $path = 'theme/typography-'.substr(hash('sha256', $css), 0, 16).'.css';
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            self::publish();
        }

        return $disk->url($path);
    }

    /** Write the current stylesheet and remove old versions. */
    public static function publish(): void
    {
        $disk = Storage::disk('public');
        $css = self::css();
        $keep = $css === '' ? null : 'theme/typography-'.substr(hash('sha256', $css), 0, 16).'.css';

        foreach ($disk->files('theme') as $file) {
            if (str_starts_with(basename($file), 'typography-') && $file !== $keep) {
                $disk->delete($file);
            }
        }

        if ($keep !== null) {
            $disk->put($keep, $css);
        }
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
    }
}
