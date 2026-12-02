<?php
require __DIR__ . '/protected/conf/inc.php';

$env = getenv('ENVIRONMENT');

// Activate debug tools
if ($env === 'dev') {
	$debugger = Sy\Debug\Debugger::getInstance();
	$debugger->enablePhpInfo();
	$debugger->enableWebLog();
	$debugger->enableTimeRecord();
	$debugger->enableFileLog(LOG_DIR . '/app.log');
	$debugger->enableTagLog(LOG_DIR);
	$debugger->enableQueryLog();
	opcache_reset();
}

echo new Project\Application();