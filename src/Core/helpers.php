<?php

declare(strict_types=1);

/** HTML-escape helper used by all templates. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Format a decimal price; keeps up to 3 decimals (e.g. 6.885) but at least 2. */
function money(float|string $value): string
{
    $formatted = number_format((float) $value, 3, '.', '');
    if (str_ends_with($formatted, '0')) {
        $formatted = substr($formatted, 0, -1);
    }
    return '$' . $formatted;
}

function slugify(string $text): string
{
    $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $slug !== '' ? $slug : 'item';
}
