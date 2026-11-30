<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SM Entertainment Database</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white rounded-3xl shadow-lg border border-pink-200 p-8 space-y-6">

        <div class="text-center space-y-1.5">
            <h1 class="text-2xl font-black text-rose-600">SM Entertainment</h1>
            <p class="text-xs text-slate-500">Isi nama akun, email, dan password bebas untuk masuk ke dashboard.</p>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <p>&bull; {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="login_name" class="block text-xs font-bold text-slate-600 uppercase mb-1">
                    Nama Akun
                </label>
                <input id="login_name"
                       type="text"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       placeholder="Contoh: fajr"
                       class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
            </div>

            <div>
                <label for="login_email" class="block text-xs font-bold text-slate-600 uppercase mb-1">
                    Email
                </label>
                <input id="login_email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       placeholder="Contoh: user@sm.com"
                       class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
            </div>

            <div>
                <label for="login_password" class="block text-xs font-bold text-slate-600 uppercase mb-1">
                    Password
                </label>
                <div class="relative">
                    <input id="login_password"
                           type="password"
                           name="password"
                           required
                           placeholder="Masukkan password apa saja"
                           class="w-full pl-4 pr-12 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
                    <button type="button"
                            onclick="toggleLoginPassword()"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-rose-500 hover:text-rose-700 cursor-pointer">
                        Lihat
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="w-full py-2.5 rounded-xl bg-rose-500 hover:bg-rose-600 text-white font-bold text-sm shadow cursor-pointer transition">
                Masuk ke Dashboard
            </button>
        </form>

    </div>

    <script>
        function toggleLoginPassword() {
            const input = document.getElementById('login_password');
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>