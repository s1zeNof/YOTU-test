<?php
// File: busqueda-de-profesionales.php

// Function to retrieve professionals with search and category filtering
function yotu_get_professionals($search = '', $category = '', $number = 9, $paged = 1) {
    $args = array(
        'role'    => 'profesional',
        'orderby' => 'user_nicename',
        'order'   => 'ASC',
        'number'  => $number,
        'paged'   => $paged,
        'meta_query' => array(),
    );

    if (!empty($search)) {
        // Search by 'services' meta field
        $args['meta_query'][] = array(
            'key'     => 'services',
            'value'   => $search,
            'compare' => 'LIKE',
        );
    }

    if (!empty($category)) {
        // Filter by meta field 'profession', matching the category name
        $args['meta_query'][] = array(
            'key'     => 'profession',
            'value'   => $category,
            'compare' => '=',
        );
    }

    $user_query = new WP_User_Query($args);
    return $user_query;
}

// Shortcode to display the professional search page
function yotu_busqueda_de_profesionales_shortcode() {
    ob_start();
    $search = isset($_GET['yotu_search']) ? sanitize_text_field($_GET['yotu_search']) : '';

    // Check if there is an active category
    if (is_category()) {
        $current_category = get_queried_object();
        $category_name = $current_category->name;
    } else {
        $category_name = '';
    }

    // Pagination parameters
    $paged = max(1, get_query_var('paged'), get_query_var('page'), isset($_GET['paged']) ? absint($_GET['paged']) : 1);

    $number = 9; // Number of professionals per page

    // For AJAX requests
    if (defined('DOING_AJAX') && DOING_AJAX) {
        $search = isset($_POST['yotu_search']) ? sanitize_text_field($_POST['yotu_search']) : '';
        $paged = isset($_POST['paged']) ? absint($_POST['paged']) : 1;
        $view_type = isset($_POST['view_type']) ? sanitize_text_field($_POST['view_type']) : 'grid';
    } else {
        $view_type = isset($_GET['view']) && $_GET['view'] == 'list' ? 'list' : 'grid';
    }

    $user_query = yotu_get_professionals($search, $category_name, $number, $paged);
    $professionals = $user_query->get_results();

    // Determine total number of pages
    $total_users = $user_query->get_total();
    $total_pages = ceil($total_users / $number);

    // Output starts here
    ?>
    <div class="yotu-search-container busqueda">
        <form class="yotu-search-bar" method="get">
            <input type="text" name="yotu_search" id="yotu_search" placeholder="¿Qué servicio necesita?" class="yotu-search-input" value="<?php echo esc_attr($search); ?>">
            <?php
            // If there is an active category, keep it in the form
            if (!empty($category_name)) {
                ?>
                <input type="hidden" name="cat" value="<?php echo esc_attr(get_queried_object_id()); ?>">
                <?php
            }
            ?>
            <button type="submit" class="yotu-search-button">Buscar</button>
        </form>
        <div class="view-toggle">
            <a href="<?php echo esc_url(add_query_arg('view', 'grid')); ?>" class="view-icon <?php echo $view_type == 'grid' ? 'active' : ''; ?>">
                <img src="<?php echo plugin_dir_url(__FILE__) . '../../assets/icons/' . ($view_type == 'grid' ? 'show_grid_active.svg' : 'show_grid.svg'); ?>" alt="Grid View">
            </a>
            <a href="<?php echo esc_url(add_query_arg('view', 'list')); ?>" class="view-icon <?php echo $view_type == 'list' ? 'active' : ''; ?>">
                <img src="<?php echo plugin_dir_url(__FILE__) . '../../assets/icons/' . ($view_type == 'list' ? 'show_list_active.svg' : 'show_list.svg'); ?>" alt="List View">
            </a>
        </div>

        <div id="yotu_professionals_container" class="yotu_professionals-container <?php echo $view_type; ?>">
            <?php
            if (!empty($professionals)) {
                foreach ($professionals as $professional) {
                    $user_id = $professional->ID;

                    // Get company name (Razón social)
                    $company_name = get_user_meta($user_id, 'company_name', true);

                    // Get profession
                    $profession = get_user_meta($user_id, 'profession', true);

                    // Get profile slug
                    $profile_slug = $professional->user_nicename;
                    $profile_url = home_url('/profesionales/' . $profile_slug);

                    // Get profile image from meta field
                    $profile_image_id = get_user_meta($user_id, 'profile_image', true);
                    $profile_image_url = wp_get_attachment_url($profile_image_id);

                    // If no uploaded image, use default avatar
                    if (!$profile_image_url) {
                        $profile_image_url = get_avatar_url($user_id, array('size' => 132));
                    }

                    // Get company description
                    $company_description = get_user_meta($user_id, 'company_description', true);

                    // Get portfolio photos
                    $photo_ids = get_user_meta($user_id, 'portfolio_photos', true);

                    // Get reviews
                    $reviews = get_user_meta($user_id, 'yotu_reviews', true);
                    $reviews = $reviews ? json_decode($reviews, true) : array();

                    // Calculate average rating and reviews count
                    $total_rating = 0;
                    $reviews_count = count($reviews);

                    if ($reviews_count > 0) {
                        foreach ($reviews as $review) {
                            $total_rating += intval($review['rating']);
                        }
                        $average_rating = $total_rating / $reviews_count;
                    } else {
                        $average_rating = 0;
                    }

                    ?>
                    <div class="yotu_professional-card">
                        <a href="<?php echo esc_url($profile_url); ?>" class="yotu_professional-link">
                            <?php if ($view_type == 'grid') { ?>
                                <div class="yotu_professional-info">
                                    <img src="<?php echo esc_url($profile_image_url); ?>" alt="<?php echo esc_attr($company_name); ?>" class="yotu_professional-image">
                                    <div class="yotu_professional-details">
                                        <h3><?php echo esc_html($company_name); ?></h3>
                                        <p><?php echo esc_html($profession); ?></p>

                                        <div class="yotu_professional-rating">
                                            <div class="yotu-stars">
                                                <?php
                                                for ($i = 1; $i <= 5; $i++) {
                                                    if ($i <= round($average_rating)) {
                                                        echo '<span class="yotu-star yotu-star-filled">★</span>';
                                                    } else {
                                                        echo '<span class="yotu-star">☆</span>';
                                                    }
                                                }
                                                ?>
                                            </div>
                                            <span class="yotu-reviews"><?php echo esc_html($reviews_count); ?> opiniones</span>
                                        </div>
                                    </div>
                                </div>
                            <?php } else { ?>
                                <div class="yotu_professional-list-item">
                                    <div class="yotu_professional-list-left">
                                        <img src="<?php echo esc_url($profile_image_url); ?>" alt="<?php echo esc_attr($company_name); ?>" class="yotu_professional-image">
                                        <div class="yotu_professional-details">
                                            <h3><?php echo esc_html($company_name); ?></h3>
                                            <p><?php echo esc_html($profession); ?></p>

                                            <div class="yotu_professional-rating">
                                                <div class="yotu-stars">
                                                    <?php
                                                    for ($i = 1; $i <= 5; $i++) {
                                                        if ($i <= round($average_rating)) {
                                                            echo '<span class="yotu-star yotu-star-filled">★</span>';
                                                        } else {
                                                            echo '<span class="yotu-star">☆</span>';
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                                <span class="yotu-reviews"><?php echo esc_html($reviews_count); ?> opiniones</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="yotu_professional-list-right">
                                        <div class="yotu_professional-list-right_description">
                                            <h4>Información sobre <?php echo esc_html($company_name); ?></h4>
                                            <p><?php echo esc_html($company_description ? $company_description : 'Descripción de la empresa no disponible.'); ?></p>
                                        </div>
                                        <div class="yotu_professional-photos">
                                            <h4>Fotos de <?php echo esc_html($company_name); ?></h4>
                                            <div class="yotu_professional-photos-box">
                                                <?php
                                                if (is_array($photo_ids) && !empty($photo_ids)) {
                                                    // Limit to first 2 photos
                                                    $limited_photo_ids = array_slice($photo_ids, 0, 2);
                                                    foreach ($limited_photo_ids as $photo_id) {
                                                        $photo_url = wp_get_attachment_url($photo_id);
                                                        if ($photo_url) {
                                                            echo '<div class="yotu-photo-item" data-photo-id="' . esc_attr($photo_id) . '">';
                                                            echo '<img src="' . esc_url($photo_url) . '" alt="Foto de portfolio" class="yotu-portfolio-photo">';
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
                                </div>
                            <?php } ?>
                        </a>
                        <?php
                        if (current_user_can('cliente')) {
                            ?>
                            <a href="<?php echo esc_url(home_url('/chat?user_id=' . $user_id)); ?>" class="yotu-message-button">Enviar mensaje</a>
                            <?php
                        }
                        ?>
                    </div>
                    <?php
                }
            } else {
                echo '<p>No se encontraron profesionales.</p>';
            }
            ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1) { ?>
    <div class="yotu-pagination">
        <?php
        $pagination_args = array(
            'base'      => esc_url_raw(add_query_arg('paged', '%#%')),
            'format'    => '',
            'current'   => max(1, $paged),
            'total'     => $total_pages,
            'prev_text' => __('← Previous', 'text-domain'),
            'next_text' => __('Next →', 'text-domain'),
            'type'      => 'list',
            'add_args'  => array(),
        );

        if (!empty($search)) {
            $pagination_args['add_args']['yotu_search'] = $search;
        }
        if (!empty($category_name)) {
            $pagination_args['add_args']['cat'] = get_queried_object_id();
        }
        if (!empty($view_type)) {
            $pagination_args['add_args']['view'] = $view_type;
        }

        echo paginate_links($pagination_args);
        ?>
    </div>
<?php } ?>

    </div>

    <!-- CSS -->
    <style>
    /* Префікс busqueda додається перед кожним селектором */

    .busqueda .yotu-pagination {
        display: flex;
        justify-content: center;
        margin-top: 20px;
        gap: 8px;
    }

    .busqueda .yotu-pagination ul {
        display: flex;
        list-style: none;
        padding: 0;
        gap: 4px;
    }

    .busqueda .yotu-pagination li {
        margin: 0;
    }

    .busqueda .yotu-pagination a,
    .busqueda .yotu-pagination span {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        font-size: 16px;
        color: #6E6E6E;
        background-color: transparent;
        border-radius: 8px;
        text-decoration: none;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    .busqueda .yotu-pagination a:hover {
        background-color: #785CED;
        color: #fff;
    }

    .busqueda .yotu-pagination .current {
        font-weight: bold;
        color: #fff;
        background-color: #785CED;
        border-radius: 8px;
        transition: background-color 0.3s ease;
    }

    .busqueda .yotu-pagination .prev, .busqueda .yotu-pagination .next {
        font-size: 16px;
        color: #6E6E6E;
        text-decoration: none;
        padding: 0 8px;
        width: auto;
    }

    .busqueda .yotu-pagination .prev:hover, .busqueda .yotu-pagination .next:hover {
        color: #785CED;
    }

    .busqueda .yotu-search-container {
        position: relative;
        background: transparent;
        padding: 20px;
    }
    .busqueda .yotu-search-bar {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
    }

    .busqueda .yotu-search-bar input {
        height: 61px;
        margin: 0;
        border: 1px solid #785CED;
        border-radius: 24px 0px 0px 24px !important;
        color: #949494;
        font-weight: 400;
        font-size: 24px;
    }

    .busqueda .grid .yotu_professional-details {
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    
    .busqueda .grid .yotu_professional-details h3 {
        color: #459AD4 !important;
    }

    .busqueda .yotu-search-bar button {
        height: 61px;
        border-radius: 0px 24px 24px 0px !important;
        width: 217px;
        background: #785CED !important;
        border: none;
        cursor: pointer;
    }
    .busqueda .yotu-search-input {
        flex-grow: 1;
        padding: 10px;
        margin-right: 10px;
    }
    .busqueda .yotu-search-button {
        padding: 10px 20px;
        font-size: 16px;
    }
    .busqueda .view-toggle {
        display: flex;
        align-items: center;
        padding-bottom: 30px;
    }
    .busqueda .view-toggle .view-icon {
        margin-left: 10px;
    }
    .busqueda .view-toggle .view-icon img {
        width: 24px;
        height: 24px;
    }

    .busqueda .yotu_professionals-container.grid {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
    }
    .busqueda .yotu_professionals-container.list {
        display: block;
    }
    .busqueda .yotu_professional-card {
        padding: 24px;
        border-radius: 16px !important;
        background: #F5F5F5;
        position: relative;
        overflow: hidden;
    }
    .busqueda .yotu_professionals-container.grid .yotu_professional-card {
        flex: 0 1 calc(35% - 40px);
    }
    .busqueda .yotu_professionals-container.grid .yotu_professional-card:nth-child(3n) {
        margin-right: 0;
    }
    .busqueda .yotu_professional-info {
        display: flex;
        align-items: center;
    }

    .busqueda .yotu_professional-image {
        width: 132px !important;
        height: 132px !important;
        border-radius: 50%;
        margin-right: 10px;
        object-fit: cover;
    }

    .busqueda .yotu_professional-image-main img {
        width: 100px;
        height: 100px !important;
        object-fit: cover;
    }

    .busqueda .yotu_professional-details h3 {
        padding-top: 7px;
        margin: 0;
        font-size: 1.2em;
        flex-direction: column;
        align-items: flex-start;
        text-align: center;
    }
    .busqueda .yotu_professional-details p {
        margin: 5px 0 0 0;
    }
    .busqueda .yotu_professional-rating {
        margin-top: 10px;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        justify-content: center;
    }
    .busqueda .yotu-stars {
        display: flex;
        gap: 8px;
    }
    .busqueda .yotu-star {
        font-size: 16px;
        color: #ccc;
    }
    .busqueda .yotu-star-filled {
        color: #f5a623;
    }
    .busqueda .yotu-reviews {
        margin-left: 10px;
        font-size: 14px;
        color: #6E6E6E;
    }
    .busqueda .yotu-message-button {
        display: inline-block;
        margin-top: 10px;
        padding: 10px 20px;
        background: #459AD4;
        color: #fff;
        text-decoration: none;
        border-radius: 68px;
        transition: background 0.3s ease;
    }
    .busqueda .yotu-message-button:hover {
        background: #357ab8;
    }

    /* New CSS for list view */
    .busqueda .yotu_professionals-container.list .yotu_professional-card {
        display: flex;
        flex-wrap: wrap;
    }
    .busqueda .yotu_professional-list-item {
        display: flex;
        width: 100%;
    }
    .busqueda .yotu_professional-list-left {
        display: flex;
        align-items: center;
        flex: 1 1 30%;
    }
    
    .yotu_professional-list-left h3 {
        color: #459AD4 !important;
    }

    .busqueda .yotu_professional-list-left img {
        width: 132px !important;
        height: 132px !important;
        border-radius: 50% !important;
        object-fit: cover;
    }

    .busqueda .yotu_professional-list-right {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        flex: 1 1 70%;
        padding-left: 20px;
    }
    .busqueda .yotu_professional-list-right_description {
        margin-bottom: 20px;
        width: 100%;
    }

    .busqueda .yotu_professional-list-right_description h4{
        color: #6F6F6F;
        font-size: 18px;
        font-weight: 600;
    }

    .busqueda .yotu_professional-list-right_description p {
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 4; 
        overflow: hidden;
        color: #707070 !important;
    }

    .busqueda .yotu_professional-list-right_description p:after {
        content: "...";
    }

    .busqueda .yotu_professional-photos {
        margin-bottom: 20px;
        width: 100%;
    }
    .busqueda .yotu_professional-photos h4 {
        margin-bottom: 10px;
        color: #6F6F6F;
        font-size: 18px;
        font-weight: 600;
    }
    .busqueda .yotu_professional-photos-box {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    .busqueda .yotu_professional-photos-box .yotu-photo-item {
        width: 56px !important;
        height: 56px !important;
    }
    .busqueda .yotu_professional-photos-box .yotu-photo-item img {
        width: 56px !important;
        height: 56px !important;
        object-fit: cover;
        border-radius: 8px;
    }

    /* Pagination styles */
    .busqueda .yotu-pagination {
        text-align: center;
        margin-top: 20px;
    }
    .busqueda .yotu-pagination .page-numbers {
        display: flex;
        margin: 0 5px;
        padding: 8px 12px;
        background: #f5f5f5;
        color: #333;
        text-decoration: none;
        border-radius: 5px;
    }
    .busqueda .yotu-pagination .current {
        background: #459AD4;
        color: #fff;
    }

    @media screen and (max-width: 1200px) {
        .busqueda .yotu_professionals-container.grid .yotu_professional-card {
            flex: 0 1 calc(50% - 40px);
        }
    }

    @media screen and (max-width: 768px) {
        .busqueda .yotu_professionals-container.grid .yotu_professional-card {
            flex: 1 1 100%;
        }

        .busqueda .yotu_search_bar {
            flex-direction: column;
        }

        .busqueda .yotu_search_input {
            margin-right: 0;
            margin-bottom: 10px;
            width: 100%;
        }

        .busqueda .yotu_search_button {
            width: 100%;
        }

        .busqueda .view-toggle {
            justify-content: center;
            padding-bottom: 20px;
        }

        .busqueda .yotu_professional-card {
            padding: 16px;
        }

        .busqueda .yotu_professional-list-right_description,
        .busqueda .yotu_professional-photos {
            width: 100%;
        }

        .busqueda .yotu_professional-list-right {
            padding-left: 0;
        }

        .busqueda .yotu_message_button {
            width: 100%;
            text-align: center;
        }
    }

    @media screen and (max-width: 480px) {
        .busqueda .yotu_professional-image {
            width: 80px !important;
            height: 80px !important;
        }

        .busqueda .yotu_professional-details h3 {
            font-size: 1em;
        }

        .busqueda .yotu_professional-details p {
            font-size: 0.9em;
        }

        .busqueda .yotu-search-bar input {
            font-size: 18px;
        }

        .busqueda .yotu-search-button {
            font-size: 14px;
            padding: 8px 16px;
        }
    }
    </style>

    <!-- JavaScript for AJAX search -->
    <script>
        jQuery(document).ready(function($){
            $('.busqueda #yotu_search').on('keyup', function(e){
                e.preventDefault();
                var searchValue = $(this).val();
                var viewType = '<?php echo $view_type; ?>';

                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'yotu_ajax_search_professionals',
                        yotu_search: searchValue,
                        view_type: viewType,
                        paged: 1 // Reset to first page on new search
                        <?php if (!empty($category_name)) { ?>
                            , cat: '<?php echo get_queried_object_id(); ?>'
                        <?php } ?>
                    },
                    success: function(response){
                        $('#yotu_professionals_container').html(response);
                    },
                    error: function(){
                        console.error('AJAX-пошук не вдалося виконати.');
                    }
                });
            });

            // Optional: Make entire card clickable except the message button
            $(document).on('click', '.yotu_professional-card .yotu_professional-link', function(e){
                // Prevent navigation if clicking on the message button
                if ($(e.target).closest('.yotu-message-button').length > 0) {
                    return;
                }
                window.location = $(this).attr('href');
            });
        });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_busqueda_de_profesionales', 'yotu_busqueda_de_profesionales_shortcode');

// AJAX handler for search
function yotu_ajax_search_professionals(){
    // Get search term from POST
    $search = isset($_POST['yotu_search']) ? sanitize_text_field($_POST['yotu_search']) : '';
    $view_type = isset($_POST['view_type']) ? sanitize_text_field($_POST['view_type']) : 'grid';
    $paged = isset($_POST['paged']) ? absint($_POST['paged']) : 1;
    $category_id = isset($_POST['cat']) ? absint($_POST['cat']) : '';

    // Get category name if category_id is provided
    if ($category_id) {
        $category = get_category($category_id);
        $category_name = $category ? $category->name : '';
    } else {
        $category_name = '';
    }

    // Fetch professionals
    $number = 9;
    $user_query = yotu_get_professionals($search, $category_name, $number, $paged);
    $professionals = $user_query->get_results();

    if (!empty($professionals)) {
        foreach ($professionals as $professional) {
            $user_id = $professional->ID;

            // Get profession
            $profession = get_user_meta($user_id, 'profession', true);

            // Get company name (Razón social)
            $company_name = get_user_meta($user_id, 'company_name', true);

            // Get profile slug
            $profile_slug = $professional->user_nicename;
            $profile_url = home_url('/profesionales/' . $profile_slug);

            // Get profile image from meta field
            $profile_image_id = get_user_meta($user_id, 'profile_image', true);
            $profile_image_url = wp_get_attachment_url($profile_image_id);

            // If no uploaded image, use default avatar
            if (!$profile_image_url) {
                $profile_image_url = get_avatar_url($user_id, array('size' => 132));
            }

            // Get company description
            $company_description = get_user_meta($user_id, 'company_description', true);

            // Get portfolio photos
            $photo_ids = get_user_meta($user_id, 'portfolio_photos', true);

            // Get reviews
            $reviews = get_user_meta($user_id, 'yotu_reviews', true);
            $reviews = $reviews ? json_decode($reviews, true) : array();

            // Calculate average rating and reviews count
            $total_rating = 0;
            $reviews_count = count($reviews);

            if ($reviews_count > 0) {
                foreach ($reviews as $review) {
                    $total_rating += intval($review['rating']);
                }
                $average_rating = $total_rating / $reviews_count;
            } else {
                $average_rating = 0;
            }

            ?>
            <div class="yotu_professional-card">
                <a href="<?php echo esc_url($profile_url); ?>" class="yotu_professional-link">
                    <?php if ($view_type == 'grid') { ?>
                        <div class="yotu_professional-info">
                            <img src="<?php echo esc_url($profile_image_url); ?>" alt="<?php echo esc_attr($company_name); ?>" class="yotu_professional-image">
                            <div class="yotu_professional-details">
                                <h3><?php echo esc_html($company_name); ?></h3>
                                <p><?php echo esc_html($profession); ?></p>

                                <div class="yotu_professional-rating">
                                    <div class="yotu-stars">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= round($average_rating)) {
                                                echo '<span class="yotu-star yotu-star-filled">★</span>';
                                            } else {
                                                echo '<span class="yotu-star">☆</span>';
                                            }
                                        }
                                        ?>
                                    </div>
                                    <span class="yotu-reviews"><?php echo esc_html($reviews_count); ?> opiniones</span>
                                </div>
                            </div>
                        </div>
                    <?php } else { ?>
                        <div class="yotu_professional-list-item">
                            <div class="yotu_professional-list-left">
                                <img src="<?php echo esc_url($profile_image_url); ?>" alt="<?php echo esc_attr($company_name); ?>" class="yotu_professional-image">
                                <div class="yotu_professional-details">
                                    <h3><?php echo esc_html($company_name); ?></h3>
                                    <p><?php echo esc_html($profession); ?></p>

                                    <div class="yotu_professional-rating">
                                        <div class="yotu-stars">
                                            <?php
                                            for ($i = 1; $i <= 5; $i++) {
                                                if ($i <= round($average_rating)) {
                                                    echo '<span class="yotu-star yotu-star-filled">★</span>';
                                                } else {
                                                    echo '<span class="yotu-star">☆</span>';
                                                }
                                            }
                                            ?>
                                        </div>
                                        <span class="yotu-reviews"><?php echo esc_html($reviews_count); ?> opiniones</span>
                                    </div>
                                </div>
                            </div>
                            <div class="yotu_professional-list-right">
                                <div class="yotu_professional-list-right_description">
                                    <h4>Información sobre <?php echo esc_html($company_name); ?></h4>
                                    <p><?php echo esc_html($company_description ? $company_description : 'Descripción de la empresa no disponible.'); ?></p>
                                </div>
                                <div class="yotu_professional-photos">
                                    <h4>Fotos de <?php echo esc_html($company_name); ?></h4>
                                    <div class="yotu_professional-photos-box">
                                        <?php
                                        if (is_array($photo_ids) && !empty($photo_ids)) {
                                            // Limit to first 2 photos
                                            $limited_photo_ids = array_slice($photo_ids, 0, 2);
                                            foreach ($limited_photo_ids as $photo_id) {
                                                $photo_url = wp_get_attachment_url($photo_id);
                                                if ($photo_url) {
                                                    echo '<div class="yotu-photo-item" data-photo-id="' . esc_attr($photo_id) . '">';
                                                    echo '<img src="' . esc_url($photo_url) . '" alt="Foto de portfolio" class="yotu-portfolio-photo">';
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
                        </div>
                    <?php } ?>
                </a>
                <?php
                if (current_user_can('cliente')) {
                    ?>
                    <a href="<?php echo esc_url(home_url('/chat?user_id=' . $user_id)); ?>" class="yotu-message-button">Enviar mensaje</a>
                    <?php
                }
                ?>
            </div>
            <?php
        }
    } else {
        echo '<p>No se encontraron profesionales.</p>';
    }

    wp_die();
}
add_action('wp_ajax_yotu_ajax_search_professionals', 'yotu_ajax_search_professionals');
add_action('wp_ajax_nopriv_yotu_ajax_search_professionals', 'yotu_ajax_search_professionals');
?>
