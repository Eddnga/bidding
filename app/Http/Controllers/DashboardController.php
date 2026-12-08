<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Instruction;
use App\Services\Workflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Workflow $wf)
    {
        $wf->tickAll();

        $active = Instruction::where('status', 'active')->with(['steps', 'expenses', 'agent'])->get();
        $today = CarbonImmutable::today();

        $rows = $active->map(function (Instruction $i) use ($wf, $today) {
            $step = $wf->current($i);
            $due = $wf->dueOn($i, $step);

            return (object) [
                'i' => $i,
                'step' => $step,
                'due' => $due,
                'days' => (int) round($today->diffInDays($due, false)),
                'auto' => $wf->isAuto($i, $step),
                'total' => $wf->def($i, $step->key)['days'],
            ];
        })->sortBy(fn ($r) => $r->due->timestamp)->values();

        $overdue = $rows->filter(fn ($r) => ! $r->auto && $r->days < 0)->values();
        $week = $rows->filter(fn ($r) => $r->days >= 0 && $r->days <= 7)->values();
        $ending = $rows->filter(fn ($r) => $r->auto && $r->days <= 7)->values();

        $tab = in_array($request->query('tab'), ['overdue', 'week'], true) ? $request->query('tab') : 'all';
        $queue = ['all' => $rows, 'overdue' => $overdue, 'week' => $week][$tab];

        $stages = collect(config('icon.stages'))->mapWithKeys(fn ($s) => [$s => 0])->all();
        foreach ($active as $i) {
            $stages[$wf->stage($i)] = ($stages[$wf->stage($i)] ?? 0) + 1;
        }

        $sold = $active->filter(fn ($i) => $i->step('sale')?->done_on);

        $hour = (int) now()->format('G');
        $summary = collect([
            $overdue->count() ? $overdue->count().' '.($overdue->count() === 1 ? 'step is' : 'steps are').' overdue' : 'Nothing is overdue',
            $ending->count() ? $ending->count().' redemption '.($ending->count() === 1 ? 'period ends' : 'periods end').' this week' : null,
        ])->filter()->join(' and ').'.';

        return view('dashboard', [
            'greeting' => $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening'),
            'summary' => $summary,
            'tab' => $tab,
            'queue' => $queue,
            'counts' => ['all' => $rows->count(), 'overdue' => $overdue->count(), 'week' => $week->count()],
            'ending' => $ending,
            'activeCount' => $active->count(),
            'closedCount' => Instruction::where('status', '!=', 'active')->count(),
            'toRemit' => $sold->sum(fn ($i) => $i->netToClient()),
            'soldCount' => $sold->count(),
            'stages' => $stages,
            'max' => max(1, ...array_values($stages)),
            'feed' => ActivityLog::with('instruction', 'user')->latest('created_at')->latest('id')->take(8)->get(),
        ]);
    }
}
