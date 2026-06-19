<?php

require __DIR__ . '/_boot.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();

    if (Auth::attempt($_POST['email'] ?? '', $_POST['password'] ?? '')) {
        redirect('/dashboard.php');
    }

    flash('E-mail ou senha inválidos.', 'error');
}

View::render('Entrar', function () {
    ?>
    <div class="login card">
        <h1>Entrar</h1>
        <p class="muted">Acesse sua dashboard de ofertas e Z-API.</p>
        <form method="post">
            <?= \App\Core\Csrf::input() ?>
            <label>E-mail</label>
            <input type="email" name="email" required autofocus>
            <label>Senha</label>
            <input type="password" name="password" required>
            <p><button class="btn" type="submit">Entrar</button></p>
        </form>
    </div>
    <?php
});

