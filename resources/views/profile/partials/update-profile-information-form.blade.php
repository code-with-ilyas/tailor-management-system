<section>
    <header class="mb-6 pb-4 border-b border-gray-100">
        <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
            <i class="fas fa-user-circle text-amber-600"></i>
            {{ __('Profile Information & Photo') }}
        </h2>
        <p class="mt-1 text-sm text-gray-500">
            {{ __("Update your profile picture, name, and email address.") }}
        </p>
    </header>

    @if (session('status') && session('status') !== 'password-updated')
        <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm flex items-center gap-2">
            <i class="fas fa-check-circle text-emerald-600"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('patch')

        <!-- Profile Image Upload Area -->
        <div class="p-4 rounded-2xl bg-[#f8f8fa] border border-dashed border-amber-500/40 flex flex-col sm:flex-row items-center gap-4">
            <div class="relative shrink-0">
                <img id="profilePreviewImg"
                     src="{{ $user->profile_image ? asset('uploads/profiles/' . $user->profile_image) : '' }}"
                     alt="Preview"
                     class="{{ $user->profile_image ? '' : 'hidden' }} w-20 h-20 rounded-2xl object-cover border-2 border-amber-500 shadow">
                <div id="profilePreviewFallback"
                     class="{{ $user->profile_image ? 'hidden' : '' }} w-20 h-20 rounded-2xl bg-[#141418] text-amber-400 flex items-center justify-center font-bold text-2xl uppercase">
                    {{ substr($user->name, 0, 2) }}
                </div>
            </div>

            <div class="flex-1 text-center sm:text-left">
                <label class="block text-sm font-bold text-gray-800 mb-1">Profile Photo</label>
                <p class="text-xs text-gray-500 mb-3">JPG, PNG or WEBP up to 2MB.</p>
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-3">
                    <label class="cursor-pointer inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#141418] text-amber-400 text-xs font-semibold hover:bg-gray-900 transition">
                        <i class="fas fa-camera"></i>
                        <span>Choose Image</span>
                        <input type="file" name="profile_image" id="profileImageInput" accept="image/*" class="hidden">
                    </label>
                    @if($user->profile_image)
                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 cursor-pointer">
                            <input type="checkbox" name="remove_image" value="1" class="rounded border-gray-300 text-red-600">
                            <span>Remove photo</span>
                        </label>
                    @endif
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('profile_image')" />
            </div>
        </div>

        <!-- Name -->
        <div>
            <label for="name" class="block font-semibold text-xs uppercase tracking-wider text-gray-600 mb-1.5">
                {{ __('Full Name') }}
            </label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $user->name) }}"
                class="w-full px-4 py-2.5 border border-gray-200 focus:border-amber-500 focus:ring-amber-500 rounded-xl text-sm"
                required />
            <x-input-error class="mt-1" :messages="$errors->get('name')" />
        </div>

        <!-- Email -->
        <div>
            <label for="email" class="block font-semibold text-xs uppercase tracking-wider text-gray-600 mb-1.5">
                {{ __('Email Address') }}
            </label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $user->email) }}"
                class="w-full px-4 py-2.5 border border-gray-200 focus:border-amber-500 focus:ring-amber-500 rounded-xl text-sm"
                required />
            <x-input-error class="mt-1" :messages="$errors->get('email')" />
        </div>

        <div class="flex items-center justify-end pt-4 border-t border-gray-100">
            <button type="submit" class="px-6 py-2.5 bg-[#141418] text-amber-400 text-sm font-bold rounded-xl hover:bg-gray-900 transition shadow-sm">
                <i class="fas fa-save mr-1.5"></i> {{ __('Save Profile') }}
            </button>
        </div>
    </form>
</section>

<script>
    document.getElementById('profileImageInput')?.addEventListener('change', function(e) {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(ev) {
            const img = document.getElementById('profilePreviewImg');
            const fallback = document.getElementById('profilePreviewFallback');
            if (img) {
                img.src = ev.target.result;
                img.classList.remove('hidden');
            }
            if (fallback) fallback.classList.add('hidden');
        };
        reader.readAsDataURL(file);
    });
</script>
