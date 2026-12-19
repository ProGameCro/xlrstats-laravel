<?php

namespace App\Http\Middleware;

use App\Support\Xlr;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the {server} route parameter the current server and removes it from the parameters,
 * so controller actions only receive their own ones. Pages without {server} (login, account,
 * dashboard) use the server visited last, or the first active one.
 */
class ResolveServer
{
    public function __construct(private Xlr $xlr)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $dashboard = str_starts_with((string) $route->getName(), 'dashboard.');
        // the dashboard also works with inactive servers and switches them with ?server=
        $active = $dashboard ? $this->xlr->servers() : $this->xlr->servers()->filter(fn ($s) => $s->active);

        if ($route->hasParameter('server')) {
            $id = (int) $route->parameter('server');
            $server = $active->first(fn ($s) => (int) $s->id === $id);
            abort_if($server === null, 404);
            $route->forgetParameter('server');
            if ($request->hasSession() && $request->session()->get('server_id') !== $server->id) {
                $request->session()->put('server_id', $server->id);
            }
        } else {
            $id = $request->hasSession() ? (int) $request->session()->get('server_id') : 0;
            if ($dashboard && ($wanted = (int) $request->query('server')) > 0 && $active->contains(fn ($s) => (int) $s->id === $wanted)) {
                $id = $wanted;
                $request->session()->put('server_id', $id);
            }
            $server = $active->first(fn ($s) => (int) $s->id === $id) ?? $active->first();
            abort_if($server === null, 503, 'No servers are configured.');
        }

        $this->xlr->setServer($server);
        URL::defaults(['server' => $server->id]);
        View::share(['server' => $server, 'xlr' => $this->xlr]);

        return $next($request);
    }
}
