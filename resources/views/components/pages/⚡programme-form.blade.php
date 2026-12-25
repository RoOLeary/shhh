<?php

use App\Models\Programme;
use App\Models\ProgrammeCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public ?Programme $programme = null;

    public array $categoryIds = [];

    public array $content = [
        'ga' => [
            'title' => '', 'slug' => '', 'subtitle' => '',
            'excerpt' => '', 'description' => '',
        ],
        'en' => [
            'title' => '', 'slug' => '', 'subtitle' => '',
            'excerpt' => '', 'description' => '',
        ],
    ];

    public string $status = 'draft';
    public bool $is_featured = false;
    public bool $comments_enabled = false;
    public bool $messages_enabled = false;

    public ?string $playlist_url = null;
    public ?string $podcast_url = null;
    public ?string $rss_url = null;

    public function mount(?Programme $programme = null): void
    {
        if (!$programme?->exists) {
            return;
        }

        $this->programme = $programme->load('translations', 'categories');

        $this->categoryIds = $programme->categories
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        foreach ($this->content as $locale => $fields) {
            $translation = $programme->translations
                ->firstWhere('locale', $locale);

            if ($translation) {
                foreach ($fields as $field => $value) {
                    $this->content[$locale][$field] =
                        $translation->{$field} ?? '';
                }
            }
        }

        foreach ([
            'status', 'is_featured', 'comments_enabled',
            'messages_enabled', 'playlist_url',
            'podcast_url', 'rss_url',
        ] as $field) {
            $this->{$field} = $programme->{$field};
        }
    }

    public function with(): array
    {
        return [
            'categories' => ProgrammeCategory::with('translations')
                ->get()
                ->sortBy('name')
                ->values(),
        ];
    }

    public function saveDraft(): void
    {
        $this->saveProgramme('draft');
    }

    public function publish(): void
    {
        $this->saveProgramme('published');
    }

    public function save(): void
    {
        $this->saveProgramme($this->status);
    }

    protected function saveProgramme(string $status): void
    {
        $this->status = $status;

        foreach (['ga', 'en'] as $locale) {
            $this->content[$locale]['title'] =
                trim($this->content[$locale]['title']);

            $this->content[$locale]['slug'] = Str::slug(
                $this->content[$locale]['slug']
                    ?: $this->content[$locale]['title']
            );
        }

        $rules = [
            'status' => 'required|in:draft,published,archived',
            'categoryIds' => 'array',
            'categoryIds.*' => 'integer|distinct|exists:programme_categories,id',
            'is_featured' => 'boolean',
            'comments_enabled' => 'boolean',
            'messages_enabled' => 'boolean',
            'playlist_url' => 'nullable|url:http,https|max:2048',
            'podcast_url' => 'nullable|url:http,https|max:2048',
            'rss_url' => 'nullable|url:http,https|max:2048',
        ];

        foreach (['ga', 'en'] as $locale) {
            $required = $locale === 'ga'
                
                || filled($this->content[$locale]['title'])
                || filled($this->content[$locale]['slug']);

            $rules["content.$locale.title"] = [
                $required ? 'required' : 'nullable',
                'string', 'max:255',
            ];

            $unique = Rule::unique('programme_translations', 'slug')
                ->where('locale', $locale);

            if ($this->programme?->exists) {
                $unique->ignore(
                    $this->programme->id,
                    'programme_id'
                );
            }

            $rules["content.$locale.slug"] = [
                $required ? 'required' : 'nullable',
                'string', 'max:255', $unique,
            ];

            foreach (['subtitle', 'excerpt', 'description'] as $field) {
                $rules["content.$locale.$field"] = 'nullable|string';
            }
        }

        $this->validate($rules);

        DB::transaction(function () {
            $programme = $this->programme ?? new Programme;

            $programme->fill([
                'status' => $this->status,
                'is_featured' => $this->is_featured,
                'comments_enabled' => $this->comments_enabled,
                'messages_enabled' => $this->messages_enabled,
                'playlist_url' => $this->playlist_url ?: null,
                'podcast_url' => $this->podcast_url ?: null,
                'rss_url' => $this->rss_url ?: null,
            ])->save();

            foreach ($this->content as $locale => $fields) {
                if (blank($fields['title'])) {
                    $programme->translations()
                        ->where('locale', $locale)->delete();
                    continue;
                }

                $programme->translations()->updateOrCreate(
                    ['locale' => $locale],
                    $fields
                );
            }

            $programme->categories()->sync($this->categoryIds);

            $this->programme = $programme;
        });

        session()->flash('programme_saved', __('Programme saved'));

        $this->redirectRoute(
            'shows.edit',
            ['programme' => $this->programme->id],
            navigate: true
        );
    }
};
?>


<div class="flex w-full flex-col gap-6"
    x-data="{ activeTab: 'general', contentLocale: 'ga' }">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <flux:button variant="ghost" icon="arrow-left"
                :href="route('shows')" wire:navigate />

            <div>
                <flux:heading size="xl">
                    {{ $programme?->exists ? $programme->title : __('New programme') }}
                </flux:heading>
                <flux:text>{{ __('Shows') }}</flux:text>
            </div>

            <flux:badge>{{ __(ucfirst($status)) }}</flux:badge>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('shows')" wire:navigate>
                {{ __('Cancel') }}
            </flux:button>

            <flux:button wire:click="saveDraft" wire:loading.attr="disabled">
                {{ __('Save as draft') }}
            </flux:button>

            <flux:button wire:click="save" wire:loading.attr="disabled">
                {{ __('Save changes') }}
            </flux:button>

            <flux:button variant="primary"
                wire:click="publish" wire:loading.attr="disabled">
                {{ __('Publish') }}
            </flux:button>
        </div>
    </div>

    @if(session('programme_saved'))
        <div class="rounded-lg border border-green-300 bg-green-50
            p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-200">
            {{ session('programme_saved') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-300 bg-red-50
            p-4 text-sm text-red-800 dark:bg-red-950 dark:text-red-200">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="flex gap-6 overflow-x-auto border-b
        border-zinc-200 dark:border-zinc-700">

        @foreach([
            'general' => 'General',
            'schedule' => 'Schedule',
            'presenters' => 'Presenters',
            'media' => 'Media',
            'listenback' => 'Listen back',
            'settings' => 'Settings',
        ] as $key => $label)

            <button type="button"
                x-on:click="activeTab = '{{ $key }}'"
                x-bind:class="activeTab === '{{ $key }}'
                    ? 'border-zinc-900 text-zinc-900 dark:border-white dark:text-white'
                    : 'border-transparent text-zinc-500'"
                class="cursor-pointer whitespace-nowrap border-b-2
                    px-1 pb-3 text-sm font-medium">
                {{ __($label) }}
            </button>
        @endforeach
    </div>

    <div x-show="activeTab === 'general'" x-cloak class="space-y-6">
<flux:card class="space-y-6">
                <div class="flex items-center justify-between">
                    <flux:heading size="lg">
                        {{ __('Programme details') }}
                    </flux:heading>

                    <div class="flex gap-1">
                        @foreach(['ga' => 'Gaeilge', 'en' => 'English'] as $locale => $label)
                            <button type="button"
                                x-on:click="contentLocale = '{{ $locale }}'"
                                x-bind:class="contentLocale === '{{ $locale }}'
                                    ? 'bg-zinc-900 text-white dark:bg-white dark:text-black'
                                    : 'text-zinc-500'"
                                class="rounded-lg px-3 py-2 text-sm font-medium">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <flux:input label="ID" :value="$programme?->id"
                    :placeholder="__('Automatically generated')"
                    disabled />

                @foreach(['ga', 'en'] as $locale)
                    <div x-show="contentLocale === '{{ $locale }}'"
                        x-cloak class="space-y-5">

                        <flux:input :label="__('Title')" wire:model="content.{{ $locale }}.title" />
                        <flux:input :label="__('URL slug')" wire:model="content.{{ $locale }}.slug" />
                        <flux:input :label="__('Subtitle')" wire:model="content.{{ $locale }}.subtitle" />
                        <flux:textarea :label="__('Excerpt')" wire:model="content.{{ $locale }}.excerpt" rows="3" />
                        <flux:textarea :label="__('Description')" wire:model="content.{{ $locale }}.description" rows="8" />

                    </div>
                @endforeach
            </flux:card>
<flux:card class="space-y-5">
                <flux:heading size="lg">{{ __('Publication') }}</flux:heading>

                <flux:select :label="__('Status')" wire:model="status">
                    <flux:select.option value="draft">
                        {{ __('Draft') }}
                    </flux:select.option>
                    <flux:select.option value="published">
                        {{ __('Published') }}
                    </flux:select.option>
                    <flux:select.option value="archived">
                        {{ __('Archived') }}
                    </flux:select.option>
                </flux:select>

                <flux:checkbox :label="__('Featured programme')" wire:model="is_featured" />
            </flux:card>
</div>
<div x-show="activeTab === 'schedule'" x-cloak class="space-y-6">

<flux:card class="space-y-4">
    <flux:heading size="lg">{{ __('Broadcast schedule') }}</flux:heading>

    @if($programme?->exists)
        @foreach($programme->scheduleSlots()->orderBy('day_of_week')->orderBy('starts_at')->get() as $slot)
            <div class="flex items-center justify-between border-b
                border-zinc-200 pb-3 dark:border-zinc-700">
                <flux:text>
                    {{ __(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'][$slot->day_of_week - 1]) }}
                </flux:text>
                <flux:text>
                    {{ substr($slot->starts_at, 0, 5) }}
                    –
                    {{ substr($slot->ends_at, 0, 5) }}
                </flux:text>
            </div>
        @endforeach

        <flux:button icon="calendar-days"
            :href="route('schedule', ['programme' => $programme->id])"
            wire:navigate>
            {{ __('Manage broadcast slots') }}
        </flux:button>
    @else
        <flux:text>{{ __('Save the programme before scheduling broadcasts.') }}</flux:text>
    @endif
</flux:card>

</div>
<div x-show="activeTab === 'presenters'" x-cloak class="space-y-6">
<flux:card class="space-y-4">
                <flux:heading size="lg">{{ __('Presenters') }}</flux:heading>

                <flux:input icon="magnifying-glass"
                    :placeholder="__('Search presenters')" disabled />

                <flux:text>{{ __('No presenters selected') }}</flux:text>

                <flux:button icon="users" size="sm"
                    :href="route('presenters')" wire:navigate>
                    {{ __('Manage presenters') }}
                </flux:button>
            </flux:card>
</div>
<div x-show="activeTab === 'media'" x-cloak class="space-y-6">
<flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('Programme images') }}
                </flux:heading>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach(['Cover image', 'Programme artwork'] as $label)
                        <div class="space-y-3">
                            <flux:label>{{ __($label) }}</flux:label>
                            <div class="flex aspect-video items-center justify-center
                                rounded-xl border border-dashed
                                border-zinc-300 dark:border-zinc-700">
                                <flux:icon.photo class="size-10 text-zinc-400" />
                            </div>
                            <flux:button icon="photo" class="w-full" disabled>
                                {{ __('Select from media library') }}
                            </flux:button>
                        </div>
                    @endforeach
                </div>

                <flux:button icon="plus" disabled>
                    {{ __('Add image') }}
                </flux:button>
            </flux:card>
</div>
<div x-show="activeTab === 'listenback'" x-cloak class="space-y-6">
<flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('Listen back') }}
                </flux:heading>

                <flux:input type="url" :label="__('Playlist URL')" wire:model="playlist_url" />
                <flux:input type="url" :label="__('Podcast URL')" wire:model="podcast_url" />
                <flux:input type="url" :label="__('RSS feed URL')" wire:model="rss_url" />

                <flux:separator />

                <div class="flex items-center justify-between">
                    <flux:heading>{{ __('Previous episodes') }}</flux:heading>
                    <flux:button icon="plus" size="sm" disabled>
                        {{ __('Add episode') }}
                    </flux:button>
                </div>

                <flux:text>{{ __('No episodes linked yet') }}</flux:text>
            </flux:card>
</div>
<div x-show="activeTab === 'settings'" x-cloak class="space-y-6">
<flux:card class="space-y-4">
                <flux:heading size="lg">{{ __('Categories') }}</flux:heading>

                @if($categories->isNotEmpty())
                    <flux:text>
                        {{ __('Select one or more categories') }}
                    </flux:text>

                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach($categories as $category)
                            <div wire:key="programme-category-{{ $category->id }}">
                                <flux:checkbox
                                    wire:model="categoryIds"
                                    value="{{ $category->id }}"
                                    :label="$category->name" />
                            </div>
                        @endforeach
                    </div>

                    <flux:error name="categoryIds" />
                    <flux:error name="categoryIds.*" />
                @else
                    <flux:text>
                        {{ __('No categories available') }}
                    </flux:text>
                @endif

                <flux:button icon="tag" size="sm"
                    :href="route('programme-categories')" wire:navigate>
                    {{ __('Manage categories') }}
                </flux:button>
            </flux:card>
<flux:card class="space-y-4">
                <flux:heading size="lg">
                    {{ __('Related interests') }}
                </flux:heading>

                <flux:input :placeholder="__('Add interest')" disabled />
                <flux:text>{{ __('No interests selected') }}</flux:text>
            </flux:card>
<flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('Listener interaction') }}
                </flux:heading>

                <flux:switch :label="__('Enable comments')" wire:model="comments_enabled" />
                <flux:switch :label="__('Enable messages')" wire:model="messages_enabled" />
            </flux:card>
</div>
</div>
