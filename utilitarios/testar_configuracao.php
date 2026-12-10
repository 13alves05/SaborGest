<?php
declare(strict_types=1);

// Este utilitário só deve ser executado a partir da linha de comandos.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/comum/base_dados.php';

$passou = 0;
$falhadas = 0;

$afirmar = static function (string $nome, callable $teste) use (&$passou, &$falhadas): void {
    try {
        $teste();
        $passou++;
        echo "[OK] {$nome}" . PHP_EOL;
    } catch (Throwable $excecao) {
        $falhadas++;
        echo "[FALHOU] {$nome}: {$excecao->getMessage()}" . PHP_EOL;
    }
};

$baseConfiguracao = static function (string $ambiente = 'desenvolvimento'): array {
    return [
        'app' => [
            'ambiente' => $ambiente,
            'base_url' => $ambiente === 'producao'
                ? 'https://example.org/tesp-ds-g32'
                : 'http://localhost/saborgest',
            'jwt_segredo' => str_repeat('a', $ambiente === 'producao' ? 64 : 32),
            'quiosque_dispositivo_chave_hashes' => [hash('sha256', str_repeat('b', 64))],
        ],
        'base_dados' => [
            'utilizador' => $ambiente === 'producao' ? 'saborgest_painel' : 'root',
            'palavra_passe' => $ambiente === 'producao' ? 'senha-de-teste-nao-real' : '',
        ],
    ];
};

$afirmar('Aceita configuração local de desenvolvimento', static function () use ($baseConfiguracao): void {
    validar_app_configuracao($baseConfiguracao());
});

$afirmar('Aceita produção com HTTPS, segredo forte e utilizador SQL dedicado', static function () use ($baseConfiguracao): void {
    validar_app_configuracao($baseConfiguracao('producao'));
});

$afirmar('Rejeita URL HTTP em produção', static function () use ($baseConfiguracao): void {
    $configuracao = $baseConfiguracao('producao');
    $configuracao['app']['base_url'] = 'http://example.org/saborgest';

    try {
        validar_app_configuracao($configuracao);
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException('A configuração HTTP deveria ter sido rejeitada.');
});

$afirmar('Rejeita localhost em produção', static function () use ($baseConfiguracao): void {
    $configuracao = $baseConfiguracao('producao');
    $configuracao['app']['base_url'] = 'https://localhost/saborgest';

    try {
        validar_app_configuracao($configuracao);
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException('A configuração localhost deveria ter sido rejeitada.');
});

$afirmar('Rejeita segredo JWT curto em produção', static function () use ($baseConfiguracao): void {
    $configuracao = $baseConfiguracao('producao');
    $configuracao['app']['jwt_segredo'] = str_repeat('a', 63);

    try {
        validar_app_configuracao($configuracao);
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException('O segredo JWT curto deveria ter sido rejeitado.');
});

$afirmar('Rejeita segredo JWT de exemplo', static function () use ($baseConfiguracao): void {
    $configuracao = $baseConfiguracao('producao');
    $configuracao['app']['jwt_segredo'] = 'SUBSTITUIR_' . str_repeat('a', 64);

    try {
        validar_app_configuracao($configuracao);
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException('O segredo de exemplo deveria ter sido rejeitado.');
});

$afirmar('Rejeita hash de chave de quiosque malformado', static function () use ($baseConfiguracao): void {
    $configuracao = $baseConfiguracao('producao');
    $configuracao['app']['quiosque_dispositivo_chave_hashes'] = ['hash-invalido'];

    try {
        validar_app_configuracao($configuracao);
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException('O hash malformado deveria ter sido rejeitado.');
});

$afirmar('Aceita gestão centralizada sem hashes legados em produção', static function () use ($baseConfiguracao): void {
    $configuracao = $baseConfiguracao('producao');
    $configuracao['app']['quiosque_dispositivo_chave_hashes'] = [];
    validar_app_configuracao($configuracao);
});

$afirmar('Rejeita utilizador SQL root em produção', static function () use ($baseConfiguracao): void {
    $configuracao = $baseConfiguracao('producao');
    $configuracao['base_dados']['utilizador'] = 'root';

    try {
        validar_app_configuracao($configuracao);
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException('O utilizador root deveria ter sido rejeitado.');
});

$afirmar('Rejeita palavra-passe SQL vazia em produção', static function () use ($baseConfiguracao): void {
    $configuracao = $baseConfiguracao('producao');
    $configuracao['base_dados']['palavra_passe'] = '';

    try {
        validar_app_configuracao($configuracao);
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException('A palavra-passe vazia deveria ter sido rejeitada.');
});

$afirmar('Aceita HTTPS encaminhado por proxy confiável com espaços na configuração', static function (): void {
    $servidor = ['REMOTE_ADDR' => '192.0.2.10', 'HTTP_X_FORWARDED_PROTO' => 'https'];
    if (!pedido_https_atraves_proxy($servidor, [' 192.0.2.10 '])) {
        throw new RuntimeException('O proxy confiável com espaços deveria ser reconhecido.');
    }
});

$afirmar('Aceita equivalência IPv6 na identificação do proxy confiável', static function (): void {
    $servidor = ['REMOTE_ADDR' => '2001:0db8:0:0:0:0:0:1', 'HTTP_X_FORWARDED_PROTO' => 'https'];
    if (!pedido_https_atraves_proxy($servidor, ['2001:db8::1'])) {
        throw new RuntimeException('As formas equivalentes do endereço IPv6 deveriam corresponder.');
    }
});

$afirmar('Ignora X-Forwarded-Proto enviado por origem não confiável', static function (): void {
    $servidor = ['REMOTE_ADDR' => '198.51.100.20', 'HTTP_X_FORWARDED_PROTO' => 'https'];
    if (pedido_https_atraves_proxy($servidor, ['192.0.2.10'])) {
        throw new RuntimeException('Uma origem não confiável não pode declarar HTTPS através do proxy.');
    }
});

$afirmar('Rejeita cadeia de protocolos em X-Forwarded-Proto', static function (): void {
    $servidor = ['REMOTE_ADDR' => '192.0.2.10', 'HTTP_X_FORWARDED_PROTO' => 'https, http'];
    if (pedido_https_atraves_proxy($servidor, ['192.0.2.10'])) {
        throw new RuntimeException('Só o valor HTTPS isolado deve ser aceite.');
    }
});

$afirmar('Rejeita ambiente desconhecido', static function () use ($baseConfiguracao): void {
    $configuracao = $baseConfiguracao('staging');

    try {
        validar_app_configuracao($configuracao);
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException('O ambiente desconhecido deveria ter sido rejeitado.');
});

$afirmar('Constrói redirecionamento HTTPS com origem configurada e subdiretório', static function (): void {
    $destino = construir_url_https_pedido('https://saborgest.example/tesp-ds-g32', '/tesp-ds-g32/painel/iniciar-sessao.php?origem=teste');
    if ($destino !== 'https://saborgest.example/tesp-ds-g32/painel/iniciar-sessao.php?origem=teste') {
        throw new RuntimeException('O caminho e a query devem ser preservados na origem HTTPS configurada.');
    }
});

$afirmar('Não confia no Host enviado pelo cliente ao construir o destino HTTPS', static function (): void {
    $destino = construir_url_https_pedido('https://saborgest.example/app', '/app/?x=1');
    if (str_contains($destino, 'attacker.example') || !str_starts_with($destino, 'https://saborgest.example/')) {
        throw new RuntimeException('O destino tem de usar exclusivamente a origem configurada.');
    }
});

$afirmar('Rejeita origem não HTTPS ao construir redirecionamento de produção', static function (): void {
    try {
        construir_url_https_pedido('http://saborgest.example/app', '/app/');
    } catch (RuntimeException) {
        return;
    }
    throw new RuntimeException('Uma origem HTTP não pode ser usada como destino seguro.');
});

$afirmar('Descarta URI ambígua que poderia iniciar por autoridade externa', static function (): void {
    $destino = construir_url_https_pedido('https://saborgest.example/app', '//attacker.example/path');
    if ($destino !== 'https://saborgest.example/') {
        throw new RuntimeException('Uma URI iniciada por duas barras deve ser substituída pela raiz segura.');
    }
});

echo PHP_EOL;
echo "Testes de configuração: {$passou} aprovados, {$falhadas} falhados." . PHP_EOL;

exit($falhadas === 0 ? 0 : 1);
