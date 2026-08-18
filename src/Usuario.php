<?php
declare(strict_types=1);

/**
 * ============================================================
 *  ENTIDADE BASE: Usuario
 * ============================================================
 * Representa QUALQUER usuário cadastrado na loja de autopeças.
 *
 * Refatoração aplicada (Parte II e III do trabalho):
 *  1. ENCAPSULAMENTO ESTRITO
 *       - $nome, $idade, $cidade -> protected (subclasses podem acessar);
 *       - $senhaHash             -> private   (ninguém fora da classe toca);
 *       - acesso controlado por métodos (getters).
 *  2. SEGURANÇA DE SENHA
 *       - Guardamos APENAS o hash gerado por password_hash();
 *       - a conferência no login usa password_verify().
 *  3. TIPAGEM FORTE (PHP 8+)
 *       - declare(strict_types=1) + tipos em propriedades e métodos.
 *
 * IMPORTANTE: esta classe "só guarda o estado".
 * Ela NÃO imprime na tela e NÃO conversa com o banco de dados
 * (Princípio da Responsabilidade Única — SRP).
 * ============================================================
 */
class Usuario {

    /** Nome completo do usuário (acessível às subclasses). */
    protected string $nome;

    /** Idade em anos (número inteiro). */
    protected int $idade;

    /** Cidade de residência. */
    protected string $cidade;

    /**
     * Hash da senha. NUNCA armazena a senha digitada em texto puro.
     * private: somente esta classe pode ler/alterar este dado.
     */
    private string $senhaHash = '';

    /**
     * Construtor — monta a parte COMUM de qualquer usuário.
     *
     * Atenção ao contraste com a Parte I: no código original a classe
     * Usuario não tinha construtor; aqui ela tem, e é por isso que a
     * subclasse Vendedor pode (e deve) usar parent::__construct().
     */
    public function __construct(string $nome, int $idade, string $cidade) {
        $this->nome   = $nome;
        $this->idade  = $idade;
        $this->cidade = $cidade;
    }

    /**
     * CADASTRO: recebe a senha digitada e guarda somente o HASH.
     * Após esta chamada, a senha original não existe mais no sistema.
     */
    public function definirSenha(string $senhaDigitada): void {
        $this->senhaHash = password_hash($senhaDigitada, PASSWORD_DEFAULT);
    }

    /**
     * LOGIN: única porta de entrada para conferir uma senha.
     * password_verify() compara a tentativa com o hash armazenado.
     */
    public function senhaConfere(string $tentativa): bool {
        return password_verify($tentativa, $this->senhaHash);
    }

    /**
     * LEITURA DO BANCO: recebe o hash já gravado no banco.
     * (Usado pelo Repository ao reconstruir um objeto persistido.)
     */
    public function carregarSenhaHash(string $hashDoBanco): void {
        $this->senhaHash = $hashDoBanco;
    }

    /* ---------------- Getters: acesso controlado ---------------- */

    public function getNome(): string       { return $this->nome; }
    public function getIdade(): int         { return $this->idade; }
    public function getCidade(): string     { return $this->cidade; }

    /**
     * O Repository precisa gravar o hash na coluna senha_hash, por isso
     * este getter é público. Ele expõe apenas o hash, nunca a senha
     * digitada — que deixa de existir no sistema logo após definirSenha().
     */
    public function getSenhaHash(): string  { return $this->senhaHash; }
}