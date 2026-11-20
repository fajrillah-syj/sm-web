<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data K-Pop - SM Entertainment</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen py-10 px-4">
    <div class="max-w-3xl mx-auto bg-white p-8 rounded-2xl shadow border border-pink-200">
        <h1 class="text-2xl font-black text-rose-600 mb-1">Edit Data K-Pop</h1>
        <p class="text-xs text-slate-500 mb-6">Perbarui informasi grup atau sub unit, member, dan album SM Entertainment.</p>

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 p-3 rounded-xl text-xs space-y-1 mb-6">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('kpop.update', $group->id) }}" method="POST" enctype="multipart/form-data" class="space-y-8">
            @csrf
            @method('PUT')

            <!-- 1. INFORMASI GRUP / SUB UNIT -->
            <div class="space-y-4">
                <h2 class="text-sm font-bold text-slate-700 uppercase tracking-wider border-b pb-2">Informasi Grup / Sub Unit</h2>

                @php
                    $isSubUnitVal = (int) old('is_sub_unit', $group->is_sub_unit ?? 0);
                    $currentGen = old('generation', $group->generation ?? null);
                    if (empty($currentGen) && !empty($group->debut_date)) {
                        $yr = (int) date('Y', strtotime((string) $group->debut_date));
                        if ($yr > 0) {
                            $currentGen = $yr < 2003 ? 'Gen 1'
                                : ($yr <= 2011 ? 'Gen 2'
                                : ($yr <= 2017 ? 'Gen 3'
                                : ($yr <= 2022 ? 'Gen 4' : 'Gen 5')));
                        }
                    }
                    $currentStatus = old('status', $group->status ?? 'Masih Aktif');
                    $genPresets = ['Gen 1', 'Gen 2', 'Gen 3', 'Gen 4', 'Gen 5'];
                    $statusPresets = ['Masih Aktif', 'Bubar', 'Keluar Agensi'];
                @endphp

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Kategori</label>
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-pink-200 bg-pink-50/40 text-xs font-bold text-slate-700 cursor-pointer">
                            <input type="radio" name="is_sub_unit" value="0" {{ $isSubUnitVal === 0 ? 'checked' : '' }} class="accent-rose-500">
                            <span>Grup</span>
                        </label>
                        <label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-pink-200 bg-pink-50/40 text-xs font-bold text-slate-700 cursor-pointer">
                            <input type="radio" name="is_sub_unit" value="1" {{ $isSubUnitVal === 1 ? 'checked' : '' }} class="accent-rose-500">
                            <span>Sub Unit</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Nama Grup / Sub Unit</label>
                    <input type="text" name="name" value="{{ old('name', $group->name) }}" required 
                        class="w-full px-4 py-2 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Tanggal Debut</label>
                    <input type="date" name="debut_date" value="{{ old('debut_date', $group->debut_date) }}" required 
                        class="w-full px-4 py-2 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">
                        Generasi (Gen) <span class="text-slate-400 font-normal">(Ketik sendiri atau langsung pilih)</span>
                    </label>
                    <input type="text"
                           id="generationInput"
                           name="generation"
                           list="generationOptions"
                           value="{{ $currentGen }}"
                           placeholder="Contoh: Gen 3 atau Gen 4..."
                           class="w-full px-4 py-2 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">

                    <datalist id="generationOptions">
                        @foreach($genPresets as $preset)
                            <option value="{{ $preset }}">
                        @endforeach
                    </datalist>

                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span class="text-[11px] text-slate-400">Pilih langsung:</span>
                        @foreach($genPresets as $preset)
                            <button type="button"
                                    onclick="setGenerationValue('{{ $preset }}')"
                                    class="px-3 py-1 rounded-full text-xs font-bold bg-pink-100 text-rose-600 hover:bg-rose-500 hover:text-white transition cursor-pointer">
                                {{ $preset }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">
                        Status <span class="text-slate-400 font-normal">(Ketik sendiri atau langsung pilih)</span>
                    </label>
                    <input type="text"
                           id="statusInput"
                           name="status"
                           list="statusOptions"
                           value="{{ $currentStatus }}"
                           placeholder="Contoh: Masih Aktif, Bubar, atau Keluar Agensi..."
                           class="w-full px-4 py-2 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">

                    <datalist id="statusOptions">
                        @foreach($statusPresets as $st)
                            <option value="{{ $st }}">
                        @endforeach
                    </datalist>

                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span class="text-[11px] text-slate-400">Pilih langsung:</span>
                        @foreach($statusPresets as $st)
                            <button type="button"
                                    onclick="setStatusValue('{{ $st }}')"
                                    class="px-3 py-1 rounded-full text-xs font-bold bg-pink-100 text-rose-600 hover:bg-rose-500 hover:text-white transition cursor-pointer">
                                {{ $st }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Foto Baru <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    @php
                        $groupPhoto = $group->photo_url ?? $group->photo ?? $group->image ?? $group->avatar ?? null;
                    @endphp
                    @if($groupPhoto)
                        <div class="mb-2 flex items-center gap-3">
                            <img src="{{ str_starts_with($groupPhoto, 'http') ? $groupPhoto : asset($groupPhoto) }}" alt="Foto {{ $group->name }}"
                                class="w-16 h-16 rounded-xl object-cover border border-pink-200 shadow-sm">
                            <span class="text-xs text-slate-500">Foto tersimpan</span>
                        </div>
                    @endif
                    <input type="file" name="photo_file" 
                        class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200">
                </div>
            </div>

            <!-- 2. EDIT / TAMBAH / HAPUS MEMBER / ARTIS -->
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b pb-2">
                    <h2 class="text-sm font-bold text-slate-700 uppercase tracking-wider">Daftar Member / Artis</h2>
                    <button type="button" id="add-member-btn"
                        class="px-3 py-1.5 bg-pink-100 text-rose-600 hover:bg-pink-200 font-semibold rounded-xl text-xs transition">
                        + Tambah Member
                    </button>
                </div>

                <div id="members-container" data-count="{{ max($group->artists->count(), 1) }}" class="space-y-4">
                    @forelse($group->artists as $index => $artist)
                        <div class="member-item p-4 bg-pink-50/50 rounded-2xl border border-pink-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <p class="member-label text-xs font-bold text-rose-600">Member {{ $index + 1 }}</p>
                                <button type="button" onclick="removeMember(this)"
                                    class="remove-member-btn text-xs font-semibold text-rose-500 hover:text-rose-700">
                                    Hapus
                                </button>
                            </div>
                            @if($artist->id)
                                <input type="hidden" name="artists[{{ $index }}][id]" value="{{ $artist->id }}">
                            @endif
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1">Nama Panggung</label>
                                    <input type="text" name="artists[{{ $index }}][stage_name]" value="{{ old('artists.'.$index.'.stage_name', $artist->stage_name) }}" 
                                        class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1">Posisi / Peran</label>
                                    <input type="text" name="artists[{{ $index }}][position]" value="{{ old('artists.'.$index.'.position', $artist->position) }}" 
                                        class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Foto Member Baru <span class="text-slate-400 font-normal">(Opsional)</span></label>
                                @php
                                    $artistPhoto = $artist->photo_url ?? $artist->photo ?? $artist->image ?? $artist->avatar ?? null;
                                @endphp
                                @if($artistPhoto)
                                    <div class="mb-2 flex items-center gap-3">
                                        <img src="{{ str_starts_with($artistPhoto, 'http') ? $artistPhoto : asset($artistPhoto) }}" alt="{{ $artist->stage_name }}"
                                            class="w-12 h-12 rounded-xl object-cover border border-pink-200 shadow-sm">
                                        <span class="text-xs text-slate-500">Foto member tersimpan</span>
                                    </div>
                                @endif
                                <input type="file" name="artists[{{ $index }}][photo_file]" 
                                    class="w-full text-sm text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200">
                            </div>
                        </div>
                    @empty
                        <div class="member-item p-4 bg-pink-50/50 rounded-2xl border border-pink-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <p class="member-label text-xs font-bold text-rose-600">Member 1</p>
                                <button type="button" onclick="removeMember(this)"
                                    class="remove-member-btn text-xs font-semibold text-rose-500 hover:text-rose-700">
                                    Hapus
                                </button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1">Nama Panggung</label>
                                    <input type="text" name="artists[0][stage_name]" placeholder="Contoh: Karina" 
                                        class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1">Posisi / Peran</label>
                                    <input type="text" name="artists[0][position]" placeholder="Contoh: Leader, Main Dancer" 
                                        class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Foto Member <span class="text-slate-400 font-normal">(Opsional)</span></label>
                                <input type="file" name="artists[0][photo_file]" 
                                    class="w-full text-sm text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200">
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- 3. EDIT / TAMBAH / HAPUS ALBUM (BISA PILIH ATAU KETIK SENDIRI) -->
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b pb-2">
                    <h2 class="text-sm font-bold text-slate-700 uppercase tracking-wider">Daftar Album</h2>
                    <button type="button" id="add-album-btn"
                        class="px-3 py-1.5 bg-pink-100 text-rose-600 hover:bg-pink-200 font-semibold rounded-xl text-xs transition">
                        + Tambah Album
                    </button>
                </div>

                <div id="albums-container" data-count="{{ max($group->albums->count(), 1) }}" class="space-y-4">
                    @forelse($group->albums as $index => $album)
                        <div class="album-item p-4 bg-pink-50/50 rounded-2xl border border-pink-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <p class="album-label text-xs font-bold text-rose-600">Album {{ $index + 1 }}</p>
                                <button type="button" onclick="removeAlbum(this)"
                                    class="remove-album-btn text-xs font-semibold text-rose-500 hover:text-rose-700">
                                    Hapus
                                </button>
                            </div>
                            @if($album->id)
                                <input type="hidden" name="albums[{{ $index }}][id]" value="{{ $album->id }}">
                            @endif
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1">Judul Album</label>
                                    <input type="text" name="albums[{{ $index }}][title]" value="{{ old('albums.'.$index.'.title', $album->title) }}" 
                                        class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1">Tipe Album <span class="text-slate-400 font-normal">(Pilih atau ketik sendiri)</span></label>
                                    <input type="text" name="albums[{{ $index }}][type]" list="album-types-edit-{{ $index }}" value="{{ old('albums.'.$index.'.type', $album->type) }}" placeholder="Pilih atau ketik tipe album..." 
                                        class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                                    
                                    <datalist id="album-types-edit-{{ $index }}">
                                        <option value="Studio Album">
                                        <option value="Mini Album (EP)">
                                        <option value="Single Album">
                                        <option value="Repackage Album">
                                        <option value="Special Album">
                                        <option value="Live Album">
                                    </datalist>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="album-item p-4 bg-pink-50/50 rounded-2xl border border-pink-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <p class="album-label text-xs font-bold text-rose-600">Album 1</p>
                                <button type="button" onclick="removeAlbum(this)"
                                    class="remove-album-btn text-xs font-semibold text-rose-500 hover:text-rose-700">
                                    Hapus
                                </button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1">Judul Album</label>
                                    <input type="text" name="albums[0][title]" placeholder="Contoh: Armageddon - The 1st Album" 
                                        class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1">Tipe Album <span class="text-slate-400 font-normal">(Pilih atau ketik sendiri)</span></label>
                                    <input type="text" name="albums[0][type]" list="album-types-edit-0" placeholder="Pilih atau ketik tipe album..." 
                                        class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                                    
                                    <datalist id="album-types-edit-0">
                                        <option value="Studio Album">
                                        <option value="Mini Album (EP)">
                                        <option value="Single Album">
                                        <option value="Repackage Album">
                                        <option value="Special Album">
                                        <option value="Live Album">
                                    </datalist>
                                </div>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- TOMBOL AKSI -->
            <div class="flex items-center gap-3 pt-4 border-t">
                <button type="submit" class="flex-1 bg-rose-500 text-white font-semibold py-2.5 rounded-xl text-sm hover:bg-rose-600 shadow">Simpan Perubahan</button>
                <a href="{{ route('kpop.index') }}" class="px-5 py-2.5 bg-pink-100 text-rose-600 font-semibold rounded-xl text-sm hover:bg-pink-200 text-center">Batal</a>
            </div>
        </form>
    </div>

    <datalist id="album-options-template">
        <option value="Studio Album">
        <option value="Mini Album (EP)">
        <option value="Single Album">
        <option value="Repackage Album">
        <option value="Special Album">
        <option value="Live Album">
    </datalist>

    <script>
        function setGenerationValue(val) {
            const input = document.getElementById('generationInput');
            if (input) {
                input.value = val;
                input.focus();
            }
        }

        function setStatusValue(val) {
            const input = document.getElementById('statusInput');
            if (input) {
                input.value = val;
                input.focus();
            }
        }

        const membersContainer = document.getElementById('members-container');
        const albumsContainer = document.getElementById('albums-container');
        let editMemberCounter = Number(membersContainer.dataset.count || 1);
        let editAlbumCounter = Number(albumsContainer.dataset.count || 1);

        function refreshEditMembers() {
            const items = membersContainer.querySelectorAll('.member-item');
            items.forEach((item, idx) => {
                const label = item.querySelector('.member-label');
                const idInput = item.querySelector('input[type="hidden"][name*="[id]"]');
                const stageInput = item.querySelector('input[name*="[stage_name]"]');
                const posInput = item.querySelector('input[name*="[position]"]');
                const fileInput = item.querySelector('input[type="file"]');

                if (label) label.textContent = `Member ${idx + 1}`;
                if (idInput) idInput.name = `artists[${idx}][id]`;
                if (stageInput) stageInput.name = `artists[${idx}][stage_name]`;
                if (posInput) posInput.name = `artists[${idx}][position]`;
                if (fileInput) fileInput.name = `artists[${idx}][photo_file]`;
            });
        }

        document.getElementById('add-member-btn').addEventListener('click', function () {
            const idx = editMemberCounter++;
            const num = membersContainer.querySelectorAll('.member-item').length + 1;

            const card = document.createElement('div');
            card.className = 'member-item p-4 bg-pink-50/50 rounded-2xl border border-pink-100 space-y-3';
            card.innerHTML = `
                <div class="flex items-center justify-between">
                    <p class="member-label text-xs font-bold text-rose-600">Member ${num}</p>
                    <button type="button" onclick="removeMember(this)" class="remove-member-btn text-xs font-semibold text-rose-500 hover:text-rose-700">Hapus</button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Nama Panggung</label>
                        <input type="text" name="artists[${idx}][stage_name]" placeholder="Contoh: Winter" class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Posisi / Peran</label>
                        <input type="text" name="artists[${idx}][position]" placeholder="Contoh: Main Vocalist" class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Foto Member Baru <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="file" name="artists[${idx}][photo_file]" class="w-full text-sm text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200">
                </div>
            `;

            membersContainer.appendChild(card);
            refreshEditMembers();
        });

        function removeMember(button) {
            const items = membersContainer.querySelectorAll('.member-item');
            if (items.length <= 1) {
                const card = button.closest('.member-item');
                card.querySelectorAll('input[type="text"], input[type="file"]').forEach(input => {
                    input.value = '';
                });
                const idInput = card.querySelector('input[type="hidden"]');
                if (idInput) idInput.remove();
                return;
            }

            button.closest('.member-item').remove();
            refreshEditMembers();
        }

        function refreshEditAlbums() {
            const items = albumsContainer.querySelectorAll('.album-item');
            items.forEach((item, idx) => {
                const label = item.querySelector('.album-label');
                const idInput = item.querySelector('input[type="hidden"][name*="[id]"]');
                const titleInput = item.querySelector('input[name*="[title]"]');
                const typeInput = item.querySelector('input[name*="[type]"]');
                const datalist = item.querySelector('datalist');
                const listId = `album-types-edit-${idx}`;

                if (label) label.textContent = `Album ${idx + 1}`;
                if (idInput) idInput.name = `albums[${idx}][id]`;
                if (titleInput) titleInput.name = `albums[${idx}][title]`;
                if (typeInput) {
                    typeInput.name = `albums[${idx}][type]`;
                    typeInput.setAttribute('list', listId);
                }
                if (datalist) datalist.id = listId;
            });
        }

        document.getElementById('add-album-btn').addEventListener('click', function () {
            const idx = editAlbumCounter++;
            const num = albumsContainer.querySelectorAll('.album-item').length + 1;
            const listId = `album-types-edit-${idx}`;
            const optionsHtml = document.getElementById('album-options-template').innerHTML;

            const card = document.createElement('div');
            card.className = 'album-item p-4 bg-pink-50/50 rounded-2xl border border-pink-100 space-y-3';
            card.innerHTML = `
                <div class="flex items-center justify-between">
                    <p class="album-label text-xs font-bold text-rose-600">Album ${num}</p>
                    <button type="button" onclick="removeAlbum(this)" class="remove-album-btn text-xs font-semibold text-rose-500 hover:text-rose-700">Hapus</button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Judul Album</label>
                        <input type="text" name="albums[${idx}][title]" placeholder="Contoh: Supernova / Drama" class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Tipe Album <span class="text-slate-400 font-normal">(Pilih atau ketik sendiri)</span></label>
                        <input type="text" name="albums[${idx}][type]" list="${listId}" placeholder="Pilih atau ketik tipe album..." class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                        <datalist id="${listId}">${optionsHtml}</datalist>
                    </div>
                </div>
            `;

            albumsContainer.appendChild(card);
            refreshEditAlbums();
        });

        function removeAlbum(button) {
            const items = albumsContainer.querySelectorAll('.album-item');
            if (items.length <= 1) {
                const card = button.closest('.album-item');
                card.querySelectorAll('input[type="text"]').forEach(input => {
                    input.value = '';
                });
                const idInput = card.querySelector('input[type="hidden"]');
                if (idInput) idInput.remove();
                return;
            }

            button.closest('.album-item').remove();
            refreshEditAlbums();
        }
    </script>
</body>
</html>