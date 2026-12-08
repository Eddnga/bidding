<?php

namespace App\Http\Controllers;

use App\Models\Instruction;
use App\Services\Workflow;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function store(Request $request, Instruction $instruction, Workflow $wf)
    {
        $this->authorizeCase($instruction);

        $data = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'condition' => ['nullable', 'string', 'max:255'],
            'value' => ['nullable', 'numeric', 'min:0'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        $path = $request->file('photo')?->store('inventory/'.$instruction->id, 'public');

        $instruction->items()->create([
            'description' => $data['description'],
            'condition' => $data['condition'] ?? null,
            'value' => $data['value'] ?? null,
            'photo_path' => $path,
            'captured_by' => $request->user()->id,
        ]);
        $wf->log($instruction, $request->user(), 'Inventory item captured: '.$data['description']);

        return back()->with('status', 'Item added to the inventory.');
    }
}
