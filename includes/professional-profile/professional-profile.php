<?php
/**
 * Шорткод для отображения и редактирования профиля профессионала.
 */

// Запрещаем прямой доступ к файлу
if (!defined('ABSPATH')) {
    exit; // Выход, если доступ напрямую
}

// Подключение стилей и скриптов
function yotu_enqueue_professional_profile_assets() {
    wp_enqueue_style('yotu-professional-profile', plugin_dir_url(__FILE__) . 'professional-profile.css');

    // Подключаем Select2
    wp_enqueue_style('select2-css', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css');
    wp_enqueue_script('select2-js', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js', array('jquery'), '4.0.13', true);


wp_enqueue_script('yotu-professional-profile-js', plugin_dir_url(__FILE__) . 'professional-profile.js', array('jquery'), '1.0', true);
    // Подключаем Leaflet.js
    wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.7.1/dist/leaflet.css');
    wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.7.1/dist/leaflet.js', array(), '1.7.1', true);

    // Получаем URL плагина
    $plugin_url = plugins_url('', dirname(__FILE__));

    // Передаем данные в скрипт
    wp_localize_script('select2-js', 'yotu_ajax', array(
        'professions_json_url' => $plugin_url . '/auth/professions.json',
        'cities_json_url' => plugin_dir_url(dirname(__FILE__)) . 'auth/cities.json',
    ));
}
add_action('wp_enqueue_scripts', 'yotu_enqueue_professional_profile_assets');

// Шорткод для отображения профиля
function yotu_professional_profile_shortcode() {
    if (!is_user_logged_in()) {
        return '<p>Por favor, inicie sesión para ver su perfil.</p>';
    }

    $current_user = wp_get_current_user();
    $allowed_roles = array('profesional', 'administrator');
    $user_roles = $current_user->roles;

    if (!array_intersect($allowed_roles, $user_roles)) {
        return '<p>No tiene acceso a esta página.</p>';
    }

    // Обработка отправки формы
    $message = '';
    $active_tab = 'datos_personales'; // По умолчанию активная вкладка

    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['yotu_save_profile_nonce']) && wp_verify_nonce($_POST['yotu_save_profile_nonce'], 'yotu_save_profile')) {
        $user_id = get_current_user_id();

        // Обновляем имя и фамилию
        $user_data = array(
            'ID'         => $user_id,
            'first_name' => sanitize_text_field($_POST['first_name_custom']),
            'last_name'  => sanitize_text_field($_POST['surname']),
        );
        $user_update_result = wp_update_user($user_data);

        if (is_wp_error($user_update_result)) {
            $message = '<p class="error">No se pudo actualizar el perfil.</p>';
        } else {
            // Обновляем дату рождения
            $birth_day = sanitize_text_field($_POST['birth_day']);
            $birth_month = sanitize_text_field($_POST['birth_month']);
            $birth_year = sanitize_text_field($_POST['birth_year']);
            $birth_date = $birth_year . '-' . $birth_month . '-' . $birth_day;

            update_user_meta($user_id, 'birth_date', $birth_date);

            // Оновлюємо поле "services"
if (isset($_POST['services']) && is_array($_POST['services'])) {
    $services = array_map('sanitize_text_field', $_POST['services']);
    update_user_meta($user_id, 'services', $services);
} else {
    update_user_meta($user_id, 'services', array());
}


            // Обновляем описание профиля
            update_user_meta($user_id, 'profile_description', sanitize_textarea_field($_POST['profile_description']));

            // Обновляем название компании (новое поле)
            update_user_meta($user_id, 'company_name', sanitize_text_field($_POST['company_name']));

            // Обработка загрузки изображения профиля
            if (!empty($_FILES['profile_image']['name'])) {
                require_once(ABSPATH . 'wp-admin/includes/image.php');
                require_once(ABSPATH . 'wp-admin/includes/file.php');
                require_once(ABSPATH . 'wp-admin/includes/media.php');

                $attachment_id = media_handle_upload('profile_image', 0);
                if (!is_wp_error($attachment_id)) {
                    update_user_meta($user_id, 'profile_image', $attachment_id);
                } else {
                    $message = '<p class="error">No se pudo cargar la imagen.</p>';
                }
            }

            // Обновляем выбранные зоны работы
            if (isset($_POST['selected_work_area'])) {
                $selected_work_area = wp_unslash($_POST['selected_work_area']);
                update_user_meta($user_id, 'selected_work_area', $selected_work_area);

                // Обновляем поле 'location' с городами и радиусами
                $work_areas_array = json_decode($selected_work_area, true);
                $locations = array();
                if (is_array($work_areas_array)) {
                    foreach ($work_areas_array as $zone) {
                        $city = sanitize_text_field($zone['city']);
                        $radius_km = intval($zone['radius']) / 1000; // Переводим метры в км
                        $locations[] = $city . ' (' . $radius_km . ' km)';
                    }
                }
                $location = implode(', ', $locations);
                update_user_meta($user_id, 'location', $location);
            }

            // Сообщение об успешном сохранении
            if (empty($message)) {
                $message = '<p class="success">Perfil actualizado con éxito.</p>';
            }
        }

        // Устанавливаем активную вкладку после сохранения
        if (isset($_POST['active_tab'])) {
            $active_tab = sanitize_text_field($_POST['active_tab']);
        }
    }

    // Получение данных профиля
    $profile_image = get_user_meta($current_user->ID, 'profile_image', true);
    $name = $current_user->first_name;
    $surname = $current_user->last_name;
    $birth_date = get_user_meta($current_user->ID, 'birth_date', true);
    $services = get_user_meta($current_user->ID, 'services', true);
    if (!is_array($services)) {
        $services = array();
    }
    $location = get_user_meta($current_user->ID, 'location', true);
    $selected_work_area = get_user_meta($current_user->ID, 'selected_work_area', true);
    $selected_work_area_json = !empty($selected_work_area) ? $selected_work_area : '[]';
    $company_name = get_user_meta($current_user->ID, 'company_name', true);

    // Получаем URL плагина для JavaScript
    $plugin_url = plugins_url('', dirname(__FILE__));
    $professions_json_url = $plugin_url . '/auth/professions.json';
    $cities_json_url = plugin_dir_url(dirname(__FILE__)) . 'auth/cities.json';

    ob_start();
    ?>
    <div class="professional-profile-container yotu-professional-profile">
        <aside class="profile-sidebar">
            <nav>
                <ul>
                    <li><a href="#" class="tab-link <?php echo ($active_tab == 'datos_personales') ? 'active' : ''; ?>" data-tab="datos_personales">Datos personales</a></li>
                    <li><a href="#" class="tab-link <?php echo ($active_tab == 'documentos') ? 'active' : ''; ?>" data-tab="documentos">Documentos</a></li>
                    <li><a href="#" class="tab-link <?php echo ($active_tab == 'factures') ? 'active' : ''; ?>" data-tab="factures">Facturas</a></li>
                    <li><a href="#" class="tab-link <?php echo ($active_tab == 'foto') ? 'active' : ''; ?>" data-tab="foto">Foto</a></li>
                    <li><a href="#" class="tab-link <?php echo ($active_tab == 'cambiar_email') ? 'active' : ''; ?>" data-tab="cambiar_email">Cambiar e-mail</a></li>
                    <li><a href="#" class="tab-link <?php echo ($active_tab == 'cambiar_movil') ? 'active' : ''; ?>" data-tab="cambiar_movil">Cambiar móvil</a></li>
                    <li><a href="#" class="tab-link <?php echo ($active_tab == 'cambiar_contraseña') ? 'active' : ''; ?>" data-tab="cambiar_contraseña">Cambiar contraseña</a></li>
                </ul>
            </nav>
        </aside>
        <main class="profile-content">
            <!-- Сообщение об успешном сохранении -->
            <?php if (!empty($message)) echo $message; ?>

            <!-- Вкладка "Datos personales" -->
            <div class="tab-content <?php echo ($active_tab == 'datos_personales') ? 'active' : ''; ?>" id="datos_personales">
                <form id="professional-profile-form" method="post" enctype="multipart/form-data">
    <div class="profile-image-container">
        <div class="profile-image-preview" style="background-image: url('<?php echo esc_url($profile_image ? wp_get_attachment_url($profile_image) : plugin_dir_url(__FILE__) . 'assets/default-profile.png'); ?>');"></div>
        <div class="profile-image-box">
            <span class="change-photo-label-text">Imágenes de perfil</span>
            <label for="profile-image" class="change-photo-label">Cambiar la foto</label>
        </div>
        <input type="file" id="profile-image" name="profile_image" accept="image/*">
        <!-- Лоадер -->
        <div id="profile-image-loader" style="display: none;">Loading...</div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name_custom">Nombre</label>
                            <input type="text" id="first_name_custom" name="first_name_custom" value="<?php echo esc_attr($name); ?>">
                        </div>
                        <div class="form-group">
                            <label for="surname">Apellido</label>
                            <input type="text" id="surname" name="surname" value="<?php echo esc_attr($surname); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Fecha de nacimiento</label>
                        <div class="date-selects">
                            <?php
                            $birth_date_parts = explode('-', $birth_date);
                            $selected_year = isset($birth_date_parts[0]) ? $birth_date_parts[0] : '';
                            $selected_month = isset($birth_date_parts[1]) ? $birth_date_parts[1] : '';
                            $selected_day = isset($birth_date_parts[2]) ? $birth_date_parts[2] : '';
                            ?>
                            <select name="birth_day">
                                <option value="">Día</option>
                                <?php for ($i = 1; $i <= 31; $i++) : ?>
                                    <option value="<?php echo sprintf('%02d', $i); ?>" <?php selected($selected_day, sprintf('%02d', $i)); ?>><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                            <select name="birth_month">
                                <option value="">Mes</option>
                                <?php
                                $months = array('Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre');
                                foreach ($months as $index => $month) :
                                    $month_number = sprintf('%02d', $index + 1);
                                ?>
                                    <option value="<?php echo $month_number; ?>" <?php selected($selected_month, $month_number); ?>><?php echo $month; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="birth_year">
                                <option value="">Año</option>
                                <?php for ($i = date('Y'); $i >= 1900; $i--) : ?>
                                    <option value="<?php echo $i; ?>" <?php selected($selected_year, $i); ?>><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Новое поле для названия компании -->
                    <div class="form-group">
                        <label for="company_name">Especifique el nombre que verán los clientes</label>
                        <input type="text" id="company_name" name="company_name" placeholder="Build Express" value="<?php echo esc_attr($company_name); ?>">
                    </div>

                    <div class="form-group">
                        <label for="services">¿Qué servicios ofrece?</label>
                        <select id="services" name="services[]" multiple="multiple" style="width: 100%;"></select>
                    </div>

                    <div class="form-group">
                        <label for="profile_description">Descripción de su perfil</label>
                        <textarea id="profile_description" name="profile_description" placeholder="Cuénteme brevemente quién es y a qué se dedica."><?php echo esc_textarea(get_user_meta(get_current_user_id(), 'profile_description', true)); ?></textarea>
                    </div>

                    <!-- Интерфейс выбора городов и карты -->
                    <div class="form-group">
                        <label for="city-select">Localización</label>
                        <select id="city-select" name="cities[]" multiple="multiple" placeholder="Añadir zona" style="width: 100%;"></select>
                    </div>

                    <!-- Ползунок радиуса -->
                    <div id="radius-control" style="margin-bottom: 20px; display: flex; align-items: center;">
                        <label for="radius-slider" style="margin-right: 10px;">Radio (km):</label>
                        <input type="range" id="radius-slider" min="1" max="100" value="10" style="flex: 1;">
                        <span id="radius-value" style="margin-left: 10px;">10 km</span>
                    </div>

                    <!-- Контейнер для карты -->
                    <div id="map-container" style="width: 100%; height: 400px; margin-bottom: 20px;"></div>

                    <!-- Контейнер для выбранных зон -->
                    <div id="selected-zones-container" style="margin-bottom: 20px;">
                        <h3>Zonas seleccionadas</h3>
                        <ul id="selected-zones-list">
                            <!-- Зоны будут добавляться здесь -->
                        </ul>
                    </div>

                    <!-- Скрытое поле для хранения выбранных зон -->
                    <input type="hidden" name="selected_work_area" id="selected_work_area" value=''>
                    <input type="hidden" name="active_tab" value="datos_personales">
                    
                    <?php wp_nonce_field('yotu_save_profile', 'yotu_save_profile_nonce'); ?>
                    <button type="submit" class="save-button">Guardar cambios</button>
                </form>
            </div>

            <!-- Вкладка "Documentos" -->
            <div class="tab-content <?php echo ($active_tab == 'documentos') ? 'active' : ''; ?>" id="documentos" style="display: none;">
                <?php
                // Подключаем файл professional-docs.php
                include plugin_dir_path(__FILE__) . 'professional-docs.php';
                ?>
            </div>
            
            <div class="tab-content <?php echo ($active_tab == 'factures') ? 'active' : ''; ?>" id="factures" style="display: none;">
                <?php
                // Подключаем файл professional-docs.php
                include plugin_dir_path(__FILE__) . 'professional-factures.php';
                ?>
            </div>

            <!-- Вкладка "Foto" -->
            <div class="tab-content <?php echo ($active_tab == 'foto') ? 'active' : ''; ?>" id="foto" style="display: none;">
                <?php
                // Подключаем файл professional-foto.php
                include plugin_dir_path(__FILE__) . 'professional-foto.php';
                ?>
            </div>

            <!-- Вкладка "Cambiar e-mail" -->
            <div class="tab-content <?php echo ($active_tab == 'cambiar_email') ? 'active' : ''; ?>" id="cambiar_email" style="display: none;">
                <?php
                // Подключаем файл change-email.php
                include plugin_dir_path(__FILE__) . 'change-email.php';
                ?>
            </div>

            <!-- Вкладка "Cambiar móvil" -->
            <div class="tab-content <?php echo ($active_tab == 'cambiar_movil') ? 'active' : ''; ?>" id="cambiar_movil" style="display: none;">
                <?php
                // Подключаем файл change-movil.php (Убедитесь, что такой файл существует)
                include plugin_dir_path(__FILE__) . 'cambiar-movil.php';
                ?>
            </div>

            <!-- Вкладка "Cambiar contraseña" -->
            <div class="tab-content <?php echo ($active_tab == 'cambiar_contraseña') ? 'active' : ''; ?>" id="cambiar_contraseña" style="display: none;">
                <?php
                // Подключаем файл change-password.php
                include plugin_dir_path(__FILE__) . 'change-password.php';
                ?>
            </div>
            
            
        </main>
    </div>

    <!-- Инициализация Select2, карты и переключения вкладок -->
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Переключение вкладок
        $('.tab-link').on('click', function(e) {
            e.preventDefault();
            var tabId = $(this).data('tab');

            $('.tab-link').removeClass('active');
            $(this).addClass('active');

            $('.tab-content').removeClass('active').hide();
            $('#' + tabId).addClass('active').show();

            // Обновляем скрытое поле active_tab
            $('input[name="active_tab"]').val(tabId);

            // Сохраняем активную вкладку в localStorage
            localStorage.setItem('activeTab', tabId);
        });

        // Устанавливаем активную вкладку из localStorage при загрузке страницы
        var savedTab = localStorage.getItem('activeTab');
        if (savedTab) {
            $('.tab-link').removeClass('active');
            $('.tab-content').removeClass('active').hide();

            $('.tab-link[data-tab="' + savedTab + '"]').addClass('active');
            $('#' + savedTab).addClass('active').show();

            $('input[name="active_tab"]').val(savedTab);
        }

        // Ініціалізація Select2 для послуг
$.getJSON('<?php echo $professions_json_url; ?>', function(data) {
    var professions = data;

    $('#services').select2({
        data: professions,
        placeholder: 'Seleccione los servicios',
        allowClear: true
    });

    var selectedServices = <?php echo json_encode($services); ?>;
    if (selectedServices) {
        $('#services').val(selectedServices).trigger('change');
    }
}).fail(function(jqxhr, textStatus, error) {
    console.error('Error loading professions.json:', textStatus, error);
});

        // Инициализация Select2 для выбора городов
        var citiesCoords = {};
        var selectedZones = [];
        var map;

        $.getJSON('<?php echo $cities_json_url; ?>', function(data) {
            var cities = data.map(function(city) {
                citiesCoords[city.text] = [parseFloat(city.lat), parseFloat(city.lng)];
                return {
                    id: city.text,
                    text: city.text
                };
            });

            $('#city-select').select2({
                data: cities,
                placeholder: 'Añadir zona',
                allowClear: true
            });

            // Инициализация карты
            initializeMap();

            // Загрузка сохранённых зон
            var savedZones = <?php echo $selected_work_area_json; ?>;
            if (savedZones.length > 0) {
                selectedZones = savedZones;

                // Извлекаем названия городов
                var selectedCities = savedZones.map(function(zone) {
                    return zone.city;
                });

                // Устанавливаем выбранные города в Select2
                $('#city-select').val(selectedCities).trigger('change');

                // Обновляем карту и список
                updateMapAndList();
            }

            // Обработчики событий
            $('#city-select').on('change', function() {
                var selectedCities = $(this).val();
                selectedZones = [];

                selectedCities.forEach(function(cityName) {
                    if (citiesCoords[cityName]) {
                        var coords = citiesCoords[cityName];
                        var radius = parseInt($('#radius-slider').val()) * 1000; // Преобразуем км в метры
                        selectedZones.push({
                            city: cityName,
                            lat: coords[0],
                            lng: coords[1],
                            radius: radius
                        });
                    }
                });

                updateMapAndList();
            });

            $('#radius-slider').on('input', function() {
                var radiusKm = $(this).val();
                $('#radius-value').text(radiusKm + ' km');

                selectedZones.forEach(function(zone) {
                    zone.radius = radiusKm * 1000; // Преобразуем км в метры
                });

                updateMapAndList();
            });

            // Перед отправкой формы обновляем скрытое поле
            $('#professional-profile-form').on('submit', function() {
                $('#selected_work_area').val(JSON.stringify(selectedZones));
            });
        });

        function initializeMap() {
            map = L.map('map-container').setView([40.4168, -3.7038], 6); // Центрируем на Испании

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
        }

        function updateMapAndList() {
            // Очищаем карту от предыдущих кругов
            map.eachLayer(function(layer) {
                if (layer instanceof L.Circle) {
                    map.removeLayer(layer);
                }
            });

            $('#selected-zones-list').empty();

            selectedZones.forEach(function(zone) {
                L.circle([zone.lat, zone.lng], { radius: zone.radius }).addTo(map);

                var listItem = $('<li>').text(zone.city + ' (Radio: ' + (zone.radius / 1000) + ' km)');
                $('#selected-zones-list').append(listItem);
            });
        }
    });
    </script>

    <style>
    .success {
        color: green;
    }
    .error {
        color: red;
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }
    .tab-link.active {
        font-weight: bold;
    }
    
    
    </style>
    <?php
    return ob_get_clean();
}

// AJAX обробник для збереження документів професіонала
function save_professional_docs_ajax() {
    // Перевірка nonce для безпеки
    if (!isset($_POST['professional_docs_nonce']) || !wp_verify_nonce($_POST['professional_docs_nonce'], 'save_professional_docs')) {
        wp_send_json_error('Nonce verification failed');
        wp_die();
    }

    $user_id = get_current_user_id();

    // Отримуємо тип користувача
    $user_type = get_user_meta($user_id, 'user_type', true);

    // Додаткове логування для відлагодження
    error_log('User ID: ' . $user_id);
    error_log('User Type: ' . $user_type);

    if (empty($user_type) || !in_array($user_type, array('autonomo', 'empresa'))) {
        wp_send_json_error('Invalid user type.');
        wp_die();
    }

    // Створюємо папку для зберігання файлів, якщо вона не існує
    $upload_dir = wp_upload_dir();
    $destination_dir = $upload_dir['basedir'] . '/user_verifications/' . $user_id . '/';
    if (!file_exists($destination_dir)) {
        wp_mkdir_p($destination_dir);
    }

    // Визначаємо поля для обробки залежно від типу користувача
    $file_fields = array(
        'dni_document_file' => 'dni_document',
    );

    if ($user_type === 'autonomo') {
        $file_fields['recibo_document_file'] = 'recibo_document';
        $file_fields['actividad_document_file'] = 'actividad_document';
    } elseif ($user_type === 'empresa') {
        $file_fields['cif_document_file'] = 'cif_document';
    }

    $errors = array();

    // Обробка файлів
    foreach ($file_fields as $field => $meta_key) {
        if (isset($_FILES[$field])) {
            if ($_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                // Отримуємо інформацію про файл
                $file = $_FILES[$field];

                // Перевірка типу файлу
                $allowed_types = array('application/pdf', 'image/jpeg', 'image/png', 'image/gif');
                if (!in_array($file['type'], $allowed_types)) {
                    $errors[] = 'Недопустимый тип файла для ' . $meta_key . '.';
                    continue;
                }

                // Санітизація імені файлу
                $file_name = sanitize_file_name($file['name']);
                $destination = $destination_dir . $file_name;

                // Переміщення файлу у цільову папку
                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    // Видаляємо попередній файл, якщо він існує
                    $existing_file = get_user_meta($user_id, $meta_key, true);
                    if ($existing_file && file_exists($existing_file)) {
                        unlink($existing_file);
                    }

                    // Оновлюємо мета-поле користувача з новим шляхом до файлу
                    update_user_meta($user_id, $meta_key, $destination);
                    // Встановлюємо статус на "pending"
                    update_user_meta($user_id, $meta_key . '_status', 'pending');
                } else {
                    $errors[] = 'Не вдалося зберегти файл ' . $file_name . '.';
                }
            } elseif ($_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE) {
                $errors[] = 'Помилка завантаження файлу ' . $field . '.';
            }
        }
    }

    // Перевірка текстових полів залежно від типу користувача
    if ($user_type === 'empresa') {
        // Отримання полів з форми
        $nombre_empresa = isset($_POST['nombre_empresa']) ? sanitize_text_field($_POST['nombre_empresa']) : '';
        $cif_number = isset($_POST['cif_number']) ? sanitize_text_field($_POST['cif_number']) : '';
        $domicilio = isset($_POST['domicilio']) ? sanitize_text_field($_POST['domicilio']) : '';
        $codigo_postal = isset($_POST['codigo_postal']) ? sanitize_text_field($_POST['codigo_postal']) : '';
        $ciudad = isset($_POST['ciudad']) ? sanitize_text_field($_POST['ciudad']) : '';
        $region = isset($_POST['region']) ? sanitize_text_field($_POST['region']) : '';

        // Перевірка обов'язкових полів для 'empresa'
        if (empty($nombre_empresa)) {
            $errors[] = 'Debe ingresar el Nombre de la empresa.';
        }
        if (empty($cif_number)) {
            $errors[] = 'Debe ingresar el CIF de la empresa.';
        }
        if (empty($domicilio)) {
            $errors[] = 'Debe ingresar el Domicilio de la empresa.';
        }
        if (empty($codigo_postal)) {
            $errors[] = 'Debe ingresar el Código Postal.';
        }
        if (empty($ciudad)) {
            $errors[] = 'Debe ingresar la Ciudad de la empresa.';
        }
        if (empty($region)) {
            $errors[] = 'Debe ingresar la Región.';
        }

        // Оновлюємо мета-поля, якщо є значення
        if (!empty($nombre_empresa)) {
            update_user_meta($user_id, 'nombre_empresa', $nombre_empresa);
        }
        if (!empty($cif_number)) {
            update_user_meta($user_id, 'cif_number', $cif_number);
        }
        if (!empty($domicilio)) {
            update_user_meta($user_id, 'domicilio', $domicilio);
        }
        if (!empty($codigo_postal)) {
            update_user_meta($user_id, 'codigo_postal', $codigo_postal);
        }
        if (!empty($ciudad)) {
            update_user_meta($user_id, 'ciudad', $ciudad);
        }
        if (!empty($region)) {
            update_user_meta($user_id, 'region', $region);
        }
    } elseif ($user_type === 'autonomo') {
        // Отримання полів з форми
        $nombre = isset($_POST['nombre']) ? sanitize_text_field($_POST['nombre']) : '';
        $apellidos = isset($_POST['apellidos']) ? sanitize_text_field($_POST['apellidos']) : '';
        $direccion_facturas = isset($_POST['direccion_facturas']) ? sanitize_text_field($_POST['direccion_facturas']) : '';
        $domicilio = isset($_POST['domicilio']) ? sanitize_text_field($_POST['domicilio']) : '';
        $codigo_postal = isset($_POST['codigo_postal']) ? sanitize_text_field($_POST['codigo_postal']) : '';
        $ciudad = isset($_POST['ciudad']) ? sanitize_text_field($_POST['ciudad']) : '';
        $region = isset($_POST['region']) ? sanitize_text_field($_POST['region']) : '';
        $nif_number = isset($_POST['nif_number']) ? sanitize_text_field($_POST['nif_number']) : '';

        // Перевірка обов'язкових полів для 'autonomo'
        if (empty($nombre)) {
            $errors[] = 'Debe ingresar el Nombre.';
        }
        if (empty($apellidos)) {
            $errors[] = 'Debe ingresar los Apellidos.';
        }
        if (empty($direccion_facturas)) {
            $errors[] = 'Debe ingresar la Dirección para las facturas.';
        }
        if (empty($domicilio)) {
            $errors[] = 'Debe ingresar el Domicilio.';
        }
        if (empty($codigo_postal)) {
            $errors[] = 'Debe ingresar el Código Postal.';
        }
        if (empty($ciudad)) {
            $errors[] = 'Debe ingresar la Ciudad.';
        }
        if (empty($region)) {
            $errors[] = 'Debe ingresar la Región.';
        }
        if (empty($nif_number)) {
            $errors[] = 'Debe ingresar el NIF.';
        }

        // Оновлюємо мета-поля, якщо є значення
        if (!empty($nombre)) {
            update_user_meta($user_id, 'nombre', $nombre);
        }
        if (!empty($apellidos)) {
            update_user_meta($user_id, 'apellidos', $apellidos);
        }
        if (!empty($direccion_facturas)) {
            update_user_meta($user_id, 'direccion_facturas', $direccion_facturas);
        }
        if (!empty($domicilio)) {
            update_user_meta($user_id, 'domicilio', $domicilio);
        }
        if (!empty($codigo_postal)) {
            update_user_meta($user_id, 'codigo_postal', $codigo_postal);
        }
        if (!empty($ciudad)) {
            update_user_meta($user_id, 'ciudad', $ciudad);
        }
        if (!empty($region)) {
            update_user_meta($user_id, 'region', $region);
        }
        if (!empty($nif_number)) {
            update_user_meta($user_id, 'nif_number', $nif_number);
        }
    }

    /*
    // Видалено або закоментовано, щоб зробити поля необов'язковими
    foreach ($file_fields as $field => $meta_key) {
        if (empty(get_user_meta($user_id, $meta_key, true))) {
            // Додаємо дружні повідомлення
            if ($meta_key === 'dni_document') {
                $errors[] = 'You must upload a copy of your DNI/NIE.';
            } elseif ($meta_key === 'recibo_document') {
                $errors[] = 'You must upload a self-employed receipt.';
            } elseif ($meta_key === 'actividad_document') {
                $errors[] = 'You must upload an activity document.';
            } elseif ($meta_key === 'cif_document') {
                $errors[] = 'You must upload the CIF document.';
            }
        }
    }
    */

    if (!empty($errors)) {
        wp_send_json_error(implode('<br>', $errors));
        wp_die();
    }

    // Оновлюємо статус верифікації
    update_user_meta($user_id, 'identidad_status', 'pending');

    wp_send_json_success('Документи успішно збережено');
    wp_die();
}
add_action('wp_ajax_save_professional_docs', 'save_professional_docs_ajax');
add_action('wp_ajax_nopriv_save_professional_docs', 'save_professional_docs_ajax');











// AJAX обробник для видалення документів професіонала
function remove_professional_doc_ajax() {
    // Перевірка nonce
    if (!isset($_POST['professional_docs_nonce']) || !wp_verify_nonce($_POST['professional_docs_nonce'], 'save_professional_docs')) {
        wp_send_json_error('Nonce verification failed');
        wp_die();
    }

    $user_id = get_current_user_id();

    // Отримуємо тип користувача
    $user_type = get_user_meta($user_id, 'user_type', true);

    // Визначаємо дозволені типи файлів залежно від типу користувача
    $allowed_types = array('dni_document');
    if ($user_type === 'autonomo') {
        $allowed_types[] = 'recibo_document';
        $allowed_types[] = 'actividad_document';
    } elseif ($user_type === 'empresa') {
        $allowed_types[] = 'cif_document';
    }

    $file_type = isset($_POST['file_type']) ? sanitize_text_field($_POST['file_type']) : '';

    if (!in_array($file_type, $allowed_types)) {
        wp_send_json_error('Invalid file type');
        wp_die();
    }

    $file_path = get_user_meta($user_id, $file_type, true);
    if ($file_path && file_exists($file_path)) {
        unlink($file_path);
    }

    // Видаляємо мета-поле користувача
    delete_user_meta($user_id, $file_type);
    // Встановлюємо статус на "pending"
    update_user_meta($user_id, $file_type . '_status', 'pending');

    wp_send_json_success('Document removed');
}
add_action('wp_ajax_remove_professional_doc', 'remove_professional_doc_ajax');


/*обробка фото*/



// Обработка загрузки фотографий
function upload_portfolio_photos() {
    check_ajax_referer('upload_portfolio_photos', 'portfolio_photos_nonce');

    $user_id = get_current_user_id();
    $photo_ids = get_user_meta($user_id, 'portfolio_photos', true);
    if (!is_array($photo_ids)) {
        $photo_ids = array();
    }

    $uploaded_photos = array();

    if (!empty($_FILES['portfolio_photos'])) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $files = $_FILES['portfolio_photos'];

        foreach ($files['name'] as $key => $value) {
            if ($files['name'][$key]) {
                $file = array(
                    'name'     => $files['name'][$key],
                    'type'     => $files['type'][$key],
                    'tmp_name' => $files['tmp_name'][$key],
                    'error'    => $files['error'][$key],
                    'size'     => $files['size'][$key]
                );

                // Використовуємо media_handle_sideload для завантаження файлу
                $attachment_id = media_handle_sideload($file, 0);
                if (!is_wp_error($attachment_id)) {
                    $photo_ids[] = $attachment_id;
                    // Отримуємо URL фотографії
                    $photo_url = wp_get_attachment_url($attachment_id);
                    $uploaded_photos[] = array(
                        'id'  => $attachment_id,
                        'url' => $photo_url
                    );
                }
            }
        }

        update_user_meta($user_id, 'portfolio_photos', $photo_ids);
    }

    if (!empty($uploaded_photos)) {
        wp_send_json_success(array('photos' => $uploaded_photos));
    } else {
        wp_send_json_error('No photos were uploaded.');
    }
}
add_action('wp_ajax_upload_portfolio_photos', 'upload_portfolio_photos');


// Обработка удаления фотографии
function delete_portfolio_photo() {
    check_ajax_referer('upload_portfolio_photos', 'portfolio_photos_nonce');

    $user_id = get_current_user_id();
    $photo_id = intval($_POST['photo_id']);

    $photo_ids = get_user_meta($user_id, 'portfolio_photos', true);
    if (!is_array($photo_ids)) {
        $photo_ids = array();
    }

    if (in_array($photo_id, $photo_ids)) {
        wp_delete_attachment($photo_id, true);
        $photo_ids = array_diff($photo_ids, array($photo_id));
        update_user_meta($user_id, 'portfolio_photos', $photo_ids);
    }

    wp_send_json_success();
}
add_action('wp_ajax_delete_portfolio_photo', 'delete_portfolio_photo');

// Добавляем шорткод
add_shortcode('yotu_professional_profile', 'yotu_professional_profile_shortcode');
?>


