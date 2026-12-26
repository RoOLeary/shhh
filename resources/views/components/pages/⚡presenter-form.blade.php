<?php

use App\Models\Presenter;
use App\Models\Programme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $presenterId = null;

    #[Locked]
    public ?string $portraitPath = null;

    public string $name = '';
    public string $slug = '';
    public string $email = '';
    public string $role = '';
    public string $shortBio = '';
    public string $bio = '';

    public $portrait = null;
    public bool $removePortrait = false;

    public array $programmeIds = [];
    public string $programmeSearch = '';

    public array $socialLinks = [
        'website' => '',
        'instagram' => '',
        'cogar' => '',
        'linkedin' => '',
        'tiktok' => '',
    ];

    public string $status = 'draft';
    public bool $isFeatured = false;
    public bool $messagesEnabled = false;

    public function mount(?Presenter $presenter = null): void
    {
        if (!$presenter?->exists) {
            return;
        }

        $this->presenterId = $presenter->id;
        $this->name = $presenter->name;
        $this->slug = $presenter->slug;
        $this->email = $presenter->email ?? '';
        $this->role = $presenter->role ?? '';
        $this->shortBio = $presenter->short_bio ?? '';
        $this->bio = $presenter->bio ?? '';
        $this->portraitPath = $presenter->portrait_path;
        $this->status = $presenter->status;
        $this->isFeatured = $presenter->is_featured;
        $this->messagesEnabled = $presenter->messages_enabled;

        $this->socialLinks = array_replace(
            $this->socialLinks,
            $presenter->social_links ?? []
        );

        $this->programmeIds = $presenter->programmes()
            ->pluck('programmes.id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function updatedName(): void
    {
        if (!$this->presenterId) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function updatedPortrait(): void
    {
        $this->validateOnly('portrait', [
            'portrait' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $this->removePortrait = false;
    }

    public function clearPortrait(): void
    {
        $this->portrait = null;
        $this->removePortrait = true;
        $this->resetValidation('portrait');
    }

    public function with(): array
    {
        return [
            'programmes' => Programme::with('translations')
                ->get()
                ->filter(fn ($programme) =>
                    !$this->programmeSearch
                    || Str::contains(
                        $programme->title,
                        $this->programmeSearch,
                        ignoreCase: true
                    )
                    || in_array(
                        (string) $programme->id,
                        $this->programmeIds
                    )
                )
                ->sortBy('title'),

            'portraitUrl' => $this->portraitPath
                ? Storage::disk(
                    config('filesystems.media_disk', 'public')
                )->url($this->portraitPath)
                : null,
        ];
    }

    public function saveDraft(): void
    {
        $this->status = 'draft';
        $this->save();
    }

    public function publish(): void
    {
        $this->status = 'published';
        $this->save();
    }

    public function save(): void
    {
        abort_unless(
            auth()->check() && auth()->user()->hasVerifiedEmail(),
            403
        );

        $this->name = trim($this->name);
        $this->slug = Str::slug($this->slug ?: $this->name);

        $this->validate([
            'name' => 'required|string|max:255',
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('presenters', 'slug')
                    ->ignore($this->presenterId),
            ],
            'email' => 'nullable|email|max:255',
            'role' => 'nullable|string|max:255',
            'shortBio' => 'nullable|string|max:2000',
            'bio' => 'nullable|string|max:50000',
            'portrait' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'programmeIds' => 'array',
            'programmeIds.*' => [
                'integer',
                'distinct',
                Rule::exists('programmes', 'id')
                    ->whereNull('deleted_at'),
            ],
            'socialLinks' => 'array:website,instagram,cogar,linkedin,tiktok',
            'socialLinks.*' => 'nullable|url:http,https|max:2048',
            'status' => 'required|in:draft,published,archived',
            'isFeatured' => 'boolean',
            'messagesEnabled' => 'boolean',
        ]);

        $presenter = $this->presenterId
            ? Presenter::findOrFail($this->presenterId)
            : new Presenter;

        $disk = config('filesystems.media_disk', 'public');
        $oldPath = $presenter->portrait_path;
        $newPath = null;

        try {
            if ($this->portrait) {
                $newPath = $this->portrait->store('presenters', $disk);

                if (!$newPath) {
                    throw new \RuntimeException('Portrait upload failed.');
                }
            }

            DB::transaction(function () use ($presenter, $newPath, $oldPath) {
                $presenter->fill([
                    'name' => $this->name,
                    'slug' => $this->slug,
                    'email' => $this->email ?: null,
                    'role' => $this->role ?: null,
                    'short_bio' => $this->shortBio ?: null,
                    'bio' => $this->bio ?: null,
                    'portrait_path' => $newPath
                        ?: ($this->removePortrait ? null : $oldPath),
                    'social_links' => array_filter($this->socialLinks),
                    'status' => $this->status,
                    'is_featured' => $this->isFeatured,
                    'messages_enabled' => $this->messagesEnabled,
                ]);

                $presenter->save();
                $presenter->programmes()->sync($this->programmeIds);
            });

        } catch (\Throwable $exception) {
            if ($newPath) {
                try {
                    Storage::disk($disk)->delete($newPath);
                } catch (\Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            report($exception);

            $this->addError(
                'save',
                __('Unable to save presenter. Please try again.')
            );

            return;
        }

        if ($oldPath && $oldPath !== $presenter->portrait_path) {
            try {
                Storage::disk($disk)->delete($oldPath);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        session()->flash('success', __('Presenter saved.'));

        $this->redirectRoute(
            'presenters.edit',
            ['presenter' => $presenter->id],
            navigate: true
        );
    }
};
?>

<div class="flex w-full flex-col gap-6"
    x-data="{ activeTab: 'general' }">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:button variant="ghost" icon="arrow-left"
                :href="route('presenters')" wire:navigate>
                {{ __('Presenters') }}
            </flux:button>

            <flux:heading size="xl" class="mt-3">
                {{ $presenterId ? __('Edit presenter') : __('New presenter') }}
            </flux:heading>
        </div>

        <div class="flex flex-wrap gap-2">

            <flux:button wire:click="saveDraft"
                wire:loading.attr="disabled">
                {{ __('Save as draft') }}
            </flux:button>

            @if($presenterId)
                <flux:button wire:click="save"
                    wire:loading.attr="disabled">
                    {{ __('Save changes') }}
                </flux:button>
            @endif

            <flux:button variant="primary"
                wire:click="publish"
                wire:loading.attr="disabled">
                {{ __('Publish') }}
            </flux:button>

        </div>
    </div>

    <div class="flex flex-wrap gap-5 border-b border-zinc-200
        dark:border-zinc-700">

        @foreach([
            'general' => 'General',
            'assignments' => 'Assignments',
            'social' => 'Social links',
            'settings' => 'Settings',
        ] as $key => $label)

            <button type="button"
                x-on:click="activeTab = '{{ $key }}'"
                x-bind:class="activeTab === '{{ $key }}'
                    ? 'border-zinc-900 text-zinc-900 dark:border-white dark:text-white'
                    : 'border-transparent text-zinc-500'"
                class="border-b-2 px-1 pb-3 text-sm font-medium">
                {{ __($label) }}
            </button>

        @endforeach
    </div>

    @if(session('success'))
        <div class="rounded-lg bg-rnal/10 p-4 text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-500/30
            bg-red-500/10 p-4 text-sm text-red-600
            dark:text-red-400">

            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach

        </div>
    @endif

    {{-- General --}}

    <div x-show="activeTab === 'general'" class="space-y-6">

        <flux:card class="space-y-5">
            <flux:heading size="lg">
                {{ __('Presenter details') }}
            </flux:heading>

            <div class="grid gap-6 md:grid-cols-[180px_1fr]">

                <div class="space-y-3">

                    <div class="relative flex aspect-square
                        items-center justify-center overflow-hidden
                        rounded-xl bg-zinc-100 dark:bg-zinc-800">

                        @if($portrait && !$errors->has('portrait'))
                            <img src="{{ $portrait->temporaryUrl() }}"
                                class="size-full object-cover"
                                alt="{{ __('Portrait preview') }}" />

                        @elseif($portraitUrl && !$removePortrait)
                            <img src="{{ $portraitUrl }}"
                                class="size-full object-cover"
                                alt="{{ $name }}" />

                        @else
                            <flux:icon.user-circle
                                class="size-16 text-zinc-400" />
                        @endif

                        <div wire:loading.flex wire:target="portrait"
                            class="absolute inset-0 hidden items-center
                                justify-center bg-black/50 text-white">

                            <flux:icon.arrow-path
                                class="size-6 animate-spin" />

                        </div>

                    </div>

                    <label class="flex cursor-pointer items-center
                        justify-center gap-2 rounded-lg border
                        border-zinc-300 px-3 py-2 text-sm
                        hover:bg-zinc-100 dark:border-zinc-700
                        dark:hover:bg-zinc-800">

                        <flux:icon.photo class="size-4" />

                        {{ __('Upload portrait') }}

                        <input type="file"
                            wire:model="portrait"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only" />

                    </label>

                    @if($portrait || ($portraitPath && !$removePortrait))
                        <flux:button variant="ghost"
                            icon="trash"
                            wire:click="clearPortrait"
                            class="w-full text-red-500">

                            {{ __('Remove portrait') }}

                        </flux:button>
                    @endif

                    <flux:text class="text-center text-xs">
                        JPG, PNG, WebP · 5 MB
                    </flux:text>

                    @error('portrait')
                        <div class="text-xs text-red-500">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="space-y-4">
                    <flux:input wire:model.live.blur="name" :label="__('Full name')" />

                    <flux:input wire:model="slug" :label="__('Slug')"
                        placeholder="ainm-an-laithreora" />

                    <flux:input wire:model="email" :label="__('Email address')"
                        type="email" />

                    <flux:text>
                        {{ __('Email address is for internal use only.') }}
                    </flux:text>
                </div>

            </div>
        </flux:card>

        <flux:card class="space-y-5">
            <flux:heading size="lg">
                {{ __('Biography') }}
            </flux:heading>

            <div class="space-y-4">

                <flux:input wire:model="role" :label="__('Role / subtitle')" />

                <flux:textarea
                    wire:model="shortBio" :label="__('Short biography')"
                    rows="3" />

                <flux:textarea
                    wire:model="bio" :label="__('Full biography')"
                    rows="8" />

            </div>

        </flux:card>
    </div>

    {{-- Assignments --}}

    <div x-show="activeTab === 'assignments'"
        x-cloak class="space-y-6">

        <flux:card class="space-y-4">
            <flux:heading size="lg">
                {{ __('Associated programmes') }}
            </flux:heading>

            <flux:input icon="magnifying-glass"
                wire:model.live.debounce.300ms="programmeSearch"
                :placeholder="__('Search programmes')" />

            <div class="max-h-80 space-y-2 overflow-y-auto">

                @forelse($programmes as $programme)

                    <label wire:key="programme-{{ $programme->id }}"
                        class="flex cursor-pointer items-center gap-3
                            rounded-lg border border-zinc-200 p-3
                            dark:border-zinc-700">

                        <input type="checkbox"
                            wire:model="programmeIds"
                            value="{{ $programme->id }}"
                            class="size-4 accent-rnal" />

                        <div class="flex-1">
                            <div class="text-sm font-medium">
                                {{ $programme->title }}
                            </div>
                        </div>

                        <flux:badge size="sm">
                            {{ __(ucfirst($programme->status)) }}
                        </flux:badge>

                    </label>

                @empty

                    <flux:text>
                        {{ __('No programmes found') }}
                    </flux:text>

                @endforelse

            </div>

            <flux:text>
                {{ count($programmeIds) }}
                {{ __('Associated programmes') }}
            </flux:text>

        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading size="lg">
                {{ __('Associated podcasts') }}
            </flux:heading>

            <flux:input icon="magnifying-glass"
                :placeholder="__('Search podcasts')" />

            <flux:text>
                {{ __('No podcasts assigned') }}
            </flux:text>

            <flux:button icon="plus" disabled>
                {{ __('Assign podcast') }}
            </flux:button>
        </flux:card>

    </div>

    {{-- Social links --}}

    <div x-show="activeTab === 'social'" x-cloak>
        <flux:card class="space-y-5">
            <flux:heading size="lg">
                {{ __('Social links') }}
            </flux:heading>

            @foreach([
                'Website',
                'Instagram',
                'Cogar',
                'LinkedIn',
                'TikTok',
            ] as $platform)

                <flux:input type="url"
                    wire:model="socialLinks.{{ strtolower($platform) }}"
                    :label="__($platform)"
                    placeholder="https://" />

            @endforeach

        </flux:card>
    </div>

    {{-- Settings --}}

    <div x-show="activeTab === 'settings'" x-cloak>
        <flux:card class="space-y-5">
            <flux:heading size="lg">
                {{ __('Publication settings') }}
            </flux:heading>

            <flux:select wire:model="status" :label="__('Status')">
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

            <flux:switch wire:model="isFeatured" :label="__('Featured presenter')" />

            <flux:switch wire:model="messagesEnabled" :label="__('Allow listener messages')" />

        </flux:card>
    </div>

</div>
