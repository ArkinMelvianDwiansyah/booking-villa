<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogger
{
    public function log(
        string $aksi,
        string $entitas,
        ?int $entitasId = null,
        ?array $before = null,
        ?array $after = null,
        ?User $actor = null,
        ?Request $request = null,
    ): ActivityLog {
        $req = $request ?? (app()->bound('request') ? request() : null);
        $user = $actor ?? auth()->user();

        $perubahan = null;
        if ($before !== null || $after !== null) {
            $perubahan = [
                'before' => $before,
                'after' => $after,
            ];
        }

        return ActivityLog::query()->create([
            'user_id' => $user?->id,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'perubahan' => $perubahan,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent() ? mb_substr((string) $req->userAgent(), 0, 255) : null,
        ]);
    }
}
