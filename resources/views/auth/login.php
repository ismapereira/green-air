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
