<?php
/**
 * Login Editorial — Green Air v4.0
 *
 * @var string      $csrfToken
 * @var string|null $error
 * @var array       $old
 */
?>
<section class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8 lg:py-18">
    <div class="plate-card grid grid-cols-1 overflow-hidden rounded-3xl lg:grid-cols-12">
        <!-- Painel Editorial Esquerdo -->
        <div class="hidden flex-col justify-between bg-canopy-950 p-10 text-canvas lg:col-span-5 lg:flex">
            <div>
                <span class="font-mono text-[11px] uppercase tracking-[0.18em] text-canopy-300">
                    Green Air · Atlas Urbano
                </span>
                <h2 class="mt-4 font-display text-3xl font-semibold leading-tight text-white">
                    Bem-vindo de volta ao inventário vivo.
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-canopy-200/80">
                    Continue catalogando árvores do seu bairro, sugerindo atualizações botânicas e acompanhando seu impacto no ranking comunitário.
                </p>
            </div>
            <div class="border-t border-white/10 pt-6 text-xs text-canopy-300">
                Todos os dados catalogados ficam disponíveis em aberto para pesquisa e preservação urbana.
            </div>
        </div>

        <!-- Formulário -->
        <div class="p-7 sm:p-10 lg:col-span-7">
            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
                Acesso à Conta
            </p>
            <h1 class="mt-1.5 font-display text-2xl font-semibold text-ink-950 sm:text-3xl">
                Entrar no Green Air
            </h1>
            <p class="mt-1.5 text-sm text-ink-500">
                Use seu e-mail e senha cadastrados para continuar.
            </p>

            <?php if (!empty($error)): ?>
                <div class="mt-6 flex items-center gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <?= icon('warning', 'w-4.5 h-4.5 text-status-risk') ?>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($googleEnabled)): ?>
                <div class="mt-6">
                    <a href="<?= url('auth/google') ?>"
                       class="flex w-full items-center justify-center gap-3 rounded-xl border border-stone-line bg-surface px-4 py-3 text-sm font-semibold text-ink-900 shadow-xs transition-colors hover:border-canopy-300 hover:bg-canvas">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.53 5.53 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.09A12 12 0 0 0 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.29A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.62H1.29A12 12 0 0 0 0 12c0 1.94.46 3.77 1.29 5.38l3.99-3.09z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.29 6.62l3.99 3.09C6.23 6.86 8.88 4.75 12 4.75z"/>
                        </svg>
                        Continuar com Google
                    </a>
                    <div class="my-5 flex items-center gap-3 text-[11px] font-mono uppercase tracking-wider text-ink-400">
                        <span class="h-px flex-1 bg-stone-line"></span>
                        <span>ou use seu e-mail</span>
                        <span class="h-px flex-1 bg-stone-line"></span>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= url('login') ?>" class="mt-6 space-y-5">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold text-ink-700">E-mail</label>
                    <input type="email" id="email" name="email"
                           value="<?= e($old['email'] ?? '') ?>"
                           required autofocus autocomplete="email"
                           placeholder="seu@email.com"
                           class="w-full rounded-xl border border-stone-line bg-canvas px-4 py-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="password" class="block text-xs font-semibold text-ink-700">Senha</label>
                        <a href="<?= url('esqueci-senha') ?>" class="text-xs font-semibold text-canopy-800 hover:underline">
                            Esqueci minha senha
                        </a>
                    </div>
                    <input type="password" id="password" name="password"
                           required autocomplete="current-password"
                           placeholder="Sua senha"
                           class="w-full rounded-xl border border-stone-line bg-canvas px-4 py-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-canopy-900 px-5 py-3.5 text-sm font-semibold text-canvas shadow-sm transition-colors hover:bg-canopy-800">
                    Entrar na plataforma
                </button>
            </form>

            <p class="mt-6 border-t border-stone-line pt-5 text-center text-sm text-ink-500">
                Ainda não faz parte?
                <a href="<?= url('registro') ?>" class="font-semibold text-canopy-800 hover:underline">
                    Criar conta gratuitamente
                </a>
            </p>
        </div>
    </div>
</section>
