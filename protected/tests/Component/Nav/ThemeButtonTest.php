<?php
namespace Project\Tests\Component\Nav;

use PHPUnit\Framework\TestCase;
use Project\Component\Nav\ThemeButton;

/**
 * The theme switch: the cookie is the only state, the component draws the menu
 * and `Page::preInit()` turns the choice into the `data-bs-theme` attribute.
 */
class ThemeButtonTest extends TestCase {

	private $cookie;

	public function testDefaultsToAutoWithoutACookie(): void {
		$this->assertSame('auto', ThemeButton::current());
	}

	public function testReadsTheChosenTheme(): void {
		$_COOKIE[ThemeButton::COOKIE] = 'dark';

		$this->assertSame('dark', ThemeButton::current());
	}

	/**
	 * The cookie is user input: a value the menu cannot show, or something that
	 * is not even a string, falls back to the default instead of reaching the
	 * `data-bs-theme` attribute.
	 */
	public function testRefusesAnUnknownValue(): void {
		$_COOKIE[ThemeButton::COOKIE] = 'purple';

		$this->assertSame('auto', ThemeButton::current());
	}

	public function testRendersOneEntryPerThemeOnTheChosenOne(): void {
		$_COOKIE[ThemeButton::COOKIE] = 'dark';

		$html = (string)new ThemeButton();

		$this->assertStringContainsString('data-sy-theme="dark"', $html);
		foreach (ThemeButton::THEMES as $theme) {
			$this->assertStringContainsString('data-sy-theme-value="' . $theme . '"', $html);
		}
		// Translated, not printed as a marker.
		$this->assertStringNotContainsString('{"', $html);
	}

	/**
	 * `auto` is resolved by the inline rule of the template, before the content
	 * below the navbar is painted: the server cannot know the system theme.
	 */
	public function testShipsTheInlineResolverForAuto(): void {
		$html = (string)new ThemeButton();

		$this->assertStringContainsString('prefers-color-scheme: dark', $html);
		$this->assertStringContainsString('data-sy-theme-toggle', $html);
	}

	public function testTheScriptIsAggregated(): void {
		$component = new ThemeButton();
		$component->render();

		$js = '';
		foreach ($component->getJsCode(\Sy\Component\WebComponent::JS_BOTTOM) as $byLoad) {
			foreach ($byLoad as $code) $js .= "\n" . $code;
		}

		$this->assertStringContainsString('data-sy-theme-value', $js);
		// The script writes the cookie the server reads back.
		$this->assertStringContainsString("const COOKIE = 'theme';", $js);
		$this->assertStringContainsString('document.cookie', $js);
	}

	protected function setUp(): void {
		$this->cookie = $_COOKIE;
		$_COOKIE = [];

		if (!defined('PROJECT')) {
			$this->markTestSkipped('project not installed yet: run `composer sy install`');
		}
	}

	protected function tearDown(): void {
		$_COOKIE = $this->cookie;
	}

}