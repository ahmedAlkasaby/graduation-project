<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\ApiHomeController;
use App\Http\Requests\Admin\AddressFilterRequest;
use App\Http\Resources\AddressCollection;
use App\Models\Address;
use App\Services\Address\AddressService;
use Illuminate\Http\JsonResponse;

/**
 * Every saved address, whoever owns it, from the dashboard. Read only: an
 * address is created and edited through its owner (a beneficiary profile).
 *
 * Access is decided by the route name: "addresses.index" needs the
 * "addresses.index" permission (see AutoCheckPermission).
 */
class AddressController extends ApiHomeController
{
    public function __construct(private readonly AddressService $addressService)
    {
        parent::__construct();
    }

    public function index(AddressFilterRequest $request): JsonResponse
    {
        $query = Address::query()
            ->with(['city', 'region', 'model'])
            ->filter($request->validated());

        [$addresses, $paginated] = $this->getDataWithPagination($query, $request);

        return $this->collectionResponse(new AddressCollection($addresses), null, null, $paginated);
    }

    /** The city and region lists the list filter needs. Each region carries its `city_id`. */
    public function filterOptions(): JsonResponse
    {
        return $this->successResponse($this->addressService->asOptionLists($this->addressService->locationOptions()));
    }
}
