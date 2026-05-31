<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('exams.show', $exam) }}" data-ajax class="text-sm text-gray-500 hover:text-gray-700">← {{ $examLabel }}</a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Previous Year Papers</h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if ($quizzes->isEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-8 text-center text-gray-600">
                    No previous year papers have been added yet. Check back later.
                </div>
            @else
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <ul class="divide-y divide-gray-100">
                        @foreach ($quizzes as $quiz)
                            <li class="flex items-center justify-between p-5">
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">{{ $quiz->name }}</h3>
                                    <p class="mt-1 text-sm text-gray-500">
                                        @if ($quiz->year)
                                            <span class="inline-block mr-3">Year: <span class="font-medium text-gray-700">{{ $quiz->year }}</span></span>
                                        @endif
                                        <span>{{ $quiz->questions_count }} {{ Str::plural('question', $quiz->questions_count) }}</span>
                                    </p>
                                    @if ($quiz->description)
                                        <p class="mt-2 text-sm text-gray-600 line-clamp-2">{{ $quiz->description }}</p>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('attempts.store', $quiz->slug) }}">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium rounded-md shadow-sm transition disabled:opacity-50"
                                            @disabled($quiz->questions_count === 0)>
                                        Start Test
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
