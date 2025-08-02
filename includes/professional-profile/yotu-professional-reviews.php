<?php
// Файл: yotu-professional-reviews.php

// Функція для відображення відгуків
function yotu_display_reviews($professional_id) {
    // Отримуємо збережені відгуки
    $reviews = get_user_meta($professional_id, 'yotu_reviews', true);
    $reviews = $reviews ? json_decode($reviews, true) : [];

    // Якщо відгуків немає
    if (empty($reviews)) {
        echo '<p>Aún no hay opiniones para este profesional.</p>';
        return;
    }

    // Обчислення середнього рейтингу
    $average_rating = array_sum(array_column($reviews, 'rating')) / count($reviews);

    // Відображення відгуків
    ?>
    <div class="reviews-container">
        <!-- Заголовок із середнім рейтингом -->
        <div class="reviews-header">
            <h3>Opiniones sobre <?php echo esc_html(get_user_meta($professional_id, 'business_name', true)); ?></h3>
            <div class="average-rating">
                <div class="stars">
                    <?php for ($i = 1; $i <= 5; $i++) : ?>
                        <svg class="star <?php echo $i <= round($average_rating) ? 'filled' : 'unfilled'; ?>" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                            <path d="M12 .587l3.668 7.57L24 9.423l-6 5.848L19.335 24 12 20.056 4.665 24 6 15.271 0 9.423l8.332-1.266z"/>
                        </svg>
                    <?php endfor; ?>
                </div>
                <span class="average-score"><?php echo number_format($average_rating, 1); ?></span>
                <span class="total-reviews">(<?php echo count($reviews); ?> opiniones)</span>
            </div>
        </div>

        <!-- Список відгуків -->
        <div class="reviews-list">
            <?php foreach ($reviews as $review) : ?>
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
                                <svg class="star <?php echo $i <= $review['rating'] ? 'filled' : 'unfilled'; ?>" width="16" height="16" viewBox="0 0 24 24">
                                    <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"></path>
                                </svg>
                            <?php endfor; ?>
                        </div>
                        <p class="review-comment"><?php echo esc_html($review['comment']); ?></p>
                    </div>
                    <div class="review-right">
                        <span class="review-date"><?php echo esc_html(yotu_time_ago_in_spanish($review['date'])); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

// Функція для відображення часу в іспанській мові
function yotu_time_ago_in_spanish($date_time) {
    $timestamp = strtotime($date_time);
    $current_time = current_time('timestamp');
    $time_diff = $current_time - $timestamp;

    if ($time_diff < MINUTE_IN_SECONDS) {
        return 'Hace un momento';
    } elseif ($time_diff < HOUR_IN_SECONDS) {
        $minutes = floor($time_diff / MINUTE_IN_SECONDS);
        return 'Hace ' . $minutes . ' minutos';
    } elseif ($time_diff < DAY_IN_SECONDS) {
        $hours = floor($time_diff / HOUR_IN_SECONDS);
        return 'Hace ' . $hours . ' horas';
    } elseif ($time_diff < WEEK_IN_SECONDS) {
        $days = floor($time_diff / DAY_IN_SECONDS);
        return 'Hace ' . $days . ' días';
    } else {
        return date_i18n('d.m.Y', $timestamp);
    }
}

// Додаємо CSS для відгуків
function yotu_reviews_styles() {
    ?>
    <style>
        /* Ваш CSS код для відгуків тут */
    </style>
    <?php
}
add_action('wp_head', 'yotu_reviews_styles');
?>
