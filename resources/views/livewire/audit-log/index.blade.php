<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-gray-900">Audit Log</h1>

        <select wire:model.live="flagFilter"
            class="rounded-md border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">All flags</option>
            @foreach ($flags as $flag)
                <option value="{{ $flag->id }}">{{ $flag->key }} — {{ $flag->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Flag</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Changes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($logs as $log)
                    <tr wire:key="log-{{ $log->id }}">
                        <td class="px-4 py-3 text-sm text-gray-500 whitespace-nowrap">{{ $log->created_at->format('M j, H:i') }}</td>
                        <td class="px-4 py-3 text-sm font-mono text-gray-900">{{ $log->flag->key ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                                {{ match($log->action) {
                                    'created' => 'bg-green-100 text-green-800',
                                    'updated' => 'bg-blue-100 text-blue-800',
                                    'toggled' => 'bg-yellow-100 text-yellow-800',
                                    'deleted' => 'bg-red-100 text-red-800',
                                    'targeting_rule_added' => 'bg-indigo-100 text-indigo-800',
                                    'targeting_rule_removed' => 'bg-orange-100 text-orange-800',
                                    default => 'bg-gray-100 text-gray-800',
                                } }}">
                                {{ str_replace('_', ' ', $log->action) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $log->user?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600 max-w-xs truncate">
                            @if ($log->before_value && $log->after_value)
                                @php
                                    $before = $log->before_value;
                                    $after = $log->after_value;
                                    $diff = [];
                                    foreach ($after as $key => $val) {
                                        $old = $before[$key] ?? null;
                                        if ($old != $val) {
                                            $diff[] = "$key: " . json_encode($old) . ' → ' . json_encode($val);
                                        }
                                    }
                                @endphp
                                {{ implode(', ', $diff) ?: 'No visible changes' }}
                            @elseif ($log->action === 'created')
                                Created with {{ collect($log->after_value)->except(['key'])->map(fn($v, $k) => "$k=" . json_encode($v))->implode(', ') }}
                            @elseif ($log->action === 'deleted')
                                Flag deleted
                            @elseif (str_contains($log->action, 'targeting_rule'))
                                {{ $log->after_value ? json_encode($log->after_value) : json_encode($log->before_value) }}
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">
                            No audit log entries yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
