/* EVO Connect – formulários de conta: máscaras, mostrar senha, colaborador. */
(function () {
	'use strict';

	var cfg = window.EVO_ACCOUNT || {};

	function digits(v) { return String(v || '').replace(/\D/g, ''); }

	var masks = {
		documento: function (v) {
			var d = digits(v).slice(0, 14);
			if (d.length <= 11) {
				return d.replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2');
			}
			return d.replace(/^(\d{2})(\d)/, '$1.$2').replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3').replace(/\.(\d{3})(\d)/, '.$1/$2').replace(/(\d{4})(\d{1,2})$/, '$1-$2');
		},
		telefone: function (v) {
			var d = digits(v).slice(0, 11);
			if (d.length <= 2) return d ? '(' + d : '';
			if (d.length <= 6) return '(' + d.slice(0, 2) + ') ' + d.slice(2);
			if (d.length <= 10) return '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6);
			return '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7);
		}
	};

	document.addEventListener('input', function (e) {
		var type = e.target.getAttribute && e.target.getAttribute('data-evo-mask');
		if (type && masks[type]) e.target.value = masks[type](e.target.value);
	});

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-evo-pass-toggle]');
		if (!btn) return;
		var input = btn.parentNode.querySelector('input');
		var show = input.type === 'password';
		input.type = show ? 'text' : 'password';
		btn.textContent = show ? 'Ocultar' : 'Mostrar';
		btn.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');
	});

	/* Cadastro: e-mail corporativo dispensa CPF/CNPJ. */
	var form = document.querySelector('[data-evo-cadastro]');
	if (form) {
		var email = form.querySelector('input[name=email]');
		var docField = form.querySelector('[data-evo-doc-field]');
		var hint = form.querySelector('[data-evo-colab-hint]');
		var domains = (cfg.colabDomains || []).map(function (d) { return String(d).toLowerCase(); });
		var update = function () {
			var dom = String(email.value || '').toLowerCase().split('@')[1] || '';
			var colab = dom && domains.indexOf(dom.trim()) > -1;
			if (docField) docField.hidden = colab;
			if (hint) hint.hidden = !colab;
		};
		email.addEventListener('input', update);
		update();
		Array.prototype.forEach.call(form.querySelectorAll('[data-evo-mask]'), function (el) {
			var t = el.getAttribute('data-evo-mask');
			if (el.value && masks[t]) el.value = masks[t](el.value);
		});
	}
})();
