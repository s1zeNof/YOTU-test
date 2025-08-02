<?php
function yotu_registration_shortcode() {
    ob_start();

    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['profession']) && isset($_POST['work_area'])) {
        // Ініціалізація сесії
        if (!session_id()) {
            session_start();
        }

        // Зберігаємо дані в сесії
        $_SESSION['yotu.profession'] = sanitize_text_field($_POST['profession']);
        $_SESSION['yotu_work_area'] = sanitize_text_field($_POST['work_area']);

        // Перенаправляємо на наступний етап реєстрації
        wp_redirect(home_url('/yotu.profecionales/'));
        exit;
    }

    // Отримання шляху до плагіна
    $plugin_url = plugin_dir_url(__FILE__);
    ?>
    <div class="registration-container">
        <div class="registration-image" style="display: flex; align-items: center;">
            <img src="<?php echo $plugin_url . '../assets/images/YOTU-registro-page.png'; ?>" alt="Placeholder">
        </div>
        <div class="registration-form">
            <h2>Registro</h2>
            <div class="tab-container">
                <button class="tab-button soy-cliente active">Soy cliente</button>
                <button class="tab-button soy-prof">Soy profesional</button>
            </div>

            <!-- Форма для клієнта -->
            <form id="client-form" class="form-content active">
                <input type="text" placeholder="Nombre y Apellido" name="client_full_name">
                <input type="email" placeholder="Email" name="client_email">
                <input type="password" placeholder="Contraseña" name="client_password">
                <input type="password" placeholder="Repita la contraseña" name="client_repeat_password">
                <div class="reg-button-section">
                    <label class="remember-session">
                        <input type="checkbox" name="remember_session"> Recordar sesión
                    </label>
                    <button type="submit" class="submit-button">Inicia sesión</button>
                </div>

                <div class="social-login">
                    <button type="button" class="social-button apple">
                        <img src="<?php echo $plugin_url . '../assets/images/Apple.svg'; ?>" alt="Apple" class="social-icon"> Apple
                    </button>
                    <button type="button" class="social-button google">
                        <img src="<?php echo $plugin_url . '../assets/images/Google.svg'; ?>" alt="Google" class="social-icon"> Google
                    </button>
                    <button type="button" class="social-button facebook">
                        <img src="<?php echo $plugin_url . '../assets/images/Facebook.svg'; ?>" alt="Facebook" class="social-icon"> Facebook
                    </button>
                </div>
                <p class="login-link">¿Ya tienes una cuenta? <a href="#">Entra</a></p>
            </form>

            <!-- Форма для професіонала -->
            <form id="professional-form" class="form-content" method="POST">
                <label for="profession">A que te dedicas?</label>
                <select id="profession" name="profession" class="select2" required></select>

                <label for="work_area">En que zona trabajas?</label>
                <select id="work_area" name="work_area" class="select2" required></select>

                <button type="submit" class="submit-button">Continuar</button>
                <p class="login-link">¿Ya tienes una cuenta? <a href="#">Entra</a></p>
            </form>
        </div>
    </div>

    <script type="text/javascript">
    document.getElementById('professional-form').addEventListener('submit', function(e) {
        e.preventDefault();

        var profession = jQuery('#profession').val();
        var workArea = jQuery('#work_area').val();

        console.log('Selected Profession:', profession);
        console.log('Selected Work Area:', workArea);

        // Виконуємо сабміт форми для збереження даних у сесії та перенаправлення
        this.submit();
    });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_registration', 'yotu_registration_shortcode');


?>
