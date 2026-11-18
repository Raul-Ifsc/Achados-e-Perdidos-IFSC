/* Botão "mostrar/ocultar" em todos os campos de senha da página. */
(function () {
  document.querySelectorAll('input[type="password"]').forEach(function (campo) {
    var caixa = document.createElement('span');
    caixa.className = 'senha-wrap';
    campo.parentNode.insertBefore(caixa, campo);
    caixa.appendChild(campo);

    var botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'senha-toggle';
    botao.textContent = 'Mostrar';
    botao.setAttribute('aria-label', 'Mostrar senha');
    caixa.appendChild(botao);

    botao.addEventListener('click', function () {
      var oculta = campo.type === 'password';
      campo.type = oculta ? 'text' : 'password';
      botao.textContent = oculta ? 'Ocultar' : 'Mostrar';
      botao.setAttribute('aria-label', oculta ? 'Ocultar senha' : 'Mostrar senha');
    });
  });
})();
