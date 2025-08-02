// File: js/subscription.js

jQuery(document).ready(function($) {

    console.log('jQuery ready function executed');

    if (typeof yotuSubscription === 'undefined') {
        console.error('yotuSubscription object is not defined');
        return;
    }

    console.log('yotuSubscription object:', yotuSubscription);

    $('.yotu-tab').on('click', function() {
        $('.yotu-tab').removeClass('active');
        $(this).addClass('active');
        $('.yotu-tab-content').removeClass('active');
        $('#' + $(this).data('tab')).addClass('active');
    });

    $('#yotu-recharge-button').on('click', function(e) {
        e.preventDefault();
        var amount = $('#yotu-recharge-amount').val();
        
        if (amount && !isNaN(amount) && parseFloat(amount) > 0) {
            sessionStorage.setItem('yotuRechargeAmount', amount);
            window.location.href = '/yotu/recarga/';
        } else {
            alert('Por favor, ingrese una cantidad válida.');
        }
    });

    $('.subscribe-button').on('click', function(e) {
        e.preventDefault();
        console.log('Subscribe button clicked');

        var productId = $(this).data('product-id');
        console.log('Product ID:', productId);

        $.ajax({
            url: yotuSubscription.ajaxurl,
            type: 'POST',
            data: {
                action: 'yotu_add_subscription_to_cart',
                nonce: yotuSubscription.nonce,
                product_id: productId
            },
            beforeSend: function() {
                console.log('Sending AJAX request');
            },
            success: function(response) {
                console.log('AJAX response:', response);
                if (response.success) {
                    console.log('Redirecting to:', response.data.redirect_url);
                    window.location.href = response.data.redirect_url; // Правильний URL перенаправлення
                } else {
                    console.error('Error:', response.data);
                    alert('Error: ' + (response.data || 'Failed to add subscription to cart'));
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('AJAX error:', textStatus, errorThrown);
                alert('Error: ' + errorThrown);
            }
        });
    });

    $('.pause-button, .cancel-button').on('click', function(e) {
        e.preventDefault();
        var actionType = $(this).hasClass('pause-button') ? 'pause' : 'cancel';

        $.ajax({
            url: yotuSubscription.ajaxurl,
            type: 'POST',
            data: {
                action: 'yotu.process_subscription',
                nonce: yotuSubscription.nonce,
                action_type: actionType
            },
            success: function(response) {
                if (response.success) {
                    alert(response.data);
                    location.reload(); // Reload the page to reflect changes
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                alert('Error: ' + errorThrown);
            }
        });
    });
});