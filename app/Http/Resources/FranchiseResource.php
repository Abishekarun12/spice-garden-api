<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FranchiseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'city' => $this->city,
            'manager' => $this->manager?->name,
            'status' => $this->status,
            'monthly_revenue' => $this->monthly_revenue,
            'monthly_expenses' => $this->monthly_expenses,
            'net_profit' => ($this->monthly_revenue ?? 0) - ($this->monthly_expenses ?? 0),
            'employee_count' => $this->employees->count(),
        ];
    }
}
