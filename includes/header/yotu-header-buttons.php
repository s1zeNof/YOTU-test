<?php
// File: yotu-header-buttons.php

// Функція для відображення балансу
function yotu_display_balance_shortcode() {
    if (current_user_can('profesional') || current_user_can('administrator')) {
        $user_id = get_current_user_id();
        $balance = floatval(get_user_meta($user_id, 'yotu_balance', true));

        return "€" . number_format($balance, 2);
    }

    return "";
}
add_shortcode('yotu_display_balance', 'yotu_display_balance_shortcode');

// Функція для обох кнопок з випадаючим вікном
function yotu_header_buttons_shortcode() {
    ob_start();
    
    echo '<div class="yotu-header-buttons">';
    
    if (!is_user_logged_in()) {
        // Користувач не авторизований
        echo '<a href="' . esc_url(home_url('/auth')) . '" class="yotu-button yotu-registro-button">Registro</a>';
        echo '<a href="' . esc_url(home_url('/accede')) . '" class="yotu-button yotu-accede-button">Accede</a>';
    } else {
        // Користувач авторизований
        $current_user = wp_get_current_user();
        $first_name = get_user_meta($current_user->ID, 'first_name', true);

        if (current_user_can('profesional') || current_user_can('administrator')) {
            echo '<span class="yotu-button yotu-balance-button">' . do_shortcode('[yotu_display_balance]') . '</span>';
        }

        // Визначення URL для кнопки "Mi perfil"
        if (current_user_can('profesional')) {
            $profile_url = home_url('/professional-profile/');
            $single_professional_url = home_url('/profesionales/' . sanitize_title($current_user->user_login) . '/');
        } else {
            $profile_url = home_url('/client-profile/');
        }

        // Відображення імені користувача з випадаючим вікном
        echo '<div class="yotu-username-dropdown">';
        
        // Для професіонала кнопка перенаправляє на його одиночну сторінку
        if (current_user_can('profesional')) {
            echo '<a href="' . esc_url($single_professional_url) . '" class="yotu-button yotu-username-button">' . esc_html($first_name) . '</a>';
        } else {
            echo '<a href="#" class="yotu-button yotu-username-button">' . esc_html($first_name) . '</a>';
        }

        echo '<div class="yotu-dropdown-content">';
        echo '<a href="' . esc_url($profile_url) . '" class="yotu-dropdown-button yotu-mi-perfil-button">Mi perfil</a>';
        echo '<a href="' . esc_url(wp_logout_url()) . '" class="yotu-dropdown-button yotu-salir-button">Salir</a>';
        echo '</div>';
        echo '</div>';
    }

    echo '</div>';

    return ob_get_clean();
}
add_shortcode('yotu_header_buttons', 'yotu_header_buttons_shortcode');

// Додавання стилів
function yotu_header_buttons_styles() {
    ?>
    <style>
        .yotu-header-buttons {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .yotu-button {
            display: inline-block;
            height: 38px;
            border-radius: 68px;
            padding: 8px 24px;
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            font-size: 18px;
            font-weight: 400;
            line-height: 21.78px;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .yotu-registro-button,
        .yotu-balance-button {
            width: 119px;
            border: 1px solid #785CEC;
            background: transparent;
            color: #795CEC;
        }

        .yotu-accede-button,
        .yotu-username-button {
            max-width: 130px;
            background: #78B55A;
            color: #FFFFFF;
        }

        .yotu-username-button:hover {
            background: #69a14b;
            color: #fff;
            text-decoration: none;
        }

        .yotu-username-dropdown {
            position: relative;
            display: inline-block;
        }

        .yotu-dropdown-content {
            display: none;
            position: absolute;
            background-color: #fff;
            min-width: 130px;
            border-radius: 16px;
            box-shadow: 0px 8px 16px rgba(0, 0, 0, 0.1);
            z-index: 1;
            padding: 16px;
        }

        .yotu-username-dropdown:hover .yotu-dropdown-content {
            display: block;
        }

        .yotu-dropdown-button {
            display: block;
            text-align: center;
            margin: 8px auto;
            padding: 8px 16px;
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            border-radius: 35px;
        }

        .yotu-mi-perfil-button {
            background-color: transparent;
            color: #7AB35D !important;
        }
        
        .yotu-mi-perfil-button:hover {
            background: #7AB35D;
            color: #FFF !important;
        }

        .yotu-mi-perfil-button:hover {
            color: #FFFFFF;
        }

        .yotu-salir-button {
            background-color: #fff;
            color: #7BB45C;
            border: 0px solid #7BB45C00;
            transition: 0.3s;
        }

        .yotu-salir-button:hover {
            transition: 0.5s;
            background-color: #7BB45C;
            color: #fff;
        }

        @media (max-width: 768px) {
            .yotu-button {
                padding: 6px 16px;
                font-size: 14px;
                line-height: 17px;
            }

            .yotu-registro-button,
            .yotu-balance-button {
                width: auto;
                min-width: 80px;
            }

            .yotu-accede-button,
            .yotu-username-button {
                max-width: 100px;
            }
        }
    </style>
    <?php
}
add_action('wp_head', 'yotu_header_buttons_styles');
