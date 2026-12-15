<?php

namespace App\Livewire\Projects;

use App\Models\Client;
use App\Models\Director;
use App\Models\Project;
use App\Models\User;
use Livewire\Component;

class Edit extends Component
{
    public Project $project;

    // Project fields
    public string $name = '';

    public string $website = '';

    public string $status = '';

    public string $integration_status = '';

    public string $ubo = '';

    /** Partner terms: only admins (manage_partners) can see or change them. */
    public string $partner_model = '';

    public string $billing_mode = '';

    public string $company_country = '';

    public string $director_country = '';

    public ?int $curator_user_id = null;

    public string $curator_monthly_fee = '';

    public string $curator_fee_start = '';

    public string $mcc = '';

    public string $phone_krisp = '';

    public string $phone_zadarma = '';

    public string $email_corporate = '';

    public string $email_private = '';

    public string $notes = '';

    public ?int $manager_id = null;

    public ?int $client_id = null;

    public string $settlement_bank_1 = '';

    public string $settlement_bank_2 = '';

    // Director fields
    public string $director_name = '';

    public string $director_fee_status = '';

    public function mount(Project $project): void
    {
        $this->project = $project;
        $this->name = $project->name;
        $primaryWebsite = $project->websites()->orderBy('id')->first();
        $this->website = $primaryWebsite ? $primaryWebsite->url : '';
        $this->status = $project->status;
        $this->integration_status = $project->integration_status ?? 'pending';
        $this->ubo = $project->ubo ?? '';
        $this->partner_model = (string) $project->partner_model;
        $this->billing_mode = (string) $project->billing_mode;
        $this->company_country = (string) $project->company_country;
        $this->director_country = (string) $project->director_country;
        $this->curator_user_id = $project->curator_user_id;
        $this->curator_monthly_fee = $project->curator_monthly_fee !== null ? (string) $project->curator_monthly_fee : '';
        $this->curator_fee_start = $project->curator_fee_start?->toDateString() ?? '';
        $this->mcc = $project->mcc ?? '';
        $this->notes = $project->notes ?? '';
        $this->manager_id = $project->manager_id;
        $this->client_id = $project->client_id;
        $this->settlement_bank_1 = $project->settlement_bank_1 ?? '';
        $this->settlement_bank_2 = $project->settlement_bank_2 ?? '';

        $phones = $project->phones ?? [];
        $this->phone_krisp = $phones['Krisp'] ?? '';
        $this->phone_zadarma = $phones['Zadarma'] ?? '';

        $emails = $project->emails ?? [];
        $this->email_corporate = $emails['Corporate'] ?? '';
        $this->email_private = $emails['Private'] ?? '';

        $director = $project->director;
        if ($director) {
            $this->director_name = $director->name;
            $this->director_fee_status = $director->fee_paid_status;
        } else {
            $this->director_name = '';
            $this->director_fee_status = 'unpaid';
        }
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'website' => 'nullable|url',
            'status' => 'required|string',
            'integration_status' => 'required|string',
            'ubo' => 'nullable|string|max:255',
            'partner_model' => 'nullable|in:fixed,percent',
            'billing_mode' => 'nullable|in:subscription,project_sale',
            'company_country' => 'nullable|string|size:2',
            'director_country' => 'nullable|string|size:2',
            'curator_user_id' => 'nullable|exists:users,id',
            'curator_monthly_fee' => 'nullable|numeric|min:0|max:1000000',
            'curator_fee_start' => 'nullable|date',
            'mcc' => 'nullable|string|max:255',
            'phone_krisp' => 'nullable|string',
            'phone_zadarma' => 'nullable|string',
            'email_corporate' => 'nullable|email',
            'email_private' => 'nullable|email',
            'notes' => 'nullable|string',
            'manager_id' => 'nullable|exists:users,id',
            'client_id' => 'nullable|exists:clients,id',
            'settlement_bank_1' => 'nullable|string|max:2000',
            'settlement_bank_2' => 'nullable|string|max:2000',
            'director_name' => 'required|string|max:255',
            'director_fee_status' => 'required|string',
        ];
    }

    public function save(): void
    {
        $this->validate();

        $phones = [];
        if ($this->phone_krisp) {
            $phones['Krisp'] = $this->phone_krisp;
        }
        if ($this->phone_zadarma) {
            $phones['Zadarma'] = $this->phone_zadarma;
        }

        $emails = [];
        if ($this->email_corporate) {
            $emails['Corporate'] = $this->email_corporate;
        }
        if ($this->email_private) {
            $emails['Private'] = $this->email_private;
        }

        $this->project->update([
            'name' => $this->name,
            'status' => $this->status,
            'integration_status' => $this->integration_status ?: null,
            'ubo' => $this->ubo ?: null,
            'mcc' => $this->mcc ?: null,
            'phones' => $phones,
            'emails' => $emails,
            'notes' => $this->notes ?: null,
            'manager_id' => $this->manager_id ?: null,
            'client_id' => $this->client_id ?: null,
            'settlement_bank_1' => $this->settlement_bank_1 ?: null,
            'settlement_bank_2' => $this->settlement_bank_2 ?: null,
        ] + (auth()->user()->can('manage_partners') ? [
            'partner_model' => $this->partner_model ?: null,
            'billing_mode' => $this->billing_mode ?: null,
            'company_country' => $this->company_country ?: null,
            'director_country' => $this->director_country ?: null,
            'curator_user_id' => $this->curator_user_id ?: null,
            'curator_monthly_fee' => $this->curator_monthly_fee !== '' ? $this->curator_monthly_fee : null,
            'curator_fee_start' => $this->curator_fee_start ?: null,
        ] : []));

        if ($this->website) {
            $primaryWebsite = $this->project->websites()->orderBy('id')->first();
            if ($primaryWebsite) {
                $primaryWebsite->update(['url' => $this->website]);
            } else {
                $this->project->websites()->create([
                    'name' => 'Main Website',
                    'url' => $this->website,
                ]);
            }
        }

        $this->project->director()->updateOrCreate(
            ['project_id' => $this->project->id],
            [
                'name' => $this->director_name,
                'fee_paid_status' => $this->director_fee_status,
            ]
        );

        session()->flash('message', 'Company and director details successfully updated.');
        $this->redirectRoute('projects.show', ['project' => $this->project->id], navigate: true);
    }

    public function render()
    {
        $managers = User::role(['admin', 'manager'])->orderBy('name')->get();
        $allUsers = User::role(['admin', 'manager', 'curator', 'worker'])->orderBy('name')->get();
        $clients = Client::orderBy('name')->get();

        return view('livewire.projects.edit', [
            'managers' => $managers,
            'allUsers' => $allUsers,
            'clients' => $clients,
            'clientPrice' => auth()->user()->can('manage_partners')
                ? app(\App\Services\Partners\ClientPricing::class)->forProject($this->project, $this->company_country, $this->director_country)
                : null,
            'curatorCandidates' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
