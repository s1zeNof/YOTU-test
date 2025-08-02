<?php
// Запобігаємо прямому доступу до файлу
if (!defined('ABSPATH')) {
    exit; // Вихід, якщо файл відкривають напряму
}

$user_id = get_current_user_id();

// Отримання замовлень користувача
$orders = wc_get_orders(array(
    'customer_id' => $user_id,
    'status'      => array('completed'),
    'limit'       => -1, 
));

$user_type = get_user_meta($user_id, 'user_type', true);

// Отримання мета-полів залежно від типу користувача
if ($user_type === 'empresa') {
    $company_name  = get_user_meta($user_id, 'nombre_empresa', true);
    $domicilio     = get_user_meta($user_id, 'domicilio', true);
    $ciudad        = get_user_meta($user_id, 'ciudad', true);
    $cif           = get_user_meta($user_id, 'cif_number', true);
    $codigo_postal = get_user_meta($user_id, 'codigo_postal', true); // Нове поле
    $region        = get_user_meta($user_id, 'region', true); // Нове поле
} else { // 'autonomo'
    $nombre        = get_user_meta($user_id, 'nombre', true); // Поле для Nombre
    $apellidos     = get_user_meta($user_id, 'apellidos', true); // Поле для Apellido
    $domicilio     = get_user_meta($user_id, 'domicilio', true);
    $ciudad        = get_user_meta($user_id, 'ciudad', true);
    $nif           = get_user_meta($user_id, 'nif_number', true);
    $codigo_postal = get_user_meta($user_id, 'codigo_postal', true); // Нове поле
    $region        = get_user_meta($user_id, 'region', true); // Нове поле
}
?>

<style>
    /* Стилі залишаються без змін або оновлюються за необхідності */
    .profile-invoices {
        padding: 4px 12px;
    }
    .profile-invoices__title {
        font-size: 24px;
        margin-bottom: 32px;
    }
    .profile-invoices__list {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .profile-invoices__item .item__info {
        color: #606060;
        display: flex;
        align-items: center;
        gap: 24px;
        padding: 8px 0;
        border-bottom: 1px solid #EBEBEB;
    }
    .profile-invoices__item .item__price {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-grow: 1;
    }
    .profile-invoices__item .item__price:before {
        content: '';
        background-image: url("data:image/svg+xml,%3Csvg width='24' height='24' viewBox='0 0 24 24' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M15.75 13C15.75 12.8011 15.671 12.6103 15.5303 12.4697C15.3897 12.329 15.1989 12.25 15 12.25H9C8.80109 12.25 8.61032 12.329 8.46967 12.4697C8.32902 12.6103 8.25 12.8011 8.25 13C8.25 13.1989 8.32902 13.3897 8.46967 13.5303C8.61032 13.671 8.80109 13.75 9 13.75H15C15.1989 13.75 15.3897 13.671 15.5303 13.5303C15.671 13.3897 15.75 13.1989 15.75 13ZM15.75 17C15.75 16.8011 15.671 16.6103 15.5303 16.4697C15.3897 16.329 15.1989 16.25 15 16.25H9C8.80109 16.25 8.61032 16.329 8.46967 16.4697C8.32902 16.6103 8.25 16.8011 8.25 17C8.25 17.1989 8.32902 17.3897 8.46967 17.5303C8.61032 17.671 8.80109 17.75 9 17.75H15C15.1989 17.75 15.3897 17.671 15.5303 17.5303C15.671 17.3897 15.75 17.1989 15.75 17Z' fill='%23606060'/%3E%3Cpath fill-rule='evenodd' clip-rule='evenodd' d='M7 2.25C6.27065 2.25 5.57118 2.53973 5.05546 3.05546C4.53973 3.57118 4.25 4.27065 4.25 5V19C4.25 19.7293 4.53973 20.4288 5.05546 20.9445C5.57118 21.4603 6.27065 21.75 7 21.75H17C17.7293 21.75 18.4288 21.4603 18.9445 20.9445C19.4603 20.4288 19.75 19.7293 19.75 19V7.968C19.75 7.587 19.626 7.217 19.396 6.913L16.398 2.945C16.2349 2.72912 16.0239 2.554 15.7817 2.43341C15.5395 2.31282 15.2726 2.25004 15.002 2.25H7ZM5.75 5C5.75 4.31 6.31 3.75 7 3.75H14.25V8.147C14.25 8.561 14.586 8.897 15 8.897H18.25V19C18.25 19.69 17.69 20.25 17 20.25H7C6.31 20.25 5.75 19.69 5.75 19V5Z' fill='%23606060'/%3E%3C/svg%3E");
        background-size: contain;
        background-repeat: no-repeat;
        display: flex;
        width: 18px;
        height: 18px;
    }
    .profile-invoices__item .item__date {
        font-size: 16px; 
    }
    .profile-invoices__item .item__download {
        color: #78B757;
        display: flex;
        align-items: center;
        gap: 8px;
        border-bottom: 1px solid #78B757;
        cursor: pointer;
    }
    .profile-invoices__item .item__download:after {
        content: '';
        background-image: url("data:image/svg+xml,%3Csvg width='24' height='24' viewBox='0 0 24 24' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M13 11.641L14.121 10.521C14.3095 10.3387 14.562 10.2377 14.8242 10.2398C15.0864 10.2419 15.3373 10.3469 15.5228 10.5322C15.7084 10.7175 15.8137 10.9682 15.8162 11.2304C15.8186 11.4926 15.718 11.7453 15.536 11.934L12.707 14.763C12.6143 14.8562 12.5042 14.9301 12.3829 14.9806C12.2615 15.0311 12.1314 15.057 12 15.057C11.8686 15.057 11.7385 15.0311 11.6171 14.9806C11.4958 14.9301 11.3857 14.8562 11.293 14.763L8.464 11.934C8.37116 11.841 8.29753 11.7307 8.24734 11.6092C8.19714 11.4878 8.17135 11.3577 8.17144 11.2263C8.17154 11.0949 8.19751 10.9648 8.24788 10.8435C8.29825 10.7221 8.37202 10.6118 8.465 10.519C8.55798 10.4262 8.66833 10.3525 8.78976 10.3023C8.91119 10.2521 9.04131 10.2264 9.17271 10.2264C9.3041 10.2265 9.43419 10.2525 9.55555 10.3029C9.67691 10.3532 9.78716 10.427 9.88 10.52L11 11.641V6C11 5.73478 11.1054 5.48043 11.2929 5.29289C11.4804 5.10536 11.7348 5 12 5C12.2652 5 12.5196 5.10536 12.7071 5.29289C12.8946 5.48043 13 5.73478 13 6V11.641ZM6 17H18C18.2652 17 18.5196 17.1054 18.7071 17.2929C18.8946 17.4804 19 17.7348 19 18C19 18.2652 18.8946 18.5196 18.7071 18.7071C18.5196 18.8946 18.2652 19 18 19H6C5.73478 19 5.48043 18.8946 5.29289 18.7071C5.10536 18.5196 5 18.2652 5 18C5 17.7348 5.10536 17.4804 5.29289 17.2929C5.48043 17.1054 5.73478 17 6 17Z' fill='%2378B55A'/%3E%3C/svg%3E%0A");
        background-size: contain;
        background-repeat: no-repeat;
        display: flex;
        width: 24px;
        height: 24px;
    }
    
    .pdf-invoice {
        font-size: 14px;
        color: #454545;
        background: #FFF;
        display: flex;
        flex-direction: column;
        height: 842px;
        width: 595px;
    }
    .pdf-invoice strong {
        color: #242424;
        font-weight: 500;
    }
    .pdf-invoice__top {
        display: flex;
        align-items: center;
        gap: 25px;
        margin: 32px;
        padding: 0 16px;
    }
    .pdf-invoice__top-left,
    .pdf-invoice__top-right {
        width: calc((100% - 25px) / 2);
    }
    .pdf-invoice__top-title {
        font-size: 24px;
        font-weight: 500;
        text-transform: uppercase;
        margin-bottom: 16px;
    }
    .pdf-invoice__top-list {
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .pdf-invoice__top-list li:not(:last-child) {
        margin-bottom: 8px;		
    }
    .pdf-invoice__top-info {
        text-align: right;	
    }
    .pdf-invoice__client {
        display: flex;
        align-items: center;
        gap: 48px;
        margin: 0 32px;
        padding: 8px;
        border: 1px solid #D0D0D0;
    }
    .pdf-invoice__client-list {
        margin: 0;
        padding: 0;
        list-style: none;
        flex-grow: 1;
    }
    .pdf-invoice__client-list li:not(:last-child) {
        margin-bottom: 8px;		
    }
    .pdf-invoice__client-list span + strong {
        margin-left: 8px;
    }
    .pdf-invoice__client-payment {
        /* Додайте стилі, якщо необхідно */
    }
    .pdf-invoice__products {
        display: flex;
        flex-direction: column;
        margin: 24px 32px;
        border: 1px solid #D0D0D0;
    }
    .pdf-invoice__products .row {
        display: flex;
    }
    .pdf-invoice__products .row:not(:first-child) {
        border-top: 1px solid #D0D0D0;
    }
    .pdf-invoice__products .col {
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 4px;
    }
    .pdf-invoice__products .row .col:first-child {
        width: 123px;
    }
    .pdf-invoice__products .row .col:not(:first-child) {
        width: 136px;
        border-left: 1px solid #D0D0D0;
    }
    .pdf-invoice__total {
        display: flex;
        margin: 0 32px;
        border: 1px solid #D0D0D0;
    }
    .pdf-invoice__total-left {
        text-align: center;
        display: flex;
        flex-direction: column;
        gap: 32px;
        padding: 8px;
        width: 139px;
        border-right: 1px solid #D0D0D0;
    }
    .pdf-invoice__total-right {
        flex-grow: 1;
    }
    .pdf-invoice__total-right .row {
        display: flex;
    }
    .pdf-invoice__total-right .row:first-child {
        border-bottom: 1px solid #D0D0D0;
    }
    .pdf-invoice__total-right .row:last-child {
        color: #FFF;
        background: #785CED;
    }
    .pdf-invoice__total-right .row:last-child strong {
        color: #FFF;
    }
    .pdf-invoice__total-right .col {
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 4px;
    }
    .pdf-invoice__total-right .col:not(.tax) {
        flex-grow: 1;
        max-width: 50%;
    }
    .pdf-invoice__page {
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        margin: 0 24px 8px 24px;
        text-align: right;
        flex-grow: 1;
    }
    .pdf-invoice__bottom {
        font-size: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        margin: 0 24px;
        padding: 10px;
        border-top: 1px solid #B7B7B7;
    }
    .pdf-invoice__bottom-logo img {
        width: 78px;
    }
</style>

<div class="profile-invoices">
    <div class="profile-invoices__title">Facturas</div>
    <?php if (!empty($orders)) : ?>
    <ul class="profile-invoices__list">
        <?php
        foreach ($orders as $order) :
            $order_total  = $order->get_total();
            $order_date   = $order->get_date_created();
            $order_items  = $order->get_items();
            $order_number = $order->get_order_number();
        ?>
        <li class="profile-invoices__item item">
            <div class="item__info">
                <div class="item__price"><?php echo wc_price($order_total); ?></div>
                <div class="item__date"><?php echo esc_html($order_date->date('d.m.Y')); ?></div>
                <a href="#" class="item__download" data-order-id="<?php echo esc_attr($order->get_id()); ?>" data-order-number="<?php echo esc_attr($order_number); ?>">
                    Descargar
                </a>
            </div>
            <div class="item__pdf" style="display: none;">
                <div class="pdf-invoice">
                    <div class="pdf-invoice__top">
                        <div class="pdf-invoice__top-left">
                            <div class="pdf-invoice__top-title">FACTURA</div>
                            <ul class="pdf-invoice__top-list">
                                <li>Numero: <?php echo esc_html($order_number); ?></li>
                                <li>Fecha emisión: <strong><?php echo esc_html($order_date->date('d/m/Y H:i')); ?></strong></li>
                                <li>Fecha compra: <strong><?php echo esc_html($order_date->date('d/m/Y H:i')); ?></strong></li>
                            </ul>
                        </div>
                        <div class="pdf-invoice__top-right">
                            <div class="pdf-invoice__top-info">
                                NEXUSVIBE S.L<br>
                                Avenida Orlovilla 41 local 2<br>
                                28041 Madrid (Madrid)<br>
                                B56902091
                            </div>
                        </div>
                    </div>
                    <div class="pdf-invoice__client">
                        <ul class="pdf-invoice__client-list">
                            <li><span>Cliente:</span><strong>
                                <?php
                                if ($user_type === 'empresa') {
                                    echo esc_html($company_name);
                                } else {
                                    echo esc_html($nombre . ' ' . $apellidos);
                                }
                                ?>
                            </strong></li>
                            <li><span>Domicilio:</span><strong><?php echo esc_html($domicilio); ?></strong></li>
                            <!-- Об'єднане поле: Ciudad, Código Postal, Región -->
                            <li><span>Ciudad:</span><strong>
                                <?php
                                if ($user_type === 'empresa') {
                                    echo esc_html($codigo_postal . ', ' . $ciudad . ' (' . $region . ')');
                                } else {
                                    echo esc_html($codigo_postal . ', ' . $ciudad . ' (' . $region . ')');
                                }
                                ?>
                            </strong></li>
                            <?php if ($user_type === 'empresa') : ?>
                                <li><span>CIF:</span><strong><?php echo esc_html($cif); ?></strong></li>
                            <?php else : ?>
                                <li><span>NIF:</span><strong><?php echo esc_html($nif); ?></strong></li>
                            <?php endif; ?>
                        </ul>
                        <div class="pdf-invoice__client-payment">
                            <span>Estado:</span><strong><?php echo esc_html($order->get_payment_method_title()); ?></strong>
                        </div>
                    </div>
                    <div class="pdf-invoice__products">
                        <div class="row">
                            <div class="col"><strong>Servicio</strong></div>
                            <div class="col"><strong>Subtotal</strong></div>
                            <div class="col"><strong>IVA %</strong></div>
                            <div class="col"><strong>Total con IVA</strong></div>
                        </div>
                        <?php foreach ($order_items as $item_id => $item): ?>
                        <div class="row">
                            <div class="col"><?php echo esc_html($item->get_name()); ?></div>
                            <div class="col"><?php echo wc_price($item->get_total()); ?></div>
                            <div class="col">21,00%</div>
                            <div class="col"><?php echo wc_price($item->get_total() * 1.21); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="pdf-invoice__total">
                        <div class="pdf-invoice__total-left">
                            <strong>Forma de pago</strong>
                            <span>Pago con tarjeta</span>
                        </div>
                        <div class="pdf-invoice__total-right">
                            <div class="row">
                                <div class="col"><strong>Subtotal</strong></div>
                                <div class="col"><?php echo wc_price($order->get_subtotal()); ?></div>
                            </div>
                            <div class="row">
                                <div class="col"><strong>IVA</strong></div>
                                <div class="col tax"><strong>21%</strong></div>
                                <div class="col"><?php echo wc_price($order->get_total_tax()); ?></div>
                            </div>
                            <div class="row">
                                <div class="col"><strong>TOTAL FACTURA</strong></div>
                                <div class="col"><?php echo wc_price($order->get_total()); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="pdf-invoice__page">Pagina 1/1</div>
                    <div class="pdf-invoice__bottom">
                        <div class="pdf-invoice__bottom-logo">
                            <?php echo get_custom_logo(); ?>
                        </div>
                        <div class="pdf-invoice__bottom-text">NEXUSVIBE S.L - CIF: B44628279 - Domicilio: Avenida Orlovilla 41 local 2, 28041, Madrid</div>
                    </div>
                </div>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.3/html2pdf.bundle.min.js"></script>
    <script>
        (function($) {
            $(document).on('click', '.item__download', function (e) {
                e.preventDefault();
                var $item = $(this).closest('.profile-invoices__item');
                var element = $item.find('.item__pdf .pdf-invoice').get(0);
                var orderNumber = $(this).data('order-number');
                var options = {
                    margin: 0,
                    filename: 'factura_' + orderNumber + '.pdf',
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2 },
                    jsPDF: { unit: 'px', format: [595, 842], orientation: 'portrait' }
                };
                html2pdf().set(options).from(element).save();
            });
        })(jQuery);
    </script>
    <?php else : ?>
    <p>Pedidos no encontrados.</p>
    <?php endif; ?>
</div>
