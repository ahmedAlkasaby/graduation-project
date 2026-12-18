<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\TokenAbilityEnum;
use App\Models\Address;
use App\Models\CharityCase;
use App\Models\City;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\LaratrustSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AddressTest extends TestCase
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
    private function actingAsAdmin(array $permissions = []): User
    {
        $admin = User::factory()->admin()->create();
        $admin->givePermissions($permissions);

        Sanctum::actingAs($admin, [TokenAbilityEnum::AccessToken->value]);

        return $admin;
    }

    #[Test]
    public function guest_is_rejected(): void
    {
        $this->getJson(route('api.v1.admin.addresses.index'))->assertUnauthorized();
    }

    #[Test]
    public function admin_without_the_permission_is_rejected(): void
    {
        $this->actingAsAdmin(['regions.index']);

        $this->getJson(route('api.v1.admin.addresses.index'))->assertForbidden();
        $this->getJson(route('api.v1.admin.addresses.filter-options'))->assertForbidden();
    }

    #[Test]
    public function admin_lists_every_address_with_its_owner_city_and_region(): void
    {
        $region = Region::factory()->create();
        $charityCase = CharityCase::factory()->withAddress([
            'city_id' => $region->city_id,
            'region_id' => $region->id,
            'address' => '12 Nile Street',
            'latitude' => 30.0444,
            'longitude' => 31.2357,
        ])->create();
        CharityCase::factory()->withAddress()->create();
        $this->actingAsAdmin(['addresses.index']);

        $this->getJson(route('api.v1.admin.addresses.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data.data');

        $this->getJson(route('api.v1.admin.addresses.index', ['region_id' => $region->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.address', '12 Nile Street')
            ->assertJsonPath('data.data.0.latitude', 30.0444)
            ->assertJsonPath('data.data.0.city.id', $region->city_id)
            ->assertJsonPath('data.data.0.region.id', $region->id)
            ->assertJsonPath('data.data.0.owner.id', $charityCase->id)
            ->assertJsonPath('data.data.0.owner.type', 'charity_case')
            ->assertJsonPath('data.data.0.owner.label', $charityCase->selectLabel());
    }

    #[Test]
    public function a_soft_deleted_owner_is_still_shown_and_a_missing_one_is_null(): void
    {
        $trashed = CharityCase::factory()->withAddress()->create();
        $trashed->delete();
        $missing = Address::factory()->create(['model_id' => 999999]);
        $this->actingAsAdmin(['addresses.index']);

        $owners = collect($this->getJson(route('api.v1.admin.addresses.index'))->assertOk()->json('data.data'))->keyBy('id');

        $this->assertSame($trashed->id, $owners[$trashed->address->id]['owner']['id']);
        $this->assertNull($owners[$missing->id]['owner']);
    }

    #[Test]
    public function admin_filters_addresses_by_city_region_and_text(): void
    {
        $region = Region::factory()->create();
        Address::factory()->create(['city_id' => $region->city_id, 'region_id' => $region->id, 'address' => '12 Nile Street']);
        Address::factory()->create(['city_id' => $region->city_id, 'address' => '5 Garden Road']);
        Address::factory()->create(['address' => '12 Nile Street']);
        $this->actingAsAdmin(['addresses.index']);

        $this->getJson(route('api.v1.admin.addresses.index', ['city_id' => $region->city_id]))
            ->assertOk()
            ->assertJsonCount(2, 'data.data');

        $this->getJson(route('api.v1.admin.addresses.index', ['city_id' => $region->city_id, 'search' => 'Nile']))
            ->assertOk()
            ->assertJsonCount(1, 'data.data');

        $this->getJson(route('api.v1.admin.addresses.index', ['region_id' => $region->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data.data');
    }

    #[Test]
    public function the_list_is_paginated_and_validates_its_filters(): void
    {
        Address::factory()->count(3)->create();
        $this->actingAsAdmin(['addresses.index']);

        $this->getJson(route('api.v1.admin.addresses.index', ['limit' => 2]))
            ->assertOk()
            ->assertJsonCount(2, 'data.data');

        $this->getJson(route('api.v1.admin.addresses.index', ['limit' => 1000]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('limit');
    }

    #[Test]
    public function filter_options_list_the_active_cities_and_regions_with_their_city(): void
    {
        $region = Region::factory()->create();
        Region::factory()->inactive()->create(['city_id' => $region->city_id]);
        City::factory()->inactive()->create();
        $this->actingAsAdmin(['addresses.index']);

        $this->getJson(route('api.v1.admin.addresses.filter-options'))
            ->assertOk()
            ->assertJsonCount(1, 'data.cities')
            ->assertJsonPath('data.cities.0.value', $region->city_id)
            ->assertJsonCount(1, 'data.regions')
            ->assertJsonPath('data.regions.0.value', $region->id)
            ->assertJsonPath('data.regions.0.city_id', $region->city_id);
    }
}
