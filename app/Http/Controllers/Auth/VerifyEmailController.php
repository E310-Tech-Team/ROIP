<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\EmailVerificationCodeService;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(Request $request, EmailVerificationCodeService $service): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ]);

        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        $ok = $service->verifyForUser($request->user(), (string) $request->input('code'));

        if (! $ok) {
            return back()->withErrors([
                'code' => 'Invalid or expired verification code.',
            ]);
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
