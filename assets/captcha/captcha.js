/* HexaAddOns - captcha: loads the service when needed and draws its box in every .hxa-captcha. */
(function () {
	'use strict';
	var cfg = window.hxaCaptcha;
	if (!cfg || !cfg.provider) { return; }
	var globals = { turnstile: 'turnstile', hcaptcha: 'hcaptcha', recaptcha: 'grecaptcha' };
	var loading = null;

	function api() { return window[globals[cfg.provider]]; }

	function load() {
		if (api() && api().render) { return Promise.resolve(); }
		if (!loading) {
			loading = new Promise(function (resolve, reject) {
				var s = document.createElement('script');
				s.src = cfg.src;
				s.async = true;
				s.onload = function () {
					// reCAPTCHA needs a moment before render() exists.
					var tries = 0;
					(function wait() {
						if (api() && api().render) { resolve(); } else if (tries++ < 50) { setTimeout(wait, 100); } else { reject(); }
					})();
				};
				s.onerror = reject;
				document.head.appendChild(s);
			});
		}
		return loading;
	}

	function draw(box) {
		if (box.hasAttribute('data-drawn')) { return; }
		box.setAttribute('data-drawn', '');
		load().then(function () {
			var id = api().render(box, { sitekey: cfg.key });
			box.__hxaId = id;
			var form = box.closest('form');
			if (!form) { return; }
			// A form sent without reloading needs a new answer after every try.
			function again() { try { api().reset(id); } catch (e) { /* the box is gone */ } }
			form.addEventListener('hxa:form-sent', again);
			form.addEventListener('hxa:form-invalid', again);
			form.addEventListener('hxa:form-failed', again);
		}).catch(function () {
			box.removeAttribute('data-drawn');
		});
	}

	function init() {
		var boxes = document.querySelectorAll('[data-hxa-captcha]');
		if (!boxes.length) { return; }
		if (cfg.load === 'now' || !('IntersectionObserver' in window)) {
			boxes.forEach(draw);
			return;
		}
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (e.isIntersecting) { io.unobserve(e.target); draw(e.target); }
			});
		}, { rootMargin: '200px' });
		boxes.forEach(function (b) { io.observe(b); });
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
