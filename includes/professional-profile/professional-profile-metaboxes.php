<?php

// Añadir campos personalizados en la página de edición del perfil en el admin
function yotu_add_custom_user_profile_fields($user) {
    ?>
    <h3>Información adicional</h3>
    
    <table class="form-table">
        <tr>
            <th><label for="birth_date">Fecha de nacimiento</label></th>
            <td>
                <?php 
                $birth_date = get_user_meta($user->ID, 'birth_date', true);
                if ($birth_date) {
                    $birth_date_parts = explode('-', $birth_date);
                    $year = isset($birth_date_parts[0]) ? $birth_date_parts[0] : '';
                    $month = isset($birth_date_parts[1]) ? $birth_date_parts[1] : '';
                    $day = isset($birth_date_parts[2]) ? $birth_date_parts[2] : '';
                } else {
                    $year = $month = $day = '';
                }
                ?>
                <input type="text" name="birth_day" id="birth_day" value="<?php echo esc_attr($day); ?>" class="small-text" placeholder="Día" />
                <input type="text" name="birth_month" id="birth_month" value="<?php echo esc_attr($month); ?>" class="small-text" placeholder="Mes" />
                <input type="text" name="birth_year" id="birth_year" value="<?php echo esc_attr($year); ?>" class="small-text" placeholder="Año" /><br />
                <span class="description">Introduce tu fecha de nacimiento (día, mes, año).</span>
            </td>
        </tr>
    </table>
    <?php
}

add_action('show_user_profile', 'yotu_add_custom_user_profile_fields');
add_action('edit_user_profile', 'yotu_add_custom_user_profile_fields');

// Guardar campos personalizados
function yotu_save_custom_user_profile_fields($user_id) {
    if (!current_user_can('edit_user', $user_id)) {
        return false;
    }

    // Guardar fecha de nacimiento
    $birth_day = sanitize_text_field($_POST['birth_day']);
    $birth_month = sanitize_text_field($_POST['birth_month']);
    $birth_year = sanitize_text_field($_POST['birth_year']);
    if ($birth_day && $birth_month && $birth_year) {
        $birth_date = $birth_year . '-' . $birth_month . '-' . $birth_day;
        update_user_meta($user_id, 'birth_date', $birth_date);
    }
}

add_action('personal_options_update', 'yotu_save_custom_user_profile_fields');
add_action('edit_user_profile_update', 'yotu_save_custom_user_profile_fields');

