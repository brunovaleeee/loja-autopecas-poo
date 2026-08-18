<?php
declare(strict_types=1);

require_once __DIR__ . '/Vendedor.php';

/**
 * ============================================================
 *  REPOSITORY: UsuarioRepository — único ponto que fala com o BANCO
 * ============================================================
 * SRP aplicado: a entidade "não sabe salvar a si mesma".
 * Quem persiste é esta classe, isolando a lógica de banco de dados.
 *
 * Tecnologia escolhida: SQLite via PDO.
 *  - Não precisa de servidor MySQL instalado;
 *  - É um banco de dados REAL (arquivo loja.db), com tabela, SQL e IDs;
 *  - Usamos PREPARED STATEMENTS (proteção contra SQL Injection).
 * ============================================================
 */
class UsuarioRepository {

    /** Conexão PDO compartilhada por toda a classe. */
    private PDO $pdo;

    /** Caminho do arquivo de banco SQLite. */
    private string $arquivoBanco = __DIR__ . '/../database/loja.db';

    /**
     * Construtor: abre (ou cria) o banco e garante a estrutura mínima.
     */
    public function __construct() {
        // Cria a pasta do banco se ainda não existir.
        if (!is_dir(dirname($this->arquivoBanco))) {
            mkdir(dirname($this->arquivoBanco), 0777, true);
        }

        // Abre a conexão SQLite (o arquivo é criado automaticamente).
        $this->pdo = new PDO('sqlite:' . $this->arquivoBanco);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->criarTabela();
    }

    /**
     * DDL: cria a tabela "usuarios" caso ainda não exista.
     * Note que existe a coluna "senha_hash": o banco NUNCA guarda
     * a senha digitada, apenas o hash.
     */
    private function criarTabela(): void {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS usuarios (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                cargo       TEXT    NOT NULL,
                nome        TEXT    NOT NULL,
                idade       INTEGER NOT NULL,
                cidade      TEXT    NOT NULL,
                telefone    TEXT,
                email       TEXT,
                senha_hash  TEXT    NOT NULL
            )'
        );
    }

    /**
     * INSERT: salva um usuário OU vendedor no banco.
     * Retorna o ID gerado pelo banco (AUTOINCREMENT).
     *
     * Recebe a entidade base (Usuario) — graças ao polimorfismo,
     * um objeto Vendedor também pode ser passado aqui.
     */
    public function salvar(Usuario $usuario): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios (cargo, nome, idade, cidade, telefone, email, senha_hash)
             VALUES (:cargo, :nome, :idade, :cidade, :telefone, :email, :senha_hash)'
        );

        // A entidade é Vendedor? Então gravamos os campos extras.
        // (instanceof verifica a cadeia de herança.)
        $cargo    = $usuario instanceof Vendedor ? 'Vendedor' : 'Usuario';
        $telefone = $usuario instanceof Vendedor ? $usuario->getTelefone() : null;
        $email    = $usuario instanceof Vendedor ? $usuario->getEmail() : null;

        $stmt->execute([
            ':cargo'      => $cargo,
            ':nome'       => $usuario->getNome(),
            ':idade'      => $usuario->getIdade(),
            ':cidade'     => $usuario->getCidade(),
            ':telefone'   => $telefone,
            ':email'      => $email,
            ':senha_hash' => $usuario->getSenhaHash(),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * SELECT: busca um vendedor pelo ID e o reconstroi como OBJETO
     * da classe Vendedor (hidratação) — provando que o dado sai do
     * banco e volta a ser um objeto orientado a objetos.
     */
    public function buscarVendedorPorId(int $id): ?Vendedor {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM usuarios WHERE id = :id AND cargo = :cargo'
        );
        $stmt->execute([':id' => $id, ':cargo' => 'Vendedor']);
        $linha = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$linha) {
            return null;
        }

        return $this->montarVendedor($linha);
    }

    /**
     * HIDRATAÇÃO: transforma uma linha do banco em um objeto Vendedor.
     * Fica isolado num método próprio porque a busca por ID e a listagem
     * precisam exatamente do mesmo trabalho — escrever duas vezes seria
     * repetir código, o mesmo motivo que justificou a herança.
     *
     * Os casts (string) nos campos não são enfeite: com
     * declare(strict_types=1), uma coluna com valor nulo quebraria o
     * construtor com TypeError. O cast normaliza o valor vindo do SQLite.
     */
    private function montarVendedor(array $linha): Vendedor {
        $vendedor = new Vendedor(
            (string) $linha['nome'],
            (int)    $linha['idade'],
            (string) $linha['cidade'],
            (string) $linha['telefone'],
            (string) $linha['email']
        );

        $vendedor->carregarSenhaHash((string) $linha['senha_hash']);

        return $vendedor;
    }

    /**
     * SELECT (lista): retorna TODOS os vendedores da tabela, já
     * convertidos em objetos Vendedor, junto com o ID do banco.
     *
     * Retorna: lista de ['id' => int, 'vendedor' => Vendedor]
     */
    public function buscarVendedores(): array {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM usuarios WHERE cargo = :cargo ORDER BY id'
        );
        $stmt->execute([':cargo' => 'Vendedor']);

        $vendedores = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $linha) {
            $vendedores[] = [
                'id'       => (int) $linha['id'],
                'vendedor' => $this->montarVendedor($linha),
            ];
        }

        return $vendedores;
    }

    /**
     * Verifica se um e-mail já está cadastrado (usado pelo seed
     * para não duplicar registros quando executado mais de uma vez).
     */
    public function emailJaCadastrado(string $email): bool {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM usuarios WHERE email = :email'
        );
        $stmt->execute([':email' => $email]);

        return (int) $stmt->fetchColumn() > 0;
    }
}