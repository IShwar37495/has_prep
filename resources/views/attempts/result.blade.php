<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Result · {{ $quiz->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Summary --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div>
                    <p class="text-sm text-gray-500">Your Score</p>
                    <p class="mt-1 text-4xl font-bold text-gray-900">
                        {{ $attempt->score }} <span class="text-xl text-gray-500">/ {{ $attempt->total_questions }}</span>
                    </p>
                    <p class="mt-1 text-sm text-gray-600">{{ $attempt->percentage() }}% correct</p>
                </div>
                <div class="flex gap-3">
                    <form method="POST" action="{{ route('attempts.store', $quiz->slug) }}">
                        @csrf
                        <button type="submit"
                                class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium rounded-md shadow-sm">
                            Retake Test
                        </button>
                    </form>
                    <a href="{{ route('exams.previous-year', $quiz->exam) }}"
                       class="px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-medium rounded-md">
                        Back to list
                    </a>
                </div>
            </div>

            {{-- Per-question review --}}
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <ul class="divide-y divide-gray-100">
                    @foreach ($questions as $index => $question)
                        @php
                            $answer = $answersByQuestion->get($question->id);
                            $selected = $answer?->selected_option;
                            $isCorrect = (bool) ($answer?->is_correct);
                        @endphp
                        <li class="p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="text-xs font-medium text-gray-500">Q{{ $index + 1 }}</span>
                                        @if ($isCorrect)
                                            <span class="text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-700">Correct</span>
                                        @else
                                            <span class="text-xs px-2 py-0.5 rounded-full bg-red-100 text-red-700">Incorrect</span>
                                        @endif
                                    </div>
                                    <p class="text-gray-900 whitespace-pre-line">{{ $question->question }}</p>

                                    <ul class="mt-3 space-y-1">
                                        @foreach ($question->options as $optIndex => $option)
                                            @php $value = $optIndex + 1; @endphp
                                            <li class="px-3 py-2 rounded-md text-sm
                                                @if ($value === (int) $question->correct_option) bg-green-50 text-green-800 border border-green-200
                                                @elseif ($value === $selected) bg-red-50 text-red-800 border border-red-200
                                                @else text-gray-700 border border-transparent
                                                @endif">
                                                <span class="font-medium mr-2">{{ chr(64 + $value) }}.</span>{{ $option }}
                                                @if ($value === (int) $question->correct_option)
                                                    <span class="ml-2 text-xs text-green-700">(Correct answer)</span>
                                                @elseif ($value === $selected)
                                                    <span class="ml-2 text-xs text-red-700">(Your answer)</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>

                                    @if ($question->explanation)
                                        <div class="mt-3 p-3 rounded-md bg-blue-50 border border-blue-100 text-sm text-blue-900">
                                            <span class="font-semibold">Explanation: </span>{{ $question->explanation }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
