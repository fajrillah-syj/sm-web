<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SM Entertainment - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen py-10 px-4">
    @if(session('success'))
        <div id="kpopSuccessPopup"
             class="fixed top-5 right-5 z-50 flex items-center gap-3 bg-white border border-pink-200 border-l-4 border-l-rose-500 rounded-2xl shadow-xl px-4 py-3 text-xs font-bold text-slate-800">
            <span class="w-6 h-6 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">&#10003;</span>
            <span>{{ session('success') }}</span>
            <button type="button"
                    onclick="document.getElementById('kpopSuccessPopup')?.remove()"
                    class="text-slate-400 hover:text-rose-600 text-sm font-bold ml-1 cursor-pointer">
                &times;
            </button>
        </div>
        <script>
            setTimeout(() => {
                document.getElementById('kpopSuccessPopup')?.remove();
            }, 4000);
        </script>
    @endif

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

        $isSoloEntry = function ($item) {
            $hasSoloArtist = $item->artists->contains(fn($a) => (bool) ($a->is_solo ?? false));
            $allSoloArtist = $item->artists->isNotEmpty() && $item->artists->every(fn($a) => (bool) ($a->is_solo ?? false));
            return !($item->is_sub_unit ?? false) && ($allSoloArtist || ($item->artists->count() === 1 && $hasSoloArtist));
        };

        $normalizeName = function ($name) {
            $clean = strtolower(trim((string) ($name ?? '')));
            return preg_replace('/[^a-z0-9]+/', '', $clean) ?? '';
        };

        $makeFallbackAvatar = function ($label) {
            $safeLabel = trim((string) ($label ?? 'Artis'));
            if ($safeLabel === '') {
                $safeLabel = 'Artis';
            }
            return 'https://ui-avatars.com/api/?name=' . urlencode($safeLabel) . '&background=fce7f3&color=e11d48&size=200';
        };

        $publicFileByFullName = [];
        $publicFileByStem = [];
        if (is_dir(public_path())) {
            $scanDirs = [
                public_path(),
                public_path('storage'),
                public_path('uploads'),
                public_path('images'),
                public_path('img'),
                public_path('photos'),
                public_path('artists'),
                public_path('avatars'),
            ];
            foreach ($scanDirs as $dir) {
                if (!is_dir($dir)) {
                    continue;
                }
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($iterator as $fileInfo) {
                    if (!$fileInfo->isFile()) {
                        continue;
                    }
                    $fullPath = $fileInfo->getPathname();
                    $relPath = ltrim(str_replace(['\\', public_path()], ['/', ''], $fullPath), '/');
                    $fileNameLower = strtolower($fileInfo->getFilename());
                    $stemLower = strtolower(pathinfo($fileInfo->getFilename(), PATHINFO_FILENAME));

                    if (!isset($publicFileByFullName[$fileNameLower])) {
                        $publicFileByFullName[$fileNameLower] = $relPath;
                    }
                    if ($stemLower !== '' && !isset($publicFileByStem[$stemLower])) {
                        $publicFileByStem[$stemLower] = $relPath;
                    }
                }
            }
        }

        $appendVersionParam = function ($url, $localFilePath = null) {
            if (empty($url)) {
                return null;
            }
            $ver = time();
            if ($localFilePath && is_file($localFilePath)) {
                $ver = filemtime($localFilePath) ?: $ver;
            }
            $sep = str_contains($url, '?') ? '&' : '?';
            return $url . $sep . 'v=' . $ver;
        };

        $formatImageSrc = function ($rawPhoto, $bustCache = false) use ($publicFileByFullName, $publicFileByStem, $appendVersionParam) {
            $val = trim((string) ($rawPhoto ?? ''));
            if ($val === '') {
                return null;
            }
            if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://') || str_starts_with($val, 'data:image')) {
                return $bustCache ? $appendVersionParam($val) : $val;
            }

            $trimmed = ltrim(str_replace('\\', '/', $val), '/');

            if (is_file(public_path($trimmed))) {
                $url = asset($trimmed);
                return $bustCache ? $appendVersionParam($url, public_path($trimmed)) : $url;
            }

            foreach ([
                'storage/' . $trimmed,
                'uploads/' . $trimmed,
                'images/' . $trimmed,
                'img/' . $trimmed,
                'photos/' . $trimmed,
                'artists/' . $trimmed,
                'avatars/' . $trimmed,
                'storage/artists/' . $trimmed,
                'storage/avatars/' . $trimmed,
                'uploads/artists/' . $trimmed,
                'uploads/avatars/' . $trimmed,
            ] as $candidate) {
                if (is_file(public_path($candidate))) {
                    $url = asset($candidate);
                    return $bustCache ? $appendVersionParam($url, public_path($candidate)) : $url;
                }
            }

            if (class_exists('\Illuminate\Support\Facades\Storage')) {
                try {
                    $diskPath = preg_replace('#^storage/#', '', $trimmed);
                    if (\Illuminate\Support\Facades\Storage::disk('public')->exists($diskPath)) {
                        $url = \Illuminate\Support\Facades\Storage::url($diskPath);
                        $absStoragePath = storage_path('app/public/' . $diskPath);
                        return $bustCache ? $appendVersionParam($url, $absStoragePath) : $url;
                    }
                } catch (\Throwable $e) {
                }
            }

            $baseName = basename($trimmed);
            $baseLower = strtolower($baseName);
            $stemLower = strtolower(pathinfo($baseName, PATHINFO_FILENAME));

            if ($baseLower !== '' && isset($publicFileByFullName[$baseLower])) {
                $matchedRel = $publicFileByFullName[$baseLower];
                $url = asset($matchedRel);
                return $bustCache ? $appendVersionParam($url, public_path($matchedRel)) : $url;
            }
            if ($stemLower !== '' && isset($publicFileByStem[$stemLower])) {
                $matchedRel = $publicFileByStem[$stemLower];
                $url = asset($matchedRel);
                return $bustCache ? $appendVersionParam($url, public_path($matchedRel)) : $url;
            }

            $fallbackUrl = asset($trimmed);
            return $bustCache ? $appendVersionParam($fallbackUrl) : $fallbackUrl;
        };

        $extractRawPhoto = function ($model) {
            if (!is_object($model)) {
                return null;
            }
            $fields = [
                'photo_url', 'photo', 'photo_path', 'image', 'image_path', 'avatar', 'avatar_path',
                'image_url', 'avatar_url', 'picture', 'thumbnail',
                'foto', 'foto_url', 'foto_path', 'gambar', 'gambar_url', 'gambar_path',
            ];
            foreach ($fields as $field) {
                $val = $model->{$field} ?? null;
                if (is_string($val) && trim($val) !== '') {
                    return trim($val);
                }
            }
            if (method_exists($model, 'getAttributes')) {
                foreach ($model->getAttributes() as $key => $val) {
                    if (is_string($val) && trim($val) !== '' && (
                        str_contains($key, 'photo') || str_contains($key, 'image') ||
                        str_contains($key, 'avatar') || str_contains($key, 'foto') || str_contains($key, 'gambar')
                    )) {
                        return trim($val);
                    }
                }
            }
            return null;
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

        $photoByExactName = [];
        $photoByNormalizedName = [];

        foreach ($allSortedEntries as $grp) {
            foreach ($grp->artists as $art) {
                $src = $formatImageSrc($extractRawPhoto($art));
                if (!$src) {
                    continue;
                }
                foreach ([$art->stage_name ?? null, $art->name ?? null, $art->birth_name ?? null] as $rawName) {
                    $exactKey = strtolower(trim((string) $rawName));
                    $normKey = $normalizeName($rawName);
                    if ($exactKey !== '' && !isset($photoByExactName[$exactKey])) {
                        $photoByExactName[$exactKey] = $src;
                    }
                    if ($normKey !== '' && !isset($photoByNormalizedName[$normKey])) {
                        $photoByNormalizedName[$normKey] = $src;
                    }
                }
            }
        }

        foreach ($allSortedEntries as $grp) {
            $grpSrc = $formatImageSrc($extractRawPhoto($grp));
            if (!$grpSrc) {
                continue;
            }
            $exactGrp = strtolower(trim((string) ($grp->name ?? '')));
            $normGrp = $normalizeName($grp->name ?? '');
            if ($exactGrp !== '' && !isset($photoByExactName[$exactGrp])) {
                $photoByExactName[$exactGrp] = $grpSrc;
            }
            if ($normGrp !== '' && !isset($photoByNormalizedName[$normGrp])) {
                $photoByNormalizedName[$normGrp] = $grpSrc;
            }
        }

        $findSharedPhotoByName = function ($artist) use ($normalizeName, $photoByExactName, $photoByNormalizedName) {
            foreach ([$artist->stage_name ?? null, $artist->name ?? null, $artist->birth_name ?? null] as $rawName) {
                $exactKey = strtolower(trim((string) $rawName));
                if ($exactKey !== '' && isset($photoByExactName[$exactKey])) {
                    return $photoByExactName[$exactKey];
                }
            }

            foreach ([$artist->stage_name ?? null, $artist->name ?? null, $artist->birth_name ?? null] as $rawName) {
                $normKey = $normalizeName($rawName);
                if ($normKey !== '' && isset($photoByNormalizedName[$normKey])) {
                    return $photoByNormalizedName[$normKey];
                }
            }

            return null;
        };

        $getArtistPhoto = function ($artist) use ($extractRawPhoto, $formatImageSrc, $findSharedPhotoByName, $makeFallbackAvatar) {
            $direct = $formatImageSrc($extractRawPhoto($artist));
            if ($direct) {
                return $direct;
            }

            $shared = $findSharedPhotoByName($artist);
            if ($shared) {
                return $shared;
            }

            return $makeFallbackAvatar($artist->stage_name ?? ($artist->name ?? 'Artis'));
        };

        $getEntityPhoto = function ($entity) use ($extractRawPhoto, $formatImageSrc, $normalizeName, $photoByExactName, $photoByNormalizedName, $makeFallbackAvatar) {
            $src = $formatImageSrc($extractRawPhoto($entity));
            if ($src) {
                return $src;
            }

            $exactEntity = strtolower(trim((string) ($entity->name ?? '')));
            if ($exactEntity !== '' && isset($photoByExactName[$exactEntity])) {
                return $photoByExactName[$exactEntity];
            }

            $normEntity = $normalizeName($entity->name ?? '');
            if ($normEntity !== '' && isset($photoByNormalizedName[$normEntity])) {
                return $photoByNormalizedName[$normEntity];
            }

            return $makeFallbackAvatar($entity->name ?? 'SM');
        };

        $sortedGroups = $allSortedEntries->filter(fn($item) => !$item->is_sub_unit_flag && !$isSoloEntry($item))->values();
        $sortedSubUnits = $allSortedEntries->filter(fn($item) => $item->is_sub_unit_flag)->values();
        $sortedSolos = $allSortedEntries->filter(fn($item) => $isSoloEntry($item))->values();

        $allArtistOccurrences = $allSortedEntries->flatMap(function ($group) use ($isSoloEntry, $getArtistPhoto, $extractRawPhoto, $formatImageSrc, $findSharedPhotoByName) {
            $entryIsSolo = $isSoloEntry($group);
            return $group->artists->map(function ($artist) use ($group, $entryIsSolo, $getArtistPhoto, $extractRawPhoto, $formatImageSrc, $findSharedPhotoByName) {
                $rawPhoto = $extractRawPhoto($artist);
                $resolvedPhoto = $getArtistPhoto($artist);
                $occ = new \stdClass();
                $occ->id = $artist->id ?? null;
                $occ->name = $artist->name ?? null;
                $occ->stage_name = $artist->stage_name ?? ($artist->name ?? 'Artis');
                $occ->birth_name = $artist->birth_name ?? $occ->stage_name;
                $occ->position = $artist->position ?? 'Member';
                $occ->photo = $rawPhoto;
                $occ->is_solo = (bool) ($artist->is_solo ?? false);
                $occ->group_name = $group->name;
                $occ->group_id = $group->id;
                $occ->agency_name = $group->agency_name;
                $occ->generation_label = $group->generation_label;
                $occ->status_label = $group->status_label;
                $occ->is_sub_unit_flag = $group->is_sub_unit_flag;
                $occ->is_solo_flag = (bool) ($artist->is_solo ?? false) || $entryIsSolo;
                $occ->has_valid_direct_photo = $formatImageSrc($rawPhoto) !== null || $findSharedPhotoByName($artist) !== null;
                $occ->resolved_photo = $resolvedPhoto;
                return $occ;
            });
        });

        $uniqueArtistsMap = [];
        foreach ($allArtistOccurrences as $occ) {
            $displayName = trim((string) ($occ->stage_name ?? $occ->name ?? 'Artis'));
            $dedupKey = $normalizeName($displayName);
            if ($dedupKey === '') {
                $dedupKey = 'artist_' . ($occ->id ?? spl_object_id($occ));
            }

            $occHasPhoto = (bool) $occ->has_valid_direct_photo;

            if (!isset($uniqueArtistsMap[$dedupKey])) {
                $item = new \stdClass();
                $item->id = $occ->id;
                $item->name = $occ->name;
                $item->stage_name = $displayName;
                $item->birth_name = $occ->birth_name;
                $item->position = $occ->position;
                $item->photo = $occ->photo;
                $item->resolved_photo = $occ->resolved_photo;
                $item->group_name = $occ->group_name;
                $item->agency_name = $occ->agency_name;
                $item->generation_label = $occ->generation_label;
                $item->status_label = $occ->status_label;
                $item->is_solo_flag = $occ->is_solo_flag;
                $item->all_groups = [$occ->group_name];
                $item->all_positions = array_values(array_filter([trim((string) ($occ->position ?? ''))]));
                $item->has_solo_any = (bool) $occ->is_solo_flag;
                $item->has_own_photo = $occHasPhoto;
                $uniqueArtistsMap[$dedupKey] = $item;
            } else {
                $existing = $uniqueArtistsMap[$dedupKey];
                if (!in_array($occ->group_name, $existing->all_groups, true)) {
                    $existing->all_groups[] = $occ->group_name;
                }
                foreach (explode(',', (string) ($occ->position ?? '')) as $posPart) {
                    $posTrim = trim($posPart);
                    if ($posTrim !== '' && !in_array($posTrim, $existing->all_positions, true)) {
                        $existing->all_positions[] = $posTrim;
                    }
                }
                $existing->has_solo_any = $existing->has_solo_any || (bool) $occ->is_solo_flag;

                if (!$existing->has_own_photo && $occHasPhoto) {
                    $existing->resolved_photo = $occ->resolved_photo;
                    $existing->photo = $occ->photo;
                    $existing->has_own_photo = true;
                    $existing->group_name = $occ->group_name;
                    $existing->generation_label = $occ->generation_label;
                    $existing->status_label = $occ->status_label;
                    $existing->agency_name = $occ->agency_name;
                }
            }
        }

        $uniqueArtists = collect(array_values($uniqueArtistsMap))->map(function ($art) {
            $art->groups_display = implode(', ', $art->all_groups);
            if (empty($art->position) && !empty($art->all_positions)) {
                $art->position = implode(', ', $art->all_positions);
            }
            return $art;
        });

        $activeUser = auth()->user();
        if ($activeUser && method_exists($activeUser, 'refresh')) {
            try {
                $activeUser->refresh();
            } catch (\Throwable $e) {
            }
        }

        $userBiasText = trim((string) (
            ($activeUser->bias ?? null)
            ?: ($activeUser->favorite_bias ?? null)
            ?: ($activeUser ? session('bias_favorit_' . $activeUser->id, '') : '')
        ));

        $hasSelectedBias = $userBiasText !== '';
        $biasPhotoUrl = null;
        $matchedBiasLabel = $userBiasText;

        if ($hasSelectedBias) {
            $biasLower = strtolower($userBiasText);
            $keywords = array_values(array_filter(
                preg_split('/[\s,\-\/\(\)\|]+/', $biasLower),
                fn($w) => strlen($w) >= 2 && !in_array($w, ['nct', 'sm', 'dan', 'atau'])
            ));

            foreach ($allArtistOccurrences as $art) {
                $stage = strtolower(trim((string) ($art->stage_name ?? $art->name ?? '')));
                $birth = strtolower(trim((string) ($art->birth_name ?? '')));

                $isDirectMatch = ($stage !== '' && ($biasLower === $stage || str_contains($biasLower, $stage)))
                    || ($birth !== '' && ($biasLower === $birth || str_contains($biasLower, $birth)));

                $isKeywordMatch = false;
                if (!$isDirectMatch && $stage !== '') {
                    foreach ($keywords as $kw) {
                        if ($stage === $kw || str_contains($stage, $kw)) {
                            $isKeywordMatch = true;
                            break;
                        }
                    }
                }

                if ($isDirectMatch || $isKeywordMatch) {
                    $rawPhoto = $art->resolved_photo ?? ($art->photo ?? null);
                    if (!empty($rawPhoto)) {
                        $biasPhotoUrl = $formatImageSrc($rawPhoto);
                        $matchedBiasLabel = $art->stage_name ?? $userBiasText;
                        break;
                    }
                }
            }

            if (!$biasPhotoUrl) {
                foreach ($allSortedEntries as $grpItem) {
                    $gName = strtolower(trim((string) ($grpItem->name ?? '')));
                    if ($gName !== '' && ($biasLower === $gName || str_contains($biasLower, $gName) || str_contains($gName, $biasLower))) {
                        $rawPhoto = $extractRawPhoto($grpItem);
                        $resolvedGrpBias = $formatImageSrc($rawPhoto);
                        if ($resolvedGrpBias) {
                            $biasPhotoUrl = $resolvedGrpBias;
                            $matchedBiasLabel = $grpItem->name;
                            break;
                        }
                    }
                }
            }
        }

        $showBiasRightPane = $hasSelectedBias && $biasPhotoUrl;

        $userAvatarUrl = null;
        if ($activeUser && !session('avatar_removed_' . $activeUser->id, false)) {
            $rawAvatar = $extractRawPhoto($activeUser);
            if (empty($rawAvatar) && method_exists($activeUser, 'getRawOriginal')) {
                $rawAvatar = trim((string) ($activeUser->getRawOriginal('avatar') ?? ''));
            }
            if (empty($rawAvatar)) {
                $rawAvatar = trim((string) (
                    session('user_avatar_' . $activeUser->id, '')
                    ?: session('avatar_' . $activeUser->id, '')
                    ?: session('profile_photo_' . $activeUser->id, '')
                ));
            }
            if (!empty($rawAvatar)) {
                $userAvatarUrl = $formatImageSrc($rawAvatar, true);
            }
            if (empty($userAvatarUrl) && is_dir(public_path('uploads'))) {
                $prefix = 'user_' . $activeUser->id . '_';
                $matchedFiles = [];
                foreach (scandir(public_path('uploads')) as $f) {
                    if ($f === '.' || $f === '..') {
                        continue;
                    }
                    if (str_starts_with(strtolower($f), strtolower($prefix))) {
                        $full = public_path('uploads/' . $f);
                        if (is_file($full)) {
                            $matchedFiles[filemtime($full) ?: 0] = $f;
                        }
                    }
                }
                if (!empty($matchedFiles)) {
                    krsort($matchedFiles);
                    $latestFile = reset($matchedFiles);
                    $userAvatarUrl = asset('uploads/' . rawurlencode($latestFile)) . '?v=' . time();
                }
            }
        }
    @endphp

    @if($showBiasRightPane)
        <div aria-hidden="true"
             class="pointer-events-none fixed inset-y-0 right-0 w-full sm:w-[45vw] md:w-[38vw] lg:w-[33vw] z-0 overflow-hidden select-none">
            <img src="{{ $biasPhotoUrl }}"
                 alt="{{ $matchedBiasLabel }}"
                 onerror="this.onerror=null;this.src='{{ $makeFallbackAvatar($matchedBiasLabel) }}';"
                 class="w-full h-full object-cover object-top opacity-100 contrast-105 saturate-105 transition-all duration-500"
                 style="-webkit-mask-image: linear-gradient(to right, rgba(0, 0, 0, 0) 0%, rgba(0, 0, 0, 0.55) 14%, rgba(0, 0, 0, 0.92) 28%, rgba(0, 0, 0, 1) 42%); mask-image: linear-gradient(to right, rgba(0, 0, 0, 0) 0%, rgba(0, 0, 0, 0.55) 14%, rgba(0, 0, 0, 0.92) 28%, rgba(0, 0, 0, 1) 42%);">
            <div class="absolute bottom-4 left-6 px-3.5 py-1.5 rounded-full bg-white/95 backdrop-blur-xs border border-pink-200 text-xs font-bold text-rose-600 shadow-sm">
                💖 Bias: {{ $matchedBiasLabel }}
            </div>
        </div>
    @endif

    <div class="relative z-10 space-y-7 {{ $showBiasRightPane ? 'w-full lg:w-[63vw] max-w-5xl lg:ml-8 xl:ml-12 mr-auto' : 'max-w-6xl mx-auto' }}">

        <div class="flex flex-wrap justify-between items-center gap-4 bg-white p-6 rounded-2xl shadow border border-pink-200">
            <div>
                <h1 class="text-2xl font-black text-rose-600">SM Entertainment Database</h1>
                <p class="text-xs text-slate-500 mt-0.5">Daftar grup, sub unit, solo, artis, album, dan member.</p>
            </div>

            <div class="flex items-center gap-2.5">
                @auth
                <a href="{{ route('users.edit', auth()->id()) }}" class="flex items-center gap-2 bg-pink-100 hover:bg-pink-200 p-1.5 pr-3.5 rounded-full transition" title="Pengaturan Akun">
                    <div class="w-9 h-9 rounded-full bg-rose-500 text-white font-bold flex items-center justify-center text-sm shadow overflow-hidden">
                        @if($userAvatarUrl)
                            <img src="{{ $userAvatarUrl }}" alt="Avatar"
                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                 class="w-full h-full object-cover">
                            <span style="display:none;" class="w-full h-full items-center justify-center">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </span>
                        @else
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        @endif
                    </div>
                    <span class="text-xs font-semibold text-rose-700 hidden sm:inline">{{ auth()->user()->name }}</span>
                </a>
                @else
                <a href="{{ route('login') }}" class="flex items-center gap-2 bg-rose-500 hover:bg-rose-600 text-white px-4 py-2 rounded-full text-xs font-bold shadow transition" title="Login Akun">
                    Login
                </a>
                @endauth

                @auth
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

                        <a href="{{ route('kpop.create', ['type' => 'solo']) }}"
                           class="group flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-pink-50 transition mt-0.5">
                            <span class="w-8 h-8 rounded-full bg-pink-100 text-rose-600 border border-pink-200 flex items-center justify-center font-bold text-base leading-none group-hover:bg-rose-500 group-hover:text-white group-hover:border-rose-500 group-hover:scale-105 transition">
                                +
                            </span>
                            <div class="flex flex-col">
                                <span class="text-xs font-extrabold text-slate-800 group-hover:text-rose-600 transition">Add Solo</span>
                                <span class="text-[10px] text-slate-400">Tambah artis solo baru lengkap</span>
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
                @endauth
            </div>
        </div>

        <div class="space-y-3">
            <h2 class="text-lg font-bold text-slate-700">Daftar Grup, Sub Unit, Solo &amp; Artis SM Entertainment</h2>

            <div class="relative w-full">
                <input type="text"
                       id="kpopSearchInput"
                       oninput="applyKpopSearch()"
                       placeholder="Cari nama grup, sub unit, solo, member, posisi, generasi, atau status..."
                       class="w-full pl-4 pr-10 py-2.5 rounded-2xl bg-white border border-pink-200 text-sm text-slate-700 placeholder-slate-400 focus:outline-none focus:border-rose-500 shadow-xs">
                <button type="button"
                        id="clearSearchBtn"
                        onclick="clearKpopSearch()"
                        title="Hapus pencarian"
                        class="hidden absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-600 text-sm font-bold cursor-pointer">
                    &times;
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                <div class="inline-flex flex-wrap items-center bg-white p-1 rounded-2xl border border-pink-200 shadow-sm">
                    <button type="button" id="btnTabGrup" onclick="switchKpopTab('grup')"
                            class="px-4 py-1.5 rounded-xl text-xs font-bold bg-rose-500 text-white shadow-xs transition cursor-pointer">
                        Grup ({{ $sortedGroups->count() }})
                    </button>
                    <button type="button" id="btnTabSubUnit" onclick="switchKpopTab('sub_unit')"
                            class="px-4 py-1.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-pink-50 transition cursor-pointer">
                        Sub Unit ({{ $sortedSubUnits->count() }})
                    </button>
                    <button type="button" id="btnTabSolo" onclick="switchKpopTab('solo')"
                            class="px-4 py-1.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-pink-50 transition cursor-pointer">
                        Solo ({{ $sortedSolos->count() }})
                    </button>
                    <button type="button" id="btnTabArtis" onclick="switchKpopTab('artis')"
                            class="px-4 py-1.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-pink-50 transition cursor-pointer">
                        Artis ({{ $uniqueArtists->count() }})
                    </button>
                </div>
            </div>
        </div>

        <div id="sectionGrup" class="space-y-6">
            @forelse($sortedGroups as $group)
                @php
                    $memberNamesSearch = $group->artists->map(fn($a) => ($a->stage_name ?? '') . ' ' . ($a->birth_name ?? '') . ' ' . ($a->position ?? '') . (!empty($a->is_solo) ? ' solo' : ''))->implode(' ');
                    $albumNamesSearch = $group->albums->map(fn($al) => ($al->title ?? '') . ' ' . ($al->type ?? ''))->implode(' ');
                    $groupSearchText = strtolower($group->name . ' grup ' . $group->generation_label . ' ' . $group->status_label . ' ' . $group->agency_name . ' ' . $memberNamesSearch . ' ' . $albumNamesSearch);
                @endphp
                <div class="group-card bg-white rounded-2xl shadow border border-pink-100 p-6 space-y-6"
                     data-search="{{ $groupSearchText }}">

                    <div class="flex flex-wrap justify-between items-start gap-3 border-b pb-4">
                        <div class="flex items-center gap-4">
                            <img src="{{ $getEntityPhoto($group) }}" alt="{{ $group->name }}"
                                 onerror="this.onerror=null;this.src='{{ $makeFallbackAvatar($group->name) }}';"
                                 class="w-16 h-16 rounded-2xl object-cover shadow border border-pink-200">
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
                        @auth
                        <div class="flex items-center gap-2">
                            <a href="{{ route('kpop.show', $group->id) }}" class="bg-pink-100 text-rose-600 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-pink-200">Detail</a>
                            <a href="{{ route('kpop.edit', $group->id) }}" class="bg-amber-100 text-amber-700 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-amber-200">Edit</a>
                            <form action="{{ route('kpop.destroy', $group->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus grup ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="bg-red-100 text-red-600 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-red-200">Hapus</button>
                            </form>
                        </div>
                        @endauth
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <div class="bg-pink-50/40 p-4 rounded-xl border border-pink-100 space-y-3">
                            <h4 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Daftar Member / Artis</h4>
                            <div class="grid grid-cols-2 gap-3">
                                @forelse($group->artists as $artist)
                                    @php
                                        $artistStage = $artist->stage_name ?? ($artist->name ?? 'Artis');
                                        $artistImg = $getArtistPhoto($artist);
                                    @endphp
                                    <a href="{{ route('kpop.artists.show', $artist->id) }}"
                                       data-artist-name="{{ $artistStage }}"
                                       class="flex items-center gap-3 bg-white p-2.5 rounded-xl border border-pink-100 hover:border-rose-300 shadow-sm transition">
                                        <img src="{{ $artistImg }}" alt="{{ $artistStage }}"
                                             onerror="this.onerror=null;this.src='{{ $makeFallbackAvatar($artistStage) }}';"
                                             class="artist-avatar-img w-10 h-10 rounded-full object-cover">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <p class="text-xs font-bold text-slate-800 truncate">{{ $artistStage }}</p>
                                                @if(!empty($artist->is_solo))
                                                    <span class="px-1.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[9px] font-bold">Solo</span>
                                                @endif
                                            </div>
                                            <p class="text-[10px] text-slate-500 truncate">{{ $artist->position }}</p>
                                        </div>
                                    </a>
                                @empty
                                    <p class="text-xs text-slate-400 italic col-span-2">Belum ada data member.</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="bg-pink-50/40 p-4 rounded-xl border border-pink-100 space-y-3">
                            <h4 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Daftar Album</h4>
                            <div class="space-y-2">
                                @forelse($group->albums as $album)
                                    <div class="flex justify-between items-center bg-white p-3 rounded-xl border border-pink-100 shadow-sm">
                                        <p class="text-xs font-bold text-slate-800 truncate">{{ $album->title }}</p>
                                        <span class="bg-pink-100 text-rose-600 text-[10px] font-bold px-2.5 py-1 rounded-lg shrink-0">{{ $album->type }}</span>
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

        <div id="sectionSubUnit" class="hidden space-y-6">
            @forelse($sortedSubUnits as $subUnit)
                @php
                    $memberNamesSearch = $subUnit->artists->map(fn($a) => ($a->stage_name ?? '') . ' ' . ($a->birth_name ?? '') . ' ' . ($a->position ?? '') . (!empty($a->is_solo) ? ' solo' : ''))->implode(' ');
                    $albumNamesSearch = $subUnit->albums->map(fn($al) => ($al->title ?? '') . ' ' . ($al->type ?? ''))->implode(' ');
                    $subUnitSearchText = strtolower($subUnit->name . ' sub unit ' . $subUnit->generation_label . ' ' . $subUnit->status_label . ' ' . $subUnit->agency_name . ' ' . $memberNamesSearch . ' ' . $albumNamesSearch);
                @endphp
                <div class="subunit-card bg-white rounded-2xl shadow border border-pink-100 p-6 space-y-6"
                     data-search="{{ $subUnitSearchText }}">

                    <div class="flex flex-wrap justify-between items-start gap-3 border-b pb-4">
                        <div class="flex items-center gap-4">
                            <img src="{{ $getEntityPhoto($subUnit) }}" alt="{{ $subUnit->name }}"
                                 onerror="this.onerror=null;this.src='{{ $makeFallbackAvatar($subUnit->name) }}';"
                                 class="w-16 h-16 rounded-2xl object-cover shadow border border-pink-200">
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
                        @auth
                        <div class="flex items-center gap-2">
                            <a href="{{ route('kpop.show', $subUnit->id) }}" class="bg-pink-100 text-rose-600 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-pink-200">Detail</a>
                            <a href="{{ route('kpop.edit', $subUnit->id) }}" class="bg-amber-100 text-amber-700 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-amber-200">Edit</a>
                            <form action="{{ route('kpop.destroy', $subUnit->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus sub unit ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="bg-red-100 text-red-600 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-red-200">Hapus</button>
                            </form>
                        </div>
                        @endauth
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <div class="bg-pink-50/40 p-4 rounded-xl border border-pink-100 space-y-3">
                            <h4 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Daftar Member / Artis</h4>
                            <div class="grid grid-cols-2 gap-3">
                                @forelse($subUnit->artists as $artist)
                                    @php
                                        $artistStage = $artist->stage_name ?? ($artist->name ?? 'Artis');
                                        $artistImg = $getArtistPhoto($artist);
                                    @endphp
                                    <a href="{{ route('kpop.artists.show', $artist->id) }}"
                                       data-artist-name="{{ $artistStage }}"
                                       class="flex items-center gap-3 bg-white p-2.5 rounded-xl border border-pink-100 hover:border-rose-300 shadow-sm transition">
                                        <img src="{{ $artistImg }}" alt="{{ $artistStage }}"
                                             onerror="this.onerror=null;this.src='{{ $makeFallbackAvatar($artistStage) }}';"
                                             class="artist-avatar-img w-10 h-10 rounded-full object-cover">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <p class="text-xs font-bold text-slate-800 truncate">{{ $artistStage }}</p>
                                                @if(!empty($artist->is_solo))
                                                    <span class="px-1.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[9px] font-bold">Solo</span>
                                                @endif
                                            </div>
                                            <p class="text-[10px] text-slate-500 truncate">{{ $artist->position }}</p>
                                        </div>
                                    </a>
                                @empty
                                    <p class="text-xs text-slate-400 italic col-span-2">Belum ada data member.</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="bg-pink-50/40 p-4 rounded-xl border border-pink-100 space-y-3">
                            <h4 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Daftar Album</h4>
                            <div class="space-y-2">
                                @forelse($subUnit->albums as $album)
                                    <div class="flex justify-between items-center bg-white p-3 rounded-xl border border-pink-100 shadow-sm">
                                        <p class="text-xs font-bold text-slate-800 truncate">{{ $album->title }}</p>
                                        <span class="bg-pink-100 text-rose-600 text-[10px] font-bold px-2.5 py-1 rounded-lg shrink-0">{{ $album->type }}</span>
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

        <div id="sectionSolo" class="hidden space-y-6">
            @forelse($sortedSolos as $solo)
                @php
                    $memberNamesSearch = $solo->artists->map(fn($a) => ($a->stage_name ?? '') . ' ' . ($a->birth_name ?? '') . ' ' . ($a->position ?? ''))->implode(' ');
                    $albumNamesSearch = $solo->albums->map(fn($al) => ($al->title ?? '') . ' ' . ($al->type ?? ''))->implode(' ');
                    $soloSearchText = strtolower($solo->name . ' solo ' . $solo->generation_label . ' ' . $solo->status_label . ' ' . $solo->agency_name . ' ' . $memberNamesSearch . ' ' . $albumNamesSearch);
                @endphp
                <div class="solo-card bg-white rounded-2xl shadow border border-pink-100 p-6 space-y-6"
                     data-search="{{ $soloSearchText }}">

                    <div class="flex flex-wrap justify-between items-start gap-3 border-b pb-4">
                        <div class="flex items-center gap-4">
                            <img src="{{ $getEntityPhoto($solo) }}" alt="{{ $solo->name }}"
                                 onerror="this.onerror=null;this.src='{{ $makeFallbackAvatar($solo->name) }}';"
                                 class="w-16 h-16 rounded-2xl object-cover shadow border border-pink-200">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-xl font-black text-slate-800">{{ $solo->name }}</h3>
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[11px] font-bold">
                                        Solo
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-pink-100 text-rose-600 text-[11px] font-bold">
                                        {{ $solo->generation_label }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $solo->status_badge_class }}">
                                        {{ $solo->status_label }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Debut: {{ $solo->debut_date }} &bull; <span class="font-semibold text-rose-600">{{ $solo->generation_label }}</span> &bull; Status: <span class="font-semibold text-slate-700">{{ $solo->status_label }}</span> | Agensi: {{ $solo->agency_name }}
                                </p>
                            </div>
                        </div>
                        @auth
                        <div class="flex items-center gap-2">
                            <a href="{{ route('kpop.show', $solo->id) }}" class="bg-pink-100 text-rose-600 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-pink-200">Detail</a>
                            <a href="{{ route('kpop.edit', $solo->id) }}" class="bg-amber-100 text-amber-700 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-amber-200">Edit</a>
                            <form action="{{ route('kpop.destroy', $solo->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus data solo ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="bg-red-100 text-red-600 px-3 py-1.5 rounded-xl text-xs font-semibold hover:bg-red-200">Hapus</button>
                            </form>
                        </div>
                        @endauth
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <div class="bg-pink-50/40 p-4 rounded-xl border border-pink-100 space-y-3">
                            <h4 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Profil Artis Solo</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @forelse($solo->artists as $artist)
                                    @php
                                        $artistStage = $artist->stage_name ?? ($artist->name ?? 'Artis');
                                        $artistImg = $getArtistPhoto($artist);
                                    @endphp
                                    <a href="{{ route('kpop.artists.show', $artist->id) }}"
                                       data-artist-name="{{ $artistStage }}"
                                       class="flex items-center gap-3 bg-white p-2.5 rounded-xl border border-pink-100 hover:border-rose-300 shadow-sm transition">
                                        <img src="{{ $artistImg }}" alt="{{ $artistStage }}"
                                             onerror="this.onerror=null;this.src='{{ $makeFallbackAvatar($artistStage) }}';"
                                             class="artist-avatar-img w-10 h-10 rounded-full object-cover">
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">{{ $artistStage }}</p>
                                            <p class="text-[10px] text-slate-500">{{ $artist->position }} &bull; Solo</p>
                                        </div>
                                    </a>
                                @empty
                                    <p class="text-xs text-slate-400 italic col-span-2">Belum ada data artis solo.</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="bg-pink-50/40 p-4 rounded-xl border border-pink-100 space-y-3">
                            <h4 class="text-xs font-bold text-rose-600 uppercase tracking-wider">Daftar Album</h4>
                            <div class="space-y-2">
                                @forelse($solo->albums as $album)
                                    <div class="flex justify-between items-center bg-white p-3 rounded-xl border border-pink-100 shadow-sm">
                                        <p class="text-xs font-bold text-slate-800 truncate">{{ $album->title }}</p>
                                        <span class="bg-pink-100 text-rose-600 text-[10px] font-bold px-2.5 py-1 rounded-lg shrink-0">{{ $album->type }}</span>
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
                    Belum ada data solo. Silakan buka menu titik tiga di kanan atas lalu pilih <b>"Add Solo"</b>!
                </div>
            @endforelse

            <div id="noSoloSearchResult" class="hidden bg-white rounded-2xl shadow border border-pink-100 p-8 text-center text-slate-400 text-sm">
                Tidak ada data solo yang cocok dengan kata kunci pencarian.
            </div>
        </div>

        <div id="sectionArtis" class="hidden space-y-4">
            @if($uniqueArtists->isEmpty())
                <div class="bg-white rounded-2xl shadow border border-pink-100 p-8 text-center text-slate-400 text-sm">
                    Belum ada data artis/member yang terdaftar.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach($uniqueArtists as $artist)
                        @php
                            $stageName = $artist->stage_name ?? $artist->name;
                            $birthName = $artist->birth_name ?? $stageName;
                            $position = $artist->position ?? 'Member';
                            $isSoloItem = (bool) ($artist->has_solo_any ?? $artist->is_solo_flag ?? false);
                            $artistPhoto = $artist->resolved_photo ?? $getArtistPhoto($artist);
                            $groupsListText = $artist->groups_display ?? $artist->group_name;
                            $artistSearchText = strtolower($stageName . ' ' . $birthName . ' ' . $position . ' ' . $groupsListText . ' ' . $artist->generation_label . ' ' . $artist->status_label . ' ' . $artist->agency_name . ($isSoloItem ? ' solo' : ''));
                        @endphp
                        <button type="button"
                                onclick="openArtistQuickModal(this)"
                                data-search="{{ $artistSearchText }}"
                                data-stage-name="{{ $stageName }}"
                                data-birth-name="{{ $birthName }}"
                                data-position="{{ $position }}"
                                data-group-name="{{ $groupsListText }}"
                                data-agency-name="{{ $artist->agency_name }}"
                                data-generation-label="{{ $artist->generation_label }}"
                                data-status-label="{{ $artist->status_label }}"
                                data-is-solo="{{ $isSoloItem ? '1' : '0' }}"
                                data-photo="{{ $artistPhoto }}"
                                class="artist-card w-full text-left bg-white hover:bg-pink-50/40 rounded-2xl shadow border border-pink-100 hover:border-rose-300 p-5 flex items-start gap-4 transition cursor-pointer">
                            <img src="{{ $artistPhoto }}" alt="{{ $stageName }}"
                                 onerror="this.onerror=null;this.src='{{ $makeFallbackAvatar($stageName) }}';"
                                 class="artist-avatar-img w-24 h-24 rounded-2xl object-cover border-2 border-pink-100 shadow-sm shrink-0">

                            <div class="flex-1 min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <h3 class="text-base font-black text-slate-900 truncate">{{ $stageName }}</h3>
                                        @if($isSoloItem)
                                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold shrink-0">
                                                Solo
                                            </span>
                                        @endif
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full bg-pink-100 text-rose-600 text-[10px] font-bold truncate max-w-[220px]">
                                        {{ $groupsListText }} &bull; {{ $artist->generation_label }}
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
                                    Grup / Unit: <span class="font-bold text-slate-700">{{ $groupsListText }}</span> ({{ $artist->generation_label }} &bull; {{ $artist->status_label }} &bull; {{ $artist->agency_name }})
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

    <div id="artistQuickModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 md:p-8 shadow-xl border border-pink-200 relative">
            <button type="button" onclick="closeArtistQuickModal()"
                    class="absolute top-4 right-4 w-8 h-8 rounded-full bg-pink-100 text-rose-600 font-bold flex items-center justify-center hover:bg-pink-200 transition cursor-pointer">
                &times;
            </button>

            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6">
                <img id="quickModalPhoto" src="" alt=""
                     onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=' + encodeURIComponent(this.alt || 'Artis') + '&background=fce7f3&color=e11d48&size=200';"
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
                            <span class="text-slate-400 block text-[11px]">Grup &amp; Info</span>
                            <span id="quickModalGroup" class="font-semibold text-slate-700"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let activeKpopTab = 'grup';

        function toggleKpopMenu(event) {
            event.stopPropagation();
            const menu = document.getElementById('kpopDropdownMenu');
            if (menu) menu.classList.toggle('hidden');
        }

        document.addEventListener('click', function () {
            const menu = document.getElementById('kpopDropdownMenu');
            if (menu && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
            }
        });

        function switchKpopTab(tab) {
            activeKpopTab = tab;

            const sections = {
                grup: document.getElementById('sectionGrup'),
                sub_unit: document.getElementById('sectionSubUnit'),
                solo: document.getElementById('sectionSolo'),
                artis: document.getElementById('sectionArtis'),
            };

            const buttons = {
                grup: document.getElementById('btnTabGrup'),
                sub_unit: document.getElementById('btnTabSubUnit'),
                solo: document.getElementById('btnTabSolo'),
                artis: document.getElementById('btnTabArtis'),
            };

            Object.entries(sections).forEach(([key, el]) => {
                if (!el) return;
                if (key === tab) el.classList.remove('hidden');
                else el.classList.add('hidden');
            });

            Object.entries(buttons).forEach(([key, btn]) => {
                if (!btn) return;
                if (key === tab) {
                    btn.className = 'px-4 py-1.5 rounded-xl text-xs font-bold bg-rose-500 text-white shadow-xs transition cursor-pointer';
                } else {
                    btn.className = 'px-4 py-1.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-pink-50 transition cursor-pointer';
                }
            });

            applyKpopSearch();
        }

        function filterCards(selector, noResultId, query) {
            const cards = document.querySelectorAll(selector);
            const noResult = document.getElementById(noResultId);
            if (!cards.length) return;

            let visibleCount = 0;
            cards.forEach(card => {
                const text = (card.dataset.search || '').toLowerCase();
                const match = !query || text.includes(query);
                card.classList.toggle('hidden', !match);
                if (match) visibleCount++;
            });

            if (noResult) {
                noResult.classList.toggle('hidden', visibleCount > 0);
            }
        }

        function applyKpopSearch() {
            const input = document.getElementById('kpopSearchInput');
            const clearBtn = document.getElementById('clearSearchBtn');
            const query = (input?.value || '').trim().toLowerCase();

            if (clearBtn) {
                clearBtn.classList.toggle('hidden', query.length === 0);
            }

            filterCards('.group-card', 'noGroupSearchResult', query);
            filterCards('.subunit-card', 'noSubUnitSearchResult', query);
            filterCards('.solo-card', 'noSoloSearchResult', query);
            filterCards('.artist-card', 'noArtistSearchResult', query);
        }

        function clearKpopSearch() {
            const input = document.getElementById('kpopSearchInput');
            if (input) {
                input.value = '';
                applyKpopSearch();
                input.focus();
            }
        }

        function openArtistQuickModal(button) {
            const d = button.dataset;
            const soloTag = d.isSolo === '1' ? 'Solo • ' : '';

            document.getElementById('quickModalPhoto').src = d.photo || '';
            document.getElementById('quickModalPhoto').alt = d.stageName || '';
            document.getElementById('quickModalGroupBadge').textContent = `${soloTag}${d.groupName || ''} • ${d.generationLabel || ''}`.trim();
            document.getElementById('quickModalStageName').textContent = d.stageName || '';
            document.getElementById('quickModalBirthName').textContent = d.birthName || d.stageName || '';
            document.getElementById('quickModalPosition').textContent = d.position || 'Member';
            document.getElementById('quickModalGroup').textContent = `${d.groupName || ''} (${d.generationLabel || ''} • ${d.statusLabel || ''} • ${d.agencyName || ''})${d.isSolo === '1' ? ' • Solo' : ''}`;

            const modal = document.getElementById('artistQuickModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeArtistQuickModal() {
            const modal = document.getElementById('artistQuickModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.getElementById('artistQuickModal')?.addEventListener('click', function (e) {
            if (e.target === this) closeArtistQuickModal();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeArtistQuickModal();
            }
        });
    </script>
</body>
</html>