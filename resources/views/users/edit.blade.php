<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun & Bias - SM Entertainment</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-pink-50 text-slate-800 font-sans min-h-screen flex items-center justify-center p-4">

    <!-- POPUP NOTIFIKASI SUKSES -->
    @if(session('success'))
        <div id="popup-success" class="fixed top-5 right-5 z-50 bg-white border-l-4 border-rose-500 shadow-xl rounded-2xl p-4 flex items-center gap-3 animate-bounce">
            <div class="w-8 h-8 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center font-bold">✓</div>
            <div>
                <p class="text-xs font-bold text-slate-800">Berhasil!</p>
                <p class="text-xs text-slate-500">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('popup-success').remove()" class="ml-4 text-slate-400 hover:text-slate-600 text-sm font-bold">&times;</button>
        </div>
        <script>
            setTimeout(() => {
                const popup = document.getElementById('popup-success');
                if(popup) popup.remove();
            }, 4000);
        </script>
    @endif

    <div class="max-w-md w-full bg-white rounded-2xl shadow-lg border border-pink-200 p-8 space-y-6">
        
        <div>
            <h1 class="text-2xl font-black text-rose-600">Pengaturan Akun & Bias</h1>
            <p class="text-xs text-slate-500 mt-1">Perbarui profil admin dan pilih atau ketik bias K-Pop favoritmu.</p>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 p-3 rounded-xl text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('users.update', $user->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <!-- FOTO PROFIL -->
            <div class="flex items-center gap-4 bg-pink-50/50 p-4 rounded-xl border border-pink-100">
                <div class="w-14 h-14 rounded-full bg-rose-500 text-white font-bold flex items-center justify-center text-lg shadow overflow-hidden">
                    @if(isset($user->avatar) && $user->avatar)
                        <img src="{{ $user->avatar }}" alt="Avatar" class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    @endif
                </div>
                <div class="flex-1">
                    <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Foto Profil</label>
                    <input type="file" name="photo_file" class="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-rose-700 hover:file:bg-pink-200">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Nama</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required 
                    class="w-full px-4 py-2 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 uppercase mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required 
                    class="w-full px-4 py-2 rounded-xl border border-pink-200 focus:outline-none focus:border-rose-500 text-sm">
            </div>

            <!-- INPUT BISA PILIH DARI LIST SM ENTERTAINMENT ATAU KETIK SENDIRI -->
            <div>
                <label class="block text-xs font-bold text-slate-600 uppercase mb-1">💖 Bias / Grup K-Pop Favorit</label>
                <!-- Mendukung variabel database 'bias' maupun 'favorite_bias' agar tidak kosong setelah disubmit -->
                <input type="text" name="bias" list="bias-list" value="{{ old('bias', $user->bias ?? ($user->favorite_bias ?? '')) }}" placeholder="Pilih dari list atau ketik sendiri..." 
                    class="w-full px-4 py-2 rounded-xl border border-pink-200 bg-white focus:outline-none focus:border-rose-500 text-sm">
                
                <datalist id="bias-list">
                    <option value="NCT (Jeno / Jaehyun / Haechan)">
                    <option value="aespa (Karina / Winter)">
                    <option value="Red Velvet">
                    <option value="EXO">
                    <option value="SHINee">
                    <option value="Super Junior">
                    <option value="Girls' Generation (SNSD)">
                    <option value="TVXQ!">
                    <option value="BoA">
                    <option value="RIIZE">
                </datalist>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="flex-1 bg-rose-500 text-white font-semibold py-2.5 rounded-xl text-sm hover:bg-rose-600 shadow">Simpan Perubahan</button>
                <a href="{{ route('kpop.index') }}" class="px-4 py-2.5 bg-pink-100 text-rose-600 font-semibold rounded-xl text-sm hover:bg-pink-200 text-center">Kembali</a>
            </div>
        </form>

    </div>
</body>
</html>