<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Throwable;

class RedisPingCommand extends Command
{
    protected $signature = 'redis:ping';

    protected $description = 'Test the Redis connection (Upstash / local)';

    public function handle(): int
    {
        try {
            $pong = Redis::connection()->ping();
            $message = is_string($pong) ? $pong : 'PONG';

            $this->components->info("Redis connected: {$message}");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->components->error('Redis connection failed: '.$exception->getMessage());
            $this->line('Check REDIS_URL or REDIS_HOST / REDIS_PASSWORD in .env and run: php artisan config:clear');

            return self::FAILURE;
        }
    }
}
