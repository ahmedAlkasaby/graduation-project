<?php

namespace App\Services\Address;

use App\Models\City;
use App\Models\Region;
use Illuminate\Support\Collection;

/**
 * What every address form and address filter offers: the active cities, and
 * the active regions of each city, so a region select can follow the city.
 */
class AddressService
{
    /**
     * @return array{
     *     cities: array<int, string>,
     *     regionsByCity: array<int, list<array{id: int, name: string|null}>>
     * }
     */
    public function locationOptions(): array
    {
        return [
            'cities' => $this->cityOptions(),
            'regionsByCity' => $this->regionsByCity(),
        ];
    }

    /**
     * The flat lists the API answers with, from locationOptions() (extra keys
     * are ignored): cities as `{value, label}`, regions as `{value, label, city_id}`.
     *
     * @param  array{cities: array<int, string>, regionsByCity: array<int, list<array{id: int, name: string|null}>>}  $options
     * @return array{
     *     cities: list<array{value: int, label: string}>,
     *     regions: list<array{value: int, label: string|null, city_id: int}>
     * }
     */
    public function asOptionLists(array $options): array
    {
        return [
            'cities' => array_map(
                fn (int $id, string $name): array => ['value' => $id, 'label' => $name],
                array_keys($options['cities']),
                $options['cities'],
            ),
            'regions' => collect($options['regionsByCity'])
                ->flatMap(fn (array $cityRegions, int $cityId): array => array_map(
                    fn (array $region): array => ['value' => $region['id'], 'label' => $region['name'], 'city_id' => $cityId],
                    $cityRegions,
                ))
                ->values()
                ->all(),
        ];
    }

    /**
     * The active cities as `id => name`, in display order.
     *
     * @return array<int, string>
     */
    private function cityOptions(): array
    {
        return City::listForSelect(queryBuilder: City::query()->defaultOrder());
    }

    /**
     * The active regions of each city, in display order.
     *
     * @return array<int, list<array{id: int, name: string|null}>>
     */
    private function regionsByCity(): array
    {
        return Region::query()
            ->active()
            ->defaultOrder()
            ->get(['id', 'name', 'city_id'])
            ->groupBy('city_id')
            ->map(fn (Collection $regions): array => $regions
                ->map(fn (Region $region): array => ['id' => $region->id, 'name' => $region->nameLang()])
                ->all())
            ->all();
    }
}
