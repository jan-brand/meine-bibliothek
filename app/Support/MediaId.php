<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class MediaId
{
    public const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    // GF(32), polynomial x^5+x^2+1. Horner evaluation at x=2.
    private static function step(int $state, int $digit): int
    {
        return (($state << 1) ^ (($state & 16) ? 37 : 0)) ^ $digit;
    }

    public static function fromPayload(string $payload): string
    {
        if (strlen($payload) !== 5 || strspn($payload, self::ALPHABET) !== 5) {
            throw new \InvalidArgumentException('Invalid media ID payload.');
        }
        $state = 0;
        foreach (str_split($payload) as $char) {
            $state = self::step($state, strpos(self::ALPHABET, $char));
        }
        return $payload.self::ALPHABET[self::step($state, 0)];
    }

    public static function normalize(string $value): ?string
    {
        $value = strtoupper(trim($value));
        if (! preg_match('/^[0-9A-HJKMNP-TV-Z]{3}-?[0-9A-HJKMNP-TV-Z]{3}$/D', $value)) {
            return null;
        }
        $value = str_replace('-', '', $value);
        return self::fromPayload(substr($value, 0, 5)) === $value ? $value : null;
    }

    public static function reserve(): string
    {
        for ($attempt=0; $attempt<100; $attempt++) {
            $payload = '';
            for ($i=0; $i<5; $i++) {
                $payload .= self::ALPHABET[random_int(0,31)];
            }
            $code = self::fromPayload($payload);
            if (DB::table('media_id_registry')->insertOrIgnore(['code'=>$code]) === 1) {
                return $code;
            }
        }
        throw new RuntimeException('Unable to allocate a unique media ID.');
    }

    public static function format(string $code): string
    {
        return substr($code,0,3).'-'.substr($code,3);
    }
}
