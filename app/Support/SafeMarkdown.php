<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Renders untrusted or CMS-authored Markdown safely by stripping raw HTML
 * tags and rejecting unsafe URI schemes (such as javascript: and data:).
 */
class SafeMarkdown
{
    public static function toHtml(?string $markdown): string
    {
        if ($markdown === null || $markdown === '') {
            return '';
        }

        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
