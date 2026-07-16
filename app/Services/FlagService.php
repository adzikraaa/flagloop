<?php

namespace App\Services;

use App\Models\Flag;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FlagService
{
    public function __construct(
        protected AuditLogService $auditLogService,
        protected FlagEvaluationService $evaluationService,
    ) {}

    public function create(array $data, User $actor): Flag
    {
        AuditLogService::setActor($actor);

        return DB::transaction(function () use ($data) {
            $flag = Flag::create([
                'key' => $data['key'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'default_enabled' => $data['default_enabled'] ?? false,
                'rollout_percentage' => $data['rollout_percentage'] ?? 0,
            ]);

            $this->syncTargetingRules($flag, $data['targeting_rules'] ?? []);

            return $flag;
        });
    }

    public function update(Flag $flag, array $data, User $actor): Flag
    {
        AuditLogService::setActor($actor);

        return DB::transaction(function () use ($flag, $data) {
            $flag->update([
                'key' => $data['key'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'default_enabled' => $data['default_enabled'] ?? false,
                'rollout_percentage' => $data['rollout_percentage'] ?? 0,
            ]);

            $this->syncTargetingRules($flag, $data['targeting_rules'] ?? []);
            $this->evaluationService->invalidateCache($flag);

            return $flag;
        });
    }

    private function syncTargetingRules(Flag $flag, array $rules): void
    {
        $incomingIds = collect($rules)->filter(fn ($r) => isset($r['id']) && $r['id'])->pluck('id')->toArray();

        $flag->targetingRules()->whereNotIn('id', $incomingIds)->get()->each->delete();

        foreach ($rules as $rule) {
            if (isset($rule['id']) && $rule['id']) {
                $flag->targetingRules()->where('id', $rule['id'])->update([
                    'type' => $rule['type'],
                    'value' => $rule['value'],
                ]);
            } else {
                $flag->targetingRules()->create([
                    'type' => $rule['type'],
                    'value' => $rule['value'],
                ]);
            }
        }
    }

    public function toggleEnabled(Flag $flag, User $actor): Flag
    {
        AuditLogService::setActor($actor);

        return DB::transaction(function () use ($flag) {
            $flag->update(['default_enabled' => ! $flag->default_enabled]);

            $this->evaluationService->invalidateCache($flag);

            return $flag;
        });
    }

    public function delete(Flag $flag, User $actor): void
    {
        AuditLogService::setActor($actor);

        DB::transaction(function () use ($flag) {
            $this->evaluationService->invalidateCache($flag);

            $flag->delete();
        });
    }
}
