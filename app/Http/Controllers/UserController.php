<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        return redirect()->route('users.edit', auth()->id());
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

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('kpop.index');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        return view('users.edit', compact('user'));
    }

    // Update Profil, Foto, & Bias Favorit K-Pop
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'photo_file' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'bias' => 'nullable|string|max:255', // Diubah dari favorite_bias menjadi bias agar sinkron dengan form
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'bias' => $request->bias, // Disimpan ke kolom database 'bias'
        ];

        // Handle Upload Foto Profil / Avatar
        if ($request->hasFile('photo_file')) {
            $file = $request->file('photo_file');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $filename);
            $data['avatar'] = asset('uploads/' . $filename); 
        }

        $user->update($data);

        return redirect()->route('users.edit', $user->id)->with('success', 'Profil dan Bias Favorit berhasil diperbarui!');
    }

    public function destroy($id)
    {
        if (auth()->id() == $id) {
            return back()->withErrors(['error' => 'Tidak bisa menghapus akun yang sedang aktif digunakan!']);
        }

        User::findOrFail($id)->delete();
        return redirect()->route('kpop.index');
    }
}