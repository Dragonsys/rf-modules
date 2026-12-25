<?php
/**
 * The casino's page. A ruleset may reword the heading, the opening line and the line about what a game costs with the
 * language lines `casino.title`, `casino.intro` and `casino.cost` (which gets `{cost}`).
 * @var ?array<string,mixed> $round @var \RealmForge\Core\Lang $lang @var \RealmForge\Core\Csrf $csrf @var ?string $resource @var bool $empire
 * @var int $held @var ?int $top @var int|array<int,int>|null $cost @var list<array<string,mixed>> $games @var ?array<string,mixed> $open
 * @var list<array<string,mixed>> $recent @var ?array{message:string, kind:string} $flash the word on the last move, if any
 */
$unit = $resource === null ? '' : ' ' . mb_strtolower($lang->name($resource, 'resource'));
$sum = static fn(int $n): string => $lang->number($n) . $unit;
$say = static fn(string $key, string $plain, array $params = []): string => $lang->has("casino.$key") ? $lang->t("casino.$key", $params) : $plain;
$price = is_array($cost) ? ($cost[0] === $cost[1] ? (string)$cost[0] : $cost[0] . ' to ' . $cost[1]) : (string)(int)$cost;
$free = $cost === null || $cost === 0 || $cost === [0, 0];
?>
<h1><?= e($say('title', 'Casino')) ?></h1>
<?= $modImg->tag('banner', 'banner') ?>
<?php if (($flash ?? null) !== null): ?>
    <p class="notice <?= $flash['kind'] === 'error' ? 'error' : 'ok' ?>" role="status"><?= e((string)$flash['message']) ?></p>
<?php endif; ?>
<?php if ($round === null): ?>
    <p class="muted">No round is running.</p>
<?php elseif ($resource === null): ?>
    <p class="muted">The casino is not set up in this game.</p>
<?php elseif (!$empire): ?>
    <p class="muted">You need <?= e($lang->aTerm('empire')) ?> in this round to play.</p>
<?php else: ?>
    <section class="card">
        <p><?= e($say('intro', 'Six games to try your luck at, all against the house. Pick one, set your bet and see how it goes. The house keeps a small edge in every game, so play for fun and bet only what you can spare.')) ?></p>
        <dl class="facts">
            <dt>You hold</dt><dd><?= e($sum($held)) ?></dd>
            <dt>Top bet</dt><dd><?= e($top === null ? 'No limit but what you hold' : $sum($top)) ?></dd>
            <?php if (!$free): ?>
                <dt>A game costs</dt><dd><?= e($say('cost', $price . ' turns', ['cost' => $price])) ?></dd>
            <?php endif; ?>
        </dl>
        <?php if ($top === 0): ?>
            <p class="muted">You hold too little to place a bet, so the tables are closed to you until you have more.</p>
        <?php endif; ?>
    </section>
    <?php if ($open !== null): ?>
        <section class="card">
            <?= $modImg->tag($open['key'], 'card') ?>
            <h2><?= e($open['title']) ?></h2>
            <p><?= e($open['shown']) ?></p>
            <p class="muted">Your bet of <?= e($sum($open['stake'])) ?> is on the table.</p>
            <form method="post" action="/m/casino/move" class="actions">
                <?= $csrf->field() ?>
                <?php foreach ($open['actions'] as $action => $label): ?>
                    <button type="submit" name="action" value="<?= e($action) ?>"><?= e($label) ?></button>
                <?php endforeach; ?>
            </form>
        </section>
    <?php elseif ($top !== 0): ?>
        <?php foreach ($games as $game): ?>
            <?php if ($game['on']): ?>
                <section class="card">
                    <?= $modImg->tag($game['key'], 'card') ?>
                    <h2><?= e($game['title']) ?></h2>
                    <p><?= e($game['about']) ?></p>
                    <form method="post" action="/m/casino/play" class="stack">
                        <?= $csrf->field() ?>
                        <input type="hidden" name="game" value="<?= e($game['key']) ?>">
                        <?php if ($game['bets'] !== []): ?>
                            <fieldset>
                                <legend>Your bet</legend>
                                <?php foreach ($game['bets'] as $bet): ?>
                                    <p>
                                        <label class="inline"><input type="radio" name="type" value="<?= e($bet['type']) ?>" required>
                                            <?= e($bet['label']) ?> (pays <?= e($bet['pays']) ?> to 1)</label>
                                        <select name="pick[<?= e($bet['type']) ?>]" aria-label="<?= e($bet['label']) ?>">
                                            <?php foreach ($bet['options'] as $value => $words): ?>
                                                <option value="<?= e((string)$value) ?>"><?= e($words) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </p>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endif; ?>
                        <label>Bet<?= e($unit) ?> <input type="text" name="stake" inputmode="numeric" autocomplete="off" required></label>
                        <div class="actions"><button type="submit">Play <?= e(strtolower($game['title'])) ?></button></div>
                    </form>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
    <section class="card">
        <h2>Your latest games</h2>
        <?php if ($recent === []): ?>
            <p class="muted">You have not played yet.</p>
        <?php else: ?>
            <table>
                <thead><tr><th scope="col">Game</th><th scope="col">Bet</th><th scope="col">Result</th><th scope="col">What happened</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $g): ?>
                    <?php $won = $g['back'] - $g['stake']; ?>
                    <tr>
                        <td><?= e($g['title']) ?></td>
                        <td class="num"><?= e($sum($g['stake'])) ?></td>
                        <td class="num"><?= e(($won > 0 ? '+' : ($won < 0 ? '-' : '')) . $sum(abs($won))) ?></td>
                        <td><?= e($g['shown']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
<?php endif; ?>
