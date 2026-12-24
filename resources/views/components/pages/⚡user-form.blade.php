<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex w-full flex-col gap-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:button variant="ghost" icon="arrow-left"
                :href="route('users')" wire:navigate>
                {{ __('Users') }}
            </flux:button>

            <flux:heading size="xl" class="mt-3">
                {{ __('Add user') }}
            </flux:heading>

            <flux:subheading>
                {{ __('Create a back-office user account.') }}
            </flux:subheading>
        </div>

        <div class="flex gap-2">
            <flux:button :href="route('users')" wire:navigate>
                {{ __('Cancel') }}
            </flux:button>

            <flux:button variant="primary" disabled>
                {{ __('Create user') }}
            </flux:button>
        </div>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-3">

        <div class="space-y-6 lg:col-span-2">

            <flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('Account details') }}
                </flux:heading>

                <flux:input :label="__('Full name')" />

                <flux:input type="email"
                    :label="__('Email address')" />

                <flux:input type="password"
                    :label="__('Password')" />

                <flux:input type="password"
                    :label="__('Confirm password')" />

                <flux:select :label="__('Preferred language')">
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
                    {{ __('Access permissions') }}
                </flux:heading>

                <flux:radio.group
                    :label="__('User role')"
                    x-data="{ role: 'staff' }"
                    x-model="role">

                    <flux:radio value="staff"
                        :label="__('Staff')"
                        :description="__('Manage broadcasting and editorial content.')" />

                    <flux:radio value="admin"
                        :label="__('Admin')"
                        :description="__('Manage content, settings and staff accounts.')" />

                    <flux:radio value="super-admin"
                        :label="__('Super Admin')"
                        :description="__('Full platform access and administration.')" />

                </flux:radio.group>
            </flux:card>

        </div>

        <div class="space-y-6">

            <flux:card class="space-y-5">
                <flux:heading size="lg">
                    {{ __('Account status') }}
                </flux:heading>

                <flux:select :label="__('Status')">
                    <flux:select.option value="active">
                        {{ __('Active') }}
                    </flux:select.option>

                    <flux:select.option value="suspended">
                        {{ __('Suspended') }}
                    </flux:select.option>
                </flux:select>

                <flux:switch
                    :label="__('Send invitation email')" />

                <flux:switch
                    :label="__('Require password change')" />
            </flux:card>

        </div>
    </div>
</div>
