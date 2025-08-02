<?php
// File: single-work_card.php

if (!defined('ABSPATH')) {
    exit;
}

function yotu_flatten_array($array) {
    $result = array();
    foreach ($array as $item) {
        if (is_array($item)) {
            $result = array_merge($result, yotu_flatten_array($item));
        } else {
            $result[] = $item;
        }
    }
    return $result;
}

function yotu_single_work_card_shortcode($atts) {
    global $post;

    if ('work_card' !== get_post_type($post)) {
        return '';
    }
    
    $latitude = get_post_meta($post->ID, 'latitude', true);
    $longitude = get_post_meta($post->ID, 'longitude', true);

    $categories = get_the_category($post->ID);

    if (empty($categories) || is_wp_error($categories)) {
        return '<p>Error: No category assigned to this service.</p>';
    }

    $category = $categories[0];
    $service_key = $category->slug;
    
    $post_time = get_the_time('U', $post->ID);
    $current_time = current_time('timestamp');
    $time_diff = human_time_diff($post_time, $current_time);
                        
    $plugin_dir = WP_PLUGIN_DIR . '/yotu-professional-marketplace-7/';
    $json_file_path = $plugin_dir . 'assets/data/' . $service_key . '.json';

    if (!file_exists($json_file_path)) {
        return '<p>Error: Configuration file for the selected service not found.</p>';
    }

    $json_content = file_get_contents($json_file_path);
    $service_config = json_decode($json_content, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        return '<p>Error: Invalid JSON configuration.</p>';
    }

    $work_card_data = get_post_meta($post->ID, 'work_card_data', true);
    if (!is_array($work_card_data)) {
        $work_card_data = array();
    }

    $description = isset($work_card_data['description_and_photos']) ? $work_card_data['description_and_photos'] : '';

    $photos = maybe_unserialize(get_post_meta($post->ID, 'uploaded_photos', true));

    $client_id = $post->post_author;
    $first_name = get_user_meta($client_id, 'first_name', true);
    $last_name = get_user_meta($client_id, 'last_name', true);
    $display_name = get_the_author_meta('display_name', $client_id);

    if (empty($display_name)) {
        if (!empty($first_name) || !empty($last_name)) {
            $display_name = trim($first_name . ' ' . $last_name);
        } else {
            $display_name = get_the_author_meta('user_login', $client_id);
        }
    }

    $whatsapp = get_user_meta($client_id, 'whatsapp', true);
    $email = get_the_author_meta('user_email', $client_id);
    $phone = get_user_meta($client_id, 'phone', true);

    $professionals_responded = get_post_meta($post->ID, 'work_card_responses', true);
    if (!$professionals_responded) {
        $professionals_responded = 0;
    }

    $current_user_id = get_current_user_id();
    $current_user = wp_get_current_user();
    $is_profesional = in_array('profesional', (array) $current_user->roles) || in_array('administrator', (array) $current_user->roles);

    // Отримуємо статус верифікації
    $is_verified = get_user_meta($current_user_id, 'documents_verified', true) == '1' ? true : false;

    $has_purchased = false;
    if ($is_profesional) {
        $purchased_connections = get_user_meta($current_user_id, 'purchased_connections', true);
        if (is_array($purchased_connections) && in_array($post->ID, $purchased_connections)) {
            $has_purchased = true;
        }
    }

    $responded_professionals = get_post_meta($post->ID, 'responded_professional', false);
    if (!is_array($responded_professionals)) {
        $responded_professionals = array();
    }
    $has_responded = in_array($current_user_id, $responded_professionals);


    ob_start();
    ?>

    <div class="work-card-single">
        <div class="left-column">
            <div class="client-info">
                <div class="single-card-name-verif">
                    <div class="single-card-name-left">
                        <h2><?php echo esc_html($display_name); ?> <?php echo esc_html(get_user_meta($client_id, 'profession', true)); ?></h2>
                    
                        <div class="single-post-time">
                            <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/icons/mingcute_calendar-fill.svg'); ?>" alt="Calendar Icon">
                            <span>
                                <?php echo sprintf(__('hace %s', 'text-domain'), $time_diff); ?>
                            </span>
                        </div>
                    </div>

                    <div>
                        <?php
                            // Перевірка верифікації телефону та email клієнта
                            $phone_verified = get_user_meta($client_id, 'phone_verified', true);
                            $email_verified = get_user_meta($client_id, 'email_verified', true);
        
                            if ($phone_verified && $email_verified) :
                        ?>
                            <p class="verified-status">Cliente verificado 
                                <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/material-symbols_check-circle.svg'); ?>" alt="Verified Icon" style="width:24px; height:auto; margin-left:8px;">
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="yotu-contact-details">
                    <p>
                        <img src="<?php echo plugin_dir_url(dirname(__FILE__, 2)) . 'assets/images/tabler_mail-filled.svg'; ?>" alt="Email Icon" style="width:24px; height:auto; margin-right:8px;">
                        <?php 
                            if ($has_purchased) {
                                echo esc_html($email);
                            } else {
                                echo esc_html(yotu_mask_email($email));
                            }
                        ?>
                    </p>
                    <p>
                        <img src="<?php echo plugin_dir_url(dirname(__FILE__, 2)) . 'assets/images/ph_phone-fill.svg'; ?>" alt="Phone Icon" style="width:24px; height:auto; margin-right:8px;">
                        <?php 
                            if ($has_purchased) {
                                echo esc_html($phone);
                            } else {
                                echo esc_html(yotu_mask_phone($phone));
                            }
                        ?>
                    </p>
                </div>

                <?php if ($whatsapp): ?>
                    <p><strong>Acepta WhatsApp:</strong> &#x1F4F1; Acepta WhatsApp</p>
                <?php endif; ?>
            </div>

            <div class="additional-info">
                <h3>Información:</h3>
                <?php
                    if (isset($service_config['steps']) && is_array($service_config['steps'])) {
                        foreach ($service_config['steps'] as $step) {
                            if (empty(trim($step['step_title'])) || 
                                (isset($step['type']) && $step['type'] === 'radio' && isset($step['name']) && $step['name'] === 'skip_step')) {
                                continue;
                            }

                            if (in_array($step['type'], array('info', 'final'))) {
                                continue;
                            }

                            $meta_key = $step['name'];
                            $meta_value = isset($work_card_data[$meta_key]) ? $work_card_data[$meta_key] : '';

                            if (empty($meta_value)) {
                                continue;
                            }

                            if ($step['type'] === 'checkbox') {
                                if (is_array($meta_value)) {
                                    $flat_meta_value = yotu_flatten_array($meta_value);
                                    $meta_value = implode(', ', $flat_meta_value);
                                } else {
                                    $unserialized = maybe_unserialize($meta_value);
                                    if (is_array($unserialized)) {
                                        $flat_meta_value = yotu_flatten_array($unserialized);
                                        $meta_value = implode(', ', $flat_meta_value);
                                    }
                                }
                            }

                            if ($step['type'] === 'radio') {
                                if (!empty($meta_value)) {
                                    $meta_value = sanitize_text_field($meta_value);
                                } else {
                                    continue;
                                }
                            }

                            if ($step['type'] === 'text_and_photos') {
                                continue;
                            }

                            if (empty($meta_value)) {
                                continue;
                            }

                            echo '<p><strong>' . esc_html($step['step_title']) . ':</strong> <span>' . esc_html($meta_value) . '</span></p>';

                        }
                    }
                ?>
            </div>

            <?php if (!empty($description)): ?>
                <div class="work-card-description">
                    <h3>Descripción</h3>
                    <p><?php echo esc_html($description); ?></p>
                </div>
            <?php endif; ?>


            <div class="photos">
                <h3>Foto</h3>
                <?php 
                    if (!empty($photos) && is_array($photos)):
                        $unique_photos = array_unique($photos);
                ?>
                    <div class="photo-gallery">
                        <?php foreach ($unique_photos as $photo_id): ?>
                            <?php 
                                $photo_url = wp_get_attachment_url($photo_id);
                                if ($photo_url):
                            ?>
                                <a href="<?php echo esc_url($photo_url); ?>" data-lightbox="work_card_gallery">
                                    <img src="<?php echo esc_url($photo_url); ?>" alt="foto" width="100">
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php 
                    else:
                ?>
                    <p>No se han subido fotos.</p>
                <?php endif; ?>

                <?php if (!empty($latitude) && !empty($longitude)) : ?>
                    <div id="mapid" style="width: 100%; height: 225px;"></div>
                    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
                    <script>
                        var mymap = L.map('mapid').setView([<?php echo esc_js($latitude); ?>, <?php echo esc_js($longitude); ?>], 13);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '&copy; OpenStreetMap contributors'
                        }).addTo(mymap);
                        L.marker([<?php echo esc_js($latitude); ?>, <?php echo esc_js($longitude); ?>]).addTo(mymap);
                    </script>
                <?php else : ?>
                    <p>No se ha proporcionado ubicación.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="right-column">
            <h2><?php the_title(); ?></h2>
            
            <?php if ($is_profesional): ?>
                <p><strong class="single_coste">Coste:</strong> <span class="cost"> 15.00 €</span></p>
            <?php endif; ?>

            <p><strong class="single_respondieron">Profesionales que respondieron:</strong> <span class="professionals_responded"><?php echo esc_html($professionals_responded); ?></span></p>


            <?php if ($is_profesional): ?>
                <?php 
                    $has_responded = in_array($current_user_id, $responded_professionals);
                ?>
                <?php if ($has_responded): ?>
                    <p>Ya has respondido a esta oferta. Por favor, contacta con el cliente en el <a href="<?php echo esc_url(add_query_arg(array('user_id' => $client_id, 'work_card_id' => $post->ID), get_permalink(get_page_by_path('chat')))); ?>">chat</a>.</p>
                <?php else: ?>
                    <form id="price-form" class="price-form" action="#" method="post">
                        <?php wp_nonce_field('yotu_send_proposal_nonce', 'nonce'); ?>
                        <label for="pricing_option">¿Cuál es tu precio aproximado?</label>
                        <div class="radio-group">
                            <label>
                                <input type="radio" name="pricing_option" value="fixed_price">
                                <span class="custom-radio"></span>
                                Precio fijo
                            </label>
                            <label>
                                <input type="radio" name="pricing_option" value="hourly_price">
                                <span class="custom-radio"></span>
                                Precio por hora
                            </label>
                            <label>
                                <input type="radio" name="pricing_option" value="price_range">
                                <span class="custom-radio"></span>
                                Rango de precios
                            </label>
                            <label>
                                <input type="radio" name="pricing_option" value="need_info">
                                <span class="custom-radio"></span>
                                Necesito más información
                            </label>
                        </div>

                        <!-- Поле для одиночної ціни -->
                        <span class="single_price_input" id="single_price_input">
                            <label for="price_input">Indica el precio de tu trabajo</label>
                            <input type="number" name="price_input" id="price_input" placeholder="0.00" class="form-control">
                        </span>

                        <!-- Поля для діапазону цін -->
                        <span class="single_price_input" id="price_range_inputs" style="display:none;">
                            <label for="min_price_input">Precio mínimo</label>
                            <input type="number" name="min_price_input" id="min_price_input" placeholder="mínimo" class="form-control">
                            
                            <label for="max_price_input">Precio máximo</label>
                            <input type="number" name="max_price_input" id="max_price_input" placeholder="máximo" class="form-control">
                        </span>
                        
                        <label for="message_to_client">Escribe o edita un mensaje para el profesional (opcional)</label>
                        <textarea name="message_to_client" id="message_to_client" class="form-control" rows="5"></textarea>

                        <button type="submit" class="submit-button">Enviar y pagar</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    
    
    <div id="purchase-modal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2>Confirmar Compra</h2>
            <p>¿Estás seguro de que deseas comprar el contacto de <?php echo esc_html($display_name); ?>?</p>
            <button id="confirm-purchase" class="confirm-btn">Confirmar</button>
            <button id="cancel-purchase" class="cancel-btn">Cancelar</button>
        </div>
    </div>
   
    <!-- Спливаюче вікно для верифікації -->
    <div id="verification-popup" class="verification-popup">
        <div class="popup-content">
            <span class="close-button">&times;</span>
            <p>
                No puedes responder a los trabajos de los clientes hasta que verifiques tu cuenta.
                Ve a la <a href="/verification/" style="color: #785CED;">página de verificación</a> para completar la verificación.
            </p>
        </div>
    </div>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>

    <script>
    var isUserVerified = <?php echo $is_verified ? 'true' : 'false'; ?>;

    jQuery(document).ready(function($) {
        var modal = $('#purchase-modal');
        var btn = $('.chat-button');
        var span = $('.close-button');
        var confirmBtn = $('#confirm-purchase');
        var cancelBtn = $('#cancel-purchase');

        btn.on('click', function(e) {
            e.preventDefault();
            modal.show();
        });

        span.on('click', function() {
            modal.hide();
        });

        $(window).on('click', function(event) {
            if ($(event.target).is(modal)) {
                modal.hide();
            }
        });

        confirmBtn.on('click', function() {
            var clientId = <?php echo intval($client_id); ?>;
            var postId = <?php echo intval($post->ID); ?>;

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'yotu_purchase_contact',
                    client_id: clientId,
                    post_id: postId,
                    nonce: '<?php echo wp_create_nonce('yotu_purchase_contact_nonce'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        alert('Contacto comprado exitosamente.');
                        modal.hide();
                        var currentCount = parseInt($('.professionals_responded').text());
                        $('.professionals_responded').text(currentCount + 1);
                    } else {
                        alert('Error: ' + response.data);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    alert('Ha ocurrido un error. Por favor, intenta de nuevo.');
                }
            });
        });

        cancelBtn.on('click', function() {
            modal.hide();
        });

        // Перемикач між одиночною ціною та діапазоном цін
        $('input[name="pricing_option"]').on('change', function() {
            var selectedOption = $(this).val();
            if (selectedOption === 'price_range') {
                $('#single_price_input').hide();
                $('#price_range_inputs').show();
            } else if (selectedOption === 'need_info') {
                $('#single_price_input').hide();
                $('#price_range_inputs').hide();
            } else {
                $('#single_price_input').show();
                $('#price_range_inputs').hide();
            }
        });

        $('#price-form').on('submit', function(e) {
            if (!isUserVerified) {
                e.preventDefault();
                $('#verification-popup').addClass('show');
                return;
            }

            e.preventDefault();
            
            // Блокуємо кнопку, щоб уникнути повторних кліків
            var submitButton = $(this).find('.submit-button');
            submitButton.prop('disabled', true);

            var pricingOption = $('input[name="pricing_option"]:checked').val();
            var messageToClient = $('#message_to_client').val();

            var data = {
                action: 'yotu_send_proposal',
                post_id: '<?php echo $post->ID; ?>',
                client_id: '<?php echo $client_id; ?>',
                pricing_option: pricingOption,
                message_to_client: messageToClient,
                nonce: '<?php echo wp_create_nonce('yotu_send_proposal_nonce'); ?>'
            };

            // Додати ціни до даних в залежності від обраної опції
            if (pricingOption === 'price_range') {
                var minPrice = $('#min_price_input').val();
                var maxPrice = $('#max_price_input').val();

                // Валідація полів
                if (!minPrice || !maxPrice) {
                    alert('Por favor, indica tanto el precio mínimo como el máximo.');
                    submitButton.prop('disabled', false);
                    return;
                }

                data.min_price_input = minPrice;
                data.max_price_input = maxPrice;
            } else if (pricingOption === 'need_info') {
                // Немає додаткових дій
            } else {
                var priceInput = $('#price_input').val();

                if (!priceInput) {
                    alert('Por favor, indica el precio de tu trabajo.');
                    submitButton.prop('disabled', false);
                    return;
                }

                data.price_input = priceInput;
            }

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: data,
                success: function(response) {
                    if (response.success) {
                        // Оновлюємо кількість відгуків на сторінці
                        $('.professionals_responded').text(response.data.responses);
                        window.location.href = response.data.chat_url;
                    } else {
                        alert('Error: ' + response.data.message);
                        submitButton.prop('disabled', false);
                    }
                },
                error: function() {
                    alert('Error al enviar la propuesta.');
                    submitButton.prop('disabled', false);
                }
            });
        });

        // Закриваємо спливаюче вікно верифікації
        $('.verification-popup .close-button').on('click', function() {
            $('#verification-popup').removeClass('show');
        });
    });
    </script>

    <style>
    .work-card-single {
        width: 100% !important;
        display: flex;
        gap: 20px;
        margin-top: 40px;
    }
    /*.left-column, .right-column {
        width: 48%;
    }*/
    
    .left-column {
        width: 71.3%;
        border-radius: 32px;
    }
    .client-info, .work-card-description, .photos, .map-location, .additional-info {
        margin-bottom: 20px;
    }
    
    
    .single-card-name-left {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }
    
    .additional-info p {
        display: flex;
        flex-direction: column;
        word-break: break-word;
    }
    
    .single-post-time {
        display: flex;
        gap: 8px;
        padding-bottom: 16px;
        align-items: center;
    }
    
    .single-post-time img {
        width: 18px;
        height: 18px;
    }
    
    .single_price_input {
        display: flex;
        flex-direction: row-reverse;
        justify-content: space-between;
        align-items: baseline;
        position: relative;
    }
    
    .single_price_input label[for="price_input"],
    .single_price_input label[for="min_price_input"],
    .single_price_input label[for="max_price_input"] {
        font-size: 18px;
        font-weight: 400;
        color: #424242;
    }
    
    .single_price_input input {
        max-width: 379px;
        border: 0;
        background: #fff;
        height: 54px;
        padding: 16px 24px;
        position: relative;
    }
    
    .single_price_input input:before {
        content: url('/wp-content/uploads/2024/11/ic_round-euro.svg');
        position: absolute;
        right: 0px;
        top: 50%;
        transform: translateY(-50%);
        width: 16px;
        height: 16px;
        filter: invert(31%) sepia(71%) saturate(6248%) hue-rotate(101deg) brightness(95%) contrast(104%);
    }


    .right-column #price-form #message_to_client {
        border: 0;
        border-radius: 16px;
    }
    
    .additional-info span {
        color: #868686;
        font-size: 16px;
        font-weight: 400;
        line-height: 19.36px;
        padding-top: 5px;
    }
    
    .additional-info h3 {
        color: #2E2E2E;
        font-size: 24px;
        font-weight: 500;
        line-height: 29px;
    }
    
    .work-card-single .photos h3 {
        color: #2E2E2E;
        font-size: 24px !important;
        font-weight: 500;
        line-height: 29px;
    }
    
    .yotu-contact-details p {
        color: #707070;
        font-size: 24px;
        font-weight: 400;
        line-height: 29px;
    }
    
    .client-info p {
        display: flex;
    }
    .verified-icon {
        color: green;
    }
    .photo-gallery a {
        display: inline-block;
        margin-right: 10px;
        margin-bottom: 10px;
    }
    .photo-gallery img {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 5px;
    }
    .map-container iframe {
        width: 100%;
        height: 300px;
    }
    .price-form {
        margin-top: 20px;
    }
    .radio-group label {
        display: block;
        margin-bottom: 10px;
    }
    .submit-button {
        margin-top: 20px;
        padding: 10px 20px;
        background-color: green;
        color: white;
        border: none;
        cursor: pointer;
    }
    
    .right-column #price-form .submit-button {
        border-radius: 68px;
    }
    
    .right-column #price-form label[for="pricing_option"],
    label[for="price_input"],
    label[for="message_to_client"],
    label[for="min_price_input"],
    label[for="max_price_input"] {
        color: #707070;
        font-size: 24px;
        font-weight: 600;
        line-height: 29px;
    }

    .right-column .price-form .radio-group label {
        position: relative;
        display: flex;
        align-items: center;
        font-size: 16px;
        cursor: pointer;
        color: #333;
        padding-left: 32px;
        margin-bottom: 10px;
    }
    
    .right-column .price-form .radio-group input[type="radio"] {
        display: none !important;
    }
    
    .right-column .price-form .radio-group .custom-radio {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        border: 2px solid #785CED;
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        background-color: #fff;
        transition: all 0.3s ease;
    }
    
    .right-column .price-form .radio-group input[type="radio"]:checked + .custom-radio {
        background-color: #785CED;
        box-shadow: inset 0 0 0 2.5px white;
    }
    
    .right-column .price-form .radio-group label:hover .custom-radio {
        
    }
    .right-column .price-form .radio-group label {
        border: 0px;
    }

    
    .submit-button:hover {
        background-color: darkgreen;
    }
    .single-card-name-verif {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        
    }

    .chat-button {
        display: inline-block;
        margin-top: 20px;
        padding: 10px 20px;
        background-color: #459AD4;
        color: white;
        text-decoration: none;
        border-radius: 5px;
        cursor: pointer;
    }
    .chat-button:hover {
        background-color: #357BA1;
    }
    
    .work-card-single .left-column {
        background: #F5F5F5;
        padding: 32px;
    }
    
    .work-card-single .left-column {
        margin: 0px;
    }
    
    .work-card-single .right-column {
        background: #F5F5F5;
        padding: 32px;
        border-radius: 32px;
    }

    .work-card-single .right-column h2{
        text-align: left;
        color: #459AD4;
        font-size: 24px;
        font-weight: 600;
        line-height: 29.05px;
    }

    .single-card-name-verif h2 {
        color: #78B757;
        font-size: 32px;
        font-weight: 600;
        line-height: 38px;
    }
    
    .work-card-single .right-column {
        width: 98%;
        
    }

    @media (max-width: 768px) {
        .work-card-single {
            flex-direction: column;
            gap: 15px;
        }
        .left-column, .right-column {
            width: 100%;
            padding: 20px;
        }
    }

    .modal {
        display: none;
        position: fixed; 
        z-index: 1000; 
        left: 0;
        top: 0;
        width: 100%; 
        height: 100%; 
        overflow: auto; 
        background-color: rgba(0,0,0,0.5);
    }
    
    .right-column .single_coste {
        color: #707070;
        font-size: 24px;
        font-weight: 600;
        line-height: 29.05px;
    }
    
    .right-column .cost {
        color: #78B757;
        font-size: 24px;
        font-weight: 600;
        line-height: 29.05px;
    }
    
    .right-column .single_respondieron {
        color: #999999;
        font-size: 16px;
        font-weight: 400;
        line-height: 19px;
    }

    .modal-content {
        background-color: #fefefe;
        margin: 15% auto; 
        padding: 20px;
        border: 1px solid #888;
        width: 80%; 
        max-width: 500px;
        border-radius: 10px;
        text-align: center;
    }

    .close-button {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }

    .close-button:hover,
    .close-button:focus {
        color: black;
        text-decoration: none;
    }

    .confirm-btn {
        background-color: #28a745;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        margin-right: 10px;
    }

    .cancel-btn {
        background-color: #dc3545;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }

.verification-popup {
    display: none;
    position: fixed;
    top: 20%;
    right: -400px;
    width: 300px;
    background-color: #e5bebede;
    border: 1px solid #ddd;
    box-shadow: -2px 2px 10px rgba(0,0,0,0.1);
    z-index: 1000;
    transition: right 0.3s ease;
    border-radius: 10px;
}

.verification-popup.show {
    display: block; /* Add this line */
    right: 20px;
}


    .verification-popup .popup-content {
        padding: 20px;
        position: relative;
    }

    .verification-popup .close-button {
        position: absolute;
        top: 10px;
        right: 15px;
        font-size: 20px;
        cursor: pointer;
    }

    .verification-popup p {
        font-size: 16px;
        color: #333;
    }

    .verification-popup a {
        color: #459AD4;
        text-decoration: underline;
    }
    </style>

    <?php
    return ob_get_clean();
}
add_shortcode('yotu_single_work_card', 'yotu_single_work_card_shortcode');

// Визначення PHP функцій поза <script> тегами
if (!function_exists('yotu_mask_phone')) {
    function yotu_mask_phone($phone) {
        if (strlen($phone) < 6) {
            return str_repeat('x', strlen($phone));
        }
        return substr($phone, 0, 3) . ' xxx xxx';
    }
}

if (!function_exists('yotu_mask_email')) {
    function yotu_mask_email($email) {
        $parts = explode('@', $email);
        if (count($parts) != 2) {
            return str_repeat('x', strlen($email));
        }
        $name = $parts[0];
        $domain = $parts[1];
        if (strlen($name) <= 3) {
            $masked_name = str_repeat('x', strlen($name));
        } else {
            $masked_name = substr($name, 0, 3) . str_repeat('x', strlen($name) - 3);
        }
        return $masked_name . '@' . $domain;
    }
}

function yotu_purchase_contact_ajax_handler() {
    check_ajax_referer('yotu_purchase_contact_nonce', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error('No tienes permiso para realizar esta acción.');
    }

    $current_user = wp_get_current_user();
    $user_id = $current_user->ID;

    $client_id = isset($_POST['client_id']) ? intval($_POST['client_id']) : 0;
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

    if (!$client_id || !$post_id) {
        wp_send_json_error('Datos inválidos.');
    }

    $purchased_connections = get_user_meta($user_id, 'purchased_connections', true);
    if (!is_array($purchased_connections)) {
        $purchased_connections = array();
    }

    if (!in_array($post_id, $purchased_connections)) {
        $purchased_connections[] = $post_id;
        update_user_meta($user_id, 'purchased_connections', $purchased_connections);
        update_post_meta($post_id, 'purchased_connection_' . $user_id, true);
    }

    wp_send_json_success('Contacto comprado exitosamente.');
}
add_action('wp_ajax_yotu_purchase_contact', 'yotu_purchase_contact_ajax_handler');

function yotu_send_proposal_ajax_handler() {
    check_ajax_referer('yotu_send_proposal_nonce', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'No tienes permiso para realizar esta acción.'));
    }

    $current_user = wp_get_current_user();
    $user_id = $current_user->ID;

    // Перевірка верифікації професіонала
    $is_verified = get_user_meta($user_id, 'documents_verified', true);
    if ($is_verified != '1') {
        wp_send_json_error(array('message' => 'No puedes responder a los trabajos de los clientes hasta que verifiques tu cuenta.'));
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $client_id = isset($_POST['client_id']) ? intval($_POST['client_id']) : 0;
    $pricing_option = isset($_POST['pricing_option']) ? sanitize_text_field($_POST['pricing_option']) : '';
    $price_input = isset($_POST['price_input']) ? sanitize_text_field($_POST['price_input']) : '';
    $min_price_input = isset($_POST['min_price_input']) ? sanitize_text_field($_POST['min_price_input']) : '';
    $max_price_input = isset($_POST['max_price_input']) ? sanitize_text_field($_POST['max_price_input']) : '';
    $message_to_client = isset($_POST['message_to_client']) ? sanitize_textarea_field($_POST['message_to_client']) : '';

    if (!$post_id || !$client_id) {
        wp_send_json_error(array('message' => 'Datos inválidos.'));
    }

    // Check if user has already responded
    $responded_professionals = get_post_meta($post_id, 'responded_professional', false);
    if (in_array($user_id, $responded_professionals)) {
        wp_send_json_error(array('message' => 'Ya has enviado una propuesta para esta oferta.'));
    }
    
    // Payment processing
    $user_connects = get_user_meta($user_id, 'connects', true);
    $user_connects = empty($user_connects) ? 0 : intval($user_connects);

    $payment_success = false;

    if ($user_connects > 0) {
        $user_connects--;
        update_user_meta($user_id, 'connects', $user_connects);
        $payment_success = true;
    } else {
        if (function_exists('woo_wallet')) {
            $wallet_balance = woo_wallet()->wallet->get_wallet_balance($user_id, 'edit');
            $amount_debit = 15;
            if ($wallet_balance > $amount_debit) {
                woo_wallet()->wallet->debit($user_id, $amount_debit, 'work card');
                $payment_success = true;
            } else {
                wp_send_json_error(array('message' => 'No hay fondos suficientes (conexiones o dinero) en su cuenta para realizar esta acción.'));
            }
        } else {
            wp_send_json_error(array('message' => 'El sistema de wallet no está disponible.'));
        }
    }
    
    if ($payment_success) {

        // Increase "Profesionales que respondieron" counter
        $professionals_responded = get_post_meta($post_id, 'work_card_responses', true);
        if (!$professionals_responded) {
            $professionals_responded = 0;
        }
        $professionals_responded++;
        update_post_meta($post_id, 'work_card_responses', $professionals_responded);
    
        // Add individual meta for each responded professional
        add_post_meta($post_id, 'responded_professional', $user_id);
    
        // Add to purchased connections
        $purchased_connections = get_user_meta($user_id, 'purchased_connections', true);
        if (!is_array($purchased_connections)) {
            $purchased_connections = array();
        }
        if (!in_array($post_id, $purchased_connections)) {
            $purchased_connections[] = $post_id;
            update_user_meta($user_id, 'purchased_connections', $purchased_connections);
            update_post_meta($post_id, 'purchased_connection_' . $user_id, true);
        }

        // Додаємо до purchased contacts
        $purchased_contacts = get_user_meta($user_id, 'purchased_contacts', true);
        if (!is_array($purchased_contacts)) {
            $purchased_contacts = array();
        }
        if (!in_array($client_id, $purchased_contacts)) {
            $purchased_contacts[] = $client_id;
            update_user_meta($user_id, 'purchased_contacts', $purchased_contacts);
        }
    
        // Create message
        global $wpdb;
        $table_name = $wpdb->prefix . 'chat_messages';
    
        if ($pricing_option === 'need_info') {
            $message_content = "El profesional te ha enviado una propuesta:\n\n";
            $message_content .= "¿Cuál es tu precio aproximado?: El profesional necesita más información sobre tu oferta.\n";
            if (!empty($message_to_client)) {
                $message_content .= "Mensaje: " . $message_to_client . "\n";
            }
            $message_content .= "\nEsta propuesta está relacionada con la tarjeta de trabajo #" . $post_id;
        } else {
            $message_content = "El profesional te ha enviado una propuesta:\n\n";
            $message_content .= "¿Cuál es tu precio aproximado?: " . ($pricing_option === 'price_range' ? 'Rango de precios' : ucfirst(str_replace('_', ' ', $pricing_option))) . "\n";

            if ($pricing_option === 'price_range') {
                $message_content .= "Precio mínimo: " . $min_price_input . " €\n";
                $message_content .= "Precio máximo: " . $max_price_input . " €\n";
            } else {
                $message_content .= "Indica el precio de tu trabajo: " . $price_input . " €\n";
            }

            if (!empty($message_to_client)) {
                $message_content .= "Mensaje: " . $message_to_client . "\n";
            }
            $message_content .= "\nEsta propuesta está relacionada con la tarjeta de trabajo #" . $post_id;
        }

        $inserted = $wpdb->insert($table_name, array(
            'sender_id' => $user_id,
            'receiver_id' => $client_id,
            'work_card_id' => $post_id,
            'message' => $message_content,
            'created_at' => current_time('mysql'),
            'is_read' => 0,
            'message_type' => 'proposal'
        ));

        if ($inserted === false) {
            wp_send_json_error(array('message' => 'Error al guardar el mensaje: ' . $wpdb->last_error));
        }

        // Update order status to "En la discusión"
        update_post_meta($post_id, 'order_status', 'En la discusión');

        // Send chat URL and updated responses count
        $chat_page = get_page_by_path('chat');
        if ($chat_page) {
            $chat_page_url = get_permalink($chat_page->ID);
            $chat_url = add_query_arg(array(
                'user_id' => $client_id,
                'work_card_id' => $post_id
            ), $chat_page_url);
        } else {
            $chat_url = '#';
        }

        wp_send_json_success(array('chat_url' => $chat_url, 'responses' => $professionals_responded));
    }
}
add_action('wp_ajax_yotu_send_proposal', 'yotu_send_proposal_ajax_handler');

?>
