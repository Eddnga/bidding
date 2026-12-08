<?php

namespace App\Http\Controllers;

use App\Models\Instruction;
use App\Models\User;
use App\Services\Workflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InstructionController extends Controller
{
    public function index(Request $request, Workflow $wf)
    {
        $q = trim((string) $request->query('q'));
        $f = $request->query('f', 'active');

        $list = Instruction::with('steps', 'agent')
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w
                ->where('reg_no', 'like', "%$q%")->orWhere('debtor', 'like', "%$q%")
                ->orWhere('client', 'like', "%$q%")->orWhere('client_ref', 'like', "%$q%")
                ->orWhere('description', 'like', "%$q%")))
            ->when($f === 'active', fn ($w) => $w->where('status', 'active'))
            ->when(in_array($f, ['movable', 'immovable'], true), fn ($w) => $w->where('status', 'active')->where('property_type', $f))
            ->when($f === 'closed', fn ($w) => $w->where('status', '!=', 'active'))
            ->orderByDesc('received_on')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        $list->getCollection()->each(fn ($i) => $wf->tick($i));

        return view('instructions.index', compact('list', 'q', 'f', 'wf'));
    }

    public function create()
    {
        return view('instructions.create', [
            'agents' => User::where('role', 'agent')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Workflow $wf)
    {
        $data = $request->validate([
            'source' => ['required', 'in:Letter of instruction,Court warrant'],
            'client' => ['required', 'string', 'max:255'],
            'client_ref' => ['required', 'string', 'max:255'],
            'debtor' => ['required', 'string', 'max:255'],
            'debtor_phone' => ['nullable', 'string', 'max:30'],
            'property_type' => ['required', 'in:movable,immovable'],
            'description' => ['required', 'string', 'max:2000'],
            'location' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'reserve' => ['nullable', 'numeric', 'min:0'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'agent_id' => ['nullable', 'exists:users,id'],
        ]);

        $instruction = DB::transaction(function () use ($data, $wf, $request) {
            $data['reg_no'] = $wf->nextRegNo(CarbonImmutable::parse($data['received_on']));
            $data['status'] = 'active';
            $i = Instruction::create($data);
            $wf->log($i, $request->user(), 'Instruction received from '.$i->client.' ('.$i->client_ref.')', $i->received_on);
            $wf->start($i, $request->user());

            return $i;
        });

        return redirect()->route('instructions.show', $instruction)
            ->with('status', 'Recorded as '.$instruction->reg_no.'. Register entry generated.');
    }

    public function show(Instruction $instruction, Workflow $wf)
    {
        $instruction->load('steps.doneBy', 'items', 'documents', 'expenses', 'receipts', 'logs.user', 'agent');
        $wf->tick($instruction);

        $current = $wf->current($instruction);
        $steps = $instruction->steps->map(fn ($s) => (object) [
            's' => $s,
            'def' => $wf->def($instruction, $s->key),
            'due' => $wf->dueOn($instruction, $s),
            'earliest' => $wf->earliestOn($instruction, $s),
            'current' => $current && (int) $current->id === (int) $s->id,
        ]);

        return view('instructions.show', [
            'i' => $instruction,
            'steps' => $steps,
            'current' => $current,
            'canRedeem' => $instruction->isActive() && ! $instruction->step('sale')?->done_on,
        ]);
    }

    public function reserve(Request $request, Instruction $instruction, Workflow $wf)
    {
        $data = $request->validate(['reserve' => ['required', 'numeric', 'min:0']]);
        $instruction->update($data);
        $wf->log($instruction, $request->user(), 'Reserve price set to KSh '.number_format((float) $data['reserve']));

        return back()->with('status', 'Reserve price saved.');
    }
}
