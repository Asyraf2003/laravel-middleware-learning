<?php

declare(strict_types=1);

namespace App\Adapters\In\Http;

use App\Application\Access;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class RequirePermission
{
    public function __construct(private Access $access) {}

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $actor = $request->user() ?? abort(401);
        $this->access->authorize($actor->getAuthIdentifier(), ...$permissions);

        return $next($request);
    }
}
