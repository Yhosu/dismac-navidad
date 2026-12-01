<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class SelectPickupBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'form_id' => 'required_without:id|nullable|uuid',
            'id' => 'required_without:form_id|nullable|uuid',
            'branch_id' => 'required|uuid|exists:branchs,id',
            'control_code' => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'form_id.required_without' => 'El identificador (form_id o id) del formulario es obligatorio.',
            'form_id.uuid' => 'El identificador del formulario debe ser un UUID válido.',
            'id.uuid' => 'El identificador debe ser un UUID válido.',
            'branch_id.required' => 'La sucursal de recojo (branch_id) es obligatoria.',
            'branch_id.uuid' => 'La sucursal de recojo debe ser un UUID válido.',
            'branch_id.exists' => 'La sucursal seleccionada no existe.',
        ];
    }

    public function failedValidation(Validator $validator): void
    {
        $response = [
            'process' => false,
            'message' => 'Error de validación en los parámetros enviados.',
            'errors' => $validator->errors()->all(),
            'data' => (object) [],
        ];

        throw new ValidationException($validator, response()->json($response, 400));
    }
}
