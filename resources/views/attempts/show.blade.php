<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $quiz->name }}</h2>
            <span class="text-xs text-gray-500">Attempt #{{ $attempt->id }}</span>
        </div>
    </x-slot>

    @php($total = $questions->count())

    <div class="py-6" x-data="quizPlayer({ questionIds: {{ Js::from($questions->pluck('id')->all()) }} })" x-cloak
        @keydown.window.arrow-right.prevent="next()" @keydown.window.arrow-left.prevent="prev()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Progress bar --}}
            <div class="mb-5">
                <div class="flex items-center justify-between text-sm text-gray-600 mb-2">
                    <span><span class="font-semibold text-gray-900" x-text="answeredCount()"></span> of
                        {{ $total }} answered</span>
                    <span class="text-gray-500">Question <span class="font-semibold text-gray-900"
                            x-text="current + 1"></span> / {{ $total }}</span>
                </div>
                <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-amber-400 to-amber-600 transition-all duration-300"
                        :style="`width: ${(answeredCount() / {{ $total }}) * 100}%`"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6">

                {{-- Main panel --}}
                <form method="POST" action="{{ route('attempts.submit', $attempt) }}"
                    class="md:col-span-9 bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden"
                    @submit.prevent="trySubmit($event)">
                    @csrf

                    <div class="p-6 sm:p-8 h-[28rem] sm:h-[32rem] overflow-y-auto">
                        @foreach ($questions as $index => $question)
                            <template x-if="current === {{ $index }}">
                            <div>
                                <div class="flex items-baseline gap-2 mb-3">
                                    <span class="text-xs font-semibold tracking-wider text-amber-600 uppercase">Question
                                        {{ $index + 1 }}</span>
                                    <span class="text-xs text-gray-400">· of {{ $total }}</span>
                                </div>

                                <p class="text-gray-900 text-lg leading-relaxed whitespace-pre-line">
                                    {{ $question->question }}</p>

                                <div class="mt-6 space-y-3">
                                    @foreach ($question->options as $optIndex => $option)
                                        @php($value = $optIndex + 1)
                                        <label
                                            class="flex items-start gap-3 p-4 rounded-lg border-2 cursor-pointer select-none"
                                            :class="answers[{{ $question->id }}] === {{ $value }} ?
                                                'border-amber-500 bg-amber-50' :
                                                'border-gray-200 bg-white hover:border-gray-300 hover:bg-gray-50'">
                                            <span
                                                class="mt-0.5 flex h-5 w-5 items-center justify-center rounded-full border-2 shrink-0"
                                                :class="answers[{{ $question->id }}] === {{ $value }} ?
                                                    'border-amber-500 bg-amber-500' :
                                                    'border-gray-300 bg-white'">
                                                <span x-show="answers[{{ $question->id }}] === {{ $value }}"
                                                    class="h-2 w-2 rounded-full bg-white"></span>
                                            </span>
                                            <input type="radio" name="answers[{{ $question->id }}]"
                                                value="{{ $value }}"
                                                x-model.number="answers[{{ $question->id }}]" class="sr-only">
                                            <span class="text-gray-800 leading-relaxed">
                                                <span
                                                    class="font-semibold text-gray-500 mr-2">{{ chr(64 + $value) }}.</span>{{ $option }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            </template>
                        @endforeach
                    </div>

                    {{-- Footer actions --}}
                    <div
                        class="flex items-center justify-between gap-3 px-6 sm:px-8 py-4 bg-gray-50 border-t border-gray-100">
                        <button type="button" @click="prev()" :disabled="current === 0"
                            class="inline-flex items-center px-4 py-2 text-sm font-semibold rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed transition">
                            ← Previous
                        </button>

                        <button type="button" @click="next()" x-show="current < {{ $total - 1 }}"
                            class="inline-flex items-center px-5 py-2 text-sm font-semibold rounded-lg bg-gray-900 text-white hover:bg-black shadow-sm transition">
                            Next →
                        </button>

                        <button type="submit"
                            class="inline-flex items-center px-5 py-2 text-sm font-semibold rounded-lg text-white shadow-sm transition bg-emerald-600 hover:bg-emerald-700 cursor-pointer">
                            Submit Test
                        </button>
                    </div>

                    <div x-show="error" x-cloak
                        class="px-6 sm:px-8 py-3 bg-red-50 border-t border-red-100 text-sm text-red-700" x-text="error">
                    </div>
                </form>

                {{-- Sidebar navigator --}}
                <aside class="md:col-span-3">
                    <div class="bg-white shadow-sm rounded-xl border border-gray-100 p-5 md:sticky md:top-6">
                        <h4 class="text-sm font-semibold text-gray-700 mb-1">Questions</h4>
                        <p class="text-xs text-gray-500 mb-4">Click any number to jump.</p>

                        <div class="grid grid-cols-5 gap-2">
                            @foreach ($questions as $index => $question)
                                <button type="button" @click="setCurrent({{ $index }})"
                                    :class="buttonClass({{ $index }}, {{ $question->id }})"
                                    class="w-full aspect-square flex items-center justify-center rounded-lg text-sm font-semibold border-2 transition">
                                    {{ $index + 1 }}
                                </button>
                            @endforeach
                        </div>

                        <div class="mt-5 pt-4 border-t border-gray-100 space-y-2 text-xs text-gray-600">
                            <div class="flex items-center gap-2"><span
                                    class="inline-block w-4 h-4 rounded bg-emerald-100 border-2 border-emerald-400"></span>
                                Answered</div>
                            <div class="flex items-center gap-2"><span
                                    class="inline-block w-4 h-4 rounded bg-amber-100 border-2 border-amber-400"></span>
                                Visited (skipped)</div>
                            <div class="flex items-center gap-2"><span
                                    class="inline-block w-4 h-4 rounded bg-gray-100 border-2 border-gray-300"></span>
                                Not visited</div>
                            <div class="flex items-center gap-2"><span
                                    class="inline-block w-4 h-4 rounded ring-2 ring-offset-1 ring-amber-500 bg-white"></span>
                                Current</div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

    </div>
</x-app-layout>
