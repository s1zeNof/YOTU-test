jQuery(document).ready(function($) {

    $('#change-email-send-code-form').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        
        $.ajax({
            url: yotu_v.ajax_url,
            type: 'POST',
            data: {
                action: 'yotu_change_email_send_code',
                formData: formData
            },
            beforeSend: function() {
                
            },
            success: function(response) {
                alert(response.data);
                if (response.success) {
                    $('form#change-email-send-code-form').hide();
                    $('form#change-email-save-form').show();
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX error: ', error);
                console.log('Відповідь сервера:', xhr.responseText);
                alert('An error occurred. Please try again.');
            }
        });
        
    });

   $('#change-email-save-form').on('submit', function(e) {
        e.preventDefault();
        
        var verificationCode = '';
        $('#change-email-save-form input[name="verification_code[]"]').each(function () {
            verificationCode += $(this).val();
        });
        
        $.ajax({
            url: yotu_v.ajax_url,
            type: 'POST',
            data: {
                action: 'yotu_change_email_save_code',
                verification_code: verificationCode
            },
            beforeSend: function() {
                
            },
            success: function(response) {
                alert(response.data);
                if (response.success) {
                    location.reload();
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX error: ', error);
                console.log('Відповідь сервера:', xhr.responseText);
                alert('An error occurred. Please try again.');
            }
        });
        
    });
    
    
    $('#change-phone-send-code-form').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        
        $.ajax({
            url: yotu_v.ajax_url,
            type: 'POST',
            data: {
                action: 'yotu_change_phone_send_code',
                formData: formData
            },
            beforeSend: function() {
                
            },
            success: function(response) {
                console.log(response);
                alert(response.data);
                if (response.success) {
                    $('form#change-phone-send-code-form').hide();
                    $('form#change-phone-save-form').show();
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX error: ', error);
                console.log('Відповідь сервера:', xhr.responseText);
                alert('An error occurred. Please try again.');
            }
        });
        
    });

   $('#change-phone-save-form').on('submit', function(e) {
        e.preventDefault();
        
        var verificationCode = '';
        $('#change-phone-save-form input[name="verification_code[]"]').each(function () {
            verificationCode += $(this).val();
        });
        
        $.ajax({
            url: yotu_v.ajax_url,
            type: 'POST',
            data: {
                action: 'yotu_change_phone_save_code',
                verification_code: verificationCode
            },
            beforeSend: function() {
                
            },
            success: function(response) {
                alert(response.data);
                if (response.success) {
                    location.reload();
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX error: ', error);
                console.log('Відповідь сервера:', xhr.responseText);
                alert('An error occurred. Please try again.');
            }
        });
        
    });
	
	

    // Обрабатываем ввод символов
    $('.verification-code-inputs input').on('input', function () {
        var $this = $(this);

        // Если введён символ и длина поля достигла maxlength, переходим к следующему
        if ($this.val().length === parseInt($this.attr('maxlength'), 10)) {
            $this.next('input').focus();
        }
    });

    // Обрабатываем нажатия клавиш
    $('.verification-code-inputs input').on('keydown', function (e) {
        var $this = $(this);

        // Перемещение стрелками
        if (e.key === 'ArrowRight') {
            $this.next('input').focus();
        }
        if (e.key === 'ArrowLeft') {
            $this.prev('input').focus();
        }

        // Возврат при удалении
        if (e.key === 'Backspace' && $this.val() === '') {
            $this.prev('input').focus();
        }
    });

    // Обрабатываем вставку текста
    $('.verification-code-inputs input').on('paste', function (e) {
        var pastedData = e.originalEvent.clipboardData.getData('text').split('');
        var inputs = $('.verification-code-inputs input');

        // Заполняем поля из вставленных данных
        inputs.each(function (index) {
            $(this).val(pastedData[index] || '');
        });

        // Устанавливаем фокус на последнем заполненном поле
        var lastFilledInput = inputs.filter(function () {
            return $(this).val().length > 0;
        }).last();

        lastFilledInput.next('input').focus();
    });
    

});
