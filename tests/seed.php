<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SEED — povoa o banco de dados com vendedores de exemplo
 * ============================================================
 * Executar (na raiz do projeto):
 *   php tests/seed.php
 *
 * Insere o vendedor "Marcos Paulo" (o mesmo da Parte I do
 * trabalho, agora com senha protegida por hash) e dois extras,
 * para a listagem da API ter mais de um registro.
 * ============================================================
 */

require_once __DIR__ . '/../src/UsuarioRepository.php';

$repo = new UsuarioRepository();

// Lista de vendedores de exemplo (nome, idade, cidade, telefone, email, senha):
$exemplos = [
    ['Marcos Paulo', 32, 'São Paulo', '011 00345 6000', 'marcospp@bloggs.com', 'Mp?123'],
    ['Ana Beatriz',  28, 'Curitiba',  '041 99800 1122', 'anabeatriz@autopecas.com', 'Ana#2026'],
    ['Carlos Souza', 41, 'Belo Horizonte', '031 98765 4321', 'carlos.souza@autopecas.com', 'Carlos#2026'],
];

foreach ($exemplos as [$nome, $idade, $cidade, $telefone, $email, $senha]) {
    // Idempotência: se o e-mail já existe (execução anterior do seed),
    // pulamos — evita duplicar registros ao rodar o seed duas vezes.
    if ($repo->emailJaCadastrado($email)) {
        echo "Já cadastrado (skip): '{$nome}' ({$email})\n";
        continue;
    }

    // 1. Monta a ENTIDADE (herança: Vendedor usa Usuario como base);
    $vendedor = new Vendedor($nome, $idade, $cidade, $telefone, $email);

    // 2. A senha digitada vira HASH (password_hash) — nunca texto puro;
    $vendedor->definirSenha($senha);

    // 3. O REPOSITORY persiste e devolve o ID gerado pelo banco;
    $id = $repo->salvar($vendedor);

    echo "Vendedor '{$nome}' salvo com ID {$id} (senha hash: "
        . substr($vendedor->getSenhaHash(), 0, 20) . "...)\n";
}

echo "Banco de dados populado com sucesso.\n";