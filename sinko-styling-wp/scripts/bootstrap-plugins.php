<?php
/**
 * One-shot: install Hello Elementor, Elementor, WooCommerce, UpdraftPlus,
 * upload/activate SINKO STYLING child theme. Self-deletes on success.
 * Requires WordPress already installed. Call while logged-out; uses direct FS.
 */
header('Content-Type: text/plain; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(0);

$root = __DIR__;
require_once $root . '/wp-load.php';
require_once $root . '/wp-admin/includes/file.php';
require_once $root . '/wp-admin/includes/misc.php';
require_once $root . '/wp-admin/includes/class-wp-upgrader.php';
require_once $root . '/wp-admin/includes/plugin.php';
require_once $root . '/wp-admin/includes/plugin-install.php';
require_once $root . '/wp-admin/includes/theme.php';
require_once $root . '/wp-admin/includes/theme-install.php';

if (!defined('FS_METHOD')) {
    define('FS_METHOD', 'direct');
}
WP_Filesystem();

function sinko_install_plugin(string $slug): void {
    if (file_exists(WP_PLUGIN_DIR . '/' . $slug . '/' . $slug . '.php')
        || glob(WP_PLUGIN_DIR . '/' . $slug . '/*.php')) {
        echo "Plugin present: {$slug}\n";
        return;
    }
    $api = plugins_api('plugin_information', ['slug' => $slug, 'fields' => ['sections' => false]]);
    if (is_wp_error($api)) {
        throw new RuntimeException("plugins_api {$slug}: " . $api->get_error_message());
    }
    $upgrader = new Plugin_Upgrader(new Automatic_Upgrader_Skin());
    $result = $upgrader->install($api->download_link);
    if (is_wp_error($result) || !$result) {
        $msg = is_wp_error($result) ? $result->get_error_message() : 'unknown';
        throw new RuntimeException("install {$slug}: {$msg}");
    }
    echo "Installed plugin: {$slug}\n";
}

function sinko_activate_plugin_slug(string $slug): void {
    $candidates = [
        "{$slug}/{$slug}.php",
        'woocommerce/woocommerce.php',
        'elementor/elementor.php',
        'updraftplus/updraftplus.php',
        'hello-elementor/hello-elementor.php',
    ];
    $plugins = get_plugins();
    $file = null;
    foreach ($candidates as $c) {
        if (isset($plugins[$c])) {
            $file = $c;
            break;
        }
    }
    if (!$file) {
        foreach ($plugins as $path => $data) {
            if (str_starts_with($path, $slug . '/')) {
                $file = $path;
                break;
            }
        }
    }
    if (!$file) {
        throw new RuntimeException("Cannot find plugin file for {$slug}");
    }
    $r = activate_plugin($file, '', false, false);
    if (is_wp_error($r)) {
        throw new RuntimeException("activate {$file}: " . $r->get_error_message());
    }
    echo "Activated: {$file}\n";
}

function sinko_install_theme(string $slug): void {
    if (wp_get_theme($slug)->exists()) {
        echo "Theme present: {$slug}\n";
        return;
    }
    $api = themes_api('theme_information', ['slug' => $slug, 'fields' => ['sections' => false]]);
    if (is_wp_error($api)) {
        throw new RuntimeException("themes_api {$slug}: " . $api->get_error_message());
    }
    $upgrader = new Theme_Upgrader(new Automatic_Upgrader_Skin());
    $result = $upgrader->install($api->download_link);
    if (is_wp_error($result) || !$result) {
        $msg = is_wp_error($result) ? $result->get_error_message() : 'unknown';
        throw new RuntimeException("install theme {$slug}: {$msg}");
    }
    echo "Installed theme: {$slug}\n";
}

try {
    sinko_install_theme('hello-elementor');
    foreach (['elementor', 'woocommerce', 'updraftplus'] as $slug) {
        sinko_install_plugin($slug);
        sinko_activate_plugin_slug($slug);
    }

    // Child theme: expect zip already extracted at wp-content/themes/sinko-styling
    $child = WP_CONTENT_DIR . '/themes/sinko-styling';
    if (!is_dir($child)) {
        echo "WARN: child theme sinko-styling missing — upload via FTP\n";
    } else {
        switch_theme('sinko-styling');
        echo "Activated child theme sinko-styling\n";
    }

    // WooCommerce basics
    if (class_exists('WooCommerce')) {
        update_option('woocommerce_store_address', '');
        update_option('woocommerce_default_country', 'RU');
        update_option('woocommerce_currency', 'RUB');
        update_option('woocommerce_weight_unit', 'kg');
        update_option('woocommerce_dimension_unit', 'cm');
        update_option('woocommerce_enable_guest_checkout', 'yes');
        echo "WooCommerce store defaults set (RU / RUB)\n";
    }

    update_option('blogname', 'SINKO STYLING');
    update_option('show_on_front', 'page');
    echo "DONE\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}

@unlink(__FILE__);
