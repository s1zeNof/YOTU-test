<?php
// File: plan-page.php
if (!session_id()) {
    session_start();
}

function yotu_plan_page_shortcode() {
    if (!is_user_logged_in() || !(current_user_can('profesional') || current_user_can('administrator'))) {
        return 'You must be logged in as a professional or administrator to access this page.';
    }

    // Отримуємо тип підписки та вартість з сесії
    $subscription_type = isset($_SESSION['yotu_subscription_type']) ? $_SESSION['yotu_subscription_type'] : 'basic';

    // Отримуємо ID товарів для планів
    $subscription_ids = yotu_get_subscription_product_ids();
    $product_id = isset($subscription_ids[$subscription_type]) ? $subscription_ids[$subscription_type] : 0;

    // Отримуємо продукт з WooCommerce
    $product = wc_get_product($product_id);
    $subscription_cost = $product ? floatval($product->get_price()) : 0; // Якщо продукт не знайдений, ціна буде 0.

    // Визначаємо деталі підписки
    $subscription_details = array(
        'basic' => array('name' => 'Básica', 'contacts' => 3, 'advertising_days' => 1),
        'professional' => array('name' => 'Profesional', 'contacts' => 7, 'advertising_days' => 3),
        'premium' => array('name' => 'Premium', 'contacts' => 15, 'advertising_days' => 5)
    );

    $current_plan = $subscription_details[$subscription_type];
    $user_id = get_current_user_id();

    // Отримуємо баланс користувача
    $current_balance = floatval(get_user_meta($user_id, 'yotu_balance', true));

    // Розраховуємо дату на місяць вперед
    $next_billing_date = date('d.m.Y', strtotime('+1 month'));

    ob_start();
    ?>
    <div id="yotu-plan-container">
        
        <form id="yotu-plan-form">
            <div class="form-group">
                <h3>Saldo</h3>
                <p id="saldo-amount"><?php echo number_format($current_balance, 2); ?> €</p>
                <p>Tras el pago, el importe especificado se cargará en su saldo.</p>
                <button type="submit" class="pay-button">Pagar</button>
            </div>

            <div class="service-details">
                <div class="service-details_head">
                    <h3>Servicios:</h3>
                    <ul>
                        <li>Suscripción <?php echo $current_plan['name']; ?></li>
                        <li><?php echo $current_plan['contacts']; ?> contactos al mes</li>
                        <li><?php echo $current_plan['advertising_days']; ?> día<?php echo $current_plan['advertising_days'] > 1 ? 's' : ''; ?> de publicidad de su perfil</li>
                    </ul>
                </div>
                <div class="important-info service-details_head">
                    <h4>¡Información importante!</h4>
                    <p>A partir del <?php echo $next_billing_date; ?>, se cargarán automáticamente en su tarjeta <?php echo number_format($subscription_cost, 2); ?> euros por abono.</p>
                </div>
                <div class="total">
                    <span>Total para pagar:</span>
                    <span id="total-amount" class="amount"><?php echo number_format($subscription_cost, 2); ?> €</span>
                </div>
            </div>
        </form>
    </div>
    <script>
        var yotuPlanData = {
            ajaxurl: '<?php echo esc_url(admin_url('admin-ajax.php')); ?>',
            nonce: '<?php echo wp_create_nonce('yotu-plan-nonce'); ?>',
            subscription_type: '<?php echo esc_js($subscription_type); ?>',
            subscription_cost: '<?php echo esc_js($subscription_cost); ?>'
        };
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_plan_page', 'yotu_plan_page_shortcode');

if (!function_exists('yotu_enqueue_plan_scripts')) {
    function yotu_enqueue_plan_scripts() {
        wp_enqueue_style('yotu-plan-css', plugin_dir_url(__FILE__) . 'css/plan-styles.css');
    }
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_plan_scripts');

if (!function_exists('yotu_process_plan_payment')) {
    function yotu_process_plan_payment() {

        check_ajax_referer('yotu-plan-nonce', 'nonce');

        if (!(current_user_can('profesional') || current_user_can('administrator'))) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        $subscription_type = sanitize_text_field($_POST['subscription_type']);
        $subscription_cost = floatval($_POST['subscription_cost']);
        $user_id = get_current_user_id();
        $current_balance = floatval(get_user_meta($user_id, 'yotu_balance', true));

        if ($current_balance < $subscription_cost) {
            wp_send_json_error('Insufficient balance');
            return;
        }

        try {
            // Знімаємо кошти з балансу користувача
            $new_balance = $current_balance - $subscription_cost;
            update_user_meta($user_id, 'yotu_balance', $new_balance);

            // Оновлюємо підписку користувача
            update_user_meta($user_id, 'yotu_subscription_plan', $subscription_type);
            $expiry_date = date('Y-m-d', strtotime('+1 month'));
            update_user_meta($user_id, 'yotu_subscription_expiry', $expiry_date);

            // Додаємо запис про транзакцію
            $transaction_id = wp_insert_post(array(
                'post_type' => 'yotu_transaction',
                'post_title' => "Plan purchase - $subscription_type",
                'post_status' => 'publish',
                'post_author' => $user_id,
            ));

            if ($transaction_id) {
                update_post_meta($transaction_id, 'amount', $subscription_cost);
                update_post_meta($transaction_id, 'type', 'plan_purchase');
                update_post_meta($transaction_id, 'plan', $subscription_type);
            }

            wp_send_json_success(array(
                'message' => 'Subscription successful',
                'subscription_plan' => $subscription_type,
                'subscription_expiry' => $expiry_date,
                'new_balance' => $new_balance
            ));

        } catch (Exception $e) {
            wp_send_json_error('Payment error: ' . $e->getMessage());
        }
    }
}
add_action('wp_ajax_yotu.process_plan_payment', 'yotu.process_plan_payment');
