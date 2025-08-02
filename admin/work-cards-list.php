<?php
if (!class_exists('WP_List_Table')) {
    require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

class Yotu_Work_Cards_List_Table extends WP_List_Table {
    function get_columns() {
        return array(
            'cb' => '<input type="checkbox" />',
            'title' => 'Service',
            'work_type' => 'Work Type',
            'housing_type' => 'Housing Type',
            'postal_code' => 'Postal Code',
            'date' => 'Date'
        );
    }

    function prepare_items() {
        $columns = $this->get_columns();
        $hidden = array();
        $sortable = array();
        $this->_column_headers = array($columns, $hidden, $sortable);

        $per_page = 20;
        $current_page = $this->get_pagenum();
        $total_items = wp_count_posts('work_card')->publish;

        $this->set_pagination_args(array(
            'total_items' => $total_items,
            'per_page' => $per_page,
            'total_pages' => ceil($total_items / $per_page)
        ));

        $this->items = get_posts(array(
            'post_type' => 'work_card',
            'posts_per_page' => $per_page,
            'paged' => $current_page,
        ));
    }

    function column_default($item, $column_name) {
        switch ($column_name) {
            case 'work_type':
            case 'housing_type':
            case 'postal_code':
                return get_post_meta($item->ID, $column_name, true);
            case 'date':
                return get_the_date('', $item->ID);
            default:
                return print_r($item, true);
        }
    }

    function column_title($item) {
        $actions = array(
            'edit' => sprintf('<a href="%s">Edit</a>', get_edit_post_link($item->ID)),
            'delete' => sprintf('<a href="%s">Delete</a>', get_delete_post_link($item->ID)),
        );

        return sprintf('%1$s %2$s', $item->post_title, $this->row_actions($actions));
    }

    function column_cb($item) {
        return sprintf('<input type="checkbox" name="work_card[]" value="%s" />', $item->ID);
    }
}