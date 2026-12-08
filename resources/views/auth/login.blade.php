<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Log in · Icon Case System</title>
<link rel="stylesheet" href="{{ asset('css/icon.css') }}">
</head>
<body>
<main style="min-height:100vh;display:grid;place-items:center">
  <div style="width:min(440px,100%)">
  <div class="logo" style="color:var(--ink);justify-content:center;padding-bottom:16px"><i>@include('partials.icon', ['name' => 'gavel'])</i><div><b>Icon Auctioneers</b><span>Case &amp; Document System</span></div></div>
  <form method="post" action="{{ url('/login') }}" class="card">
    @csrf
    <h2>Log in</h2>
    @if($errors->any())<div class="flash err" style="margin-top:12px">{{ $errors->first() }}</div>@endif
    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <label class="row" style="color:var(--ink);font-size:15px"><input type="checkbox" name="remember" value="1" style="width:auto;min-height:0"> Keep me logged in on this device</label>
    <button class="pri" style="width:100%;margin-top:14px">Log in</button>
  </form>
  </div>
</main>
</body>
</html>
