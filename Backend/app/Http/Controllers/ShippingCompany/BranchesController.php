<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingCompany\BranchRequest;
use App\Http\Resources\ShippingCompany\BranchResource;
use App\Services\ShippingCompany\BranchService;

class BranchesController extends Controller
{
    public function __construct(protected BranchService $branchService){
    }

    public function index()
    {
        return ResponseHelper::success(data : BranchResource::collection($this->branchService->getAll()));
    }

    public function store(BranchRequest $request)
    {
        $branchesData = $request->validated()['branches'];
        $this->branchService->createMany($branchesData);
        return ResponseHelper::success('branch_created');
    }

    public function show($id)
    {
        return ResponseHelper::success(data : new BranchResource($this->branchService->getById($id)));
    }

    public function update(BranchRequest $request, $id)
    {
        $branch = $this->branchService->update($id, $request->validated());
        return ResponseHelper::success(data : new BranchResource($branch));
    }

    public function destroy($id)
    {
        $this->branchService->delete($id);
        return ResponseHelper::success('messages.deleted-successfully');
    }
}
