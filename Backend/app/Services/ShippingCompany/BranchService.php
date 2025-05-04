<?php

namespace App\Services\ShippingCompany;

use App\Models\Branch;
use App\Models\Branches;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class BranchService 
{
    public function getAll($company)
    {
        return $company->branches;
    }

    public function getById($id , $companyId)
    {
        $branch = Branch::where('id', $id)
        ->where('shipping_company_id', $companyId)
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

    public function update($id, array $data)
    {
        $branch = Branch::findOrFail($id);
        $branch->update($data);
        return $branch;
    }

    public function delete($id)
    {
        $branch = Branch::findOrFail($id);
        $branch->delete();
    }

    public function createMany(array $branchesData , $company)
    {
        $createdBranches = [];
        $createdBranches[] = $company->branches()->createMany($branchesData);
    }   

}