<?php
if (!defined('ABSPATH')) {
    exit;
}

function yotu_render_client_profile() {
    if (!is_user_logged_in()) {
        return '<p>' . __('Please log in to view your profile.', 'yotu') . '</p>';
    }

    $current_user = wp_get_current_user();
    
    // Отримання активної вкладки
    $active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'personal-data';

    ob_start();
    ?>
    <div class="client-profile-container">
    <nav class="profile-nav">
        <ul>
            <!-- Datos personales -->
            <li>
                <a href="?tab=personal-data" class="<?php echo $active_tab === 'personal-data' ? 'active' : ''; ?>">
                    <!-- Inline SVG для "Datos personales" -->
                    <svg class="tab-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                    <?php echo __('Datos personales', 'yotu'); ?>
                </a>
            </li>
            
            <!-- Cambiar e-mail -->
            <li>
                <a href="?tab=change-email" class="<?php echo $active_tab === 'change-email' ? 'active' : ''; ?>">
                    <!-- Inline SVG для "Cambiar e-mail" -->
                    <svg class="tab-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                    </svg>
                    <?php echo __('Cambiar e-mail', 'yotu'); ?>
                </a>
            </li>
            
            <!-- Cambiar móvil -->
            <li>
                <a href="?tab=change-phone" class="<?php echo $active_tab === 'change-phone' ? 'active' : ''; ?>">
                    <!-- Inline SVG для "Cambiar móvil" -->
                    <svg class="tab-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M6.62 10.79a15.053 15.053 0 006.59 6.59l2.2-2.2a1 1 0 011.11-.21c1.21.48 2.53.73 3.88.73a1 1 0 011 1v3.5a1 1 0 01-1 1C10.74 21 3 13.26 3 4a1 1 0 011-1h3.5a1 1 0 011 1c0 1.35.25 2.67.73 3.88a1 1 0 01-.21 1.11l-2.2 2.2z"/>
                    </svg>
                    <?php echo __('Cambiar móvil', 'yotu'); ?>
                </a>
            </li>
            
            <!-- Cambiar contraseña -->
            <li>
                <a href="?tab=change-password" class="<?php echo $active_tab === 'change-password' ? 'active' : ''; ?>">
                    <!-- Inline SVG для "Cambiar contraseña" -->
                    <svg class="tab-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M17 8h-1V6c0-2.76-2.24-5-5-5S6 3.24 6 6v2H5c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-7 0H9V6c0-1.66 1.34-3 3-3s3 1.34 3 3v2h-2zm5 12H6V10h12v10z"/>
                    </svg>
                    <?php echo __('Cambiar contraseña', 'yotu'); ?>
                </a>
            </li>
        </ul>
    </nav>

        <div class="profile-content">
            <?php
            switch ($active_tab) {
                case 'personal-data':
                    yotu_render_personal_data($current_user);
                    break;
                case 'change-email':
                    include plugin_dir_path(__FILE__) . 'change-email.php';
                    break;
                case 'change-phone':
                    include plugin_dir_path(__FILE__) . 'change-phone.php';
                    break;
                case 'change-password':
                    include plugin_dir_path(__FILE__) . 'change-password.php';
                    break;
                default:
                    echo '<p>' . __('Invalid tab.', 'yotu') . '</p>';
            }
            ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function yotu_render_personal_data($current_user) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_personal_data'])) {
        // Перевірка прав користувача
        if ($current_user->ID !== get_current_user_id()) {
            echo '<p class="error-message">' . __('No tienes permiso para realizar esta acción.', 'yotu') . '</p>';
            return;
        }

        // Оновлення мета-полів
        $first_name = sanitize_text_field($_POST['first_name']);
        $last_name = sanitize_text_field($_POST['last_name']);
        $birth_day = sanitize_text_field($_POST['birth_day']);
        $birth_month = sanitize_text_field($_POST['birth_month']);
        $birth_year = sanitize_text_field($_POST['birth_year']);

        // Створюємо масив для оновлення користувача
        $user_data = array(
            'ID' => $current_user->ID,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'display_name' => trim($first_name . ' ' . $last_name),
        );

        // Оновлюємо користувача
        $updated_user = wp_update_user($user_data);

        if (is_wp_error($updated_user)) {
            echo '<p class="error-message">' . __('Error updating profile.', 'yotu') . '</p>';
        } else {
            // Оновлюємо поле дати народження
            update_user_meta($current_user->ID, 'birth_date', $birth_year . '-' . $birth_month . '-' . $birth_day);
            echo '<p class="success-message">' . __('Changes saved.', 'yotu') . '</p>';
        }
    }

    $profile_image_id = get_user_meta($current_user->ID, 'profile_image', true);
    $profile_image_url = $profile_image_id ? wp_get_attachment_image_url($profile_image_id, 'thumbnail') : '';
    $birth_date = get_user_meta($current_user->ID, 'birth_date', true);
    $birth_date_parts = $birth_date ? explode('-', $birth_date) : ['', '', ''];
    ?>
    <form method="post" enctype="multipart/form-data" id="personal-data-form">
        <?php wp_nonce_field('yotu_upload_profile_image_nonce', 'nonce'); ?>
        <div class="profile-image-upload">
            <div class="profile-image-preview" id="profile-image-preview" style="background-image: url('<?php echo esc_url($profile_image_url); ?>');">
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
        <!-- Wrapper для Day -->
        <div class="select-wrapper">
            <select name="birth_day" id="birth_day" class="custom-select">
                <option value=""><?php echo __('Día', 'yotu'); ?></option>
                <?php for ($i = 1; $i <= 31; $i++): ?>
                    <option value="<?php echo sprintf('%02d', $i); ?>" <?php selected($birth_date_parts[2], sprintf('%02d', $i)); ?>>
                        <?php echo $i; ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        
        <!-- Wrapper для Month -->
        <div class="select-wrapper">
            <select name="birth_month" id="birth_month" class="custom-select">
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
                    <option value="<?php echo $value; ?>" <?php selected($birth_date_parts[1], $value); ?>>
                        <?php echo $label; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <!-- Wrapper для Year -->
        <div class="select-wrapper">
            <select name="birth_year" id="birth_year" class="custom-select">
                <option value=""><?php echo __('Año', 'yotu'); ?></option>
                <?php for ($i = date('Y'); $i >= 1900; $i--): ?>
                    <option value="<?php echo $i; ?>" <?php selected($birth_date_parts[0], $i); ?>>
                        <?php echo $i; ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
</div>


        <button type="submit" name="save_personal_data" class="save-button"><?php echo __('Guardar cambios', 'yotu'); ?></button>
    </form>

    <script>
    jQuery(document).ready(function($) {
        $('#profile_image').on('change', function() {
            var file = this.files[0];
            var formData = new FormData();
            formData.append('profile_image', file);
            formData.append('action', 'upload_profile_image');

            // Отримання nonce з прихованого поля
            var nonce = $('input[name="nonce"]').val();
            formData.append('nonce', nonce);

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        $('#profile-image-preview').css('background-image', 'url(' + response.data.url + ')');
                        $('#profile-image-preview span').hide();
                    } else {
                        alert('Error uploading image: ' + response.data);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Error uploading image. Please try again.');
                }
            });
        });
    });
    </script>
    <?php
}

function yotu_client_profile_shortcode() {
    return yotu_render_client_profile();
}
add_shortcode('yotu_client_profile', 'yotu_client_profile_shortcode');

function yotu_enqueue_client_profile_scripts2() {
    wp_enqueue_script('jquery');
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_client_profile_scripts2');

// AJAX обробник для завантаження зображення профілю
function yotu_upload_profile_image_ajax_handler() {
    check_ajax_referer('yotu_upload_profile_image_nonce', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error('No tienes permiso para realizar esta acción.');
    }

    $user_id = get_current_user_id();

    if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
        wp_send_json_error('Error al subir la imagen.');
    }

    $file = $_FILES['profile_image'];

    // Перевірка типу файлу
    $allowed_types = array('image/jpeg', 'image/png', 'image/gif');
    if (!in_array($file['type'], $allowed_types)) {
        wp_send_json_error('Tipo de archivo no permitido.');
    }

    // Завантаження файлу
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    $uploaded = wp_handle_upload($file, array('test_form' => false));

    if (isset($uploaded['error'])) {
        wp_send_json_error($uploaded['error']);
    }

    // Отримання ID вкладення
    $attachment = array(
        'guid'           => $uploaded['url'], 
        'post_mime_type' => $uploaded['type'],
        'post_title'     => basename($uploaded['file']),
        'post_content'   => '',
        'post_status'    => 'inherit'
    );

    $attachment_id = wp_insert_attachment($attachment, $uploaded['file']);
    require_once(ABSPATH . 'wp-admin/includes/image.php');
    $attachment_data = wp_generate_attachment_metadata($attachment_id, $uploaded['file']);
    wp_update_attachment_metadata($attachment_id, $attachment_data);

    // Оновлення мета-поля користувача з ID зображення профілю
    update_user_meta($user_id, 'profile_image', $attachment_id);

    wp_send_json_success(array('url' => $uploaded['url']));
}
add_action('wp_ajax_upload_profile_image', 'yotu_upload_profile_image_ajax_handler');
?>
