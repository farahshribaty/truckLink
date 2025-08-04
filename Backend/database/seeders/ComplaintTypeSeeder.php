<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ComplaintTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'name_ar' => 'شحنة متأخرة',
                'name_en' => 'Delayed Shipment',
                'complainant_type' => 'factory',
            ],
            [
                'name_ar' => 'طرد تالف',
                'name_en' => 'Damaged Package',
                'complainant_type' => 'factory',
            ],
            [
                'name_ar' => 'شحنة مفقودة',
                'name_en' => 'Lost Package',
                'complainant_type' => 'factory',
            ],
            [
                'name_ar' => 'توصيل خاطئ',
                'name_en' => 'Wrong Delivery',
                'complainant_type' => 'factory',
            ],
            [
                'name_ar' => 'خدمة سيئة',
                'name_en' => 'Poor Service',
                'complainant_type' => 'factory',
            ],
            [
                'name_ar' => 'مشكلة في التخليص الجمركي',
                'name_en' => 'Customs Issue',
                'complainant_type' => 'factory',
            ],
            [
                'name_ar' => 'تكلفة مبالغ فيها',
                'name_en' => 'Overcharging',
                'complainant_type' => 'factory',
            ],
            [
                'name_ar' => 'أخرى',
                'name_en' => 'Other',
                'complainant_type' => 'factory',
            ],
            [
                'name_ar' => 'تأخير في تسليم الطلب من المصنع',
                'name_en' => 'Factory Delivery Delay',
                'complainant_type' => 'shipping_company',
            ],
            [
                'name_ar' => 'تغليف غير مناسب للنقل',
                'name_en' => 'Improper Packaging',
                'complainant_type' => 'shipping_company',
            ],
            [
                'name_ar' => 'معلومات الطلب غير دقيقة',
                'name_en' => 'Incorrect Order Details',
                'complainant_type' => 'shipping_company',
            ],
            [
                'name_ar' => 'وزن أو حجم غير مطابق',
                'name_en' => 'Weight/Size Mismatch',
                'complainant_type' => 'shipping_company',
            ],
            [
                'name_ar' => 'سلوك غير مهني من المصنع',
                'name_en' => 'Unprofessional Factory Behavior',
                'complainant_type' => 'shipping_company',
            ],
            [
                'name_ar' => 'الطلب غير جاهز عند الوصول',
                'name_en' => 'Order Not Ready',
                'complainant_type' => 'shipping_company',
            ],
            [
                'name_ar' => 'نقص في الوثائق المطلوبة',
                'name_en' => 'Missing Documentation',
                'complainant_type' => 'shipping_company',
            ],
            [
                'name_ar' => 'طلب بدون موافقة مسبقة',
                'name_en' => 'Unauthorized Shipment',
                'complainant_type' => 'shipping_company',
            ],
            [
                'name_ar' => 'منتجات محظورة',
                'name_en' => 'Prohibited Items',
                'complainant_type' => 'shipping_company',
            ],
            [
                'name_ar' => 'أخرى',
                'name_en' => 'Other',
                'complainant_type' => 'shipping_company',
            ],
        ];
    
        \App\Models\ComplaintType::insert($types);
    }
}
