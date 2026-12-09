(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		const chip = event.target.closest('[data-agentwelcome-add]');
		// eslint-disable-next-line @wordpress/no-unused-vars-before-return -- the chip branch can return early
		const copy = event.target.closest('[data-agentwelcome-copy]');
		const confirmButton = event.target.closest(
			'[data-agentwelcome-confirm]'
		);

		if (
			confirmButton &&
			// eslint-disable-next-line no-alert -- native confirm is intended
			!window.confirm(
				confirmButton.getAttribute('data-agentwelcome-confirm')
			)
		) {
			event.preventDefault();
		}

		if (chip) {
			const field = document.getElementById(
				chip.getAttribute('data-target')
			);
			const value = chip.getAttribute('data-agentwelcome-add');
			const separator =
				chip.getAttribute('data-separator') === 'line' ? '\n' : ', ';
			const pattern = separator === '\n' ? /\n/ : /\s*,\s*/;

			if (!field) {
				return;
			}

			const current = field.value.trim();

			if (current && current.split(pattern).indexOf(value) !== -1) {
				return;
			}

			field.value = current ? current + separator + value : value;
			field.focus();
		}

		if (copy) {
			const source = document.getElementById(
				copy.getAttribute('data-agentwelcome-copy')
			);

			if (source && navigator.clipboard) {
				navigator.clipboard.writeText(source.value).then(function () {
					const label = copy.textContent;
					copy.textContent =
						copy.getAttribute('data-copied') || label;
					window.setTimeout(function () {
						copy.textContent = label;
					}, 1500);
				});
			}
		}
	});

	function initTerms(root) {
		const chosen = root.querySelector('[data-agentwelcome-chosen]');
		const search = root.querySelector('[data-agentwelcome-term-search]');

		function renderChips() {
			const checked = root.querySelectorAll(
				'input[type="checkbox"]:checked'
			);

			chosen.textContent = '';
			chosen.hidden = checked.length === 0;

			if (!checked.length) {
				return;
			}

			const label = document.createElement('span');
			label.className = 'agentwelcome-chips-label';
			label.textContent = chosen.getAttribute('data-label') || '';
			chosen.appendChild(label);

			checked.forEach(function (box) {
				const chip = document.createElement('button');
				const name =
					box.getAttribute('data-name') +
					' (' +
					box.getAttribute('data-group') +
					')';

				chip.type = 'button';
				chip.className = 'agentwelcome-chip';
				chip.setAttribute('data-term', box.value);
				chip.setAttribute('aria-label', name);
				chip.textContent = name + ' ×';
				chosen.appendChild(chip);
			});
		}

		root.addEventListener('change', renderChips);

		root.addEventListener('click', function (event) {
			const chip = event.target.closest('.agentwelcome-chip');

			if (!chip) {
				return;
			}

			const box = root.querySelector(
				'input[type="checkbox"][value="' +
					chip.getAttribute('data-term') +
					'"]'
			);

			if (box) {
				box.checked = false;
				renderChips();
			}
		});

		search.addEventListener('keydown', function (event) {
			if (event.key === 'Enter') {
				event.preventDefault();
			}
		});

		search.addEventListener('input', function () {
			const query = search.value.trim().toLowerCase();

			root.querySelectorAll('.agentwelcome-term-group').forEach(
				function (group) {
					let visible = 0;

					group.querySelectorAll('li').forEach(function (item) {
						const show =
							!query ||
							item.getAttribute('data-name').indexOf(query) !==
								-1;

						item.hidden = !show;
						visible += show ? 1 : 0;
					});

					group.hidden = visible === 0;

					if (query && visible) {
						group.open = true;
					}
				}
			);
		});

		renderChips();
	}

	function initEditor(editor) {
		const area = editor.querySelector('textarea');
		const custom = editor.querySelector('[data-agentwelcome-custom]');
		const load = editor.querySelector('[data-agentwelcome-load]');
		const file = editor.querySelector('[data-agentwelcome-file]');
		const count = editor.querySelector('[data-agentwelcome-count]');
		const encoder = window.TextEncoder ? new window.TextEncoder() : null;

		function update() {
			const used = encoder
				? encoder.encode(area.value).length
				: area.value.length;

			count.textContent = count
				.getAttribute('data-template')
				.replace('{used}', used.toLocaleString())
				.replace(
					'{max}',
					Number(count.getAttribute('data-max')).toLocaleString()
				);
		}

		editor.addEventListener('change', function (event) {
			if (event.target.hasAttribute('data-agentwelcome-mode')) {
				custom.hidden = event.target.value === 'automatic';
			}
		});

		load.addEventListener('click', function () {
			file.click();
		});

		file.addEventListener('change', function () {
			const chosen = file.files[0];
			if (!chosen) {
				return;
			}

			if (chosen.size > Number(load.getAttribute('data-max'))) {
				// eslint-disable-next-line no-alert -- native alert is intended
				window.alert(load.getAttribute('data-too-big'));
				file.value = '';
				return;
			}

			const reader = new window.FileReader();
			reader.onload = function () {
				area.value = String(reader.result);
				file.value = '';
				update();
			};
			reader.readAsText(chosen);
		});

		area.addEventListener('input', update);
		update();
	}

	function initLlms(form) {
		Array.prototype.forEach.call(
			form.querySelectorAll('[data-agentwelcome-editor]'),
			initEditor
		);
	}

	function initTabs(form) {
		const panels = form.querySelectorAll('[data-agentwelcome-panel]');
		const tabs = document.querySelectorAll('[data-agentwelcome-tab]');
		const referer = form.querySelector('input[name="_wp_http_referer"]');

		function show() {
			let slug = window.location.hash.replace('#', '');

			if (
				!form.querySelector('[data-agentwelcome-panel="' + slug + '"]')
			) {
				slug = 'content';
			}

			form.classList.add('is-tabbed');

			panels.forEach(function (panel) {
				panel.classList.toggle(
					'is-active',
					panel.getAttribute('data-agentwelcome-panel') === slug
				);
			});

			tabs.forEach(function (tab) {
				tab.classList.toggle(
					'nav-tab-active',
					tab.getAttribute('data-agentwelcome-tab') === slug
				);
			});

			if (referer) {
				referer.value = referer.value.split('#')[0] + '#' + slug;
			}
		}

		window.addEventListener('hashchange', show);
		show();
	}

	document.addEventListener('DOMContentLoaded', function () {
		const tabbed = document.querySelector('[data-agentwelcome-tabs]');
		const toggle = document.getElementById('agentwelcome-http-auth');
		const fields = document.getElementById('agentwelcome-http-auth-fields');
		const terms = document.querySelector('[data-agentwelcome-terms]');
		const llms = document.querySelector('.agentwelcome-llms');

		if (llms) {
			initLlms(llms);
		}

		if (tabbed) {
			initTabs(tabbed);
		}

		if (terms) {
			initTerms(terms);
		}

		if (!toggle || !fields) {
			return;
		}

		const update = function () {
			fields.style.display = toggle.checked ? '' : 'none';
		};

		toggle.addEventListener('change', update);
		update();
	});
})();
