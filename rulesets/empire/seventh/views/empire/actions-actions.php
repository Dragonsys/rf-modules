<?php
/**
 * Seventh Day's Heavens page: the ruleset's own actions in two groups (what a god does for itself, and what it does
 * with other gods), each with what it costs in actions and energy and the form its fields need, and the result of the
 * last action. It replaces the engine's page for the `actions` page of actions; the same actions are in the API (`act`).
 *
 * @var \RealmForge\Engine\Empire $empire @var \RealmForge\Rulesets\Seventh\SeventhRuleset $rules @var string $page @var string $back
 * @var ?\RealmForge\Core\GamePaths $paths the game's web paths (RealmForge 0.6, docs/RULESETS.md "Paths")
 * @var array<string,array<string,mixed>> $actions @var list<array<string,mixed>> $queued @var bool $protected
 * @var list<array{empire_id:int, name:string}> $others @var string $turnUnit what turns are counted in (turns or minutes)
 * @var ?array{action:string, result:array<string,mixed>} $outcome the last action's answer, shown once
 * @var \RealmForge\Core\Csrf $csrf @var \RealmForge\Core\Lang $lang
 */
// the engine's own partials (the tabs), which a ruleset's template reaches from the engine's View class
$partials = dirname((new \ReflectionClass(\RealmForge\Core\View::class))->getFileName(), 2) . '/Views/partials';
$config = $rules->seventh();
$g = $rules->god($empire->state);
$miracles = $rules->miracles();
$energy = $empire->state->resource('energy');
$own = ['rest', 'devise'];
$withGods = ['miracle', 'enemy', 'ally', 'work', 'respect', 'banish', 'end'];
$last = is_array($outcome['result']['result'] ?? null) ? $outcome['result']['result'] : null;
$say = $last !== null && isset($last['did']) ? $lang->t('did.' . $last['did'], $last) : null;
$count = static fn(int $n): string => $lang->t($n === 1 ? 'actions.one' : 'actions.many', ['n' => $n]);
$pct = static fn(float $share): int => (int)round($share * 100);

/** What each action costs besides actions, and what it does, for the numbers that change. */
$note = static function (string $key) use ($rules, $config, $g, $miracles, $lang, $pct, $empire): string {
    return match ($key) {
        'rest' => $lang->t('note.rest', ['low' => $pct((float)$config['rest']['growth'][0]), 'high' => $pct((float)$config['rest']['growth'][1]),
            'flat' => (int)$config['rest']['flat'], 'energy' => (int)$config['energy']['rest'], 'max' => (int)$config['energy']['max']]),
        'devise' => $g['tier'] < count($miracles)
            ? $lang->t('note.devise', ['miracle' => $miracles[$g['tier']], 'tier' => $g['tier'] + 1, 'need' => $rules->devisePrice($g['tier'] + 1),
                'have' => $empire->state->resource('followers')])
            : $lang->t('note.devise_done'),
        'miracle' => $lang->t('note.miracle', ['base' => (int)$config['miracle']['energy_base'], 'per' => (int)$config['miracle']['energy_per_tier']]),
        'enemy' => $lang->t('note.enemy', ['n' => count($g['enemies']), 'max' => (int)$config['enemies']['max']]),
        'work' => $lang->t('note.work', ['percent' => $pct((float)$config['ally']['work'])]),
        'respect' => $lang->t('note.respect', ['percent' => $pct((float)$config['respect']['followers']), 'hours' => (int)$config['respect']['hours']]),
        'banish' => $lang->t('note.banish', ['below' => (int)$config['banish']['below']]),
        'end' => $lang->t('note.end', ['percent' => $pct((float)$config['end']['chance'])]),
        default => '',
    };
};
// A game page's address as the running ruleset names it (the paths section; RealmForge 0.5 has no helper and keeps /empire).
$to = isset($paths) ? [$paths, 'url'] : static fn(string $path): string => $path;
?>
<h1><?= e($title) ?></h1>
<?php include $partials . '/empire_tabs.php'; ?>

<?php $ui->open('actions.list', ''); ?>
<?php if ($say !== null): ?>
    <section class="card report">
        <h2><?= e($lang->t('page.happened')) ?></h2>
        <p><?= e($say) ?></p>
        <p class="muted"><?= e($lang->t('page.cost_left', ['spent' => (int)($outcome['result']['turns'] ?? 0), 'left' => $empire->turns])) ?></p>
    </section>
<?php endif; ?>

<?php foreach ([[$lang->t('page.own'), $own], [$lang->t('page.others'), $withGods]] as [$heading, $keys]): ?>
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
        <p class="muted"><?= e($lang->t('page.costs', ['cost' => $count((int)$a['turns'][0])])) ?> <?= e($note($key)) ?></p>
        <?php if ($blocked): ?>
            <p class="muted"><?= e($lang->t('page.protected')) ?></p>
        <?php elseif ($wantsTarget && $others === []): ?>
            <p class="muted"><?= e($lang->t('page.no_other')) ?></p>
        <?php elseif ($key === 'miracle' && $g['tier'] < 1): ?>
            <p class="muted"><?= e($lang->t('page.no_miracle', ['need' => $rules->devisePrice(1)])) ?></p>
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
                    <label for="<?= e($id) ?>_item"><?= e($lang->has("field.$key.item") ? $lang->t("field.$key.item") : 'Choice') ?></label>
                    <select id="<?= e($id) ?>_item" name="item">
                        <?php foreach ($a['items'] as $i => $item): if ($i + 1 > $g['tier']) { break; } ?>
                            <?php $cost = $rules->miracleCost($i + 1); ?>
                            <option value="<?= e($item) ?>"<?= $i + 1 === $g['tier'] ? ' selected' : '' ?><?= $cost > $energy ? ' disabled' : '' ?>><?= e($lang->t($cost > $energy ? 'miracle.option_dear' : 'miracle.option', ['miracle' => $item, 'tier' => $i + 1, 'cost' => $cost])) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <button type="submit" class="small"><?= e($lang->name($key, 'action')) ?></button>
            </form>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
<?php endforeach; ?>
<?php $ui->close(); ?>
<?= $ui->place('actions') ?>
