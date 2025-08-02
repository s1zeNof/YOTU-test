<div class="phone-change-form">
    <div class="current-phone">
		<p><?php echo __('Tu dirección de teléfono actual:', 'yotu'); ?></p>
		<?php
		    $user_id = get_current_user_id();
		    $phone = get_user_meta($user_id, 'phone', true)
		?>
		<p class="phone"><?php echo esc_html('+' . $phone); ?></p>
    </div>

    <form method="post" id="change-phone-send-code-form">
        <div class="form-group">
            <label for="new_phone"><?php echo __('Nuevo teléfono', 'yotu'); ?></label>
            <div class="input-group">
                <input type="tel" id="new_phone" name="new_phone" value="" placeholder="+34 (___)-__-__">
                <button type="submit" name="send_verification_code" class="send-code-btn"><?php echo __('Enviar codigo', 'yotu'); ?></button>
            </div>
        </div>
    </form>

    <form method="post" id="change-phone-save-form" style="display: none">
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
        <button type="submit" name="save_phone" class="save-changes-btn"><?php echo __('Confirmar cambios', 'yotu'); ?></button>
    </form>
</div>