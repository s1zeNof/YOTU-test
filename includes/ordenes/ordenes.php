<?php
if (!defined('ABSPATH')) {
    exit;
}

// Shortcode for the ORDERS page
function yotu_ordenes_shortcode() {
    // Перевірка, чи передано ID картки у параметрах URL
    if (isset($_GET['work_card_id']) && is_numeric($_GET['work_card_id'])) {
        // Якщо є ID картки, відображаємо контент детальної картки
        $work_card_id = intval($_GET['work_card_id']);
        return yotu_ordenes_single($work_card_id); // Виклик функції для відображення деталей картки
    }

    ob_start();

    // Handle status change before any output
    if (isset($_GET['order_id']) && isset($_GET['new_status'])) {
        $current_user = wp_get_current_user();
        $current_user_id = $current_user->ID;
        $user_roles = $current_user->roles;
        $is_profesional = in_array('profesional', $user_roles);
        $is_client = in_array('cliente', $user_roles);

        $order_id = intval($_GET['order_id']);
        $new_status = sanitize_text_field($_GET['new_status']);

        // Check if current user has permission to change the status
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

    // Get the current user
    $current_user = wp_get_current_user();
    $current_user_id = $current_user->ID;
    $user_roles = $current_user->roles;
    $is_profesional = in_array('profesional', $user_roles);
    $is_client = in_array('cliente', $user_roles);

    // Get the current status from GET parameter or default to "En la discusión"
    $current_status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'En la discusión';

    // Array of statuses for the tabs
    $statuses = array(
        'En la discusión' => 'En la discusión',
        'Aprobado' => 'Aprobado',
        'Rechazado' => 'Rechazado',
        'Finalizado' => 'Finalizado'
    );

    ?>
    <div class="ordenes-container">
        <div class="ordenes-tabs">
            <?php foreach ($statuses as $status_key => $status_label): ?>
                <a href="<?php echo esc_url(add_query_arg('status', $status_key)); ?>" class="ordenes-tab <?php echo ($current_status === $status_key) ? 'active' : ''; ?>">
                    <?php echo esc_html($status_label); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="ordenes-list">
            <?php
            // Fetch work cards (orders) based on the current status
            if ($is_profesional) {
                // For professionals, get work cards they have responded to
                $args = array(
                    'post_type' => 'work_card',
                    'post_status' => 'publish',
                    'posts_per_page' => -1,
                    'meta_query' => array(
                        'relation' => 'AND',
                        array(
                            'key' => 'order_status',
                            'value' => $current_status,
                            'compare' => '='
                        ),
                        array(
                            'key' => 'responded_professional',
                            'value' => $current_user_id,
                            'compare' => '='
                        )
                    ),
                );
            } else if ($is_client) {
                // For clients, get work cards they have created
                $args = array(
                    'post_type' => 'work_card',
                    'post_status' => 'publish',
                    'meta_key' => 'order_status',
                    'meta_value' => $current_status,
                    'author' => $current_user_id,
                    'posts_per_page' => -1
                );
            } else {
                $args = array(); // No permissions, empty query
            }

            if (!empty($args)) {
                $work_cards = get_posts($args);

                if ($work_cards) {
                    foreach ($work_cards as $work_card) {
                        $work_card_id = $work_card->ID;

                        // Get meta data
                        $category = get_the_category($work_card_id);
                        $category_name = isset($category[0]) ? $category[0]->name : 'Sin categoría';


                        $postal_code = get_post_meta($work_card_id, 'postal_code', true);
                        $city = get_post_meta($work_card_id, 'city', true);
                        $location = $postal_code . ', ' . $city;

                        $description = get_post_meta($work_card_id, 'description_and_photos', true);
                        $client_comments = get_post_meta($work_card_id, 'client_comments', true);
                        $client_name = get_user_meta($work_card->post_author, 'first_name', true);
                        $client_email = get_the_author_meta('user_email', $work_card->post_author);
                        $client_phone = get_user_meta($work_card->post_author, 'phone', true);
                        $whatsapp = get_user_meta($work_card->post_author, 'whatsapp', true);
                        $verified = get_user_meta($work_card->post_author, 'phone_verified', true);
                        
                        $post_time = get_the_time('U', $work_card_id); // Час публікації картки у форматі Unix timestamp
                        $current_time = current_time('timestamp'); // Поточний час у форматі Unix timestamp
                        $time_diff = human_time_diff($post_time, $current_time);
                        


                        $professionals_responded = get_post_meta($work_card_id, 'work_card_responses', true);
                        if (!$professionals_responded) {
                            $professionals_responded = 0;
                        }

                        ?>
                        <div class="orden-item">
                            <div class="orden-info">
                                <span class="orden-info-title">
                                    
                                    <h3><a href="<?php echo esc_url(add_query_arg('work_card_id', $work_card_id)); ?>" class=""><?php echo esc_html($work_card->post_title); ?></a></h3>
                                    
                                    <hr>
                                    <p><strong></strong> <?php echo esc_html($category_name); ?></p>
                                </span>
                                <p>
    <img src="<?php echo plugins_url('yotu-professional-marketplace-7/assets/icons/mdi_location.svg'); ?>" alt="Ubicación Icon" style="width: 24px; height: auto; margin-right: 8px; vertical-align: middle;">
    <?php echo esc_html($location); ?>
</p>




                                <p><?php echo esc_html($description); ?></p>
                            </div>
                            <div class="orden-client-info">
                                <p><strong><?php echo esc_html($client_name); ?></strong></p>
                                
                                <div class="area-prof-post-time">
                                    <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/icons/mingcute_calendar-fill.svg'); ?>" alt="Calendar Icon">
                                    <span>
                                        <?php echo sprintf(__('hace %s', 'text-domain'), $time_diff); ?>
                                    </span>
                                </div>
                                <p>
                                    <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/tabler_mail-filled.svg'); ?>" alt="Email Icon" style="width:24px; height:auto; margin-right:8px;">
                                    <?php echo esc_html($client_email); ?>
                                </p>

                                <p>
                                    <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/ph_phone-fill.svg'); ?>" alt="Phone Icon" style="width:24px; height:auto; margin-right:8px;">
                                    <?php echo esc_html($client_phone); ?>
                                </p>

                                <?php if ($whatsapp) : ?>
                                        <p>
                                            <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/logos_whatsapp-icon.svg'); ?>" alt="WhatsApp Icon" style="width:24px; height:auto; margin-right:8px;">
                                            Acepta WhatsApp
                                        </p>
                                    <?php endif; ?>

                                <?php if ($verified): ?>
    <div class="orden-verified">
        Cliente verificado
        <img src="<?php echo plugins_url('yotu-professional-marketplace-7/assets/images/material-symbols_check-circle.svg'); ?>" alt="Verified Icon" style="width:24px; height:auto; margin-left:8px;">
    </div>
<?php endif; ?>

                            </div>

                            <div class="orden-info-btns">
                                <a href="<?php echo esc_url(add_query_arg('work_card_id', $work_card_id)); ?>" class="button">Ver detalles</a>
                                <a href="<?php echo esc_url(add_query_arg(array('user_id' => $work_card->post_author, 'work_card_id' => $work_card_id), get_permalink(get_page_by_path('chat')))); ?>" class="button">Chat</a>
                                <div class="orden-status-dropdown">
                                    <button class="dropdown-button"><?php echo esc_html($current_status); ?></button>
                                    <div class="dropdown-content">
                                        <?php foreach ($statuses as $status_key => $status_label): ?>
                                            <a href="<?php echo esc_url(add_query_arg(array('status' => $current_status, 'order_id' => $work_card_id, 'new_status' => $status_key))); ?>">
                                                <?php echo esc_html($status_label); ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    echo '<p>No hay órdenes en esta categoría.</p>';
                }
            } else {
                echo '<p>No tienes permisos para ver esta página.</p>';
            }
            ?>
        </div>
    </div>

    <style>
        .ordenes-container {
            font-family: Arial, sans-serif;
                display: flex;
                align-items: stretch;
                flex-direction: column;
        }
        .ordenes-tabs {
            display: flex;
            margin-bottom: 20px;
        }
        
        .ordenes-tabs a {
            width: 100%;
            text-align: center;
            border: none;
            border-radius: 8px;
            color: #999999;
            font-size: 18px;
            font-weight: 400;
            line-height: 21.78px;
        }
        
        .ordenes-tabs a:hover {
            background: #78B55A;
            color: #fff;
            transition: 0.3s;
        }
        
        .ordenes-tab {
            padding: 10px 20px;
            margin-right: 10px;
            border: 1px solid #ddd;
            background-color: #f8f8f8;
            text-decoration: none;
            color: #333;
            border-radius: 5px;
            cursor: pointer;
        }
        .ordenes-tab.active {
            background-color: #78B55A;
            color: #fff;
        }
        .orden-item {
            display: flex;
            justify-content: space-between;
            padding: 20px;
            
            border-radius: 10px;
            margin-bottom: 60px;
            background-color: #f5f5f5;
            width: 100%;
            box-sizing: border-box;
        }
        
        .orden-info-title h3 a {
            margin: 0;
            color: #459AD4 !important;    
            font-size: 24px;
            font-weight: 600;
        }
        
        .orden-info-title h3 {
            padding: 0;
    margin: 0;
    display: flex;
        }
        
       .orden-info-title p {
            margin: 0;
            color: #9D9C9C;
            font-size: 16px;
            font-weight: 400;
            line-height: 19.36px;
        }
        
        
        .orden-info-title {
            display: flex;
            gap: 0px 16px;
            flex-wrap: wrap;
        }
        
        .orden-info-title hr {
            background: #DFDFDF !important;
            width: 1px;
            height: auto;
            border: 0px;
        }
        
        .orden-info, .orden-client-info {
            flex: 1;
        }
        
        .orden-client-info p strong {
            color: #78B757;
            font-size: 24px;
            font-weight: 600;
            line-height: 29.05px;
        }

        .orden-info p {
            margin: 5px 0;
        }
        .orden-client-info {
            padding-left: 20px;
        }
        
        .orden-verified {
    display: flex;
    align-items: center;
    font-size: 18px;
    color: #707070;
    margin-top: 10px;
}

        

        
        .orden-client-info p {
            margin: 5px 0;
        }
        .button {
            display: inline-block;
            padding: 8px 12px;
            margin: 5px 0;
            background-color: #459AD4;
            color: #fff;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            text-align: center;
        }
        
        .orden-info-btns {
            position: relative;
            display: flex;
            flex-direction: column;
        }
        
        .orden-info-btns a {
            padding: 8px 24px;
            border-radius: 68px;
        }

        
        .orden-status-dropdown {
            position: absolute;
            right: 0px;
            bottom: 0px;
            width: 215px;
            transition: 0.3s;  
        }
        .dropdown-button {
            background-color: #459AD4;
            color: #fff;
            border: none;
            padding: 8px 12px;
            border-radius: 0px 0px 16px 16px;
            cursor: pointer;
            position: absolute;
            right: 0px;
            bottom: -60px;
            
            width: 215px;
            transition: 0.3s;
        }
        .dropdown-button:hover {
            background-color: #459AD4 !important;
        }
        .dropdown-content {
            display: none;
            position: absolute;
    top: 58px;
    /* left: -215px; */
    background-color: #459AD4;
    min-width: 160px;
    border: 1px solid #ddd;
    z-index: 1;
    border-radius: 16px;
    transition: 0.3s;
    border-top: 3px solid #fff;
    width: 215px;
    padding: 16px;
        }
        .dropdown-content a {
            transition: 0.3s;
            padding: 6px 18px;
            display: block;
            text-decoration: none;
            color: #fff;
            text-align: center;
        }
        .dropdown-content a:hover {
            background-color: #FFFFFF;
            color: #459AD4;
            border-radius: 8px;
        }
        .orden-status-dropdown:hover .dropdown-content {
            display: block;
        }
        
        .ordenes-list {
            padding-bottom: 50px;
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .orden-item {
                flex-direction: column;
            }
            .orden-client-info {
                padding-left: 0;
                margin-top: 20px;
            }
            .orden-status-dropdown {
                margin-top: 20px;
            }
        }
    </style>

    <?php
    return ob_get_clean();
}
add_shortcode('yotu_ordenes', 'yotu_ordenes_shortcode');
?>
