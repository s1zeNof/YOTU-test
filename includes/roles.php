<?php
// File: roles.php

// Додавання кастомних ролей для клієнтів та професіоналів
function yotu_add_custom_roles() {
    // Додаємо роль 'cliente', якщо вона ще не існує
    if ( ! get_role( 'cliente' ) ) {
        add_role( 'cliente', 'Cliente', array(
            'read'              => true,
            'create_work_cards' => true,
        ) );
    }

    // Додаємо роль 'profesional', якщо вона ще не існує
    if ( ! get_role( 'profesional' ) ) {
        add_role( 'profesional', 'Profesional', array(
            'read'              => true,
            'edit_posts'        => true,
            'upload_files'      => true,
            'create_work_cards' => true,
        ) );
    }

    // Додаємо можливість створення карточок для існуючих ролей
    $roles = array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' );
    foreach ( $roles as $role ) {
        $role_obj = get_role( $role );
        if ( $role_obj && ! $role_obj->has_cap( 'create_work_cards' ) ) {
            $role_obj->add_cap( 'create_work_cards' );
        }
    }
}
add_action( 'init', 'yotu_add_custom_roles' );

// Видалення кастомних ролей при деактивації плагіна
function yotu_remove_custom_roles() {
    remove_role( 'cliente' );
    remove_role( 'profesional' );

    // Опціонально: Видалення можливостей створення work cards з інших ролей
    $roles = array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' );
    foreach ( $roles as $role ) {
        $role_obj = get_role( $role );
        if ( $role_obj && $role_obj->has_cap( 'create_work_cards' ) ) {
            $role_obj->remove_cap( 'create_work_cards' );
        }
    }
}
register_deactivation_hook( __FILE__, 'yotu_remove_custom_roles' );

// Додавання можливостей адміністраторів
function yotu_add_admin_capabilities() {
    $role = get_role( 'administrator' );
    if ( $role && ! $role->has_cap( 'create_work_cards' ) ) {
        $role->add_cap( 'create_work_cards' );
    }
}
add_action( 'admin_init', 'yotu_add_admin_capabilities' );

// Перевірка ролей користувача через можливості
function yotu_redirect_non_admin_users() {
    // Якщо це AJAX-запит, не перенаправляти
    if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
        return;
    }

    // Перевірка можливостей користувача
    if ( ! current_user_can( 'administrator' ) && current_user_can( 'create_work_cards' ) ) {
        wp_redirect( home_url() );
        exit;
    }
}
add_action( 'admin_init', 'yotu_redirect_non_admin_users' );

/* Hide WP panel */

// Приховати адмін-бар для ролей 'profesional' і 'cliente'
function yotu_hide_admin_bar_for_roles() {
    if ( current_user_can( 'profesional' ) || current_user_can( 'cliente' ) ) {
        show_admin_bar( false );
    }
}
add_action( 'after_setup_theme', 'yotu_hide_admin_bar_for_roles' );


