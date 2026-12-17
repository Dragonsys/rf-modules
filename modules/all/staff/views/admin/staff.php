<?php
/**
 * The staff list's admin page: the list with its buttons, and the form to add a person.
 * @var string $nav the admin menu (and any message), made by the engine
 * @var list<array{member_id:int,name:string,role:string,contact_kind:string,contact:string,sort_order:int}> $members
 * @var array<string,mixed> $form @var list<string> $errors @var list<string> $roles
 * @var int $max @var string $path @var string $publicPath @var \RealmForge\Core\Csrf $csrf
 */
echo $nav;
?>
<h1>Staff list</h1>
<section class="card">
    <h2>Who is on it</h2>
    <?php if ($members === []): ?>
        <p class="muted">No one yet. The page is <a href="<?= e($publicPath) ?>"><?= e($publicPath) ?></a>; the top menu links to it once someone is listed.</p>
    <?php else: ?>
    <p class="muted">The public page is <a href="<?= e($publicPath) ?>"><?= e($publicPath) ?></a>, in this order.</p>
    <table>
        <thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Reached by</th><th scope="col">Order</th><th scope="col"></th></tr></thead>
        <tbody>
        <?php foreach ($members as $i => $m): ?>
            <tr>
                <td><?= e($m['name']) ?></td>
                <td><?= e($m['role']) ?></td>
                <td><?= $m['contact_kind'] === 'player' ? 'In-game message to ' : 'Address: ' ?><?= e($m['contact']) ?></td>
                <td>
                    <?php foreach (['up' => 'Move up', 'down' => 'Move down'] as $direction => $label): ?>
                        <?php if (($direction === 'up' && $i > 0) || ($direction === 'down' && $i < count($members) - 1)): ?>
                        <form method="post" action="<?= e($path . '/' . $m['member_id'] . '/move') ?>" class="inline">
                            <?= $csrf->field() ?>
                            <input type="hidden" name="direction" value="<?= e($direction) ?>">
                            <button type="submit" class="small secondary" aria-label="<?= e($label . ': ' . $m['name']) ?>"><?= $direction === 'up' ? 'Up' : 'Down' ?></button>
                        </form>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </td>
                <td>
                    <a href="<?= e($path . '/' . $m['member_id']) ?>">Edit</a>
                    <form method="post" action="<?= e($path . '/' . $m['member_id'] . '/delete') ?>" class="inline">
                        <?= $csrf->field() ?>
                        <button type="submit" class="small secondary" aria-label="<?= e('Remove ' . $m['name']) ?>">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<section class="card">
    <h2>Add a person</h2>
    <?php if (count($members) >= $max): ?>
        <p>The list is full: it holds at most <?= e($max) ?> people.</p>
    <?php else: ?>
    <?php foreach ($errors as $error): ?>
        <p class="notice error" role="alert"><?= e($error) ?></p>
    <?php endforeach; ?>
    <form method="post" action="<?= e($path) ?>">
        <?= $csrf->field() ?>
        <?php include __DIR__ . '/staff_form.php'; ?>
        <button type="submit">Add to the list</button>
    </form>
    <?php endif; ?>
</section>
