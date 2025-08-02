<?php
// change-password.php

$current_user = wp_get_current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_password'])) {
    $current_password = sanitize_text_field($_POST['current_password']);
    $new_password = sanitize_text_field($_POST['new_password']);
    $repeat_password = sanitize_text_field($_POST['repeat_password']);

    if ($new_password === $repeat_password) {
        // Перевірка правильності поточного пароля
        if (wp_check_password($current_password, $current_user->user_pass, $current_user->ID)) {
            // Оновлення пароля користувача
            wp_set_password($new_password, $current_user->ID);
            echo '<p class="success-message">' . __('Password updated.', 'yotu') . '</p>';
        } else {
            echo '<p class="error-message">' . __('Current password is incorrect.', 'yotu') . '</p>';
        }
    } else {
        echo '<p class="error-message">' . __('Passwords do not match.', 'yotu') . '</p>';
    }
}

?>

<div class="password-change-form">
    <h2><?php echo __('Cambiar la contraseña', 'yotu'); ?></h2>

    <form method="post">
        <div class="form-group">
            <label for="current_password"><?php echo __('Contraseña actual', 'yotu'); ?></label>
            <input type="password" id="current_password" name="current_password" required>
        </div>

        <div class="form-group">
            <label for="new_password"><?php echo __('Nueva contraseña', 'yotu'); ?></label>
            <input type="password" id="new_password" name="new_password" required>
        </div>

        <div class="form-group">
            <label for="repeat_password"><?php echo __('Repite nueva contraseña', 'yotu'); ?></label>
            <input type="password" id="repeat_password" name="repeat_password" required>
        </div>

        <button type="submit" name="save_password" class="save-changes-btn"><?php echo __('Confirmar cambios', 'yotu'); ?></button>
    </form>
</div>