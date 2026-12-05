<?php
/*
 * Identification history, kept in SQLite.
 *
 * Anope's RPC only shows the current state of each user (identified or not),
 * so identifications are found by comparing snapshots: every time the user list
 * is read (dashboard, users page, panel home page, or cron.php), the account of
 * each connection is compared with the previous snapshot. A connection that gets
 * an account it didn't have before counts as one identification.
 *
 * Tables:
 *   idents(ts, hour, account, nick)  one row per identification; hour = local 'Y-m-d H'
 *   live(k, account)                 previous snapshot: connection key → account
 *   meta(k, v)                       last_poll, first_poll
 */

class AnopeHistory
{
	/** Minimum delay between two snapshots, in seconds */
	const MIN_INTERVAL = 30;

	private static $db = false;

	public static function available(): bool
	{
		return class_exists('PDO') && in_array('sqlite', PDO::getAvailableDrivers(), true);
	}

	/**
	 * Database location: plugins/anope_rpc/data/history.sqlite,
	 * or the 'history_db' setting (absolute path) if set.
	 */
	public static function path(): string
	{
		$s = class_exists('AnopeRPC') ? AnopeRPC::settings() : [];
		if (!empty($s['history_db'])) return (string)$s['history_db'];
		return dirname(__DIR__) . '/data/history.sqlite';
	}

	/** PDO handle, or null if SQLite isn't usable (the error is kept in lastError()) */
	public static function db(): ?PDO
	{
		if (self::$db !== false) return self::$db;
		self::$db = null;
		if (!self::available()) { self::$err = t('The PHP pdo_sqlite extension is required'); return null; }
		$f = self::path();
		$dir = dirname($f);
		if (!is_dir($dir)) @mkdir($dir, 0750, true);
		if (is_dir($dir) && basename($dir) === 'data' && !is_file("$dir/.htaccess"))
			@file_put_contents("$dir/.htaccess", "Require all denied\nDeny from all\n");
		try {
			$db = new PDO('sqlite:' . $f, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
			$db->exec('PRAGMA journal_mode=WAL');
			$db->exec('PRAGMA synchronous=NORMAL');
			$db->exec('CREATE TABLE IF NOT EXISTS idents (id INTEGER PRIMARY KEY, ts INTEGER NOT NULL, hour TEXT NOT NULL, account TEXT NOT NULL, nick TEXT NOT NULL DEFAULT \'\')');
			$db->exec('CREATE INDEX IF NOT EXISTS idents_hour ON idents(hour)');
			$db->exec('CREATE TABLE IF NOT EXISTS live (k TEXT PRIMARY KEY, account TEXT NOT NULL) WITHOUT ROWID');
			$db->exec('CREATE TABLE IF NOT EXISTS meta (k TEXT PRIMARY KEY, v TEXT) WITHOUT ROWID');
			self::$db = $db;
		} catch (Throwable $e) {
			self::$err = t('Unable to open the history database %s: %s', $f, $e->getMessage());
		}
		return self::$db;
	}

	private static $err = '';
	public static function lastError(): string { return self::$err; }

	public static function meta(string $k): ?string
	{
		$db = self::db();
		if (!$db) return null;
		$st = $db->prepare('SELECT v FROM meta WHERE k = ?');
		$st->execute([$k]);
		$v = $st->fetchColumn();
		return $v === false ? null : (string)$v;
	}

	/** True when the last snapshot is older than MIN_INTERVAL (cheap check, no RPC) */
	public static function due(): bool
	{
		return time() - (int)self::meta('last_poll') >= self::MIN_INTERVAL;
	}

	/** Stable key for one connection: the UID when Anope gives it, otherwise connection details that survive a nick change */
	private static function key($u): string
	{
		$uid = ar_get($u, ['uid', 'id', 'uuid'], '');
		if (is_string($uid) && $uid !== '') return 'U:' . $uid;
		return 'H:' . md5(u_signon($u) . '|' . u_ip($u) . '|' . u_ident($u) . '|' . u_host($u) . '|' . u_real($u) . '|' . u_server($u));
	}

	/**
	 * Compares the current user list with the previous snapshot and stores new identifications.
	 * Returns the number of identifications recorded, or null when skipped.
	 */
	public static function record(array $users, bool $force = false): ?int
	{
		$db = self::db();
		if (!$db || !$users) return null;
		$now = time();
		try {
			$db->exec('BEGIN IMMEDIATE');
			$last = (int)self::meta('last_poll');
			if (!$force && $now - $last < self::MIN_INTERVAL) { $db->exec('ROLLBACK'); return null; }

			$prev = [];
			foreach ($db->query('SELECT k, account FROM live') as $r) $prev[$r['k']] = $r['account'];

			$cur = [];
			$new = 0;
			$ins = $db->prepare('INSERT INTO idents (ts, hour, account, nick) VALUES (?, ?, ?, ?)');
			foreach ($users as $u) {
				$k = self::key($u);
				$acc = u_account($u);
				$cur[$k] = $acc;
				// First snapshot ever: only remember who is already identified, don't count it
				if ($last === 0 || $acc === '' || ($prev[$k] ?? '') === $acc) continue;
				// Connected since the last snapshot → probably identified on connect (SASL / NickServ)
				// Otherwise the exact time is unknown: it happened between the two snapshots, use now.
				$s = u_signon($u);
				$ts = (!isset($prev[$k]) && $s > $last && $s <= $now) ? $s : $now;
				$ins->execute([$ts, date('Y-m-d H', $ts), $acc, u_nick($u)]);
				$new++;
			}

			$db->exec('DELETE FROM live');
			$put = $db->prepare('INSERT OR REPLACE INTO live (k, account) VALUES (?, ?)');
			foreach ($cur as $k => $a) $put->execute([$k, $a]);
			$m = $db->prepare('INSERT OR REPLACE INTO meta (k, v) VALUES (?, ?)');
			$m->execute(['last_poll', (string)$now]);
			if ($last === 0) $m->execute(['first_poll', (string)$now]);
			$db->exec('COMMIT');
			return $new;
		} catch (Throwable $e) {
			try { $db->exec('ROLLBACK'); } catch (Throwable $e2) {}
			self::$err = $e->getMessage();
			return null;
		}
	}

	/**
	 * Counts per bucket.
	 * $unit: 'hour' (last $n hours), 'day' (last $n days), 'month' (last $n months).
	 * Returns ['labels' => [...], 'count' => [...], 'accounts' => [...], 'keys' => [...]]
	 */
	public static function series(string $unit, int $n): array
	{
		$keys = []; $labels = [];
		$now = time();
		$en = ar_lang() === 'en';
		for ($i = $n - 1; $i >= 0; $i--) {
			switch ($unit) {
				case 'hour':
					$t = $now - $i * 3600;
					$keys[] = date('Y-m-d H', $t);
					$labels[] = date($en ? 'ga' : 'H\h', $t);
					break;
				case 'day':
					$t = strtotime("-$i day", strtotime('today', $now));
					$keys[] = date('Y-m-d', $t);
					$labels[] = date($en ? 'M j' : 'd/m', $t);
					break;
				default:
					$t = strtotime("-$i month", strtotime(date('Y-m-01', $now)));
					$keys[] = date('Y-m', $t);
					$labels[] = ar_month($t);
			}
		}
		$len = ['hour' => 13, 'day' => 10, 'month' => 7][$unit] ?? 7;
		$count = array_fill_keys($keys, 0);
		$accs = array_fill_keys($keys, 0);
		$db = self::db();
		if ($db && $keys) {
			$st = $db->prepare("SELECT substr(hour, 1, $len) AS b, COUNT(*) AS c, COUNT(DISTINCT account) AS a
				FROM idents WHERE hour >= ? GROUP BY b");
			$st->execute([substr($keys[0], 0, $len) . ($len === 13 ? '' : ($len === 10 ? ' 00' : '-01 00'))]);
			foreach ($st as $r) if (isset($count[$r['b']])) { $count[$r['b']] = (int)$r['c']; $accs[$r['b']] = (int)$r['a']; }
		}
		return ['keys' => $keys, 'labels' => $labels, 'count' => array_values($count), 'accounts' => array_values($accs)];
	}

	/** Totals since a local 'Y-m-d H' key: [identifications, distinct accounts] */
	public static function totalSince(string $hourKey): array
	{
		$db = self::db();
		if (!$db) return [0, 0];
		$st = $db->prepare('SELECT COUNT(*), COUNT(DISTINCT account) FROM idents WHERE hour >= ?');
		$st->execute([$hourKey]);
		$r = $st->fetch(PDO::FETCH_NUM);
		return [(int)$r[0], (int)$r[1]];
	}

	/** Most frequent accounts since a local 'Y-m-d H' key */
	public static function topAccounts(string $hourKey, int $limit = 10): array
	{
		$db = self::db();
		if (!$db) return [];
		$st = $db->prepare('SELECT account, COUNT(*) c FROM idents WHERE hour >= ? GROUP BY account ORDER BY c DESC LIMIT ' . (int)$limit);
		$st->execute([$hourKey]);
		$out = [];
		foreach ($st as $r) $out[$r['account']] = (int)$r['c'];
		return $out;
	}
}

/** Short localised month name ("Jan 26", "janv. 26") without depending on the intl extension */
function ar_month(int $ts): string
{
	static $m = [
		'en' => ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
		'fr' => ['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'],
		'es' => ['ene.','feb.','mar.','abr.','may.','jun.','jul.','ago.','sept.','oct.','nov.','dic.'],
		'de' => ['Jan.','Feb.','März','Apr.','Mai','Juni','Juli','Aug.','Sept.','Okt.','Nov.','Dez.'],
		'nl' => ['jan.','feb.','mrt.','apr.','mei','jun.','jul.','aug.','sep.','okt.','nov.','dec.'],
		'pl' => ['sty','lut','mar','kwi','maj','cze','lip','sie','wrz','paź','lis','gru'],
	];
	$l = $m[ar_lang()] ?? $m['en'];
	return $l[(int)date('n', $ts) - 1] . ' ' . date('y', $ts);
}
