# PROGRAMAÇÃO PARA INTERNET — POO com PHP: Herança e Acesso a Propriedades e Métodos

**Aluno:** Bruno Cosme Cunha Vale
**Disciplina:** Programação para Internet
**Ambiente de validação:** PHP 8.3.33 + SQLite (PDO) + servidor embutido

**Nota sobre a organização deste trabalho:** A Parte I (seções 1 a 4) responde de forma direta e exata ao que o enunciado pede. A Parte II (seções 5 e 6) é o complemento avançado ("Indo Além"): refatoração e API REST. A Parte III (seções 7 a 12) é a evolução prática: sistema completo, comentado, testado (PHP 8.3.33) e publicado em repositório. Todos os trechos de código foram executados e validados antes de serem descritos.

---

## PARTE I: A RESPOSTA AO ENUNCIADO

### 1. O Cenário

A loja de autopeças precisa cadastrar dois tipos de pessoa: usuários comuns e vendedores. O vendedor não é algo completamente diferente de um usuário — ele **é um** usuário, só que carrega duas informações a mais: telefone e e-mail.

Sempre que a frase "X é um Y" faz sentido, a herança é a ferramenta adequada (VIEIRA, 2020). Foi exatamente isso que a equipe fez: colocou na classe `Usuario` o que é comum a qualquer pessoa cadastrada e, a partir dela, criou `Vendedor` apenas com o que é exclusivo de quem vende.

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

#### 2.3 Por que o método herdado consegue ler o nome do vendedor

Este é o ponto central para entender a saída do script. `salvarUsuario()` está escrito em `Usuario`, mas quando executado a partir de `$vendedorMarcos`, o `$this` aponta para o **objeto `Vendedor`** instanciado — o método herdado lê o nome "Marcos Paulo" normalmente. É isso que faz a herança funcionar de ponta a ponta.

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

Detalhes que explicam cada linha:

- A primeira linha é o cabeçalho fixo, escrito direto no `echo`;
- "anos" não está guardada na propriedade `$idade`; é concatenada na string do `echo` (a idade, inteiro 32, é convertida para texto automaticamente);
- os seis dados aparecem na ordem dos `echo` de `exibirDados()` — nome, idade, senha, cidade, telefone e e-mail;
- a última linha é a prova prática da herança: produzida por um método de `Usuario` que leu o nome do objeto `Vendedor`.

O trecho "ID fictício: XXX" não é um valor gerado pelo banco. Essas três letras estão escritas literalmente dentro do método `salvarUsuario()`, no código do enunciado. Como o exercício apenas simula o salvamento, não existe um ID real para exibir ali.

---

## PARTE II: INDO ALÉM — A ÓTICA DO MERCADO E O CÓDIGO EM PRODUÇÃO

Se esse sistema subisse para produção como está, três pontos precisariam mudar antes.

### 5. Visão Crítica e Refatoração Arquitetural

- **Encapsulamento da senha.** No código do enunciado a senha é `public` e aparece na tela junto com os outros dados. Basta um `echo` esquecido em qualquer ponto do sistema para ela vazar, e como está em texto puro, quem ler o banco lê a senha. Deixei a senha `private` e guardo apenas o hash gerado pelo `password_hash()`.
- **Delegação para o construtor do pai.** Na Parte I, `Vendedor` preenche nome, idade, senha e cidade na mão. Se amanhã o cadastro de usuário ganhar um campo novo, é preciso lembrar de alterar todas as subclasses, uma por uma. Com `parent::__construct()`, a mudança acontece em um lugar só.
- **Princípio da Responsabilidade Única (SRP)** (MARTIN, 2019): uma entidade não deve "imprimir-se" na tela nem "salvar-se" no banco. Separamos a Entidade (estado), a View (apresentação) e o Repository (persistência).

### 6. A API Mobile da AutoPeças Express

Suponha que a loja cresceu e os vendedores passem a consultar o sistema pelo celular, de dentro do estoque. O código da Parte I não serve para isso: ele imprime tudo direto na tela com `echo`, e o aplicativo recebe um bloco de texto do qual não consegue separar o nome do telefone.

Com a refatoração SRP + os conceitos de Web Services (REST) da Unidade IV, criamos uma "View" especializada em responder no formato JSON, formato que o aplicativo consegue ler campo a campo:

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

O aplicativo só precisa ler os nós (ex.: `dados.nome`) para renderizar as telas, enquanto a senha do usuário permanece segura no servidor.

---

## PARTE III: A EVOLUÇÃO PRÁTICA — SISTEMA COMPLETO, TESTADO E PUBLICADO

### 7. A Estrutura do Projeto (camadas)

```
loja-autopecas-poo/
├── parte1_script_original.php   # Parte I — script do enunciado (comentado)
├── TRABALHO_PROGRAMACAO_INTERNET_BRUNO.docx   # este documento
├── TRABALHO_PROGRAMACAO_INTERNET_BRUNO.md     # versão em Markdown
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

O cadastro recusa e-mail em formato inválido (HTTP 422) e e-mail já existente (HTTP 409), verificação feita pelo próprio repositório antes da gravação. Persistência real em SQLite via PDO com **prepared statements**; senha com hash (`password_hash`) e login com `password_verify`.

### 9. Resultados Reais da Execução (PHP 8.3.33)

**9.1 Seed do banco:**

```text
Vendedor 'Marcos Paulo' salvo com ID 1 (senha hash: $2y$10$bUS7ED55krFwY...)
Vendedor 'Ana Beatriz' salvo com ID 2 (senha hash: $2y$10$Q2OAKpV8YV0Dc...)
Vendedor 'Carlos Souza' salvo com ID 3 (senha hash: $2y$10$zfAa5IRvxiMeL...)
Banco de dados populado com sucesso.
```

**9.2 Teste automatizado:**

```text
[ OK ] 1. Herança: $vendedor é Vendedor (subclasse) E Usuario (pai). Dados herdados lidos.
[ OK ] 2. Senha: armazenada como hash ($2y$10$Mj4l7AID...); login confere e senha errada é recusada.
[ OK ] 3. Repository: vendedor salvo no SQLite com ID 4 e reconstruído como objeto.
[ OK ] 4. View: JSON gerado com status=sucesso e estrutura dados.contato válida.
[ OK ] 5. Listagem: banco contém 4 vendedores (1 do teste + 3 do seed).
RESULTADO FINAL: APROVADO (5/5 verificações)
```

**9.3 API por HTTP (servidor embutido):**

```text
GET  /api/vendedores            -> HTTP 200 (4 vendedores; 5 após o cadastro de exemplo)
GET  /api/vendedor/1            -> HTTP 200 (detalhe completo)
GET  /                          -> HTTP 200 (página de simulação; exige -t public, ver 9.4)
POST /api/vendedor              -> HTTP 201 (vendedor "Juliana Lima", ID 5)
POST /api/vendedor (e-mail duplicado) -> HTTP 409 (conflito)
POST /api/vendedor (e-mail inválido)  -> HTTP 422 (dado mal formado)
GET  /api/vendedor/999          -> HTTP 404 (inexistente)
```

**9.4 Um problema encontrado durante os testes**

Na primeira execução, a API respondia normalmente em `/api/vendedores`, mas o endereço `http://127.0.0.1:8000` devolvia 404. A causa está em como o servidor embutido do PHP trabalha: ele usa como pasta raiz o diretório de onde o comando foi executado, e o arquivo `index.html` está dentro de `public/`. Como o `router.php` devolve o controle ao servidor para tudo que não começa com `/api/`, o PHP procurava o `index.html` na raiz do projeto, onde ele não existe.

A correção foi apontar a pasta pública no momento de subir o servidor, com o parâmetro `-t`:

```bash
php -S 127.0.0.1:8000 -t public router.php
```

Depois disso, a raiz passou a devolver a página de simulação e as rotas da API continuaram funcionando normalmente.

### 10. Página Web de Simulação

`public/index.html` consome a própria API com `fetch`: lista vendedores, exibe detalhes e cadastra novos, mostrando o JSON ao vivo — o fluxo completo navegador → API REST → Entidade/Herança → Repository → SQLite → JSON.

### 11. Como Reproduzir

```bash
# 1. popular o banco (opcional)
php tests/seed.php

# 2. subir o servidor (o -t public aponta a pasta pública; sem ele, a raiz / devolve 404 — seção 9.4)
php -S 127.0.0.1:8000 -t public router.php

# 3. abrir no navegador
http://127.0.0.1:8000                # página de simulação
http://127.0.0.1:8000/api/vendedores # listagem JSON

# 4. testes automatizados
php tests/testar_api.php
```

### 12. Conclusão

A Parte I mostrou por que a herança resolve bem o problema da loja. `Vendedor` nasce com quatro propriedades e um método que ninguém precisou escrever de novo, e a última linha da saída é a prova disso: ela foi produzida por um método que mora em `Usuario`, mas leu o nome que estava no objeto `Vendedor`.

A Parte II mostrou o outro lado. A herança organiza o código, mas não protege nada sozinha. A senha continuava visível, a classe filha continuava montando os dados do pai na mão e uma única classe acumulava três tarefas diferentes: guardar dados, imprimir na tela e falar com o banco. Corrigir isso exigiu encapsulamento, delegação e separação de responsabilidades.

A Parte III serviu para eu ter certeza de que o que escrevi nas duas primeiras partes se sustenta fora do papel. O sistema roda, grava em banco, responde por HTTP e passa nas cinco verificações do teste automatizado.

O que ficou mais claro para mim é que a herança é uma decisão barata de tomar e cara de corrigir depois. Escolher `Usuario` como classe base levou dois minutos, mas cada regra que eu coloquei dentro dela passou a valer para todo mundo que herda dela — e isso só aparece quando o sistema começa a crescer.

---

## REFERÊNCIAS

- MARTIN, Robert C. **Arquitetura limpa**: o guia do artesão para estrutura e design de software. Rio de Janeiro: Alta Books, 2019.
- PHP MANUAL. **Herança** — Linguagem orientada a objetos. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.inheritance.php. Acesso em: 17 ago. 2026.
- PHP MANUAL. **password_hash**. Disponível em: https://www.php.net/manual/pt_BR/function.password-hash.php. Acesso em: 17 ago. 2026.
- PHP MANUAL. **password_verify**. Disponível em: https://www.php.net/manual/pt_BR/function.password-verify.php. Acesso em: 17 ago. 2026.
- PHP MANUAL. **PDO**. Disponível em: https://www.php.net/manual/pt_BR/book.pdo.php. Acesso em: 17 ago. 2026.
- VIEIRA, Ricardo Bortolo. **Programação para internet**. Paranavaí: UniFatecie, 2020. (Apostila da disciplina).