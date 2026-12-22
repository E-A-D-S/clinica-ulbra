# Clínica ULBRA · Sistema de gestão de pacientes

Sistema web para cadastro e gestão de pacientes, feito como Trabalho de Conclusão de Curso na ULBRA. Tem formulário de entrada, área administrativa com controle de acesso por permissão, busca de pacientes e geração de ficha em PDF.

> Projeto de portfólio, nascido de um TCC. Não é o site oficial da clínica. Todos os dados da demonstração são **fictícios**, e o cadastro público do site publicado confere os campos, mas **não guarda nem envia nada** (`GUARDAR_CADASTRO`, desligado por padrão).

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
php artisan test      # testes automáticos (SQLite)
composer audit        # avisos de segurança nas dependências (deve vir vazio)
```
A cada push e pull request o GitHub Actions roda os testes em SQLite e em PostgreSQL 16, o `composer audit` e monta a imagem Docker com PostgreSQL exigindo 200 em `/up` e `/login` (`.github/workflows/testes.yml`).
Para rodar em PostgreSQL local: `DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_DATABASE=clinica_teste DB_USERNAME=postgres php artisan test`.

## Segurança
Cuidados aplicados no projeto:
- Validação no servidor em todos os cadastros e edições; proteção contra mass assignment; limite de envio e isca anti-robô no formulário público.
- Senhas com Argon2id (19 MiB, t=2: cabe no plano gratuito do Render). Senhas antigas continuam valendo e são regravadas no perfil novo no próximo login. Política de senha forte e 2FA opcional (mexer no 2FA pede a senha de novo; o Google também pede o código).
- Login, "esqueci a senha" e "redefinir senha" respondem igual e no mesmo tempo (espera mínima) exista a conta ou não, com limite por IP e por e-mail. O IP vem só de intermediários conhecidos (rede privada e Cloudflare); o host aceito é o do `APP_URL`.
- Papel só para conta com e-mail verificado. Quem prova o e-mail (entrando pelo Google ou concluindo o "esqueci a senha") assume a conta antiga. Trocar a senha encerra as outras sessões.
- Conta de demonstração somente leitura e isolada dos dados reais; quem é da equipe nunca vê dado fictício.
- Cabeçalhos de segurança e CSP sem `unsafe-inline` nos scripts. O VLibras (tradutor de Libras) só é carregado nas páginas públicas, porque ele envia para fora o texto clicado; nas telas internas (fichas, equipe, auditoria) ele não existe e o CSP não libera nada dele. Fichas e PDFs não ficam guardados no navegador.
- Abrir prontuário, editar e imprimir ficam na trilha de auditoria.
- Sessão no banco e cookie seguro em produção; e-mail em modo log na demonstração.
- O cadastro e os PDFs (contrato, termo de consentimento e termo de compromisso) são o padrão da clínica: testes travam o conteúdo.

## Deploy (Render + Neon, gratuito)
Já vem pronto pra publicar:
- **Render** (Docker, plano free) roda a aplicação. Veja `Dockerfile` e `render.yaml`.
- **Neon** (PostgreSQL free) guarda os dados, informado via `DATABASE_URL`.
- No Render, defina `APP_KEY` (gere com `php artisan key:generate --show`), `DATABASE_URL` (do Neon) e `APP_URL` (o endereço https do site; só esse host é aceito). Mantenha a mesma `APP_KEY` de antes: trocá-la invalida os segredos de 2FA. Depois do primeiro deploy, abra uma ficha e confira na trilha de auditoria que o IP gravado é o seu (prova que o IP real chega ao sistema); se aparecer um IP de rede interna, defina `TRUSTED_PROXIES`.

## Créditos
Trabalho de Conclusão de Curso. Uso educacional.
