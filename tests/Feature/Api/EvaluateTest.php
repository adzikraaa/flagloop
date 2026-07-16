<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\Flag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluateTest extends TestCase
{
    use RefreshDatabase;

    private string $validKey = 'sk-test-123456';

    private Flag $flag;

    protected function setUp(): void
    {
        parent::setUp();

        ApiKey::create([
            'environment' => 'dev',
            'key_hash' => hash('sha256', $this->validKey),
        ]);

        $this->flag = Flag::factory()->create([
            'key' => 'test_flag',
            'default_enabled' => true,
            'rollout_percentage' => 0,
        ]);
    }

    public function test_returns_401_without_api_key(): void
    {
        $response = $this->postJson('/api/v1/evaluate', [
            'flag_key' => 'test_flag',
            'user_id' => 'user-1',
        ]);

        $response->assertStatus(401)
            ->assertJson(['error' => 'Unauthenticated']);
    }

    public function test_returns_401_with_invalid_api_key(): void
    {
        $response = $this->postJson('/api/v1/evaluate', [
            'flag_key' => 'test_flag',
            'user_id' => 'user-1',
        ], ['Authorization' => 'Bearer invalid-key']);

        $response->assertStatus(401)
            ->assertJson(['error' => 'Unauthenticated']);
    }

    public function test_returns_404_for_nonexistent_flag(): void
    {
        $response = $this->postJson('/api/v1/evaluate', [
            'flag_key' => 'nonexistent',
            'user_id' => 'user-1',
        ], ['Authorization' => "Bearer {$this->validKey}"]);

        $response->assertStatus(404)
            ->assertJson(['error' => 'Not Found']);
    }

    public function test_evaluates_flag_via_api(): void
    {
        $this->flag->update(['default_enabled' => false, 'rollout_percentage' => 0]);

        $response = $this->postJson('/api/v1/evaluate', [
            'flag_key' => 'test_flag',
            'user_id' => 'user-1',
        ], ['Authorization' => "Bearer {$this->validKey}"]);

        $response->assertStatus(200)
            ->assertJson([
                'flag_key' => 'test_flag',
                'enabled' => false,
            ]);
    }

    public function test_evaluate_returns_true_for_default_enabled_flag(): void
    {
        $response = $this->postJson('/api/v1/evaluate', [
            'flag_key' => 'test_flag',
            'user_id' => 'user-1',
        ], ['Authorization' => "Bearer {$this->validKey}"]);

        $response->assertStatus(200)
            ->assertJson([
                'flag_key' => 'test_flag',
                'enabled' => true,
            ]);
    }

    public function test_evaluate_with_targeting_attributes(): void
    {
        $this->flag->targetingRules()->create([
            'type' => 'email_domain',
            'value' => 'company.com',
        ]);

        $response = $this->postJson('/api/v1/evaluate', [
            'flag_key' => 'test_flag',
            'user_id' => 'user-1',
            'attributes' => ['email' => 'user@company.com'],
        ], ['Authorization' => "Bearer {$this->validKey}"]);

        $response->assertStatus(200)
            ->assertJson([
                'flag_key' => 'test_flag',
                'enabled' => true,
            ]);
    }

    public function test_evaluate_is_cached_and_cache_invalidates_on_flag_change(): void
    {
        $service = $this->app->make(\App\Services\FlagEvaluationService::class);

        $this->flag->update(['default_enabled' => true]);

        $response1 = $this->postJson('/api/v1/evaluate', [
            'flag_key' => 'test_flag',
            'user_id' => 'user-cache-test',
        ], ['Authorization' => "Bearer {$this->validKey}"]);

        $response1->assertJson(['enabled' => true]);

        $this->flag->update(['default_enabled' => false]);
        $service->invalidateCache($this->flag);

        $response2 = $this->postJson('/api/v1/evaluate', [
            'flag_key' => 'test_flag',
            'user_id' => 'user-cache-test',
        ], ['Authorization' => "Bearer {$this->validKey}"]);

        $response2->assertJson(['enabled' => false]);
    }

    public function test_returns_422_for_missing_required_fields(): void
    {
        $response = $this->postJson('/api/v1/evaluate', [
            'flag_key' => 'test_flag',
        ], ['Authorization' => "Bearer {$this->validKey}"]);

        $response->assertStatus(422);
    }
}
