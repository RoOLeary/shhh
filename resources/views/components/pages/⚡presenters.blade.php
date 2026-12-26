<?php

use App\Models\Presenter;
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

    public function with(): array
    {
        return [
            'presenters' => Presenter::query()
                ->withCount('programmes')
                ->when($this->search, fn ($query) =>
                    $query->where('name', 'like', '%'.$this->search.'%')
                )
                ->when($this->status, fn ($query) =>
                    $query->where('status', $this->status)
                )
                ->orderBy('name')
                ->paginate(15),
        ];
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <flux:heading size="xl">
                {{ __('Presenters') }}
            </flux:heading>

            <flux:subheading>
                {{ __('Manage presenters, contributors and their profiles.') }}
            </flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus"
            :href="route('presenters.create')" wire:navigate>
            {{ __('Add presenter') }}
        </flux:button>

    </div>

    <flux:separator />

    <div class="grid gap-3 md:grid-cols-[1fr_200px]">

        <flux:input icon="magnifying-glass"
            wire:model.live.debounce.300ms="search"
            :placeholder="__('Search presenters')" />

        <flux:select wire:model.live="status">
            <flux:select.option value="">
                {{ __('All statuses') }}
            </flux:select.option>

            @foreach(['draft', 'published', 'archived'] as $option)
                <flux:select.option :value="$option">
                    {{ __(ucfirst($option)) }}
                </flux:select.option>
            @endforeach
        </flux:select>

    </div>

    <flux:card class="overflow-x-auto">

        <table class="w-full text-left text-sm">

            <thead class="border-b border-zinc-200
                text-zinc-500 dark:border-zinc-700">

                <tr>
                    <th class="p-3">{{ __('Presenter') }}</th>
                    <th class="p-3">{{ __('Programmes') }}</th>
                    <th class="p-3">{{ __('Status') }}</th>
                    <th class="p-3">{{ __('Featured') }}</th>
                    <th class="p-3"></th>
                </tr>

            </thead>

            <tbody class="divide-y divide-zinc-200
                dark:divide-zinc-700">

                @forelse($presenters as $presenter)

                    <tr wire:key="presenter-{{ $presenter->id }}">

                        <td class="p-3">

                            <div class="flex items-center gap-3">

                                <div class="flex size-12 shrink-0
                                    items-center justify-center
                                    overflow-hidden rounded-lg
                                    bg-zinc-100 dark:bg-zinc-800">

                                    @if($presenter->portrait_url)
                                        <img
                                            src="{{ $presenter->portrait_url }}"
                                            alt="{{ $presenter->name }}"
                                            class="size-full object-cover"
                                            loading="lazy" />
                                    @else
                                        <flux:icon.user-circle
                                            class="size-7 text-zinc-400" />
                                    @endif

                                </div>

                                <div>
                                    <a href="{{ route('presenters.edit', $presenter) }}"
                                        wire:navigate
                                        class="font-medium hover:underline">

                                        {{ $presenter->name }}

                                    </a>

                                    <div class="text-xs text-zinc-500">
                                        {{ $presenter->role }}
                                    </div>
                                </div>

                            </div>

                        </td>

                        <td class="p-3">
                            {{ $presenter->programmes_count }}
                        </td>

                        <td class="p-3">

                            <flux:badge size="sm"
                                :color="match($presenter->status) {
                                    'published' => 'green',
                                    'draft' => 'amber',
                                    default => 'zinc',
                                }">

                                {{ __(ucfirst($presenter->status)) }}

                            </flux:badge>

                        </td>

                        <td class="p-3">
                            @if($presenter->is_featured)
                                <flux:icon.star
                                    class="size-4 text-rnal" />
                            @else
                                <span class="text-zinc-400">—</span>
                            @endif
                        </td>

                        <td class="p-3 text-right">

                            <flux:button size="sm" variant="ghost"
                                icon="pencil-square"
                                :href="route('presenters.edit', $presenter)"
                                wire:navigate>

                                {{ __('Edit') }}

                            </flux:button>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5"
                            class="p-12 text-center text-zinc-500">

                            {{ __('No presenters found') }}

                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

        <div class="mt-4">
            {{ $presenters->links() }}
        </div>

    </flux:card>

</div>
