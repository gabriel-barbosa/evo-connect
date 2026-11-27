/**
 * EVO Connect – tempo assistido com o player do Panda Video.
 *
 * O iframe do Panda envia mensagens (postMessage) para a página, entre elas
 * "panda_timeupdate" com o tempo atual. Este script:
 *  - acumula os segundos efetivamente assistidos (sem contar saltos);
 *  - envia a posição para a API a cada 15 s, ao pausar, ao terminar e ao sair da página;
 *  - oferece "Continuar de onde parei", pedindo ao player para ir até a posição salva.
 */
(function () {
	'use strict';

	var cfg = window.EVO_CONNECT || {};
	var SEND_EVERY = 15; // segundos

	function readEvent(data) {
		if (!data) return null;
		if (typeof data === 'string') {
			try { data = JSON.parse(data); } catch (e) { return null; }
		}
		if (typeof data !== 'object') return null;
		var name = data.message || data.type || data.event || '';
		if (typeof name !== 'string' || name.indexOf('panda_') !== 0) return null;
		var t = Number(data.currentTime != null ? data.currentTime : (data.time != null ? data.time : NaN));
		var d = Number(data.duration != null ? data.duration : (data.video && data.video.duration != null ? data.video.duration : NaN));
		return { name: name, time: isFinite(t) ? t : null, duration: isFinite(d) ? d : null };
	}

	function Tracker(el) {
		this.el = el;
		this.iframe = el.querySelector('iframe');
		this.aula = parseInt(el.getAttribute('data-aula'), 10);
		this.origin = el.getAttribute('data-origin') || '';
		this.resume = parseInt(el.getAttribute('data-resume'), 10) || 0;
		this.duration = parseInt(el.getAttribute('data-duration'), 10) || 0;
		this.logged = el.getAttribute('data-logged') === '1';
		this.position = 0;
		this.lastTime = null;
		this.pendingWatched = 0;
		this.lastSentAt = 0;
		this.lastSentPos = -1;
		this.bind();
	}

	Tracker.prototype.bind = function () {
		var self = this;
		window.addEventListener('message', function (e) {
			if (self.origin && e.origin !== self.origin) return;
			if (self.iframe && e.source && e.source !== self.iframe.contentWindow) return;
			var ev = readEvent(e.data);
			if (ev) self.onEvent(ev);
		});

		document.addEventListener('visibilitychange', function () {
			if (document.visibilityState === 'hidden') self.flush(true);
		});
		window.addEventListener('pagehide', function () { self.flush(true); });

		var box = this.el.nextElementSibling;
		if (box && box.hasAttribute('data-evo-resume')) {
			this.resumeBox = box;
			var go = box.querySelector('[data-evo-resume-go]');
			var close = box.querySelector('[data-evo-resume-close]');
			if (go) go.addEventListener('click', function () { self.seek(self.resume, true); self.hideResume(); });
			if (close) close.addEventListener('click', function () { self.hideResume(); });
		}
	};

	Tracker.prototype.hideResume = function () {
		if (this.resumeBox) this.resumeBox.hidden = true;
	};

	Tracker.prototype.command = function (msg) {
		if (!this.iframe || !this.iframe.contentWindow) return;
		this.iframe.contentWindow.postMessage(msg, this.origin || '*');
	};

	/** Pede ao player para ir até um ponto do vídeo. */
	Tracker.prototype.seek = function (seconds, play) {
		this.command({ type: 'currentTime', parameter: seconds });
		if (play) this.command({ type: 'play' });
		this.lastTime = seconds;
	};

	Tracker.prototype.onEvent = function (ev) {
		if (ev.duration && ev.duration > 0) this.duration = Math.round(ev.duration);

		switch (ev.name) {
			case 'panda_timeupdate':
				if (ev.time == null) return;
				if (this.lastTime != null) {
					var delta = ev.time - this.lastTime;
					// Avanço natural (até 2 s entre eventos, considerando velocidade 2x). Saltos não contam.
					if (delta > 0 && delta <= 2.5) this.pendingWatched += delta;
				}
				this.lastTime = ev.time;
				this.position = ev.time;
				if (this.position > 5) this.hideResume();
				if (Date.now() - this.lastSentAt >= SEND_EVERY * 1000) this.flush(false);
				break;
			case 'panda_pause':
				this.flush(false);
				break;
			case 'panda_ended':
				if (this.duration) this.position = this.duration;
				this.flush(false);
				break;
			case 'panda_seeked':
				if (ev.time != null) { this.lastTime = ev.time; this.position = ev.time; }
				break;
		}
	};

	Tracker.prototype.payload = function () {
		return {
			aula: this.aula,
			posicao: Math.floor(this.position),
			duracao: Math.round(this.duration || 0),
			assistido: Math.round(this.pendingWatched)
		};
	};

	Tracker.prototype.flush = function (leaving) {
		if (!this.logged || !cfg.rest) return;
		var pos = Math.floor(this.position);
		if (pos === this.lastSentPos && this.pendingWatched < 1) return;
		var body = this.payload();
		this.lastSentAt = Date.now();
		this.lastSentPos = pos;
		this.pendingWatched = 0;

		var url = cfg.rest + 'progresso';
		if (leaving && navigator.sendBeacon) {
			var beaconUrl = url + (url.indexOf('?') > -1 ? '&' : '?') + '_wpnonce=' + encodeURIComponent(cfg.nonce);
			navigator.sendBeacon(beaconUrl, new Blob([JSON.stringify(body)], { type: 'application/json' }));
			return;
		}
		fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			keepalive: !!leaving,
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
			body: JSON.stringify(body)
		}).catch(function () { /* nova tentativa no próximo envio */ });
	};

	function boot() {
		var nodes = document.querySelectorAll('[data-evo-player]');
		for (var i = 0; i < nodes.length; i++) new Tracker(nodes[i]);
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
	else boot();
})();
