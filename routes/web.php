<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KpopController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('kpop.index')
        : redirect()->route('login');
});

Route::get('/kpop', [KpopController::class, 'index'])->name('kpop.index');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/kpop/artists/{artist}', [KpopController::class, 'showArtist'])->name('kpop.artists.show');
    Route::put('/kpop/artists/{artist}', [KpopController::class, 'updateArtist'])->name('kpop.artists.update');

    Route::resource('kpop', KpopController::class)->except(['index']);

    $handleUserAvatarUpdate = function (Request $request, $id) {
        $targetId = is_numeric($id) ? (int) $id : (int) Auth::id();

        if ($targetId > 0) {
            $avatarCols = [];
            if (Schema::hasTable('users')) {
                foreach (['avatar', 'photo', 'photo_url', 'image', 'profile_photo'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $avatarCols[] = $col;
                    }
                }
            }

            if ($request->input('remove_avatar') === '1') {
                session()->forget([
                    'avatar_removed_' . $targetId,
                    'user_avatar_' . $targetId,
                    'avatar_' . $targetId,
                    'profile_photo_' . $targetId,
                ]);

                if (is_dir(public_path('uploads'))) {
                    foreach (glob(public_path('uploads/user_' . $targetId . '_*')) ?: [] as $oldFile) {
                        if (is_file($oldFile)) {
                            @unlink($oldFile);
                        }
                    }
                }

                if (!empty($avatarCols)) {
                    $nullData = [];
                    foreach ($avatarCols as $col) {
                        $nullData[$col] = null;
                    }
                    DB::table('users')->where('id', $targetId)->update($nullData);
                }
            } elseif ($request->hasFile('avatar')) {
                session()->forget('avatar_removed_' . $targetId);

                if (is_dir(public_path('uploads'))) {
                    foreach (glob(public_path('uploads/user_' . $targetId . '_*')) ?: [] as $oldFile) {
                        if (is_file($oldFile)) {
                            @unlink($oldFile);
                        }
                    }
                }

                $file = $request->file('avatar');
                $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                $baseOnly = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $safeBase = preg_replace('/[^A-Za-z0-9_-]/', '_', $baseOnly) ?: 'avatar';
                $fileName = 'user_' . $targetId . '_' . time() . '_' . $safeBase . '.' . $ext;
                $relPath = 'uploads/' . $fileName;

                if (!is_dir(public_path('uploads'))) {
                    @mkdir(public_path('uploads'), 0775, true);
                }
                $file->move(public_path('uploads'), $fileName);

                session()->put('user_avatar_' . $targetId, $relPath);
                session()->put('avatar_' . $targetId, $relPath);

                if (!empty($avatarCols)) {
                    $saveData = [];
                    foreach ($avatarCols as $col) {
                        $saveData[$col] = $relPath;
                    }
                    DB::table('users')->where('id', $targetId)->update($saveData);
                }
            }

            if ($request->has('bias')) {
                $biasVal = trim((string) $request->input('bias'));
                if ($biasVal !== '') {
                    session()->put('bias_favorit_' . $targetId, $biasVal);
                } else {
                    session()->forget('bias_favorit_' . $targetId);
                }
            }

            session()->save();
        }

        $controller = app(UserController::class);
        return $controller->update($request, $targetId);
    };

    Route::put('/users/{id}', $handleUserAvatarUpdate)->name('users.update');
    Route::patch('/users/{id}', $handleUserAvatarUpdate);
    Route::resource('users', UserController::class)->except(['update']);
});