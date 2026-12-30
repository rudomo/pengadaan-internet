<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class DeployTest extends TestCase
{
    public function test_scheduler_works_the_mail_queue(): void
    {
        $commands = collect(app(Schedule::class)->events())->pluck('command')->implode("\n");

        $this->assertStringContainsString('queue:work --stop-when-empty', $commands);
    }

    public function test_upload_larger_than_php_allows_gets_a_clear_message(): void
    {
        config(['app.debug' => false]);

        $this->call('POST', '/market-sounding', server: ['CONTENT_LENGTH' => (string) PHP_INT_MAX])
            ->assertStatus(413)
            ->assertSee('Berkas terlalu besar (maksimal 10 MB)')
            ->assertSee('Kembali dan pilih berkas');
    }
}
