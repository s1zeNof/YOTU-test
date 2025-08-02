<?php

function yotu_render_chat() {
    ?>
    <div id="chat-container">
        <div id="chat-window" style="border: 1px solid #ddd; height: 300px; overflow-y: scroll;">
            <!-- Тут будуть з'являтись повідомлення -->
        </div>
        <div>
            <input type="hidden" id="receiver_id" value="<?php echo esc_attr(get_query_var('receiver_id')); ?>">
            <textarea id="message" placeholder="Напишіть повідомлення"></textarea>
            <button id="send-message">Відправити</button>
        </div>
    </div>
    <?php
}

function yotu_chat_shortcode() {
    ob_start();
    yotu_render_chat();
    return ob_get_clean();
}

add_shortcode('yotu_chat', 'yotu_chat_shortcode');
