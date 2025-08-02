<?php
$current_user = wp_get_current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_personal_data'])) {
    $first_name = sanitize_text_field($_POST['first_name']);
    $last_name = sanitize_text_field($_POST['last_name']);
    $birth_day = sanitize_text_field($_POST['birth_day']);
    $birth_month = sanitize_text_field($_POST['birth_month']);
    $birth_year = sanitize_text_field($_POST['birth_year']);

    update_user_meta($current_user->ID, 'first_name', $first_name);
    update_user_meta($current_user->ID, 'last_name', $last_name);
    update_user_meta($current_user->ID, 'birth_date', $birth_year . '-' . $birth_month . '-' . $birth_day);

    // Обробка завантаження фото профілю
    if (!empty($_FILES['profile_image']['name'])) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $attachment_id = media_handle_upload('profile_image', 0);
        if (!is_wp_error($attachment_id)) {
            update_user_meta($current_user->ID, 'profile_image', $attachment_id);
        }
    }

    echo '<p class="success-message">' . __('Changes saved.', 'yotu') . '</p>';
}

$profile_image_id = get_user_meta($current_user->ID, 'profile_image', true);
$profile_image_url = $profile_image_id ? wp_get_attachment_image_url($profile_image_id, 'thumbnail') : '';
$birth_date = get_user_meta($current_user->ID, 'birth_date', true);
$birth_date_parts = $birth_date ? explode('-', $birth_date) : ['', '', ''];
?>

<form method="post" enctype="multipart/form-data">
    <div class="profile-image-upload">
        <div class="profile-image-preview" style="background-image: url('<?php echo esc_url($profile_image_url); ?>');">
            <?php if (!$profile_image_url): ?>
                <span>+</span>
            <?php endif; ?>
        </div>
        <input type="file" id="profile_image" name="profile_image" accept="image/*">
        <label for="profile_image"><?php echo __('Imágenes de perfil', 'yotu'); ?></label>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="first_name"><?php echo __('Nombre', 'yotu'); ?></label>
            <input type="text" id="first_name" name="first_name" value="<?php echo esc_attr(get_user_meta($current_user->ID, 'first_name', true)); ?>">
        </div>

        <div class="form-group">
            <label for="last_name"><?php echo __('Apellido', 'yotu'); ?></label>
            <input type="text" id="last_name" name="last_name" value="<?php echo esc_attr(get_user_meta($current_user->ID, 'last_name', true)); ?>">
        </div>
    </div>

    <div class="form-group">
        <label><?php echo __('Fecha de nacimiento', 'yotu'); ?></label>
        <div class="date-selects">
            <select name="birth_day" id="birth_day">
                <option value=""><?php echo __('Día', 'yotu'); ?></option>
                <?php for ($i = 1; $i <= 31; $i++): ?>
                    <option value="<?php echo sprintf('%02d', $i); ?>" <?php selected($birth_date_parts[2], sprintf('%02d', $i)); ?>><?php echo $i; ?></option>
                <?php endfor; ?>
            </select>
            <select name="birth_month" id="birth_month">
                <option value=""><?php echo __('Mes', 'yotu'); ?></option>
                <?php 
                $months = [
                    '01' => __('Enero', 'yotu'),
                    '02' => __('Febrero', 'yotu'),
                    '03' => __('Marzo', 'yotu'),
                    '04' => __('Abril', 'yotu'),
                    '05' => __('Mayo', 'yotu'),
                    '06' => __('Junio', 'yotu'),
                    '07' => __('Julio', 'yotu'),
                    '08' => __('Agosto', 'yotu'),
                    '09' => __('Septiembre', 'yotu'),
                    '10' => __('Octubre', 'yotu'),
                    '11' => __('Noviembre', 'yotu'),
                    '12' => __('Diciembre', 'yotu')
                ];
                foreach ($months as $value => $label):
                ?>
                    <option value="<?php echo $value; ?>" <?php selected($birth_date_parts[1], $value); ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
            </select>
            <select name="birth_year" id="birth_year">
                <option value=""><?php echo __('Año', 'yotu'); ?></option>
                <?php for ($i = date('Y'); $i >= 1900; $i--): ?>
                    <option value="<?php echo $i; ?>" <?php selected($birth_date_parts[0], $i); ?>><?php echo $i; ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </div>

    <button type="submit" name="save_personal_data" class="save-button"><?php echo __('Guardar cambios', 'yotu'); ?></button>
</form>