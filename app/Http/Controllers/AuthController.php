<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Tampilkan halaman login
    public function showLogin()
    {
        return view('auth.login');
    }

    // Proses login bebas (Auto-Register jika email belum ada)
    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Cek apakah email sudah ada, kalau belum otomatis dibuatkan akun baru!
        $user = User::firstOrCreate(
            ['email' => $request->email],
            [
                'name' => explode('@', $request->email)[0], // Ambil nama otomatis dari depan @email
                'password' => Hash::make($request->password),
            ]
        );

        // Langsung login-kan user tersebut secara otomatis
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/kpop');
    }

    // Proses logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}