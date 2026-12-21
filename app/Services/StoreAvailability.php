<?php

namespace App\Services;

use App\Models\StoreSetting;
use Illuminate\Support\Facades\DB;

class StoreAvailability
{
    private const ADMIN_IDLE_TIMEOUT_MINUTES = 30;

    public function markAdminOnline(): void
    {
        $storeSetting = StoreSetting::current();

        if ($storeSetting->availability_mode === 'manual' || $storeSetting->is_online) {
            return;
        }

        $storeSetting->update(['is_online' => true]);
    }

    public function synchronize(?string $excludedSessionId = null): void
    {
        $storeSetting = StoreSetting::current();

        if ($storeSetting->availability_mode === 'manual') {
            return;
        }

        $sessionTable = config('session.table', 'sessions');
        $activeAdminSessionExists = DB::table($sessionTable.' as admin_sessions')
            ->join('users', 'users.id', '=', 'admin_sessions.user_id')
            ->where('users.is_admin', true)
            ->where('admin_sessions.last_activity', '>=', now()->subMinutes(self::ADMIN_IDLE_TIMEOUT_MINUTES)->timestamp)
            ->when(
                $excludedSessionId !== null,
                fn ($query) => $query->where('admin_sessions.id', '!=', $excludedSessionId),
            )
            ->exists();

        if ($storeSetting->is_online !== $activeAdminSessionExists) {
            $storeSetting->update(['is_online' => $activeAdminSessionExists]);
        }
    }
}
