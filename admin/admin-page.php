<?php
// Додамо перевірку, щоб уникнути повторного оголошення функцій
if (!function_exists('yotu_add_admin_menu')) {
    function yotu_add_admin_menu() {
        add_menu_page(
            __('Verificaciones de Usuarios', 'yotu'),
            __('Verificaciones de Usuarios', 'yotu'),
            'manage_options',
            'yotu-user-verifications',
            'yotu_user_verifications_page',
            'dashicons-clipboard',
            6
        );
    }
    add_action('admin_menu', 'yotu_add_admin_menu');
}

// Відображення списку користувачів
function yotu_user_verifications_page() {
    echo '<div class="wrap">';
    echo '<h1>' . __('Verificaciones de Usuarios', 'yotu') . '</h1>';

    if (isset($_GET['user_id'])) {
        yotu_user_verification_details_page(intval($_GET['user_id']));
    } else {
        $users = get_users([
            'role__in' => ['profesional'], // Виводимо лише професіоналів
            'meta_key' => 'identidad_status', // Тільки ті, хто проходить верифікацію
            'meta_compare' => 'EXISTS',
        ]);

        if (!empty($users)) {
            echo '<table class="wp-list-table widefat fixed striped users">';
            echo '<thead><tr><th>' . __('Nombre', 'yotu') . '</th><th>' . __('Correo Electrónico', 'yotu') . '</th><th>' . __('Estado', 'yotu') . '</th><th>' . __('Acciones', 'yotu') . '</th></tr></thead>';
            echo '<tbody>';
            foreach ($users as $user) {
                $status = get_user_meta($user->ID, 'identidad_status', true);
                echo '<tr>';
                echo '<td>' . esc_html($user->display_name) . '</td>';
                echo '<td>' . esc_html($user->user_email) . '</td>';
                echo '<td>' . esc_html(ucfirst($status)) . '</td>';
                echo '<td><a href="' . admin_url('admin.php?page=yotu-user-verifications&user_id=' . $user->ID) . '" class="button button-primary">' . __('Ver Detalles', 'yotu') . '</a></td>';
                echo '</tr>';
            }
            echo '</tbody>';
            echo '</table>';
        } else {
            echo '<p>' . __('No se encontraron usuarios.', 'yotu') . '</p>';
        }
        echo '</div>';
    }
}

// Відображення деталей користувача
function yotu_user_verification_details_page($user_id) {
    $user = get_userdata($user_id);

    if ($user) {
        $user_type = get_user_meta($user_id, 'user_type', true); // 'autonomo' або 'empresa'

        echo '<div class="wrap">';
        echo '<h2>' . __('Detalles de Verificación para ', 'yotu') . esc_html($user->display_name) . '</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<table class="form-table">';

        // Поля загальні для всіх типів
$fields = array(
    'nif_number' => __('Numero NIF/NIE de autonomo', 'yotu'),
);


        // Додати поля тільки для autonomo
        if ($user_type === 'autonomo') {
            $fields['nombre'] = __('Nombre', 'yotu');
            $fields['apellidos'] = __('Apellidos', 'yotu');
        }

        // Додати поля тільки для компанії
        if ($user_type === 'empresa') {
            $fields['cif_number'] = __('CIF de la empresa', 'yotu');
            $fields['nombre_empresa'] = __('Nombre (Empresa)', 'yotu');
            $fields['apellidos_empresa'] = __('Apellidos (Empresa)', 'yotu');
        }

        foreach ($fields as $meta_key => $label) {
            $value = get_user_meta($user_id, $meta_key, true);
            $status = get_user_meta($user_id, $meta_key . '_status', true) ?: 'pending';

            echo '<tr>';
            echo '<th>' . $label . ':</th>';
            echo '<td>' . esc_html($value) . '</td>';
            echo '<td>';
            echo '<select name="status[' . esc_attr($meta_key) . ']">';
            echo '<option value="pending"' . selected($status, 'pending', false) . '>Pendiente</option>';
            echo '<option value="approved"' . selected($status, 'approved', false) . '>Aprobado</option>';
            echo '<option value="rejected"' . selected($status, 'rejected', false) . '>Rechazado</option>';
            echo '</select>';
            echo '</td>';
            echo '</tr>';
        }

        // Документи загальні для всіх типів
        $documents = array(
            'photo_document' => __('Foto del Documento', 'yotu'),
            'dni_document' => __('Copia DNI/NIE', 'yotu'),
            'recibo_document' => __('Recibo Autónomos', 'yotu'),
            'actividad_document' => __('Documento Actividad', 'yotu'),
        );

        // Документи тільки для компанії
        if ($user_type === 'empresa') {
            $documents['dni_document_empresa'] = __('DNI/NIE Empresa', 'yotu');
            $documents['cif_document'] = __('CIF e inscripción en el registro mercantil', 'yotu');
        }

        foreach ($documents as $meta_key => $label) {
            $file_path = get_user_meta($user_id, $meta_key, true);
            $status = get_user_meta($user_id, $meta_key . '_status', true) ?: 'pending';

            if ($file_path) {
                $file_url = content_url(str_replace(WP_CONTENT_DIR, '', $file_path));
                echo '<tr>';
                echo '<th>' . $label . ':</th>';
                echo '<td><a href="' . esc_url($file_url) . '" target="_blank">Ver Archivo</a></td>';
                echo '<td>';
                echo '<select name="status[' . esc_attr($meta_key) . ']">';
                echo '<option value="pending"' . selected($status, 'pending', false) . '>Pendiente</option>';
                echo '<option value="approved"' . selected($status, 'approved', false) . '>Aprobado</option>';
                echo '<option value="rejected"' . selected($status, 'rejected', false) . '>Rechazado</option>';
                echo '</select>';
                echo '</td>';
                echo '</tr>';
            }
        }

        echo '</table>';

        // Глобальні кнопки
        echo '<p>';
        echo '<button type="submit" name="save_changes" class="button button-primary">Guardar Cambios</button> ';
        echo '<button type="submit" name="approve_all" class="button button-secondary">Aprobar Todo</button> ';
        echo '<button type="submit" name="reject_all" class="button button-secondary">Rechazar Todo</button>';
        echo '</p>';

        echo '<input type="hidden" name="action" value="yotu_verification_action">';
        echo '<input type="hidden" name="user_id" value="' . esc_attr($user_id) . '">';
        wp_nonce_field('yotu_verification_action_nonce', 'yotu_verification_nonce');

        echo '</form>';
        echo '<a href="' . admin_url('admin.php?page=yotu-user-verifications') . '" class="button button-primary">Volver a la Lista</a>';
        echo '</div>';
    } else {
        echo '<div class="wrap"><p>Usuario no encontrado.</p></div>';
    }
}

// Обробка дій підтвердження або відхилення даних
function yotu_handle_verification_action() {
    if (isset($_POST['user_id']) && wp_verify_nonce($_POST['yotu_verification_nonce'], 'yotu_verification_action_nonce')) {
        $user_id = intval($_POST['user_id']);
        $user = get_userdata($user_id);

        if (!$user) {
            wp_die(__('Usuario no válido.', 'yotu'));
        }

        $user_type = get_user_meta($user_id, 'user_type', true); // 'autonomo' або 'empresa'

        // Визначаємо поля, які треба обробляти залежно від типу користувача
// After
$fields = array(
    'nif_number',
    'photo_document',
    'dni_document',
    'recibo_document',
    'actividad_document',
);

        if ($user_type === 'empresa') {
            $fields[] = 'cif_number';
            $fields[] = 'nombre_empresa';
            $fields[] = 'apellidos_empresa';
            $fields[] = 'dni_document_empresa';
            $fields[] = 'cif_document';
        } elseif ($user_type === 'autonomo') {
            $fields[] = 'nombre';
            $fields[] = 'apellidos';
        }

        // Якщо натиснуто глобальну кнопку
        if (isset($_POST['approve_all'])) {
            foreach ($fields as $field) {
                update_user_meta($user_id, $field . '_status', 'approved');
            }
        } elseif (isset($_POST['reject_all'])) {
            foreach ($fields as $field) {
                update_user_meta($user_id, $field . '_status', 'rejected');
            }
        } elseif (isset($_POST['save_changes'])) {
            // Індивідуальне оновлення статусів
            if (isset($_POST['status']) && is_array($_POST['status'])) {
                foreach ($_POST['status'] as $field => $status) {
                    // Перевірка, чи поле належить поточному користувачу типу
                    if (
                        ($user_type === 'empresa' && in_array($field, ['cif_number', 'nombre_empresa', 'apellidos_empresa', 'dni_document_empresa', 'cif_document'])) ||
                        ($user_type === 'autonomo' && in_array($field, ['nombre', 'apellidos', 'nif_number', 'photo_document', 'dni_document', 'recibo_document', 'actividad_document']))
                    ) {
                        $status = sanitize_text_field($status);
                        if (in_array($status, array('approved', 'rejected', 'pending'))) {
                            update_user_meta($user_id, $field . '_status', $status);
                        }
                    }
                }
            }
        }

        // Перевіряємо, чи всі релевантні поля схвалені
        $all_approved = true;
        foreach ($fields as $field) {
            $status = get_user_meta($user_id, $field . '_status', true);
            if ($status !== 'approved') {
                $all_approved = false;
                break;
            }
        }

        // Оновлюємо статус верифікації та встановлюємо чекбокс
        if ($all_approved) {
            update_user_meta($user_id, 'identidad_status', 'approved');
            update_user_meta($user_id, 'documents_verified', '1');
        } else {
            update_user_meta($user_id, 'identidad_status', 'pending');
            delete_user_meta($user_id, 'documents_verified');
        }

        wp_redirect(add_query_arg('user_id', $user_id, admin_url('admin.php?page=yotu-user-verifications')));
        exit;
    } else {
        wp_die(__('Solicitud no válida.', 'yotu'));
    }
}

add_action('admin_post_yotu_verification_action', 'yotu_handle_verification_action');
?>
