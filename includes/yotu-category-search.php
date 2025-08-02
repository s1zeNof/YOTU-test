<?php
// Shortcode for category search form with autocomplete
function yotu_category_search_shortcode() {
    ?>
    <div id="yotu-category-search-wrapper" style="position: relative; max-width: 845px; margin: 0 auto;">
        <form id="yotu-category-search-form" style="display: flex; align-items: center; background-color: #F5F5F5; border-radius: 25px; overflow: hidden; width: 100%; flex-wrap: wrap; flex-direction: row;">
            <input type="text" id="search-input" placeholder="¿Qué servicio necesita?" style="flex: 1; padding: 10px 15px; border: none; outline: none; border-radius: 25px 0 0 25px; height: 61px;">
            <button type="submit" class="main-page-search-button">Continuar</button>
        </form>

        <!-- Autocomplete results -->
        <div id="autocomplete-results" style="background-color: #785CED; border-radius: 16px; padding: 24px 32px; color: white; position: absolute; top: 100%; left: 0; right: 0; z-index: 10; max-height: 200px; overflow-y: auto; display: none; margin-top: 8px;"></div>
    </div>

    <style>
        /* Style for autocomplete results */
        #autocomplete-results div {
            padding: 10px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 700;
            line-height: 21.78px;
        }

        #autocomplete-results div:hover {
            background-color: #6b50d1;
        }

        .main-page-search-button {
            background-color: #785CED !important;
            color: white !important;
            padding: 10px 20px !important;
            border: none !important;
            cursor: pointer !important;
            border-radius: 0 25px 25px 0 !important;
            width: fit-content !important;
            height: 61px !important;
            width: 217px !important;
        }

        /* Responsiveness */
        @media screen and (max-width: 845px) {
            #yotu-category-search-form {
                flex-direction: column;
                width: 100%;
            }

            #search-input, #yotu-category-search-form button {
                width: 100%;
                border-radius: 25px;
                margin-bottom: 10px;
            }

            #autocomplete-results {
                border-radius: 16px !important;
                padding: 24px 32px !important;
            }
        }
    </style>

    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Handle text input for autocomplete
        $('#search-input').on('input', function() {
            var searchQuery = $(this).val();

            if (searchQuery.length >= 2) {
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'yotu_category_autocomplete',
                        query: searchQuery
                    },
                    success: function(response) {
                        var resultsDiv = $('#autocomplete-results');
                        resultsDiv.empty();

                        if (response.length > 0) {
                            $.each(response, function(index, category) {
                                resultsDiv.append('<div data-id="' + category.id + '" data-slug="' + category.slug + '">' + category.name + '</div>');
                            });
                            resultsDiv.show();
                        } else {
                            resultsDiv.hide();
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('Error: ' + error);
                    }
                });
            } else {
                $('#autocomplete-results').hide();
            }
        });

        // Handle category selection and redirect to /mis-solicitudes/ with the selected category
        $(document).on('click', '#autocomplete-results div', function() {
            var selectedCategorySlug = $(this).data('slug');
            if (selectedCategorySlug) {
                window.location.href = '/crear-una-solicitud/?selected_category=' + encodeURIComponent(selectedCategorySlug);
            }
        });
    });
    </script>
    <?php
}
add_shortcode('yotu_category_search', 'yotu_category_search_shortcode');

// AJAX function to get categories
function yotu_category_autocomplete() {
    $query = sanitize_text_field($_POST['query']);

    // Get categories for 'work_card' post type
    $categories = get_terms(array(
        'taxonomy' => 'category',
        'name__like' => $query,
        'hide_empty' => false,
    ));

    $result = array();

    if (!empty($categories)) {
        foreach ($categories as $category) {
            $result[] = array(
                'id' => $category->term_id,
                'name' => $category->name,
                'slug' => $category->slug, // Include slug for redirection
            );
        }
    }

    wp_send_json($result);
}
add_action('wp_ajax_yotu_category_autocomplete', 'yotu_category_autocomplete');
add_action('wp_ajax_nopriv_yotu_category_autocomplete', 'yotu_category_autocomplete');
