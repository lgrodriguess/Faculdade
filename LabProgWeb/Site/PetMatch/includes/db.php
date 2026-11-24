<?php
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {

            error_log('PetMatch: falha na conexão – ' . $e->getMessage());
            http_response_code(500);
            exit('<!DOCTYPE html><meta charset="UTF-8"><title>Erro</title>'
               . '<p style="font-family:sans-serif;padding:2rem">Não foi possível conectar ao banco de dados. '
               . 'Verifique se o MySQL está ligado e se o script <code>banco/script.sql</code> foi importado.</p>');
        }
    }
    return $pdo;
}
