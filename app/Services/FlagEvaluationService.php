<?php

namespace App\Services;

use App\Models\Flag;
use Illuminate\Support\Facades\Cache;

class FlagEvaluationService
{
    public function evaluate(string $flagKey, string $userId, array $attributes = []): bool
    {
        $flag = Flag::where('key', $flagKey)->first();

        if (! $flag) {
            return false;
        }

        try {
            $version = Cache::remember("flag_ver:{$flag->id}", 86400, fn () => 1);

            $cacheKey = "flag_eval:{$flag->id}:v{$version}:{$userId}";

            return Cache::remember($cacheKey, 10, function () use ($flagKey, $userId, $attributes, $flag) {
                return $this->resolve($flagKey, $userId, $attributes, $flag);
            });
        } catch (\Exception $e) {
            return $this->resolve($flagKey, $userId, $attributes, $flag);
        }
    }

    public function invalidateCache(Flag $flag): void
    {
        try {
            Cache::increment("flag_ver:{$flag->id}");
        } catch (\Exception $e) {
            // Cache down — invalidation is non-critical, skip silently
        }
    }

    private function resolve(string $flagKey, string $userId, array $attributes, Flag $flag): bool
    {
        foreach ($flag->targetingRules as $rule) {
            if ($rule->type === 'email_domain' && isset($attributes['email'])) {
                $domain = $rule->value;
                if (str_ends_with($attributes['email'], "@$domain")) {
                    return true;
                }
            }

            if ($rule->type === 'user_id_list') {
                $userIds = array_map('trim', explode(',', $rule->value));
                if (in_array($userId, $userIds, true)) {
                    return true;
                }
            }
        }

        $hash = crc32("{$flagKey}:{$userId}") % 100;
        if ($hash < $flag->rollout_percentage) {
            return true;
        }

        return $flag->default_enabled;
    }
}
