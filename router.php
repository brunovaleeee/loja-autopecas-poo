<?php
/**
 * ============================================================
 *  ROTEADOR do servidor embutido do PHP
 * ============================================================
 * Como executar (na raiz do projeto):
 *
 *   php -S 127.0.0.1:8000 router.php
 *
 * O que este arquivo faz:
 *  - Requisições que começam com /api/*      -> repassadas à API REST
 *    (arquivo api/index.php, o front controller);
 *  - Qualquer outro caminho                  -> servido como arquivo
 *    estático da pasta public/ (index.html, CSS, JS).
 *
 * O "return true" encerra o processamento do PHP para aquele pedido;
 * o "return false" devolve o controle ao servidor embutido, que
 * procura o arquivo físico correspondente na pasta public/.
 * ============================================================
 */

// Extrai apenas o caminho da URL (ex.: /api/vendedor/1)
$caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Pedido de API? Encaminha ao front controller da API.
if (str_starts_with($caminho, '/api/')) {
    require __DIR__ . '/api/index.php';
    return true;
}

// Pedido de página? Servidor embutido entrega o arquivo estático.
return false;