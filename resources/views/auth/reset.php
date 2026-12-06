<?php
/**
 * Redefinir Senha (/redefinir-senha/{token}) — Green Air v4.1
 *
 * @var string      $csrfToken
 * @var string      $token
 * @var string      $email
 * @var array       $errors
 * @var string|null $error
 */
$errors = $errors ?? [];
?>
<section class="mx-auto max-w-lg px-4 py-14 sm:px-6 lg:px-8">
    <div class="plate-card rounded-3xl p-7 sm:p-10">
        <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
            Segurança da Conta
        </p>
        <h1 class="mt-1.5 font-display text-2xl font-semibold text-ink-950 sm:text-3xl">
            Definir nova senha
        </h1>
        <p class="mt-2 text-sm text-ink-500">
            Escolha uma nova senha para <strong class="text-ink-800"><?= e($email) ?></strong>.
        </p>

        <?php if (!empty($error)): ?>
            <div class="mt-5 flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <?= icon('warning', 'w-4 h-4 text-status-risk') ?>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= url('redefinir-senha/' . $token) ?>" class="mt-6 space-y-4">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

            <div>
                <label for="password" class="mb-1.5 block text-xs font-semibold text-ink-700">Nova senha</label>
                <input type="password" id="password" name="password" required autofocus autocomplete="new-password"
                       placeholder="Mínimo 6 caracteres"
                       class="w-full rounded-xl border <?= isset($errors['password']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                <?php if (isset($errors['password'])): ?>
                    <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['password']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label for="password_confirm" class="mb-1.5 block text-xs font-semibold text-ink-700">Confirmar nova senha</label>
                <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password"
                       placeholder="Repita a nova senha"
                       class="w-full rounded-xl border <?= isset($errors['password_confirm']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                <?php if (isset($errors['password_confirm'])): ?>
                    <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['password_confirm']) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit"
                    class="mt-2 w-full rounded-xl bg-canopy-900 px-5 py-3.5 text-sm font-semibold text-canvas shadow-sm transition-colors hover:bg-canopy-800">
                Salvar nova senha
            </button>
        </form>
    </div>
</section>
