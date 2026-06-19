<?php

require dirname(__DIR__) . '/public/_boot.php';

use App\Repositories\UserRepository;

if (PHP_SAPI !== 'cli') {
    exit('Execute via CLI.');
}

[$script, $email, $password, $businessName, $adminFlag] = array_pad($argv, 5, null);

if (!$email || !$password || !$businessName) {
    echo "Uso: php scripts/create-user.php email@dominio.com \"SenhaForte\" \"Nome da Empresa\" [no-admin]\n";
    exit(1);
}

$repo = new UserRepository();

if ($repo->findByEmail($email)) {
    echo "Usuário já existe: {$email}\n";
    exit(1);
}

$id = $repo->create($email, $password, $businessName, $adminFlag !== 'no-admin');
$user = $repo->find($id);

echo "Usuário criado com sucesso.\n";
echo "ID: {$id}\n";
echo "E-mail: {$email}\n";
echo "Webhook secret: {$user['webhook_secret']}\n";
