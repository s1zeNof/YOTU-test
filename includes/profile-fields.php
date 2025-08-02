



























<?php
// Agregar los campos "Profesión" y "Zona de trabajo" a la página de edición de perfil
function yotu_show_extra_profile_fields($user) {
    ?>
    <h3>Información adicional</h3>


    <?php
        $phone_verified = get_user_meta($user->ID, 'phone_verified', true);
        $email_verified = get_user_meta($user->ID, 'email_verified', true);
        
        
        $verification_phone_code = get_user_meta($user->ID, 'verification_phone_code', true);
        $verification_email_code = get_user_meta($user->ID, 'verification_email_code', true);
        
        //update_user_meta($user_id, 'verification_phone_code', $code);
        //update_user_meta($user_id, 'verification_email_code', $code);
    ?>
    <table class="form-table">
        <tr>
            <th><label for="phone_verified">Phone Verified (<?php echo $verification_phone_code; ?>)</label></th>
            <td>
                <input type="checkbox" name="phone_verified" id="phone_verified" value="1" <?php checked( $phone_verified, '1' ); ?> />
                <span class="description"><?php _e("Check if phone is verified.", "your-textdomain"); ?></span>
            </td>
        </tr>
        <tr>
            <th><label for="email_verified">Email Verified (<?php echo $verification_email_code; ?>)</label></th>
            <td>
                <input type="checkbox" name="email_verified" id="email_verified" value="1" <?php checked( $email_verified, '1' ); ?> />
                <span class="description"><?php _e("Check if email is verified.", "your-textdomain"); ?></span>
            </td>
        </tr>
        
        <tr>
            <th><label for="phone">Teléfono</label></th>
            <td>
                <input type="text" name="phone" id="phone" value="<?php echo esc_attr(get_user_meta($user->ID, 'phone', true)); ?>" class="regular-text" /><br />
                <span class="description">Introduce tu número de teléfono.</span>
            </td>
        </tr>
    
        <tr>
            <th><label for="phone">Connects</label></th>
            <td>
                <input type="number" name="connects" id="connects" value="<?php echo esc_attr(get_user_meta($user->ID, 'connects', true)); ?>" class="regular-text" /><br />
            </td>
        </tr>
        
    </table>

    <?php /*

    <table class="form-table">
        <tr>
            <th><label for="profession">Profesión</label></th>
            <td>
                <input type="text" name="profession" id="profession" value="<?php echo esc_attr(get_user_meta($user->ID, 'profession', true)); ?>" class="regular-text" /><br />
                <span class="description">Por favor, ingresa tu profesión.</span>
            </td>
        </tr>
        <tr>
            <th><label for="work_area">Zona de trabajo</label></th>
            <td>
                <?php 
                // Отримуємо значення work_area і обробляємо як масив або рядок
                $work_areas = get_user_meta($user->ID, 'work_area', true); 
                $work_areas_value = is_array($work_areas) ? implode(', ', $work_areas) : $work_areas;
                ?>
                <input type="text" name="work_area" id="work_area" value="<?php echo esc_attr($work_areas_value); ?>" class="regular-text" /><br />
                <span class="description">Por favor, ingresa tu zona de trabajo.</span>
            </td>
        </tr>
        <tr>
            <th><label for="company_size">Tamaño de la empresa</label></th>
            <td>
                <input type="text" name="company_size" id="company_size" value="<?php echo esc_attr(get_user_meta($user->ID, 'company_size', true)); ?>" class="regular-text" /><br />
                <span class="description">Indica el tamaño de tu empresa.</span>
            </td>
        </tr>
        <tr>
            <th><label for="business_name">Razón social</label></th>
            <td>
                <input type="text" name="business_name" id="business_name" value="<?php echo esc_attr(get_user_meta($user->ID, 'business_name', true)); ?>" class="regular-text" /><br />
                <span class="description">Introduce el nombre de tu negocio.</span>
            </td>
        </tr>
        <tr>
            <th><label for="client_full_name">Persona de contacto</label></th>
            <td>
                <input type="text" name="client_full_name" id="client_full_name" value="<?php echo esc_attr(get_user_meta($user->ID, 'client_full_name', true)); ?>" class="regular-text" /><br />
                <span class="description">Introduce tu nombre completo.</span>
            </td>
        </tr>
        
        <tr>
            <th><label for="billing_state">Oblast / Región</label></th>
            <td>
                <input type="text" name="billing_state" id="billing_state" value="<?php echo esc_attr(get_user_meta($user->ID, 'billing_state', true)); ?>" class="regular-text" /><br />
                <span class="description">Introduce tu región.</span>
            </td>
        </tr>
    </table>
    
    */ ?>
    
    
    <?php
}

function yotu_save_extra_profile_fields($user_id) {
    // Verificar si el usuario tiene permiso para editar este perfil
    if (!current_user_can('edit_user', $user_id)) {
        return false;
    }

    // Guardar los campos "Profesión", "Zona de trabajo", "Tamaño de la empresa", etc.
    update_user_meta($user_id, 'profession', sanitize_text_field($_POST['profession']));

    // Guardar "Zona de trabajo" como array (o текст si одно значення)
    if (!empty($_POST['work_area'])) {
        $work_area = explode(', ', sanitize_text_field($_POST['work_area']));
        update_user_meta($user_id, 'work_area', $work_area);
        update_user_meta($user_id, 'billing_state', sanitize_text_field($_POST['work_area'])); // WooCommerce
    }

    update_user_meta($user_id, 'company_size', sanitize_text_field($_POST['company_size']));
    update_user_meta($user_id, 'business_name', sanitize_text_field($_POST['business_name']));
    update_user_meta($user_id, 'client_full_name', sanitize_text_field($_POST['client_full_name']));
    update_user_meta($user_id, 'phone', sanitize_text_field($_POST['phone']));

    // WooCommerce поля
    update_user_meta($user_id, 'billing_first_name', sanitize_text_field($_POST['client_full_name']));
    update_user_meta($user_id, 'billing_company', sanitize_text_field($_POST['business_name']));
    update_user_meta($user_id, 'billing_phone', sanitize_text_field($_POST['phone']));
    
    
    
    if (isset($_POST['phone_verified'])) {
        update_user_meta($user_id, 'phone_verified', '1');
    } else {
        update_user_meta($user_id, 'phone_verified', '0');
    }

    if (isset($_POST['email_verified'])) {
        update_user_meta($user_id, 'email_verified', '1');
    } else {
        update_user_meta($user_id, 'email_verified', '0');
    }
    
    if (isset($_POST['connects'])) {
        update_user_meta($user_id, 'connects', $_POST['connects']);
    }
    else {
        update_user_meta($user_id, 'connects', '0');
    }
    
    
}

// Agregar funciones a los hooks correspondientes
add_action('show_user_profile', 'yotu_show_extra_profile_fields');
add_action('edit_user_profile', 'yotu_show_extra_profile_fields');

add_action('personal_options_update', 'yotu_save_extra_profile_fields');
add_action('edit_user_profile_update', 'yotu_save_extra_profile_fields');