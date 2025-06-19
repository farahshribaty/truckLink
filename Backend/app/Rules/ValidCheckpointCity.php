<?php

namespace App\Rules;

use App\Models\Branch;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidCheckpointCity implements ValidationRule
{
    protected int $shippingCompanyId;

    public function __construct(int $shippingCompanyId)
    {
        $this->shippingCompanyId = $shippingCompanyId;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $hasBranch = Branch::where('city_id', $value)
            ->where('shipping_company_id', $this->shippingCompanyId)
            ->where('is_main', true)
            ->exists();

        if (!$hasBranch) {
            $fail("المدينة المحددة لا تحتوي على فرع رئيسي لشركة الشحن.");
        }
    }
}
