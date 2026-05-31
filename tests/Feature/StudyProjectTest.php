<?php

use App\Models\Quiz;
use App\Models\StudyProject;
use App\Models\StudyProjectItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('users can create a study project with folders files links and quiz shortcuts', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $quiz = Quiz::create([
        'name' => 'HPAS Polity Test',
        'slug' => 'hpas-polity-test',
        'exam' => 'has',
        'category' => 'previous_year',
    ]);

    $this->actingAs($user)
        ->post(route('projects.store'), [
            'name' => 'HPAS',
            'description' => 'My HPAS material',
        ])
        ->assertRedirect();

    $project = StudyProject::where('user_id', $user->id)->firstOrFail();

    $this->actingAs($user)
        ->post(route('projects.folders.store', $project), ['name' => 'Polity'])
        ->assertRedirect(route('projects.show', $project));

    $folder = StudyProjectItem::where('study_project_id', $project->id)
        ->where('type', StudyProjectItem::TYPE_FOLDER)
        ->firstOrFail();

    $this->actingAs($user)
        ->post(route('projects.folders.store', $project), [
            'parent_id' => $folder->id,
            'name' => 'PDF',
        ])
        ->assertRedirect(route('projects.folder', [$project, $folder]));

    $this->actingAs($user)
        ->post(route('projects.files.store', $project), [
            'parent_id' => $folder->id,
            'name' => 'Polity notes',
            'file' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect(route('projects.folder', [$project, $folder]));

    $this->actingAs($user)
        ->post(route('projects.video-links.store', $project), [
            'parent_id' => $folder->id,
            'name' => 'Lecture 1',
            'url' => 'https://example.com/polity-video',
        ])
        ->assertRedirect(route('projects.folder', [$project, $folder]));

    $this->actingAs($user)
        ->post(route('projects.quizzes.store', $project), [
            'parent_id' => $folder->id,
            'quiz_id' => $quiz->id,
        ])
        ->assertRedirect(route('projects.folder', [$project, $folder]));

    expect($project->items()->count())->toBe(5);
    expect($project->items()->where('type', StudyProjectItem::TYPE_FILE)->exists())->toBeTrue();
    expect($project->items()->where('type', StudyProjectItem::TYPE_VIDEO_LINK)->exists())->toBeTrue();
    expect($project->items()->where('type', StudyProjectItem::TYPE_QUIZ)->exists())->toBeTrue();
});

test('users cannot open another users project', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $project = StudyProject::create([
        'user_id' => $owner->id,
        'name' => 'Private HPAS',
    ]);

    $this->actingAs($other)
        ->get(route('projects.show', $project))
        ->assertForbidden();
});
