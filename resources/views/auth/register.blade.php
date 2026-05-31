<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-950">Create your account</h1>
        <p class="mt-1 text-sm text-gray-600">Choose student access or create an admin account for managing quizzes.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" x-data="{ accountType: '{{ old('account_type', 'user') }}' }">
        @csrf

        <div>
            <x-input-label :value="__('Account type')" />
            <div class="mt-2 grid grid-cols-2 gap-3">
                <label class="flex cursor-pointer items-center justify-center rounded-md border px-3 py-2 text-sm font-medium transition"
                    :class="accountType === 'user' ? 'border-amber-500 bg-amber-50 text-amber-900' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'">
                    <input type="radio" name="account_type" value="user" x-model="accountType" class="sr-only">
                    Student
                </label>

                <label class="flex cursor-pointer items-center justify-center rounded-md border px-3 py-2 text-sm font-medium transition"
                    :class="accountType === 'admin' ? 'border-amber-500 bg-amber-50 text-amber-900' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'">
                    <input type="radio" name="account_type" value="admin" x-model="accountType" class="sr-only">
                    Admin
                </label>
            </div>
            <x-input-error :messages="$errors->get('account_type')" class="mt-2" />
        </div>

        <!-- Name -->
        <div class="mt-4">
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-4" x-show="accountType === 'admin'" x-cloak>
            <x-input-label for="admin_code" :value="__('Admin access code')" />
            <x-text-input id="admin_code" class="block mt-1 w-full" type="password" name="admin_code" autocomplete="off" />
            <p class="mt-1 text-xs text-gray-500">The first admin can be created without a code. Extra admins need the code.</p>
            <x-input-error :messages="$errors->get('admin_code')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-4 mt-6">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button>
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
