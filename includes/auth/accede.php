<?php
// Додаємо шорткод yotu_accende
function yotu_accende_form() {
    ob_start(); 
    ?>
    <div class="yotu-registration yotu-accede">
        <div class="yotu-registration-image">
            <img id="registration-image" src="<?php echo esc_url(plugin_dir_url(__FILE__) . '../../assets/images/YOTU-registro-page.png'); ?>" alt="registro-cliente">
        </div>
        <div class="yotu-registration-form">
            <h2>Accede</h2>
            <div id="login-error-message" style="color:red; display:none;">Nombre de usuario o contraseña incorrectos</div>
            <form method="post" id="yotu-login-form" action="javascript:void(0);">
                
                <div class="form-group icon-input">
                    <div class="input-wrapper">
                        <img src="<?php echo esc_url(plugin_dir_url(__FILE__) . '../../assets/images/ic_round-email.svg'); ?>" alt="Email Icon" class="input-icon">
                        <input type="email" id="yotu-email" name="log" placeholder="Email" required>
                    </div>
                </div>

                <div class="form-group icon-input">
                    <div class="input-wrapper">
                        <img src="<?php echo esc_url(plugin_dir_url(__FILE__) . '../../assets/images/material-symbols_lock.svg'); ?>" alt="Password Icon" class="input-icon">
                        <input type="password" id="yotu-password" name="pwd" placeholder="Contrasena" required>
                    </div>
                </div>

                <div class="submit-remember">
                    <div class="form-group remember-session-class">
                        <input type="checkbox" id="remember_session" name="rememberme">
                        <label for="remember_session">Recordar sesión</label>
                    </div>
                    <button type="submit" class="submit-btn">Inicia sesión</button>
                </div>
            </form>
            <p class="login-link">¿No tienes una cuenta? <a href="/auth">Regístrate</a></p>

            <p class="login-link">¿Has olvidado tu contraseña? <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Recuperar</a></p>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const loginForm = document.getElementById('yotu-login-form');

        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();

            let formData = new FormData(loginForm);
            formData.append('action', 'yotu_process_login'); // Додаємо action для AJAX

            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                method: 'POST',
                body: formData,
            })
            .then(response => response.json()) // Парсимо відповідь як JSON
            .then(data => {
                if (data.success) {
                    // Успішний вхід
                    setTimeout(function() {
                        window.location.href = data.redirect_url; // Перенаправлення через 2 секунди
                    }, 2000);
                } else {
                    // Якщо помилка логіну
                    document.getElementById('login-error-message').style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Навіть у випадку помилки виконуємо перенаправлення через 2 секунди
                setTimeout(function() {
                    window.location.href = '<?php echo home_url(); ?>';
                }, 2000);
            });
        });
    });
    </script>

    <style>
        .icon-input .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .icon-input .input-icon {
            position: absolute;
            left: 28px;
            width: 24px;
            height: 24px;
        }

        .icon-input input {
            padding-left: 40px; /* Відступ для іконки */
        }
        
        #yotu-email, #yotu-password {
            padding-left: 60px;
            border: 0;
        }
        
        .yotu-registration-image {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .yotu-registration {
            min-height: auto !important;
            height: 100%;
        }
        
        .remember-session-class {
            display: flex;
            align-items: stretch;
        }
        
        .yotu-registration-form {
            max-width: -webkit-fill-available;
        }
        
        #remember_session {
          appearance: none;
        width: 18px !important;
        height: 18px !important;
        background-color: transparent;
        border: 3px solid #949494;
        border-radius: 0px !important;
        cursor: pointer;
        position: relative;
        outline: none;
        margin-right: 8px;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

        #remember_session:checked {
            background-color: #78B55A;
            border-color: #78B55A;
        }

        #remember_session:checked::after {
            content: "";
            position: absolute;
            top: 3px;
            left: 6px;
            width: 6px;
            height: 12px;
            border: solid #fff;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }
    </style>
    <?php
    return ob_get_clean();
}

// Реєстрація шорткоду
add_shortcode('yotu_accende', 'yotu_accende_form');

// AJAX логіка для обробки логіну
function yotu_process_login() {
    // Валідація
    $creds = array();
    $creds['user_login'] = sanitize_text_field($_POST['log']);
    $creds['user_password'] = sanitize_text_field($_POST['pwd']);
    $creds['remember'] = isset($_POST['rememberme']) ? true : false;

    $user = wp_signon($creds, false);

    if (is_wp_error($user)) {
        wp_send_json(array('success' => false, 'message' => 'Nombre de usuario o contraseña incorrectos'));
    } else {
        wp_send_json(array('success' => true, 'message' => 'Entrada con éxito', 'redirect_url' => home_url())); // Перенаправлення на головну сторінку
    }
    wp_die();
}

add_action('wp_ajax_nopriv_yotu_process_login', 'yotu_process_login');
add_action('wp_ajax_yotu_process_login', 'yotu_process_login');
