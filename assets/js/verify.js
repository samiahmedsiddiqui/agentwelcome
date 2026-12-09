(function () {
	'use strict';

	const SAFE_LINK = /^(https?:\/\/|\/|#|mailto:)/i;
	const INLINE =
		/(`+)([\s\S]+?)\1|\*\*([\s\S]+?)\*\*|\*([^*\s][^*]*?)\*|!\[([^\]]*)\]\(([^)\s]*)[^)]*\)|\[([^\]]*)\]\(([^)\s]*)[^)]*\)|\\([\\`*_{}\[\]()#+\-.!|>~])/g;
	const FENCE = /^\s*(`{3,}|~{3,})\s*([\w+-]*)\s*$/;
	const RULE = /^\s*([-*_])(\s*\1){2,}\s*$/;
	const ITEM = /^(\s*)([-*+]|\d+[.)])\s+(.*)$/;
	const DIVIDER = /^\s*\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)*\|?\s*$/;

	function el(tag, parent, text) {
		const node = document.createElement(tag);

		if (text) {
			node.textContent = text;
		}

		if (parent) {
			parent.appendChild(node);
		}

		return node;
	}

	function inline(parent, text) {
		const pattern = new RegExp(INLINE.source, 'g');
		let match;
		let last = 0;
		let node;

		while ((match = pattern.exec(text)) !== null) {
			if (match.index > last) {
				parent.appendChild(
					document.createTextNode(text.slice(last, match.index))
				);
			}

			if (match[1]) {
				el('code', parent, match[2]);
			} else if (match[3] !== undefined) {
				inline(el('strong', parent), match[3]);
			} else if (match[4] !== undefined) {
				inline(el('em', parent), match[4]);
			} else if (match[6] !== undefined) {
				node = el('span', parent, '[image: ' + match[5] + ']');
				node.className = 'agentwelcome-img';
			} else if (match[8] !== undefined) {
				node = el('a', parent);
				inline(node, match[7]);

				if (SAFE_LINK.test(match[8])) {
					node.setAttribute('href', match[8]);
					node.setAttribute('target', '_blank');
					node.setAttribute('rel', 'noopener noreferrer');
				}
			} else if (match[9]) {
				parent.appendChild(document.createTextNode(match[9]));
			}

			last = pattern.lastIndex;
		}

		if (last < text.length) {
			parent.appendChild(document.createTextNode(text.slice(last)));
		}
	}

	function listItem(line) {
		const match = ITEM.exec(line);

		return match
			? {
					indent: match[1].replace(/\t/g, '    ').length,
					ordered: /\d/.test(match[2]),
					text: match[3],
				}
			: null;
	}

	function blockStart(line) {
		return (
			FENCE.test(line) ||
			/^#{1,6}\s/.test(line) ||
			RULE.test(line) ||
			/^\s*>/.test(line) ||
			ITEM.test(line)
		);
	}

	function cells(line) {
		const text = line.trim().replace(/^\|/, '').replace(/\|$/, '');
		const out = [];
		let current = '';
		let i;

		for (i = 0; i < text.length; i++) {
			if (text.charAt(i) === '\\' && text.charAt(i + 1) === '|') {
				current += '|';
				i++;
			} else if (text.charAt(i) === '|') {
				out.push(current.trim());
				current = '';
			} else {
				current += text.charAt(i);
			}
		}

		out.push(current.trim());

		return out;
	}

	function list(lines, i, parent) {
		const first = listItem(lines[i]);
		const root = el(first.ordered ? 'ol' : 'ul', parent);
		let current = null;
		let item;

		while (i < lines.length) {
			item = listItem(lines[i]);

			if (item && item.indent === first.indent) {
				current = el('li', root);
				inline(current, item.text);
				i++;
			} else if (item && item.indent > first.indent && current) {
				i = list(lines, i, current);
			} else if (!item && current && /^\s+\S/.test(lines[i])) {
				current.appendChild(document.createTextNode(' '));
				inline(current, lines[i].trim());
				i++;
			} else {
				break;
			}
		}

		return i;
	}

	function table(lines, i, parent) {
		const root = el('table', parent);
		const head = el('tr', el('thead', root));
		const body = el('tbody', root);
		let row;

		cells(lines[i]).forEach(function (text) {
			inline(el('th', head), text);
		});

		i += 2;

		while (
			i < lines.length &&
			lines[i].indexOf('|') !== -1 &&
			!/^\s*$/.test(lines[i])
		) {
			row = el('tr', body);
			cells(lines[i]).forEach(function (text) {
				inline(el('td', row), text);
			});
			i++;
		}

		return i;
	}

	function blocks(lines, parent) {
		let i = 0;
		let line;
		let match;
		let buffer;
		let inner;

		while (i < lines.length) {
			line = lines[i];

			if (/^\s*$/.test(line)) {
				i++;
			} else if ((match = FENCE.exec(line)) !== null) {
				buffer = [];
				i++;

				while (
					i < lines.length &&
					!new RegExp(
						'^\\s*' +
							match[1].charAt(0) +
							'{' +
							match[1].length +
							',}\\s*$'
					).test(lines[i])
				) {
					buffer.push(lines[i]);
					i++;
				}

				i++;
				el('code', el('pre', parent), buffer.join('\n'));
			} else if (
				(match = /^(#{1,6})\s+(.*?)\s*#*\s*$/.exec(line)) !== null
			) {
				inline(el('h' + match[1].length, parent), match[2]);
				i++;
			} else if (RULE.test(line)) {
				el('hr', parent);
				i++;
			} else if (/^\s*>/.test(line)) {
				inner = [];

				while (i < lines.length && /^\s*>/.test(lines[i])) {
					inner.push(lines[i].replace(/^\s*>\s?/, ''));
					i++;
				}

				blocks(inner, el('blockquote', parent));
			} else if (
				line.indexOf('|') !== -1 &&
				i + 1 < lines.length &&
				DIVIDER.test(lines[i + 1])
			) {
				i = table(lines, i, parent);
			} else if (ITEM.test(line)) {
				i = list(lines, i, parent);
			} else {
				buffer = [];

				while (
					i < lines.length &&
					!/^\s*$/.test(lines[i]) &&
					(buffer.length === 0 || !blockStart(lines[i]))
				) {
					buffer.push(lines[i].trim());
					i++;
				}

				inline(el('p', parent), buffer.join(' '));
			}
		}
	}

	function render(markdown, root) {
		let lines = markdown.replace(/\r\n?/g, '\n').split('\n');
		let end = -1;
		let details;
		let k;

		root.textContent = '';

		if (lines[0] === '---') {
			for (k = 1; k < lines.length; k++) {
				if (lines[k] === '---') {
					end = k;
					break;
				}
			}
		}

		if (end > 0) {
			details = el('details', root);
			el('summary', details, 'Metadata');
			el('pre', details, lines.slice(1, end).join('\n'));
			lines = lines.slice(end + 1);
		}

		blocks(lines, root);
	}

	function initPanes(root) {
		const tabs = root.querySelectorAll('[data-agentwelcome-pane-tab]');
		const panes = root.querySelectorAll('[data-agentwelcome-pane]');

		function show(name) {
			panes.forEach(function (pane) {
				pane.hidden =
					pane.getAttribute('data-agentwelcome-pane') !== name;
			});

			tabs.forEach(function (tab) {
				const on =
					tab.getAttribute('data-agentwelcome-pane-tab') === name;

				tab.classList.toggle('button-primary', on);
				tab.setAttribute('aria-selected', on ? 'true' : 'false');
			});
		}

		tabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				show(tab.getAttribute('data-agentwelcome-pane-tab'));
			});
		});

		show('preview');
	}

	function initScan(root) {
		if (
			root.getAttribute('data-running') !== '1' ||
			!window.wp ||
			!window.wp.apiFetch
		) {
			return;
		}

		const path = root.getAttribute('data-path');

		function count(name, value) {
			const node = root.querySelector(
				'[data-agentwelcome-count="' + name + '"]'
			);

			if (node) {
				node.textContent = node.textContent.replace(
					/[\d.,\u00a0]+/,
					String(value)
				);
			}
		}

		let busy = false;
		const timer = window.setInterval(function () {
			if (busy) {
				return;
			}

			busy = true;
			window.wp
				.apiFetch({ path })
				.then(function (status) {
					busy = false;
					count('checked', status.checked);
					count('in_sync', status.in_sync);
					count('differs', status.differs);

					if (!status.running) {
						window.clearInterval(timer);
						window.location.reload();
					}
				})
				.catch(function () {
					busy = false;
				});
		}, 5000);
	}

	document.addEventListener('DOMContentLoaded', function () {
		const panes = document.querySelector('[data-agentwelcome-panes]');
		const source = document.getElementById('agentwelcome-markdown');
		const target = document.getElementById('agentwelcome-rendered');
		const scan = document.querySelector('[data-agentwelcome-scan]');

		if (source && target) {
			render(source.value, target);
		}

		if (panes) {
			initPanes(panes);
		}

		if (scan) {
			initScan(scan);
		}
	});

	window.agentwelcomeRenderMarkdown = render;
})();
