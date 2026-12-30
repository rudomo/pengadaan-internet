<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_home_renders(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn ($p) => $p->component('Home'));
    }
}
