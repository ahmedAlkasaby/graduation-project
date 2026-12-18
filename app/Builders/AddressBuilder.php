<?php

namespace App\Builders;

use Illuminate\Database\Eloquent\Builder;

class AddressBuilder extends BaseBuilder
{
    /**
     * `search` looks in the free text address.
     *
     * @param  array{search?: string, city_id?: int|string, region_id?: int|string}  $filters
     */
    public function filter(array $filters): static
    {
        return $this->search($filters['search'] ?? null)
            ->when($filters['city_id'] ?? null, fn (Builder $query, $cityId) => $query->where('city_id', $cityId))
            ->when($filters['region_id'] ?? null, fn (Builder $query, $regionId) => $query->where('region_id', $regionId))
            ->latest('id');
    }
}
