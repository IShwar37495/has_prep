<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <p class="text-gray-600 mb-6">Pick an exam to start preparing, or open your personal projects.</p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                <a href="{{ route('exams.show', 'upsc') }}" data-ajax
                    class="group bg-white shadow-sm sm:rounded-lg p-8 border border-transparent hover:border-amber-400 hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-semibold text-gray-900">UPSC</h3>
                            <p class="mt-2 text-sm text-gray-600">Union Public Service Commission preparation.</p>
                        </div>
                        <span class="text-amber-500 text-3xl group-hover:translate-x-1 transition">→</span>
                    </div>
                </a>

                <a href="{{ route('exams.show', 'has') }}" data-ajax
                    class="group bg-white shadow-sm sm:rounded-lg p-8 border border-transparent hover:border-amber-400 hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-semibold text-gray-900">HAS</h3>
                            <p class="mt-2 text-sm text-gray-600">Himachal Administrative Service preparation.</p>
                        </div>
                        <span class="text-amber-500 text-3xl group-hover:translate-x-1 transition">→</span>
                    </div>
                </a>

                <a href="{{ route('projects.index') }}" data-ajax
                    class="group bg-white shadow-sm sm:rounded-lg p-8 border border-transparent hover:border-amber-400 hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-2xl font-semibold text-gray-900">Projects</h3>
                            <p class="mt-2 text-sm text-gray-600">Organize files, folders, links, and quiz shortcuts.</p>
                        </div>
                        <span class="text-amber-500 text-3xl group-hover:translate-x-1 transition">→</span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
