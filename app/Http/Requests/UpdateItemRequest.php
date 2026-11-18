<?php

namespace App\Http\Requests;

use App\Enums\StatusItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $item = $this->route('item');

        // Perdido pode virar Encontrado; Devolvido e Doado têm ações próprias.
        $statusPermitidos = $item->status === StatusItem::PERDIDO
            ? ['perdido', 'encontrado']
            : [$item->status->value];

        return [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'descricao' => ['required', 'string', 'min:10', 'max:2000'],
            'data_ocorrencia' => ['required', 'date', 'before_or_equal:now', 'after_or_equal:2000-01-01'],
            'local' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in($statusPermitidos)],
            'local_guarda' => ['required_if:status,encontrado', 'nullable', 'string', 'max:100'],
            'fotos' => ['nullable', 'array', 'max:5'],
            'fotos.*' => ['image', 'max:4096'],
            'remover_fotos' => ['nullable', 'array'],
            'remover_fotos.*' => ['uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.min' => 'O nome deve ter pelo menos 3 caracteres.',
            'descricao.min' => 'A descrição deve ter pelo menos 10 caracteres.',
            'data_ocorrencia.before_or_equal' => 'A data da ocorrência não pode ser no futuro.',
            'data_ocorrencia.after_or_equal' => 'Informe uma data a partir do ano 2000.',
            'local_guarda.required_if' => 'Informe o local de guarda física.',
            'fotos.max' => 'Envie no máximo 5 fotos por item.',
        ];
    }
}
