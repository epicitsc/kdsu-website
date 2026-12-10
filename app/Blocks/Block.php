<?php

namespace App\Blocks;

use App\Support\Html;
use App\Support\LinkResolver;
use Filament\Forms\Components\Builder\Block as BuilderBlock;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;

/**
 * Base class for every page component ("block").
 *
 * To add a NEW component type, create two files – no other wiring is needed:
 *   1. app/Blocks/MyThingBlock.php       (extends Block: name(), label(), fields())
 *   2. resources/views/blocks/my_thing.blade.php   (receives $b = the block data)
 * The registry discovers blocks automatically. See docs/BLOCKS.md.
 */
abstract class Block
{
    /** Position in the "Add block" picker. */
    public static int $order = 100;

    /** Machine name, stored in the database and used for the Blade view name. */
    abstract public static function name(): string;

    abstract public static function label(): string;

    /** @return array<Component|Field> */
    abstract public static function fields(): array;

    public static function icon(): string
    {
        return 'heroicon-o-square-3-stack-3d';
    }

    /** Default anchor ID for this block (e.g. "register" for the CTA). */
    public static function defaultAnchor(): ?string
    {
        return null;
    }

    public static function view(): string
    {
        return 'blocks.'.static::name();
    }

    /**
     * Turn stored data into what the view needs (resolve images, query news...).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepare(array $data): array
    {
        return $data;
    }

    /**
     * A repeater value as a clean list of item arrays (ignores malformed data).
     *
     * @return list<array<string, mixed>>
     */
    public static function items(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_array'));
    }

    /** @param array<string, mixed> $data */
    public static function summary(array $data): ?string
    {
        $text = $data['heading'] ?? $data['title'] ?? null;

        return is_string($text) && $text !== '' ? Str::limit(Html::plain($text), 60) : null;
    }

    public static function builderBlock(): BuilderBlock
    {
        return BuilderBlock::make(static::name())
            ->label(function (?array $state) {
                $summary = $state ? static::summary($state) : null;
                $hidden = $state && (($state['visible'] ?? true) === false) ? ' (hidden)' : '';

                return static::label().($summary ? ' — '.$summary : '').$hidden;
            })
            ->icon(static::icon())
            ->schema([
                ...static::fields(),
                static::displayOptions(),
            ])
            ->columns(['default' => 1, 'md' => 2]);
    }

    /** The common options every block gets. */
    public static function displayOptions(): Section
    {
        return Section::make('Display options')
            ->description('Show/hide, background, spacing and anchor')
            ->icon('heroicon-o-adjustments-horizontal')
            ->collapsed()
            ->compact()
            ->columnSpanFull()
            ->columns(['default' => 1, 'md' => 3])
            ->schema([
                Toggle::make('visible')
                    ->label('Visible on the site')
                    ->helperText('Switch off to hide this block without deleting it.')
                    ->default(true),
                Toggle::make('hide_on_mobile')
                    ->label('Hide on phones')
                    ->default(false),
                TextInput::make('anchor')
                    ->label('Anchor ID')
                    ->helperText('Lets menus link straight to this block, e.g. #register')
                    ->prefix('#')
                    ->default(static::defaultAnchor())
                    ->maxLength(60)
                    ->regex(LinkResolver::ANCHOR_PATTERN)
                    ->validationMessages(['regex' => 'Use lowercase letters, numbers and dashes only.']),
                Select::make('background')
                    ->options([
                        'default' => 'Default for this block',
                        'light' => 'Light',
                        'soft' => 'Soft blue',
                        'sand' => 'Sand',
                        'deep' => 'Deep navy',
                    ])
                    ->default('default')
                    ->native(false),
                Select::make('spacing')
                    ->options([
                        'normal' => 'Normal',
                        'compact' => 'Compact',
                        'spacious' => 'Spacious',
                    ])
                    ->default('normal')
                    ->native(false),
                Select::make('text_size')
                    ->label('Text size in this block')
                    ->helperText('Site-wide fonts and sizes: Administration → Text & fonts.')
                    ->options([
                        'normal' => 'Normal',
                        's' => 'Smaller',
                        'l' => 'Larger',
                        'xl' => 'Much larger',
                    ])
                    ->default('normal')
                    ->native(false),
            ]);
    }

    /** Shared field: optional small label above a heading. */
    public static function eyebrowField(): TextInput
    {
        return TextInput::make('eyebrow')
            ->label('Small label above the heading')
            ->maxLength(80);
    }

    public static function headingField(string $name = 'heading', bool $required = false): TextInput
    {
        return TextInput::make($name)
            ->label('Heading')
            ->helperText('Tip: wrap words in *asterisks* to show them in italics.')
            ->maxLength(200)
            ->required($required);
    }
}
