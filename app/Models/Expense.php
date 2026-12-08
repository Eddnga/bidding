<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = ['label', 'amount', 'spent_on'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'spent_on' => 'immutable_date'];
    }

    public function instruction(): BelongsTo
    {
        return $this->belongsTo(Instruction::class);
    }
}
