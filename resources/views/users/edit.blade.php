<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun &amp; Bias - SM Entertainment Database</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen overflow-x-hidden flex items-center justify-center p-4">

    @php
        $initialName = old('name', $user->name);
        $initialBias = old('bias', $user->bias ?? ($user->favorite_bias ?? session('bias_favorit_' . $user->id, '')));
    @endphp

    <div class="relative z-10 max-w-md w-full bg-white rounded-3xl shadow-sm border border-pink-200 p-7 space-y-5">

        <!-- Header -->
        <div class="flex items-center justify-between gap-3 border-b border-pink-100 pb-4">
            <div>
                <h1 class="text-2xl font-black text-rose-600 tracking-tight">Pengaturan Akun &amp; Bias</h1>
                <p class="text-xs text-slate-500 mt-1">Perbarui profil akun dan pilih atau ketik bias K-Pop favoritmu.</p>
            </div>
            <div class="flex items-center gap-2 bg-pink-50 border border-pink-200/80 pl-1.5 pr-3 py-1.5 rounded-full shrink-0">
                <span id="headerAvatarBadge" class="w-7 h-7 rounded-full bg-rose-500 text-white text-xs font-bold flex items-center justify-center">
                    {{ strtoupper(substr($initialName ?: 'A', 0, 1)) }}
                </span>
                <span id="headerUserName" class="text-xs font-semibold text-slate-700 max-w-[90px] truncate">
                    {{ $initialName ?: 'User' }}
                </span>
            </div>
        </div>

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-600 p-3.5 rounded-2xl text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <p class="font-medium">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form id="profileUpdateForm" action="{{ route('users.update', $user->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" id="removePhotoInput" name="remove_photo" value="0">

            <!-- FOTO PROFIL -->
            <div class="bg-pink-50/60 p-4 rounded-2xl border border-pink-200/80 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <label class="block text-xs font-bold text-slate-800 uppercase tracking-wide">Foto Profil</label>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                onclick="hapusFotoProfil()"
                                class="px-3 py-1 rounded-full bg-pink-100 hover:bg-pink-200 text-[11px] font-semibold text-rose-600 transition cursor-pointer">
                            Hapus Foto Profil
                        </button>
                        <button type="submit"
                                form="deleteAccountForm"
                                onclick="return confirm('Yakin ingin menghapus akun ini secara permanen?')"
                                class="px-3 py-1 rounded-full bg-rose-500 hover:bg-rose-600 text-[11px] font-semibold text-white transition cursor-pointer">
                            Hapus Akun
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div id="avatarCircleBox"
                         class="w-16 h-16 rounded-full bg-rose-500 text-white font-bold flex items-center justify-center text-xl shadow-xs overflow-hidden shrink-0">
                        <span id="avatarInitialFallback">{{ strtoupper(substr($initialName ?: 'A', 0, 1)) }}</span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <input type="file"
                               id="photoFileInput"
                               name="photo_file"
                               accept="image/*"
                               onchange="previewSelectedAvatar(this)"
                               class="w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3.5 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-600 hover:file:bg-pink-200 file:transition cursor-pointer">
                    </div>
                </div>
            </div>

            <!-- NAMA -->
            <div>
                <label class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">Nama</label>
                <input type="text"
                       id="nameInput"
                       name="name"
                       value="{{ $initialName }}"
                       oninput="syncInitialFromName(this.value)"
                       required
                       class="w-full px-4 py-2.5 rounded-full bg-white border border-pink-200 text-slate-800 focus:outline-none focus:border-rose-500 text-sm transition">
            </div>

            <!-- EMAIL -->
            <div>
                <label class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">Email</label>
                <input type="email"
                       name="email"
                       value="{{ old('email', $user->email) }}"
                       required
                       class="w-full px-4 py-2.5 rounded-full bg-white border border-pink-200 text-slate-800 focus:outline-none focus:border-rose-500 text-sm transition">
            </div>

            <!-- BIAS -->
            <div>
                <label class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">💖 Bias / Grup K-Pop Favorit</label>
                <input type="text"
                       name="bias"
                       list="bias-list"
                       value="{{ $initialBias }}"
                       placeholder="Pilih dari list atau ketik sendiri..."
                       class="w-full px-4 py-2.5 rounded-full bg-white border border-pink-200 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-rose-500 text-sm transition">

                <datalist id="bias-list">
                    <option value="NCT (Jeno / Jaehyun / Haechan)">
                    <option value="aespa (Karina / Winter)">
                    <option value="Red Velvet">
                    <option value="EXO">
                    <option value="SHINee">
                    <option value="Super Junior">
                    <option value="Girls' Generation (SNSD)">
                    <option value="TVXQ!">
                    <option value="BoA">
                    <option value="RIIZE">
                </datalist>
            </div>

            <!-- TOMBOL AKSI -->
            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                        class="flex-1 bg-rose-500 hover:bg-rose-600 text-white font-semibold py-2.5 rounded-full text-sm transition cursor-pointer">
                    Simpan Perubahan
                </button>
                <a href="{{ route('kpop.index') }}"
                   class="px-5 py-2.5 bg-pink-100 hover:bg-pink-200 text-rose-600 font-semibold rounded-full text-sm text-center transition">
                    Kembali
                </a>
            </div>
        </form>

        <form id="deleteAccountForm" action="{{ route('users.destroy', $user->id) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>

    </div>

    <script>
        function bersihkanKotakAvatar() {
            const box = document.getElementById('avatarCircleBox');
            const fallback = document.getElementById('avatarInitialFallback');
            if (!box) return;

            box.querySelectorAll('img').forEach(img => img.remove());
            if (fallback) fallback.classList.remove('hidden');
        }

        function syncInitialFromName(val) {
            const clean = (val || '').trim();
            const letter = clean ? clean.charAt(0).toUpperCase() : 'A';
            const fallback = document.getElementById('avatarInitialFallback');
            const headerBadge = document.getElementById('headerAvatarBadge');
            const headerName = document.getElementById('headerUserName');
            const box = document.getElementById('avatarCircleBox');
            const hasImg = box && box.querySelector('img');

            if (fallback && !hasImg) {
                fallback.textContent = letter;
            }
            if (headerBadge) {
                headerBadge.textContent = letter;
            }
            if (headerName) {
                headerName.textContent = clean || 'User';
            }
        }

        function hapusFotoProfil() {
            const fileInput = document.getElementById('photoFileInput');
            const removeInput = document.getElementById('removePhotoInput');
            if (fileInput) fileInput.value = '';
            if (removeInput) removeInput.value = '1';
            bersihkanKotakAvatar();
        }

        function previewSelectedAvatar(input) {
            const file = input.files && input.files[0];
            const removeInput = document.getElementById('removePhotoInput');
            const box = document.getElementById('avatarCircleBox');
            const fallback = document.getElementById('avatarInitialFallback');
            if (!box) return;

            bersihkanKotakAvatar();

            if (!file) return;

            if (removeInput) removeInput.value = '0';

            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.createElement('img');
                img.id = 'avatarPreviewImg';
                img.src = e.target.result;
                img.alt = 'Avatar';
                img.className = 'w-full h-full object-cover';
                box.appendChild(img);
                if (fallback) fallback.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        }

        bersihkanKotakAvatar();
    </script>
</body>
</html>