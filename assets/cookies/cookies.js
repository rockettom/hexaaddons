/* HexaAddOns - cookie banner. For other scripts:
 *   window.hxaConsent.has('a')            - p: preferences, a: statistics, m: marketing
 *   document event "hxa:consent"          - detail { p, a, m }, after every choice and on load when a choice exists */
(function () {
	'use strict';
	var box = document.getElementById('hxa-cookies');
	if (!box) { return; }
	var dialog = box.querySelector('.hxa-ck__box');
	var cats = box.querySelector('.hxa-ck__cats');
	var reopen = document.querySelector('[data-hxa-ck-reopen]');
	var openBtn = box.querySelector('[data-hxa-ck="open"]');
	var saveBtn = box.querySelector('[data-hxa-ck="save"]');
	var KEYS = ['p', 'a', 'm'];
	// Cookies left by the usual tools; removed when a consent is withdrawn.
	var TRACES = { p: [], a: ['_ga', '_gid', '_gat', '_clck', '_clsk', '_hj', '_pk_'], m: ['_fbp', '_fbc', '_gcl_', '_ttp', '_pin_', '_uet'] };
	var lastFocus = null;

	function read() {
		var m = document.cookie.match(/(?:^|; )hxa_consent=1\.(\d+)\.([01])([01])([01])\./);
		return m && m[1] === box.getAttribute('data-rev') ? { p: m[2] === '1', a: m[3] === '1', m: m[4] === '1' } : null;
	}
	function clearTraces(key) {
		var hosts = [''], parts = location.hostname.split('.');
		while (parts.length > 1) { hosts.push('; domain=.' + parts.join('.')); parts.shift(); }
		document.cookie.split('; ').forEach(function (c) {
			var name = c.split('=')[0];
			if (!TRACES[key].some(function (t) { return name.indexOf(t) === 0; })) { return; }
			hosts.forEach(function (h) { document.cookie = name + '=; path=/; max-age=0' + h; });
		});
	}
	function announce(c, stored) {
		if (window.hxaConsentMode && !stored) {
			var v = function (k) { return c[k] ? 'granted' : 'denied'; };
			window.gtag('consent', 'update', window.hxaConsentMode(v('p'), v('a'), v('m')));
		}
		if (window.hxaGoogle && (c.a || c.m)) { window.hxaGoogle(); }
		if (typeof window.wp_set_consent === 'function') {
			window.wp_set_consent('functional', 'allow');
			window.wp_set_consent('preferences', c.p ? 'allow' : 'deny');
			window.wp_set_consent('statistics', c.a ? 'allow' : 'deny');
			window.wp_set_consent('marketing', c.m ? 'allow' : 'deny');
		}
		if (window.dataLayer) { window.dataLayer.push({ event: 'hxa_consent', hxa_preferences: c.p, hxa_statistics: c.a, hxa_marketing: c.m }); }
		document.dispatchEvent(new CustomEvent('hxa:consent', { detail: c }));
	}
	function store(c) {
		var before = read();
		var bits = KEYS.map(function (k) { return c[k] ? '1' : '0'; }).join('');
		document.cookie = 'hxa_consent=1.' + box.getAttribute('data-rev') + '.' + bits + '.' + Math.floor(Date.now() / 1000) +
			'; path=/; max-age=' + (86400 * box.getAttribute('data-days')) + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
		hide();
		announce(c, false);
		var withdrawn = before ? KEYS.filter(function (k) { return before[k] && !c[k]; }) : [];
		if (withdrawn.length) {
			withdrawn.forEach(clearTraces);
			location.reload(); // scripts that already run can only be stopped by loading the page again
		}
	}
	function details(open) {
		if (!openBtn) { return; }
		cats.hidden = !open;
		openBtn.hidden = open;
		saveBtn.hidden = !open;
		openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
	}
	function show(byUser) {
		var c = read() || {};
		box.querySelectorAll('[data-cat]').forEach(function (i) { i.checked = !!c[i.getAttribute('data-cat')]; });
		details(!!byUser);
		box.hidden = false;
		if (reopen) { reopen.hidden = true; }
		if (byUser) { lastFocus = document.activeElement; }
		if (byUser || box.classList.contains('hxa-ck--center')) { dialog.focus({ preventScroll: true }); }
	}
	function hide() {
		var inside = box.contains(document.activeElement);
		box.hidden = true;
		if (reopen) { reopen.hidden = false; }
		if (inside) {
			var to = lastFocus && document.contains(lastFocus) && lastFocus !== document.body ? lastFocus : reopen;
			if (to) { to.focus({ preventScroll: true }); }
		}
	}

	box.addEventListener('click', function (e) {
		var b = e.target.closest('[data-hxa-ck]');
		if (!b) { return; }
		var what = b.getAttribute('data-hxa-ck');
		if (what === 'open') {
			details(true);
			var first = cats.querySelector('[data-cat]');
			if (first) { first.focus(); }
			return;
		}
		var c = { p: false, a: false, m: false };
		box.querySelectorAll('[data-cat]').forEach(function (i) {
			c[i.getAttribute('data-cat')] = what === 'all' || (what === 'save' && i.checked);
		});
		store(c);
	});
	box.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && read()) { hide(); return; }
		if (e.key !== 'Tab' || !box.classList.contains('hxa-ck--center')) { return; }
		var all = Array.prototype.filter.call(box.querySelectorAll('a[href],button,input:not([disabled])'), function (el) { return el.offsetParent !== null; });
		var first = all[0], last = all[all.length - 1];
		if (e.shiftKey && (document.activeElement === first || document.activeElement === dialog)) { e.preventDefault(); last.focus(); }
		else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
	});
	document.addEventListener('click', function (e) {
		var t = e.target.closest && e.target.closest('[data-hxa-ck-reopen],a[href$="#hexa-cookies"]');
		if (t) { e.preventDefault(); show(true); }
	});

	window.hxaConsent = { has: function (k) { var c = read(); return !!(c && c[k]); }, open: function () { show(true); } };
	var now = read();
	if (now) {
		if (reopen) { reopen.hidden = false; }
		announce(now, true);
	} else {
		show(false);
	}
})();
