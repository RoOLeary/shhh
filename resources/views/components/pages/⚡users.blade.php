<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    #[Computed]
    public function users()
    {
        Gate::authorize('viewAny', User::class);

        $search = trim($this->search);

        return User::query()->with('roles')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $user = User::findOrFail($id);

        Gate::authorize('delete', $user);

        $user->delete();

        unset($this->users);

        $this->resetPage();

        session()->flash('success', __('User deleted successfully.'));
    }
};
?>

<div class="flex h-full w-full flex-1 flex-col gap-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">
                {{ __('Users') }}
            </flux:heading>

            <flux:subheading>
                {{ __('Manage user accounts and access permissions.') }}
            </flux:subheading>
        </div>

        @can('create', \App\Models\User::class)
            <flux:button variant="primary" icon="plus"
                :href="route('users.create')" wire:navigate>
                {{ __('Add user') }}
            </flux:button>
        @endcan
    </div>

    @if (auth()->user()->hasRole('super-admin') && auth()->user()->can('manage-user-groups'))
        <flux:button icon="users" :href="route('users.groups')" wire:navigate>
            {{ __('Manage user groups') }}
        </flux:button>
    @endif

    <flux:separator />

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('success') }}
        </flux:callout>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="w-full sm:max-w-sm">
            <flux:input wire:model.live.debounce.300ms="search"
                icon="magnifying-glass"
                :placeholder="__('Search users...')"
                clearable />
        </div>

        <flux:text>
            {{ $this->users->total() }} {{ __('users') }}
        </flux:text>
    </div>

    <div class="overflow-x-auto rounded-xl border
        border-zinc-200 dark:border-zinc-700">

        <table class="w-full text-left text-sm">
            <thead class="border-b border-zinc-200 bg-zinc-50
                dark:border-zinc-700 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3">{{ __('Name') }}</th>
                    <th class="px-4 py-3">{{ __('Email') }}</th>
                    <th class="px-4 py-3">{{ __('Language') }}</th>
                    <th class="px-4 py-3">{{ __('Groups') }}</th>
                    <th class="px-4 py-3">{{ __('Verification') }}</th>
                    <th class="px-4 py-3">{{ __('Created') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">

                @forelse ($this->users as $user)

                    <tr wire:key="user-{{ $user->id }}"
                        class="transition-colors hover:bg-zinc-50
                            dark:hover:bg-zinc-800/50">

                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="flex items-center gap-3">
                                <flux:avatar size="sm"
                                    :initials="$user->initials()" />

                                <span class="font-medium">
                                    {{ $user->name }}
                                </span>
                            </div>
                        </td>

                        <td class="whitespace-nowrap px-4 py-3">
                            {{ $user->email }}
                        </td>

                        <td class="px-4 py-3">
                            <flux:badge size="sm">
                                {{ $user->locale === 'ga' ? 'Gaeilge' : 'English' }}
                            </flux:badge>
                        </td>

                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @forelse ($user->roles as $role)
                                    <flux:badge size="sm">
                                        {{ __(\Illuminate\Support\Str::headline($role->name)) }}
                                    </flux:badge>
                                @empty
                                    <flux:text size="sm">{{ __('Unassigned') }}</flux:text>
                                @endforelse
                            </div>
                        </td>

                        <td class="px-4 py-3">
                            @if ($user->email_verified_at)
                                <flux:badge color="green" size="sm">
                                    {{ __('Verified') }}
                                </flux:badge>
                            @else
                                <flux:badge color="amber" size="sm">
                                    {{ __('Unverified') }}
                                </flux:badge>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-4 py-3">
                            {{ $user->created_at?->format('d M Y') ?? '—' }}
                        </td>

                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            @can('update', $user)
                                <flux:button size="sm" variant="ghost"
                                    icon="pencil-square"
                                    :href="route('users.edit', $user)"
                                    wire:navigate>
                                    {{ __('Edit') }}
                                </flux:button>
                            @endcan
                            @can('delete', $user)
                            <flux:button
                                size="sm"
                                variant="danger"
                                icon="trash"
                                wire:click="delete({{ $user->id }})"
                                wire:confirm="{{ __('Are you sure you want to delete this user? This action cannot be undone.') }}"
                            >
                                {{ __('Delete') }}
                            </flux:button>
                        @endcan
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <flux:icon.users class="size-8 text-zinc-400" />

                                <flux:heading size="lg">
                                    {{ __('No users found') }}
                                </flux:heading>
                            </div>
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>
    </div>

    {{ $this->users->links() }}

</div>
