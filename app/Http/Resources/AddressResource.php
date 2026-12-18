<?php

namespace App\Http\Resources;

class AddressResource extends MainResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'city_id' => $this->city_id,
            'region_id' => $this->region_id,
            'address' => $this->address,
            'latitude' => $this->latitude === null ? null : (float) $this->latitude,
            'longitude' => $this->longitude === null ? null : (float) $this->longitude,

            'created_at' => $this->created_at?->timezone(config('app.timezone'))->toDateTimeString(),

            // relations
            'owner' => $this->whenLoaded('model', fn () => $this->model ? [
                'id' => $this->model_id,
                'type' => $this->ownerType(),
                'label' => $this->ownerLabel(),
            ] : null),
            'city' => $this->whenLoaded('city', fn () => [
                'id' => $this->city->id,
                'name' => $this->translated($this->city->name),
            ]),
            'region' => $this->whenLoaded('region', fn () => $this->region ? [
                'id' => $this->region->id,
                'name' => $this->translated($this->region->name),
            ] : null),
        ];
    }
}
