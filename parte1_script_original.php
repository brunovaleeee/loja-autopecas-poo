<?php

/**
 * ============================================================
 *  PARTE I DO TRABALHO — Script ORIGINAL do enunciado (comentado)
 * ============================================================
 * Este arquivo é a reprodução fiel do código da atividade,
 * com comentários didáticos explicando cada conceito:
 *
 *   - HERANÇA: class Vendedor extends Usuario
 *   - REÚSO:   o método salvarUsuario() é herdado, não reescrito
 *   - ACESSO:  propriedades public acessadas via $this na subclasse
 *
 * Executar:  php parte1_script_original.php
 * Saída:     a saída exata pedida no enunciado (7 linhas).
 * ============================================================
 */

/**
 * Classe PAI (superclasse): representa qualquer usuário da loja.
 * Todas as propriedades são public — é por isso que a subclasse
 * consegue atribuí-las diretamente (ver construtor de Vendedor).
 */
class Usuario {

    public $nome;   // Nome do usuário
    public $idade;  // Idade em anos
    public $senha;  // Senha (no código original fica exposta — problema corrigido na Parte II)
    public $cidade; // Cidade de residência

    /**
     * Método HERDADO: simula o salvamento no banco.
     * Repare que ele usa $this->nome — e quando executado a partir
     * de um objeto Vendedor, $this aponta para o OBJETO Vendedor,
     * lendo o nome dele. Esse é o segredo do reúso na herança.
     */
    public function salvarUsuario() {
        return "Usuário " . $this->nome . " (ID fictício: XXX) salvo no banco de dados.";
    }
}

/**
 * Classe FILHA (subclasse): class Vendedor extends Usuario.
 * Recebe automaticamente $nome, $idade, $senha, $cidade e
 * salvarUsuario() — sem redeclarar nada disso.
 * Só declara o que é EXCLUSIVO de vendedor: $telefone e $email.
 */
class Vendedor extends Usuario {

    public $telefone; // Exclusivo da subclasse
    public $email;    // Exclusivo da subclasse

    /**
     * Construtor: no código ORIGINAL a classe Usuario não tinha
     * construtor, então a subclasse preenche as propriedades
     * herdadas diretamente com $this (permitido, pois são public).
     *
     * Obs.: na refatoração (Parte II) a classe pai passa a ter
     * construtor e a filha usa parent::__construct(). Aqui, porém,
     * a atribuição direta era a única forma possível.
     */
    public function __construct($nome, $idade, $senha, $cidade, $telefone, $email) {
        // Propriedades herdadas de Usuario (preenchidas diretamente):
        $this->nome   = $nome;
        $this->idade  = $idade;
        $this->senha  = $senha;
        $this->cidade = $cidade;

        // Propriedades específicas de Vendedor:
        $this->telefone = $telefone;
        $this->email    = $email;
    }

    /**
     * Exibe os dados do vendedor no terminal.
     * Na última linha chama o método HERDADO salvarUsuario() —
     * a prova prática do reúso por herança.
     */
    public function exibirDados() {
        echo "--- Dados do Vendedor ---\n";
        echo "Nome: " . $this->nome . "\n";
        echo "Idade: " . $this->idade . " anos\n";
        echo "Senha: " . $this->senha . "\n";
        echo "Cidade: " . $this->cidade . "\n";
        echo "Telefone: " . $this->telefone . "\n";
        echo "Email: " . $this->email . "\n";
        echo $this->salvarUsuario() . "\n"; // Chamando método herdado de Usuario
    }
}

// ============================================================
// EXECUÇÃO — dados solicitados pelo gerente de projeto
// ============================================================

// Instancia um objeto Vendedor (o construtor preenche as 6 propriedades):
$vendedorMarcos = new Vendedor(
    "Marcos Paulo",  // nome
    32,              // idade
    "Mp?123",        // senha
    "São Paulo",     // cidade
    "011 00345 6000",// telefone
    "marcospp@bloggs.com" // email
);

// Chama o método que exibe os dados e usa o método herdado:
$vendedorMarcos->exibirDados();

// Saída exata esperada:
// --- Dados do Vendedor ---
// Nome: Marcos Paulo
// Idade: 32 anos
// Senha: Mp?123
// Cidade: São Paulo
// Telefone: 011 00345 6000
// Email: marcospp@bloggs.com
// Usuário Marcos Paulo (ID fictício: XXX) salvo no banco de dados.