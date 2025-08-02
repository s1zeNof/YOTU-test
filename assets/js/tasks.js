jQuery(document).ready(function($) {
    $('.buy-contact-button').on('click', function() {
        var taskId = $(this).data('task-id');
        
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'yotu_buy_contact',
                task_id: taskId
            },
            success: function(response) {
                if (response.success) {
                    alert(response.data.message);
                    location.reload(); // Перезавантаження сторінки для відображення контактів
                } else {
                    alert(response.data.message);
                }
            }
        });
    });
});
