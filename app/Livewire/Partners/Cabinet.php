<?php

namespace App\Livewire\Partners;

use App\Models\Accrual;
use App\Models\Project;
use App\Models\Website;
use Carbon\Carbon;
use Livewire\Component;

/**
 * Own earnings: the partner's limited cabinet and the "My earnings" page of colleagues.
 * Everything here is scoped to the signed-in user; client names and prices are never loaded.
 */
class Cabinet extends Component
{
    public string $month = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('view_own_earnings'), 403);
        abort_unless(config('features.partners'), 404);
    }

    public function render()
    {
        $user = auth()->user();

        $lines = Accrual::query()
            ->where('user_id', $user->id)
            ->with(['website:id,name,url', 'project:id,name'])
            ->when($this->month !== '', fn ($q) => $q->whereDate('period', Carbon::parse($this->month.'-01')->toDateString()))
            ->orderByDesc('period')->orderByDesc('id')
            ->limit(300)->get();

        $totals = Accrual::query()->where('user_id', $user->id)->counted()
            ->selectRaw('currency, status, SUM(amount) as total')->groupBy('currency', 'status')->get();

        $sites = Website::query()->where('responsible_user_id', $user->id)
            ->select('id', 'name', 'url', 'status', 'visa_status', 'mastercard_status', 'delivered_at')
            ->orderBy('name')->get();

        $companies = Project::query()->where('curator_user_id', $user->id)->with(['client', 'clients'])
            ->select('id', 'name', 'status', 'archived_at', 'curator_monthly_fee', 'curator_fee_currency', 'curator_fee_start', 'partner_model')
            ->orderBy('name')->get();

        $months = Accrual::query()->where('user_id', $user->id)->selectRaw('DISTINCT period')->orderByDesc('period')->pluck('period')
            ->map(fn ($p) => Carbon::parse($p)->format('Y-m'))->unique()->values();

        return view('livewire.partners.cabinet', compact('lines', 'totals', 'sites', 'companies', 'months'))
            ->layout('layouts.app');
    }
}
