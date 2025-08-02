<?php
// Переконуємося, що файл не доступний напряму
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// Шорткод для відображення 3 випадкових відгуків з рейтингом 4-5
function yotu_display_random_high_reviews() {
    // Отримуємо всіх професіоналів
    $professionals = get_users(array(
        'role' => 'profesional',
        'fields' => array('ID', 'display_name'),
    ));

    $all_reviews = array();

    foreach ($professionals as $professional) {
        $reviews = get_user_meta($professional->ID, 'yotu_reviews', true);
        $reviews = $reviews ? json_decode($reviews, true) : array();

        if (!empty($reviews)) {
            foreach ($reviews as $review) {
                if ($review['rating'] >= 4) {
                    $review['professional_id'] = $professional->ID;
                    $review['professional_name'] = $professional->display_name;
                    $all_reviews[] = $review;
                }
            }
        }
    }

    if (empty($all_reviews)) {
        return '<p>No hay opiniones disponibles.</p>';
    }

    // Перемішуємо та вибираємо 3 відгуки
    shuffle($all_reviews);
    $selected_reviews = array_slice($all_reviews, 0, 3);

    ob_start();

    // Виводимо відгуки у бажаному дизайні
    ?>
    <div class="home-reviews-container">
        <?php foreach ($selected_reviews as $review) : ?>
            <div class="home-review-item">
                <div class="review-header">
                    <span class="reviewer-name"><?php echo esc_html($review['name']); ?></span>
                    <div class="stars">
                        <?php for ($i = 1; $i <= 5; $i++) : ?>
                            <svg class="star <?php echo $i <= $review['rating'] ? 'filled' : 'unfilled'; ?>" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <path d="M12 .587l3.668 7.57L24 9.423l-6 5.848L19.335 24 12 20.056 4.665 24 6 15.271 0 9.423l8.332-1.266z"/>
                            </svg>
                        <?php endfor; ?>
                    </div>
                    <div class="review-meta">
                    <img src="<?php echo plugin_dir_url(__FILE__) . '../assets/icons/mdi_clock-outline.svg'; ?>" alt="Clock Icon" class="clock-icon">
                    <span class="review-date"><?php echo yotu_human_time_span(strtotime($review['date'])); ?></span>
                </div>
                </div>
                
                <p class="review-comment"><?php echo esc_html($review['comment']); ?></p>
                <div class="review-footer">
                    <div class="client-photo">
                        <?php
                        // Отримуємо фото клієнта
                        $client_profile_image_id = get_user_meta($review['user_id'], 'profile_image', true);
                        if ($client_profile_image_id) {
                            $client_photo_url = wp_get_attachment_url($client_profile_image_id);
                        } else {
                            // Стандартне фото
                            $client_photo_url = plugin_dir_url(__FILE__) . 'assets/default-profile.png';
                        }
                        ?>
                        <img src="<?php echo esc_url($client_photo_url); ?>" alt="Client Photo">
                    </div>
                    <div class="work-category">
                        <?php
                        // Виводимо категорію роботи
                        if (isset($review['work_category'])) {
                            echo '<span>' . esc_html($review['work_category']) . '</span>';
                        } else {
                            echo '<span>Categoría no especificada</span>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <style>
        /* Ваш CSS для оформлення відгуків */
        .home-reviews-container {
            display: flex;
            flex-direction: row;
            gap: 20px;
        }
        .home-review-item {
            background-color: #FFFFFF99;
            padding: 24px;
            border-radius: 16px;
            width: 411px;
            height: 398px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .review-header {
            display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-direction: column;
        }
        .reviewer-name {
            font-weight: 500;
            font-size: 24px;
            color: #78B757;
        }
        .home-review-item .stars {
            display: flex;
            gap: 8px;
        }
        .stars .star {
            width: 16px;
            height: 16px;
            fill: #FFD700; /* Золотий для заповнених */
            margin-left: 2px;
        }
        .stars .star.unfilled {
            fill: #E0E0E0; /* Сірий для порожніх */
        }
        .review-meta {
            display: flex;
            align-items: center;
            margin-top: 5px;
            margin-bottom: 10px;
        }
        .clock-icon {
            width: 16px;
            height: 16px;
            margin-right: 5px;
        }
        .review-date {
            font-size: 14px;
            color: #888;
        }
        
        
        selector {

            
        }
        
        
        
        .review-comment {
    font-size: 16px;
    margin-bottom: 10px;
    word-wrap: break-word;
    font-size: 24px;
    font-weight: 400;
    line-height: 29px;
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 4; /* Кількість рядків */
    overflow: hidden;
}

        
        .review-comment.clamped::after {
    content: "...";
}
        
        
        .review-footer {
            display: flex;
            align-items: center;
        }
        .client-photo img {
            width: 64px;
            height: 64px;
            object-fit: cover;
            border-radius: 68px;
        }
        .work-category {
            margin-left: 10px;
            font-size: 14px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
    </style>
    
    <script>
document.addEventListener('DOMContentLoaded', function () {
    const reviewComments = document.querySelectorAll('.review-comment');

    reviewComments.forEach(comment => {
        // Перевіряємо, чи текст обрізаний
        if (comment.scrollHeight > comment.clientHeight) {
            comment.classList.add('clamped');
        } else {
            comment.classList.remove('clamped');
        }
    });
});
</script>

    <?php

    return ob_get_clean();
}
add_shortcode('yotu_random_high_reviews', 'yotu_display_random_high_reviews');

// Функція для відображення часу у форматі "hace X horas"
function yotu_human_time_span($timestamp) {
    $time_diff = time() - $timestamp;

    if ($time_diff < MINUTE_IN_SECONDS) {
        return 'hace unos segundos';
    } elseif ($time_diff < HOUR_IN_SECONDS) {
        $minutes = round($time_diff / MINUTE_IN_SECONDS);
        return 'hace ' . $minutes . ' minutos';
    } elseif ($time_diff < DAY_IN_SECONDS) {
        $hours = round($time_diff / HOUR_IN_SECONDS);
        return 'hace ' . $hours . ' horas';
    } elseif ($time_diff < WEEK_IN_SECONDS) {
        $days = round($time_diff / DAY_IN_SECONDS);
        return 'hace ' . $days . ' días';
    } elseif ($time_diff < MONTH_IN_SECONDS) {
        $weeks = round($time_diff / WEEK_IN_SECONDS);
        return 'hace ' . $weeks . ' semanas';
    } else {
        $months = round($time_diff / MONTH_IN_SECONDS);
        return 'hace ' . $months . ' meses';
    }
}
