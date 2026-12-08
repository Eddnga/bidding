<?php

namespace App\Http\Controllers;

use App\Models\Instruction;
use App\Services\Workflow;
use Illuminate\Http\Request;

class FieldController extends Controller
{
    public function index(Request $request, Workflow $wf)
    {
        $user = $request->user();

        $jobs = Instruction::where('status', 'active')
            ->when($user->isAgent(), fn ($q) => $q->where('agent_id', $user->id))
            ->with('steps', 'agent')->get()
            ->each(fn ($i) => $wf->tick($i))
            ->filter(fn ($i) => $i->isActive())
            ->map(fn ($i) => (object) ['i' => $i, 'step' => $s = $wf->current($i), 'due' => $wf->dueOn($i, $s), 'field' => $wf->isField($i, $s)])
            ->sortBy([fn ($a, $b) => $b->field <=> $a->field, fn ($a, $b) => $a->due <=> $b->due])->values();

        return view('field.index', compact('jobs'));
    }

    public function show(Instruction $instruction, Workflow $wf)
    {
        $this->authorizeCase($instruction);
        $instruction->load('steps', 'items');
        $wf->tick($instruction);
        $step = $wf->current($instruction);

        return view('field.show', [
            'i' => $instruction,
            'step' => $step,
            'due' => $step ? $wf->dueOn($instruction, $step) : null,
            'canConfirm' => $step && $wf->isField($instruction, $step),
        ]);
    }
}
