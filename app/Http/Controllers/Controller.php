<?php

namespace App\Http\Controllers;

use App\Models\Instruction;

abstract class Controller
{
    /** Field agents may only work on cases assigned to them. */
    protected function authorizeCase(Instruction $instruction): void
    {
        $user = auth()->user();
        abort_if($user->isAgent() && (int) $instruction->agent_id !== (int) $user->id, 403, 'This case is not assigned to you.');
    }
}
