<?php
/**
 * The fields of the staff list's add and edit forms.
 * @var array<string,mixed> $form @var list<string> $roles
 */
?>
<label for="staff-name">Name (shown on the page)</label>
<input id="staff-name" name="name" type="text" required maxlength="60" value="<?= e($form['name']) ?>">
<label for="staff-role">Role (for example Administrator or Moderator, or a role of your own)</label>
<input id="staff-role" name="role" type="text" required maxlength="60" list="staff-roles" value="<?= e($form['role']) ?>">
<datalist id="staff-roles">
    <?php foreach ($roles as $r): ?>
        <option value="<?= e($r) ?>"></option>
    <?php endforeach; ?>
</datalist>
<label for="staff-kind">How to reach them</label>
<select id="staff-kind" name="kind">
    <option value="player"<?= $form['kind'] === 'player' ? ' selected' : '' ?>>An in-game message to a player's account</option>
    <option value="address"<?= $form['kind'] === 'address' ? ' selected' : '' ?>>An email address or a web link</option>
</select>
<label for="staff-contact">The account name, or the email address or link (http:// or https://)</label>
<input id="staff-contact" name="contact" type="text" required maxlength="190" value="<?= e($form['contact']) ?>">
