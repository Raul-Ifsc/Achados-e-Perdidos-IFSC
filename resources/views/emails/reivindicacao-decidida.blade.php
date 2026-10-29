@php $aprovada = $reivindicacao->status->value === 'aprovada'; @endphp
<p>Olá, {{ $reivindicacao->aluno->nome }},</p>

@if ($aprovada)
  <p>
    Sua reivindicação sobre o item <strong>{{ $reivindicacao->item->nome }}</strong> foi <strong>aprovada</strong>.
  </p>
  <p>
    Você já pode comparecer ao local de guarda
    (<strong>{{ $reivindicacao->item->itemEncontrado?->local_guarda }}</strong>) para retirar o objeto.
  </p>
@else
  <p>
    Sua reivindicação sobre o item <strong>{{ $reivindicacao->item->nome }}</strong> foi <strong>recusada</strong>
    pelo servidor responsável.
  </p>
@endif

<p>Atenciosamente,<br>Sistema de Achados e Perdidos — IFSC Câmpus Tubarão</p>
