<?php
function yotu_password_reset_shortcode() {
    ob_start();

    if (isset($_POST['yotu_password_reset_submit'])) {
        $email = sanitize_email($_POST['user_email']);
        if (!is_email($email)) {
            echo '<p class="error">Por favor, ingrese un correo electrónico válido.</p>';
        } else {
            $user = get_user_by('email', $email);
            if ($user) {
                // Crear el enlace a la página con el shortcode
                $reset_url = home_url("/reset-pass/");

                // Enviar el correo electrónico
                wp_mail(
                    $email,
                    'Solicitud de restablecimiento de contraseña',
                    'Para restablecer su contraseña, visite el siguiente enlace: ' . $reset_url
                );

                echo '<p class="success">Se ha enviado un enlace de restablecimiento de contraseña a su correo electrónico.</p>';
            } else {
                echo '<p class="error">No se encontró ningún usuario con esta dirección de correo electrónico.</p>';
            }
        }
    }

    ?>

    <style>
        .yotu-password-reset-form {
            max-width: 1280px;
            margin: 20px auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: #f9f9f9;
        }

        .yotu-password-reset-form p {
            margin-bottom: 10px;
            font-size: 14px;
            color: #333;
        }

        .yotu-password-reset-form input {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            border: none;
        }

        .yotu-password-reset-form button {
            width: 100%;
            padding: 10px;
            background-color: #007bff;
            color: #fff;
            border: none;
            border-radius: 68px;
            font-size: 16px;
            cursor: pointer;
        }

        .yotu-password-reset-form button:hover {
            background-color: #0056b3;
        }

        .yotu-password-reset .error {
            color: #d9534f;
            font-size: 14px;
        }

        .yotu-password-reset .success {
            color: #5cb85c;
            font-size: 14px;
        }
    </style>

    <form method="post" class="yotu-password-reset-form">
        <p>Ingrese su correo electrónico para restablecer la contraseña:</p>
        <input type="email" name="user_email" placeholder="Su correo electrónico" required>
        <button type="submit" name="yotu_password_reset_submit">Restablecer contraseña</button>
    </form>
    <?php

    return ob_get_clean();
}
add_shortcode('yotu_password_reset', 'yotu_password_reset_shortcode');
