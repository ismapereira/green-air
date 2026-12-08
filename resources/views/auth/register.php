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

            <?php if (!empty($googleEnabled)): ?>
                <div class="mt-5">
                    <a href="<?= url('auth/google') ?>"
                       class="flex w-full items-center justify-center gap-3 rounded-xl border border-stone-line bg-surface px-4 py-3 text-sm font-semibold text-ink-900 shadow-xs transition-colors hover:border-canopy-300 hover:bg-canvas">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.53 5.53 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.09A12 12 0 0 0 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.29A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.62H1.29A12 12 0 0 0 0 12c0 1.94.46 3.77 1.29 5.38l3.99-3.09z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.29 6.62l3.99 3.09C6.23 6.86 8.88 4.75 12 4.75z"/>
                        </svg>
                        Cadastrar em 1 clique com Google
                    </a>
                    <div class="my-5 flex items-center gap-3 text-[11px] font-mono uppercase tracking-wider text-ink-400">
                        <span class="h-px flex-1 bg-stone-line"></span>
                        <span>ou crie com e-mail e senha</span>
                        <span class="h-px flex-1 bg-stone-line"></span>
                    </div>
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
