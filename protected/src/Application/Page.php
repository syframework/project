<?php
namespace Project\Application;

use Project\Component\Nav\ThemeButton;
use Sy\Bootstrap\Lib\Url;

class Page extends \Sy\Bootstrap\Application\Page {

	/**
	 * User settings page
	 */
	public function userAccountAction() {
		$service = \Sy\Bootstrap\Service\Container::getInstance();
		$user = $service->user->getCurrentUser();
		if (!$user->isConnected() or $user->hasRole('blacklisted')) {
			$this->redirect(WEB_ROOT . '/');
		}

		$sections = [
			'index'  => 'Account informations',
			'change' => 'Change password',
			'delete' => 'Delete account',
		];
		$data = [];
		foreach ($sections as $id => $label) {
			$data[$this->_($label)] = Url::build('page', 'user-account', ['s' => $id]);
		}

		// Current section id
		$sectionId = $this->get('s', 'index');

		$nav = new \Sy\Component\Html\Navigation(
			$data,
			active: Url::build('page', 'user-account', ['s' => $sectionId]),
			attributes: ['class' => 'nav nav-pills flex-column'],
			itemAttributes: ['class' => 'nav-item'],
			linkAttributes: ['class' => 'nav-link'],
		);
		$nav->getActiveLink()->addClass('active');

		$this->setContentVars([
			'TITLE'   => $this->_($sections[$sectionId]),
			'NAV'     => $nav,
			'CONTENT' => new \Project\Component\User\AccountPanel(),
		]);
	}

	protected function preInit() {
		// Theme: the cookie is the single source, the attribute is rendered by
		// the server so no page is painted twice.
		$this->initTheme();

		// Head data
		$this->setMeta('viewport', 'width=device-width, initial-scale=1, shrink-to-fit=no');
		$this->setMeta('mobile-web-app-capable', 'yes');
		$this->setMeta('apple-mobile-web-app-capable', 'yes');
		$this->setMeta('X-UA-Compatible', 'IE=edge', true);
		$this->setMeta('application-name', PROJECT);
		$this->setMeta('apple-mobile-web-app-title', PROJECT);

		// Favicon
		$this->addLink(['rel' => 'apple-touch-icon', 'sizes' => '180x180', 'href' => WEB_ROOT . '/assets/img/icons/apple-touch-icon.png']);
		$this->addLink(['rel' => 'icon', 'sizes' => '32x32', 'href' => WEB_ROOT . '/assets/img/icons/favicon-32x32.png']);
		$this->addLink(['rel' => 'icon', 'sizes' => '16x16', 'href' => WEB_ROOT . '/assets/img/icons/favicon-16x16.png']);
		$this->addLink(['rel' => 'manifest', 'href' => WEB_ROOT . '/site.webmanifest']);
		$this->addLink(['rel' => 'mask-icon', 'href' => WEB_ROOT . '/assets/img/icons/safari-pinned-tab.svg', 'color' => '#3A5199']);
		$this->setFavicon(WEB_ROOT . '/assets/img/icons/favicon.ico');
		$this->setMeta('msapplication-TileColor', ThemeButton::color('light'));
		$this->setMeta('msapplication-config', WEB_ROOT . '/browserconfig.xml');

		// Application css, stamped: the browser and the service worker both keep
		// the file, so only a new URL delivers a new build.
		$this->addCssLink(Url::asset('assets/css/app.css'));

		// Application js
		$this->addJsLink(Url::asset('assets/js/app.js'));

		// Navbar menu
		$this->setLayoutVars(['_NAV' => new \Project\Component\Nav\Navbar()]);
	}

	protected function postInit() {
	}

	/**
	 * Dark / light / auto, resolved before the first paint.
	 *
	 * `light` and `dark` are rendered here, on `<html>`: the browser receives
	 * the theme with the document, so nothing can flash. `auto` follows the
	 * operating system, which only the browser knows: the attribute is left out
	 * and the inline rule at the end of `Component/Nav/ThemeButton.html` fills
	 * it in, before the content below the navbar is painted.
	 */
	private function initTheme() {
		$theme = ThemeButton::current();
		if ($theme !== ThemeButton::DEFAULT_THEME) $this->setHtmlAttribute('data-bs-theme', $theme);
		// The browser chrome follows the same theme, including on `auto`: the
		// inline resolver replaces this light value before the first paint.
		$this->setMeta('theme-color', ThemeButton::color($theme));
	}

}