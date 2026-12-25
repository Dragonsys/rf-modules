<?php
/**
 * The moneylender's page.
 * @var ?array<string,mixed> $round @var \RealmForge\Core\Lang $lang @var \RealmForge\Core\Csrf $csrf @var ?string $resource @var bool $empire
 * @var bool $loans @var bool $vaultOpen @var int $interest @var int $term @var int $banDays @var int $creditShare @var int $feeBasis
 * @var int $vaultCap @var int $now @var int $worth @var int $limit @var int $room @var int $owed @var ?int $dueAt @var int $bannedUntil
 * @var int $vault @var int $held @var list<array<string,mixed>> $history
 * @var ?array{message:string, kind:string} $flash the word on the last action, if any
 */
$unit = $resource === null ? '' : ' ' . $lang->name($resource, 'resource');
$sum = static fn(int $n): string => $lang->number($n) . $unit;
$rate = static fn(int $basis): string => rtrim(rtrim(number_format($basis / 100, 2, '.', ''), '0'), '.') . '%';
$at = static fn(int $t): string => gmdate('Y-m-d H:i', $t) . ' UTC';
$overdue = $owed > 0 && $dueAt !== null && $dueAt <= $now;
$banned = $bannedUntil > $now;
$kinds = ['loan' => 'Loan', 'repayment' => 'Repayment', 'interest' => 'Interest', 'collection' => 'Collection', 'deposit' => 'Vault deposit',
    'withdrawal' => 'Vault withdrawal'];
?>
<h1>Moneylender</h1>
<?= $modImg->tag('banner', 'banner') ?>
<?php if (($flash ?? null) !== null): ?>
    <p class="notice <?= $flash['kind'] === 'error' ? 'error' : 'ok' ?>" role="status"><?= e((string)$flash['message']) ?></p>
<?php endif; ?>
<?php if ($round === null): ?>
    <p class="muted">No round is running.</p>
<?php elseif ($resource === null): ?>
    <p class="muted">The moneylender is not set up in this game.</p>
<?php elseif (!$empire): ?>
    <p class="muted">You need <?= e($lang->aTerm('empire')) ?> in this round to deal with the moneylender.</p>
<?php else: ?>
    <section class="card">
        <?= $modImg->tag('loans', 'card') ?>
        <h2>Loans</h2>
        <p>The moneylender lends up to <?= e($creditShare) ?>% of what your <?= e($lang->term('empire')) ?> is worth. Interest of
            <?= e($rate($interest)) ?> is added to what you owe at each daily run. A loan falls due <?= e($term) ?>
            <?= $term === 1 ? 'day' : 'days' ?> after you start owing; then the moneylender takes what it can from your
            <?= e($lang->name($resource, 'resource')) ?> and your vault, and you cannot borrow for <?= e($banDays) ?>
            <?= $banDays === 1 ? 'day' : 'days' ?> after each collection. What is still owed stays owed.</p>
        <dl class="facts">
            <dt>Worth</dt><dd><?= e($lang->number($worth)) ?></dd>
            <dt>You may owe at most</dt><dd><?= e($sum($limit)) ?></dd>
            <dt>You owe</dt><dd><?= e($sum($owed)) ?></dd>
            <?php if ($dueAt !== null): ?>
                <dt>Due</dt><dd><?= e($at($dueAt)) ?><?= $overdue ? ' (overdue)' : '' ?></dd>
            <?php endif; ?>
            <dt>You hold</dt><dd><?= e($sum($held)) ?></dd>
        </dl>
        <?php if ($banned): ?>
            <p class="muted">The moneylender will not lend to you until <?= e($at($bannedUntil)) ?>.</p>
        <?php endif; ?>
        <?php if (!$loans): ?>
            <p class="muted">The moneylender is not making new loans right now.</p>
        <?php elseif ($overdue): ?>
            <p class="muted">Your loan is overdue. Repay it before you borrow again.</p>
        <?php elseif (!$banned && $room > 0): ?>
            <form method="post" action="/m/moneylender/borrow" class="stack">
                <?= $csrf->field() ?>
                <label>Borrow (up to <?= e($sum($room)) ?>) <input type="text" name="amount" inputmode="numeric" autocomplete="off" required></label>
                <div class="actions"><button type="submit">Borrow</button></div>
            </form>
        <?php elseif (!$banned): ?>
            <p class="muted">You already owe as much as the moneylender allows.</p>
        <?php endif; ?>
        <?php if ($owed > 0): ?>
            <form method="post" action="/m/moneylender/repay" class="stack">
                <?= $csrf->field() ?>
                <label>Repay <input type="text" name="amount" inputmode="numeric" autocomplete="off"></label>
                <div class="actions">
                    <button type="submit">Repay this much</button>
                    <button type="submit" name="mode" value="all" class="secondary">Repay all I can</button>
                </div>
            </form>
        <?php endif; ?>
    </section>
    <section class="card">
        <?= $modImg->tag('vault', 'card') ?>
        <h2>Vault</h2>
        <p>Money in the vault is out of your <?= e($lang->term('empire')) ?>, so attacks and thieves cannot reach it. Putting
            money in costs a fee of <?= e($rate($feeBasis)) ?>; taking it out is free. It holds at most <?= e($sum($vaultCap)) ?>.
            If you do not repay a loan that has fallen due, the moneylender takes from the vault too.</p>
        <dl class="facts">
            <dt>In the vault</dt><dd><?= e($sum($vault)) ?></dd>
            <dt>You hold</dt><dd><?= e($sum($held)) ?></dd>
        </dl>
        <?php if (!$vaultOpen): ?>
            <p class="muted">The vault is not taking money right now.</p>
        <?php elseif ($vault >= $vaultCap): ?>
            <p class="muted">The vault is full.</p>
        <?php else: ?>
            <form method="post" action="/m/moneylender/deposit" class="stack">
                <?= $csrf->field() ?>
                <label>Put in <input type="text" name="amount" inputmode="numeric" autocomplete="off" required></label>
                <div class="actions"><button type="submit">Put in the vault</button></div>
            </form>
        <?php endif; ?>
        <?php if ($vault > 0): ?>
            <form method="post" action="/m/moneylender/withdraw" class="stack">
                <?= $csrf->field() ?>
                <label>Take out <input type="text" name="amount" inputmode="numeric" autocomplete="off"></label>
                <div class="actions">
                    <button type="submit">Take out this much</button>
                    <button type="submit" name="mode" value="all" class="secondary">Take everything out</button>
                </div>
            </form>
        <?php endif; ?>
    </section>
    <section class="card">
        <h2>Latest dealings</h2>
        <?php if ($history === []): ?>
            <p class="muted">You have not dealt with the moneylender yet.</p>
        <?php else: ?>
            <table>
                <thead><tr><th scope="col">When</th><th scope="col">What</th><th scope="col">Amount</th><th scope="col">Fee</th>
                    <th scope="col">Owed after</th><th scope="col">Vault after</th></tr></thead>
                <tbody>
                <?php foreach ($history as $h): ?>
                    <tr>
                        <td><?= e($at((int)$h['at'])) ?></td>
                        <td><?= e($kinds[$h['kind']] ?? $h['kind']) ?></td>
                        <td class="num"><?= e($lang->number((int)$h['amount'])) ?></td>
                        <td class="num"><?= e($lang->number((int)$h['fee'])) ?></td>
                        <td class="num"><?= e($lang->number((int)$h['owed_after'])) ?></td>
                        <td class="num"><?= e($lang->number((int)$h['vault_after'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
<?php endif; ?>
