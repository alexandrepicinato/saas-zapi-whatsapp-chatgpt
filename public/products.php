<?php

require __DIR__ . '/_boot.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Repositories\ProductRepository;

$user = Auth::requireLogin();
$repo = new ProductRepository();
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();

    if (($_POST['_action'] ?? '') === 'delete') {
        $repo->delete((int) $_POST['id'], (int) $user['id']);
        flash('Produto removido.');
        redirect('/products.php');
    }

    $savedId = $repo->save(
        (int) $user['id'],
        $_POST,
        isset($_POST['id']) ? (int) $_POST['id'] : null,
        !empty($user['is_admin'])
    );
    flash('Produto salvo com sucesso.');
    redirect('/products.php?action=edit&id=' . $savedId);
}

$product = null;
if ($action === 'edit' && $id) {
    $product = $repo->findForUser($id, (int) $user['id']);
    if (!$product) {
        flash('Produto não encontrado.', 'error');
        redirect('/products.php');
    }
}

View::render('Produtos', function () use ($user, $repo, $action, $product) {
    $isAdmin = !empty($user['is_admin']);

    if ($action === 'new' || $action === 'edit') {
        $p = $product ?: [
            'id' => null,
            'name' => '',
            'category' => '',
            'price_label' => '',
            'short_description' => '',
            'details' => '',
            'cta' => '',
            'sort_order' => 0,
            'active' => 1,
        ];
        ?>
        <div class="topbar">
            <h1><?= $p['id'] ? 'Editar produto' : 'Novo produto' ?></h1>
            <a class="btn secondary" href="/products.php">Voltar</a>
        </div>
        <form method="post" class="card">
            <?= \App\Core\Csrf::input() ?>
            <?php if ($p['id']): ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><?php endif; ?>

            <div class="grid">
                <div>
                    <label>Nome da oferta/produto</label>
                    <input name="name" value="<?= e($p['name']) ?>" required placeholder="Ex: Plano NOC Profissional">
                </div>
                <div>
                    <label>Categoria</label>
                    <input name="category" value="<?= e($p['category']) ?>" placeholder="Ex: Monitoramento, Consultoria, Automação">
                </div>
            </div>

            <?php if ($isAdmin): ?>
                <label>Preço ou condição comercial</label>
                <input name="price_label" value="<?= e($p['price_label']) ?>" placeholder="Ex: A partir de R$ 497/mês ou Sob orçamento">
            <?php else: ?>
                <div class="notice">
                    <strong>Preço ou condição comercial</strong><br>
                    <?= e($p['price_label'] ?: 'Sob consulta') ?><br>
                    <span class="muted">Somente administradores podem alterar valores comerciais.</span>
                </div>
            <?php endif; ?>

            <label>Resumo curto</label>
            <textarea name="short_description" required><?= e($p['short_description']) ?></textarea>

            <label>Detalhes, benefícios, inclusões e limitações</label>
            <textarea name="details" required><?= e($p['details']) ?></textarea>

            <label>Chamada para ação</label>
            <input name="cta" value="<?= e($p['cta']) ?>" placeholder="Ex: Posso levantar seu cenário e montar uma proposta?">

            <div class="grid">
                <div>
                    <label>Ordem</label>
                    <input type="number" name="sort_order" value="<?= (int) $p['sort_order'] ?>">
                </div>
                <div>
                    <label>Status</label>
                    <select name="active">
                        <option value="1" <?= (int) $p['active'] === 1 ? 'selected' : '' ?>>Ativo</option>
                        <option value="0" <?= (int) $p['active'] === 0 ? 'selected' : '' ?>>Inativo</option>
                    </select>
                </div>
            </div>

            <p><button class="btn" type="submit">Salvar produto</button></p>
        </form>
        <?php
        return;
    }

    $products = $repo->allByUser((int) $user['id']);
    ?>
    <div class="topbar">
        <div>
            <h1>Produtos e ofertas</h1>
            <p class="muted">Esses itens serão usados pela IA para ofertar seus serviços.</p>
        </div>
        <a class="btn" href="/products.php?action=new">Novo produto</a>
    </div>

    <div class="card">
        <table class="table">
            <thead><tr><th>Produto</th><th>Preço</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <strong><?= e($p['name']) ?></strong><br>
                        <span class="muted"><?= e(str_limit($p['short_description'], 120)) ?></span>
                    </td>
                    <td><?= e($p['price_label']) ?></td>
                    <td><span class="badge"><?= (int) $p['active'] ? 'Ativo' : 'Inativo' ?></span></td>
                    <td class="actions">
                        <a class="btn small secondary" href="/products.php?action=edit&id=<?= (int) $p['id'] ?>">Editar</a>
                        <form method="post" onsubmit="return confirm('Remover produto?')">
                            <?= \App\Core\Csrf::input() ?>
                            <input type="hidden" name="_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button class="btn small danger" type="submit">Remover</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$products): ?>
                <tr><td colspan="4" class="muted">Nenhum produto cadastrado ainda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}, $user);
