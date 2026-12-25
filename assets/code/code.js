/* HexaAddOns - code that waits for the consent given in the cookie banner. */
(function () {
	'use strict';
	var waiting = Array.prototype.slice.call(document.querySelectorAll('script[data-hxa-code]'));

	/* Put the elements into the page one by one: a script that needs an earlier file waits until it is loaded. */
	function run(nodes) {
		var node = nodes.shift();
		if (!node) { return; }
		var next = function () { run(nodes); };
		if (node.nodeName !== 'SCRIPT') {
			(/^(META|LINK|STYLE)$/.test(node.nodeName) ? document.head : document.body).appendChild(node);
			next();
			return;
		}
		var script = document.createElement('script');
		Array.prototype.forEach.call(node.attributes, function (a) { script.setAttribute(a.name, a.value); });
		script.text = node.text;
		var wait = node.hasAttribute('src') && !node.hasAttribute('async');
		if (wait) { script.onload = script.onerror = next; }
		document.head.appendChild(script);
		if (!wait) { next(); }
	}

	function check() {
		waiting = waiting.filter(function (data) {
			if (!window.hxaConsent || !window.hxaConsent.has(data.getAttribute('data-hxa-code'))) { return true; }
			var box = document.createElement('template');
			box.innerHTML = JSON.parse(data.textContent);
			run(Array.prototype.slice.call(box.content.childNodes));
			return false;
		});
	}
	document.addEventListener('hxa:consent', check);
	check();
})();
