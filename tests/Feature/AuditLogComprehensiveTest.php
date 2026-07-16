<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FlagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogComprehensiveTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private FlagService $flagService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->flagService = app(FlagService::class);
    }

    public function test_created_log_has_accurate_after_value(): void
    {
        $flag = $this->flagService->create([
            'key' => 'test_flag',
            'name' => 'Test Flag',
            'description' => 'A test flag',
            'default_enabled' => true,
            'rollout_percentage' => 30,
        ], $this->user);

        $this->assertDatabaseHas('flag_audit_logs', [
            'flag_id' => $flag->id,
            'user_id' => $this->user->id,
            'action' => 'created',
        ]);

        $log = $flag->auditLogs()->where('action', 'created')->first();

        $this->assertNull($log->before_value);
        $this->assertSame([
            'key' => 'test_flag',
            'name' => 'Test Flag',
            'description' => 'A test flag',
            'default_enabled' => true,
            'rollout_percentage' => 30,
        ], $log->after_value);
    }

    public function test_updated_log_has_accurate_before_and_after(): void
    {
        $flag = $this->flagService->create([
            'key' => 'test_flag',
            'name' => 'Original Name',
            'description' => 'Original description',
            'default_enabled' => false,
            'rollout_percentage' => 10,
        ], $this->user);

        $this->flagService->update($flag, [
            'key' => 'test_flag',
            'name' => 'Updated Name',
            'description' => 'Updated description',
            'default_enabled' => true,
            'rollout_percentage' => 75,
        ], $this->user);

        $flag->refresh();

        $log = $flag->auditLogs()
            ->where('action', 'updated')
            ->latest('created_at')
            ->first();

        $this->assertNotNull($log, 'Expected an updated audit log entry');

        $this->assertSame([
            'key' => 'test_flag',
            'name' => 'Original Name',
            'description' => 'Original description',
            'default_enabled' => false,
            'rollout_percentage' => 10,
        ], $log->before_value);

        $this->assertSame([
            'key' => 'test_flag',
            'name' => 'Updated Name',
            'description' => 'Updated description',
            'default_enabled' => true,
            'rollout_percentage' => 75,
        ], $log->after_value);
    }

    public function test_toggle_has_correct_action_and_default_enabled_differs(): void
    {
        $flag = $this->flagService->create([
            'key' => 'toggle_test',
            'name' => 'Toggle Test',
            'default_enabled' => false,
            'rollout_percentage' => 50,
        ], $this->user);

        $this->flagService->toggleEnabled($flag, $this->user);

        $flag->refresh();

        $log = $flag->auditLogs()
            ->where('action', 'toggled')
            ->latest('created_at')
            ->first();

        $this->assertNotNull($log, 'Expected a toggled audit log entry');

        $this->assertSame(false, $log->before_value['default_enabled']);
        $this->assertSame(true, $log->after_value['default_enabled']);

        $this->assertSame($log->before_value['name'], $log->after_value['name']);
        $this->assertSame($log->before_value['rollout_percentage'], $log->after_value['rollout_percentage']);
    }

    public function test_deleted_log_has_accurate_before_value(): void
    {
        $flag = $this->flagService->create([
            'key' => 'delete_test',
            'name' => 'Delete Test',
            'description' => 'Will be deleted',
            'default_enabled' => true,
            'rollout_percentage' => 100,
        ], $this->user);

        $this->flagService->delete($flag, $this->user);

        $log = $flag->auditLogs()
            ->where('action', 'deleted')
            ->latest('created_at')
            ->first();

        $this->assertNotNull($log, 'Expected a deleted audit log entry');

        $this->assertSame([
            'key' => 'delete_test',
            'name' => 'Delete Test',
            'description' => 'Will be deleted',
            'default_enabled' => true,
            'rollout_percentage' => 100,
        ], $log->before_value);

        $this->assertNull($log->after_value);
    }

    public function test_targeting_rule_added_logs_accurate_values(): void
    {
        $flag = $this->flagService->create([
            'key' => 'rule_test',
            'name' => 'Rule Test',
            'default_enabled' => false,
            'rollout_percentage' => 0,
        ], $this->user);

        $this->flagService->update($flag, [
            'key' => 'rule_test',
            'name' => 'Rule Test',
            'default_enabled' => false,
            'rollout_percentage' => 0,
            'targeting_rules' => [
                ['type' => 'email_domain', 'value' => 'company.com'],
            ],
        ], $this->user);

        $log = $flag->auditLogs()
            ->where('action', 'targeting_rule_added')
            ->latest('created_at')
            ->first();

        $this->assertNotNull($log, 'Expected a targeting_rule_added audit log entry');
        $this->assertNull($log->before_value);
        $this->assertSame([
            'type' => 'email_domain',
            'value' => 'company.com',
        ], $log->after_value);

        $this->assertSame($this->user->id, $log->user_id);
    }

    public function test_targeting_rule_removed_logs_accurate_values(): void
    {
        $flag = $this->flagService->create([
            'key' => 'rule_del',
            'name' => 'Rule Del',
            'default_enabled' => false,
            'rollout_percentage' => 0,
        ], $this->user);

        $this->flagService->update($flag, [
            'key' => 'rule_del',
            'name' => 'Rule Del',
            'default_enabled' => false,
            'rollout_percentage' => 0,
            'targeting_rules' => [
                ['type' => 'user_id_list', 'value' => 'u1,u2'],
            ],
        ], $this->user);

        $flag->refresh();
        $ruleId = $flag->targetingRules()->first()->id;

        $this->flagService->update($flag, [
            'key' => 'rule_del',
            'name' => 'Rule Del',
            'default_enabled' => false,
            'rollout_percentage' => 0,
            'targeting_rules' => [],
        ], $this->user);

        $removedLog = $flag->auditLogs()
            ->where('action', 'targeting_rule_removed')
            ->latest('created_at')
            ->first();

        $this->assertNotNull($removedLog, 'Expected a targeting_rule_removed audit log entry');
        $this->assertNull($removedLog->after_value);
        $this->assertSame([
            'type' => 'user_id_list',
            'value' => 'u1,u2',
        ], $removedLog->before_value);

        $this->assertSame($this->user->id, $removedLog->user_id);
    }

    public function test_full_flag_lifecycle_audit_trail(): void
    {
        $flag = $this->flagService->create([
            'key' => 'lifecycle',
            'name' => 'Lifecycle',
            'default_enabled' => false,
            'rollout_percentage' => 0,
        ], $this->user);

        $this->flagService->update($flag, [
            'key' => 'lifecycle',
            'name' => 'Lifecycle Updated',
            'default_enabled' => true,
            'rollout_percentage' => 50,
            'targeting_rules' => [
                ['type' => 'email_domain', 'value' => 'acme.com'],
            ],
        ], $this->user);

        $this->flagService->toggleEnabled($flag->fresh(), $this->user);

        $this->flagService->delete($flag->fresh(), $this->user);

        $logs = $flag->auditLogs()->orderBy('created_at')->get();

        $this->assertCount(5, $logs, 'Expected 5 audit log entries across full lifecycle');

        $this->assertSame('created', $logs[0]->action);
        $this->assertSame('updated', $logs[1]->action);
        $this->assertSame('targeting_rule_added', $logs[2]->action);
        $this->assertSame('toggled', $logs[3]->action);
        $this->assertSame('deleted', $logs[4]->action);

        foreach ($logs as $log) {
            $this->assertSame($this->user->id, $log->user_id, "Log {$log->action} must have correct user_id");
        }
    }

    public function test_update_with_no_changes_does_not_create_audit_log(): void
    {
        $flag = $this->flagService->create([
            'key' => 'no_change',
            'name' => 'No Change',
            'default_enabled' => false,
            'rollout_percentage' => 0,
        ], $this->user);

        $createdCount = $flag->auditLogs()->count();

        $this->flagService->update($flag, [
            'key' => 'no_change',
            'name' => 'No Change',
            'default_enabled' => false,
            'rollout_percentage' => 0,
        ], $this->user);

        $this->assertEquals($createdCount, $flag->auditLogs()->count(),
            'No-op update should not create an audit log entry');
    }
}
