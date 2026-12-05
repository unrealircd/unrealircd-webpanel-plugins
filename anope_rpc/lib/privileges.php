<?php
/*
 * Catalogue of Anope 2.1 oper privileges and command permissions,
 * taken from the "Available privileges" / "Available commands" lists in anope.example.conf.
 * Descriptions are English source strings, translated through t() (lang/*.php).
 */

const AR_OPER_PRIVILEGES = [
	'botserv/administration'      => 'View and assign private BotServ bots',
	'botserv/fantasy'             => 'Use fantasy commands (!op, !kick…) without the FANTASY channel privilege',
	'chanserv/administration'     => 'Modify the settings of any channel, including changing its founder',
	'chanserv/access/list'        => 'View the access and akick lists of any channel (read-only)',
	'chanserv/access/modify'      => 'Modify the access and akick lists of any channel, and use ENFORCE',
	'chanserv/auspex'             => 'See all information in ChanServ INFO',
	'chanserv/no-register-limit'  => 'Register an unlimited number of channels and nicks',
	'chanserv/kick'               => 'Kick and ban users from channels through ChanServ',
	'chanserv/drop/override'      => 'Drop channels without a confirmation code',
	'memoserv/info'               => 'See all information in MemoServ INFO',
	'memoserv/set-limit'          => 'Set the maximum number of stored memos for any user or channel',
	'memoserv/no-limit'           => 'Send memos without being stopped by limits and throttling',
	'nickserv/alist'              => 'See the channel access list of other users (ALIST)',
	'nickserv/auspex'             => 'See all information in NickServ INFO',
	'nickserv/cert'               => 'Modify the TLS certificate list of other users',
	'nickserv/confirm/email'      => 'Confirm the e-mail address change of other users',
	'nickserv/confirm/register'   => 'Confirm the account registration of other users',
	'nickserv/drop'               => 'Drop the nicks of other users',
	'nickserv/drop/display'       => 'Drop display nicks when preservedisplay is enabled',
	'nickserv/drop/override'      => 'Drop nicks without a confirmation code',
	'nickserv/recover'            => 'Recover the nicks of other users',
	'nickserv/resend'             => 'Resend confirmation codes by e-mail',
	'operserv/config'             => 'Modify the services configuration',
	'operserv/oper/modify'        => 'Add and remove services operators with at most the same privileges',
	'protected'                   => 'Cannot be kicked from channels by services',
];

const AR_OPER_COMMANDS = [
	'botserv/bot/add'             => 'Create BotServ bots (BOT ADD)',
	'botserv/bot/change'          => 'Modify existing BotServ bots (BOT CHANGE)',
	'botserv/bot/del'             => 'Delete BotServ bots (BOT DEL)',
	'botserv/set/nobot'           => 'Prevent bots from being assigned to a channel (SET NOBOT)',
	'botserv/set/private'         => 'Make a bot private, assignable by staff only (SET PRIVATE)',
	'chanserv/drop'               => 'Drop any registered channel',
	'chanserv/getkey'             => 'Get the key (+k) of any channel (GETKEY)',
	'chanserv/invite'             => 'Use ChanServ INVITE as staff',
	'chanserv/list'               => 'List all registered channels, including private and suspended ones',
	'chanserv/saset/noexpire'     => 'Stop a channel from expiring (SET NOEXPIRE)',
	'chanserv/suspend'            => 'Suspend and unsuspend channels',
	'chanserv/topic'              => 'Use ChanServ TOPIC as staff',
	'global/global'               => 'Send a global message to every user',
	'global/queue'                => 'Queue multi-line global messages',
	'global/server'               => 'Send a global message to a single server',
	'hostserv/del'                => 'Remove the vhosts of users (DEL, DELALL)',
	'hostserv/list'               => 'List all vhosts',
	'hostserv/set'                => 'Assign vhosts to users (SET, SETALL)',
	'memoserv/sendall'            => 'Send a memo to every registered user',
	'memoserv/staff'              => 'Send a memo to all services staff',
	'nickserv/ajoin'              => 'Manage the auto-join list of other users',
	'nickserv/getemail'           => 'Find accounts by e-mail address (GETEMAIL)',
	'nickserv/list'               => 'List all registered nicks, including suspended and unconfirmed ones',
	'nickserv/saset/autoop'       => 'Change the auto-op setting of other users',
	'nickserv/saset/display'      => 'Change the display nick of other users',
	'nickserv/saset/email'        => 'Change the e-mail address of other users',
	'nickserv/saset/greet'        => 'Change the greet message of other users',
	'nickserv/saset/keepmodes'    => 'Change the keepmodes setting of other users',
	'nickserv/saset/language'     => 'Change the language of other users',
	'nickserv/saset/message'      => 'Change how services talk to other users (notice or message)',
	'nickserv/saset/neverop'      => 'Change the neverop setting of other users',
	'nickserv/saset/noexpire'     => 'Stop the nicks of other users from expiring',
	'nickserv/saset/password'     => 'Change the password of other users',
	'nickserv/saset/private'      => 'Change the private setting of other users',
	'nickserv/saset/protect'      => 'Change the nick protection of other users',
	'nickserv/saset/url'          => 'Change the URL of other users',
	'nickserv/suspend'            => 'Suspend and unsuspend accounts',
	'operserv/akill'              => 'Manage network bans (AKILL)',
	'operserv/chankill'           => 'Ban every user in a channel (CHANKILL)',
	'operserv/chanlist'           => 'List all channels on the network',
	'operserv/config'             => 'View the services configuration (CONFIG)',
	'operserv/exception'          => 'Manage session limit exceptions',
	'operserv/forbid'             => 'Forbid nicks, channels and e-mail addresses (FORBID)',
	'operserv/ignore'             => 'Make services ignore users',
	'operserv/jupe'               => 'Jupe (fake) a server',
	'operserv/kick'               => 'Kick users from any channel through OperServ',
	'operserv/kill'               => 'Disconnect users from the network (KILL)',
	'operserv/logsearch'          => 'Search the services logs',
	'operserv/mode'               => 'Change the modes of any channel',
	'operserv/modinfo'            => 'View information about loaded modules',
	'operserv/modload'            => 'Load, reload and unload modules',
	'operserv/news'               => 'Manage the logon, oper and random news',
	'operserv/noop'               => 'Remove every oper from a server (NOOP)',
	'operserv/oper'               => 'Manage services operators (OPER)',
	'operserv/quit'               => 'Stop services immediately without saving',
	'operserv/reload'             => 'Reload the services configuration',
	'operserv/restart'            => 'Restart services',
	'operserv/seen'               => 'Manage the SEEN database',
	'operserv/session'            => 'View the session list (connections per host)',
	'operserv/set'                => 'Change runtime options (read-only, debug, super-admin…)',
	'operserv/shutdown'           => 'Shut down services after saving the databases',
	'operserv/snline'             => 'Manage real name bans (SNLINE)',
	'operserv/sqline'             => 'Manage nick and channel bans (SQLINE)',
	'operserv/stats'              => 'View services statistics',
	'operserv/svs'                => 'Force nick changes, joins and parts (SVSNICK, SVSJOIN, SVSPART)',
	'operserv/umode'              => 'Change the user modes of any user',
	'operserv/update'             => 'Save the databases now',
	'operserv/userlist'           => 'List all users on the network',
];

/** Normalises an RPC value (array or space-separated string) to a list of patterns */
function ar_oper_patterns($v): array
{
	if (is_string($v)) $v = preg_split('/\s+/', trim($v));
	if (!is_array($v)) return [];
	return array_values(array_filter(array_map(fn($x) => is_scalar($x) ? trim((string)$x) : '', $v), 'strlen'));
}

/**
 * Same rules as Anope: wildcards (* ?) are allowed, "~" negates, and the first matching entry wins.
 * Returns the pattern that decided, prefixed with "~" when it denies, or null if nothing matched.
 */
function ar_oper_match(string $perm, array $patterns): ?string
{
	foreach ($patterns as $p) {
		$neg = str_starts_with($p, '~');
		$glob = $neg ? substr($p, 1) : $p;
		$re = '/^' . str_replace(['\*', '\?'], ['.*', '.'], preg_quote($glob, '/')) . '$/i';
		if (preg_match($re, $perm)) return $p;
	}
	return null;
}

/**
 * Splits a catalogue into what the oper has and has not, grouped by service.
 * Entries the oper has that are not in the catalogue are added (without description).
 * Returns ['yes' => [service => [perm => [desc, rule]]], 'no' => [...], 'counts' => [yes, total]]
 */
function ar_oper_access(array $catalog, array $patterns): array
{
	foreach ($patterns as $p) {
		$name = ltrim($p, '~');
		if (!str_contains($name, '*') && !str_contains($name, '?') && !isset($catalog[$name])) $catalog[$name] = '';
	}
	ksort($catalog);
	$out = ['yes' => [], 'no' => []]; $yes = 0;
	foreach ($catalog as $perm => $desc) {
		$rule = ar_oper_match($perm, $patterns);
		$ok = $rule !== null && !str_starts_with($rule, '~');
		$svc = str_contains($perm, '/') ? explode('/', $perm, 2)[0] : t('other');
		$out[$ok ? 'yes' : 'no'][$svc][$perm] = [$desc !== '' ? t($desc) : '', $rule];
		if ($ok) $yes++;
	}
	$out['counts'] = [$yes, count($catalog)];
	return $out;
}

/** HTML for one "has access / no access" block */
function ar_oper_access_html(string $title, array $acc): string
{
	$col = function (array $groups, bool $ok): string {
		if (!$groups) return '<div class="text-muted small p-2">' . th($ok ? 'Nothing' : 'Full access') . '</div>';
		$h = '';
		foreach ($groups as $svc => $items) {
			$h .= '<div class="anope-perm-svc">' . ar_h($svc) . '</div><ul class="anope-perm-list">';
			foreach ($items as $perm => [$desc, $rule]) {
				$why = $rule !== null && $rule !== $perm
					? ' <span class="anope-perm-rule" title="' . th('Matching rule') . '">' . ar_h($rule) . '</span>' : '';
				$h .= '<li class="' . ($ok ? 'ok' : 'ko') . '"><span class="ic">' . ($ok ? '✔' : '✘') . '</span><div><code>' . ar_h($perm) . '</code>' . $why
					. ($desc !== '' ? '<div class="small text-muted">' . ar_h($desc) . '</div>' : '') . '</div></li>';
			}
			$h .= '</ul>';
		}
		return $h;
	};
	[$y, $n] = $acc['counts'];
	return '<h6 class="mt-2">' . ar_h($title) . ' <span class="badge badge-secondary">' . $y . ' / ' . $n . '</span></h6>'
		. '<div class="row"><div class="col-md-6"><div class="anope-perm-head ok">' . th('Has access (%d)', $y) . '</div>' . $col($acc['yes'], true) . '</div>'
		. '<div class="col-md-6"><div class="anope-perm-head ko">' . th('No access (%d)', $n - $y) . '</div>' . $col($acc['no'], false) . '</div></div>';
}
