/**
 * BiblioFácil - Página de abertura
 * Comportamento de UX (protótipo com dados fictícios).
 * Validação real de autenticação deve ser feita no servidor (PHP/sessão).
 */
(function () {
  'use strict';

  var form = document.getElementById('login-form');
  if (!form) return;

  var usuarioInput = document.getElementById('usuario');
  var senhaInput = document.getElementById('senha');
  var toggleSenhaBtn = document.getElementById('toggle-senha');
  var submitBtn = document.getElementById('btn-entrar');
  var alertBox = document.getElementById('alert-message');
  var alertArea = document.getElementById('alert-area');

  var icons = {
    info: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 16v-4m0-4h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    success: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    error: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>'
  };

  function setAlert(type, title, text) {
    if (!alertBox) return;
    var safeType = icons[type] ? type : 'info';
    alertBox.className = 'app-alert app-alert-' + safeType;
    alertBox.setAttribute('role', safeType === 'error' ? 'alert' : 'status');
    alertBox.innerHTML =
      '<span class="app-alert-icon" aria-hidden="true">' + icons[safeType] + '</span>' +
      '<div>' +
        '<p class="app-alert-title"></p>' +
        '<p class="app-alert-text"></p>' +
      '</div>';
    alertBox.querySelector('.app-alert-title').textContent = title;
    alertBox.querySelector('.app-alert-text').textContent = text;
  }

  function clearFieldError(input) {
    if (!input) return;
    input.classList.remove('has-error');
    input.removeAttribute('aria-invalid');
    var describedBy = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    var hintId = input.id === 'usuario' ? 'usuario-erro' : 'senha-erro';
    var next = describedBy.filter(function (id) { return id !== hintId; });
    if (next.length) {
      input.setAttribute('aria-describedby', next.join(' '));
    } else {
      input.removeAttribute('aria-describedby');
    }
    var existing = document.getElementById(hintId);
    if (existing) existing.remove();
  }

  function showFieldError(input, message) {
    if (!input) return;
    var hintId = input.id === 'usuario' ? 'usuario-erro' : 'senha-erro';
    clearFieldError(input);
    input.classList.add('has-error');
    input.setAttribute('aria-invalid', 'true');

    var describedBy = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    describedBy.push(hintId);
    input.setAttribute('aria-describedby', describedBy.join(' '));

    var error = document.createElement('p');
    error.id = hintId;
    error.className = 'field-hint error';
    error.textContent = message;
    input.insertAdjacentElement('afterend', error);
  }

  function setLoading(isLoading) {
    if (!submitBtn) return;
    submitBtn.disabled = isLoading;
    submitBtn.setAttribute('aria-busy', isLoading ? 'true' : 'false');
    if (isLoading) {
      submitBtn.innerHTML = '<span class="btn-label"><span class="btn-spinner" aria-hidden="true"></span>Entrando...</span>';
    } else {
      submitBtn.innerHTML = '<span class="btn-label">Entrar</span>';
    }
  }

  function focusAlert() {
    if (alertArea) {
      alertArea.setAttribute('tabindex', '-1');
      alertArea.focus({ preventScroll: false });
    }
  }

  // Mostrar/ocultar senha (UX)
  if (toggleSenhaBtn && senhaInput) {
    toggleSenhaBtn.addEventListener('click', function () {
      var isHidden = senhaInput.type === 'password';
      senhaInput.type = isHidden ? 'text' : 'password';
      toggleSenhaBtn.textContent = isHidden ? 'Ocultar senha' : 'Mostrar senha';
      toggleSenhaBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
      senhaInput.focus({ preventScroll: true });
      // Mantém o cursor no fim (melhora navegação por teclado/edição)
      var value = senhaInput.value;
      senhaInput.value = '';
      senhaInput.value = value;
    });
  }

  // Limpa erro do campo ao digitar
  [usuarioInput, senhaInput].forEach(function (input) {
    if (!input) return;
    input.addEventListener('input', function () {
      clearFieldError(input);
    });
  });

  // Mensagem inicial contextual (demonstração visual)
  var params = new URLSearchParams(window.location.search);
  var msg = params.get('msg');
  if (msg === 'logout') {
    setAlert('success', 'Sessão encerrada com sucesso.', 'Faça login novamente para acessar o sistema.');
    if (usuarioInput) usuarioInput.value = '';
    if (senhaInput) senhaInput.value = '';
  } else if (msg === 'sessao') {
    setAlert('info', 'Faça login para continuar.', 'Sua sessão expirou ou você tentou acessar uma página interna.');
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();

    clearFieldError(usuarioInput);
    clearFieldError(senhaInput);

    var usuario = usuarioInput ? usuarioInput.value.trim() : '';
    var senha = senhaInput ? senhaInput.value : '';
    var firstInvalid = null;

    if (!usuario) {
      showFieldError(usuarioInput, 'Informe o usuário.');
      firstInvalid = firstInvalid || usuarioInput;
    }

    if (!senha) {
      showFieldError(senhaInput, 'Informe a senha.');
      firstInvalid = firstInvalid || senhaInput;
    }

    if (firstInvalid) {
      setAlert('error', 'Não foi possível entrar.', 'Preencha os campos obrigatórios para continuar.');
      firstInvalid.focus();
      return;
    }

    // Simulação visual de autenticação para o protótipo da página de abertura.
    // No sistema real: POST para PHP, validação no servidor, password_verify e criação de sessão.
    setLoading(true);
    setAlert('info', 'Validando suas credenciais...', 'Aguarde um instante.');

    window.setTimeout(function () {
      var usuarioValido = usuario.toLowerCase() === 'usuario.biblioteca';
      var senhaValida = senha === 'Exemplo@123';

      if (usuarioValido && senhaValida) {
        setAlert('success', 'Login realizado com sucesso.', 'Redirecionando para o painel... (simulação do protótipo)');
        // Em produção: window.location.href = 'dashboard.php';
        // Mantém o botão desabilitado para evitar duplo envio, como no fluxo real.
        submitBtn.innerHTML = '<span class="btn-label">Redirecionando...</span>';
        return;
      }

      setLoading(false);
      setAlert('error', 'Usuário ou senha inválidos.', 'Confira os dados informados e tente novamente.');
      if (senhaInput) {
        senhaInput.value = '';
        senhaInput.focus();
      }
      // Preserva o usuário digitado (comportamento definido no DESIGN/NAVEGACAO).
    }, 700);
  });
})();
