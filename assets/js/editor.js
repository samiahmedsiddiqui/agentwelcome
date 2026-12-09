(function () {
	'use strict';

	function render(box, status) {
		const line = box.querySelector('.agentwelcome-line');

		line.setAttribute('data-agentwelcome-state', status.state);
		box.querySelector('[data-agentwelcome-label]').textContent =
			status.label;
		box.querySelector('[data-agentwelcome-detail]').textContent =
			status.detail;
		box.querySelector('[data-agentwelcome-action="regenerate"]').disabled =
			!status.can_regenerate;
		box.querySelector('[data-agentwelcome-action="clear"]').disabled =
			!status.can_clear;

		const verify = box.querySelector('[data-agentwelcome-verify]');

		if (verify) {
			verify.hidden = status.state === 'unavailable';
		}
	}

	// The block editor saves without reloading, so the panel script says when the status has to be read again.
	document.addEventListener('agentwelcome:saved', function () {
		if (!window.wp || !window.wp.apiFetch) {
			return;
		}

		document
			.querySelectorAll('[data-agentwelcome-box]')
			.forEach(function (box) {
				window.wp
					.apiFetch({ path: box.getAttribute('data-path') })
					.then(function (status) {
						render(box, status);
					})
					.catch(function () {
						// The box keeps what it showed. A reload reads the status again.
					});
			});
	});

	document.addEventListener('click', function (event) {
		const button = event.target.closest('[data-agentwelcome-action]');
		const box = button ? button.closest('[data-agentwelcome-box]') : null;

		if (!box || !window.wp || !window.wp.apiFetch) {
			return;
		}

		const path = box.getAttribute('data-path');
		const label = box.querySelector('[data-agentwelcome-label]');
		const previous = label.textContent;
		const buttons = box.querySelectorAll('[data-agentwelcome-action]');
		const wasDisabled = Array.prototype.map.call(buttons, function (item) {
			return item.disabled;
		});
		const request =
			button.getAttribute('data-agentwelcome-action') === 'regenerate'
				? { path: path + '/regenerate', method: 'POST' }
				: { path: path + '/cache', method: 'DELETE' };

		buttons.forEach(function (item) {
			item.disabled = true;
		});
		label.textContent = box.getAttribute('data-working');

		window.wp
			.apiFetch(request)
			.then(function (status) {
				render(box, status);
			})
			.catch(function (error) {
				label.textContent =
					error && error.message
						? error.message
						: box.getAttribute('data-failed');
				buttons.forEach(function (item, index) {
					item.disabled = wasDisabled[index];
				});
				window.setTimeout(function () {
					label.textContent = previous;
				}, 4000);
			});
	});
})();
