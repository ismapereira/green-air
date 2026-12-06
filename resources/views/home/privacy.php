<?php
/**
 * Política de Privacidade — Green Air v4.0
 */
?>
<section class="mx-auto max-w-3xl px-4 py-14 sm:px-6 lg:px-8">
    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-canopy-700">
        Privacidade e Proteção de Dados
    </p>
    <h1 class="mt-2 font-display text-3xl font-semibold text-ink-950 sm:text-4xl">Política de Privacidade</h1>
    <p class="mt-2 font-mono text-xs text-ink-400">Conformidade LGPD · Atualização <?= date('m/Y') ?></p>

    <div class="plate-card mt-8 space-y-6 rounded-2xl p-6 text-sm leading-relaxed text-ink-700 sm:p-8">
        <div>
            <h2 class="font-display text-lg font-semibold text-ink-950">1. Dados Coletados</h2>
            <p class="mt-2">
                Coletamos apenas os dados necessários para o funcionamento da conta (nome, e-mail, senha criptografada com bcrypt e foto de perfil opcional) e os dados geográficos voluntariamente enviados nos registros de árvores.
            </p>
        </div>

        <div>
            <h2 class="font-display text-lg font-semibold text-ink-950">2. Exibição Pública e Proteção do E-mail</h2>
            <p class="mt-2">
                Seu endereço de e-mail nunca é exibido publicamente nem incluído nas exportações CSV, GeoJSON ou endpoints da API pública. Apenas o nome escolhido no perfil é creditado como autor das contribuições e exibido no ranking comunitário.
            </p>
        </div>

        <div>
            <h2 class="font-display text-lg font-semibold text-ink-950">3. Geolocalização no Navegador</h2>
            <p class="mt-2">
                O acesso ao GPS do navegador é utilizado exclusivamente mediante sua autorização para centralizar o mapa e preencher coordenadas no momento do cadastro de uma árvore. Não rastreamos sua localização em segundo plano.
            </p>
        </div>

        <div>
            <h2 class="font-display text-lg font-semibold text-ink-950">4. Segurança e Controle do Usuário</h2>
            <p class="mt-2">
                Utilizamos sessões com cookies HttpOnly, proteção contra CSRF, bloqueio contra força bruta no login e consultas SQL parametrizadas. Você pode editar seus dados ou remover árvores que cadastrou diretamente no seu painel.
            </p>
        </div>
    </div>
</section>
