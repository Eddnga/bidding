<?php

namespace App\Http\Controllers;

use App\Models\Instruction;
use App\Models\Receipt;
use App\Services\Workflow;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    public function index()
    {
        $sold = Instruction::whereNotNull('sale_price')->with('steps', 'expenses')->orderByDesc('id')->get();
        $receipts = Receipt::with('instruction')->orderByDesc('received_on')->orderByDesc('id')->paginate(30);

        return view('finance.index', compact('sold', 'receipts'));
    }

    public function charges(Request $request, Instruction $instruction, Workflow $wf)
    {
        $data = $request->validate(['charges' => ['required', 'numeric', 'min:0']]);
        $instruction->update($data);
        $wf->log($instruction, $request->user(), 'Auctioneer\'s charges set to KSh '.number_format((float) $data['charges']));

        return back()->with('status', 'Charges saved.');
    }

    public function expense(Request $request, Instruction $instruction, Workflow $wf)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'spent_on' => ['nullable', 'date'],
        ]);
        $data['spent_on'] ??= now()->toDateString();
        $instruction->expenses()->create($data);
        $wf->log($instruction, $request->user(), 'Expense recorded: '.$data['label'].' KSh '.number_format((float) $data['amount']));

        return back()->with('status', 'Expense recorded.');
    }

    public function receipt(Request $request, Instruction $instruction, Workflow $wf)
    {
        $data = $request->validate([
            'received_from' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', Rule::in(config('icon.payment_methods'))],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);
        $r = $wf->issueReceipt($instruction, $data['received_from'], (float) $data['amount'], $data['method'], $data['reference'] ?? null, $request->user());

        return back()->with('status', 'Receipt '.$r->number.' issued.');
    }

    public function redeem(Request $request, Instruction $instruction, Workflow $wf)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'charges' => ['required', 'numeric', 'min:0'],
            'method' => ['required', Rule::in(config('icon.payment_methods'))],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);
        $instruction->load('steps');

        try {
            $r = $wf->redeem($instruction, (float) $data['amount'], (float) $data['charges'], $data['method'], $data['reference'] ?? null, $request->user(), CarbonImmutable::today());
        } catch (DomainException $e) {
            return back()->withErrors(['redeem' => $e->getMessage()]);
        }

        return back()->with('status', 'Case closed as redeemed. Receipt '.$r->number.' and fee note generated.');
    }
}
