<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

new class extends Component
{
    #[Locked]
    public ?int $groupId = null;

    public string $name = '';
    public array $permissionNames = [];

    public function mount(): void
    {
        $this->authorizeGroups();
    }

    protected function authorizeGroups(): void
    {
        // Only a super-admin can manage group permissions.
        abort_unless(auth()->user()?->hasRole('super-admin'), 403);
        Gate::authorize('manage-user-groups');
    }

    #[Computed]
    public function groups()
    {
        $this->authorizeGroups();

        return Role::query()->where('guard_name', 'web')
            ->withCount('permissions')->withCount('users')
            ->orderBy('name')->get();
    }

    #[Computed]
    public function permissions()
    {
        $this->authorizeGroups();

        return Permission::query()->where('guard_name', 'web')
            ->orderBy('name')->get();
    }

    public function newGroup(): void
    {
        $this->authorizeGroups();
        $this->reset(['groupId', 'name', 'permissionNames']);
        $this->resetValidation();
    }

    public function editGroup(int $id): void
    {
        $this->authorizeGroups();

        $role = Role::query()->where('guard_name', 'web')->findOrFail($id);
        abort_if($role->name === 'super-admin', 403);

        $this->groupId = $role->id;
        $this->name = $role->name;
        $this->permissionNames = $role->permissions()->pluck('name')->all();
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeGroups();

        $role = $this->groupId === null
            ? new Role(['guard_name' => 'web'])
            : Role::query()->where('guard_name', 'web')->findOrFail($this->groupId);

        abort_if($role->exists && $role->name === 'super-admin', 403);

        $validated = $this->validate([
            'name' => [
                'required', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/',
                Rule::unique('roles', 'name')->where('guard_name', 'web')
                    ->ignore($role->exists ? $role->id : null),
            ],
            'permissionNames' => ['array'],
            'permissionNames.*' => [
                'required', 'string', 'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ]);

        DB::transaction(function () use ($role, $validated) {
            if (! $role->exists) {
                $role->name = $validated['name'];
                $role->save();
            }

            // Existing group names remain immutable.
            $role->syncPermissions($validated['permissionNames']);
        });

        unset($this->groups);
        $this->newGroup();

        session()->flash('success', __('User group saved.'));
    }
};
?>

<div class="flex w-full flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:button variant="ghost" icon="arrow-left" :href="route('users')" wire:navigate>
                {{ __('Users') }}
            </flux:button>
            <flux:heading size="xl" class="mt-3">{{ __('User groups') }}</flux:heading>
            <flux:subheading>{{ __('Manage groups and their permissions.') }}</flux:subheading>
        </div>
        <flux:button icon="plus" variant="primary" wire:click="newGroup">
            {{ __('New group') }}
        </flux:button>
    </div>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle">{{ session('success') }}</flux:callout>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <flux:card class="space-y-4">
            <flux:heading size="lg">{{ __('Groups') }}</flux:heading>

            @foreach ($this->groups as $group)
                <div wire:key="group-{{ $group->id }}" class="flex items-center justify-between gap-4 border-b border-zinc-200 py-3 dark:border-zinc-700">
                    <div class="min-w-0">
                        <div class="font-medium">{{ __(\Illuminate\Support\Str::headline($group->name)) }}</div>
                        <flux:text size="sm">
                            {{ $group->users_count }} {{ __('users') }} · {{ $group->permissions_count }} {{ __('permissions') }}
                        </flux:text>
                    </div>
                    @if ($group->name === 'super-admin')
                        <flux:badge>{{ __('Protected') }}</flux:badge>
                    @else
                        <flux:button size="sm" variant="ghost" icon="pencil-square"
                            wire:click="editGroup({{ $group->id }})">{{ __('Edit') }}</flux:button>
                    @endif
                </div>
            @endforeach
        </flux:card>

        <form wire:submit="save">
            <flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ $groupId ? __('Edit group') : __('Create group') }}
                </flux:heading>

                <flux:input wire:model="name" :label="__('Group name')" placeholder="e.g. news-editor"
                    :disabled="$groupId !== null" />

                <flux:checkbox.group wire:model="permissionNames" :label="__('Permissions')">
                    @foreach ($this->permissions as $permission)
                        <flux:checkbox wire:key="permission-{{ $permission->id }}"
                            :value="$permission->name"
                            :label="__(\Illuminate\Support\Str::headline($permission->name))" />
                    @endforeach
                </flux:checkbox.group>

                <flux:error name="permissionNames" />

                <div class="flex justify-end gap-2">
                    <flux:button type="button" wire:click="newGroup">{{ __('Reset') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ __('Save group') }}</flux:button>
                </div>
            </flux:card>
        </form>
    </div>
</div>
