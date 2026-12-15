<?php

namespace App\Livewire\Clients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\ActivityLog;
use App\Models\ClientRequest;
use Livewire\Component;

/** Staff side: what clients have ordered through the portal. */
class RequestsAdmin extends Component
{
    use RequiresPermission;

    public string $filter = 'open';

    public array $notes = [];

    public function mount(): void
    {
        $this->requirePermission('view_clients');
    }

    public function setStatus(int $id, string $status): void
    {
        $this->requirePermission('manage_clients');
        abort_unless(array_key_exists($status, ClientRequest::STATUSES), 422);

        $request = ClientRequest::with('client')->findOrFail($id);
        $request->update(['status' => $status, 'admin_note' => $this->notes[$id] ?? $request->admin_note]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'client_id' => $request->client_id,
            'action' => 'client_request_status',
            'description' => "Request #{$request->id} of {$request->client->name} set to ".ClientRequest::STATUSES[$status].' by '.auth()->user()->name,
        ]);
    }

    public function render()
    {
        $requests = ClientRequest::with(['client', 'user', 'project'])
            ->when($this->filter === 'open', fn ($q) => $q->whereIn('status', ['new', 'in_progress']))
            ->latest()->limit(100)->get();

        foreach ($requests as $r) {
            $this->notes[$r->id] ??= (string) $r->admin_note;
        }

        return view('livewire.clients.requests-admin', compact('requests'))->layout('layouts.app');
    }
}
