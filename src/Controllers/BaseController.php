<?php

namespace App\Controllers;

// klasa gwarantuje uruchomienie sesji php
class BaseController {

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}
