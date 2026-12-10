<?php
declare(strict_types=1);

/* Copiar para configuracao.php e preencher valores do ambiente. Não publicar configuracao.php. */
return [
    'app' => [
        'nome' => 'SaborGest',
        'ambiente' => 'desenvolvimento', // desenvolvimento | producao
        'fusohorario' => 'Europe/Lisbon',
        'base_url' => 'http://localhost/saborgest',
        'jwt_emissor' => 'SaborGest',
        'jwt_audiencia' => 'SaborGest-API',
        'jwt_segredo' => 'SUBSTITUIR_POR_SEGREDO_ALEATORIO_COM_64_CARACTERES_OU_MAIS', //C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
        'jwt_validade_segundos' => 900,
        // Obrigatório para o quiosque: usar o ID impresso por utilitarios/criar_gerencia.php. Não usar null em ambiente multiestabelecimento.
        'quiosque_estabelecimento_id' => null,
        // Compatibilidade temporária com tablets registados antes da gestão centralizada.
        // Novos dispositivos devem ser criados em painel/dispositivos.php.
        'quiosque_dispositivo_chave_hashes' => [],
        // IPs de proxies/balanceadores de confiança (vazio se o IIS recebe os pedidos diretamente).
        'confiaveis_proxies' => [],
        'maximo_sessao_tentativas' => 5,
        'bloqueio_minutos' => 10,
        'push_vapid_publica_chave' => '',
        'push_vapid_privada_chave' => '',
        'push_vapid_assunto' => 'mailto:admin@example.com',
    ],
    'base_dados' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'nome' => 'saborgest',
        'utilizador' => 'root',
        'palavra_passe' => '',
        'charset' => 'utf8mb4',
    ],
];
