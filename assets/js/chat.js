jQuery(document).ready(function($) {
    $('#chat-form').on('submit', function(e) {
        e.preventDefault();
        
        var message = $('#message').val();
        var receiver_id = $('#receiver_id').val();
        
        $.ajax({
            url: yotuChat.ajax_url,
            method: 'POST',
            data: {
                action: 'send_chat_message',
                message: message,
                receiver_id: receiver_id
            },
            success: function(response) {
                if (response.success) {
                    // Очищуємо поле повідомлення
                    $('#message').val('');
                    // Оновлюємо чат
                    getMessages(receiver_id);
                } else {
                    alert(response.data.message);
                }
            }
        });
    });
    
    function getMessages(receiver_id) {
        $.ajax({
            url: yotuChat.ajax_url,
            method: 'POST',
            data: {
                action: 'get_chat_messages',
                receiver_id: receiver_id
            },
            success: function(response) {
                if (response.success) {
                    var chatBox = $('#chat-box');
                    chatBox.html('');
                    $.each(response.data, function(index, message) {
                        chatBox.append('<p><strong>' + message.sender_id + ':</strong> ' + message.message + '</p>');
                    });
                }
            }
        });
    }
});
