# Automatic logout after an application-server restart

The web application now records an application-server boot ID in the authenticated user's Laravel session when they log in.

On each web request, `CheckServerBootId` compares the saved ID with the current application-server ID. If they differ, Laravel logs the user out, invalidates the old session, regenerates the CSRF token, and redirects to `/login` with an explanation.

## Local development

When using `php artisan serve`, the ID is based on the PHP built-in web-server process ID and process start time. Stopping and starting the command creates a new ID. The first request after the restart will require the user to log in again.

## EthioDeploy

The production implementation accounts for PHP-FPM using multiple workers. It identifies the PHP-FPM master process rather than an individual worker, so a request being handled by a different worker does not incorrectly log the user out. The process start time is included to protect against PID reuse.

The check runs on the next web request after a server restart. It does not depend on `php artisan serve`, a shutdown hook, a database migration, or a new database table.

## Scope

This applies to browser sessions handled by the Laravel `web` middleware group. Sanctum/API token authentication is separate and is not invalidated by this browser-session check.
