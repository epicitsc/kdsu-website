<?php

namespace App\Filament\Pages;

use App\Filament\Support\SettingsPage;
use App\Models\Setting;
use App\Support\SiteData;
use App\Support\Typography;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use UnitEnum;

/**
 * Site-wide fonts and text sizes. Only fixed choices are offered; the public
 * site gets a generated stylesheet (see App\Support\Typography).
 */
class TextAndFonts extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-language';

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Text & fonts';

    protected static ?string $title = 'Text & fonts';

    protected static ?string $slug = 'text-and-fonts';

    protected function settingKeys(): array
    {
        return array_keys(Typography::DEFAULTS);
    }

    protected function defaults(): array
    {
        return Typography::DEFAULTS;
    }

    public function getSubheading(): ?string
    {
        return 'Choose the fonts and text sizes for the whole website. The preview updates as you choose; click Save to publish. Phones and tablets scale automatically.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reset')
                ->label('Reset to original design')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Fonts and sizes go back to the original design (Newsreader headings and site name, Instrument Sans text, 18 px).')
                ->action(function () {
                    abort_unless(static::canAccess(), 403);
                    Setting::putMany(Typography::DEFAULTS);
                    $this->afterSave();
                    $this->mount();
                    Notification::make()->title('Original fonts and sizes restored')->success()->send();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(['default' => 1, 'lg' => 5])
            ->components([
                Grid::make(1)->columnSpan(['default' => 1, 'lg' => 2])->schema([
                    Section::make('Fonts')->schema([
                        Select::make('type_heading_font')
                            ->label('Headings font')
                            ->options(['Serif' => Typography::fontOptions('serif'), 'Sans-serif' => Typography::fontOptions('sans')])
                            ->required()
                            ->native(false)
                            ->live(),
                        Select::make('type_body_font')
                            ->label('Text font')
                            ->options(['Sans-serif' => Typography::fontOptions('sans'), 'Serif' => Typography::fontOptions('serif')])
                            ->required()
                            ->native(false)
                            ->live(),
                        ToggleButtons::make('type_heading_weight')
                            ->label('Headings weight')
                            ->options(Typography::HEADING_WEIGHTS)
                            ->required()
                            ->live(),
                    ]),
                    Section::make('Site name (logo text)')
                        ->description('"Kesang Do-ngak ShedrupLing" next to the emblem, in the header and footer. Independent of the headings.')
                        ->schema([
                            Select::make('type_brand_font')
                                ->label('Site name font')
                                ->options(['Serif' => Typography::fontOptions('serif'), 'Sans-serif' => Typography::fontOptions('sans')])
                                ->required()
                                ->native(false)
                                ->live(),
                            Select::make('type_brand_scale')
                                ->label('Site name size')
                                ->options(Typography::BRAND_SCALES)
                                ->required()
                                ->native(false)
                                ->live(),
                            ToggleButtons::make('type_brand_weight')
                                ->label('Site name weight')
                                ->options(Typography::BRAND_WEIGHTS)
                                ->inline()
                                ->required()
                                ->live(),
                        ]),
                    Section::make('Sizes')->schema([
                        Select::make('type_body_size')
                            ->label('Text size')
                            ->options(Typography::BODY_SIZES)
                            ->helperText('Size of paragraphs on a computer screen. Labels, captions and menus scale with it.')
                            ->required()
                            ->native(false)
                            ->live(),
                        Select::make('type_heading_scale')
                            ->label('Headings size')
                            ->options(Typography::HEADING_SCALES)
                            ->required()
                            ->native(false)
                            ->live(),
                        ToggleButtons::make('type_line_height')
                            ->label('Line spacing')
                            ->options(Typography::LINE_HEIGHTS)
                            ->inline()
                            ->required()
                            ->live(),
                    ]),
                ]),
                Section::make('Preview')
                    ->columnSpan(['default' => 1, 'lg' => 3])
                    ->schema([
                        View::make('filament.typography-preview')
                            ->viewData(fn (Get $get) => ['t' => self::previewValues($get)]),
                    ]),
            ]);
    }

    /** @return array<string, string> */
    private static function previewValues(Get $get): array
    {
        $font = fn (mixed $key, string $fallback) => Typography::FONTS[(string) $key][1] ?? Typography::FONTS[$fallback][1];
        $size = (int) $get('type_body_size');
        $size = array_key_exists($size, Typography::BODY_SIZES) ? $size : 18;
        $scale = (int) $get('type_heading_scale');
        $scale = array_key_exists($scale, Typography::HEADING_SCALES) ? $scale : 100;
        $weight = (string) $get('type_heading_weight');
        $line = (string) $get('type_line_height');
        $brandScale = (int) $get('type_brand_scale');
        $brandScale = array_key_exists($brandScale, Typography::BRAND_SCALES) ? $brandScale : 100;
        $brandWeight = (string) $get('type_brand_weight');

        return [
            'brand' => $font($get('type_brand_font'), 'newsreader'),
            'brandSize' => round(24 * $brandScale / 100).'px',
            'brandWeight' => array_key_exists($brandWeight, Typography::BRAND_WEIGHTS) ? $brandWeight : '400',
            'emblem' => asset('images/emblem.png'),
            'heading' => $font($get('type_heading_font'), 'newsreader'),
            'body' => $font($get('type_body_font'), 'instrument-sans'),
            'size' => $size.'px',
            'small' => round($size * 14 / 18, 1).'px',
            'h1' => round(44 * $scale / 100).'px',
            'h2' => round(30 * $scale / 100).'px',
            'weightDisplay' => array_key_exists($weight, Typography::HEADING_WEIGHTS) && $weight !== 'default' ? $weight : '300',
            'weight' => array_key_exists($weight, Typography::HEADING_WEIGHTS) && $weight !== 'default' ? $weight : '400',
            'line' => array_key_exists($line, Typography::LINE_HEIGHTS) ? $line : '1.6',
        ];
    }

    protected function afterSave(): void
    {
        Typography::publish();
        SiteData::flush();
    }
}
