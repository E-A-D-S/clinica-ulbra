# Clínica ULBRA · Sistema de gestão de pacientes

Sistema web para cadastro e gestão de pacientes, feito como Trabalho de Conclusão de Curso na ULBRA. Tem formulário de entrada, área administrativa com controle de acesso por permissão, busca de pacientes e geração de ficha em PDF.

> Projeto de portfólio, nascido de um TCC. Não é o site oficial da clínica. Todos os dados da demonstração são **fictícios**, e o cadastro público do site publicado confere os campos, mas **não guarda nem envia nada** (`GUARDAR_CADASTRO`, desligado por padrão).

**[Abrir a demonstração](https://clinica-ulbra.onrender.com)** (o primeiro acesso pode levar até 2 minutos).

![Tela inicial atual](docs/historia/hoje/inicio.webp)

## A história do projeto

**2022, a origem.** O sistema nasceu de uma necessidade real da Clínica Escola de Psicologia: organizar o cadastro e o acompanhamento dos pacientes. Fiz o levantamento com a clínica, defini as regras de atendimento e construí a aplicação, que também foi o meu Trabalho de Conclusão de Curso.

Antes do sistema, o contato e os registros passavam por WhatsApp, e-mail, telefone, Google Forms, planilha e contrato em papel. Desenvolvi a aplicação com um método iterativo e incremental.

**Piloto e validação, 2022.** O sistema rodava no meu computador e ficou acessível pela internet com o ngrok. Em novembro, numa mostra da universidade, deixei um notebook à disposição e um QR code para quem quisesse testar pelo próprio celular. Dez pessoas usaram o sistema e responderam a um questionário sobre facilidade de uso, design e utilidade. Entre elas, três alunas que atuavam na clínica. Todas deram nota 10, e as críticas apontaram dois ajustes, tornar opcional o campo "complemento" e reduzir o texto da tela inicial, que foram atendidos na modernização de 2026. Com a validação e a entrega do TCC, o ciclo foi concluído.

**2026, a modernização.** Retomei o projeto por conta própria para aplicar o que aprendi desde então: atualizei a tecnologia, reforcei a segurança e redesenhei as telas. Hoje ele é uma peça de portfólio, com dados fictícios.

### O texto de origem

Trecho da abertura da tela inicial de 2022, como foi escrito:

> **Bem vindo a Ulbra**
>
> **Sobre nós: SISAM e Clínica Escola:**
>
> A Clínica-escola é um espaço de atendimento psicológico realizado por alunos formandos do Curso de Psicologia, sob a supervisão de professores do curso. Tem como público-alvo crianças, adolescentes e adultos e fica localizada na Ulbra de São Jerônimo. O Serviço foi criado no Ano de 2010.

### Linha do tempo

| Quando | O que aconteceu |
|---|---|
| Novembro de 2022 | Versão do TCC em Laravel 9 e PHP 8, publicada temporariamente com o ngrok, testada na mostra da universidade. |
| Agosto de 2026 | Retomada do projeto: publicação com Docker e banco na nuvem, primeiro visual próprio, papéis de acesso, trilha de auditoria e verificação em duas etapas em português. |
| Dezembro de 2026 | Laravel 13 e PHP 8.3, testes no GitHub Actions, visual atual e os dois ajustes pedidos no piloto. |

## Antes e depois

| | 2022 (TCC) | Hoje |
|---|---|---|
| Base | Laravel 9 e PHP 8 | Laravel 13 e PHP 8.3 |
| Entrada no sistema | E-mail e senha (Jetstream) | E-mail e senha ou Google, com 2FA opcional em telas próprias (Fortify) |
| Acesso | Permissão de administrador | Papéis de dono, tutor e estagiário, com trilha de auditoria |
| Paciente fora da lista | Excluir | Arquivar |
| Campo "complemento" | Obrigatório | Opcional |
| Tela inicial | Texto corrido | Texto menor, dividido em seções |
| Visual | Bootstrap 5 | Identidade própria, adaptada ao celular |
| Publicação | ngrok, com o computador ligado | Publicação permanente com Docker |
| Banco de dados | MySQL, no computador | PostgreSQL na nuvem |
| Testes | Os que vêm com o Laravel e o Jetstream | Testes próprios, a cada envio de código |

### As telas, lado a lado

As telas de 2022 são o código da época, executado e capturado em 2026 com dados fictícios.

| 2022 | Hoje |
|---|---|
| ![Tela inicial em 2022](docs/historia/2022/inicio.webp) | ![Tela inicial hoje](docs/historia/hoje/inicio.webp) |
| ![Cadastro em 2022](docs/historia/2022/cadastro.webp) | ![Cadastro hoje](docs/historia/hoje/cadastro.webp) |
| ![Entrar em 2022](docs/historia/2022/login.webp) | ![Entrar hoje](docs/historia/hoje/entrar.webp) |
| ![Painel em 2022](docs/historia/2022/painel.webp) | ![Painel hoje](docs/historia/hoje/painel.webp) |

### O caminho dentro de 2026

À esquerda de cada imagem, o primeiro visual próprio, criado em agosto de 2026; à direita, o atual, de dezembro. As capturas usam dados fictícios.

![Início: visual de agosto de 2026 e atual](docs/antes-depois/inicio.webp)
![Cadastro: visual de agosto de 2026 e atual](docs/antes-depois/cadastro.webp)
![Entrar: visual de agosto de 2026 e atual](docs/antes-depois/entrar.webp)
![Painel: visual de agosto de 2026 e atual](docs/antes-depois/painel.webp)
![Ficha: visual de agosto de 2026 e atual](docs/antes-depois/ficha.webp)

## Visual
A rolagem do início é a tarde da clínica: a luz atravessa uma sala das 13h às 22h, o horário real de atendimento. As telas internas usam as mesmas cores e letras, sem movimento. As imagens da sala são **ilustração 3D**, não fotos da clínica. O cadastro, o contrato, os termos e os PDFs continuam com o mesmo conteúdo.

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

## Autoria e uso de IA
Projeto meu, começado como TCC em 2022 e modernizado em 2026. Nas melhorias recentes usei IA como ferramenta de apoio, para revisar código, ampliar os testes e checar segurança; o escopo, as regras de negócio e as decisões são minhas.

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

CSS, JavaScript, imagens e fontes saem com a versão no endereço (`/v-<versão>/css/...`) e podem ficar guardados no navegador por um ano: no Apache quem faz isso é o `public/.htaccess`; no `php artisan serve`, o `server.php`. A versão é o resumo do conteúdo dos arquivos (`App\Support\Ativos`); depois de `php artisan config:cache`, rode de novo se mudar algum deles.

As credenciais de demonstração aparecem na própria tela de login.

## Testes
```bash
php artisan test      # testes automáticos (SQLite)
composer audit        # avisos de segurança nas dependências (deve vir vazio)
```
A cada push e pull request o GitHub Actions roda os testes em SQLite e em PostgreSQL 16, o `composer audit` e monta a imagem Docker com PostgreSQL exigindo 200 em `/up` e `/login` (`.github/workflows/testes.yml`). Toda segunda-feira o `composer audit` roda de novo mesmo sem push (`auditoria-semanal.yml`), e o Dependabot propõe atualizações (`.github/dependabot.yml`).
Para rodar em PostgreSQL local: `DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_DATABASE=clinica_teste DB_USERNAME=postgres php artisan test`.

## Segurança
Cuidados aplicados no projeto:
- Validação no servidor em todos os cadastros e edições; proteção contra mass assignment; limite de envio e isca anti-robô no formulário público.
- Senhas com Argon2id (19 MiB, t=2). Senhas antigas continuam valendo e são regravadas no perfil novo no próximo login. Política de senha forte e 2FA opcional (mexer no 2FA pede a senha de novo; o Google também pede o código).
- Login, "esqueci a senha" e "redefinir senha" respondem igual e no mesmo tempo (espera mínima) exista a conta ou não, com limite por IP e por e-mail. O IP vem só de intermediários conhecidos (rede privada e Cloudflare); o host aceito é o do `APP_URL`.
- Papel só para conta com e-mail verificado. Quem prova o e-mail (entrando pelo Google ou concluindo o "esqueci a senha") assume a conta antiga. Trocar a senha encerra as outras sessões.
- Conta de demonstração somente leitura e isolada dos dados reais; quem é da equipe nunca vê dado fictício.
- Cabeçalhos de segurança e CSP sem `unsafe-inline` nos scripts. O VLibras (tradutor de Libras) só é carregado no início, no cadastro e na política de privacidade, porque ele envia para fora o texto clicado; nas telas de senha e de código e nas telas internas (fichas, equipe, auditoria) ele não existe e o CSP não libera nada dele. Fichas e PDFs não ficam guardados no navegador.
- Abrir prontuário, editar e imprimir ficam na trilha de auditoria.
- Sessão no banco, cifrada, e cookie seguro em produção; e-mail em modo log na demonstração. Num envio recusado do cadastro, CPF, RG e motivo da consulta não voltam (nem passam pela sessão).
- Os e-mails dos donos ficam na variável `CLINICA_DONOS`, não no código.
- O cadastro e os PDFs (contrato, termo de consentimento e termo de compromisso) são o padrão da clínica: testes travam o conteúdo.

## Deploy (Render + Neon)
Já vem pronto pra publicar:
- **Render** (Docker) roda a aplicação. Veja `Dockerfile` e `render.yaml`.
- **Neon** (PostgreSQL) guarda os dados, informado via `DATABASE_URL`.
- No Render, defina `APP_KEY` (gere com `php artisan key:generate --show`), `DATABASE_URL` (do Neon) e `APP_URL` (o endereço https do site; só esse host é aceito). Mantenha a mesma `APP_KEY` de antes: trocá-la invalida os segredos de 2FA. Depois do primeiro deploy, abra uma ficha e confira na trilha de auditoria que o IP gravado é o seu (prova que o IP real chega ao sistema); se aparecer um IP de rede interna, defina `TRUSTED_PROXIES`.
- Defina também `CLINICA_DONOS` com os e-mails dos donos, separados por vírgula. A variável só acrescenta: quem já está no banco como dono continua sendo, com ou sem ela. Num banco novo, sem ela não existe dono.
- Confira cada e-mail letra por letra: um errado dá acesso total a outra pessoa. Para retirar um dono (depois de tirá-lo da variável): `php artisan donos:listar` e `php artisan donos:retirar <e-mail>` (`--force` sem terminal interativo). Sem terminal no Render, rode no seu computador apontando `DATABASE_URL` para o banco.

## Créditos
Trabalho de Conclusão de Curso. Uso educacional.

| Peça | Origem | Licença |
|---|---|---|
| Poltronas das ilustrações | `SheenChair`, Wayfair LLC (Eric Chadwick, 2020), [glTF-Sample-Assets](https://github.com/KhronosGroup/glTF-Sample-Assets) | CC0 1.0 (cor e tecido trocados) |
| Sala, planta, móveis e texturas | feitos para este projeto (Blender) | do projeto |
| Fonte Gabriela | Eduardo Tunni, Google Fonts | OFL 1.1 (`public/fontes/gabriela-OFL.txt`) |
| Fonte Atkinson Hyperlegible Next | Braille Institute, Google Fonts | OFL 1.1 (`public/fontes/atkinsonhyperlegiblenext-OFL.txt`) |
| Logotipo | ULBRA | da universidade |
