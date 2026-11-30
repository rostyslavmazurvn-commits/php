<?php
/**
 * Plugin Name: Albion Market Tracker
 * Description: Rejestruj oferty sprzedaży z Albion Online i zarządzaj ich statusem.
 * Version: 1.0.0
 * Author: Rostyslav Mazur
 * Author URI: https://github.com/afemoralis
 * Text Domain: albion-market-tracker
 */

if (!defined('ABSPATH')) {
    exit;
}

function albion_market_tracker_table_name()
{
    global $wpdb;

    return $wpdb->prefix . 'albion_market_orders';
}

function albion_market_tracker_activate()
{
    global $wpdb;

    $table_name = albion_market_tracker_table_name();
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table_name} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        item_name varchar(120) NOT NULL,
        city varchar(80) NOT NULL,
        price decimal(14,2) NOT NULL,
        quantity int(10) unsigned NOT NULL,
        status varchar(12) NOT NULL DEFAULT 'open',
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY user_status (user_id,status)
    ) {$charset_collate};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'albion_market_tracker_activate');

function albion_market_tracker_redirect($notice)
{
    $referer = wp_get_referer();
    $url = $referer ? $referer : home_url('/');

    wp_safe_redirect(add_query_arg('albion_notice', $notice, $url));
    exit;
}

function albion_market_tracker_save_order()
{
    if (!is_user_logged_in()) {
        wp_safe_redirect(wp_login_url(home_url('/')));
        exit;
    }

    check_admin_referer('albion_save_order');

    $item_name_input = isset($_POST['item_name']) && is_scalar($_POST['item_name'])
        ? (string) wp_unslash($_POST['item_name'])
        : '';
    $city_input = isset($_POST['city']) && is_scalar($_POST['city'])
        ? (string) wp_unslash($_POST['city'])
        : '';
    $price_input = isset($_POST['price']) && is_scalar($_POST['price'])
        ? trim((string) wp_unslash($_POST['price']))
        : '';
    $quantity_input = isset($_POST['quantity']) && is_scalar($_POST['quantity'])
        ? (string) wp_unslash($_POST['quantity'])
        : '';
    $item_name = sanitize_text_field($item_name_input);
    $city = sanitize_text_field($city_input);
    $price = is_numeric($price_input) ? (float) $price_input : 0;
    $quantity = filter_var($quantity_input, FILTER_VALIDATE_INT);

    if (
        $item_name === '' || strlen($item_name) > 120 ||
        $city === '' || strlen($city) > 80 ||
        !is_finite($price) || $price <= 0 || $price >= 1000000000000 ||
        $quantity === false || $quantity < 1 || $quantity > 4294967295
    ) {
        albion_market_tracker_redirect('invalid_order');
    }

    global $wpdb;
    $now = current_time('mysql', true);
    $inserted = $wpdb->insert(
        albion_market_tracker_table_name(),
        array(
            'user_id' => get_current_user_id(),
            'item_name' => $item_name,
            'city' => $city,
            'price' => number_format($price, 2, '.', ''),
            'quantity' => $quantity,
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ),
        array('%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s')
    );

    if ($inserted === false) {
        wp_die(esc_html__('Nie udało się zapisać oferty w bazie danych.', 'albion-market-tracker'));
    }

    albion_market_tracker_redirect('saved');
}
add_action('admin_post_albion_save_order', 'albion_market_tracker_save_order');
add_action('admin_post_nopriv_albion_save_order', 'albion_market_tracker_save_order');

function albion_market_tracker_update_order()
{
    if (!is_user_logged_in()) {
        wp_safe_redirect(wp_login_url(home_url('/')));
        exit;
    }

    $order_id = isset($_POST['order_id']) && is_scalar($_POST['order_id'])
        ? absint(wp_unslash($_POST['order_id']))
        : 0;
    check_admin_referer('albion_update_order_' . $order_id);

    $status = isset($_POST['status']) && is_scalar($_POST['status'])
        ? sanitize_key(wp_unslash($_POST['status']))
        : '';
    if ($order_id === 0 || !in_array($status, array('sold', 'cancelled'), true)) {
        albion_market_tracker_redirect('invalid_order');
    }

    global $wpdb;
    $updated = $wpdb->update(
        albion_market_tracker_table_name(),
        array(
            'status' => $status,
            'updated_at' => current_time('mysql', true),
        ),
        array(
            'id' => $order_id,
            'user_id' => get_current_user_id(),
            'status' => 'open',
        ),
        array('%s', '%s'),
        array('%d', '%d', '%s')
    );

    if ($updated === false) {
        wp_die(esc_html__('Nie udało się zaktualizować oferty w bazie danych.', 'albion-market-tracker'));
    }
    if ($updated === 0) {
        albion_market_tracker_redirect('order_not_open');
    }

    albion_market_tracker_redirect($status);
}
add_action('admin_post_albion_update_order', 'albion_market_tracker_update_order');
add_action('admin_post_nopriv_albion_update_order', 'albion_market_tracker_update_order');

function albion_market_tracker_shortcode()
{
    if (!is_user_logged_in()) {
        return '<p>' . esc_html__('Zaloguj się, aby zarządzać swoimi ofertami.', 'albion-market-tracker') . '</p>';
    }

    global $wpdb;
    $orders = $wpdb->get_results(
        $wpdb->prepare(
            'SELECT id, item_name, city, price, quantity, status, created_at
            FROM ' . albion_market_tracker_table_name() . '
            WHERE user_id = %d
            ORDER BY id DESC',
            get_current_user_id()
        ),
        ARRAY_A
    );

    if ($orders === null) {
        wp_die(esc_html__('Nie udało się odczytać ofert z bazy danych.', 'albion-market-tracker'));
    }

    $notices = array(
        'saved' => __('Oferta została zapisana.', 'albion-market-tracker'),
        'sold' => __('Oferta została oznaczona jako sprzedana.', 'albion-market-tracker'),
        'cancelled' => __('Oferta została anulowana.', 'albion-market-tracker'),
        'invalid_order' => __('Sprawdź poprawność danych oferty.', 'albion-market-tracker'),
        'order_not_open' => __('Nie znaleziono aktywnej oferty do aktualizacji.', 'albion-market-tracker'),
    );
    $notice_key = isset($_GET['albion_notice']) && is_scalar($_GET['albion_notice'])
        ? sanitize_key(wp_unslash($_GET['albion_notice']))
        : '';

    ob_start();
    ?>
    <div class="albion-market-tracker">
        <?php if (isset($notices[$notice_key])) : ?>
            <p class="albion-notice" role="status"><?php echo esc_html($notices[$notice_key]); ?></p>
        <?php endif; ?>

        <h2><?php echo esc_html__('Dodaj ofertę sprzedaży', 'albion-market-tracker'); ?></h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="albion_save_order">
            <?php echo wp_nonce_field('albion_save_order', '_wpnonce', true, false); ?>
            <p>
                <label>
                    <?php echo esc_html__('Przedmiot', 'albion-market-tracker'); ?>
                    <input type="text" name="item_name" maxlength="120" required>
                </label>
            </p>
            <p>
                <label>
                    <?php echo esc_html__('Miasto', 'albion-market-tracker'); ?>
                    <input type="text" name="city" maxlength="80" required>
                </label>
            </p>
            <p>
                <label>
                    <?php echo esc_html__('Cena za sztukę', 'albion-market-tracker'); ?>
                    <input type="number" name="price" min="0.01" step="0.01" required>
                </label>
            </p>
            <p>
                <label>
                    <?php echo esc_html__('Liczba sztuk', 'albion-market-tracker'); ?>
                    <input type="number" name="quantity" min="1" step="1" required>
                </label>
            </p>
            <button type="submit"><?php echo esc_html__('Zapisz ofertę', 'albion-market-tracker'); ?></button>
        </form>

        <h2><?php echo esc_html__('Twoje oferty', 'albion-market-tracker'); ?></h2>
        <?php if (empty($orders)) : ?>
            <p><?php echo esc_html__('Nie masz jeszcze zapisanych ofert.', 'albion-market-tracker'); ?></p>
        <?php else : ?>
            <table>
                <thead>
                    <tr>
                        <th><?php echo esc_html__('Przedmiot', 'albion-market-tracker'); ?></th>
                        <th><?php echo esc_html__('Miasto', 'albion-market-tracker'); ?></th>
                        <th><?php echo esc_html__('Cena', 'albion-market-tracker'); ?></th>
                        <th><?php echo esc_html__('Ilość', 'albion-market-tracker'); ?></th>
                        <th><?php echo esc_html__('Status', 'albion-market-tracker'); ?></th>
                        <th><?php echo esc_html__('Akcje', 'albion-market-tracker'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order) : ?>
                        <tr>
                            <td><?php echo esc_html($order['item_name']); ?></td>
                            <td><?php echo esc_html($order['city']); ?></td>
                            <td><?php echo esc_html(number_format_i18n((float) $order['price'], 2)); ?></td>
                            <td><?php echo esc_html(number_format_i18n((int) $order['quantity'])); ?></td>
                            <td><?php echo esc_html($order['status']); ?></td>
                            <td>
                                <?php if ($order['status'] === 'open') : ?>
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                        <input type="hidden" name="action" value="albion_update_order">
                                        <input type="hidden" name="order_id" value="<?php echo esc_attr($order['id']); ?>">
                                        <input type="hidden" name="status" value="sold">
                                        <?php echo wp_nonce_field('albion_update_order_' . $order['id'], '_wpnonce', true, false); ?>
                                        <button type="submit"><?php echo esc_html__('Sprzedana', 'albion-market-tracker'); ?></button>
                                    </form>
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                        <input type="hidden" name="action" value="albion_update_order">
                                        <input type="hidden" name="order_id" value="<?php echo esc_attr($order['id']); ?>">
                                        <input type="hidden" name="status" value="cancelled">
                                        <?php echo wp_nonce_field('albion_update_order_' . $order['id'], '_wpnonce', true, false); ?>
                                        <button type="submit"><?php echo esc_html__('Anuluj', 'albion-market-tracker'); ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php

    return ob_get_clean();
}
add_shortcode('albion_market_tracker', 'albion_market_tracker_shortcode');
