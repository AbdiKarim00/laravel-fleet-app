<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', 'in:low,medium,high'],
            'scheduled_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:scheduled_date'],
            'vendor' => ['nullable', 'string', 'max:255'],
            'work_order' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
            'cost' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
