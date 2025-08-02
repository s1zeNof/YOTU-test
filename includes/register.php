<?php

// Шорткод для реєстраційної форми
function yotu_registration_form_shortcode() {
    ob_start();
    include plugin_dir_path(__FILE__) . '../templates/registration/registration-form.php';
    return ob_get_clean();
}

