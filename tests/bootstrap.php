<?php
/**
 * Test bootstrap.
 *
 * The Composer autoloader, plus the project constants when the project is
 * configured. `sy install` generates `protected/conf/*.ini` and `conf.php`
 * reads them, so a checkout that has not been installed yet — a fresh clone, a
 * CI job that runs before `sy install` — still runs every test that does not
 * need the configuration.
 */

require dirname(__DIR__) . '/protected/vendor/autoload.php';

if (is_file(dirname(__DIR__) . '/protected/conf/database.ini')) {
	require dirname(__DIR__) . '/protected/conf/conf.php';
}
