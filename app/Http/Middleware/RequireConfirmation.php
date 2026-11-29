<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Konfirmasi wajib untuk aksi destruktif (Section 11.6.A).
 *
 * Dialog SweetAlert2 hanya kenyamanan; server tetap memeriksa `_confirmed`
 * (form) atau header `X-Confirmed: 1` (request fetch). Request tanpa
 * persetujuan ditolak sebelum menyentuh controller.
 */
class RequireConfirmation
{
    public function handle(Request $request, Closure $next): Response
    {
        $confirmed = $request->input('_confirmed')
            ?? $request->header('X-Confirmed');

        if ((string) $confirmed !== '1') {
            $message = __('ui.dialog.required');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['_confirmed' => [$message]],
                ], 423);
            }

            return back()->with('error', $message);
        }

        return $next($request);
    }
}
