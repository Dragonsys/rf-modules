<?php
/**
 * The god's page in Seventh Day: it replaces the engine's empire page, which is built around land, people and
 * buildings, with the day's actions, the followers (the score), energy and respect, the miracles known and the next one,
 * the peak, enemies and allies, the safety from other gods' miracles, and the final battle. The sections keep the
 * engine's keys (the overview, the stores, and the miracles as `empire.workers`), so a ruleset layout can still move them.
 *
 * @var \RealmForge\Engine\Empire $empire @var \RealmForge\Rulesets\Seventh\SeventhRuleset $rules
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
$g = $rules->god($s);
$config = $rules->seventh();
$miracles = $rules->miracles();
$followers = $s->resource('followers');
$energy = $s->resource('energy');
$respect = $s->resource('respect');
$next = $g['tier'] < count($miracles) ? $miracles[$g['tier']] : null;
$fading = $g['tier'] > 0 && $followers < $g['peak'] * (float)$config['devise']['forget_below'];
$safe = count(array_filter($g['shield'], static fn(int $until): bool => $until > $now));
$days = (int)$config['final']['days'];
$percent = static fn(float $share): int => (int)round($share * 100);
// A game page's address as the running ruleset names it (the paths section; RealmForge 0.5 has no helper and keeps /empire).
$to = isset($paths) ? [$paths, 'url'] : static fn(string $path): string => $path;
?>
<h1><?= e($empire->name) ?></h1>

<?php include $partials . '/empire_tabs.php'; ?>
<?php if (($night ?? []) !== []): ?>
    <?php $ui->open('empire.since', 'card report'); ?>
        <h2><?= e($lang->t('show.since')) ?></h2>
        <ul><?php foreach ($night as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
    <?php $ui->close(); ?>
<?php endif; ?>
<?php if ($report !== []): ?>
    <?php $ui->open('empire.report', 'card report'); ?>
        <h2><?= e($lang->t('show.report')) ?></h2>
        <ul><?php foreach ($report as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
    <?php $ui->close(); ?>
<?php endif; ?>

<?php if ($g['final'] > 0): ?>
    <?php $ui->open('empire.turns', 'card report'); ?>
        <h2><?= e($lang->t('show.final')) ?></h2>
        <p><?= e($lang->t('show.final_text', ['day' => $g['final'], 'days' => $days])) ?></p>
    <?php $ui->close(); ?>
<?php endif; ?>

<?php $ui->open('empire.overview'); ?>
    <h2><?= e($lang->t('show.today')) ?></h2>
    <dl class="facts">
        <?php if ($clock !== null): ?>
        <dt><?= e($lang->t('show.actions')) ?></dt><dd><?= e($empire->turns) ?> <?= e($lang->t('show.of')) ?> <?= e($clock['per_day']) ?>
            <br><span class="muted"><?= e($lang->t('show.new_day', ['span' => $lang->span(max(0, $clock['resets_at'] - $now)), 'time' => gmdate('H:i', $clock['resets_at'])])) ?></span></dd>
        <?php endif; ?>
        <dt><?= $img->tag('resources', 'followers', 'icon') ?> <?= e($lang->name('followers', 'resource')) ?></dt><dd><?= e($lang->number($followers)) ?>
            <br><span class="muted"><?= e($lang->t('show.score_note')) ?></span></dd>
        <dt><?= e($lang->t('show.peak')) ?></dt><dd><?= e($lang->number($g['peak'])) ?></dd>
        <dt><?= $img->tag('resources', 'energy', 'icon') ?> <?= e($lang->name('energy', 'resource')) ?></dt><dd><?= e($energy) ?> <?= e($lang->t('show.of')) ?> <?= e($rules->energyMax()) ?>
            <br><span class="muted"><?= e($lang->t('show.energy_note', ['rest' => (int)$config['energy']['rest']])) ?></span></dd>
        <dt><?= $img->tag('resources', 'respect', 'icon') ?> <?= e($lang->name('respect', 'resource')) ?></dt><dd><?= e($respect) ?>
            <br><span class="muted"><?= e($lang->t('show.respect_note')) ?></span></dd>
        <dt><?= e($lang->t('show.strength')) ?></dt><dd><?= e($lang->number((int)round($rules->strength($s)))) ?>
            <br><span class="muted"><?= e($lang->t('show.strength_note')) ?></span></dd>
    </dl>
<?php $ui->close(); ?>

<?php $ui->open('empire.stores'); ?>
    <h2><?= e($lang->t('show.standing')) ?></h2>
    <dl class="facts">
        <dt><?= e($lang->t('show.miracles')) ?></dt><dd><?= e($g['tier']) ?> <?= e($lang->t('show.of')) ?> <?= e(count($miracles)) ?></dd>
        <?php if ($fading): ?>
            <dt><?= e($lang->t('show.fading')) ?></dt><dd class="warn"><?= e($lang->t('show.fading_text', ['miracle' => $miracles[$g['tier'] - 1], 'percent' => $percent((float)$config['devise']['forget_below']), 'peak' => $g['peak']])) ?></dd>
        <?php endif; ?>
        <dt><?= e($lang->t('show.next')) ?></dt><dd><?php if ($next === null): ?><?= e($lang->t('show.all_devised')) ?>
            <?php else: ?><?= e($lang->name($next, 'miracle')) ?> (<?= e($lang->t('show.tier', ['tier' => $g['tier'] + 1])) ?>)
                <br><span class="muted"><?= e($lang->t('show.next_need', ['need' => $rules->devisePrice($g['tier'] + 1), 'have' => $followers, 'cost' => $rules->miracleCost($g['tier'] + 1)])) ?></span><?php endif; ?></dd>
        <dt><?= e($lang->t('show.enemies')) ?></dt><dd><?= e(count($g['enemies'])) ?> <?= e($lang->t('show.of')) ?> <?= e((int)$config['enemies']['max']) ?>
            <br><span class="muted"><?= e($lang->t('show.enemies_note')) ?></span></dd>
        <dt><?= e($lang->t('show.ally')) ?></dt><dd><?= e($lang->t($g['ally'] > 0 ? 'show.ally_named' : 'show.ally_none')) ?>
            <br><span class="muted"><?= e($lang->t('show.ally_note')) ?></span></dd>
        <?php if ($safe > 0): ?>
            <dt><?= e($lang->t('show.safe')) ?></dt><dd><?= e($lang->t('show.safe_text', ['n' => $safe])) ?></dd>
        <?php endif; ?>
    </dl>
    <p><a href="<?= e($to('/empire/actions')) ?>"><?= e($lang->page('actions')) ?></a>: <?= e($lang->t('show.heavens_text')) ?></p>
<?php $ui->close(); ?>

<?php $ui->open('empire.workers'); ?>
    <h2><?= e($lang->t('show.known')) ?></h2>
    <?php if ($g['tier'] < 1): ?>
        <p class="muted"><?= e($lang->t('show.none_known', ['need' => $rules->devisePrice(1)])) ?></p>
    <?php else: ?>
    <table>
        <thead><tr><th class="num"><?= e($lang->t('show.tier_head')) ?></th><th><?= e($lang->t('show.miracle_head')) ?></th>
            <th class="num"><?= e($lang->t('show.energy_head')) ?></th><th class="num"><?= e($lang->t('show.power_head')) ?></th>
            <th class="num"><?= e($lang->t('show.share_head')) ?></th></tr></thead>
        <tbody>
        <?php for ($tier = 1; $tier <= $g['tier']; $tier++): ?>
            <tr>
                <td class="num"><?= e($tier) ?></td>
                <td><?= e($lang->name($miracles[$tier - 1], 'miracle')) ?></td>
                <td class="num"><?= e($rules->miracleCost($tier)) ?></td>
                <td class="num"><?= e($lang->number((int)round($tier * sqrt($followers)))) ?></td>
                <td class="num"><?= e($percent($rules->convertShare($tier))) ?>%</td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>
    <p class="muted"><?= e($lang->t('show.known_note')) ?></p>
    <?php endif; ?>
<?php $ui->close(); ?>

<?php include $partials . '/bonuses.php'; ?>

<?php if ($news !== []): ?>
<?php $ui->open('empire.news'); ?>
    <h2><?= e($lang->t('show.news')) ?></h2>
    <ul class="news">
    <?php foreach ($news as $n): ?>
        <li><span class="muted"><?= e(gmdate('j M H:i', $n['created_at'])) ?></span> <?= e($lang->t('news.' . $n['event'], $n['params'])) ?></li>
    <?php endforeach; ?>
    </ul>
<?php $ui->close(); ?>
<?php endif; ?>
<?= $ui->place('empire') ?>
