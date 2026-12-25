<?php
/**
 * The staff list's page to change one person.
 * @var string $nav the admin menu (and any message), made by the engine
 * @var array{member_id:int,name:string} $person @var array<string,mixed> $form @var list<string> $errors
 * @var list<string> $roles @var string $path @var \RealmForge\Core\Csrf $csrf
 */
echo $nav;
?>
<h1>Change <?= e($person['name']) ?></h1>
<section class="card">
    <?php foreach ($errors as $error): ?>
        <p class="notice error" role="alert"><?= e($error) ?></p>
    <?php endforeach; ?>
    <form method="post" action="<?= e($path . '/' . $person['member_id']) ?>">
        <?= $csrf->field() ?>
        <?php include __DIR__ . '/staff_form.php'; ?>
        <button type="submit">Save</button>
        <a href="<?= e($path) ?>">Back to the list</a>
    </form>
</section>
