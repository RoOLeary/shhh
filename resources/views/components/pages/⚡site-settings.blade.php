<?php

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public string $tab = 'hero';

    public array $hero = [];

    public array $promotion = [];

    public array $news = [];

    public function mount(): void
    {
        Gate::authorize('manage-settings');

        $settings = SiteSetting::homepage();

        $this->hero = $settings['hero'];
        $this->promotion = $settings['promotion'];
        $this->news = $settings['news'];
    }

    public function hydrate(): void
    {
        Gate::authorize('manage-settings');
    }

    public function selectTab(string $tab): void
    {
        if (in_array($tab, ['hero', 'promotion', 'news'], true)) {
            $this->tab = $tab;
        }
    }

    public function addSlide(): void
    {
        if (count($this->hero['slides']) >= 12) {
            $this->addError('hero.slides', __('You can add up to 12 images.'));

            return;
        }

        $this->hero['slides'][] = [
            'id' => (string) Str::uuid(),
            'enabled' => true,
            'image' => '',
            'alt' => ['ga' => '', 'en' => ''],
        ];
    }

    public function removeSlide(string $id): void
    {
        $this->hero['slides'] = array_values(array_filter(
            $this->hero['slides'],
            fn (array $slide) => $slide['id'] !== $id,
        ));

        $this->resetValidation('hero.slides');
    }

    public function moveSlide(string $id, int $direction): void
    {
        if (! in_array($direction, [-1, 1], true)) {
            return;
        }

        $index = array_search($id, array_column($this->hero['slides'], 'id'), true);

        if ($index === false || ! isset($this->hero['slides'][$index + $direction])) {
            return;
        }

        $next = $index + $direction;

        [$this->hero['slides'][$index], $this->hero['slides'][$next]] = [
            $this->hero['slides'][$next],
            $this->hero['slides'][$index],
        ];
    }

    public function save(): void
    {
        Gate::authorize('manage-settings');

        // Support uploaded media URLs or paths to existing frontend assets.
        // Never allow javascript:, data:, protocol-relative URLs, or control characters.
        $publicUrl = function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || str_contains($value, '\\') || preg_match('/[\x00-\x20\x7f]/', $value)) {
                $fail(__('Enter a valid public web URL or a path beginning with /.'));

                return;
            }

            $relative = str_starts_with($value, '/') && ! str_starts_with($value, '//');
            $absolute = filter_var($value, FILTER_VALIDATE_URL)
                && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['https', 'http'], true)
                && ! parse_url($value, PHP_URL_USER);

            if (! $relative && ! $absolute) {
                $fail(__('Enter a valid public web URL or a path beginning with /.'));
            }
        };

        // Save all tabs together. Only the known schema is persisted.
        $validated = $this->validate([
            'hero' => ['required', 'array:use_defaults,heading,subtitle,slides'],
            'hero.use_defaults' => ['required', 'boolean'],
            'hero.heading' => ['required', 'array:ga,en'],
            'hero.heading.ga' => ['required', 'string', 'max:120'],
            'hero.heading.en' => ['required', 'string', 'max:120'],
            'hero.subtitle' => ['required', 'array:ga,en'],
            'hero.subtitle.ga' => ['required', 'string', 'max:255'],
            'hero.subtitle.en' => ['required', 'string', 'max:255'],
            'hero.slides' => ['present', 'array', 'max:12'],
            'hero.slides.*' => ['array:id,enabled,image,alt'],
            'hero.slides.*.id' => ['required', 'uuid', 'distinct'],
            'hero.slides.*.enabled' => ['required', 'boolean'],
            'hero.slides.*.image' => ['required', 'string', 'max:2048', $publicUrl],
            'hero.slides.*.alt' => ['required', 'array:ga,en'],
            'hero.slides.*.alt.ga' => ['nullable', 'string', 'max:255'],
            'hero.slides.*.alt.en' => ['nullable', 'string', 'max:255'],
            'promotion' => ['required', 'array:enabled,type,heading,description,image,image_alt,app_store_url,play_store_url,cta_label,cta_url'],
            'promotion.enabled' => ['required', 'boolean'],
            'promotion.type' => ['required', Rule::in(['app', 'custom'])],
            'promotion.heading' => ['required', 'array:ga,en'],
            'promotion.heading.ga' => ['required_if:promotion.enabled,true', 'nullable', 'string', 'max:180'],
            'promotion.heading.en' => ['required_if:promotion.enabled,true', 'nullable', 'string', 'max:180'],
            'promotion.description' => ['required', 'array:ga,en'],
            'promotion.description.ga' => ['nullable', 'string', 'max:2000'],
            'promotion.description.en' => ['nullable', 'string', 'max:2000'],
            'promotion.image' => ['nullable', 'string', 'max:2048', $publicUrl],
            'promotion.image_alt' => ['required', 'array:ga,en'],
            'promotion.image_alt.ga' => ['nullable', 'string', 'max:255'],
            'promotion.image_alt.en' => ['nullable', 'string', 'max:255'],
            'promotion.app_store_url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'promotion.play_store_url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'promotion.cta_url' => ['nullable', 'string', 'max:2048', $publicUrl],
            'promotion.cta_label' => ['required', 'array:ga,en'],
            'promotion.cta_label.ga' => ['required_with:promotion.cta_url', 'nullable', 'string', 'max:80'],
            'promotion.cta_label.en' => ['required_with:promotion.cta_url', 'nullable', 'string', 'max:80'],
            'news' => ['required', 'array:enabled,limit'],
            'news.enabled' => ['required', 'boolean'],
            'news.limit' => ['required', 'integer', Rule::in([3, 4, 6, 8, 9, 12])],
        ]);

        if (! $validated['hero']['use_defaults'] && ! collect($validated['hero']['slides'])->contains(fn ($slide) => (bool) $slide['enabled'])) {
            $this->addError('hero.slides', __('Enable at least one carousel image or use the existing website images.'));
            $this->tab = 'hero';

            return;
        }

        $validated['news']['limit'] = (int) $validated['news']['limit'];

        SiteSetting::updateOrCreate(['key' => 'homepage'], ['value' => $validated]);

        session()->flash('site-settings-saved', __('Website settings saved.'));
    }
};
?>

<form wire:submit="save" class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Website settings') }}</flux:heading>
            <flux:subheading>{{ __('Manage the public website’s homepage content.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" type="submit" icon="check" wire:loading.attr="disabled" wire:target="save">
            {{ __('Save changes') }}
        </flux:button>
    </div>

    @if (session()->has('site-settings-saved'))
        <p role="status" class="rounded-lg border border-green-500/30 bg-green-500/10 p-3 text-sm text-green-700 dark:text-green-300">
            {{ session('site-settings-saved') }}
        </p>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-red-500/30 bg-red-500/10 p-3 text-sm text-red-700 dark:text-red-300">
            <p class="font-medium">{{ __('Please check the following fields before saving:') }}</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-wrap gap-2 border-b border-zinc-200 pb-2 dark:border-zinc-700" aria-label="{{ __('Website settings sections') }}">
        @foreach (['hero' => __('Hero carousel'), 'promotion' => __('Promotion'), 'news' => __('News')] as $value => $label)
            <button type="button" wire:click="selectTab('{{ $value }}')" aria-pressed="{{ $tab === $value ? 'true' : 'false' }}"
                @class([
                    'rounded-lg px-4 py-2.5 text-sm font-medium transition-colors',
                    'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' => $tab === $value,
                    'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' => $tab !== $value,
                ])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($tab === 'hero')
        <flux:card class="space-y-5">
            <flux:heading size="lg">{{ __('Hero text') }}</flux:heading>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input wire:model="hero.heading.ga" :label="__('Heading — Gaeilge')" />
                <flux:input wire:model="hero.heading.en" :label="__('Heading — English')" />
                <flux:input wire:model="hero.subtitle.ga" :label="__('Subtitle — Gaeilge')" />
                <flux:input wire:model="hero.subtitle.en" :label="__('Subtitle — English')" />
            </div>
        </flux:card>

        <flux:card class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <flux:heading size="lg">{{ __('Carousel images') }}</flux:heading>
                    <flux:text size="sm">{{ __('Use the arrow controls to change the display order.') }}</flux:text>
                </div>
                <flux:button type="button" icon="plus" wire:click="addSlide" :disabled="count($hero['slides']) >= 12">
                    {{ __('Add image') }}
                </flux:button>
            </div>

            <flux:switch wire:model.live="hero.use_defaults" :label="__('Use existing website images')" :description="__('Keep the current website carousel until custom images are ready.')" />

            <div class="space-y-3">
                @forelse ($hero['slides'] as $index => $slide)
                    <div wire:key="slide-{{ $slide['id'] }}" class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <flux:heading>{{ __('Image :number', ['number' => $index + 1]) }}</flux:heading>

                            <div class="flex items-center gap-2">
                                <flux:button type="button" size="sm" variant="ghost" icon="chevron-up"
                                    wire:click="moveSlide('{{ $slide['id'] }}', -1)" :disabled="$loop->first" :aria-label="__('Move image up')" />
                                <flux:button type="button" size="sm" variant="ghost" icon="chevron-down"
                                    wire:click="moveSlide('{{ $slide['id'] }}', 1)" :disabled="$loop->last" :aria-label="__('Move image down')" />
                                <flux:button type="button" size="sm" variant="ghost" icon="trash"
                                    wire:click="removeSlide('{{ $slide['id'] }}')" :aria-label="__('Remove image')" />
                            </div>
                        </div>

                        <div class="mt-4 grid items-start gap-4 lg:grid-cols-[12rem_minmax(0,1fr)]">
                            <div class="flex aspect-video items-center justify-center overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                @if (filter_var($slide['image'], FILTER_VALIDATE_URL) && str_starts_with($slide['image'], 'https://'))
                                    <img src="{{ $slide['image'] }}" alt="" class="h-full w-full object-cover" loading="lazy" referrerpolicy="no-referrer" />
                                @else
                                    <flux:icon.photo class="size-8 text-zinc-400" />
                                @endif
                            </div>

                            <div class="grid min-w-0 gap-4 md:grid-cols-2">
                                <div class="md:col-span-2">
                                    <flux:input wire:model.blur="hero.slides.{{ $index }}.image" :label="__('Public image URL or website asset path')" :placeholder="__('https://… or /images/…')" />
                                </div>
                                <flux:input wire:model="hero.slides.{{ $index }}.alt.ga" :label="__('Alt text — Gaeilge')" />
                                <flux:input wire:model="hero.slides.{{ $index }}.alt.en" :label="__('Alt text — English')" />
                                <div class="md:col-span-2">
                                    <flux:switch wire:model="hero.slides.{{ $index }}.enabled" :label="__('Enabled')" />
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="flex min-h-36 flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-zinc-300 p-5 text-center dark:border-zinc-700">
                        <flux:icon.photo class="size-8 text-zinc-400" />
                        <flux:text>{{ __('No custom images added. The existing carousel remains in place.') }}</flux:text>
                        <flux:button type="button" size="sm" icon="plus" wire:click="addSlide">{{ __('Add image') }}</flux:button>
                    </div>
                @endforelse
            </div>

            <flux:error name="hero.slides" />
        </flux:card>
    @elseif ($tab === 'promotion')
        <flux:card class="space-y-5">
            <flux:heading size="lg">{{ __('Promotional section') }}</flux:heading>

            <flux:switch wire:model.live="promotion.enabled" :label="__('Show promotional section on the homepage')" />

            <flux:select wire:model.live="promotion.type" :label="__('Promotion type')">
                <flux:select.option value="app">{{ __('Mobile app') }}</flux:select.option>
                <flux:select.option value="custom">{{ __('Custom promotion') }}</flux:select.option>
            </flux:select>
        </flux:card>

        <flux:card class="space-y-5">
            <flux:heading size="lg">{{ __('Promotional content') }}</flux:heading>
            <div class="grid gap-4 md:grid-cols-2">
                <flux:input wire:model="promotion.heading.ga" :label="__('Heading — Gaeilge')" />
                <flux:input wire:model="promotion.heading.en" :label="__('Heading — English')" />
                <flux:textarea wire:model="promotion.description.ga" :label="__('Description — Gaeilge')" rows="3" />
                <flux:textarea wire:model="promotion.description.en" :label="__('Description — English')" rows="3" />
                <div class="md:col-span-2">
                    <flux:input wire:model.blur="promotion.image" :label="__('Public artwork URL or website asset path')" />
                </div>
                <flux:input wire:model="promotion.image_alt.ga" :label="__('Artwork alt text — Gaeilge')" />
                <flux:input wire:model="promotion.image_alt.en" :label="__('Artwork alt text — English')" />
            </div>

            @if (filter_var($promotion['image'], FILTER_VALIDATE_URL) && str_starts_with($promotion['image'], 'https://'))
                <img src="{{ $promotion['image'] }}" alt="" loading="lazy" referrerpolicy="no-referrer" class="max-h-48 max-w-full rounded-lg object-contain" />
            @endif
        </flux:card>

        <flux:card class="space-y-5">
            <flux:heading size="lg">{{ __('Links') }}</flux:heading>
            @if ($promotion['type'] === 'app')
                <flux:input wire:model="promotion.app_store_url" type="url" :label="__('App Store URL')" />
                <flux:input wire:model="promotion.play_store_url" type="url" :label="__('Google Play URL')" />
            @else
                <flux:input wire:model="promotion.cta_url" :label="__('Button destination')" />
                <div class="grid gap-4 md:grid-cols-2">
                    <flux:input wire:model="promotion.cta_label.ga" :label="__('Button label — Gaeilge')" />
                    <flux:input wire:model="promotion.cta_label.en" :label="__('Button label — English')" />
                </div>
            @endif
        </flux:card>
    @elseif ($tab === 'news')
        <flux:card class="max-w-2xl space-y-5">
            <flux:heading size="lg">{{ __('Latest news') }}</flux:heading>

            <flux:switch wire:model="news.enabled" :label="__('Show latest news on the homepage')" />

            <flux:select wire:model="news.limit" :label="__('Articles to display')">
                @foreach ([3, 4, 6, 8, 9, 12] as $limit)
                    <flux:select.option :value="$limit">{{ $limit }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:card>
    @endif
</form>
