<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:150'],
            'descricao' => ['required', 'string', 'max:2000'],
            'data_ocorrencia' => ['required', 'date'],
            'local' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:perdido,encontrado,devolvido,doado'],
            'local_guarda' => ['required_if:status,encontrado', 'nullable', 'string', 'max:100'],
            'fotos.*' => ['nullable', 'image', 'max:4096'],
            'remover_fotos' => ['nullable', 'array'],
            'remover_fotos.*' => ['uuid'],
        ];
    }

    public function messages(): array
    {
        return [
        ];
    }
}
