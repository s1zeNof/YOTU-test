<?php
if (!defined('ABSPATH')) {
    exit;
}

// Подключаем функции маскирования из файла single-work_card.php
require_once plugin_dir_path(__FILE__) . '../../includes/work-card/single-work_card.php';

// Убеждаемся, что функции доступны
if (!function_exists('yotu_mask_phone')) {
    function yotu_mask_phone($phone) {
        if (strlen($phone) < 6) {
            return str_repeat('x', strlen($phone));
        }
        return substr($phone, 0, 3) . ' xxx xxx';
    }
}

if (!function_exists('yotu_mask_email')) {
    function yotu_mask_email($email) {
        $parts = explode('@', $email);
        if (count($parts) != 2) {
            return str_repeat('x', strlen($email));
        }
        $name = $parts[0];
        $domain = $parts[1];
        if (strlen($name) <= 3) {
            $masked_name = str_repeat('x', strlen($name));
        } else {
            $masked_name = substr($name, 0, 3) . str_repeat('x', strlen($name) - 3);
        }
        return $masked_name . '@' . $domain;
    }
}

// Функция для проверки наличия контактной информации в сообщении
if (!function_exists('yotu_contains_contact_info')) {
    function yotu_contains_contact_info($message) {
        // Нормализуем сообщение: удаляем все пробелы
        $normalized_message = preg_replace('/\s+/', '', strtolower($message));

        // Проверка на наличие электронной почты (после удаления всех пробелов)
        if (preg_match('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', $normalized_message)) {
            return true;
        }

        // Проверка на наличие номеров телефонов
        if (preg_match('/\+?\d{7,15}/', $normalized_message)) {
            return true;
        }

        return false;
    }
}

function yotu_chat_shortcode() {
    if (!is_user_logged_in()) {
        return 'Please log in to access the chat.';
    }

    $current_user_id = get_current_user_id();
    $current_user = wp_get_current_user();
    $user_roles = $current_user->roles;
    $is_profesional = in_array('profesional', $user_roles) || in_array('administrator', $user_roles);
    $is_client = in_array('cliente', $user_roles); // Додаємо перевірку ролі клієнта

    global $wpdb;
    $table_name = $wpdb->prefix . 'chat_messages';

    // Получаем список уникальных партнеров по чату
    $chat_partners = $wpdb->get_results(
        $wpdb->prepare("
            SELECT DISTINCT IF(sender_id = %d, receiver_id, sender_id) as partner_id
            FROM $table_name 
            WHERE sender_id = %d OR receiver_id = %d
        ", $current_user_id, $current_user_id, $current_user_id)
    );

    $chat_partner_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
    $chat_partner = $chat_partner_id ? get_userdata($chat_partner_id) : null;

    if ($chat_partner_id && $chat_partner_id != $current_user_id) {
        $wpdb->update($table_name, array('is_read' => 1), array('receiver_id' => $current_user_id, 'sender_id' => $chat_partner_id, 'is_read' => 0));
    }

    ob_start();
    ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/simplebar@latest/dist/simplebar.css">
    <div class="chat-container">
        <div class="chat-list">
            <?php if ($chat_partners) : ?>
                <?php foreach ($chat_partners as $partner) : 
                    $partner_data = get_userdata($partner->partner_id);
                    if ($partner_data):
                        // Получаем имя и аватар партнера
                        $partner_first_name = get_user_meta($partner->partner_id, 'first_name', true);
                        $partner_last_name = get_user_meta($partner->partner_id, 'last_name', true);
                        $client_full_name = trim($partner_first_name . ' ' . $partner_last_name);

                        if (empty($client_full_name)) {
                            $client_full_name = $partner_data->display_name;
                        }

                        $profile_image_id = get_user_meta($partner->partner_id, 'profile_image', true);
                        $avatar_url = $profile_image_id ? wp_get_attachment_image_url($profile_image_id, 'thumbnail') : get_avatar_url($partner->partner_id);

                        $last_message = $wpdb->get_row($wpdb->prepare(
                            "SELECT message, message_type, sender_id, created_at FROM $table_name WHERE ((sender_id = %d AND receiver_id = %d) OR (sender_id = %d AND receiver_id = %d)) ORDER BY created_at DESC LIMIT 1",
                            $partner->partner_id, $current_user_id, $current_user_id, $partner->partner_id
                        ));

                        $message_time = strtotime($last_message->created_at);
                        $time_diff = $message_time ? human_time_diff($message_time, current_time('timestamp')) . ' ago' : '';

                        if ($last_message->message_type == 'proposal') {
                            if ($last_message->sender_id == $current_user_id) {
                                $last_message_text = 'You sent a proposal';
                            } else {
                                $last_message_text = 'You received a proposal';
                            }
                        } else {
                            $last_message_text = wp_trim_words(esc_html($last_message->message), 10);
                        }
                ?>
                <div class="chat-list-item <?php echo ($partner->partner_id == $chat_partner_id) ? 'active' : ''; ?>">
                    <a href="<?php echo add_query_arg(array('user_id' => $partner->partner_id), get_permalink()); ?>">
                        <img src="<?php echo esc_url($avatar_url); ?>" alt="avatar" class="chat-avatar">
                        <div class="chat-list-info">
                            <strong><?php echo esc_html($client_full_name); ?></strong>
                            <p><?php echo esc_html($last_message_text); ?></p>
                        </div>
                        <span class="chat-timestamp"><?php echo esc_html($time_diff); ?></span>
                    </a>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            <?php else : ?>
                <p>No chats found.</p>
            <?php endif; ?>
        </div>

        <div class="chat-box">
            <?php if ($chat_partner_id && $chat_partner) : ?>
                <div class="chat-header">
                    <?php 
                        $chat_partner_profile_image_id = get_user_meta($chat_partner_id, 'profile_image', true);
                        $chat_partner_avatar_url = $chat_partner_profile_image_id ? wp_get_attachment_image_url($chat_partner_profile_image_id, 'thumbnail') : get_avatar_url($chat_partner_id);
                        
                        // Получаем имя и фамилию партнера
                        $chat_partner_first_name = get_user_meta($chat_partner_id, 'first_name', true);
                        $chat_partner_last_name = get_user_meta($chat_partner_id, 'last_name', true);
                        $chat_partner_full_name = trim($chat_partner_first_name . ' ' . $chat_partner_last_name);
                        
                        if (empty($chat_partner_full_name)) {
                            $chat_partner_full_name = $chat_partner->display_name;
                        }

                        // Проверка, купил ли профессионал контактные данные клиента
                        $purchased_contacts = get_user_meta($current_user_id, 'purchased_contacts', true);
                        if (!is_array($purchased_contacts)) {
                            $purchased_contacts = array();
                        }
                        $has_purchased_contact = in_array($chat_partner_id, $purchased_contacts);

                        // Получаем email и телефон партнера
                        $email = $chat_partner->user_email;
                        $phone = get_user_meta($chat_partner_id, 'phone', true);

                        // Отображаем полные или замаскированные данные в зависимости от покупки
                        $display_email = $has_purchased_contact ? $email : yotu_mask_email($email);
                        $display_phone = $has_purchased_contact ? $phone : yotu_mask_phone($phone);
                    ?>
                    <div class="chat-header-left">
                        <img src="<?php echo esc_url($chat_partner_avatar_url); ?>" alt="avatar" class="chat-avatar">
                        <div class="chat-header-info">
    <?php 
        // Отримуємо ролі партнера
        $chat_partner_roles = $chat_partner->roles;
        // Перевіряємо, чи є партнер професіоналом або адміністратором
        $chat_partner_is_profesional = in_array('profesional', $chat_partner_roles) || in_array('administrator', $chat_partner_roles);

        if ($chat_partner_is_profesional) {
            // Отримуємо slug для URL профілю
            $chat_partner_slug = $chat_partner->user_nicename; // або використовуйте інший метод, якщо потрібно
            $profile_url = home_url("/profesionales/{$chat_partner_slug}/");
            echo '<strong><a href="' . esc_url($profile_url) . '" target="_blank">' . esc_html($chat_partner_full_name) . '</a></strong>';
        } else {
            echo '<strong>' . esc_html($chat_partner_full_name) . '</strong>';
        }
    ?>
    </div>
                    </div>

                    <!-- Правая часть: контактные данные для профессионала -->
                    <?php if ($is_profesional): ?>
                    <div class="chat-header-right">
                        <p>
                            <img src="<?php echo plugin_dir_url(__FILE__) . '../../assets/images/ph_phone-fill.svg'; ?>" alt="Phone Icon" class="contact-icon">
                            <?php echo esc_html($display_phone); ?>
                        </p>
                        <p>
                            <img src="<?php echo plugin_dir_url(__FILE__) . '../../assets/images/tabler_mail-filled.svg'; ?>" alt="Email Icon" class="contact-icon">
                            <?php echo esc_html($display_email); ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>

                <?php
                // Проверяем, кто отправил первое сообщение
                $first_message = $wpdb->get_row($wpdb->prepare("
                    SELECT * FROM $table_name 
                    WHERE (sender_id = %d AND receiver_id = %d) OR (sender_id = %d AND receiver_id = %d)
                    ORDER BY created_at ASC LIMIT 1
                ", $current_user_id, $chat_partner_id, $chat_partner_id, $current_user_id));

                $client_initiated_chat = false;
                if ($first_message) {
                    if ($first_message->sender_id == $chat_partner_id) {
                        $client_initiated_chat = true;
                    }
                }

                // Проверяем, ответил ли профессионал
                $professional_response = $wpdb->get_var($wpdb->prepare("
                    SELECT message_type FROM $table_name 
                    WHERE sender_id = %d AND receiver_id = %d AND message_type IN ('accepted', 'rejected')
                    ORDER BY created_at DESC LIMIT 1
                ", $current_user_id, $chat_partner_id));

                $has_responded = !empty($professional_response);
                ?>

                <div class="chat-messages" data-simplebar>
                    <p>Loading messages...</p>
                </div>

                <?php if ($client_initiated_chat && $is_profesional && !$has_responded && !$has_purchased_contact): ?>
    <!-- Додаємо контейнер для інформаційного тексту та кнопок -->
    <div class="chat-action-container">
        <div class="chat-action-info">
            <p>Si está interesado en una oferta, puede hacer clic en "Estoy interesado", después de lo cual se retirarán <span>15 euros</span> de su cuenta y recibirá todos los contactos del cliente. Si no está interesado, puede rechazar las ofertas. gratis.</p>
        </div>
        <div class="chat-action-buttons">
            <button id="not-interested-button">No es interesante</button>
            <button id="interested-button">Estoy interesado</button>
        </div>
    </div>
<?php else: ?>
    <!-- Відображаємо поле вводу повідомлень -->
    <div class="chat-input-wrapper">
        <input type="text" id="message-input" placeholder="Escribe un mensaje">
        <button id="send-message-button">
            <img src="/wp-content/uploads/2024/10/material-symbols_send1.svg" alt="Enviar">
        </button>
    </div>
<?php endif; ?>

            <?php else : ?>
                <div class="chat-placeholder">
                    <p>Elige a quien te gustaría escribir</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/simplebar@latest/dist/simplebar.min.js"></script>

    <script>
    jQuery(document).ready(function($) {
        var receiverId = <?php echo intval($chat_partner_id); ?>;
        var currentUserId = <?php echo intval($current_user_id); ?>; // Додаємо визначення currentUserId
        var isProfesional = <?php echo json_encode($is_profesional); ?>;
        var isClient = <?php echo json_encode($is_client); ?>;

        function loadMessages() {
            var chatMessages = $('.chat-messages');
            var isAtBottom = chatMessages[0].scrollHeight - chatMessages.scrollTop() <= chatMessages.outerHeight() + 50;

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                method: 'POST',
                data: {
                    action: 'yotu_get_chat_messages',
                    receiver_id: receiverId,
                    security: '<?php echo wp_create_nonce('yotu_chat_nonce'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        var messages = response.data;
                        var messagesHtml = '';
                        var lastMessageType = '';
                        var lastMessageSender = '';

                        messages.forEach(function(msg) {
                            lastMessageType = msg.message_type;
                            lastMessageSender = msg.sender_id;

                            if (msg.message_type == 'system') {
                                // Відображення системного повідомлення для клієнта
                                if (msg.receiver_id == currentUserId) {
                                    // Додаємо блок chat-action-info з необхідним текстом
                                    messagesHtml += '<div class="chat-action-info"><p>Despues de la visualizacion, el profesional se pondra en contacto con usted o le notificaremos que no puede completar el trabajo.</p></div>';
                                }
                            } else {
                                var messageClass = '';
                                var messageContent = '';

                                if (msg.message_type == 'proposal') {
                                    messageClass = 'proposal-message';
                                    messageContent = $('<div>').text(msg.message).html().replace(/\n/g, '<br>');
                                } else if (msg.message_type == 'accepted' || msg.message_type == 'rejected') {
                                    messageClass = 'status-message';
                                    messageContent = $('<div>').text(msg.message).html().replace(/\n/g, '<br>');
                                } else {
                                    messageClass = msg.sender_id == currentUserId ? 'sent-message' : 'received-message';
                                    messageContent = $('<div>').text(msg.message).html().replace(/\n/g, '<br>');
                                }

                                messagesHtml += '<div class="' + messageClass + '">' + messageContent + '</div>';
                            }
                        });

                        var previousScrollTop = chatMessages.scrollTop();
                        var previousScrollHeight = chatMessages[0].scrollHeight;

                        chatMessages.html(messagesHtml);

                        var newScrollHeight = chatMessages[0].scrollHeight;

                        if (isAtBottom) {
                            chatMessages.scrollTop(newScrollHeight);
                        } else {
                            chatMessages.scrollTop(previousScrollTop + (newScrollHeight - previousScrollHeight));
                        }

                        // Логіка для видалення елементів на основі типу останнього повідомлення
                        var lastMessage = messages[messages.length - 1];
                        if (isProfesional && lastMessage && lastMessage.message_type == 'rejected') {
                            $('.chat-action-container').remove();
                            // Убираем поле ввода сообщения
                            $('.chat-input-wrapper').remove();
                        } else {
                            // Якщо останнє повідомлення не відхилено, переконайтесь, що поля вводу відображаються
                            if (!$('.chat-input-wrapper').length && isProfesional && !lastMessageType) {
                                // Відображаємо поле вводу, якщо воно було видалено, але професіонал може писати
                                $('.chat-box').append(`
                                    <div class="chat-input-wrapper">
                                        <input type="text" id="message-input" placeholder="Escribe un mensaje">
                                        <button id="send-message-button">
                                            <img src="/wp-content/uploads/2024/10/material-symbols_send1.svg" alt="Enviar">
                                        </button>
                                    </div>
                                `);
                            }
                        }

                        // Якщо професіонал відхилив пропозицію, але пізніше відповів на іншу роботу
                        // забезпечуємо, що поле вводу відновлюється
                        if (isProfesional && lastMessage && (lastMessage.message_type == 'accepted')) {
                            if (!$('.chat-input-wrapper').length) {
                                $('.chat-box').append(`
                                    <div class="chat-input-wrapper">
                                        <input type="text" id="message-input" placeholder="Escribe un mensaje">
                                        <button id="send-message-button">
                                            <img src="/wp-content/uploads/2024/10/material-symbols_send1.svg" alt="Enviar">
                                        </button>
                                    </div>
                                `);
                            }
                        }

                        // Якщо професіонал відхилив пропозицію, але пізніше відповів на іншу роботу
                        // можна додати додаткову логіку тут, якщо необхідно
                    } else {
                        console.error('Error loading messages:', response.data);
                        chatMessages.html('<p>Error loading messages.</p>');
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('AJAX Error:', textStatus, errorThrown);
                    chatMessages.html('<p>Error loading messages.</p>');
                }
            });
        }

        function sendMessage() {
            var message = $('#message-input').val();
            if (message.trim() === '') {
                return;
            }

            if (containsContactInfo(message)) {
                showContactWarning();
                return;
            }

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                method: 'POST',
                data: {
                    action: 'yotu_save_chat_message',
                    receiver_id: receiverId,
                    message: message,
                    security: '<?php echo wp_create_nonce('yotu_chat_nonce'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        $('#message-input').val('');
                        loadMessages();
                    } else {
                        console.error('Error sending message:', response.data);
                        if (response.data && response.data.message) {
                            showContactWarning(response.data.message);
                        }
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('AJAX Error:', textStatus, errorThrown);
                }
            });
        }

        function containsContactInfo(message) {
            // Нормализуем сообщение: удаляем пробелы, дефисы и скобки, оставляя точки
            var normalizedMessage = message.replace(/[\s\-()]/g, '').toLowerCase();

            // Регулярное выражение для электронной почты
            var emailPattern = /[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i;

            // Регулярное выражение для номеров телефонов
            var phonePattern = /\+?\d{7,15}/;

            // Проверка на наличие электронной почты
            if (emailPattern.test(normalizedMessage)) {
                return true;
            }

            // Проверка на наличие номера телефона
            if (phonePattern.test(normalizedMessage)) {
                return true;
            }

            return false;
        }

        function showContactWarning(message) {
            var warningMessage = message || 'Compartir información de contacto no está permitido hasta que se hayan comprado los contactos.';
            var warningPopup = $('<div class="contact-warning-popup">' + warningMessage + '</div>');
            $('body').append(warningPopup);
            warningPopup.animate({right: '20px'}, 500).delay(3000).animate({right: '-300px'}, 500, function() {
                $(this).remove();
            });
        }

        $('#send-message-button').on('click', function() {
            sendMessage();
        });

        $('#message-input').on('keydown', function(e) {
            if ((e.key === 'Enter' || e.keyCode === 13) && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        // Обработчик для "No es interesante"
        $(document).on('click', '#not-interested-button', function() { // Змінено на делегування події
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                method: 'POST',
                data: {
                    action: 'yotu_professional_response',
                    receiver_id: receiverId,
                    response: 'rejected',
                    security: '<?php echo wp_create_nonce('yotu_chat_nonce'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        // Обновляем сообщения и интерфейс
                        loadMessages();
                        $('.chat-action-container').remove();
                        // Убираем поле вводу сообщения
                        $('.chat-input-wrapper').remove();
                    } else {
                        alert('Error: ' + response.data.message);
                    }
                }
            });
        });

        // Обработчик для "Estoy interesado"
        $(document).on('click', '#interested-button', function() { // Змінено на делегування події
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                method: 'POST',
                data: {
                    action: 'yotu_professional_response',
                    receiver_id: receiverId,
                    post_id: <?php echo isset($_GET['work_card_id']) ? intval($_GET['work_card_id']) : 0; ?>,
                    response: 'accepted',
                    security: '<?php echo wp_create_nonce('yotu_chat_nonce'); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        // Обновляем сообщения и интерфейс
                        loadMessages();
                        $('.chat-action-container').remove();
                        // Обновляем отображение контактов
                        location.reload();
                    } else {
                        alert('Error: ' + response.data.message);
                        // Не удаляем кнопки, чтобы пользователь мог попробовать снова после пополнения баланса
                    }
                }
            });
        });

        setInterval(loadMessages, 5000);
        loadMessages();
    });
    </script>

    <style>
    .chat-container {
        display: flex;
        height: 100vh;
        max-height: 100%;
        background-color: #F5F5F5;
    }

    .proposal-message {
        background-color: #785CED33;
        color: #000;
        padding: 15px;
        border-radius: 16px;
        margin-bottom: 10px;
        max-width: 80%;
        margin: 20px auto;
        text-align: left;
        font-weight: normal;
    }

    .status-message {
        background-color: #e0e0e0;
        color: #000;
        padding: 10px;
        border-radius: 20px;
        margin-bottom: 10px;
        max-width: 70%;
        align-self: center;
        text-align: center;
    }

    .chat-list {
        width: 40%;
        border-right: 1px solid #ddd;
        padding: 20px;
        overflow-y: auto;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        background: #F5F5F5 !important;
    }

    /* Стили для SimpleBar */
    .chat-list .simplebar-scrollbar:before {
        background: #c1c1c1;
    }

    .chat-list .simplebar-track.simplebar-vertical {
        width: 8px;
    }

    .chat-list-item {
        display: flex;
        align-items: center;
        padding: 10px;
        margin-bottom: 16px;
        border-radius: 16px;
        transition: background-color 0.3s;
        cursor: pointer;
        background-color: #fff;
    }

    .chat-list-item.active,
    .chat-list-item:hover {
        background-color: #fff !important;
    }

    .chat-list-item img {
        border-radius: 100px;
    }

    .chat-list-item a {
        display: flex;
        align-items: center;
        text-decoration: none;
        width: 100%;
    }

    .chat-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        margin-right: 15px;
    }

    .chat-list-info {
        flex-grow: 1;
        margin-right: 10px;
    }

    .chat-list-info strong {
        font-family: 'Inter', sans-serif;
        font-weight: 600;
        font-size: 16px;
        color: #2E3A59;
    }

    .chat-list-info p {
        font-family: 'Inter', sans-serif;
        font-weight: 400;
        font-size: 14px;
        color: #54AA3F;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .chat-timestamp {
        font-size: 12px;
        color: #8F9BB3;
        font-family: 'Inter', sans-serif;
    }

    .chat-header {
        display: flex;
        align-items: center;
        padding-bottom: 10px;
        border-bottom: 1px solid #ddd;
        margin-bottom: 20px;
        justify-content: space-between;
        background: #fff !important;
    }
    
    .chat-header-left {
        display: flex;
        align-items: center;
    }
    
    .chat-header-left .chat-avatar {
        margin-right: 10px;
        border-radius: 100px;
    }

    .chat-header-info {
        margin-left: 10px;
    }
    .chat-header-info a {
        color: #2E3A59;
    }

    .chat-header-info strong {
        font-family: 'Inter', sans-serif;
        font-size: 18px;
        font-weight: 600;
        color: #2E3A59;
    }

    .chat-header-right {
        text-align: right;
    }

    .chat-header-right p {
        display: flex;
        align-items: center;
        margin: 2px 0;
    }

    .chat-header-right .contact-icon {
        width: 24px;
        height: 24px;
        margin-right: 8px;
    }

    .chat-box {
        width: 60%;
        padding: 20px;
        display: flex;
        flex-direction: column;
        background-color: #F5F5F5;
    }

    [data-simplebar] {
        flex-wrap: nowrap !important;
    }

    .chat-messages {
        flex-grow: 1;
        overflow-y: auto;
        padding: 20px;
        background-color: #F5F5F5;
        /*box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);*/
        border-radius: 8px;
        margin-bottom: 20px;
    }

    /* Стили для SimpleBar */
    .chat-messages .simplebar-scrollbar:before {
        background: #c1c1c1;
    }

    .chat-messages .simplebar-track.simplebar-vertical {
        width: 8px;
    }

    .chat-placeholder {
        text-align: center;
        padding: 50px;
        color: #A1A1A1;
        font-size: 16px;
        font-family: 'Inter', sans-serif;
        display: flex;
        justify-content: center;
    }

    .chat-placeholder p {
        background: #459AD433;
        width: max-content;
        padding: 16px;
        border-radius: 16px;
        color: #3F3F3F;
    }

    .chat-input-wrapper {
        display: flex;
        align-items: center;
        border-radius: 16px;
        padding: 17px 24px;
        border: 1px solid #459AD4;
        background-color: white;
    }

    .chat-input-wrapper input {
        flex-grow: 1;
        border: none;
        outline: none;
        font-size: 16px;
        font-family: 'Inter', sans-serif;
        font-weight: 600;
        color: #3F3F3F;
    }

    .chat-input-wrapper button {
        background-color: transparent;
        border: none;
        cursor: pointer;
        margin-left: 10px;
        display: flex;
    }
    
    .chat-input-wrapper button img {
        width: 24px;
        height: 24px;
    }

    .sent-message {
        background-color: #007bff;
        color: white;
        padding: 10px;
        border-radius: 20px;
        margin-bottom: 10px;
        max-width: 70%;
        align-self: flex-end;
    }

    .received-message {
        background-color: #785CED;
        color: #fff;
        padding: 10px;
        border-radius: 20px;
        margin-bottom: 10px;
        max-width: 70%;
        align-self: flex-start;
    }

    .contact-warning-popup {
        position: fixed;
        top: 20px;
        right: -300px;
        width: 300px;
        background-color: #ffcc00;
        color: #000;
        padding: 15px;
        border-radius: 8px;
        z-index: 10000;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        font-family: 'Inter', sans-serif;
        font-size: 14px;
    }

    .chat-action-container {
        margin-bottom: 20px;
    }

    .chat-action-info {
color: #707070;
    font-size: 18px;
    font-weight: 400;
    line-height: 23.4px;
    background: #459AD433;
    padding: 16px 24px;
    margin-bottom: 32px;
    border-radius: 16px;
    backdrop-filter: blur(60px) !important;
    }

    .chat-action-info p {
        margin: 0;
    }

    .chat-action-buttons {
        display: flex;
        justify-content: center;
        gap: 20px;
    }

    .chat-action-buttons button {
        padding: 10px 20px;
        font-size: 16px;
        font-family: 'Inter', sans-serif;
        border: none;
        border-radius: 8px;
        cursor: pointer;
    }

    #not-interested-button {
        background-color: #dc3545;
        color: #fff;
    }

    #interested-button {
        background-color: #28a745;
        color: #fff;
    }

    @media (max-width: 768px) {
        .chat-container {
            flex-direction: column;
        }
        .chat-list, .chat-box {
            width: 100%;
        }
    }
    </style>
    <?php

    return ob_get_clean();
}
add_shortcode('yotu_chat', 'yotu_chat_shortcode');

function yotu_get_chat_messages_ajax_handler() {
    check_ajax_referer('yotu_chat_nonce', 'security');

    if (!is_user_logged_in()) {
        wp_send_json_error('No tienes permiso para realizar esta acción.');
    }

    $current_user_id = get_current_user_id();
    $receiver_id = isset($_POST['receiver_id']) ? intval($_POST['receiver_id']) : 0;

    if (!$receiver_id) {
        wp_send_json_error('Datos inválidos.');
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'chat_messages';

    $messages = $wpdb->get_results($wpdb->prepare("
        SELECT * FROM $table_name 
        WHERE ((sender_id = %d AND receiver_id = %d) OR (sender_id = %d AND receiver_id = %d))
        ORDER BY created_at ASC
    ", $current_user_id, $receiver_id, $receiver_id, $current_user_id), ARRAY_A);

    wp_send_json_success($messages);
}
add_action('wp_ajax_yotu_get_chat_messages', 'yotu_get_chat_messages_ajax_handler');

function yotu_save_chat_message_ajax_handler() {
    check_ajax_referer('yotu_chat_nonce', 'security');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'No tienes permiso para realizar esta acción.'));
    }

    $current_user = wp_get_current_user();
    $current_user_id = $current_user->ID;
    $user_roles = $current_user->roles;
    $is_profesional = in_array('profesional', $user_roles);
    $is_client = in_array('cliente', $user_roles);

    $receiver_id = isset($_POST['receiver_id']) ? intval($_POST['receiver_id']) : 0;
    $message = isset($_POST['message']) ? sanitize_text_field($_POST['message']) : '';

    if (!$receiver_id || empty($message)) {
        wp_send_json_error(array('message' => 'Datos inválidos.'));
    }

    // Проверка на наличие контактной информации
    if (yotu_contains_contact_info($message)) {
        wp_send_json_error(array('message' => 'Compartir información de contacto no está permitido hasta que se hayan comprado los contactos.'));
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'chat_messages';

    // Проверяем, это первое сообщение в чате от клиента
    $first_message = $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(*) FROM $table_name 
        WHERE (sender_id = %d AND receiver_id = %d) OR (sender_id = %d AND receiver_id = %d)
    ", $current_user_id, $receiver_id, $receiver_id, $current_user_id));

    // Сохраняем основное сообщение
    $inserted_main = $wpdb->insert($table_name, array(
        'sender_id' => $current_user_id,
        'receiver_id' => $receiver_id,
        'message' => $message,
        'created_at' => current_time('mysql'),
        'is_read' => 0,
        'message_type' => 'message'
    ));

    if (!$inserted_main) {
        wp_send_json_error(array('message' => 'Error al enviar el mensaje.'));
    }

    // Если это первое сообщение от клиента, добавляем системное сообщение
    if ($is_client && $first_message == 0) { // Первое сообщение перед вставкой
        $system_message = 'Despues de la visualizacion, el profesional se pondra en contacto con usted o le notificaremos que no puede completar el trabajo.';
        $inserted_system = $wpdb->insert($table_name, array(
            'sender_id' => 0, // 0 может обозначать системное сообщение
            'receiver_id' => $current_user_id,
            'message' => $system_message,
            'created_at' => current_time('mysql'),
            'is_read' => 0,
            'message_type' => 'system'
        ));

        if (!$inserted_system) {
            wp_send_json_error(array('message' => 'Error al enviar el mensaje del sistema.'));
        }
    }

    wp_send_json_success('Mensaje enviado.');
}
add_action('wp_ajax_yotu_save_chat_message', 'yotu_save_chat_message_ajax_handler');

function yotu_professional_response_ajax_handler() {
    check_ajax_referer('yotu_chat_nonce', 'security');

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'No tienes permiso para realizar esta acción.'));
    }

    $current_user_id = get_current_user_id();
    $receiver_id = isset($_POST['receiver_id']) ? intval($_POST['receiver_id']) : 0;
    $response = isset($_POST['response']) ? sanitize_text_field($_POST['response']) : '';
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

    if (!$receiver_id || !in_array($response, array('accepted', 'rejected'))) {
        wp_send_json_error(array('message' => 'Datos inválidos.'));
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'chat_messages';

    // Проверяем, не отвечал ли профессионал ранее
    $professional_response = $wpdb->get_var($wpdb->prepare("
        SELECT message_type FROM $table_name 
        WHERE sender_id = %d AND receiver_id = %d AND message_type IN ('accepted', 'rejected')
        ORDER BY created_at DESC LIMIT 1
    ", $current_user_id, $receiver_id));

    if ($professional_response) {
        wp_send_json_error(array('message' => 'Ya has respondido a esta propuesta.'));
    }

    if ($response == 'accepted') {
        
        
        
        
        $user_connects = get_user_meta($user_id, 'connects', true);
        $user_connects = empty($user_connects) ? 0 : intval($user_connects);
    
        $payment_success = false;
    
        if ($user_connects > 0) {
            $user_connects--;
            update_user_meta($user_id, 'connects', $user_connects);
            $payment_success = true;
        } else {
            // Переконайтеся, що функція woo_wallet() доступна
            if (function_exists('woo_wallet')) {
                $wallet_balance = woo_wallet()->wallet->get_wallet_balance($user_id, 'edit');
                $amount_debit = 15;
                if ($wallet_balance > $amount_debit) {
                    woo_wallet()->wallet->debit($user_id, $amount_debit, 'work card');
                    $payment_success = true;
                } else {
                    wp_send_json_error(array('message' => 'No hay fondos suficientes (conexiones o dinero) en su cuenta para realizar esta acción.'));
                }
            } else {
                wp_send_json_error(array('message' => 'El sistema de wallet no está disponible.'));
            }
        }
        
        if ($payment_success) {
            // Обновляем купленные контакты
            $purchased_contacts = get_user_meta($current_user_id, 'purchased_contacts', true);
            if (!is_array($purchased_contacts)) {
                $purchased_contacts = array();
            }
            if (!in_array($receiver_id, $purchased_contacts)) {
                $purchased_contacts[] = $receiver_id;
                update_user_meta($current_user_id, 'purchased_contacts', $purchased_contacts);
            }

            // Обновляем купленные подключения
            $purchased_connections = get_user_meta($current_user_id, 'purchased_connections', true);
            if (!is_array($purchased_connections)) {
                $purchased_connections = array();
            }
            if ($post_id && !in_array($post_id, $purchased_connections)) {
                $purchased_connections[] = $post_id;
                update_user_meta($current_user_id, 'purchased_connections', $purchased_connections);
            }

            // Сохраняем ответ профессионала в базе данных
            $message_text = 'El profesional aceptó tu propuesta.';
            $inserted = $wpdb->insert($table_name, array(
                'sender_id' => $current_user_id,
                'receiver_id' => $receiver_id,
                'message' => $message_text,
                'created_at' => current_time('mysql'),
                'is_read' => 0,
                'message_type' => 'accepted'
            ));

            if ($inserted === false) {
                wp_send_json_error(array('message' => 'Error al guardar la respuesta.'));
            }
        }
        
        
        
        /* // Проверяем баланс
        $amount_debit = 15; // Стоимость услуги
        $wallet_balance = woo_wallet()->wallet->get_wallet_balance($current_user_id, 'edit');

        if ($wallet_balance >= $amount_debit) {
            // Списываем средства
            woo_wallet()->wallet->debit($current_user_id, $amount_debit, 'Compra de contacto');

            // Обновляем купленные контакты
            $purchased_contacts = get_user_meta($current_user_id, 'purchased_contacts', true);
            if (!is_array($purchased_contacts)) {
                $purchased_contacts = array();
            }
            if (!in_array($receiver_id, $purchased_contacts)) {
                $purchased_contacts[] = $receiver_id;
                update_user_meta($current_user_id, 'purchased_contacts', $purchased_contacts);
            }

            // Обновляем купленные подключения
            $purchased_connections = get_user_meta($current_user_id, 'purchased_connections', true);
            if (!is_array($purchased_connections)) {
                $purchased_connections = array();
            }
            if ($post_id && !in_array($post_id, $purchased_connections)) {
                $purchased_connections[] = $post_id;
                update_user_meta($current_user_id, 'purchased_connections', $purchased_connections);
            }

            // Сохраняем ответ профессионала в базе данных
            $message_text = 'El profesional aceptó tu propuesta.';
            $inserted = $wpdb->insert($table_name, array(
                'sender_id' => $current_user_id,
                'receiver_id' => $receiver_id,
                'message' => $message_text,
                'created_at' => current_time('mysql'),
                'is_read' => 0,
                'message_type' => 'accepted'
            ));

            if ($inserted === false) {
                wp_send_json_error(array('message' => 'Error al guardar la respuesta.'));
            }

            // Возвращаем успешный ответ
            wp_send_json_success(array('message' => 'Contacto comprado exitosamente.'));
        } else {
            // Недостаточно средств
            wp_send_json_error(array('message' => 'No hay fondos suficientes en su cuenta.'));
        }
        */
        
        
        
    } elseif ($response == 'rejected') {
        // Сохраняем ответ профессионала в базе данных
        $message_text = 'El profesional rechazó tu propuesta.';
        $inserted = $wpdb->insert($table_name, array(
            'sender_id' => $current_user_id,
            'receiver_id' => $receiver_id,
            'message' => $message_text,
            'created_at' => current_time('mysql'),
            'is_read' => 0,
            'message_type' => 'rejected'
        ));

        if ($inserted === false) {
            wp_send_json_error(array('message' => 'Error al guardar la respuesta.'));
        }

        // Если профессионал отклонил предложение
        wp_send_json_success(array('message' => 'Propuesta rechazada.'));
    }
}
add_action('wp_ajax_yotu_professional_response', 'yotu_professional_response_ajax_handler');

?>
