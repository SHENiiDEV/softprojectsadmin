<?php

namespace App\Http\Controllers;

use App\Models\Accrual;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

/** Monthly statement of accruals. A person only gets their own; admins (manage_partners) can get anybody's. */
class PartnerStatementController extends Controller
{
    public function own(string $month)
    {
        abort_unless(auth()->user()->can('view_own_earnings'), 403);

        return $this->build(auth()->user(), $month);
    }

    public function forUser(User $user, string $month)
    {
        abort_unless(auth()->user()->can('manage_partners'), 403);

        return $this->build($user, $month);
    }

    private function build(User $user, string $month)
    {
        abort_unless(config('features.partners') && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month), 404);

        $period = Carbon::parse($month.'-01');

        $lines = Accrual::query()->where('user_id', $user->id)->counted()
            ->whereDate('period', $period->toDateString())
            ->with(['website:id,name,url', 'project:id,name'])
            ->orderBy('kind')->orderBy('id')->get();

        $totals = [];
        foreach ($lines as $l) {
            $totals[$l->currency][$l->status] = ($totals[$l->currency][$l->status] ?? 0) + (float) $l->amount;
        }

        $pdf = Pdf::loadView('pdf.partner-statement', ['user' => $user, 'period' => $period, 'lines' => $lines, 'totals' => $totals]);

        return $pdf->download('statement_'.$month.'_'.str_replace(' ', '_', $user->name).'.pdf');
    }
}
