<?php

namespace Tests\Feature\Admin;

use App\Models\Address;
use App\Models\CharityCase;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\LaratrustSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminAddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LaratrustSeeder::class);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function signInAdmin(array $permissions): User
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissions($permissions);
        $this->actingAs($admin, 'web');

        return $admin;
    }

    #[Test]
    public function the_list_shows_each_address_with_its_owner_and_place(): void
    {
        $region = Region::factory()->create(['name' => ['en' => 'Nasr City', 'ar' => 'مدينة نصر']]);
        $charityCase = CharityCase::factory()->withAddress([
            'city_id' => $region->city_id,
            'region_id' => $region->id,
            'address' => '12 Nile Street',
            'latitude' => 30.0444,
            'longitude' => 31.2357,
        ])->create(['full_name' => 'Mona Ahmed']);
        $this->signInAdmin(['addresses.index']);

        $this->get(route('admin.addresses.index'))
            ->assertOk()
            ->assertSee($charityCase->selectLabel())
            ->assertSee('Nasr City')
            ->assertSee('12 Nile Street')
            ->assertSee('google.com/maps?q=30.0444000,31.2357000', false);
    }

    #[Test]
    public function the_list_filters_by_city_region_and_text(): void
    {
        $region = Region::factory()->create();
        Address::factory()->create(['city_id' => $region->city_id, 'region_id' => $region->id, 'address' => '12 Nile Street']);
        Address::factory()->create(['city_id' => $region->city_id, 'address' => '5 Garden Road']);
        Address::factory()->create(['address' => '9 Other City Lane']);
        $this->signInAdmin(['addresses.index']);

        $this->get(route('admin.addresses.index', ['city_id' => $region->city_id]))
            ->assertOk()
            ->assertSee('12 Nile Street')
            ->assertSee('5 Garden Road')
            ->assertDontSee('9 Other City Lane');

        $this->get(route('admin.addresses.index', ['region_id' => $region->id]))
            ->assertOk()
            ->assertSee('12 Nile Street')
            ->assertDontSee('5 Garden Road');

        $this->get(route('admin.addresses.index', ['search' => 'Garden']))
            ->assertOk()
            ->assertSee('5 Garden Road')
            ->assertDontSee('12 Nile Street');
    }

    #[Test]
    public function an_address_whose_owner_is_gone_is_marked_deleted(): void
    {
        Address::factory()->create(['model_id' => 999999, 'address' => '1 Lost Street']);
        $this->signInAdmin(['addresses.index']);

        $this->get(route('admin.addresses.index'))->assertOk()->assertSee('1 Lost Street')->assertSee('Deleted');
    }

    #[Test]
    public function the_sidebar_links_to_addresses_only_with_the_permission(): void
    {
        $this->signInAdmin(['addresses.index']);
        $this->get(route('admin.addresses.index'))->assertSee(route('admin.addresses.index'), false);

        $this->signInAdmin(['cities.index']);
        $this->get(route('admin.cities.index'))->assertDontSee(route('admin.addresses.index'), false);
    }

    #[Test]
    public function an_admin_without_the_permission_is_sent_to_the_unauthorized_page(): void
    {
        $this->signInAdmin(['regions.index']);

        $this->get(route('admin.addresses.index'))->assertRedirect(route('admin.unauthorized'));
    }
}
