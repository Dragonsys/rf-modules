<?php
/**
 * The vendor's page in Corner Kings: it replaces the engine's empire page, which is built around land, people and
 * buildings, with the evening's clock, the stand, the style item, the health permits, the day's hires and the cooks.
 * The sections keep the engine's keys (the stand is `empire.land`, the cooks `empire.workers`), so a ruleset layout
 * can still move them.
 *
 * @var \RealmForge\Engine\Empire $empire @var \RealmForge\Rulesets\Cornerkings\CornerKingsRuleset $rules
 * @var array $news @var ?array $flash @var array $report
 * @var list<string> $night what the nightly runs did since the last visit
 * @var ?array{unit:string, left:int, per_day:int, resets_at:int, shows_at:?int} $clock the daily clock
 * @var array{totals:array<string,float>, sources:list<array<string,mixed>>} $bonuses @var int $now
 * @var ?\RealmForge\Core\GamePaths $paths the game's web paths (RealmForge 0.6, docs/RULESETS.md "Paths")
 * @var \RealmForge\Core\Csrf $csrf @var \RealmForge\Core\Lang $lang @var \RealmForge\Core\Images $img
 */
// the engine's own partials (the tabs, the bonuses), which a ruleset's template reaches from the engine's View class
$partials = dirname((new \ReflectionClass(\RealmForge\Core\View::class))->getFileName(), 2) . '/Views/partials';
$s = $empire->state;
$v = $rules->vendor($s);
$fmt = static fn(int $n): string => \RealmForge\Engine\DayClock::format($clock['unit'] ?? 'minutes', $n);
$money = static fn(int $n): string => '$' . $lang->number($n);
$items = $rules->styleItems();
$permits = $s->resource('permits');
$cooks = $v['cooks'];
$config = $rules->corner();
$hiresLeft = max(0, (int)$config['cooks']['hires_a_day'] - $v['hires']);
$poor = ($s->effects['income'] ?? 1.0) < 1.0;
// A game page's address as this ruleset names it (the paths section; RealmForge 0.5 has no helper and keeps /empire).
$to = isset($paths) ? [$paths, 'url'] : static fn(string $path): string => $path;
?>
<h1><?= e($empire->name) ?></h1>

<?php include $partials . '/empire_tabs.php'; ?>
<?php if (($night ?? []) !== []): ?>
    <?php $ui->open('empire.since', 'card report'); ?>
        <h2>Since your last visit</h2>
        <ul><?php foreach ($night as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
    <?php $ui->close(); ?>
<?php endif; ?>
<?php if ($report !== []): ?>
    <?php $ui->open('empire.report', 'card report'); ?>
        <h2>Turn report</h2>
        <ul><?php foreach ($report as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
    <?php $ui->close(); ?>
<?php endif; ?>

<?php $ui->open('empire.overview'); ?>
    <h2>Tonight</h2>
    <dl class="facts">
        <?php if ($clock !== null): ?>
        <dt>Time left</dt><dd><?= e($fmt($empire->turns)) ?> of <?= e($fmt($clock['per_day'])) ?>
            <br><span class="muted">A new day in <?= e($lang->span(max(0, $clock['resets_at'] - $now))) ?> (<?= e(gmdate('H:i', $clock['resets_at'])) ?> UTC).
            <?php if ($clock['shows_at'] !== null): ?>It is <?= e(\RealmForge\Engine\DayClock::storyTime($clock['shows_at'])) ?> on the street.<?php endif; ?></span></dd>
        <?php endif; ?>
        <dt><?= $img->tag('resources', 'cash', 'icon') ?> <?= e($lang->name('cash', 'resource')) ?></dt><dd><?= e($money($s->resource('cash'))) ?></dd>
        <dt>Worth</dt><dd><?= e($money($empire->score)) ?>
            <br><span class="muted">Your cash, what each cook asks for her hours, and what you have put into your stand and style. This is your score.</span></dd>
        <dt>Cooks</dt><dd><?= e(count($cooks)) ?> of <?= e($config['cooks']['max']) ?></dd>
        <?php if ($poor): ?><dt>Business</dt><dd class="warn">Poor: your takings are cut for a while.</dd><?php endif; ?>
    </dl>
<?php $ui->close(); ?>

<?php $ui->open('empire.stores'); ?>
    <h2>Your stand</h2>
    <dl class="facts">
        <dt>Stand</dt><dd><?php if ($v['street'] > 0): ?><?= e($rules->place($v['street'])) ?>
            <br><span class="muted">Sells back for <?= e($money($rules->standRefund($v['street']))) ?>.</span>
            <?php else: ?>None. You are standing at <?= e($rules->place($v['at'])) ?>.<?php endif; ?></dd>
        <dt>Style</dt><dd><?= e($lang->name($items[$v['style'] - 1], 'style')) ?> (item <?= e($v['style']) ?> of <?= e(count($items)) ?>)
            <?php if ($v['style'] < count($items)): ?>
                <br><span class="muted">Next: <?= e($lang->name($items[$v['style']], 'style')) ?>, <?= e($money($rules->stylePrice($v['style'] + 1))) ?>.</span>
            <?php endif; ?></dd>
        <dt><?= $img->tag('resources', 'permits', 'icon') ?> <?= e($lang->name('permits', 'resource')) ?></dt><dd><?= e($permits) ?>
            <br><span class="muted"><?= e($money((int)$config['permits']['price'])) ?> each; they cover cook<?= $permits === 1 ? '' : 's' ?> 1<?= $permits > 1 ? ' to ' . e($permits) : '' ?> against the inspector.</span></dd>
        <dt>Hires today</dt><dd><?= e($v['hires']) ?> of <?= e($config['cooks']['hires_a_day']) ?> (<?= e($hiresLeft) ?> left)</dd>
    </dl>
    <p><a href="<?= e($to('/empire/actions')) ?>"><?= e($lang->page('actions')) ?></a>: set up a stand, buy style items and health permits, hire cooks, and deal with your rivals.</p>
<?php $ui->close(); ?>

<?php $ui->open('empire.workers'); ?>
    <h2>Your cooks</h2>
    <?php if ($cooks === []): ?>
        <p class="muted">You have no cooks. Cooks earn for you overnight; you need a stand to hire one.</p>
    <?php else: ?>
    <table>
        <thead><tr><th class="num">#</th><th>Cook</th><th class="num">Asks an hour</th><th class="num">Hours</th><th class="num">Asks a day</th><th>Inspector</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($cooks as $i => $cook): ?>
            <tr>
                <td class="num"><?= e($i + 1) ?></td>
                <td><?= e($cook['name']) ?></td>
                <td class="num"><?= e($money($cook['rate'])) ?></td>
                <td class="num"><?= e($cook['hours']) ?></td>
                <td class="num"><?= e($money($rules::cookValue($cook))) ?></td>
                <td><?= $rules::covered($permits, $i + 1) ? 'Covered by a permit' : '<span class="warn">Not covered</span>' ?></td>
                <td>
                    <form method="post" action="<?= e($to('/empire/act/act')) ?>" class="inline">
                        <?= $csrf->field() ?>
                        <input type="hidden" name="back" value="<?= e($to('/empire/actions')) ?>">
                        <input type="hidden" name="action" value="release">
                        <input type="hidden" name="item" value="cook_<?= e($i + 1) ?>">
                        <button type="submit" class="small secondary" aria-label="Let <?= e($cook['name']) ?> go">Let go</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="muted">Cooks hold your permits in the order you hired them. A cook's rate drifts a little every night.</p>
    <?php endif; ?>
<?php $ui->close(); ?>

<?php include $partials . '/bonuses.php'; ?>

<?php if ($news !== []): ?>
<?php $ui->open('empire.news'); ?>
    <h2>Your news</h2>
    <ul class="news">
    <?php foreach ($news as $n): ?>
        <li><span class="muted"><?= e(gmdate('j M H:i', $n['created_at'])) ?></span> <?= e($lang->t('news.' . $n['event'], $n['params'])) ?></li>
    <?php endforeach; ?>
    </ul>
<?php $ui->close(); ?>
<?php endif; ?>
<?= $ui->place('empire') ?>
