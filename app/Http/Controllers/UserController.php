<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UserController extends Controller
{
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        return redirect()->route('users.edit', Auth::id());
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
        ]);

        $createData = [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ];

        if (Schema::hasColumn('users', 'avatar')) {
            $createData['avatar'] = null;
        }

        User::create($createData);

        return redirect()->route('kpop.index');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);

        return view('users.edit', compact('user'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'photo_file' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'bias' => 'nullable|string|max:255',
        ]);

        $biasValue = $request->filled('bias') ? trim((string) $request->input('bias')) : null;

        $data = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        if (Schema::hasColumn('users', 'bias')) {
            $data['bias'] = $biasValue;
            $user->bias = $biasValue;
        }
        if (Schema::hasColumn('users', 'favorite_bias')) {
            $data['favorite_bias'] = $biasValue;
            $user->favorite_bias = $biasValue;
        }

        if ($request->input('remove_photo') === '1') {
            session()->forget('user_avatar_data_uri_' . $user->id);

            if (Schema::hasColumn('users', 'avatar')) {
                $oldAvatar = trim((string) ($user->getRawOriginal('avatar') ?? ''));
                if ($oldAvatar !== '' && !str_starts_with($oldAvatar, 'http')) {
                    $oldFull = public_path(ltrim($oldAvatar, '/'));
                    if (is_file($oldFull)) {
                        @unlink($oldFull);
                    }
                }
                $data['avatar'] = null;
                $user->avatar = null;
            }
        }

        if ($request->hasFile('photo_file')) {
            $uploadPath = public_path('uploads');
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            if (Schema::hasColumn('users', 'avatar')) {
                $oldAvatar = trim((string) ($user->getRawOriginal('avatar') ?? ''));
                if ($oldAvatar !== '' && !str_starts_with($oldAvatar, 'http')) {
                    $oldFull = public_path(ltrim($oldAvatar, '/'));
                    if (is_file($oldFull)) {
                        @unlink($oldFull);
                    }
                }
            }

            $file = $request->file('photo_file');
            $cleanName = preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
            $filename = 'user_' . $user->id . '_' . time() . '_' . $cleanName;
            $file->move($uploadPath, $filename);

            $relativeAvatarPath = 'uploads/' . $filename;

            if (Schema::hasColumn('users', 'avatar')) {
                $data['avatar'] = $relativeAvatarPath;
                $user->avatar = $relativeAvatarPath;
            }
        }

        $user->forceFill($data);
        $user->save();

        session(['bias_favorit_' . $user->id => $biasValue ?? '']);

        return redirect()
            ->route('kpop.index')
            ->with('success', 'Profil dan foto profil berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $isCurrentUser = (int) Auth::id() === (int) $user->id;

        if (Schema::hasColumn('users', 'avatar')) {
            $oldAvatar = trim((string) ($user->getRawOriginal('avatar') ?? ''));
            if ($oldAvatar !== '' && !str_starts_with($oldAvatar, 'http')) {
                $oldFull = public_path(ltrim($oldAvatar, '/'));
                if (is_file($oldFull)) {
                    @unlink($oldFull);
                }
            }
        }

        session()->forget([
            'bias_favorit_' . $user->id,
            'user_avatar_data_uri_' . $user->id,
        ]);

        if ($isCurrentUser) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }

        $user->delete();

        return redirect()->route('kpop.index')->with('success', 'Akun berhasil dihapus.');
    }
}