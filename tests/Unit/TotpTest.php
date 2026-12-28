<?php

namespace Tests\Unit;

use App\Services\Auth\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    // RFC 6238 appendix B, SHA-1 secret "12345678901234567890".
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function test_matches_the_rfc_vectors(): void
    {
        $totp = new Totp;
        foreach ([59 => '287082', 1111111109 => '081804', 1234567890 => '005924', 2000000000 => '279037'] as $time => $code) {
            $this->assertNotNull($totp->verify(self::SECRET, $code, $time, 0), "time $time");
        }
    }

    public function test_rejects_an_old_code(): void
    {
        $this->assertNull((new Totp)->verify(self::SECRET, '287082', 59 + 120));
    }
}
