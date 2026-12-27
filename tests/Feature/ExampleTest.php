<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_halaman_utama_mengalihkan_ke_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
