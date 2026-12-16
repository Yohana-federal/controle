/**
 * BiblioFácil — UX das páginas (protótipo).
 * A validação e as regras de negócio ficam no servidor (PHP).
 */
(function () {
  'use strict';

  // Mostrar/ocultar senha na página de login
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

  // Login: validação leve, Caps Lock, lembrar identificador e botão "Entrar"
  var loginForm = document.getElementById('login-form');
  if (loginForm) {
    var loginField = loginForm.querySelector('#login, #email');
    var senhaLogin = loginForm.querySelector('#senha');
    var lembrar = loginForm.querySelector('#lembrar');
    var btnEntrar = loginForm.querySelector('#btn-entrar');
    var capsAviso = loginForm.querySelector('#senha-caps');

    function erroDoCampo(input) {
      var id = input.getAttribute('aria-describedby') || '';
      var erroId = id.split(/\s+/).find(function (part) { return part.indexOf('-erro') !== -1; });
      return erroId ? document.getElementById(erroId) : null;
    }

    function setErro(input, mensagem) {
      var el = erroDoCampo(input);
      if (el) el.textContent = mensagem;
      input.classList.toggle('input-invalid', !!mensagem);
      if (mensagem) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    }

    function emailValido(valor) {
      return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor);
    }

    function validarLogin(mostrar) {
      if (!loginField) return true;
      var v = loginField.value.trim();
      var msg = '';
      if (v === '') {
        msg = (loginField.id === 'login') ? 'Informe o usuário ou e-mail.' : 'Informe o e-mail.';
      } else if (loginField.type === 'email' && !emailValido(v)) {
        msg = 'Informe um e-mail válido (ex.: nome@dominio.com).';
      }
      if (mostrar || loginField.dataset.touched === '1') setErro(loginField, msg);
      return msg === '';
    }

    function validarSenhaLogin(mostrar) {
      if (!senhaLogin) return true;
      var msg = senhaLogin.value === '' ? 'Informe a senha.' : '';
      if (mostrar || senhaLogin.dataset.touched === '1') setErro(senhaLogin, msg);
      return msg === '';
    }

    function atualizarBotaoEntrar() {
      if (!btnEntrar) return;
      var pronto = !!(loginField && loginField.value.trim() !== '' && senhaLogin && senhaLogin.value !== '');
      btnEntrar.disabled = !pronto;
      btnEntrar.classList.toggle('btn-disabled-soft', !pronto);
    }

    function atualizarCapsLock(e) {
      if (!capsAviso) return;
      var on = !!(e && e.getModifierState && typeof e.getModifierState === 'function' && e.getModifierState('CapsLock'));
      capsAviso.hidden = !on;
    }

    function storageGet() {
      try { return localStorage.getItem('bibliofacil_login_lembrado') || localStorage.getItem('bibliofacil_email_lembrado') || ''; } catch (err) { return ''; }
    }
    function storageSet(v) {
      try { localStorage.setItem('bibliofacil_login_lembrado', v); localStorage.removeItem('bibliofacil_email_lembrado'); } catch (err) {}
    }
    function storageClear() {
      try { localStorage.removeItem('bibliofacil_login_lembrado'); localStorage.removeItem('bibliofacil_email_lembrado'); } catch (err) {}
    }

    function restaurarLoginLembrado() {
      if (!loginField) return;
      var salvo = storageGet();
      if (salvo && loginField.value.trim() === '') {
        loginField.value = salvo;
        if (lembrar) lembrar.checked = true;
      }
      atualizarBotaoEntrar();
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', restaurarLoginLembrado);
    } else {
      restaurarLoginLembrado();
    }

    if (lembrar) {
      lembrar.addEventListener('change', function () {
        if (!loginField) return;
        if (lembrar.checked) storageSet(loginField.value.trim());
        else storageClear();
      });
    }

    if (loginField) {
      loginField.addEventListener('blur', function () { loginField.dataset.touched = '1'; validarLogin(true); atualizarBotaoEntrar(); });
      loginField.addEventListener('input', function () {
        if (loginField.dataset.touched === '1') validarLogin(true);
        atualizarBotaoEntrar();
        if (lembrar && lembrar.checked) storageSet(loginField.value.trim());
      });
    }

    if (senhaLogin) {
      senhaLogin.addEventListener('blur', function () {
        senhaLogin.dataset.touched = '1';
        validarSenhaLogin(true);
        atualizarBotaoEntrar();
        if (capsAviso) capsAviso.hidden = true;
      });
      senhaLogin.addEventListener('input', function () {
        if (senhaLogin.dataset.touched === '1') validarSenhaLogin(true);
        atualizarBotaoEntrar();
      });
      senhaLogin.addEventListener('keyup', atualizarCapsLock);
      senhaLogin.addEventListener('keydown', atualizarCapsLock);
    }

    window.addEventListener('pageshow', atualizarBotaoEntrar);

    loginForm.addEventListener('submit', function (e) {
      if (loginField) loginField.dataset.touched = '1';
      if (senhaLogin) senhaLogin.dataset.touched = '1';
      var okL = validarLogin(true);
      var okS = validarSenhaLogin(true);
      atualizarBotaoEntrar();
      if (!okL || !okS) {
        e.preventDefault();
        e.stopImmediatePropagation();
        loginForm.dataset.submitted = '0';
        (okL ? senhaLogin : loginField).focus();
        return;
      }
      if (lembrar && loginField) {
        if (lembrar.checked) storageSet(loginField.value.trim());
        else storageClear();
      }
    });

    atualizarBotaoEntrar();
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

  // Confirmação simples para formulários com data-confirm
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (form.dataset.confirmed === '1') return;
      var msg = form.getAttribute('data-confirm') || 'Confirmar esta ação?';
      if (!window.confirm(msg)) {
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
      }
      form.dataset.confirmed = '1';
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
      if (event.defaultPrevented) return;
      if (!form.checkValidity()) return;

      var btn = form.querySelector('[type="submit"]');
      if (!btn) return;

      var texto = btn.getAttribute('data-loading-text') || 'Processando...';
      form.dataset.submitted = '1';
      setLoading(btn, texto);
    });
  });
})();
