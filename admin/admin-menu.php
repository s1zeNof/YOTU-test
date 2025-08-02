<?php
// Додавання пункту меню в адмін-панель
function yotu_add_admin_menu() {
    add_menu_page(
        __('Verificación de usuarios', 'yotu'),
        __('Verificación de usuarios', 'yotu'),
        'manage_options',
        'yotu-user-verifications',
        'yotu_user_verifications_page',
        'dashicons-clipboard',
        6
    );

    add_submenu_page(
        'yotu-user-verifications',
        __('Work Cards', 'yotu'),
        __('Work Cards', 'yotu'),
        'manage_options',
        'yotu-work-cards',
        'yotu_work_cards_page'
    );
}
add_action('admin_menu', 'yotu_add_admin_menu');

// Додайте цю функцію для відображення сторінки Work Cards
function yotu_work_cards_page() {
    require_once plugin_dir_path(__FILE__) . 'work-cards-list.php';
    $work_cards_table = new Yotu_Work_Cards_List_Table();
    $work_cards_table->prepare_items();
    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline"><?php echo esc_html__('Work Cards', 'yotu'); ?></h1>
        <hr class="wp-header-end">
        <?php $work_cards_table->display(); ?>
    </div>
    <?php
}