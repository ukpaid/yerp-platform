<x-filament-panels::page>
    @livewire('assessment-studio', [
        'reformId' => $this->record->id,
        'eventId' => request()->integer('event') ?: null,
        'contestId' => request()->integer('contest') ?: null,
        'context' => request()->string('context')->toString() ?: 'baseline',
    ])
</x-filament-panels::page>
