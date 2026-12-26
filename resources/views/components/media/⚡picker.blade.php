<?php

use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Modelable;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    #[Modelable]
    public ?string $value = null;

    #[Locked]
    public string $label = 'Select image';

    #[Locked]
    public string $directory = 'images';

    public string $search = '';
    public string $folder = '';
    public bool $isOpen = false;
    public $upload = null;

    protected function disk()
    {
        return Storage::disk(
            config('filesystems.media_disk', 'public')
        );
    }

    protected function authorizeMedia(): void
    {
        abort_unless(
            auth()->check() && auth()->user()->hasVerifiedEmail(),
            403
        );
    }

    protected function isImage(string $path): bool
    {
        return !str_starts_with($path, 'livewire-tmp/')
            && !str_starts_with(basename($path), '.')
            && in_array(
                strtolower(pathinfo($path, PATHINFO_EXTENSION)),
                ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'],
                true
            );
    }

    public function openPicker(): void
    {
        $this->authorizeMedia();
        $this->reset(['search', 'folder', 'upload']);
        $this->resetValidation();
        $this->isOpen = true;
    }

    public function closePicker(): void
    {
        $this->isOpen = false;
        $this->reset(['upload']);
    }

    public function selectImage(string $path): void
    {
        $this->authorizeMedia();

        abort_unless(
            $this->isImage($path)
                && in_array($path, $this->disk()->allFiles(), true),
            422
        );

        $this->value = $path;
        $this->closePicker();
    }

    public function removeImage(): void
    {
        $this->authorizeMedia();
        $this->value = null;
    }

    public function updatedUpload(): void
    {
        $this->authorizeMedia();
        $this->resetValidation('upload');

        if (!$this->upload) {
            return;
        }

        $this->uploadImage();
    }

    public function uploadImage(): void
    {
        $this->authorizeMedia();

        $this->validate([
            'upload' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        try {
            $disk = config('filesystems.media_disk', 'public');

            $path = $this->upload->store(
                $this->directory,
                $disk
            );

            if (!$path || !Storage::disk($disk)->exists($path)) {
                throw new \RuntimeException(
                    'Permanent media storage failed.'
                );
            }

            logger()->info('Media picker: image stored', [
                'disk' => $disk,
                'path' => $path,
            ]);

            $this->value = $path;
            $this->reset('upload');
            $this->isOpen = false;

        } catch (\Throwable $exception) {
            report($exception);

            $this->addError(
                'upload',
                __('Unable to store image. Please try again.')
            );
        }
    }

    public function with(): array
    {
        $disk = $this->disk();

        $files = $this->isOpen
            ? collect($disk->allFiles())
                ->filter(fn ($path) => $this->isImage($path))
                ->values()
            : collect();

        $folders = $files
            ->map(fn ($path) => dirname($path))
            ->unique()
            ->sort()
            ->values();

        $images = $files
            ->filter(fn ($path) =>
                (!$this->folder || dirname($path) === $this->folder)
                && (!$this->search || str_contains(
                    mb_strtolower($path),
                    mb_strtolower($this->search)
                ))
            )
            ->sort()
            ->map(fn ($path) => [
                'path' => $path,
                'name' => basename($path),
                'url' => $disk->url($path),
            ])
            ->values();

        return [
            'images' => $images,
            'folders' => $folders,
            'previewUrl' => $this->value
                ? $disk->url($this->value)
                : null,
        ];
    }
};
?>

<div class="space-y-3">

    <flux:label>{{ __($label) }}</flux:label>

    <div class="relative flex h-56 items-center
        justify-center overflow-hidden rounded-xl border
        border-zinc-200 bg-zinc-50 dark:border-zinc-700
        dark:bg-zinc-900">

        @if($upload && !$errors->has('upload'))
            <img src="{{ $upload->temporaryUrl() }}"
                alt="{{ __('Image preview') }}"
                class="size-full object-contain" />

        @elseif($previewUrl)
            <img src="{{ $previewUrl }}"
                alt="{{ __($label) }}"
                class="size-full object-contain" />
        @else
            <flux:icon.photo class="size-12 text-zinc-400" />
        @endif

    </div>

    @if($value)
        <div class="truncate text-xs text-zinc-500"
            title="{{ $value }}">
            {{ basename($value) }}
        </div>
    @endif

    <div class="flex flex-wrap gap-2">

        <flux:button icon="photo"
            wire:click="openPicker"
            class="flex-1">

            {{ $value
                ? __('Replace image')
                : __('Select from media library') }}

        </flux:button>

        @if($value)
            <flux:button variant="ghost"
                icon="trash"
                wire:click="removeImage"
                class="text-red-500" />
        @endif

    </div>

    <div class="rounded-xl border border-zinc-200
        p-4 dark:border-zinc-700">

        <div class="space-y-3">

                        <flux:heading>
                            {{ __('Upload new image') }}
                        </flux:heading>

                        <input type="file"
                            wire:model="upload"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-sm
                                file:me-3 file:rounded-lg file:border-0
                                file:bg-zinc-100 file:px-4 file:py-2
                                dark:file:bg-zinc-800 dark:file:text-white" />

                        <flux:text>JPG, PNG, WebP · 5 MB</flux:text>

                        <flux:error name="upload" />

                        <div wire:loading wire:target="upload"
                            class="text-sm text-zinc-500">
                            {{ __('Preparing image...') }}
                        </div>

                        @if($upload && !$errors->has('upload'))
                            <flux:button variant="primary"
                                icon="arrow-up-tray"
                                wire:click="uploadImage"
                                wire:loading.attr="disabled"
                                wire:target="upload,uploadImage">

                                {{ __('Upload and select') }}

                            </flux:button>
                        @endif

                    </div>

    </div>

    <flux:modal wire:model.self="isOpen"
        class="w-full max-w-4xl">

        <div class="space-y-5">

            <flux:heading size="xl">
                {{ __('Media library') }}
            </flux:heading>

            <flux:text>
                {{ __('Select an existing image or upload a new one.') }}
            </flux:text>

            <div class="flex flex-wrap gap-3">

                <div class="min-w-40 flex-1">
                    <flux:input
                        icon="magnifying-glass"
                        wire:model.live.debounce.300ms="search"
                        :placeholder="__('Search images')" />
                </div>

                <div class="w-48">
                    <flux:select wire:model.live="folder">

                        <flux:select.option value="">
                            {{ __('All folders') }}
                        </flux:select.option>

                        @foreach($folders as $item)
                            <flux:select.option value="{{ $item }}">
                                {{ $item }}
                            </flux:select.option>
                        @endforeach

                    </flux:select>
                </div>

            </div>

            <div class="grid max-h-96 grid-cols-2 gap-3
                overflow-y-auto sm:grid-cols-3 lg:grid-cols-4">

                @forelse($images as $image)

                    <button type="button"
                        wire:key="asset-{{ sha1($image['path']) }}"
                        wire:click="selectImage(@js($image['path']))"
                        class="min-w-0 overflow-hidden rounded-xl
                            border border-zinc-200 p-2 text-left
                            hover:border-rnal dark:border-zinc-700
                            dark:hover:border-rnal
                            {{ $value === $image['path']
                                ? 'ring-2 ring-rnal'
                                : '' }}">

                        <div class="aspect-square overflow-hidden
                            rounded-lg bg-zinc-100 dark:bg-zinc-800">

                            <img src="{{ $image['url'] }}"
                                alt="{{ $image['name'] }}"
                                loading="lazy"
                                class="size-full object-contain" />

                        </div>

                        <div class="mt-2 truncate text-xs"
                            title="{{ $image['name'] }}">
                            {{ $image['name'] }}
                        </div>

                    </button>

                @empty

                    <div class="col-span-full py-12 text-center">

                        <flux:icon.folder-open
                            class="mx-auto mb-3 size-8 text-zinc-400" />

                        <flux:text>
                            {{ __('No images found') }}
                        </flux:text>

                    </div>

                @endforelse

            </div>

            <flux:separator />

            <div class="flex justify-end">
                <flux:button wire:click="closePicker">
                    {{ __('Cancel') }}
                </flux:button>
            </div>

        </div>

    </flux:modal>

</div>
