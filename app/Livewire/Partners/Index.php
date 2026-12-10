<?php

namespace App\Livewire\Partners;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Accrual;
use App\Models\ActivityLog;
use App\Models\PayoutTerm;
use App\Models\User;
use App\Services\Partners\AccrualCalculator;
use Carbon\Carbon;
use Livewire\Component;

/**
 * Admin side: every accrual of every person, costs per month, individual terms.
 * Money here is bookkeeping only: "paid" is a manual marker.
 */
class Index extends Component
{
    use RequiresPermission;

    public string $month = '';

    public string $userFilter = '';

    public string $statusFilter = '';

    // Adjustment form
    public string $adjUser = '';

    public string $adjAmount = '';

    public string $adjNote = '';

    // Terms form
    public string $termUser = '';

    public string $termOneTime = '';

    public string $termMonthly = '';

    public string $termFrom = '';

    public string $termNote = '';

    public function mount(): void
    {
        $this->requirePermission('manage_partners');
        abort_unless(config('features.partners'), 404);
        $this->month = now()->format('Y-m');
    }

    private function log(string $action, string $description): void
    {
        ActivityLog::create(['user_id' => auth()->id(), 'action' => $action, 'description' => $description]);
    }

    public function accrueNow(): void
    {
        $this->requirePermission('manage_partners');
        $created = app(AccrualCalculator::class)->run(Carbon::parse(($this->month ?: now()->format('Y-m')).'-01'));
        $created = array_sum($created);
        $this->log('partner_accrual_run', "Accruals recalculated for {$this->month} by ".auth()->user()->name." ({$created} new)");
        session()->flash('message', "Accruals recalculated for {$this->month}.");
    }

    public function setStatus(int $id, string $status): void
    {
        $this->requirePermission('manage_partners');
        abort_unless(isset(Accrual::STATUSES[$status]), 422);

        $line = Accrual::findOrFail($id);
        $line->update([
            'status' => $status,
            'paid_at' => $status === 'paid' ? now() : null,
            'marked_by' => auth()->id(),
        ]);
        $this->log('partner_accrual_'.$status, "Accrual #{$line->id} ({$line->amount} {$line->currency}, user #{$line->user_id}) marked {$status} by ".auth()->user()->name);
    }

    public function addAdjustment(): void
    {
        $this->requirePermission('manage_partners');
        $this->validate([
            'adjUser' => 'required|exists:users,id',
            'adjAmount' => 'required|numeric|between:-1000000,1000000|not_in:0',
            'adjNote' => 'required|string|max:255',
        ]);

        $line = Accrual::create([
            'user_id' => (int) $this->adjUser,
            'kind' => 'adjustment',
            'period' => Carbon::parse(($this->month ?: now()->format('Y-m')).'-01'),
            'amount' => $this->adjAmount,
            'currency' => config('partners.currency', 'EUR'),
            'status' => 'accrued',
            'note' => $this->adjNote,
            'marked_by' => auth()->id(),
        ]);
        $this->log('partner_adjustment', "Adjustment {$line->amount} {$line->currency} for user #{$line->user_id} added by ".auth()->user()->name.": {$line->note}");
        $this->reset('adjUser', 'adjAmount', 'adjNote');
    }

    public function saveTerm(): void
    {
        $this->requirePermission('manage_partners');
        $this->validate([
            'termUser' => 'required|exists:users,id',
            'termOneTime' => 'nullable|numeric|min:0|max:1000000',
            'termMonthly' => 'nullable|numeric|min:0|max:1000000',
            'termFrom' => 'nullable|date',
            'termNote' => 'nullable|string|max:255',
        ]);

        $term = PayoutTerm::create([
            'user_id' => (int) $this->termUser,
            'one_time_fee' => $this->termOneTime === '' ? null : $this->termOneTime,
            'monthly_fee' => $this->termMonthly === '' ? null : $this->termMonthly,
            'currency' => config('partners.currency', 'EUR'),
            'valid_from' => $this->termFrom ?: null,
            'note' => $this->termNote ?: null,
            'created_by' => auth()->id(),
        ]);
        $this->log('partner_terms_changed', "Individual terms for user #{$term->user_id} set by ".auth()->user()->name.": one-time {$term->one_time_fee}, monthly {$term->monthly_fee}, from ".($this->termFrom ?: 'any date'));
        $this->reset('termUser', 'termOneTime', 'termMonthly', 'termFrom', 'termNote');
    }

    public function deleteTerm(int $id): void
    {
        $this->requirePermission('manage_partners');
        $term = PayoutTerm::findOrFail($id);
        $this->log('partner_terms_deleted', "Individual terms #{$term->id} of user #{$term->user_id} removed by ".auth()->user()->name);
        $term->delete();
    }

    public function render()
    {
        $period = $this->month !== '' ? Carbon::parse($this->month.'-01')->toDateString() : null;

        $base = Accrual::query()->visibleTo(auth()->user())
            ->when($period, fn ($q) => $q->whereDate('period', $period))
            ->when($this->userFilter !== '', fn ($q) => $q->where('user_id', $this->userFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter));

        $lines = (clone $base)->with(['user:id,name', 'website:id,name,url', 'project:id,name'])
            ->orderByDesc('period')->orderBy('user_id')->orderByDesc('id')->limit(500)->get();

        $perUser = (clone $base)->counted()->with('user:id,name')
            ->selectRaw('user_id, currency, SUM(CASE WHEN status = "accrued" THEN amount ELSE 0 END) as due, SUM(CASE WHEN status = "paid" THEN amount ELSE 0 END) as paid')
            ->groupBy('user_id', 'currency')->get();

        $people = User::query()->select('id', 'name')->orderBy('name')->get();

        $terms = PayoutTerm::with('user:id,name')->orderByDesc('id')->limit(100)->get();

        return view('livewire.partners.index', compact('lines', 'perUser', 'people', 'terms'))->layout('layouts.app');
    }
}
