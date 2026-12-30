<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public ?int $userId = null;

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $locale = 'ga';
    public array $roleNames = ['staff'];

    public function mount(?User $user = null): void
    {
        if (!$user?->exists) {
            Gate::authorize('create', User::class);

            return;
        }

        // Gate::authorize('update', $user);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->locale = $user->locale ?? 'ga';
        $this->roleNames = $user->getRoleNames()->values()->all();
    }

    #[Computed]
    public function availableRoles()
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->when(! auth()->user()->hasRole('super-admin'),
                fn ($query) => $query->where('name', 'staff'))
            ->orderBy('name')
            ->get();
    }

    public function save(): void
    {
        $user = $this->userId !== null
            ? User::findOrFail($this->userId)
            : new User();

        $editing = $user->exists;

        if ($editing) {
            Gate::authorize('update', $user);
        } else {
            Gate::authorize('create', User::class);
        }

        $emailRule = Rule::unique('users', 'email');

        if ($editing) {
            $emailRule->ignore($user);
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $emailRule],
            'password' => [
                $editing ? 'nullable' : 'required',
                'confirmed',
                Password::defaults(),
            ],
            'locale' => ['required', Rule::in(['ga', 'en'])],
            'roleNames' => ['required', 'array', 'min:1'],
            'roleNames.*' => [
                'required', 'string', 'distinct',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
        ]);

        if (($validated['password'] ?? '') === '') {
            unset($validated['password']);
        }

        $roles = array_values($validated['roleNames']);
        unset($validated['roleNames']);

        Gate::authorize('assignRoles', [$user, $roles]);

        $user->fill($validated);

        if ($editing && $user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        DB::transaction(function () use ($user, $roles) {
            $user->save();
            $user->syncRoles($roles);
        });

        session()->flash(
            'success',
            $editing
                ? __('User updated successfully.')
                : __('User created successfully.')
        );

        $this->redirectRoute('users', navigate: true);
    }
};
?>

<form wire:submit="save" class="flex w-full flex-col gap-6">

    {{-- Page header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:button variant="ghost" icon="arrow-left"
                :href="route('users')" wire:navigate>
                {{ __('Users') }}
            </flux:button>

            <flux:heading size="xl" class="mt-3">
                {{ $userId ? __('Edit user') : __('Add user') }}
            </flux:heading>

            <flux:subheading>
                {{ $userId ? __('Update a back-office user account.') : __('Create a back-office user account.') }}
            </flux:subheading>
        </div>

        <div class="flex gap-2">
            <flux:button :href="route('users')" wire:navigate>
                {{ __('Cancel') }}
            </flux:button>

            <flux:button variant="primary" type="submit">
                {{ $userId ? __('Save changes') : __('Create user') }}
            </flux:button>
        </div>
    </div>

    {{-- Two-column layout --}}
    <div class="grid items-start gap-6 lg:grid-cols-3">

        <div class="space-y-6 lg:col-span-2">

            <flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('Account details') }}
                </flux:heading>

                <flux:input wire:model="name"
                    :label="__('Full name')" />

                <flux:input wire:model="email" type="email"
                    :label="__('Email address')" />

                <flux:input wire:model="password" type="password"
                    :label="$userId ? __('New password') : __('Password')" />

                @if ($userId)
                    <flux:text size="sm">
                        {{ __('Leave blank to retain the existing password.') }}
                    </flux:text>
                @endif

                <flux:input wire:model="password_confirmation" type="password"
                    :label="__('Confirm password')" />

                <flux:select wire:model="locale" :label="__('Preferred language')">
                    <flux:select.option value="ga">
                        Gaeilge
                    </flux:select.option>

                    <flux:select.option value="en">
                        English
                    </flux:select.option>
                </flux:select>
            </flux:card>

            <flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('User groups') }}
                </flux:heading>

                <flux:text size="sm">
                    {{ __('Users inherit permissions from their assigned groups.') }}
                </flux:text>

                <flux:checkbox.group wire:model="roleNames">
                    @foreach ($this->availableRoles as $role)
                        <flux:checkbox
                            wire:key="role-{{ $role->id }}"
                            :value="$role->name"
                            :label="__(\Illuminate\Support\Str::headline($role->name))"
                        />
                    @endforeach
                </flux:checkbox.group>

                <flux:error name="roleNames" />

                @if (auth()->user()->hasRole('super-admin') && $userId === (int) auth()->id())
                    <flux:text size="sm">
                        {{ __('Keep your own Super Admin membership selected.') }}
                    </flux:text>
                @endif
            </flux:card>

        </div>

        <div class="space-y-6">

            <flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('Account status') }}
                </flux:heading>

                <flux:select :label="__('Status')" disabled>
                    <flux:select.option value="active">
                        {{ __('Active') }}
                    </flux:select.option>

                    <flux:select.option value="suspended">
                        {{ __('Suspended') }}
                    </flux:select.option>
                </flux:select>

                <flux:switch
                    :label="__('Send invitation email')"
                    disabled />

                <flux:switch
                    :label="__('Require password change')"
                    disabled />
            </flux:card>

        </div>

    </div>

</form>
