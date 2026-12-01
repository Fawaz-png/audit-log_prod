<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\SessionSecurity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionSecurityController extends Controller
{
    public function destroy(Request $request, string $session, SessionSecurity $sessionSecurity): RedirectResponse
    {
        $user = $request->user();
        $sessionId = $sessionSecurity->resolveSessionId($user, $session);

        abort_if($sessionId === null, 404);

        DB::table('sessions')->where('id', $sessionId)->where('user_id', $user->id)->delete();

        if (hash_equals($request->session()->getId(), $sessionId)) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('success', 'This session has been signed out.');
        }

        return back()->with('success', 'The selected session has been signed out.');
    }

    public function revokeOtherSessions(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $request, $auditLogger): void {
            $user = $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $user->increment('session_version');
            $user->refresh();

            $request->session()->put('auth_session_version', (int) $user->session_version);

            $auditLogger->record(
                'OTHER_SESSIONS_REVOKED',
                $user,
                $user,
                null,
                ['session_version' => (int) $user->session_version]
            );
        });

        return back()->with('success', 'Other signed-in sessions have been revoked.');
    }
}
