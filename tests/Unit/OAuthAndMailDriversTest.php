<?php
use GreenAir\Models\EmailVerification;
use GreenAir\Services\GoogleAuthService;
use GreenAir\Services\MailService;

/** @var TestRunner $runner */

$runner->test('MailService resolve prioridade auto (Brevo -> Resend -> SMTP -> preview) e gera payloads HTTP seguros', function (TestRunner $t) {
    $brevo = new MailService([
        'driver'        => 'auto',
        'brevo_api_key' => 'xkeysib-test-123',
        'resend_api_key'=> 're_test_456',
        'from_email'    => 'contato@greenair.org',
        'from_name'     => "Green Air\r\nInjected",
    ]);
    $t->assertEquals('brevo', $brevo->activeDriver());
    $t->assertTrue($brevo->isConfigured());

    $bPayload = $brevo->buildBrevoPayload("user@example.com\nBcc:evil@x.com", "Confirme\r\nAssunto", '<p>Oi</p>', 'Oi');
    $t->assertEquals('Green Air Injected', $bPayload['sender']['name']);
    $t->assertEquals('contato@greenair.org', $bPayload['sender']['email']);
    $t->assertEquals('Confirme Assunto', $bPayload['subject']);

    $resend = new MailService([
        'driver'         => 'auto',
        'brevo_api_key'  => '',
        'resend_api_key' => 're_test_456',
        'from_email'     => 'noreply@greenair.org',
        'from_name'      => 'Green Air',
    ]);
    $t->assertEquals('resend', $resend->activeDriver());
    $rPayload = $resend->buildResendPayload('cidadao@greenair.org', 'Teste', '<b>OK</b>', 'OK');
    $t->assertEquals('Green Air <noreply@greenair.org>', $rPayload['from']);
    $t->assertEquals(['cidadao@greenair.org'], $rPayload['to']);

    $preview = new MailService([
        'driver'         => 'auto',
        'brevo_api_key'  => '',
        'resend_api_key' => '',
        'username'       => '',
        'password'       => '',
        'from_email'     => '',
    ]);
    $t->assertEquals('preview', $preview->activeDriver());
    $t->assertFalse($preview->isConfigured());
});

$runner->test('GoogleAuthService gera URL OAuth com escopos gratuitos, valida state e normaliza perfil', function (TestRunner $t) {
    $google = new GoogleAuthService('client-123.apps.googleusercontent.com', 'secret-xyz', 'https://greenair.app/auth/google/callback');
    $t->assertTrue($google->isConfigured());

    $authUrl = $google->buildAuthorizationUrl('state_abc_123');
    $t->assertContains('https://accounts.google.com/o/oauth2/v2/auth?', $authUrl);
    $t->assertContains('client_id=client-123.apps.googleusercontent.com', $authUrl);
    $t->assertContains('scope=openid+email+profile', $authUrl);
    $t->assertContains('state=state_abc_123', $authUrl);

    // Validação anti-CSRF do state
    $t->assertTrue(GoogleAuthService::validateState('token_igual', 'token_igual'));
    $t->assertFalse(GoogleAuthService::validateState('token_a', 'token_b'));
    $t->assertFalse(GoogleAuthService::validateState('', 'token_b'));
    $t->assertFalse(GoogleAuthService::validateState(null, null));

    // Normalização de perfil OpenID Connect (incl. allowlist anti-SSRF para avatar Google)
    $norm = GoogleAuthService::normalizeUserInfo([
        'sub'            => '1092837465',
        'email'          => 'Maria@Example.com',
        'email_verified' => true,
        'name'           => 'Maria Silva',
        'picture'        => 'https://lh3.googleusercontent.com/a/ACg8ocSampleAvatar=s96-c',
    ]);
    $t->assertEquals('1092837465', $norm['google_id'] ?? null);
    $t->assertEquals('maria@example.com', $norm['email'] ?? null);
    $t->assertTrue($norm['email_verified'] ?? false);
    $t->assertEquals('Maria Silva', $norm['name'] ?? null);
    $t->assertEquals('https://lh3.googleusercontent.com/a/ACg8ocSampleAvatar=s96-c', $norm['picture'] ?? null);

    // Rejeita URL de avatar fora do domínio confiável googleusercontent.com (proteção SSRF)
    $ssrfAttempt = GoogleAuthService::normalizeUserInfo([
        'sub'            => '1092837465',
        'email'          => 'maria@example.com',
        'email_verified' => true,
        'name'           => 'Maria',
        'picture'        => 'http://169.254.169.254/latest/meta-data/',
    ]);
    $t->assertTrue(is_array($ssrfAttempt) && array_key_exists('picture', $ssrfAttempt));
    $t->assertEquals(null, $ssrfAttempt['picture']);

    // Rejeita payload sem e-mail válido
    $invalid = GoogleAuthService::normalizeUserInfo(['sub' => '123', 'email' => 'invalido']);
    $t->assertEquals(null, $invalid);
});

$runner->test('EmailVerification gera hash SHA-256 determinístico de 64 caracteres', function (TestRunner $t) {
    $h1 = EmailVerification::hashToken('meu-token-secreto');
    $h2 = EmailVerification::hashToken('meu-token-secreto');
    $t->assertEquals(64, strlen($h1));
    $t->assertEquals($h1, $h2);
    $t->assertFalse($h1 === 'meu-token-secreto');
});
