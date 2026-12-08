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

	/**
	 * The browser chrome follows the same theme: the navbar colour, which is
	 * what the browser draws its address bar next to.
	 */
	public function testTheChromeColourFollowsTheTheme(): void {
		$this->assertSame('#f8f9fa', ThemeButton::color('light'));
		$this->assertSame('#2b3035', ThemeButton::color('dark'));
		// `auto` cannot be resolved server-side: a page without JavaScript
		// renders light, so that is the value to ship.
		$this->assertSame('#f8f9fa', ThemeButton::color('auto'));
		$this->assertSame('#f8f9fa', ThemeButton::color('purple'));
	}

	/**
	 * `site.webmanifest` is a static file a browser reads without any page
	 * context: it repeats the light chrome colour, so the two must not drift.
	 */
	public function testTheManifestRepeatsTheLightChromeColour(): void {
		$file = dirname(__DIR__, 4) . '/site.webmanifest';
		$this->assertFileExists($file);

		$manifest = json_decode((string)file_get_contents($file), true);

		$this->assertSame(ThemeButton::COLORS['light'], $manifest['theme_color']);
		// The splash screen is painted before the page: it takes the body
		// background, not the navbar one.
		$this->assertSame('#ffffff', $manifest['background_color']);
	}

	/**
	 * `browserconfig.xml` is the same kind of file for the Windows tile: a
	 * static answer, so it repeats the light chrome colour too.
	 */
	public function testTheBrowserConfigRepeatsTheLightChromeColour(): void {
		$file = dirname(__DIR__, 4) . '/browserconfig.xml';
		$this->assertFileExists($file);

		$xml = (string)file_get_contents($file);

		$this->assertSame(1, preg_match('/<TileColor>([^<]+)<\/TileColor>/', $xml, $matches));
		$this->assertSame(ThemeButton::COLORS['light'], strtolower($matches[1]));
	}

	public function testTheTemplateRepaintsTheMetaFromTheCss(): void {
		$html = (string)new ThemeButton();

		$this->assertStringContainsString("meta[name=\"theme-color\"]", $html);
		// The navbar is the band the chrome sits next to; the variable is the
		// fallback when that navbar has no background of its own.
		$this->assertStringContainsString("querySelector('.navbar')", $html);
		$this->assertStringContainsString('--bs-tertiary-bg', $html);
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