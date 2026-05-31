<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('dashboard') }}" data-ajax class="text-sm text-gray-500 hover:text-gray-700">← Dashboard</a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $examLabel }}</h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <p class="text-gray-600 mb-6">Choose a section to begin.</p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <a href="{{ route('exams.previous-year', $exam) }}" data-ajax
                   class="group bg-white shadow-sm sm:rounded-lg p-6 border border-transparent hover:border-amber-400 hover:shadow-md transition">
                    <h3 class="text-lg font-semibold text-gray-900">Previous Year Papers</h3>
                    <p class="mt-2 text-sm text-gray-600">Practice with past {{ $examLabel }} question papers.</p>
                    <span class="mt-4 inline-block text-amber-600 text-sm font-medium">Open →</span>
                </a>

                <div class="bg-gray-50 sm:rounded-lg p-6 border border-dashed border-gray-300 opacity-70 cursor-not-allowed">
                    <h3 class="text-lg font-semibold text-gray-700">Subject-wise Quizzes</h3>
                    <p class="mt-2 text-sm text-gray-500">Topic-by-topic practice.</p>
                    <span class="mt-4 inline-block text-gray-400 text-sm font-medium">Coming soon</span>
                </div>

                <div class="bg-gray-50 sm:rounded-lg p-6 border border-dashed border-gray-300 opacity-70 cursor-not-allowed">
                    <h3 class="text-lg font-semibold text-gray-700">Mock Tests</h3>
                    <p class="mt-2 text-sm text-gray-500">Full-length timed mocks.</p>
                    <span class="mt-4 inline-block text-gray-400 text-sm font-medium">Coming soon</span>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
