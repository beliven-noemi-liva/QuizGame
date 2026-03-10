<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>QuizGame</title>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @routes
        @vite('resources/js/app.js')
    </head>
    <body>
        @inertia
    </body>
</html>