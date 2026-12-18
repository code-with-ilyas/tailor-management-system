<section>
    <header class="mb-6 pb-4 border-b border-gray-100">
        <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
            <i class="fas fa-key text-amber-600"></i>
            {{ __('Update Password') }}
        </h2>
        <p class="mt-1 text-sm text-gray-500">
            {{ __('Use a strong password to keep your account secure.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('put')

        <div>
            <label for="current_password" class="block font-semibold text-xs uppercase tracking-wider text-gray-600 mb-1.5">
                {{ __('Current Password') }}
            </label>
            <div class="relative">
                <input id="current_password" name="current_password" type="password"
                    class="w-full px-4 py-2.5 border border-gray-200 focus:border-amber-500 focus:ring-amber-500 rounded-xl text-sm pr-11" />
                <button type="button" onclick="togglePassword('current_password', this)"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 hover:text-amber-600">
                    <i class="fas fa-eye-slash text-sm"></i>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1" />
        </div>

        <div>
            <label for="update_password" class="block font-semibold text-xs uppercase tracking-wider text-gray-600 mb-1.5">
                {{ __('New Password') }}
            </label>
            <div class="relative">
                <input id="update_password" name="password" type="password"
                    class="w-full px-4 py-2.5 border border-gray-200 focus:border-amber-500 focus:ring-amber-500 rounded-xl text-sm pr-11" />
                <button type="button" onclick="togglePassword('update_password', this)"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 hover:text-amber-600">
                    <i class="fas fa-eye-slash text-sm"></i>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1" />
        </div>

        <div>
            <label for="password_confirmation" class="block font-semibold text-xs uppercase tracking-wider text-gray-600 mb-1.5">
                {{ __('Confirm Password') }}
            </label>
            <div class="relative">
                <input id="password_confirmation" name="password_confirmation" type="password"
                    class="w-full px-4 py-2.5 border border-gray-200 focus:border-amber-500 focus:ring-amber-500 rounded-xl text-sm pr-11" />
                <button type="button" onclick="togglePassword('password_confirmation', this)"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 hover:text-amber-600">
                    <i class="fas fa-eye-slash text-sm"></i>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1" />
        </div>

        <div class="flex items-center justify-between pt-4 border-t border-gray-100">
            @if (session('status') === 'password-updated')
                <p class="text-xs font-semibold text-emerald-600"><i class="fas fa-check-circle mr-1"></i> Password updated.</p>
            @else
                <span></span>
            @endif
            <button type="submit" class="px-6 py-2.5 bg-[#141418] text-amber-400 text-sm font-bold rounded-xl hover:bg-gray-900 transition shadow-sm">
                <i class="fas fa-shield-alt mr-1.5"></i> {{ __('Update Password') }}
            </button>
        </div>
    </form>
</section>

<script>
    function togglePassword(id, btn) {
        const input = document.getElementById(id);
        const icon = btn.querySelector('i');
        if (!input || !icon) return;
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        }
    }
</script>
