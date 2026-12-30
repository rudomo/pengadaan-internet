<?php

namespace Tests\Feature;

use App\Filament\Resources\Submissions\Pages\ListSubmissions;
use App\Filament\Resources\Submissions\SubmissionResource;
use App\Models\Admin;
use App\Models\Participant;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_is_read_only_and_marks_the_newest(): void
    {
        $this->seed();
        $this->actingAs(Admin::create(['keycloak_id' => 'k', 'name' => 'A']), 'admin');
        $participant = Participant::create(['email' => 'v@contoh.co.id']);
        $make = fn (int $package) => Submission::create([
            'participant_id' => $participant->id, 'package_id' => $package, 'company_name' => 'PT A',
            'contact_name' => 'B', 'phone' => '081', 'file_path' => 'submissions/x.pdf', 'file_name' => 'x.pdf',
        ]);
        [$old, $new, $other] = [$make(1), $make(1), $make(2)];

        $this->get('/admin/submissions')->assertOk()->assertSee('v@contoh.co.id')->assertSee('PT A');

        Livewire::test(ListSubmissions::class)
            ->assertCanSeeTableRecords([$old, $new, $other])
            ->assertTableColumnStateSet('latest', null, $old)
            ->assertTableColumnStateSet('latest', 'Terbaru', $new)
            ->assertTableColumnStateSet('latest', 'Terbaru', $other)
            ->assertTableActionExists('download', record: $new)
            ->assertTableActionDoesNotExist('edit', record: $new)
            ->assertTableActionDoesNotExist('delete', record: $new)
            ->assertActionDoesNotExist('create')
            ->filterTable('package_id', 2)
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$old, $new]);

        $this->assertFalse(SubmissionResource::canCreate());
        $this->assertSame(['index'], array_keys(SubmissionResource::getPages()));
    }
}
