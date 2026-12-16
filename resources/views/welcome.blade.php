<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1f4e5a">
    <meta name="app-version" content="{{ Vite::manifestHash() }}">
    <link rel="manifest" href="/site.webmanifest">
    <x-favicon />
    <title>Kettenblatt</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <div id="app"></div>
</body>

</html>