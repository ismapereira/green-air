<?php
/**
 * Gestão de Usuários (/admin/usuarios) — Green Air v4.0
 *
 * @var array  $users
 * @var int    $total
 * @var int    $page
 * @var int    $totalPages
 * @var string $search
 * @var string $roleFilter
 * @var string $csrfToken
 * @var array  $currentUser
 */
$search = $search ?? '';
$roleFilter = $roleFilter ?? 'all';
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-ink-950">Gestão de Usuários</h1>
            <p class="mt-1 text-sm text-ink-500"><?= number_format($total, 0, ',', '.') ?> conta(s) encontrada(s)</p>
        </div>

        <form method="GET" action="<?= url('admin/usuarios') ?>" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="<?= e($search) ?>"
                   placeholder="Nome ou e-mail..."
                   class="w-56 rounded-xl border border-stone-line bg-surface px-3.5 py-2 text-xs text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:outline-none">
            <select name="role" aria-label="Filtrar cargo"
                    class="rounded-xl border border-stone-line bg-surface px-3 py-2 text-xs text-ink-800 focus:border-canopy-600 focus:outline-none">
                <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>Todos os cargos</option>
                <option value="user" <?= $roleFilter === 'user' ? 'selected' : '' ?>>Usuário</option>
                <option value="moderator" <?= $roleFilter === 'moderator' ? 'selected' : '' ?>>Moderador</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrador</option>
            </select>
            <button type="submit" class="rounded-xl bg-canopy-900 px-4 py-2 text-xs font-semibold text-canvas hover:bg-canopy-800">
                Filtrar
            </button>
        </form>
    </div>

    <div class="plate-card overflow-hidden rounded-2xl">
        <?php if (empty($users)): ?>
            <p class="py-12 text-center text-sm text-ink-400">Nenhum usuário encontrado.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-line bg-canvas text-[11px] font-bold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th class="px-5 py-3.5">Usuário</th>
                            <th class="px-5 py-3.5">Nível / Pontos</th>
                            <th class="px-5 py-3.5 text-center">Árvores</th>
                            <th class="px-5 py-3.5">Cargo</th>
                            <th class="px-5 py-3.5 text-right">Permissão</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-line">
                        <?php foreach ($users as $u): ?>
                            <?php
                            $isSelf = (int) $u['id'] === (int) ($currentUser['id'] ?? 0);
                            $roleBadge = match ($u['role']) {
                                'admin'     => 'bg-terracotta-50 text-terracotta-700 border-terracotta-200',
                                'moderator' => 'bg-canopy-50 text-canopy-800 border-canopy-200',
                                default     => 'bg-linen text-ink-700 border-stone-line',
                            };
                            ?>
                            <tr class="hover:bg-canvas/60">
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-ink-950">
                                        <?= e($u['name']) ?>
                                        <?php if ($isSelf): ?>
                                            <span class="ml-1 rounded-full bg-canopy-900 px-2 py-0.5 text-[10px] text-canvas">Você</span>
                                        <?php endif; ?>
                                    </p>
                                    <p class="text-xs text-ink-500"><?= e($u['email']) ?></p>
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    <span class="font-semibold text-ink-800"><?= e($u['level_name']) ?></span>
                                    <span class="ml-1.5 font-mono text-ink-400"><?= (int) $u['points'] ?> pts</span>
                                </td>
                                <td class="px-5 py-3.5 text-center font-mono text-xs font-semibold text-canopy-800">
                                    <?= (int) $u['tree_count'] ?>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold <?= $roleBadge ?>">
                                        <?= e($u['role']) ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <?php if ($isSelf): ?>
                                        <span class="text-xs text-ink-400">Conta atual</span>
                                    <?php else: ?>
                                        <form method="POST" action="<?= url('admin/usuarios/' . $u['id'] . '/role') ?>" class="inline-flex items-center gap-1.5">
                                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                            <select name="role" aria-label="Alterar cargo"
                                                    class="rounded-lg border border-stone-line bg-canvas px-2.5 py-1.5 text-xs text-ink-800">
                                                <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>user</option>
                                                <option value="moderator" <?= $u['role'] === 'moderator' ? 'selected' : '' ?>>moderator</option>
                                                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                                            </select>
                                            <button type="submit" class="rounded-lg bg-canopy-900 px-3 py-1.5 text-xs font-semibold text-canvas hover:bg-canopy-800">
                                                Salvar
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="flex items-center justify-center gap-2">
            <?php if ($page > 1): ?>
                <a href="<?= url('admin/usuarios?' . http_build_query(array_filter(['search' => $search, 'role' => $roleFilter !== 'all' ? $roleFilter : '', 'page' => $page - 1]))) ?>"
                   class="rounded-xl border border-stone-line bg-surface px-4 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                    ← Anterior
                </a>
            <?php endif; ?>
            <span class="rounded-xl bg-linen px-4 py-2 font-mono text-xs font-semibold text-ink-700">
                Página <?= $page ?> de <?= $totalPages ?>
            </span>
            <?php if ($page < $totalPages): ?>
                <a href="<?= url('admin/usuarios?' . http_build_query(array_filter(['search' => $search, 'role' => $roleFilter !== 'all' ? $roleFilter : '', 'page' => $page + 1]))) ?>"
                   class="rounded-xl border border-stone-line bg-surface px-4 py-2 text-xs font-semibold text-ink-800 hover:bg-linen">
                    Próxima →
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
