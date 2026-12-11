<?php
/**
 * Edição de Perfil (/perfil) — Green Air v4.0
 *
 * @var array       $user
 * @var array       $nextLevel
 * @var string      $csrfToken
 * @var array       $errors
 * @var string|null $error
 */
$errors = $errors ?? [];
$initials = mb_strtoupper(mb_substr(trim((string) ($user['name'] ?? 'U')), 0, 2));
?>

<section class="border-b border-stone-line bg-surface py-8">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <a href="<?= url('painel') ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-canopy-800">
            <?= icon('arrow-left', 'w-3.5 h-3.5') ?> Voltar ao painel
        </a>
        <h1 class="mt-2 font-display text-3xl font-semibold text-ink-950">Meu Perfil</h1>
        <p class="mt-1 text-sm text-ink-500">Atualize sua identidade de contribuidor, foto de perfil e credenciais de acesso.</p>
    </div>
</section>

<section class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <!-- Cartão de Nível -->
        <aside class="lg:col-span-4">
            <div class="plate-card rounded-2xl p-6 text-center">
                <?php if (!empty($user['photo'])): ?>
                    <img src="<?= url('uploads/users/' . $user['photo']) ?>"
                         alt="<?= e($user['name']) ?>"
                         class="mx-auto h-24 w-24 rounded-2xl object-cover ring-1 ring-stone-line">
                <?php else: ?>
                    <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-2xl bg-canopy-900 font-display text-2xl font-semibold text-canvas">
                        <?= e($initials) ?>
                    </div>
                <?php endif; ?>

                <h2 class="mt-4 font-display text-lg font-semibold text-ink-950"><?= e($user['name']) ?></h2>
                <p class="mt-0.5 text-xs text-ink-500"><?= e($user['email']) ?></p>

                <div class="mt-5 rounded-xl border border-stone-line bg-canvas p-4 text-left">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-canopy-800"><?= e($user['level_name'] ?? 'Bronze') ?></span>
                        <span class="font-mono font-semibold text-ink-900"><?= (int) ($user['points'] ?? 0) ?> pts</span>
                    </div>
                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-linen">
                        <div class="h-full rounded-full bg-canopy-700" style="width: <?= (int) ($nextLevel['percent'] ?? 0) ?>%"></div>
                    </div>
                    <?php if (!empty($nextLevel['nextName'])): ?>
                        <p class="mt-2 text-[11px] text-ink-500">
                            Faltam <?= (int) $nextLevel['remaining'] ?> pts para <?= e($nextLevel['nextName']) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Selos de Segurança & Métodos de Acesso -->
                <div class="mt-4 space-y-2.5 rounded-xl border border-stone-line bg-canvas p-4 text-left">
                    <p class="font-mono text-[10px] font-bold uppercase tracking-wider text-ink-400">
                        Segurança da Conta
                    </p>

                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="text-ink-600">E-mail</span>
                        <?php if (!isset($emailVerified) || $emailVerified): ?>
                            <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">
                                <?= icon('check-circle', 'w-3 h-3') ?> Verificado
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                <?= icon('clock', 'w-3 h-3') ?> Pendente
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="text-ink-600">Google OAuth</span>
                        <?php if (!empty($hasGoogle)): ?>
                            <span class="inline-flex items-center gap-1 rounded-full border border-canopy-200 bg-canopy-50 px-2.5 py-0.5 text-[11px] font-semibold text-canopy-900">
                                <?= icon('shield', 'w-3 h-3') ?> Vinculado
                            </span>
                        <?php else: ?>
                            <span class="rounded-full border border-stone-line bg-surface px-2.5 py-0.5 text-[11px] font-medium text-ink-500">
                                Senha local
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (isset($emailVerified) && !$emailVerified): ?>
                        <form method="POST" action="<?= url('verificar-email/reenviar') ?>" class="pt-1">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <button type="submit"
                                    class="w-full rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-[11px] font-semibold text-amber-900 hover:bg-amber-100">
                                Reenviar e-mail de confirmação
                            </button>
                        </form>
                    <?php elseif (empty($hasGoogle) && !empty($googleEnabled)): ?>
                        <p class="pt-1 text-[11px] leading-relaxed text-ink-500">
                            Ao entrar com Google usando o mesmo e-mail, sua conta é vinculada automaticamente.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </aside>

        <!-- Formulário -->
        <div class="lg:col-span-8">
            <form method="POST" action="<?= url('perfil') ?>" enctype="multipart/form-data"
                  class="plate-card space-y-6 rounded-2xl p-6 sm:p-8">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

                <?php if (!empty($error)): ?>
                    <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <?= icon('warning', 'w-4 h-4 text-status-risk') ?>
                        <span><?= e($error) ?></span>
                    </div>
                <?php endif; ?>

                <div>
                    <label for="photo" class="mb-1.5 block text-xs font-semibold text-ink-700">Foto de perfil (opcional)</label>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp"
                           class="w-full rounded-xl border border-stone-line bg-canvas px-3 py-2 text-xs text-ink-700 file:mr-3 file:rounded-lg file:border-0 file:bg-canopy-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-canvas hover:file:bg-canopy-800">
                    <?php if (isset($errors['photo'])): ?>
                        <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['photo']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-semibold text-ink-700">Nome completo</label>
                    <input type="text" id="name" name="name" value="<?= e($user['name'] ?? '') ?>" required
                           class="w-full rounded-xl border <?= isset($errors['name']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                    <?php if (isset($errors['name'])): ?>
                        <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['name']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold text-ink-700">E-mail</label>
                    <input type="email" id="email" name="email" value="<?= e($user['email'] ?? '') ?>" required
                           class="w-full rounded-xl border <?= isset($errors['email']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                    <?php if (isset($errors['email'])): ?>
                        <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="border-t border-stone-line pt-5">
                    <h3 class="font-display text-base font-semibold text-ink-950">Alterar senha</h3>
                    <p class="mt-0.5 text-xs text-ink-500">Deixe em branco para manter sua senha atual.</p>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="mb-1.5 block text-xs font-semibold text-ink-700">Nova senha</label>
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   placeholder="Mínimo 6 caracteres"
                                   class="w-full rounded-xl border <?= isset($errors['password']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                            <?php if (isset($errors['password'])): ?>
                                <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['password']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label for="password_confirm" class="mb-1.5 block text-xs font-semibold text-ink-700">Confirmar nova senha</label>
                            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"
                                   placeholder="Repita a nova senha"
                                   class="w-full rounded-xl border <?= isset($errors['password_confirm']) ? 'border-status-risk' : 'border-stone-line' ?> bg-canvas px-4 py-3 text-sm text-ink-900 focus:border-canopy-600 focus:bg-surface focus:outline-none">
                            <?php if (isset($errors['password_confirm'])): ?>
                                <p class="mt-1 text-xs font-semibold text-status-risk"><?= e($errors['password_confirm']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit"
                            class="rounded-xl bg-canopy-900 px-6 py-3 text-sm font-semibold text-canvas hover:bg-canopy-800">
                        Salvar alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
