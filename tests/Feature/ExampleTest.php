<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Contoh test bawaan Laravel. */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->withoutVite()->get('/');

        $response
            ->assertOk()
            ->assertSee('SMK Wikrama Bogor')
            ->assertSee('Ruang BK')
            ->assertSee('bercerita');
    }
}
