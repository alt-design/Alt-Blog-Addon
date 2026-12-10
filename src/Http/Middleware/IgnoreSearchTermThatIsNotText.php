<?php

namespace AltDesign\AltBlog\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Drops a search term sent as anything but text, such as `?q[]=a`, so templates and the search tag treat it as no search.
 */
class IgnoreSearchTermThatIsNotText
{
    public function handle(Request $request, Closure $next): Response
    {
        if (is_array($request->query('q'))) {
            $request->query->remove('q');
        }

        return $next($request);
    }
}
