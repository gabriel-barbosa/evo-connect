/**
 * EVO Connect – catálogo (filtros sem recarregar), Minha lista e o campo
 * molecular do destaque.
 */
(function () {
	'use strict';

	var cfg = window.EVO_CONNECT || {};

	function api(path, opts) {
		opts = opts || {};
		opts.credentials = 'same-origin';
		opts.headers = Object.assign({ 'X-WP-Nonce': cfg.nonce }, opts.headers || {});
		return fetch(cfg.rest + path, opts).then(function (r) {
			if (!r.ok) throw new Error('HTTP ' + r.status);
			return r.json();
		});
	}

	function countLabel(n) {
		var i = cfg.i18n || {};
		return n === 1 ? (i.aula || '1 aula') : (i.aulas || '%d aulas').replace('%d', n);
	}

	/* ---------------- Catálogo ---------------- */

	function Catalog(root) {
		this.root = root;
		this.form = root.querySelector('form');
		this.results = root.querySelector('[data-evo-results]');
		this.count = root.querySelector('[data-evo-count]');
		this.more = root.querySelector('[data-evo-more]');
		this.clear = root.querySelector('[data-evo-clear]');
		this.title = root.querySelector('.evo-row-head h2');
		this.timer = null;
		this.seq = 0;
		this.bind();
	}

	Catalog.prototype.params = function (page) {
		var fd = new FormData(this.form);
		var p = new URLSearchParams();
		fd.forEach(function (v, k) { if (String(v).trim() !== '') p.set(k, String(v).trim()); });
		if (page && page > 1) p.set('pagina', page);
		return p;
	};

	Catalog.prototype.bind = function () {
		var self = this;
		this.form.addEventListener('submit', function (e) { e.preventDefault(); self.load(1, false); });
		this.form.addEventListener('change', function (e) {
			if (e.target.tagName === 'SELECT') e.target.classList.toggle('is-active', !!e.target.value);
			self.load(1, false);
		});
		var q = this.form.querySelector('input[type=search]');
		if (q) q.addEventListener('input', function () {
			clearTimeout(self.timer);
			self.timer = setTimeout(function () { self.load(1, false); }, 250);
		});
		if (this.clear) this.clear.addEventListener('click', function (e) {
			e.preventDefault();
			self.form.reset();
			Array.prototype.forEach.call(self.form.querySelectorAll('select'), function (s) { s.value = ''; s.classList.remove('is-active'); });
			if (q) q.value = '';
			self.load(1, false);
		});
		if (this.more) this.more.addEventListener('click', function () {
			self.load(parseInt(self.more.getAttribute('data-page'), 10) + 1, true);
		});
		window.addEventListener('popstate', function () { window.location.reload(); });
	};

	Catalog.prototype.load = function (page, append) {
		var self = this;
		var params = this.params(page);
		var seq = ++this.seq;
		var hasFilters = Array.from(params.keys()).some(function (k) { return k !== 'pagina'; });

		var url = new URL(window.location.href);
		url.search = this.params(1).toString();
		history.replaceState(null, '', url.toString());

		this.root.classList.add('is-loading');
		api('aulas?' + params.toString(), { method: 'GET' }).then(function (data) {
			if (seq !== self.seq) return;
			var empty = '<p class="evo-empty">' + ((cfg.i18n && cfg.i18n.semResult) || '') + '</p>';
			if (append) {
				var grid = self.results.querySelector('.evo-grid');
				if (grid) grid.insertAdjacentHTML('beforeend', data.html);
			} else {
				self.results.innerHTML = data.html ? '<div class="evo-grid">' + data.html + '</div>' : empty;
			}
			if (self.count) self.count.textContent = countLabel(data.total);
			if (self.title) self.title.textContent = hasFilters ? 'Resultados' : 'Todas as aulas';
			if (self.clear) self.clear.hidden = !hasFilters;
			if (self.more) {
				self.more.setAttribute('data-page', data.pagina);
				self.more.hidden = data.pagina >= data.paginas;
			}
		}).catch(function () {
			if (seq !== self.seq) return;
			self.results.innerHTML = '<p class="evo-empty">' + ((cfg.i18n && cfg.i18n.erro) || '') + '</p>';
		}).then(function () {
			if (seq === self.seq) self.root.classList.remove('is-loading');
		});
	};

	/* ---------------- Minha lista ---------------- */

	var ICON_PLUS = '<svg class="evo-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';
	var ICON_CHECK = '<svg class="evo-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-evo-save]');
		if (!btn) return;
		e.preventDefault();
		btn.disabled = true;
		api('minha-lista', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ aula: parseInt(btn.getAttribute('data-evo-save'), 10) })
		}).then(function (r) {
			btn.setAttribute('aria-pressed', r.salvo ? 'true' : 'false');
			btn.innerHTML = (r.salvo ? ICON_CHECK : ICON_PLUS) + '<span>' + (r.salvo ? cfg.i18n.salvo : cfg.i18n.salvar) + '</span>';
		}).catch(function () {}).then(function () { btn.disabled = false; });
	});

	/* ---------------- Campo molecular do destaque ---------------- */

	function molecules(c) {
		var x = c.getContext('2d');
		if (!x) return;
		var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var W, H, P = [], line, dot;
		function colors() {
			var cs = getComputedStyle(c);
			line = (cs.getPropertyValue('--evo-mol-line') || '63,95,146').trim();
			dot = (cs.getPropertyValue('--evo-mol-dot') || 'rgba(63,95,146,.55)').trim();
		}
		function size() {
			var r = c.getBoundingClientRect(), d = window.devicePixelRatio || 1;
			W = r.width; H = r.height;
			c.width = W * d; c.height = H * d;
			x.setTransform(d, 0, 0, d, 0, 0);
			var n = Math.min(90, Math.round(W * H / 9000));
			P = [];
			for (var i = 0; i < n; i++) P.push({ x: Math.random() * W, y: Math.random() * H, vx: (Math.random() - .5) * .25, vy: (Math.random() - .5) * .25, r: 1 + Math.random() * 2.4 });
			colors();
		}
		function draw() {
			x.clearRect(0, 0, W, H);
			var i, j, a, b, d;
			for (i = 0; i < P.length; i++) {
				a = P[i];
				if (!reduce) { a.x += a.vx; a.y += a.vy; if (a.x < 0 || a.x > W) a.vx *= -1; if (a.y < 0 || a.y > H) a.vy *= -1; }
			}
			x.lineWidth = 1;
			for (i = 0; i < P.length; i++) for (j = i + 1; j < P.length; j++) {
				a = P[i]; b = P[j]; d = Math.hypot(a.x - b.x, a.y - b.y);
				if (d < 120) { x.strokeStyle = 'rgba(' + line + ',' + ((1 - d / 120) * .35) + ')'; x.beginPath(); x.moveTo(a.x, a.y); x.lineTo(b.x, b.y); x.stroke(); }
			}
			x.fillStyle = dot;
			for (i = 0; i < P.length; i++) { a = P[i]; x.beginPath(); x.arc(a.x, a.y, a.r, 0, 7); x.fill(); }
			if (!reduce && !document.hidden) requestAnimationFrame(draw);
		}
		size(); draw();
		window.addEventListener('resize', function () { size(); if (reduce) draw(); });
		document.addEventListener('visibilitychange', function () { if (!document.hidden && !reduce) draw(); });
		document.addEventListener('evo:themechange', function () { colors(); if (reduce) draw(); });
	}

	/* ---------------- Slider de destaques ---------------- */

	function heroSlider(root) {
		var slides = root.querySelectorAll('[data-evo-slide]');
		if (slides.length < 2) return;
		var dots = root.querySelectorAll('[data-evo-hero-dot]');
		var pauseBtn = root.querySelector('[data-evo-hero-pause]');
		var seconds = parseInt(root.getAttribute('data-autoplay'), 10) || 0;
		var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var current = 0, timer = null, userPaused = reduce, hover = false;

		function go(i) {
			current = (i + slides.length) % slides.length;
			Array.prototype.forEach.call(slides, function (s, n) {
				var on = n === current;
				s.classList.toggle('is-active', on);
				s.setAttribute('aria-hidden', on ? 'false' : 'true');
				Array.prototype.forEach.call(s.querySelectorAll('a, button'), function (el) {
					if (on) el.removeAttribute('tabindex'); else el.setAttribute('tabindex', '-1');
				});
			});
			Array.prototype.forEach.call(dots, function (d, n) {
				d.classList.toggle('is-active', n === current);
				d.setAttribute('aria-selected', n === current ? 'true' : 'false');
			});
			restart();
		}
		function restart() {
			clearTimeout(timer);
			root.style.setProperty('--evo-hero-ms', (seconds * 1000) + 'ms');
			root.classList.remove('is-timing');
			if (!seconds || userPaused || hover || document.hidden) return;
			void root.offsetWidth; // reinicia a animação da barrinha
			root.classList.add('is-timing');
			timer = setTimeout(function () { go(current + 1); }, seconds * 1000);
		}

		root.addEventListener('click', function (e) {
			if (e.target.closest('[data-evo-hero-next]')) go(current + 1);
			else if (e.target.closest('[data-evo-hero-prev]')) go(current - 1);
			else if (e.target.closest('[data-evo-hero-dot]')) go(parseInt(e.target.closest('[data-evo-hero-dot]').getAttribute('data-evo-hero-dot'), 10));
			else if (e.target.closest('[data-evo-hero-pause]')) {
				userPaused = !userPaused;
				pauseBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
				pauseBtn.setAttribute('aria-label', userPaused ? 'Retomar troca automática' : 'Pausar troca automática');
				root.classList.toggle('is-paused', userPaused);
				restart();
			}
		});
		root.addEventListener('mouseenter', function () { hover = true; restart(); });
		root.addEventListener('mouseleave', function () { hover = false; restart(); });
		root.addEventListener('focusin', function () { hover = true; restart(); });
		root.addEventListener('focusout', function (e) { if (!root.contains(e.relatedTarget)) { hover = false; restart(); } });
		root.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') go(current + 1);
			if (e.key === 'ArrowLeft') go(current - 1);
		});
		document.addEventListener('visibilitychange', restart);

		var startX = null;
		root.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
		root.addEventListener('touchend', function (e) {
			if (startX === null) return;
			var dx = e.changedTouches[0].clientX - startX;
			if (Math.abs(dx) > 50) go(current + (dx < 0 ? 1 : -1));
			startX = null;
		});

		if (pauseBtn && reduce) { pauseBtn.setAttribute('aria-pressed', 'true'); root.classList.add('is-paused'); }
		restart();
	}

	/* ---------------- Zoom do chart do procedimento ---------------- */

	document.addEventListener('click', function (e) {
		var open = e.target.closest('[data-evo-zoom]');
		var dlg = document.querySelector('[data-evo-zoom-dialog]');
		if (open && dlg && dlg.showModal) {
			var img = dlg.querySelector('img');
			img.src = open.getAttribute('data-evo-zoom');
			img.alt = (open.querySelector('img') || {}).alt || '';
			dlg.showModal();
			return;
		}
		if (dlg && dlg.open && (e.target.closest('[data-evo-zoom-close]') || e.target === dlg)) dlg.close();
	});

	/* ---------------- Página da aula: "Ler mais" e navegação ---------------- */

	document.addEventListener('click', function (e) {
		var t = e.target.closest('[data-evo-lead-toggle]');
		if (!t) return;
		var box = t.closest('[data-evo-lead]');
		var full = box.querySelector('.evo-aula-full');
		var open = full.hidden;
		full.hidden = !open;
		box.classList.toggle('is-open', open);
		t.textContent = open ? 'Ler menos' : 'Ler mais';
		t.setAttribute('aria-expanded', open ? 'true' : 'false');
	});

	function pageNav(nav) {
		var links = nav.querySelectorAll('a');
		var secs = Array.prototype.map.call(links, function (a) { return document.getElementById(a.getAttribute('href').slice(1)); });
		function update() {
			var y = window.scrollY + 160, cur = -1;
			secs.forEach(function (s, i) { if (s && s.getBoundingClientRect().top + window.scrollY <= y) cur = i; });
			Array.prototype.forEach.call(links, function (a, i) { a.classList.toggle('is-active', i === cur); });
			if (cur > -1 && links[cur].scrollIntoView && nav.scrollWidth > nav.clientWidth) {
				var inner = links[cur].parentNode;
				inner.scrollLeft = links[cur].offsetLeft - 16;
			}
		}
		window.addEventListener('scroll', update, { passive: true });
		update();
	}

	function boot() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-evo-catalog]'), function (el) { new Catalog(el); });
		Array.prototype.forEach.call(document.querySelectorAll('[data-evo-molecules]'), molecules);
		Array.prototype.forEach.call(document.querySelectorAll('[data-evo-hero]'), heroSlider);
		Array.prototype.forEach.call(document.querySelectorAll('[data-evo-pagenav]'), pageNav);
		// Lista de episódios abre rolada até a aula atual.
		Array.prototype.forEach.call(document.querySelectorAll('[data-evo-eps]'), function (rail) {
			var cur = rail.querySelector('.is-current');
			if (cur) rail.scrollLeft = Math.max(0, cur.offsetLeft - rail.offsetLeft - 24);
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
	else boot();
})();
