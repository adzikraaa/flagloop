<?php

namespace App\Models;

use App\Notifications\FlagChangedNotification;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Notification;

class Flag extends Model
{
    use HasFactory, SoftDeletes;

    public const UPDATED_AT = null;

    protected array $auditBefore = [];

    protected $fillable = [
        'key',
        'name',
        'description',
        'default_enabled',
        'rollout_percentage',
    ];

    protected $casts = [
        'default_enabled' => 'boolean',
        'rollout_percentage' => 'integer',
    ];

    protected static function booted(): void
    {
        static::created(function (Flag $flag) {
            app(AuditLogService::class)->log(
                $flag,
                AuditLogService::$actor,
                'created',
                null,
                $flag->only(['key', 'name', 'description', 'default_enabled', 'rollout_percentage']),
            );
        });

        static::updating(function (Flag $flag) {
            $flag->auditBefore = $flag->getOriginal();
        });

        static::updated(function (Flag $flag) {
            if (empty($flag->auditBefore)) {
                return;
            }

            $before = collect($flag->auditBefore)->only([
                'key', 'name', 'description', 'default_enabled', 'rollout_percentage',
            ])->toArray();

            $after = $flag->only(['key', 'name', 'description', 'default_enabled', 'rollout_percentage']);

            $changedKeys = array_keys(array_diff_assoc($after, $before));
            $onlyToggled = $changedKeys === ['default_enabled'];

            $action = $onlyToggled ? 'toggled' : 'updated';

            app(AuditLogService::class)->log(
                $flag,
                AuditLogService::$actor,
                $action,
                $before,
                $after,
            );

            if (AuditLogService::$actor && ($onlyToggled || in_array('rollout_percentage', $changedKeys))) {
                $changes = [];
                foreach ($changedKeys as $key) {
                    $old = $before[$key] ?? null;
                    $new = $after[$key] ?? null;
                    $changes[] = "{$key}: ".json_encode($old).' → '.json_encode($new);
                }

                Notification::route('slack_webhook', config('services.slack.webhook_url'))
                    ->notify(new FlagChangedNotification(
                        $flag,
                        AuditLogService::$actor,
                        $action,
                        implode("\n", $changes),
                    ));
            }
        });

        static::deleted(function (Flag $flag) {
            app(AuditLogService::class)->log(
                $flag,
                AuditLogService::$actor,
                'deleted',
                $flag->only(['key', 'name', 'description', 'default_enabled', 'rollout_percentage']),
                null,
            );
        });
    }

    public function targetingRules(): HasMany
    {
        return $this->hasMany(FlagTargetingRule::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(FlagAuditLog::class);
    }
}
