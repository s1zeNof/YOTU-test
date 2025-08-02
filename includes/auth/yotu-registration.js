







jQuery(document).ready(function($) {
    console.clear();
    console.log('jQuery працює');

    // Зберігаємо URL зображень для вкладок
    const clientImageURL = yotu_registration.client_image_url;
    const professionalImageURL = yotu_registration.professional_image_url;

    // Ініціалізація select2 для полів професії та робочої зони
    $('#profession, #work_area').select2({
        minimumInputLength: 0,
        width: '100%'
    });

    // Перемикання між вкладками "Клієнт" та "Професіонал"
    $('.yotu-tab').on('click', function() {
        $('.yotu-tab').removeClass('active');
        $(this).addClass('active');
        var tab = $(this).data('tab');

        if (tab === 'client') {
            $('#client-fields').show();
            $('#professional-fields').hide();
            $('#user_type').val('client');
            $('#registration-image').attr('src', clientImageURL); // Встановлюємо зображення для клієнта
            $('#submit-button').show();
            $('#continue-button').hide();
        } else {
            $('#client-fields').hide();
            $('#professional-fields').show();
            $('#user_type').val('professional');
            $('#registration-image').attr('src', professionalImageURL); // Встановлюємо зображення для професіонала
            $('#submit-button').hide();
            $('#continue-button').show();

            // Завантаження даних професій
            $.getJSON(yotu_registration.professions_url, function(data) {
                let professionOptions = [];
                $.each(data, function(index, item) {
                    professionOptions.push({ id: item.id, text: item.text });
                });
                $('#profession').select2({ data: professionOptions });
                console.log('Дані для професій завантажені', data);
            }).fail(function(jqXHR, textStatus, errorThrown) {
                console.log("Помилка завантаження professions.json:", textStatus, errorThrown);
            });

            // Завантаження даних міст
            $.getJSON(yotu_registration.cities_url, function(data) {
                let cityOptions = [];
                $.each(data, function(index, item) {
                    cityOptions.push({ id: item.id, text: item.text });
                });
                $('#work_area').select2({ data: cityOptions });
                console.log('Дані для міст завантажені', data);
            }).fail(function(jqXHR, textStatus, errorThrown) {
                console.log("Помилка завантаження cities.json:", textStatus, errorThrown);
            });
        }
    });

    // Обробка кнопки "Continuar" для професіоналів
    $('#continue-button').on('click', function(e) {
        e.preventDefault();
       
        var profession = $('#profession').val();
        var work_area = $('#work_area').val();
       
        if (!profession || !work_area) {
            alert('Por favor, selecciona una profesión y una zona de trabajo.');
            return;
        }
    
        // Зберігаємо вибрані значення в localStorage
        localStorage.setItem('profession', profession);
        localStorage.setItem('work_area', JSON.stringify(work_area));
        console.log('Збережено у localStorage:', { profession, work_area });
    
        window.location.href = '/profecionales/';
    });


    // Обробка форми реєстрації
    $('#yotu-registration-form').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        console.log('Надсилаємо дані форми:', formData);

        $.ajax({
            url: yotu_registration.ajax_url,
            type: 'POST',
            data: {
                action: 'yotu_register_user',
                nonce: yotu_registration.nonce,
                formData: formData
            },
            success: function(response) {
                
                console.log(response);
                
                if (response.success) {
                    console.log('Реєстрація пройшла успішно');
                    location.reload();
                    //window.location.href = '/';
                } else {
                    console.log('Помилка сервера: ', response.data);
                    alert('Error en el registro: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX error: ', error);
                console.log('Відповідь сервера:', xhr.responseText);
                alert('An error occurred. Please try again.');
            }
        });
    });
    
    $('#yotu-verification-form').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        console.log('Надсилаємо дані форми:', formData);
    
        $.ajax({
            url: yotu_registration.ajax_url,
            type: 'POST',
            data: {
                action: 'yotu_verification_user',
                formData: formData
            },
            beforeSend: function() {
                $('.yotu-verification__form p.error').remove();
                $('.yotu-verification__form p.notice').remove();
            },
            success: function(response) {
                if (response.success) {
                    console.log('Код пройшов успішно');
                    window.location.href = '/';
                } else {
                    if (response.data.errors) {
                        response.data.errors.forEach(function(error) {
                            if (error.field) {
                                $('.yotu-verification__field-' + error.field).append('<p class="error">' + error.message + '</p>')
                            }
                            else {
                                $('.yotu-verification__form').append('<p class="error">' + error.message + '</p>')
                            }
                        });
                    } else {
                        $('.yotu-verification__form').append('<p class="error">Se ha producido un error. Vuelva a intentarlo.</p>');
                    }
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX error: ', error);
                console.log('Відповідь сервера:', xhr.responseText);
                alert('An error occurred. Please try again.');
            }
        });
    });
    
    $('.yotu-verification__resend a').on('click', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: yotu_registration.ajax_url,
            type: 'POST',
            data: {
                action: 'yotu_resend_verification_code',
            },
            beforeSend: function() {
                $('.yotu-verification__form p.error').remove();
                $('.yotu-verification__form p.notice').remove();
            },
            success: function(response) {
                if (response.success) {
                    $('.yotu-verification__form').append('<p class="notice">' + response.data + '</p>');
                }
                else {
                    $('.yotu-verification__form').append('<p class="error">' + response.data + '</p>');
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX error: ', error);
                console.log('Відповідь сервера:', xhr.responseText);
                alert('An error occurred. Please try again.');
            }
        });
        
    });
    

});
