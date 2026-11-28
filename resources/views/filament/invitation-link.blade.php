@php
    $whatsapp = $this->whatsappUrl();
    $back = \App\Filament\Resources\People\PersonResource::getUrl('index');
    $name = $this->record->name;
@endphp
<x-filament-panels::page>
    <x-filament::section>
        @if ($link)
            <div class="fi-ff-invite" style="display:grid;gap:1rem" x-data="{ copied: false, copy() { const self = this; navigator.clipboard.writeText(this.$refs.link.value).then(function () { self.copied = true; setTimeout(function () { self.copied = false }, 2500) }) } }">
                <p>{{ __('people.link.intro', ['name' => $name, 'date' => $expires]) }}</p>
                <label for="ff-link" style="font-weight:600">{{ __('people.link.label') }}</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="ff-link" x-ref="link" type="text" readonly :value="$link" x-on:focus="$el.select()"/>
                </x-filament::input.wrapper>
                <div style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:center">
                    <x-filament::button type="button" icon="heroicon-o-clipboard-document" x-on:click="copy()">
                        {{ __('people.link.copy') }}
                    </x-filament::button>
                    <x-filament::button tag="a" color="success" icon="heroicon-o-chat-bubble-left-right" :href="$whatsapp" target="_blank" rel="noopener noreferrer">
                        {{ __('people.link.whatsapp') }}
                    </x-filament::button>
                    <span role="status" x-text="copied ? @js(__('people.link.copied')) : ''"></span>
                </div>
                <p style="opacity:.8">{{ __('people.link.whatsapp_help') }}</p>
                <p style="opacity:.8">{{ __('people.link.once') }}</p>
            </div>
        @else
            <p>{{ __('people.link.gone') }}</p>
        @endif
        <p style="margin-top:1rem"><x-filament::link :href="$back">{{ __('people.link.back') }}</x-filament::link></p>
    </x-filament::section>
</x-filament-panels::page>
