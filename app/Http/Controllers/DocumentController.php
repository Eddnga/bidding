<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Instruction;
use App\Services\Workflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function show(Document $document, Workflow $wf)
    {
        return $this->render($document->instruction, $document->kind, CarbonImmutable::parse($document->created_at)->startOfDay(), $document, $wf);
    }

    public function preview(Request $request, Instruction $instruction, Workflow $wf)
    {
        $kind = (string) $request->query('kind');
        abort_unless(array_key_exists($kind, config('icon.documents')), 404);

        return $this->render($instruction, $kind, CarbonImmutable::today(), null, $wf);
    }

    private function render(Instruction $i, string $kind, CarbonImmutable $date, ?Document $doc, Workflow $wf)
    {
        $i->load('steps', 'items', 'expenses', 'receipts', 'agent');
        $done = fn (string $k) => $i->step($k)?->done_on;

        $expiry = $i->property_type === 'movable'
            ? ($done('proc') ?? $date)->addDays(7)
            : ($done('n45') ?? $date)->addDays(45);

        $saleStep = $i->step('sale');
        $saleDate = $done('sale') ?? ($done('advert') ? $done('advert')->addDays(14) : $wf->dueOn($i, $saleStep));

        // A receipt document shows the receipt issued on or before its date (latest one).
        $receipt = $i->receipts->filter(fn ($r) => $r->received_on->lte($date))->last() ?? $i->receipts->last();

        return view('documents.show', [
            'i' => $i,
            'kind' => $kind,
            'title' => config('icon.documents.'.$kind),
            'date' => $date,
            'doc' => $doc,
            'expiry' => $expiry,
            'saleDate' => $saleDate,
            'saleDone' => $done('sale'),
            'remitBy' => $done('sale')?->addDays(15),
            'receipt' => $receipt,
            'firm' => config('icon.firm'),
        ]);
    }
}
