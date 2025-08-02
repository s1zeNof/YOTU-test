<?php

// Додаємо підтримку для трьох окремих меню
function yotu_register_menus() {
    register_nav_menus(array(
        'menu-profesional' => __('Menu for Profesional'),   // Меню для професіоналів
        'menu-cliente' => __('Menu for Cliente'),           // Меню для клієнтів
        'menu-logged-out' => __('Menu for Logged Out Users') // Меню для незалогінених
    ));
}
add_action('init', 'yotu_register_menus');

// Фільтр для автоматичної зміни меню на основі ролі користувача
function yotu_switch_menu_based_on_role($args) {
    // Перевіряємо, чи користувач залогінений
    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        $role = (array) $user->roles;

        // Якщо користувач має роль 'Profesional'
        if (in_array('profesional', $role)) {
            $args['theme_location'] = 'menu-profesional'; // Використовуємо меню для професіоналів
        }

        // Якщо користувач має роль 'Cliente'
        if (in_array('cliente', $role)) {
            $args['theme_location'] = 'menu-cliente'; // Використовуємо меню для клієнтів
        }

    } else {
        // Для незалогінених користувачів
        $args['theme_location'] = 'menu-logged-out'; // Використовуємо меню для незалогінених користувачів
    }

    return $args;
}
add_filter('wp_nav_menu_args', 'yotu_switch_menu_based_on_role');

// Додаємо інструкцію в адмінку (опціонально)
function yotu_add_menu_instructions_page() {
    add_options_page(
        'YOTU Menu Instructions',  // Назва сторінки
        'YOTU Menu Info',          // Назва вкладки в меню
        'manage_options',          // Права доступу (тільки адміністратори)
        'yotu-menu-info',          // Унікальний slug сторінки
        'yotu_menu_instructions_page' // Функція для відображення сторінки
    );
}
add_action('admin_menu', 'yotu_add_menu_instructions_page');

// Виведення інструкцій для адміністратора
function yotu_menu_instructions_page() {
    ?>
    <div class="wrap">
        <h1>YOTU Menu Instructions</h1>
        <p>Ви можете створити три окремі меню через <strong>Зовнішній вигляд > Меню</strong>:</p>
        <ul>
            <li><strong>Menu for Profesional</strong> — для професіоналів.</li>
            <li><strong>Menu for Cliente</strong> — для клієнтів.</li>
            <li><strong>Menu for Logged Out Users</strong> — для незалогінених користувачів.</li>
        </ul>
        <p>Додайте необхідні пункти меню та збережіть. Меню автоматично відображатиметься для користувачів залежно від їх ролі.</p>
    </div>
    <?php
}
