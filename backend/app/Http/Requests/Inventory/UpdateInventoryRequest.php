<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->hasPermission('inventory.manage') || auth()->user()->hasPermission('inventory.view');
    }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:0'],
            'operation' => ['nullable', 'string', 'in:set,add,subtract'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'reorder_quantity' => ['nullable', 'integer', 'min:0'],
            'warehouse_location' => ['nullable', 'string', 'max:255'],
        ];
    }
}
