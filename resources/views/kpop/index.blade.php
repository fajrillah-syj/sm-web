<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SM Entertainment - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen py-10 px-4">
    @php
        $getGenerationLabel = function ($group) {
            if (!empty($group->generation)) {
                return trim((string) $group->generation);
            }
            $debutDate = $group->debut_date ?? null;
            if (empty($debutDate)) {
                return 'Gen Tidak Diketahui';
            }
            $year = (int) date('Y', strtotime((string) $debutDate));
            if ($year <= 0) {
                return 'Gen Tidak Diketahui';
            }
            if ($year < 2003) {
                return 'Gen 1';
            }
            if ($year <= 2011) {
                return 'Gen 2';
            }
            if ($year <= 2017) {
                return 'Gen 3';
            }
            if ($year <= 2022) {
                return 'Gen 4';
            }
            return 'Gen 5';
        };

        $getStatusBadgeStyle = function ($status) {
            $normalized = strtolower(trim((string) ($status ?: 'Masih Aktif')));
            if (str_contains($normalized, 'bubar')) {
                return 'bg-red-100 text-red-700';
            }
            if (str_contains($normalized, 'keluar')) {
                return 'bg-amber-100 text-amber-700';
            }
            return 'bg-emerald-100 text-emerald-700';
        };

        $allSortedEntries = $agencies->flatMap(function ($agency) use ($getGenerationLabel, $getStatusBadgeStyle) {
            return $agency->groups->map(function ($group) use ($agency, $getGenerationLabel, $getStatusBadgeStyle) {
                $group->agency_name = $agency->name ?? 'SM Entertainment';
                $group->generation_label = $getGenerationLabel($group);
                $group->status_label = !empty($group->status) ? trim((string) $group->status) : 'Masih Aktif';
                $group->status_badge_class = $getStatusBadgeStyle($group->status_label);
                $group->is_sub_unit_flag = (bool) ($group->is_sub_unit ?? false);
                $group->debut_timestamp = !empty($group->debut_date) ? strtotime((string) $group->debut_date) : PHP_INT_MAX;
                return $group;
            });
        })->sortBy('debut_timestamp')->values();

        $sortedGroups = $allSortedEntries->filter(fn($item) => !$item->is_sub_unit_flag)->values();
        $sortedSubUnits = $allSortedEntries->filter(fn($item) => $item->is_sub_unit_flag)->values();

        $allArtists = $allSortedEntries->flatMap(function ($group) {
            return $group->artists->map(function ($artist) use ($group) {
                $artist->group_name = $group->name;
                $artist->group_id = $group->id;
                $artist->agency_name = $group->agency_name;
                $artist->generation_label = $group->generation_label;
                $artist->status_label = $group->status_label;
                $artist->is_sub_unit_flag = $group->is_sub_unit_flag;
                return $artist;
            });
        });
    @endphp

    <div class="max-w-6xl mx-auto space-y-7">
        
        <!-- Header Dashboard: Judul di Kiri + Profil & Titik Tiga di Kanan -->
        <div class="flex flex-wrap justify-between items-center gap-4 bg-white p-6 rounded-2xl shadow border border-pink-200">
            <div>
                <h1 class="text-2xl font-black text-rose-600">SM Entertainment Database</h1>
                <p class="text-xs text-slate-500 mt-0.5">Daftar grup, sub unit, artis, album, dan member.</p>
            </div>

            <div class="flex items-center gap-2.5">
                @auth
                <a href="{{ route('users.edit', auth()->id()) }}" class="flex items-center gap-2 bg-pink-100 hover:bg-pink-200 p-1.5 pr-3.5 rounded-full transition" title="Pengaturan Akun">
                    <div class="w-9 h-9 rounded-full bg-rose-500 text-white font-bold flex items-center justify-center text-sm shadow overflow-hidden">
                        @if(auth()->user()->avatar)
                            <img src="{{ auth()->user()->avatar }}" alt="Avatar" class="w-full h-full object-cover">
                        @else
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        @endif
                    </div>
                    <span class="text-xs font-semibold text-rose-700 hidden sm:inline">{{ auth()->user()->name }}</span>
                </a>
                @endauth

                <!-- Dropdown Titik Tiga di Sebelah Kanan Pinggir Profil -->
                <div class="relative">
                    <button type="button"
                            id="kpopMenuBtn"
                            onclick="toggleKpopMenu(event)"
                            aria-label="Menu Aksi"
                            class="w-10 h-10 rounded-full bg-pink-50 hover:bg-pink-100 active:scale-95 border border-pink-200 text-rose-600 flex items-center justify-center transition cursor-pointer shadow-2xs">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                            <circle cx="12" cy="5" r="2"/>
                            <circle cx="12" cy="12" r="2"/>
                            <circle cx="12" cy="19" r="2"/>
                        </svg>
                    </button>

                    <div id="kpopDropdownMenu"
                         class="hidden absolute right-0 mt-2.5 w-64 bg-white rounded-2xl shadow-xl border border-pink-200 p-2 z-40">
                        <div class="px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                            Kelola Database
                        </div>

                        <a href="{{ route('kpop.create') }}"
                           class="group flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-pink-50 transition">
                            <span class="w-8 h-8 rounded-full bg-rose-500 text-white flex items-center justify-center font-bold text-base leading-none shadow-2xs group-hover:scale-105 transition">
                                +
                            </span>
                            <div class="flex flex-col">
                                <span class="text-xs font-extrabold text-slate-800 group-hover:text-rose-600 transition">Add New Grup</span>
                                <span class="text-[10px] text-slate-400">Tambah grup utama, member &amp; album</span>
                            </div>
                        </a>

                        <a href="{{ route('kpop.create', ['type' => 'sub-unit']) }}"
                           class="group flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-pink-50 transition mt-0.5">
                            <span class="w-8 h-8 rounded-full bg-pink-100 text-rose-600 border border-pink-200 flex items-center justify-center font-bold text-base leading-none group-hover:bg-rose-500 group-hover:text-white group-hover:border-rose-500 group-hover:scale-105 transition">
                                +
                            </span>
                            <div class="flex flex-col">
                                <span class="text-xs font-extrabold text-slate-800 group-hover:text-rose-600 transition">Add Sub Unit</span>
                                <span class="text-[10px] text-slate-400">Tambah sub unit baru lengkap</span>
                            </div>
                        </a>

                        <div class="border-t border-pink-100 my-2"></div>

                        <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Yakin mau logout?')">
                            @csrf
                            <button type="submit"
                                    class="w-full group flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-rose-50 transition cursor-pointer text-left">
                                <span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center group-hover:bg-rose-600 group-hover:text-white transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1"/>
                                    </svg>
                                </span>
                                <div class="flex flex-col">
                                    <span class="text-xs font-extrabold text-rose-600 group-hover:text-rose-700 transition">Logout</span>
                                    <span class="text-[10px] text-rose-400">Keluar dari sesi akun saat ini</span>
                                </div>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Judul Bagian -> Kotak Pencarian Panjang -> Tab Grup, Sub Unit & Artis -->
        <div class="space-y-3">
            <h2 class="text-lg font-bold text-slate-700">Daftar Grup, Sub Unit &amp; Artis SM Entertainment</h2>

            <!-- Kotak Pencarian Memanjang -->
            <div class="relative w-full">
                <input type="text"
                       id="kpopSearchInput"
                       oninput="applyKpopSearch()"
                       placeholder="Cari nama grup, sub unit, member, posisi, generasi, atau status..."
                       class="w-full pl-4 pr-10 py-2.5 rounded-2xl bg-white border border-pink-200 text-sm text-slate-700 placeholder-slate-400 focus:outline-none focus:border-rose-500 shadow-xs">
                <button type="button"
                        id="clearSearchBtn"
                        onclick="clearKpopSearch()"
                        title="Hapus pencarian"
                        class="hidden absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 text-sm font-bold cursor-pointer">
                    &times;
                </button>
            </div>

            <!-- Switcher Grup, Sub Unit & Artis di Bawah Pencarian -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                <div class="inline-flex items-center bg-white p-1 rounded-2xl border border-pink-200 shadow-sm">
                    <button type="button" id="btnTabGrup" onclick="switchKpopTab('grup')"
                            class="px-4 py-1.5 rounded-xl text-xs font-bold bg-rose-500 text-white shadow-xs transition cursor-pointer">
                        Grup ({{ $sortedGroups->count() }})
                    </button>
                    <button type="button" id="btnTabSubUnit" onclick="switchKpopTab('sub_unit')"
                            class="px-4 py-1.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-pink-50 transition cursor-pointer">
                        Sub Unit ({{ $sortedSubUnits->count() }})
                    </button>
                    <button type="button" id="btnTabArtis" onclick="switchKpopTab('artis')"
                            class="px-4 py-1.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-pink-50 transition cursor-pointer">
                        Artis ({{ $allArtists->count() }})
                    </button>
                </div>
            </div>
        </div>

        <!-- SECTION 1: Tampilan Data Grup -->
        <div id="sectionGrup" class="space-y-6">
            @forelse($sortedGroups as $group)
                @php
                    $memberNamesSearch = $group->artists->map(fn($a) => ($a->stage_name ?? '') . ' ' . ($a->birth_name ?? '') . ' ' . ($a->position ?? ''))->implode(' ');
                    $albumNamesSearch = $group->albums->map(fn($al) => ($al->title ?? '') . ' ' . ($al->type ?? ''))->implode(' ');
                    $groupSearchText = strtolower($group->name . ' grup ' . $group->generation_label . ' ' . $group->status_label . ' ' . $group->agency_name . ' ' . $memberNamesSearch . ' ' . $albumNamesSearch);
                @endphp
                <div class="group-card bg-white rounded-2xl shadow border border-pink-100 p-6 space-y-6"
                     data-search="{{ $groupSearchText }}">
                    
                    <!-- Header Grup -->
                    <div class="flex flex-wrap justify-between items-start gap-3 border-b pb-4">
                        <div class="flex items-center gap-4">
                            <img src="{{ $group->photo }}" alt="{{ $group->name }}" class="w-16 h-16 rounded-2xl object-cover shadow border border-pink-200">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-xl font-black text-slate-800">{{ $group->name }}</h3>
                                    <span class="px-2.5 py-0.5 rounded-full bg-pink-100 text-rose-600 text-[11px] font-bold">
                                        {{ $group->generation_label }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $group->status_badge_class }}">
                                        {{ $group->status_label }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Debut: {{ $group->debut_date }} &bull; <span class="font-semibold text-rose-600">{{ $group->generation_label }}</span> &bull; Status: <span class="font-semibold text-slate-700">{{ $group->status_label }}</span> | Agensi: {{ $group->agency_name }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('kpop.show', $group->id) }}" class="bg-pink-100 text-rose-600 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-pink-200">Detail</a>
                            <a href="{{ route('kpop.edit', $group->id) }}" class="bg-amber-100 text-amber-700 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-amber-200">Edit</a>
                            <form action="{{ route('kpop.destroy', $group->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus grup ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="bg-red-100 text-red-600 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-red-200">Hapus</button>
                            </form>
                        </div>
                    </div>

                    <!-- Grid Member & Album -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- Daftar Member -->
                        <div class="bg-pink-50/40 p-4 rounded-xl border border-pink-100 space-y-3">
                            <h4 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Daftar Member / Artis</h4>
                            <div class="grid grid-cols-2 gap-3">
                                @forelse($group->artists as $artist)
                                    <a href="{{ route('kpop.artists.show', $artist->id) }}"
                                       class="flex items-center gap-3 bg-white p-2.5 rounded-xl border border-pink-100 hover:border-rose-300 shadow-sm transition">
                                        <img src="{{ $artist->photo }}" alt="{{ $artist->stage_name }}" class="w-10 h-10 rounded-full object-cover">
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">{{ $artist->stage_name }}</p>
                                            <p class="text-[10px] text-slate-500">{{ $artist->position }}</p>
                                        </div>
                                    </a>
                                @empty
                                    <p class="text-xs text-slate-400 italic col-span-2">Belum ada data member.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Daftar Album -->
                        <div class="bg-pink-50/40 p-4 rounded-xl border border-pink-100 space-y-3">
                            <h4 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Daftar Album</h4>
                            <div class="space-y-2">
                                @forelse($group->albums as $album)
                                    <div class="flex justify-between items-center bg-white p-3 rounded-xl border border-pink-100 shadow-sm">
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">{{ $album->title }}</p>
                                            <p class="text-[10px] text-slate-500">Rilis: {{ $album->release_date }}</p>
                                        </div>
                                        <span class="bg-pink-100 text-rose-600 text-[10px] font-bold px-2.5 py-1 rounded-lg">{{ $album->type }}</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 italic">Belum ada data album.</p>
                                @endforelse
                            </div>
                        </div>

                    </div>

                </div>
            @empty
                <div class="bg-white rounded-2xl shadow border border-pink-100 p-8 text-center text-slate-400 text-sm">
                    Belum ada data grup K-Pop. Silakan buka menu titik tiga di kanan atas lalu pilih <b>"Add New Grup"</b> untuk menambahkannya!
                </div>
            @endforelse

            <div id="noGroupSearchResult" class="hidden bg-white rounded-2xl shadow border border-pink-100 p-8 text-center text-slate-400 text-sm">
                Tidak ada grup yang cocok dengan kata kunci pencarian.
            </div>
        </div>

        <!-- SECTION 2: Tampilan Data Sub Unit (Fitur Disamakan dengan Halaman Grup) -->
        <div id="sectionSubUnit" class="hidden space-y-6">
            @forelse($sortedSubUnits as $subUnit)
                @php
                    $memberNamesSearch = $subUnit->artists->map(fn($a) => ($a->stage_name ?? '') . ' ' . ($a->birth_name ?? '') . ' ' . ($a->position ?? ''))->implode(' ');
                    $albumNamesSearch = $subUnit->albums->map(fn($al) => ($al->title ?? '') . ' ' . ($al->type ?? ''))->implode(' ');
                    $subUnitSearchText = strtolower($subUnit->name . ' sub unit ' . $subUnit->generation_label . ' ' . $subUnit->status_label . ' ' . $subUnit->agency_name . ' ' . $memberNamesSearch . ' ' . $albumNamesSearch);
                @endphp
                <div class="subunit-card bg-white rounded-2xl shadow border border-pink-100 p-6 space-y-6"
                     data-search="{{ $subUnitSearchText }}">
                    
                    <!-- Header Sub Unit -->
                    <div class="flex flex-wrap justify-between items-start gap-3 border-b pb-4">
                        <div class="flex items-center gap-4">
                            <img src="{{ $subUnit->photo }}" alt="{{ $subUnit->name }}" class="w-16 h-16 rounded-2xl object-cover shadow border border-pink-200">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-xl font-black text-slate-800">{{ $subUnit->name }}</h3>
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[11px] font-bold">
                                        Sub Unit
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-pink-100 text-rose-600 text-[11px] font-bold">
                                        {{ $subUnit->generation_label }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $subUnit->status_badge_class }}">
                                        {{ $subUnit->status_label }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Debut: {{ $subUnit->debut_date }} &bull; <span class="font-semibold text-rose-600">{{ $subUnit->generation_label }}</span> &bull; Status: <span class="font-semibold text-slate-700">{{ $subUnit->status_label }}</span> | Agensi: {{ $subUnit->agency_name }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('kpop.show', $subUnit->id) }}" class="bg-pink-100 text-rose-600 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-pink-200">Detail</a>
                            <a href="{{ route('kpop.edit', $subUnit->id) }}" class="bg-amber-100 text-amber-700 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-amber-200">Edit</a>
                            <form action="{{ route('kpop.destroy', $subUnit->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus sub unit ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="bg-red-100 text-red-600 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-red-200">Hapus</button>
                            </form>
                        </div>
                    </div>

                    <!-- Grid Member & Album -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- Daftar Member -->
                        <div class="bg-pink-50/40 p-4 rounded-xl border border-pink-100 space-y-3">
                            <h4 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Daftar Member / Artis</h4>
                            <div class="grid grid-cols-2 gap-3">
                                @forelse($subUnit->artists as $artist)
                                    <a href="{{ route('kpop.artists.show', $artist->id) }}"
                                       class="flex items-center gap-3 bg-white p-2.5 rounded-xl border border-pink-100 hover:border-rose-300 shadow-sm transition">
                                        <img src="{{ $artist->photo }}" alt="{{ $artist->stage_name }}" class="w-10 h-10 rounded-full object-cover">
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">{{ $artist->stage_name }}</p>
                                            <p class="text-[10px] text-slate-500">{{ $artist->position }}</p>
                                        </div>
                                    </a>
                                @empty
                                    <p class="text-xs text-slate-400 italic col-span-2">Belum ada data member.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Daftar Album -->
                        <div class="bg-pink-50/40 p-4 rounded-xl border border-pink-100 space-y-3">
                            <h4 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Daftar Album</h4>
                            <div class="space-y-2">
                                @forelse($subUnit->albums as $album)
                                    <div class="flex justify-between items-center bg-white p-3 rounded-xl border border-pink-100 shadow-sm">
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">{{ $album->title }}</p>
                                            <p class="text-[10px] text-slate-500">Rilis: {{ $album->release_date }}</p>
                                        </div>
                                        <span class="bg-pink-100 text-rose-600 text-[10px] font-bold px-2.5 py-1 rounded-lg">{{ $album->type }}</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 italic">Belum ada data album.</p>
                                @endforelse
                            </div>
                        </div>

                    </div>

                </div>
            @empty
                <div class="bg-white rounded-2xl shadow border border-pink-100 p-8 text-center text-slate-400 text-sm">
                    Belum ada data sub unit. Silakan buka menu titik tiga di kanan atas lalu pilih <b>"Add Sub Unit"</b>!
                </div>
            @endforelse

            <div id="noSubUnitSearchResult" class="hidden bg-white rounded-2xl shadow border border-pink-100 p-8 text-center text-slate-400 text-sm">
                Tidak ada sub unit yang cocok dengan kata kunci pencarian.
            </div>
        </div>

        <!-- SECTION 3: Tampilan Daftar Artis -->
        <div id="sectionArtis" class="hidden space-y-4">
            @if($allArtists->isEmpty())
                <div class="bg-white rounded-2xl shadow border border-pink-100 p-8 text-center text-slate-400 text-sm">
                    Belum ada data artis/member yang terdaftar.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach($allArtists as $artist)
                        @php
                            $stageName = $artist->stage_name ?? $artist->name;
                            $birthName = $artist->birth_name ?? $stageName;
                            $position = $artist->position ?? 'Member';
                            $artistPhoto = $artist->photo
                                ? (str_starts_with($artist->photo, 'http') ? $artist->photo : asset($artist->photo))
                                : 'https://ui-avatars.com/api/?name=' . urlencode($stageName) . '&background=fce7f3&color=e11d48&size=200';
                            $artistSearchText = strtolower($stageName . ' ' . $birthName . ' ' . $position . ' ' . $artist->group_name . ' ' . $artist->generation_label . ' ' . $artist->status_label . ' ' . $artist->agency_name);
                        @endphp
                        <button type="button"
                                onclick="openArtistQuickModal(this)"
                                data-search="{{ $artistSearchText }}"
                                data-stage-name="{{ $stageName }}"
                                data-birth-name="{{ $birthName }}"
                                data-position="{{ $position }}"
                                data-group-name="{{ $artist->group_name }}"
                                data-agency-name="{{ $artist->agency_name }}"
                                data-generation-label="{{ $artist->generation_label }}"
                                data-status-label="{{ $artist->status_label }}"
                                data-photo="{{ $artistPhoto }}"
                                class="artist-card w-full text-left bg-white hover:bg-pink-50/40 rounded-2xl shadow border border-pink-100 hover:border-rose-300 p-5 flex items-start gap-4 transition cursor-pointer">
                            <img src="{{ $artistPhoto }}" alt="{{ $stageName }}"
                                 class="w-24 h-24 rounded-2xl object-cover border-2 border-pink-100 shadow-sm shrink-0">

                            <div class="flex-1 min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-base font-black text-slate-900 truncate">{{ $stageName }}</h3>
                                    <span class="px-2.5 py-0.5 rounded-full bg-pink-100 text-rose-600 text-[10px] font-bold">
                                        {{ $artist->group_name }} &bull; {{ $artist->generation_label }}
                                    </span>
                                </div>

                                <p class="text-xs text-slate-600">
                                    <span class="text-slate-400">Biodata (Nama Asli):</span>
                                    <span class="font-semibold">{{ $birthName }}</span>
                                </p>

                                <p class="text-xs text-rose-600 font-semibold">
                                    Posisi: {{ $position }}
                                </p>

                                <p class="text-[11px] text-slate-500">
                                    Dari grup: <span class="font-bold text-slate-700">{{ $artist->group_name }}</span> ({{ $artist->generation_label }} &bull; {{ $artist->status_label }} &bull; {{ $artist->agency_name }})
                                </p>
                            </div>
                        </button>
                    @endforeach
                </div>

                <div id="noArtistSearchResult" class="hidden bg-white rounded-2xl shadow border border-pink-100 p-8 text-center text-slate-400 text-sm">
                    Tidak ada artis yang cocok dengan kata kunci pencarian.
                </div>
            @endif
        </div>

    </div>

    <!-- Modal Ringkas Artis -->
    <div id="artistQuickModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 md:p-8 shadow-xl border border-pink-200 relative">
            <button type="button" onclick="closeArtistQuickModal()"
                    class="absolute top-4 right-4 w-8 h-8 rounded-full bg-pink-100 text-rose-600 font-bold flex items-center justify-center hover:bg-pink-200 transition cursor-pointer">
                &times;
            </button>

            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6">
                <img id="quickModalPhoto" src="" alt=""
                     class="w-40 h-48 sm:w-44 sm:h-52 rounded-2xl object-cover shadow-sm shrink-0">

                <div class="flex-1 space-y-3 text-center sm:text-left pt-1">
                    <span id="quickModalGroupBadge" class="inline-block px-3 py-1 rounded-full bg-pink-100 text-rose-600 text-[11px] font-bold uppercase tracking-wider"></span>
                    <h3 id="quickModalStageName" class="text-2xl font-black text-slate-900"></h3>

                    <div class="space-y-2.5 text-xs pt-1">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Biodata (Nama Asli / Lahir)</span>
                            <span id="quickModalBirthName" class="font-bold text-slate-800 text-sm"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Posisi</span>
                            <span id="quickModalPosition" class="font-bold text-rose-600 text-sm"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Dari Grup Mana</span>
                            <span id="quickModalGroup" class="font-bold text-slate-800 text-sm"></span>
                        </div>
                    </div>

                    <div class="pt-3 flex justify-center sm:justify-start">
                        <button type="button" onclick="closeArtistQuickModal()"
                                class="px-5 py-2 rounded-xl bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold shadow transition cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleKpopMenu(event) {
            event.stopPropagation();
            const menu = document.getElementById('kpopDropdownMenu');
            if (menu) {
                menu.classList.toggle('hidden');
            }
        }

        document.addEventListener('click', function (e) {
            const menu = document.getElementById('kpopDropdownMenu');
            const btn = document.getElementById('kpopMenuBtn');
            if (menu && !menu.classList.contains('hidden')) {
                if (!menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
                    menu.classList.add('hidden');
                }
            }
        });

        function switchKpopTab(tab) {
            const sectionGrup = document.getElementById('sectionGrup');
            const sectionSubUnit = document.getElementById('sectionSubUnit');
            const sectionArtis = document.getElementById('sectionArtis');

            const btnGrup = document.getElementById('btnTabGrup');
            const btnSubUnit = document.getElementById('btnTabSubUnit');
            const btnArtis = document.getElementById('btnTabArtis');

            const activeCls = 'px-4 py-1.5 rounded-xl text-xs font-bold bg-rose-500 text-white shadow-xs transition cursor-pointer';
            const inactiveCls = 'px-4 py-1.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-pink-50 transition cursor-pointer';

            sectionGrup.classList.add('hidden');
            sectionSubUnit.classList.add('hidden');
            sectionArtis.classList.add('hidden');

            btnGrup.className = inactiveCls;
            btnSubUnit.className = inactiveCls;
            btnArtis.className = inactiveCls;

            if (tab === 'sub_unit') {
                sectionSubUnit.classList.remove('hidden');
                btnSubUnit.className = activeCls;
            } else if (tab === 'artis') {
                sectionArtis.classList.remove('hidden');
                btnArtis.className = activeCls;
            } else {
                sectionGrup.classList.remove('hidden');
                btnGrup.className = activeCls;
            }

            applyKpopSearch();
        }

        function applyKpopSearch() {
            const input = document.getElementById('kpopSearchInput');
            const clearBtn = document.getElementById('clearSearchBtn');
            const query = (input ? input.value : '').trim().toLowerCase();

            if (clearBtn) {
                clearBtn.classList.toggle('hidden', query === '');
            }

            const groupCards = document.querySelectorAll('.group-card');
            let visibleGroups = 0;
            groupCards.forEach((card) => {
                const hay = (card.dataset.search || '').toLowerCase();
                const match = query === '' || hay.includes(query);
                card.classList.toggle('hidden', !match);
                if (match) visibleGroups++;
            });

            const noGroupMsg = document.getElementById('noGroupSearchResult');
            if (noGroupMsg && groupCards.length > 0) {
                noGroupMsg.classList.toggle('hidden', visibleGroups > 0);
            }

            const subUnitCards = document.querySelectorAll('.subunit-card');
            let visibleSubUnits = 0;
            subUnitCards.forEach((card) => {
                const hay = (card.dataset.search || '').toLowerCase();
                const match = query === '' || hay.includes(query);
                card.classList.toggle('hidden', !match);
                if (match) visibleSubUnits++;
            });

            const noSubUnitMsg = document.getElementById('noSubUnitSearchResult');
            if (noSubUnitMsg && subUnitCards.length > 0) {
                noSubUnitMsg.classList.toggle('hidden', visibleSubUnits > 0);
            }

            const artistCards = document.querySelectorAll('.artist-card');
            let visibleArtists = 0;
            artistCards.forEach((card) => {
                const hay = (card.dataset.search || '').toLowerCase();
                const match = query === '' || hay.includes(query);
                card.classList.toggle('hidden', !match);
                if (match) visibleArtists++;
            });

            const noArtistMsg = document.getElementById('noArtistSearchResult');
            if (noArtistMsg && artistCards.length > 0) {
                noArtistMsg.classList.toggle('hidden', visibleArtists > 0);
            }
        }

        function clearKpopSearch() {
            const input = document.getElementById('kpopSearchInput');
            if (input) {
                input.value = '';
                input.focus();
            }
            applyKpopSearch();
        }

        function openArtistQuickModal(button) {
            const stageName = button.dataset.stageName;
            const birthName = button.dataset.birthName;
            const position = button.dataset.position;
            const groupName = button.dataset.groupName;
            const agencyName = button.dataset.agencyName;
            const generationLabel = button.dataset.generationLabel;
            const statusLabel = button.dataset.statusLabel;
            const photo = button.dataset.photo;

            document.getElementById('quickModalPhoto').src = photo;
            document.getElementById('quickModalPhoto').alt = stageName;
            document.getElementById('quickModalGroupBadge').textContent = `${groupName} • ${generationLabel}`;
            document.getElementById('quickModalStageName').textContent = stageName;
            document.getElementById('quickModalBirthName').textContent = birthName;
            document.getElementById('quickModalPosition').textContent = position;
            document.getElementById('quickModalGroup').textContent = `${groupName} (${generationLabel} • ${statusLabel} • ${agencyName})`;

            const modal = document.getElementById('artistQuickModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeArtistQuickModal() {
            const modal = document.getElementById('artistQuickModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.getElementById('artistQuickModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeArtistQuickModal();
            }
        });
    </script>
</body>
</html>