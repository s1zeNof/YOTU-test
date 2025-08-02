<?php
function yotu_verification_step_work_area_shortcode() {
    ob_start();

    // Підключаємо Select2 та Leaflet.js
    wp_enqueue_style('select2-css', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css');
    wp_enqueue_script('select2-js', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js', array('jquery'), '4.0.13', true);

    wp_enqueue_style('leaflet-css', 'https://unpkg.com/leaflet@1.7.1/dist/leaflet.css');
    wp_enqueue_script('leaflet-js', 'https://unpkg.com/leaflet@1.7.1/dist/leaflet.js', array(), '1.7.1', true);

    // Підключаємо власний скрипт
    wp_enqueue_script('yotu-verification-script', plugin_dir_url(__FILE__) . 'verification-step-work-area.js', array('jquery', 'select2-js', 'leaflet-js'), null, true);

    // Передаємо дані в скрипт
    wp_localize_script('yotu-verification-script', 'yotuData', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'cities_json_url' => plugin_dir_url(dirname(__FILE__) . '/../../') . 'includes/auth/cities.json', // Ваш коректний шлях
        'nonce' => wp_create_nonce('yotu_verification_nonce'),
        'selected_zones' => is_user_logged_in() ? get_user_meta(get_current_user_id(), 'selected_work_area', true) : ''
    ));

    ?>
    <div class="verification-step registration-container yotu-work-area" style="flex-direction: column; position: relative;">
        <h2>Área de trabajo</h2>

        <!-- Контейнер для додавання міста та вибраних міст -->
        <div id="add-city-container" style="margin-bottom: 20px; display: flex; align-items: center;">
            <div class="yotu-add-city-wrapper" style="position: relative;">
                <button id="add-city-button" class="city-button">Añadir zona</button>
                <div class="yotu-select2-wrapper" style="display: none;">
                    <select id="city-select" name="cities[]" multiple="multiple"></select>
                </div>
            </div>
            <div id="selected-cities" style="display: flex; flex-wrap: wrap; margin-left: 20px;"></div>
        </div>

        <!-- Контейнер для карти -->
        <div id="map-container" style="width: 100%; height: 400px; margin-bottom: 20px; border-radius: 32px;"></div>

        <!-- Контейнер для вибраних зон -->
        <div id="selected-zones-container" style="margin-bottom: 20px;">
            <h3>Zonas seleccionadas</h3>
            <ul id="selected-zones-list"></ul>
        </div>
        
        <div id="radius-control" style="margin-bottom: 20px; display: flex; align-items: center;">
            <input type="range" id="radius-slider" min="1" max="100" value="10" style="flex: 1;">
            <span id="radius-value" style="margin-left: 10px;">10 km</span>
        </div>

        <div style="display: flex; align-items: center; flex-direction: column;">
            <button type="button" class="submit-button">Continuar</button>
        </div>
    </div>

    <!-- Затемнення фону -->
    <div id="yotu-overlay" style="display: none;"></div>

    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Ініціалізація Select2 для вибору міст
        $('#city-select').select2({
            placeholder: 'Selecciona una ciudad',
            dropdownParent: $('.yotu-add-city-wrapper'), // Встановлюємо контейнер для Select2
            width: 'resolve',
            ajax: {
                url: yotuData.cities_json_url,
                dataType: 'json',
                delay: 250,
                processResults: function(data) {
                    return {
                        results: data.map(function(city) {
                            return {
                                id: city.text,
                                text: city.text,
                                lat: city.lat,
                                lng: city.lng
                            };
                        })
                    };
                },
                cache: true
            }
        });

        // Відкриття списку при кліці на кнопку
        $('#add-city-button').on('click', function(e) {
            e.preventDefault();
            $('.yotu-select2-wrapper').fadeIn();
            $('#yotu-overlay').fadeIn();
            $('#city-select').select2('open');
        });

        // Закриття списку при натисканні на затемнення
        $('#yotu-overlay').on('click', function() {
            $('#yotu-overlay').fadeOut();
            $('.yotu-select2-wrapper').fadeOut();
            $('#city-select').select2('close');
        });

        // Закриття при виборі міста
        $('#city-select').on('select2:select', function() {
            $('#yotu-overlay').fadeOut();
            $('.yotu-select2-wrapper').fadeOut();
        });

        // Карта Leaflet
        var map = L.map('map-container').setView([40.4168, -3.7038], 6); // Центр на Іспанії

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        var selectedZones = [];
        var radius = 10; // Початковий радіус в км

        // Функція для додавання зони на карту та список
        function addZone(zone) {
            var cityName = zone.city;
            var coords = [parseFloat(zone.lat), parseFloat(zone.lng)];
            var radiusMeters = parseInt(zone.radius); // в метрах

            // Додаємо коло на карту
            var circle = L.circle(coords, { radius: radiusMeters, color: '#785CED', fillColor: '#785CED', fillOpacity: 0.2 }).addTo(map);
            map.setView(coords, 10); // Центруємо карту на вибраному місті

            // Додаємо до списку вибраних зон
            var listItem = $('<li>', {
                class: 'zone-item',
                'data-city': cityName
            }).append(
                cityName + ' ',
                $('<span>', {
                    class: 'remove-zone',
                    text: 'X',
                    css: { color: 'red', cursor: 'pointer', marginLeft: '10px' }
                })
            );

            $('#selected-zones-list').append(listItem);

            selectedZones.push({
                city: cityName,
                lat: coords[0],
                lng: coords[1],
                radius: radiusMeters,
                circle: circle
            });

            // Відображаємо вибране місто біля кнопки
            var cityTag = $('<span>', {
                class: 'selected-city',
                text: cityName,
                css: {
                    background: '#78B757',
                    color: 'white',
                    padding: '5px 10px',
                    borderRadius: '5px',
                    marginRight: '10px',
                    display: 'flex',
                    alignItems: 'center',
                    marginTop: '5px'
                }
            }).append(
                $('<span>', {
                    class: 'remove-selected-city',
                    text: '×',
                    css: { marginLeft: '5px', cursor: 'pointer' }
                })
            );

            $('#selected-cities').append(cityTag);
            $('#selected-zones-container').show();
        }

        // Завантаження збережених зон (якщо є)
        if (yotuData.selected_zones) {
            try {
                var savedZones = JSON.parse(yotuData.selected_zones);
                savedZones.forEach(function(zone) {
                    addZone(zone);
                });
            } catch (e) {
                console.error('Error parsing selected_zones:', e);
            }
        }

        // Обробка вибору міста
        $('#city-select').on('select2:select', function(e) {
            var cityData = e.params.data;
            var cityName = cityData.text;

            // Перевірка, чи вже вибране це місто
            if (selectedZones.some(zone => zone.city === cityName)) {
                alert('Esta ciudad ya ha sido elegida.');
                // Видаляємо вибір у Select2
                var selectedValues = $('#city-select').val();
                selectedValues = selectedValues.filter(function(value) {
                    return value !== cityName;
                });
                $('#city-select').val(selectedValues).trigger('change');
                return;
            }

            var coords = [parseFloat(cityData.lat), parseFloat(cityData.lng)];

            if (coords) {
                var newZone = {
                    city: cityName,
                    lat: coords[0],
                    lng: coords[1],
                    radius: radius * 1000
                };
                addZone(newZone);

                // Знімаємо вибір в Select2
                $('#city-select').val(null).trigger('change');
            } else {
                alert('Coordenadas no encontradas para la ciudad seleccionada.');
            }
        });

        // Видалення зони через список
        $('#selected-zones-list').on('click', '.remove-zone', function() {
            var cityName = $(this).closest('.zone-item').data('city');

            // Видаляємо з карти та масиву
            selectedZones = selectedZones.filter(function(zone) {
                if (zone.city === cityName) {
                    map.removeLayer(zone.circle);
                    return false;
                }
                return true;
            });

            // Видаляємо з списку
            $('#selected-zones-list').find('li[data-city="' + cityName + '"]').remove();

            // Видаляємо відображення біля кнопки
            $('#selected-cities').find('.selected-city').filter(function() {
                return $(this).text().trim() === cityName + '×';
            }).remove();

            // Перевірка, чи залишилися зони
            if (selectedZones.length === 0) {
                $('#selected-zones-container').hide();
            }
        });

        // Видалення зони через відображення біля кнопки
        $('#selected-cities').on('click', '.remove-selected-city', function() {
            var cityName = $(this).parent('.selected-city').text().slice(0, -1); // Видаляємо "×"

            // Видаляємо з карти та масиву
            selectedZones = selectedZones.filter(function(zone) {
                if (zone.city === cityName) {
                    map.removeLayer(zone.circle);
                    return false;
                }
                return true;
            });

            // Видаляємо з списку
            $('#selected-zones-list').find('li[data-city="' + cityName + '"]').remove();

            // Видаляємо відображення біля кнопки
            $(this).parent('.selected-city').remove();

            // Перевірка, чи залишилися зони
            if (selectedZones.length === 0) {
                $('#selected-zones-container').hide();
            }
        });

        // Зміна радіуса
        $('#radius-slider').on('input', function() {
            radius = $(this).val();
            $('#radius-value').text(radius + ' km');

            // Оновлюємо радіуси кіл на карті
            selectedZones.forEach(function(zone) {
                zone.radius = radius * 1000; // Перетворюємо в метри
                zone.circle.setRadius(zone.radius);
            });

            // Оновлюємо фоновий градієнт
            updateSliderBackground(this);
        });

        // Функція для оновлення фону повзунка
        function updateSliderBackground(slider) {
            var percentage = (slider.value - slider.min) * 100 / (slider.max - slider.min);
            slider.style.background = `linear-gradient(to right, #785CED 0%, #785CED ${percentage}%, #D9DADB ${percentage}%, #D9DADB 100%)`;
        }

        // Ініціалізація фону повзунка при завантаженні
        updateSliderBackground(document.getElementById('radius-slider'));

        // Обробка кнопки "Continuar"
        $('.yotu-work-area .submit-button').on('click', function(e) {
            e.preventDefault();

            if (selectedZones.length === 0) {
                alert('Por favor, selecciona al menos una zona de trabajo.');
                return;
            }

            // Підготовка даних для відправки
            var selectedZonesData = selectedZones.map(function(zone) {
                return {
                    city: zone.city,
                    lat: zone.lat,
                    lng: zone.lng,
                    radius: zone.radius
                };
            });

            // Відправка AJAX-запиту для збереження
            $.ajax({
                url: yotuData.ajax_url,
                method: 'POST',
                data: {
                    action: 'yotu_save_work_areas',
                    nonce: yotuData.nonce,
                    work_areas: JSON.stringify(selectedZonesData)
                },
                beforeSend: function() {
                    $('.submit-button').prop('disabled', true).text('Guardando...');
                },
                success: function(response) {
                    if (response.success) {
                        alert('Zonas de trabajo guardadas correctamente.');
                        window.location.href = '/verification';
                    } else {
                        alert('Error al guardar las zonas de trabajo: ' + response.data.message);
                        $('.submit-button').prop('disabled', false).text('Continuar');
                    }
                },
                error: function() {
                    alert('Ocurrió un error al guardar las zonas de trabajo.');
                    $('.submit-button').prop('disabled', false).text('Continuar');
                }
            });
        });
    });
    </script>

    <style>
    
    #selected-zones-container{
        display: none;
    }
    
        /* Основні стилі кнопок */
        .yotu-work-area .city-button {
 background: #fff !important;
    color: #181818 !important;
    padding: 14px 25px !important;
    border-radius: 16px !important;
    margin-right: 10px !important;
    display: flex !important;
    align-items: center !important;
    margin-top: 5px !important;
    border: 0px;
    cursor: pointer;
        }
        
        .yotu-work-area h2 {
            color: #78B757;
            font-size: 32px;
            font-weight: 600;
            line-height: 38.73px;
            margin-bottom: 20px;
        }

        .yotu-work-area .submit-button {
            background-color: #78B757;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 16px;
            border-radius: 68px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 591px;
        }

        /* Стилізація повзунка радіуса */
        .yotu-work-area #radius-slider {
            -webkit-appearance: none;
            width: 100%;
            height: 10px;
            outline: none;
            opacity: 1;
            transition: opacity .2s;
            border-radius: 5px;
            background: linear-gradient(to right, #785CED 0%, #785CED 50%, #D9DADB 50%, #D9DADB 100%);
        }

        /* Стилізація thumb для Webkit */
        .yotu-work-area #radius-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 20px;
            height: 20px;
            background: #fff;
            cursor: pointer;
            border: 1px solid #785CED;
            border-radius: 50%;
            margin-top: -5px; /* Центрування thumb */
            box-shadow: 0 0 2px rgba(0,0,0,0.5);
        }

        /* Стилізація thumb для Mozilla */
        .yotu-work-area #radius-slider::-moz-range-thumb {
            width: 20px;
            height: 20px;
            background: #fff;
            cursor: pointer;
            border: 1px solid #785CED;
            border-radius: 50%;
            box-shadow: 0 0 2px rgba(0,0,0,0.5);
        }

        /* Додаткові стилі для .selected-city */
        .yotu-work-area .selected-city {
 background: #78B757 !important;
    color: white !important;
    padding: 14px 25px !important;
    border-radius: 16px !important;
    margin-right: 10px !important;
    display: flex !important;
    align-items: center !important;
    margin-top: 5px !important;
        }

        .yotu-work-area .selected-city .remove-selected-city {
            margin-left: 5px;
            cursor: pointer;
        }

        /* Затемнення */
        .yotu-work-area #yotu-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 998;
        }

        /* Обгортка для Select2 */
        .yotu-work-area .yotu-select2-wrapper {
            position: absolute;
            top: 100%; /* Розташування під кнопкою */
            left: 0;
            width: 100%;
            z-index: 999;
            display: none; /* Спочатку сховано */
        }

        /* Селект із префіксом */
        .yotu-work-area .yotu-select2-wrapper .select2-container {
            position: absolute !important;
            top: 0;
            left: 0;
            width: 100% !important;
            z-index: 1001;
        }

        /* Додаткові стилі для Select2 */
        .yotu-work-area .yotu-select2-wrapper .select2-container--default .select2-selection--multiple {
            border: 1px solid #785CED;
            border-radius: 4px;
            padding: 5px;
        }

        .yotu-work-area .yotu-select2-wrapper .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #785CED;
            border: 1px solid #785CED;
            color: white;
            padding: 2px 5px;
            border-radius: 3px;
            margin-right: 5px;
            margin-top: 5px;
        }

        .yotu-work-area .yotu-select2-wrapper .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: white;
            margin-left: 5px;
            cursor: pointer;
        }

        /* Додаткові стилі для кращого вигляду */
        .yotu-work-area #selected-zones-list {
            list-style-type: none;
            padding: 0;
        }

        .yotu-work-area #selected-zones-list li {
            margin-bottom: 5px;
        }

        .yotu-work-area .zone-item {
            display: flex;
            align-items: center;
        }

        .yotu-work-area .zone-item .remove-zone {
            margin-left: 10px;
            cursor: pointer;
            color: red;
        }

        /* Краще виглядає кнопка та Select2 */
        .yotu-work-area #add-city-button:focus {
            outline: none;
        }

        /* Кастомні стилі для Select2, щоб уникнути конфліктів */
        .yotu-work-area .yotu-select2-wrapper .select2-dropdown {
            background: white;
            border: 1px solid #785CED;
            border-radius: 4px;
        }

        .yotu-work-area .yotu-select2-wrapper .select2-results__option--highlighted {
            background-color: #78B757;
            color: white;
        }
    </style>
    <?php

    return ob_get_clean();
}
add_shortcode('yotu_verification_step_work_area', 'yotu_verification_step_work_area_shortcode');

/**
 * AJAX обробник для збереження зон
 */
add_action('wp_ajax_yotu_save_work_areas', 'yotu_save_work_areas');
add_action('wp_ajax_nopriv_yotu_save_work_areas', 'yotu_save_work_areas');

function yotu_save_work_areas() {
    check_ajax_referer('yotu_verification_nonce', 'nonce');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Debes iniciar sesión para guardar las zonas de trabajo.'));
    }

    $user_id = get_current_user_id();
    $work_areas = isset($_POST['work_areas']) ? wp_unslash($_POST['work_areas']) : '';

    if (empty($work_areas)) {
        wp_send_json_error(array('message' => 'No se recibieron zonas de trabajo.'));
    }

    // Парсимо JSON-строку
    $work_areas_array = json_decode($work_areas, true);

    if (!is_array($work_areas_array)) {
        wp_send_json_error(array('message' => 'Formato de zonas de trabajo inválido.'));
    }

    // Санітизація даних
    foreach ($work_areas_array as &$zone) {
        $zone['city'] = sanitize_text_field($zone['city']);
        $zone['lat'] = floatval($zone['lat']);
        $zone['lng'] = floatval($zone['lng']);
        $zone['radius'] = intval($zone['radius']);
    }

    // Збереження work_areas під ключем 'selected_work_area'
    update_user_meta($user_id, 'selected_work_area', json_encode($work_areas_array));

    // Оновлюємо поле 'location' з містами та радіусами
    $locations = array();
    foreach ($work_areas_array as $zone) {
        $city = $zone['city'];
        $radius_km = $zone['radius'] / 1000; // Перетворюємо метри в км
        $locations[] = $city . ' (' . $radius_km . ' km)';
    }
    $location = implode(', ', $locations);
    update_user_meta($user_id, 'location', $location);

    // Оновлюємо статус верифікації
    update_user_meta($user_id, 'area_trabajo_status', 'approved');

    wp_send_json_success();
}
?>
