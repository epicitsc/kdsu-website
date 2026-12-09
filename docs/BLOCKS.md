# Adding a new block type

Blocks are discovered automatically. A new component needs **two files** and no other wiring.

## 1. The block class – `app/Blocks/TimelineBlock.php`

```php
<?php

namespace App\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

class TimelineBlock extends Block
{
    public static int $order = 180;            // position in the "Add block" picker

    public static function name(): string  { return 'timeline'; }      // stored in the DB + view name
    public static function label(): string { return 'Timeline'; }
    public static function icon(): string  { return 'heroicon-o-clock'; }

    public static function fields(): array
    {
        return [
            static::eyebrowField(),
            static::headingField(),
            Repeater::make('items')->schema([
                TextInput::make('date')->required()->maxLength(40),
                TextInput::make('text')->required()->maxLength(200),
            ])->reorderableWithDragAndDrop()->columnSpanFull(),
        ];
    }

    // Optional: turn stored data into what the view needs.
    public static function prepare(array $data): array
    {
        $data['items'] = static::items($data['items'] ?? null);
        return $data;
    }
}
```

The common **Display options** (visible, hide on phones, anchor, background, spacing) are added automatically.

## 2. The view – `resources/views/blocks/timeline.blade.php`

```blade
<section class="sec" aria-labelledby="{{ $uid }}-h">
  <div class="w">
    <h2 id="{{ $uid }}-h" class="h-sec">{{ \App\Support\Html::heading($b['heading'] ?? '') }}</h2>
    <ol>
      @foreach ($b['items'] as $item)
        <li><strong>{{ $item['date'] }}</strong> {{ $item['text'] }}</li>
      @endforeach
    </ol>
  </div>
</section>
```

`$b` is the block data and `$uid` is a unique id prefix for ARIA labels.

## Rules
- **Always escape** with `{{ }}`. For rich text, name the field `something_html` (it is purified on save automatically) and output it with `{{ \App\Support\Html::rich($b['something_html']) }}`.
- **Links:** use `App\Filament\Forms\LinkPicker::make('link')` in the form and `LinkResolver::href($b['link'])` in the view. Never output a raw URL field.
- **Images:** use `App\Filament\Forms\ImageField::make()` (server re-encoding) and `media_url($path)` in the view.
- **No inline `style=""` or `<script>`.** The public Content-Security-Policy blocks them. Add CSS to `public/css/styles.css`.
- Add a test in `tests/Feature` for anything non-trivial.
