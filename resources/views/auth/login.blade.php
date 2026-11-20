<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SM Entertainment Database</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen flex items-center justify-center px-4">
    <div class="max-w-md w-full bg-white p-8 rounded-2xl shadow border border-pink-200">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-black text-rose-600">SM Entertainment</h1>
            <p class="text-xs text-slate-500 mt-1">Please login to manage database</p>
        </div>

        @if(session('success'))
            <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-xs">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.process') }}" class="space-y-5">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm bg-pink-50/30"
                    placeholder="admin@sm.com">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Password</label>
                <input type="password" name="password" required
                    class="w-full px-4 py-2.5 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm bg-pink-50/30"
                    placeholder="••••••••">
            </div>

            <button type="submit" class="w-full bg-rose-500 text-white font-semibold py-2.5 rounded-xl text-sm hover:bg-rose-600 shadow transition">
                Login
            </button>
        </form>
    </div>
</body>
</html>