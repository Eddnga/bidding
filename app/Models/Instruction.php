<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Instruction extends Model
{
    protected $fillable = [
        'reg_no', 'source', 'client', 'client_ref', 'debtor', 'debtor_phone', 'property_type',
        'description', 'location', 'amount', 'reserve', 'received_on', 'agent_id', 'status',
        'buyer', 'sale_price', 'charges',
    ];

    protected function casts(): array
    {
        return [
            'received_on' => 'immutable_date',
            'amount' => 'decimal:2',
            'reserve' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'charges' => 'decimal:2',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(WorkflowStep::class)->orderBy('position');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->orderBy('created_at')->orderBy('id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class)->orderBy('received_on')->orderBy('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('created_at')->latest('id');
    }

    public function step(string $key): ?WorkflowStep
    {
        return $this->steps->firstWhere('key', $key);
    }

    public function expensesTotal(): float
    {
        return (float) $this->expenses->sum('amount');
    }

    public function netToClient(): float
    {
        return (float) $this->sale_price - (float) $this->charges - $this->expensesTotal();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
