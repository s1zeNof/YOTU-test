<?php
// Підключаємо стилі та скрипти для вкладки Documentos
function yotu_enqueue_professional_documentos_assets() {
    wp_enqueue_style('yotu-professional-documentos', plugin_dir_url(__FILE__) . 'professional-documentos.css');
    wp_enqueue_script('jquery'); // Підключаємо jQuery для AJAX
    wp_enqueue_script('yotu-documentos-ajax', plugin_dir_url(__FILE__) . 'documentos-ajax.js', array('jquery'), null, true);

    // Передаємо URL для обробки AJAX та nonce
    wp_localize_script('yotu-documentos-ajax', 'yotu_ajax_documentos', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('save_documentos_nonce')
    ));
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_professional_documentos_assets');

// AJAX обробник для завантаження документів
function yotu_save_documentos_ajax() {
    check_ajax_referer('save_documentos_nonce', 'nonce'); // Перевірка nonce

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Ви повинні бути залогінені для завантаження документів.'));
    }

    $user_id = get_current_user_id();
    $document_type = sanitize_text_field($_POST['document_type']);

    // Обробляємо завантаження документу
    if (!empty($_FILES['document_file']['name'])) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $attachment_id = media_handle_upload('document_file', 0);
        if (!is_wp_error($attachment_id)) {
            update_user_meta($user_id, $document_type, $attachment_id);
            wp_send_json_success(array('message' => 'Документ успішно завантажено.', 'file_name' => basename(get_attached_file($attachment_id))));
        } else {
            wp_send_json_error(array('message' => 'Помилка при завантаженні документа.'));
        }
    }

    wp_send_json_error(array('message' => 'Документ не вибрано.'));
}
add_action('wp_ajax_yotu_save_documentos', 'yotu_save_documentos_ajax');

// AJAX обробник для видалення документів
function yotu_delete_document_ajax() {
    check_ajax_referer('save_documentos_nonce', 'nonce'); // Перевірка nonce

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Ви повинні бути залогінені для видалення документів.'));
    }

    $user_id = get_current_user_id();
    $document_type = sanitize_text_field($_POST['document_type']);
    $document_id = get_user_meta($user_id, $document_type, true);

    if ($document_id) {
        wp_delete_attachment($document_id, true);
        delete_user_meta($user_id, $document_type);
        wp_send_json_success(array('message' => 'Документ успішно видалено.'));
    }

    wp_send_json_error(array('message' => 'Помилка при видаленні документа.'));
}
add_action('wp_ajax_yotu_delete_document', 'yotu_delete_document_ajax');

// HTML структура для вкладки Documentos
function yotu_render_documentos_tab() {
    if (!is_user_logged_in()) {
        return '<p>Будь ласка, увійдіть для перегляду документів.</p>';
    }

    $user_id = get_current_user_id();
    $dni_document = get_user_meta($user_id, 'dni_document', true);
    $recibo_document = get_user_meta($user_id, 'recibo_document', true);
    $actividad_document = get_user_meta($user_id, 'actividad_document', true);

    ob_start();
    ?>
    <div class="documentos-container">
        <h2>Está registrado como Autónomo</h2>
        <div class="document-section">
            <p>Copia escaneada o foto de la parte frontal de tu DNI/NIE</p>
            <div class="document-item">
                <?php if ($dni_document): ?>
                    <a href="<?php echo wp_get_attachment_url($dni_document); ?>" target="_blank" class="document-link">
                        <?php echo basename(get_attached_file($dni_document)); ?> <span class="check-icon">✔</span>
                    </a>
                    <button class="delete-document" data-document-type="dni_document">Eliminar</button>
                <?php else: ?>
                    <input type="file" name="dni_document" class="upload-input" id="dni_document">
                    <button class="upload-document" data-document-type="dni_document">Subir</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="document-section">
            <p>Último recibo de autónomos o equivalente (HNA, Mutua)</p>
            <div class="document-item">
                <?php if ($recibo_document): ?>
                    <a href="<?php echo wp_get_attachment_url($recibo_document); ?>" target="_blank" class="document-link">
                        <?php echo basename(get_attached_file($recibo_document)); ?> <span class="check-icon">✔</span>
                    </a>
                    <button class="delete-document" data-document-type="recibo_document">Eliminar</button>
                <?php else: ?>
                    <input type="file" name="recibo_document" class="upload-input" id="recibo_document">
                    <button class="upload-document" data-document-type="recibo_document">Subir</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="document-section">
            <p>Documento de actividad (modelo 036 o 037, IAE, etc)</p>
            <div class="document-item">
                <?php if ($actividad_document): ?>
                    <a href="<?php echo wp_get_attachment_url($actividad_document); ?>" target="_blank" class="document-link">
                        <?php echo basename(get_attached_file($actividad_document)); ?> <span class="check-icon">✔</span>
                    </a>
                    <button class="delete-document" data-document-type="actividad_document">Eliminar</button>
                <?php else: ?>
                    <input type="file" name="actividad_document" class="upload-input" id="actividad_document">
                    <button class="upload-document" data-document-type="actividad_document">Subir</button>
                <?php endif; ?>
            </div>
        </div>
        <button id="guardar-cambios" class="save-button">Guardar cambios</button>
    </div>
    <?php
    return ob_get_clean();
}
?>

<!-- Додаємо JavaScript код для AJAX -->
<script>
jQuery(document).ready(function($) {
    // Обробка завантаження документа
    $('.upload-document').on('click', function(e) {
        e.preventDefault();

        var documentType = $(this).data('document-type');
        var fileInput = $('#' + documentType)[0].files[0];
        var formData = new FormData();
        formData.append('action', 'yotu_save_documentos');
        formData.append('nonce', yotu_ajax_documentos.nonce);
        formData.append('document_type', documentType);
        formData.append('document_file', fileInput);

        $.ajax({
            url: yotu_ajax_documentos.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    location.reload(); // Оновлюємо сторінку після успішного завантаження
                } else {
                    alert(response.data.message);
                }
            },
            error: function(xhr, status, error) {
                alert('Помилка завантаження документа: ' + error);
            }
        });
    });

    // Обробка видалення документа
    $('.delete-document').on('click', function(e) {
        e.preventDefault();

        var documentType = $(this).data('document-type');
        var formData = new FormData();
        formData.append('action', 'yotu_delete_document');
        formData.append('nonce', yotu_ajax_documentos.nonce);
        formData.append('document_type', documentType);

        $.ajax({
            url: yotu_ajax_documentos.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    location.reload(); // Оновлюємо сторінку після успішного видалення
                } else {
                    alert(response.data.message);
                }
            },
            error: function(xhr, status, error) {
                alert('Помилка видалення документа: ' + error);
            }
        });
    });
});
</script>
