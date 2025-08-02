<?php
// Додаємо функцію для підключення скриптів і стилів
function yotu_registration_enqueue_scripts() {
    wp_enqueue_script('jquery');
    wp_enqueue_script('select2', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js', array('jquery'), '4.0.13', true);
    wp_enqueue_style('select2', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css', array(), '4.0.13');

    $professions_url = plugin_dir_url(__FILE__) . 'professions.json';
    $cities_url = plugin_dir_url(__FILE__) . 'cities.json';

    $script_data = array(
        'ajax_url'                  => admin_url('admin-ajax.php'),
        'nonce'                     => wp_create_nonce('yotu_registration_nonce'),
        'professions_url'           => $professions_url,
        'cities_url'                => $cities_url,
        'client_image_url'          => plugin_dir_url(dirname(__FILE__, 2)) . 'assets/images/YOTU-registro-page.png',
        'professional_image_url'    => plugin_dir_url(dirname(__FILE__, 2)) . 'assets/images/Soy-profecional.jpg'
    );

    wp_enqueue_script('yotu-registration-script', plugin_dir_url(__FILE__) . 'yotu-registration.js', array('jquery'), null, true);
    wp_localize_script('yotu-registration-script', 'yotu_registration', $script_data);
}
add_action('wp_enqueue_scripts', 'yotu_registration_enqueue_scripts');

// Шорткод для відображення форми реєстрації
function yotu_registration_shortcode_new() {
    ob_start();
    
    if ( is_user_logged_in() ) {
        $user_id = get_current_user_id();
        $phone_verified = get_user_meta($user_id, 'phone_verified', true);
        $email_verified = get_user_meta($user_id, 'email_verified', true);
    }
    else {
        $phone_verified = false;
        $email_verified = false;
    }
    
    ?>
    <div class="yotu-registration">
        <div class="yotu-registration-image">
            <img id="registration-image" src="<?php echo esc_url(plugin_dir_url(dirname(__FILE__, 2)) . 'assets/images/YOTU-registro-page.png'); ?>" alt="registro-cliente">
        </div>
        <div class="yotu-registration-form">
            <h2>Registro</h2>
            <div class="yotu-tabs">
                <button class="yotu-tab active" data-tab="client">Soy cliente</button>
                <button class="yotu-tab" data-tab="professional">Soy profesional</button>
            </div>
            <form id="yotu-registration-form" method="post">
                <?php wp_nonce_field('yotu_registration_nonce', 'yotu_registration_nonce'); ?>
                <div id="client-fields">
                    <div class="form-group icon-input">
                        <div class="input-wrapper">
                            <img src="<?php echo esc_url(plugin_dir_url(dirname(__FILE__, 2)) . 'assets/images/material-symbols_person.svg'); ?>" alt="Email Icon" class="input-icon">
                            <input type="text" id="fullname" name="fullname" placeholder="Nombre y Apellido" required>
                        </div>
                    </div>
                    <div class="form-group icon-input">
                        <div class="input-wrapper">
                            <img src="<?php echo esc_url(plugin_dir_url(dirname(__FILE__, 2)) . 'assets/images/ic_round-email.svg'); ?>" alt="Email Icon" class="input-icon">
                            <input type="email" id="email" name="email" placeholder="Email" required>
                        </div>
                    </div>
                    <div class="form-group icon-input">
                        <div class="input-wrapper">
                            <img src="<?php echo esc_url(plugin_dir_url(dirname(__FILE__, 2)) . 'assets/images/ph_phone-fill.svg'); ?>" alt="Phone Icon" class="input-icon">
                            <input type="tel" id="phone" name="phone" placeholder="Teléfono" required>
                        </div>
                    </div>
                    <div class="form-group icon-input">
                        <div class="input-wrapper">
                            <img src="<?php echo esc_url(plugin_dir_url(dirname(__FILE__, 2)) . 'assets/images/material-symbols_lock.svg'); ?>" alt="Password Icon" class="input-icon">
                            <input type="password" id="password" name="password" placeholder="Contrasena" required>
                        </div>
                    </div>
                    <div class="form-group icon-input">
                        <div class="input-wrapper">
                            <img src="<?php echo esc_url(plugin_dir_url(dirname(__FILE__, 2)) . 'assets/images/material-symbols_lock.svg'); ?>" alt="Confirm Password Icon" class="input-icon">
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Repita la contrasena" required>
                        </div>
                    </div>
                    <div class="submit-remember">
                        <div class="form-group remember-session-class">
                            <input type="checkbox" id="remember_session" name="remember_session">
                            <label for="remember_session">Recordar sesión</label>
                        </div>
                        <button type="submit" id="submit-button" class="submit-btn">Inicia sesión</button>
                    </div>
                </div>
                <div id="professional-fields" style="display: none;">
                    <div class="form-group select-icon-wrapper">
    <label for="profession">A qué te dedicas?</label>
    <div class="input-wrapper">
        <img src="/wp-content/plugins/yotu-professional-marketplace-7/assets/icons/ic_outline-search1.svg" alt="Search Icon" class="input-icon">
        <select id="profession" name="profession"></select>
    </div>
</div>

                    <div class="form-group select-icon-wrapper">
    <label for="work_area">En qué zona trabajas?</label>
    <div class="input-wrapper">
        <img src="/wp-content/plugins/yotu-professional-marketplace-7/assets/icons/mdi_location1.svg" alt="Location Icon" class="input-icon">
        <select id="work_area" name="work_area[]"></select>
    </div>
</div>

                    <div class="form-group">
                        <button type="button" id="continue-button" class="submit-btn reg-profesional">Continuar</button>
                    </div>
                </div>
                <input type="hidden" name="user_type" id="user_type" value="client">
            </form>
            <!-- <div id="social-login">
                <p>O continua con</p>
                <div class="social-buttons">
                    <button class="social-button" id="apple-login">Apple</button>
                    <button class="social-button" id="google-login">Google</button>
                    <button class="social-button" id="facebook-login">Facebook</button>
                </div>
            </div>
            -->
            <p class="login-link">¿Ya tienes una cuenta? <a href="/accede/">Entra</a></p>
        </div>
    </div>
    
    <style>
        :root {
            --color-green: #78B757;
            --color-pink: #CE63CC;
        }
        body.lock {
            overflow-y: hidden;    
        }
        
        
        .select-icon-wrapper {
    position: relative;
}

.select-icon-wrapper .input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.select-icon-wrapper .input-wrapper .input-icon {
    position: absolute;
    left: 16px; /* Відступ іконки від лівого краю */
    width: 20px; /* Розмір іконки */
    height: 20px;
    pointer-events: none; /* Щоб іконка не заважала клікам */
    z-index: 1;
}

.select-icon-wrapper .input-wrapper select {
    padding-left: 40px; /* Додатковий відступ для іконки */
    width: 100%;
    height: 40px;
    border: 1px solid #ccc;
    border-radius: 4px;
    outline: none;
}

#professional-fields .select2-container .select2-selection--single .select2-selection__rendered {
    padding-left: 30px;
}

#professional-fields .select2-container .select2-selection--single {
    height: 56px;
}
#professional-fields .select2-container--default .select2-selection--single .select2-selection__arrow {
    display: none;
}

.reg-profesional {
    background: #78B55A;
    border-radius: 68px;
    color: #fff;
    border: 0px;
    width: 100%;
}


        
        .yotu-verification:not(.active) {
            display: none;
        }
        .yotu-verification__modal {
            display: flex;
            align-items: center;
            justify-content: center;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            z-index: 1;
            padding: 20px;
        }
        .yotu-verification__modal-overlay {
            background: rgba(0, 0, 0, 0.32);
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
        }
        .yotu-verification__modal-modal {
            background: #FFF;
            width: 628px;
            max-width: 100%;
            max-height: 100%;
            padding: 32px;
            border-radius: 16px;
            z-index: 1;
            overflow-y: auto;
        }
        .yotu-verification__form {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            grid-gap: 24px;
        }
        .yotu-verification__form > div {
            width: 100%;
            text-align: center;
        }
        .yotu-verification__title {
            color: var(--color-green);
            font-size: 32px;
            font-weight: 600;
            padding-bottom: 16px;
            border-bottom: 1px solid #F2F2F2
        }
        .yotu-verification__text {
            color: #707070;
            font-size: 24px;
            font-weight: 400;
        }
        .yotu-verification__field-input {
            position: relative;
        }
        .yotu-verification__field-input:before {
            content: '';
            background-size: contain;
            background-repeat: no-repeat;
            display: flex;
            width: 24px;
            height: 24px;
            position: absolute;
            left: 24px;
            top: 16px;
            filter: invert(78%) sepia(12%) saturate(1711%) hue-rotate(54deg) brightness(83%) contrast(84%);
        }
        .yotu-verification__field-phone .yotu-verification__field-input:before {
            background-image: url('/wp-content/plugins/yotu-professional-marketplace-7/assets/icons/ph_phone-fill.svg');
        }
        .yotu-verification__field-email .yotu-verification__field-input:before {
            background-image: url('/wp-content/plugins/yotu-professional-marketplace-7/assets/icons/ic_round-email.svg');
        }
        .yotu-verification__field input {
            background: #F6F6F6;
            height: 56px;
            padding: 17px 24px 17px 58px;
            border-radius: 16px;
            border: 1px solid #F6F6F6;
            outline: none;
        }
        .yotu-verification__field input:disabled {
            opacity: 0.5;
        }
        .yotu-verification__field input:not(:disabled):hover,
        .yotu-verification__field input:not(:disabled):focus {
            border-color: var(--color-green);
        }
        .yotu-verification__form p.error {
            margin: 8px 0 0 0;
            color: red;
        }
        .yotu-verification__form p.notice {
            margin: 8px 0 0 0;
        }
        .yotu-verification__resend {
            color: #949494;
        }
        .yotu-verification__resend a {
            color: var(--color-green);
        }
        .yotu-verification__resend a:hover {
            color: var(--color-pink);
        }
        .yotu-verification__submit button[type="submit"] {
            height: 44px;
            border-radius: 16px;
            padding: 10px;
        }
        .yotu-verification__submit button[type="submit"]:hover,
        .yotu-verification__submit button[type="submit"]:focus {
            background: var(--color-pink)!important;
        }
    </style>
    
    <?php if (is_user_logged_in() && (!$phone_verified || !$email_verified)) : ?>
        <div class="yotu-verification active">
            <div class="yotu-verification__modal">
                <div class="yotu-verification__modal-overlay"></div>
                <div class="yotu-verification__modal-modal">
                    <form class="yotu-verification__form" id="yotu-verification-form">
                        <div class="yotu-verification__title">Verificacion</div>
                        <div class="yotu-verification__text">
                            Te hemos enviado un codigo por correo electronico y telefono movil.
                        </div>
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
                        <div class="yotu-verification__resend">
                            ¿No recibiste el codigo? <a href="#">Reenviar</a>
                        </div>
                        <div class="yotu-verification__submit">
                            <button type="submit">Finalizar el registro</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
            jQuery(document).ready(function($) {
                $('body').addClass('lock');
            // Ініціалізація Select2 для work_area у першому кроці
    $('#work_area').select2({
        ajax: {
            url: yotu_registration.cities_url, // URL до cities.json
            dataType: 'json',
            delay: 250,
            processResults: function(data) {
                return {
                    results: $.map(data, function(city) {
                        return {
                            id: city.id, // Унікальний ідентифікатор міста
                            text: city.text,
                            lat: city.lat,
                            lng: city.lng
                        };
                    })
                };
            },
            cache: true
        },
        placeholder: "Selecciona tus ciudades",
        minimumInputLength: 1,
        width: '100%'
    });

    // Обробка вибору міста
    $('#work_area').on('change', function() {
        var selectedData = $(this).select2('data');
        // Зберігаємо вибрані міста як масив об'єктів
        localStorage.setItem('work_area', JSON.stringify(selectedData));
    });
});
        </script>
    <?php endif; ?>
    
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_registration_new', 'yotu_registration_shortcode_new');

// Обробник для AJAX-запиту на реєстрацію користувача
function yotu_register_user() {

    if (is_user_logged_in()) {
        return false;
    }

    // Проверка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'yotu_registration_nonce')) {
        wp_send_json_error('Invalid nonce');
    }

    // Разбор данных формы
    parse_str($_POST['formData'], $formData);
    $fullname   = sanitize_text_field($formData['fullname']);
    $name_parts = explode(' ', $fullname, 2);
    $first_name = isset($name_parts[0]) ? $name_parts[0] : '';
    $last_name  = isset($name_parts[1]) ? $name_parts[1] : '';
    $email      = sanitize_email($formData['email']);
    $phone      = sanitize_text_field($formData['phone']);
    $password   = sanitize_text_field($formData['password']);
    $user_type  = sanitize_text_field($formData['user_type']); // Получаем тип пользователя

    // Убираем все нецифровые символы из номера телефона
    $phone = preg_replace('/\D/', '', $phone);

    // Проверка, существует ли уже пользователь с таким email
    if (email_exists($email)) {
        wp_send_json_error('Este correo electrónico ya está registrado.');
    }

    // Проверка, существует ли уже пользователь с таким номером телефона
    $users_with_phone = get_users(array(
        'meta_key'      => 'phone',
        'meta_value'    => $phone,
        'number'        => 1
    ));

    if (!empty($users_with_phone)) {
        wp_send_json_error('Este número de teléfono ya está registrado.');
    }

    // Проверка сложности пароля (например, минимум 8 символов, хотя бы одна цифра и одна буква)
    if (strlen($password) < 8 || !preg_match('/[a-zA-Z]/', $password) || !preg_match('/\d/', $password)) {
        wp_send_json_error('La contraseña debe tener al menos 8 caracteres, contener letras y al menos un número.');
    }

    // Создание нового пользователя
    $username = sanitize_user(current(explode('@', $email))); // Генерация никнейма из части email до @
    $user_id = wp_create_user($username, $password, $email);
    if (is_wp_error($user_id)) {
        wp_send_json_error($user_id->get_error_message());
    }

    // Устанавливаем роль в зависимости от типа пользователя
    $role = ($user_type === 'professional') ? 'profesional' : 'cliente';
    wp_update_user(array(
        'ID' => $user_id,
        'role' => $role, // Устанавливаем соответствующую роль
        'display_name' => $fullname,
        'nickname' => $username
    ));

    update_user_meta($user_id, 'first_name', $first_name);
    update_user_meta($user_id, 'last_name', $last_name);
    update_user_meta($user_id, 'phone', $phone);
    update_user_meta($user_id, 'connects', 0);

    // Отправка кода верификации
    $code_sending_result = yotu_send_verification_code($user_id);
    if (!$code_sending_result) {
        wp_send_json_error('Error al enviar el código de verificación.');
    }
    // Авторизируем пользователя
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id);

    wp_send_json_success('El usuario se ha registrado correctamente');
}
add_action('wp_ajax_yotu_register_user', 'yotu_register_user');
add_action('wp_ajax_nopriv_yotu_register_user', 'yotu_register_user');

// Встановлюємо коди
function yotu_send_verification_code($user_id) {
    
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

// Обробник для AJAX-запиту на verify користувача
function yotu_verification_user() {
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
        wp_send_json_success('El código de verificación es correcto', 200);
    }
}
add_action('wp_ajax_yotu_verification_user', 'yotu_verification_user');
add_action('wp_ajax_nopriv_yotu_verification_user', 'yotu_verification_user');


// Resend code

function yotu_resend_verification_code() {
    
    $user_id = get_current_user_id();
    $result = yotu_send_verification_code($user_id);
    if ($result) {
        wp_send_json_success('Se han enviado los códigos de verificación');
    }
    else {
        wp_send_json_error('Se ha producido un error al enviar los códigos de verificación.');
    }
    
}
add_action('wp_ajax_yotu_resend_verification_code', 'yotu_resend_verification_code');
add_action('wp_ajax_nopriv_yotu_resend_verification_code', 'yotu_resend_verification_code');