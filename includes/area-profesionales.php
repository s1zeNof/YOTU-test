<?php
// Файл: area-profesionales.php

if (!defined('ABSPATH')) {
    exit;
}

// Підключаємо файл з функціями
require_once plugin_dir_path(__FILE__) . 'work-card/single-work_card.php';

function yotu_area_profesionales_shortcode() {
    ob_start();

    // Отримуємо поточного користувача
    $current_user = wp_get_current_user();
    $user_id = $current_user->ID;

    // Налаштовуємо поточну сторінку для пагінації
    $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;

    // Налаштування аргументів запиту з пагінацією
    $args = array(
        'post_type'      => 'work_card',
        'posts_per_page' => 9,
        'paged'          => $paged,
        'post_status'    => 'publish',
    );

    // Якщо користувач залогінений, застосовуємо фільтри
    if (is_user_logged_in()) {
        // Отримуємо вибрані послуги (категорії) професіонала
        $selected_services = get_user_meta($user_id, 'services', true);
        $selected_categories = array(); // Ініціалізуємо як пустий масив

        if (!empty($selected_services) && is_array($selected_services)) {
            foreach ($selected_services as $service_name) {
                // Отримуємо ID категорії за назвою послуги
                $category = get_term_by('name', $service_name, 'category');
                if ($category) {
                    $selected_categories[] = $category->term_id;
                }
            }
        }

        // Отримуємо вибрані робочі зони (міста та радіуси)
        $selected_work_area_json = get_user_meta($user_id, 'selected_work_area', true);
        $selected_work_area = json_decode($selected_work_area_json, true);

        $cities = array();
        if (!empty($selected_work_area) && is_array($selected_work_area)) {
            foreach ($selected_work_area as $area) {
                if (isset($area['city'])) {
                    $cities[] = $area['city'];
                }
            }
        }

        // Додаємо фільтри до аргументів запиту
        if (!empty($selected_categories) && !empty($cities)) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'category',
                    'field'    => 'term_id',
                    'terms'    => $selected_categories,
                ),
            );

            $args['meta_query'] = array(
                array(
                    'key'     => 'city',
                    'value'   => $cities,
                    'compare' => 'IN',
                ),
            );
        } else {
            echo '<p>No hay tarjetas de trabajo disponibles para su búsqueda.</p>';
            return ob_get_clean();
        }

        // **Додано: Отримання списку куплених work_card для виключення їх з запиту**
        $purchased_connections = get_user_meta($user_id, 'purchased_connections', true);
        if (!is_array($purchased_connections)) {
            $purchased_connections = array();
        }

        if (!empty($purchased_connections)) {
            $args['post__not_in'] = $purchased_connections;
        }
        // **Кінець додавання**
    }

    // Виконуємо запит
    $query = new WP_Query($args);

    if ($query->have_posts()) {
        echo '<div class="area-prof-work-cards-container">';
        while ($query->have_posts()) {
            $query->the_post();

            $post_id = get_the_ID();

            // Якщо користувач залогінений, перевіряємо, чи він придбав або відповів на цю картку
            $has_purchased = false;
            $has_responded = false;
            if (is_user_logged_in()) {
                $purchased_connections = get_user_meta($user_id, 'purchased_connections', true);
                if (!is_array($purchased_connections)) {
                    $purchased_connections = array();
                }

                $has_purchased = in_array($post_id, $purchased_connections);

                $responded_professionals = get_post_meta($post_id, 'responded_professional', false);
                if (!is_array($responded_professionals)) {
                    $responded_professionals = array();
                }
                $has_responded = in_array($user_id, $responded_professionals);
            }

            $can_view_contact = $has_purchased || $has_responded;

            // Отримуємо інформацію про клієнта
            $client_id = get_the_author_meta('ID');
            $client_display_name = get_the_author_meta('display_name', $client_id);

            $first_name = get_user_meta($client_id, 'first_name', true);
            $last_name = get_user_meta($client_id, 'last_name', true);

            if (empty($client_display_name)) {
                $client_display_name = trim($first_name . ' ' . $last_name);
            }

            $email = get_the_author_meta('user_email', $client_id);
            $phone = get_user_meta($client_id, 'phone', true);
            $whatsapp = get_user_meta($client_id, 'whatsapp', true);

            // Перевіряємо, чи клієнт верифікований
            $phone_verified = get_user_meta($client_id, 'phone_verified', true);
            $email_verified = get_user_meta($client_id, 'email_verified', true);
            $is_verified = $phone_verified && $email_verified;

            // Отримуємо метадані поста
            $zip_code = get_post_meta($post_id, 'postal_code', true);
            $city = get_post_meta($post_id, 'city', true);
            
            // **Виправлення: Отримання опису з work_card_data**
            $work_card_data = get_post_meta($post_id, 'work_card_data', true);
            $description = is_array($work_card_data) && isset($work_card_data['description_and_photos']) ? $work_card_data['description_and_photos'] : '';

            $post_time = get_the_time('U');
            $current_time = current_time('timestamp');
            $time_diff = human_time_diff($post_time, $current_time);

            // Виводимо HTML картки
            ?>
            <div class="area-prof-work-card">
                <div class="area-prof-work-card-left">
                    <a href="<?php the_permalink(); ?>"><h2><?php the_title(); ?></h2></a>
                    <div class="area-prof-location">
                        <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/icons/mdi_location.svg'); ?>" alt="Location Icon" style="width:24px; height:auto; margin-right:8px;">
                        <?php echo esc_html($zip_code . ', ' . $city); ?>
                    </div>
                    <div class="area-prof-description">
                        <?php if (!empty($description)) {
                            echo '<p>' . esc_html($description) . '</p>';
                        } ?>
                    </div>
                </div>
                <div class="area-prof-work-card-divider">
                    <!-- Вертикальна лінія -->
                    <hr>
                </div>
                <div class="area-prof-work-card-right">
                    <div class="area-prof-work-card-right-left">
                        <p><?php echo esc_html($client_display_name); ?></p>
                        <div class="area-prof-post-time">
                            <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/icons/mingcute_calendar-fill.svg'); ?>" alt="Calendar Icon">
                            <span>
                                <?php echo sprintf(__('hace %s', 'text-domain'), $time_diff); ?>
                            </span>
                        </div>

                        <div style="gap: 16px; display: flex; flex-direction: column; padding-top: 16px;">
                            <div class="area-prof-email">
                                <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/tabler_mail-filled.svg'); ?>" alt="Email Icon" style="width:24px; height:auto; margin-right:8px;">
                                <?php
                                if ($can_view_contact) {
                                    echo esc_html($email);
                                } else {
                                    echo esc_html(yotu_mask_email($email));
                                }
                                ?>
                            </div>
                            <div class="area-prof-phone">
                                <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/ph_phone-fill.svg'); ?>" alt="Phone Icon" style="width:24px; height:auto; margin-right:8px;">
                                <?php
                                if ($can_view_contact) {
                                    echo esc_html($phone);
                                } else {
                                    echo esc_html(yotu_mask_phone($phone));
                                }
                                ?>
                            </div>
                            <div class="area-prof-whatsapp">
                                <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/logos_whatsapp-icon.svg'); ?>" alt="WhatsApp Icon" style="width:24px; height:auto; margin-right:8px;">
                                <?php
                                if ($whatsapp) {
                                    echo 'Acepta WhatsApp';
                                } else {
                                    echo 'No acepta WhatsApp';
                                }
                                ?>
                            </div>
                        </div>
                        <?php if ($is_verified): ?>
                        <div class="area-prof-verified">
                            Cliente verificado
                            <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/material-symbols_check-circle.svg'); ?>" alt="Verified Icon" style="width:24px; height:auto; margin-left:8px;">
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="area-prof-work-card-right-right">
                        <!-- Кнопка 'Ver detalles' -->
                        <a href="<?php the_permalink(); ?>" class="area-prof-ver-detalles-button">Ver detalles</a>
                    </div>
                </div>
            </div>
            <?php
        }
        echo '</div>';
        // Додаємо пагінацію
        $total_pages = $query->max_num_pages;
        if ($total_pages > 1) {
            echo '<div class="yotu-pagination">';
            echo paginate_links(array(
                'base'      => get_pagenum_link(1) . '%_%',
                'format'    => '/page/%#%',
                'current'   => max(1, $paged),
                'total'     => $total_pages,
                'prev_text' => __('← Previous', 'text-domain'),
                'next_text' => __('Next →', 'text-domain'),
                'add_args'  => false,
                'type'      => 'list',
            ));
            echo '</div>';
        }

        wp_reset_postdata();
    } else {
        echo '<p>No hay tarjetas de trabajo disponibles.</p>';
    }
    // Додаємо CSS
    ?>
    <style>
    .area-prof-work-cards-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .area-prof-work-card {
        display: flex;
        padding: 32px;
        background: #F5F5F5;
        border-radius: 32px;
        line-height: 29px;
    }

    .area-prof-work-card-left,
    .area-prof-work-card-right {
        flex: 1;
    }
    
    .area-prof-work-card-left h2 {
        text-align: left;
        font-size: 24px;
        font-weight: 600;
        color: #459AD4;
    }

    .area-prof-work-card-divider {
        width: 1px;
        background-color: #ccc;
        margin: 0 20px;
    }

    .area-prof-work-card-right {
        display: flex;
    }

    .area-prof-work-card-right-left {
        flex: 1;
    }

    .area-prof-work-card-right-right {
        display: flex;
        align-items: center;
    }

    .area-prof-ver-detalles-button {
        background-color: #459AD4;
        color: white;
        padding: 10px 20px;
        border-radius: 68px;
        text-decoration: none;
    }

    .area-prof-work-card-right-left img {
        vertical-align: middle;
    }
    
    .area-prof-work-card-right-left p {
        line-height: 29px;
        font-size: 24px;
        font-weight: 600 !important;
        color: #78B757;
    }

    .area-prof-post-time,
    .area-prof-email,
    .area-prof-phone,
    .area-prof-whatsapp,
    .area-prof-verified {
        display: flex;
        align-items: center;
        margin-bottom: 10px;
        font-size: 24px;
    }
    
    .area-prof-location {
        display: flex;
        color: #9D9C9C;
    }
    
    .area-prof-verified {
        margin-top: 26.5px;
    }

    .area-prof-post-time span {
        line-height: 19.36px;
        font-size: 16px;
        font-weight: 400;
        color: #9D9C9C;
    }
    
    .area-prof-post-time img {
        width: 16px;
        height: 16px;
        margin-right: 8px;
    }
    
    .area-prof-description p {
        margin: 0;
    }
    
    .yotu-pagination {
        display: flex;
        justify-content: center;
        margin-top: 20px;
        gap: 8px;
    }

    .yotu-pagination ul {
        display: flex;
        list-style: none;
        padding: 0;
        gap: 4px;
    }

    .yotu-pagination li {
        margin: 0;
    }

    .yotu-pagination a,
    .yotu-pagination span {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        font-size: 16px;
        color: #6E6E6E;
        background-color: transparent;
        border-radius: 8px;
        text-decoration: none;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    .yotu-pagination a:hover {
        background-color: #785CED;
        color: #fff;
    }

    .yotu-pagination .current {
        font-weight: bold;
        color: #fff;
        background-color: #785CED;
        border-radius: 8px;
        transition: background-color 0.3s ease;
    }

    .yotu-pagination .prev, .yotu-pagination .next {
        font-size: 16px;
        color: #6E6E6E;
        text-decoration: none;
        padding: 0 8px;
        width: auto;
    }

    .yotu-pagination .prev:hover, .yotu-pagination .next:hover {
        color: #785CED;
    }
    </style>
    <?php

    return ob_get_clean();
}
add_shortcode('yotu_area_profesionales', 'yotu_area_profesionales_shortcode');
?>
