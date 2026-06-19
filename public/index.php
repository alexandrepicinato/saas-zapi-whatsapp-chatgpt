<?php

require __DIR__ . '/_boot.php';

if (\App\Core\Auth::user()) {
    redirect('/dashboard.php');
}

redirect('/login.php');

