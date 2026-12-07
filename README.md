# Barbearia: Site + Agendamento Online + App do Dono

Site completo para barbearia ou salão: **página de apresentação**, **agendamento online em 4 passos** com horários livres em tempo real, **painel administrativo** e um **aplicativo para o celular do dono** que avisa com notificação a cada novo agendamento.

> Este projeto foi desenvolvido para uma barbearia real. Nesta versão pública, o nome, o telefone, o endereço, as redes sociais, o logo e as fotos dos cortes foram trocados por conteúdo genérico. As imagens são marcadores para você substituir pelas suas.

> 🔗 **[Teste a demonstração ao vivo](http://144.22.186.160/barbearia-demo/)**: agende um horário como cliente e depois entre no [painel](http://144.22.186.160/barbearia-demo/admin/login.php) ou no [app do dono](http://144.22.186.160/barbearia-demo/app/) com usuário `demo` e senha `demo1234`. Os dados são fictícios e se apagam a cada 3 horas.

![Diagrama: do cliente no celular até a notificação no app do dono](docs/diagrama.svg)

## O problema

O cliente mandava mensagem perguntando "tem horário?", o barbeiro respondia entre um corte e outro, e a agenda vivia no caderno ou na memória. Isso gerava horário duplicado, cliente esperando resposta e nenhum controle do que foi pago.

## O que o sistema faz

**Para o cliente (no celular)**
- Página da barbearia com serviços e preços, equipe, galeria de trabalhos, depoimentos, mapa e botão de WhatsApp.
- **Agendamento em 4 passos**: serviço → barbeiro → dia e horário → dados. Mostra só os horários realmente livres, de acordo com a agenda semanal de cada barbeiro e a duração do serviço.
- Selo "Aberto agora" calculado pelo horário de funcionamento.

**Para o dono**
- **App instalável (PWA)** com a agenda de hoje, os pedidos pendentes e a agenda por dia. Dá para confirmar, concluir, cancelar e registrar o pagamento.
- **Notificação no celular** (Web Push) a cada novo agendamento feito pelo site.
- **Painel administrativo** com indicadores do dia, agendamentos, serviços (preço e duração) e barbeiros (com agenda semanal).
- **Controle de pagamento** por agendamento (Pix, dinheiro ou cartão; pendente, pago ou estornado). A tabela já está pronta para integrar com Mercado Pago, Stripe e similares.

## Decisões técnicas

- **Sem overbooking**: a criação do agendamento roda numa transação com `SELECT … FOR UPDATE`, então dois clientes clicando no mesmo horário ao mesmo tempo não conseguem os dois.
- **Notificação sem atrasar o cliente**: o Web Push é disparado depois de a resposta ser enviada ao cliente.
- **PHP e JavaScript puros**, sem framework: roda em qualquer hospedagem compartilhada barata.
- **Fontes hospedadas no próprio site** e imagens leves: carrega rápido no 4G.

## Segurança

- Senhas com `password_hash` (bcrypt) e sessão obrigatória em todo o painel e na API administrativa.
- Proteção CSRF em todos os formulários e chamadas que alteram dados.
- Consultas 100% parametrizadas (PDO), sem SQL concatenado.
- Chaves de notificação (VAPID) fora do repositório.

## Stack

PHP 8 · MySQL/MariaDB · JavaScript puro · PWA (Service Worker + Web Push) · Composer (`minishlink/web-push`)

## Como rodar

```bash
composer install
mysql -u root < sql/barbearia.sql          # cria o banco com dados de exemplo
cp config/push.example.php config/push.php  # e gere as chaves VAPID (instruções no arquivo)
php -S localhost:8000
```

- Site: `http://localhost:8000`
- Painel: `/admin/login.php`, usuário `admin` e senha `admin123`. **Troque antes de publicar.**
- App do dono: `/app/`. As notificações exigem HTTPS em produção; `localhost` funciona para testes.

Nome, telefone, WhatsApp, endereço e redes sociais ficam na tabela `configuracoes`. Cores e fontes ficam nas variáveis CSS de `assets/css/base.css`.

## Modo demonstração

Para mostrar o sistema funcionando a quem ainda está decidindo, existe um **modo demonstração**, desligado por padrão:

- cria o banco sozinho na primeira visita e o enche com **dados fictícios** (serviços, dois barbeiros e agenda dos próximos dias);
- **apaga tudo e recomeça** a cada 3 horas (ou quando passa de 150 agendamentos), para ninguém deixar sujeira;
- mostra uma **faixa azul** avisando que é demonstração, com botão para o WhatsApp de quem vende;
- exibe o login de teste (`demo` / `demo1234`) nas telas de entrada do painel e do app.

Liga-se em `config/local.php` (copie de `config/local.example.php`). O passo a passo para publicar está em [docs/DEMO.md](docs/DEMO.md).

> **Nunca ligue o modo demonstração no site de um cliente real**: ele apaga os agendamentos periodicamente.

## Estrutura

```
├── index.php / agendar.php   # Site e agendamento
├── api/                      # Horários livres e criação de agendamento
├── admin/                    # Painel administrativo (+ admin/api)
├── app/                      # App do dono (PWA): sw.js, manifest, app/api
├── includes/                 # Cabeçalho, rodapé, funções, envio de push
├── assets/                   # CSS, JS, fontes e imagens de exemplo
├── config/                   # Banco e chaves de push (exemplo)
└── sql/barbearia.sql         # Estrutura + dados de exemplo
```

---

Quer um sistema parecido para a sua empresa? Fale comigo pelo **[WhatsApp (82) 99602-1569](https://wa.me/5582996021569)** ou por **[e-mail](mailto:gabrielwesley4152@gmail.com)**: me conte o problema e eu digo como resolveria.

Desenvolvido por **Gabriel Wesley**: sistemas sob medida, automação e monitoramento. Veja outros projetos no [meu perfil](https://github.com/gabrielwesley4152-GW).
