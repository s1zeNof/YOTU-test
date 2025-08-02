<?php
// includes/api/geonames-api.php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Захист від прямого доступу
}

/**
 * Реєстрація REST API ендпоінту для отримання міст.
 */
add_action( 'rest_api_init', function () {
    register_rest_route( 'yotu/v1', '/cities', array(
        'methods'  => 'GET',
        'callback' => 'yotu_get_cities_handler',
        'permission_callback' => '__return_true',
    ));
});

/**
 * Обробник запиту до ендпоінту /yotu/v1/cities
 *
 * @param WP_REST_Request $request
 * @return WP_REST_Response|WP_Error
 */
function yotu_get_cities_handler( WP_REST_Request $request ) {
    $search    = $request->get_param('search');
    $max_rows  = intval( $request->get_param('max_rows') );

    if ( empty( $max_rows ) ) {
        $max_rows = 1000;
    }

    $cities = yotu_get_cities( $search, $max_rows );

    if ( is_wp_error( $cities ) ) {
        return new WP_REST_Response( array( 'error' => $cities->get_error_message() ), 500 );
    }

    return new WP_REST_Response( $cities, 200 );
}

/**
 * Функція для отримання міста за ZIP-кодом через GeoNames API.
 *
 * @param string $postal_code Код поштового індексу.
 * @return array|WP_Error Місто з його даними або WP_Error при помилці.
 */
function yotu_get_city_by_zip( $postal_code ) {
    $username = 'Branovskyi'; // Замініть на ваш GeoNames username

    $cache_key   = 'yotu_city_' . $postal_code;
    $cached_data = get_transient( $cache_key );

    if ( $cached_data !== false ) {
        return $cached_data;
    }

    $endpoint = 'http://api.geonames.org/postalCodeLookupJSON';
    $args     = array(
        'country'    => 'ES',
        'postalcode' => $postal_code,
        'username'   => $username,
    );

    $response = wp_remote_get( add_query_arg( $args, $endpoint ) );

    if ( is_wp_error( $response ) ) {
        return new WP_Error( 'geonames_api_error', 'Не вдалося підключитися до GeoNames API.' );
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( isset( $data['postalcodes'] ) && ! empty( $data['postalcodes'] ) ) {
        // Припускаємо, що перший результат є найбільш релевантним
        $city_data = $data['postalcodes'][0];
        $result    = array(
            'city' => $city_data['placeName'],
            'lat'  => $city_data['lat'],
            'lng'  => $city_data['lng'],
            'zip'  => $city_data['postalCode'],
        );

        // Кешуємо дані на 24 години
        set_transient( $cache_key, $result, 24 * HOUR_IN_SECONDS );

        return $result;
    } else {
        return new WP_Error( 'no_city_found', 'Місто не знайдено для цього ZIP-коду.' );
    }
}

/**
 * Функція для отримання списку міст через GeoNames API.
 *
 * @param string $search Пошуковий запит (опціонально).
 * @param int    $max_rows Максимальна кількість результатів (опціонально).
 * @return array|WP_Error Список міст або WP_Error при помилці.
 */
function yotu_get_cities( $search = '', $max_rows = 1000 ) {
    $username = 'Branovskyi'; // Замініть на ваш GeoNames username

    $endpoint = 'http://api.geonames.org/searchJSON';
    $args     = array(
        'country'      => 'ES',
        'featureClass' => 'P', // Міста та населені пункти
        'maxRows'      => $max_rows,
        'username'     => $username,
    );

    if ( ! empty( $search ) ) {
        $args['name_startsWith'] = $search;
    }

    $cache_key   = 'yotu_cities_' . md5( serialize( $args ) );
    $cached_data = get_transient( $cache_key );

    if ( $cached_data !== false ) {
        return $cached_data;
    }

    $response = wp_remote_get( add_query_arg( $args, $endpoint ) );

    if ( is_wp_error( $response ) ) {
        return new WP_Error( 'geonames_api_error', 'Не вдалося підключитися до GeoNames API.' );
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( isset( $data['geonames'] ) && ! empty( $data['geonames'] ) ) {
        $cities = array();

        foreach ( $data['geonames'] as $city ) {
            // Для кожного міста отримуємо всі його ZIP-коди
            $zip_response = yotu_get_zip_codes_for_city( $city['name'], $city['adminName1'] );

            if ( ! is_wp_error( $zip_response ) && ! empty( $zip_response ) ) {
                $cities[] = array(
                    'id'    => sanitize_title( $city['name'] ),
                    'text'  => $city['name'],
                    'lat'   => $city['lat'],
                    'lng'   => $city['lng'],
                    'zips'  => $zip_response, // Масив ZIP-кодів
                );
            }
        }

        // Кешуємо дані на 24 години
        set_transient( $cache_key, $cities, 24 * HOUR_IN_SECONDS );

        return $cities;
    } else {
        return new WP_Error( 'no_cities_found', 'Міста не знайдено.' );
    }
}

/**
 * Функція для отримання всіх ZIP-кодів для конкретного міста через GeoNames API.
 *
 * @param string $city Місто.
 * @param string $admin1 Адміністративний регіон.
 * @return array|WP_Error Список ZIP-кодів або WP_Error при помилці.
 */
function yotu_get_zip_codes_for_city( $city, $admin1 ) {
    $username = 'Branovskyi'; // Замініть на ваш GeoNames username

    $endpoint = 'http://api.geonames.org/postalCodeSearchJSON';
    $args     = array(
        'country'    => 'ES',
        'placename'  => $city,
        'adminName1' => $admin1,
        'maxRows'    => 100,
        'username'   => $username,
    );

    $cache_key   = 'yotu_zips_' . md5( serialize( $args ) );
    $cached_data = get_transient( $cache_key );

    if ( $cached_data !== false ) {
        return $cached_data;
    }

    $response = wp_remote_get( add_query_arg( $args, $endpoint ) );

    if ( is_wp_error( $response ) ) {
        return new WP_Error( 'geonames_api_error', 'Не вдалося підключитися до GeoNames API.' );
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( isset( $data['postalCodes'] ) && ! empty( $data['postalCodes'] ) ) {
        $zips = array();

        foreach ( $data['postalCodes'] as $zip ) {
            $zips[] = $zip['postalCode'];
        }

        // Унікалізуємо ZIP-коди
        $zips = array_unique( $zips );

        // Кешуємо дані на 24 години
        set_transient( $cache_key, $zips, 24 * HOUR_IN_SECONDS );

        return $zips;
    } else {
        return new WP_Error( 'no_zips_found', 'ZIP-коди не знайдено для цього міста.' );
    }
}
