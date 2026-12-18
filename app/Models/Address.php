<?php

namespace App\Models;

use App\Builders\AddressBuilder;
use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/**
 * Where a model is: the city is required, the region, the free text address
 * and the map point are optional. Any model can own one through AddressTrait.
 */
class Address extends SiteModel
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    protected $table = 'addresses';

    protected $fillable = ['city_id', 'region_id', 'address', 'latitude', 'longitude'];

    protected $searchable = ['address'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /** The model this address belongs to. A soft deleted owner is still returned. */
    public function model(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** The address on one line: city, region, then the free text (load `city` and `region` first). */
    public function label(): string
    {
        return collect([$this->city?->nameLang(), $this->region?->nameLang(), $this->address])->filter()->implode(' - ');
    }

    /** What kind of model owns the address, as a snake case name such as "charity_case" (load `model` first). */
    public function ownerType(): ?string
    {
        return $this->model === null ? null : Str::snake(class_basename($this->model));
    }

    /** The owner's kind, translated for the panel (load `model` first). */
    public function ownerTypeLabel(): ?string
    {
        return match (true) {
            $this->model === null => null,
            $this->model instanceof CharityCase => __('Beneficiary Profile'),
            default => class_basename($this->model),
        };
    }

    /** How the owner is named in a list: a beneficiary by name and national ID (load `model` first). */
    public function ownerLabel(): ?string
    {
        return match (true) {
            $this->model instanceof CharityCase => $this->model->selectLabel(),
            default => null,
        };
    }

    public function newEloquentBuilder($query): AddressBuilder
    {
        return new AddressBuilder($query);
    }
}
