@props(['label' => 'Body content'])

<div
    x-data="rnalRichTextEditor(
        $wire.entangle(@js($attributes->wire('model')->value()))
    )"
    class="space-y-2"
>
    <flux:label>{{ $label }}</flux:label>

    <div class="rnal-editor overflow-hidden rounded-lg
        border border-zinc-200 dark:border-zinc-700">

        <div class="flex flex-wrap items-center gap-1 border-b
            border-zinc-200 bg-zinc-50 p-2
            dark:border-zinc-700 dark:bg-zinc-800">

            <select
                :value="headingLevel()"
                x-on:change="heading($event.target.value)"
                :disabled="sourceMode"
                aria-label="Paragraph style"
                class="mr-1 rounded-md border border-zinc-200
                    bg-white px-2 py-1.5 text-sm
                    dark:border-zinc-700 dark:bg-zinc-900"
            >
                <option value="0">Paragraph</option>

                @foreach(range(1, 6) as $level)
                    <option value="{{ $level }}">
                        Heading {{ $level }}
                    </option>
                @endforeach
            </select>

            @foreach([
                ['Bold', 'bold', 'toggleBold', 'B'],
                ['Italic', 'italic', 'toggleItalic', 'I'],
                ['Underline', 'underline', 'toggleUnderline', 'U'],
                ['Strikethrough', 'strike', 'toggleStrike', 'S'],
            ] as [$name, $mark, $command, $symbol])

                <button type="button"
                    title="{{ $name }}"
                    aria-label="{{ $name }}"
                    :aria-pressed="active('{{ $mark }}')"
                    :disabled="sourceMode"
                    x-on:mousedown.prevent
                    x-on:click="run('{{ $command }}')"
                    class="rnal-editor-button
                        @if($mark === 'bold') font-bold @endif
                        @if($mark === 'italic') italic @endif
                        @if($mark === 'underline') underline @endif
                        @if($mark === 'strike') line-through @endif"
                    :class="{ 'is-active': active('{{ $mark }}') }"
                >
                    {{ $symbol }}
                </button>

            @endforeach

            <span class="mx-1 h-5 w-px bg-zinc-300
                dark:bg-zinc-600"></span>

            @foreach([
                ['Bullet list', 'bulletList', 'toggleBulletList', '• List'],
                ['Numbered list', 'orderedList', 'toggleOrderedList', '1. List'],
                ['Blockquote', 'blockquote', 'toggleBlockquote', 'Quote'],
                ['Code block', 'codeBlock', 'toggleCodeBlock', 'Code'],
            ] as [$name, $mark, $command, $symbol])

                <button type="button"
                    title="{{ $name }}"
                    aria-label="{{ $name }}"
                    :aria-pressed="active('{{ $mark }}')"
                    :disabled="sourceMode"
                    x-on:mousedown.prevent
                    x-on:click="run('{{ $command }}')"
                    class="rnal-editor-button"
                    :class="{ 'is-active': active('{{ $mark }}') }"
                >
                    {{ $symbol }}
                </button>

            @endforeach

            <button type="button"
                title="Insert or edit link"
                :disabled="sourceMode"
                x-on:mousedown.prevent
                x-on:click="editLink()"
                class="rnal-editor-button"
                :class="{ 'is-active': active('link') }">
                Link
            </button>

            <button type="button"
                :disabled="sourceMode"
                x-on:mousedown.prevent
                x-on:click="insertTable()"
                class="rnal-editor-button">
                Table
            </button>

            <span class="mx-1 h-5 w-px bg-zinc-300
                dark:bg-zinc-600"></span>

            <button type="button"
                :disabled="sourceMode"
                x-on:mousedown.prevent
                x-on:click="run('undo')"
                class="rnal-editor-button">
                Undo
            </button>

            <button type="button"
                :disabled="sourceMode"
                x-on:mousedown.prevent
                x-on:click="run('redo')"
                class="rnal-editor-button">
                Redo
            </button>

            <button type="button"
                x-on:click="toggleSource()"
                class="rnal-editor-button ml-auto font-mono"
                :class="{ 'is-active': sourceMode }"
                :aria-pressed="sourceMode">
                &lt;/&gt;
            </button>
        </div>

        {{-- Tiptap owns this DOM, not Livewire. --}}
        <div wire:ignore x-show="!sourceMode">
            <div x-ref="editor"></div>
        </div>

        <div x-show="sourceMode" x-cloak>
            <textarea
                x-model="content"
                spellcheck="false"
                aria-label="HTML source"
                class="min-h-96 w-full resize-y bg-transparent
                    p-4 font-mono text-sm outline-none"
            ></textarea>
        </div>

        <div class="flex justify-between border-t border-zinc-200
            px-3 py-2 text-xs text-zinc-500 dark:border-zinc-700">

            <span x-text="sourceMode ? 'HTML source' : 'Rich text'"></span>
            <span>Tiptap</span>
        </div>
    </div>

    @error($attributes->wire('model')->value())
        <flux:text color="red">{{ $message }}</flux:text>
    @enderror
</div>
