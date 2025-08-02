document.addEventListener('DOMContentLoaded', function() {
    var stripe = Stripe(yotuPlanData.stripePublicKey);
    var elements = stripe.elements();

    var style = {
        base: {
            color: '#32325d',
            fontFamily: '"Helvetica Neue", Helvetica, sans-serif',
            fontSmoothing: 'antialiased',
            fontSize: '16px',
            '::placeholder': {
                color: '#aab7c4'
            }
        },
        invalid: {
            color: '#fa755a',
            iconColor: '#fa755a'
        }
    };

    var card = elements.create('card', {style: style});
    card.mount('#card-element');

    card.on('change', function(event) {
        var displayError = document.getElementById('card-errors');
        if (event.error) {
            displayError.textContent = event.error.message;
        } else {
            displayError.textContent = '';
        }
    });

    var form = document.getElementById('yotu-plan-form');
    form.addEventListener('submit', function(event) {
        event.preventDefault();

        stripe.createToken(card).then(function(result) {
            if (result.error) {
                var errorElement = document.getElementById('card-errors');
                errorElement.textContent = result.error.message;
            } else {
                stripeTokenHandler(result.token);
            }
        });
    });

    function stripeTokenHandler(token) {
        var form = document.getElementById('yotu-plan-form');
        var hiddenInput = document.createElement('input');
        hiddenInput.setAttribute('type', 'hidden');
        hiddenInput.setAttribute('name', 'stripeToken');
        hiddenInput.setAttribute('value', token.id);
        form.appendChild(hiddenInput);

        var formData = new FormData();
        formData.append('action', 'yotu.process_plan_payment');
        formData.append('nonce', yotuPlanData.nonce);
        formData.append('subscription_type', yotuPlanData.subscription_type);
        formData.append('subscription_cost', yotuPlanData.subscription_cost);
        formData.append('token', token.id);

        fetch(yotuPlanData.ajaxurl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Subscription successful! Plan: ' + data.data.subscription_plan + 
                      ', Expiry: ' + data.data.subscription_expiry + 
                      ', New balance: ' + data.data.new_balance + ' €');
                // Можна додати перенаправлення на іншу сторінку або оновлення інформації на сторінці
            } else {
                alert('Subscription failed: ' + data.data);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while processing the subscription.');
        });
    }
});