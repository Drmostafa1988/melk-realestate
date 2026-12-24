<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureMemberIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = Auth::guard('member')->user();

        if (! $member || ! $member->is_active) {
            Auth::guard('member')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.login')
                ->withErrors(['identifier' => app()->getLocale() === 'en'
                    ? 'Your co-owner account is currently inactive. Please contact MELK management.'
                    : 'حسابك غير مفعل حالياً، يرجى التواصل مع إدارة مِلك.']);
        }

        return $next($request);
    }
}
