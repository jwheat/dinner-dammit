<?php

namespace Tests\Unit;

use App\Support\Timezone;
use Tests\TestCase;

class TimezoneTest extends TestCase
{
    public function test_valid_iana_timezones_are_accepted(): void
    {
        $this->assertTrue(Timezone::isValid('America/New_York'));
        $this->assertTrue(Timezone::isValid('Europe/London'));
        $this->assertTrue(Timezone::isValid('UTC'));
        $this->assertSame('Europe/Paris', Timezone::resolve('Europe/Paris'));
    }

    public function test_invalid_or_missing_timezones_are_rejected(): void
    {
        $this->assertFalse(Timezone::isValid(null));
        $this->assertFalse(Timezone::isValid(''));
        $this->assertFalse(Timezone::isValid('Mars/Olympus_Mons'));
        $this->assertFalse(Timezone::isValid('../../etc/passwd'));
    }

    public function test_resolution_falls_back_to_the_configured_timezone(): void
    {
        config(['household.fallback_timezone' => 'America/Chicago']);

        $this->assertSame('America/Chicago', Timezone::resolve(null));
        $this->assertSame('America/Chicago', Timezone::resolve('Not/AZone'));
        $this->assertSame('America/Chicago', Timezone::fallback());
    }

    public function test_fallback_defaults_to_utc_when_not_configured(): void
    {
        config(['household.fallback_timezone' => null]);

        $this->assertSame('UTC', Timezone::fallback());
    }

    public function test_an_invalid_configured_fallback_still_resolves_to_utc(): void
    {
        config(['household.fallback_timezone' => 'Not/AZone']);

        $this->assertSame('UTC', Timezone::fallback());
        $this->assertSame('UTC', Timezone::resolve(null));
    }
}
