<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::orderBy('role')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys(config('icon.roles')))],
            'password' => ['required', Password::min(8)],
        ]);
        User::create($data);

        return back()->with('status', $data['name'].' can now log in.');
    }

    public function password(Request $request, User $user)
    {
        $data = $request->validate(['password' => ['required', Password::min(8)]]);
        $user->update($data);

        return back()->with('status', 'Password changed for '.$user->name.'.');
    }
}
