<?php

namespace App\Core;

final class View
{
    public static function render(string $title, callable $content, ?array $user = null): void
    {
        $appName = Env::get('APP_NAME', 'WhatsApp Sales Bot');
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        ?>
        <!doctype html>
        <html lang="pt-BR">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?= e($title) ?> - <?= e($appName) ?></title>
            <link rel="stylesheet" href="/assets/style.css">
        </head>
        <body>
        <div class="app">
            <?php if ($user): ?>
                <aside class="sidebar">
                    <div class="brand"><?= e($appName) ?></div>
                    <nav>
                        <a href="/dashboard.php">Dashboard</a>
                        <a href="/products.php">Produtos</a>
                        <a href="/campaigns.php">Campanhas</a>
                        <a href="/leads.php">Leads</a>
                        <a href="/settings.php">Configurações</a>
                        <?php if (!empty($user['is_admin'])): ?>
                            <a href="/admin-costs.php">Custos</a>
                            <a href="/users.php">Usuários</a>
                        <?php endif; ?>
                        <a href="/logout.php">Sair</a>
                    </nav>
                </aside>
            <?php endif; ?>
            <main class="main">
                <?php if ($flash): ?>
                    <div class="alert <?= e($flash['type'] ?? 'info') ?>"><?= e($flash['message'] ?? '') ?></div>
                <?php endif; ?>
                <?php $content(); ?>
            </main>
        </div>
        </body>
        </html>
        <?php
    }
}
