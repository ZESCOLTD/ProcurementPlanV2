<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * A short-lived ticket for an Excel download.
 *
 * A list page parks what it is showing (the filters, the sort, the page's scope) and sends the
 * browser to the download address with the ticket. Only the person who asked can use it, and only
 * for a few minutes, so the address cannot be shared or reused later.
 */
class ExportTicket
{
    private const MINUTES = 10;

    /** Park a download request for the signed-in user. Returns the token for the download address. */
    public static function issue(array $payload): string
    {
        $token = bin2hex(random_bytes(16));

        Cache::put(self::key($token), ['user' => (string)Auth::id()] + $payload, now()->addMinutes(self::MINUTES));

        return $token;
    }

    /** What issue() parked, if the token is still valid and belongs to the signed-in user. */
    public static function claim(string $token): ?array
    {
        $payload = Cache::get(self::key($token));

        if (!is_array($payload) || ($payload['user'] ?? null) !== (string)Auth::id()) {
            return null;
        }

        return $payload;
    }

    private static function key(string $token): string
    {
        return 'submission-export:' . Str::lower($token);
    }
}
