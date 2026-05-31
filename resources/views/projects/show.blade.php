<x-app-layout>
    <x-slot name="header">
        <div id="project-header" class="flex flex-col gap-2">
            <div class="flex items-center gap-3 text-sm text-gray-500">
                <a href="{{ route('projects.index') }}" data-ajax data-ajax-scope="global" class="hover:text-gray-700">My Projects</a>
                <span>/</span>
                <a href="{{ route('projects.show', $project) }}" data-ajax data-ajax-scope="project"
                    class="hover:text-gray-700">{{ $project->name }}</a>
                @foreach ($breadcrumbs as $crumb)
                    <span>/</span>
                    <a href="{{ route('projects.folder', [$project, $crumb]) }}" data-ajax data-ajax-scope="project"
                        class="hover:text-gray-700">{{ $crumb->name }}</a>
                @endforeach
            </div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $folder?->name ?? $project->name }}
            </h2>
        </div>
    </x-slot>

    @php($parentId = $folder?->id)

    <div id="project-page" class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="mb-5 rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    Please check the highlighted fields and try again.
                </div>
            @endif

            <div class="grid grid-cols-1 xl:grid-cols-[1fr_22rem] gap-6">
                <section class="bg-white shadow-sm rounded-lg border border-gray-100 overflow-hidden">
                    <div class="border-b border-gray-100 px-5 py-4 flex items-center justify-between gap-4">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Contents</h3>
                            <p class="mt-1 text-sm text-gray-500">Folders, files, video links, and quiz shortcuts in
                                this location.</p>
                        </div>

                        @if ($folder)
                            <a href="{{ $folder->parent ? route('projects.folder', [$project, $folder->parent]) : route('projects.show', $project) }}"
                                data-ajax data-ajax-scope="project" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                                Up one level
                            </a>
                        @endif
                    </div>

                    @if ($items->isEmpty())
                        <div class="p-8 text-center text-gray-600">
                            This folder is empty. Add a folder, upload files, save video links, or attach a quiz from
                            the right side.
                        </div>
                    @else
                        <ul id="project-items-list" class="divide-y divide-gray-100">
                            @foreach ($items as $item)
                                <li class="p-5">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-3">
                                                <span
                                                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md
                                                    @if ($item->type === 'folder') bg-amber-100 text-amber-700
                                                    @elseif ($item->type === 'file') bg-blue-100 text-blue-700
                                                    @elseif ($item->type === 'video_link') bg-red-100 text-red-700
                                                    @else bg-emerald-100 text-emerald-700 @endif">
                                                    @if ($item->type === 'folder')
                                                        F
                                                    @elseif ($item->type === 'file')
                                                        PDF
                                                    @elseif ($item->type === 'video_link')
                                                        V
                                                    @else
                                                        Q
                                                    @endif
                                                </span>

                                                <div class="min-w-0">
                                                    @if ($item->type === 'folder')
                                                        <a href="{{ route('projects.folder', [$project, $item]) }}"
                                                            data-ajax data-ajax-scope="project"
                                                            class="font-semibold text-gray-900 hover:text-amber-700">
                                                            {{ $item->name }}
                                                        </a>
                                                        <p class="text-sm text-gray-500">Folder</p>
                                                    @elseif ($item->type === 'file')
                                                        <a href="{{ route('projects.files.download', [$project, $item]) }}"
                                                            class="font-semibold text-gray-900 hover:text-blue-700">
                                                            {{ $item->name }}
                                                        </a>
                                                        <p class="text-sm text-gray-500">
                                                            {{ $item->original_filename }}
                                                            @if ($item->file_size)
                                                                ·
                                                                {{ $item->file_size >= 1048576 ? number_format($item->file_size / 1048576, 1) . ' MB' : number_format($item->file_size / 1024, 1) . ' KB' }}
                                                            @endif
                                                        </p>
                                                    @elseif ($item->type === 'video_link')
                                                        <a href="{{ $item->url }}" target="_blank"
                                                            rel="noopener noreferrer"
                                                            class="font-semibold text-gray-900 hover:text-red-700">
                                                            {{ $item->name }}
                                                        </a>
                                                        <p class="text-sm text-gray-500 truncate">{{ $item->url }}
                                                        </p>
                                                    @elseif ($item->type === 'quiz')
                                                        <p class="font-semibold text-gray-900">{{ $item->name }}</p>
                                                        <p class="text-sm text-gray-500">
                                                            {{ $item->quiz?->name ?? 'Quiz unavailable' }}</p>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex shrink-0 items-center gap-3">
                                            @if ($item->type === 'quiz' && $item->quiz)
                                                <form method="POST"
                                                    action="{{ route('attempts.store', $item->quiz->slug) }}">
                                                    @csrf
                                                    <button type="submit"
                                                        class="rounded-md bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                                        Start
                                                    </button>
                                                </form>
                                            @endif

                                            <form class="ajax-delete" method="POST"
                                                action="{{ route('projects.items.destroy', [$project, $item]) }}"
                                                data-confirm="Remove this item?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-sm font-medium text-red-600 hover:text-red-700">
                                                    Remove
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <aside class="space-y-4">
                    <section class="bg-white shadow-sm rounded-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-semibold text-gray-900">New folder</h3>
                        <form id="create-folder-form" method="POST"
                            action="{{ route('projects.folders.store', $project) }}" class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $parentId }}">
                            <x-text-input name="name" class="block w-full" placeholder="Polity" required />
                            <x-primary-button>Create Folder</x-primary-button>
                        </form>
                    </section>

                    <section class="bg-white shadow-sm rounded-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-semibold text-gray-900">Upload file</h3>
                        <form method="POST" action="{{ route('projects.files.store', $project) }}"
                            enctype="multipart/form-data" class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $parentId }}">
                            <x-text-input name="name" class="block w-full" placeholder="Optional display name" />
                            <input type="file" name="file" required
                                class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-900 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white">
                            <x-primary-button>Upload</x-primary-button>
                        </form>
                    </section>

                    <section class="bg-white shadow-sm rounded-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-semibold text-gray-900">Save video link</h3>
                        <form method="POST" action="{{ route('projects.video-links.store', $project) }}"
                            class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $parentId }}">
                            <x-text-input name="name" class="block w-full" placeholder="Lecture 1: Polity basics"
                                required />
                            <x-text-input name="url" type="url" class="block w-full" placeholder="https://..."
                                required />
                            <x-primary-button>Add Link</x-primary-button>
                        </form>
                    </section>

                    <section class="bg-white shadow-sm rounded-lg border border-gray-100 p-5">
                        <h3 class="text-sm font-semibold text-gray-900">Add quiz shortcut</h3>
                        <form method="POST" action="{{ route('projects.quizzes.store', $project) }}"
                            class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $parentId }}">
                            <x-text-input name="name" class="block w-full" placeholder="Optional shortcut name" />
                            <select name="quiz_id" required
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Select quiz</option>
                                @foreach ($quizzes as $quiz)
                                    <option value="{{ $quiz->id }}">
                                        {{ $quiz->name }} · {{ $quiz->questions_count }}
                                        {{ Str::plural('question', $quiz->questions_count) }}
                                    </option>
                                @endforeach
                            </select>
                            <x-primary-button>Add Quiz</x-primary-button>
                        </form>
                    </section>
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>

