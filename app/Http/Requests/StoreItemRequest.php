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
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'descricao' => ['required', 'string', 'min:10', 'max:2000'],
            'data_ocorrencia' => ['required', 'date', 'before_or_equal:now', 'after_or_equal:2000-01-01'],
            'local' => ['nullable', 'string', 'max:100'],
            'fotos' => ['nullable', 'array', 'max:5'],
            'fotos.*' => ['image', 'max:4096'],
        ];

        // Campos exclusivos do servidor (custódia física do item)
        if ($this->user()?->isServidor()) {
            $rules['status'] = ['required', 'in:encontrado'];
            $rules['local_guarda'] = ['required_if:status,encontrado', 'nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome do item.',
            'descricao.required' => 'Informe a descrição do objeto.',
            'nome.min' => 'O nome deve ter pelo menos 3 caracteres.',
            'descricao.min' => 'A descrição deve ter pelo menos 10 caracteres.',
            'data_ocorrencia.required' => 'Informe a data e hora da ocorrência.',
            'data_ocorrencia.before_or_equal' => 'A data da ocorrência não pode ser no futuro.',
            'data_ocorrencia.after_or_equal' => 'Informe uma data a partir do ano 2000.',
            'fotos.max' => 'Envie no máximo 5 fotos por item.',
            'local_guarda.required_if' => 'Informe o local de guarda física.',
        ];
    }
}
