@extends('layouts.app')
@section('title', 'Users · Icon Case System')
@section('heading')Users@endsection
@section('content')
<div class="g2">
  <section class="card">
    <h2>Users</h2>
    <table class="stack" style="margin-top:10px">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Reset password</th></tr></thead>
      <tbody>
        @foreach($users as $u)
          <tr>
            <td>{{ $u->name }}@if($u->phone)<br><span class="sm mut">{{ $u->phone }}</span>@endif</td>
            <td>{{ $u->email }}</td>
            <td>{{ config('icon.roles.'.$u->role) }}</td>
            <td>
              <form method="post" action="{{ route('users.password', $u) }}" class="row">@csrf
                <input name="password" type="password" minlength="8" placeholder="New password" style="flex:1 1 130px" aria-label="New password for {{ $u->name }}" autocomplete="new-password"><button>Set</button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </section>
  <form method="post" action="{{ route('users.store') }}" class="card">
    @csrf
    <h3>Add user</h3>
    <label for="name">Full name</label><input id="name" name="name" value="{{ old('name') }}" required>
    <label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required>
    <label for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone') }}">
    <label for="role">Role</label>
    <select id="role" name="role">@foreach(config('icon.roles') as $k => $r)<option value="{{ $k }}" @selected(old('role') === $k)>{{ $r }}</option>@endforeach</select>
    <label for="password">Starting password (8+ characters)</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
    <button class="pri" style="width:100%;margin-top:12px">Add user</button>
  </form>
</div>
@endsection
