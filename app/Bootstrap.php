<?php

namespace App;

use App\Core\Env;

final class Bootstrap
{
    public static function init(): void
    {
        require_once __DIR__ . '/autoload.php';

        Env::load(dirname(__DIR__) . '/.env');

        date_default_timezone_set(Env::get('APP_TIMEZONE', 'America/Sao_Paulo'));

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_name('wsb_session');
            session_start();
        }

        if (Env::bool('APP_DEBUG', false)) {
            ini_set('display_errors', '1');
            error_reporting(E_ALL);
        } else {
            ini_set('display_errors', '0');
            error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
        }
    }
}

