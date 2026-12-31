<?php

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Illuminate\Support\Facades\Gate;

new class extends Component
{
    public string $search = '';
    public string $status = '';
    public string $category = '';

    public function with(): array
    {
        $posts = Post::query()
            ->with([
                'translations',
                'categories.translations',
                'tags.translations',
            ])
            ->when(trim($this->search) !== '', function ($query) {
                $query->whereHas('translations', function ($translation) {
                    $term = '%'.trim($this->search).'%';

                    $translation->where(function ($query) use ($term) {
                        $query->where('title', 'like', $term)
                            ->orWhere('excerpt', 'like', $term);
                    });
                });
            })
            ->when($this->status !== '', fn ($query) =>
                $query->where('status', $this->status)
            )
            ->when($this->category !== '', fn ($query) =>
                $query->whereHas('categories', fn ($category) =>
                    $category->whereKey($this->category)
                )
            )
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        $categories = PostCategory::with('translations')
            ->get()->sortBy('name');

        return [
            'posts' => $posts,
            'categories' => $categories,
            'totalPosts' => Post::count(),
            'publishedPosts' => Post::published()->count(),
            'draftPosts' => Post::where('status', 'draft')->count(),
        ];
    }

    public function delete(int $id): void
    {
        $post = Post::findOrFail($id);

        Gate::authorize('delete', $post);

        // dd($post);
        $post->delete();
    }
};
?>

<div class="flex w-full flex-col gap-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">
                {{ __('News & announcements') }}
            </flux:heading>

            <flux:subheading>
                {{ __('Manage news and editorial content.') }}
            </flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:button icon="folder"
                :href="route('news-categories')" wire:navigate>
                {{ __('Categories') }}
            </flux:button>

            <flux:button icon="tag"
                :href="route('news-tags')" wire:navigate>
                {{ __('Tags') }}
            </flux:button>

            <flux:button icon="plus" variant="primary"
                :href="route('news.create')" wire:navigate>
                {{ __('New article') }}
            </flux:button>
        </div>
    </div>

    <flux:separator />

    <div class="grid grid-cols-3 gap-3">
        @foreach([
            __('Articles') => $totalPosts,
            __('Published') => $publishedPosts,
            __('Drafts') => $draftPosts,
        ] as $label => $count)
            <flux:card>
                <flux:text>{{ $label }}</flux:text>
                <flux:heading size="xl" class="mt-2">
                    {{ $count }}
                </flux:heading>
            </flux:card>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center gap-3">

        <div class="min-w-48 flex-1">
            <flux:input icon="magnifying-glass"
                :placeholder="__('Search articles...')"
                wire:model.live.debounce.300ms="search" />
        </div>

        <flux:select wire:model.live="status" class="max-w-48">
            <flux:select.option value="">
                {{ __('All statuses') }}
            </flux:select.option>
            @foreach(['draft', 'published', 'scheduled'] as $value)
                <flux:select.option :value="$value">
                    {{ __(ucfirst($value)) }}
                </flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="category" class="max-w-48">
            <flux:select.option value="">
                {{ __('All categories') }}
            </flux:select.option>

            @foreach($categories as $item)
                <flux:select.option :value="$item->id">
                    {{ $item->name }}
                </flux:select.option>
            @endforeach
        </flux:select>

    </div>

    <flux:card class="divide-y divide-zinc-200 dark:divide-zinc-800">

        @forelse($posts as $post)

            @php
                $translation = $post->translation('ga');

                $imageUrl = $post->featured_image_path
                    ? Storage::disk(
                        config('filesystems.media_disk', 'public')
                    )->url($post->featured_image_path)
                    : null;
            @endphp

            <div wire:key="post-{{ $post->id }}"
                class="flex flex-wrap items-center gap-4 py-4 sm:flex-nowrap">

                <div class="flex h-20 w-28 shrink-0 items-center
                    justify-center overflow-hidden rounded-lg
                    bg-zinc-100 dark:bg-zinc-800">

                    @if($imageUrl)
                        <img src="{{ $imageUrl }}"
                            alt="{{ $translation?->image_alt ?? '' }}"
                            loading="lazy"
                            class="size-full object-cover" />
                    @else
                        <flux:icon.newspaper
                            class="size-8 text-zinc-400" />
                    @endif
                </div>

                <div class="min-w-0 flex-1 space-y-2">

                    <flux:heading>
                        {{ $translation?->title ?? $post->title }}
                    </flux:heading>

                    <div class="flex flex-wrap items-center gap-2">

                        @foreach($post->translations->sortByDesc('locale') as $item)
                            <flux:badge size="sm">
                                {{ strtoupper($item->locale) }}
                            </flux:badge>
                        @endforeach

                        @foreach($post->categories as $item)
                            <flux:badge size="sm">
                                {{ $item->name }}
                            </flux:badge>
                        @endforeach

                        @if($post->is_featured)
                            <flux:badge size="sm" color="amber">
                                {{ __('Featured') }}
                            </flux:badge>
                        @endif

                    </div>

                    <flux:text size="sm">
                        {{ $post->published_at
                            ?->timezone('Europe/Dublin')
                            ->format('d M Y, H:i') ?? '—' }}
                    </flux:text>

                </div>

                <div class="flex items-center gap-3">

                    <flux:badge size="sm"
                        :color="match($post->status) {
                            'published' => 'green',
                            'scheduled' => 'amber',
                            default => 'zinc',
                        }">
                        {{ __(ucfirst($post->status)) }}
                    </flux:badge>

                    <flux:button variant="ghost" size="sm"
                        icon="pencil-square"
                        :aria-label="__('Edit article')"
                        :href="route('news.edit', $post)"
                        wire:navigate />

                    @if ($post?->exists)
                        <flux:button
                            variant="danger"
                            :aria-label="__('Delete article')"
                            icon="trash"
                            type="button"
                            wire:click="delete({{ $post->id }})"
                            wire:confirm="An bhfuil tú cinnte gur mhaith leat an post seo a scriosadh?"
                        >
                            {{ __('Delete post') }}
                        </flux:button>
                    @endif

                </div>
            </div>

        @empty

            <div class="py-12 text-center">
                <flux:icon.newspaper
                    class="mx-auto mb-4 size-8 text-zinc-400" />

                <flux:heading>
                    {{ __('No articles found') }}
                </flux:heading>
            </div>

        @endforelse

    </flux:card>

    <flux:text size="sm">
        {{ $posts->count() }} / {{ $totalPosts }}
        {{ __('Articles') }}
    </flux:text>

</div>
