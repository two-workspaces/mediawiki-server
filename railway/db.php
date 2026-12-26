<?php
// Database steps for the Railway entrypoint.
//   check -> 0 connected (prints "installed", "empty" or "partial"),
//            2 credentials or database refused, 3 unreachable
//   clear -> drops the tables of an install that was cut off before it finished
//   jobs  -> prints how many jobs wait in the queue
$fail = function (string $m, int $code = 1): never { echo $m, "\n"; exit($code); };
error_reporting(0); // failures arrive as exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = mysqli_init();
    $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    $db->real_connect(getenv('DATABASE_HOST'), getenv('DATABASE_USER'), getenv('DATABASE_PASSWORD'), getenv('DATABASE_NAME'));
} catch (mysqli_sql_exception $e) {
    // 1044/1045/1698: the server refused these credentials; 1049: no such database;
    // 1130: this host may not connect, which an interrupted first start of MariaDB leaves behind.
    $fail($e->getMessage(), in_array($e->getCode(), [1044, 1045, 1049, 1130, 1698], true) ? 2 : 3);
}
$one = fn(string $sql) => $db->query($sql)->fetch_row()[0] ?? null;
$tables = array_column($db->query('SHOW TABLES')->fetch_all(), 0);
// The entrypoint makes the administrator last, so a wiki without one never finished and
// was never open to anyone.
$state = !$tables ? 'empty'
    : (in_array('user_groups', $tables, true) && $one("SELECT COUNT(*) FROM user_groups WHERE ug_group = 'sysop'") > 0 ? 'installed' : 'partial');

switch ($argv[1] ?? '') {
case 'check':
    exit("$state\n");
case 'clear':
    if ($state !== 'partial') $fail('nothing to clear');
    if (!array_intersect(['objectcache', 'page', 'user', 'site_stats', 'updatelog', 'actor'], $tables)) {
        $fail("The database holds tables that are not MediaWiki's: " . implode(', ', array_slice($tables, 0, 5)));
    }
    if (in_array('revision', $tables, true) && $one('SELECT COUNT(*) FROM revision') > 5) {
        $fail('The wiki in this database has pages but no administrator. Restore the database from a backup.');
    }
    $db->query('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($tables as $t) $db->query('DROP TABLE `' . str_replace('`', '``', $t) . '`');
    exit(0);
case 'jobs':
    exit($one('SELECT COUNT(*) FROM job WHERE job_attempts < 3') . "\n");
}
exit(64);
