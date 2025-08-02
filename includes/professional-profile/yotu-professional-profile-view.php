<?php
// Перевіряємо професіонала та його роль у шорткоді
function yotu_professional_profile_view_shortcode() {
    ob_start();
    
    wp_enqueue_style('lightbox2', 'https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css');
    wp_enqueue_script('lightbox2', 'https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js', array('jquery'), null, true);
    
    // Отримуємо ім'я користувача з URL
    $professional_username = get_query_var('professional_username');
    
    // Перевіряємо, чи є ім'я користувача
    if ($professional_username) {
        // Шукаємо користувача за slug (user_nicename)
        $professional = get_user_by('slug', $professional_username);

        // Перевіряємо, чи існує користувач і чи має він роль "profesional"
        if ($professional && in_array('profesional', $professional->roles)) {
            // Отримуємо додаткові поля
            $company_name = get_user_meta($professional->ID, 'company_name', true); // Especifique el nombre que verán los clientes

            $profession = get_user_meta($professional->ID, 'profession', true);
            $address = get_user_meta($professional->ID, 'address', true);
            $verified = get_user_meta($professional->ID, 'is_verified', true);
            $profile_image_id = get_user_meta($professional->ID, 'profile_image', true);
            $profile_photo = $profile_image_id ? wp_get_attachment_url($profile_image_id) : plugin_dir_url(__FILE__) . 'assets/default-profile.png';

            // Отримуємо обрані міста без радіуса
            $selected_work_area = get_user_meta($professional->ID, 'selected_work_area', true);
            $cities = array();

            if ($selected_work_area) {
                $work_areas = json_decode($selected_work_area, true);
                foreach ($work_areas as $zone) {
                    if (isset($zone['city'])) {
                        $cities[] = sanitize_text_field($zone['city']);
                    }
                }
            }
            
            // Дані для переходу в чат
            $chat_url = home_url('/chat?user_id=' . $professional->ID);
            
            // Виводимо профіль професіонала
            ?>
            <div class="professional-profile-container">
                <div class="left-sidebar">
                    
                    <div class="profesional-single-info">
                        <img src="<?php echo esc_url($profile_photo); ?>" class="profile-photo">
                        <h2><?php echo esc_html($company_name); ?></h2>
                        <p><?php echo esc_html($profession); ?></p>
                    </div>
                    

                    
                    <p>
                        <img src="<?php echo plugin_dir_url(dirname(__DIR__)) . 'assets/icons/mdi_location.svg'; ?>" alt="Location Icon" style="width: 20px; height: auto; margin-right: 8px;">
                        <?php echo !empty($cities) ? implode(', ', $cities) : 'Localización no especificada'; ?>
                    </p>

                    <p>
                        <?php if ($verified): ?>
                            
                            <img src="<?php echo plugin_dir_url(dirname(__DIR__)) . 'assets/icons/lets-icons_check-fill.svg'; ?>" alt="Location Icon" style="width: 20px; height: auto; margin-right: 8px;">

                            <span class="verified">Profesional verificado</span>
                        <?php else: ?>
                            <span class="unverified">No verificado</span>
                        <?php endif; ?>
                    </p>

                    <a href="<?php echo esc_url($chat_url); ?>" class="send-message-btn">Enviar mensaje</a> <!-- Кнопка для чату -->
                    <!-- Переміщена кнопка "Deja tu opinión" -->
                    <?php
                    if (current_user_can('cliente')) {
                        $client_id = get_current_user_id(); // ID клієнта
                        $professional_id = $professional->ID; // ID професіонала

                        // Отримуємо всі work_card, створені клієнтом
                        $args = array(
                            'post_type'      => 'work_card',
                            'author'         => $client_id,
                            'posts_per_page' => -1,
                            'fields'         => 'ids', // Повертаємо тільки ID
                        );
                        $client_work_cards = get_posts($args);

                        $has_professional_responded = false;

                        // Перевіряємо, чи професіонал відгукнувся на будь-яку work_card клієнта
                        if (!empty($client_work_cards)) {
                            foreach ($client_work_cards as $work_card_id) {
                                $responded_professionals = get_post_meta($work_card_id, 'responded_professional', false);
                                if (in_array($professional_id, $responded_professionals)) {
                                    $has_professional_responded = true;
                                    break; // Професіонал відгукнувся, можемо зупинити перевірку
                                }
                            }
                        }

                        // Відображаємо кнопку, якщо професіонал відгукнувся на роботу клієнта
                        if ($has_professional_responded) {
                            ?>
                            <button id="yotu_review-leave-review-btn" class="yotu_review-leave-review-btn">Deja tu opinión</button>
                            <?php
                        }
                    }
                    ?>
                </div>

                <div class="right-content">
                    <div class="tabs">
                        <button class="tab-button active" data-tab="inicio">Inicio</button>
                        <button class="tab-button" data-tab="opiniones">Opiniones</button>
                        <button class="tab-button" data-tab="fotos">Fotos</button>
                    </div>

                    <!-- Tab: Inicio -->
                    <div class="tab-content" id="inicio">
                        <!-- 1. Información sobre [назва] -->
                        <?php 
                        $profile_description = get_user_meta($professional->ID, 'profile_description', true);
                        ?>
                        <div class="info-sobre">
                            <h3>Información sobre <?php echo esc_html($company_name); ?></h3>
                            <?php if (!empty($profile_description)) : ?>
                                <p><?php echo nl2br(esc_html($profile_description)); ?></p>
                            <?php else : ?>
                                <p>El profesional aún no ha agregado una descripción.</p>
                            <?php endif; ?>
                        </div>

                        <!-- 2. Opiniones sobre [назва] -->
                        <div class="opiniones-sobre">
                            <h3>Opiniones sobre <?php echo esc_html($company_name); ?></h3>
                            <?php
                            // Отримання двох останніх відгуків
                            $reviews = get_user_meta($professional->ID, 'yotu_reviews', true);
                            $reviews = $reviews ? json_decode($reviews, true) : [];

                            // Перевірка, чи відгуки не порожні
                            if (!empty($reviews)) {
                                // Видаляємо некоректні дані
                                foreach ($reviews as $index => $review) {
                                    if (!isset($review['date']) || strtotime($review['date']) === false) {
                                        unset($reviews[$index]);
                                    }
                                }

                                // Сортуємо відгуки за датою
                                usort($reviews, function ($a, $b) {
                                    return strtotime($b['date']) - strtotime($a['date']);
                                });

                                // Беремо лише перші два відгуки
                                $latest_reviews = array_slice($reviews, 0, 2);

                                foreach ($latest_reviews as $review) : ?>
                                    <div class="review-item">
                                        <div class="review-left">
                                            <?php
                                            // Отримуємо ID фото профілю користувача
                                            $profile_image_id = get_user_meta($review['user_id'], 'profile_image', true);
                                            if ($profile_image_id) {
                                                $avatar_url = wp_get_attachment_image_url($profile_image_id, 'thumbnail');
                                            } else {
                                                // URL до стандартного фото, якщо користувач не завантажив своє
                                                $avatar_url = plugin_dir_url(__FILE__) . 'assets/default-profile.png';
                                            }
                                            ?>
                                            <img src="<?php echo esc_url($avatar_url); ?>" alt="User Avatar" class="review-avatar">
                                        </div>

                                        <div class="review-middle">
                                            <span class="reviewer-name"><?php echo esc_html($review['name']); ?></span>
                                            <div class="stars">
                                                <?php for ($i = 1; $i <= 5; $i++) : ?>
                                                    <svg class="star <?php echo $i <= $review['rating'] ? 'filled' : 'unfilled'; ?>" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                                        <path d="M12 .587l3.668 7.57L24 9.423l-6 5.848L19.335 24 12 20.056 4.665 24 6 15.271 0 9.423l8.332-1.266z"/>
                                                    </svg>
                                                <?php endfor; ?>
                                            </div>
                                            <p class="review-comment"><?php echo esc_html($review['comment']); ?></p>
                                        </div>
                                        <div class="review-right">
                                            <!-- час публікування тут -->
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <a href="#" class="ver-todas-opiniones" data-tab="opiniones">Ver todas opiniones</a>
                            <?php } else {
                                echo '<p>No hay opiniones disponibles.</p>';
                            } ?>
                        </div>

                        <!-- 3. Fotos de [назва] -->
<div class="fotos-sobre">
    <h3>Fotos de <?php echo esc_html($company_name); ?></h3>
    <div class="photo-gallery">
        <?php
        // Отримуємо до 4 фото портфоліо
        $photo_ids = get_user_meta($professional->ID, 'portfolio_photos', true);
        if (is_array($photo_ids) && !empty($photo_ids)) {
            $photo_ids = array_slice($photo_ids, 0, 4); // Лише перші 4 фото
            foreach ($photo_ids as $photo_id) {
                $photo_url = wp_get_attachment_url($photo_id);
                if ($photo_url) {
                    echo '<div class="photo-item">';
                    // Додаємо посилання з атрибутом data-lightbox
                    echo '<a href="' . esc_url($photo_url) . '" data-lightbox="inicio-portfolio">';
                    echo '<img src="' . esc_url($photo_url) . '" alt="Foto de portfolio">';
                    echo '</a>';
                    echo '</div>';
                }
            }
        } else {
            echo '<p>No hay fotos disponibles.</p>';
        }
        ?>
    </div>
    <?php echo '<a href="#" class="ver-todas-fotos" data-tab="fotos">Ver todas fotos</a>'; ?>
</div>
                    </div>

                    <!-- Tab: Opiniones -->
                    <div class="tab-content" id="opiniones" style="display: none;">
                        <?php
                        $professional_id = $professional->ID;
                        require_once plugin_dir_path(__FILE__) . 'yotu-professional-reviews.php';
                        yotu_display_reviews($professional_id);
                        ?>
                    </div>

                    <!-- Tab: Fotos -->
<div class="tab-content" id="fotos" style="display: none;">
    <h3>Fotos de <?php echo esc_html($company_name); ?></h3>
    <!-- Виведення фото -->
    <div class="photo-gallery-single">
        <?php
        $photo_ids = get_user_meta($professional->ID, 'portfolio_photos', true);
        if (is_array($photo_ids) && !empty($photo_ids)) {
            foreach ($photo_ids as $photo_id) {
                $photo_url = wp_get_attachment_url($photo_id);
                if ($photo_url) {
                    echo '<div class="yotu-photo-item" data-photo-id="' . esc_attr($photo_id) . '">';
                    // Додаємо посилання з атрибутом data-lightbox
                    echo '<a href="' . esc_url($photo_url) . '" data-lightbox="portfolio">';
                    echo '<img src="' . esc_url($photo_url) . '" alt="Foto de portfolio" class="yotu-portfolio-photo">';
                    echo '</a>';
                    echo '</div>';
                }
            }
        } else {
            echo '<p>No hay fotos disponibles.</p>';
        }
        ?>
    </div>
</div>
                </div>
                
                <!-- Модальне вікно для залишення відгуку -->
                <?php if (current_user_can('cliente')) : ?>
                    <div id="yotu_review-form-modal" class="yotu_review-modal">
                        <div class="yotu_review-modal-content">
                            <span class="yotu_review-close-btn">&times;</span>
                            <h3>Deja tu opinión</h3>
                            <form id="yotu_review-form" method="POST">
                                <input type="hidden" name="professional_id" value="<?php echo esc_attr($professional_id); ?>">
                                
                                <!-- Star Rating -->
                                <div class="yotu_review-rating-container">
                                    <label>1. Evaluar el servicio</label>
                                    <div class="yotu_review-star-rating">
                                        <?php
                                        // Load the SVG content
                                        $star_svg_path = plugin_dir_path(dirname(__DIR__)) . 'assets/icons/iconamoon_star-light.svg';
                                        $star_svg_content = file_get_contents($star_svg_path);
                                        for ($i = 1; $i <= 5; $i++) :
                                            ?>
                                            <span class="yotu_review-star-icon" data-value="<?php echo $i; ?>">
                                                <?php echo $star_svg_content; ?>
                                            </span>
                                        <?php endfor; ?>
                                        <input type="hidden" id="yotu_review-rating-input" name="rating" required>
                                    </div>
                                </div>
                                
                                <!-- Textarea for review -->
                                <div class="yotu_review-comment">
                                    <label for="yotu_review-comment">2. Deja tu opinión</label>
                                    <textarea id="yotu_review-comment" name="comment" placeholder="Escribe tu opinión aquí..." required></textarea>
                                </div>
                                
                                <!-- Submit button -->
                                <button type="submit" name="submit_review" class="yotu_review-submit-review-btn">Publicar comentarios</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- CSS -->
            <style>
                .professional-profile-container {
                    display: flex;
                    background-color: #ffffffff !important;
                }
                
                .professional-profile-container .left-sidebar{
                    flex: 1;
                }

                .left-sidebar {
                    width: auto;
                    background-color: #f5f5f5;
                    padding: 20px;
                    border-radius: 10px;
                    margin-right: 20px;
                    border-radius: 16px;
                }

                .profile-photo {
                    width: 150px;
                    height: 150px;
                    border-radius: 50%;
                    margin-bottom: 20px;
                }
                .yotu_review-star-icon svg path {
                    stroke: #00000000;
                }

                .verified {
                    color: #707070;
                    font-weight: 400;
                }

                .unverified {
                    color: red;
                    font-weight: bold;
                }

                .send-message-btn {
                    background-color: #459AD4;
                    color: white;
                    padding: 10px 20px;
                    border: none;
                    border-radius: 5px;
                    margin-top: 20px;
                    display: block;
                    text-align: center;
                    border-radius: 68px;
                }

                .right-content {
                    width: 70%;
                }

                .tabs {
                    display: flex;
                    justify-content: space-around;
                    margin-bottom: 20px;
                }
                
                .right-content .tabs {
                    gap: 16px;
                }

                .tab-button {
                    padding: 10px 20px;
                    border: none;
                    border-radius: 16px;
                    background-color: #f5f5f5;
                    cursor: pointer;
                    height: 54px !important;
                    font-weight: 600;
                }
                
                .tab-button:hover {
                    background: #459AD4 !important;
                }

                .tab-button.active {
                    background-color: #459AD4;
                    color: white;
                }

                .tab-content {
                    display: none;
                }

                .tab-content.active {
                    display: block;
                }
                
                .photo-gallery-single {
                    display: flex;
                    justify-content: space-between;
                    gap: 42px;
                    flex-wrap: wrap;
                }
                
                .photo-gallery-single .yotu-photo-item {
                    display: flex;
                }
                
                .photo-gallery-single .yotu-photo-item img {
                    width: 196px;
                    height: 196px;
                }

                .review, .photo-gallery-single img {
                    margin-bottom: 20px;
                }
                
                
                .right-content .tab-content {
                    background-color: #F5F5F5;
                    padding: 24px;
                    border-radius: 16px;
                }
                
                .right-content .tabs {
                    display: flex;
                    justify-content: space-around;
                    margin-bottom: 20px;
                    background: #f8f8f8;
                    padding: 14px 16px;
                    border-radius: 16px;
                }
                
                .profesional-single-info {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                }
                
                .profesional-single-info h2 {
                    color: #459AD4;
                }
                
                .professional-profile-container .left-sidebar p {
                    display: flex;
                    font-size: 18px !important;
                    font-weight: 400 !important;
                    line-height: 21.78px !important;
                    color: #707070 !important;
                }
                
                .professional-profile-container .left-sidebar p {
                    
                }
                
                .profesional-single-info span {
                    font-size: 18px !important;
                    font-weight: 400 !important;
                    line-height: 21.78px !important;
                    color: #707070 !important;
                }
                
                .profesional-single-info img {
                    border-radius: 100px;
                    width: 160px !important;
                    height: 160px;
                    object-fit: cover;
                }
                
                .fotos-sobre .photo-gallery {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 20px;
                }
                
                .opiniones-sobre .review-item, .tab-content #opiniones .review-item {
                    display: flex;
                    align-items: flex-start;
                    margin-bottom: 15px;
                    padding-bottom: 15px;
                    border-bottom: 1px solid #f0f0f0;
                }

                .review-left img {
                    width: 80px;
                    height: 80px;
                    border-radius: 50%;
                    margin-right: 15px;
                }

                .stars .star {
                    width: 16px;
                    height: 16px;
                    margin-right: 2px;
                    fill: #FFD700; /* Золотий для заповнених */
                }

                .stars .star.unfilled {
                    fill: #E0E0E0; /* Сірий для порожніх */
                }

                .photo-gallery .photo-item img {
                    width: 180px;
                    height: 180px;
                    border-radius: 8px;
                    object-fit: cover;
                }

                .ver-todas-opiniones, .ver-todas-fotos {
                    display: block;
                    margin-top: 10px;
                    color: #459AD4;
                    font-weight: bold;
                    text-align: right;
                    cursor: pointer;
                }
                .ver-todas-opiniones:hover, .ver-todas-fotos:hover {
                    text-decoration: underline;
                }
                
                        .yotu_delete_review_btn {
            padding: 6px 10px;
    border-radius: 10px;
    background: #459AD4;
    border: 0;
    color: #FFF;
    font-weight: 300 !important;
    font-size: 14px;
        }
                
            </style>

            <!-- JavaScript -->
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    // Tab switching logic
                    const tabButtons = document.querySelectorAll('.tab-button');
                    const tabContents = document.querySelectorAll('.tab-content');

                    tabButtons.forEach(button => {
                        button.addEventListener('click', function () {
                            const targetTab = this.getAttribute('data-tab');

                            // Remove active class from all buttons and add to the clicked one
                            tabButtons.forEach(btn => btn.classList.remove('active'));
                            this.classList.add('active');

                            // Show the corresponding tab content and hide others
                            tabContents.forEach(content => {
                                content.style.display = content.id === targetTab ? 'block' : 'none';
                            });
                        });
                    });

                    // Open the default tab
                    const defaultTab = document.querySelector('.tab-button[data-tab="inicio"]');
                    if (defaultTab) {
                        defaultTab.click();
                    }

                    // Modal logic for leaving a review
                    const stars = document.querySelectorAll('.yotu_review-star-icon');
                    const ratingInput = document.getElementById('yotu_review-rating-input');
                    const modal = document.getElementById('yotu_review-form-modal');
                    const leaveReviewBtn = document.getElementById('yotu_review-leave-review-btn');
                    const closeBtn = document.querySelector('.yotu_review-close-btn');

                    let selectedRating = 0;

                    // Highlight stars on hover and selection
                    stars.forEach(star => {
                        star.addEventListener('mouseenter', function () {
                            const value = this.getAttribute('data-value');
                            highlightStars(value);
                        });

                        star.addEventListener('mouseleave', function () {
                            highlightStars(selectedRating);
                        });

                        star.addEventListener('click', function () {
                            selectedRating = this.getAttribute('data-value');
                            ratingInput.value = selectedRating;
                            highlightStars(selectedRating);
                        });
                    });

                    function highlightStars(value) {
                        stars.forEach(star => {
                            const starValue = star.getAttribute('data-value');
                            if (starValue <= value) {
                                star.querySelector('svg').style.fill = '#FFDE31';
                            } else {
                                star.querySelector('svg').style.fill = '#CCCCCC';
                            }
                        });
                    }

                    // Open modal
                    if (leaveReviewBtn) {
                        leaveReviewBtn.addEventListener('click', () => {
                            modal.style.display = 'block';
                        });
                    }

                    // Close modal
                    if (closeBtn) {
                        closeBtn.addEventListener('click', () => {
                            modal.style.display = 'none';
                        });
                    }

                    window.addEventListener('click', (e) => {
                        if (e.target === modal) {
                            modal.style.display = 'none';
                        }
                    });

                    // Переходи за "Ver todas opiniones"
                    const opinionesLink = document.querySelector('.ver-todas-opiniones');
                    if (opinionesLink) {
                        opinionesLink.addEventListener('click', function (e) {
                            e.preventDefault();
                            const opinionesTab = document.querySelector('.tab-button[data-tab="opiniones"]');
                            if (opinionesTab) {
                                opinionesTab.click();
                            }
                        });
                    }

                    // Переходи за "Ver todas fotos"
                    const fotosLink = document.querySelector('.ver-todas-fotos');
                    if (fotosLink) {
                        fotosLink.addEventListener('click', function (e) {
                            e.preventDefault();
                            const fotosTab = document.querySelector('.tab-button[data-tab="fotos"]');
                            if (fotosTab) {
                                fotosTab.click();
                            }
                        });
                    }
                });
            </script>

            <?php
        } else {
            echo '<p>Професіонала не знайдено або профіль недоступний.</p>';
        }
    } else {
        echo '<p>Невірний URL або профіль не знайдено.</p>';
    }

    return ob_get_clean();
}
add_shortcode('yotu_professional_profile_view', 'yotu_professional_profile_view_shortcode');
?>
