<?php

namespace Tests\Unit;

use App\Support\MediaId;
use PHPUnit\Framework\TestCase;

class MediaIdTest extends TestCase
{
    public function test_checksum_detects_every_single_character_error_and_adjacent_transposition(): void
    {
        foreach (['00000','K7M4T','ZZZZZ','01234','ABCDEFG'[0].'1234'] as $payload) {
            $code=MediaId::fromPayload($payload);
            $this->assertSame($code,MediaId::normalize(strtolower(MediaId::format($code))));
            for ($i=0;$i<6;$i++) {
                foreach (str_split(MediaId::ALPHABET) as $digit) {
                    if ($digit===$code[$i]) continue;
                    $changed=$code; $changed[$i]=$digit;
                    $this->assertNull(MediaId::normalize($changed));
                }
                if ($i<5 && $code[$i]!==$code[$i+1]) {
                    $changed=$code; $changed[$i]=$code[$i+1]; $changed[$i+1]=$code[$i];
                    $this->assertNull(MediaId::normalize($changed));
                }
            }
        }
        foreach (['','IIIIII','OOOOOO','LLLLLL','UUUUUU','000-000-','000 000'] as $invalid) {
            $this->assertNull(MediaId::normalize($invalid));
        }
    }
}
