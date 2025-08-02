<?php
function yotu_tasks_shortcode() {
    ob_start();

    // Отримання всіх завдань
    $args = array(
        'post_type' => 'yotu_task',
        'posts_per_page' => -1,
    );
    $tasks = new WP_Query($args);

    ?>
    <div class="tasks-container">
        <?php if ($tasks->have_posts()) : ?>
            <?php while ($tasks->have_posts()) : $tasks->the_post(); ?>
                <div class="task-card">
                    <h3><?php the_title(); ?></h3>
                    <p><?php the_content(); ?></p>
                    <p><?php echo __('Location:', 'yotu') . ' ' . get_post_meta(get_the_ID(), 'location', true); ?></p>
                    <p><?php echo __('Posted by:', 'yotu') . ' ' . get_the_author(); ?></p>
                    <p>
                        <?php
                        $email = get_post_meta(get_the_ID(), 'contact_email', true);
                        $phone = get_post_meta(get_the_ID(), 'contact_phone', true);
                        $is_purchased = get_user_meta(get_current_user_id(), 'purchased_' . get_the_ID(), true);

                        if ($is_purchased) {
                            echo __('Email:', 'yotu') . ' ' . $email . '<br>';
                            echo __('Phone:', 'yotu') . ' ' . $phone;
                        } else {
                            echo __('Email:', 'yotu') . ' ' . mask_contact($email) . '<br>';
                            echo __('Phone:', 'yotu') . ' ' . mask_contact($phone);
                        }
                        ?>
                    </p>
                    <button class="buy-contact-button" data-task-id="<?php echo get_the_ID(); ?>"><?php echo __('Buy Contacts', 'yotu'); ?></button>
                </div>
            <?php endwhile; ?>
        <?php else : ?>
            <p><?php echo __('No tasks found.', 'yotu'); ?></p>
        <?php endif; ?>
    </div>

    <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('.buy-contact-button').on('click', function() {
                var taskId = $(this).data('task-id');

                $.ajax({
                    url: ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'yotu_buy_contact',
                        task_id: taskId
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Failed to purchase contacts. Please try again.');
                        }
                    }
                });
            });
        });
    </script>

    <?php

    return ob_get_clean();
}
add_shortcode('yotu_tasks', 'yotu_tasks_shortcode');
?>
