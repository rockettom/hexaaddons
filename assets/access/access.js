/* HexaAddOns - accessibility check. Examines the canvas of the HexaBuilder editor or the page being viewed. */
(function () {
	'use strict';
	var A = window.hxaAccess, S = A.s, SHOW = 6;
	var HIDDEN = 'script,style,noscript,template,svg,#wpadminbar,[data-hxa-access],.hxb-ed-empty-state';
	var FIELDS = 'input:not([type=hidden]):not([type=submit]):not([type=button]):not([type=reset]):not([type=image]),select,textarea';

	// ---- Colours ----
	var pen, seen = {};
	/** Any CSS colour as [r, g, b, alpha 0-1]. */
	function rgba(css) {
		if (!seen[css]) {
			if (!pen) {
				var c = document.createElement('canvas');
				c.width = c.height = 1;
				pen = c.getContext('2d', { willReadFrequently: true });
			}
			pen.clearRect(0, 0, 1, 1);
			pen.fillStyle = '#000';
			pen.fillStyle = css;
			pen.fillRect(0, 0, 1, 1);
			var d = pen.getImageData(0, 0, 1, 1).data;
			seen[css] = [d[0], d[1], d[2], d[3] / 255];
		}
		return seen[css];
	}
	function over(top, below) {
		var a = top[3];
		return [0, 1, 2].map(function (i) { return top[i] * a + below[i] * (1 - a); }).concat(1);
	}
	function light(c) {
		var v = c.slice(0, 3).map(function (n) {
			n /= 255;
			return n <= 0.04045 ? n / 12.92 : Math.pow((n + 0.055) / 1.055, 2.4);
		});
		return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
	}
	function ratio(a, b) {
		var x = light(a), y = light(b);
		return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
	}

	function style(el) { return el.ownerDocument.defaultView.getComputedStyle(el); }
	function visible(el) {
		return !el.closest('[aria-hidden="true"],[hidden],[inert]') && (el.checkVisibility ? el.checkVisibility({ visibilityProperty: true, opacityProperty: false }) : el.getClientRects().length > 0);
	}

	/** Background behind an element: a colour, or null when a picture or a gradient is there. */
	function behind(el) {
		var layers = [], base = [255, 255, 255, 1];
		for (var n = el; n && n.nodeType === 1; n = n.parentElement) {
			var s = style(n), c = rgba(s.backgroundColor);
			if (s.backgroundImage !== 'none') { return null; }
			if (c[3] > 0) { layers.push(c); }
			if (c[3] === 1) { break; }
		}
		while (layers.length) { base = over(layers.pop(), base); }
		return base;
	}
	/** A picture or film that lies under the text without being its parent. */
	function onMedia(el, media) {
		var r = el.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2;
		return media.some(function (m) { return !el.contains(m.el) && x > m.r.left && x < m.r.right && y > m.r.top && y < m.r.bottom; });
	}
	function opacity(el) {
		var o = 1;
		for (var n = el; n && n.nodeType === 1; n = n.parentElement) { o *= parseFloat(style(n).opacity); }
		return o;
	}

	// ---- Names ----
	function words(s) { return String(s || '').replace(/\s+/g, ' ').trim(); }
	function name(el) {
		var by = (el.getAttribute('aria-labelledby') || '').split(/\s+/).map(function (id) {
			var t = id && el.ownerDocument.getElementById(id);
			return t ? t.textContent : '';
		}).join(' ');
		var text = words(by) || words(el.getAttribute('aria-label'));
		if (text) { return text; }
		var copy = el.cloneNode(true);
		copy.querySelectorAll('script,style,[aria-hidden="true"]').forEach(function (x) { x.remove(); });
		copy.querySelectorAll('img').forEach(function (x) { x.replaceWith(' ' + (x.getAttribute('aria-label') || x.alt || x.title || '') + ' '); });
		copy.querySelectorAll('[aria-label]').forEach(function (x) { x.textContent = ' ' + x.getAttribute('aria-label') + ' '; });
		return words(copy.textContent) || words(el.getAttribute('title'));
	}

	/** @return {{level: string, text: string, el: ?Element, what: string}[]} */
	function check(doc, root) {
		var found = [];
		function add(level, text, el, what) { found.push({ level: level, text: text, el: el || null, what: words(what).slice(0, 80) }); }
		function all(sel) {
			return Array.prototype.filter.call(root.querySelectorAll(sel), function (el) { return !el.closest('#wpadminbar,[data-hxa-access]') && visible(el); });
		}

		// Text and its background.
		var media = all('img,video,canvas,iframe').map(function (el) { return { el: el, r: el.getBoundingClientRect() }; }).filter(function (m) { return m.r.width > 80 && m.r.height > 40; });
		var walker = doc.createTreeWalker(root, 4), done = new Set(), node;
		while ((node = walker.nextNode())) {
			var el = node.parentElement;
			if (!words(node.data) || !el || done.has(el) || el.closest(HIDDEN)) { continue; }
			done.add(el);
			if (!visible(el) || el.closest('[disabled],[aria-disabled="true"]')) { continue; }
			var box = el.getBoundingClientRect(), css = style(el), o = opacity(el);
			if (box.width < 3 || box.height < 3 || o < 0.1 || css.webkitTextFillColor === 'rgba(0, 0, 0, 0)') { continue; } // Hidden for the eyes, not shown yet, or a gradient in the letters.
			var size = parseFloat(css.fontSize), big = size >= 24 || (size >= 18.66 && parseInt(css.fontWeight, 10) >= 700);
			var back = onMedia(el, media) ? null : behind(el);
			if (!back) { add('hint', S.picture, el, node.data); continue; }
			var ink = rgba(css.color).slice();
			ink[3] *= o;
			var r = ratio(over(ink, back), back), need = big ? 3 : 4.5;
			if (r < need - 0.005) { add('error', S.contrast.replace('%1$s', (Math.floor(r * 10) / 10).toLocaleString()).replace('%2$s', need.toLocaleString()), el, node.data); }
		}

		// Pictures.
		all('img,[role="img"]').forEach(function (el) {
			var img = el.tagName === 'IMG', alt = img ? el.getAttribute('alt') : name(el);
			var file = img ? decodeURIComponent((el.currentSrc || el.src || '').split(/[?#]/)[0].split('/').pop().slice(0, 200).replace(/%(?![0-9a-f]{2})/gi, '')) : '';
			if (words(el.getAttribute('aria-label')) || (img && el.getAttribute('role') === 'presentation')) { return; }
			if (alt === null || (!img && !alt)) { add('error', S.alt, el, file || el.className); }
			else if (!words(alt)) { if (!el.closest('a,button')) { add('hint', S.altempty, el, file); } }
			else if (/\.(jpe?g|png|gif|webp|avif|svg)$/i.test(alt) || /^(img|dsc|dscn|image|photo|screenshot)[-_ ]?\d+/i.test(alt)) { add('error', S.altfile, el, alt); }
		});

		// Headings.
		var last = 0, main = 0;
		all('h1,h2,h3,h4,h5,h6,[role="heading"]').forEach(function (el) {
			var level = parseInt(el.getAttribute('aria-level') || el.tagName.slice(1), 10) || 2, text = name(el);
			if (!text) { add('error', S.headless, el, 'H' + level); return; }
			if (level === 1 && ++main === 2) { add('hint', S.h1many, el, text); }
			if (last && level > last + 1) { add('error', S.skip.replace('%1$s', last).replace('%2$s', level), el, text); }
			last = level;
		});

		// Links, buttons, fields.
		all('a[href],[role="link"]').forEach(function (el) {
			var text = name(el);
			if (!text) { add('error', S.link, el, el.getAttribute('href')); }
			else if (A.vague.indexOf(text.toLowerCase().replace(/[\s.…»›→>]+$/, '')) > -1) { add('hint', S.vague, el, text); }
		});
		all('button,[role="button"],input[type="submit"],input[type="button"],input[type="image"]').forEach(function (el) {
			var text = el.tagName === 'INPUT' ? words(el.getAttribute('aria-label') || el.alt || el.value || el.title) || (el.type === 'submit' ? '-' : '') : name(el);
			if (!text) { add('error', S.button, el, el.className); }
		});
		all(FIELDS).forEach(function (el) {
			var label = Array.prototype.some.call(el.labels || [], function (l) { return !!name(l) || !!words(l.textContent); });
			if (!label && !words(el.getAttribute('aria-label')) && !el.getAttribute('aria-labelledby') && !words(el.title)) { add('error', S.field, el, el.placeholder || el.name || el.type); }
		});

		all('iframe').forEach(function (el) { if (!words(el.title) && !words(el.getAttribute('aria-label'))) { add('error', S.frame, el, el.src); } });
		all('video').forEach(function (el) { if (!el.muted && !el.querySelector('track[kind="captions"],track[kind="subtitles"],track:not([kind])')) { add('hint', S.video, el, (el.currentSrc || '').split('/').pop()); } });
		all('table').forEach(function (el) { if (!el.querySelector('th') && el.rows.length > 1 && el.getAttribute('role') !== 'presentation') { add('hint', S.table, el, el.textContent); } });
		all('[tabindex]').forEach(function (el) { if (el.tabIndex > 0) { add('error', S.tab, el, name(el) || el.className); } });

		if (!A.editor) {
			var view = doc.querySelector('meta[name="viewport"]'), v = view ? view.content.replace(/\s/g, '') : '', max = /maximum-scale=([\d.]+)/.exec(v);
			if (!main) { add('error', S.h1none); }
			if (!words(doc.documentElement.lang)) { add('error', S.lang); }
			if (/user-scalable=(no|0)/.test(v) || (max && parseFloat(max[1]) < 2)) { add('error', S.zoom); }
		}
		return found;
	}
	window.hxaAccessCheck = check;

	// ---- Panel ----
	var host, box, body, mark;
	function tag(t, props, kids) {
		var e = Object.assign(document.createElement(t), props || {});
		(kids || []).forEach(function (k) { e.appendChild(k); });
		return e;
	}
	function area() {
		if (!A.editor) { return { doc: document, root: document.body }; }
		var f = document.querySelector('.hxb-frame iframe'), d = f && f.contentDocument, r = d && d.getElementById('root');
		return r ? { doc: d, root: r } : null;
	}
	function unmark() {
		if (mark) { mark.el.style.outline = mark.old; mark.el.style.outlineOffset = mark.off; mark = null; }
	}
	function go(el) {
		unmark();
		el.scrollIntoView({ block: 'center', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
		var node = A.editor && el.closest('[data-hxb-id]');
		if (node) { node.click(); return; }
		mark = { el: el, old: el.style.outline, off: el.style.outlineOffset };
		el.style.outline = '3px solid #d63638';
		el.style.outlineOffset = '2px';
	}
	function list(level, found) {
		var groups = {}, items = found.filter(function (f) { return f.level === level; });
		if (!items.length) { return []; }
		items.forEach(function (f) { (groups[f.text] = groups[f.text] || []).push(f); });
		return [
			tag('h3', { textContent: S[level] + ' (' + items.length + ')' }),
			tag('ul', {}, Object.keys(groups).map(function (text) {
				var g = groups[text], li = tag('li', {}, [tag('p', { textContent: text })]);
				g.slice(0, SHOW).forEach(function (f) {
					if (!f.el) { return; }
					var b = tag('button', { type: 'button', className: 'w', textContent: f.what || f.el.tagName.toLowerCase() });
					b.addEventListener('click', function () { go(f.el); });
					li.appendChild(b);
				});
				if (g.length > SHOW) { li.appendChild(tag('p', { className: 'r', textContent: S.rest.replace('%s', g.length - SHOW) })); }
				return li;
			}))
		];
	}
	function run() {
		unmark();
		var a = area(), found = a ? check(a.doc, a.root) : [];
		body.textContent = '';
		var parts = list('error', found).concat(list('hint', found));
		if (!found.length) { parts = [tag('p', { className: 'ok', textContent: a && words(a.root.textContent) ? S.none : S.empty })]; }
		parts.concat(tag('p', { className: 'n', textContent: S.note })).forEach(function (e) { body.appendChild(e); });
	}
	function open() {
		if (!host) {
			host = tag('div');
			host.setAttribute('data-hxa-access', '');
			var shadow = host.attachShadow({ mode: 'open' });
			var again = tag('button', { type: 'button', textContent: S.again }), x = tag('button', { type: 'button', className: 'x', textContent: '✕' });
			x.setAttribute('aria-label', S.close);
			body = tag('div', { className: 'b' });
			body.setAttribute('role', 'status');
			box = tag('section', { className: A.editor ? 'p e' : 'p', tabIndex: -1 }, [tag('header', {}, [tag('h2', { textContent: S.title }), again, x]), body]);
			box.setAttribute('aria-label', S.title);
			shadow.appendChild(tag('style', { textContent: A.css }));
			shadow.appendChild(box);
			again.addEventListener('click', run);
			x.addEventListener('click', close);
			// Keys pressed here must not reach the shortcuts of the editor.
			host.addEventListener('keydown', function (e) { e.stopPropagation(); if (e.key === 'Escape') { close(); } });
		}
		document.body.appendChild(host);
		run();
		box.focus();
	}
	function close() { unmark(); host.remove(); }

	if (A.editor) { document.addEventListener('hxa-access-open', open); }
	else if (document.readyState === 'complete') { setTimeout(open, 600); }
	else { window.addEventListener('load', function () { setTimeout(open, 600); }); }
})();
