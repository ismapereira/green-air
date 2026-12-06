<?php
/**
 * Central de Notificações (/notificacoes) — Green Air v4.0
 *
 * @var array $notifications
 * @var int   $unreadCount
 */

$notifProps = [
    'initialUnread' => (int) ($unreadCount ?? 0),
    'initialItems'  => array_map(static fn($n) => [
        'id'         => (int) $n['id'],
        'type'       => (string) $n['type'],
        'title'      => (string) $n['title'],
        'message'    => (string) $n['message'],
        'link'       => $n['link'] ?: null,
        'is_read'    => (int) $n['is_read'],
        'created_at' => date('d/m/Y H:i', strtotime((string) $n['created_at'])),
    ], $notifications ?? []),
];
?>

<section class="border-b border-stone-line bg-surface py-8">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <a href="<?= url('painel') ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-500 hover:text-canopy-800">
            <?= icon('arrow-left', 'w-3.5 h-3.5') ?> Voltar ao painel
        </a>
        <h1 class="mt-2 font-display text-3xl font-semibold text-ink-950">Notificações</h1>
        <p class="mt-1 text-sm text-ink-500">Acompanhe conquistas desbloqueadas e retornos da curadoria botânica.</p>
    </div>
</section>

<section class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
    <?= island('notifications', $notifProps) ?>
</section>
