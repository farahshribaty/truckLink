<?php

namespace Database\Seeders;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\ComplaintMessage;
use App\Models\ComplaintRound;
use App\Models\ComplaintType;
use App\Models\Factory;
use App\Models\Shipment;
use App\Models\ShippingCompany;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ComplaintSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (ComplaintType::count() == 0) {
            $this->call(ComplaintTypeSeeder::class);
        }
    
        $factories = Factory::take(3)->get();
        $shippingCompanies = ShippingCompany::take(3)->get();
        $orders = Shipment::take(10)->get();
    
        if ($factories->isEmpty() || $shippingCompanies->isEmpty() || $orders->isEmpty()) {
            $this->command->warn('تأكدي إن في Factories, ShippingCompanies و Orders قبل تشغيل ComplaintSeeder.');
            return;
        }
    
        foreach ($orders as $order) {
            $this->createComplaint(
                complainant: $factories->random(),
                complainantType: Factory::class,
                defendant: $shippingCompanies->random(),
                defendantType: ShippingCompany::class,
                order: $order
            );
    
            $this->createComplaint(
                complainant: $shippingCompanies->random(),
                complainantType: ShippingCompany::class,
                defendant: $factories->random(),
                defendantType: Factory::class,
                order: $order
            );
        }
    }
    
    private function createComplaint($complainant, $complainantType, $defendant, $defendantType, $order)
    {
        $types = ComplaintType::where('complainant_type', strtolower(class_basename($complainantType)))->inRandomOrder()->get();
    
        if ($types->isEmpty()) {
            return;
        }
    
        $complaint = Complaint::create([
            'shipment_id' => $order->id,
            'type_id' => $types->random()->id,
            'complainant_id' => $complainant->id,
            'complainant_type' => $complainantType,
            'defendant_id' => $defendant->id,
            'defendant_type' => $defendantType,
            'description' => 'شكوى بخصوص الأوردر #' . $order->id,
            'status' => ComplaintStatus::Pending->value,
            'current_round_number' => 1,
            'current_round_start_date' => now(),
        ]);
    
        $round = ComplaintRound::create([
            'complaint_id' => $complaint->id,
            'round_number' => 1,
            'start_date' => now(),
            'end_date' => null,
        ]);
    
        ComplaintMessage::create([
            'complaint_id' => $complaint->id,
            'round_id' => $round->id,
            'sender_id' => $complainant->id,
            'sender_type' => $complainantType,
            'message' => $complaint->description,
            'is_complainant' => true,
        ]);
    
        ComplaintMessage::create([
            'complaint_id' => $complaint->id,
            'round_id' => $round->id,
            'sender_id' => $defendant->id,
            'sender_type' => $defendantType,
            'message' => 'تم استلام الشكوى وسيتم الرد عليها قريبًا.',
            'is_complainant' => false,
        ]);
    }
}
