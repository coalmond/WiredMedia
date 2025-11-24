<?php
/**
 * Plugin Name: WP QuickCheck
 * Description: A plugin that provides a form shortcode [qc_form], stores submissions in a table and exposes an AJAX endpoint to fetch the last 5 entries.
 * Version: 1.0.0
 * Author: Chris Almond
 */

if (!defined('ABSPATH')) exit;


function qc_activate() {
    global $wpdb;
    $table = $wpdb->prefix . 'qc_entries';
    $charset = $wpdb->get_charset_collate();

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $sql = "CREATE TABLE $table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        content varchar(255) NOT NULL,
        created_at datetime NOT NULL,
        PRIMARY KEY (id)
    ) $charset;";

    dbDelta($sql);
}
register_activation_hook(__FILE__, 'qc_activate');


function qc_enqueue_assets() {
    wp_enqueue_style('qc-css', plugin_dir_url(__FILE__) . 'assets/qc.css');
    wp_enqueue_script('qc-js', plugin_dir_url(__FILE__) . 'assets/qc.js', ['jquery'], null, true);

    wp_localize_script('qc-js', 'qcAjax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('qc_ajax_nonce')
    ]);
}
add_action('wp_enqueue_scripts', 'qc_enqueue_assets');


function qc_form_shortcode() {
    $nonce = wp_create_nonce('qc_submit_nonce');
    $action = esc_url(admin_url('admin-post.php'));
    ob_start(); ?>

    <form method="post" action="<?php echo $action; ?>" class="qc-form">
        <input type="hidden" name="action" value="qc_submit">
        <input type="hidden" name="qc_nonce" value="<?php echo esc_attr($nonce); ?>">

        <label for="qc_input">Enter text:</label>
        <input type="text" id="qc_input" name="qc_input" maxlength="255" required>
        <small id="qc_counter">0 / 255</small>

        <button type="submit" id="qc_submit" disabled>Submit</button>
    </form>

    <?php
    return ob_get_clean();
}
add_shortcode('qc_form', 'qc_form_shortcode');


function qc_handle_form_submit() {
    if (!isset($_POST['qc_nonce']) || !wp_verify_nonce($_POST['qc_nonce'], 'qc_submit_nonce')) {
        wp_die('Security check failed');
    }

    if (!isset($_POST['qc_input'])) {
        wp_die('Invalid submission');
    }

    $content = sanitize_text_field($_POST['qc_input']);

    global $wpdb;
    $table = $wpdb->prefix . 'qc_entries';

    $wpdb->insert(
        $table,
        [
            'content' => $content,
            'created_at' => current_time('mysql')
        ],
        ['%s', '%s']
    );

    wp_redirect(wp_get_referer());
    exit;
}
add_action('admin_post_qc_submit', 'qc_handle_form_submit');
add_action('admin_post_nopriv_qc_submit', 'qc_handle_form_submit');


function qc_ajax_get_latest() {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not allowed', 403);
    }

    if (!current_user_can('read')) {
        wp_send_json_error('Insufficient permissions', 403);
    }

    check_ajax_referer('qc_ajax_nonce', 'nonce');

    global $wpdb;
    $table = $wpdb->prefix . 'qc_entries';

    $results = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC LIMIT 5", ARRAY_A);

    wp_send_json_success($results);
}
add_action('wp_ajax_qc_get_latest', 'qc_ajax_get_latest');

//For WiredMedia: To test this, you can paste the following into the console:

/*
 jQuery.post(
    qcAjax.ajax_url,
    {
        action: 'qc_get_latest',
        nonce: qcAjax.nonce
    }
).done(console.log);
*/


