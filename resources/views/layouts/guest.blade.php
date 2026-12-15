<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}">
</head>
<body>
<main class="guest">
    <a class="brand" href="/">{{ config('app.name') }}</a>
    <section>{{ $slot }}</section>
</main>
</body>
</html>
