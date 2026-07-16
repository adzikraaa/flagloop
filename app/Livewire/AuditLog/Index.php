<?php

namespace App\Livewire\AuditLog;

use App\Models\Flag;
use App\Models\FlagAuditLog;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]

class Index extends Component
{
    public string $flagFilter = '';

    public function render()
    {
        $query = FlagAuditLog::with(['flag', 'user'])
            ->orderByDesc('created_at');

        if ($this->flagFilter !== '') {
            $query->where('flag_id', $this->flagFilter);
        }

        return view('livewire.audit-log.index', [
            'logs' => $query->get(),
            'flags' => Flag::orderBy('name')->get(),
        ]);
    }
}
