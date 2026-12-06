<?php
/**
 * Cadastro de Conta Editorial — Green Air v4.0
 *
 * @var string      $csrfToken
 * @var string|null $error
 * @var array       $errors
 * @var array       $old
 */
$errors = $errors ?? [];
?>
<section class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
    <div class="plate-card grid grid-cols-1 overflow-hidden rounded-3xl lg:grid-cols-12">
        <!-- Painel Editorial -->
        <div class="hidden flex-col justify-between bg-canopy-950 p-10 text-canvas lg:col-span-5 lg:flex">
            <div>
                <span class="font-mono text-[11px] uppercase tracking-[0.18em] text-canopy-300">
                    Ciência Cidadã
                </span>
                <h2 class="mt-4 font-display text-3xl font-semibold leading-tight text-white">
                    Torne-se um guardião da arborização urbana.
                </h2>
                <ul class="mt-6 space-y-3 text-sm text-canopy-200/85">
                    <li class="flex items-start gap-2.5">
                        <?= icon('check-circle', 'w-4.5 h-4.5 mt-0.5 text-canopy-300') ?>
                        <span>Georreferencie árvores com GPS e fotografia otimizada</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <?= icon('check-circle', 'w-4.5 h-4.5 mt-0.5 text-canopy-300') ?>
                        <span>Acumule pontos, evolua de nível e desbloqueie conquistas</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <?= icon('check-circle', 'w-4.5 h-4.5 mt-0.5 text-canopy-300') ?>
                        <span>Colabore com dados abertos para pesquisas e escolas</span>
                    </li>
                </ul>
            </div>
            <p class="border-t border-white/10 pt-5 text-xs text-canopy-300">
                Seu e-mail é mantido privado e nunca aparece em exportações públicas.
            </p>
        </div>

        <!-- Formulário -->
        <div class="p-7 sm:p-10 lg:col-span-7">
            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                Novo Guardião
            </p>
            <h1 class="mt-1.5 font-display text-2xl font-semibold text-ink-950 sm:text-3xl">
                Criar conta no Green Air
            </h1>
            <p class="mt-1.5 text-sm text-ink-500">
                Leva menos de um minuto para começar a mapear.
            </p>

            <?php if (!empty($error)): ?>
                <div class="mt-5 flex items-center gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <?= icon('warning', 'w-4.5 h-4.5 text-status-risk') ?>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= url('registro') ?>" class="mt-6 space-y-4">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-semibold text-ink-700">Nome completo</label>
                    <input type="text" id="name" name="name"
                           value="<?= e($old['name'] ?? '') ?>"
                           required autofocus autocomplete="name"
                           placeholder="Como você quer aparecer nos créditos"
                           class="w-full rounded-xl border <?= isset($errors['name']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                    <?php if (isset($errors['name'])): ?>
                        <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['name']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold text-ink-700">E-mail</label>
                    <input type="email" id="email" name="email"
                           value="<?= e($old['email'] ?? '') ?>"
                           required autocomplete="email"
                           placeholder="seu@email.com"
                           class="w-full rounded-xl border <?= isset($errors['email']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                    <?php if (isset($errors['email'])): ?>
                        <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-semibold text-ink-700">Senha</label>
                        <input type="password" id="password" name="password"
                               required autocomplete="new-password"
                               placeholder="Mínimo 6 caracteres"
                               class="w-full rounded-xl border <?= isset($errors['password']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                        <?php if (isset($errors['password'])): ?>
                            <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['password']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label for="password_confirm" class="mb-1.5 block text-xs font-semibold text-ink-700">Confirmar senha</label>
                        <input type="password" id="password_confirm" name="password_confirm"
                               required autocomplete="new-password"
                               placeholder="Repita a senha"
                               class="w-full rounded-xl border <?= isset($errors['password_confirm']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                        <?php if (isset($errors['password_confirm'])): ?>
                            <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['password_confirm']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <p class="text-[11px] leading-relaxed text-ink-500">
                    Ao criar sua conta, você concorda com nossos
                    <a href="<?= url('termos') ?>" class="font-semibold text-canopy-800 hover:underline">Termos de Uso</a> e
                    <a href="<?= url('privacidade') ?>" class="font-semibold text-canopy-800 hover:underline">Política de Privacidade</a>.
                </p>

                <button type="submit"
                        class="w-full rounded-xl bg-canopy-900 px-5 py-3.5 text-sm font-semibold text-canvas shadow-sm transition-colors hover:bg-canopy-800">
                    Criar conta e começar
                </button>
            </form>

            <p class="mt-6 border-t border-stone-line pt-5 text-center text-sm text-ink-500">
                Já possui uma conta?
                <a href="<?= url('login') ?>" class="font-semibold text-canopy-800 hover:underline">
                    Entrar agora
                </a>
            </p>
        </div>
    </div>
</section>
