<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Flags\Index;
use App\Models\Flag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FlagsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_the_flags_page(): void
    {
        $response = $this->get('/flags');

        $response->assertRedirect('/login');
    }

    public function test_it_lists_flags(): void
    {
        $user = User::factory()->create();
        $flag = Flag::factory()->create(['name' => 'Checkout Redesign']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSee('Checkout Redesign');
    }

    public function test_it_creates_a_flag(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('key', 'new_checkout')
            ->set('name', 'New Checkout')
            ->set('description', 'Rolls out the new checkout flow')
            ->set('default_enabled', true)
            ->set('rollout_percentage', 25)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('flags', [
            'key' => 'new_checkout',
            'name' => 'New Checkout',
            'default_enabled' => true,
            'rollout_percentage' => 25,
        ]);

        $flag = Flag::where('key', 'new_checkout')->firstOrFail();
        $this->assertDatabaseHas('flag_audit_logs', [
            'flag_id' => $flag->id,
            'user_id' => $user->id,
            'action' => 'created',
        ]);
    }

    public function test_it_requires_a_unique_key(): void
    {
        $user = User::factory()->create();
        Flag::factory()->create(['key' => 'existing_flag']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('key', 'existing_flag')
            ->set('name', 'Duplicate')
            ->set('rollout_percentage', 0)
            ->call('save')
            ->assertHasErrors(['key' => 'unique']);
    }

    public function test_it_updates_a_flag(): void
    {
        $user = User::factory()->create();
        $flag = Flag::factory()->create(['name' => 'Old Name']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('openEditForm', $flag->id)
            ->set('name', 'New Name')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('flags', [
            'id' => $flag->id,
            'name' => 'New Name',
        ]);
    }

    public function test_it_creates_a_flag_with_targeting_rules(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('key', 'targeted_flag')
            ->set('name', 'Targeted Flag')
            ->set('rollout_percentage', 0)
            ->set('newRuleType', 'email_domain')
            ->set('newRuleValue', 'example.com')
            ->call('addTargetingRule')
            ->set('newRuleType', 'user_id_list')
            ->set('newRuleValue', 'u1,u2,u3')
            ->call('addTargetingRule')
            ->call('save')
            ->assertHasNoErrors();

        $flag = Flag::where('key', 'targeted_flag')->firstOrFail();

        $this->assertDatabaseHas('flag_targeting_rules', [
            'flag_id' => $flag->id,
            'type' => 'email_domain',
            'value' => 'example.com',
        ]);

        $this->assertDatabaseHas('flag_targeting_rules', [
            'flag_id' => $flag->id,
            'type' => 'user_id_list',
            'value' => 'u1,u2,u3',
        ]);
    }

    public function test_it_updates_rollout_and_targeting_rules(): void
    {
        $user = User::factory()->create();
        $flag = Flag::factory()->create(['rollout_percentage' => 10]);
        $flag->targetingRules()->create(['type' => 'email_domain', 'value' => 'old.com']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('openEditForm', $flag->id)
            ->set('rollout_percentage', 75)
            ->call('save')
            ->assertHasNoErrors();

        $flag->refresh();

        $this->assertEquals(75, $flag->rollout_percentage);
        $this->assertDatabaseHas('flag_targeting_rules', [
            'flag_id' => $flag->id,
            'type' => 'email_domain',
            'value' => 'old.com',
        ]);
    }

    public function test_it_requires_valid_rollout_percentage(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('key', 'bad_rollout')
            ->set('name', 'Bad Rollout')
            ->set('rollout_percentage', 150)
            ->call('save')
            ->assertHasErrors(['rollout_percentage' => 'max']);
    }

    public function test_it_toggles_default_enabled_from_the_list(): void
    {
        $user = User::factory()->create();
        $flag = Flag::factory()->create(['default_enabled' => false]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('toggle', $flag->id);

        $this->assertDatabaseHas('flags', [
            'id' => $flag->id,
            'default_enabled' => true,
        ]);
    }

    public function test_it_soft_deletes_a_flag(): void
    {
        $user = User::factory()->create();
        $flag = Flag::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('confirmDelete', $flag->id)
            ->call('delete');

        $this->assertSoftDeleted('flags', ['id' => $flag->id]);
        $this->assertDatabaseHas('flag_audit_logs', [
            'flag_id' => $flag->id,
            'action' => 'deleted',
        ]);
    }
}
