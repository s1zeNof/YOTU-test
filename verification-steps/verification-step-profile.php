<?php
// Шорткод для верифікації профілю
function yotu_verification_step_profile_shortcode() {
    ob_start();
    ?>
    <div class="verification-step">
        <h2>Verificación del perfil</h2>
        <p>Su perfil ha sido registrado correctamente.</p>
        <button type="button" class="submit-button" id="continue-button">Continuar</button>
    </div>

    <script type="text/javascript">
    jQuery(document).ready(function($) {
        $('#continue-button').on('click', function() {
            window.location.href = '/yotu/verification'; // Повернення до головної сторінки верифікацій
        });
    });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_verification_step_profile', 'yotu_verification_step_profile_shortcode');
?>
