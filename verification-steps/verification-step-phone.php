<?php

function yotu_verification_step_phone_scripts() {
    $script_data = array(
        'ajax_url'  => admin_url('admin-ajax.php'),
        'nonce'     => wp_create_nonce('yotu_verification_step_phone_nonce'),
    );

    wp_enqueue_script('yotu-verification-step-phone-script', plugin_dir_url(__FILE__) . 'verification-step-phone.js', array('jquery'), null, true);
    wp_localize_script('yotu-verification-step-phone-script', 'yotu_verification_step_phone', $script_data);
}
add_action('wp_enqueue_scripts', 'yotu_verification_step_phone_scripts');


function yotu_verification_step_phone_shortcode() {
    ob_start();
    
    $user_id = get_current_user_id();
    
    if ( is_user_logged_in() ) {
        $user_id = get_current_user_id();
        $phone_verified = get_user_meta($user_id, 'phone_verified', true);
        $email_verified = get_user_meta($user_id, 'email_verified', true);
    }
    else {
        $phone_verified = false;
        $email_verified = false;
    }
    
    $status = get_user_meta($user_id, 'telefono_status', true);

    if ($status === 'approved' && $phone_verified && $email_verified) {
        echo '<div class="verification-message" style="color: green; text-align: center;">' . __('Este paso ha sido aprobado y no se puede editar.', 'yotu') . '</div>';
    } else {
        ?>
        <div class="registration-container verification-step">
            <h2>Verifica tu teléfono/email</h2>
            <form id="yotu-verification-form-professional" method="post">
                
                <div class="yotu-verification__field yotu-verification__field-phone">
                    <div class="yotu-verification__field-input">
                        <input name="phone_code" type="number" placeholder="codigo del telefono"
                               <?php echo $phone_verified == '1' ? 'disabled' : 'required'; ?> />
                    </div>
                </div>	
                <div class="yotu-verification__field yotu-verification__field-email">
                    <div class="yotu-verification__field-input">
                        <input name="email_code" type="number" placeholder="codigo de correo electronico"
                               <?php echo $email_verified == '1' ? 'disabled' : 'required'; ?> />
                    </div>
                </div>
                
                <p class="yotu-verification__error"></p>
                
                <button type="submit" class="submit-button">Verificar</button>
            </form>
        </div>
        <?php
    }
    
    return ob_get_clean();
}
add_shortcode('yotu_verification_step_phone', 'yotu_verification_step_phone_shortcode');


function yotu_send_verification_code_professional($user_id) {
	
    $phone_verified = get_user_meta($user_id, 'phone_verified', true);
    $email_verified = get_user_meta($user_id, 'email_verified', true);
    
	//$code = rand(100000, 999999);
	
    if (!$phone_verified) {
        $code = rand(100000, 999999);
        update_user_meta($user_id, 'verification_phone_code', $code);
        
        $phone = get_user_meta($user_id, 'phone', true);
        $phone = preg_replace('/\D/', '', $phone);
        
        /*Підготовка даних*/
        $recipients =  array(array("phone" => $phone));
        $channels = array("sms");
        $sms = array("from" => "YOTU",
        	     "content" => array(
        		 array("type" => "text", "text" => 'Su codigo de confirmacion para Yotu: ' . $code)
        ));
        $data = array("recipients" => $recipients,
        	      "channels" => $channels,
        	      "sms" => $sms);
        $rawdata = json_encode($data);
        
        /*Готується запит*/
        $curl = curl_init("https://msg.messaggio.com/api/v1/send");
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER,
        	    array("Content-Type: application/json", "Accept: application/json", "Messaggio-Login: cshqh5f86b6s73cmsdug"));
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $rawdata);
        
        /*Виконання запиту*/
        $json_response = curl_exec($curl);
        
        /*Читання відповіді та закриття зв’язку*/
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $response = json_decode($json_response, true);

    }
    
    if (!$email_verified) {
        $code = rand(100000, 999999);
        update_user_meta($user_id, 'verification_email_code', $code);
        
        $user_info  = get_userdata($user_id);
        $to         =  $user_info->user_email;;
        $subject    = 'Código de verificación';
        $message    = 'Su código de confirmación para Yotu: <b>' . $code . '</b>';
        $headers    = array('Content-Type: text/html; charset=UTF-8');
    
        wp_mail($to, $subject, $message, $headers);
    }
    
    return true;
}

function yotu_send_verify_phone_code() {

    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'yotu_verification_step_phone_nonce')) {
        wp_send_json_error('Invalid nonce');
        wp_die();
    }
    
    $user_id = get_current_user_id();
    $result = yotu_send_verification_code_professional($user_id);
    if ($result) {
        wp_send_json_success('Se han vuelto a enviar los códigos de verificación');
    }
    else {
        wp_send_json_error('Se ha producido un error al enviar los códigos de verificación.');
    }
}
add_action('wp_ajax_yotu_send_verify_phone_code', 'yotu_send_verify_phone_code');
add_action('wp_ajax_nopriv_yotu_send_verify_phone_code', 'yotu_send_verify_phone_code');



function yotu_verification_user__professional() {
    parse_str($_POST['formData'], $formData);
    
    $user_id        = get_current_user_id();
    $phone_verified = get_user_meta($user_id, 'phone_verified', true);
    $email_verified = get_user_meta($user_id, 'email_verified', true);

    $errors = array();

    if (!$phone_verified) {
        $form_phone_code = sanitize_text_field($formData['phone_code']);
        $right_phone_code = get_user_meta($user_id, 'verification_phone_code', true);

        if ($form_phone_code != $right_phone_code) {
            $errors[] = array(
                'message' => 'El código de verificación del teléfono no es correcto',
                'field' => 'phone'
            );
        }
    }

    if (!$email_verified) {
        $form_email_code = sanitize_text_field($formData['email_code']);
        $right_email_code = get_user_meta($user_id, 'verification_email_code', true);

        if ($form_email_code != $right_email_code) {
            $errors[] = array(
                'message' => 'El código de verificación del correo electrónico no es correcto',
                'field' => 'email'
            );
        }
    }

    if (!empty($errors)) {
        wp_send_json_error(array('errors' => $errors), 200);
    } else {
        update_user_meta($user_id, 'phone_verified', true);
        update_user_meta($user_id, 'email_verified', true);
        
        update_user_meta($user_id, 'phone_verified', true);
        update_user_meta($user_id, 'telefono_status', 'approved');
        
        wp_send_json_success('El código de verificación es correcto', 200);
    }
}
add_action('wp_ajax_yotu_verification_user__professional', 'yotu_verification_user__professional');
add_action('wp_ajax_nopriv_yotu_verification_user__professional', 'yotu_verification_user__professional');

// Обробка перевірки телефону
/*
function yotu_verify_phone_code() {
    if (isset($_POST['verification_code']) && is_user_logged_in()) {
        $user_id = get_current_user_id();
        $saved_code = get_user_meta($user_id, 'phone_verification_code', true);

        if ($_POST['verification_code'] === $saved_code) {
            update_user_meta($user_id, 'phone_verified', true);
            update_user_meta($user_id, 'telefono_status', 'approved');
            wp_send_json_success();
        } else {
            wp_send_json_error();
        }
    } else {
        wp_send_json_error();
    }
}
add_action('wp_ajax_yotu_verify_phone_code', 'yotu_verify_phone_code');
add_action('wp_ajax_nopriv_yotu_verify_phone_code', 'yotu_verify_phone_code');
*/