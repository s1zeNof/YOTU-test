<?php
/**
 * Plugin Name: YOTU Professional Marketplace
 * Description: Плагін для реєстрації професіоналів, клієнтів, та інтеграції з GeoDirectory.
 * Version: 1.0
 * Author: Roman Siromskyi and LWM Agency
 */

if (!defined('ABSPATH')) {
    exit; // Захищаємо файл від прямого доступу
}

if (!class_exists('WP_List_Table')) {
    require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

/**
 * Функція для отримання списку сервісів з категорій
 *
 * @return array Масив сервісів з ключами (slug) та назвами
 */
function yotu_get_services() {
    // Слаги категорій, які потрібно виключити
    $excluded_slugs = array('blog');

    // Отримуємо ID категорій, які потрібно виключити
    $excluded_ids = array();
    foreach ($excluded_slugs as $slug) {
        $term = get_term_by('slug', $slug, 'category');
        if ($term && !is_wp_error($term)) {
            $excluded_ids[] = $term->term_id;
        }
    }

    $terms = get_terms(array(
        'taxonomy'   => 'category',
        'hide_empty' => false,
        'exclude'    => $excluded_ids, // Виключаємо категорії за їх ID
    ));

    $services = array();
    if (!is_wp_error($terms) && !empty($terms)) {
        foreach ($terms as $term) {
            $services[] = array(
                'key'  => $term->slug, // Слаг категорії, наприклад, 'reformas-viviendas'
                'name' => $term->name, // Назва категорії, наприклад, 'Reformas viviendas'
            );
        }
    }
    return $services;
}

/**
 * Функція для підключення скриптів та стилів
 */
function yotu_enqueue_scripts() {
    // Підключаємо основні стилі
    wp_enqueue_style('yotu-registration-css', plugin_dir_url(__FILE__) . 'assets/css/registration.css');
    wp_enqueue_style('yotu-select2-css', plugin_dir_url(__FILE__) . 'assets/css/select2.css');
    wp_enqueue_style('yotu-verification-css', plugin_dir_url(__FILE__) . 'assets/css/verification.css');
    wp_enqueue_style('work-cards-creation-css', plugin_dir_url(__FILE__) . 'assets/css/work-cards-creation.css');
    wp_enqueue_style('yotu-client-card-form', plugin_dir_url(__FILE__) . 'assets/css/client-card-form.css');
    wp_enqueue_style('yotu-tasks-css', plugin_dir_url(__FILE__) . 'assets/css/tasks.css');

    // Payment CSS enqueue
    wp_enqueue_style('payment-css', plugin_dir_url(__FILE__) . 'assets/css/payment/payment.css');

    // Профіль клієнта
    wp_enqueue_style('client-profile-css', plugin_dir_url(__FILE__) . 'assets/css/client-profile.css');

    wp_enqueue_style('registration-new-css', plugin_dir_url(__FILE__) . 'assets/css/registration-new.css');

    wp_enqueue_style('accede-css', plugin_dir_url(__FILE__) . 'assets/css/accede.css');

    wp_enqueue_style('busqueda-de-profecionales-css', plugin_dir_url(__FILE__) . 'assets/css/busqueda-de-profecionales.css');

    wp_enqueue_style('global-css', plugin_dir_url(__FILE__) . 'assets/css/global.css');
    
    wp_enqueue_style('professional-profile-css', plugin_dir_url(__FILE__) . 'assets/css/professional-profile.css');


    // Leaflet CSS
    wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.7.1/dist/leaflet.css');

    // Підключаємо основні скрипти
    wp_enqueue_script('jquery');

    wp_enqueue_style('select2-css-external', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css');
    wp_enqueue_script('select2-js-external', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', array('jquery'), null, true);
    wp_enqueue_script('yotu-registration2-js', plugin_dir_url(__FILE__) . 'assets/js/registration.js', array('jquery'), null, true);
    wp_enqueue_script('yotu-tasks-js', plugin_dir_url(__FILE__) . 'assets/js/tasks.js', array('jquery'), null, true);
    wp_enqueue_script('subscription-js', plugin_dir_url(__FILE__) . 'assets/js/subscription.js', array('jquery'), null, true);
    wp_enqueue_script('recarga-js', plugin_dir_url(__FILE__) . 'assets/js/recarga.js', array('jquery'), null, true);
    wp_enqueue_script('plan-js', plugin_dir_url(__FILE__) . 'assets/js/plan.js', array('jquery'), null, true);

    // Leaflet JS
    wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.7.1/dist/leaflet.js', array(), null, true);

    // Підключаємо form-work-card.js з правильного шляху
    wp_enqueue_script('yotu-form-work-card', plugin_dir_url(__FILE__) . 'assets/js/form-work-card.js', array('jquery'), '1.0', true);

    // Підключаємо chat.js та стиль
    wp_enqueue_style('yotu-chat-css', plugin_dir_url(__FILE__) . 'assets/css/chat.css');
    wp_enqueue_script('yotu-chat-js', plugin_dir_url(__FILE__) . 'assets/js/chat.js', array('jquery'), null, true);
    
    wp_enqueue_script('yotu-reviews-admin-js', plugin_dir_url(__FILE__) . 'assets/js/yotu-reviews-admin.js', array('jquery'), null, true);
    


    // Локалізуємо скрипт form-work-card.js
    $services = yotu_get_services();

    wp_localize_script('yotu-form-work-card', 'yotuData', array(
        'ajaxurl'        => admin_url('admin-ajax.php'),
        'services'       => $services,
        'pluginUrl'      => plugin_dir_url(__FILE__),
        'professionsUrl' => plugin_dir_url(__FILE__) . 'assets/data/professions.json',
        'citiesUrl'      => plugin_dir_url(__FILE__) . 'assets/data/cities.json',
        'nonce'          => wp_create_nonce('yotu_create_work_card_nonce'),
    ));
    
    
    wp_enqueue_style('yotu-v-css', plugin_dir_url(__FILE__) . 'assets/css/v.css');
    
    wp_localize_script('yotu-v-js',  'yotuData', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
    ));
    
    
    $script_data = array(
        'ajax_url'  => admin_url('admin-ajax.php'),
        'nonce'     => wp_create_nonce('yotu_v_nonce'),
    );

    wp_enqueue_script('yotu-v-js', plugin_dir_url(__FILE__) . 'assets/js/v.js', array('jquery'), null, true);
    wp_localize_script('yotu-v-js', 'yotu_v', $script_data);
    
    
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_scripts');

/**
 * Функція для створення стандартних категорій при активації плагіна
 */
function yotu_create_default_categories() {
    $default_categories = array(
        'reformas-viviendas',
        'reformas-cocinas',
        // Додайте інші слаги категорій тут
    );

    foreach ($default_categories as $slug) {
        if (!term_exists($slug, 'category')) {
            wp_insert_term(ucwords(str_replace('-', ' ', $slug)), 'category', array(
                'slug' => $slug
            ));
        }
    }
}
register_activation_hook(__FILE__, 'yotu_create_default_categories');

/**
 * Інші функції та підключення файлів залишаються без змін
 */

// Підключення файлів
require_once plugin_dir_path(__FILE__) . 'includes/functions.php';
require_once plugin_dir_path(__FILE__) . 'includes/register.php';
// require_once plugin_dir_path(__FILE__) . '/yotu-debug.php';
require_once plugin_dir_path(__FILE__) . 'includes/shortcodes.php';
require_once plugin_dir_path(__FILE__) . 'includes/shortcodes-step2.php';
require_once plugin_dir_path(__FILE__) . 'includes/shortcodes-final.php';
require_once plugin_dir_path(__FILE__) . 'includes/shortcodes-verifications.php';
require_once plugin_dir_path(__FILE__) . 'includes/profile-fields.php';

require_once plugin_dir_path(__FILE__) . 'includes/functions-vlad.php';

// Підключення кастомного пост-типу
require_once plugin_dir_path(__FILE__) . 'includes/custom-post-types.php';

// Підключення AJAX-обробників
require_once plugin_dir_path(__FILE__) . 'includes/ajax-handlers.php';

// Підключення верифікаційних сторінок
require_once plugin_dir_path(__FILE__) . 'verification-steps/verification-step-activity.php';
require_once plugin_dir_path(__FILE__) . 'verification-steps/verification-step-identity.php';
require_once plugin_dir_path(__FILE__) . 'verification-steps/verification-step-phone.php';
require_once plugin_dir_path(__FILE__) . 'verification-steps/verification-step-profile.php';
require_once plugin_dir_path(__FILE__) . 'verification-steps/verification-step-work-area.php';
require_once plugin_dir_path(__FILE__) . 'verification-steps/shortcodes-complete-profile.php';



// Підключення профілю клієнта
require_once plugin_dir_path(__FILE__) . 'includes/client-profile/client-profile.php';

require_once plugin_dir_path(__FILE__) . 'includes/meta-boxes.php';

require_once plugin_dir_path(__FILE__) . 'includes/subsriptions/subscription-payments.php';
require_once plugin_dir_path(__FILE__) . 'includes/subsriptions/recarga-page.php';
require_once plugin_dir_path(__FILE__) . 'includes/subsriptions/plan-page.php';
// require_once plugin_dir_path(__FILE__) . 'includes/subsriptions/subscription-details.php';

// Підключення профілю професіоналів

/*ПОЧАТОК*/

require_once plugin_dir_path(__FILE__) . 'includes/professional-profile/professional-profile.php';

// Вивід профілів професіоналів
require_once plugin_dir_path(__FILE__) . 'includes/professional-profile/busqueda-de-profesionales.php';
require_once plugin_dir_path(__FILE__) . 'includes/professional-profile/yotu-professional-profile-view.php';

/*ЗАВЕРШЕННЯ ФАЙЛІВ*/

// Підключення необхідних файлів для створення карточки
require_once plugin_dir_path(__FILE__) . 'includes/work-card/form-work-card.php';

// Header та кнопки
require_once plugin_dir_path(__FILE__) . 'includes/header/yotu-header-buttons.php';

// Логін Accede та реєстрація
require_once plugin_dir_path(__FILE__) . 'includes/auth/accede.php';
require_once plugin_dir_path(__FILE__) . 'includes/auth/yotu-registration-shortcode.php';

// Підключення адмін-файлів
require_once plugin_dir_path(__FILE__) . 'admin/admin-menu.php';
require_once plugin_dir_path(__FILE__) . 'admin/admin-page.php';
require_once plugin_dir_path(__FILE__) . 'admin/work-cards-list.php';

// Меню та ролі
require_once plugin_dir_path(__FILE__) . 'includes/roles.php';

// Підключення шорткоду для завдань
require_once plugin_dir_path(__FILE__) . 'includes/shortcodes-tasks.php';

require_once plugin_dir_path(__FILE__) . 'includes/header/functions-dynamic-menu.php';

/*Chat*/

require_once plugin_dir_path(__FILE__) . 'templates/chat/chat.php';
require_once plugin_dir_path(__FILE__) . 'templates/chat/form-chat.php';

require_once plugin_dir_path(__FILE__) . 'includes/work-card/functions-for-work-cards.php';
require_once plugin_dir_path(__FILE__) . 'includes/work-card/single-work_card.php';

require_once plugin_dir_path(__FILE__) . 'includes/professional-profile/professional-profile-metaboxes.php';

require_once plugin_dir_path(__FILE__) . 'includes/yotu-category-search.php';

require_once plugin_dir_path(__FILE__) . 'includes/ordenes/ordenes.php';
require_once plugin_dir_path(__FILE__) . 'includes/ordenes/ordenes-single.php';

require_once plugin_dir_path(__FILE__) . 'includes/mis-solicitudes.php';

require_once plugin_dir_path(__FILE__) . 'includes/area-profesionales.php';


require_once plugin_dir_path(__FILE__) . 'includes//professional-profile/yotu-professional-profile-view.php';

require_once plugin_dir_path(__FILE__) . 'includes/random-reviews.php';

// password
require_once plugin_dir_path(__FILE__) . 'includes/password-reset/password-reset.php';
require_once plugin_dir_path(__FILE__) . 'includes/password-reset/password-reset-shortcode.php';

/*API*/

require_once plugin_dir_path(__FILE__) . 'includes/API/geonames-api.php';












function yotu_enqueue_chat_scripts() {
    wp_enqueue_style('yotu-chat-css', plugin_dir_url(__FILE__) . 'assets/css/chat.css');
    wp_enqueue_script('yotu-chat-js', plugin_dir_url(__FILE__) . 'assets/js/chat.js', array('jquery'), null, true);
    wp_localize_script('yotu-chat-js', 'yotuChat', array(
        'ajax_url' => admin_url('admin-ajax.php')
    ));
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_chat_scripts');


require_once __DIR__ . '/vendor/autoload.php';







// Обробка реєстраційної форми клієнтів
function yotu_handle_client_registration() {
    // Додаємо логування для діагностики
    error_log('Форма реєстрації клієнтів отримана.');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        error_log('Отримано POST-запит.');

        if (!isset($_POST['action']) || $_POST['action'] !== 'yotu_client_registration') {
            error_log('Неправильна дія у формі. Action: ' . $_POST['action']);
            wp_die('Помилка: неправильна дія форми.');
        }

        // Виводимо в лог дані POST для діагностики
        error_log('POST-дані: ' . print_r($_POST, true));

        // Валідація даних
        $full_name = sanitize_text_field($_POST['client_full_name']);
        $email = sanitize_email($_POST['client_email']);
        $password = $_POST['client_password'];
        $repeat_password = $_POST['client_repeat_password'];

        // Перевірка паролів
        if ($password !== $repeat_password) {
            error_log('Паролі не співпадають.');
            wp_die('Паролі не співпадають.');
        }

        // Перевірка наявності користувача з таким email
        if (email_exists($email)) {
            error_log('Цей email вже зареєстрований: ' . $email);
            wp_die('Цей email вже зареєстрований.');
        }

        // Створення нового користувача
        $user_id = wp_create_user($email, $password, $email);
        if (is_wp_error($user_id)) {
            error_log('Помилка при створенні користувача: ' . $user_id->get_error_message());
            wp_die('Помилка при створенні користувача: ' . $user_id->get_error_message());
        }

        error_log('Користувач створений з ID: ' . $user_id);

        // Оновлення даних користувача (додавання імені)
        wp_update_user([
            'ID' => $user_id,
            'display_name' => $full_name,
        ]);

        // Логін користувача після реєстрації
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);

        error_log('Користувач залогінений, перенаправлення...');
        
        // Перенаправлення користувача на домашню сторінку після реєстрації
        wp_redirect(home_url());
        exit;
    } else {
        error_log('Отримано не POST-запит.');
    }
}
add_action('admin_post_nopriv_yotu_client_registration', 'yotu_handle_client_registration');





// Функція для генерації nonce та логування
function yotu_localize_script3() {
    $generated_nonce = wp_create_nonce('yotu_create_work_card_nonce'); // Створюємо nonce
    yotu_custom_log3('Generated nonce: ' . $generated_nonce);  // Лог: згенерований nonce
    
    wp_localize_script('form-work-card', 'yotuData', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce'   => $generated_nonce
    ));
}
add_action('wp_enqueue_scripts', 'yotu_localize_script3');

// Функція для автоматичного призначення категорії при збереженні посту

// Автоматичне призначення категорії при збереженні посту
function yotu_auto_assign_category($post_id, $post, $update) {
    if ($post->post_type != 'work_card') {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $service_name = get_post_meta($post_id, 'service_name', true);
    if (empty($service_name)) {
        return;
    }

    $service_slug = sanitize_title($service_name);

    $category = get_term_by('slug', $service_slug, 'category');
    if (!$category) {
        $category_id = wp_create_category($service_name);
        if (is_wp_error($category_id)) {
            error_log('Не вдалося створити категорію: ' . $service_name);
            return;
        }
    } else {
        $category_id = $category->term_id;
    }

    $current_categories = wp_get_post_categories($post_id);

    if (!in_array($category_id, $current_categories)) {
        $current_categories[] = $category_id;
        wp_set_post_categories($post_id, $current_categories);
    }
}
add_action('save_post', 'yotu_auto_assign_category', 10, 3);


function yotu_add_is_read_column() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'chat_messages';
    $column = $wpdb->get_row("SHOW COLUMNS FROM $table_name LIKE 'is_read'");
    if (!$column) {
        $wpdb->query("ALTER TABLE $table_name ADD COLUMN is_read TINYINT(1) DEFAULT 0;");
    }
}
add_action('init', 'yotu_add_is_read_column');


// Функція для видалення всіх чатів
function yotu_delete_all_chat_messages() {
    if (isset($_GET['yotu_delete_chats']) && $_GET['yotu_delete_chats'] == '1') {
        if (!current_user_can('administrator')) {
            wp_die('Доступ заборонено.');
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'chat_messages';
        $deleted = $wpdb->query("DELETE FROM $table_name");

        if ($deleted !== false) {
            echo '<div class="notice notice-success is-dismissible"><p>Всі історії чатів були успішно видалені.</p></div>';
        } else {
            echo '<div class="notice notice-error is-dismissible"><p>Виникла помилка під час видалення чатів.</p></div>';
        }

        // Запобігаємо подальшому виконанню
        exit;
    }
}
add_action('admin_notices', 'yotu_delete_all_chat_messages');


function yotu_handle_order_status_change() {
    if (isset($_GET['order_id']) && isset($_GET['new_status'])) {
        $current_user = wp_get_current_user();
        $current_user_id = $current_user->ID;
        $user_roles = $current_user->roles;
        $is_profesional = in_array('profesional', $user_roles);
        $is_client = in_array('cliente', $user_roles);

        $order_id = intval($_GET['order_id']);
        $new_status = sanitize_text_field($_GET['new_status']);

        // Check if current user has permission to change the status
        // For clients, they can change status of their own orders
        // For professionals, they can change status of orders they have responded to

        $has_permission = false;
        if ($is_client) {
            $order_author = get_post_field('post_author', $order_id);
            if ($order_author == $current_user_id) {
                $has_permission = true;
            }
        } else if ($is_profesional) {
            $responded_professionals = get_post_meta($order_id, 'responded_professional', false);
            if (is_array($responded_professionals) && in_array($current_user_id, $responded_professionals)) {
                $has_permission = true;
            }
        }

        if ($has_permission) {
            update_post_meta($order_id, 'order_status', $new_status);
        }

        // Redirect to avoid duplicate updates
        wp_redirect(remove_query_arg(array('order_id', 'new_status')));
        exit;
    }
}
add_action('template_redirect', 'yotu_handle_order_status_change');



register_activation_hook(__FILE__, 'yotu_create_chat_table');


function yotu_zip_city_shortcode() {
    global $post;
    if ('work_card' !== get_post_type($post)) {
        return '';
    }
    $zip_code = get_post_meta($post->ID, 'postal_code', true);
    $city = get_post_meta($post->ID, 'city', true);

    if ($zip_code && $city) {
        return esc_html($zip_code . ', ' . $city);
    } elseif ($zip_code) {
        return esc_html($zip_code);
    } else {
        return '';
    }
}
add_shortcode('yotu_zip_city', 'yotu_zip_city_shortcode');


/*Reviews*/

// Обробка нових відгуків
function yotu_handle_new_review() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
        $user_id = get_current_user_id();
        $professional_id = intval($_POST['professional_id']);
        $rating = intval($_POST['rating']);
        $comment = sanitize_text_field($_POST['comment']);

        // Отримуємо URL фото профілю
        $profile_image_id = get_user_meta($user_id, 'profile_image', true);
        if ($profile_image_id) {
            $avatar_url = wp_get_attachment_url($profile_image_id);
        } else {
            $avatar_url = get_avatar_url($user_id);
        }

        // Додаємо новий відгук
        $reviews = get_user_meta($professional_id, 'yotu_reviews', true);
        $reviews = $reviews ? json_decode($reviews, true) : [];

        $reviews[] = [
    'user_id' => $user_id, // Додаємо user_id
    'name' => wp_get_current_user()->display_name,
    'rating' => $rating,
    'comment' => $comment,
    'date' => current_time('mysql'),
];


        // Оновлюємо мета-поле
        update_user_meta($professional_id, 'yotu_reviews', json_encode($reviews));

        // Перенаправлення назад на сторінку
        wp_redirect($_SERVER['HTTP_REFERER']);
        exit;
    }
}
add_action('init', 'yotu_handle_new_review');




// Реєстрація кастомного ендпойнту для скидання паролю
if (!function_exists('yotu_custom_password_reset_endpoint')) {
    function yotu_custom_password_reset_endpoint() {
        add_rewrite_rule(
            '^reset-password/([^/]+)/([^/]+)/?$',
            'index.php?reset_key=$matches[1]&user_login=$matches[2]',
            'top'
        );
    }
    add_action('init', 'yotu_custom_password_reset_endpoint');
}

// Реєстрація query vars для відновлення паролю
if (!function_exists('yotu_add_custom_query_vars')) {
    function yotu_add_custom_query_vars($vars) {
        $vars[] = 'reset_key';
        $vars[] = 'user_login';
        return $vars;
    }
    add_filter('query_vars', 'yotu_add_custom_query_vars');
}

// Обробка ендпойнту через кастомний шаблон
if (!function_exists('yotu_custom_template_redirect')) {
    function yotu_custom_template_redirect() {
        if (get_query_var('reset_key') && get_query_var('user_login')) {
            include plugin_dir_path(__FILE__) . 'password-reset-handler.php';
            exit;
        }
    }
    add_action('template_redirect', 'yotu_custom_template_redirect');
}








/**
 * Shortcode for Thank You Page
 */
function render_thank_you_page() {
    // Get the token parameter from the URL
    $token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';

    // Check if the token is valid
    if (empty($token) || !get_transient('thank_you_token_' . $token)) {
        // Invalid or expired token; redirect to homepage
        wp_redirect(home_url());
        exit;
    }

    // Token is valid; delete it to prevent reuse
    delete_transient('thank_you_token_' . $token);

    // Proceed to display the thank-you content
    ob_start();
    ?>
    <div class="thank-you-container" style="text-align: center; padding: 20px;">
        <h1 style="font-size: 24px; font-weight: 400; line-height: 29.05px; color: #716D6D;">Gracias por tu confianza! <br> Su solicitud ha sido publicada exitosamente.</h1>
        

        <div style="background-color: #78B55A; padding: 20px; color: white; margin-top: 20px; border-radius: 16px;">
            <p style="font-size: 24px; font-weight: 400; line-height: 29.05px;">Para acelerar el proceso, puedes buscar tú mismo un especialista y escribirle en el chat</p>
            <a href="/busqueda-de-profesionales/" style="display: inline-block; background-color: white; color: #78B55A; padding: 10px 20px; text-decoration: none; border-radius: 68px; margin-top: 10px;">Escribe a un especialista</a>
        </div>

        <div style="margin-top: 30px;">
            <a href="/mis-solicitudes/" style="margin-right: 10px; display: inline-block; background-color: #ffffffff; color: #459AD4; padding: 16px 42px; text-decoration: none; border-radius: 68px; border: 2px solid #459AD4;     width: 223.5px;">Ver mi solicitud</a>
            <a href="<?php echo home_url(); ?>" style="display: inline-block; background-color: #459AD4; color: #fff; padding: 16px 42px; text-decoration: none; border-radius: 68px; width: 223.5px;">Salir</a>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('thank_you_page', 'render_thank_you_page');







/*Chat notifications*/

// AJAX обработчик для получения количества непрочитанных сообщений
function yotu_get_unread_messages_count_ajax_handler() {
    if (!is_user_logged_in()) {
        wp_send_json_error('User not logged in.');
    }

    $current_user_id = get_current_user_id();
    $unread_count = yotu_get_unread_messages_count($current_user_id);

    wp_send_json_success(array('unread_count' => $unread_count));
}
add_action('wp_ajax_yotu_get_unread_messages_count', 'yotu_get_unread_messages_count_ajax_handler');

// Функция для получения количества непрочитанных сообщений
function yotu_get_unread_messages_count($user_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'chat_messages';

    $count = $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(*) FROM $table_name 
        WHERE receiver_id = %d AND is_read = 0
    ", $user_id));

    return intval($count);
}



// Додавання чекбоксу в профіль користувача
function yotu_add_documents_verified_field($user) {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <h2><?php _e('Verificación de Documentos', 'yotu'); ?></h2>
    <table class="form-table">
        <tr>
            <th><label for="documents_verified"><?php _e('Documentos Verificados', 'yotu'); ?></label></th>
            <td>
                <input type="checkbox" name="documents_verified" id="documents_verified" value="1" <?php checked(get_user_meta($user->ID, 'documents_verified', true), '1'); ?> />
                <span class="description"><?php _e('Marcar si los documentos del usuario están verificados.', 'yotu'); ?></span>
            </td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'yotu_add_documents_verified_field');
add_action('edit_user_profile', 'yotu_add_documents_verified_field');

// Збереження значення чекбоксу
function yotu_save_documents_verified_field($user_id) {
    if (!current_user_can('manage_options')) {
        return;
    }
    if (isset($_POST['documents_verified'])) {
        update_user_meta($user_id, 'documents_verified', '1');
        update_user_meta($user_id, 'identidad_status', 'approved');
    } else {
        delete_user_meta($user_id, 'documents_verified');
        update_user_meta($user_id, 'identidad_status', 'pending');
    }
}
add_action('personal_options_update', 'yotu_save_documents_verified_field');
add_action('edit_user_profile_update', 'yotu_save_documents_verified_field');






/*Верифікація телефону професіонала на чекбокс в редагуванні WP 23.11*/


// Функція для оновлення telefono_status на основі phone_verified
function yotu_sync_phone_verified_status($meta_id, $user_id, $meta_key, $meta_value) {
    if ($meta_key === 'phone_verified') {
        if ($meta_value == '1') {
            update_user_meta($user_id, 'telefono_status', 'approved');
            error_log("User ID {$user_id} phone_verified set to approved.");
        } else {
            update_user_meta($user_id, 'telefono_status', 'pending');
            error_log("User ID {$user_id} phone_verified set to pending.");
        }
    }
    
    if ($meta_key === 'email_verified') {
        if ($meta_value == '1') {
            update_user_meta($user_id, 'email_status', 'approved');
            error_log("User ID {$user_id} email_verified set to approved.");
        } else {
            update_user_meta($user_id, 'email_status', 'pending');
            error_log("User ID {$user_id} email_verified set to pending.");
        }
    }
}
add_action('updated_user_meta', 'yotu_sync_phone_verified_status', 10, 4);
add_action('added_user_meta', 'yotu_sync_phone_verified_status', 10, 4);


function yotu_sync_phone_verified_status_on_profile_update($user_id, $old_user_data) {
    // Отримуємо оновлені мета-поля
    $phone_verified = get_user_meta($user_id, 'phone_verified', true);
    $email_verified = get_user_meta($user_id, 'email_verified', true);

    // Оновлюємо telefono_status на основі phone_verified
    if ($phone_verified == '1') {
        update_user_meta($user_id, 'telefono_status', 'approved');
        error_log("User ID {$user_id} phone_verified set to approved.");
    } else {
        update_user_meta($user_id, 'telefono_status', 'pending');
        error_log("User ID {$user_id} phone_verified set to pending.");
    }

    // Оновлюємо email_status на основі email_verified
    if ($email_verified == '1') {
        update_user_meta($user_id, 'email_status', 'approved');
        error_log("User ID {$user_id} email_verified set to approved.");
    } else {
        update_user_meta($user_id, 'email_status', 'pending');
        error_log("User ID {$user_id} email_verified set to pending.");
    }
}
add_action('profile_update', 'yotu_sync_phone_verified_status_on_profile_update', 10, 2);

