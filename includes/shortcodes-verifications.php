<?php
function yotu_verifications_step_shortcode() {
    ob_start();
    
    // Отримуємо статуси верифікацій користувача
    $user_id = get_current_user_id();
    $user = get_userdata($user_id);

    $user_type = get_user_meta($user_id, 'user_type', true); // 'autonomo' або 'empresa'
    $statuses = array(
        'complete_profile' => get_user_meta($user_id, 'complete_profile_status', true),
        'perfil_registrado' => get_user_meta($user_id, 'perfil_registrado_status', true),
        'area_trabajo' => get_user_meta($user_id, 'area_trabajo_status', true),
        'telefono' => get_user_meta($user_id, 'telefono_status', true),
        'identidad' => get_user_meta($user_id, 'identidad_status', true),
        'actividad' => get_user_meta($user_id, 'actividad_status', true),
    );

    // Перевіряємо, чи всі пункти, крім останнього, мають статус 'approved'
    $all_verified = true;
    foreach ($statuses as $key => $status) {
        if ($key !== 'actividad' && $status !== 'approved') {
            $all_verified = false;
            break;
        }
    }

    // Якщо всі попередні пункти верифіковані, автоматично верифікуємо останній
    if ($all_verified) {
        $statuses['actividad'] = 'approved';
        update_user_meta($user_id, 'actividad_status', 'approved');
        // Також встановлюємо мета-поле 'is_verified' в true
        update_user_meta($user_id, 'is_verified', true);
    } else {
        // Якщо не всі пункти верифіковані, скидаємо статус
        update_user_meta($user_id, 'is_verified', false);
    }

    ?>

    <div class="registration-container verification-container" style="text-align: center; max-width: 600px; margin: 0 auto;">
        <h2>Para encontrar clientes, siga todos los pasos de verificación</h2>
        <ul class="verifications-list" style="list-style: none; padding: 0; text-align: left;">
            
            <!-- Paso 1: Perfil registrado -->
            <li class="verification-item">
                <?php if ($statuses['perfil_registrado'] != 'approved') : ?>
                    <a href="/your-perfil-registrado-url" class="verification-link">Perfil registrado</a>
                <?php else: ?>
                    <span class="verification-link completed">Perfil registrado</span>
                <?php endif; ?>
                <span class="verification-status <?php echo ($statuses['perfil_registrado'] == 'approved') ? 'completed' : 'pending'; ?>">
                    <img src="<?php echo ($statuses['perfil_registrado'] == 'approved') ? '/wp-content/uploads/2024/08/material-symbols_check-circle.svg' : '/wp-content/uploads/2024/08/arrow-red-right.svg'; ?>" alt="check icon">
                </span>
            </li>
            
            <!-- Paso 2: Completar el perfil -->
            <li class="verification-item">
                <?php if ($statuses['complete_profile'] != 'approved') : ?>
                    <a href="/yotu-complete-profile/" class="verification-link">Completar el perfil</a>
                <?php else: ?>
                    <span class="verification-link completed">Completar el perfil</span>
                <?php endif; ?>
                <span class="verification-status <?php echo ($statuses['complete_profile'] == 'approved') ? 'completed' : 'pending'; ?>">
                    <img src="<?php echo ($statuses['complete_profile'] == 'approved') ? '/wp-content/uploads/2024/08/material-symbols_check-circle.svg' : '/wp-content/uploads/2024/08/arrow-red-right.svg'; ?>" alt="check icon">
                </span>
            </li>

            <!-- Paso 3: Seleccione un área de trabajo -->
            <li class="verification-item">
                <?php if ($statuses['area_trabajo'] != 'approved') : ?>
                    <a href="/yotu-area-verification/" class="verification-link">Seleccione un área de trabajo</a>
                <?php else: ?>
                    <span class="verification-link completed">Seleccione un área de trabajo</span>
                <?php endif; ?>
                <span class="verification-status <?php echo ($statuses['area_trabajo'] == 'approved') ? 'completed' : 'pending'; ?>">
                    <img src="<?php echo ($statuses['area_trabajo'] == 'approved') ? '/wp-content/uploads/2024/08/material-symbols_check-circle.svg' : '/wp-content/uploads/2024/08/arrow-red-right.svg'; ?>" alt="check icon">
                </span>
            </li>

            <!-- Paso 4: Verifica tu teléfono -->
            <li class="verification-item">
                <?php if ($statuses['telefono'] != 'approved') : ?>
                    <a href="/yotu-phone-verification/" class="verification-link">Verifica tu teléfono</a>
                <?php else: ?>
                    <span class="verification-link completed">Verifica tu teléfono</span>
                <?php endif; ?>
                <span class="verification-status <?php echo ($statuses['telefono'] == 'approved') ? 'completed' : 'pending'; ?>">
                    <img src="<?php echo ($statuses['telefono'] == 'approved') ? '/wp-content/uploads/2024/08/material-symbols_check-circle.svg' : '/wp-content/uploads/2024/08/arrow-red-right.svg'; ?>" alt="check icon">
                </span>
            </li>

            <!-- Paso 5: Verifica tu identidad -->
            <li class="verification-item">
                <?php if ($statuses['identidad'] != 'approved') : ?>
                    <a href="/yotu-identity-step/" class="verification-link">Verifica tu identidad</a>
                <?php else: ?>
                    <span class="verification-link completed">Verifica tu identidad</span>
                <?php endif; ?>
                <span class="verification-status <?php echo ($statuses['identidad'] == 'approved') ? 'completed' : 'pending'; ?>">
                    <img src="<?php echo ($statuses['identidad'] == 'approved') ? '/wp-content/uploads/2024/08/material-symbols_check-circle.svg' : '/wp-content/uploads/2024/08/arrow-red-right.svg'; ?>" alt="check icon">
                </span>
            </li>

            <!-- Paso 6: Verifica tu actividad -->
            <li class="verification-item">
                <?php if ($statuses['actividad'] != 'approved') : ?>
                    <!-- Оскільки цей пункт автоматично верифікується, він не має посилання -->
                    <span class="verification-link">Verifica tu actividad</span>
                <?php else: ?>
                    <span class="verification-link completed">Verifica tu actividad</span>
                <?php endif; ?>
                <span class="verification-status <?php echo ($statuses['actividad'] == 'approved') ? 'completed' : 'pending'; ?>">
                    <img src="<?php echo ($statuses['actividad'] == 'approved') ? '/wp-content/uploads/2024/08/material-symbols_check-circle.svg' : '/wp-content/uploads/2024/08/arrow-red-right.svg'; ?>" alt="check icon">
                </span>
            </li>
        </ul>
    </div>

    <style>
        .verification-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background: #F9F9F9;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        .verification-link {
            text-decoration: none;
            color: inherit;
            flex-grow: 1;
            cursor: pointer;
        }
        .verification-link.completed {
            color: #78B55A !important; /* Зелений для завершеного статусу */
            font-weight: bold;
            cursor: default;
        }
        .verification-status img {
            width: 24px;
            height: 24px;
            margin-left: 10px;
        }
        .verification-status.completed img {
            filter: brightness(0) saturate(100%) invert(39%) sepia(83%) saturate(485%) hue-rotate(98deg) brightness(93%) contrast(101%);
        }
        .verification-status.pending img {
            filter: brightness(0) saturate(100%) invert(19%) sepia(94%) saturate(388%) hue-rotate(332deg) brightness(97%) contrast(99%);
            cursor: pointer;
        }
    </style>
    <?php
    return ob_get_clean();
}
add_shortcode('yotu_verifications_step', 'yotu_verifications_step_shortcode');
?>
