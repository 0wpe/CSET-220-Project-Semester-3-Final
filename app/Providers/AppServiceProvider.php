<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('server.boot_id', function () {
            /*
             * `php artisan serve` uses PHP's built-in web-server process.
             * Its PID changes when the command is stopped and started again.
             *
             * EthioDeploy uses PHP-FPM. Requests can be handled by different
             * FPM workers, so using getmypid() directly would incorrectly
             * invalidate sessions when traffic moves between workers. Instead,
             * use the FPM master process PID, shared by all of its workers.
             */
            if (PHP_SAPI === 'cli-server') {
                $serverPid = getmypid();
            } elseif (PHP_SAPI === 'fpm-fcgi') {
                $currentProcessStat = @file_get_contents('/proc/self/stat');
                $closingParenthesis = $currentProcessStat !== false
                    ? strrpos($currentProcessStat, ')')
                    : false;

                if ($closingParenthesis !== false) {
                    $currentProcessFields = preg_split(
                        '/\s+/',
                        trim(substr($currentProcessStat, $closingParenthesis + 1))
                    );

                    // Field 4 (index 1 after the process name) is the parent PID.
                    $serverPid = (int) ($currentProcessFields[1] ?? 0);
                } else {
                    $serverPid = function_exists('posix_getppid')
                        ? posix_getppid()
                        : getmypid();
                }
            } else {
                $serverPid = getmypid();
            }

            $serverPid = (int) $serverPid;
            $processStartTime = null;
            $processStatPath = "/proc/{$serverPid}/stat";

            if (is_readable($processStatPath)) {
                $processStat = @file_get_contents($processStatPath);

                if ($processStat !== false) {
                    // The process name can contain spaces, so split after its final ')'.
                    $closingParenthesis = strrpos($processStat, ')');

                    if ($closingParenthesis !== false) {
                        $processFields = preg_split(
                            '/\s+/',
                            trim(substr($processStat, $closingParenthesis + 1))
                        );

                        // Field 22 in /proc/[pid]/stat is the process start time.
                        $processStartTime = $processFields[19] ?? null;
                    }
                }
            }

            // Including start time protects against operating-system PID reuse.
            return $serverPid . ':' . ($processStartTime ?? 'unknown');
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
