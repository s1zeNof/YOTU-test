<?php
if (!defined('ABSPATH')) {
    exit;
}

function yotu_ordenes_single($work_card_id) {
    $work_card = get_post($work_card_id);

    if (!$work_card || $work_card->post_type !== 'work_card') {
        return '<p>Помилка: Картка не знайдена.</p>';
    }

    // Fetch metadata
    $client_id = $work_card->post_author;
    $display_name = get_the_author_meta('display_name', $client_id);
    $email = get_the_author_meta('user_email', $client_id);
    $phone = get_user_meta($client_id, 'phone', true);
    $whatsapp = get_user_meta($client_id, 'whatsapp', true);
    $phone_verified = get_user_meta($client_id, 'phone_verified', true);
    $email_verified = get_user_meta($client_id, 'email_verified', true);

    $description = get_post_meta($work_card_id, 'description_and_photos', true);
    $photos = maybe_unserialize(get_post_meta($work_card_id, 'uploaded_photos', true));
    $latitude = get_post_meta($work_card_id, 'latitude', true);
    $longitude = get_post_meta($work_card_id, 'longitude', true);

    ob_start();
    ?>

    <div class="ordenes-single-page">
        
        <a href="/ordenes" class="back-link-ver-todos">< Ver todos profesionales</a>
        
            <div class="orden-single-container">
        
        <!-- First Div -->
        <div class="orden-header">
            <div class="orden-header-left">
                <h2 class="orden-name"><?php echo esc_html($display_name); ?></h2>
                <?php if ($phone_verified && $email_verified) : ?>
                    <div class="area-prof-verified-single">
                            Cliente verificado
                            <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/material-symbols_check-circle.svg'); ?>" alt="Verified Icon" style="width:24px; height:auto; margin-left:8px;">
                        </div>
                <?php endif; ?>
                <a href="<?php echo esc_url(add_query_arg('work_card_id', $work_card_id, site_url('/chat'))); ?>" class="chat-button">Chat</a>
            </div>

            <div class="orden-header-right">
                <p>
                    <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/tabler_mail-filled.svg'); ?>" alt="Email Icon">
                    <?php echo esc_html($email); ?>
                </p>
                <p>
                    <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/ph_phone-fill.svg'); ?>" alt="Phone Icon">
                    <?php echo esc_html($phone); ?>
                </p>
                <?php if ($whatsapp) : ?>
                    <p>
                        <img src="<?php echo site_url('/wp-content/plugins/yotu-professional-marketplace-7/assets/images/logos_whatsapp-icon.svg'); ?>" alt="WhatsApp Icon">
                        Acepta WhatsApp
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Second Div -->
        <div class="orden-description">
            <h3>Descripción</h3>
            <p><?php echo esc_html($description); ?></p>
        </div>

        <!-- Third Div -->
        <div class="orden-photos">
            <h3>Foto</h3>
            <div class="photo-grid">
                <?php if ($photos && is_array($photos)) : ?>
                    <?php 
                    $total_photos = count($photos);
                    $visible_photos = array_slice($photos, 0, 4);
                    foreach ($visible_photos as $photo_id) : 
                    ?>
                        <a href="<?php echo wp_get_attachment_url($photo_id); ?>" data-lightbox="photos">
                            <img src="<?php echo wp_get_attachment_url($photo_id); ?>" alt="Foto">
                        </a>
                    <?php endforeach; ?>
                    <?php if ($total_photos > 5) : ?>
                        <div class="photo-extra">
                            <a href="<?php echo wp_get_attachment_url(end($photos)); ?>" data-lightbox="photos">
                                <span><?php echo ($total_photos - 4) . '+'; ?></span>
                            </a>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
                    <p>No se han subido fotos.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Fourth Div -->
        <div class="orden-map">
            
            <?php if (!empty($latitude) && !empty($longitude)) : ?>
                <div id="mapid" style="width: 100%; height: 300px;"></div>
                <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
                <script>
                    var mymap = L.map('mapid').setView([<?php echo $latitude; ?>, <?php echo $longitude; ?>], 13);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(mymap);
                    L.marker([<?php echo $latitude; ?>, <?php echo $longitude; ?>]).addTo(mymap);
                </script>
            <?php else : ?>
                <p>No se ha proporcionado ubicación.</p>
            <?php endif; ?>
        </div>

    </div>
        
    </div>

    <style>
        .orden-single-container {
            max-width: 1280px;
            margin: 0 auto;
            
            color: #707070;
            background: #F5F5F5;
            padding: 32px;
            border-radius: 32px;
        }
        
        .area-prof-verified-single {
            display: flex;
        }

        .orden-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            flex-wrap: wrap;

        }

        .orden-header-left {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            flex-direction: column;
            flex: 1;
        }

        .orden-header-right p {
            display: flex;
            align-items: center;
            font-size: 24px;
            font-weight: 400;
            line-height: 29.05px;
            margin: 10px 0;
            
        }
        
        .orden-header-right img {
            padding-right: 16px;
        }
        
        .orden-header-right  {
            flex: 1;
        }

        .orden-name {
            color: #78B757;
            font-size: 32px;
            font-weight: 600;
            line-height: 26.73px;
            margin: 0;
        }

        .orden-header-left .verified-badge {
            
            color: #707070;
            
            
            font-size: 18px;
            font-weight: 400;
            line-height: 21.78px;
        }

        .orden-header-left .chat-button {
            background-color: #459AD4;
            color: white;
            padding: 8px 55px;
            border-radius: 68px;
            font-size: 18px;
            font-weight: 400;
            text-decoration: none;
            max-width: 179px;
            
        }

        .orden-description {
            margin-top: 20px;
            margin-bottom: 32px;
        }
        
        .orden-description h3 {
            font-size: 24px;
            font-weight: 500;
            line-height: 29.05px;
            color: #2E2E2E;
        }
        
        .orden-description p {
            font-size: 18px;
            font-weight: 400;
            line-height: 25.2px;
            color: #707070;
        }
        
        .orden-photos h3 {
            font-size: 24px;
            font-weight: 500;
            line-height: 29.05px;
            color: #2E2E2E;
        }

        .orden-photos .photo-grid {
            display: flex;
            gap: 10px;
        }

        .photo-grid img {
            width: 216px;
            height: 216px;
            object-fit: cover;
            border-radius: 8px;
        }

        .photo-extra {
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, 0.5);
            color: white;
            font-size: 18px;
            width: 100px;
            height: 100px;
            border-radius: 8px;
        }
        
        .back-link-ver-todos {
            color: #78B55A;
            font-weight: bold;
            text-decoration: none;
            margin-bottom: 20px;
            display: inline-block;
        }

        .orden-map {
            margin-top: 20px;
        }
    </style>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>

    <?php
    return ob_get_clean();
}


