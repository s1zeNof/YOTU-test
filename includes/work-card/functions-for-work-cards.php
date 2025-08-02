<?php
/* functions-for-work-cards.php */

// Ensure the mask functions are loaded from single-work_card.php
include_once plugin_dir_path(__FILE__) . 'single-work_card.php';



function yotu_register_work_card_post_type() {
    $labels = array(
        'name'               => 'Work Cards',
        'singular_name'      => 'Work Card',
        'menu_name'          => 'Work Cards',
        'add_new'            => 'Add New',
        'add_new_item'       => 'Add New Work Card',
        'edit_item'          => 'Edit Work Card',
        'new_item'           => 'New Work Card',
        'view_item'          => 'View Work Card',
        'search_items'       => 'Search Work Cards',
        'not_found'          => 'No work cards found',
        'not_found_in_trash' => 'No work cards found in Trash',
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => array( 'slug' => 'work-card' ),
        'capability_type'    => 'post',
        'has_archive'        => true,
        'hierarchical'       => false,
        'menu_position'      => null,
        'supports'           => array( 'title', 'editor', 'author', 'thumbnail', 'custom-fields' ),
        'show_in_rest'       => true,
        'taxonomies'         => array( 'category' )
    );

    register_post_type( 'work_card', $args );
}
add_action( 'init', 'yotu_register_work_card_post_type' );

if ( ! function_exists( 'yotu_add_create_work_cards_capability' ) ) {
    function yotu_add_create_work_cards_capability() {
        $roles = array('administrator', 'editor');
        foreach ($roles as $role_name) {
            $role = get_role($role_name);
            if ($role && ! $role->has_cap('create_work_cards')) {
                $role->add_cap('create_work_cards');
            }
        }
    }
}
add_action('init', 'yotu_add_create_work_cards_capability');

function yotu_create_work_card() {
    if ( ! is_user_logged_in() || ! current_user_can('create_work_cards') ) {
        wp_send_json_error('You do not have permission to create a work card.', 403);
        return;
    }

    if ( ! isset($_POST['yotu_create_work_card_nonce']) || ! wp_verify_nonce($_POST['yotu_create_work_card_nonce'], 'yotu_create_work_card') ) {
        wp_send_json_error('Nonce verification failed.', 400);
        return;
    }

    $service = isset($_POST['service']) ? sanitize_text_field($_POST['service']) : '';
    $postal_code = isset($_POST['postal_code']) ? sanitize_text_field($_POST['postal_code']) : '';
    $work_type = isset($_POST['work_type']) ? sanitize_text_field($_POST['work_type']) : '';
    $description = isset($_POST['description_and_photos']) ? sanitize_textarea_field($_POST['description_and_photos']) : '';
    $contact_methods = isset($_POST['contact_methods']) ? array_map('sanitize_text_field', $_POST['contact_methods']) : array();

    $errors = array();
    if ( empty($service) ) {
        $errors[] = 'Service field is required.';
    }
    if ( empty($postal_code) ) {
        $errors[] = 'Postal code field is required.';
    }
    if ( empty($work_type) ) {
        $errors[] = 'Work type field is required.';
    }
    if ( empty($description) ) {
        $errors[] = 'Description field is required.';
    }

    if ( ! empty($errors) ) {
        wp_send_json_error($errors, 400);
        return;
    }

    $category = get_term_by('name', $service, 'category');
    if ( ! $category ) {
        $category_id = wp_create_category($service);
        if ( is_wp_error($category_id) ) {
            wp_send_json_error('Failed to create category.', 500);
            return;
        }
    } else {
        $category_id = $category->term_id;
    }

    $post_data = array(
        'post_title'    => 'Work Card for ' . $service,
        'post_type'     => 'work_card',
        'post_status'   => 'publish',
        'post_author'   => get_current_user_id(),
        'post_content'  => $description,
    );

    $post_id = wp_insert_post($post_data);
    if ( $post_id && ! is_wp_error($post_id) ) {
        wp_set_post_terms( $post_id, array( $category_id ), 'category', false );
        update_post_meta($post_id, 'postal_code', $postal_code);
        update_post_meta($post_id, 'work_type', $work_type);
        update_post_meta($post_id, 'description_and_photos', $description);
        update_post_meta($post_id, 'contact_methods', maybe_serialize($contact_methods));

        if ( ! empty($_FILES['photos']['name'][0]) ) {
            yotu_handle_file_upload($post_id, $_FILES);
        } else {
            wp_send_json_error('No photos were uploaded.', 400);
            return;
        }

        wp_send_json_success(array('permalink' => get_permalink($post_id)));
    } else {
        wp_send_json_error('Failed to create work card.', 500);
    }
}
add_action('wp_ajax_yotu_create_work_card', 'yotu_create_work_card');
add_action('wp_ajax_nopriv_yotu_create_work_card', 'yotu_create_work_card');

function yotu_handle_file_upload($post_id, $files) {
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/media.php');
    require_once(ABSPATH . 'wp-admin/includes/image.php');

    $existing_photos = get_post_meta($post_id, 'uploaded_photos', true);
    if ( $existing_photos ) {
        $existing_photos = maybe_unserialize($existing_photos);
        if ( ! is_array($existing_photos) ) {
            $existing_photos = array();
        }
    } else {
        $existing_photos = array();
    }

    $uploaded_ids = array();
    if ( ! empty($files['photos']['name']) && is_array($files['photos']['name']) ) {
        foreach ( $files['photos']['name'] as $key => $value ) {
            if ( $files['photos']['name'][$key] ) {
                $file = array(
                    'name'     => $files['photos']['name'][$key],
                    'type'     => $files['photos']['type'][$key],
                    'tmp_name' => $files['photos']['tmp_name'][$key],
                    'error'    => $files['photos']['error'][$key],
                    'size'     => $files['photos']['size'][$key],
                );

                $_FILES['upload_attachment'] = $file;
                $attachment_id = media_handle_upload('upload_attachment', $post_id);
                if ( is_wp_error($attachment_id) ) {
                    wp_send_json_error('Error uploading photo: ' . $attachment_id->get_error_message(), 500);
                    return;
                }

                if ( ! in_array($attachment_id, $existing_photos) && ! in_array($attachment_id, $uploaded_ids) ) {
                    $uploaded_ids[] = $attachment_id;
                }
            }
        }
    }

    if ( ! empty($uploaded_ids) ) {
        $all_photos = array_merge($existing_photos, $uploaded_ids);
        $all_photos = array_unique($all_photos);
        update_post_meta($post_id, 'uploaded_photos', maybe_serialize($all_photos));
    }
}






function yotu_add_postal_code_metabox() {
    add_meta_box(
        'postal_code_metabox',
        'Código postal',
        'yotu_display_postal_code',
        'work_card',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yotu_add_postal_code_metabox');

function yotu_display_postal_code($post) {
    $postal_code = get_post_meta($post->ID, 'postal_code', true);
    echo '<p><strong>Código postal: </strong>' . esc_html($postal_code) . '</p>';
}

function yotu_add_work_type_metabox() {
    add_meta_box(
        'work_type_metabox',
        'Tipo de trabajo',
        'yotu_display_work_type',
        'work_card',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yotu_add_work_type_metabox');

function yotu_display_work_type($post) {
    $work_type = get_post_meta($post->ID, 'work_type', true);
    echo '<p><strong>Tipo de trabajo seleccionado: </strong>' . esc_html($work_type) . '</p>';
}

function yotu_add_housing_type_metabox() {
    add_meta_box(
        'housing_type_metabox',
        'Tipo de vivienda',
        'yotu_display_housing_type',
        'work_card',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yotu_add_housing_type_metabox');

function yotu_display_housing_type($post) {
    $housing_type = get_post_meta($post->ID, 'housing_type', true);
    echo '<p><strong>Tipo de vivienda: </strong>' . esc_html($housing_type) . '</p>';
}

function yotu_add_rooms_to_renovate_metabox() {
    add_meta_box(
        'rooms_to_renovate_metabox',
        '¿Qué estancias quieres reformar?',
        'yotu_display_rooms_to_renovate',
        'work_card',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yotu_add_rooms_to_renovate_metabox');

function yotu_display_rooms_to_renovate($post) {
    $rooms_to_renovate = maybe_unserialize(get_post_meta($post->ID, 'rooms_to_renovate', true));
    echo '<p><strong>¿Qué estancias quieres reformar?: </strong>';
    if ( is_array($rooms_to_renovate) && ! empty($rooms_to_renovate) ) {
        $formatted_rooms = array_map(function($item) {
            return is_array($item) ? implode(', ', $item) : $item;
        }, $rooms_to_renovate);
        echo esc_html(implode(', ', $formatted_rooms));
    } else {
        echo esc_html('No especificado');
    }
    echo '</p>';
}

function yotu_add_renovation_includes_metabox() {
    add_meta_box(
        'renovation_includes_metabox',
        '¿Qué quieres incluir en esta renovacion?',
        'yotu_display_renovation_includes',
        'work_card',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yotu_add_renovation_includes_metabox');

function yotu_display_renovation_includes($post) {
    $renovation_includes = maybe_unserialize(get_post_meta($post->ID, 'renovation_includes', true));
    echo '<p><strong>¿Qué quieres incluir en esta renovacion?: </strong>';
    if ( is_array($renovation_includes) && ! empty($renovation_includes) ) {
        $formatted_includes = array_map(function($item) {
            return is_array($item) ? implode(', ', $item) : $item;
        }, $renovation_includes);
        echo esc_html(implode(', ', $formatted_includes));
    } else {
        echo esc_html('No especificado');
    }
    echo '</p>';
}

function yotu_add_house_size_metabox() {
    add_meta_box(
        'house_size_metabox',
        '¿Sabes el tamano de la casa?',
        'yotu_display_house_size',
        'work_card',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yotu_add_house_size_metabox');

function yotu_display_house_size($post) {
    $house_size = get_post_meta($post->ID, 'house_size', true);
    echo '<p><strong>¿Sabes el tamano de la casa?: </strong>' . esc_html($house_size) . '</p>';
}

function yotu_add_design_changes_metabox() {
    add_meta_box(
        'design_changes_metabox',
        '¿Necesitas hacer cambios en el diseno de tu hogar?',
        'yotu_display_design_changes',
        'work_card',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yotu_add_design_changes_metabox');

function yotu_display_design_changes($post) {
    $design_changes = get_post_meta($post->ID, 'design_changes', true);
    echo '<p><strong>¿Necesitas hacer cambios en el diseno de tu hogar?: </strong>' . esc_html($design_changes) . '</p>';
}

function yotu_add_contact_methods_metabox() {
    add_meta_box(
        'contact_methods_metabox',
        'Métodos de contacto',
        'yotu_display_contact_methods',
        'work_card',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yotu_add_contact_methods_metabox');

function yotu_display_contact_methods($post) {
    $contact_methods = get_post_meta($post->ID, 'contact_methods', true);
    if ( ! empty($contact_methods) ) {
        if ( is_array($contact_methods) ) {
            echo '<p><strong>Métodos de contacto: </strong>' . implode(', ', $contact_methods) . '</p>';
        } else {
            echo '<p><strong>Métodos de contacto: </strong>' . esc_html($contact_methods) . '</p>';
        }
    }
}

function yotu_add_description_metabox() {
    add_meta_box(
        'description_metabox',
        'Descripción del trabajo',
        'yotu_display_description',
        'work_card',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yotu_add_description_metabox');

function yotu_display_description($post) {
    $description = get_post_meta($post->ID, 'description_and_photos', true);
    echo '<p><strong>Descripción: </strong>' . esc_html($description) . '</p>';
}

function yotu_add_photos_metabox() {
    add_meta_box(
        'uploaded_photos_metabox',
        'Uploaded Fotos',
        'yotu_display_uploaded_photos',
        'work_card',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yotu_add_photos_metabox');

function yotu_display_uploaded_photos($post) {
    $photos = get_post_meta($post->ID, 'uploaded_photos', true);
    $photos = maybe_unserialize($photos);
    if ( ! empty($photos) ) {
        echo '<div class="photo-gallery">';
        foreach ( array_unique($photos) as $photo_id ) {
            $photo_url = wp_get_attachment_url($photo_id);
            if ( $photo_url ) {
                echo '<img src="' . esc_url($photo_url) . '" alt="foto" width="100">';
            }
        }
        echo '</div>';
    } else {
        echo '<p>Фото не завантажено.</p>';
    }
}

function yotu_work_card_description_shortcode() {
    global $post;
    $description = get_post_meta($post->ID, 'description_and_photos', true);
    if ( ! empty($description) ) {
        return wp_trim_words($description, 20, '...');
    }
    return 'No hay descripción.';
}
add_shortcode('yotu_work_card_description', 'yotu_work_card_description_shortcode');



function yotu_work_card_email_shortcode() {
    global $post;
    $client_id = $post->post_author;
    $email = get_the_author_meta('user_email', $client_id);
    
    $current_user_id = get_current_user_id();
    $has_purchased = get_post_meta($post->ID, 'purchased_connection_' . $current_user_id, true);
    
    if ($email) {
        if ($has_purchased) {
            return '<p><strong>Email:</strong> 
                <img src="' . plugins_url('../assets/images/tabler_mail-filled.svg', __DIR__) . '" alt="Email Icon" style="width:24px; height:auto; margin-right:8px;"> 
                ' . esc_html($email) . '
            </p>';
        } else {
            return '<p><strong>Email:</strong> ' . yotu_mask_email($email) . '</p>';
        }
    }
    return '';
}
add_shortcode('yotu_work_card_email', 'yotu_work_card_email_shortcode');

function yotu_work_card_phone_shortcode() {
    global $post;
    $user_id = $post->post_author;
    $phone = get_user_meta($user_id, 'phone', true);

    $current_user_id = get_current_user_id();
    $has_purchased = get_post_meta($post->ID, 'purchased_connection_' . $current_user_id, true);
    
    if ($phone) {
        if ($has_purchased) {
            return '<p><strong>Phone:</strong> 
                <img src="' . plugins_url('../assets/images/ph_phone-fill.svg', __DIR__) . '" alt="Phone Icon" style="width:24px; height:auto; margin-right:8px;"> 
                ' . esc_html($phone) . '
            </p>';
        } else {
            return '<p><strong>Phone:</strong> ' . yotu_mask_phone($phone) . '</p>';
        }
    }
    return '';
}
add_shortcode('yotu_work_card_phone', 'yotu_work_card_phone_shortcode');


function yotu_work_card_whatsapp_shortcode() {
    global $post;
    $user_id = $post->post_author;
    $whatsapp = get_user_meta($user_id, 'whatsapp', true);
    if ( $whatsapp ) {
        return '<p><strong>Acepta WhatsApp:</strong> &#x1F4F1; Acepta WhatsApp</p>';
    }
    return '';
}
add_shortcode('yotu_work_card_whatsapp', 'yotu_work_card_whatsapp_shortcode');

function yotu_work_card_view_count() {
    if ( is_singular('work_card') ) {
        global $post;
        $post_id = $post->ID;
        $views = get_post_meta($post_id, 'work_card_views', true);
        $views = ! empty($views) ? (int)$views : 0;
        $views++;
        update_post_meta($post_id, 'work_card_views', $views);
        return '<p><strong>Number of Views:</strong> ' . esc_html($views) . '</p>';
    }
    return '';
}
add_shortcode('yotu_work_card_view_count', 'yotu_work_card_view_count');

function yotu_work_card_responses() {
    global $post;
    $post_id = $post->ID;
    $responses = get_post_meta($post_id, 'work_card_responses', true);
    $responses = ! empty($responses) ? (int)$responses : 0;
    return '<p><strong>Number of Responses:</strong> ' . esc_html($responses) . '</p>';
}
add_shortcode('yotu_work_card_responses', 'yotu_work_card_responses');

function yotu_save_work_card_meta($post_id) {
    if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can('edit_post', $post_id) ) {
        return;
    }
    if ( isset($_POST['postal_code']) ) {
        update_post_meta($post_id, 'postal_code', sanitize_text_field($_POST['postal_code']));
    }
    if ( isset($_POST['work_type']) ) {
        update_post_meta($post_id, 'work_type', sanitize_text_field($_POST['work_type']));
    }
    if ( isset($_POST['design_changes']) ) {
        update_post_meta($post_id, 'design_changes', sanitize_text_field($_POST['design_changes']));
    }
    if ( isset($_POST['housing_type']) ) {
        update_post_meta($post_id, 'housing_type', sanitize_text_field($_POST['housing_type']));
    }
    if ( isset($_POST['house_size']) ) {
        update_post_meta($post_id, 'house_size', sanitize_text_field($_POST['house_size']));
    }
    if ( isset($_POST['rooms_to_renovate']) && is_array($_POST['rooms_to_renovate']) ) {
        update_post_meta($post_id, 'rooms_to_renovate', maybe_serialize($_POST['rooms_to_renovate']));
    }
    if ( isset($_POST['renovation_includes']) && is_array($_POST['renovation_includes']) ) {
        update_post_meta($post_id, 'renovation_includes', maybe_serialize($_POST['renovation_includes']));
    }
    if ( isset($_POST['work_timeline']) ) {
        update_post_meta($post_id, 'work_timeline', sanitize_text_field($_POST['work_timeline']));
    }
    if ( isset($_POST['contact_methods']) && is_array($_POST['contact_methods']) ) {
        update_post_meta($post_id, 'contact_methods', maybe_serialize($_POST['contact_methods']));
    }
    if ( isset($_POST['description_and_photos']) ) {
        update_post_meta($post_id, 'description_and_photos', sanitize_textarea_field($_POST['description_and_photos']));
    }
}
add_action('save_post', 'yotu_save_work_card_meta');
?>
