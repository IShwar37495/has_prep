<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'HAS Prep') }}</title>

        @vite(['resources/css/app.css'])
    </head>
    <body class="bg-white text-gray-950 antialiased">
        <main class="min-h-screen">
            <section class="mx-auto flex min-h-screen w-full max-w-6xl flex-col px-6 py-6 sm:px-8">
                <header class="flex items-center justify-between">
                    <a href="{{ url('/') }}" class="text-lg font-semibold text-gray-950">
                        HAS Prep
                    </a>

                    <nav class="flex items-center gap-3 text-sm font-medium">
                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-md bg-gray-950 px-4 py-2 text-white hover:bg-black">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-md px-4 py-2 text-gray-700 hover:bg-gray-100">
                                Log in
                            </a>

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="rounded-md bg-gray-950 px-4 py-2 text-white hover:bg-black">
                                    Register
                                </a>
                            @endif
                        @endauth
                    </nav>
                </header>

                <div class="grid flex-1 items-center gap-10 py-12 lg:grid-cols-[1.05fr_0.95fr]">
                    <div class="max-w-2xl">
                        <p class="text-sm font-semibold uppercase tracking-wider text-amber-700">UPSC and HAS practice</p>
                        <h1 class="mt-4 text-4xl font-bold leading-tight text-gray-950 sm:text-5xl">
                            Practice previous year papers without waiting on a heavy page.
                        </h1>
                        <p class="mt-5 max-w-xl text-lg leading-8 text-gray-600">
                            Start a focused quiz, review your answers, and keep the learning loop quick from login to result.
                        </p>

                        <div class="mt-8 flex flex-wrap gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="rounded-md bg-amber-500 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-amber-600">
                                    Continue preparation
                                </a>
                            @else
                                <a href="{{ route('register') }}" class="rounded-md bg-amber-500 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-amber-600">
                                    Create account
                                </a>
                                <a href="{{ route('login') }}" class="rounded-md border border-gray-300 px-5 py-3 text-sm font-semibold text-gray-800 hover:bg-gray-50">
                                    I already have one
                                </a>
                            @endauth
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-5">
                        <div class="grid gap-3">
                            <div class="rounded-md bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <p class="text-sm font-semibold text-gray-900">Previous Year Papers</p>
                                    <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">Ready</span>
                                </div>
                                <div class="mt-4 h-2 rounded-full bg-gray-100">
                                    <div class="h-2 w-3/4 rounded-full bg-amber-500"></div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-md bg-white p-4 shadow-sm">
                                    <p class="text-xs font-medium text-gray-500">Exams</p>
                                    <p class="mt-1 text-2xl font-bold text-gray-950">2</p>
                                </div>
                                <div class="rounded-md bg-white p-4 shadow-sm">
                                    <p class="text-xs font-medium text-gray-500">Flow</p>
                                    <p class="mt-1 text-2xl font-bold text-gray-950">Fast</p>
                                </div>
                            </div>

                            <div class="rounded-md bg-white p-4 shadow-sm">
                                <p class="text-sm font-semibold text-gray-900">Quiz path</p>
                                <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs font-medium text-gray-600">
                                    <span class="rounded bg-amber-50 px-2 py-2 text-amber-800">Start</span>
                                    <span class="rounded bg-blue-50 px-2 py-2 text-blue-800">Attempt</span>
                                    <span class="rounded bg-emerald-50 px-2 py-2 text-emerald-800">Review</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </body>
</html>
