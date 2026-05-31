<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">My Projects</h2>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-[22rem_1fr] gap-6">
                <section class="bg-white shadow-sm rounded-lg border border-gray-100 p-6">
                    <h3 class="text-base font-semibold text-gray-900">Create project</h3>
                    <p class="mt-1 text-sm text-gray-600">Use a project like HPAS to keep your folders, PDFs, links, and
                        quiz shortcuts together.</p>

                    <form id="create-project-form" method="POST" action="{{ route('projects.store') }}"
                        class="mt-5 space-y-4">
                        @csrf

                        <div>
                            <x-input-label for="name" :value="__('Project name')" />
                            <x-text-input id="name" name="name" class="mt-1 block w-full" placeholder="HPAS"
                                required />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="description" :value="__('Notes')" />
                            <textarea id="description" name="description" rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Optional plan or exam notes"></textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <x-primary-button>Create Project</x-primary-button>
                    </form>
                </section>

                <section>
                    @if ($projects->isEmpty())
                        <div class="bg-white shadow-sm rounded-lg border border-gray-100 p-8 text-center">
                            <h3 class="text-lg font-semibold text-gray-900">No projects yet</h3>
                            <p class="mt-2 text-sm text-gray-600">Create your first project, then add folders like
                                Polity, PDFs, video links, and saved quizzes.</p>
                        </div>
                    @else
                        <div data-projects-grid class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($projects as $project)
                                <article class="bg-white shadow-sm rounded-lg border border-gray-100 p-5">
                                    <div class="flex items-start justify-between gap-4">
                                        <div>
                                            <h3 class="text-lg font-semibold text-gray-900">{{ $project->name }}</h3>
                                            @if ($project->description)
                                                <p class="mt-1 text-sm text-gray-600 line-clamp-2">
                                                    {{ $project->description }}</p>
                                            @endif
                                            <p class="mt-3 text-xs font-medium text-gray-500">
                                                {{ $project->items_count }} saved
                                                {{ Str::plural('item', $project->items_count) }}</p>
                                        </div>
                                    </div>

                                    <div class="mt-5 flex items-center justify-between gap-3">
                                        <a href="{{ route('projects.show', $project) }}" data-ajax
                                            class="inline-flex items-center rounded-md bg-amber-500 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-600 transition">
                                            Open
                                        </a>

                                        <form class="ajax-delete" method="POST"
                                            action="{{ route('projects.destroy', $project) }}"
                                            data-confirm="Delete this project and everything inside it?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="text-sm font-medium text-red-600 hover:text-red-700">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
