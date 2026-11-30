<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Data K-Pop Baru - SM Entertainment</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen py-10 px-4">
    <div class="max-w-3xl mx-auto bg-white p-8 rounded-2xl shadow border border-pink-200">
        <h1 class="text-2xl font-black text-rose-600 mb-1">Tambah Data K-Pop Baru</h1>
        <p class="text-xs text-slate-500 mb-6">Masukkan informasi grup, sub unit, atau solois, daftar member/artis, serta album SM Entertainment.</p>

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 p-3 rounded-xl text-xs space-y-1 mb-6">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('kpop.store') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
            @csrf

            <!-- 1. INFORMASI GRUP / SUB UNIT / SOLO -->
            <div class="space-y-4">
                <h2 class="text-sm font-bold text-slate-700 uppercase tracking-wider border-b pb-2">Informasi Grup / Sub Unit / Solo</h2>

                @php
                    $defaultCategory = old('category');
                    if (!$defaultCategory) {
                        if (request('type') === 'sub-unit' || (int) old('is_sub_unit') === 1) {
                            $defaultCategory = 'sub-unit';
                        } elseif (request('type') === 'solo') {
                            $defaultCategory = 'solo';
                        } else {
                            $defaultCategory = 'group';
                        }
                    }

                    $isSubUnitVal = $defaultCategory === 'sub-unit' ? 1 : 0;
                    $isSoloCategory = $defaultCategory === 'solo';
                    $genPresets = ['Gen 1', 'Gen 2', 'Gen 3', 'Gen 4', 'Gen 5'];
                    $statusPresets = ['Masih Aktif', 'Bubar', 'Keluar Agensi'];
                @endphp

                <input type="hidden" id="categoryInput" name="category" value="{{ $defaultCategory }}">
                <input type="hidden" id="isSubUnitInput" name="is_sub_unit" value="{{ $isSubUnitVal }}">

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Kategori</label>
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-pink-200 bg-pink-50/40 text-xs font-bold text-slate-700 cursor-pointer">
                            <input type="radio" name="category_radio" value="group" {{ $defaultCategory === 'group' ? 'checked' : '' }} onchange="applyCategoryMode('group')" class="accent-rose-500">
                            <span>Grup</span>
                        </label>
                        <label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-pink-200 bg-pink-50/40 text-xs font-bold text-slate-700 cursor-pointer">
                            <input type="radio" name="category_radio" value="sub-unit" {{ $defaultCategory === 'sub-unit' ? 'checked' : '' }} onchange="applyCategoryMode('sub-unit')" class="accent-rose-500">
                            <span>Sub Unit</span>
                        </label>
                        <label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-pink-200 bg-pink-50/40 text-xs font-bold text-slate-700 cursor-pointer">
                            <input type="radio" name="category_radio" value="solo" {{ $defaultCategory === 'solo' ? 'checked' : '' }} onchange="applyCategoryMode('solo')" class="accent-rose-500">
                            <span>Solo</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label id="nameLabel" class="block text-xs font-bold text-slate-600 mb-1">
                        {{ $isSoloCategory ? 'Nama Artis Solo / Proyek Solo' : 'Nama Grup / Sub Unit' }}
                    </label>
                    <input type="text" id="nameInput" name="name" value="{{ old('name') }}" required
                        placeholder="{{ $isSoloCategory ? 'Contoh: Taeyeon atau Haechan' : 'Contoh: NCT 127 atau NCT DOJAEJUNG' }}"
                        class="w-full px-4 py-2 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Tanggal Debut</label>
                    <input type="date" id="createDebutDate" name="debut_date" value="{{ old('debut_date') }}" required
                        onchange="autoSuggestGenerationFromDate(this.value)"
                        class="w-full px-4 py-2 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">
                        Generasi (Gen) <span class="text-slate-400 font-normal">(Ketik sendiri atau langsung pilih)</span>
                    </label>
                    <input type="text"
                           id="createGenerationInput"
                           name="generation"
                           list="createGenerationOptions"
                           value="{{ old('generation') }}"
                           placeholder="Contoh: Gen 1 atau Gen 3..."
                           class="w-full px-4 py-2 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">

                    <datalist id="createGenerationOptions">
                        @foreach($genPresets as $preset)
                            <option value="{{ $preset }}">
                        @endforeach
                    </datalist>

                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span class="text-[11px] text-slate-400">Pilih langsung:</span>
                        @foreach($genPresets as $preset)
                            <button type="button"
                                    onclick="setCreateGenerationValue('{{ $preset }}')"
                                    class="px-3 py-1 rounded-full text-xs font-bold bg-pink-100 text-rose-600 hover:bg-rose-500 hover:text-white transition cursor-pointer">
                                {{ $preset }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">
                        Status <span class="text-slate-400 font-normal">(Pilih atau ketik sendiri)</span>
                    </label>
                    <input type="text"
                           id="createStatusInput"
                           name="status"
                           list="createStatusOptions"
                           value="{{ old('status', 'Masih Aktif') }}"
                           placeholder="Contoh: Masih Aktif, Bubar, atau Keluar Agensi..."
                           class="w-full px-4 py-2 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">

                    <datalist id="createStatusOptions">
                        @foreach($statusPresets as $st)
                            <option value="{{ $st }}">
                        @endforeach
                    </datalist>

                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span class="text-[11px] text-slate-400">Pilih cepat:</span>
                        @foreach($statusPresets as $st)
                            <button type="button"
                                    onclick="setCreateStatusValue('{{ $st }}')"
                                    class="px-3 py-1 rounded-full text-xs font-bold bg-pink-100 text-rose-600 hover:bg-rose-500 hover:text-white transition cursor-pointer">
                                {{ $st }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Foto (Upload File) <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="file" name="photo_file" accept="image/*"
                        class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200">
                </div>
            </div>

            <!-- 2. DAFTAR MEMBER / ARTIS -->
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b pb-2">
                    <h2 id="membersSectionTitle" class="text-sm font-bold text-slate-700 uppercase tracking-wider">
                        {{ $isSoloCategory ? 'Data Artis Solo' : 'Daftar Member / Artis' }}
                    </h2>
                    <button type="button" id="add-create-member-btn"
                        class="px-3 py-1.5 bg-pink-100 text-rose-600 hover:bg-pink-200 font-semibold rounded-xl text-xs transition cursor-pointer">
                        + Tambah Member
                    </button>
                </div>

                <div id="create-members-container" class="space-y-4">
                    <div class="create-member-item p-4 bg-pink-50/50 rounded-2xl border border-pink-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="create-member-label text-xs font-bold text-rose-600">Member 1</p>
                            <button type="button" onclick="removeCreateMember(this)"
                                class="text-xs font-semibold text-rose-500 hover:text-rose-700 cursor-pointer">
                                Hapus
                            </button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="create-stage-label block text-xs font-bold text-slate-600 mb-1">Nama Panggung Member 1</label>
                                <input type="text" name="artists[0][stage_name]" placeholder="Contoh: Karina"
                                    class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Posisi / Peran</label>
                                <input type="text" name="artists[0][position]" placeholder="Contoh: Leader, Main Dancer, Soloist"
                                    class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="artists[0][is_solo]" value="1" {{ $isSoloCategory ? 'checked' : '' }}
                                    class="create-solo-checkbox accent-rose-500 rounded">
                                <span>Tandai sebagai Solo</span>
                            </label>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Foto Member (Upload File) <span class="text-slate-400 font-normal">(Opsional)</span></label>
                            <input type="file" name="artists[0][photo_file]" accept="image/*"
                                class="w-full text-sm text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. DAFTAR ALBUM -->
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b pb-2">
                    <h2 class="text-sm font-bold text-slate-700 uppercase tracking-wider">Daftar Album</h2>
                    <button type="button" id="add-create-album-btn"
                        class="px-3 py-1.5 bg-pink-100 text-rose-600 hover:bg-pink-200 font-semibold rounded-xl text-xs transition cursor-pointer">
                        + Tambah Album
                    </button>
                </div>

                <div id="create-albums-container" class="space-y-4">
                    <div class="create-album-item p-4 bg-pink-50/50 rounded-2xl border border-pink-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="create-album-label text-xs font-bold text-rose-600">Album 1</p>
                            <button type="button" onclick="removeCreateAlbum(this)"
                                class="text-xs font-semibold text-rose-500 hover:text-rose-700 cursor-pointer">
                                Hapus
                            </button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Judul Album</label>
                                <input type="text" name="albums[0][title]" placeholder="Contoh: Perfume - The 1st Mini Album"
                                    class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Tipe Album <span class="text-slate-400 font-normal">(Pilih atau ketik sendiri)</span></label>
                                <input type="text" name="albums[0][type]" list="create-album-types-0" placeholder="Pilih atau ketik tipe album..."
                                    class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                                <datalist id="create-album-types-0">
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
                </div>
            </div>

            <!-- TOMBOL AKSI -->
            <div class="flex items-center gap-3 pt-4 border-t">
                <button type="submit" class="flex-1 bg-rose-500 text-white font-semibold py-2.5 rounded-xl text-sm hover:bg-rose-600 shadow cursor-pointer">Simpan Data</button>
                <a href="{{ route('kpop.index') }}" class="px-5 py-2.5 bg-pink-100 text-rose-600 font-semibold rounded-xl text-sm hover:bg-pink-200 text-center">Batal</a>
            </div>
        </form>
    </div>

    <datalist id="create-album-options-template">
        <option value="Studio Album">
        <option value="Mini Album (EP)">
        <option value="Single Album">
        <option value="Repackage Album">
        <option value="Special Album">
        <option value="Live Album">
    </datalist>

    <script>
        function getCurrentCategory() {
            const checked = document.querySelector('input[name="category_radio"]:checked');
            return checked ? checked.value : (document.getElementById('categoryInput')?.value || 'group');
        }

        function applyCategoryMode(category) {
            const catInput = document.getElementById('categoryInput');
            const subUnitInput = document.getElementById('isSubUnitInput');
            const nameLabel = document.getElementById('nameLabel');
            const nameInput = document.getElementById('nameInput');
            const membersSectionTitle = document.getElementById('membersSectionTitle');

            if (catInput) catInput.value = category;
            if (subUnitInput) subUnitInput.value = category === 'sub-unit' ? '1' : '0';

            if (category === 'solo') {
                if (nameLabel) nameLabel.textContent = 'Nama Artis Solo / Proyek Solo';
                if (nameInput) nameInput.placeholder = 'Contoh: Taeyeon atau Haechan';
                if (membersSectionTitle) membersSectionTitle.textContent = 'Data Artis Solo';

                document.querySelectorAll('.create-solo-checkbox').forEach(cb => {
                    cb.checked = true;
                });
            } else {
                if (nameLabel) nameLabel.textContent = 'Nama Grup / Sub Unit';
                if (nameInput) nameInput.placeholder = 'Contoh: NCT 127 atau NCT DOJAEJUNG';
                if (membersSectionTitle) membersSectionTitle.textContent = 'Daftar Member / Artis';
            }

            refreshCreateMembers();
        }

        function setCreateGenerationValue(val) {
            const input = document.getElementById('createGenerationInput');
            if (input) {
                input.value = val;
                input.focus();
            }
        }

        function setCreateStatusValue(val) {
            const input = document.getElementById('createStatusInput');
            if (input) {
                input.value = val;
                input.focus();
            }
        }

        function autoSuggestGenerationFromDate(dateStr) {
            const genInput = document.getElementById('createGenerationInput');
            if (!genInput || !dateStr) return;

            const year = parseInt(dateStr.split('-')[0], 10);
            if (!year) return;

            if (year < 2003) genInput.value = 'Gen 1';
            else if (year <= 2011) genInput.value = 'Gen 2';
            else if (year <= 2017) genInput.value = 'Gen 3';
            else if (year <= 2022) genInput.value = 'Gen 4';
            else genInput.value = 'Gen 5';
        }

        const createMembersContainer = document.getElementById('create-members-container');
        const createAlbumsContainer = document.getElementById('create-albums-container');
        let createMemberIdx = 1;
        let createAlbumIdx = 1;

        function refreshCreateMembers() {
            const isSoloMode = getCurrentCategory() === 'solo';
            const items = createMembersContainer.querySelectorAll('.create-member-item');

            items.forEach((item, idx) => {
                const label = item.querySelector('.create-member-label');
                const stageLabel = item.querySelector('.create-stage-label');
                const stageInput = item.querySelector('input[name*="[stage_name]"]');
                const posInput = item.querySelector('input[name*="[position]"]');
                const soloCheckbox = item.querySelector('.create-solo-checkbox');
                const fileInput = item.querySelector('input[type="file"]');

                if (label) {
                    label.textContent = isSoloMode ? `Artis Solo ${idx + 1}` : `Member ${idx + 1}`;
                }
                if (stageLabel) {
                    stageLabel.textContent = isSoloMode ? `Nama Panggung Solo ${idx + 1}` : `Nama Panggung Member ${idx + 1}`;
                }
                if (stageInput) stageInput.name = `artists[${idx}][stage_name]`;
                if (posInput) posInput.name = `artists[${idx}][position]`;
                if (soloCheckbox) {
                    soloCheckbox.name = `artists[${idx}][is_solo]`;
                    if (isSoloMode) soloCheckbox.checked = true;
                }
                if (fileInput) fileInput.name = `artists[${idx}][photo_file]`;
            });
        }

        document.getElementById('add-create-member-btn').addEventListener('click', function () {
            const idx = createMemberIdx++;
            const isSoloMode = getCurrentCategory() === 'solo';
            const num = createMembersContainer.querySelectorAll('.create-member-item').length + 1;

            const card = document.createElement('div');
            card.className = 'create-member-item p-4 bg-pink-50/50 rounded-2xl border border-pink-100 space-y-3';
            card.innerHTML = `
                <div class="flex items-center justify-between">
                    <p class="create-member-label text-xs font-bold text-rose-600">${isSoloMode ? `Artis Solo ${num}` : `Member ${num}`}</p>
                    <button type="button" onclick="removeCreateMember(this)" class="text-xs font-semibold text-rose-500 hover:text-rose-700 cursor-pointer">Hapus</button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="create-stage-label block text-xs font-bold text-slate-600 mb-1">${isSoloMode ? `Nama Panggung Solo ${num}` : `Nama Panggung Member ${num}`}</label>
                        <input type="text" name="artists[${idx}][stage_name]" placeholder="Contoh: Winter" class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Posisi / Peran</label>
                        <input type="text" name="artists[${idx}][position]" placeholder="Contoh: Main Vocalist" class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="artists[${idx}][is_solo]" value="1" ${isSoloMode ? 'checked' : ''} class="create-solo-checkbox accent-rose-500 rounded">
                        <span>Tandai sebagai Solo</span>
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Foto Member (Upload File) <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="file" name="artists[${idx}][photo_file]" accept="image/*" class="w-full text-sm text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200">
                </div>
            `;

            createMembersContainer.appendChild(card);
            refreshCreateMembers();
        });

        function removeCreateMember(button) {
            const items = createMembersContainer.querySelectorAll('.create-member-item');
            if (items.length <= 1) {
                button.closest('.create-member-item').querySelectorAll('input').forEach(i => {
                    if (i.type === 'checkbox') i.checked = getCurrentCategory() === 'solo';
                    else i.value = '';
                });
                return;
            }
            button.closest('.create-member-item').remove();
            refreshCreateMembers();
        }

        function refreshCreateAlbums() {
            const items = createAlbumsContainer.querySelectorAll('.create-album-item');
            items.forEach((item, idx) => {
                const label = item.querySelector('.create-album-label');
                const titleInput = item.querySelector('input[name*="[title]"]');
                const typeInput = item.querySelector('input[name*="[type]"]');
                const datalist = item.querySelector('datalist');
                const listId = `create-album-types-${idx}`;

                if (label) label.textContent = `Album ${idx + 1}`;
                if (titleInput) titleInput.name = `albums[${idx}][title]`;
                if (typeInput) {
                    typeInput.name = `albums[${idx}][type]`;
                    typeInput.setAttribute('list', listId);
                }
                if (datalist) datalist.id = listId;
            });
        }

        document.getElementById('add-create-album-btn').addEventListener('click', function () {
            const idx = createAlbumIdx++;
            const num = createAlbumsContainer.querySelectorAll('.create-album-item').length + 1;
            const listId = `create-album-types-${idx}`;
            const optionsHtml = document.getElementById('create-album-options-template').innerHTML;

            const card = document.createElement('div');
            card.className = 'create-album-item p-4 bg-pink-50/50 rounded-2xl border border-pink-100 space-y-3';
            card.innerHTML = `
                <div class="flex items-center justify-between">
                    <p class="create-album-label text-xs font-bold text-rose-600">Album ${num}</p>
                    <button type="button" onclick="removeCreateAlbum(this)" class="text-xs font-semibold text-rose-500 hover:text-rose-700 cursor-pointer">Hapus</button>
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

            createAlbumsContainer.appendChild(card);
            refreshCreateAlbums();
        });

        function removeCreateAlbum(button) {
            const items = createAlbumsContainer.querySelectorAll('.create-album-item');
            if (items.length <= 1) {
                button.closest('.create-album-item').querySelectorAll('input').forEach(i => i.value = '');
                return;
            }
            button.closest('.create-album-item').remove();
            refreshCreateAlbums();
        }
    </script>
</body>
</html>