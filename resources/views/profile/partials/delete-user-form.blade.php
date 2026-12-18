<section class="space-y-4">
    <header class="pb-3 border-b border-red-100">
        <h2 class="text-base font-bold text-red-700 flex items-center gap-2">
            <i class="fas fa-exclamation-triangle"></i>
            {{ __('Danger Zone') }}
        </h2>
        <p class="mt-1 text-xs text-gray-500">
            {{ __('Deleting your account permanently removes your login access.') }}
        </p>
    </header>

    <form method="post" action="{{ route('profile.destroy') }}" onsubmit="return confirm('Are you sure you want to permanently delete your account?');" class="space-y-3">
        @csrf
        @method('delete')

        <div>
            <label for="delete_password" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Confirm Password</label>
            <input id="delete_password" name="password" type="password" placeholder="Enter password to confirm"
                class="w-full px-3.5 py-2 border border-red-200 rounded-xl text-sm focus:outline-none focus:border-red-500" />
            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1" />
        </div>

        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl transition">
            <i class="fas fa-trash-alt mr-1.5"></i> {{ __('Delete Account') }}
        </button>
    </form>
</section>
