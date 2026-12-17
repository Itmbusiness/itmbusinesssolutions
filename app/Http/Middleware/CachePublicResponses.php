<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enables safe server-level caching (LiteSpeed Enterprise LSCache & HTTP
 * shared caches) for strictly read-only anonymous public GET pages while
 * guaranteeing signed-in users, form pages with CSRF tokens, and UTM-tagged
 * landing requests always bypass cache.
 */
class CachePublicResponses
{
    /** @var list<string> */
    private const CACHEABLE_ROUTES = [
        'home',
        'services.index',
        'services.category',
        'services.show',
        'packages',
        'statutory-fees-guide',
        'articles.index',
        'articles.show',
        'tools.index',
        'tools.show',
        'sitemap',
        'page',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldPurge($request)) {
            $response->headers->set('X-LiteSpeed-Purge', '*');

            return $response;
        }

        if (! $this->isCacheableGuestRequest($request, $response)) {
            return $response;
        }

        $response->headers->remove('Set-Cookie');
        $response->headers->set('Cache-Control', 'public, max-age=60, s-maxage=300, stale-while-revalidate=60');
        $response->headers->set('X-LiteSpeed-Cache-Control', 'public, max-age=300');
        $response->headers->set('Vary', 'Accept-Encoding');

        return $response;
    }

    private function shouldPurge(Request $request): bool
    {
        return ! $request->isMethodSafe() && $request->is('admin/*');
    }

    private function isCacheableGuestRequest(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return false;
        }

        if ($request->query->count() > 0) {
            return false;
        }

        if ($request->user() !== null) {
            return false;
        }

        $sessionCookie = (string) config('session.cookie');
        if ($sessionCookie !== '' && $request->hasCookie($sessionCookie)) {
            return false;
        }

        foreach (array_keys($request->cookies->all()) as $cookieName) {
            if (str_starts_with((string) $cookieName, 'remember_web_')) {
                return false;
            }
        }

        $route = $request->route();
        if ($route === null) {
            return false;
        }

        $routeName = $route->getName();
        if (! is_string($routeName) || ! in_array($routeName, self::CACHEABLE_ROUTES, true)) {
            return false;
        }

        if ($routeName === 'page' && $route->parameter('slug') === 'contact') {
            return false;
        }

        if ($response->headers->hasCacheControlDirective('no-store')) {
            return false;
        }

        $content = $response->getContent();
        if (is_string($content) && str_contains($content, 'name="_token"')) {
            return false;
        }

        return true;
    }
}
