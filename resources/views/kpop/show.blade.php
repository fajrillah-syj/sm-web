<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail {{ $group->name }} - SM Entertainment Database</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen py-8 px-4">
    @php
        $hasSoloArtist = $group->artists->contains(fn($a) => (bool) ($a->is_solo ?? false));
        $allSoloArtist = $group->artists->isNotEmpty() && $group->artists->every(fn($a) => (bool) ($a->is_solo ?? false));
        $isSoloGroup = !($group->is_sub_unit ?? false) && ($allSoloArtist || ($group->artists->count() === 1 && $hasSoloArtist));
        $isSubUnitGroup = (bool) ($group->is_sub_unit ?? false);
    @endphp

    <div class="max-w-5xl mx-auto space-y-6">

        {{-- Tombol Kembali --}}
        <div>
            <a href="{{ route('kpop.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-pink-200 text-rose-600 text-xs font-semibold shadow-sm hover:bg-pink-100 transition">
                &larr; Kembali ke Dashboard
            </a>
        </div>

        {{-- Header Info Grup / Sub Unit / Solo --}}
        <div class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-pink-200 flex flex-col sm:flex-row items-center sm:items-start justify-between gap-6">
            <div class="flex flex-col sm:flex-row items-center gap-6 text-center sm:text-left">
                @php
                    $groupPhoto = $group->photo
                        ? (str_starts_with($group->photo, 'http') ? $group->photo : asset($group->photo))
                        : 'https://images.unsplash.com/photo-1526478806334-5fd488fcaabc?auto=format&fit=crop&w=600&q=80';
                @endphp
                <img src="{{ $groupPhoto }}" alt="{{ $group->name }}"
                     class="w-28 h-28 md:w-32 md:h-32 rounded-2xl object-cover border-2 border-pink-200 shadow-sm">
                <div>
                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-2">
                        <span class="inline-block px-3 py-1 rounded-full bg-pink-100 text-rose-600 text-[11px] font-bold uppercase tracking-wider">
                            {{ $group->agency->name ?? 'SM Entertainment' }}
                        </span>
                        @if($isSoloGroup)
                            <span class="inline-block px-3 py-1 rounded-full bg-rose-500 text-white text-[11px] font-bold uppercase tracking-wider">
                                Solo
                            </span>
                        @elseif($isSubUnitGroup)
                            <span class="inline-block px-3 py-1 rounded-full bg-rose-100 text-rose-700 text-[11px] font-bold uppercase tracking-wider">
                                Sub Unit
                            </span>
                        @endif
                    </div>
                    <h1 class="text-2xl md:text-3xl font-black text-slate-900">{{ $group->name }}</h1>
                    <p class="text-sm text-slate-500 mt-1">
                        Tanggal Debut: <span class="font-semibold text-slate-700">{{ $group->debut_date }}</span>
                    </p>
                    <p class="text-xs text-slate-400 mt-2">
                        Total {{ $group->artists->count() }} {{ $isSoloGroup ? 'Artis Solo' : 'Member' }} &bull; {{ $group->albums->count() }} Album
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('kpop.edit', $group->id) }}"
                   class="px-4 py-2 rounded-full text-xs font-semibold bg-amber-100 text-amber-700 hover:bg-amber-200 transition">
                    {{ $isSoloGroup ? 'Edit Solo' : ($isSubUnitGroup ? 'Edit Sub Unit' : 'Edit Grup') }}
                </a>
            </div>
        </div>

        {{-- Bagian Daftar Member / Artis Solo --}}
        <div class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-pink-200">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-rose-600">
                    {{ $isSoloGroup ? 'Profil Artis Solo' : 'Daftar Member / Artis' }}
                </h2>
                <span class="text-[11px] text-rose-500 bg-pink-50 border border-pink-200 px-3 py-1 rounded-full font-medium">
                    Klik kartu {{ $isSoloGroup ? 'artis' : 'member' }} untuk buka halaman biodata &amp; partisipasi
                </span>
            </div>

            @if($group->artists->isEmpty())
                <p class="text-sm text-slate-400 italic">Belum ada data member untuk entri ini.</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
                    @foreach($group->artists as $artist)
                        @php
                            $artistName = $artist->stage_name ?? $artist->name;
                            $positionText = $artist->position ?? 'Member';
                            $artistIsSolo = (bool) ($artist->is_solo ?? false) || $isSoloGroup;
                            $artistPhoto = $artist->photo
                                ? (str_starts_with($artist->photo, 'http') ? $artist->photo : asset($artist->photo))
                                : 'https://ui-avatars.com/api/?name=' . urlencode($artistName) . '&background=fce7f3&color=e11d48&size=256';
                        @endphp
                        <a href="{{ route('kpop.artists.show', $artist->id) }}"
                           class="group bg-pink-50/40 hover:bg-pink-100/70 border border-pink-100 hover:border-rose-300 rounded-2xl p-4 flex flex-col items-center text-center shadow-sm hover:shadow-md transition">
                            <img src="{{ $artistPhoto }}" alt="{{ $artistName }}"
                                 class="w-28 h-28 rounded-2xl object-cover border-2 border-white shadow-sm mb-3 group-hover:scale-105 transition">
                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                <h3 class="font-bold text-slate-900 text-base group-hover:text-rose-600 transition">{{ $artistName }}</h3>
                                @if($artistIsSolo)
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">
                                        Solo
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                {{ $positionText }}
                            </p>
                            <span class="mt-3 inline-block text-[10px] font-bold uppercase tracking-wider text-rose-500 bg-white px-2.5 py-1 rounded-full border border-pink-200">
                                Lihat Detail &amp; Edit
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Bagian Paling Bawah: Daftar Album --}}
        <div class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-pink-200">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-rose-600 mb-5">
                Daftar Album
            </h2>

            @if($group->albums->isEmpty())
                <p class="text-sm text-slate-400 italic">Belum ada data album untuk entri ini.</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($group->albums as $album)
                        <div class="flex items-center justify-between p-4 rounded-2xl border border-pink-100 bg-pink-50/30">
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm">{{ $album->title ?? $album->name }}</h3>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Rilis: {{ $album->release_date ?? '-' }}
                                </p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-pink-100 text-rose-600 text-xs font-semibold">
                                {{ $album->type ?? 'Album' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</body>
</html>