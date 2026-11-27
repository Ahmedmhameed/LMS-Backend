<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_redirects_to_the_frontend(): void
    {
        config(['app.frontend_url' => 'https://lms.example.test']);

        $this->get('/')->assertRedirect('https://lms.example.test');
    }
}
