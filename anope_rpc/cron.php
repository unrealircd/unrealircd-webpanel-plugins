<?php
/*
 * Takes a snapshot of the users for the identification history.
 * Run it every minute from cron, as the web server user, e.g. in /etc/cron.d/anope_rpc:
 *
 *   * * * * * www-data php /var/www/html/unrealircd-webpanel/plugins/anope_rpc/cron.php -q
 *
 * Without it, snapshots are only taken while someone has a panel page open,
 * so identifications made by users who connect and leave in between are missed.
 * Options: -q = print nothing on success (errors are always printed).
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }

$GLOBALS['anope_cron_done'] = false;

/**
 * The snapshot itself. It runs as a shutdown function so it also happens when the
 * webpanel's bootstrap ends the script early (e.g. a redirect to the login page + exit).
 */
function anope_cron_run(): void
{
	if ($GLOBALS['anope_cron_done']) return;
	$GLOBALS['anope_cron_done'] = true;
	while (ob_get_level() > 0) @ob_end_clean();
	global $argv;
	$quiet = in_array('-q', $argv ?? [], true);
	try {
		require_once __DIR__ . '/lib/client.php';
		$rpc = AnopeRPC::instance();
		$rpc->setCacheTtl(0); // always a fresh list, never the pages' cache
		$users = $rpc->listFull('anope.listUsers', 'anope.user');
		$n = AnopeHistory::record($users, true);
		if ($n === null)
			throw new RuntimeException($users ? (AnopeHistory::lastError() ?: 'history database unavailable') : 'Anope returned no users');
		AnopeHistory::db()->prepare('INSERT OR REPLACE INTO meta (k, v) VALUES (?, ?)')->execute(['cron_last', (string)time()]);
		if (!$quiet) {
			$from = function_exists('get_config') && is_array(get_config('anope_rpc')) ? 'webpanel settings' : 'plugin config.php';
			echo date('c') . ' ' . count($users) . " users, $n new identification(s) → " . AnopeHistory::path() . " ($from)\n";
		}
	} catch (Throwable $e) {
		fwrite(STDERR, date('c') . ' anope_rpc cron: ' . $e->getMessage() . ' [db: ' . (class_exists('AnopeHistory') ? AnopeHistory::path() : '?') . ', user: ' . (function_exists('posix_geteuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? posix_geteuid()) : get_current_user()) . "]\n");
		exit(1);
	}
}
register_shutdown_function('anope_cron_run');

// Load the webpanel so the settings saved in Settings → General (and the encrypted token) are available.
// If that fails, the plugin's own config.php is used.
$panel = realpath(__DIR__ . '/../..');
if ($panel && is_file("$panel/inc/common.php")) {
	chdir($panel);
	$_SERVER += ['REQUEST_URI' => '/plugins/anope_rpc/cron.php', 'SCRIPT_NAME' => '/plugins/anope_rpc/cron.php', 'HTTP_HOST' => 'localhost', 'REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1'];
	try { ob_start(); require_once "$panel/inc/common.php"; }
	catch (Throwable $e) { fwrite(STDERR, "anope_rpc cron: webpanel not loaded ({$e->getMessage()}), using config.php\n"); }
}
anope_cron_run();
