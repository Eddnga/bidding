<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    protected $fillable = ['kind', 'generated_by', 'created_at'];

    public function instruction(): BelongsTo
    {
        return $this->belongsTo(Instruction::class);
    }

    public function title(): string
    {
        return config('icon.documents.'.$this->kind, $this->kind);
    }

    public function number(): string
    {
        return config('icon.firm.reg_prefix').'-DOC-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
