<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcode for displaying user's own work cards (Mis Solicitudes)
 */
function yotu_mis_solicitudes_shortcode() {
    // Перевірка, чи користувач увійшов в систему
    if (!is_user_logged_in()) {
        return 'Necesitas estar conectado para ver tus solicitudes.';
    }

    ob_start();

    // Отримуємо поточного користувача
    $current_user = wp_get_current_user();
    $current_user_id = $current_user->ID;

    // Отримуємо ролі користувача
    $user_roles = $current_user->roles;
    $is_cliente = in_array('cliente', $user_roles);

    // Перевіряємо, чи користувач має роль "cliente"
    if (!$is_cliente) {
        return 'Solo los clientes pueden ver sus solicitudes.';
    }

    // Отримуємо всі картки роботи, створені поточним користувачем
    $args = array(
        'post_type'      => 'work_card',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'author'         => $current_user_id,
    );

    $work_cards = get_posts($args);

    ?>
    <div class="mis-solicitudes-container">
        
        <div class="solicitudes-list">
            <?php
            if ($work_cards) {
                foreach ($work_cards as $work_card) {
                    $work_card_id = $work_card->ID;

                    // Отримуємо метадані
                    $work_card_data = get_post_meta($work_card_id, 'work_card_data', true);

                    // Отримуємо 'work_type'
                    $work_type = isset($work_card_data['work_type']) ? $work_card_data['work_type'] : '';

                    // Встановлюємо заголовок для відображення
                    $display_title = !empty($work_type) ? $work_type : $work_card->post_title;

                    // Отримуємо категорію (service)
                    $service_slug = isset($work_card_data['service']) ? $work_card_data['service'] : '';
                    $category = get_term_by('slug', $service_slug, 'category');
                    $category_name = $category ? $category->name : 'Sin categoría';

                    // Отримуємо поштовий код
                    $postal_code = isset($work_card_data['postal_code']) ? $work_card_data['postal_code'] : '';

                    // Отримуємо опис
                    $description = isset($work_card_data['description_and_photos']) ? $work_card_data['description_and_photos'] : '';

                    ?>
                    <div class="solicitud-item">
                        <div class="solicitud-info">
                            <div class="solicitud-info-title">
                                <!-- Додаємо посилання на Single page -->
                                <h3><a href="<?php echo get_permalink($work_card_id); ?>"><?php echo esc_html($display_title); ?></a></h3>
                                <hr>
                                <p><?php echo esc_html($category_name); ?></p>
                            </div>
                            <p>
                                <img src="<?php echo plugins_url('yotu-professional-marketplace-7/assets/icons/mdi_location.svg'); ?>" alt="Ubicación Icon" style="width: 24px; height: auto; margin-right: 8px; vertical-align: middle;">
                                <?php echo esc_html($postal_code); ?>
                            </p>
                            <p><?php echo esc_html($description); ?></p>
                            <!-- Додайте іншу інформацію за потребою -->
                        </div>
                        <hr style="height: auto;
    background: #D4D4D4;
    width: 1px;
    border: none;">
                        <div class="solicitud-actions">
                            <!-- Заміна кнопок на текст та кнопку, як ви просили -->
                            <p>Para acelerar el proceso, puedes buscar tú mismo un especialista y escribirle en el chat.</p>
                            <a href="/busqueda-de-profesionales/" class="button">Escribe a un especialista</a>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo '<p>No has creado ninguna solicitud.</p>';
            }
            ?>
        </div>
    </div>

    <style>
        .mis-solicitudes-container {
            font-family: Arial, sans-serif;
            display: flex;
            flex-direction: column;
        }

        .solicitudes-list {
            padding-bottom: 50px;
        }

        .solicitud-item {
            display: flex;
            justify-content: space-between;
            padding: 32px;
            border-radius: 32px;
            margin-bottom: 15px;
            background-color: #f5f5f5;
            width: 100%;
            box-sizing: border-box;
        }

        .solicitud-info {
            flex: 1;
        }

        .solicitud-info-title {
            display: flex;
            gap: 16px;
        }

        .solicitud-info-title h3 {
            margin: 0;
            color: #459AD4;
            font-size: 24px;
            font-weight: 600;
        }

        .solicitud-info-title h3 a {
            color: #459AD4;
            text-decoration: none;
        }

        .solicitud-info-title h3 a:hover {
            text-decoration: underline;
        }

        .solicitud-info-title p {
            margin: 0;
            color: #9D9C9C;
            font-size: 16px;
            font-weight: 400;
            line-height: 19.36px;
        }

        .solicitud-info-title hr {
            background: #DFDFDF;
            width: 1px;
            height: auto;
            border: 0px;
        }

        .solicitud-info p {
            margin: 5px 0;
        }

        .solicitud-actions {
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            margin-left: 20px;
            max-width: 439px;
        }

        .solicitud-actions p {
            margin-bottom: 10px;
            font-size: 16px;
            color: #333;
        }

        .solicitud-actions .button {
            display: inline-block;
            padding: 16px 32px;
            background-color: #fff;
            transition: 0.3s;
            color: #78B55A;
            border-radius: 68px;
            text-decoration: none;
            font-size: 16px;
            font-weight: 600;
            text-align: center;
        }
        
        .solicitud-actions .button:hover {
            color: #fff;
            background: #78B55A;
            transition: 0.3s;
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .solicitud-item {
                flex-direction: column;
            }
            .solicitud-actions {
                margin-left: 0;
                margin-top: 20px;
                align-items: stretch;
            }
        }
    </style>
    <?php

    return ob_get_clean();
}
add_shortcode('yotu_mis_solicitudes', 'yotu_mis_solicitudes_shortcode');
?>
