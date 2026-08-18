<?php
declare(strict_types=1);

require_once __DIR__ . '/Vendedor.php';

/**
 * ============================================================
 *  VIEW: VendedorJsonView — a "tela" da API REST
 * ============================================================
 * Princípio da Responsabilidade Única (SRP):
 *   - ENTIDADE (Usuario/Vendedor)  -> guarda o estado;
 *   - REPOSITORY (UsuarioRepository) -> persiste no banco;
 *   - VIEW (esta classe)            -> APRESENTA os dados.
 *
 * No caso de um aplicativo mobile, a "view" não pode imprimir
 * texto bruto com echo: ela responde no formato JSON,
 * o padrão da indústria para integrações entre sistemas.
 * ============================================================
 */
class VendedorJsonView {

    /**
     * Converte um objeto Vendedor em JSON completo (detalhe).
     *
     * Flags importantes:
     * - JSON_PRETTY_PRINT        -> JSON indentado, legível;
     * - JSON_UNESCAPED_UNICODE   -> mantém acentos ("São Paulo").
     */
    public function renderizar(Vendedor $v): string {
        return json_encode([
            'status' => 'sucesso',
            'dados'  => [
                'cargo'   => 'Vendedor',
                'nome'    => $v->getNome(),
                'idade'   => $v->getIdade(),
                'cidade'  => $v->getCidade(),
                'contato' => [
                    'telefone' => $v->getTelefone(),
                    'email'    => $v->getEmail(),
                ],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Versão RESUMIDA: usada na listagem GET /api/vendedores.
     * Cada item da lista é um array simples (leve, rápido para o app).
     * Inclui o 'id' do banco, necessário para a página web navegar
     * até o detalhe (ex.: /api/vendedor/3).
     */
    public function renderizarResumo(Vendedor $v, int $id): array {
        return [
            'id'       => $id,
            'nome'     => $v->getNome(),
            'cidade'   => $v->getCidade(),
            'telefone' => $v->getTelefone(),
        ];
    }
}