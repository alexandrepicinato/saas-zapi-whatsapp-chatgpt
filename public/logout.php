<?php

require __DIR__ . '/_boot.php';

\App\Core\Auth::logout();
redirect('/login.php');

