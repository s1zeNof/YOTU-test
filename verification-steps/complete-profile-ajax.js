jQuery(document).ready(function($) {
    // Додавання фотографії портфоліо при натисканні на блок з плюсом
    $('#add-portfolio-photo').on('click', function() {
        $('#portfolio-photo-input').click();
    });

    // Обробка вибору фотографій
    $('#portfolio-photo-input').on('change', function() {
        var files = this.files;
        for (var i = 0; i < files.length; i++) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var photoHtml = '<div class="added-photo"><img src="' + e.target.result + '" alt="Portfolio Photo"><button type="button" class="remove-photo">&times;</button></div>';
                $('#add-portfolio-photo').before(photoHtml);
            }
            reader.readAsDataURL(files[i]);
        }
        // Скидаємо input для можливості вибору тих же файлів знову
        $(this).val('');
    });

    // Видалення доданої фотографії
    $('#portfolio-photos-container').on('click', '.remove-photo', function() {
        $(this).parent('.added-photo').remove();
    });

    // Обробка відправки форми через AJAX
    $('#complete-profile-form').on('submit', function(e) {
        e.preventDefault();

        var formData = new FormData(this);
        formData.append('action', 'yotu_save_complete_profile'); // Додано 'action'

        $.ajax({
            type: 'POST',
            url: yotu_complete_profile.ajax_url,
            data: formData,
            processData: false,
            contentType: false,
            beforeSend: function() {
                $('.submit-button').prop('disabled', true).text('Guardando...');
                $('#complete-profile-response').html('');
            },
            success: function(response) {
                if (response.success) {
                    $('#complete-profile-response').html('<p style="color: green;">' + response.data.message + '</p>');
                    // Перенаправлення після успішного збереження
                    setTimeout(function() {
                        window.location.href = yotu_complete_profile.redirect_url || '<?php echo home_url('/verification/'); ?>';
                    }, 2000);
                } else {
                    $('#complete-profile-response').html('<p style="color: red;">' + response.data.message + '</p>');
                    $('.submit-button').prop('disabled', false).text('Guardar perfil');
                }
            },
            error: function(xhr, status, error) {
                var errorMessage = 'Ocurrió un error al guardar el perfil.';
                if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    errorMessage += ' ' + xhr.responseJSON.data.message;
                } else if (error) {
                    errorMessage += ' ' + error;
                }
                $('#complete-profile-response').html('<p style="color: red;">' + errorMessage + '</p>');
                $('.submit-button').prop('disabled', false).text('Guardar perfil');
            }
        });
    });
});
