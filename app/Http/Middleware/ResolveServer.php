<?php

namespace App\Http\Middleware;

use App\Support\Xlr;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Takes the {server} route parameter, makes it the current server and removes it from the
 * parameters, so controller actions only receive their own ones.
 */
class ResolveServer
{
    public function __construct(private Xlr $xlr)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $id = (int) $route->parameter('server');
        $server = $this->xlr->servers()->first(fn ($s) => (int) $s->id === $id && $s->active);
        abort_if($server === null, 404);

        $this->xlr->setServer($server);
        $route->forgetParameter('server');
        URL::defaults(['server' => $server->id]);
        View::share(['server' => $server, 'xlr' => $this->xlr]);

        return $next($request);
    }
}
