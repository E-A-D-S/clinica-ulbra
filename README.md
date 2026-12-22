# Clínica ULBRA · Sistema de gestão de pacientes

Sistema web para cadastro e gestão de pacientes, feito como Trabalho de Conclusão de Curso na ULBRA. Tem formulário de entrada, área administrativa com controle de acesso por permissão, busca de pacientes e geração de ficha em PDF.

> Projeto acadêmico. Todos os dados da demonstração são **fictícios**.

## Funcionalidades
- Cadastro de paciente por formulário.
- Entrada com e-mail e senha ou com o Google, com verificação em duas etapas (2FA) opcional.
- Área administrativa protegida por papel (dono, tutor, estagiário) e trilha de auditoria.
- Conta de demonstração somente leitura, isolada dos dados reais.
- Listagem e busca de pacientes.
- Editar, visualizar e remover paciente.
- Geração da ficha do paciente em PDF.

## Tecnologias
- PHP 8.3 e **Laravel 13**
- Laravel Fortify (login, senha e 2FA) e Socialite (Google)
- spatie/laravel-permission (papéis e permissões)
- barryvdh/laravel-dompdf (PDF)
- Blade com CSS e JavaScript simples em `public/` (sem Node, sem build)
- Banco: SQLite (local) ou PostgreSQL (produção)

## Rodando localmente
Pré-requisitos: PHP 8.3 e Composer.

```bash
composer install

cp .env.example .env
touch database/database.sqlite     # usando SQLite local
php artisan key:generate

php artisan migrate --seed          # cria as tabelas e os dados ficticios
php artisan serve
```

Abra http://127.0.0.1:8000.

As credenciais de demonstração aparecem na própria tela de login.

## Testes
```bash
php artisan test      # testes automáticos
composer audit        # avisos de segurança nas dependências (deve vir vazio)
```
A cada push e pull request o GitHub Actions roda os dois (`.github/workflows/testes.yml`).

## Segurança
Cuidados aplicados no projeto:
- Validação server-side em todos os cadastros e edições.
- Proteção contra mass assignment (whitelist de campos no model).
- Limite de envio (rate limit) e honeypot anti-spam no formulário público.
- E-mail em modo log na demonstração (não dispara envio real).
- Cabeçalhos de segurança e CSP sem `unsafe-inline` nos scripts (o `unsafe-eval` fica só por causa do VLibras).
- Senhas com Argon2id e política de senha forte; sessão no banco e cookie seguro em produção.
- O cadastro e os PDFs (contrato, termo de consentimento e termo de compromisso) são o padrão da clínica: testes travam o conteúdo.

## Deploy (Render + Neon, gratuito)
Já vem pronto pra publicar:
- **Render** (Docker, plano free) roda a aplicação. Veja `Dockerfile` e `render.yaml`.
- **Neon** (PostgreSQL free) guarda os dados, informado via `DATABASE_URL`.
- No Render, defina `APP_KEY` (gere com `php artisan key:generate --show`), `DATABASE_URL` (do Neon) e `APP_URL` (o endereço https do site).

## Créditos
Trabalho de Conclusão de Curso. Uso educacional.
