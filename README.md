# AutoPeças Express — POO com PHP (Herança + API REST)

Trabalho de **Programação para Internet** — POO com PHP: herança, reúso e arquitetura moderna.

## O que este projeto contém

| Arquivo | Papel |
|---|---|
| `parte1_script_original.php` | Script ORIGINAL do enunciado (Parte I), totalmente comentado |
| `src/Usuario.php` | Entidade base — encapsulamento, senha com hash (`password_hash`) |
| `src/Vendedor.php` | Subclasse — herança, especialização (`$telefone`, `$email`) e `parent::__construct()` |
| `src/VendedorJsonView.php` | View — converte o objeto em JSON para o aplicativo mobile (SRP) |
| `src/UsuarioRepository.php` | Repository — persistência real em SQLite com PDO (SRP) |
| `api/index.php` | API REST — `GET /api/vendedores`, `GET /api/vendedor/{id}`, `POST /api/vendedor` |
| `router.php` | Roteador do servidor embutido do PHP |
| `public/index.html` | Página web que consome a API (simulação no navegador) |
| `tests/seed.php` | Popula o banco com vendedores de exemplo |
| `tests/testar_api.php` | Teste automatizado (5 verificações de POO + banco + JSON) |

## Como executar

### 1. Parte I — script original do enunciado

```bash
php parte1_script_original.php
```

### 2. API REST completa (simulação real)

```bash
# (opcional) popula o banco SQLite com vendedores de exemplo
php tests/seed.php

# sobe o servidor embutido. O -t public aponta a pasta pública:
# sem ele, a raiz (/) devolve 404, pois o index.html fica em public/.
php -S 127.0.0.1:8000 -t public router.php
```

No navegador: <http://127.0.0.1:8000> (página de simulação)

Rotas da API:

```bash
GET  http://127.0.0.1:8000/api/vendedores          # listagem
GET  http://127.0.0.1:8000/api/vendedor/1          # detalhe
POST http://127.0.0.1:8000/api/vendedor            # cadastro (JSON no corpo)
```

Exemplo de POST (PowerShell/curl):

```bash
curl -X POST http://127.0.0.1:8000/api/vendedor ^
  -H "Content-Type: application/json" ^
  -d "{\"nome\":\"Ana\",\"idade\":28,\"cidade\":\"Curitiba\",\"telefone\":\"041 9...\",\"email\":\"ana@x.com\",\"senha\":\"Segredo#123\"}"
```

### 3. Testes automatizados

```bash
php tests/testar_api.php
```

Resultado esperado: `RESULTADO FINAL: APROVADO (5/5 verificações)`.

## Requisitos

- **PHP 8.1 ou superior**, com a extensão `pdo_sqlite` (inclusa na distribuição padrão do Windows/Linux). O arquivo `api/index.php` usa o tipo de retorno `never`, disponível a partir do PHP 8.1.
- Nenhum servidor de banco externo — o SQLite é um arquivo (`database/loja.db`)