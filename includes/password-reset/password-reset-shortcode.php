<?php
function yotu_password_reset_form_shortcode() {
    ob_start();

    if (isset($_POST['yotu_reset_password_submit'])) {
        $user_email = sanitize_email($_POST['user_email']);
        $password = sanitize_text_field($_POST['new_password']);
        $confirm_password = sanitize_text_field($_POST['confirm_password']);

        if (empty($user_email) || empty($password) || empty($confirm_password)) {
            echo '<p class="error">Por favor, complete todos los campos.</p>';
        } elseif ($password !== $confirm_password) {
            echo '<p class="error">Las contraseñas no coinciden. Inténtelo de nuevo.</p>';
        } else {
            $user = get_user_by('email', $user_email);
            if ($user) {
                reset_password($user, $password);
                echo '<p class="success">¡Su contraseña se ha cambiado con éxito! <a href="/login/">Iniciar sesión</a></p>';
            } else {
                echo '<p class="error">No se encontró un usuario con este correo electrónico. Verifique su información.</p>';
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
        
        .yotu-password-reset-form input {
            border: none;
        }
    </style>

    <form method="post" class="yotu-password-reset-form">
        <p>Ingrese su correo electrónico:</p>
        <input type="email" name="user_email" placeholder="Su correo electrónico" required>

        <p>Ingrese una nueva contraseña:</p>
        <input type="password" name="new_password" placeholder="Nueva contraseña" required>

        <p>Confirme su nueva contraseña:</p>
        <input type="password" name="confirm_password" placeholder="Confirme su contraseña" required>

        <button type="submit" name="yotu_reset_password_submit">Cambiar contraseña</button>
    </form>
    <?php

    return ob_get_clean();
}
add_shortcode('yotu_password_reset_form', 'yotu_password_reset_form_shortcode');
