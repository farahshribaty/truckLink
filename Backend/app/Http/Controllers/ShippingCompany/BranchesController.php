<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingCompany\BranchRequest;
use App\Http\Resources\ShippingCompany\BranchResource;
use App\Services\ShippingCompany\BranchService;
use Exception;

class BranchesController extends Controller
{
    public function __construct(protected BranchService $branchService){
    }

    public function index()
    {
        try{
            $company = auth()->user()->shippingCompany;
            $cityId = request('city_id');
            $branches = $this->branchService->getAll($company, $cityId);

            return ResponseHelper::success('messages.branches_fetched' , data: BranchResource::collection($branches));
        }catch(Exception $e){
            return ResponseHelper::error('messages.branches_fetch_failed', errors: ['error' => $e->getMessage()]);
        }
    }

    public function store(BranchRequest $request)
    {
        $company = auth()->user()->shippingCompany;
        $branchesData = $request->validated()['branches'];
        $this->branchService->createMany($branchesData , $company);
        return ResponseHelper::success('messages.branch_created');
    }

    public function show($id)
    {
        try{
            $companyId = auth()->user()->shippingCompany->id;
            return ResponseHelper::success(data : new BranchResource($this->branchService->getById($id , $companyId)));
        }catch(Exception $e){
            return ResponseHelper::error('messages.branches_fetch_failed', errors: ['error' => $e->getMessage()]);
        }
    }

    public function update(BranchRequest $request ,$id)
    {
        try{
            $branch = $this->branchService->update($request->validated() ,$id);
            return ResponseHelper::success(data : new BranchResource($branch));
        }catch(Exception $e){
            return ResponseHelper::error('messages.branch_status_toggle_failed', errors: ['error' => $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        try{
            $this->branchService->delete($id);
            return ResponseHelper::success('messages.deleted-successfully');
        }catch(Exception $e){
            return ResponseHelper::error('messages.branch_deletion_failed', errors: ['error' => $e->getMessage()]);
        }
    }

    public function getMainBranchesWithCities()
    {
        try{
            $companyId = auth('shipping')->user()->shippingCompany->id;
            $branches = $this->branchService->allMainWithCities($companyId);
            return ResponseHelper::success('messages.branches_fetched' , BranchResource::collection($branches));
        }catch(Exception $e){
            return ResponseHelper::error('messages.branches_fetch_failed', errors: ['error' => $e->getMessage()]);
        }
    }
}
