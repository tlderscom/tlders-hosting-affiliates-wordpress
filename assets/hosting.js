/* TLDers Hosting Affiliates: client-side filter/sort for [tlders_hosts] and coupon copy buttons. */
(function () {
	'use strict';

	function num(el, key, fallback) {
		var v = el.getAttribute('data-' + key);
		return v === '' || v == null ? fallback : parseFloat(v);
	}

	document.querySelectorAll('.tlders-hosts').forEach(function (root) {
		var bar = root.querySelector('.tlders-host-filters');
		if (!bar) return;

		var items = Array.prototype.slice.call(root.querySelectorAll('.tlders-host-card, .tlders-host-row'));
		if (!items.length) return;
		var parent = items[0].parentNode;
		var original = items.slice();
		var q = bar.querySelector('.tlders-host-filters__q');
		var type = bar.querySelector('.tlders-host-filters__type');
		var sort = bar.querySelector('.tlders-host-filters__sort');
		var none = root.querySelector('.tlders-hosts__none');

		function apply() {
			var text = (q && q.value || '').trim().toLowerCase();
			var t = type ? type.value : '';
			var shown = 0;

			items.forEach(function (el) {
				var ok = (!text || el.getAttribute('data-name').indexOf(text) !== -1) &&
					(!t || (' ' + el.getAttribute('data-types') + ' ').indexOf(' ' + t + ' ') !== -1);
				el.hidden = !ok;
				if (ok) shown++;
			});

			var order = original.slice();
			var s = sort ? sort.value : '';
			if (s === 'price') order.sort(function (a, b) { return num(a, 'price', Infinity) - num(b, 'price', Infinity); });
			if (s === 'rating') order.sort(function (a, b) { return num(b, 'rating', -1) - num(a, 'rating', -1); });
			if (s === 'name') order.sort(function (a, b) { return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name')); });
			order.forEach(function (el) { parent.appendChild(el); });

			if (none) none.hidden = shown > 0;
		}

		[q, type, sort].forEach(function (el) {
			if (el) el.addEventListener(el === q ? 'input' : 'change', apply);
		});
	});

	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('.tlders-host-coupon__copy');
		if (!btn || !navigator.clipboard) return;
		var label = btn.textContent;
		navigator.clipboard.writeText(btn.getAttribute('data-code')).then(function () {
			btn.textContent = btn.getAttribute('data-done') || 'Copied';
			setTimeout(function () { btn.textContent = label; }, 1500);
		});
	});
})();
