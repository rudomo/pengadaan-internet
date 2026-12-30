<?php

namespace Tests\Feature;

use App\Filament\Pages\ManagePages;
use App\Filament\Resources\Packages\Pages\EditPackage;
use App\Filament\Resources\Packages\RelationManagers\OfficesRelationManager;
use App\Models\Admin;
use App\Models\Package;
use App\Models\Participant;
use App\Models\Setting;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Livewire\Features\SupportTesting\Testable;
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
        Log::shouldReceive('warning')->once()->withArgs(fn (string $message, array $context) => $context['realm_roles'] === ['lain']);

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

    public function test_admin_edits_overview_and_scope(): void
    {
        $this->seed();
        $this->actingAs($this->admin(), 'admin');

        Livewire::test(ManagePages::class)
            ->assertSchemaStateSet(['overview' => Setting::current()->overview, 'scope' => Setting::current()->scope])
            ->fillForm(['overview' => 'Gambaran baru', 'scope' => "Satu\nDua"])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Gambaran baru', Setting::current()->overview);
        $this->assertSame("Satu\nDua", Setting::current()->scope);
    }

    public function test_admin_edits_hero_title_and_menu(): void
    {
        $this->seed();
        $this->actingAs($this->admin(), 'admin');

        Livewire::test(ManagePages::class)
            ->assertSchemaStateSet(['show_packages' => true, 'show_login' => true])
            ->fillForm(['hero_title' => 'Judul baru', 'show_packages' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Judul baru', Setting::current()->hero_title);
        $this->assertFalse(Setting::current()->show_packages);
        $this->assertTrue(Setting::current()->show_login);
    }

    public function test_admin_edits_notice_and_contact(): void
    {
        $this->seed();
        $this->actingAs($this->admin(), 'admin');

        Livewire::test(ManagePages::class)
            ->assertSchemaStateSet(['notice' => Setting::DEFAULT_NOTICE])
            ->fillForm(['notice' => 'Catatan baru', 'contact_address' => 'Jalan Contoh 1', 'contact_phone' => '000', 'contact_email' => 'bukan-email', 'contact_website' => 'bukan url'])
            ->call('save')
            ->assertHasFormErrors(['contact_email' => 'email', 'contact_website' => 'url'])
            ->fillForm(['contact_email' => 'a@b.test', 'contact_website' => 'https://example.test'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Catatan baru', Setting::current()->notice);
        $this->assertSame('a@b.test', Setting::current()->contact_email);
        $this->assertSame('https://example.test', Setting::current()->contact_website);
    }

    public function test_admin_edits_package_specifications(): void
    {
        $this->seed();
        $this->actingAs($this->admin(), 'admin');
        $package = Package::where('slug', 'paket-1')->first();

        Livewire::test(EditPackage::class, ['record' => $package->getRouteKey()])
            ->fillForm(['specs' => [['label' => 'Bandwidth', 'value' => '1Gbps']]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([['label' => 'Bandwidth', 'value' => '1Gbps']], $package->fresh()->specs);
    }

    public function test_admin_imports_locations_from_csv(): void
    {
        $this->seed();
        $this->actingAs($this->admin(), 'admin');
        $package = Package::first();
        $package->offices()->create(['name' => 'Kantor A', 'latitude' => 0, 'longitude' => 0]);

        // As saved by Excel with Indonesian settings: byte order mark, semicolons, decimal commas.
        $this->importCsv($package, "\u{FEFF}Nama;Alamat;Lintang;Bujur\r\nKantor A;Jalan 1;-7,87;111,46\r\n\r\nKantor B;;-7,88;111,47\r\n")
            ->assertNotified('2 lokasi diimpor');

        $this->assertSame(
            [['Kantor A', 'Jalan 1', -7.87, 111.46], ['Kantor B', null, -7.88, 111.47]],
            $package->offices()->get()->map(fn ($o) => [$o->name, $o->address, $o->latitude, $o->longitude])->all(),
        );
    }

    public function test_csv_with_any_bad_row_imports_nothing(): void
    {
        $this->seed();
        $this->actingAs($this->admin(), 'admin');
        $package = Package::first();

        foreach ([
            "name,latitude,longitude\nBaik,-7.8,111.4\nRusak,200,111.4\n",
            "name,latitude,longitude\nSama,-7.8,111.4\nSama,-7.9,111.5\n",
            "name,latitude\nTanpa bujur,-7.8\n",
            "name,latitude,longitude\n",
        ] as $csv) {
            $this->importCsv($package, $csv)->assertNotified('Impor gagal');
        }

        $this->assertSame(0, $package->offices()->count());
    }

    public function test_admin_clears_locations_of_one_package_only(): void
    {
        $this->seed();
        $this->actingAs($this->admin(), 'admin');
        [$one, $two] = Package::orderBy('slug')->get();
        $one->offices()->create(['name' => 'A', 'latitude' => -7.8, 'longitude' => 111.4]);
        $two->offices()->create(['name' => 'B', 'latitude' => -7.9, 'longitude' => 111.5]);

        Livewire::test(OfficesRelationManager::class, ['ownerRecord' => $one, 'pageClass' => EditPackage::class])
            ->callAction(TestAction::make('clear')->table());

        $this->assertSame(0, $one->offices()->count());
        $this->assertSame(1, $two->offices()->count());
    }

    private function importCsv(Package $package, string $csv): Testable
    {
        return Livewire::test(OfficesRelationManager::class, ['ownerRecord' => $package, 'pageClass' => EditPackage::class])
            ->callAction(TestAction::make('importCsv')->table(), ['file' => UploadedFile::fake()->createWithContent('lokasi.csv', $csv)]);
    }
}
