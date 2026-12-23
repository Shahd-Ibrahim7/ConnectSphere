<?php

namespace Tests\Unit;

use App\Support\Ui;
use PHPUnit\Framework\TestCase;

class UiTest extends TestCase
{
    public function test_like_term_escapes_wildcards_and_backslashes(): void
    {
        $this->assertSame('%50\\% off%', Ui::like('50% off'));
        $this->assertSame('%a\\_b%', Ui::like('a_b'));
        $this->assertSame('%a\\\\b%', Ui::like('a\\b'));
        $this->assertSame('%trim me%', Ui::like('  trim me  '));
    }
}
