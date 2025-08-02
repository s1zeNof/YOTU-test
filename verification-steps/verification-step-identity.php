<?php
// Реєстрація шорткоду для сторінки "Verifica tu identidad"
function yotu_verification_step_identity_shortcode() {
    ob_start();

    $user_id = get_current_user_id();
    $status = get_user_meta($user_id, 'identidad_status', true);

    if ($status === 'approved') {
        echo '<span style="color: green;">' . __('Aprobado', 'yotu') . '</span>';
    } elseif ($status === 'rejected') {
        echo '<span style="color: red;">' . __('Rechazado', 'yotu') . '</span>';
    } else {
        ?>
    <div class="verification-container registration-container" style="text-align: center; margin: 0 auto;">
        <?php if (isset($_GET['step-2'])) : ?>
            <!-- Код для кроку 2 -->
            <h2>Verifica tu identidad</h2>
            <p>Toma una foto de tu documento por delante</p>
            <form id="photo-form" method="post" enctype="multipart/form-data">
                <div class="photo-container" id="photo-container" style="border: 1px solid #ccc; border-radius: 8px; padding: 20px; margin-bottom: 20px; position: relative; cursor: pointer;">
                    <img src="<?php echo home_url('/wp-content/uploads/2024/08/Camera.svg'); ?>" alt="Camera Icon" style="height: auto; display: block; margin: 0 auto; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); max-width: 700px; max-height: 500px;">
                    <input type="file" id="photo-input" name="photo_document" accept="image/*" style="display: none;" required>
                </div>
                <div class="button-container">
                    <button type="submit" class="submit-button" id="take-photo-button">
                        Hacer foto
                    </button>
                    <button type="button" class="volver-button" id="volver-step-2-button">
                        Volver
                    </button>
                </div>
            </form>
        <?php elseif (isset($_GET['step-3'])) : ?>
            <!-- Код для кроку 3 -->
            <h2>Verifica tu actividad</h2>
            <p>Indica tu NIF o NIE para que podamos confirmar tus datos</p>
            <form id="nif-form" method="post">
                <input type="text" id="nif_number" name="nif_number" placeholder="Numero NIF/NIE de autonomo" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
                <div class="button-container">
                    <a href="?step-5" class="submit-button link-button">
                        ¿No eres un autonomo?
                    </a>
                    <button type="submit" class="submit-button" id="continue-activity-button">
                        Continuar
                    </button>
                    <button type="button" class="volver-button" id="volver-step-3-button">
                        Volver
                    </button>
                </div>
            </form>
        <?php elseif (isset($_GET['step-5'])) : ?>
            <!-- Код для кроку 5 -->
            <h2>Verifica tu actividad como empresa</h2>
            <p>Indica tu CIF para que podamos confirmar tus datos</p>
            <form id="cif-form" method="post">
                <input type="text" id="cif_number" name="cif_number" placeholder="CIF de la empresa" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
                <div class="button-container">
                    <button type="submit" class="submit-button" id="continue-company-button">
                        Continuar
                    </button>
                    <button type="button" class="volver-button" id="volver-step-5-button">
                        Volver
                    </button>
                </div>
            </form>
        <?php elseif (isset($_GET['step-4'])) : ?>
            <!-- Код для кроку 4 - Confirma que eres autonomo -->
            <?php
            // Отримання мета-полів 'client_full_name' та 'surname'
            $nombre = get_user_meta($user_id, 'client_full_name', true);
            $apellidos = get_user_meta($user_id, 'surname', true);
            ?>
            <h2>Confirma que eres autonomo</h2>
            <p>Añade la siguiente información para que podamos activar el sello de autónomo verificado</p>
            <form id="identity-form-autonomo" method="post" enctype="multipart/form-data">
                <input type="text" id="nombre" name="nombre" placeholder="Nombre" value="<?php echo esc_attr($nombre); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
                <input type="text" id="apellidos" name="apellidos" placeholder="Apellidos" value="<?php echo esc_attr($apellidos); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
                
                <div class="file-upload-container">
                    <label for="dni-nie-upload">Copia escaneada o foto de la parte frontal de tu DNI/NIE</label>
                    <div class="file-upload" id="dni-nie-upload-container" onclick="document.getElementById('dni-nie-upload').click();" style="padding: 16px 0; background-color: #78B757; color: #fff; text-align: center; border-radius: 8px; cursor: pointer;">
                        Seleccionar archivo
                    </div>
                    <input type="file" id="dni-nie-upload" name="dni_number" accept=".pdf,image/*" style="display: none;" required>
                    <div class="file-upload-filename" id="dni-nie-filename" style="margin-top: 10px; text-align: center; display: <?php echo !empty($nombre) ? 'block' : 'none'; ?>;"><?php echo !empty($nombre) ? esc_html(basename(get_user_meta($user_id, 'dni_document', true))) : ''; ?></div>
                    <div class="file-upload-remove" id="dni-nie-remove" onclick="removeFile('dni-nie-upload', 'dni-nie-filename', 'dni-nie-remove');" style="display: <?php echo !empty($nombre) ? 'block' : 'none'; ?>; text-align: right; margin-top: 5px; color: #CE63CC; cursor: pointer;">
                        Eliminar
                    </div>
                </div>

                <div class="file-upload-container">
                    <label for="recibo-upload">Último recibo de autónomos o equivalente (HNA, Mutua)</label>
                    <div class="file-upload" id="recibo-upload-container" onclick="document.getElementById('recibo-upload').click();" style="padding: 16px 0; background-color: #78B757; color: #fff; text-align: center; border-radius: 8px; cursor: pointer;">
                        Seleccionar archivo
                    </div>
                    <input type="file" id="recibo-upload" name="recibo" accept=".pdf,image/*" style="display: none;" required>
                    <div class="file-upload-filename" id="recibo-filename" style="margin-top: 10px; text-align: center; display: <?php echo !empty($apellidos) ? 'block' : 'none'; ?>;"><?php echo !empty($apellidos) ? esc_html(basename(get_user_meta($user_id, 'recibo_document', true))) : ''; ?></div>
                    <div class="file-upload-remove" id="recibo-remove" onclick="removeFile('recibo-upload', 'recibo-filename', 'recibo-remove');" style="display: <?php echo !empty($apellidos) ? 'block' : 'none'; ?>; text-align: right; margin-top: 5px; color: #CE63CC; cursor: pointer;">
                        Eliminar
                    </div>
                </div>

                <div class="file-upload-container">
                    <label for="documento-upload">Documento de actividad (modelo 036 o 037, IAE, etc)</label>
                    <div class="file-upload" id="documento-upload-container" onclick="document.getElementById('documento-upload').click();" style="padding: 16px 0; background-color: #78B757; color: #fff; text-align: center; border-radius: 8px; cursor: pointer;">
                        Seleccionar archivo
                    </div>
                    <input type="file" id="documento-upload" name="documento" accept=".pdf,image/*" style="display: none;" required>
                    <div class="file-upload-filename" id="documento-filename" style="margin-top: 10px; text-align: center; display: <?php echo !empty($apellidos) ? 'block' : 'none'; ?>;"><?php echo !empty($apellidos) ? esc_html(basename(get_user_meta($user_id, 'actividad_document', true))) : ''; ?></div>
                    <div class="file-upload-remove" id="documento-remove" onclick="removeFile('documento-upload', 'documento-filename', 'documento-remove');" style="display: <?php echo !empty($apellidos) ? 'block' : 'none'; ?>; text-align: right; margin-top: 5px; color: #CE63CC; cursor: pointer;">
                        Eliminar
                    </div>
                </div>

                <div class="button-container">
                    <button type="submit" class="submit-button">Enviar datos</button>
                    <button type="button" class="volver-button" id="volver-step-4-button">
                        Volver
                    </button>
                </div>
            </form>
        <?php elseif (isset($_GET['step-6'])) : ?>
            <!-- Код для кроку 6 - Confirma que eres una empresa -->
            <?php
            // Отримання мета-полів 'nombre_empresa' та 'apellidos_empresa'
            $nombre_empresa = get_user_meta($user_id, 'client_full_name', true);
            $apellidos_empresa = get_user_meta($user_id, 'surname', true);
            ?>
            <h2>Confirma que eres una empresa</h2>
            <p>Añade la siguiente información para que podamos confirmar tus datos</p>
            <form id="empresa-form" method="post" enctype="multipart/form-data">
                <input type="text" id="nombre_empresa" name="nombre_empresa" placeholder="Nombre" value="<?php echo esc_attr($nombre_empresa); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
                <input type="text" id="apellidos_empresa" name="apellidos_empresa" placeholder="Apellidos" value="<?php echo esc_attr($apellidos_empresa); ?>" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px; border: 1px solid #ccc;">
                
                
                
                <div class="file-upload-container">
                    <label for="dni-nie-upload-empresa">Copia escaneada o foto de la parte frontal de tu DNI/NIE</label>
                    <div class="file-upload" id="dni-nie-upload-empresa-container" onclick="document.getElementById('dni-nie-upload-empresa').click();" style="padding: 16px 0; background-color: #78B757; color: #fff; text-align: center; border-radius: 8px; cursor: pointer;">
                        Seleccionar archivo
                    </div>
                    <input type="file" id="dni-nie-upload-empresa" name="dni_number_empresa" accept=".pdf,image/*" style="display: none;" required>
                    <div class="file-upload-filename" id="dni-nie-empresa-filename" style="margin-top: 10px; text-align: center; display: <?php echo !empty($nombre_empresa) ? 'block' : 'none'; ?>;"><?php echo !empty($nombre_empresa) ? esc_html(basename(get_user_meta($user_id, 'dni_document_empresa', true))) : ''; ?></div>
                    <div class="file-upload-remove" id="dni-nie-empresa-remove" onclick="removeFile('dni-nie-upload-empresa', 'dni-nie-empresa-filename', 'dni-nie-empresa-remove');" style="display: <?php echo !empty($nombre_empresa) ? 'block' : 'none'; ?>; text-align: right; margin-top: 5px; color: #CE63CC; cursor: pointer;">
                        Eliminar
                    </div>
                </div>

                <div class="file-upload-container">
                    <label for="cif-upload">CIF e inscripción en el registro mercantil</label>
                    <div class="file-upload" id="cif-upload-container" onclick="document.getElementById('cif-upload').click();" style="padding: 16px 0; background-color: #78B757; color: #fff; text-align: center; border-radius: 8px; cursor: pointer;">
                        Seleccionar archivo
                    </div>
                    <input type="file" id="cif-upload" name="cif_document" accept=".pdf,image/*" style="display: none;" required>
                    <div class="file-upload-filename" id="cif-filename" style="margin-top: 10px; text-align: center; display: <?php echo !empty($cif_number) ? 'block' : 'none'; ?>;"><?php echo !empty($cif_number) ? esc_html(basename(get_user_meta($user_id, 'cif_document', true))) : ''; ?></div>
                    <div class="file-upload-remove" id="cif-remove" onclick="removeFile('cif-upload', 'cif-filename', 'cif-remove');" style="display: <?php echo !empty($cif_number) ? 'block' : 'none'; ?>; text-align: right; margin-top: 5px; color: #CE63CC; cursor: pointer;">
                        Eliminar
                    </div>
                </div>

                <div class="button-container">
                    <button type="submit" class="submit-button">Enviar datos</button>
                    <button type="button" class="volver-button" id="volver-step-6-button">
                        Volver
                    </button>
                </div>
            </form>
        <?php else : ?>
            <!-- Код для кроку 1 -->
            <h2>Verifica tu identidad</h2>
            <img src="<?php echo home_url('/wp-content/uploads/2024/08/Identity.png'); ?>" alt="Identity Verification" style="width: 570px; max-width: 100%; margin: 0 auto; height: auto; margin-bottom: 32px;">
            <p>Toma una foto de tu <strong style="color: #785CEC;">DNI</strong>, <strong style="color: #785CEC;">NIE</strong> o <strong style="color: #785CEC;">Pasaporte</strong> por delante y por detrás</p>
            <div class="button-container">
                <button type="button" class="submit-button" id="upload-button">
                    <i class="fas fa-camera"></i> Continuar
                </button>
            </div>
        <?php endif; ?>
    </div>

    <div class="qr-container registration-container">
        <img src="<?php echo home_url('/wp-content/uploads/2024/08/QRcode.svg'); ?>" alt="QR Code">
        <div class="qr-container__text">
            <p><strong>¿Tienes dificultades con tu cámara?</strong></p>
            <p>Escanea el QR y toma una foto con tu teléfono inteligente</p>
        </div>
    </div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Переходимо до другого кроку при натисканні кнопки "Continuar"
    $('#upload-button').on('click', function() {
        window.location.href = '?step-2';
    });

    // Обробка форми на кроці 2
    $('#photo-form').on('submit', function(e) {
        var fileInput = $('#photo-input');
        if (fileInput.val()) {
            // Форма відправляється звичайним способом
        } else {
            e.preventDefault();
            alert('Por favor, selecciona una foto primero.');
        }
    });

    // Вибір фото при натисканні на контейнер
    $('#photo-container').on('click', function() {
        $('#photo-input')[0].click(); // Використовуємо DOM-метод click()
    });

    // Запобігаємо бульбашці події click від #photo-input
    $('#photo-input').on('click', function(event) {
        event.stopPropagation();
    });

    // Відображення вибраного фото
    $('#photo-input').on('change', function(e) {
        if (e.target.files && e.target.files[0]) {
            var reader = new FileReader();
            reader.onload = function(event) {
                $('#photo-container img').attr('src', event.target.result).css({
                    'transform': 'translate(-50%, -50%) scale(0.5)',
                    'opacity': '1',
                    'position': 'absolute',
                    'top': '50%',
                    'left': '50%'
                });
            };
            reader.readAsDataURL(e.target.files[0]);
        }
    });

    // Обробка форми на кроку 3
    $('#nif-form').on('submit', function(e) {
        var nif_number = $('#nif_number').val();
        if (nif_number) {
            // Форма відправляється звичайним способом
        } else {
            e.preventDefault();
            alert('Por favor, introduce tu NIF o NIE.');
        }
    });

    // Обробка форми на кроку 5
    $('#cif-form').on('submit', function(e) {
        var cif_number = $('#cif_number').val();
        if (cif_number) {
            // Форма відправляється звичайним способом
        } else {
            e.preventDefault();
            alert('Por favor, introduce el CIF de la empresa.');
        }
    });

    // Обробка вибору та видалення файлів
    function handleFileSelect(inputElement, containerSelector, filenameSelector, removeButtonSelector) {
        var fileName = inputElement.files[0].name;
        $(filenameSelector).text(fileName).show();
        $(removeButtonSelector).show();
    }

    $('#dni-nie-upload').on('change', function() {
        handleFileSelect(this, '#dni-nie-upload-container', '#dni-nie-filename', '#dni-nie-remove');
    });

    $('#recibo-upload').on('change', function() {
        handleFileSelect(this, '#recibo-upload-container', '#recibo-filename', '#recibo-remove');
    });

    $('#documento-upload').on('change', function() {
        handleFileSelect(this, '#documento-upload-container', '#documento-filename', '#documento-remove');
    });

    $('#dni-nie-upload-empresa').on('change', function() {
        handleFileSelect(this, '#dni-nie-upload-empresa-container', '#dni-nie-empresa-filename', '#dni-nie-empresa-remove');
    });

    $('#cif-upload').on('change', function() {
        handleFileSelect(this, '#cif-upload-container', '#cif-filename', '#cif-remove');
    });

    // Обробка кнопки "Volver"
    $('#volver-step-2-button').on('click', function() {
        window.history.back();
    });

    $('#volver-step-3-button').on('click', function() {
        window.location.href = '?step-2';
    });

    $('#volver-step-5-button').on('click', function() {
        window.location.href = '?step-3';
    });

    $('#volver-step-4-button').on('click', function() {
        window.location.href = '?step-3';
    });

    $('#volver-step-6-button').on('click', function() {
        window.location.href = '?step-5';
    });

    window.removeFile = function(inputId, filenameId, removeButtonId) {
        $('#' + inputId).val('');
        $('#' + filenameId).hide();
        $('#' + removeButtonId).hide();
        $('#' + inputId + '-container').text('Seleccionar archivo').css({ 'background-color': '#e0e0e0', 'color': '#000' });
    };
});
</script>

    <style>
        .submit-button {
            background-color: #78B757;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 16px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-block;
            align-items: center;
            justify-content: center;
            margin: 5px;
            text-decoration: none;
        }

        .submit-button i {
            margin-right: 5px;
        }

        /* Стиль для кнопки "Volver" */
        .volver-button {
            border: 2px solid #459AD4;
            background: transparent;
            color: #459AD4;
            font-size: 18px;
            font-weight: 600;
            line-height: 21.78px;
            border-radius: 8px;
            cursor: pointer;
            padding: 8px 16px;
            margin: 5px;
        }

        .volver-button:hover {
            color: #fff;
            background: #459AD4;
        }

        /* Стиль для кнопки "¿No eres un autonomo?" */
        a.submit-button.link-button {
            background-color: #CE63CC; /* Залишаємо оригінальний колір */
            color: white;
            text-decoration: none;
            margin-top: 10px;
        }

        a.submit-button.link-button:hover {
            background-color: #a14bad; /* Темніший відтінок при наведенні */
        }

        .qr-container {
            text-align: center;
            display: none !important;
        }

        .photo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f9f9f9;
            height: 300px;
            cursor: pointer;
            position: relative;
        }

        .photo-container img {
            cursor: pointer;
        }

        .file-upload-container {
            margin-bottom: 15px;
        }

        .file-upload {
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #e0e0e0;
            border-radius: 8px;
            padding: 16px 0;
            cursor: pointer;
            color: #000;
        }

        .file-upload-remove {
            color: #CE63CC;
            cursor: pointer;
            text-decoration: underline;
            display: none;
            margin-top: 10px;
        }

        #city-selection .select2-container {
            width: 100% !important;   
        }

        /* Контейнер для кнопок */
        .button-container {
            display: flex;
            justify-content: center;
            gap: 10px; /* Відстань між кнопками */
            flex-wrap: wrap;
        }
    </style>
    <?php
    }
    // Обробка форми після надсилання
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $user_id = get_current_user_id();

        // Створюємо папку для зберігання файлів, якщо вона не існує
        $upload_dir = WP_CONTENT_DIR . '/user_verifications/' . $user_id . '/';
        if (!file_exists($upload_dir)) {
            wp_mkdir_p($upload_dir);
        }

        // Перевіряємо, на якому кроці ми знаходимося
        if (isset($_GET['step-2']) && isset($_FILES['photo_document'])) {
            // Обробка форми з кроку 2
            $file_fields = array(
                'photo_document' => 'photo_document',
            );

            foreach ($file_fields as $field => $meta_key) {
                if ($_FILES[$field]['error'] == UPLOAD_ERR_OK) {
                    $file_name = sanitize_file_name($_FILES[$field]['name']);
                    $file_tmp = $_FILES[$field]['tmp_name'];
                    $destination = $upload_dir . $file_name;

                    if (move_uploaded_file($file_tmp, $destination)) {
                        update_user_meta($user_id, $meta_key, $destination);
                    }
                }
            }

            // Перенаправляємо на крок 3
            wp_redirect(add_query_arg('step-3', '', get_permalink()));
            exit;

        } elseif (isset($_GET['step-3']) && isset($_POST['nif_number'])) {
            // Обробка форми з кроку 3 для autonomo
            $nif_number = sanitize_text_field($_POST['nif_number']);
            update_user_meta($user_id, 'nif_number', $nif_number);

            // Встановлюємо тип користувача як 'autonomo'
            update_user_meta($user_id, 'user_type', 'autonomo');

            // Перенаправляємо на крок 4 (Confirma que eres autonomo)
            wp_redirect(add_query_arg('step-4', '', get_permalink()));
            exit;

        } elseif (isset($_GET['step-5']) && isset($_POST['cif_number'])) {
            // Обробка форми з кроку 5 для empresa
            $cif_number = sanitize_text_field($_POST['cif_number']);
            update_user_meta($user_id, 'cif_number', $cif_number);

            // Встановлюємо тип користувача як 'empresa'
            update_user_meta($user_id, 'user_type', 'empresa');

            // Перенаправляємо на крок 6 (Confirma que eres una empresa)
            wp_redirect(add_query_arg('step-6', '', get_permalink()));
            exit;

        } elseif (isset($_GET['step-4']) && isset($_POST['nombre']) && isset($_POST['apellidos'])) {
            // Обробка форми з кроку 4 (Confirma que eres autonomo)

            // Зберігаємо ім'я та прізвище
            $nombre = sanitize_text_field($_POST['nombre']);
            $apellidos = sanitize_text_field($_POST['apellidos']);
            update_user_meta($user_id, 'client_full_name', $nombre); // Зберігаємо під 'client_full_name'
            update_user_meta($user_id, 'surname', $apellidos); // Зберігаємо під 'surname'

            // Обробка завантажених файлів
            $file_fields = array(
                'dni_number' => 'dni_document',
                'recibo' => 'recibo_document',
                'documento' => 'actividad_document',
            );

            foreach ($file_fields as $field => $meta_key) {
                if ($_FILES[$field]['error'] == UPLOAD_ERR_OK) {
                    $file_name = sanitize_file_name($_FILES[$field]['name']);
                    $file_tmp = $_FILES[$field]['tmp_name'];
                    $destination = $upload_dir . $file_name;

                    if (move_uploaded_file($file_tmp, $destination)) {
                        update_user_meta($user_id, $meta_key, $destination);
                    }
                }
            }

            // Оновлюємо статус верифікації
            update_user_meta($user_id, 'identidad_status', 'pending');

            // Перенаправляємо на сторінку успішного завершення
            wp_redirect('/verification/');
            exit;

        } elseif (isset($_GET['step-6']) && isset($_POST['nombre_empresa']) && isset($_POST['apellidos_empresa'])) {
            // Обробка форми з кроку 6 (Confirma que eres una empresa)

            // Зберігаємо ім'я та прізвище
            $nombre_empresa = sanitize_text_field($_POST['nombre_empresa']);
            $apellidos_empresa = sanitize_text_field($_POST['apellidos_empresa']);
            update_user_meta($user_id, 'nombre_empresa', $nombre_empresa);
            update_user_meta($user_id, 'apellidos_empresa', $apellidos_empresa);

            // Обробка завантажених файлів
            $file_fields = array(
                'dni_number_empresa' => 'dni_document_empresa',
                'cif_document' => 'cif_document',
            );

            foreach ($file_fields as $field => $meta_key) {
                if ($_FILES[$field]['error'] == UPLOAD_ERR_OK) {
                    $file_name = sanitize_file_name($_FILES[$field]['name']);
                    $file_tmp = $_FILES[$field]['tmp_name'];
                    $destination = $upload_dir . $file_name;

                    if (move_uploaded_file($file_tmp, $destination)) {
                        update_user_meta($user_id, $meta_key, $destination);
                    }
                }
            }

            // Оновлюємо статус верифікації
            update_user_meta($user_id, 'identidad_status', 'pending');

            // Перенаправляємо на сторінку успішного завершення
            wp_redirect('/verification/');
            exit;
        }
    }

    return ob_get_clean();
}
add_shortcode('yotu_verification_step_identity', 'yotu_verification_step_identity_shortcode');
?>
