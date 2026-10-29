<p>Olá, {{ $reivindicacao->item->itemEncontrado?->responsavel?->nome }},</p>

<p>
  O(a) aluno(a) <strong>{{ $reivindicacao->aluno->nome }}</strong> registrou interesse ("É meu")
  no item <strong>{{ $reivindicacao->item->nome }}</strong>.
</p>

<p><strong>Justificativa apresentada:</strong><br>{{ $reivindicacao->justificativa }}</p>

<p>Acesse o sistema para aprovar ou recusar esta reivindicação.</p>

<p>Atenciosamente,<br>Sistema de Achados e Perdidos — IFSC Câmpus Tubarão</p>
