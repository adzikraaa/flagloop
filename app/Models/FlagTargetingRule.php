<?php

namespace App\Models;

use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlagTargetingRule extends Model
{
    use HasFactory;

    public const CREATED_AT = null;

    public const UPDATED_AT = null;

    protected $fillable = [
        'flag_id',
        'type',
        'value',
    ];

    protected static function booted(): void
    {
        static::created(function (FlagTargetingRule $rule) {
            $flag = $rule->flag;

            app(AuditLogService::class)->log(
                $flag,
                AuditLogService::$actor,
                'targeting_rule_added',
                null,
                ['type' => $rule->type, 'value' => $rule->value],
            );
        });

        static::deleted(function (FlagTargetingRule $rule) {
            $flag = $rule->flag;

            app(AuditLogService::class)->log(
                $flag,
                AuditLogService::$actor,
                'targeting_rule_removed',
                ['type' => $rule->type, 'value' => $rule->value],
                null,
            );
        });
    }

    public function flag(): BelongsTo
    {
        return $this->belongsTo(Flag::class);
    }
}
