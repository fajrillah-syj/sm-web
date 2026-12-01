<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun &amp; Bias - SM Entertainment</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen py-10 px-4">
    @php
        $targetUser = $user ?? \Illuminate\Support\Facades\Auth::user();
        $userId = (int) ($targetUser->id ?? (\Illuminate\Support\Facades\Auth::id() ?? 18));
        $userName = $targetUser->name ?? 'fajr';
        $userEmail = $targetUser->email ?? '';
        $initialLetter = strtoupper(substr((string) $userName, 0, 1)) ?: 'F';

        $currentAvatarUrl = null;
        $chosenFile = null;

        $sessAvatar = trim((string) (
            session('user_avatar_' . $userId, '')
            ?: session('avatar_' . $userId, '')
            ?: session('profile_photo_' . $userId, '')
        ));

        if ($sessAvatar !== '') {
            if (str_starts_with($sessAvatar, 'http://') || str_starts_with($sessAvatar, 'https://') || str_starts_with($sessAvatar, 'data:image')) {
                $currentAvatarUrl = $sessAvatar;
            } else {
                $cleanSess = ltrim(str_replace('\\', '/', $sessAvatar), '/');
                if (is_file(public_path($cleanSess))) {
                    $currentAvatarUrl = asset($cleanSess) . '?v=' . (filemtime(public_path($cleanSess)) ?: time());
                } elseif (is_file(public_path('uploads/' . basename($cleanSess)))) {
                    $chosenFile = basename($cleanSess);
                }
            }
        }

        if (!$currentAvatarUrl && !$chosenFile && $targetUser) {
            foreach (['avatar', 'photo', 'photo_url', 'image', 'profile_photo'] as $col) {
                $val = $targetUser->{$col} ?? null;
                if (is_string($val) && trim($val) !== '') {
                    $trimVal = trim($val);
                    if (str_starts_with($trimVal, 'http://') || str_starts_with($trimVal, 'https://') || str_starts_with($trimVal, 'data:image')) {
                        $currentAvatarUrl = $trimVal;
                        break;
                    }
                    $cleanVal = ltrim(str_replace('\\', '/', $trimVal), '/');
                    if (is_file(public_path($cleanVal))) {
                        $currentAvatarUrl = asset($cleanVal) . '?v=' . (filemtime(public_path($cleanVal)) ?: time());
                        break;
                    }
                    if (is_file(public_path('uploads/' . basename($cleanVal)))) {
                        $chosenFile = basename($cleanVal);
                        break;
                    }
                }
            }
        }

        if (!$currentAvatarUrl && !$chosenFile && is_dir(public_path('uploads'))) {
            $matches = glob(public_path('uploads/user_' . $userId . '_*')) ?: [];
            $validFiles = [];
            foreach ($matches as $fullPath) {
                if (is_file($fullPath)) {
                    $validFiles[filemtime($fullPath) ?: 0] = basename($fullPath);
                }
            }
            if (!empty($validFiles)) {
                krsort($validFiles);
                $chosenFile = reset($validFiles);
            }
        }

        if (!$currentAvatarUrl && $chosenFile) {
            $fullChosen = public_path('uploads/' . $chosenFile);
            $ver = filemtime($fullChosen) ?: time();
            $currentAvatarUrl = asset('uploads/' . $chosenFile) . '?v=' . $ver;
        }

        $currentBias = old('bias', $targetUser->bias ?? ($targetUser->favorite_bias ?? session('bias_favorit_' . $userId, '')));
    @endphp

    <div class="max-w-xl mx-auto bg-white p-8 rounded-2xl shadow border border-pink-200 space-y-6">
        <div class="flex items-start justify-between gap-4 border-b border-pink-100 pb-4">
            <div>
                <h1 class="text-2xl font-black text-rose-600">Pengaturan Akun &amp; Bias</h1>
                <p class="text-xs text-slate-500 mt-1">Perbarui profil akun dan pilih atau ketik bias K-Pop favoritmu.</p>
            </div>

            <a href="{{ route('kpop.index') }}"
               class="flex items-center gap-2 bg-pink-100 hover:bg-pink-200 p-1.5 pr-3.5 rounded-full transition shrink-0">
                <div class="w-9 h-9 rounded-full bg-rose-500 text-white font-bold flex items-center justify-center text-sm shadow overflow-hidden">
                    @if($currentAvatarUrl)
                        <img src="{{ $currentAvatarUrl }}" alt="Avatar" class="w-full h-full object-cover">
                    @else
                        <span>{{ $initialLetter }}</span>
                    @endif
                </div>
                <span class="text-xs font-semibold text-rose-700">{{ $userName }}</span>
            </a>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 p-3 rounded-xl text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form id="userEditForm" action="{{ route('users.update', $userId) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="remove_avatar" id="removeAvatarInput" value="0">

            <div class="p-4 rounded-2xl bg-pink-50/50 border border-pink-100 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Foto Profil</span>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                onclick="removeProfilePhoto()"
                                class="px-3 py-1 rounded-xl bg-pink-100 hover:bg-pink-200 text-rose-600 text-xs font-bold transition cursor-pointer">
                            Hapus Foto Profil
                        </button>
                        @if (\Illuminate\Support\Facades\Route::has('users.destroy'))
                            <button type="submit"
                                    form="deleteAccountForm"
                                    onclick="return confirm('Yakin ingin menghapus akun ini?')"
                                    class="px-3 py-1 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer">
                                Hapus Akun
                            </button>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div id="avatarPreviewBox" class="w-16 h-16 rounded-full bg-rose-500 text-white font-bold flex items-center justify-center text-lg shadow overflow-hidden shrink-0">
                        @if($currentAvatarUrl)
                            <img id="avatarPreviewImg" src="{{ $currentAvatarUrl }}" alt="Foto Profil" class="w-full h-full object-cover">
                        @else
                            <span id="avatarInitialSpan">{{ $initialLetter }}</span>
                        @endif
                    </div>

                    <input type="file"
                           id="avatarFileInput"
                           name="avatar"
                           accept="image/*"
                           onchange="previewSelectedAvatar(this)"
                           class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200 cursor-pointer">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nama</label>
                <input type="text" name="name" value="{{ old('name', $userName) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $userEmail) }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">&#128150; Bias / Grup K-Pop Favorit</label>
                <input type="text" name="bias" list="biasOptions" value="{{ $currentBias }}" placeholder="Pilih dari list atau ketik sendiri..."
                       class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
                <datalist id="biasOptions">
                    <option value="Jaemin">
                    <option value="Mark">
                    <option value="Haechan">
                    <option value="Jeno">
                    <option value="NCT">
                    <option value="NCT Dream">
                    <option value="NCT 127">
                    <option value="RIIZE">
                    <option value="aespa">
                    <option value="Red Velvet">
                </datalist>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                        class="flex-1 bg-rose-500 hover:bg-rose-600 text-white font-bold py-2.5 rounded-xl text-sm shadow transition cursor-pointer">
                    Simpan Perubahan
                </button>
                <a href="{{ route('kpop.index') }}"
                   class="px-5 py-2.5 bg-pink-100 hover:bg-pink-200 text-rose-600 font-bold rounded-xl text-sm text-center transition">
                    Kembali
                </a>
            </div>
        </form>

        @if (\Illuminate\Support\Facades\Route::has('users.destroy'))
            <form id="deleteAccountForm" action="{{ route('users.destroy', $userId) }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </div>

    <script>
        const fallbackInitial = "{{ $initialLetter }}";

        function previewSelectedAvatar(input) {
            const removeFlag = document.getElementById('removeAvatarInput');
            if (removeFlag) removeFlag.value = '0';

            if (!input.files || !input.files[0]) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                const box = document.getElementById('avatarPreviewBox');
                if (box) {
                    box.innerHTML = `<img id="avatarPreviewImg" src="${e.target.result}" alt="Preview" class="w-full h-full object-cover">`;
                }
            };
            reader.readAsDataURL(input.files[0]);
        }

        function removeProfilePhoto() {
            const fileInput = document.getElementById('avatarFileInput');
            const removeFlag = document.getElementById('removeAvatarInput');
            const box = document.getElementById('avatarPreviewBox');

            if (fileInput) fileInput.value = '';
            if (removeFlag) removeFlag.value = '1';
            if (box) {
                box.innerHTML = `<span id="avatarInitialSpan">${fallbackInitial}</span>`;
            }
        }
    </script>
</body>
</html>