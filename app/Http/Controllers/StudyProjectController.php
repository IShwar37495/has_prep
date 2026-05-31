<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\StudyProject;
use App\Models\StudyProjectItem;
use App\Services\AppCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudyProjectController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $projects = AppCache::remember(
            'projects',
            AppCache::userTags($userId),
            AppCache::TTL_USER_PROJECTS,
            fn () => StudyProject::query()
                ->where('user_id', $userId)
                ->withCount('items')
                ->latest()
                ->get()
        );

        return view('projects.index', [
            'projects' => $projects,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $project = StudyProject::create([
            ...$data,
            'user_id' => $request->user()->id,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'id' => $project->id,
                'name' => $project->name,
                'description' => $project->description,
                'items_count' => $project->items()->count(),
                'show_url' => route('projects.show', $project),
                'destroy_url' => route('projects.destroy', $project),
            ], 201);
        }

        return redirect()->route('projects.show', $project);
    }

    public function show(Request $request, StudyProject $project): View
    {
        $this->authorizeProject($project, $request);

        return $this->renderProject($request, $project);
    }

    public function folder(Request $request, StudyProject $project, StudyProjectItem $folder): View
    {
        $this->authorizeProject($project, $request);
        $this->authorizeItem($project, $folder);
        abort_unless($folder->isFolder(), 404);

        return $this->renderProject($request, $project, $folder);
    }

    public function createFolder(Request $request, StudyProject $project): RedirectResponse|JsonResponse
    {
        $this->authorizeProject($project, $request);
        $parent = $this->validatedParent($request, $project);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $item = $project->items()->create([
            'parent_id' => $parent?->id,
            'type' => StudyProjectItem::TYPE_FOLDER,
            'name' => $data['name'],
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'id' => $item->id,
                'name' => $item->name,
                'type' => $item->type,
                'parent_id' => $item->parent_id,
                'project_id' => $project->id,
                'folder_url' => route('projects.folder', [$project, $item]),
            ], 201);
        }

        return $this->backToLocation($project, $parent);
    }

    public function uploadFile(Request $request, StudyProject $project): RedirectResponse
    {
        $this->authorizeProject($project, $request);
        $parent = $this->validatedParent($request, $project);

        $data = $request->validate([
            'file' => ['required', 'file', 'max:51200'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $data['file'];
        $path = $file->store("study-projects/{$project->id}", 'local');

        $project->items()->create([
            'parent_id' => $parent?->id,
            'type' => StudyProjectItem::TYPE_FILE,
            'name' => ($data['name'] ?? null) ?: $file->getClientOriginalName(),
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
        ]);

        return $this->backToLocation($project, $parent);
    }

    public function addVideoLink(Request $request, StudyProject $project): RedirectResponse
    {
        $this->authorizeProject($project, $request);
        $parent = $this->validatedParent($request, $project);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2000'],
        ]);

        $project->items()->create([
            'parent_id' => $parent?->id,
            'type' => StudyProjectItem::TYPE_VIDEO_LINK,
            'name' => $data['name'],
            'url' => $data['url'],
        ]);

        return $this->backToLocation($project, $parent);
    }

    public function addQuiz(Request $request, StudyProject $project): RedirectResponse
    {
        $this->authorizeProject($project, $request);
        $parent = $this->validatedParent($request, $project);

        $data = $request->validate([
            'quiz_id' => ['required', 'integer', 'exists:quizzes,id'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $quiz = Quiz::findOrFail($data['quiz_id']);

        $project->items()->create([
            'parent_id' => $parent?->id,
            'type' => StudyProjectItem::TYPE_QUIZ,
            'name' => ($data['name'] ?? null) ?: $quiz->name,
            'quiz_id' => $quiz->id,
        ]);

        return $this->backToLocation($project, $parent);
    }

    public function download(Request $request, StudyProject $project, StudyProjectItem $item): StreamedResponse
    {
        $this->authorizeProject($project, $request);
        $this->authorizeItem($project, $item);
        abort_unless($item->isFile() && $item->file_path !== null, 404);

        return Storage::disk('local')->download($item->file_path, $item->original_filename ?: $item->name);
    }

    public function destroyItem(Request $request, StudyProject $project, StudyProjectItem $item): RedirectResponse|JsonResponse
    {
        $this->authorizeProject($project, $request);
        $this->authorizeItem($project, $item);

        $parent = $item->parent;
        $this->deleteStoredFiles($item);
        $item->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return $this->backToLocation($project, $parent);
    }

    public function destroy(Request $request, StudyProject $project): RedirectResponse|JsonResponse
    {
        $this->authorizeProject($project, $request);

        $project->load(['items' => fn ($query) => $query->where('type', StudyProjectItem::TYPE_FILE)]);

        foreach ($project->items as $item) {
            if ($item->file_path) {
                Storage::disk('local')->delete($item->file_path);
            }
        }

        $project->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('projects.index');
    }

    private function renderProject(Request $request, StudyProject $project, ?StudyProjectItem $folder = null): View
    {
        $projectTags = AppCache::projectTags($project->id);
        $folderKey = $folder?->id ?? 'root';

        $items = AppCache::remember(
            "items:{$folderKey}",
            $projectTags,
            AppCache::TTL_PROJECT_VIEW,
            fn () => $project->items()
                ->where('parent_id', $folder?->id)
                ->with(['quiz:id,name'])
                ->orderByRaw("case type when 'folder' then 0 when 'file' then 1 when 'video_link' then 2 else 3 end")
                ->orderBy('name')
                ->get()
        );

        return view('projects.show', [
            'project' => $project,
            'folder' => $folder,
            'breadcrumbs' => $this->breadcrumbs($project, $folder),
            'items' => $items,
            'quizzes' => $this->quizCatalog(),
        ]);
    }

    private function quizCatalog(): \Illuminate\Database\Eloquent\Collection
    {
        return AppCache::remember(
            'catalog',
            ['quizzes'],
            AppCache::TTL_CATALOG,
            fn () => Quiz::query()
                ->select(['id', 'name', 'created_at'])
                ->withCount('questions')
                ->orderByDesc('created_at')
                ->orderBy('name')
                ->limit(80)
                ->get()
        );
    }

    private function validatedParent(Request $request, StudyProject $project): ?StudyProjectItem
    {
        $request->validate([
            'parent_id' => ['nullable', 'integer'],
        ]);

        if (! $request->filled('parent_id')) {
            return null;
        }

        $parent = StudyProjectItem::findOrFail($request->integer('parent_id'));
        $this->authorizeItem($project, $parent);
        abort_unless($parent->isFolder(), 422);

        return $parent;
    }

    private function breadcrumbs(StudyProject $project, ?StudyProjectItem $folder): array
    {
        if ($folder === null) {
            return [];
        }

        $foldersById = AppCache::remember(
            'folders',
            AppCache::projectTags($project->id),
            AppCache::TTL_PROJECT_VIEW,
            fn () => $project->items()
                ->where('type', StudyProjectItem::TYPE_FOLDER)
                ->get(['id', 'parent_id', 'name'])
                ->keyBy('id')
        );

        $breadcrumbs = [];
        $currentId = $folder->id;

        while ($currentId && $foldersById->has($currentId)) {
            $item = $foldersById->get($currentId);
            array_unshift($breadcrumbs, $item);
            $currentId = $item->parent_id;
        }

        return $breadcrumbs;
    }

    private function backToLocation(StudyProject $project, ?StudyProjectItem $folder): RedirectResponse
    {
        if ($folder) {
            return redirect()->route('projects.folder', [$project, $folder]);
        }

        return redirect()->route('projects.show', $project);
    }

    private function authorizeProject(StudyProject $project, Request $request): void
    {
        abort_unless($project->user_id === $request->user()->id, 403);
    }

    private function authorizeItem(StudyProject $project, StudyProjectItem $item): void
    {
        abort_unless($item->study_project_id === $project->id, 404);
    }

    private function deleteStoredFiles(StudyProjectItem $item): void
    {
        if ($item->isFile() && $item->file_path) {
            Storage::disk('local')->delete($item->file_path);
        }

        $item->loadMissing('children');
        $item->children->each(fn (StudyProjectItem $child) => $this->deleteStoredFiles($child));
    }
}
