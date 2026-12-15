<?php

namespace App\Livewire\Clients;

use App\Models\ActivityLog;
use App\Models\ClientRequest;
use App\Models\Task;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Client cabinet: order a new company or a nominee director (UBO) and see the price list.
 */
class Requests extends Component
{
    public string $type = 'company';

    public string $country = '';

    public string $director_country = '';

    public string $company_name = '';

    public ?int $project_id = null;

    public string $notes = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user?->can('view_client_billing') && $user->client_id, 403);
    }

    public function updatedType(): void
    {
        $this->country = '';
        $this->director_country = '';
        $this->project_id = null;
    }

    public function submit(): void
    {
        $user = auth()->user();
        $prices = config('partners.client_prices');
        $client = $user->client;

        // A director order has no separate "director country" field: whatever was left there is dropped.
        $this->director_country = $this->type === 'company' ? strtoupper(trim((string) $this->director_country)) : '';
        $this->country = strtoupper(trim((string) $this->country));

        $this->validate([
            'type' => ['required', Rule::in(['company', 'director'])],
            'country' => ['required', 'string', Rule::in(array_keys($this->type === 'company' ? $prices['company'] : $prices['director']))],
            'director_country' => ['nullable', 'string', Rule::in(array_keys($prices['director']))],
            'company_name' => 'nullable|string|max:255',
            'project_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:3000',
        ]);

        try {
            $projectId = $this->project_id && $client->companies()->whereKey($this->project_id)->exists() ? $this->project_id : null;
            $lines = ClientRequest::priceLines($this->type, $this->country, $this->director_country ?: null);
            $currency = $lines[0]['currency'] ?? null;
            $sameCurrency = collect($lines)->every(fn ($l) => $l['currency'] === $currency);

            $request = ClientRequest::create([
                'client_id' => $client->id,
                'user_id' => $user->id,
                'type' => $this->type,
                'country' => $this->country,
                'director_country' => $this->type === 'company' ? ($this->director_country ?: null) : null,
                'company_name' => $this->company_name ?: null,
                'project_id' => $projectId,
                'notes' => $this->notes ?: null,
                'quoted_amount' => $sameCurrency && $lines ? collect($lines)->sum('amount') : null,
                'quoted_currency' => $sameCurrency ? $currency : null,
            ]);

            // The request lands in the Kanban "Client Requests" column so the team picks it up there.
            try {
                $esc = fn ($v) => e((string) $v);
                $price = collect($lines)->map(fn ($l) => $esc($l['label']).': '.$esc($l['amount']).' '.$esc($l['currency']).'/mo')->implode('<br>');
                $task = Task::create([
                    'project_id' => $projectId,
                    'creator_id' => $user->id,
                    'title' => \Illuminate\Support\Str::limit("📥 [{$client->name}] ".ClientRequest::TYPES[$request->type]." ({$request->country})", 190),
                    'description' => '<p><strong>Client:</strong> '.$esc($client->name).' ('.$esc($user->email).')</p>'
                        .($request->company_name ? '<p><strong>Company name:</strong> '.$esc($request->company_name).'</p>' : '')
                        .($request->director_country ? '<p><strong>Nominee director:</strong> '.$esc($request->director_country).'</p>' : '')
                        .($price ? '<p><strong>Quoted:</strong><br>'.$price.'</p>' : '')
                        .($request->notes ? '<p>'.nl2br($esc($request->notes)).'</p>' : ''),
                    'status' => 'email_inbox',
                    'type' => 'client_request',
                    'priority' => 'medium',
                ]);
                $request->update(['task_id' => $task->id]);
            } catch (\Throwable $e) {
                report($e);
            }

            ActivityLog::create([
                'user_id' => $user->id,
                'client_id' => $client->id,
                'action' => 'client_request_created',
                'description' => "{$client->name} requested: ".ClientRequest::TYPES[$request->type]." ({$request->country})",
            ]);

            $this->reset(['country', 'director_country', 'company_name', 'project_id', 'notes']);
            session()->flash('message', 'Request sent. Our team has received it and will confirm the details.');
        } catch (\Throwable $failure) {
            report($failure);
            session()->flash('error', 'Could not send the request. Please try again or contact your manager.');
        }
    }

    public function render()
    {
        $client = auth()->user()->client;

        return view('livewire.clients.requests', [
            'client' => $client,
            'prices' => config('partners.client_prices'),
            'quote' => ClientRequest::priceLines($this->type, $this->country ?: null, $this->director_country ?: null),
            'companies' => $client->companies()->notArchived()->orderBy('name')->get(['projects.id', 'projects.name']),
            'requests' => ClientRequest::where('client_id', $client->id)->latest()->limit(30)->get(),
        ])->layout('layouts.app');
    }
}
