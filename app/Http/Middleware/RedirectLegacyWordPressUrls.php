<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permanently redirect legacy WordPress query-string URLs (e.g. `/?page_id=501`)
 * to their canonical Laravel equivalents so backlink equity and local NAP signals
 * are consolidated rather than split across duplicate URLs.
 */
class RedirectLegacyWordPressUrls
{
    /**
     * Explicit legacy page_id => destination path overrides.
     *
     * @var array<int, string>
     */
    private const LEGACY_PAGE_MAP = [
        501 => '/contact',
    ];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD'], true)
            && $request->path() === '/'
            && $request->query->has('page_id')
        ) {
            $pageId = $request->query('page_id');
            $destination = is_string($pageId) && ctype_digit($pageId) && isset(self::LEGACY_PAGE_MAP[(int) $pageId])
                ? self::LEGACY_PAGE_MAP[(int) $pageId]
                : '/contact';

            return redirect()->to($destination, 301);
        }

        return $next($request);
    }
}
