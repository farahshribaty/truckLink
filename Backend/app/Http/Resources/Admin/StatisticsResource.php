<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatisticsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'registrations' => $this->resource['registrations'],
            'verifications' => $this->resource['verifications'],
            'totals' => [
                'total_factories' => $this->resource['totals']['total_factories'],
                'active_factories' => $this->resource['totals']['active_factories'],
                'verified_factories' => $this->resource['totals']['verified_factories'],
                'pending_verification' => $this->resource['totals']['pending_verification'],
            ],
            'cities_distribution' => $this->resource['cities_distribution'],
            'period_info' => [
                'period' => $this->resource['period_info']['period'],
                'start_date' => $this->resource['period_info']['start_date'],
                'end_date' => $this->resource['period_info']['end_date'],
            ],
        ];
    }
}