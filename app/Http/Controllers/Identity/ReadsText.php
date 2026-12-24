<?php

namespace App\Http\Controllers\Identity;

use Illuminate\Http\Request;

/** Shape check only: a field that is missing or not text reads as empty, and the domain reports it as blank. */
trait ReadsText
{
    private static function text(Request $request, string $field): string
    {
        $value = $request->json($field, $request->input($field));

        return is_string($value) ? $value : '';
    }

    private static function optionalText(Request $request, string $field): ?string
    {
        $value = $request->json($field, $request->input($field));

        return is_string($value) ? $value : null;
    }
}
