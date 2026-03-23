<?php

namespace Tests\Unit;

use App\Support\Factions;
use PHPUnit\Framework\TestCase;

class FactionsTest extends TestCase
{
    public function test_normalize_accepts_canonical_slugs(): void
    {
        $this->assertSame('unit57', Factions::normalize('unit57'));
        $this->assertSame('blue_vipers', Factions::normalize('blue_vipers'));
        $this->assertSame('c3r', Factions::normalize('c3r'));
    }

    public function test_normalize_accepts_legacy_and_label_variants(): void
    {
        $this->assertSame('blue_vipers', Factions::normalize('blue-vipers'));
        $this->assertSame('blue_vipers', Factions::normalize('Blue Vipers'));
        $this->assertSame('blue_vipers', Factions::normalize('blue vipers'));
        $this->assertSame('unit57', Factions::normalize('Unit57'));
        $this->assertSame('c3r', Factions::normalize('C3R'));
    }

    public function test_label_returns_pretty_name(): void
    {
        $this->assertSame('Unit57', Factions::label('unit57'));
        $this->assertSame('Blue Vipers', Factions::label('blue-vipers'));
        $this->assertSame('C3R', Factions::label('c3r'));
        $this->assertNull(Factions::label('unknown'));
    }
}

