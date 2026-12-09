<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Welcome, {{ auth()->user()->name }}</x-slot>
        <x-slot name="description">What would you like to do?</x-slot>

        <style>
            .kq-grid{display:grid;gap:.75rem;grid-template-columns:repeat(auto-fill,minmax(15rem,1fr))}
            .kq-card{display:flex;align-items:flex-start;gap:.75rem;padding:1rem;border-radius:.6rem;border:1px solid rgba(120,130,150,.25);text-decoration:none;transition:border-color .15s,background-color .15s}
            .kq-card:hover{border-color:#A57A2C;background:rgba(165,122,44,.06)}
            .kq-card svg{width:1.5rem;height:1.5rem;flex-shrink:0;color:#A57A2C}
            .kq-title{display:block;font-weight:600}
            .kq-desc{display:block;font-size:.85rem;opacity:.7;margin-top:.15rem}
        </style>

        <div class="kq-grid">
            @foreach ($this->getLinks() as $link)
                <a href="{{ $link['url'] }}" class="kq-card"
                   @if ($link['external'] ?? false) target="_blank" rel="noopener noreferrer" @endif>
                    <x-filament::icon :icon="$link['icon']" />
                    <span>
                        <span class="kq-title">{{ $link['label'] }}</span>
                        <span class="kq-desc">{{ $link['description'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
