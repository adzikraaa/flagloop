<?php

namespace App\Services;

use App\Models\Flag;
use App\Models\FlagAuditLog;
use App\Models\User;

class AuditLogService
{
    public static ?User $actor = null;

    public static function setActor(?User $user): void
    {
        self::$actor = $user;
    }

    public function log(Flag $flag, ?User $actor, string $action, ?array $before = null, ?array $after = null): FlagAuditLog
    {
        return FlagAuditLog::create([
            'flag_id' => $flag->id,
            'user_id' => $actor?->id,
            'action' => $action,
            'before_value' => $before,
            'after_value' => $after,
        ]);
    }
}
