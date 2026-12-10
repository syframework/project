<?php
// Project name
define('PROJECT', 'Project');

// Project domain name
define('PROJECT_DOMAIN', 'replace.me');

// Project url
define('PROJECT_URL', (isset($_SERVER['REQUEST_SCHEME']) ? $_SERVER['REQUEST_SCHEME'] : 'https') . '://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : PROJECT_DOMAIN));

// Project version
define('PROJECT_VERSION', '0.0.0');

// Project key for encryption where needed
define('PROJECT_KEY', md5(PROJECT));

// Client path to project root directory starting at document root.
define('WEB_ROOT', '');

// Server path to the project root.
// Every other path below is written from here, and the framework reads it to
// stamp the asset URLs (`Lib\Asset`): one deployment root, no `../` ladders.
define('PROJECT_DIR', dirname(__DIR__, 2));

// Templates path
define('TPL_DIR', PROJECT_DIR . '/protected/templates');

// Translation files path
define('LANG_DIR', PROJECT_DIR . '/protected/lang');

// Log directory
define('LOG_DIR', PROJECT_DIR . '/protected/log');

// Server path to the uploaded files directory
define('UPLOAD_DIR', PROJECT_DIR . '/upload');

// Client path to the uploaded files directory
define('UPLOAD_ROOT', WEB_ROOT . '/upload');

// Server path to the uploaded avatars directory
define('AVATAR_DIR', UPLOAD_DIR . '/avatar');

// Client path to the uploaded avatars directory
define('AVATAR_ROOT', UPLOAD_ROOT . '/avatar');

// Svg icons directory
define('SVG_ICON_DIR', PROJECT_DIR . '/protected/svg/icon');

//------------------------------------------------------------------------------
// Controller trigger
//------------------------------------------------------------------------------
// The controller trigger refers to the class to call from Project\Component\Application
//------------------------------------------------------------------------------
// Example:
// define('CONTROLLER_TRIGGER', 'p');
// http://my.domain.com/index.php?p=home
//------------------------------------------------------------------------------
define('CONTROLLER_TRIGGER', 'p');

//------------------------------------------------------------------------------
// Action trigger
//------------------------------------------------------------------------------
// The action trigger refers to the method to call from the controller
//------------------------------------------------------------------------------
// Example:
// define('ACTION_TRIGGER', 'a');
// http://my.domain.com/index.php?p=home&a=index
//------------------------------------------------------------------------------
define('ACTION_TRIGGER', 'a');
define('ACTION_PARAM', ACTION_TRIGGER . '_param');

// Cache engine activation on Db\Crud
define('DB_CRUD_CACHE', false);

// Cache directory
define('CACHE_DIR', '/tmp/' . basename(PROJECT_DIR));

// Database informations
define('DATABASE_CONFIG', parse_ini_file(PROJECT_DIR . '/protected/conf/database.ini'));

// SMTP informations
define('SMTP_CONFIG', parse_ini_file(PROJECT_DIR . '/protected/conf/smtp.ini'));

// Project team mail
define('TEAM_MAIL', 'contact@' . PROJECT_DOMAIN);

// Url rewriting
define('URL_REWRITING', 1);

// Default lang & lang authorized
define('LANG', 'fr');
define('LANGS', ['fr' => 'Fran&ccedil;ais', 'en' => 'English']);

// Salt for hash id
define('SALT', PROJECT);

// CDN urls
define('INTLTELINPUT_JS'      , 'https://cdn.jsdelivr.net/npm/intl-tel-input/build/js/intlTelInput.min.js');
define('INTLTELINPUT_UTILS_JS', 'https://cdn.jsdelivr.net/npm/intl-tel-input/build/js/utils.js');
define('INTLTELINPUT_CSS'     , 'https://cdn.jsdelivr.net/npm/intl-tel-input/build/css/intlTelInput.min.css');
define('INTLTELINPUT_TOP_COUNTRIES', ['fr', 'es', 'it', 'us', 'gb']);
define('MAILCHECK_JS'         , 'https://cdnjs.cloudflare.com/ajax/libs/mailcheck/1.1.2/mailcheck.min.js');
define('CLIPBOARD_JS'         , 'https://cdnjs.cloudflare.com/ajax/libs/clipboard.js/2.0.8/clipboard.min.js');
define('CROPPER_JS'           , 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.js');
define('CROPPER_CSS'          , 'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.css');

// WYSIWYG server-side components allowed in rendered content, per editor.
// Example:
// define('WYSIWYG_COMPONENT_ALLOWLIST', [
// 	'article' => [\Project\Component\Article\Map::class],
// ]);

// You can use these slot names (prefixed by underscore) in your templates, they are set in Sy\Bootstrap\Application\Page\Body
define('MAGIC_VARS', [
	'_PROJECT'         => PROJECT,
	'_PROJECT_URL'     => PROJECT_URL,
	'_PROJECT_VERSION' => PROJECT_VERSION,
	'_WEB_ROOT'        => WEB_ROOT,
	'_YEAR'            => date('Y'),
]);