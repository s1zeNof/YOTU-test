<div class="registration-container">
    <div class="registration-image">
        <img src="<?php echo plugin_dir_url(__FILE__) . '../../assets/images/YOTU-registro-page.png'; ?>" alt="Placeholder">
    </div>
    <div class="registration-form">
        <h2>Registro</h2>
        <div class="tab-container">
            <button class="tab-button active">Soy cliente</button>
            <button class="tab-button">Soy profesional</button>
        </div>

        <!-- Форма для клієнта -->
        <form id="client-form" class="form-content active">
            <input type="text" placeholder="Nombre y Apellido" name="client_full_name">
            <input type="email" placeholder="Email" name="client_email">
            <input type="password" placeholder="Contraseña" name="client_password">
            <input type="password" placeholder="Repita la contraseña" name="client_repeat_password">
            <label class="remember-session">
                <input type="checkbox" name="remember_session"> Recordar sesión
            </label>
            <button type="submit" class="submit-button">Inicia sesión</button>
            <div class="social-login">
                <button type="button" class="social-button apple">Apple</button>
                <button type="button" class="social-button google">Google</button>
                <button type="button" class="social-button facebook">Facebook</button>
            </div>
            <p class="login-link">¿Ya tienes una cuenta? <a href="#">Entra</a></p>
        </form>

        <!-- Форма для професіонала -->
        <form id="professional-form" class="form-content" method="POST">
            <label for="profession">A que te dedicas?</label>
            <input type="text" id="profession" placeholder="Constructor, Jardinero ..." name="profession" required>

            <label for="work_area">En que zona trabajas?</label>
            <select id="work_area" name="work_area" class="select2" required>
                <option value="" disabled selected>Madrid</option>
            </select>

            <button type="submit" class="submit-button">Continuar</button>
            <p class="login-link">¿Ya tienes una cuenta? <a href="#">Entra</a></p>
        </form>

        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Використовуємо абсолютний URL для редиректу
            wp_redirect(home_url('/yotu/reg-profecionales-1/'));
            exit;
        }
        ?>

        <script type="text/javascript">
        document.getElementById('professional-form').addEventListener('submit', function(e) {
            e.preventDefault();
            console.log("Форма професіонала була сабмічена. Перенаправлення...");
            window.location.href = '<?php echo home_url('/yotu/reg-profecionales-1/'); ?>';
        });
        </script>
    </div>
</div>
