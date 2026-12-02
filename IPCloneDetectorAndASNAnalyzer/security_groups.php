<?php
require_once "../../inc/common.php";
require_once "../../inc/header.php";
require_once(UPATH . "/inc/connection.php");
global $rpc;

function sg_e($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/* Render a criteria value (bool / array / object / scalar) */
function sg_value($v)
{
    if (is_bool($v)) {
        return $v ? 'yes' : 'no';
    }
    if (is_array($v)) {
        return implode(', ', array_map(function ($x) {
            return is_scalar($x) ? sg_e($x) : sg_e(json_encode($x));
        }, $v));
    }
    if (is_object($v)) {
        return sg_e(json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
    return sg_e($v);
}

$error = null;
$groups = [];

/* ---- Security groups list (JSON-RPC: security_group.list) ---- */
try {
    $res = $rpc->query('security_group.list');
    if ($res === false) {
        $error = "security_group.list failed: " . ($rpc->error ?? 'unknown error') .
            " (code " . ($rpc->errno ?? '?') . "). This requires UnrealIRCd 6.1 or later and an rpc-user allowed to call security_group.*.";
    } else {
        $groups = $res->list ?? [];
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}

/* ---- Details of each group (JSON-RPC: security_group.get) ---- */
$details = [];
foreach ($groups as $g) {
    try {
        $d = $rpc->query('security_group.get', ['name' => $g->name]);
        $details[$g->name] = ($d === false) ? null : $d;
    } catch (Exception $e) {
        $details[$g->name] = null;
    }
}

/* ---- Connected users per security group ---- */
$members = [];
$users = [];
try {
    $users = $rpc->user()->getAll();
} catch (Exception $e) {
    $users = [];
}
foreach ($users as $u) {
    $sgs = $u->user->{'security-groups'} ?? [];
    foreach ($sgs as $sg) {
        $members[$sg][] = $u->name;
    }
}
foreach ($members as &$list) {
    natcasesort($list);
}
unset($list);

usort($groups, function ($a, $b) {
    return (($a->priority ?? 0) <=> ($b->priority ?? 0)) ?: strcasecmp($a->name, $b->name);
});

$builtinCount = count(array_filter($groups, function ($g) {
    return !empty($g->builtin);
}));
$hidden = ['name', 'priority', 'public', 'builtin'];
?>
<style>
    .irc-sg {
        --irc-border: rgba(127, 127, 127, .28);
        --irc-tint: rgba(127, 127, 127, .07);
        --irc-th: rgba(127, 127, 127, .16);
        --irc-accent: #3b6cf6;
        --irc-accent-soft: rgba(59, 108, 246, .12);
        --irc-radius: 14px;
        max-width: 1600px;
        margin: 0 auto;
        padding: 20px 16px 48px;
    }

    .irc-sg .sg-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .irc-sg .sg-header h2 {
        margin: 0;
        font-size: 1.6rem;
        font-weight: 700;
    }

    .irc-sg .sg-header p {
        margin: 2px 0 0;
        opacity: .65;
        font-size: .92rem;
    }

    .irc-sg .sg-card {
        border: 1px solid var(--irc-border);
        border-radius: var(--irc-radius);
        background: var(--bs-body-bg, transparent);
        overflow: hidden;
    }

    .irc-sg .sg-toolbar {
        padding: 12px 16px;
        border-bottom: 1px solid var(--irc-border);
    }

    .irc-sg .sg-toolbar input {
        width: 100%;
        max-width: 360px;
        padding: 7px 12px;
        border: 1px solid var(--irc-border);
        border-radius: 999px;
        background: transparent;
        color: inherit;
    }

    .irc-sg .sg-scroll {
        overflow-x: auto;
    }

    .irc-sg table {
        width: 100%;
        border-collapse: collapse;
        font-size: .9rem;
    }

    .irc-sg th,
    .irc-sg td {
        padding: 9px 14px;
        border-bottom: 1px solid var(--irc-border);
        text-align: left;
        vertical-align: top;
    }

    .irc-sg thead th {
        background: var(--irc-th);
        font-weight: 600;
        white-space: nowrap;
    }

    .irc-sg tbody tr:nth-child(even) td {
        background: var(--irc-tint);
    }

    .irc-sg tbody tr:hover td {
        background: var(--irc-accent-soft);
    }

    .irc-sg .sg-name {
        font-weight: 600;
        font-family: var(--bs-font-monospace, monospace);
    }

    .irc-sg .sg-badge {
        display: inline-block;
        padding: 1px 9px;
        border-radius: 999px;
        font-size: .75rem;
        font-weight: 600;
        border: 1px solid var(--irc-border);
    }

    .irc-sg .sg-builtin {
        background: rgba(108, 117, 125, .15);
    }

    .irc-sg .sg-custom {
        background: var(--irc-accent-soft);
        color: var(--irc-accent);
    }

    .irc-sg .sg-crit {
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .irc-sg .sg-crit li {
        margin: 1px 0;
    }

    .irc-sg .sg-crit code {
        margin-right: 4px;
    }

    .irc-sg details summary {
        cursor: pointer;
        font-weight: 600;
    }

    .irc-sg .sg-members {
        margin-top: 6px;
        max-height: 200px;
        overflow-y: auto;
        line-height: 1.7;
    }

    .irc-sg .sg-members a {
        margin-right: 8px;
    }

    .irc-sg .sg-foot {
        padding: 10px 16px;
        font-size: .85rem;
        opacity: .75;
    }
</style>

<div class="irc-sg">
    <div class="sg-header">
        <div>
            <h2>Security groups</h2>
            <p>Security groups currently loaded on the server, sorted by priority (lower number = higher priority).</p>
        </div>
    </div>

    <?php if ($error) : ?>
        <div class="alert alert-danger" role="alert"><?= sg_e($error) ?></div>
    <?php else : ?>
        <section class="sg-card">
            <div class="sg-toolbar">
                <input type="search" id="sgFilter" placeholder="Filter security groups..." autocomplete="off">
            </div>
            <div class="sg-scroll">
                <table id="sgTable">
                    <thead>
                        <tr>
                            <th>Priority</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Public</th>
                            <th>Criteria</th>
                            <th>Connected users</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($groups)) : ?>
                            <tr>
                                <td colspan="6">No security group found.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($groups as $g) :
                            $d = $details[$g->name] ?? null;
                            $m = $members[$g->name] ?? [];
                        ?>
                            <tr>
                                <td><?= (int)($g->priority ?? 0) ?></td>
                                <td class="sg-name"><?= sg_e($g->name) ?></td>
                                <td>
                                    <?php if (!empty($g->builtin)) : ?>
                                        <span class="sg-badge sg-builtin">built-in</span>
                                    <?php else : ?>
                                        <span class="sg-badge sg-custom">custom</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= !empty($g->public) ? '✅' : '—' ?></td>
                                <td>
                                    <?php if ($d === null) : ?>
                                        <em>details unavailable</em>
                                    <?php else :
                                        $crit = array_diff_key((array)$d, array_flip($hidden));
                                    ?>
                                        <?php if (empty($crit)) : ?>
                                            <em>—</em>
                                        <?php else : ?>
                                            <ul class="sg-crit">
                                                <?php foreach ($crit as $k => $v) : ?>
                                                    <li><code><?= sg_e($k) ?></code><?= sg_value($v) ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (empty($m)) : ?>
                                        0
                                    <?php else : ?>
                                        <details>
                                            <summary><?= count($m) ?></summary>
                                            <div class="sg-members">
                                                <?php foreach ($m as $nick) : ?>
                                                    <a href="<?= sg_e(get_config("base_url")) ?>users/details.php?nick=<?= urlencode($nick) ?>"><?= sg_e($nick) ?></a>
                                                <?php endforeach; ?>
                                            </div>
                                        </details>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="sg-foot">
                <strong><?= count($groups) ?></strong> security groups
                (<?= (int)$builtinCount ?> built-in, <?= count($groups) - (int)$builtinCount ?> custom)
                &middot; <?= count($users) ?> connected users
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
    (function() {
        var input = document.getElementById('sgFilter');
        if (!input) return;
        input.addEventListener('input', function() {
            var q = this.value.toLowerCase();
            document.querySelectorAll('#sgTable tbody tr').forEach(function(tr) {
                tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
            });
        });
    })();
</script>
<?php
require_once "../../inc/footer.php";
?>
