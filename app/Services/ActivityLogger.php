<?php

namespace App\Services;

use App\Models\ActivityLog;

/** NFR-012: catatan aktivitas penting (login, harga, pembatalan, opname). */
class ActivityLogger
{
    public static function record(string $action, string $description, ?int $userId = null): void
    {
        ActivityLog::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'description' => mb_substr($description, 0, 250),
        ]);
    }
}
