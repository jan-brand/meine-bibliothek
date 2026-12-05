<?php

namespace Tests\Unit;

use App\Support\Isbn;
use PHPUnit\Framework\TestCase;

class IsbnTest extends TestCase
{
    public function test_accepts_valid_isbn13(): void
    {
        $this->assertSame('9783161484100', Isbn::toIsbn13('978-3-16-148410-0'));
    }

    public function test_converts_valid_isbn10(): void
    {
        $this->assertSame('9783161484100', Isbn::toIsbn13('3-16-148410-X'));
    }

    public function test_rejects_non_book_ean(): void
    {
        $this->assertNull(Isbn::toIsbn13('4006381333931'));
    }

    public function test_rejects_bad_check_digits(): void
    {
        $this->assertNull(Isbn::toIsbn13('9783161484101'));
    }
}
