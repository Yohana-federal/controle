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

  // Login: validação leve, Caps Lock, lembrar e-mail e botão "Entrar" habilitado só quando pronto
  var loginForm = document.getElementById('login-form');
  if (loginForm) {
    var emailLogin = loginForm.querySelector('#email');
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

    function validarEmailLogin(mostrar) {
      var v = emailLogin.value.trim();
      var msg = '';
      if (v === '') msg = 'Informe o e-mail.';
      else if (!emailValido(v)) msg = 'Informe um e-mail válido (ex.: nome@dominio.com).';
      if (mostrar || emailLogin.dataset.touched === '1') setErro(emailLogin, msg);
      return msg === '';
    }

    function validarSenhaLogin(mostrar) {
      var msg = senhaLogin.value === '' ? 'Informe a senha.' : '';
      if (mostrar || senhaLogin.dataset.touched === '1') setErro(senhaLogin, msg);
      return msg === '';
    }

    function atualizarBotaoEntrar() {
      if (!btnEntrar) return;
      var pronto = emailLogin.value.trim() !== '' && senhaLogin.value !== '';
      btnEntrar.disabled = !pronto;
      btnEntrar.classList.toggle('btn-disabled-soft', !pronto);
    }

    function atualizarCapsLock(e) {
      if (!capsAviso) return;
      var on = !!(e && e.getModifierState && typeof e.getModifierState === 'function' && e.getModifierState('CapsLock'));
      capsAviso.hidden = !on;
    }

    // Lembrar e-mail (localStorage) - restaura no carregamento
    function restaurarEmailLembrado() {
      try {
        var salvo = localStorage.getItem('bibliofacil_email_lembrado');
        if (salvo && emailLogin.value.trim() === '') {
          emailLogin.value = salvo;
          if (lembrar) lembrar.checked = true;
        }
      } catch (err) {}
      atualizarBotaoEntrar();
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', restaurarEmailLembrado);
    } else {
      restaurarEmailLembrado();
    }

    if (lembrar) {
      lembrar.addEventListener('change', function () {
        try {
          if (lembrar.checked) localStorage.setItem('bibliofacil_email_lembrado', emailLogin.value.trim());
          else localStorage.removeItem('bibliofacil_email_lembrado');
        } catch (err) {}
      });
    }

    emailLogin.addEventListener('blur', function () { emailLogin.dataset.touched = '1'; validarEmailLogin(true); atualizarBotaoEntrar(); });
    emailLogin.addEventListener('input', function () {
      if (emailLogin.dataset.touched === '1') validarEmailLogin(true);
      atualizarBotaoEntrar();
      if (lembrar && lembrar.checked) {
        try { localStorage.setItem('bibliofacil_email_lembrado', emailLogin.value.trim()); } catch (err) {}
      }
    });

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
    window.addEventListener('pageshow', atualizarBotaoEntrar);

    loginForm.addEventListener('submit', function (e) {
      emailLogin.dataset.touched = '1';
      senhaLogin.dataset.touched = '1';
      var okE = validarEmailLogin(true);
      var okS = validarSenhaLogin(true);
      atualizarBotaoEntrar();
      if (!okE || !okS) {
        e.preventDefault();
        e.stopImmediatePropagation();
        loginForm.dataset.submitted = '0';
        (okE ? senhaLogin : emailLogin).focus();
        return;
      }
      // Salva/remove e-mail lembrado no envio válido
      if (lembrar) {
        try {
          if (lembrar.checked) localStorage.setItem('bibliofacil_email_lembrado', emailLogin.value.trim());
          else localStorage.removeItem('bibliofacil_email_lembrado');
        } catch (err) {}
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

  // Cadastro de livro: validação amigável + interações de apoio
  var formLivro = document.querySelector('form[data-validate-livro]');
  if (formLivro) {
    var titulo = formLivro.querySelector('#titulo');
    var autor = formLivro.querySelector('#autor');
    var isbn = formLivro.querySelector('#isbn');
    var btnLimpar = formLivro.querySelector('#btn-limpar-livro');
    var contadorIsbn = formLivro.querySelector('#isbn-contador');

    function erroEl(input) {
      var id = input.getAttribute('aria-describedby') || '';
      var erroId = id.split(/\s+/).find(function (part) { return part.indexOf('-erro') !== -1; });
      return erroId ? document.getElementById(erroId) : null;
    }

    function mostrarErro(input, mensagem) {
      var el = erroEl(input);
      if (el) el.textContent = mensagem;
      input.classList.toggle('input-invalid', !!mensagem);
      input.classList.toggle('input-valid', !mensagem && input.value.trim() !== '');
      if (mensagem) {
        input.setAttribute('aria-invalid', 'true');
      } else {
        input.removeAttribute('aria-invalid');
      }
    }

    function limparEstado(input) {
      mostrarErro(input, '');
      input.classList.remove('input-valid');
    }

    function apenasDigitos(valor) {
      return (valor || '').replace(/\D/g, '');
    }

    function formatarIsbn(valor) {
      var d = apenasDigitos(valor).slice(0, 13);
      if (d.length <= 3) return d;
      if (d.length <= 4) return d.slice(0, 3) + '-' + d.slice(3);
      if (d.length <= 9) return d.slice(0, 3) + '-' + d.slice(3, 4) + '-' + d.slice(4);
      if (d.length <= 13) return d.slice(0, 3) + '-' + d.slice(3, 4) + '-' + d.slice(4, 9) + '-' + d.slice(9);
      return d;
    }

    function atualizarContadorIsbn() {
      if (!isbn || !contadorIsbn) return;
      var n = apenasDigitos(isbn.value).length;
      contadorIsbn.textContent = n + (n === 1 ? ' dígito' : ' dígitos');
      var ok = n === 0 || n === 10 || n === 13;
      contadorIsbn.classList.toggle('field-counter-ok', n === 10 || n === 13);
      contadorIsbn.classList.toggle('field-counter-warn', !ok);
    }

    function validarTitulo(mostrar) {
      var v = titulo.value.trim();
      var msg = '';
      if (v === '') msg = 'Informe o título do livro.';
      else if (v.length < 2) msg = 'O título deve ter pelo menos 2 caracteres.';
      if (mostrar || titulo.dataset.touched === '1') mostrarErro(titulo, msg);
      return msg === '';
    }

    function validarAutor(mostrar) {
      var v = autor.value.trim();
      var msg = '';
      if (v === '') msg = 'Informe o nome do autor.';
      else if (v.length < 3) msg = 'O nome do autor deve ter pelo menos 3 caracteres.';
      else if (!/[\p{L}]/u.test(v)) msg = 'O nome do autor deve conter letras.';
      if (mostrar || autor.dataset.touched === '1') mostrarErro(autor, msg);
      return msg === '';
    }

    function validarIsbn(mostrar) {
      var digitos = apenasDigitos(isbn.value);
      var msg = '';
      if (digitos.length > 0 && digitos.length !== 10 && digitos.length !== 13) {
        msg = 'O ISBN deve ter 10 ou 13 dígitos (atual: ' + digitos.length + ').';
      }
      if (mostrar || isbn.dataset.touched === '1') mostrarErro(isbn, msg);
      else if (digitos.length === 0) mostrarErro(isbn, '');
      return msg === '';
    }

    // Título: valida ao sair, remove erro ao digitar e remove espaços extras no blur
    titulo.addEventListener('blur', function () {
      titulo.dataset.touched = '1';
      titulo.value = titulo.value.trim().replace(/\s+/g, ' ');
      validarTitulo(true);
    });
    titulo.addEventListener('input', function () { if (titulo.dataset.touched === '1') validarTitulo(true); });

    // Autor: valida ao sair, remove erro ao digitar e remove espaços extras no blur
    autor.addEventListener('blur', function () {
      autor.dataset.touched = '1';
      autor.value = autor.value.trim().replace(/\s+/g, ' ');
      validarAutor(true);
    });
    autor.addEventListener('input', function () { if (autor.dataset.touched === '1') validarAutor(true); });

    // ISBN: formata, limita a dígitos/hifens, conta dígitos e valida
    isbn.addEventListener('input', function (e) {
      var pos = isbn.selectionStart || 0;
      var antes = isbn.value.length;
      var formatado = formatarIsbn(isbn.value);
      isbn.value = formatado;
      // tenta preservar posição do cursor
      var delta = formatado.length - antes;
      var novaPos = Math.max(0, pos + delta);
      try { isbn.setSelectionRange(novaPos, novaPos); } catch (err) {}
      atualizarContadorIsbn();
      if (isbn.dataset.touched === '1') validarIsbn(true);
    });
    isbn.addEventListener('blur', function () { isbn.dataset.touched = '1'; validarIsbn(true); });
    isbn.addEventListener('keydown', function (e) {
      // Permite controle/edição; bloqueia letras (mas permite X/x por compatibilidade, embora ISBN-13 não use)
      var ctrl = e.ctrlKey || e.metaKey || e.altKey;
      var allowedKeys = ['Backspace', 'Delete', 'Tab', 'Enter', 'Escape', 'ArrowLeft', 'ArrowRight', 'Home', 'End'];
      if (ctrl || allowedKeys.indexOf(e.key) !== -1) return;
      if (/^[0-9\- ]$/.test(e.key)) return;
      e.preventDefault();
    });

    // UX extra: Enter no campo Título leva ao Autor (registro mais rápido)
    titulo.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        autor.focus();
      }
    });

    // UX extra: atalho Ctrl+Enter envia o formulário de cadastro
    formLivro.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        if (typeof formLivro.requestSubmit === 'function') formLivro.requestSubmit();
        else formLivro.submit();
      }
    });

    // Limpar: reseta estados visuais e contador
    formLivro.addEventListener('reset', function () {
      [titulo, autor, isbn].forEach(function (el) { el.dataset.touched = '0'; limparEstado(el); });
      if (contadorIsbn) {
        contadorIsbn.textContent = '0 dígitos';
        contadorIsbn.classList.remove('field-counter-ok', 'field-counter-warn');
      }
      window.setTimeout(function () {
        [titulo, autor, isbn].forEach(function (el) { el.dataset.touched = '0'; limparEstado(el); });
        atualizarContadorIsbn();
        titulo.focus();
      }, 0);
    });

    // Submit: valida tudo; bloqueia apenas se inválido (servidor segue validando)
    formLivro.addEventListener('submit', function (e) {
      titulo.dataset.touched = '1';
      autor.dataset.touched = '1';
      isbn.dataset.touched = '1';
      var okTitulo = validarTitulo(true);
      var okAutor = validarAutor(true);
      var okIsbn = validarIsbn(true);
      atualizarContadorIsbn();
      if (!okTitulo || !okAutor || !okIsbn) {
        e.preventDefault();
        e.stopImmediatePropagation();
        // permite nova tentativa (o handler de loading marca submitted)
        formLivro.dataset.submitted = '0';
        var primeiroInvalido = !okTitulo ? titulo : (!okAutor ? autor : isbn);
        primeiroInvalido.focus();
      }
    });

    // Estado inicial do contador
    atualizarContadorIsbn();
  }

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

      // Não entra em loading se outro handler invalidou o submit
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
