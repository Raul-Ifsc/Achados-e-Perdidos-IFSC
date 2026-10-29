<p>Olá,</p>

<p>
  O item <strong>{{ $item->nome }}</strong> foi associado a você no Sistema de Achados e Perdidos do IFSC Câmpus Tubarão.
</p>

<p>
  Compareça ao local de guarda (<strong>{{ $item->itemEncontrado?->local_guarda }}</strong>) para retirar o objeto.
</p>

<p>Atenciosamente,<br>Sistema de Achados e Perdidos — IFSC Câmpus Tubarão</p>
