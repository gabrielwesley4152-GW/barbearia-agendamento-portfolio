# Publicar a demonstração

Guia para colocar uma cópia de demonstração no ar, com dados fictícios que se apagam sozinhos.

## 1. Onde hospedar

Qualquer hospedagem com **PHP 8 e MySQL/MariaDB** serve. O sistema não precisa de Composer nem de terminal para a demonstração; sem Composer, só as notificações ficam desligadas.

| Opção | Custo | Observação |
|---|---|---|
| Hospedagem compartilhada (Hostinger, HostGator, KingHost…) | a partir de ~R$ 10/mês | Mais estável, aceita domínio próprio e HTTPS grátis. Recomendada. |
| Hospedagem gratuita com PHP + MySQL (InfinityFree, AwardSpace…) | grátis | Serve para testar. Costuma ser mais lenta e algumas bloqueiam chamadas de API por excesso de acessos. |

Use um **banco só para a demo**, nunca o banco de um cliente.

## 2. Banco de dados

No painel da hospedagem, crie um banco MySQL vazio e anote: servidor, nome do banco, usuário e senha.

Não precisa importar nada: na primeira visita o sistema lê `sql/barbearia.sql`, cria as tabelas e coloca os dados fictícios.

## 3. Enviar os arquivos

Envie a pasta do projeto inteira (pelo Gerenciador de Arquivos ou por FTP) para a pasta pública do site, normalmente `public_html` ou `htdocs`.

## 4. Configurar

Copie `config/local.example.php` para `config/local.php` e preencha:

```php
define('DB_HOST', 'servidor-do-banco');
define('DB_NAME', 'nome_do_banco');
define('DB_USER', 'usuario');
define('DB_PASS', 'senha');

define('DEMO_MODE', true);
define('DEMO_RESET_HORAS', 3);
define('DEMO_CONTATO_WHATSAPP', '55DDDNUMERO'); // botão "Quero um site assim"
```

`config/local.php` está no `.gitignore`: a senha do banco nunca vai para o GitHub.

## 5. Conferir

1. Abra o site: deve aparecer a faixa azul **Demonstração** no topo.
2. Faça um agendamento com nome e telefone fictícios.
3. Entre em `/admin/login.php` e em `/app/` com `demo` / `demo1234` e veja o agendamento.

Se der erro de banco, confira os dados em `config/local.php`. Algumas hospedagens usam um servidor diferente de `localhost`; o nome aparece no painel de banco de dados.

## 6. Divulgar

Coloque o link no README do repositório, no perfil do GitHub e nas mensagens para clientes, por exemplo: *"Teste você mesmo: agende um horário e depois entre no painel com demo / demo1234."*
