<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SessionSecurity
{
    /**
     * @return array<int, array{id: string, device: string, ip_address: ?string, last_activity: int, current: bool}>
     */
    public function activeSessionsFor(Request $request, User $user): array
    {
        $key = (string) config('app.key');
        $currentSessionId = $request->session()->getId();

        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $session): array => [
                'id' => hash_hmac('sha256', $session->id, $key),
                'device' => Str::limit($session->user_agent ?: 'Unknown browser or device', 100),
                'ip_address' => $session->ip_address,
                'last_activity' => (int) $session->last_activity,
                'current' => hash_equals($currentSessionId, $session->id),
            ])
            ->all();
    }

    public function resolveSessionId(User $user, string $opaqueId): ?string
    {
        $key = (string) config('app.key');

        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->get(['id'])
            ->first(
                fn (object $record): bool => hash_equals(hash_hmac('sha256', $record->id, $key), $opaqueId)
            )
            ?->id;
    }
}
