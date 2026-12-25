<?php

use App\Models\AppTicker;
use Livewire\Component;

new class extends Component
{
    public string $message_ga = '';
    public string $message_en = '';
    public string $link_url = '';
    public bool $is_active = false;

    public function mount(): void
    {
        $ticker = AppTicker::find(1);

        if ($ticker) {
            $this->message_ga = $ticker->message_ga ?? '';
            $this->message_en = $ticker->message_en ?? '';
            $this->link_url = $ticker->link_url ?? '';
            $this->is_active = $ticker->is_active;
        }
    }

    public function save(): void
    {
        abort_unless(auth()->check() && auth()->user()->hasVerifiedEmail(), 403);

        $this->message_ga = trim($this->message_ga);
        $this->message_en = trim($this->message_en);
        $this->link_url = trim($this->link_url);

        $this->validate([
            'message_ga' => 'required_if:is_active,true|nullable|string|max:280',
            'message_en' => 'nullable|string|max:280',
            'link_url' => 'nullable|url:http,https|max:2048',
            'is_active' => 'boolean',
        ]);

        AppTicker::updateOrCreate(
            ['id' => 1],
            [
                'message_ga' => $this->message_ga ?: null,
                'message_en' => $this->message_en ?: null,
                'link_url' => $this->link_url ?: null,
                'is_active' => $this->is_active,
                'updated_by' => auth()->id(),
            ]
        );

        session()->flash('ticker_saved', __('Ticker updated.'));
    }

    public function with(): array
    {
        return [
            'ticker' => AppTicker::with('editor')->find(1),
        ];
    }
};
?>

<flux:card class="space-y-5">
    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="lg">
                {{ __('App ticker') }}
            </flux:heading>

            <flux:subheading>
                {{ __('Manage announcements displayed in the app.') }}
            </flux:subheading>
        </div>

        @if($ticker?->is_active)
            <flux:badge color="green">
                {{ __('Active') }}
            </flux:badge>
        @else
            <flux:badge color="zinc">
                {{ __('Inactive') }}
            </flux:badge>
        @endif
    </div>

    <form wire:submit="save" class="space-y-4">

        <div class="grid gap-4 md:grid-cols-2">
            <flux:textarea
                wire:model="message_ga"
                label="Gaeilge"
                rows="2"
                maxlength="280"
                placeholder="Scríobh fógra..."
            />

            <flux:textarea
                wire:model="message_en"
                label="English"
                rows="2"
                maxlength="280"
                placeholder="Write an announcement..."
            />
        </div>

        <flux:input
            wire:model="link_url"
            :label="__('Link URL (optional)')"
            placeholder="https://..."
        />

        <flux:separator />

        <div class="flex flex-wrap items-center justify-between gap-4">
            <flux:switch
                wire:model="is_active"
                :label="__('Show ticker in app')"
            />

            <flux:button
                type="submit"
                variant="primary"
                icon="check"
            >
                {{ __('Save changes') }}
            </flux:button>
        </div>

        @if(session('ticker_saved'))
            <flux:text class="text-green-600 dark:text-green-400">
                {{ session('ticker_saved') }}
            </flux:text>
        @endif
    </form>

    @if($ticker?->updated_at)
        <flux:text size="sm">
            {{ __('Last updated') }}:
            {{ $ticker->updated_at->timezone('Europe/Dublin')->format('d/m/Y H:i') }}
            @if($ticker->editor)
                · {{ $ticker->editor->name }}
            @endif
        </flux:text>
    @endif
</flux:card>
