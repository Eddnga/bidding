<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Instruction;
use App\Models\Receipt;
use App\Models\User;
use App\Models\WorkflowStep;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * The statutory workflow engine: creates each case's steps, works out due dates,
 * enforces order and lawful earliest dates, completes redemption periods
 * automatically, and generates the documents each step produces.
 */
class Workflow
{
    public function flow(string $type): array
    {
        return config("icon.flows.$type", []);
    }

    public function def(Instruction $i, string $key): array
    {
        foreach ($this->flow($i->property_type) as $d) {
            if ($d['key'] === $key) {
                return $d;
            }
        }

        throw new DomainException("Unknown step [$key].");
    }

    public function isAuto(Instruction $i, WorkflowStep $s): bool
    {
        return ! empty($this->def($i, $s->key)['auto']);
    }

    public function isField(Instruction $i, WorkflowStep $s): bool
    {
        return ! empty($this->def($i, $s->key)['field']);
    }

    public function isSale(Instruction $i, WorkflowStep $s): bool
    {
        return ! empty($this->def($i, $s->key)['sale']);
    }

    /** Create the step rows for a new instruction (nothing completed). */
    public function createSteps(Instruction $i): void
    {
        foreach ($this->flow($i->property_type) as $pos => $d) {
            $i->steps()->create(['key' => $d['key'], 'label' => $d['label'], 'position' => $pos]);
        }
        $i->load('steps');
    }

    /** New instruction: create steps and enter it in the register. */
    public function start(Instruction $i, ?User $u): void
    {
        $this->createSteps($i);
        $this->complete($i, $i->steps->first(), $u, 'Entered in register as '.$i->reg_no.($i->agent ? ', assigned to '.$i->agent->name : ''));
    }

    public function dueOn(Instruction $i, WorkflowStep $s): CarbonImmutable
    {
        $d = $this->def($i, $s->key);
        if (! $d['from']) {
            return $i->received_on;
        }
        $base = $i->step($d['from']);

        return ($base->done_on ?? $this->dueOn($i, $base))->addDays($d['days']);
    }

    public function earliestOn(Instruction $i, WorkflowStep $s): ?CarbonImmutable
    {
        $d = $this->def($i, $s->key);
        if (empty($d['gap'])) {
            return null;
        }
        $base = $i->step($d['from']);

        return $base->done_on?->addDays($d['gap']);
    }

    public function current(Instruction $i): ?WorkflowStep
    {
        if (! $i->isActive()) {
            return null;
        }

        return $i->steps->first(fn ($s) => ! $s->done_on);
    }

    public function stage(Instruction $i): string
    {
        $cur = $this->current($i);

        return $cur ? $this->def($i, $cur->key)['stage'] : ucfirst($i->status);
    }

    /**
     * Complete the current step. Returns the documents it generated.
     *
     * @return Document[]
     */
    public function complete(Instruction $i, WorkflowStep $s, ?User $u, ?string $note = null, array $extra = [], ?CarbonImmutable $on = null): array
    {
        $cur = $this->current($i);
        if (! $cur || (int) $cur->id !== (int) $s->id) {
            throw new DomainException('Only the current step can be completed.');
        }

        $on ??= CarbonImmutable::today();
        $earliest = $this->earliestOn($i, $s);
        if ($earliest && $on->lt($earliest)) {
            throw new DomainException('Not lawful yet. The earliest date for this step is '.$earliest->format('j M Y').'.');
        }

        $d = $this->def($i, $s->key);

        return DB::transaction(function () use ($i, $s, $u, $note, $extra, $on, $d) {
            if (! empty($d['sale'])) {
                $i->buyer = $extra['buyer'];
                $i->sale_price = $extra['sale_price'];
            }

            $s->update(['done_on' => $on, 'note' => $note, 'done_by' => $u?->id]);

            $docs = [];
            foreach ($d['docs'] ?? [] as $kind) {
                $docs[] = $i->documents()->create(['kind' => $kind, 'generated_by' => $u?->id, 'created_at' => $this->stamp($on)]);
            }

            $this->log($i, $u, $s->label.($note ? ' — '.$note : ''), $on);

            if ((int) $s->position === count($this->flow($i->property_type)) - 1) {
                $i->status = 'completed';
                $this->log($i, $u, 'Case closed — proceeds remitted to '.$i->client, $on);
            }

            $i->save();
            $i->load('steps');
            $this->tick($i);

            return $docs;
        });
    }

    /** Complete any redemption period whose date has passed. */
    public function tick(Instruction $i): void
    {
        while ($cur = $this->current($i)) {
            if (! $this->isAuto($i, $cur)) {
                break;
            }
            $due = $this->dueOn($i, $cur);
            if ($due->gt(CarbonImmutable::today())) {
                break;
            }
            $cur->update(['done_on' => $due]);
            $this->log($i, null, 'System: '.$cur->label.' — next step unlocked', $due);
            $i->load('steps');
        }
    }

    public function tickAll(): int
    {
        $n = 0;
        Instruction::where('status', 'active')->with('steps')->each(function (Instruction $i) use (&$n) {
            $this->tick($i);
            $n++;
        });

        return $n;
    }

    /** Debtor pays before sale: issue receipt and fee note, close the case. */
    public function redeem(Instruction $i, float $amount, float $charges, string $method, ?string $ref, ?User $u, ?CarbonImmutable $on = null): Receipt
    {
        if (! $i->isActive() || $i->step('sale')?->done_on) {
            throw new DomainException('This case can no longer be redeemed.');
        }
        $on ??= CarbonImmutable::today();

        return DB::transaction(function () use ($i, $amount, $charges, $method, $ref, $u, $on) {
            $r = $this->issueReceipt($i, $i->debtor, $amount, $method, $ref, $u, $on);
            $i->charges = $charges;
            $i->status = 'redeemed';
            $i->save();
            $i->documents()->create(['kind' => 'feenote', 'generated_by' => $u?->id, 'created_at' => $this->stamp($on)]);
            $this->log($i, $u, 'Debtor redeemed — case closed. Receipt '.$r->number, $on);

            return $r;
        });
    }

    public function issueReceipt(Instruction $i, string $from, float $amount, string $method, ?string $ref, ?User $u, ?CarbonImmutable $on = null): Receipt
    {
        $on ??= CarbonImmutable::today();

        return DB::transaction(function () use ($i, $from, $amount, $method, $ref, $u, $on) {
            $r = $i->receipts()->create([
                'number' => $this->nextReceiptNo(),
                'received_from' => $from,
                'amount' => $amount,
                'method' => $method,
                'reference' => $ref,
                'received_on' => $on,
                'issued_by' => $u?->id,
            ]);
            $i->documents()->create(['kind' => 'receipt', 'generated_by' => $u?->id, 'created_at' => $this->stamp($on)]);
            $this->log($i, $u, 'Receipt '.$r->number.' issued to '.$from.' for KSh '.number_format($amount), $on);

            return $r;
        });
    }

    public function log(Instruction $i, ?User $u, string $message, ?CarbonImmutable $on = null): void
    {
        $i->logs()->create(['user_id' => $u?->id, 'message' => mb_substr($message, 0, 500), 'created_at' => $this->stamp($on)]);
    }

    public function nextRegNo(CarbonImmutable $date): string
    {
        $prefix = config('icon.firm.reg_prefix').'/'.$date->year.'/';
        $last = Instruction::where('reg_no', 'like', $prefix.'%')->lockForUpdate()->pluck('reg_no')
            ->map(fn ($n) => (int) substr($n, strlen($prefix)))->max() ?? 0;

        return $prefix.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }

    public function nextReceiptNo(): string
    {
        return 'R-'.str_pad((string) ((Receipt::max('id') ?? 0) + 1), 5, '0', STR_PAD_LEFT);
    }

    /** Timestamp for a dated event: now if today, else that date at 09:00. */
    private function stamp(?CarbonImmutable $on): \DateTimeInterface
    {
        if (! $on || $on->isToday()) {
            return now();
        }

        return $on->setTime(9, 0);
    }
}
