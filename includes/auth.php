<?php
function configure_session_storage()
{
    $current_path = session_save_path();

    if ($current_path !== '' && is_dir($current_path) && is_writable($current_path)) {
        return;
    }

    $fallback_path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions';

    if (!is_dir($fallback_path)) {
        mkdir($fallback_path, 0775, true);
    }

    if (is_dir($fallback_path) && is_writable($fallback_path)) {
        session_save_path($fallback_path);
    }
}

function start_app_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        configure_session_storage();
        session_start();
    }
}

start_app_session();

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function is_admin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_login()
{
    if (!is_logged_in()) {
        header("Location: /camera-shop/pages/login.php");
        exit;
    }
}

function require_admin()
{
    require_login();

    if (!is_admin()) {
        header("Location: /camera-shop/index.php");
        exit;
    }
}
?>
