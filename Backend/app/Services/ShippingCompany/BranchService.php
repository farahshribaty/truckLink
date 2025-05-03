<?php

namespace App\Services\ShippingCompany;

use App\Models\Branch;
use App\Models\Branches;

class BranchService 
{
    public function getAll()
    {
        return Branch::all();
    }

    public function getById($id)
    {
        return Branch::findOrFail($id);
    }

    public function create(array $data)
    {
        $company = auth()->user()->shippingCompany;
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

    public function createMany(array $branchesData)
    {
        $company = auth()->user()->shippingCompany;
        $createdBranches = [];
        $createdBranches[] = $company->branches()->createMany($branchesData);
        
    }   

}