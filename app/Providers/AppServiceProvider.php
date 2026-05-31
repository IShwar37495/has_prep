<?php

namespace App\Providers;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\StudyProject;
use App\Models\StudyProjectItem;
use App\Observers\QuestionObserver;
use App\Observers\QuizObserver;
use App\Observers\StudyProjectItemObserver;
use App\Observers\StudyProjectObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Quiz::observe(QuizObserver::class);
        Question::observe(QuestionObserver::class);
        StudyProject::observe(StudyProjectObserver::class);
        StudyProjectItem::observe(StudyProjectItemObserver::class);
    }
}
