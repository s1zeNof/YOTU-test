jQuery(document).ready(function($) {
    
    // Перевіряємо, чи є на сторінці професійний профіль
    if (!$('.yotu-professional-profile').length) {
        return; // Якщо ні, виходимо з функції
    }

    // Функція для завантаження вмісту вкладки
    function loadTabContent(tab) {
        $.ajax({
            url: yotu_ajax.ajax_url,
            method: 'POST',
            data: {
                action: 'yotu_get_tab_content',
                nonce: yotu_ajax.get_tab_nonce,
                tab: tab
            },
            success: function(response) {
                if (response.success) {
                    $('.profile-content').html(response.data.content);

                    // Якщо завантажена вкладка "Datos personales", ініціалізуємо карту та інтерфейс вибору зон
                    if (tab === 'datos_personales') {
                        initProfileFormHandler();
                        initializeWorkAreaInterface();
                    }

                    // Якщо завантажена вкладка "Foto", ініціалізуємо обробники для портфоліо
                    if (tab === 'foto') {
                        initPortfolioHandlers();
                    }
                    if (tab === 'documentos') {
                        initDocsHandlers();
                    }
                    // Додайте інші вкладки за потреби
                } else {
                    $('.profile-content').html('<p>Error loading content.</p>');
                }
            },
            error: function() {
                $('.profile-content').html('<p>Error loading content.</p>');
            }
        });
    }

    // Функція для обробки форми профілю
    function initProfileFormHandler() {
        $('#professional-profile-form').on('submit', function(e) {
            e.preventDefault();

            var formData = new FormData(this);
            formData.append('action', 'yotu_save_profile');
            formData.append('nonce', yotu_ajax.save_profile_nonce);

            // Включаємо вибрані зони роботи в formData
            if (selectedZones.length > 0) {
                formData.append('selected_work_area', JSON.stringify(selectedZones));
            }

            $.ajax({
                url: yotu_ajax.ajax_url,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        $('#response-message').html('<p class="success">' + response.data.message + '</p>');
                        // Оновлюємо поле "Localización", якщо воно повернуто у відповіді
                        if(response.data.location){
                            $('#location').val(response.data.location);
                        }
                        // Оновлюємо поле "profile_image" перед тим, як зберегти нове
                        // Можливо, потрібно оновити прев'ю зображення
                        // Наприклад:
                        var profileImageUrl = $('.profile-image-preview').css('background-image').replace('url("', '').replace('")', '');
                        // Якщо зображення було оновлено, воно повинно вже бути відображене
                    } else {
                        $('#response-message').html('<p class="error">' + response.data.message + '</p>');
                    }
                },
                error: function() {
                    $('#response-message').html('<p class="error">Error al guardar el perfil.</p>');
                }
            });
        });
    }

    // Змінна для зберігання вибраних зон (робимо її глобальною в межах цього файлу)
    var selectedZones = [];

    // Функція для ініціалізації інтерфейсу вибору зон роботи
    function initializeWorkAreaInterface() {
        // Перевіряємо, чи елементи існують на сторінці
        if ($('#city-select').length === 0) {
            return;
        }

        // Ініціалізація Select2 для вибору міст
        $('#city-select').select2({
            placeholder: 'Añadir zona',
            ajax: {
                url: yotu_ajax.cities_json_url,
                dataType: 'json',
                delay: 250,
                processResults: function(data) {
                    return { results: data };
                },
                cache: true
            }
        });

        // Мапа для зберігання координат міст
        var citiesCoords = {};

        // Завантаження міст з файлу
        $.getJSON(yotu_ajax.cities_json_url, function(data) {
            data.forEach(function(city) {
                citiesCoords[city.text] = [parseFloat(city.lat), parseFloat(city.lng)];
            });

            // Після завантаження міст, ініціалізуємо вибрані зони
            if (yotu_ajax.selected_work_area) {
                try {
                    selectedZones = JSON.parse(yotu_ajax.selected_work_area);
                } catch(e) {
                    selectedZones = [];
                }

                // Додаємо вибрані міста в Select2
                selectedZones.forEach(function(zone) {
                    var option = new Option(zone.city, zone.city, true, true);
                    $('#city-select').append(option).trigger('change');
                });
            }

            // Ініціалізуємо карту та оновлюємо відображення
            initializeMap();
            updateMapAndList();
        });

        // Ініціалізація карти
        var map = L.map('map-container').setView([40.4168, -3.7038], 6); // Центр на Іспанії

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        // Функція для оновлення карти та списку зон
        function updateMapAndList() {
            // Очищаємо існуючі кола
            map.eachLayer(function(layer) {
                if (layer instanceof L.Circle) {
                    map.removeLayer(layer);
                }
            });

            $('#selected-zones-list').empty();

            selectedZones.forEach(function(zone) {
                var circle = L.circle([zone.lat, zone.lng], { radius: zone.radius }).addTo(map);

                var listItem = $('<li>', {
                    'data-city': zone.city
                }).append(
                    zone.city + ' (Radio: ' + (zone.radius / 1000) + ' km) ',
                    $('<span>', {
                        class: 'remove-zone',
                        text: 'X',
                        css: { color: 'red', cursor: 'pointer' }
                    })
                );

                $('#selected-zones-list').append(listItem);
            });
        }

        // Обробка вибору міста
        $('#city-select').on('select2:select', function(e) {
            var cityData = e.params.data;
            var cityName = cityData.text;

            var coords = citiesCoords[cityName];

            if (!coords) {
                alert('No se encontraron coordenadas para ' + cityName);
                return;
            }

            var radius = parseInt($('#radius-slider').val()) * 1000; // Перетворюємо км в метри

            selectedZones.push({
                city: cityName,
                lat: coords[0],
                lng: coords[1],
                radius: radius
            });

            updateMapAndList();
        });

        // Обробка зняття вибору міста
        $('#city-select').on('select2:unselect', function(e) {
            var cityData = e.params.data;
            var cityName = cityData.text;

            selectedZones = selectedZones.filter(function(zone) {
                return zone.city !== cityName;
            });

            updateMapAndList();
        });

        // Обробка зміни повзунка радіусу
        $('#radius-slider').on('input', function() {
            var radiusKm = $(this).val();
            $('#radius-value').text(radiusKm + ' km');

            selectedZones.forEach(function(zone) {
                zone.radius = radiusKm * 1000; // Перетворюємо км в метри
            });

            updateMapAndList();
        });

        // Обробка видалення зони зі списку
        $('#selected-zones-list').on('click', '.remove-zone', function() {
            var cityName = $(this).parent().data('city');

            // Видаляємо з вибраних зон
            selectedZones = selectedZones.filter(function(zone) {
                return zone.city !== cityName;
            });

            // Видаляємо з вибору Select2
            var selectedOptions = $('#city-select').val();
            selectedOptions = selectedOptions.filter(function(value) {
                return value !== cityName;
            });
            $('#city-select').val(selectedOptions).trigger('change');

            updateMapAndList();
        });
    }

    // Функція для ініціалізації обробників портфоліо
    function initPortfolioHandlers() {
        // Завантаження фотографії портфоліо
        $(document).on('click', '#yotu-add-photo-box', function() {
            $('#yotu-portfolio-photo-input').click();
        });

        // Обробка завантаження фотографій портфоліо
        $(document).on('change', '#yotu-portfolio-photo-input', function() {
            var files = this.files;
            if (files.length === 0) {
                return;
            }

            // Перевірка ліміту на 18 фотографій
            var currentPhotoCount = $('.yotu-photo-item').length;
            if (currentPhotoCount + files.length > 18) {
                alert('Puedes subir un máximo de 18 fotos.');
                return;
            }

            var formData = new FormData();
            formData.append('action', 'yotu_upload_portfolio_photo');
            formData.append('nonce', yotu_ajax.upload_photo_nonce);

            $.each(files, function(i, file) {
                formData.append('photos[]', file);
            });

            $.ajax({
                url: yotu_ajax.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    $('#yotu-add-photo-box').html('<p>Guardando...</p>');
                },
                success: function(response) {
                    console.log('Upload Response:', response);
                    if (response.success) {
                        $.each(response.data.photos, function(index, photo) {
                            $('.yotu-photo-gallery').append(
                                '<div class="yotu-photo-item" data-photo-id="' + photo.photo_id + '">' +
                                    '<img src="' + photo.photo_url + '" alt="Foto de portfolio" class="yotu-portfolio-photo">' +
                                    '<div class="yotu-photo-actions">' +
                                        '<button class="yotu-delete-photo-button">Eliminar</button>' +
                                    '</div>' +
                                '</div>'
                            );
                        });
                        // Відновлюємо вигляд кнопки додавання
                        $('#yotu-add-photo-box').html('<img src="' + yotu_ajax.plugin_url + 'assets/plus-icon.svg" alt="Añadir foto" class="yotu-plus-icon" style="width: 40px; height: 40px;"><span>Añadir foto</span>');
                    } else {
                        alert(response.data.message);
                        $('#yotu-add-photo-box').html('<img src="' + yotu_ajax.plugin_url + 'assets/plus-icon.svg" alt="Añadir foto" class="yotu-plus-icon" style="width: 40px; height: 40px;"><span>Añadir foto</span>');
                    }
                },
                error: function() {
                    alert('Ocurrió un error al subir las fotos.');
                    $('#yotu-add-photo-box').html('<img src="' + yotu_ajax.plugin_url + 'assets/plus-icon.svg" alt="Añadir foto" class="yotu-plus-icon" style="width: 40px; height: 40px;"><span>Añadir foto</span>');
                }
            });
        });

        // Видалення фотографії портфоліо
        $(document).on('click', '.yotu-delete-photo-button', function() {
            var photoItem = $(this).closest('.yotu-photo-item');
            var photo_id = photoItem.data('photo-id');

            if (!confirm('¿Está seguro de que desea eliminar esta foto?')) {
                return;
            }

            $.ajax({
                type: 'POST',
                url: yotu_ajax.ajax_url,
                data: {
                    action: 'yotu_delete_portfolio_photo',
                    photo_id: photo_id,
                    nonce: yotu_ajax.delete_photo_nonce
                },
                success: function(response) {
                    if (response.success) {
                        photoItem.remove();
                    } else {
                        alert(response.data.message);
                    }
                },
                error: function() {
                    alert('Ocurrió un error al eliminar la foto.');
                }
            });
        });

        // Додавання перетягування фотографій (за допомогою jQuery UI)
        if (typeof $.ui !== 'undefined') {
            $(document).on('sortupdate', '.yotu-photo-gallery', function(event, ui) { // Виправлено з 'sortableupdate' на 'sortupdate'
                var ordered_ids = [];
                $('.yotu-photo-item').each(function() {
                    ordered_ids.push($(this).data('photo-id'));
                });

                $.ajax({
                    type: 'POST',
                    url: yotu_ajax.ajax_url,
                    data: {
                        action: 'yotu_reorder_portfolio_photos',
                        ordered_ids: ordered_ids,
                        nonce: yotu_ajax.upload_photo_nonce
                    },
                    success: function(response) {
                        if (!response.success) {
                            alert(response.data.message);
                        }
                    },
                    error: function() {
                        alert('Ocurrió un error al reordenar las fotos.');
                    }
                });
            });

            $('.yotu-photo-gallery').sortable();
        }
    }

    // Функція initDocsHandlers теж повинна бути всередині перевірки на професійний профіль
    function initDocsHandlers() {
        // Ваш код для обробки документів
        // Перевірте, чи є на сторінці професійний профіль, якщо необхідно
        if (!$('.yotu-professional-profile').length) {
            return;
        }

        // Обробка форми документів
        $('#professional-docs-form').on('submit', function(e) {
            e.preventDefault();

            var formData = new FormData(this);
            formData.append('action', 'yotu_save_docs');
            formData.append('nonce', yotu_ajax.save_docs_nonce);

            $.ajax({
                url: yotu_ajax.ajax_url,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        $('#docs-response-message').html('<p class="success">' + response.data.message + '</p>');
                        // Перезавантажуємо вкладку для оновлення відображення
                        loadTabContent('documentos');
                    } else {
                        $('#docs-response-message').html('<p class="error">' + response.data.message + '</p>');
                    }
                },
                error: function() {
                    $('#docs-response-message').html('<p class="error">Error al guardar los documentos.</p>');
                }
            });
        });

        // Обробка завантаження файлів
        $('.file-upload').on('click', function() {
            var inputId = $(this).attr('id').replace('-upload-container', '_file');
            $('#' + inputId).click();
        });

        // Відображення вибраного файлу
        $('input[type="file"]').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).prev().find('span').text(fileName);
        });

        // Обробка видалення файлів
        $('.remove-file-button').on('click', function() {
            var fileType = $(this).data('file-type');

            if (!confirm('¿Está seguro de que desea eliminar este archivo?')) {
                return;
            }

            $.ajax({
                url: yotu_ajax.ajax_url,
                method: 'POST',
                data: {
                    action: 'yotu_delete_doc_file',
                    nonce: yotu_ajax.delete_doc_file_nonce,
                    file_type: fileType
                },
                success: function(response) {
                    if (response.success) {
                        // Перезавантажуємо вкладку для оновлення відображення
                        loadTabContent('documentos');
                    } else {
                        alert(response.data.message);
                    }
                },
                error: function() {
                    alert('Error al eliminar el archivo.');
                }
            });
        });
    }

    // При завантаженні сторінки завантажуємо вкладку "Datos personales"
    loadTabContent('datos_personales');

    // Обробник навігації вкладок
    $(document).on('click', '.profile-sidebar nav ul li a', function(e) {
        e.preventDefault();
        var tab = $(this).data('tab');
        $('.profile-sidebar nav ul li a').removeClass('active');
        $(this).addClass('active');
        loadTabContent(tab);
    });
});