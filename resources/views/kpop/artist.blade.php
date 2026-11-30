<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $artist->stage_name }} - Profil &amp; Partisipasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen py-8 px-4">
    @php
        $group = $artist->group;
        $stageName = $artist->stage_name ?? $artist->name;
        $birthName = $artist->birth_name ?? $stageName;
        $position = $artist->position ?? 'Member';
        $isSoloArtist = (bool) old('is_solo', $artist->is_solo ?? false);
        $photoUrl = $artist->photo
            ? (str_starts_with($artist->photo, 'http') ? $artist->photo : asset($artist->photo))
            : 'https://ui-avatars.com/api/?name=' . urlencode($stageName) . '&background=fce7f3&color=e11d48&size=300';

        $availableAreas = [
            'Lagu',
            'Koreografi',
            'Vokal / Rap',
            'Penulisan Lirik',
            'Pekerjaan / Promosi',
            'Konsep & MV',
        ];

        $rawParticipation = (string) ($artist->participation ?? '');
        $selectedAreas = [];
        $extraNotes = [];

        foreach (preg_split('/\r\n|\r|\n/', $rawParticipation) as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }
            if (stripos($trimmed, 'Berpartisipasi dalam:') === 0) {
                $afterColon = trim(substr($trimmed, strlen('Berpartisipasi dalam:')));
                foreach (explode(',', $afterColon) as $part) {
                    $cleanPart = trim($part);
                    if ($cleanPart !== '') {
                        $selectedAreas[] = $cleanPart;
                    }
                }
            } else {
                $extraNotes[] = $trimmed;
            }
        }

        // Jika belum ada baris "Berpartisipasi dalam:", deteksi otomatis dari teks lama jika ada
        if (empty($selectedAreas) && $rawParticipation !== '') {
            foreach ($availableAreas as $area) {
                $needle = strtolower(explode(' ', $area)[0]);
                if ($needle !== '' && stripos($rawParticipation, $needle) !== false) {
                    $selectedAreas[] = $area;
                }
            }
        }
    @endphp

    <div class="max-w-5xl mx-auto space-y-6">
        {{-- Navigasi Kembali --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $group ? route('kpop.show', $group->id) : route('kpop.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-pink-200 text-rose-600 text-xs font-semibold shadow-sm hover:bg-pink-100 transition">
                &larr; Kembali ke Detail {{ $group->name ?? 'Grup' }}
            </a>
            <a href="{{ route('kpop.index') }}"
               class="text-xs font-semibold text-slate-500 hover:text-rose-600 transition">
                Dashboard Utama
            </a>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-2xl text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-2xl text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('kpop.artists.update', $artist->id) }}" method="POST" enctype="multipart/form-data"
              class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-pink-200 grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
            @csrf
            @method('PUT')

            {{-- Kolom Kiri: Foto --}}
            <div class="md:col-span-4 flex flex-col items-center text-center space-y-4 md:sticky md:top-6">
                <img src="{{ $photoUrl }}" alt="{{ $stageName }}"
                     class="w-48 h-48 md:w-56 md:h-56 rounded-3xl object-cover border-4 border-pink-100 shadow">
                <div>
                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                        <span class="inline-block px-3 py-1 rounded-full bg-pink-100 text-rose-600 text-[11px] font-bold uppercase tracking-wider">
                            {{ $group->name ?? 'SM Entertainment' }}
                        </span>
                        @if($isSoloArtist)
                            <span class="inline-block px-3 py-1 rounded-full bg-rose-500 text-white text-[11px] font-bold uppercase tracking-wider">
                                Solo
                            </span>
                        @endif
                    </div>
                    <h1 class="text-2xl font-black text-slate-900 mt-2">{{ $stageName }}</h1>
                    <p class="text-xs font-semibold text-rose-600 mt-1">{{ $position }}</p>
                </div>

                <div class="w-full text-left">
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Ganti Foto</label>
                    <input type="file" name="photo_file" accept="image/*"
                           class="w-full text-[11px] text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:bg-pink-100 file:text-rose-600 file:font-semibold hover:file:bg-pink-200">
                </div>
            </div>

            {{-- Kolom Kanan: Biodata (Bisa Diedit) & Partisipasi (Klik -> Pilihan Berpartisipasi Dalam) --}}
            <div class="md:col-span-8 space-y-6">
                {{-- Biodata Member (Bisa Diedit) --}}
                <div class="bg-pink-50/40 border border-pink-100 rounded-2xl p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h2 class="text-xs font-extrabold uppercase tracking-wider text-rose-600">
                                Biodata Member
                            </h2>
                            @if($isSoloArtist)
                                <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">
                                    Solo
                                </span>
                            @endif
                        </div>
                        <span class="text-[11px] text-slate-400">Bisa langsung diedit</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                        <div class="bg-white p-3 rounded-xl border border-pink-100">
                            <label class="text-slate-400 block text-[11px] font-semibold mb-1">Nama Panggung</label>
                            <input type="text" name="stage_name" value="{{ old('stage_name', $stageName) }}" required
                                   class="w-full font-bold text-slate-800 bg-pink-50/40 px-3 py-2 rounded-lg border border-pink-200 focus:outline-none focus:border-rose-500">
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-pink-100">
                            <label class="text-slate-400 block text-[11px] font-semibold mb-1">Nama Asli / Lahir</label>
                            <input type="text" name="birth_name" value="{{ old('birth_name', $birthName) }}"
                                   class="w-full font-bold text-slate-800 bg-pink-50/40 px-3 py-2 rounded-lg border border-pink-200 focus:outline-none focus:border-rose-500">
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-pink-100">
                            <span class="text-slate-400 block text-[11px]">Grup &amp; Agensi</span>
                            <span class="font-bold text-slate-800 block mt-2">
                                {{ $group->name ?? '-' }} ({{ $group->agency->name ?? 'SM Entertainment' }})
                            </span>
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-pink-100">
                            <label class="text-slate-400 block text-[11px] font-semibold mb-1">Posisi / Tugas Utama</label>
                            <input type="text" name="position" value="{{ old('position', $position) }}"
                                   class="w-full font-bold text-rose-600 bg-pink-50/40 px-3 py-2 rounded-lg border border-pink-200 focus:outline-none focus:border-rose-500">
                        </div>

                        <div class="sm:col-span-2 bg-white p-3 rounded-xl border border-pink-100 flex items-center justify-between gap-3">
                            <div>
                                <span class="text-slate-800 font-bold block">Status Solo</span>
                                <span class="text-slate-400 text-[11px]">Aktifkan jika artis juga memiliki aktivitas/rilis solo</span>
                            </div>
                            <input type="hidden" name="is_solo" value="0">
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-rose-600 cursor-pointer select-none">
                                <input type="checkbox" name="is_solo" value="1" {{ $isSoloArtist ? 'checked' : '' }}
                                       class="w-4 h-4 rounded accent-rose-500 cursor-pointer">
                                <span>Solo</span>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Partisipasi (Klik untuk Memunculkan Pilihan "Berpartisipasi dalam") --}}
                <div class="bg-pink-50/40 border border-pink-100 rounded-2xl p-5 space-y-4">
                    <div onclick="toggleParticipationPicker()"
                         class="flex items-center justify-between gap-2 cursor-pointer select-none group">
                        <div>
                            <h2 class="text-xs font-extrabold uppercase tracking-wider text-rose-600 group-hover:text-rose-700">
                                Partisipasi
                            </h2>
                            <p id="participationSummary" class="text-xs font-semibold text-slate-700 mt-1">
                                @if(!empty($selectedAreas))
                                    Berpartisipasi dalam: <span class="text-rose-600">{{ implode(', ', $selectedAreas) }}</span>
                                @else
                                    <span class="text-slate-400 font-normal italic">Klik di sini untuk memilih partisipasi (Lagu, Koreografi, dll.)</span>
                                @endif
                            </p>
                        </div>
                        <span class="px-3 py-1.5 rounded-full bg-white border border-pink-200 text-rose-600 text-[11px] font-bold group-hover:bg-pink-100 transition shrink-0">
                            Pilih Partisipasi
                        </span>
                    </div>

                    {{-- Panel Pilihan (Muncul Saat Diklik, Bisa Pilih Lebih dari Satu) --}}
                    <div id="participationPicker" class="hidden bg-white border border-pink-200 rounded-2xl p-4 space-y-3">
                        <p class="text-xs font-extrabold text-slate-800">
                            Berpartisipasi dalam
                        </p>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                            @foreach($availableAreas as $area)
                                @php
                                    $isChecked = in_array($area, old('participation_areas', $selectedAreas));
                                @endphp
                                <label class="flex items-center gap-2.5 bg-pink-50/50 hover:bg-pink-100/70 border border-pink-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-700 cursor-pointer transition">
                                    <input type="checkbox"
                                           name="participation_areas[]"
                                           value="{{ $area }}"
                                           onchange="refreshParticipationSummary()"
                                           {{ $isChecked ? 'checked' : '' }}
                                           class="w-4 h-4 rounded accent-rose-500 cursor-pointer">
                                    <span>{{ $area }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="pt-1">
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">
                                Detail Tambahan (Opsional)
                            </label>
                            <textarea name="participation" rows="2"
                                      placeholder="Contoh: Isi part vokal &amp; koreo dance break..."
                                      class="w-full px-3.5 py-2 rounded-xl border border-pink-200 text-xs focus:outline-none focus:border-rose-500">{{ old('participation', implode("\n", $extraNotes)) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Tombol Simpan --}}
                <div class="flex justify-end">
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold shadow transition cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        function toggleParticipationPicker() {
            const picker = document.getElementById('participationPicker');
            picker.classList.toggle('hidden');
        }

        function refreshParticipationSummary() {
            const checked = Array.from(document.querySelectorAll('input[name="participation_areas[]"]:checked'))
                .map(el => el.value);
            const summary = document.getElementById('participationSummary');

            if (checked.length > 0) {
                summary.innerHTML = `Berpartisipasi dalam: <span class="text-rose-600">${checked.join(', ')}</span>`;
            } else {
                summary.innerHTML = `<span class="text-slate-400 font-normal italic">Klik di sini untuk memilih partisipasi (Lagu, Koreografi, dll.)</span>`;
            }
        }
    </script>
</body>
</html>