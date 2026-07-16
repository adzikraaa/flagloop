<?php

namespace App\Livewire\Flags;

use App\Models\Flag;
use App\Services\FlagService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]

class Index extends Component
{
    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingFlagId = null;

    public ?int $deletingFlagId = null;

    public string $key = '';

    public string $name = '';

    public string $description = '';

    public bool $default_enabled = false;

    public int $rollout_percentage = 0;

    /** @var array<int, array{id: int|null, type: string, value: string}> */
    public array $targetingRules = [];

    public string $newRuleType = 'email_domain';

    public string $newRuleValue = '';

    public function render()
    {
        return view('livewire.flags.index', [
            'flags' => Flag::orderBy('name')->get(),
        ]);
    }

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEditForm(int $flagId): void
    {
        $flag = Flag::findOrFail($flagId);

        $this->editingFlagId = $flag->id;
        $this->key = $flag->key;
        $this->name = $flag->name;
        $this->description = (string) $flag->description;
        $this->default_enabled = $flag->default_enabled;
        $this->rollout_percentage = $flag->rollout_percentage;

        $this->targetingRules = $flag->targetingRules->map(fn ($rule) => [
            'id' => $rule->id,
            'type' => $rule->type,
            'value' => $rule->value,
        ])->toArray();

        $this->showFormModal = true;
    }

    public function addTargetingRule(): void
    {
        $this->validate([
            'newRuleType' => ['required', 'in:email_domain,user_id_list'],
            'newRuleValue' => ['required', 'string', 'max:65535'],
        ]);

        $this->targetingRules[] = [
            'id' => null,
            'type' => $this->newRuleType,
            'value' => $this->newRuleValue,
        ];

        $this->newRuleType = 'email_domain';
        $this->newRuleValue = '';
    }

    public function removeTargetingRule(int $index): void
    {
        unset($this->targetingRules[$index]);
        $this->targetingRules = array_values($this->targetingRules);
    }

    public function save(): void
    {
        $validated = $this->validate([
            'key' => [
                'required', 'string', 'max:255', 'alpha_dash',
                Rule::unique('flags', 'key')->ignore($this->editingFlagId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'default_enabled' => ['boolean'],
            'rollout_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'targetingRules' => ['nullable', 'array'],
            'targetingRules.*.type' => ['required', 'in:email_domain,user_id_list'],
            'targetingRules.*.value' => ['required', 'string', 'max:65535'],
        ]);

        $validated['targeting_rules'] = $validated['targetingRules'] ?? [];
        unset($validated['targetingRules']);

        $flagService = app(FlagService::class);

        if ($this->editingFlagId) {
            $flagService->update(Flag::findOrFail($this->editingFlagId), $validated, Auth::user());
        } else {
            $flagService->create($validated, Auth::user());
        }

        $this->closeFormModal();
    }

    #[Computed]
    public function estimateLabel(): string
    {
        return sprintf('Estimasi %d%% user akan mendapat flag ini', $this->rollout_percentage);
    }

    public function toggle(int $flagId): void
    {
        app(FlagService::class)->toggleEnabled(Flag::findOrFail($flagId), Auth::user());
    }

    public function confirmDelete(int $flagId): void
    {
        $this->deletingFlagId = $flagId;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        app(FlagService::class)->delete(Flag::findOrFail($this->deletingFlagId), Auth::user());

        $this->deletingFlagId = null;
        $this->showDeleteModal = false;
    }

    public function closeFormModal(): void
    {
        $this->resetForm();
        $this->showFormModal = false;
    }

    public function closeDeleteModal(): void
    {
        $this->deletingFlagId = null;
        $this->showDeleteModal = false;
    }

    private function resetForm(): void
    {
        $this->editingFlagId = null;
        $this->key = '';
        $this->name = '';
        $this->description = '';
        $this->default_enabled = false;
        $this->rollout_percentage = 0;
        $this->targetingRules = [];
        $this->newRuleType = 'email_domain';
        $this->newRuleValue = '';
        $this->resetErrorBag();
        $this->resetValidation();
    }
}
