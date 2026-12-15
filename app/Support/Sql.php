<?php

namespace App\Support;

class Sql
{
    /**
     * Escape SQL LIKE wildcard characters so user search input is matched literally.
     */
    public static function likePattern(string $term): string
    {
        return '%'.addcslashes($term, '\\%_').'%';
    }
}
