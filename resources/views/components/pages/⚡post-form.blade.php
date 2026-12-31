<?php

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Illuminate\Support\Facades\Gate;

new class extends Component
{
    #[Locked]
    public ?int $postId = null;

    public ?string $featuredImagePath = null;

    #[Locked]
    public string $authorName = '';

    public array $translations = [];

    public string $status = 'draft';
    public string $publicationDate = '';
    public string $publicationTime = '';

    public bool $isFeatured = false;
    public bool $noIndex = false;

    public string $imageCredit = '';
    public string $ogImageUrl = '';

    public array $categoryIds = [];
    public array $tagIds = [];

    private function emptyTranslation(): array
    {
        return array_fill_keys([
            'title',
            'subtitle',
            'slug',
            'excerpt',
            'content',
            'image_alt',
            'meta_title',
            'meta_description',
            'canonical_url',
            'og_title',
            'og_description',
        ], '');
    }

    public function mount(?Post $post = null): void
    {
        $this->translations = [
            'ga' => $this->emptyTranslation(),
            'en' => $this->emptyTranslation(),
        ];

        $this->authorName = auth()->user()->name;

        if (!$post?->exists) {
            return;
        }

        $post->load([
            'translations',
            'categories',
            'tags',
            'author',
        ]);

        $this->postId = $post->id;
        $this->status = $post->status;
        $this->isFeatured = $post->is_featured;
        $this->noIndex = $post->no_index;
        $this->featuredImagePath = $post->featured_image_path;
        $this->imageCredit = $post->image_credit ?? '';
        $this->ogImageUrl = $post->og_image_url ?? '';
        $this->authorName = $post->author?->name ?? '—';

        $published = $post->published_at
            ?->copy()->timezone('Europe/Dublin');

        $this->publicationDate = $published?->format('Y-m-d') ?? '';
        $this->publicationTime = $published?->format('H:i') ?? '';

        $this->categoryIds = $post->categories
            ->pluck('id')->map(fn ($id) => (string) $id)->all();

        $this->tagIds = $post->tags
            ->pluck('id')->map(fn ($id) => (string) $id)->all();

        foreach ($post->translations as $translation) {
            if (!isset($this->translations[$translation->locale])) {
                continue;
            }

            foreach ($this->emptyTranslation() as $field => $default) {
                $this->translations[$translation->locale][$field]
                    = $translation->{$field} ?? '';
            }
        }
    }

    public function updatedTranslations($value, $key): void
    {
        [$locale, $field] = explode('.', $key, 2);

        if ($field === 'title'
            && isset($this->translations[$locale])
            && blank($this->translations[$locale]['slug'])) {
            $this->translations[$locale]['slug'] = Str::slug($value);
        }
    }

    public function saveDraft(): void
    {
        $this->status = 'draft';
        $this->save();
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->hasVerifiedEmail(), 403);

        $existing = $this->postId
            ? Post::with('translations')->findOrFail($this->postId)
            : null;

        $rules = [
            'featuredImagePath' => [
                'bail',
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($existing) {
                    if ($value === $existing?->featured_image_path) {
                        return;
                    }

                    $extension = strtolower(
                        pathinfo($value, PATHINFO_EXTENSION)
                    );

                    if (
                        !in_array($extension, [
                            'jpg', 'jpeg', 'png', 'webp', 'gif', 'avif',
                        ], true)
                        || str_starts_with($value, 'livewire-tmp/')
                        || str_starts_with($value, '_thumbnails/')
                        || str_contains($value, '\\')
                        || collect(explode('/', $value))->contains(
                            fn ($part) => $part === ''
                                || str_starts_with($part, '.')
                        )
                        || !Storage::disk(
                            config('filesystems.media_disk', 'public')
                        )->exists($value)
                    ) {
                        $fail(__('Please select a valid media image.'));
                    }
                },
            ],

            'status' => ['required', Rule::in([
                'draft', 'published', 'scheduled',
            ])],
            'publicationDate' => ['nullable', 'date_format:Y-m-d'],
            'publicationTime' => ['nullable', 'date_format:H:i'],
            'isFeatured' => ['boolean'],
            'noIndex' => ['boolean'],
            'imageCredit' => ['nullable', 'string', 'max:255'],
            'ogImageUrl' => ['nullable', 'url:http,https', 'max:2048'],
            'categoryIds' => ['array'],
            'categoryIds.*' => ['integer', 'exists:post_categories,id'],
            'tagIds' => ['array'],
            'tagIds.*' => ['integer', 'exists:post_tags,id'],
        ];

        $activeLocales = [];

        foreach (['ga', 'en'] as $locale) {
            $data = $this->translations[$locale];
            $previous = $existing?->translations
                ->firstWhere('locale', $locale);

            $hasContent = collect($data)->contains(
                fn ($value) => filled($value)
            );

            if ($locale === 'en' && !$hasContent && !$previous) {
                continue;
            }

            $activeLocales[] = $locale;

            if (blank($data['slug'])) {
                $this->translations[$locale]['slug']
                    = Str::slug($data['title']);
            }

            $prefix = "translations.{$locale}";

            $uniqueSlug = Rule::unique('post_translations', 'slug')
                ->where('locale', $locale);

            if ($previous) {
                $uniqueSlug->ignore($previous->id);
            }

            $rules["{$prefix}.title"] = [
                'required', 'string', 'max:255',
            ];

            $rules["{$prefix}.slug"] = [
                'required', 'string', 'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                $uniqueSlug,
            ];

            foreach ([
                'subtitle', 'image_alt', 'meta_title', 'og_title',
            ] as $field) {
                $rules["{$prefix}.{$field}"] = [
                    'nullable', 'string', 'max:255',
                ];
            }

            foreach ([
                'excerpt', 'content',
                'meta_description', 'og_description',
            ] as $field) {
                $rules["{$prefix}.{$field}"] = [
                    'nullable', 'string',
                ];
            }

            $rules["{$prefix}.canonical_url"] = [
                'nullable', 'url:http,https', 'max:2048',
            ];
        }

        $validated = $this->validate($rules);

        $publishedAt = $existing?->published_at;

        if ($this->publicationDate !== '') {
            $time = $this->publicationTime ?: '00:00';

            $candidate = CarbonImmutable::createFromFormat(
                '!Y-m-d H:i',
                "{$this->publicationDate} {$time}",
                'Europe/Dublin'
            )->utc();

            // Preserve original seconds if the date/time was not changed.
            if (!$publishedAt
                || $publishedAt->format('Y-m-d H:i')
                    !== $candidate->format('Y-m-d H:i')) {
                $publishedAt = $candidate;
            }
        } elseif ($this->status === 'published') {
            $publishedAt ??= now();
        } elseif ($this->status === 'draft') {
            $publishedAt = null;
        }

        if ($this->status === 'scheduled'
            && (!$this->publicationDate
                || !$publishedAt
                || !$publishedAt->isFuture())) {
            throw ValidationException::withMessages([
                'publicationDate' =>
                    __('Choose a future publication date and time.'),
            ]);
        }

        if ($this->status === 'published'
            && $publishedAt?->isFuture()) {
            throw ValidationException::withMessages([
                'publicationDate' =>
                    __('Use Scheduled for future publication.'),
            ]);
        }

        DB::transaction(function () use (
            $existing, $activeLocales, $publishedAt, $validated
        ) {
            $post = $existing ?? new Post([
                'author_id' => auth()->id(),
            ]);

            $post->fill([
                'status' => $this->status,
                'published_at' => $publishedAt,
                'is_featured' => $this->isFeatured,
                'no_index' => $this->noIndex,
                'featured_image_path' => $this->featuredImagePath,
                'image_credit' => $this->imageCredit ?: null,
                'og_image_url' => $this->ogImageUrl ?: null,
            ]);

            $post->save();

            foreach ($activeLocales as $locale) {
                $data = $validated['translations'][$locale];

                $data = array_map(
                    fn ($value) => $value === '' ? null : $value,
                    $data
                );

                $post->translations()->updateOrCreate(
                    ['locale' => $locale],
                    $data
                );
            }

            $post->categories()->sync($this->categoryIds);
            $post->tags()->sync($this->tagIds);

            $this->postId = $post->id;
        });

        session()->flash('status', __('Article saved.'));

        $this->redirectRoute('news', navigate: true);
    }

    public function with(): array
    {
        return [
            'categories' => PostCategory::with('translations')
                ->get()->sortBy('name'),

            'tags' => PostTag::with('translations')
                ->get()->sortBy('name'),

        ];
    }
};
?>

@include('partials.news-editorial-form', ['isPost' => true])
