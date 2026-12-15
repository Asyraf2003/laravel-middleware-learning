<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $header ?? 'Dashboard' }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}">
</head>
<body>
<nav aria-label="Menu utama">
    <a class="brand" href="{{ route('dashboard') }}">{{ config('app.name') }}</a>
    <a href="{{ route('dashboard') }}">Dashboard</a>
    <a href="{{ route('profile.edit') }}">Profil</a>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="secondary">Keluar</button></form>
</nav>
<main>
    <h1>{{ $header ?? 'Dashboard' }}</h1>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<div role="alert">{{ $errors->first() }}</div>@endif
    {{ $slot }}
</main>
</body>
</html>
