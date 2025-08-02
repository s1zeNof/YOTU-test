<?php

/* Смена почты в профиле */
function yotu_change_email_send_code() {

    parse_str($_POST['formData'], $formData);
    
    $new_email = sanitize_email($formData['new_email']);
    
    $current_user = wp_get_current_user();
    $current_email = $current_user->user_email;
    if ($new_email === $current_email) {
        wp_send_json_error('El nuevo correo electrónico es el mismo que el actual. No se puede modificar.');
    }
    
    if (email_exists($new_email)) {
        wp_send_json_error('El correo electrónico ya está en uso por otro usuario. Por favor, elige uno diferente.');
    }
    
    $code = rand(100000, 999999);
    
    $user_id = get_current_user_id();
    update_user_meta($user_id, 'new_email', $new_email);
    update_user_meta($user_id, 'verification_new_email_code', $code);

    $to         =  $new_email;
    $subject    = 'Código de verificación';
    $message    = 'Tu código de confirmación para cambiar tu dirección de correo electrónico a Yotu: <b>' . $code . '</b>';
    $headers    = array('Content-Type: text/html; charset=UTF-8');
    
    wp_mail($to, $subject, $message, $headers);
    
    wp_send_json_success('El código de verificación se ha enviado al correo electrónico: ' . $new_email);

}
add_action('wp_ajax_yotu_change_email_send_code', 'yotu_change_email_send_code');
add_action('wp_ajax_nopriv_yotu_change_email_send_code', 'yotu_change_email_send_code ');


function yotu_change_email_save_code() {
    
    if (!isset($_POST['verification_code'])) {
        wp_send_json_error('Código de verificación no transmitido');
    }
    
    $verification_code = sanitize_text_field($_POST['verification_code']);
    
    $user_id = get_current_user_id();
    $new_email = get_user_meta($user_id, 'new_email', true);
    $verification_new_email_code = get_user_meta($user_id, 'verification_new_email_code', true);
    
    $current_user = wp_get_current_user();
    
    if ($verification_code == $verification_new_email_code) {
        $update_result = wp_update_user([
            'ID' => $current_user->ID,
            'user_email' => $new_email,
        ]);
        wp_send_json_success('Su e-mail ha sido actualizado correctamente');
    }
    else {
        wp_send_json_error('El código es incorrecto!');
    }
    
    wp_send_json_error('Se ha producido un error inesperado.');

}
add_action('wp_ajax_yotu_change_email_save_code', 'yotu_change_email_save_code');
add_action('wp_ajax_nopriv_yotu_change_email_save_code', 'yotu_change_email_save_code');

/* Смена номера телефона в профиле */
function yotu_change_phone_send_code() {

    parse_str($_POST['formData'], $formData);
    
    $new_phone = sanitize_text_field($formData['new_phone']);
    
    $new_phone = preg_replace('/\D/', '', $new_phone);
    
    $user_id = get_current_user_id();
    $current_phone = get_user_meta($user_id, 'phone', true);
    if ($new_phone === $current_phone) {
        wp_send_json_error('El nuevo número de teléfono es el mismo que el actual. No se puede modificar.');
    }
    
    $existing_user = get_users(array(
        'meta_key'   => 'phone',
        'meta_value' => $new_phone,
        'exclude'    => array($user_id),
        'number'     => 1,
    ));
    
    if (!empty($existing_user)) {
        wp_send_json_error('El número de teléfono ya está en uso por otro usuario. Por favor, elige uno diferente.');
    }
    
    $code = rand(100000, 999999);
    
    $user_id = get_current_user_id();
    
    update_user_meta($user_id, 'new_phone', $new_phone);
    update_user_meta($user_id, 'verification_new_phone_code', $code);

    /* Отправка кода */
        
    /*Підготовка даних*/
    $recipients =  array(array("phone" => $new_phone));
    $channels = array("sms");
    $sms = array("from" => "YOTU",
    	     "content" => array(
    		 array("type" => "text", "text" => 'Tu codigo de confirmación para cambiar tu numero de telefono a Yotu: ' . $code)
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
    
    wp_send_json_success('El código de verificación fue enviado al número de teléfono: +' . $new_phone);

}
add_action('wp_ajax_yotu_change_phone_send_code', 'yotu_change_phone_send_code');
add_action('wp_ajax_nopriv_yotu_change_phone_send_code', 'yotu_change_phone_send_code ');

function yotu_change_phone_save_code() {
    
    if (!isset($_POST['verification_code'])) {
        wp_send_json_error('Código de verificación no transmitido');
    }
    
    $verification_code = sanitize_text_field($_POST['verification_code']);
    
    $user_id = get_current_user_id();
    $new_phone = get_user_meta($user_id, 'new_phone', true);
    $verification_new_phone_code = get_user_meta($user_id, 'verification_new_phone_code', true);
    
    $current_user = wp_get_current_user();
    
    if ($verification_code == $verification_new_phone_code) {
        update_user_meta($user_id, 'phone', $new_phone);
        wp_send_json_success('Su teléfono ha sido actualizado correctamente');
    }
    else {
        wp_send_json_error('El código es incorrecto!');
    }
    
    wp_send_json_error('Se ha producido un error inesperado.');

}
add_action('wp_ajax_yotu_change_phone_save_code', 'yotu_change_phone_save_code');
add_action('wp_ajax_nopriv_yotu_change_phone_save_code', 'yotu_change_phone_save_code');


/* Редирект после оформления заказа */
function custom_redirect_after_checkout($order_id) {
    if (!$order_id) {
        return;
    }

    $order = wc_get_order($order_id);

    if (wp_doing_ajax()) {
        return;
    }

    $redirect_url = home_url('/area-profesionales/');

    wp_safe_redirect($redirect_url);
    exit;
}
add_action('woocommerce_thankyou', 'custom_redirect_after_checkout', 10, 1);

/* Автоматическое выполнение заказа */
function auto_complete_paid_order($order_id) {
    if (!$order_id)
		return;
	
    $order = wc_get_order($order_id);
    if ($order->get_status() !== 'completed') {
        $order->update_status('completed', __('Pedido completado automáticamente tras el pago', 'yotu'));
    }
}
add_action('woocommerce_payment_complete', 'auto_complete_paid_order');

?>