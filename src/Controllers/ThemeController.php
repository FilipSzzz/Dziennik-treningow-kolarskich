<?php

namespace App\Controllers;

class ThemeController extends BaseController {

    public function __construct() {
        parent::__construct();
    }

    public function toggle() {

        $currentTheme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';
        $newTheme = $currentTheme === 'light' ? 'dark' : 'light';

        setcookie('theme', $newTheme, time() + (86400 * 365), "/"); // 365 dni

        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '/';
        header('Location: ' . $referer);
        exit();
    }
}
