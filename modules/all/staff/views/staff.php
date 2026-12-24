<?php
/**
 * The staff list's public page.
 * @var string $title @var string $intro
 * @var list<array{name:string,role:string,contact_kind:string,contact:string,href:?string}> $members
 * @var bool $canMessage true when the viewer is a signed-in player and players can write to each other in this game
 * @var string $messagesUrl the messages page, at the running ruleset's path for it
 */
?>
<h1><?= e($title) ?></h1>
<?= $modImg->tag('banner', 'banner') ?>
<section class="card">
    <?php if ($intro !== ''): ?>
        <p><?= e($intro) ?></p>
    <?php endif; ?>
    <?php if ($members === []): ?>
        <p>No staff are listed yet.</p>
    <?php else: ?>
        <table>
            <thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">How to reach them</th></tr></thead>
            <tbody>
            <?php foreach ($members as $m): ?>
                <tr>
                    <th scope="row"><?= e($m['name']) ?></th>
                    <td><?= e($m['role']) ?></td>
                    <td>
                    <?php if ($m['contact_kind'] === 'player'): ?>
                        In-game message to <strong><?= e($m['contact']) ?></strong><?php if ($canMessage): ?>
                        (<a href="<?= e($messagesUrl) ?>">open your messages</a>)<?php endif; ?>
                    <?php elseif ($m['href'] !== null): ?>
                        <a href="<?= e($m['href']) ?>" rel="noopener noreferrer"><?= e($m['contact']) ?></a>
                    <?php else: ?>
                        <?= e($m['contact']) ?>
                    <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
