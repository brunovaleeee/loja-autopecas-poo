# PROGRAMAÇÃO PARA INTERNET — POO com PHP: Herança e Acesso a Propriedades e Métodos

**Aluno:** Bruno Cosme Cunha Vale

**Nota sobre a organização deste trabalho:** A Parte I (seções 1 a 4) responde de forma direta e exata ao que o enunciado pede. A Parte II (seções 5 e 6) é o complemento avançado ("Indo Além"): refatoração e API REST. A Parte III (seções 7 a 12) é a evolução prática: sistema completo, comentado, testado (PHP 8.3.33) e publicado em repositório. Todos os trechos de código foram executados e validados antes de serem descritos.

---

## PARTE I: A RESPOSTA AO ENUNCIADO

### 1. O Cenário

A loja de autopeças precisa cadastrar dois tipos de pessoa: usuários comuns e vendedores. O vendedor não é algo completamente diferente de um usuário — ele **é um** usuário, só que carrega duas informações a mais: telefone e e-mail.

Sempre que a frase "X é um Y" faz sentido, a herança é a ferramenta adequada: `Usuario` guarda o que é comum, `Vendedor` acrescenta o que é exclusivo de quem vende.

### 2. Como a classe `Vendedor` utiliza a herança de `Usuario`

#### 2.1 A palavra `extends` é o que cria o vínculo

```php
class Vendedor extends Usuario
```

Essa única linha faz `Vendedor` receber, sem escrever nada de novo: as propriedades `$nome`, `$idade`, `$senha` e `$cidade` e o método `salvarUsuario()`. Dentro de `Vendedor` só existem duas declarações próprias (`$telefone` e `$email`); as outras quatro já existem no objeto por causa da herança. O objeto instanciado tem seis propriedades.

#### 2.2 O construtor e a especialização

```php
public function __construct($nome, $idade, $senha, $cidade, $telefone, $email) {
    // Propriedades herdadas de Usuario
    $this->nome   = $nome;
    $this->idade  = $idade;
    $this->senha  = $senha;
    $this->cidade = $cidade;

    // Propriedades específicas de Vendedor
    $this->telefone = $telefone;
    $this->email    = $email;
}
```

O construtor existe apenas em `Vendedor`. As quatro primeiras atribuições funcionam porque `$this` é uma referência ao objeto em construção, que possui as propriedades herdadas; as duas últimas caracterizam a **especialização**.

#### 2.3 O comportamento do `$this` (o segredo do reúso)

`salvarUsuario()` está escrito em `Usuario`, mas quando executado a partir de `$vendedorMarcos`, o `$this` aponta para o **objeto `Vendedor`** instanciado — o método herdado lê o nome "Marcos Paulo" normalmente. É isso que faz a herança funcionar de ponta a ponta.

#### 2.4 Por que o acesso direto é permitido?

Todas as propriedades de `Usuario` são `public`, o que libera o acesso de qualquer lugar — atribuir `$this->nome = $nome;` dentro da classe filha não gera erro de visibilidade.

### 3. O Passo a Passo da Execução

1. `new Vendedor(...)` cria o objeto e dispara o construtor;
2. o construtor preenche as seis propriedades;
3. `$vendedorMarcos->exibirDados()` é chamado;
4. cada `echo` imprime uma linha ("anos" é concatenada; a idade é convertida para texto);
5. na última linha, o método herdado `salvarUsuario()` devolve a string final.

### 4. Saída exata gerada pelo script

```text
--- Dados do Vendedor ---
Nome: Marcos Paulo
Idade: 32 anos
Senha: Mp?123
Cidade: São Paulo
Telefone: 011 00345 6000
Email: marcospp@bloggs.com
Usuário Marcos Paulo (ID fictício: XXX) salvo no banco de dados.
```

A última linha é a prova prática da herança: produzida por um método de `Usuario` que leu o nome do objeto `Vendedor`.

---

## PARTE II: INDO ALÉM — A ÓTICA DO MERCADO E O CÓDIGO EM PRODUÇÃO

### 5. Visão Crítica e Refatoração Arquitetural

Três mudanças seriam inegociáveis em produção:

1. **Encapsulamento estrito** — senha `private` + `password_hash()`, nunca impressa na tela;
2. **Construtor pai** — `Usuario` ganha construtor próprio e `Vendedor` delega com `parent::__construct()`;
3. **Responsabilidade Única (SRP)** — separar Entidade (estado), View (apresentação) e Repository (persistência).

### 6. A API Mobile da AutoPeças Express

O código antigo, cheio de `echo`, quebraria um aplicativo mobile. Com a refatoração SRP + REST (Unidade IV), uma View especializada responde em JSON, o padrão da indústria:

```json
{
    "status": "sucesso",
    "dados": {
        "cargo": "Vendedor",
        "nome": "Marcos Paulo",
        "idade": 32,
        "cidade": "São Paulo",
        "contato": {
            "telefone": "011 00345 6000",
            "email": "marcospp@bloggs.com"
        }
    }
}
```

---

## PARTE III: A EVOLUÇÃO PRÁTICA — SISTEMA COMPLETO, TESTADO E PUBLICADO

### 7. A Estrutura do Projeto (camadas)

```
loja-autopecas-poo/
├── parte1_script_original.php   # Parte I — script do enunciado (comentado)
├── src/
│   ├── Usuario.php              # Entidade base (encapsulamento + hash)
│   ├── Vendedor.php             # Subclasse (herança + parent::__construct)
│   ├── VendedorJsonView.php     # View JSON (SRP)
│   └── UsuarioRepository.php    # Repository — SQLite via PDO (SRP)
├── api/index.php                # API REST (GET/POST)
├── public/index.html            # Página web que consome a API
├── tests/seed.php               # Popula o banco
├── tests/testar_api.php         # Teste automatizado (5 verificações)
├── router.php                   # Roteador do servidor embutido
└── README.md
```

### 8. A API REST e o Banco de Dados

```text
GET  /api/vendedores        -> lista todos os vendedores
GET  /api/vendedor/{id}     -> detalha um vendedor
POST /api/vendedor          -> cadastra um novo vendedor
```

Persistência real em SQLite via PDO com **prepared statements**. Senha com hash (`password_hash`) e login com `password_verify`.

### 9. Resultados Reais da Execução (PHP 8.3.33)

**Seed do banco:**

```text
Vendedor 'Marcos Paulo' salvo com ID 1 (senha hash: $2y$10$KOeHymNxb47Ic...)
Vendedor 'Ana Beatriz' salvo com ID 2 (senha hash: $2y$10$dWHY7r0CsUCQJ...)
Vendedor 'Carlos Souza' salvo com ID 3 (senha hash: $2y$10$.9fRrRFpH4CqU...)
```

**Teste automatizado:**

```text
[ OK ] 1. Herança: $vendedor é Vendedor (subclasse) E Usuario (pai).
[ OK ] 2. Senha: armazenada como hash; login confere e senha errada é recusada.
[ OK ] 3. Repository: vendedor salvo no SQLite com ID 4 e reconstruído como objeto.
[ OK ] 4. View: JSON gerado com status=sucesso e estrutura dados.contato válida.
[ OK ] 5. Listagem: banco contém 4 vendedores.
RESULTADO FINAL: APROVADO (5/5 verificações)
```

**API por HTTP (servidor embutido):**

```text
GET  /api/vendedores          -> HTTP 200 (4 vendedores)
GET  /api/vendedor/1          -> HTTP 200 (detalhe completo)
POST /api/vendedor            -> HTTP 201 ("Juliana Lima", ID 5)
GET  /api/rota-inexistente    -> HTTP 404 (JSON de erro)
```

### 10. Página Web de Simulação

`public/index.html` consome a própria API com `fetch`: lista vendedores, exibe detalhes e cadastra novos, mostrando o JSON ao vivo — o fluxo completo navegador → API → Entidade/Herança → SQLite → JSON.

### 11. Como Reproduzir

```bash
php tests/seed.php                      # 1. popular o banco (opcional)
php -S 127.0.0.1:8000 router.php        # 2. subir o servidor
http://127.0.0.1:8000                    # 3. página de simulação
http://127.0.0.1:8000/api/vendedores     # 4. listagem JSON
php tests/testar_api.php                 # 5. testes automatizados
```

### 12. Conclusão Final

A Parte I provou a eficiência da herança (reúso, especialização, acesso). A Parte II mostrou que herança sozinha não basta: segurança, delegação e SRP são inegociáveis. A Parte III transformou as ideias em um sistema executável — API REST com banco real, página web, testes aprovados (5/5) e publicação em repositório — comprovando a aplicação de ponta a ponta, do script de sala de aula ao software pronto para o mercado.

---

## REFERÊNCIAS

- MARTIN, Robert C. **Arquitetura limpa**: o guia do artesão para estrutura e design de software. Rio de Janeiro: Alta Books, 2019.
- PHP MANUAL. **Herança** — Linguagem orientada a objetos. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.inheritance.php. Acesso em: 17 ago. 2026.
- PHP MANUAL. **password_hash**. Disponível em: https://www.php.net/manual/pt_BR/function.password-hash.php. Acesso em: 17 ago. 2026.
- PHP MANUAL. **password_verify**. Disponível em: https://www.php.net/manual/pt_BR/function.password-verify.php. Acesso em: 17 ago. 2026.
- PHP MANUAL. **PDO**. Disponível em: https://www.php.net/manual/pt_BR/book.pdo.php. Acesso em: 17 ago. 2026.
- VIEIRA, Ricardo Bortolo. **Programação para internet**. Paranavaí: UniFatecie, 2020. (Apostila da disciplina).