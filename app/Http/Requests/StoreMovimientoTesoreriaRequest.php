<?php

namespace App\Http\Requests;

use App\Enums\TipoMovimiento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMovimientoTesoreriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('gestionar_tesoreria') ?? false;
    }

    public function rules(): array
    {
        return [
            'tesoreria_id' => [
                'required', 'integer',
                Rule::exists('tesorerias', 'id')->where('estado', 1)->whereNull('deleted_at'),
            ],
            'tipo' => ['required', Rule::enum(TipoMovimiento::class)],
            'monto' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'descripcion' => ['required', 'string', 'max:255'],
            'numero_operacion' => ['nullable', 'string', 'max:100'],
            'token' => ['required', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tesoreria_id' => 'cuenta',
            'tipo' => 'tipo de movimiento',
            'descripcion' => 'motivo',
            'numero_operacion' => 'número de operación',
        ];
    }
}
