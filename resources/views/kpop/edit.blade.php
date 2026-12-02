<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data K-Pop - SM Entertainment</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen py-10 px-4">
    @php
        $arrGet = function ($arr, array $keys, $default = '') {
            if (!is_array($arr)) {
                return $default;
            }
            foreach ($keys as $k) {
                if (array_key_exists($k, $arr) && $arr[$k] !== null && $arr[$k] !== '') {
                    return $arr[$k];
                }
            }
            return $default;
        };

        $resolvePhotoUrl = function ($raw) {
            if (!is_string($raw) || trim($raw) === '') {
                return '';
            }
            $t = trim($raw);
            if (str_starts_with($t, 'http://') || str_starts_with($t, 'https://') || str_starts_with($t, 'data:image')) {
                return $t;
            }
            $clean = ltrim(str_replace('\\', '/', $t), '/');
            if (is_file(public_path($clean))) {
                $ver = filemtime(public_path($clean)) ?: time();
                return asset($clean) . '?v=' . $ver;
            }
            if (is_file(public_path('uploads/' . basename($clean)))) {
                $rel = 'uploads/' . basename($clean);
                $ver = filemtime(public_path($rel)) ?: time();
                return asset($rel) . '?v=' . $ver;
            }
            return asset($clean);
        };

        $item = $kpop ?? ($artist ?? ($group ?? ($data ?? null)));
        $routeParam = request()->route('kpop') ?? (request()->route('id') ?? request()->segment(2));
        $rawId = is_object($item) ? ($item->id ?? $routeParam) : ($routeParam ?? '');
        $itemId = is_object($rawId) ? ($rawId->id ?? '') : (string) $rawId;

        $isSubUnitVal = old('is_sub_unit', is_object($item) ? ((bool) ($item->is_sub_unit ?? false) ? '1' : '0') : '0');
        $nameVal = old('name', is_object($item) ? ($item->name ?? ($item->nama ?? ($item->title ?? ''))) : '');

        $rawDebut = old('debut_date', is_object($item) ? ($item->debut_date ?? ($item->debut ?? '')) : '');
        $debutVal = $rawDebut;
        if (is_string($rawDebut) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $rawDebut, $m)) {
            $debutVal = $m[1] . '-' . $m[2] . '-' . $m[3];
        }

        $genVal = old('generation', is_object($item) ? ($item->generation ?? ($item->generasi ?? '')) : '');
        $statusVal = old('status', is_object($item) ? ($item->status ?? 'Masih Aktif') : 'Masih Aktif');

        $currentImgUrl = null;
        if (is_object($item)) {
            foreach (['image', 'photo', 'cover', 'logo', 'thumbnail', 'avatar'] as $col) {
                $raw = $item->{$col} ?? null;
                if (is_string($raw) && trim($raw) !== '') {
                    $resolved = $resolvePhotoUrl($raw);
                    if ($resolved !== '') {
                        $currentImgUrl = $resolved;
                    }
                    break;
                }
            }
        }

        $normalizeArtistRow = function ($mRow) use ($arrGet, $resolvePhotoUrl) {
            if (is_object($mRow)) {
                $mRow = method_exists($mRow, 'toArray') ? $mRow->toArray() : (array) $mRow;
            }
            if (is_array($mRow)) {
                $mId = $arrGet($mRow, ['id'], '');
                $mStage = (string) $arrGet($mRow, ['stage_name', 'name', 'nama', 'member_name', 'artist_name'], '');
                $mBirth = (string) $arrGet($mRow, ['birth_name'], $mStage);
                $mPos = (string) $arrGet($mRow, ['position', 'role', 'posisi', 'peran'], '');
                $mRawPhoto = (string) $arrGet($mRow, ['photo', 'photo_url', 'image'], '');
                $mPhotoUrl = $resolvePhotoUrl($mRawPhoto);
                $mSolo = !empty($mRow['is_solo']) || !empty($mRow['solo']) || ($arrGet($mRow, ['category'], '') === 'Solo');
                return [
                    'id' => $mId !== '' ? (int) $mId : null,
                    'stage_name' => $mStage,
                    'birth_name' => $mBirth,
                    'position' => $mPos,
                    'photo' => $mRawPhoto,
                    'photo_url' => $mPhotoUrl,
                    'is_solo' => $mSolo,
                ];
            }
            if (is_string($mRow) && trim($mRow) !== '') {
                $t = trim($mRow);
                return ['id' => null, 'stage_name' => $t, 'birth_name' => $t, 'position' => '', 'photo' => '', 'photo_url' => '', 'is_solo' => false];
            }
            return null;
        };

        $initialArtists = old('artists');
        if (!is_array($initialArtists)) {
            $initialArtists = [];
            $rawArtists = null;

            if (is_object($item) && isset($item->artists)) {
                $val = $item->artists;
                if ($val instanceof \Illuminate\Support\Collection) {
                    $val = $val->all();
                }
                if (!empty($val)) {
                    $rawArtists = $val;
                }
            }

            if (is_array($rawArtists)) {
                foreach ($rawArtists as $mRow) {
                    $row = $normalizeArtistRow($mRow);
                    if ($row && ($row['stage_name'] !== '' || $row['position'] !== '')) {
                        $initialArtists[] = $row;
                    }
                }
            }

            if (empty($initialArtists)) {
                $initialArtists[] = ['id' => null, 'stage_name' => '', 'birth_name' => '', 'position' => '', 'photo' => '', 'photo_url' => '', 'is_solo' => false];
            }
        }

        $normalizeAlbumRow = function ($aRow) use ($arrGet) {
            if (is_object($aRow)) {
                $aRow = method_exists($aRow, 'toArray') ? $aRow->toArray() : (array) $aRow;
            }
            if (is_array($aRow)) {
                $aId = $arrGet($aRow, ['id'], '');
                $aTitle = (string) $arrGet($aRow, ['title', 'name', 'judul', 'album_title'], '');
                $aType = (string) $arrGet($aRow, ['type', 'album_type', 'tipe', 'format'], '');
                return [
                    'id' => $aId !== '' ? (int) $aId : null,
                    'title' => $aTitle,
                    'type' => $aType,
                ];
            }
            if (is_string($aRow) && trim($aRow) !== '') {
                return ['id' => null, 'title' => trim($aRow), 'type' => ''];
            }
            return null;
        };

        $initialAlbums = old('albums');
        if (!is_array($initialAlbums)) {
            $initialAlbums = [];
            $rawAlbums = null;

            if (is_object($item) && isset($item->albums)) {
                $val = $item->albums;
                if ($val instanceof \Illuminate\Support\Collection) {
                    $val = $val->all();
                }
                if (!empty($val)) {
                    $rawAlbums = $val;
                }
            }

            if (is_array($rawAlbums)) {
                foreach ($rawAlbums as $aRow) {
                    $rowA = $normalizeAlbumRow($aRow);
                    if ($rowA && ($rowA['title'] !== '' || $rowA['type'] !== '')) {
                        $initialAlbums[] = $rowA;
                    }
                }
            }

            if (empty($initialAlbums)) {
                $initialAlbums[] = ['id' => null, 'title' => '', 'type' => ''];
            }
        }

        $jsonArtists = json_encode(array_values($initialArtists), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        $jsonAlbums = json_encode(array_values($initialAlbums), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    @endphp

    <div class="max-w-3xl mx-auto bg-white p-8 rounded-2xl shadow border border-pink-200 space-y-6">
        <div class="flex items-start justify-between gap-4 border-b border-pink-100 pb-4">
            <div>
                <h1 class="text-2xl font-black text-rose-600">Edit Data K-Pop</h1>
                <p class="text-xs text-slate-500 mt-1">Data lama sudah terisi otomatis—tinggal tambah atau ubah bagian yang kamu mau saja.</p>
            </div>
            <a href="{{ route('kpop.index') }}"
               class="px-4 py-2 rounded-xl bg-pink-100 hover:bg-pink-200 text-rose-700 text-xs font-bold transition shrink-0">
                Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 p-3 rounded-xl text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ $itemId !== '' ? route('kpop.update', $itemId) : url('/kpop') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 border-b border-pink-100 pb-2">
                    Informasi Grup / Sub Unit / Solo
                </h2>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">Jenis Entri</label>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <label class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border text-xs font-bold cursor-pointer transition {{ (string) $isSubUnitVal === '0' ? 'border-rose-400 bg-rose-50/60 text-rose-600' : 'border-pink-200 bg-white text-slate-600 hover:bg-pink-50' }}">
                            <input type="radio" name="is_sub_unit" value="0" {{ (string) $isSubUnitVal === '0' ? 'checked' : '' }} class="accent-rose-600">
                            <span>Grup / Solo</span>
                        </label>
                        <label class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border text-xs font-bold cursor-pointer transition {{ (string) $isSubUnitVal === '1' ? 'border-rose-400 bg-rose-50/60 text-rose-600' : 'border-pink-200 bg-white text-slate-600 hover:bg-pink-50' }}">
                            <input type="radio" name="is_sub_unit" value="1" {{ (string) $isSubUnitVal === '1' ? 'checked' : '' }} class="accent-rose-600">
                            <span>Sub Unit</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Grup / Sub Unit / Solo</label>
                    <input type="text" name="name" value="{{ $nameVal }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Debut</label>
                    <input type="date" name="debut_date" value="{{ $debutVal }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm text-slate-700">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Generasi (Gen) <span class="font-normal text-slate-400">(Ketik sendiri atau langsung pilih)</span>
                    </label>
                    <input type="text" id="generationInput" name="generation" value="{{ $genVal }}" placeholder="Contoh: Gen 1 atau Gen 3..."
                           class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span class="text-[11px] text-slate-400">Pilih langsung:</span>
                        @foreach(['Gen 1', 'Gen 2', 'Gen 3', 'Gen 4', 'Gen 5'] as $genOpt)
                            <button type="button" onclick="setGeneration('{{ $genOpt }}')"
                                    class="px-3 py-1 rounded-full bg-pink-100 hover:bg-pink-200 text-rose-600 text-xs font-bold transition cursor-pointer">
                                {{ $genOpt }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Status <span class="font-normal text-slate-400">(Pilih atau ketik sendiri)</span>
                    </label>
                    <input type="text" id="statusInput" name="status" value="{{ $statusVal }}" placeholder="Masih Aktif"
                           class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span class="text-[11px] text-slate-400">Pilih cepat:</span>
                        @foreach(['Masih Aktif', 'Bubar', 'Keluar Agensi'] as $stOpt)
                            <button type="button" onclick="setStatus('{{ $stOpt }}')"
                                    class="px-3 py-1 rounded-full bg-pink-100 hover:bg-pink-200 text-rose-600 text-xs font-bold transition cursor-pointer">
                                {{ $stOpt }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Foto (Upload File) <span class="font-normal text-slate-400">(Kosongkan jika pakai foto lama)</span>
                    </label>
                    <div class="flex items-center gap-3">
                        @if($currentImgUrl)
                            <img id="mainPhotoPreview" src="{{ $currentImgUrl }}" alt="Foto" class="w-12 h-12 rounded-xl object-cover border border-pink-200 shrink-0">
                        @endif
                        <input type="file" name="photo_file" accept="image/*" onchange="previewMainPhoto(this)"
                               class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200 cursor-pointer">
                    </div>
                </div>
            </div>

            <div class="space-y-3 pt-2">
                <div class="flex items-center justify-between border-b border-pink-100 pb-2">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Daftar Member / Artis</h2>
                    <button type="button" onclick="addMemberCard()"
                            class="px-3.5 py-1.5 rounded-xl bg-pink-100 hover:bg-pink-200 text-rose-600 text-xs font-bold transition cursor-pointer">
                        + Tambah Member
                    </button>
                </div>

                <div id="membersContainer" class="space-y-3"></div>
            </div>

            <div class="space-y-3 pt-2">
                <div class="flex items-center justify-between border-b border-pink-100 pb-2">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Daftar Album</h2>
                    <button type="button" onclick="addAlbumCard()"
                            class="px-3.5 py-1.5 rounded-xl bg-pink-100 hover:bg-pink-200 text-rose-600 text-xs font-bold transition cursor-pointer">
                        + Tambah Album
                    </button>
                </div>

                <div id="albumsContainer" class="space-y-3"></div>
            </div>

            <div class="flex items-center gap-3 pt-3">
                <button type="submit"
                        class="flex-1 bg-rose-500 hover:bg-rose-600 text-white font-bold py-3 rounded-xl text-sm shadow transition cursor-pointer">
                    Simpan Perubahan
                </button>
                <a href="{{ route('kpop.index') }}"
                   class="px-6 py-3 bg-pink-100 hover:bg-pink-200 text-rose-600 font-bold rounded-xl text-sm text-center transition">
                    Batal
                </a>
            </div>
        </form>
    </div>

    <script>
        const initialArtists = JSON.parse(`{!! $jsonArtists !!}`);
        const initialAlbums = JSON.parse(`{!! $jsonAlbums !!}`);
        let memberIndex = 0;
        let albumIndex = 0;

        function setGeneration(val) {
            const el = document.getElementById('generationInput');
            if (el) el.value = val;
        }

        function setStatus(val) {
            const el = document.getElementById('statusInput');
            if (el) el.value = val;
        }

        function previewMainPhoto(input) {
            if (!input.files || !input.files[0]) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                let img = document.getElementById('mainPhotoPreview');
                if (!img) {
                    img = document.createElement('img');
                    img.id = 'mainPhotoPreview';
                    img.alt = 'Foto';
                    img.className = 'w-12 h-12 rounded-xl object-cover border border-pink-200 shrink-0';
                    input.parentElement.prepend(img);
                }
                img.src = e.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        }

        function previewMemberPhoto(input, idx) {
            if (!input.files || !input.files[0]) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                let img = document.getElementById(`memberPhotoPreview_${idx}`);
                if (!img) {
                    img = document.createElement('img');
                    img.id = `memberPhotoPreview_${idx}`;
                    img.alt = 'Foto Member';
                    img.className = 'w-11 h-11 rounded-full object-cover border border-pink-200 shrink-0';
                    input.parentElement.prepend(img);
                }
                img.src = e.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function addMemberCard(data = {}) {
            const idx = memberIndex++;
            const container = document.getElementById('membersContainer');
            const card = document.createElement('div');
            card.className = 'p-4 rounded-2xl bg-pink-50/60 border border-pink-100 space-y-3 member-card';

            const idVal = data.id ? escapeHtml(data.id) : '';
            const nameVal = escapeHtml(data.stage_name || data.name || '');
            const birthVal = escapeHtml(data.birth_name || '');
            const roleVal = escapeHtml(data.position || data.role || '');
            const photoUrlVal = escapeHtml(data.photo_url || '');
            const soloChecked = data.is_solo ? 'checked' : '';
            const previewHtml = photoUrlVal
                ? `<img id="memberPhotoPreview_${idx}" src="${photoUrlVal}" alt="${nameVal || 'Foto Member'}" class="w-11 h-11 rounded-full object-cover border border-pink-200 shrink-0">`
                : '';

            card.innerHTML = `
                <input type="hidden" name="artists[${idx}][id]" value="${idVal}">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-rose-600 member-title">Member ${container.children.length + 1}</span>
                    <button type="button" onclick="removeCard(this, 'member')"
                            class="text-xs font-semibold text-rose-500 hover:text-rose-700 cursor-pointer">
                        Hapus
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Panggung Member <span class="member-num">${container.children.length + 1}</span></label>
                        <input type="text" name="artists[${idx}][stage_name]" value="${nameVal}" placeholder="Contoh: Karina"
                               class="w-full px-3.5 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Posisi / Peran</label>
                        <input type="text" name="artists[${idx}][position]" value="${roleVal}" placeholder="Contoh: Leader, Main Dancer"
                               class="w-full px-3.5 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Asli (Opsional)</label>
                    <input type="text" name="artists[${idx}][birth_name]" value="${birthVal}" placeholder="Nama asli member"
                           class="w-full px-3.5 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                </div>
                <div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="artists[${idx}][is_solo]" value="1" ${soloChecked} class="accent-rose-600 rounded">
                        <span>Tandai sebagai Solo</span>
                    </label>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">
                        Foto Member (Upload File) <span class="font-normal text-slate-400">(Kosongkan jika pakai foto lama)</span>
                    </label>
                    <div class="flex items-center gap-3">
                        ${previewHtml}
                        <input type="file" name="artists[${idx}][photo_file]" accept="image/*" onchange="previewMemberPhoto(this, ${idx})"
                               class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200 cursor-pointer">
                    </div>
                </div>
            `;
            container.appendChild(card);
            reindexMembers();
        }

        function addAlbumCard(data = {}) {
            const idx = albumIndex++;
            const container = document.getElementById('albumsContainer');
            const card = document.createElement('div');
            card.className = 'p-4 rounded-2xl bg-pink-50/60 border border-pink-100 space-y-3 album-card';

            const idVal = data.id ? escapeHtml(data.id) : '';
            const titleVal = escapeHtml(data.title || '');
            const typeVal = escapeHtml(data.type || '');

            card.innerHTML = `
                <input type="hidden" name="albums[${idx}][id]" value="${idVal}">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-rose-600 album-title">Album ${container.children.length + 1}</span>
                    <button type="button" onclick="removeCard(this, 'album')"
                            class="text-xs font-semibold text-rose-500 hover:text-rose-700 cursor-pointer">
                        Hapus
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Judul Album</label>
                        <input type="text" name="albums[${idx}][title]" value="${titleVal}" placeholder="Contoh: Perfume - The 1st Mini Album"
                               class="w-full px-3.5 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                            Tipe Album <span class="font-normal text-slate-400">(Pilih atau ketik sendiri)</span>
                        </label>
                        <input type="text" name="albums[${idx}][type]" value="${typeVal}" placeholder="Pilih atau ketik tipe album..."
                               class="w-full px-3.5 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                </div>
            `;
            container.appendChild(card);
            reindexAlbums();
        }

        function removeCard(btn, kind) {
            const card = btn.closest(kind === 'member' ? '.member-card' : '.album-card');
            if (!card) return;
            card.remove();
            if (kind === 'member') reindexMembers();
            else reindexAlbums();
        }

        function reindexMembers() {
            document.querySelectorAll('#membersContainer .member-card').forEach((card, i) => {
                const title = card.querySelector('.member-title');
                const num = card.querySelector('.member-num');
                if (title) title.textContent = `Member ${i + 1}`;
                if (num) num.textContent = i + 1;
            });
        }

        function reindexAlbums() {
            document.querySelectorAll('#albumsContainer .album-card').forEach((card, i) => {
                const title = card.querySelector('.album-title');
                if (title) title.textContent = `Album ${i + 1}`;
            });
        }

        (initialArtists.length ? initialArtists : [{}]).forEach(m => addMemberCard(m));
        (initialAlbums.length ? initialAlbums : [{}]).forEach(a => addAlbumCard(a));
    </script>
</body>
</html>