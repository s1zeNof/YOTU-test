<?php
// File: subscription-payments.php

if (!defined('ABSPATH')) {
    exit;
}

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

function yotu_subscription_shortcode() {
    $product_ids = yotu_get_subscription_product_ids();
    
    ob_start();
    ?>
    <div id="yotu-subscription-container">
        <div class="yotu-tabs">
            <button class="yotu-tab active" data-tab="recargas">Recargas y suscripciones</button>
            <button class="yotu-tab" data-tab="suscripciones">Mis suscripciones</button>
        </div>
        
        <!-- Вміст вкладки "Recargas y suscripciones" -->
        <div id="recargas" class="yotu-tab-content active">
            <div class="recarga_saldo_field">   
                <h3>Recarga tu saldo</h3>
                <div class="saldo_field_btn">
                    <input type="number" id="yotu-recharge-amount" placeholder="Cantidad en euros" style="flex: 1; padding: 10px; border: none; background-color: #fff; border-radius: 5px; margin-right: 10px;">
                    <button type="submit" id="yotu-recharge-button" style="background-color: #4CAF50; color: white; border: none; padding: 10px 20px; border-radius: 5px;">Recargar</button>
                </div>
            </div>

            <h2>Ahorre dinero eligiendo la mejor suscripción para usted.</h2>
            <div class="subscription-plans">
                <div class="plan">
                    <h3>Suscripción básica</h3>
                    <p class="price">50€/mes</p>
                    <ul>
                        <li>3 contactos al mes</li>
                        <li>1 día de publicidad de su perfil</li>
                    </ul>
                    <button class="subscribe-button" data-product-id="<?php echo esc_attr($product_ids['basic']); ?>">Selecciona</button>
                </div>
                <div class="plan popular">
                    <h3>Suscripción profesional</h3>
                    <p class="price">90€/mes</p>
                    <ul>
                        <li>7 contactos al mes</li>
                        <li>3 días de publicidad de su perfil</li>
                    </ul>
                    <button class="subscribe-button" data-product-id="<?php echo esc_attr($product_ids['pro']); ?>">Selecciona</button>
                </div>
                <div class="plan">
                    <h3>Suscripción Premium</h3>
                    <p class="price">170€/mes</p>
                    <ul>
                        <li>15 contactos al мес</li>
                        <li>5 días de publicidad de su профіль</li>
                    </ul>
                    <button class="subscribe-button" data-product-id="<?php echo esc_attr($product_ids['premium']); ?>">Selecciona</button>
                </div>
            </div>
        </div>
        
        <!-- Вміст вкладки "Mis suscripciones" -->
        <div id="suscripciones" class="yotu-tab-content">
            <?php
            // Використовуємо шорткод для відображення деталей підписок
            echo do_shortcode('[yotu_subscription_details]');
            ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_subscription', 'yotu_subscription_shortcode');

// Додаємо підписку в кошик і перенаправляємо на сторінку "plan"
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

        // Очищення кошика перед додаванням підписки
        WC()->cart->empty_cart();
        $added = WC()->cart->add_to_cart($product_id);

        if ($added) {
            // Формуємо URL для перенаправлення на сторінку /plan
            $redirect_url = site_url('/plan');  // Сторінка для плану

            // Передаємо URL на фронтенд для перенаправлення
            wp_send_json_success(array('redirect_url' => $redirect_url));
        } else {
            error_log("YOTU: Failed to add product to cart");
            wp_send_json_error('Failed to add product to cart');
        }
    }
}

add_action('wp_ajax_yotu_add_subscription_to_cart', 'yotu_add_subscription_to_cart');
add_action('wp_ajax_nopriv_yotu_add_subscription_to_cart', 'yotu_add_subscription_to_cart');
