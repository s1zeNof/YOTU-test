<?php
// File: recarga-page.php

if (!session_id()) {
    session_start();
}

function yotu_recarga_page_shortcode() {
    // Check if user is logged in and has the 'profesional' role
    if (!is_user_logged_in() || !(current_user_can('profesional') || current_user_can('administrator'))) {
        return 'You must be logged in as a professional or administrator to access this page.';
    }

    // Get the amount from the URL parameter
    $amount = isset($_GET['amount']) ? floatval($_GET['amount']) : 0;

    ob_start();
    ?>
    <div id="yotu-recarga-container">
        <h2>Finalizar el pago</h2>
        <form id="yotu-recarga-form">
            <div class="form-group">
                <label for="card-element">Tarjeta de crédito o débito</label>
                <div id="card-element">
                    <!-- Stripe Element will be inserted here -->
                </div>
                <div id="card-errors" role="alert"></div>
            </div>
            <div class="service-details">
                <h3>Servicios:</h3>
                <p id="recarga-amount">Recarga de <span></span> euros</p>
                <div class="total">
                    <span>Total para pagar:</span>
                    <span id="total-amount" class="amount"></span>
                </div>
            </div>
            <button type="submit" class="pay-button">Pagar</button>
        </form>
    </div>
    <script>
        var yotuRecargaData = {
            ajaxurl: "<?php echo esc_url(admin_url('admin-ajax.php')); ?>",
            nonce: <?php echo json_encode(wp_create_nonce('yotu-recarga-nonce')); ?>,
            stripePublicKey: 'pk_test_51Q2w1PGkEIjURh9Iw2x1dgk7ntCa7vRNf0SvZFFLAY1mBL4eK1FUgJj3iUrplSXeit5lndPrQzyV6o765AWzyPqR00eEFvfGxq'
        };
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_recarga_page', 'yotu_recarga_page_shortcode');

if (!function_exists('yotu_enqueue_recarga_scripts')) {
    function yotu_enqueue_recarga_scripts() {
        wp_enqueue_script('stripe-js', 'https://js.stripe.com/v3/', array(), null, true);
        wp_enqueue_script('yotu-recarga-js', plugin_dir_url(__FILE__) . 'js/recarga.js', array('jquery', 'stripe-js'), '1.0', true);
        wp_enqueue_style('yotu-recarga-css', plugin_dir_url(__FILE__) . 'css/recarga-styles.css');
    }
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_recarga_scripts');

// Виправлення синтаксису тут: заміна крапки на підкреслення у назві функції
if (!function_exists('yotu_process_recarga')) {
    function yotu_process_recarga() {
        check_ajax_referer('yotu-recarga-nonce', 'nonce');

        if (!(current_user_can('profesional') || current_user_can('administrator'))) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        \Stripe\Stripe::setApiKey('sk_test_51Q2w1PGkEIjURh9IaUBuorOf15UegbEpiNSdoHgLEEDwfQBlrqKdOYbYyMjgl3XnDFsxx1qFB9xieFOvzp1ChCnu007x2p6z0C');

        $amount = floatval($_POST['amount']);
        $token = sanitize_text_field($_POST['token']);

        try {
            $charge = \Stripe\Charge::create([
                'amount'   => $amount * 100,  // Сума в центах
                'currency' => 'eur',
                'source'   => $token,
                'description' => 'Recarga para profesional'
            ]);

            $user_id = get_current_user_id();
            $current_balance = floatval(get_user_meta($user_id, 'yotu_balance', true));
            $new_balance = $current_balance + $amount;
            update_user_meta($user_id, 'yotu_balance', $new_balance);

            wp_send_json_success(array('message' => 'Recarga successful', 'new_balance' => $new_balance));

        } catch (\Stripe\Exception\ApiErrorException $e) {
            wp_send_json_error('Payment error: ' . $e->getMessage());
        }
    }
}
add_action('wp_ajax_yotu_process_recarga', 'yotu_process_recarga');
