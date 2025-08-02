<?php

// Додавання мета-боксу для кастомного типу поста Solicitudes
function yotu_add_custom_meta_box() {
    add_meta_box(
        'yotu_solicitudes_meta_box', // ID мета-боксу
        __('Detalles de la Solicitud', 'yotu'), // Назва мета-боксу
        'yotu_render_solicitudes_meta_box', // Функція для рендерингу мета-боксу
        'solicitudes', // Кастомний тип поста
        'normal', // Розташування
        'default' // Пріоритет
    );
}
add_action('add_meta_boxes', 'yotu_add_custom_meta_box');

// Функція рендерингу мета-боксу
function yotu_render_solicitudes_meta_box($post) {
    // Отримуємо значення збережених полів
    $service_type = get_post_meta($post->ID, '_service_type', true);
    $property_type = get_post_meta($post->ID, '_property_type', true);
    $size = get_post_meta($post->ID, '_size', true);
    $renovation_options = get_post_meta($post->ID, '_renovation_options', true);

    // Рендеримо HTML для полів
    ?>
    <label for="service_type"><?php _e('Tipo de servicio', 'yotu'); ?></label>
    <input type="text" id="service_type" name="service_type" value="<?php echo esc_attr($service_type); ?>" class="widefat">

    <label for="property_type"><?php _e('Tipo de vivienda', 'yotu'); ?></label>
    <input type="text" id="property_type" name="property_type" value="<?php echo esc_attr($property_type); ?>" class="widefat">

    <label for="size"><?php _e('Tamaño de la vivienda', 'yotu'); ?></label>
    <input type="text" id="size" name="size" value="<?php echo esc_attr($size); ?>" class="widefat">

    <label for="renovation_options"><?php _e('Opciones de renovación', 'yotu'); ?></label>
    <input type="text" id="renovation_options" name="renovation_options" value="<?php echo esc_attr($renovation_options); ?>" class="widefat">
    <?php
}

// Зберігаємо дані мета-боксу
function yotu_save_solicitudes_meta_box_data($post_id) {
    // Перевіряємо, чи користувач має право зберігати дані
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // Зберігаємо значення полів
    if (isset($_POST['service_type'])) {
        update_post_meta($post_id, '_service_type', sanitize_text_field($_POST['service_type']));
    }

    if (isset($_POST['property_type'])) {
        update_post_meta($post_id, '_property_type', sanitize_text_field($_POST['property_type']));
    }

    if (isset($_POST['size'])) {
        update_post_meta($post_id, '_size', sanitize_text_field($_POST['size']));
    }

    if (isset($_POST['renovation_options'])) {
        update_post_meta($post_id, '_renovation_options', sanitize_text_field($_POST['renovation_options']));
    }
}
add_action('save_post', 'yotu_save_solicitudes_meta_box_data');
