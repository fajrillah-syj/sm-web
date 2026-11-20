<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Group;
use Illuminate\Http\Request;

class KpopApiController extends Controller
{
    public function agencies()
    {
        $agencies = Agency::with('groups.artists', 'groups.albums')->get();

        return response()->json([
            'status' => true,
            'message' => 'Data agency K-Pop berhasil diambil',
            'data' => $agencies,
        ], 200);
    }

    public function groups()
    {
        $groups = Group::with(['agency', 'artists', 'albums'])->get();

        return response()->json([
            'status' => true,
            'message' => 'Data grup K-Pop berhasil diambil',
            'data' => $groups,
        ], 200);
    }

    public function showGroup($id)
    {
        $group = Group::with(['agency', 'artists', 'albums'])->find($id);

        if (!$group) {
            return response()->json([
                'status' => false,
                'message' => 'Data grup tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Detail grup K-Pop berhasil diambil',
            'data' => $group,
        ], 200);
    }

    public function storeGroup(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'debut_date' => 'required|date',
            'photo' => 'nullable|string',
            'agency_id' => 'nullable|exists:agencies,id',
        ]);

        $agencyId = $validated['agency_id'] ?? Agency::first()?->id;

        if (!$agencyId) {
            return response()->json([
                'status' => false,
                'message' => 'Agency belum tersedia di database',
            ], 422);
        }

        $group = Group::create([
            'agency_id' => $agencyId,
            'name' => $validated['name'],
            'debut_date' => $validated['debut_date'],
            'photo' => $validated['photo'] ?? 'https://images.unsplash.com/photo-1526478806334-5fd488fcaabc?auto=format&fit=crop&w=600&q=80',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Grup K-Pop berhasil ditambahkan',
            'data' => $group->load(['agency', 'artists', 'albums']),
        ], 201);
    }

    public function updateGroup(Request $request, $id)
    {
        $group = Group::find($id);

        if (!$group) {
            return response()->json([
                'status' => false,
                'message' => 'Data grup tidak ditemukan',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'debut_date' => 'sometimes|required|date',
            'photo' => 'nullable|string',
        ]);

        $group->update([
            'name' => $validated['name'] ?? $group->name,
            'debut_date' => $validated['debut_date'] ?? $group->debut_date,
            'photo' => $validated['photo'] ?? $group->photo,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Grup K-Pop berhasil diperbarui',
            'data' => $group->load(['agency', 'artists', 'albums']),
        ], 200);
    }

    public function destroyGroup($id)
    {
        $group = Group::find($id);

        if (!$group) {
            return response()->json([
                'status' => false,
                'message' => 'Data grup tidak ditemukan',
            ], 404);
        }

        $group->delete();

        return response()->json([
            'status' => true,
            'message' => 'Grup K-Pop berhasil dihapus',
        ], 200);
    }

    public function artists()
    {
        $artists = Artist::with('group')->get();

        return response()->json([
            'status' => true,
            'message' => 'Data artis / member berhasil diambil',
            'data' => $artists,
        ], 200);
    }

    public function albums()
    {
        $albums = Album::with('group')->get();

        return response()->json([
            'status' => true,
            'message' => 'Data album berhasil diambil',
            'data' => $albums,
        ], 200);
    }
}