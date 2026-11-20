<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekAgenAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query('aktif') !== '1') {
            return response()->json([
                'status' => false,
                'message' => 'Akses ditolak: tambahkan ?aktif=1 pada URL',
            ], 403);
        }

        return $next($request);
    }
}