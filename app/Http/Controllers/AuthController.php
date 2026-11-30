<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('kpop.index');
        }

        return view('auth.login');
    }

    public function showLoginForm()
    {
        return $this->showLogin();
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $cleanName = trim($data['name']);
        $cleanEmail = strtolower(trim($data['email']));

        $user = User::where('email', $cleanEmail)->first();

        if ($user) {
            $user->name = $cleanName;
            $user->password = Hash::make($data['password']);
            $user->save();
        } else {
            $user = User::create([
                'name' => $cleanName,
                'email' => $cleanEmail,
                'password' => Hash::make($data['password']),
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('kpop.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}