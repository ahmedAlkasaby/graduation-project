<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\AddressFilterRequest;
use App\Models\Address;
use App\Services\Address\AddressService;
use Illuminate\Contracts\View\View;

/**
 * Every saved address, whoever owns it, in the Blade admin panel, the twin of
 * Api\V1\Admin\AddressController. Read only: an address is created and edited
 * through its owner (a beneficiary profile).
 */
class AddressController extends AdminController
{
    public function __construct(private readonly AddressService $addressService)
    {
        parent::__construct();
        $this->setClass('address');
    }

    /** The accepted filters are listed in AddressFilterRequest. */
    public function index(AddressFilterRequest $request): View
    {
        $filters = $request->validated();

        $addresses = Address::query()
            ->with(['city', 'region', 'model'])
            ->filter($filters)
            ->paginate($this->perPage($filters))
            ->withQueryString();

        $options = $this->addressService->locationOptions();

        return $this->listView('admin.addresses.index', $addresses, 'addresses', [
            'cities' => ['' => __('All')] + $options['cities'],
            'regionsByCity' => $options['regionsByCity'],
        ]);
    }
}
