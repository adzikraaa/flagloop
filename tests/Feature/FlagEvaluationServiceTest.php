<?php

namespace Tests\Feature;

use App\Models\Flag;
use App\Services\FlagEvaluationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlagEvaluationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_evaluation_is_deterministic_for_same_input(): void
    {
        $flag = Flag::factory()->create([
            'key' => 'test_flag',
            'rollout_percentage' => 50,
            'default_enabled' => false,
        ]);

        $service = app(FlagEvaluationService::class);
        $userId = 'user-123';

        $first = $service->evaluate('test_flag', $userId);

        for ($i = 0; $i < 99; $i++) {
            $this->assertSame($first, $service->evaluate('test_flag', $userId));
        }
    }

    public function test_different_users_can_get_different_results(): void
    {
        Flag::factory()->create([
            'key' => 'rollout_flag',
            'rollout_percentage' => 50,
            'default_enabled' => false,
        ]);

        $service = app(FlagEvaluationService::class);

        $results = [];
        for ($i = 0; $i < 100; $i++) {
            $results[] = $service->evaluate('rollout_flag', "user-$i");
        }

        $trueCount = count(array_filter($results));
        $this->assertGreaterThan(0, $trueCount, 'At least some users should match 50% rollout');
        $this->assertLessThan(100, $trueCount, 'Not all users should match 50% rollout');
    }

    public function test_returns_false_for_nonexistent_flag(): void
    {
        $service = app(FlagEvaluationService::class);

        $this->assertFalse($service->evaluate('nonexistent_flag', 'user-1'));
    }

    public function test_email_domain_targeting_returns_true(): void
    {
        $flag = Flag::factory()->create([
            'key' => 'domain_flag',
            'rollout_percentage' => 0,
            'default_enabled' => false,
        ]);

        $flag->targetingRules()->create([
            'type' => 'email_domain',
            'value' => 'company.com',
        ]);

        $service = app(FlagEvaluationService::class);

        $this->assertTrue($service->evaluate('domain_flag', 'user-1', [
            'email' => 'user@company.com',
        ]));
    }

    public function test_email_domain_targeting_does_not_match_wrong_domain(): void
    {
        $flag = Flag::factory()->create([
            'key' => 'domain_flag_2',
            'rollout_percentage' => 0,
            'default_enabled' => false,
        ]);

        $flag->targetingRules()->create([
            'type' => 'email_domain',
            'value' => 'company.com',
        ]);

        $service = app(FlagEvaluationService::class);

        $this->assertFalse($service->evaluate('domain_flag_2', 'user-1', [
            'email' => 'user@other.com',
        ]));
    }

    public function test_user_id_list_targeting_returns_true(): void
    {
        $flag = Flag::factory()->create([
            'key' => 'userlist_flag',
            'rollout_percentage' => 0,
            'default_enabled' => false,
        ]);

        $flag->targetingRules()->create([
            'type' => 'user_id_list',
            'value' => 'user-1,user-2,user-3',
        ]);

        $service = app(FlagEvaluationService::class);

        $this->assertTrue($service->evaluate('userlist_flag', 'user-2'));
        $this->assertFalse($service->evaluate('userlist_flag', 'user-99'));
    }

    public function test_targeting_rule_takes_precedence_over_rollout(): void
    {
        $flag = Flag::factory()->create([
            'key' => 'precedence_flag',
            'rollout_percentage' => 0,
            'default_enabled' => false,
        ]);

        $flag->targetingRules()->create([
            'type' => 'user_id_list',
            'value' => 'special-user',
        ]);

        $service = app(FlagEvaluationService::class);

        $this->assertTrue($service->evaluate('precedence_flag', 'special-user'));
    }

    public function test_falls_back_to_default_enabled_when_no_rules_or_rollout_match(): void
    {
        $flag = Flag::factory()->create([
            'key' => 'fallback_flag',
            'rollout_percentage' => 0,
            'default_enabled' => true,
        ]);

        $service = app(FlagEvaluationService::class);

        $this->assertTrue($service->evaluate('fallback_flag', 'some-user'));
    }
}
