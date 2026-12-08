<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Icon Case System')</title>
<link rel="stylesheet" href="{{ asset('css/icon.css') }}">
</head>
<body>
@php
  $u = auth()->user();
  $badges = [];
  if (! $u->isAgent()) {
      $badges['instructions'] = \App\Models\Instruction::where('status', 'active')->count();
  }
  $nav = $u->isAgent()
    ? [['Workspace', [['field.index', 'field.*', 'field', 'My jobs', null]]]]
    : [
        ['Workspace', [
          ['dashboard', 'dashboard', 'dashboard', 'Dashboard', null],
          ['instructions.index', 'instructions.*', 'cases', 'Instructions', $badges['instructions'] ?? null],
          ['register.index', 'register.*', 'register', 'Register', null],
        ]],
        ['Operations', array_values(array_filter([
          ['field.index', 'field.*', 'field', 'Field', null],
          ['finance.index', 'finance.*', 'finance', 'Finance', null],
          $u->hasRole('admin') ? ['users.index', 'users.*', 'users', 'Users', null] : null,
        ]))],
      ];
  $initials = collect(explode(' ', $u->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('');
@endphp
<div class="shell">
  <aside class="side" aria-label="Main menu">
    <div class="logo"><i>@include('partials.icon', ['name' => 'gavel'])</i><div><b>Icon Auctioneers</b><span>Case &amp; Document System</span></div></div>
    <nav id="nav">
      @foreach($nav as [$group, $links])
        <div class="nlab">{{ $group }}</div>
        @foreach($links as [$route, $pattern, $icon, $label, $badge])
          <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'on' : '' }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
            @include('partials.icon', ['name' => $icon])<span>{{ $label }}</span>@if($badge)<span class="bd">{{ $badge }}</span>@endif
          </a>
        @endforeach
      @endforeach
    </nav>
    <div class="me">
      <span class="av">{{ $initials }}</span>
      <div>{{ $u->name }}<br><span>{{ config('icon.roles.'.$u->role) }}</span></div>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="out" title="Log out" aria-label="Log out">@include('partials.icon', ['name' => 'logout'])</button></form>
    </div>
  </aside>
  <div class="scrim" id="scrim"></div>
  <div class="mainw">
    <header class="tb">
      <button id="menu" type="button" aria-label="Open menu">@include('partials.icon', ['name' => 'menu'])</button>
      <h1>@yield('heading', 'Icon Case System')</h1>
      @unless($u->isAgent())
        <form class="srch" role="search" method="get" action="{{ route('instructions.index') }}">
          @include('partials.icon', ['name' => 'search'])
          <input name="q" value="{{ request()->routeIs('instructions.index') ? request('q') : '' }}" placeholder="Search cases, debtors, clients" aria-label="Search cases">
          <input type="hidden" name="f" value="all">
        </form>
        <a class="btn acc" href="{{ route('instructions.create') }}">+ <span>New instruction</span></a>
      @endunless
    </header>
    <main>
      @if(session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
      @if($errors->any())<div class="flash err" role="alert">{{ $errors->first() }}</div>@endif
      @yield('content')
    </main>
  </div>
</div>
<script>
  document.getElementById('menu').onclick = () => document.body.classList.add('open');
  document.getElementById('scrim').onclick = () => document.body.classList.remove('open');
</script>
</body>
</html>
