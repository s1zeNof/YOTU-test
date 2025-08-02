<?php
function yotu_register_custom_post_type() {
    $labels = [
        'name' => __('Solicitudes', 'yotu'),
        'singular_name' => __('Solicitud', 'yotu'),
        'add_new' => __('Add New Solicitud', 'yotu'),
        'add_new_item' => __('Add New Solicitud', 'yotu'),
        'edit_item' => __('Edit Solicitud', 'yotu'),
        'new_item' => __('New Solicitud', 'yotu'),
        'view_item' => __('View Solicitud', 'yotu'),
        'search_items' => __('Search Solicitudes', 'yotu'),
        'not_found' => __('No solicitudes found', 'yotu'),
        'not_found_in_trash' => __('No solicitudes found in trash', 'yotu'),
        'all_items' => __('All Solicitudes', 'yotu'),
        'menu_name' => __('Solicitudes', 'yotu'),
    ];

    $args = [
        'labels' => $labels,
        'public' => true,
        'has_archive' => true,
        'supports' => ['title', 'editor', 'custom-fields', 'thumbnail'],
        'menu_icon' => 'dashicons-portfolio', // Можна вибрати іншу іконку
        'show_in_rest' => true, // Включає підтримку REST API
    ];

    register_post_type('solicitudes', $args);
}
add_action('init', 'yotu_register_custom_post_type');
