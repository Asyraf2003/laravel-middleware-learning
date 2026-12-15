<?php

use App\Adapters\In\Http\RequirePermission;
use App\Core\AccessDenied;
use App\Core\Conflict;
use App\Core\InvalidPolicy;
use App\Core\MissingRecord;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['permission' => RequirePermission::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->dontReport([AccessDenied::class, Conflict::class, InvalidPolicy::class, MissingRecord::class]);
        $exceptions->render(function (AccessDenied|Conflict|InvalidPolicy|MissingRecord $error, Request $request) {
            $status = match ($error::class) {
                AccessDenied::class => 403,
                Conflict::class => 409,
                InvalidPolicy::class => 422,
                MissingRecord::class => 404,
            };
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $error->getMessage()], $status);
            }
            if (in_array($status, [409, 422], true)) {
                return back()->withErrors(['access' => $error->getMessage()]);
            }
            abort($status, $error->getMessage());
        });
    })->create();
