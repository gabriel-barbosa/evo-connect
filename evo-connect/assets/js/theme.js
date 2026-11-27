/* EVO Connect – tema claro/escuro e menu do usuário. */
(function () {
	'use strict';

	var root = document.documentElement;

	document.addEventListener('click', function (e) {
		var toggle = e.target.closest('[data-evo-theme-toggle]');
		if (toggle) {
			var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
			root.setAttribute('data-theme', next);
			try { localStorage.setItem('evo-theme', next); } catch (err) {}
			document.dispatchEvent(new CustomEvent('evo:themechange', { detail: next }));
			return;
		}

		var userBtn = e.target.closest('[data-evo-user-toggle]');
		var menu = document.getElementById('evo-user-menu');
		if (userBtn && menu) {
			var open = menu.hidden;
			menu.hidden = !open;
			userBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
			return;
		}
		if (menu && !menu.hidden && !e.target.closest('.evo-user-menu')) {
			menu.hidden = true;
			var btn = document.querySelector('[data-evo-user-toggle]');
			if (btn) btn.setAttribute('aria-expanded', 'false');
		}
	});

	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') return;
		var menu = document.getElementById('evo-user-menu');
		if (menu && !menu.hidden) {
			menu.hidden = true;
			var btn = document.querySelector('[data-evo-user-toggle]');
			if (btn) { btn.setAttribute('aria-expanded', 'false'); btn.focus(); }
		}
	});
})();
