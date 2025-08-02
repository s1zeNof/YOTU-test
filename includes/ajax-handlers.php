<?php
// Обробка покупки контактів
function yotu_buy_contact() {
    if (isset($_POST['task_id']) && is_user_logged_in()) {
        $task_id = intval($_POST['task_id']);
        $user_id = get_current_user_id();

        update_user_meta($user_id, 'purchased_' . $task_id, true);

        wp_send_json_success(['message' => 'Contacts purchased successfully.']);
    } else {
        wp_send_json_error(['message' => 'Failed to purchase contacts.']);
    }
}
add_action('wp_ajax_yotu_buy_contact', 'yotu_buy_contact');
add_action('wp_ajax_nopriv_yotu_buy_contact', 'yotu_buy_contact');
?>
