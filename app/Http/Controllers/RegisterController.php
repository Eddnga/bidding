<?php

namespace App\Http\Controllers;

use App\Models\Instruction;
use App\Services\Workflow;

class RegisterController extends Controller
{
    public function index(Workflow $wf)
    {
        $list = Instruction::with('steps', 'agent')->orderByDesc('received_on')->orderByDesc('id')->paginate(50);

        return view('register.index', compact('list', 'wf'));
    }
}
