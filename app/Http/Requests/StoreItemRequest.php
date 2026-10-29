<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'nome' => ['required', 'string', 'max:150'],
            'descricao' => ['required', 'string', 'max:2000'],
            'data_ocorrencia' => ['required', 'date'],
            'local' => ['nullable', 'string', 'max:100'],
            'fotos.*' => ['nullable', 'image', 'max:4096'],
        ];

        // Campos exclusivos do servidor (custódia física do item)
        if ($this->user()?->isServidor()) {
            $rules['status'] = ['required', 'in:encontrado,devolvido,doado'];
            $rules['local_guarda'] = ['required_if:status,encontrado', 'nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome do item.',
            'descricao.required' => 'Informe a descrição do objeto.',
            'data_ocorrencia.required' => 'Informe a data e hora da ocorrência.',
            'local_guarda.required_if' => 'Informe o local de guarda física.',
        ];
    }
}
