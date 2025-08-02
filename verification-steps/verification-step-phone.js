jQuery(document).ready(function($) {
    
    if ($('body').hasClass('page-id-229')) {
        $.ajax({
            url: yotu_verification_step_phone.ajax_url, // Изменение ajaxurl на ajax_url
            type: 'POST',
            data: {
                action: 'yotu_send_verify_phone_code',
                nonce: yotu_verification_step_phone.nonce,
            },
            success: function(response) {
                alert(response.data);
            },
            error: function(xhr, status, error) {
                console.error('Ошибка AJAX:', error);
            }
        });
    }
    
    $('#yotu-verification-form-professional').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        console.log('Надсилаємо дані форми:', formData);
    
        $.ajax({
            url: yotu_verification_step_phone.ajax_url,
            type: 'POST',
            data: {
                action: 'yotu_verification_user__professional',
                nonce: yotu_verification_step_phone.nonce,
                formData: formData
            },
            beforeSend: function() {
                $('.yotu-verification__error p.error').remove();
                $('.yotu-verification__error p.notice').remove();
            },
            success: function(response) {
                if (response.success) {
                    console.log('Код пройшов успішно');
                    window.location.href = '/yotu/verification';
                } else {
                    if (response.data.errors) {
                        response.data.errors.forEach(function(error) {
                            $('.yotu-verification__error').append('<p class="error">' + error.message + '</p>')
                        });
                    } else {
                        $('.yotu-verification__error').append('<p class="error">Se ha producido un error. Vuelva a intentarlo.</p>');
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
    
});

/*
jQuery(document).ready(function($) {
            $('#phone-verification-form').on('submit', function(e) {
                e.preventDefault();
                var verificationCode = $('input[name="verification_code"]').val();

                $.ajax({
                    url: ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'verify_phone_code',
                        verification_code: verificationCode
                    },
                    success: function(response) {
                        if (response.success) {
                            window.location.href = '/yotu/verification'; // Повернення до головної сторінки верифікацій
                        } else {
                            alert('Код невірний!');
                        }
                    }
                });
            });
        });
*/      
        
        