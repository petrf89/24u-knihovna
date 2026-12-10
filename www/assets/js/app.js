/**
 * Progressive enhancements; everything also works without JavaScript.
 */
(() => {
	'use strict';

	/* Nette form errors next to the fields instead of an alert. */
	const setFieldErrors = (element, messages) => {
		const field = element.closest('[data-field]');
		const box = field?.querySelector('[data-field-error]');
		if (!box) {
			return false;
		}
		box.textContent = messages.join(' ');
		field.classList.toggle('is-invalid', messages.length > 0);
		if (messages.length > 0) {
			element.setAttribute('aria-invalid', 'true');
		} else {
			element.removeAttribute('aria-invalid');
		}
		return true;
	};

	const initFormValidation = () => {
		const Nette = window.Nette;
		if (!Nette) {
			return;
		}

		Nette.showFormErrors = (form, errors) => {
			form.querySelectorAll('[data-field]').forEach((field) => {
				const control = field.querySelector('input, select, textarea');
				if (control) {
					setFieldErrors(control, []);
				}
			});

			const unplaced = [];
			const grouped = new Map();
			errors.forEach(({ element, message }) => {
				if (!grouped.has(element)) {
					grouped.set(element, []);
				}
				grouped.get(element).push(message);
			});
			grouped.forEach((messages, element) => {
				if (!setFieldErrors(element, messages)) {
					unplaced.push(...messages);
				}
			});

			if (unplaced.length > 0) {
				window.alert(unplaced.join('\n'));
			}

			const first = errors[0]?.element;
			if (first && typeof first.focus === 'function') {
				first.focus();
			}
		};

		const isValidatedField = (element) => (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement)
			&& element.form
			&& element.closest('[data-field]')
			&& element.type !== 'radio'
			&& element.type !== 'checkbox';

		const validateField = (element) => {
			Nette.formErrors = [];
			Nette.validateControl(element);
			setFieldErrors(element, Nette.formErrors.map((error) => error.message));
			Nette.formErrors = [];
		};

		// Validate on blur; a shown error is re-checked while typing, so it clears before submit.
		document.addEventListener('focusout', (event) => {
			const element = event.target;
			if (isValidatedField(element) && element.value !== '' && !element.closest('.is-invalid')) {
				validateField(element);
			}
		});

		document.addEventListener('input', (event) => {
			const element = event.target;
			if (isValidatedField(element) && element.closest('.is-invalid')) {
				validateField(element);
			}
		});
	};

	/* Nette snippets for search, sorting and paging. */
	const initLiveSearch = () => {
		const form = document.querySelector('[data-live-search]');
		const results = document.querySelector('[data-live-results]');
		if (!form || !results) {
			return;
		}

		let controller = null;
		let timer = null;

		const load = async (url, { push = false } = {}) => {
			controller?.abort();
			controller = new AbortController();
			results.classList.add('is-loading');
			try {
				const response = await fetch(url, {
					headers: { 'X-Requested-With': 'XMLHttpRequest' },
					signal: controller.signal,
				});
				if (!response.ok) {
					throw new Error(`HTTP ${response.status}`);
				}
				const payload = await response.json();
				if (typeof payload.redirect === 'string') {
					window.location.href = payload.redirect;
					return;
				}
				const html = payload.snippets?.[results.id];
				if (typeof html !== 'string') {
					throw new Error('Missing results snippet');
				}
				results.innerHTML = html;
				const historyUrl = url.toString();
				if (push) {
					history.pushState({ liveSearch: true }, '', historyUrl);
				} else {
					history.replaceState({ liveSearch: true }, '', historyUrl);
				}
			} catch (error) {
				if (error.name !== 'AbortError') {
					console.error('Live search failed, loading the full page.', error);
					window.location.href = url.toString();
				}
			} finally {
				results.classList.remove('is-loading');
			}
		};

		const searchInput = form.querySelector('input[name="q"]');

		const formUrl = () => {
			const url = new URL(form.action, window.location.href);
			new URLSearchParams(window.location.search).forEach((value, key) => {
				if (key !== 'q' && key !== 'page') {
					url.searchParams.set(key, value);
				}
			});
			const search = searchInput.value.trim();
			if (search !== '') {
				url.searchParams.set('q', search);
			}
			return url;
		};

		form.addEventListener('input', () => {
			clearTimeout(timer);
			timer = setTimeout(() => load(formUrl()), 250);
		});

		form.addEventListener('submit', (event) => {
			event.preventDefault();
			clearTimeout(timer);
			load(formUrl(), { push: true });
		});

		results.addEventListener('click', (event) => {
			const link = event.target.closest('a[data-ajax]');
			if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) {
				return;
			}
			event.preventDefault();
			const url = new URL(link.href);
			searchInput.value = url.searchParams.get('q') ?? '';
			load(url, { push: true });
		});

		window.addEventListener('popstate', () => {
			const url = new URL(window.location.href);
			searchInput.value = url.searchParams.get('q') ?? '';
			load(url);
		});
	};

	/* Whole row opens the detail; the title link stays the accessible target. */
	const initRowLinks = () => {
		document.addEventListener('click', (event) => {
			const row = event.target.closest('[data-row-link]');
			if (!row || event.target.closest('a, button, input, label')) {
				return;
			}
			if (window.getSelection()?.toString()) {
				return;
			}
			const target = row.querySelector('[data-row-target]');
			if (!target) {
				return;
			}
			if (event.ctrlKey || event.metaKey) {
				window.open(target.href, '_blank');
			} else {
				target.click();
			}
		});
	};

	const initCounters = () => {
		document.querySelectorAll('textarea[data-counter]').forEach((textarea) => {
			const max = Number(textarea.dataset.counter);
			const unit = textarea.dataset.counterUnit ?? '';
			const counter = document.createElement('p');
			counter.className = 'field__counter';
			counter.setAttribute('aria-live', 'polite');
			(textarea.closest('[data-field]') ?? textarea.parentElement).append(counter);
			const update = () => {
				const length = textarea.value.length;
				counter.textContent = `${length.toLocaleString(document.documentElement.lang)} / ${max.toLocaleString(document.documentElement.lang)} ${unit}`.trim();
			};
			textarea.addEventListener('input', update);
			update();
		});
	};

	const initDropzone = () => {
		const zone = document.querySelector('[data-dropzone]');
		if (!zone) {
			return;
		}
		const input = zone.querySelector('input[type="file"]');
		const label = zone.querySelector('[data-dropzone-label]');
		const originalLabel = label.textContent;

		const showFile = () => {
			const file = input.files?.[0];
			label.textContent = file ? label.dataset.selectedLabel.replace('%name%', file.name) : originalLabel;
			zone.classList.toggle('has-file', Boolean(file));
		};

		input.addEventListener('change', showFile);
		['dragenter', 'dragover'].forEach((type) => zone.addEventListener(type, (event) => {
			event.preventDefault();
			zone.classList.add('is-dragover');
		}));
		['dragleave', 'drop'].forEach((type) => zone.addEventListener(type, () => zone.classList.remove('is-dragover')));
		zone.addEventListener('drop', (event) => {
			event.preventDefault();
			if (event.dataTransfer?.files.length) {
				input.files = event.dataTransfer.files;
				showFile();
			}
		});
	};

	const initImportFilter = () => {
		const buttons = document.querySelectorAll('[data-import-filter]');
		buttons.forEach((button) => button.addEventListener('click', () => {
			const filter = button.dataset.importFilter;
			buttons.forEach((other) => {
				const active = other === button;
				other.classList.toggle('is-active', active);
				other.setAttribute('aria-pressed', String(active));
			});
			document.querySelectorAll('[data-import-status]').forEach((row) => {
				row.hidden = filter !== 'all' && row.dataset.importStatus !== filter;
			});
		}));
	};

	const initConfirm = () => {
		document.addEventListener('submit', (event) => {
			const message = event.target.dataset?.confirm;
			if (message && !window.confirm(message)) {
				event.preventDefault();
			}
		});
	};

	/* "Back to catalog" restores the previous list state. */
	const initBackLinks = () => {
		document.querySelectorAll('[data-back]').forEach((link) => {
			link.addEventListener('click', (event) => {
				if (!document.referrer || history.length < 2) {
					return;
				}
				const previous = new URL(document.referrer);
				const target = new URL(link.href);
				if (previous.origin === target.origin && previous.pathname === target.pathname) {
					event.preventDefault();
					history.back();
				}
			});
		});
	};

	/* Print page opens the print dialog right away. */
	const initPrint = () => {
		document.querySelectorAll('[data-print]').forEach((button) => {
			button.addEventListener('click', () => window.print());
		});
		if (document.querySelector('[data-autoprint]')) {
			window.addEventListener('load', () => setTimeout(() => window.print(), 300));
		}
	};

	initFormValidation();
	initLiveSearch();
	initRowLinks();
	initCounters();
	initDropzone();
	initImportFilter();
	initConfirm();
	initBackLinks();
	initPrint();
})();
