<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

class AppCache
{
    public const TTL_CATALOG = 3600;

    public const TTL_EXAM_LIST = 3600;

    public const TTL_QUIZ_QUESTIONS = 86400;

    public const TTL_USER_PROJECTS = 600;

    public const TTL_PROJECT_VIEW = 600;

    public static function remember(string $key, array $tags, int $ttl, Closure $callback): mixed
    {
        return Cache::tags($tags)->remember($key, $ttl, $callback);
    }

    public static function forget(string $key, array $tags): void
    {
        Cache::tags($tags)->forget($key);
    }

    public static function flush(array $tags): void
    {
        Cache::tags($tags)->flush();
    }

    public static function quizTags(int $quizId): array
    {
        return ['quizzes', "quiz:{$quizId}"];
    }

    public static function examTags(string $exam): array
    {
        return ['exams', "exam:{$exam}"];
    }

    public static function userTags(int $userId): array
    {
        return ['users', "user:{$userId}"];
    }

    public static function projectTags(int $projectId): array
    {
        return ['projects', "project:{$projectId}"];
    }

    public static function flushQuiz(int $quizId): void
    {
        self::flush(self::quizTags($quizId));
        self::flush(['quizzes']);
        self::flush(['exams']);
    }

    public static function flushExam(string $exam): void
    {
        self::flush(self::examTags($exam));
    }

    public static function flushUser(int $userId): void
    {
        self::flush(self::userTags($userId));
    }

    public static function flushProject(int $projectId, ?int $userId = null): void
    {
        self::flush(self::projectTags($projectId));

        if ($userId !== null) {
            self::flushUser($userId);
        }
    }
}
