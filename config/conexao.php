<?php

//  CONFIGURAÇÕES DO BANCO DE DADOS



define('DB_HOST',    'localhost');
define('DB_NAME',    'letraria');
define('DB_USER',    'root');       // usuário padrão do XAMPP
define('DB_PASS',    '');           // senha padrão do XAMPP é vazia
define('DB_CHARSET', 'utf8mb4');


//  CONEXÃO PDO

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // lança exceções em erros
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // retorna arrays associativos
            PDO::ATTR_EMULATE_PREPARES   => false,                   // prepared statements reais
        ]
    );

} catch (PDOException $e) {
    // Em produção, nunca exiba detalhes do erro para o usuário
    error_log('Erro de conexão: ' . $e->getMessage());
    die(json_encode(['erro' => 'Não foi possível conectar ao banco de dados.']));
}
