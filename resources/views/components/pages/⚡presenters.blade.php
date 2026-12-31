<?php

use App\Models\Presenter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public bool $reordering = false;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function toggleReordering(): void
    {
        Gate::authorize('reorder', Presenter::class);

        $this->reordering = ! $this->reordering;

        $this->search = '';
        $this->status = '';

        $this->resetPage();
    }

    public function reorder(int $id, int $position): void
    {
        Gate::authorize('reorder', Presenter::class);

        abort_unless($this->reordering, 403);

        DB::transaction(function () use ($id, $position) {

            // Retrieve all presenters in their current order.
            $ids = Presenter::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            // Find the presenter's current position.
            $oldPosition = array_search($id, $ids);

            abort_if($oldPosition === false, 404);

            abort_if(
                $position < 0 || $position >= count($ids),
                422
            );

            // Remove them from their current position.
            array_splice($ids, $oldPosition, 1);

            // Insert them into their new position.
            array_splice($ids, $position, 0, [$id]);

            // Persist the updated ordering.
            foreach ($ids as $index => $presenterId) {
                Presenter::whereKey($presenterId)
                    ->update(['sort_order' => $index]);
            }
        });
    }

    public function with(): array
    {
        $query = Presenter::query()
            ->withCount('programmes')
            ->orderBy('sort_order')
            ->orderBy('id');

        // Reordering mode displays the entire collection.
        if ($this->reordering) {
            return [
                'presenters' => $query->get(),
            ];
        }

        // Normal browsing mode retains filters and pagination.
        return [
            'presenters' => $query
                ->when($this->search, fn ($query) =>
                    $query->where('name', 'like', '%'.$this->search.'%')
                )
                ->when($this->status, fn ($query) =>
                    $query->where('status', $this->status)
                )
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

        <div class="flex items-center gap-2">

            @can('reorder', \App\Models\Presenter::class)
                <flux:button
                    :variant="$reordering ? 'primary' : 'filled'"
                    :icon="$reordering ? 'check' : 'bars-3'"
                    wire:click="toggleReordering">

                    {{ $reordering
                        ? __('Done reordering')
                        : __('Reorder presenters') }}

                </flux:button>
            @endcan

            <flux:button variant="primary" icon="plus"
                :href="route('presenters.create')" wire:navigate>

                {{ __('Add presenter') }}

            </flux:button>

        </div>

    </div>

    <flux:separator />

    @if($reordering)

        <div class="flex items-center gap-3 rounded-lg
            border border-zinc-200 bg-zinc-50 p-4
            dark:border-zinc-700 dark:bg-zinc-800">

            <flux:icon.bars-3 class="size-5 shrink-0" />

            <flux:text size="sm">
                {{ __('Drag presenters into your preferred order. Changes are saved automatically.') }}
            </flux:text>

        </div>

    @else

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

    @endif

    <flux:card class="overflow-x-auto">

        <table class="w-full text-left text-sm">

            <thead class="border-b border-zinc-200
                text-zinc-500 dark:border-zinc-700">

                <tr>

                    @if($reordering)
                        <th class="w-10 p-3"></th>
                    @endif

                    <th class="p-3">{{ __('Presenter') }}</th>
                    <th class="p-3">{{ __('Programmes') }}</th>
                    <th class="p-3">{{ __('Status') }}</th>
                    <th class="p-3">{{ __('Featured') }}</th>
                    <th class="p-3"></th>

                </tr>

            </thead>

            <tbody
                wire:key="presenters-list-{{ $reordering ? 'sort' : 'normal' }}"
                @if($reordering)
                    wire:sort="reorder"
                @endif
                class="divide-y divide-zinc-200
                    dark:divide-zinc-700">

                @forelse($presenters as $presenter)

                    <tr
                        wire:key="presenter-{{ $presenter->id }}"
                        @if($reordering)
                            wire:sort:item="{{ $presenter->id }}"
                        @endif
                        class="transition-colors
                            hover:bg-zinc-50 dark:hover:bg-zinc-800/50">

                        @if($reordering)

                            <td class="p-3">

                                <div
                                    wire:sort:handle
                                    class="cursor-grab select-none
                                        text-zinc-400 hover:text-zinc-700
                                        active:cursor-grabbing
                                        dark:hover:text-zinc-200">

                                    <flux:icon.bars-3 class="size-5" />

                                </div>

                            </td>

                        @endif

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

                        <td class="p-3 text-right" wire:sort:ignore>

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

                        <td colspan="{{ $reordering ? 6 : 5 }}"
                            class="p-12 text-center text-zinc-500">

                            {{ __('No presenters found') }}

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

        @unless($reordering)

            <div class="mt-4">
                {{ $presenters->links() }}
            </div>

        @endunless

    </flux:card>

</div>