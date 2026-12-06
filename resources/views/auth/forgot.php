<?php
/**
 * Solicitar Recuperação de Senha (/esqueci-senha) — Green Air v4.1
 *
 * @var string      $csrfToken
 * @var string|null $error
 * @var array       $old
 */
?>
<section class="mx-auto max-w-lg px-4 py-14 sm:px-6 lg:px-8">
    <div class="plate-card rounded-3xl p-7 sm:p-10">
        <a href="<?= url('login') ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-canopy-800">
            <?= icon('arrow-left', 'w-3.5 h-3.5') ?> Voltar ao login
        </a>

        <p class="mt-4 font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
            Recuperação de Acesso
        </p>
        <h1 class="mt-1.5 font-display text-2xl font-semibold text-ink-950 sm:text-3xl">
            Esqueceu sua senha?
        </h1>
        <p class="mt-2 text-sm leading-relaxed text-ink-500">
            Informe o e-mail vinculado à sua conta. Enviaremos um link temporário válido por 60 minutos para criar uma nova senha.
        </p>

        <?php if (!empty($error)): ?>
            <div class="mt-5 flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <?= icon('warning', 'w-4 h-4 text-status-risk') ?>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= url('esqueci-senha') ?>" class="mt-6 space-y-5">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

            <div>
                <label for="email" class="mb-1.5 block text-xs font-semibold text-ink-700">E-mail cadastrado</label>
                <input type="email" id="email" name="email"
                       value="<?= e($old['email'] ?? '') ?>"
                       required autofocus autocomplete="email"
                       placeholder="seu@email.com"
                       class="w-full rounded-xl border border-stone-line bg-canvas px-4 py-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-canopy-900 px-5 py-3.5 text-sm font-semibold text-canvas shadow-sm transition-colors hover:bg-canopy-800">
                Enviar link de redefinição
            </button>
        </form>
    </div>
</section>
