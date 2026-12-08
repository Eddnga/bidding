<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    protected $fillable = ['number', 'received_from', 'amount', 'method', 'reference', 'received_on', 'issued_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'received_on' => 'immutable_date'];
    }

    public function instruction(): BelongsTo
    {
        return $this->belongsTo(Instruction::class);
    }
}
