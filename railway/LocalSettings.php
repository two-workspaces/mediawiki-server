<?php
// MediaWiki's settings for this Railway template, made from the service variables. It is part
// of the image and replaced by every deploy: put your own lines in the variable
// EXTRA_LOCAL_SETTINGS, which is read last, so it can change anything here.
if (!defined('MEDIAWIKI')) {
    exit;
}
$railway = static fn(string $name, string $default = ''): string => trim((string) getenv($name)) ?: $default;

// The entrypoint has checked these and shows a page when one is wrong.
$wgSitename = $railway('WIKI_NAME', 'Team Wiki');
$wgMetaNamespace = 'Project'; // stays the same when the wiki is renamed
$wgServer = $railway('WIKI_URL', 'http://localhost');
$wgLanguageCode = $railway('WIKI_LANGUAGE', 'en');
$wgScriptPath = '';
$wgArticlePath = '/wiki/$1';
$wgUsePathInfo = true;

$wgDBtype = 'mysql';
$wgDBserver = $railway('DATABASE_HOST');
$wgDBname = $railway('DATABASE_NAME');
$wgDBuser = $railway('DATABASE_USER');
$wgDBpassword = $railway('DATABASE_PASSWORD');
$wgDBprefix = '';
$wgDBTableOptions = 'ENGINE=InnoDB, DEFAULT CHARSET=binary';

$wgSecretKey = $railway('SECRET_KEY');
$wgAuthenticationTokenVersion = '1';
$wgUpgradeKey = false; // no upgrades from the browser: the entrypoint runs them

// Who may do what. Accounts are made by administrators, and only signed-in people edit.
$wgGroupPermissions['*']['createaccount'] = false;
$wgGroupPermissions['*']['autocreateaccount'] = false;
$wgGroupPermissions['*']['edit'] = false;
$wgGroupPermissions['*']['createpage'] = false;
$wgGroupPermissions['*']['createtalk'] = false;
$wgGroupPermissions['*']['read'] = strtolower($railway('PUBLIC_READ', 'false')) === 'true';
$wgGroupPermissions['sysop']['createaccount'] = true;

// The database holds the caches as well as the sessions: the job runner and Apache then see
// the same ones, and a redeploy signs nobody out. APCu is used on top where MediaWiki allows it.
$wgMainCacheType = CACHE_DB;
$wgParserCacheType = CACHE_DB;
$wgSessionCacheType = CACHE_DB;
$wgCacheDirectory = "$IP/cache";
$wgLocalisationCacheConf['storeClass'] = LCStoreStaticArray::class;
$wgLocalisationCacheConf['storeDirectory'] = "$IP/cache/l10n";
$wgJobRunRate = 0; // the entrypoint runs the queue

// Files live on the volume, outside the web root, and always go through img_auth.php, which
// asks MediaWiki whether the visitor may read them.
$wgEnableUploads = true;
$wgUploadDirectory = '/data/images';
$wgUploadPath = '/img_auth.php';
$wgFileExtensions = ['png', 'gif', 'jpg', 'jpeg', 'webp', 'svg', 'pdf', 'txt', 'csv',
    'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'mp3', 'ogg', 'webm', 'mp4'];
$wgMaxUploadSize = 100 * 1024 * 1024;
$wgUseImageMagick = true;
$wgImageMagickConvertCommand = '/usr/bin/convert';
$wgSVGConverter = 'rsvg';
$wgSVGNativeRendering = false;
$wgMaxShellMemory = 1024 * 1024; // address space, in KB; policy.xml limits the memory itself
$wgTmpDirectory = '/tmp';
$wgDiff3 = '/usr/bin/diff3';

// The site is reached over HTTPS only.
$wgCookieSecure = str_starts_with($wgServer, 'https://');
$wgPingback = false;
$wgLogos = ['icon' => '/wiki-icon.svg', '1x' => '/wiki-icon.svg', 'svg' => '/wiki-icon.svg'];
$wgFavicon = '/wiki-icon.svg';
$wgDefaultSkin = 'vector-2022';

// Email works only with an SMTP server, which Railway allows on the Pro plan and up.
$wgEnableEmail = $railway('SMTP_HOST') !== '';
$wgEnableUserEmail = false;
$wgEmailAuthentication = true;
if ($wgEnableEmail) {
    $port = (int) $railway('SMTP_PORT', '587');
    $wgSMTP = [
        'host' => ($port === 465 ? 'ssl://' : '') . $railway('SMTP_HOST'),
        'IDHost' => parse_url($wgServer, PHP_URL_HOST),
        'port' => $port,
        'auth' => $railway('SMTP_USER') !== '',
        'username' => $railway('SMTP_USER'),
        'password' => $railway('SMTP_PASSWORD'),
    ];
    $wgPasswordSender = $wgEmergencyContact = $railway('SMTP_FROM', $railway('SMTP_USER'));
}

// Problems go to the deploy log.
foreach (['exception', 'fatal', 'DBConnection', 'DBQuery'] as $channel) {
    $wgDebugLogGroups[$channel] = 'php://stderr';
}

wfLoadSkins(['Vector', 'MinervaNeue', 'MonoBook', 'Timeless']);
wfLoadExtensions([
    'CategoryTree', 'Cite', 'CiteThisPage', 'CodeEditor', 'CodeMirror', 'DiscussionTools', 'Echo',
    'Gadgets', 'ImageMap', 'InputBox', 'Linter', 'LoginNotify', 'Math', 'MultimediaViewer', 'Nuke',
    'OATHAuth', 'PageImages', 'ParserFunctions', 'Poem', 'ReplaceText', 'Scribunto',
    'SecureLinkFixer', 'SyntaxHighlight_GeSHi', 'TemplateData', 'TemplateStyles', 'TextExtracts',
    'Thanks', 'VisualEditor', 'WikiEditor',
]);
$wgDefaultUserOptions['visualeditor-enable'] = 1;
$wgVisualEditorShowBetaWelcome = false; // it says "Anyone can edit", which isn't so here
$wgPFEnableStringFunctions = true;
$wgScribuntoDefaultEngine = 'luasandbox';
// Two-factor secrets are encrypted with a key made from SECRET_KEY.
$wgOATHSecretKey = hash_hmac('sha256', 'two-factor', $wgSecretKey);

unset($railway, $port, $channel);

if (is_file('/etc/mediawiki/extra.php')) {
    require '/etc/mediawiki/extra.php';
}
