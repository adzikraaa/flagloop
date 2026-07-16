<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-gray-900">Flags</h1>

        <button type="button" wire:click="openCreateForm"
            class="bg-indigo-600 text-white text-sm font-medium rounded-md px-4 py-2 hover:bg-indigo-500">
            + New flag
        </button>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Key</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Enabled</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($flags as $flag)
                    <tr wire:key="flag-{{ $flag->id }}">
                        <td class="px-4 py-3 text-sm font-mono text-gray-900">{{ $flag->key }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">{{ $flag->name }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 max-w-xs truncate">{{ $flag->description }}</td>
                        <td class="px-4 py-3">
                            <button type="button" wire:click="toggle({{ $flag->id }})"
                                wire:loading.attr="disabled" wire:target="toggle({{ $flag->id }})"
                                class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors {{ $flag->default_enabled ? 'bg-indigo-600' : 'bg-gray-300' }}">
                                <span class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform {{ $flag->default_enabled ? 'translate-x-6' : 'translate-x-1' }}"></span>
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right text-sm space-x-3">
                            <button type="button" wire:click="openEditForm({{ $flag->id }})"
                                class="text-indigo-600 hover:underline">Edit</button>
                            <button type="button" wire:click="confirmDelete({{ $flag->id }})"
                                class="text-red-600 hover:underline">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">
                            No flags yet. Create your first one.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Create / edit modal --}}
    @if ($showFormModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50" wire:click.self="closeFormModal">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-2xl p-6 max-h-[90vh] overflow-y-auto">
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    {{ $editingFlagId ? 'Edit flag' : 'New flag' }}
                </h2>

                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label for="key" class="block text-sm font-medium text-gray-700">Key</label>
                        <input id="key" type="text" wire:model="key"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                        @error('key') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                        <input id="name" type="text" wire:model="name"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea id="description" wire:model="description" rows="2"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                        @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" wire:model="default_enabled" class="rounded border-gray-300">
                        Enabled by default
                    </label>

                    {{-- Rollout percentage --}}
                    <div>
                        <label for="rollout_percentage" class="block text-sm font-medium text-gray-700">
                            Rollout percentage: {{ $rollout_percentage }}%
                        </label>
                        <input id="rollout_percentage" type="range" min="0" max="100" wire:model.live="rollout_percentage"
                            class="mt-1 block w-full accent-indigo-600">
                        <p class="mt-1 text-xs text-gray-500">{{ $this->estimateLabel }}</p>
                        @error('rollout_percentage') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Targeting rules --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Targeting rules</label>

                        @if (count($targetingRules))
                            <ul class="space-y-2 mb-3">
                                @foreach ($targetingRules as $index => $rule)
                                    <li wire:key="rule-{{ $loop->index }}" class="flex items-center gap-2 text-sm bg-gray-50 rounded px-3 py-2">
                                        <span class="font-mono text-xs bg-gray-200 rounded px-1.5 py-0.5">{{ $rule['type'] }}</span>
                                        <span class="text-gray-700 truncate flex-1">{{ $rule['value'] }}</span>
                                        <button type="button" wire:click="removeTargetingRule({{ $index }})"
                                            class="text-red-500 hover:text-red-700 text-sm font-medium">&times;</button>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-xs text-gray-400 mb-2">No targeting rules yet.</p>
                        @endif

                        <div class="flex items-start gap-2">
                            <select wire:model="newRuleType"
                                class="rounded-md border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="email_domain">email_domain</option>
                                <option value="user_id_list">user_id_list</option>
                            </select>
                            <input type="text" wire:model="newRuleValue" placeholder="Value"
                                class="flex-1 rounded-md border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <button type="button" wire:click="addTargetingRule"
                                class="text-sm text-indigo-600 hover:text-indigo-800 font-medium whitespace-nowrap">
                                + Add
                            </button>
                        </div>
                        @error('newRuleType') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        @error('newRuleValue') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-2 border-t border-gray-100">
                        <button type="button" wire:click="closeFormModal"
                            class="text-sm font-medium text-gray-600 hover:text-gray-900">Cancel</button>
                        <button type="submit"
                            class="bg-indigo-600 text-white text-sm font-medium rounded-md px-4 py-2 hover:bg-indigo-500">
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Delete confirmation modal --}}
    @if ($showDeleteModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50" wire:click.self="closeDeleteModal">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-sm p-6">
                <h2 class="text-lg font-medium text-gray-900 mb-2">Delete flag?</h2>
                <p class="text-sm text-gray-600 mb-6">
                    This flag will be archived, not permanently removed — its history stays intact.
                </p>

                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="closeDeleteModal"
                        class="text-sm font-medium text-gray-600 hover:text-gray-900">Cancel</button>
                    <button type="button" wire:click="delete"
                        class="bg-red-600 text-white text-sm font-medium rounded-md px-4 py-2 hover:bg-red-500">
                        Delete
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
