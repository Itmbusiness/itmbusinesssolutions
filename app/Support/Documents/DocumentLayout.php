<?php

namespace App\Support\Documents;

use Illuminate\Http\Request;

final class DocumentLayout
{
    public const CLASSIC = 'classic';

    public const EXECUTIVE = 'executive';

    public const EDITORIAL = 'editorial';

    /** @return array<string, array{label: string, description: string}> */
    public static function options(): array
    {
        return [
            self::CLASSIC => ['label' => 'Classic', 'description' => 'Balanced navy and teal with a clear A4 reading order.'],
            self::EXECUTIVE => ['label' => 'Executive', 'description' => 'A strong navy banner and prominent total.'],
            self::EDITORIAL => ['label' => 'Editorial', 'description' => 'Minimal black and white with quiet grey rows.'],
        ];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::options());
    }

    public static function forPrint(Request $request, ?string $saved): string
    {
        $requested = $request->query('layout');
        if (is_string($requested) && in_array($requested, self::keys(), true)) {
            return $requested;
        }

        return in_array($saved, self::keys(), true) ? $saved : self::CLASSIC;
    }
}
