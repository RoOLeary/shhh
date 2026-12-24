<?php

use App\Models\Programme;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function deleteProgramme(int $id): void
    {
        Programme::findOrFail($id)->delete();
        $this->resetPage();
    }

    public function with(): array
    {
        return [
            'programmes' => Programme::query()
                ->with('translations')
                ->withCount('scheduleSlots')
                ->when($this->search, fn ($query) =>
                    $query->whereHas('translations', fn ($q) =>
                        $q->where('title', 'like', '%' . $this->search . '%')
                    )
                )
                ->when($this->status, fn ($query) =>
                    $query->where('status', $this->status)
                )
                ->latest()
                ->paginate(15),
        ];
    }
};
?>

<div class="flex w-full flex-col gap-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Shows') }}</flux:heading>
            <flux:text>{{ __('Manage programmes and broadcast schedules.') }}</flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button icon="tag"
                :href="route('programme-categories')" wire:navigate>
                {{ __('Categories') }}
            </flux:button>

            <flux:button icon="calendar-days"
                :href="route('schedule')" wire:navigate>
                {{ __('Schedule') }}
            </flux:button>

            <flux:button variant="primary" icon="plus"
                :href="route('shows.create')" wire:navigate>
                {{ __('New programme') }}
            </flux:button>
        </div>
    </div>

    <flux:separator />

    <div class="flex flex-wrap gap-3">
        <div class="w-full sm:max-w-sm">
            <flux:input icon="magnifying-glass"
                :placeholder="__('Search programmes')"
                wire:model.live.debounce.300ms="search" />
        </div>

        <div class="w-44">
            <flux:select wire:model.live="status">
                <flux:select.option value="">{{ __('All statuses') }}</flux:select.option>
                <flux:select.option value="draft">{{ __('Draft') }}</flux:select.option>
                <flux:select.option value="published">{{ __('Published') }}</flux:select.option>
                <flux:select.option value="archived">{{ __('Archived') }}</flux:select.option>
            </flux:select>
        </div>
    </div>

    <flux:card class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 dark:border-zinc-700">
                <tr>
                    <th class="p-3">{{ __('Programme') }}</th>
                    <th class="p-3">{{ __('Status') }}</th>
                    <th class="p-3">{{ __('Broadcast slots') }}</th>
                    <th class="p-3">{{ __('Updated') }}</th>
                    <th class="p-3"></th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($programmes as $programme)
                    <tr wire:key="programme-{{ $programme->id }}">
                        <td class="p-3">
                            <div class="flex items-center gap-3">
                                <div class="flex size-12 shrink-0 items-center
                                    justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                    <flux:icon.musical-note class="size-5 text-zinc-400" />
                                </div>

                                <div>
                                    <a class="font-medium hover:underline"
                                        href="{{ route('shows.edit', $programme) }}"
                                        wire:navigate>
                                        {{ $programme->title }}
                                    </a>

                                    <flux:text size="sm">
                                        {{ $programme->translation()?->slug }}
                                    </flux:text>
                                </div>
                            </div>
                        </td>

                        <td class="p-3">
                            <flux:badge
                                :color="$programme->status === 'published' ? 'green' : 'zinc'">
                                {{ __(ucfirst($programme->status)) }}
                            </flux:badge>
                        </td>

                        <td class="p-3">{{ $programme->schedule_slots_count }}</td>
                        <td class="p-3">{{ $programme->updated_at->format('d/m/Y') }}</td>

                        <td class="p-3">
                            <div class="flex justify-end gap-1">
                                <flux:button variant="ghost" size="sm"
                                    icon="pencil-square"
                                    :href="route('shows.edit', $programme)"
                                    wire:navigate />

                                <flux:button variant="ghost" size="sm"
                                    icon="trash"
                                    wire:click="deleteProgramme({{ $programme->id }})"
                                    wire:confirm="{{ __('Delete this programme?') }}" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-12 text-center text-zinc-500">
                            {{ __('No programmes found') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </flux:card>

    {{ $programmes->links() }}

</div>
