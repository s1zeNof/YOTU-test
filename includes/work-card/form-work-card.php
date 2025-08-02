<?php
// includes/work-card/form-work-card.php

/**
 * Shortcode for Work Card Creation Form
 */
function yotu_work_card_form_shortcode() {
    // Check if user is logged in
    if (!is_user_logged_in()) {
        return 'Solo los clientes pueden crear una tarjeta de trabajo.';
    }

    // Get current user
    $current_user = wp_get_current_user();
    $user_id = $current_user->ID;

    // Check user roles
    $allowed_roles = array('administrator', 'cliente');
    if (!array_intersect($allowed_roles, $current_user->roles)) {
        return 'Solo los clientes pueden crear una tarjeta de trabajo.';
    }

    // Verify phone and email
    $phone_verified = get_user_meta($user_id, 'phone_verified', true);
    $email_verified = get_user_meta($user_id, 'email_verified', true);
    if (!$phone_verified || !$email_verified) {
        return 'Para crear un trabajo, debes completar la verificación.';
    }

    // Check permissions
    if (!current_user_can('create_work_cards')) {
        return 'No tienes permiso para crear una tarjeta de trabajo.';
    }

    // Output the form
    ob_start();
    ?>
    <form id="work-card-form" class="work-card-form" enctype="multipart/form-data">
        <!-- Container for dynamic step content -->
        <div class="step-content"></div>

        <!-- Container for photo uploads, initially hidden -->
        <div class="photo-upload-container">
            <!-- Hidden file input -->
            <div class="custom-file-upload" onclick="document.getElementById('photos').click();">
                <span class="upload-icon">+</span>
            </div>
            <input type="file" id="photos" name="photos[]" multiple accept="image/*" style="display: none;">
            <div class="photo-gallery"></div>
        </div>

        <!-- Navigation buttons -->
        <div class="form-navigation">
            <button type="button" class="btn btn-previous" style="display:none;">Volver</button>
            <button type="button" class="btn btn-next">Siguiente</button>
            <button type="submit" class="btn btn-submit btn-publish" style="display:none;">Enviar</button>
        </div>
    </form>

    <div id="thank-you-message" style="display: none;">
        <h3>Su anuncio está listo para su publicación</h3>
        <p>Hemos recibido toda la información necesaria para publicar su anuncio.</p>
    </div>

    <style>
        /* Basic form styles */
        .step-content {
            background-color: #F5F5F5;
            padding: 20px;
            border-radius: 24px;
            display: flex;
            flex-direction: column;
        }

        .upper_questions {
            display: flex;
            flex-direction: row;
        }

        .upper_questions .form-group select {
            background: #FFFFFF;
            border: 1px solid #D6D6D6 !important;
            border-radius: 16px;
            font-weight: 400;
            color: #716D6D;
            padding: 10px;
        }

        .upper_questions .form-group select:focus,
        .upper_questions .form-group select:valid {
            color: #785CED;
            padding: 19.5px;
        }

        .upper_questions .form-group select option {
            color: #716D6D;
        }

        .upper_questions .form-group #postal_code {
            padding: 19.5px;
        }

        #work-card-form .form-group .radio-group label {
            background: #FFFFFF !important;
            border: none;
            border-radius: 68px;
        }

        #work-card-form .form-group label {
            background: #FFFFFF;
            border: none;
            border-radius: 68px;
            font-weight: 400;
            font-size: 18px;
            line-height: 21.78px;
        }
        
        .upper_questions-label label[for="postal_code"] {
            background: #00000000 !important;
            padding: 0px !important;
        }
        
        .upper_questions-label label[for="service"] {
            background: #00000000 !important;
            padding: 0px !important;
        }
        
        #type-options-container label {
            background: #00000000 !important;
        }
        
        .final-card-message {
    text-align: center !important;
}

        
        
        

        #work-card-form .form-group label {
            display: flex;
            padding: 18px 32px;
        }

        #work-card-form .step-content h3 {
            text-align: center !important;
        }

        #work-card-form .step-content textarea {
            background: #FFFFFF;
            border: none;
            border-radius: 16px;
            height: 246px;
            font-weight: 400;
            font-size: 18px;
            line-height: 21.78px;
            color: #BCBCBC;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-navigation {
            margin-top: 20px;
        }

        .btn-submit {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
        }

        .btn-next, .btn-previous {
            background-color: #459AD4;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            margin-right: 10px;
            cursor: pointer;
        }

        .btn-previous {
            background-color: #777;
        }

        .photo-gallery img {
            width: 100px;
            height: 100px;
            margin-right: 10px;
        }

        .photo-upload-label {
            margin-top: 20px;
        }

        input[type="file"] {
            margin-top: 10px;
        }

        .radio-group {
            display: flex;
            flex-direction: column;
        }

        .photo-upload-container {
            display: none; /* Hidden by default */
            flex-wrap: wrap;
            justify-content: flex-end !important;
            align-items: center;
            flex-direction: row-reverse !important;
            gap: 10px;
            margin-top: 24px;
        }

        .photo-slot {
            width: 126px !important;
            height: 126px !important;
            background-size: cover;
            background-position: center;
            border-radius: 8px;
            flex-shrink: 0;
        }

        .photo-gallery {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .fa-spin {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from {
                transform: rotate(0deg);
            }
            to {
                transform: rotate(360deg);
            }
        }

        textarea[name="service_description"] {
            border: none;
            padding: 24px;
            font-size: 18px;
            border-radius: 16px;
            background-color: #FFFFFF;
            height: 246px;
        }

        /* Custom file upload styles */
        .custom-file-upload {
            width: 132px !important;
            height: 132px !important;
            background-color: #fff;
            border: 2px dashed #ddd;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .custom-file-upload:hover {
            background-color: #e0e0e0;
        }

        .custom-file-upload .upload-icon {
            font-size: 24px;
            color: #777;
        }

        /* Responsive styles for mobile devices */
        @media (max-width: 768px) {
            .step-content {
                padding: 10px;
            }

            .btn-submit, .btn-next, .btn-previous {
                width: 100%;
                margin-bottom: 10px;
            }

            .photo-upload-container {
                flex-direction: column;
            }
        }

        .form-navigation {
            display: flex;
            justify-content: center;
            flex-direction: row;
        }

        .form-navigation .btn-next {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            border-radius: 68px !important;
            width: 223px;
            background: #459AD4;
        }
        
        .form-navigation .btn-publish {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            border-radius: 68px !important;
            width: 223px;
            background: #459AD4 !important;
        }
        

        

        .form-navigation .btn-next:hover {
            border: none;
            background: #459AD4;
        }

        .form-navigation .btn-previous {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            color: #459AD4 !important;
            border: 2px solid #459AD4;
            border-radius: 68px !important;
            background: transparent;
            width: 223px;
        }

        .form-navigation .btn-previous:hover {
            border: 2px solid #459AD4;
            background: #459AD4;
            color: #fff !important;
        }

        .form-navigation .btn-submit .btn-publish {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            border-radius: 68px !important;
            width: 223px;
            background: #459AD4 !important;
        }
    </style>
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_work_card_form', 'yotu_work_card_form_shortcode');

/**
 * Enqueue scripts and localize data
 */
function yotu_enqueue_form_scripts() {
    // Only enqueue on the page where the form is displayed
    if (is_page('crear-una-solicitud') || has_shortcode(get_post()->post_content, 'yotu_work_card_form')) {
        // Enqueue form-work-card.js
        wp_enqueue_script('form-work-card-js', plugin_dir_url(__FILE__) . '../../assets/js/form-work-card.js', array('jquery'), '1.0', true);

        // Pass selected_category to JavaScript
        $selected_category = isset($_GET['selected_category']) ? sanitize_text_field($_GET['selected_category']) : '';

        // Prepare services data dynamically from categories
        $categories = get_categories(array(
            'hide_empty' => false, // Include all categories, even those without posts
            'taxonomy' => 'category', // Use 'category' taxonomy, change if using custom taxonomy
        ));

        $services = array();

        foreach ($categories as $category) {
            $services[] = array(
                'key' => $category->slug,
                'name' => $category->name,
            );
        }

        // Localize script with data
        wp_localize_script('form-work-card-js', 'yotuData', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('yotu_create_work_card_nonce'),
            'pluginUrl' => plugin_dir_url(__FILE__) . '../../',
            'services' => $services,
            'selected_category' => $selected_category,
        ));
    }
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_form_scripts');

/**
 * AJAX Handler for checking zip code
 */
add_action('wp_ajax_yotu_check_zip_code', 'yotu_check_zip_code');
function yotu_check_zip_code() {
    check_ajax_referer('yotu_create_work_card_nonce', 'yotu_create_work_card_nonce');

    $postal_code = isset($_POST['postal_code']) ? sanitize_text_field($_POST['postal_code']) : '';

    if (empty($postal_code)) {
        wp_send_json_error(array(
            'message' => 'Por favor, introduce el código postal.',
            'type' => 'invalid_zip'
        ));
    }

    $cities_json_path = plugin_dir_path(dirname(__FILE__, 2)) . 'includes/auth/cities.json';
    if (file_exists($cities_json_path)) {
        $cities_data = json_decode(file_get_contents($cities_json_path), true);
    } else {
        wp_send_json_error(array('message' => 'Error al cargar los datos de las ciudades.'));
    }

    $is_valid_zip = false;
    foreach ($cities_data as $city_data) {
        if (is_array($city_data['zip'])) {
            if (in_array((string)$postal_code, array_map('strval', $city_data['zip']))) {
                $is_valid_zip = true;
                break;
            }
        } else {
            // Для зворотної сумісності, якщо 'zip' ще не масив
            if ((string)$city_data['zip'] === (string)$postal_code) {
                $is_valid_zip = true;
                break;
            }
        }
    }

    if (!$is_valid_zip) {
        wp_send_json_error(array(
            'message' => 'Código postal inválido. Por favor, introduce un código postal válido.',
            'type' => 'invalid_zip'
        ));
    } else {
        wp_send_json_success();
    }
}

/**
 * AJAX Handler for Creating Work Card
 */
function yotu_create_work_card_ajax_handler() {
    // Verify Nonce
    check_ajax_referer('yotu_create_work_card_nonce', 'yotu_create_work_card_nonce');

    // Check if user is logged in
    if (!is_user_logged_in()) {
        wp_send_json_error('No tienes permiso para crear una tarjeta de trabajo.');
    }

    // Get current user
    $current_user = wp_get_current_user();

    // Check user roles
    $allowed_roles = array('administrator', 'cliente');
    if (!array_intersect($allowed_roles, $current_user->roles)) {
        wp_send_json_error('Solo los clientes pueden crear una tarjeta de trabajo.');
    }

    // Get form data from $_POST
    $form_data = $_POST;

    if (empty($form_data)) {
        wp_send_json_error('No se recibieron datos del formulario.');
    }

    // Validate required fields
    $service = isset($form_data['service']) ? sanitize_text_field($form_data['service']) : '';
    $postal_code = isset($form_data['postal_code']) ? sanitize_text_field($form_data['postal_code']) : '';

    if (empty($service) || empty($postal_code)) {
        wp_send_json_error('Por favor, completa todos los campos obligatorios.');
    }

    // Load city data from cities.json
    $plugin_dir = plugin_dir_path(dirname(__FILE__, 2));
    $cities_json_path = $plugin_dir . 'includes/auth/cities.json';

    if (file_exists($cities_json_path)) {
        $cities_json = file_get_contents($cities_json_path);
        $cities_data = json_decode($cities_json, true);
    } else {
        wp_send_json_error('Error al cargar los datos de las ciudades.');
    }

    // Find city by ZIP code
    $city = '';
    $latitude = '';
    $longitude = '';
    if (!empty($cities_data) && is_array($cities_data)) {
        foreach ($cities_data as $city_data) {
            if (is_array($city_data['zip'])) {
                if (in_array((string)$postal_code, array_map('strval', $city_data['zip']))) {
                    $city = $city_data['text'];
                    $latitude = $city_data['lat'];
                    $longitude = $city_data['lng'];
                    break;
                }
            } else {
                if ((string)$city_data['zip'] === (string)$postal_code) {
                    $city = $city_data['text'];
                    $latitude = $city_data['lat'];
                    $longitude = $city_data['lng'];
                    break;
                }
            }
        }
    }

    // Check if city is found
    if (empty($city)) {
        wp_send_json_error(array(
            'type' => 'invalid_zip',
            'message' => 'Código postal inválido. Por favor, introduce un código postal válido.'
        ));
    }

    // Create or get category based on selected service
    $category = get_term_by('slug', $service, 'category');
    if (!$category) {
        $category_id = wp_create_category($service);
        if (is_wp_error($category_id)) {
            wp_send_json_error('Error: No se pudo crear la categoría.');
        }
        $category = get_term($category_id, 'category');
        if (!is_wp_error($category) && $category) {
            $category_name = $category->name;
        } else {
            $category_name = $service;
        }
    } else {
        $category_id = $category->term_id;
        $category_name = $category->name;
    }

    // Get 'work_type' from form data
    $work_type = isset($form_data['work_type']) ? sanitize_text_field($form_data['work_type']) : '';

    // Set post title
    $post_title = !empty($work_type) ? $work_type : $category_name;

    // Create new 'work_card' post
    $post_id = wp_insert_post(array(
        'post_title'    => $post_title,
        'post_type'     => 'work_card',
        'post_status'   => 'publish',
        'post_category' => array($category_id),
        'post_author'   => get_current_user_id(),
    ));

    if (is_wp_error($post_id)) {
        wp_send_json_error('Error al crear la tarjeta de trabajo.');
    }

    // Remove action and nonce before saving
    unset($form_data['action'], $form_data['yotu_create_work_card_nonce']);

    // Save all form data as post meta
    update_post_meta($post_id, 'work_card_data', $form_data);

    // Save ZIP code and city
    update_post_meta($post_id, 'postal_code', $postal_code);
    update_post_meta($post_id, 'city', $city);
    update_post_meta($post_id, 'latitude', $latitude);
    update_post_meta($post_id, 'longitude', $longitude);

    // Handle uploaded photos
    if (!empty($_FILES['photos'])) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        $files = $_FILES['photos'];
        $uploaded_photos = array();

        foreach ($files['name'] as $key => $value) {
            if ($files['name'][$key]) {
                $file = array(
                    'name'     => $files['name'][$key],
                    'type'     => $files['type'][$key],
                    'tmp_name' => $files['tmp_name'][$key],
                    'error'    => $files['error'][$key],
                    'size'     => $files['size'][$key]
                );

                $_FILES['upload_attachment'] = $file;

                $attachment_id = media_handle_upload('upload_attachment', $post_id);
                if (is_wp_error($attachment_id)) {
                    wp_send_json_error('Error al subir la foto.');
                }

                // Save attachment ID
                $uploaded_photos[] = $attachment_id;
            }
        }

        // Save uploaded photos as post meta
        update_post_meta($post_id, 'uploaded_photos', $uploaded_photos);
    }

    // Generate a unique token
    $token = wp_generate_password(20, false);

    // Store the token securely (e.g., as a transient)
    set_transient('thank_you_token_' . $token, true, 60); // Valid for 1 minute

    // Return permalink of new post and token
    $permalink = get_permalink($post_id);
    wp_send_json_success(array(
        'permalink' => $permalink,
        'token'     => $token,
    ));
}
add_action('wp_ajax_yotu_create_work_card', 'yotu_create_work_card_ajax_handler');


