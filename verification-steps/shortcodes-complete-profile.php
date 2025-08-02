<?php
/**
 * Shortcode для завершення профілю професіонала.
 */

// Запобігаємо прямому доступу до файлу
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Підключення стилів та скриптів
function yotu_enqueue_complete_profile_assets() {
    // Підключаємо Select2
    wp_enqueue_style('select2-css', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css');
    wp_enqueue_script('select2-js', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js', array('jquery'), '4.0.13', true);

    // Підключаємо ваш скрипт
    wp_enqueue_script('yotu-complete-profile-ajax', plugin_dir_url(__FILE__) . 'complete-profile-ajax.js', array('jquery', 'select2-js'), null, true);

    // Передаємо дані в скрипт
    wp_localize_script('yotu-complete-profile-ajax', 'yotu_complete_profile', array(
        'ajax_url'     => admin_url('admin-ajax.php'),
        'nonce'        => wp_create_nonce('yotu_complete_profile_nonce'),
        'redirect_url' => home_url('/verification/') // Додаємо URL для перенаправлення
    ));
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_complete_profile_assets');

// Шорткод для завершення профілю
function yotu_complete_profile_shortcode() {
    if (!is_user_logged_in()) {
        return '<p>Por favor, inicie sesión para completar su perfil.</p>';
    }

    $current_user = wp_get_current_user();
    $user_id      = $current_user->ID;

    // Отримання існуючих даних
    $company_name        = get_user_meta($user_id, 'company_name', true);
    $profile_description = get_user_meta($user_id, 'profile_description', true);

    ob_start();
    ?>
    <div class="complete-profile-container">
        <h2>Completar el perfil</h2>
        <form id="complete-profile-form" enctype="multipart/form-data">
            <?php wp_nonce_field('yotu_complete_profile_nonce', 'nonce'); ?> <!-- Змінено ім'я поля nonce -->

            <!-- 1. Especifique el nombre que verán los clientes -->
            <div class="form-group">
                <label for="company_name">Especifique el nombre que verán los clientes</label>
                <input type="text" id="company_name" name="company_name" placeholder="Nombre y Apellido o nombre de empresa" value="<?php echo esc_attr($company_name); ?>" required>
            </div>

            <!-- 2. Descripción de su perfil -->
            <div class="form-group">
                <label for="profile_description">Descripción de su perfil</label>
                <textarea id="profile_description" name="profile_description" placeholder="Cuénteme brevemente quién es y a qué se dedica." required><?php echo esc_textarea($profile_description); ?></textarea>
            </div>

            <!-- 3. Portfolio -->
            <div class="form-group" style="display: none !important;"> <!-- Disabled temporarly, here was a portfolio -->
                <label>Portfolio. Añade fotos de tu trabajo (opcional)</label>
                <div id="portfolio-photos-container" style="display: flex; flex-wrap: wrap; gap: 10px;">
                    <!-- Початковий блок з плюсом -->
                    <div class="portfolio-photo" style="width: 80px; height: 80px; border-radius: 16px; background: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer;" id="add-portfolio-photo">
                        <img src="<?php echo plugins_url('assets/images/ic_round-plus.svg', __DIR__); ?>" alt="Add Photo" style="width: 40px; height: 40px;">
                    </div>
                </div>
                <input type="file" id="portfolio-photo-input" name="portfolio_photos[]" accept="image/*" multiple style="display: none;">
            </div>

            <div style="display: flex; justify-content: center;">
                <button type="submit" class="submit-button" style="padding: 10px 20px; background-color: #78B55A; color: #fff; border: none; border-radius: 68px; cursor: pointer; max-width: 591px;">Continuar</button>
            </div>
        </form>
        <div id="complete-profile-response" style="margin-top: 20px;"></div>
    </div>

    <style>
        .complete-profile-container .form-group {
            margin-bottom: 15px;
            padding: 0px;
        }

        .complete-profile-container {
            padding: 32px;
            background: #F5F5F5 !important;    
            max-width: 846px;
            margin: 0 auto;
            border: 0;
            border-radius: 32px;
        }

        .complete-profile-container h2 {
            color: #78B757;
            font-size: 32px;
            font-weight: 600;
            line-height: 38px;
        }

        .complete-profile-container input, textarea {
            border: 0px !important;
            border-radius: 16px !important;
            background: #fff !important;    
        }

        .complete-profile-container input {
            height: 54px;   
        }

        .complete-profile-container textarea { 
            height: 247px;
            padding: 24px;
        }

        .complete-profile-container label {
            display: block;
            margin-bottom: 5px;
            font-weight: 400;
            font-size: 18px;
            color: #424242 !important;
            padding-left: 24px;
            padding-top: 24px;
        }

        .complete-profile-container input[type="text"],
        .complete-profile-container textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .portfolio-photo img {
            width: 40px;
            height: 40px;
        }

        .added-photo {
            position: relative;
            width: 80px;
            height: 80px;
            border: 2px solid #ccc;
            border-radius: 4px;
            overflow: hidden;
        }

        .added-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .added-photo .remove-photo {
            position: absolute;
            top: 2px;
            right: 1px;
            color: #ed1111;
            border: none;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 50%;
            width: 24px;
            height: 24px;
            cursor: pointer;
            text-align: center;
            line-height: 20px;
            font-weight: bold;
            font-size: 18px;
        }

        .added-photo .remove-photo:hover {
            background: rgba(255, 255, 255, 1);
        }
    </style>

    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Додавання фотографії портфоліо при натисканні на блок з плюсом
        $('#add-portfolio-photo').on('click', function() {
            $('#portfolio-photo-input').click();
        });

        // Обробка вибору фотографій
        $('#portfolio-photo-input').on('change', function() {
            var files = this.files;
            for (var i = 0; i < files.length; i++) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var photoHtml = '<div class="added-photo"><img src="' + e.target.result + '" alt="Portfolio Photo"><button type="button" class="remove-photo">&times;</button></div>';
                    $('#add-portfolio-photo').before(photoHtml);
                }
                reader.readAsDataURL(files[i]);
            }
            // Скидаємо input для можливості вибору тих же файлів знову
            $(this).val('');
        });

        // Видалення доданої фотографії
        $('#portfolio-photos-container').on('click', '.remove-photo', function() {
            $(this).parent('.added-photo').remove();
        });

        // Обробка відправки форми через AJAX
        $('#complete-profile-form').on('submit', function(e) {
            e.preventDefault();

            var formData = new FormData(this);
            formData.append('action', 'yotu_save_complete_profile'); // Додано 'action'

            $.ajax({
                type: 'POST',
                url: yotu_complete_profile.ajax_url,
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    $('.submit-button').prop('disabled', true).text('Guardando...');
                    $('#complete-profile-response').html('');
                },
                success: function(response) {
                    if (response.success) {
                        $('#complete-profile-response').html('<p style="color: green;">' + response.data.message + '</p>');
                        // Перенаправлення після успішного збереження
                        setTimeout(function() {
                            window.location.href = yotu_complete_profile.redirect_url || '<?php echo home_url('/verification/'); ?>';
                        }, 2000);
                    } else {
                        $('#complete-profile-response').html('<p style="color: red;">' + response.data.message + '</p>');
                        $('.submit-button').prop('disabled', false).text('Continuar');
                    }
                },
                error: function(xhr, status, error) {
                    var errorMessage = 'Ocurrió un error al guardar el perfil.';
                    if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                        errorMessage += ' ' + xhr.responseJSON.data.message;
                    } else if (error) {
                        errorMessage += ' ' + error;
                    }
                    $('#complete-profile-response').html('<p style="color: red;">' + errorMessage + '</p>');
                    $('.submit-button').prop('disabled', false).text('Continuar');
                }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_complete_profile', 'yotu_complete_profile_shortcode');

/**
 * Обробник AJAX-запиту для завершення профілю
 */
function yotu_save_complete_profile() {
    // Перевірка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'yotu_complete_profile_nonce')) {
        error_log('Nonce verification failed.');
        wp_send_json_error(array('message' => 'Solicitud no válida.'));
    }

    if (!is_user_logged_in()) {
        error_log('User not logged in.');
        wp_send_json_error(array('message' => 'Debe iniciar sesión para completar el perfil.'));
    }

    $user_id = get_current_user_id();

    // Отримання та санітизація даних
    $company_name        = isset($_POST['company_name']) ? sanitize_text_field($_POST['company_name']) : '';
    $profile_description = isset($_POST['profile_description']) ? sanitize_textarea_field($_POST['profile_description']) : '';

    // Перевірка обов'язкових полів
    if (empty($company_name) || empty($profile_description)) {
        error_log('Incomplete data: company_name or profile_description missing.');
        wp_send_json_error(array('message' => 'Por favor, complete todos los campos obligatorios.'));
    }

    // Оновлення company_name
    $current_company_name = get_user_meta($user_id, 'company_name', true);
    if ($company_name !== $current_company_name) {
        $update_company = update_user_meta($user_id, 'company_name', $company_name);
        if (!$update_company) {
            error_log('Failed to update company_name for user ID: ' . $user_id);
            wp_send_json_error(array('message' => 'No se pudo actualizar el nombre de la empresa.'));
        }
    }

    // Оновлення profile_description
    $current_profile_description = get_user_meta($user_id, 'profile_description', true);
    if ($profile_description !== $current_profile_description) {
        $update_description = update_user_meta($user_id, 'profile_description', $profile_description);
        if (!$update_description) {
            error_log('Failed to update profile_description for user ID: ' . $user_id);
            wp_send_json_error(array('message' => 'No se pudo actualizar la descripción del perfil.'));
        }
    }

    // Обробка завантаження фотографій портфоліо
    if (!empty($_FILES['portfolio_photos']['name'][0])) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $uploaded_photos = array();

        foreach ($_FILES['portfolio_photos']['name'] as $key => $value) {
            if ($_FILES['portfolio_photos']['error'][$key] !== UPLOAD_ERR_OK) {
                error_log('File upload error for portfolio_photos[' . $key . ']: ' . $_FILES['portfolio_photos']['error'][$key]);
                continue;
            }

            // Додаткові перевірки типу та розміру файлу
            if (strpos($_FILES['portfolio_photos']['type'][$key], 'image/') !== 0) {
                error_log('Invalid file type for portfolio_photos[' . $key . ']: ' . $_FILES['portfolio_photos']['type'][$key]);
                continue;
            }

            if ($_FILES['portfolio_photos']['size'][$key] > 5242880) { // 5MB
                error_log('File size exceeds limit for portfolio_photos[' . $key . ']: ' . $_FILES['portfolio_photos']['size'][$key]);
                continue;
            }

            $file = array(
                'name'     => $_FILES['portfolio_photos']['name'][$key],
                'type'     => $_FILES['portfolio_photos']['type'][$key],
                'tmp_name' => $_FILES['portfolio_photos']['tmp_name'][$key],
                'error'    => $_FILES['portfolio_photos']['error'][$key],
                'size'     => $_FILES['portfolio_photos']['size'][$key],
            );

            $_FILES['portfolio_photo'] = $file;

            $attachment_id = media_handle_upload('portfolio_photo', 0);

            if (is_wp_error($attachment_id)) {
                error_log('media_handle_upload failed for portfolio_photos[' . $key . ']: ' . $attachment_id->get_error_message());
                continue;
            }

            $uploaded_photos[] = $attachment_id;
        }

        if (!empty($uploaded_photos)) {
            // Отримуємо існуючі фотографії
            $existing_photos = get_user_meta($user_id, 'portfolio_photos', true);
            if (!is_array($existing_photos)) {
                $existing_photos = array();
            }

            // Додаємо нові фотографії
            $existing_photos = array_merge($existing_photos, $uploaded_photos);

            // Перевіряємо ліміт (максимум 18 фотографій)
            if (count($existing_photos) > 18) {
                error_log('Portfolio photos limit exceeded for user ID: ' . $user_id);
                wp_send_json_error(array('message' => 'Puedes subir un máximo de 18 fotos.'));
            }

            // Оновлюємо мета
            $update_photos = update_user_meta($user_id, 'portfolio_photos', $existing_photos);

            if (!$update_photos) {
                error_log('Failed to update portfolio_photos for user ID: ' . $user_id);
                wp_send_json_error(array('message' => 'No se pudo actualizar las fotos del portafolio.'));
            } else {
                error_log('Successfully updated portfolio_photos for user ID: ' . $user_id);
            }
        }
    }

    // Встановлюємо статус завершення профілю, тільки якщо його ще не встановлено на 'approved'
    $existing_status = get_user_meta($user_id, 'complete_profile_status', true);
    if ($existing_status !== 'approved') {
        $update_status = update_user_meta($user_id, 'complete_profile_status', 'approved');
        if (!$update_status) {
            error_log('Failed to update complete_profile_status for user ID: ' . $user_id);
            wp_send_json_error(array('message' => 'No se pudo actualizar el estado del perfil.'));
        }
    }

    wp_send_json_success(array('message' => 'Perfil actualizado con éxito.'));
}
add_action('wp_ajax_yotu_save_complete_profile', 'yotu_save_complete_profile');
// Не потрібно додавати 'nopriv', оскільки користувач має бути залогінений

?>
