<?php

namespace App\Livewire\Partners;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Accrual;
use App\Models\Project;
use App\Services\Partners\ClientPricing;
use App\Services\Partners\PartnerModel;
use Carbon\Carbon;
use Livewire\Component;

/** Admin-only: what Fixed-model companies bring in per month (client price list) against what we accrue to partners. */
class Margin extends Component
{
    use RequiresPermission;

    public string $month = '';

    public function mount(): void
    {
        $this->requirePermission('manage_partners');
        abort_unless(config('features.partners'), 404);
        $this->month = now()->format('Y-m');
    }

    /** @param array<string, float> $a @param array<string, float> $b @return array<string, float> */
    private function merge(array $a, array $b, int $sign = 1): array
    {
        foreach ($b as $cur => $v) {
            $a[$cur] = ($a[$cur] ?? 0) + $sign * $v;
        }

        return $a;
    }

    public function render()
    {
        $period = Carbon::parse(($this->month ?: now()->format('Y-m')).'-01');
        $pricing = app(ClientPricing::class);

        $accruals = Accrual::query()->counted()->whereDate('period', $period->toDateString())
            ->with('website:id,project_id')->get();

        $costByProject = [];
        $unallocated = [];
        foreach ($accruals as $a) {
            $projectId = $a->project_id ?: $a->website?->project_id;
            if ($projectId) {
                $costByProject[$projectId] = $this->merge($costByProject[$projectId] ?? [], [$a->currency => (float) $a->amount]);
            } else {
                $unallocated = $this->merge($unallocated, [$a->currency => (float) $a->amount]);
            }
        }

        $rows = [];
        $revenue = [];
        $costs = $unallocated;

        Project::query()->notArchived()->with(['client', 'clients', 'websites.client'])->orderBy('name')->get()
            ->filter(fn (Project $p) => PartnerModel::forCompany($p) === 'fixed'
                || $p->websites->contains(fn ($w) => PartnerModel::forWebsite($w) === 'fixed'))
            ->each(function (Project $p) use ($pricing, $costByProject, &$rows, &$revenue, &$costs) {
                $rev = $pricing->forProject($p, onlyFixed: true)['totals'];
                $cost = $costByProject[$p->id] ?? [];
                $rows[] = ['project' => $p, 'revenue' => $rev, 'cost' => $cost, 'margin' => $this->merge($rev, $cost, -1), 'missing' => ! $p->company_country && ! $p->director_country];
                $revenue = $this->merge($revenue, $rev);
                $costs = $this->merge($costs, $cost);
            });

        return view('livewire.partners.margin', [
            'rows' => $rows,
            'revenue' => $revenue,
            'costs' => $costs,
            'unallocated' => $unallocated,
            'margin' => $this->merge($revenue, $costs, -1),
        ])->layout('layouts.app');
    }
}
