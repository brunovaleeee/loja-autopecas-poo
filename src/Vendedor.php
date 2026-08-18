<?php
declare(strict_types=1);

require_once __DIR__ . '/Usuario.php';

/**
 * ============================================================
 *  SUBCLASSE: Vendedor (aplicação prática da HERANÇA)
 * ============================================================
 * Regra de negócio: "um vendedor É UM usuário".
 * Como a relação "X é um Y" é verdadeira, usamos herança:
 *
 *   class Vendedor extends Usuario
 *
 * Isso garante:
 *  - REÚSO: herda nome, idade, cidade e toda a lógica de senha
 *    sem reescrever uma única linha;
 *  - ESPECIALIZAÇÃO: acrescenta $telefone e $email, exclusivos
 *    de quem vende;
 *  - DELEGAÇÃO: chama parent::__construct() para que o PAI monte
 *    a parte do pai, e a filha cuida apenas do que é seu (DRY).
 * ============================================================
 */
class Vendedor extends Usuario {

    /** Telefone do vendedor (exclusivo da subclasse). */
    protected string $telefone;

    /** E-mail do vendedor (exclusivo da subclasse). */
    protected string $email;

    /**
     * Construtor do vendedor.
     *
     * Diferente do código da Parte I (que atribuía $this->nome = $nome
     * manualmente), aqui delegamos a montagem da base para o pai:
     *
     *   parent::__construct($nome, $idade, $cidade);
     *
     * Se amanhã a regra de cadastro do usuário mudar (ex.: novo campo),
     * a mudança acontece em UM lugar: Usuario::__construct().
     */
    public function __construct(
        string $nome,
        int $idade,
        string $cidade,
        string $telefone,
        string $email
    ) {
        // O construtor pai EXISTE agora -> delegação é a forma correta.
        parent::__construct($nome, $idade, $cidade);

        // A filha cuida apenas do que é específico dela:
        $this->telefone = $telefone;
        $this->email    = $email;
    }

    /* ---------------- Getters específicos ---------------- */

    public function getTelefone(): string { return $this->telefone; }
    public function getEmail(): string    { return $this->email; }
}