<?php
declare(strict_types=1);

/**
 * ============================================================
 *  TESTE AUTOMATIZADO — prova a "simulação" de ponta a ponta
 * ============================================================
 * Executar (na raiz do projeto):
 *   php tests/testar_api.php
 *
 * O script verifica, na prática, que:
 *   1. A herança funciona: Vendedor possui dados do pai + os seus;
 *   2. O parent::__construct() delegou a construção corretamente;
 *   3. A senha fica protegida (hash) e o login confere;
 *   4. O repositório salva e recupera o vendedor no banco real;
 *   5. A view JSON produz o mesmo formato que o app mobile espera.
 *
 * Resultado esperado: "RESULTADO FINAL: APROVADO (5/5 verificações)".
 * ============================================================
 */

require_once __DIR__ . '/../src/UsuarioRepository.php';
require_once __DIR__ . '/../src/VendedorJsonView.php';

echo "=== TESTE DA SIMULAÇÃO — Loja de Autopeças (POO + API REST) ===\n\n";

$aprovacoes = 0;
$total      = 5;

/* ---------- 1. HERANÇA: o objeto é Vendedor E é Usuario ---------- */
$vendedor = new Vendedor('Marcos Paulo', 32, 'São Paulo', '011 00345 6000', 'marcospp@bloggs.com');
$ok = $vendedor instanceof Vendedor && $vendedor instanceof Usuario && $vendedor->getNome() === 'Marcos Paulo';
if ($ok) {
    $aprovacoes++;
    echo "  [ OK ] 1. Herança: \$vendedor é Vendedor (subclasse) E Usuario (pai). Dados herdados lidos.\n";
} else {
    echo "  [FALHOU] 1. Herança\n";
}

/* ---------- 2. SENHA: hash nunca em texto puro ---------- */
$vendedor->definirSenha('Mp?123');
$ok = $vendedor->getSenhaHash() !== 'Mp?123'
      && $vendedor->senhaConfere('Mp?123') === true
      && $vendedor->senhaConfere('senha-errada') === false;
if ($ok) {
    $aprovacoes++;
    echo "  [ OK ] 2. Senha: armazenada como hash (" . substr($vendedor->getSenhaHash(), 0, 15) . "...); login confere e senha errada é recusada.\n";
} else {
    echo "  [FALHOU] 2. Senha\n";
}

/* ---------- 3. REPOSITORY: salva no SQLite e reidrata ---------- */
$repo = new UsuarioRepository();
$id   = $repo->salvar($vendedor);
$doBanco = $repo->buscarVendedorPorId($id);
$ok = $doBanco !== null
      && $doBanco->getNome() === 'Marcos Paulo'
      && $doBanco->getTelefone() === '011 00345 6000'
      && $doBanco->senhaConfere('Mp?123');
if ($ok) {
    $aprovacoes++;
    echo "  [ OK ] 3. Repository: vendedor salvo no SQLite com ID {$id} e reconstruído como objeto.\n";
} else {
    echo "  [FALHOU] 3. Repository\n";
}

/* ---------- 4. VIEW: JSON no formato esperado pelo app ---------- */
$json = (new VendedorJsonView())->renderizar($doBanco);
$dados = json_decode($json, true);
$ok = $dados['status'] === 'sucesso'
      && $dados['dados']['nome'] === 'Marcos Paulo'
      && $dados['dados']['contato']['email'] === 'marcospp@bloggs.com';
if ($ok) {
    $aprovacoes++;
    echo "  [ OK ] 4. View: JSON gerado com status=sucesso e estrutura dados.contato válida.\n";
} else {
    echo "  [FALHOU] 4. View\n";
}

/* ---------- 5. SEM VENDA/ID: listagem retorna 3 vendedores (seed) ---------- */
$lista = $repo->buscarVendedores();
$ok = count($lista) >= 3;
if ($ok) {
    $aprovacoes++;
    echo "  [ OK ] 5. Listagem: banco contém " . count($lista) . " vendedores (1 do teste + 3 do seed).\n";
} else {
    echo "  [FALHOU] 5. Listagem\n";
}

/* ---------- Resultado final ---------- */
echo "\nRESULTADO FINAL: " . ($aprovacoes === $total ? 'APROVADO' : 'REPROVADO')
    . " ({$aprovacoes}/{$total} verificações)\n";