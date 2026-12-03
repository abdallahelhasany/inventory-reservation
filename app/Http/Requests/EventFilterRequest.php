<?php

namespace App\Http\Requests;

use App\Models\InventoryEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', InventoryEvent::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in(InventoryEvent::TYPES)],
            'sku' => ['nullable', 'string', 'max:40'],
            'location' => ['nullable', 'string', 'max:16'],
        ];
    }
}
