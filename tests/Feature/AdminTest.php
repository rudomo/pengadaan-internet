<?php

namespace Tests\Feature;

use App\Filament\Resources\Packages\Pages\EditPackage;
use App\Filament\Resources\Packages\RelationManagers\OfficesRelationManager;
use App\Models\Admin;
use App\Models\Package;
use App\Models\Participant;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.keycloak.admin_role' => 'procurement-admin', 'services.keycloak.role_client' => null]);
    }

    private function fakeKeycloak(array $claims): void
    {
        $user = (new SocialUser)->map(['id' => 'kc-1', 'name' => 'Admin', 'email' => 'a@contoh.go.id', 'nickname' => 'admin']);
        $user->token = 'header.'.rtrim(strtr(base64_encode(json_encode($claims)), '+/', '-_'), '=').'.signature';
        Socialite::shouldReceive('driver->user')->andReturn($user);
    }

    private function admin(): Admin
    {
        return Admin::create(['keycloak_id' => 'kc-9', 'name' => 'Admin']);
    }

    public function test_guest_is_sent_to_sso(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.sso'));
    }

    public function test_realm_role_signs_in(): void
    {
        $this->fakeKeycloak(['realm_access' => ['roles' => ['procurement-admin']]]);

        $this->get('/admin/sso/callback')->assertRedirect('/admin');
        $this->assertAuthenticated('admin');
        $this->get('/admin')->assertOk();
    }

    public function test_client_role_signs_in(): void
    {
        config(['services.keycloak.role_client' => 'situs']);
        $this->fakeKeycloak(['resource_access' => ['situs' => ['roles' => ['procurement-admin']]]]);

        $this->get('/admin/sso/callback')->assertRedirect('/admin');
        $this->assertAuthenticated('admin');
    }

    public function test_missing_role_gets_403(): void
    {
        $this->fakeKeycloak(['realm_access' => ['roles' => ['lain']]]);

        $this->get('/admin/sso/callback')->assertForbidden();
        $this->assertGuest('admin');
        $this->assertSame(0, Admin::count());
    }

    public function test_participant_cannot_open_admin(): void
    {
        $this->actingAs(Participant::create(['email' => 'v@contoh.co.id']), 'participant');

        $this->get('/admin')->assertRedirect(route('admin.sso'));
    }

    public function test_content_screens_open(): void
    {
        $this->seed();
        $this->actingAs($this->admin(), 'admin');

        foreach (['/admin/packages', '/admin/packages/'.Package::first()->id.'/edit', '/admin/timeline-items', '/admin/timeline-items/create', '/admin/manage-settings'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_office_latitude_out_of_range_is_rejected(): void
    {
        $this->seed();
        $this->actingAs($this->admin(), 'admin');

        Livewire::test(OfficesRelationManager::class, ['ownerRecord' => Package::first(), 'pageClass' => EditPackage::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['name' => 'Kantor', 'latitude' => 91, 'longitude' => 111.4])
            ->assertHasFormErrors(['latitude']);
    }
}
