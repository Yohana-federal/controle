/**
 * BiblioFácil — UX das páginas (protótipo).
 * A validação e as regras de negócio ficam no servidor (PHP).
 */
(function () {
  'use strict';

  // Mostrar/ocultar senha na página de abertura
  var toggleSenhaBtn = document.getElementById('toggle-senha');
  var senhaInput = document.getElementById('senha');
  if (toggleSenhaBtn && senhaInput) {
    toggleSenhaBtn.addEventListener('click', function () {
      var visivel = senhaInput.type === 'password';
      senhaInput.type = visivel ? 'text' : 'password';
      toggleSenhaBtn.textContent = visivel ? 'Ocultar senha' : 'Mostrar senha';
      toggleSenhaBtn.setAttribute('aria-pressed', visivel ? 'true' : 'false');
      senhaInput.focus({ preventScroll: true });
      var valor = senhaInput.value;
      senhaInput.value = '';
      senhaInput.value = valor;
    });
  }

  // Confirmação antes de devolver (ação irreversível)
  document.querySelectorAll('form[data-confirm-devolucao]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (form.dataset.confirmed === '1') return;
      event.preventDefault();
      event.stopImmediatePropagation();

      var aluno = form.getAttribute('data-aluno') || 'aluno';
      var livro = form.getAttribute('data-livro') || 'livro';
      var mensagem = "Confirmar devolução do livro '" + livro + "' para " + aluno + "? Esta ação não pode ser desfeita.";

      if (window.confirm(mensagem)) {
        form.dataset.confirmed = '1';
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.submit();
        }
      }
    });
  });

  // Evita duplo envio e mostra estado de carregamento
  function setLoading(btn, text) {
    if (btn.dataset.loading === '1') return;
    btn.dataset.loading = '1';
    btn.setAttribute('aria-busy', 'true');
    btn.disabled = true;

    var label = btn.querySelector('.btn-label');
    if (label) {
      label.textContent = text;
    } else {
      btn.textContent = text;
    }
  }

  document.querySelectorAll('form[data-loading]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (form.dataset.submitted === '1') {
        event.preventDefault();
        return;
      }

      var btn = form.querySelector('[type="submit"]');
      if (!btn) return;

      var texto = btn.getAttribute('data-loading-text') || 'Processando...';
      form.dataset.submitted = '1';
      setLoading(btn, texto);
    });
  });
})();
