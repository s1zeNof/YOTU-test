<?php
// Шорткод для верифікації активності
function yotu_verification_step_activity_shortcode() {
    ob_start();
    
    $user_id = get_current_user_id();
    $status = get_user_meta($user_id, 'actividad_status', true);

    if ($status === 'approved') {
        echo '<div class="verification-message" style="color: green; text-align: center;">' . __('Este paso ha sido aprobado y no se puede editar.', 'yotu') . '</div>';
    } else {
        ?>
        <div class="registration-container verification-step">
            <h2>Verifica tu actividad</h2>
            <p>Describa brevemente su actividad profesional.</p>
            <textarea id="activity-description" placeholder="Descripción de tu actividad"></textarea>
            <button type="button" class="submit-button" id="submit-button">Enviar</button>
        </div>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('#submit-button').on('click', function() {
                var description = $('#activity-description').val();
                $.ajax({
                    url: ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'save_activity_description',
                        description: description
                    },
                    success: function(response) {
                        if (response.success) {
                            window.location.href = '/yotu/verification'; // Повернення до головної сторінки верифікацій
                        }
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    return ob_get_clean();
}
add_shortcode('yotu_verification_step_activity', 'yotu_verification_step_activity_shortcode');

// Обробка збереження опису активності
function save_activity_description() {
    if (isset($_POST['description']) && is_user_logged_in()) {
        $user_id = get_current_user_id();
        $description = sanitize_text_field($_POST['description']);
        update_user_meta($user_id, 'activity_description', $description);
        update_user_meta($user_id, 'actividad_status', 'pending');
        wp_send_json_success();
    } else {
        wp_send_json_error();
    }
}
add_action('wp_ajax_save_activity_description', 'save_activity_description');
add_action('wp_ajax_nopriv_save_activity_description', 'save_activity_description');
