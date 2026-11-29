<?php
namespace Project\Tests;

use PHPUnit\Framework\TestCase;

/**
 * The harness itself: the autoloader serves the Project namespace, and the
 * project constants are available once the project is installed.
 */
class SmokeTest extends TestCase {

	public function testTheAutoloaderServesTheProjectNamespace(): void {
		$this->assertTrue(
			class_exists(\Project\Service\Container::class),
			'Project\Service\Container must be autoloaded from protected/src'
		);
	}

	public function testTheServiceContainerExtendsTheFrameworkOne(): void {
		$this->assertTrue(is_subclass_of(\Project\Service\Container::class, \Sy\Bootstrap\Service\Container::class));
	}

	public function testTheProjectConstantsAreAvailable(): void {
		if (!defined('PROJECT')) {
			$this->markTestSkipped('project not installed yet: run `composer sy install`');
		}

		$this->assertSame('Project', PROJECT);
		$this->assertDirectoryExists(TPL_DIR);
		$this->assertDirectoryExists(LANG_DIR);
	}

}
