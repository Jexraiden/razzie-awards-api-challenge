<?php

namespace Tests\Integration;

use Tests\TestCase;

class CiGateFailureTest extends TestCase
{
    public function test_required_gate_rejects_a_failing_integration_test(): void
    {
        $this->assertSame('pass', 'deliberate failure');
    }
}
