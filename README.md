# Agiliza

Sistema web de agendamento para negócios que atendem com hora marcada, como barbearias, salões e clínicas. O cliente marca o horário sozinho, e o dono acompanha a agenda, a equipe e o faturamento em um só lugar.

![Painel do dono, com os próximos clientes e o rendimento dos últimos 6 meses](docs/painel.png)

## O que o sistema faz

**Cliente**

- Encontra negócios por nome ou tipo e vê serviços, preços, fotos e avaliações
- Marca o horário em 4 passos, escolhendo o profissional ou qualquer um que esteja livre
- Cancela, conversa com o profissional pelo chat e avalia o atendimento
- Entra na lista de espera quando o dia está cheio

**Dono**

- Vê a agenda semanal da equipe e remarca, cancela ou passa um horário para outro profissional
- Cadastra serviços, horários de funcionamento, feriados e equipe
- Acompanha faturamento, despesas, lucro e os dias mais movimentados
- Guarda anotações sobre cada cliente

**Profissional**

- Vê a própria agenda, bloqueia horários e monta um portfólio de fotos

## Telas

| Agendamento pelo cliente | Agenda da equipe |
| --- | --- |
| ![Escolha do horário pelo cliente](docs/agendamento.png) | ![Agenda semanal da equipe](docs/agenda.png) |

![Gráficos de lucro e faturamento](docs/historico.png)

Os nomes e valores das imagens são fictícios.

## Tecnologias

- PHP 8.2, sem framework, com PDO
- MySQL ou MariaDB
- HTML, CSS e JavaScript
- PHPMailer (incluído no projeto), Chart.js, flatpickr e Font Awesome (via CDN)

## Decisões técnicas

- **Sem horário duplicado:** a reserva trava a agenda do negócio no banco (`SELECT ... FOR UPDATE`) antes de conferir se o horário está livre. Dois pedidos simultâneos são verificados um de cada vez.
- **Regras no servidor:** expediente, feriados, bloqueios e permissões são conferidos no PHP, não só na tela.
- **Proteção dos formulários:** todo envio exige um token CSRF, verificado em um único ponto do sistema.
- **Login:** senhas com `password_hash`, limite de tentativas e recuperação por link de uso único. O banco guarda apenas o hash do link.
- **Exclusão de conta:** apaga os dados pessoais e mantém os atendimentos antigos sem identificação, para não alterar o histórico dos negócios.
- **Uploads:** só imagens são aceitas, e a pasta não executa scripts.

## Como rodar no seu computador

Você precisa do [XAMPP](https://www.apachefriends.org/) com PHP 8.2 e do Git. Os comandos abaixo são para o Prompt de Comando do Windows.

1. No painel do XAMPP, inicie o **Apache** e o **MySQL**.

2. Baixe o projeto na pasta do XAMPP:

   ```bat
   cd C:\xampp\htdocs
   git clone https://github.com/Jhonatan-Davis/Agiliza.git
   cd Agiliza
   ```

3. Crie o banco de dados:

   ```bat
   C:\xampp\mysql\bin\mysql.exe -u root < Agiliza\database.sql
   ```

   Se preferir, importe o arquivo `Agiliza/database.sql` pelo phpMyAdmin.

4. Crie o arquivo de configuração:

   ```bat
   copy .env.example .env
   ```

   Os valores padrão já servem para o XAMPP. Se o seu Apache usa outra porta, ajuste o `APP_URL` (por exemplo, `http://localhost:8080/Agiliza/Agiliza`).

5. Abra <http://localhost/Agiliza/Agiliza/public/index.php>.

### Primeiro uso

1. Cadastre-se como dono e crie o negócio.
2. Em **Meus Serviços**, cadastre pelo menos um serviço.
3. Em **Meus Horários**, informe os dias e as horas de atendimento.
4. Em **Minha Equipe**, adicione um profissional ou você mesmo.
5. Em outro navegador, cadastre-se como cliente e marque um horário.

### E-mails

Para enviar e-mails pelo Gmail, preencha `MAIL_USERNAME` e `MAIL_PASSWORD` no `.env` com uma [senha de app](https://support.google.com/accounts/answer/185833).

Para testar sem uma conta, use `APP_DEBUG=1` e deixe `MAIL_PASSWORD` vazio. O último e-mail fica salvo em `agiliza_ultimo_email.html`, na pasta temporária do sistema. Não use `APP_DEBUG=1` em um site publicado.

### CPF, CNPJ e administração

Quem cria um negócio informa CPF ou CNPJ. Para aceitar CPF, gere um código e coloque em `APP_KEY` no `.env`:

```bat
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"
```

O CPF não é guardado, só um código feito com essa chave. Por isso, não mude a `APP_KEY` depois.

Em `ADMIN_EMAIL`, coloque o e-mail da conta que administra o site. Depois de confirmar o e-mail, ela ganha a página **Administração**, para conferir CNPJs e denúncias. A consulta do CNPJ usa a [BrasilAPI](https://brasilapi.com.br/).

### Tarefas agendadas (opcional)

Os scripts de `Agiliza/jobs` rodam pela linha de comando, uma vez por dia:

- `cron_lembrete_retorno.php` convida para voltar os clientes que já estão na época de um novo atendimento
- `cron_concluir_agendamentos.php` marca como concluídos os horários que já passaram (o site também faz isso enquanto alguém está usando)

## Testes

Os testes abrem o site em um servidor temporário e conferem cadastro, confirmação de e-mail, login, recuperação de senha, agendamento, permissões, exclusão de conta, documentos, denúncias e todas as telas. Você precisa do [Composer](https://getcomposer.org/) e do MySQL ligado.

```bat
composer install
composer test
```

Eles usam só o banco `agiliza_teste`, que é apagado e criado de novo a cada execução. O banco `agiliza` não é alterado, e nenhum e-mail é enviado. Se o seu MySQL tem senha, informe antes: `set TESTE_DB_PASS=sua-senha`.

## Organização das pastas

```text
Agiliza/
├── cadastro/      Criação de conta
├── config/        Conexão, sessão, segurança, e-mail e regras de horário
├── controllers/   Ações: agendar, cancelar, remarcar, avaliar, conversar
├── jobs/          Tarefas agendadas
├── public/        Página inicial, CSS, JavaScript e imagens enviadas
├── src/           PHPMailer
├── views/         Telas do cliente, do dono e do profissional
└── database.sql   Estrutura do banco e tipos de negócio
tests/             Testes automatizados
```

## Próximos passos

- Lembretes por WhatsApp
- Pagamento online
- Integração com o Google Agenda

## Licença

O código está público apenas para consulta. O uso é restrito ao autor e a pessoas autorizadas.

Desenvolvido por [Jhonatan](https://github.com/Jhonatan-Davis).
