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

        $item = $kpop ?? ($artist ?? ($group ?? ($data ?? null)));
        $routeParam = request()->route('kpop') ?? (request()->route('id') ?? request()->segment(2));
        $rawId = is_object($item) ? ($item->id ?? $routeParam) : ($routeParam ?? '');
        $itemId = is_object($rawId) ? ($rawId->id ?? '') : (string) $rawId;

        $categoryVal = old('category', is_object($item) ? ($item->category ?? ($item->kategori ?? ($item->type ?? 'Grup'))) : 'Grup');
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
                    $clean = ltrim(str_replace('\\', '/', trim($raw)), '/');
                    if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
                        $currentImgUrl = $clean;
                    } elseif (is_file(public_path($clean))) {
                        $currentImgUrl = asset($clean) . '?v=' . (filemtime(public_path($clean)) ?: time());
                    } elseif (is_file(public_path('uploads/' . basename($clean)))) {
                        $f = 'uploads/' . basename($clean);
                        $currentImgUrl = asset($f) . '?v=' . (filemtime(public_path($f)) ?: time());
                    }
                    break;
                }
            }
        }

        $normalizeMemberRow = function ($mRow) use ($arrGet) {
            if (is_object($mRow)) {
                $mRow = method_exists($mRow, 'toArray') ? $mRow->toArray() : (array) $mRow;
            }
            if (is_array($mRow)) {
                $mName = (string) $arrGet($mRow, ['name', 'stage_name', 'nama', 'member_name', 'artist_name'], '');
                $mRole = (string) $arrGet($mRow, ['role', 'position', 'posisi', 'peran'], '');
                $mSolo = !empty($mRow['is_solo']) || !empty($mRow['solo']) || ($arrGet($mRow, ['category'], '') === 'Solo');
                return [
                    'name' => $mName,
                    'role' => $mRole,
                    'is_solo' => $mSolo,
                ];
            }
            if (is_string($mRow) && trim($mRow) !== '') {
                return ['name' => trim($mRow), 'role' => '', 'is_solo' => false];
            }
            return null;
        };

        $initialMembers = old('members');
        if (!is_array($initialMembers)) {
            $initialMembers = [];
            $rawMembers = null;

            if (is_object($item)) {
                $attrs = method_exists($item, 'getAttributes') ? $item->getAttributes() : (array) $item;
                $rels = method_exists($item, 'getRelations') ? $item->getRelations() : [];
                $merged = array_merge($attrs, $rels);

                foreach ($merged as $key => $val) {
                    $lk = strtolower((string) $key);
                    if (str_contains($lk, 'member') || str_contains($lk, 'artist')) {
                        if ($val instanceof \Illuminate\Support\Collection) {
                            $val = $val->all();
                        }
                        if (!empty($val)) {
                            $rawMembers = $val;
                            break;
                        }
                    }
                }
            }

            if (is_string($rawMembers)) {
                $trimmed = trim($rawMembers);
                $decoded = json_decode($trimmed, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $rawMembers = $decoded;
                } else {
                    foreach (preg_split('/[,;\n]+/', $trimmed) as $part) {
                        $row = $normalizeMemberRow($part);
                        if ($row && $row['name'] !== '') {
                            $initialMembers[] = $row;
                        }
                    }
                }
            }

            if (is_array($rawMembers) && empty($initialMembers)) {
                foreach ($rawMembers as $mRow) {
                    $row = $normalizeMemberRow($mRow);
                    if ($row && ($row['name'] !== '' || $row['role'] !== '')) {
                        $initialMembers[] = $row;
                    }
                }
            }

            if (empty($initialMembers) && $itemId !== '') {
                foreach (\Illuminate\Support\Facades\Schema::getTableListing() as $tbl) {
                    if ((str_contains($tbl, 'member') || str_contains($tbl, 'artist')) && \Illuminate\Support\Facades\Schema::hasTable($tbl)) {
                        $fk = null;
                        foreach (['kpop_id', 'group_id', 'artist_id', 'parent_id'] as $col) {
                            if (\Illuminate\Support\Facades\Schema::hasColumn($tbl, $col)) {
                                $fk = $col;
                                break;
                            }
                        }
                        if ($fk) {
                            $rows = \Illuminate\Support\Facades\DB::table($tbl)->where($fk, $itemId)->get();
                            foreach ($rows as $r) {
                                $row = $normalizeMemberRow($r);
                                if ($row && ($row['name'] !== '' || $row['role'] !== '')) {
                                    $initialMembers[] = $row;
                                }
                            }
                            if (!empty($initialMembers)) {
                                break;
                            }
                        }
                    }
                }
            }

            if (empty($initialMembers)) {
                $initialMembers[] = ['name' => '', 'role' => '', 'is_solo' => false];
            }
        }

        $normalizeAlbumRow = function ($aRow) use ($arrGet) {
            if (is_object($aRow)) {
                $aRow = method_exists($aRow, 'toArray') ? $aRow->toArray() : (array) $aRow;
            }
            if (is_array($aRow)) {
                $aTitle = (string) $arrGet($aRow, ['title', 'name', 'judul', 'album_title'], '');
                $aType = (string) $arrGet($aRow, ['type', 'album_type', 'tipe', 'format'], '');
                return [
                    'title' => $aTitle,
                    'type' => $aType,
                ];
            }
            if (is_string($aRow) && trim($aRow) !== '') {
                return ['title' => trim($aRow), 'type' => ''];
            }
            return null;
        };

        $initialAlbums = old('albums');
        if (!is_array($initialAlbums)) {
            $initialAlbums = [];
            $rawAlbums = null;

            if (is_object($item)) {
                $attrs = method_exists($item, 'getAttributes') ? $item->getAttributes() : (array) $item;
                $rels = method_exists($item, 'getRelations') ? $item->getRelations() : [];
                $merged = array_merge($attrs, $rels);

                foreach ($merged as $key => $val) {
                    $lk = strtolower((string) $key);
                    if (str_contains($lk, 'album') || str_contains($lk, 'discograph')) {
                        if ($val instanceof \Illuminate\Support\Collection) {
                            $val = $val->all();
                        }
                        if (!empty($val)) {
                            $rawAlbums = $val;
                            break;
                        }
                    }
                }
            }

            if (is_string($rawAlbums)) {
                $trimmedA = trim($rawAlbums);
                $decodedA = json_decode($trimmedA, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decodedA)) {
                    $rawAlbums = $decodedA;
                } else {
                    foreach (preg_split('/[,;\n]+/', $trimmedA) as $partA) {
                        $rowA = $normalizeAlbumRow($partA);
                        if ($rowA && $rowA['title'] !== '') {
                            $initialAlbums[] = $rowA;
                        }
                    }
                }
            }

            if (is_array($rawAlbums) && empty($initialAlbums)) {
                foreach ($rawAlbums as $aRow) {
                    $rowA = $normalizeAlbumRow($aRow);
                    if ($rowA && ($rowA['title'] !== '' || $rowA['type'] !== '')) {
                        $initialAlbums[] = $rowA;
                    }
                }
            }

            if (empty($initialAlbums) && $itemId !== '') {
                foreach (\Illuminate\Support\Facades\Schema::getTableListing() as $tbl) {
                    if (str_contains($tbl, 'album') && \Illuminate\Support\Facades\Schema::hasTable($tbl)) {
                        $fk = null;
                        foreach (['kpop_id', 'group_id', 'artist_id', 'parent_id'] as $col) {
                            if (\Illuminate\Support\Facades\Schema::hasColumn($tbl, $col)) {
                                $fk = $col;
                                break;
                            }
                        }
                        if ($fk) {
                            $rows = \Illuminate\Support\Facades\DB::table($tbl)->where($fk, $itemId)->get();
                            foreach ($rows as $r) {
                                $rowA = $normalizeAlbumRow($r);
                                if ($rowA && ($rowA['title'] !== '' || $rowA['type'] !== '')) {
                                    $initialAlbums[] = $rowA;
                                }
                            }
                            if (!empty($initialAlbums)) {
                                break;
                            }
                        }
                    }
                }
            }

            if (empty($initialAlbums)) {
                $initialAlbums[] = ['title' => '', 'type' => ''];
            }
        }

        $jsonMembers = json_encode(array_values($initialMembers), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        $jsonAlbums = json_encode(array_values($initialAlbums), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    @endphp

    <div class="max-w-3xl mx-auto bg-white p-8 rounded-2xl shadow border border-pink-200 space-y-6">
        <div class="flex items-start justify-between gap-4 border-b border-pink-100 pb-4">
            <div>
                <h1 class="text-2xl font-black text-rose-600">Edit Data K-Pop</h1>
                <p class="text-xs text-slate-500 mt-1">Perbarui informasi grup, sub unit, atau solois, daftar member/artis, serta album SM Entertainment.</p>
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
                    <label class="block text-xs font-bold text-slate-700 mb-2">Kategori</label>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @foreach(['Grup', 'Sub Unit', 'Solo'] as $cat)
                            @php $checkedCat = strtolower((string) $categoryVal) === strtolower($cat); @endphp
                            <label class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border text-xs font-bold cursor-pointer transition {{ $checkedCat ? 'border-rose-400 bg-rose-50/60 text-rose-600' : 'border-pink-200 bg-white text-slate-600 hover:bg-pink-50' }}">
                                <input type="radio" name="category" value="{{ $cat }}" {{ $checkedCat ? 'checked' : '' }} class="accent-rose-600">
                                <span>{{ $cat }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Grup / Sub Unit</label>
                    <input type="text" name="name" value="{{ $nameVal }}" placeholder="Contoh: NCT 127 atau NCT DOJAEJUNG" required
                           class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Debut</label>
                    <input type="date" name="debut_date" value="{{ $debutVal }}"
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
                        Foto (Upload File) <span class="font-normal text-slate-400">(Opsional)</span>
                    </label>
                    <div class="flex items-center gap-3">
                        @if($currentImgUrl)
                            <img id="mainPhotoPreview" src="{{ $currentImgUrl }}" alt="Foto" class="w-11 h-11 rounded-xl object-cover border border-pink-200 shrink-0">
                        @endif
                        <input type="file" name="image" accept="image/*" onchange="previewMainPhoto(this)"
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
        const initialMembers = JSON.parse(`{!! $jsonMembers !!}`);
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
                    img.className = 'w-11 h-11 rounded-xl object-cover border border-pink-200 shrink-0';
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

            const nameVal = escapeHtml(data.name || '');
            const roleVal = escapeHtml(data.role || '');
            const soloChecked = data.is_solo ? 'checked' : '';

            card.innerHTML = `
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
                        <input type="text" name="members[${idx}][name]" value="${nameVal}" placeholder="Contoh: Karina"
                               class="w-full px-3.5 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Posisi / Peran</label>
                        <input type="text" name="members[${idx}][role]" value="${roleVal}" placeholder="Contoh: Leader, Main Dancer, Soloist"
                               class="w-full px-3.5 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                    </div>
                </div>
                <div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="members[${idx}][is_solo]" value="1" ${soloChecked} class="accent-rose-600 rounded">
                        <span>Tandai sebagai Solo</span>
                    </label>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">
                        Foto Member (Upload File) <span class="font-normal text-slate-400">(Opsional)</span>
                    </label>
                    <input type="file" name="members[${idx}][photo]" accept="image/*"
                           class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200 cursor-pointer">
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

            const titleVal = escapeHtml(data.title || '');
            const typeVal = escapeHtml(data.type || '');

            card.innerHTML = `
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

        (initialMembers.length ? initialMembers : [{}]).forEach(m => addMemberCard(m));
        (initialAlbums.length ? initialAlbums : [{}]).forEach(a => addAlbumCard(a));
    </script>
</body>
</html>