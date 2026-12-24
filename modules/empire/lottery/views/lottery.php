<?php
/**
 * The lottery's page.
 * @var ?array<string,mixed> $round @var \RealmForge\Core\Lang $lang @var \RealmForge\Core\Csrf $csrf @var int $price @var int $jackpot
 * @var ?string $resource @var bool $canBuy @var list<array<string,mixed>> $waiting @var ?array<string,mixed> $last
 * @var list<array<string,mixed>> $winners @var ?array{message:string, kind:string} $flash the word on the last action, if any
 */
use RealmForge\Modules\Lottery\Rules;

$unit = $resource === null ? '' : ' ' . $lang->name($resource, 'resource');
$list = static fn(string $numbers): string => str_replace(',', ', ', $numbers);
?>
<h1>Lottery</h1>
<?= $modImg->tag('banner', 'banner') ?>
<?php if (($flash ?? null) !== null): ?>
    <p class="notice <?= $flash['kind'] === 'error' ? 'error' : 'ok' ?>" role="status"><?= e((string)$flash['message']) ?></p>
<?php endif; ?>
<?php if ($round === null): ?>
    <p class="muted">No round is running.</p>
<?php else: ?>
    <section class="card">
        <?= $modImg->tag('tickets', 'card') ?>
        <p>Pick <?= e(Rules::PICKS) ?> different numbers from 1 to <?= e(Rules::HIGHEST) ?>. Each day after the daily run, <?= e(Rules::PICKS) ?>
            numbers are drawn. Three matches win <?= e(Rules::PRIZES[3]) ?> times the price of the ticket, four win
            <?= e(Rules::PRIZES[4]) ?> times, and all <?= e(Rules::PICKS) ?> share the jackpot.</p>
        <dl class="facts">
            <dt>Jackpot</dt><dd><?= e($lang->number($jackpot) . $unit) ?></dd>
            <dt>A ticket costs</dt><dd><?= e($lang->number($price) . $unit) ?></dd>
        </dl>
        <?php if ($canBuy): ?>
            <form method="post" action="/m/lottery/buy" class="stack">
                <?= $csrf->field() ?>
                <fieldset>
                    <legend>Your numbers</legend>
                    <?php for ($n = 1; $n <= Rules::HIGHEST; $n++): ?>
                        <label class="inline"><input type="checkbox" name="pick[]" value="<?= e($n) ?>"> <?= e($n) ?></label>
                    <?php endfor; ?>
                </fieldset>
                <div class="actions">
                    <button type="submit" name="mode" value="pick">Buy this ticket</button>
                    <button type="submit" name="mode" value="quick" class="secondary">Quick pick</button>
                </div>
            </form>
        <?php else: ?>
            <p class="muted">You need <?= e($lang->aTerm('empire')) ?> in this round to buy a ticket.</p>
        <?php endif; ?>
    </section>
    <?php if ($canBuy): ?>
        <section class="card">
            <h2>Your tickets for the next draw</h2>
            <?php if ($waiting === []): ?>
                <p class="muted">You have none.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($waiting as $t): ?><li><?= e($list((string)$t['numbers'])) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <section class="card">
        <?= $modImg->tag('draw', 'card') ?>
        <h2>The last draw</h2>
        <?php if ($last === null): ?>
            <p class="muted">There has been no draw this round.</p>
        <?php else: ?>
            <p>Day <?= e($last['day']) ?>: <strong><?= e($list((string)$last['numbers'])) ?></strong>.
                <?= e($lang->number((int)$last['tickets'])) ?> <?= (int)$last['tickets'] === 1 ? 'ticket was' : 'tickets were' ?> played.</p>
            <?php if ($winners === []): ?>
                <p class="muted">Nobody won a prize.</p>
            <?php else: ?>
                <table>
                    <thead><tr><th scope="col"><?= e($lang->term('empire', true)) ?></th><th scope="col">Matches</th><th scope="col">Prize</th></tr></thead>
                    <tbody>
                    <?php foreach ($winners as $w): ?>
                        <tr>
                            <td><?= e($w['name']) ?></td>
                            <td><?= e($w['matches']) ?></td>
                            <td class="num"><?= e($lang->number((int)$w['prize']) . $unit) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>
