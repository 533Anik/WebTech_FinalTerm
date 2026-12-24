<?php if (!isset($title)) exit; ?>
<div class="pair">
    <label><?= isset($user) ? 'New password' : 'Password' ?>
        <input type="password" id="password" name="password" autocomplete="new-password"
               minlength="8" <?= isset($user) ? '' : 'required' ?> aria-describedby="password-hint password-error">
        <?php fieldError('password'); ?>
    </label>
    <label>Confirm password
        <input type="password" id="confirm-password" name="confirm_password" autocomplete="new-password"
               <?= isset($user) ? '' : 'required' ?> aria-describedby="confirm_password-error">
        <?php fieldError('confirm_password'); ?>
    </label>
</div>
<small id="password-hint">Use 8 or more characters with uppercase, lowercase, a number and a symbol.</small>
