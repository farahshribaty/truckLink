<?php

namespace App\Services\ShippingCompany;

use App\Models\Branch;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class BranchService 
{
    public function getAll($company)
    {
        $branches = $company?->branches;
        if(!$branches){
            throw new ModelNotFoundException("Branches not found or doesn't belong to your company.");
        }
        return $branches;
    }

    public function getById($id , $companyId)
    {
        $branch = Branch::where('id', $id)
        ->where('shipping_company_id', $companyId)
        ->with('city')
        ->first();

        if (!$branch) {
            throw new ModelNotFoundException("Branch not found or doesn't belong to your company.");
        }

        return $branch;   
     }

    public function create(array $data , $company)
    {
        return $company->branches()->create($data);
    }

    public function update(array $data , $id)
    {
        $companyId = auth()->user()->shippingCompany->id;

        $branch = Branch::where('id', $id)
            ->where('shipping_company_id', $companyId)
            ->first();

        if (!$branch) {
            throw new ModelNotFoundException("Branch not found or doesn't belong to your company.");
        }

        if(array_key_exists('is_main' ,$data) && $data['is_main'] == false){
            throw new \Exception("You cannot unset this branch as main. Each city must have at least one main branch.");
        }

        $branch->update($data);
        return $branch;
    }

    public function delete($id)
    {
        $companyId = auth()->user()->shippingCompany->id;

        $branch = Branch::where('id', $id)
            ->where('shipping_company_id', $companyId)
            ->first();

        if (!$branch) {
            throw new ModelNotFoundException("Branch not found or doesn't belong to your company.");
        }

        $branch->delete();
    }

    public function createMany(array $branchesData , $company)
    {
        $createdBranches = [];
        $createdBranches[] = $company->branches()->createMany($branchesData);
    }   

}