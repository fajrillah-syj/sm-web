<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Artist;
use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;

class KpopController extends Controller
{
    public function index(Request $request)
    {
        $agencies = Agency::with('groups.artists', 'groups.albums')->get();
        $users = User::all();
        $soloArtists = Artist::with('group.agency', 'group.albums')
            ->where('is_solo', true)
            ->get();
        $filter = $request->get('filter', 'all');

        return view('kpop.index', compact('agencies', 'users', 'soloArtists', 'filter'));
    }

    public function create()
    {
        return view('kpop.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'debut_date' => 'required|date',
            'generation' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:50',
            'is_sub_unit' => 'nullable|boolean',
        ]);

        $agency = Agency::first() ?? Agency::create([
            'name' => 'SM Entertainment',
        ]);

        $groupPhoto = 'https://images.unsplash.com/photo-1526478806334-5fd488fcaabc?auto=format&fit=crop&w=600&q=80';
        if ($request->hasFile('photo_file')) {
            $file = $request->file('photo_file');
            $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $filename);
            $groupPhoto = asset('uploads/' . $filename);
        } elseif ($request->filled('photo')) {
            $groupPhoto = $request->photo;
        }

        $group = Group::create([
            'agency_id' => $agency->id,
            'name' => $request->name,
            'debut_date' => $request->debut_date,
            'generation' => $request->filled('generation') ? trim($request->generation) : null,
            'status' => $request->filled('status') ? trim($request->status) : 'Masih Aktif',
            'is_sub_unit' => $request->boolean('is_sub_unit'),
            'photo' => $groupPhoto,
        ]);

        if ($request->has('artists')) {
            foreach ($request->artists as $index => $artistData) {
                if (!empty($artistData['stage_name'])) {
                    $artistPhoto = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=200&q=80';

                    if ($request->hasFile("artists.{$index}.photo_file")) {
                        $file = $request->file("artists.{$index}.photo_file");
                        $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
                        $file->move(public_path('uploads'), $filename);
                        $artistPhoto = asset('uploads/' . $filename);
                    } elseif (!empty($artistData['photo'])) {
                        $artistPhoto = $artistData['photo'];
                    }

                    $group->artists()->create([
                        'stage_name' => $artistData['stage_name'],
                        'birth_name' => $artistData['birth_name'] ?? $artistData['stage_name'],
                        'position' => $artistData['position'] ?? 'Member',
                        'is_solo' => !empty($artistData['is_solo']),
                        'photo' => $artistPhoto,
                    ]);
                }
            }
        }

        if ($request->has('albums')) {
            foreach ($request->albums as $albumData) {
                if (!empty($albumData['title'])) {
                    $group->albums()->create([
                        'title' => $albumData['title'],
                        'type' => $albumData['type'] ?? 'Studio Album',
                        'release_date' => now()->toDateString(),
                    ]);
                }
            }
        }

        return redirect()->route('kpop.index');
    }

    public function show($id)
    {
        $group = Group::with(['agency', 'artists', 'albums'])->findOrFail($id);

        return view('kpop.show', compact('group'));
    }

    public function showArtist($id)
    {
        $artist = Artist::with(['group.agency', 'group.albums'])->findOrFail($id);

        return view('kpop.artist', compact('artist'));
    }

    public function updateArtist(Request $request, $id)
    {
        $artist = Artist::with('group')->findOrFail($id);

        $request->validate([
            'stage_name' => 'required|string|max:255',
            'birth_name' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'is_solo' => 'nullable|boolean',
            'participation_areas' => 'nullable|array',
            'participation_areas.*' => 'string|max:100',
            'participation' => 'nullable|string',
            'photo_file' => 'nullable|image|max:4096',
        ]);

        $photoPath = $artist->photo;
        if ($request->hasFile('photo_file')) {
            $file = $request->file('photo_file');
            $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $filename);
            $photoPath = asset('uploads/' . $filename);
        } elseif ($request->filled('photo')) {
            $photoPath = $request->photo;
        }

        $areas = collect($request->input('participation_areas', []))
            ->map(fn($item) => trim((string) $item))
            ->filter()
            ->unique()
            ->values();

        $notes = trim((string) $request->input('participation', ''));
        $combinedParticipation = '';

        if ($areas->isNotEmpty()) {
            $combinedParticipation .= 'Berpartisipasi dalam: ' . $areas->implode(', ');
        }
        if ($notes !== '') {
            $combinedParticipation .= ($combinedParticipation !== '' ? "\n" : '') . $notes;
        }

        $artist->update([
            'stage_name' => $request->stage_name,
            'birth_name' => $request->birth_name ?: $request->stage_name,
            'position' => $request->position ?: 'Member',
            'is_solo' => $request->has('is_solo') ? $request->boolean('is_solo') : (bool) $artist->is_solo,
            'participation' => $combinedParticipation !== '' ? $combinedParticipation : null,
            'photo' => $photoPath,
        ]);

        return redirect()
            ->route('kpop.artists.show', $artist->id)
            ->with('success', 'Biodata dan partisipasi member berhasil diperbarui.');
    }

    public function edit($id)
    {
        $group = Group::with(['artists', 'albums'])->findOrFail($id);

        return view('kpop.edit', compact('group'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'debut_date' => 'required|date',
            'generation' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:50',
            'is_sub_unit' => 'nullable|boolean',
        ]);

        $group = Group::with(['artists', 'albums'])->findOrFail($id);

        $groupPhoto = $group->photo;
        if ($request->hasFile('photo_file')) {
            $file = $request->file('photo_file');
            $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $filename);
            $groupPhoto = asset('uploads/' . $filename);
        } elseif ($request->filled('photo')) {
            $groupPhoto = $request->photo;
        }

        $group->update([
            'name' => $request->name,
            'debut_date' => $request->debut_date,
            'generation' => $request->filled('generation') ? trim($request->generation) : null,
            'status' => $request->filled('status') ? trim($request->status) : 'Masih Aktif',
            'is_sub_unit' => $request->has('is_sub_unit') ? $request->boolean('is_sub_unit') : (bool) $group->is_sub_unit,
            'photo' => $groupPhoto,
        ]);

        $rawArtists = $request->has('artists')
            ? $request->input('artists', [])
            : $request->input('members', []);

        $existingArtists = $group->artists->keyBy('id');
        $keptArtistIds = [];
        $defaultArtistPhoto = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=200&q=80';

        if (is_array($rawArtists)) {
            foreach ($rawArtists as $index => $artistData) {
                if (!is_array($artistData)) {
                    continue;
                }

                $stageName = trim((string) ($artistData['stage_name'] ?? ($artistData['name'] ?? '')));
                if ($stageName === '') {
                    continue;
                }

                $oldArtist = !empty($artistData['id']) ? $existingArtists->get((int) $artistData['id']) : null;
                $existingPhoto = ($oldArtist && is_string($oldArtist->photo) && trim($oldArtist->photo) !== '')
                    ? trim($oldArtist->photo)
                    : $defaultArtistPhoto;
                $artistPhoto = $existingPhoto;

                $file = $request->file("artists.{$index}.photo_file")
                    ?? $request->file("artists.{$index}.photo")
                    ?? $request->file("members.{$index}.photo_file")
                    ?? $request->file("members.{$index}.photo");

                if ($file) {
                    $filename = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
                    $file->move(public_path('uploads'), $filename);
                    $artistPhoto = asset('uploads/' . $filename);
                } elseif (!empty($artistData['photo']) && is_string($artistData['photo']) && trim($artistData['photo']) !== '') {
                    $artistPhoto = trim($artistData['photo']);
                }

                $position = trim((string) ($artistData['position'] ?? ($artistData['role'] ?? '')));
                $payload = [
                    'stage_name' => $stageName,
                    'birth_name' => $artistData['birth_name'] ?? ($oldArtist->birth_name ?? $stageName),
                    'position' => $position !== '' ? $position : ($oldArtist->position ?? 'Member'),
                    'is_solo' => array_key_exists('is_solo', $artistData)
                        ? filter_var($artistData['is_solo'], FILTER_VALIDATE_BOOLEAN)
                        : ($oldArtist ? (bool) $oldArtist->is_solo : false),
                    'participation' => $oldArtist->participation ?? null,
                    'photo' => $artistPhoto,
                ];

                if ($oldArtist) {
                    $oldArtist->update($payload);
                    $keptArtistIds[] = $oldArtist->id;
                } else {
                    $newArtist = $group->artists()->create($payload);
                    $keptArtistIds[] = $newArtist->id;
                }
            }
        }

        if ($request->has('artists') || $request->has('members')) {
            $group->artists()->whereNotIn('id', $keptArtistIds)->delete();
        }

        $rawAlbums = $request->input('albums', []);
        $existingAlbums = $group->albums->keyBy('id');
        $keptAlbumIds = [];

        if (is_array($rawAlbums)) {
            foreach ($rawAlbums as $albumData) {
                if (!is_array($albumData)) {
                    continue;
                }

                $title = trim((string) ($albumData['title'] ?? ($albumData['name'] ?? '')));
                if ($title === '') {
                    continue;
                }

                $oldAlbum = !empty($albumData['id']) ? $existingAlbums->get((int) $albumData['id']) : null;
                $type = trim((string) ($albumData['type'] ?? ''));

                $payload = [
                    'title' => $title,
                    'type' => $type !== '' ? $type : ($oldAlbum->type ?? 'Studio Album'),
                    'release_date' => $oldAlbum ? $oldAlbum->release_date : now()->toDateString(),
                ];

                if ($oldAlbum) {
                    $oldAlbum->update($payload);
                    $keptAlbumIds[] = $oldAlbum->id;
                } else {
                    $newAlbum = $group->albums()->create($payload);
                    $keptAlbumIds[] = $newAlbum->id;
                }
            }
        }

        if ($request->has('albums')) {
            $group->albums()->whereNotIn('id', $keptAlbumIds)->delete();
        }

        return redirect()->route('kpop.index');
    }

    public function destroy($id)
    {
        $group = Group::findOrFail($id);
        $group->delete();

        return redirect()->route('kpop.index');
    }
}