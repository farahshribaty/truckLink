<?php

namespace App\Enums;

enum FileType: int
{
    case Commercial_Register = 0;
    case License = 1;
    case Customs_Declaration = 2;
    case Front_ID_Image = 3;
    case Back_ID_Image = 4;
    case Shipment_Customs_Document = 5; 

    public function label(): string
    {
        return match($this) {
            self::Commercial_Register => 'Commercial Register',
            self::License => 'License',
            self::Customs_Declaration => 'Customs Declaration',
            self::Front_ID_Image => 'Front ID Image',
            self::Back_ID_Image => 'Back ID Image',
            self::Shipment_Customs_Document => 'Shipment Customs Document',
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}