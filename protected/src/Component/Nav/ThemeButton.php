<?php
namespace Project\Component\Nav;

/**
 * Dark / light / auto switch of the navbar.
 *
 * The choice is the `theme` cookie, and it has one server-side consumer:
 * `Page::preInit()` turns it into the `data-bs-theme` attribute of `<html>`
 * before the stylesheet, so a page is rendered on the chosen theme and nothing
 * flips once it is painted. This component draws the menu, restores the active
 * entry and hands the click to `ThemeButton.js`, which writes the same cookie.
 *
 * `auto` is the only choice the server cannot resolve — it knows nothing about
 * the operating system — so the component leaves the attribute out and the
 * inline rule at the end of its template fills it in before the page paints.
 */
class ThemeButton extends \Sy\Component\WebComponent {

	/**
	 * Values the `theme` cookie may carry, in menu order.
	 */
	public const THEMES = ['light', 'dark', 'auto'];

	/**
	 * Cookie name shared by the server, the component and the script.
	 */
	public const COOKIE = 'theme';

	/**
	 * Default choice: a first visit follows the system.
	 */
	public const DEFAULT_THEME = 'auto';

	public function __construct() {
		parent::__construct();
		$this->mount(fn() => $this->init());
	}

	/**
	 * Chosen theme, `auto` for a first visit or a cookie that says nothing.
	 *
	 * @return string light | dark | auto
	 */
	public static function current() {
		$theme = \Sy\Http::cookie(self::COOKIE, self::DEFAULT_THEME);
		if (!is_string($theme) or !in_array($theme, self::THEMES, true)) return self::DEFAULT_THEME;
		return $theme;
	}

	private function init() {
		$this->addTranslator(LANG_DIR);
		$this->setTemplateFile(TPL_DIR . '/Component/Nav/ThemeButton.html');
		$this->setVar('THEME', self::current());
		$this->addJsCode(__DIR__ . '/ThemeButton.js');
		// The check mark of the active entry: the markup ships without it and
		// `d-none` would need an `!important` to be undone.
		$this->addCssCode('.sy-theme-check{display:none}.dropdown-item.active .sy-theme-check{display:block}');
	}

}