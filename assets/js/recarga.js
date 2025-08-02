document.addEventListener('DOMContentLoaded', function() {
    var amount = sessionStorage.getItem('yotuRechargeAmount');
    if (amount) {
        document.querySelector('#recarga-amount span').textContent = amount;
        document.querySelector('#total-amount').textContent = amount + ' €';
        // Очищаємо sessionStorage після використання
        sessionStorage.removeItem('yotuRechargeAmount');
    }

    var stripe = Stripe(yotuRecargaData.stripePublicKey);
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

    var form = document.getElementById('yotu-recarga-form');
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
        var form = document.getElementById('yotu-recarga-form');
        var hiddenInput = document.createElement('input');
        hiddenInput.setAttribute('type', 'hidden');
        hiddenInput.setAttribute('name', 'stripeToken');
        hiddenInput.setAttribute('value', token.id);
        form.appendChild(hiddenInput);

        var formData = new FormData();
        formData.append('action', 'yotu.process_recarga');
        formData.append('nonce', yotuRecargaData.nonce);
        formData.append('amount', amount);
        formData.append('token', token.id);

        fetch(yotuRecargaData.ajaxurl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Recarga successful! New balance: ' + data.data.new_balance);
                // Можна додати перенаправлення на іншу сторінку або оновлення балансу на сторінці
            } else {
                alert('Recarga failed: ' + data.data);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while processing the recarga.');
        });
    }
});