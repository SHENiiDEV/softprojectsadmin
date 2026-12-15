<?php

namespace App\Livewire\Partners;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Accrual;
use App\Models\ActivityLog;
use App\Models\AgentDeal;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Component;

/** Sales agents: a deal gives a one-time accrual at once; the monthly amount is accrued only when a month is confirmed by hand. */
class Agents extends Component
{
    use RequiresPermission;

    public string $agent = '';

    public string $company = '';

    public string $country = 'GB';

    public string $closedAt = '';

    public string $oneTime = '';

    public string $monthly = '';

    public string $month = '';

    public function mount(): void
    {
        $this->requirePermission('manage_partners');
        abort_unless(config('features.partners'), 404);
        $this->closedAt = now()->toDateString();
        $this->month = now()->format('Y-m');
        $this->applyCountry();
    }

    public function updatedCountry(): void
    {
        $this->applyCountry();
    }

    private function applyCountry(): void
    {
        $rate = config('partners.agent_one_time')[$this->country] ?? null;
        $this->oneTime = $rate ? (string) $rate['amount'] : '';
        $this->monthly = (string) config('partners.agent_monthly.amount');
    }

    private function currencyFor(string $country): string
    {
        return config('partners.agent_one_time')[$country]['currency'] ?? config('partners.currency', 'EUR');
    }

    public function addDeal(): void
    {
        $this->requirePermission('manage_partners');
        $this->validate([
            'agent' => 'required|exists:users,id',
            'company' => 'required|string|max:255',
            'country' => 'required|string|size:2',
            'closedAt' => 'required|date',
            'oneTime' => 'required|numeric|min:0|max:1000000',
            'monthly' => 'required|numeric|min:0|max:1000000',
        ]);

        $deal = AgentDeal::create([
            'user_id' => (int) $this->agent,
            'company_name' => $this->company,
            'country' => strtoupper($this->country),
            'one_time_amount' => $this->oneTime,
            'monthly_amount' => $this->monthly,
            'currency' => $this->currencyFor(strtoupper($this->country)),
            'closed_at' => $this->closedAt,
            'created_by' => auth()->id(),
        ]);

        Accrual::firstOrCreate(['dedupe_key' => "agent_one_time:{$deal->id}"], [
            'user_id' => $deal->user_id, 'kind' => 'agent_one_time',
            'period' => $deal->closed_at->copy()->startOfMonth(), 'amount' => $deal->one_time_amount,
            'currency' => $deal->currency, 'status' => 'accrued', 'note' => $deal->company_name.' ('.$deal->country.')',
        ]);

        $this->log("Sales deal #{$deal->id} {$deal->company_name} ({$deal->country}) for user #{$deal->user_id} added by ".auth()->user()->name);
        $this->reset('company');
    }

    public function confirmMonth(int $id): void
    {
        $this->requirePermission('manage_partners');
        $deal = AgentDeal::findOrFail($id);
        abort_unless($deal->monthly_active && (float) $deal->monthly_amount > 0, 422);

        $period = Carbon::parse($this->month.'-01');
        abort_if($period->lt($deal->closed_at->copy()->startOfMonth()), 422);

        $line = Accrual::firstOrCreate(['dedupe_key' => "agent_monthly:{$deal->id}:".$period->format('Y-m')], [
            'user_id' => $deal->user_id, 'kind' => 'agent_monthly', 'period' => $period,
            'amount' => $deal->monthly_amount, 'currency' => $deal->currency, 'status' => 'accrued',
            'note' => $deal->company_name.' ('.$deal->country.')',
        ]);

        if ($line->wasRecentlyCreated) {
            $this->log("Month {$this->month} confirmed for sales deal #{$deal->id} by ".auth()->user()->name);
        }
    }

    public function toggleMonthly(int $id): void
    {
        $this->requirePermission('manage_partners');
        $deal = AgentDeal::findOrFail($id);
        $deal->update(['monthly_active' => ! $deal->monthly_active]);
        $this->log("Monthly for sales deal #{$deal->id} ".($deal->monthly_active ? 'resumed' : 'stopped').' by '.auth()->user()->name);
    }

    private function log(string $description): void
    {
        ActivityLog::create(['user_id' => auth()->id(), 'action' => 'partner_agent_deal', 'description' => $description]);
    }

    public function render()
    {
        $period = Carbon::parse(($this->month ?: now()->format('Y-m')).'-01')->toDateString();

        $deals = AgentDeal::with('user:id,name')->orderByDesc('closed_at')->orderByDesc('id')->get();
        $confirmed = Accrual::where('kind', 'agent_monthly')->whereDate('period', $period)->where('status', '!=', 'cancelled')
            ->pluck('dedupe_key')->all();

        return view('livewire.partners.agents', [
            'deals' => $deals,
            'confirmed' => $confirmed,
            'people' => User::orderBy('name')->get(['id', 'name']),
            'countries' => array_keys(config('partners.agent_one_time')),
        ])->layout('layouts.app');
    }
}
