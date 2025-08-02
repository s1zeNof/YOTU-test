<?php
/**
 * Shortcode для реєстрації професіоналів (Крок 2)
 */

// Запобігаємо прямому доступу до файлу
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Додаємо шорткод [yotu_second_step]
function yotu_second_step_shortcode() {
    ob_start();
    
    // Генеруємо nonce для захисту форми
    $nonce = wp_create_nonce('yotu_register_professional_step2_nonce');
    
    ?>
    <form method="post" id="second-step-form" action="">
        <?php wp_nonce_field('yotu_register_professional_step2_nonce', 'yotu_nonce'); ?>

        <label for="profession">A qué te dedicas?</label>
        <select id="profession" name="profession" class="select2" placeholder="Escribe para buscar..." required>
            <!-- Професії будуть підвантажуватись через Select2 -->
        </select>

        <label for="work_area">En qué zona trabajas?</label>
        <div id="work-area-container">
            <div class="work-area-field">
                <select name="work_area[]" class="select2 work-area-select" placeholder="Selecciona tus ciudades" multiple="multiple" required>
                    <!-- Міста будуть підвантажуватись через Select2 -->
                </select>
                <button type="button" class="remove-zone-button" style="display: none;">X</button>
            </div>
        </div>

        <!-- Закоментовано блок для додавання нових зон -->
        <!--
        <div class="add-zone-container" style="text-align:center; margin: 10px 0;">
            <button type="button" id="add-zone-button" style="background: none; border: none; cursor: pointer;">
                <img src="<?php echo esc_url(home_url('/wp-content/uploads/2024/08/ic_round-plus.svg')); ?>" alt="Añadir zona" style="vertical-align: middle; margin-right: 5px;">
                Añadir zona
            </button>
        </div>
        -->

        <label for="business_name">Razón social <span style="color: #898989;font-size: 16px;">(opcional)</span></label>
        <input type="text" id="business_name" name="business_name" placeholder="Introduce nombre de tu negocio">

        <label for="company_size">Tamaño de la empresa <span style="color: #898989;font-size: 16px;">(opcional)</span></label>
        <input type="text" id="company_size" name="company_size" placeholder="Indica el tamaño de tu empresa">

        <label for="client_full_name">Persona de contacto</label>
        <input type="text" id="client_full_name" name="client_full_name" placeholder="Introduce tu nombre" required>
        
        <label for="surname">Apellido</label>
        <input type="text" id="surname" name="surname" placeholder="Introduce tu apellido" required>


        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Introduce tu email" required>

        <label for="phone">Teléfono</label>
        <input type="tel" id="phone" name="phone" placeholder="Introduce tu teléfono" required>

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" placeholder="Introduce una contraseña" required>

        <label for="repeat_password">Repita la contraseña</label>
        <input type="password" id="repeat_password" name="repeat_password" placeholder="Repita la contraseña" required>

        <button type="submit" name="yotu_register" id="yotu-register-button" class="reg-profesional-acc">Registre ahora</button>
    </form>

    <style>
        /* Стилі форми */
        /* ... (ваші наявні стилі) ... */

        .error-reg-message {
            background: #e98b8b;
            padding: 4px 8px;
            border-radius: 16px;
            color: white;
            margin-top: 5px;
            font-size: 14px;
        }
        .success-message {
            background: #78B55A;
            padding: 10px;
            border-radius: 16px;
            color: white;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .select2-container {
            width: 100% !important;
        }
        
        #work-area-container .select2-container .select2-selection--multiple {
            border: none !important;
            height: 54px;
            border-radius: 16px;
        }
        
        #work-area-container .select2-selection__choice {
            padding-left: 20px !important;

        }
        
        #work-area-container .select2-container--default .select2-selection--multiple .select2-selection__rendered li {
            background: transparent;
            border: 0;
        }
        
        #work-area-container .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            border: none;
        }
        
        #work-area-container .select2-container .select2-selection--multiple .select2-selection__rendered {
            display: flex;
            align-items: center;
        }
    </style>

    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Ініціалізація Select2 для професій
        $('#profession').select2({
            ajax: {
                url: '<?php echo esc_url(home_url('/wp-content/plugins/yotu-professional-marketplace-7/includes/auth/professions.json')); ?>', // Реальний шлях до professions.json

                dataType: 'json',
                delay: 250,
                processResults: function(data) {
                    return {
                        results: $.map(data, function(item) {
                            return {
                                id: item.id,
                                text: item.text
                            };
                        })
                    };
                },
                cache: true
            },
            placeholder: "Escribe para buscar...",
            minimumInputLength: 1,
            width: '100%'
        });

        // Функція для ініціалізації Select2 для Work Area
        function initializeWorkAreaSelect($select) {
            $select.select2({
                ajax: {
                    url: '<?php echo esc_url(home_url('/wp-content/plugins/yotu-professional-marketplace-7/includes/auth/cities.json')); ?>', // Реальний шлях до cities.json

                    dataType: 'json',
                    delay: 250,
                    processResults: function(data) {
                        return {
                            results: $.map(data, function(city) {
                                return {
                                    id: city.text,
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
        }

        // Ініціалізація першого Work Area поля
        initializeWorkAreaSelect($('.work-area-select').first());

        // Додавання нового Work Area поля при кліку на кнопку (закоментовано)
        /*
        $('#add-zone-button').on('click', function() {
            var $newField = $('<div class="work-area-field"><select name="work_area[]" class="select2 work-area-select" placeholder="Selecciona tus ciudades" multiple="multiple" required></select><button type="button" class="remove-zone-button">X</button></div>');
            $('#work-area-container').append($newField);
            initializeWorkAreaSelect($newField.find('.work-area-select'));
            $newField.addClass('has-remove');
        });
        */

        // Видалення Work Area поля при кліку на кнопку "X"
        $('#work-area-container').on('click', '.remove-zone-button', function() {
            $(this).closest('.work-area-field').remove();
        });

        // Обробка відправки форми через AJAX
        $('#second-step-form').on('submit', function(e) {
            e.preventDefault(); // Запобігаємо стандартній відправці форми

            // Збираємо дані форми
            var profession = $('#profession').val();
            var work_areas = [];
            var business_name = $('#business_name').val(); // Збираємо business_name
            var company_size = $('#company_size').val();
            var business_name = $('#business_name').val();
            var client_full_name = $('#client_full_name').val();
            var surname = $('#surname').val(); // Додано
            var email = $('#email').val();
            var phone = $('#phone').val();
            var password = $('#password').val();
            var repeat_password = $('#repeat_password').val();

            // Збираємо вибрані міста з кожного Select2 поля
            $('.work-area-select').each(function() {
                var selectedData = $(this).select2('data');
                selectedData.forEach(function(item) {
                    work_areas.push({
                        city: item.text,
                        lat: item.lat,
                        lng: item.lng,
                        radius: 10000 // Стандартний радіус в метрах (10 км)
                    });
                });
            });

            // Валідація на клієнтській стороні (додатково можна розширити)
            if (password !== repeat_password) {
                alert('Las contraseñas no coinciden.');
                return;
            }

            // Відправка AJAX-запиту
            $.ajax({
                type: 'POST',
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                data: {
                    action: 'yotu_register_professional_user_ajax',
                    yotu_nonce: $('input[name="yotu_nonce"]').val(),
                    profession: profession,
                    work_areas: JSON.stringify(work_areas),
                    business_name: business_name, // Відправляємо business_name як company_name
                    company_size: company_size,
                    client_full_name: client_full_name,
                    surname: surname, // Додано
                    email: email,
                    phone: phone,
                    password: password,
                    repeat_password: repeat_password
                },
                beforeSend: function() {
                    $('#yotu-register-button').prop('disabled', true).text('Registrando...');
                    $('.error-reg-message, .success-message').remove(); // Видаляємо попередні повідомлення
                },
                success: function(response) {
                    if (response.success) {
                        // Відображаємо повідомлення про успіх
                        $('#second-step-form').prepend('<div class="success-message">' + response.data.message + '</div>');
                        // Перенаправлення на сторінку /yotu-final/
                        setTimeout(function() {
                            window.location.href = '<?php echo esc_url(home_url('/yotu-final/')); ?>';
                        }, 2000); // 2 секунди
                    } else {
                        // Відображаємо повідомлення про помилки
                        if (response.data && response.data.errors) {
                            response.data.errors.forEach(function(error) {
                                var field = error.field;
                                var message = error.message;
                                if (field) {
                                    // Додати повідомлення про помилку під відповідним полем
                                    var fieldElement = $('#' + field);
                                    if (fieldElement.length) {
                                        fieldElement.after('<div class="error-reg-message">' + message + '</div>');
                                    }
                                } else {
                                    // Загальна помилка
                                    $('#second-step-form').prepend('<div class="error-reg-message">' + message + '</div>');
                                }
                            });
                        }
                        // Повертаємо кнопку у нормальний стан
                        $('#yotu-register-button').prop('disabled', false).text('Registre ahora');
                    }
                },
                error: function() {
                    $('#second-step-form').prepend('<div class="error-reg-message">Ocurrió un error al enviar el formulario.</div>');
                    $('#yotu-register-button').prop('disabled', false).text('Registre ahora');
                }
            });
        });

        // Завантажуємо дані з localStorage, якщо вони існують
        var profession = localStorage.getItem('profession');
        var work_area = localStorage.getItem('work_area');

        if (profession) {
            var newOption = new Option(profession, profession, true, true);
            $('#profession').append(newOption).trigger('change');
        }

        if (work_area) {
            var workAreasArray = JSON.parse(work_area);
            if (Array.isArray(workAreasArray)) {
                if (workAreasArray.length > 0) {
                    // Для кожного Work Area, додати вибрані міста
                    workAreasArray.forEach(function(zone) {
                        // Знаходимо відповідне Select2 поле або додаємо нове
                        var $select = $('.work-area-select').first();
                        var selectedOption = new Option(zone, zone, true, true); // Тільки назва міста
                        $select.append(selectedOption).trigger('change');
                        // Якщо потрібно, можна додати додаткові параметри, такі як lat та lng
                    });
                }
            } else {
                // Якщо work_area не масив, додаємо як одне значення
                $('.work-area-select').first().val(work_area).trigger('change');
            }
        }

        // Збереження даних в localStorage перед відправкою форми
        $('#second-step-form').on('submit', function() {
            var profession = $('#profession').val();
            var work_areas = [];
            $('.work-area-select').each(function() {
                var selectedData = $(this).select2('data');
                selectedData.forEach(function(item) {
                    work_areas.push(item.text);
                });
            });

            if (profession) {
                localStorage.setItem('profession', profession);
            }

            if (work_areas.length > 0) {
                localStorage.setItem('work_area', JSON.stringify(work_areas));
            }
        });
    });
    </script>
    <?php

    return ob_get_clean();
}
add_shortcode('yotu_second_step', 'yotu_second_step_shortcode');

/**
 * Обробник AJAX-запиту для реєстрації користувача
 */
function yotu_register_professional_user_ajax() {
    // Перевірка nonce
    if (!isset($_POST['yotu_nonce']) || !wp_verify_nonce($_POST['yotu_nonce'], 'yotu_register_professional_step2_nonce')) {
        wp_send_json_error(array(
            'errors' => array(
                array(
                    'field' => null,
                    'message' => 'La verificación de seguridad no se ha completado.'
                )
            )
        ));
    }

    // Отримання та санітизація даних
    $profession = isset($_POST['profession']) ? sanitize_text_field($_POST['profession']) : '';
    $work_areas_json = isset($_POST['work_areas']) ? wp_unslash($_POST['work_areas']) : '';
    $work_areas = json_decode($work_areas_json, true);
    $business_name = isset($_POST['business_name']) ? sanitize_text_field($_POST['business_name']) : ''; // Збереження business_name
    $surname = isset($_POST['surname']) ? sanitize_text_field($_POST['surname']) : '';
    $company_size = isset($_POST['company_size']) ? sanitize_text_field($_POST['company_size']) : '';
    $client_full_name = isset($_POST['client_full_name']) ? sanitize_text_field($_POST['client_full_name']) : '';
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $repeat_password = isset($_POST['repeat_password']) ? $_POST['repeat_password'] : '';

    $errors = array();

    

    // Перевірка, чи паролі збігаються
    if ($password !== $repeat_password) {
        $errors[] = array(
            'field' => 'repeat_password',
            'message' => 'Las contraseñas no coinciden.'
        );
    }
    
    if (empty($surname)) {
    $errors[] = array(
        'field' => 'surname',
        'message' => 'Por favor, introduzca su apellido.'
    );
}


    // Перевірка валідності email
    if (!is_email($email)) {
        $errors[] = array(
            'field' => 'email',
            'message' => 'Por favor, introduzca un email válido.'
        );
    }

    // Перевірка наявності користувача з таким email
    if (email_exists($email)) {
        $errors[] = array(
            'field' => 'email',
            'message' => 'Ya existe un usuario con este email.'
        );
    }

    // Перевірка, чи вже існує користувач з таким номером телефону
    $users_with_phone = get_users(array(
        'meta_key'      => 'phone',
        'meta_value'    => $phone,
        'number'        => 1
    ));

    if (!empty($users_with_phone)) {
        $errors[] = array(
            'field' => 'phone',
            'message' => 'Este número de teléfono ya está registrado.'
        );
    }

    // Перевірка структури work_areas
    if (!is_array($work_areas)) {
        wp_send_json_error(array(
            'errors' => array(
                array(
                    'field' => 'work_area',
                    'message' => 'Formato de zonas de trabajo inválido.'
                )
            )
        ));
    }

    // Якщо є помилки, відправляємо їх
    if (!empty($errors)) {
        wp_send_json_error(array('errors' => $errors));
    }

    // Створення нового користувача
    $user_id = wp_create_user($email, $password, $email);

    if (is_wp_error($user_id)) {
        wp_send_json_error(array(
            'errors' => array(
                array(
                    'field' => null,
                    'message' => 'Ocurrió un error durante el registro. Por favor, inténtelo de nuevo.'
                )
            )
        ));
    }

    // Оновлюємо дані користувача
    wp_update_user(array(
        'ID' => $user_id,
        'first_name' => $client_full_name, // Зберігаємо "Persona de contacto" як ім'я користувача
    ));
    
    wp_update_user(array(
    'ID' => $user_id,
    'first_name' => $client_full_name, // Зберігаємо "Persona de contacto" як ім'я користувача
    'last_name'  => $surname, // Зберігаємо прізвище
    ));


    // Додаємо додаткові мета-дані для професіонала
    update_user_meta($user_id, 'profession', $profession);
    update_user_meta($user_id, 'services', array($profession)); // Зберігаємо професію в 'services'
    update_user_meta($user_id, 'selected_work_area', json_encode($work_areas)); // Зберігаємо масив об'єктів у 'selected_work_area'
    update_user_meta($user_id, 'company_size', $company_size);
    update_user_meta($user_id, 'business_name', $business_name);
    update_user_meta($user_id, 'client_full_name', $client_full_name);
    update_user_meta($user_id, 'phone', $phone);
    update_user_meta($user_id, 'company_name', $business_name); // Використовуємо business_name як company_name

    // Призначаємо роль 'profesional'
    $user = new WP_User($user_id);
    $user->set_role('profesional');

    // Оновлюємо статус 'perfil_registrado' після реєстрації
    update_user_meta($user_id, 'perfil_registrado_status', 'approved');

    // Автоматичний вхід користувача
    $creds = array(
        'user_login'    => $email,
        'user_password' => $password,
        'remember'      => true,
    );
    $signon_user = wp_signon($creds, false);

    if (is_wp_error($signon_user)) {
        wp_send_json_error(array(
            'errors' => array(
                array(
                    'field' => null,
                    'message' => 'Ocurrió un error al iniciar sesión automáticamente. Por favor, inicie sesión manualmente.'
                )
            )
        ));
    }

    // Відправляємо повідомлення про успішну реєстрацію разом з іменем користувача
    wp_send_json_success(array(
        'message' => '¡Registro exitoso! Serás redirigido pronto.',
        'name' => $client_full_name
    ));
}
add_action('wp_ajax_yotu_register_professional_user_ajax', 'yotu_register_professional_user_ajax');
add_action('wp_ajax_nopriv_yotu_register_professional_user_ajax', 'yotu_register_professional_user_ajax');

/**
 * Завантаження Select2 стилів і скриптів
 */
function yotu_enqueue_select2() {
    wp_enqueue_style('select2-css', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css');
    wp_enqueue_script('select2-js', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js', array('jquery'), '4.0.13', true);
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_select2');
?>