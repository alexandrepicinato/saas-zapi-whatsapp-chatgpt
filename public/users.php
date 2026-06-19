<?php

require __DIR__ . '/_boot.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Repositories\UserRepository;

$user = Auth::requireLogin();

if (empty($user['is_admin'])) {
    http_response_code(403);
    exit('Acesso negado.');
}

$repo = new UserRepository();
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();

    if (($_POST['_action'] ?? '') === 'create') {
        $repo->create($_POST);
        flash('Usuário criado.');
        redirect('/users.php');
    }

    if (($_POST['_action'] ?? '') === 'update') {
        $repo->updateUser((int) $_POST['id'], $_POST);
        flash('Usuário atualizado.');
        redirect('/users.php');
    }
}

$editing = null;
if ($action === 'edit' && $id) {
    $editing = $repo->find($id);
}

View::render('Usuários', function () use ($repo, $action, $editing) {
    if ($action === 'new' || $editing) {
        $u = $editing ?: [
            'id' => null,
            'email' => '',
            'business_name' => '',
            'answer_price' => 1.00,
            'currency' => 'BRL',
            'is_admin' => 0,
            'is_active' => 1,
        ];
        ?>
        <div class="topbar">
            <h1><?= $u['id'] ? 'Editar usuário' : 'Novo usuário' ?></h1>
            <a class="btn secondary" href="/users.php">Voltar</a>
        </div>
        <form method="post" class="card">
            <?= \App\Core\Csrf::input() ?>
            <input type="hidden" name="_action" value="<?= $u['id'] ? 'update' : 'create' ?>">
            <?php if ($u['id']): ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><?php endif; ?>

            <div class="grid">
                <div>
                    <label>E-mail</label>
                    <input type="email" name="email" value="<?= e($u['email']) ?>" required>
                </div>
                <div>
                    <label>Empresa/Cliente</label>
                    <input name="business_name" value="<?= e($u['business_name']) ?>" required>
                </div>
            </div>

            <label><?= $u['id'] ? 'Nova senha, se quiser alterar' : 'Senha' ?></label>
            <input type="password" name="password" <?= $u['id'] ? '' : 'required' ?>>

            <p class="row">
                <label><input type="checkbox" name="is_admin" value="1" <?= !empty($u['is_admin']) ? 'checked' : '' ?>> Administrador</label>
                <label><input type="checkbox" name="is_active" value="1" <?= !empty($u['is_active']) ? 'checked' : '' ?>> Ativo</label>
            </p>

            <h2>Cobrança</h2>
            <p class="muted">Somente administradores podem alterar esses valores.</p>
            <div class="grid">
                <div>
                    <label>Valor por resposta da IA ou mensagem de campanha</label>
                    <input name="answer_price" value="<?= e(number_format((float) ($u['answer_price'] ?? 1.00), 2, '.', '')) ?>" placeholder="1.00">
                </div>
                <div>
                    <label>Moeda</label>
                    <input name="currency" value="<?= e($u['currency'] ?? 'BRL') ?>" placeholder="BRL">
                </div>
            </div>

            <p><button class="btn" type="submit">Salvar</button></p>
        </form>
        <?php
        return;
    }

    $users = $repo->all();
    ?>
    <div class="topbar">
        <div>
            <h1>Usuários</h1>
            <p class="muted">Cada usuário/empresa terá produtos, leads, prompt comercial e credenciais próprias da Z-API.</p>
        </div>
        <a class="btn" href="/users.php?action=new">Novo usuário</a>
    </div>

    <div class="card">
        <table class="table">
            <thead><tr><th>ID</th><th>Empresa</th><th>E-mail</th><th>Tipo</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= (int) $u['id'] ?></td>
                    <td><?= e($u['business_name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge"><?= !empty($u['is_admin']) ? 'Admin' : 'Usuário' ?></span></td>
                    <td><?= !empty($u['is_active']) ? 'Ativo' : 'Inativo' ?></td>
                    <td><a class="btn small secondary" href="/users.php?action=edit&id=<?= (int) $u['id'] ?>">Editar</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}, $user);
