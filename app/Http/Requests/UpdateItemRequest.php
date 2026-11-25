<?php

namespace App\Http\Requests;

use App\Enums\StatusItem;
use Illuminate\Foundation\Http\FormRequest;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $item = $this->route('item');

        // A mudança de situação do item (encontrado, devolvido, doado/descartado) tem ações próprias na tela do item.
        $encontrado = $item->status === StatusItem::ENCONTRADO;

        return [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'descricao' => ['required', 'string', 'min:10', 'max:2000'],
            'data_ocorrencia' => ['required', 'date', 'before_or_equal:now', 'after_or_equal:2000-01-01'],
            'local' => ['nullable', 'string', 'max:100'],
            'meses_para_doacao' => $encontrado ? ['required', 'integer', 'min:1', 'max:24'] : ['nullable'],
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
            'fotos.max' => 'Envie no máximo 5 fotos por item.',
            'meses_para_doacao.required' => 'Informe o prazo para doação/descarte.',
            'meses_para_doacao.min' => 'O prazo deve ser de pelo menos 1 mês.',
            'meses_para_doacao.max' => 'O prazo deve ser de no máximo 24 meses.',
        ];
    }
}
