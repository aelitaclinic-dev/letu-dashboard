<?php
/**
 * One-shot: write wp-config.php + run WordPress core install for sinkostyling.ru.
 * Credentials are POSTed once by the agent installer; file self-deletes on success.
 *
 * Required POST fields: db_name, db_user, db_password, db_host,
 *   site_title, admin_user, admin_password, admin_email, language
 */
header('Content-Type: text/plain; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "POST only\n";
    exit(1);
}

$required = ['db_name', 'db_user', 'db_password', 'db_host', 'site_title', 'admin_user', 'admin_password', 'admin_email'];
foreach ($required as $key) {
    if (!isset($_POST[$key]) || $_POST[$key] === '') {
        http_response_code(400);
        echo "Missing $key\n";
        exit(1);
    }
}

// Uploaded to document root — this file's directory is the WP root.
$root = __DIR__;
if (file_exists($root . '/wp-config.php')) {
    echo "wp-config.php already exists\n";
} else {
    // Generate salts
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_ []{}<>~`+=,.;:/?|';
    $salts = [];
    foreach (['AUTH_KEY','SECURE_AUTH_KEY','LOGGED_IN_KEY','NONCE_KEY','AUTH_SALT','SECURE_AUTH_SALT','LOGGED_IN_SALT','NONCE_SALT'] as $const) {
        $s = '';
        for ($i = 0; $i < 64; $i++) {
            $s .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $salts[$const] = $s;
    }

    $db_name = addcslashes($_POST['db_name'], "'\\");
    $db_user = addcslashes($_POST['db_user'], "'\\");
    $db_password = addcslashes($_POST['db_password'], "'\\");
    $db_host = addcslashes($_POST['db_host'], "'\\");
    $table_prefix = isset($_POST['table_prefix']) && $_POST['table_prefix'] !== ''
        ? preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['table_prefix'])
        : 'wp_';

    $config = "<?php\n";
    $config .= "define( 'DB_NAME', '{$db_name}' );\n";
    $config .= "define( 'DB_USER', '{$db_user}' );\n";
    $config .= "define( 'DB_PASSWORD', '{$db_password}' );\n";
    $config .= "define( 'DB_HOST', '{$db_host}' );\n";
    $config .= "define( 'DB_CHARSET', 'utf8mb4' );\n";
    $config .= "define( 'DB_COLLATE', '' );\n\n";
    foreach ($salts as $k => $v) {
        $config .= "define( '{$k}', '" . addcslashes($v, "'\\") . "' );\n";
    }
    $config .= "\n\$table_prefix = '{$table_prefix}';\n";
    $config .= "define( 'WP_DEBUG', false );\n";
    $config .= "define( 'FS_METHOD', 'direct' );\n";
    $config .= "if ( ! defined( 'ABSPATH' ) ) {\n\tdefine( 'ABSPATH', __DIR__ . '/' );\n}\n";
    $config .= "require_once ABSPATH . 'wp-settings.php';\n";

    // Probe DB before writing config
    mysqli_report(MYSQLI_REPORT_OFF);
    $mysqli = @new mysqli($_POST['db_host'], $_POST['db_user'], $_POST['db_password'], $_POST['db_name']);
    if ($mysqli->connect_errno) {
        http_response_code(500);
        echo "DB connect failed: ({$mysqli->connect_errno}) {$mysqli->connect_error}\n";
        exit(1);
    }
    $mysqli->close();
    echo "DB connect OK\n";

    if (file_put_contents($root . '/wp-config.php', $config) === false) {
        http_response_code(500);
        echo "Cannot write wp-config.php\n";
        exit(1);
    }
    echo "Wrote wp-config.php\n";
}

// Run core install via WP API
require_once $root . '/wp-load.php';
require_once $root . '/wp-admin/includes/upgrade.php';
require_once $root . '/wp-includes/formatting.php';

if (is_blog_installed()) {
    echo "WordPress already installed\n";
} else {
    $language = isset($_POST['language']) && $_POST['language'] !== '' ? $_POST['language'] : 'ru_RU';
    if (function_exists('wp_download_language_pack')) {
        require_once ABSPATH . 'wp-admin/includes/translation-install.php';
        $downloaded = wp_download_language_pack($language);
        if ($downloaded) {
            update_option('WPLANG', $downloaded);
            echo "Language pack: {$downloaded}\n";
        }
    }

    $result = wp_install(
        wp_unslash($_POST['site_title']),
        wp_unslash($_POST['admin_user']),
        wp_unslash($_POST['admin_email']),
        true,
        '',
        wp_unslash($_POST['admin_password']),
        $language
    );
    if (is_wp_error($result)) {
        http_response_code(500);
        echo 'Install failed: ' . $result->get_error_message() . "\n";
        exit(1);
    }
    update_option('blogdescription', 'Австралийская профессиональная косметика для волос');
    update_option('timezone_string', 'Europe/Moscow');
    update_option('date_format', 'd.m.Y');
    update_option('time_format', 'H:i');
    update_option('permalink_structure', '/%postname%/');
    flush_rewrite_rules();
    echo "WordPress installed\n";
    echo "admin_user=" . $_POST['admin_user'] . "\n";
}

@unlink(__FILE__);
echo "DONE\n";
