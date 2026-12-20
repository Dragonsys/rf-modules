<?php
/**
 * Corner Kings' Street work page: the ruleset's own actions in two groups (the vendor's own business, and tricks played
 * on rivals), each with what it costs in minutes and cash and the form its fields need, the result of the last action,
 * and the orders waiting for the night. It replaces the engine's page for the `actions` page of actions; the same
 * actions are in the API (`act`).
 *
 * @var \RealmForge\Engine\Empire $empire @var \RealmForge\Rulesets\Cornerkings\CornerKingsRuleset $rules @var string $page @var string $back
 * @var ?\RealmForge\Core\GamePaths $paths the game's web paths (RealmForge 0.6, docs/RULESETS.md "Paths")
 * @var array<string,array<string,mixed>> $actions @var list<array<string,mixed>> $queued @var bool $protected
 * @var list<array{empire_id:int, name:string}> $others @var string $turnUnit what turns are counted in (turns or minutes)
 * @var ?array{action:string, result:array<string,mixed>} $outcome the last action's answer, shown once
 * @var \RealmForge\Core\Csrf $csrf @var \RealmForge\Core\Lang $lang
 */
// the engine's own partials (the tabs), which a ruleset's template reaches from the engine's View class
$partials = dirname((new \ReflectionClass(\RealmForge\Core\View::class))->getFileName(), 2) . '/Views/partials';
$names = array_column($others, 'name', 'empire_id');
$turnWord = static fn(array $t): string => \RealmForge\Engine\DayClock::formatRange($turnUnit, $t[0], $t[1]);
$money = static fn(int $n): string => '$' . $lang->number($n);
$config = $rules->corner();
$v = $rules->vendor($empire->state);
$items = $rules->styleItems();
$own = ['stand', 'style', 'permits', 'hire', 'release', 'dine'];
$rival = ['lookup', 'theft', 'poach', 'bribe', 'police', 'sabotage'];
$last = is_array($outcome['result']['result'] ?? null) ? $outcome['result']['result'] : null;
$say = $last === null ? null : ($last['queued'] ?? false
    ? $lang->t('did.queued')
    : (isset($last['did']) ? $lang->t('did.' . $last['did'], $last + ['resource' => 'cash']) : null));

/** What each action costs besides minutes, and what it does, for the prices that change. */
$note = static function (string $key) use ($rules, $config, $v, $items, $money, $lang): string {
    return match ($key) {
        'stand' => 'A stand costs ' . $money((int)$config['stand']['price']) . ' times the street squared: '
            . implode(', ', array_map(static fn(int $n): string => $rules->place($n) . ' ' . $money($rules->standPrice($n)),
                [1, 10, (int)$config['stand']['streets']])) . '. Your old stand sells back for '
            . (int)round((float)$config['stand']['refund'] * 100) . '% of its price'
            . ($v['street'] > 0 ? ' (' . $money($rules->standRefund($v['street'])) . ' now).' : '.'),
        'style' => $v['style'] < count($items)
            ? 'Next: ' . $lang->name($items[$v['style']], 'style') . ', ' . $money($rules->stylePrice($v['style'] + 1)) . '.'
            : 'You own every style item.',
        'permits' => $money((int)$config['permits']['price']) . ' each, as many as you can pay for.',
        'bribe' => 'Deposit ' . $money((int)$config['bribe']['max']) . ' now; the bribe is ' . $money((int)$config['bribe']['min']) . ' to '
            . $money((int)$config['bribe']['max']) . ', and what is left of the deposit comes back overnight.',
        'dine' => 'The owner wants ' . $money((int)$config['diner']['price']) . ', and you must own the best style item and have no cooks.',
        default => '',
    };
};
$fieldLabel = static fn(string $key, string $field, string $fallback): string => $lang->has("field.$key.$field") ? $lang->t("field.$key.$field") : $fallback;
// A game page's address as this ruleset names it (the paths section; RealmForge 0.5 has no helper and keeps /empire).
$to = isset($paths) ? [$paths, 'url'] : static fn(string $path): string => $path;
?>
<h1><?= e($title) ?></h1>
<?php include $partials . '/empire_tabs.php'; ?>

<?php $ui->open('actions.list', ''); ?>
<?php if ($say !== null): ?>
    <section class="card report">
        <h2>What happened</h2>
        <p><?= e($say) ?></p>
        <p class="muted">It cost <?= e(\RealmForge\Engine\DayClock::format($turnUnit, (int)($outcome['result']['turns'] ?? 0))) ?>
            of your evening; you have <?= e(\RealmForge\Engine\DayClock::format($turnUnit, $empire->turns)) ?> left.</p>
    </section>
<?php endif; ?>

<?php foreach ([['Your business', $own], ['Your rivals', $rival]] as [$heading, $keys]): ?>
    <h2><?= e($heading) ?></h2>
    <?php foreach ($keys as $key): if (!isset($actions[$key])) { continue; } $a = $actions[$key]; ?>
    <?php
    $id = 'ra_' . $key;
    $hint = $lang->has('hint.' . $key) ? $lang->t('hint.' . $key) : null;
    $wantsTarget = in_array('target', $a['params'], true);
    $blocked = $protected && !$a['in_protection'];
    ?>
    <section class="card">
        <h3><?= e($lang->name($key, 'action')) ?></h3>
        <?php if ($hint !== null): ?><p><?= e($hint) ?></p><?php endif; ?>
        <p class="muted">
            Costs <?= e($turnWord($a['turns'])) ?><?php if ($a['cost'] !== []): ?> and <?= e($money((int)($a['cost']['cash'] ?? 0))) ?> now<?php endif; ?>.
            <?= e($note($key)) ?>
            <?php if ($a['queue'] === 'nightly'): ?>It is carried out overnight.<?php endif; ?>
        </p>
        <?php if ($blocked): ?>
            <p class="muted">Not while your <?= e($lang->term('empire')) ?> is under protection.</p>
        <?php elseif ($wantsTarget && $others === []): ?>
            <p class="muted">There is no other <?= e($lang->term('empire')) ?> to choose.</p>
        <?php elseif ($key === 'release' && $v['cooks'] === []): ?>
            <p class="muted">You have no cooks to let go.</p>
        <?php else: ?>
            <form method="post" action="<?= e($to('/empire/act/act')) ?>" class="row">
                <?= $csrf->field() ?>
                <input type="hidden" name="back" value="<?= e($back) ?>">
                <input type="hidden" name="action" value="<?= e($key) ?>">
                <?php if ($wantsTarget): ?>
                    <label for="<?= e($id) ?>_target"><?= e($lang->term('empire', true)) ?></label>
                    <select id="<?= e($id) ?>_target" name="target">
                        <?php foreach ($others as $o): ?><option value="<?= e($o['empire_id']) ?>"><?= e($o['name']) ?></option><?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <?php if (in_array('item', $a['params'], true)): ?>
                    <label for="<?= e($id) ?>_item"><?= e($fieldLabel($key, 'item', 'Choice')) ?></label>
                    <select id="<?= e($id) ?>_item" name="item">
                        <?php foreach ($a['items'] as $item): ?>
                            <?php if ($key === 'release' && (int)substr($item, 5) > count($v['cooks'])) { continue; } ?>
                            <option value="<?= e($item) ?>"><?= e($lang->name($item, 'item')) ?><?php if ($key === 'release'): ?>: <?= e($v['cooks'][(int)substr($item, 5) - 1]['name']) ?><?php endif; ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <?php if ($key === 'stand'): ?>
                    <?php $best = $rules->bestStreet($empire->state); $cash = (int)$empire->state->resource('cash'); ?>
                    <label for="<?= e($id) ?>_amount"><?= e($fieldLabel($key, 'amount', 'Street')) ?></label>
                    <select id="<?= e($id) ?>_amount" name="amount">
                        <?php for ($n = 1; $n <= (int)$config['stand']['streets']; $n++): if ($n === $v['street']) { continue; } $cost = $rules->standCost($empire->state, $n); ?>
                            <option value="<?= e($n) ?>"<?= $n === $best ? ' selected' : '' ?><?= $cost > $cash ? ' disabled' : '' ?>><?= e($lang->t($cost > $cash ? 'stand.option_dear' : 'stand.option', ['place' => $rules->place($n), 'price' => $lang->number($rules->standPrice($n)), 'cost' => $lang->number($cost)])) ?></option>
                        <?php endfor; ?>
                    </select>
                <?php elseif (in_array('amount', $a['params'], true)): ?>
                    <label for="<?= e($id) ?>_amount"><?= e($fieldLabel($key, 'amount', 'How many')) ?></label>
                    <input id="<?= e($id) ?>_amount" name="amount" type="number" min="1" max="<?= e($a['max_amount']) ?>" value="1">
                <?php endif; ?>
                <button type="submit" class="small"><?= e($lang->name($key, 'action')) ?></button>
            </form>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
<?php endforeach; ?>
<?php $ui->close(); ?>

<?php if ($queued !== []): ?>
<?php $ui->open('actions.waiting'); ?>
    <h2>Waiting for tonight</h2>
    <table>
        <thead><tr><th>Order</th><th><?= e($lang->term('empire', true)) ?></th><th>Cook</th></tr></thead>
        <tbody>
        <?php foreach ($queued as $q): ?>
            <tr>
                <td><?= e($lang->name($q['action'], 'action')) ?></td>
                <td><?= e($q['target_id'] === null ? '' : ($names[$q['target_id']] ?? '')) ?></td>
                <td><?= e(isset($q['params']['item']) ? $lang->name((string)$q['params']['item'], 'item') : '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php $ui->close(); ?>
<?php endif; ?>
<?= $ui->place('actions') ?>
