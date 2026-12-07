<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = getConnection();
$servicos = $pdo->query('SELECT * FROM servicos WHERE ativo = 1 ORDER BY ordem ASC')->fetchAll();
$barbeiros = $pdo->query('SELECT * FROM barbeiros WHERE ativo = 1 ORDER BY ordem ASC')->fetchAll();

$nome = getConfig('nome_barbearia', 'Barbearia Exemplo');
$pageTitle = $nome . ' — Agende seu horário online';
$metaDescricao = getConfig('slogan', '') . '. Agende online em poucos cliques na ' . $nome . '.';
$extraStyles = ['assets/css/home.css'];

$endereco = getConfig('endereco', '');
$telefone = getConfig('telefone', '');
$instagramUrl = getConfig('instagram', '');
$temInstagram = $instagramUrl !== '' && $instagramUrl !== '#';
$instagramUser = $temInstagram ? '@' . basename(rtrim($instagramUrl, '/')) : '';
$emailContato = getConfig('email', '');
$mapsBusca = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($endereco);

$horarios = getHorariosSemana();
$diasOrdem = [1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado', 0 => 'Domingo'];

function iniciais(string $nome): string
{
    $partes = preg_split('/\s+/', trim($nome));
    $ini = mb_substr($partes[0] ?? '', 0, 1);
    if (count($partes) > 1) {
        $ini .= mb_substr($partes[count($partes) - 1], 0, 1);
    }
    return mb_strtoupper($ini);
}

/** "R$ 45,00" -> ['45', ',00'] para compor o preço em dois tamanhos. */
function partesPreco(float $valor): array
{
    [$inteiro, $centavos] = explode(',', number_format($valor, 2, ',', '.'));
    return [$inteiro, ',' . $centavos];
}

/* Depoimentos e números abaixo são EXEMPLO (o dono pediu para manter por enquanto).
   Trocar por dados reais antes de divulgar o site. */
$depoimentos = [
    ['nome' => 'Marcos Vinícius', 'texto' => 'Atendimento pontual e o corte ficou exatamente como eu pedi. Já marquei o próximo.', 'nota' => 5],
    ['nome' => 'Felipe Andrade', 'texto' => 'Agendei pelo site em menos de um minuto e não esperei nem cinco no local.', 'nota' => 5],
    ['nome' => 'Gustavo Lima', 'texto' => 'Barba alinhada na navalha, acabamento perfeito. Saio de lá renovado.', 'nota' => 5],
    ['nome' => 'Thiago Rocha', 'texto' => 'Ambiente tranquilo e um trabalho muito caprichado. Virei cliente fiel na primeira visita.', 'nota' => 4],
];

require __DIR__ . '/includes/header.php';
?>

<section class="hero" id="inicio">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <h1 aria-label="Estilo que define sua atitude">
        <span class="ln" aria-hidden="true"><span style="--n:0">Estilo que</span></span>
        <span class="ln" aria-hidden="true"><span style="--n:1">define</span></span>
        <span class="ln" aria-hidden="true"><span style="--n:2">sua atitude</span></span>
      </h1>
      <p class="lede"><?= e(getConfig('slogan', '')) ?>. Agende online em poucos cliques e garanta seu horário.</p>
      <div class="actions">
        <a href="agendar.php" class="btn btn-lg">Agendar horário <?= icon('arrow-right', 'ic-nudge') ?></a>
        <a href="https://wa.me/<?= e($whatsapp) ?>?text=<?= $mensagemWhats ?>" class="btn btn-lg btn-line" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
      </div>
      <p class="status" id="openStatus" data-hours="<?= e(json_encode($horarios)) ?>">
        <span class="dot" aria-hidden="true"></span>
        <span class="status-text"><?= e(resumoHorarioSemana()) ?></span>
        <span class="status-days" hidden><?= e(resumoHorarioSemana()) ?></span>
      </p>
    </div>

    <figure class="print hero-print">
      <div class="print-img">
        <img src="assets/img/cortes/corte-3.svg" width="610" height="810" alt="Corte degradê em cabelo cacheado, feito na <?= e($nome) ?>" fetchpriority="high">
      </div>
      <figcaption>Instagram · jan/2023</figcaption>
      <img class="stamp" src="assets/img/logo.svg" width="116" height="116" alt="">
    </figure>
  </div>
</section>

<section class="board-sec" id="tabela">
  <div class="wrap">
    <div class="board">
      <div class="board-head">
        <h2>Nossos serviços</h2>
        <p>Toque em um serviço para escolher o horário.</p>
      </div>
      <ul class="rows">
        <?php foreach ($servicos as $i => $s):
          [$pInt, $pDec] = partesPreco((float) $s['preco']); ?>
        <li data-rv="row" style="--i:<?= $i ?>">
          <a class="row" href="agendar.php?servico=<?= (int) $s['id'] ?>">
            <span class="row-info">
              <span class="row-name"><?= e($s['nome']) ?></span>
              <span class="row-desc"><?= e($s['descricao'] ?? '') ?></span>
            </span>
            <span class="row-meta">
              <span class="row-time"><?= (int) $s['duracao_min'] ?> min</span>
              <span class="sr-only"><?= e(formatarPreco((float) $s['preco'])) ?></span>
              <span class="row-price" aria-hidden="true"><small>R$</small><?= e($pInt) ?><sup><?= e($pDec) ?></sup></span>
            </span>
            <?= icon('arrow-right', 'row-go') ?>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<section class="maker-sec" id="barbeiro">
  <div class="wrap">
    <?php foreach ($barbeiros as $i => $b): ?>
    <div class="maker">
      <div class="maker-badge">
        <?php if ($i === 0): ?>
        <img src="assets/img/logo.svg" width="340" height="340" alt="Logo da <?= e($nome) ?>" loading="lazy">
        <?php else: ?>
        <div class="initial" aria-hidden="true"><?= e(iniciais($b['nome'])) ?></div>
        <?php endif; ?>
      </div>
      <div class="maker-body">
        <h2><?= e($b['nome']) ?></h2>
        <p class="maker-role">
          Barbeiro
          <?php if (!empty($b['instagram'])): ?>
          · <a href="https://instagram.com/<?= e(ltrim($b['instagram'], '@')) ?>" target="_blank" rel="noopener"><?= e($b['instagram']) ?></a>
          <?php endif; ?>
        </p>
        <?php if ($i === 0): ?>
        <p class="maker-text">Corte, degradê e barba no centro da cidade. Você escolhe o serviço e um horário livre aqui no site, sem fila e sem precisar mandar mensagem. Se preferir conversar, é só chamar no WhatsApp.</p>
        <?php /* Números de exemplo, ver comentário dos depoimentos. */ ?>
        <p class="ledger">10 anos de tradição · 4.800 clientes atendidos · nota 4,9</p>
        <?php else: ?>
        <p class="maker-text"><?= e($b['especialidade'] ?? '') ?></p>
        <?php endif; ?>
        <div class="actions">
          <a href="agendar.php" class="btn btn-lg">Agendar com <?= e($b['nome']) ?> <?= icon('arrow-right', 'ic-nudge') ?></a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="wall-sec" id="trabalhos">
  <div class="wrap">
    <div class="wall-head">
      <h2>Trabalhos</h2>
      <p>Cortes feitos na casa, direto do nosso Instagram.</p>
    </div>
    <div class="wall">
      <figure class="print p1" data-rv="print" style="--i:0">
        <div class="print-img"><img src="assets/img/cortes/corte-1.svg" width="610" height="762" loading="lazy" alt="Corte com topo cacheado, degradê baixo e risco desenhado na nuca"></div>
        <figcaption>Instagram · out/2022</figcaption>
      </figure>
      <figure class="print p2" data-rv="print" style="--i:1">
        <div class="print-img"><img src="assets/img/cortes/corte-2.svg" width="610" height="689" loading="lazy" alt="Corte com topo ondulado e degradê, visto de lado"></div>
        <figcaption>Instagram · dez/2022</figcaption>
      </figure>
      <figure class="print p3" data-rv="print" style="--i:2">
        <div class="print-img"><img src="assets/img/cortes/corte-4.svg" width="610" height="611" loading="lazy" alt="Corte social com degradê baixo em um cliente na cadeira"></div>
        <figcaption>Instagram · dez/2022</figcaption>
      </figure>
      <?php if ($temInstagram): ?>
      <a class="ig-tile" href="<?= e($instagramUrl) ?>" target="_blank" rel="noopener" data-rv="print" style="--i:3">
        <?= icon('instagram') ?>
        <strong>Mais cortes no Instagram</strong>
        <span><?= e($instagramUser) ?> <?= icon('arrow-right') ?></span>
      </a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="voices" id="depoimentos">
  <div class="wrap">
    <div class="voices-head">
      <h2>O que dizem nossos clientes</h2>
      <div class="voices-nav">
        <button class="vbtn" type="button" id="vPrev" aria-label="Depoimento anterior"><?= icon('chevron-left') ?></button>
        <span class="count" id="vCount">1 / <?= count($depoimentos) ?></span>
        <button class="vbtn" type="button" id="vNext" aria-label="Próximo depoimento"><?= icon('chevron-right') ?></button>
      </div>
    </div>
    <div class="voices-track" id="voicesTrack" tabindex="0" aria-label="Depoimentos de clientes">
      <?php foreach ($depoimentos as $d): ?>
      <blockquote class="quote">
        <div class="stars" role="img" aria-label="Nota <?= (int) $d['nota'] ?> de 5">
          <?php for ($n = 1; $n <= 5; $n++): ?><?= icon('star', $n <= $d['nota'] ? '' : 'off') ?><?php endfor; ?>
        </div>
        <p>&ldquo;<?= e($d['texto']) ?>&rdquo;</p>
        <footer><?= e($d['nome']) ?> · cliente</footer>
      </blockquote>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="close-sec">
  <div class="stripe" aria-hidden="true"></div>
  <div class="wrap close">
    <h2>Pronto para o seu novo visual?</h2>
    <p>Reserve seu horário agora e evite filas de espera.</p>
    <div class="actions center">
      <a href="agendar.php" class="btn btn-lg">Agendar horário <?= icon('arrow-right', 'ic-nudge') ?></a>
      <a href="https://wa.me/<?= e($whatsapp) ?>?text=<?= $mensagemWhats ?>" class="btn btn-lg btn-line" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
    </div>
  </div>
</section>

<section class="visit" id="contato">
  <div class="wrap visit-grid">
    <div class="visit-info">
      <h2>Visite ou entre em contato</h2>

      <ul class="contacts">
        <li><a href="<?= e($mapsBusca) ?>" target="_blank" rel="noopener">
          <?= icon('pin') ?><span><span class="label">Endereço</span><span class="val"><?= e($endereco) ?></span></span>
        </a></li>
        <li><a href="tel:+<?= e(preg_replace('/\D/', '', $telefone)) ?>">
          <?= icon('phone') ?><span><span class="label">Telefone e WhatsApp</span><span class="val"><?= e($telefone) ?></span></span>
        </a></li>
        <?php if ($temInstagram): ?>
        <li><a href="<?= e($instagramUrl) ?>" target="_blank" rel="noopener">
          <?= icon('instagram') ?><span><span class="label">Instagram</span><span class="val"><?= e($instagramUser) ?></span></span>
        </a></li>
        <?php endif; ?>
        <?php if ($emailContato): ?>
        <li><a href="mailto:<?= e($emailContato) ?>">
          <?= icon('arrow-right') ?><span><span class="label">E-mail</span><span class="val"><?= e($emailContato) ?></span></span>
        </a></li>
        <?php endif; ?>
      </ul>

      <div class="hours">
        <h3 class="label">Horário de funcionamento</h3>
        <ol class="hours-list" id="hoursList">
          <?php foreach ($diasOrdem as $dow => $nomeDia): $h = $horarios[$dow]; ?>
          <li data-dow="<?= $dow ?>">
            <span><?= $nomeDia ?></span>
            <span><?= $h ? e(horaCurta($h['ini']) . ' às ' . horaCurta($h['fim'])) : 'Fechado' ?></span>
          </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>

    <div class="visit-map">
      <iframe title="Mapa com a localização da <?= e($nome) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
        src="https://www.google.com/maps?q=<?= urlencode($endereco) ?>&output=embed"></iframe>
      <a href="<?= e($mapsBusca) ?>" class="btn btn-line" target="_blank" rel="noopener"><?= icon('pin') ?> Como chegar</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
