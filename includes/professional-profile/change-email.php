<div class="email-change-form">
    <div class="current-email">
		<p><?php echo __('Tu dirección de email actual: ', 'yotu'); ?></p>
		<?php $current_user = wp_get_current_user(); ?>
		<p class="email"><?php echo esc_html($current_user->user_email); ?></p>
    </div>

    <form method="post" id="change-email-send-code-form">
        <div class="form-group">
            <label for="new_email"><?php echo __('Nuevo email', 'yotu'); ?></label>
            <div class="input-group">
                <input type="email" id="new_email" name="new_email" value="" placeholder="jose@gmail.com">
                <button type="submit" name="send_verification_code" class="send-code-btn"><?php echo __('Enviar codigo', 'yotu'); ?></button>
            </div>
        </div>
    </form>

    <form method="post" id="change-email-save-form" style="display: none">
        <div class="form-group">
            <label for="verification_code"><?php echo __('Código de verificación', 'yotu'); ?></label>
            <div class="verification-code-inputs">
                <input type="text" name="verification_code[]" maxlength="1" required>
                <input type="text" name="verification_code[]" maxlength="1" required>
                <input type="text" name="verification_code[]" maxlength="1" required>
                <input type="text" name="verification_code[]" maxlength="1" required>
                <input type="text" name="verification_code[]" maxlength="1" required>
                <input type="text" name="verification_code[]" maxlength="1" required>
            </div>
        </div>
        <button type="submit" name="save_email" class="save-changes-btn"><?php echo __('Confirmar cambios', 'yotu'); ?></button>
    </form>
</div>