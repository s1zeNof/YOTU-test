<?php



function yotu_custom_log($message) {
    $log_file = WP_CONTENT_DIR . '/yotu-debug.log';
    error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, $log_file);
}


// Функція для маскування контактів
function mask_contact($contact) {
    return substr($contact, 0, 3) . str_repeat('*', strlen($contact) - 6) . substr($contact, -3);
}


function yotu_load_chat_template() {
    if (is_user_logged_in() && is_page('chat')) {
        include plugin_dir_path(__FILE__) . '../templates/chat/chat-template.php';
    }
}
add_action('wp', 'yotu_load_chat_template');





// Обробка відправки повідомлень через AJAX
function yotu_handle_chat_message() {
    check_ajax_referer('yotu_chat_nonce', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error('Ви повинні бути авторизовані для відправки повідомлень.');
    }

    $message = sanitize_text_field($_POST['message']);
    $receiver_id = intval($_POST['receiver_id']);
    $sender_id = get_current_user_id();

    global $wpdb;
    $wpdb->insert(
        "{$wpdb->prefix}yotu_chat_messages",
        array(
            'sender_id' => $sender_id,
            'receiver_id' => $receiver_id,
            'message' => $message,
        ),
        array('%d', '%d', '%s')
    );

    wp_send_json_success('Повідомлення відправлено.');
}
add_action('wp_ajax_yotu_send_message', 'yotu_handle_chat_message');
add_action('wp_ajax_nopriv_yotu_send_message', 'yotu_handle_chat_message');




/**/



function yotu_enqueue_client_profile_styles() {
    wp_enqueue_style('yotu-client-profile-css', plugin_dir_url(__FILE__) . 'assets/css/client-profile.css');
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_client_profile_styles');



/*End of wp enqueue scripts*/


// Ініціалізація сесії
function yotu_start_session() {
    if (!session_id()) {
        session_start();
    }
}
add_action('init', 'yotu_start_session', 1);

// Функція реєстрації професіоналів
function yotu_register_professional() {
    if (isset($_POST['client_full_name'], $_POST['company_size'], $_POST['business_name'], $_POST['email'], $_POST['phone'], $_POST['password'], $_POST['work_area'])) {
        $client_full_name = sanitize_text_field($_POST['client_full_name']);
        $company_size = sanitize_text_field($_POST['company_size']);
        $business_name = sanitize_text_field($_POST['business_name']);
        $email = sanitize_email($_POST['email']);
        $phone = sanitize_text_field($_POST['phone']);
        $password = sanitize_text_field($_POST['password']);
        $work_area = sanitize_text_field($_POST['work_area']);

        // Створення користувача
        $user_id = wp_create_user($email, $password, $email);
        
        if (is_wp_error($user_id)) {
            wp_send_json_error(['message' => 'Failed to create user.']);
        }

        // Додавання метаданих
        update_user_meta($user_id, 'client_full_name', $client_full_name);
        update_user_meta($user_id, 'company_size', $company_size);
        update_user_meta($user_id, 'business_name', $business_name);
        update_user_meta($user_id, 'phone', $phone);
        update_user_meta($user_id, 'work_area', $work_area);
        
        if (isset($_SESSION['yotu.profession'])) {
            update_user_meta($user_id, 'profession', $_SESSION['yotu.profession']);
        }
        
        wp_send_json_success(['message' => 'User registered successfully.']);
    } else {
        wp_send_json_error(['message' => 'Incomplete data.']);
    }
}
add_action('wp_ajax_yotu_register_professional', 'yotu_register_professional');
add_action('wp_ajax_nopriv_yotu_register_professional', 'yotu_register_professional');

// Обробка збереження вибраних міст (крок "Seleccione un área de trabajo")
function yotu_save_selected_cities() {
    if (isset($_POST['selected_cities']) && is_user_logged_in()) {
        $user_id = get_current_user_id();
        $selected_cities = sanitize_text_field($_POST['selected_cities']);
        update_user_meta($user_id, 'work_area', $selected_cities);
        wp_send_json_success(['message' => 'Cities saved successfully.']);
    } else {
        wp_send_json_error(['message' => 'No cities selected or user not logged in.']);
    }
}
add_action('wp_ajax_yotu_save_selected_cities', 'yotu_save_selected_cities');
add_action('wp_ajax_nopriv_yotu_save_selected_cities', 'yotu_save_selected_cities');


function yotu_flush_rewrite_rules() {
    yotu_register_custom_post_type();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'yotu_flush_rewrite_rules');

function yotu_deactivate_plugin() {
    flush_rewrite_rules(); // Скидаємо правила при деактивації плагіна
}
register_deactivation_hook(__FILE__, 'yotu_deactivate_plugin');





/* * * * *
add_action('init', function() {
    if (!get_role('cliente')) {
        echo 'Додаємо роль Cliente';
        add_role('cliente', 'Cliente', array('read' => true));
    }

    if (!get_role('profesional')) {
        echo 'Додаємо роль Profesional';
        add_role('profesional', 'Profesional', array(
            'read' => true,
            'edit_posts' => true,
            'upload_files' => true,
        ));
    }
});
* * * * */


// Підключаємо динамічне меню
require_once plugin_dir_path(__FILE__) . 'header/dynamic-menu.php';

// підключення файлів для створення карточки для клієнтів







/*Чат*/

function yotu_create_chat_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    $sql_messages = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}yotu_chat_messages (
        id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        sender_id BIGINT(20) UNSIGNED NOT NULL,
        receiver_id BIGINT(20) UNSIGNED NOT NULL,
        message TEXT NOT NULL,
        timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
        is_read TINYINT(1) DEFAULT 0,
        KEY sender_id (sender_id),
        KEY receiver_id (receiver_id),
        CONSTRAINT fk_sender FOREIGN KEY (sender_id) REFERENCES {$wpdb->prefix}users(ID) ON DELETE CASCADE,
        CONSTRAINT fk_receiver FOREIGN KEY (receiver_id) REFERENCES {$wpdb->prefix}users(ID) ON DELETE CASCADE
    ) $charset_collate;";

    $sql_status = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}yotu_user_status (
        user_id BIGINT(20) UNSIGNED PRIMARY KEY,
        status ENUM('online', 'offline') DEFAULT 'offline',
        last_seen DATETIME DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_user FOREIGN KEY (user_id) REFERENCES {$wpdb->prefix}users(ID) ON DELETE CASCADE
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql_messages);
    dbDelta($sql_status);

    // Перевірка на наявність помилок
    if (!empty($wpdb->last_error)) {
        error_log("Database Error: " . $wpdb->last_error);
    }
}

register_activation_hook(__FILE__, 'yotu_create_chat_tables');



/***********Test v0.dev*****************/


/**/




function yotu_add_work_card_capabilities() {
    $roles = array('administrator', 'editor', 'author', 'contributor', 'cliente');
    foreach ($roles as $role) {
        $role_obj = get_role($role);
        if ($role_obj) {
            $role_obj->add_cap('create_work_cards');
        }
    }
}
register_activation_hook(__FILE__, 'yotu_add_work_card_capabilities');




/**/
function yotu_custom_log3($message) {
    $log_file = WP_CONTENT_DIR . '/yotu-debug.log';
    error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, $log_file);
}





function yotu_check_permalinks() {
    if (get_option('permalink_structure') == '') {
        add_action('admin_notices', function() {
            echo '<div class="error"><p>YOTU Professional Marketplace requires permalinks to be enabled. Please go to Settings > Permalinks and choose a permalink structure.</p></div>';
        });
    }
}
add_action('admin_init', 'yotu_check_permalinks');




/* новий код 'Тепер нам потрібно створити відповідний обробник AJAX у WordPress.' */





















if (!function_exists('yotu_add_subscription_to_cart')) {
    function yotu_add_subscription_to_cart() {
        check_ajax_referer('yotu-subscription-nonce', 'nonce');

        $product_id = intval($_POST['product_id']);
        error_log("YOTU: Attempting to add product ID $product_id to cart");

        if (!$product_id) {
            error_log("YOTU: Invalid product ID");
            wp_send_json_error('Invalid product ID');
            return;
        }

        $product = wc_get_product($product_id);

        if (!$product) {
            error_log("YOTU: Product not found for ID $product_id");
            wp_send_json_error('Product not found');
            return;
        }

        // Очищуємо кошик і додаємо товар до кошика
        WC()->cart->empty_cart();
        $added = WC()->cart->add_to_cart($product_id);

        if ($added) {
            // Замість checkout_url, ми передаємо URL сторінки плану
            $plan_url = site_url('/plan'); // URL сторінки плану
            error_log("YOTU: Product added to cart. Redirect URL: $plan_url");

            // Відправляємо URL на сторінку плану
            wp_send_json_success(array('redirect_url' => $plan_url));
        } else {
            error_log("YOTU: Failed to add product to cart");
            wp_send_json_error('Failed to add product to cart');
        }
    }
}

add_action('wp_ajax_yotu_add_subscription_to_cart', 'yotu_add_subscription_to_cart');
add_action('wp_ajax_nopriv_yotu_add_subscription_to_cart', 'yotu_add_subscription_to_cart');

if (!function_exists('yotu_enqueue_subscription_scripts')) {
    function yotu_enqueue_subscription_scripts() {
        wp_enqueue_script('yotu-subscription', plugin_dir_url(__FILE__) . 'js/subscription.js', array('jquery'), '1.0', true);
        wp_localize_script('yotu-subscription', 'yotuSubscription', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('yotu-subscription-nonce')
        ));
    }
}

add_action('wp_enqueue_scripts', 'yotu_enqueue_subscription_scripts');



function yotu_set_subscription_product_ids() {
    update_option('yotu_basic_plan_product_id', 561); // Замініть 171 на реальний ID базового плану
    update_option('yotu.pro_plan_product_id', 172); // Замініть 172 на реальний ID професійного плану
    update_option('yotu_premium_plan_product_id', 173); // Замініть 173 на реальний ID преміум плану
}
add_action('init', 'yotu_set_subscription_product_ids');


function yotu_get_subscription_product_ids() {
    $basic_plan_id = get_option('yotu_basic_plan_product_id');
    $pro_plan_id = get_option('yotu.pro_plan_product_id');
    $premium_plan_id = get_option('yotu_premium_plan_product_id');

    if (!$basic_plan_id || !$pro_plan_id || !$premium_plan_id) {
        error_log('YOTU: Subscription product IDs are not set correctly.');
    }

    return array(
        'basic' => $basic_plan_id,
        'pro' => $pro_plan_id,
        'premium' => $premium_plan_id
    );
}






// Профіль клієнта

function yotu_handle_profile_image_upload() {
    if (!is_user_logged_in()) {
        wp_send_json_error('User not logged in');
        return;
    }

    $current_user = wp_get_current_user();

    if (!empty($_FILES['profile_image']['name'])) {
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $attachment_id = media_handle_upload('profile_image', 0);
        if (!is_wp_error($attachment_id)) {
            // Оновлюємо мета-дані користувача для нашого плагіна
            update_user_meta($current_user->ID, 'profile_image', $attachment_id);
            
            // Оновлюємо аватар користувача у WordPress
            update_user_meta($current_user->ID, 'wp_user_avatar', $attachment_id);
            
            // Отримуємо URL зображення
            $profile_image_url = wp_get_attachment_image_url($attachment_id, 'thumbnail');
            
            wp_send_json_success(['url' => $profile_image_url]);
        } else {
            wp_send_json_error($attachment_id->get_error_message());
        }
    } else {
        wp_send_json_error('No file uploaded');
    }
}


function yotu_register_ajax_handlers() {
    add_action('wp_ajax_upload_profile_image', 'yotu_handle_profile_image_upload');
}
add_action('init', 'yotu_register_ajax_handlers');

function yotu_enqueue_client_profile_scripts() {
    wp_enqueue_script('jquery');
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_client_profile_scripts');


function yotu_custom_avatar($avatar, $id_or_email, $size, $default, $alt) {
    $user = false;

    if (is_numeric($id_or_email)) {
        $id = (int) $id_or_email;
        $user = get_user_by('id', $id);
    } elseif (is_object($id_or_email)) {
        if (!empty($id_or_email->user_id)) {
            $id = (int) $id_or_email->user_id;
            $user = get_user_by('id', $id);
        }
    } else {
        $user = get_user_by('email', $id_or_email);
    }

    if ($user && is_object($user)) {
        $avatar_id = get_user_meta($user->ID, 'profile_image', true);
        if ($avatar_id) {
            $avatar_url = wp_get_attachment_image_url($avatar_id, 'thumbnail');
            if ($avatar_url) {
                $avatar = "<img alt='{$alt}' src='{$avatar_url}' class='avatar avatar-{$size} photo' height='{$size}' width='{$size}' />";
            }
        }
    }

    return $avatar;
}
add_filter('get_avatar', 'yotu_custom_avatar', 10, 5);





/*Elementor Pro Loog Grid / add Users Type */

add_action('elementor/widgets/register', function($widgets_manager) {
    class Widget_Users_Loop_Grid extends \Elementor\Widget_Base {
        public function get_name() {
            return 'users_loop_grid';
        }

        public function get_title() {
            return __('Users Loop Grid', 'yotu.professional-marketplace');
        }

        public function get_icon() {
            return 'eicon-posts-grid';
        }

        public function get_categories() {
            return ['general'];
        }

        protected function register_controls() {
            // Layout Settings
            $this->start_controls_section(
                'section_layout',
                [
                    'label' => __('Layout', 'yotu.professional-marketplace'),
                    'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
                ]
            );

            // Template Type: Posts, Products, Users
            $this->add_control(
                'template_type',
                [
                    'label' => __('Choose Template Type', 'yotu.professional-marketplace'),
                    'type' => \Elementor\Controls_Manager::SELECT,
                    'options' => [
                        'posts' => __('Posts', 'yotu.professional-marketplace'),
                        'products' => __('Products', 'yotu.professional-marketplace'),
                        'users' => __('Users', 'yotu.professional-marketplace'),
                    ],
                    'default' => 'users',
                ]
            );

            // Вибір шаблону
            $this->add_control(
                'selected_template',
                [
                    'label' => __('Choose a Template', 'yotu.professional-marketplace'),
                    'type' => \Elementor\Controls_Manager::SELECT2,
                    'options' => $this->get_elementor_templates(),
                    'description' => __('Choose a template to render each user profile.', 'yotu.professional-marketplace'),
                ]
            );

            $this->end_controls_section();

            // Query Settings
            $this->start_controls_section(
                'section_query',
                [
                    'label' => __('Query', 'yotu.professional-marketplace'),
                    'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
                ]
            );

            // Вибір ролі користувача
            $this->add_control(
                'user_role',
                [
                    'label' => __('User Role', 'yotu.professional-marketplace'),
                    'type' => \Elementor\Controls_Manager::SELECT,
                    'default' => 'subscriber',
                    'options' => wp_roles()->get_names(),
                    'condition' => [
                        'template_type' => 'users',
                    ],
                ]
            );

            // Сортування користувачів
            $this->add_control(
                'order_by',
                [
                    'label' => __('Order By', 'yotu.professional-marketplace'),
                    'type' => \Elementor\Controls_Manager::SELECT,
                    'options' => [
                        'ID' => __('ID', 'yotu.professional-marketplace'),
                        'display_name' => __('Display Name', 'yotu.professional-marketplace'),
                        'registered' => __('Registration Date', 'yotu.professional-marketplace'),
                    ],
                    'default' => 'ID',
                    'condition' => [
                        'template_type' => 'users',
                    ],
                ]
            );

            // Напрямок сортування
            $this->add_control(
                'order',
                [
                    'label' => __('Order', 'yotu.professional-marketplace'),
                    'type' => \Elementor\Controls_Manager::SELECT,
                    'options' => [
                        'ASC' => __('Ascending', 'yotu.professional-marketplace'),
                        'DESC' => __('Descending', 'yotu.professional-marketplace'),
                    ],
                    'default' => 'DESC',
                    'condition' => [
                        'template_type' => 'users',
                    ],
                ]
            );

            $this->end_controls_section();

            // Pagination Settings
            $this->start_controls_section(
                'section_pagination',
                [
                    'label' => __('Pagination', 'yotu.professional-marketplace'),
                    'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
                ]
            );

            // Вибір типу пейджинації
            $this->add_control(
                'pagination_type',
                [
                    'label' => __('Pagination', 'yotu.professional-marketplace'),
                    'type' => \Elementor\Controls_Manager::SELECT,
                    'options' => [
                        'none' => __('None', 'yotu.professional-marketplace'),
                        'numbers' => __('Numbers', 'yotu.professional-marketplace'),
                        'previous_next' => __('Previous/Next', 'yotu.professional-marketplace'),
                        'load_on_click' => __('Load on Click', 'yotu.professional-marketplace'),
                        'infinite_scroll' => __('Infinite Scroll', 'yotu.professional-marketplace'),
                    ],
                    'default' => 'none',
                ]
            );

            $this->end_controls_section();

            // Style Settings
            $this->start_controls_section(
                'section_style',
                [
                    'label' => __('Style', 'yotu.professional-marketplace'),
                    'tab' => \Elementor\Controls_Manager::TAB_STYLE,
                ]
            );

            // Gap between columns
            $this->add_control(
                'gap_columns',
                [
                    'label' => __('Gap Between Columns', 'yotu.professional-marketplace'),
                    'type' => \Elementor\Controls_Manager::SLIDER,
                    'size_units' => ['px', '%'],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .users-grid' => 'grid-column-gap: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );

            // Gap between rows
            $this->add_control(
                'gap_rows',
                [
                    'label' => __('Gap Between Rows', 'yotu.professional-marketplace'),
                    'type' => \Elementor\Controls_Manager::SLIDER,
                    'size_units' => ['px', '%'],
                    'range' => [
                        'px' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                        '%' => [
                            'min' => 0,
                            'max' => 100,
                        ],
                    ],
                    'selectors' => [
                        '{{WRAPPER}} .users-grid' => 'grid-row-gap: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );

            $this->end_controls_section();
        }

        // Отримати список шаблонів Elementor
        protected function get_elementor_templates() {
            $templates = [];
            $args = [
                'post_type' => 'elementor_library',
                'posts_per_page' => -1,
            ];

            $query = new WP_Query($args);
            while ($query->have_posts()) {
                $query->the_post();
                $templates[get_the_ID()] = get_the_title();
            }
            wp_reset_postdata();
            return $templates;
        }

        protected function render() {
            $settings = $this->get_settings_for_display();

            // Логіка для вибору типу даних: Users, Posts або Products
            if ($settings['template_type'] === 'users') {
                $args = [
                    'role' => $settings['user_role'],
                    'orderby' => $settings['order_by'],
                    'order' => $settings['order'],
                ];

                $users = get_users($args);

                if (!empty($users)) {
                    echo '<div class="users-grid" style="display: grid; grid-template-columns: repeat(3, 1fr);">';

                    foreach ($users as $user) {
                        if ($settings['selected_template']) {
                            // Передаємо користувача в шаблон
                            $template_content = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display($settings['selected_template'], true);
                            
                            // Замінюємо плейсхолдер імені користувача в шаблоні на фактичне ім'я
                            echo str_replace('{{user_display_name}}', esc_html($user->display_name), $template_content);
                        } else {
                            echo '<div class="user-item">';
                            echo '<h3>' . esc_html($user->display_name) . '</h3>';
                            echo '<p>' . esc_html(get_user_meta($user->ID, 'description', true)) . '</p>';
                            echo '</div>';
                        }
                    }
                    

                    echo '</div>';
                } else {
                    echo __('No users found.', 'yotu.professional-marketplace');
                }
            }
        }
    }

    $widgets_manager->register(new Widget_Users_Loop_Grid());
});


function display_user_names_by_role($atts) {
    // Отримуємо атрибути шорткоду
    $atts = shortcode_atts(
        [
            'role' => 'subscriber', // За замовчуванням виводимо користувачів з роллю "subscriber"
        ], 
        $atts, 
        'user_names'
    );

    // Параметри для отримання користувачів
    $args = [
        'role' => $atts['role'], // Вказуємо роль з атрибута
        'orderby' => 'display_name',
        'order' => 'ASC',
    ];

    // Отримуємо користувачів
    $users = get_users($args);

    // Перевіряємо, чи є користувачі
    if (!empty($users)) {
        $output = '<ul class="user-names-list">';
        foreach ($users as $user) {
            // Виводимо ім'я користувача
            $output .= '<li>' . esc_html($user->display_name) . '</li>';
        }
        $output .= '</ul>';
    } else {
        $output = 'Немає користувачів з такою роллю.';
    }

    return $output;
}

// Реєстрація шорткоду
add_shortcode('user_names', 'display_user_names_by_role');






/*Chat functions*/

// AJAX handler для збереження повідомлень чату
function yotu_save_chat_message() {
    // Перевіряємо nonce для безпеки
    if (!check_ajax_referer('yotu_chat_nonce', 'security', false)) {
        wp_send_json_error('Invalid security token.');
        return;
    }

    if (!is_user_logged_in()) {
        wp_send_json_error('User not logged in.');
        return;
    }

    if (!isset($_POST['message']) || !isset($_POST['receiver_id'])) {
        wp_send_json_error('Invalid data.');
        return;
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'chat_messages';

    $sender_id = get_current_user_id();
    $receiver_id = intval($_POST['receiver_id']);
    $message = sanitize_textarea_field($_POST['message']);

    $result = $wpdb->insert($table_name, array(
        'sender_id' => $sender_id,
        'receiver_id' => $receiver_id,
        'message' => $message,
        'created_at' => current_time('mysql')
    ));

    if ($result !== false) {
        wp_send_json_success('Message sent.');
    } else {
        wp_send_json_error('Failed to send message.');
    }
}
add_action('wp_ajax_yotu_save_chat_message', 'yotu_save_chat_message');
// Видаляємо хук для неавторизованих користувачів
// add_action('wp_ajax_nopriv_yotu_save_chat_message', 'yotu_save_chat_message');

function yotu_get_chat_messages() {
    // Перевіряємо nonce для безпеки
    if (!check_ajax_referer('yotu_chat_nonce', 'security', false)) {
        wp_send_json_error('Invalid security token.');
        return;
    }

    if (!is_user_logged_in()) {
        wp_send_json_error('User not logged in.');
        return;
    }

    if (!isset($_POST['receiver_id'])) {
        wp_send_json_error('Invalid receiver ID.');
        return;
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'chat_messages';

    $sender_id = get_current_user_id();
    $receiver_id = intval($_POST['receiver_id']);

    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
        wp_send_json_error('Chat table does not exist.');
        return;
    }

    $messages = $wpdb->get_results(
        $wpdb->prepare("
            SELECT * FROM $table_name 
            WHERE (sender_id = %d AND receiver_id = %d) 
               OR (sender_id = %d AND receiver_id = %d) 
            ORDER BY created_at ASC", 
            $sender_id, $receiver_id, $receiver_id, $sender_id
        )
    );

    if ($messages === null) {
        wp_send_json_error('Database error occurred.');
        return;
    }

    if (empty($messages)) {
        wp_send_json_success(array()); // Повертаємо пустий масив замість помилки
        return;
    }

    wp_send_json_success($messages);
}

add_action('wp_ajax_yotu_get_chat_messages', 'yotu_get_chat_messages');



// Створення таблиці для чату під час активації плагіну
function yotu_create_chat_table() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'chat_messages';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        sender_id BIGINT(20) UNSIGNED NOT NULL,
        receiver_id BIGINT(20) UNSIGNED NOT NULL,
        message TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'yotu_create_chat_table');

































/** */


// Додаємо правило для URL професіоналів
function yotu_add_professional_rewrite_rule() {
    add_rewrite_rule(
        '^profesionales/([^/]*)/?',
        'index.php?pagename=profesionales&professional_username=$matches[1]',
        'top'
    );
}
add_action('init', 'yotu_add_professional_rewrite_rule');

// Реєструємо змінну для передачі імені професіонала
function yotu_register_query_vars($vars) {
    $vars[] = 'professional_username';
    return $vars;
}
add_filter('query_vars', 'yotu_register_query_vars');



// Перенаправлення на відповідну URL для професіоналів
function yotu_redirect_author_based_on_role() {
    // Отримуємо інформацію про автора з URL
    if (is_author()) {
        global $wp_query;
        $author = $wp_query->get_queried_object();
        $user_id = $author->ID;
        $roles = get_userdata($user_id)->roles;

        // Перевіряємо, чи є у користувача роль 'profesional'
        if (in_array('profesional', $roles)) {
            // Отримуємо slug автора
            $author_slug = get_the_author_meta('user_nicename', $user_id);

            // Формуємо нову URL-адресу для професіоналів з урахуванням slug
            $professional_url = home_url('/profesionales/' . $author_slug . '/');

            // Перенаправляємо на нову URL-адресу і робимо 301 редирект (постійне перенаправлення)
            wp_safe_redirect($professional_url, 301);
            exit;
        }
    }
}
add_action('template_redirect', 'yotu_redirect_author_based_on_role');






/*Purchase subscription*/

// Обробник AJAX для покупки контакту



// Обробник WooCommerce після завершення покупки
function yotu_handle_order_complete($order_id) {
    if (!$order_id) return;

    $order = wc_get_order($order_id);
    if (!$order) return;

    // Отримання професіонала та клієнта з сесії
    $profesional_id = WC()->session->get('yotu_profesional_id');
    $client_id = WC()->session->get('yotu_client_id');

    // Логування для дебагу
    error_log("yotu_handle_order_complete: Order ID: $order_id, Profesional ID: $profesional_id, Client ID: $client_id");

    if ($profesional_id && $client_id) {
        // Додавання клієнта до списку придбаних контактів професіонала
        $purchased_connections = get_user_meta($profesional_id, 'purchased_connections', true);
        if (!is_array($purchased_connections)) {
            $purchased_connections = array();
        }
        if (!in_array($client_id, $purchased_connections)) {
            $purchased_connections[] = $client_id;
            update_user_meta($profesional_id, 'purchased_connections', $purchased_connections);
            error_log("yotu_handle_order_complete: Client ID $client_id added to Profesional ID $profesional_id");
        } else {
            error_log("yotu_handle_order_complete: Client ID $client_id already purchased by Profesional ID $profesional_id");
        }

        // Збільшення кількості професіоналів, які відгукнулись
        $work_card_id = get_post_meta($client_id, 'current_work_card', true);
        if ($work_card_id) {
            $current_count = get_post_meta($work_card_id, 'professionals_responded', true);
            $current_count = intval($current_count) + 1;
            update_post_meta($work_card_id, 'professionals_responded', $current_count);
            error_log("yotu_handle_order_complete: Professionals responded for Work Card ID $work_card_id increased to $current_count");
        } else {
            error_log("yotu_handle_order_complete: No Work Card ID found for Client ID $client_id");
        }

        // Очистка сесії
        WC()->session->__unset('yotu_profesional_id');
        WC()->session->__unset('yotu_client_id');
        error_log("yotu_handle_order_complete: Session cleared for Profesional ID $profesional_id and Client ID $client_id");
    } else {
        error_log("yotu_handle_order_complete: Profesional ID or Client ID not found in session");
    }
}
//add_action('woocommerce_order_status_completed', 'yotu_handle_order_complete');