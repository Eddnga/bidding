<?php

namespace App\Http\Controllers;

use App\Models\Instruction;
use App\Models\WorkflowStep;
use App\Services\Workflow;
use DomainException;
use Illuminate\Http\Request;

class StepController extends Controller
{
    public function complete(Request $request, Instruction $instruction, WorkflowStep $step, Workflow $wf)
    {
        $this->authorizeCase($instruction);
        abort_unless((int) $step->instruction_id === (int) $instruction->id, 404);

        $instruction->load('steps');
        $step = $instruction->steps->firstWhere('id', $step->id);
        $user = $request->user();

        if ($wf->isAuto($instruction, $step)) {
            return back()->withErrors(['step' => 'This step completes automatically when the redemption period ends.']);
        }
        if ($user->isAgent() && ! $wf->isField($instruction, $step)) {
            return back()->withErrors(['step' => 'This step is completed by the office.']);
        }

        $extra = [];
        if ($wf->isSale($instruction, $step)) {
            $extra = $request->validate([
                'buyer' => ['required', 'string', 'max:255'],
                'sale_price' => ['required', 'numeric', 'min:1'],
            ]);
        }
        $note = $request->validate(['note' => ['nullable', 'string', 'max:255']])['note'] ?? null;
        if ($extra) {
            $note = 'Sold to '.$extra['buyer'].' for KSh '.number_format((float) $extra['sale_price']);
        }
        if ($user->isAgent()) {
            $note = trim('Field: '.($note ?: 'confirmed').' by '.$user->name);
        }

        try {
            $docs = $wf->complete($instruction, $step, $user, $note, $extra);
        } catch (DomainException $e) {
            return back()->withErrors(['step' => $e->getMessage()]);
        }

        $next = $wf->current($instruction);
        $msg = $step->label.' — done.';
        if ($docs) {
            $msg .= ' Generated: '.collect($docs)->map->title()->join(', ').'.';
        }
        $msg .= $next ? ' Next: '.$next->label.', due '.$wf->dueOn($instruction, $next)->format('j M Y').'.' : ' Case closed.';

        return back()->with('status', $msg);
    }
}
