<x-filament-panels::page>
    <form wire:submit="startAssessment">
        {{ $this->form }}

        <div
            style="
                margin-top:1.5rem;
                display:flex;
                justify-content:flex-end;
            "
        >
            <x-filament::button
                type="submit"
                icon="heroicon-o-arrow-right-circle"
                size="lg"
            >
                Start Assessment
            </x-filament::button>
        </div>
    </form>

    <x-filament-actions::modals />
</x-filament-panels::page>
