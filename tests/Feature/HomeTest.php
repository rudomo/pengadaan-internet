<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn ($p) => $p->component('Home'));
    }
}
