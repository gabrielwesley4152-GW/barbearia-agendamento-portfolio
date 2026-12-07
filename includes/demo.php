<?php
declare(strict_types=1);

/**
 * MODO DEMONSTRAÇÃO
 *
 * Ligado por DEMO_MODE em config/local.php. Serve para mostrar o sistema a quem
 * pode contratar: qualquer visitante agenda, entra no painel e no app com
 * demo / demo1234, e tudo volta ao estado inicial a cada DEMO_RESET_HORAS.
 * Os dados de exemplo são fictícios; os que os visitantes digitam são apagados no reset.
 */

const DEMO_USUARIO = 'demo';
const DEMO_SENHA = 'demo1234';

function demoAtivo(): bool
{
    return defined('DEMO_MODE') && DEMO_MODE === true;
}

/** Recria os dados se o último reset passou do prazo ou se a agenda foi lotada por visitantes. */
function demoGarantirDados(): void
{
    if (!demoAtivo()) {
        return;
    }
    $pdo = getConnection();
    $horas = defined('DEMO_RESET_HORAS') ? max(1, (int) DEMO_RESET_HORAS) : 3;

    try {
        $ultimo = (int) ($pdo->query("SELECT valor FROM configuracoes WHERE chave = 'demo_reset_em'")->fetchColumn() ?: 0);
    } catch (PDOException $e) {
        // Banco vazio (primeira visita na hospedagem): cria as tabelas a partir de sql/barbearia.sql.
        demoCriarEstrutura($pdo);
        $ultimo = 0;
    }
    $qtd = (int) $pdo->query('SELECT COUNT(*) FROM agendamentos')->fetchColumn();
    if (time() - $ultimo < $horas * 3600 && $qtd < 150) {
        return;
    }

    // Só um request faz o reset; os outros seguem normalmente.
    if ((int) $pdo->query("SELECT GET_LOCK('barbearia_demo_reset', 0)")->fetchColumn() !== 1) {
        return;
    }
    try {
        demoResetar($pdo);
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('barbearia_demo_reset')");
    }
}

/** Executa sql/barbearia.sql no banco configurado (sem o CREATE DATABASE / USE, que hospedagens não permitem). */
function demoCriarEstrutura(PDO $pdo): void
{
    $sql = (string) file_get_contents(__DIR__ . '/../sql/barbearia.sql');
    $sql = preg_replace('/^\s*(CREATE DATABASE|USE)\b[^;]*;/mi', '', $sql);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $comando) {
        $pdo->exec($comando);
    }
}

function demoResetar(PDO $pdo): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['pagamentos', 'agendamentos', 'bloqueios', 'push_subscriptions', 'horarios_trabalho', 'barbeiros', 'servicos', 'admins'] as $tabela) {
        $pdo->exec("TRUNCATE TABLE {$tabela}");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $config = [
        'nome_barbearia' => 'Barbearia Exemplo',
        'slogan' => 'Estilo, tradição e precisão em cada corte',
        'telefone' => '(00) 90000-0000',
        'whatsapp' => '5500900000000',
        'email' => '',
        'endereco' => 'Rua Exemplo, 100, Centro, Sua Cidade - UF, 00000-000, Brasil',
        'instagram' => '',
        'facebook' => '',
        'intervalo_slot_min' => '30',
        'antecedencia_minima_min' => '30',
        'dias_agenda_futura' => '30',
        'demo_reset_em' => (string) time(),
    ];
    $up = $pdo->prepare('INSERT INTO configuracoes (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)');
    foreach ($config as $k => $v) {
        $up->execute([$k, $v]);
    }

    $pdo->prepare('INSERT INTO admins (nome, usuario, senha_hash) VALUES (?, ?, ?)')
        ->execute(['Dono (demonstração)', DEMO_USUARIO, password_hash(DEMO_SENHA, PASSWORD_DEFAULT)]);

    $servicos = [
        ['Corte Clássico', 'Corte tradicional com acabamento na navalha e finalização.', 40, 45.00, 'fa-scissors'],
        ['Corte + Barba', 'Combo completo: corte na tesoura/máquina e barba desenhada.', 60, 75.00, 'fa-user-tie'],
        ['Barba Terapia', 'Toalha quente, navalha e produtos premium para a barba.', 30, 40.00, 'fa-fire'],
        ['Degradê (Fade)', 'Degradê moderno com acabamento perfeito e nítido.', 45, 55.00, 'fa-wind'],
        ['Sobrancelha', 'Design e alinhamento de sobrancelha na navalha.', 15, 20.00, 'fa-eye'],
        ['Pacote Premium', 'Corte + barba + sobrancelha + finalização com produtos especiais.', 80, 120.00, 'fa-crown'],
    ];
    $insS = $pdo->prepare('INSERT INTO servicos (nome, descricao, duracao_min, preco, icone, ordem) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($servicos as $i => $s) {
        $insS->execute([...$s, $i + 1]);
    }

    $insB = $pdo->prepare('INSERT INTO barbeiros (nome, especialidade, instagram, cor, ordem) VALUES (?, ?, ?, ?, ?)');
    $insB->execute(['Barbeiro Exemplo', 'Cortes modernos, degradê e barba', null, '#d4af37', 1]);
    $insB->execute(['Rafa Navalha', 'Barba terapia e acabamento na navalha', null, '#8fb3c9', 2]);
    $pdo->exec(
        "INSERT INTO horarios_trabalho (barbeiro_id, dia_semana, hora_inicio, hora_fim)
         SELECT b.id, d.dia, '09:00:00', '19:00:00' FROM barbeiros b
         JOIN (SELECT 1 AS dia UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6) d"
    );

    demoCriarAgenda($pdo);
}

/** Agenda fictícia nos próximos 3 dias de expediente, para o painel e o app não começarem vazios. */
function demoCriarAgenda(PDO $pdo): void
{
    $duracao = [];
    $preco = [];
    foreach ($pdo->query('SELECT id, duracao_min, preco FROM servicos') as $s) {
        $duracao[(int) $s['id']] = (int) $s['duracao_min'];
        $preco[(int) $s['id']] = (float) $s['preco'];
    }

    $clientes = [
        ['Carlos Menezes', '(00) 98111-0001'], ['Rafael Souza', '(00) 98111-0002'], ['João Pedro Lima', '(00) 98111-0003'],
        ['Lucas Andrade', '(00) 98111-0004'], ['Marcos Teixeira', '(00) 98111-0005'], ['Pedro Henrique', '(00) 98111-0006'],
        ['André Luiz', '(00) 98111-0007'], ['Felipe Rocha', '(00) 98111-0008'], ['Thiago Nunes', '(00) 98111-0009'],
        ['Gustavo Ramos', '(00) 98111-0010'], ['Bruno Cavalcante', '(00) 98111-0011'], ['Diego Freitas', '(00) 98111-0012'],
    ];
    // [hora, serviço, barbeiro]: sem sobreposição por barbeiro
    $modelo = [['09:00', 1, 1], ['09:30', 3, 2], ['11:00', 2, 1], ['14:00', 4, 2], ['15:30', 6, 1], ['17:00', 5, 2]];

    $insA = $pdo->prepare(
        'INSERT INTO agendamentos (cliente_nome, cliente_telefone, cliente_email, servico_id, barbeiro_id, data, hora_inicio, hora_fim, observacoes, status)
         VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insP = $pdo->prepare(
        'INSERT INTO pagamentos (agendamento_id, valor, forma_pagamento, status, pago_em) VALUES (?, ?, ?, ?, ?)'
    );

    $agora = new DateTime();
    $dia = new DateTime('today');
    $dias = 0;
    $c = 0;
    while ($dias < 3) {
        if ((int) $dia->format('w') !== 0) {
            foreach ($modelo as $i => [$hora, $servico, $barbeiro]) {
                if ($dias > 0 && $i % 2 === 1) {
                    continue; // dias seguintes com menos horários ocupados
                }
                $inicio = new DateTime($dia->format('Y-m-d') . ' ' . $hora);
                $fim = (clone $inicio)->modify('+' . $duracao[$servico] . ' minutes');
                $passou = $fim < $agora;
                $status = $passou ? 'concluido' : ($c % 3 === 0 ? 'pendente' : 'confirmado');
                [$nome, $tel] = $clientes[$c % count($clientes)];
                $insA->execute([
                    $nome, $tel, $servico, $barbeiro, $dia->format('Y-m-d'),
                    $inicio->format('H:i:s'), $fim->format('H:i:s'),
                    $c % 4 === 1 ? 'Prefere máquina 2 nas laterais' : null, $status,
                ]);
                $id = (int) $pdo->lastInsertId();
                $pago = $passou && $c % 2 === 0;
                $insP->execute([$id, $preco[$servico], $c % 2 === 0 ? 'pix' : 'dinheiro', $pago ? 'pago' : 'pendente', $pago ? $fim->format('Y-m-d H:i:s') : null]);
                $c++;
            }
            $dias++;
        }
        $dia->modify('+1 day');
    }
}

/** Minutos até o próximo reset, para avisar na faixa. */
function demoMinutosParaReset(): int
{
    $horas = defined('DEMO_RESET_HORAS') ? max(1, (int) DEMO_RESET_HORAS) : 3;
    $ultimo = (int) (getConnection()->query("SELECT valor FROM configuracoes WHERE chave = 'demo_reset_em'")->fetchColumn() ?: time());
    return max(1, (int) ceil(($ultimo + $horas * 3600 - time()) / 60));
}

/** Faixa fixa no topo: avisa que é demonstração e leva ao WhatsApp de quem vende. */
function demoFaixa(): string
{
    if (!demoAtivo()) {
        return '';
    }
    $min = demoMinutosParaReset();
    $quando = $min >= 60 ? intdiv($min, 60) . ' h ' . str_pad((string) ($min % 60), 2, '0', STR_PAD_LEFT) : $min . ' min';
    $whats = defined('DEMO_CONTATO_WHATSAPP') ? preg_replace('/\D/', '', (string) DEMO_CONTATO_WHATSAPP) : '';
    $msg = rawurlencode('Olá! Vi a demonstração do site de agendamento e quero um para o meu negócio.');
    $cta = $whats !== ''
        ? '<a class="demo-faixa-cta" href="https://wa.me/' . e($whats) . '?text=' . $msg . '" target="_blank" rel="noopener">Quero um site assim</a>'
        : '';

    // Faixa fixa (fora do fluxo, para não virar coluna em layouts flex como o do painel).
    // A altura real vai para --demo-h, que empurra o conteúdo e o cabeçalho fixo do site.
    return '<style>
:root{--demo-h:44px}
body{padding-top:var(--demo-h)!important}
.site-header,.app-bar{top:var(--demo-h)!important}
.sidebar{top:var(--demo-h)!important;height:calc(100vh - var(--demo-h))!important}
.demo-faixa{position:fixed;top:0;left:0;right:0;z-index:9999;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.3rem .9rem;
 padding:.45rem 1rem;background:#1d4ed8;color:#fff;font:600 14px/1.35 system-ui,"Segoe UI",Arial,sans-serif;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,.35)}
.demo-faixa span{font-weight:400;opacity:.92}
.demo-faixa-cta{background:#fff;color:#1d4ed8;border-radius:999px;padding:.25rem .8rem;text-decoration:none;font-weight:700;white-space:nowrap}
.demo-faixa-cta:hover,.demo-faixa-cta:focus-visible{background:#dbeafe}
@media (max-width:640px){.demo-faixa{font-size:12.5px;padding:.4rem .6rem}.demo-faixa .demo-longo{display:none}}
</style>
<div class="demo-faixa" id="demoFaixa" role="note"><strong>Demonstração</strong><span>Dados fictícios, apagados em ' . e($quando) . '.<span class="demo-longo"> Não use seus dados reais.</span></span>' . $cta . '</div>
<script>(function(){var f=document.getElementById("demoFaixa");function a(){document.documentElement.style.setProperty("--demo-h",f.offsetHeight+"px")}a();addEventListener("resize",a);addEventListener("load",a)})();</script>';
}

/** Caixa com o login de teste nas telas de entrada do painel e do app. */
function demoCaixaLogin(): string
{
    if (!demoAtivo()) {
        return '';
    }
    return '<div style="margin:0 0 1rem;padding:.75rem .9rem;border:1px dashed #60a5fa;border-radius:8px;background:rgba(29,78,216,.14);color:#dbeafe;font:14px/1.45 system-ui,\'Segoe UI\',Arial,sans-serif">'
        . '<strong>Acesso de demonstração</strong><br>Usuário: <code>' . DEMO_USUARIO . '</code> · Senha: <code>' . DEMO_SENHA . '</code></div>';
}
