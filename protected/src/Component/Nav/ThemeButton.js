/**
 * Dark / light / auto switch of the navbar.
 *
 * The choice is a cookie, and the server is the one that acts on it:
 * `Page::preInit()` renders `data-bs-theme` on `<html>` from it, so a page is
 * served on the theme the author picked, without client-side reconciliation.
 * This script only applies a click at once and writes the same cookie; there
 * is no `localStorage` entry to keep in sync with it.
 *
 * `auto` is the only choice the server cannot resolve (it knows nothing about
 * the operating system), hence the inline rule at the end of the component
 * template: it sets the attribute before the rest of the page is painted. Here
 * it is kept current when the system preference changes while the page is open.
 */
(() => {
	'use strict';

	const COOKIE = 'theme';
	const MAX_AGE = 31536000; // one year, in seconds

	const root = document.documentElement;
	const media = window.matchMedia('(prefers-color-scheme: dark)');
	const switcher = document.querySelector('[data-sy-theme]');
	if (!switcher) return;

	const entries = Array.from(switcher.querySelectorAll('[data-sy-theme-value]'));
	const toggle = switcher.querySelector('[data-sy-theme-toggle]');
	const activeIcon = switcher.querySelector('.sy-theme-icon-active');
	// Read once: `show()` rewrites it with the active label.
	const baseLabel = toggle && toggle.getAttribute('aria-label') ? toggle.getAttribute('aria-label') : '';

	/** Stored choice, as the template rendered it. */
	let choice = switcher.getAttribute('data-sy-theme') || 'auto';

	/**
	 * Tint the browser chrome with the navbar colour.
	 *
	 * The colour is read back from the page — the navbar itself, whatever its
	 * variant (`bg-body-tertiary` in the skeleton, `bg-primary` in a branded
	 * project), then the tertiary background when the navbar is transparent —
	 * instead of being duplicated here. `ThemeButton::COLORS` only mirrors it
	 * for the server-rendered value. The inline copy in the template mirrors
	 * this function: it has to run before the first frame.
	 */
	function paintChrome() {
		const meta = document.querySelector('meta[name="theme-color"]');
		if (!meta) return;
		const navbar = document.querySelector('.navbar');
		let colour = navbar ? window.getComputedStyle(navbar).backgroundColor : '';
		if (colour === '' || colour === 'transparent' || colour === 'rgba(0, 0, 0, 0)') {
			colour = window.getComputedStyle(root).getPropertyValue('--bs-tertiary-bg').trim();
		}
		if (colour !== '') meta.setAttribute('content', colour);
	}

	/** Theme the choice stands for: only `auto` follows the system. */
	function resolve(theme) {
		if (theme !== 'auto') return theme;
		return media.matches ? 'dark' : 'light';
	}

	/** Mark the active entry and copy its glyph onto the toggle. */
	function show(theme) {
		let label = '';
		entries.forEach((entry) => {
			const active = entry.getAttribute('data-sy-theme-value') === theme;
			entry.classList.toggle('active', active);
			entry.setAttribute('aria-pressed', active ? 'true' : 'false');
			if (!active) return;
			label = (entry.textContent || '').trim();
			const glyph = entry.querySelector('svg:not(.sy-theme-check)');
			if (glyph && activeIcon) activeIcon.innerHTML = glyph.innerHTML;
		});
		if (!toggle) return;
		toggle.setAttribute('aria-label', label === '' ? baseLabel : baseLabel + ' (' + label + ')');
	}

	/**
	 * Apply a choice.
	 *
	 * @param {string}  theme    light | dark | auto
	 * @param {boolean} remember false for the initial paint and the system
	 *                           change: the author did not pick anything, the
	 *                           cookie must keep their last explicit choice
	 */
	function apply(theme, remember) {
		choice = theme;
		root.setAttribute('data-bs-theme', resolve(theme));
		paintChrome();
		if (remember) {
			document.cookie = COOKIE + '=' + theme + '; path=/; max-age=' + MAX_AGE + '; samesite=lax';
		}
		show(theme);
	}

	entries.forEach((entry) => {
		const value = entry.getAttribute('data-sy-theme-value');
		if (!value) return;
		entry.addEventListener('click', () => apply(value, true));
	});

	// `auto` follows the system live; an explicit choice ignores it.
	if (typeof media.addEventListener === 'function') {
		media.addEventListener('change', () => {
			if (choice === 'auto') apply('auto', false);
		});
	}

	show(choice);
	// Fallback for a page that did not get the inline resolver (a project that
	// renders the component outside the skeleton layout).
	if (!root.getAttribute('data-bs-theme')) apply(choice, false);
	else paintChrome();
})();
