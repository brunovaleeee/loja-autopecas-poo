<?php
declare(strict_types=1);

/**
 * ============================================================
 *  API REST — FRONT CONTROLLER (todas as rotas passam por aqui)
 * ============================================================
 * Rotas disponíveis:
 *
 *   GET  /api/vendedores          -> lista todos os vendedores (resumo)
 *   GET  /api/vendedor/{id}       -> detalha um vendedor (JSON completo)
 *   POST /api/vendedor            -> cadastra um novo vendedor
 *
 * O roteamento é feito pelo arquivo router.php (servidor embutido).
 * ============================================================
 */

// Carrega as camadas do sistema (entidades, repositório e view):
require_once __DIR__ . '/../src/UsuarioRepository.php';
require_once __DIR__ . '/../src/VendedorJsonView.php';

// Toda resposta da API é JSON:
header('Content-Type: application/json; charset=utf-8');

// CORS: permite que a página web (public/index.html) consuma a API
// mesmo rodando em outra porta/origem:
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Pré-requisição CORS (navegador): responde 204 sem corpo.
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Interpreta a URL chamada. Ex.: "/api/vendedor/3" -> ["api", "vendedor", "3"]
$caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$partes  = explode('/', trim($caminho, '/'));

$metodo  = $_SERVER['REQUEST_METHOD'];
$repo    = new UsuarioRepository();
$view    = new VendedorJsonView();

// Função auxiliar: envia JSON e encerra o script.
function responderJSON(mixed $dados, int $codigoHttp = 200): never {
    http_response_code($codigoHttp);
    echo json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    /* ---------------- GET /api/vendedores (listagem) ---------------- */
    if ($metodo === 'GET' && ($partes[1] ?? '') === 'vendedores') {
        $itens = $repo->buscarVendedores();
        $resumos = array_map(
            fn (array $item) => $view->renderizarResumo($item['vendedor'], $item['id']),
            $itens
        );

        responderJSON([
            'status'     => 'sucesso',
            'total'      => count($resumos),
            'vendedores' => $resumos,
        ]);
    }

    /* ------------- GET /api/vendedor/{id} (detalhe) ------------- */
    if ($metodo === 'GET' && ($partes[1] ?? '') === 'vendedor' && isset($partes[2])) {
        $vendedor = $repo->buscarVendedorPorId((int) $partes[2]);

        if (!$vendedor) {
            responderJSON(
                ['status' => 'erro', 'mensagem' => 'Vendedor não encontrado'],
                404
            );
        }

        // A VIEW já aplica as flags de formatação (pretty print + acentos):
        echo $view->renderizar($vendedor);
        exit;
    }

    /* ---------------- POST /api/vendedor (cadastro) ---------------- */
    if ($metodo === 'POST' && ($partes[1] ?? '') === 'vendedor') {
        // Lê o corpo da requisição (JSON enviado pelo app/navegador):
        $entrada = json_decode(file_get_contents('php://input'), true);

        // Validação dos campos obrigatórios.
        // Usamos isset()+string vazia (e não empty()), porque empty() considera
        // o número 0 como "vazio" e recusaria uma idade legítima igual a zero.
        $obrigatorios = ['nome', 'idade', 'cidade', 'telefone', 'email', 'senha'];
        foreach ($obrigatorios as $campo) {
            if (!isset($entrada[$campo]) || $entrada[$campo] === '') {
                responderJSON(
                    ['status' => 'erro', 'mensagem' => "Campo obrigatório ausente: $campo"],
                    422
                );
            }
        }

        // O e-mail precisa ter formato válido (422 = dado mal formado).
        if (!filter_var($entrada['email'], FILTER_VALIDATE_EMAIL)) {
            responderJSON(
                ['status' => 'erro', 'mensagem' => 'E-mail em formato inválido'],
                422
            );
        }

        // Regra de negócio: não podem existir dois vendedores com o mesmo
        // e-mail (409 = conflito com um recurso que já existe).
        if ($repo->emailJaCadastrado($entrada['email'])) {
            responderJSON(
                ['status' => 'erro', 'mensagem' => 'Já existe um vendedor cadastrado com este e-mail'],
                409
            );
        }

        // Monta a ENTIDADE com os dados recebidos:
        $vendedor = new Vendedor(
            $entrada['nome'],
            (int) $entrada['idade'],
            $entrada['cidade'],
            $entrada['telefone'],
            $entrada['email']
        );

        // A senha vira HASH antes de tocar no banco:
        $vendedor->definirSenha($entrada['senha']);

        // O REPOSITORY persiste e devolve o ID gerado:
        $idGerado = $repo->salvar($vendedor);

        responderJSON([
            'status'  => 'sucesso',
            'mensagem' => "Vendedor {$vendedor->getNome()} cadastrado com sucesso",
            'id'      => $idGerado,
        ], 201);
    }

    /* ------------- Rota desconhecida -> 404 ------------ */
    responderJSON(
        ['status' => 'erro', 'mensagem' => 'Rota não encontrada'],
        404
    );

} catch (Throwable $erro) {
    responderJSON(
        ['status' => 'erro', 'mensagem' => 'Erro interno: ' . $erro->getMessage()],
        500
    );
}