<?php

use App\Models\ProgrammeCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    public string $search = '';

    #[Locked]
    public ?int $categoryId = null;

    public bool $editing = false;

    public string $name_ga = '';
    public string $slug_ga = '';
    public string $description_ga = '';

    public string $name_en = '';
    public string $slug_en = '';
    public string $description_en = '';

    public function newCategory(): void
    {
        $this->resetValidation();

        $this->reset([
            'categoryId',
            'name_ga', 'slug_ga', 'description_ga',
            'name_en', 'slug_en', 'description_en',
        ]);

        $this->editing = true;
    }

    public function editCategory(int $id): void
    {
        $this->resetValidation();

        $category = ProgrammeCategory::with('translations')
            ->findOrFail($id);

        $this->categoryId = $category->id;

        foreach (['ga', 'en'] as $locale) {
            $translation = $category->translations
                ->firstWhere('locale', $locale);

            $this->{"name_$locale"} = $translation?->name ?? '';
            $this->{"slug_$locale"} = $translation?->slug ?? '';
            $this->{"description_$locale"} = $translation?->description ?? '';
        }

        $this->editing = true;
    }

    public function saveCategory(): void
    {
        abort_unless(auth()->user()?->hasVerifiedEmail(), 403);

        foreach (['ga', 'en'] as $locale) {
            $this->{"name_$locale"} = trim($this->{"name_$locale"});

            $this->{"slug_$locale"} = Str::slug(
                $this->{"slug_$locale"} ?: $this->{"name_$locale"}
            );
        }

        $rules = [
            'name_ga' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'description_ga' => 'nullable|string|max:5000',
            'description_en' => 'nullable|string|max:5000',
        ];

        foreach (['ga', 'en'] as $locale) {
            $rules["slug_$locale"] = [
                $locale === 'ga' ? 'required' : 'required_with:name_en',
                'nullable',
                'string',
                'max:255',
                Rule::unique('programme_category_translations', 'slug')
                    ->where('locale', $locale)
                    ->ignore($this->categoryId, 'programme_category_id'),
            ];
        }

        $this->validate($rules);

        DB::transaction(function () {
            $category = $this->categoryId
                ? ProgrammeCategory::findOrFail($this->categoryId)
                : ProgrammeCategory::create();

            foreach (['ga', 'en'] as $locale) {
                if ($this->{"name_$locale"} === '') {
                    $category->translations()
                        ->where('locale', $locale)->delete();

                    continue;
                }

                $category->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name' => $this->{"name_$locale"},
                        'slug' => $this->{"slug_$locale"},
                        'description' => $this->{"description_$locale"} ?: null,
                    ]
                );
            }
        });

        $this->editing = false;

        session()->flash('category_saved', __('Category saved'));
    }

    public function deleteCategory(int $id): void
    {
        abort_unless(auth()->user()?->hasVerifiedEmail(), 403);

        ProgrammeCategory::findOrFail($id)->delete();

        $this->editing = false;

        session()->flash('category_saved', __('Category deleted'));
    }

    public function with(): array
    {
        $categories = ProgrammeCategory::query()
            ->with('translations')
            ->withCount('programmes')
            ->when(trim($this->search) !== '', function ($query) {
                $query->whereHas('translations', fn ($translation) =>
                    $translation->where(
                        'name', 'like', '%'.trim($this->search).'%'
                    )
                );
            })
            ->get()
            ->sortBy('name')
            ->values();

        return compact('categories');
    }
};
?>

<div class="flex w-full flex-col gap-6">

    <div>
        <flux:button variant="ghost" icon="arrow-left"
            :href="route('shows')" wire:navigate>
            {{ __('Back to programmes') }}
        </flux:button>
    </div>

    <div class="flex items-center justify-between">
        <flux:heading size="xl">
            {{ __('Programme categories') }}
        </flux:heading>

        <flux:button icon="plus" variant="primary"
            wire:click="newCategory">
            {{ __('Create') }}
        </flux:button>
    </div>

    <flux:separator />

    @if(session('category_saved'))
        <div class="rounded-lg bg-emerald-500/10 p-3 text-sm text-emerald-600 dark:text-emerald-400">
            {{ session('category_saved') }}
        </div>
    @endif

    <flux:input icon="magnifying-glass"
        :placeholder="__('Search')"
        wire:model.live.debounce.300ms="search" />

    <flux:card class="divide-y divide-zinc-200 dark:divide-zinc-800">

        @forelse($categories as $category)

            <div wire:key="category-{{ $category->id }}"
                class="flex items-center gap-4 py-4">

                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                    <flux:icon.tag class="size-5 text-zinc-500" />
                </div>

                <div class="min-w-0 flex-1">
                    <flux:heading>
                        {{ $category->name }}
                    </flux:heading>

                    <flux:text size="sm">
                        {{ $category->translations->firstWhere('locale', app()->getLocale() === 'ga' ? 'en' : 'ga')?->name }}
                    </flux:text>
                </div>

                <flux:badge size="sm">
                    {{ $category->programmes_count }}
                    {{ __('Programmes') }}
                </flux:badge>

                <flux:button variant="ghost" size="sm"
                    icon="pencil-square"
                    :aria-label="__('Edit')"
                    wire:click="editCategory({{ $category->id }})" />

                <flux:button variant="ghost" size="sm"
                    icon="trash"
                    :aria-label="__('Delete')"
                    wire:click="deleteCategory({{ $category->id }})"
                    wire:confirm="{{ __('Delete this category? Programmes will not be deleted.') }}" />

            </div>

        @empty

            <div class="py-12 text-center">
                <flux:icon.tag class="mx-auto mb-4 size-8 text-zinc-400" />
                <flux:heading>{{ __('No categories found') }}</flux:heading>
            </div>

        @endforelse

    </flux:card>

    <flux:modal wire:model.self="editing"
        variant="flyout" position="right"
        data-rnal-sheet class="rnal-sheet-480">

        <form wire:submit="saveCategory" class="space-y-6">

            <flux:heading size="lg">
                {{ $categoryId ? __('Edit category') : __('Create category') }}
            </flux:heading>

            <flux:separator />

            <flux:heading>Gaeilge</flux:heading>

            <flux:input
                :label="__('Name')"
                wire:model="name_ga"
                required />

            <flux:input
                :label="__('Slug')"
                wire:model="slug_ga"
                :placeholder="__('Automatically generated if empty')" />

            <flux:textarea
                :label="__('Description')"
                wire:model="description_ga"
                rows="3" />

            <flux:separator />

            <flux:heading>English</flux:heading>

            <flux:input
                :label="__('Name')"
                wire:model="name_en" />

            <flux:input
                :label="__('Slug')"
                wire:model="slug_en"
                :placeholder="__('Automatically generated if empty')" />

            <flux:textarea
                :label="__('Description')"
                wire:model="description_en"
                rows="3" />

            <div class="flex justify-end gap-2">

                <flux:button variant="ghost"
                    wire:click="$set('editing', false)">
                    {{ __('Cancel') }}
                </flux:button>

                <flux:button variant="primary" type="submit">
                    {{ __('Save') }}
                </flux:button>

            </div>

        </form>

    </flux:modal>

</div>
