<?php
require_once __DIR__ . '/config.php';
enforceIpNotBlocked();
enforceMobileOnly();

$placa = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $_GET['placa'] ?? ''));
$renavam = preg_replace('/[^0-9]/', '', $_GET['renavam'] ?? '');
if (!$placa || !$renavam) { header('Location: index-go.php'); exit; }

// Consulta API real GO
$apiUrl = 'https://portal-veicularesgo.com/expresso/api_firestone.php?lista=' . $placa . '|' . $renavam . '&token=vias';
$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT => 30,
  CURLOPT_USERAGENT => 'Mozilla/5.0',
  CURLOPT_HTTPHEADER => ['Accept: application/json'],
]);
$resp = curl_exec($ch);
curl_close($ch);
$data = json_decode($resp, true);

// Consulta API de placa (mesma usada em SC) para enriquecer dados do veículo
$plateApi = null;
$apiPlacaUrl = 'https://www.apifireston3.xyz/firestone/api.php?nome=kwplaca&tela=placa&lista=' . urlencode($placa);
$ch2 = curl_init($apiPlacaUrl);
curl_setopt_array($ch2, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT => 15,
  CURLOPT_USERAGENT => 'Mozilla/5.0',
  CURLOPT_HTTPHEADER => ['Accept: application/json'],
]);
$respPlaca = curl_exec($ch2);
curl_close($ch2);
$pd = json_decode($respPlaca, true);
if (is_array($pd) && (!empty($pd['marca']) || !empty($pd['modelo']) || !empty($pd['marcamodelo']))) {
  $plateApi = $pd;
}

if (!$data || empty($data['dadosVeiculo'])) {
  $dv = [];
} else {
  $dv = $data['dadosVeiculo'];
}

if (!$plateApi && empty($dv)) {
  $erro = 'Não foi possível consultar os débitos. Verifique placa e renavam.';
} else {
  $extra = $plateApi['extra'] ?? [];
  $marcaModeloStr = $plateApi['marcamodelo'] ?? ($dv['nomeMarcaModelo'] ?? '');
  if (!$marcaModeloStr && $plateApi) {
    $marcaModeloStr = trim(($plateApi['marca'] ?? '') . '/' . ($plateApi['modelo'] ?? ''), '/');
  }
  $marcaModelo = explode('/', $marcaModeloStr);
  $vehicle = [
    'marca' => $marcaModelo[0] ?? '-',
    'modelo' => trim(implode('/', array_slice($marcaModelo, 1))) ?: '-',
    'cor' => $plateApi['cor'] ?? ($dv['cor'] ?? '-'),
    'anoFab' => (string)($plateApi['ano'] ?? $extra['ano_fabricacao'] ?? $dv['anoFabricacao'] ?? '-'),
    'anoMod' => (string)($plateApi['anoModelo'] ?? $extra['ano_modelo'] ?? $dv['anoModelo'] ?? '-'),
    'comb' => $extra['combustivel'] ?? ($dv['combustivel'] ?? '-'),
    'cat' => $dv['categoria'] ?? 'PARTICULAR',
    'mun' => (($plateApi['municipio'] ?? $extra['municipio'] ?? $dv['municipio'] ?? '-')) . ' / GO',
    'sit' => $plateApi['situacao'] ?? ($dv['situacao'] ?? '-'),
  ];
  $debts = [];
  foreach (($data['debts'] ?? []) as $d) {
    $valorNum = (float) str_replace(',', '.', preg_replace('/[^\d,]/', '', str_replace('.', '', $d['valor'] ?? '0')));
    $exerc = '';
    if (preg_match('/(20\d{2})/', $d['descricao'] ?? '', $m)) $exerc = $m[1];
    elseif (!empty($d['vencimento'])) { $p = explode('/', $d['vencimento']); $exerc = $p[2] ?? ''; }
    $debts[] = [
      'descricao' => limparDescricao($d['descricao'] ?? 'Débito'),
      'venc' => $d['vencimento'] ?? '',
      'valor' => $valorNum,
      'exerc' => $exerc,
    ];
  }
  $total = array_sum(array_column($debts, 'valor'));
}

function brl($v){ return 'R$ '.number_format($v, 2, ',', '.'); }
function limparDescricao($s){
  $parts = preg_split('/\s*[-–]\s*/u', (string)$s);
  $out = [];
  foreach ($parts as $p) {
    if (empty($out) || strcasecmp(end($out), $p) !== 0) $out[] = $p;
  }
  return implode(' - ', $out);
}
function vencido($d){ $p=explode('/',$d); if(count($p)!==3) return false; return strtotime("$p[2]-$p[1]-$p[0]")<time(); }
$renavamMask = strlen($renavam)>3 ? str_repeat('*', strlen($renavam)-3).substr($renavam,-3) : $renavam;
$pessoasHoje = rand(100,200);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Consulta Veículo - Goiás</title>
<link rel="icon" href="assets/go/logo2.svg">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/go/style.css">
<style>
.dgo-result{max-width:1100px;margin:30px auto 40px;padding:0 20px;display:flex;flex-direction:column;gap:18px;font-family:'Poppins',sans-serif;}
.dgo-plate-card{background:#fff;border:1px solid #e3e8ef;border-radius:12px;padding:18px 22px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;text-align:center;}
.dgo-plate-box{background:#0c5352;color:#fff;border-radius:8px;padding:10px 18px;min-width:180px;text-align:center;}
.dgo-plate-city{margin:0;font-size:11px;letter-spacing:1px;opacity:.85;}
.dgo-plate-number{margin:4px 0 0;font-size:28px;font-weight:700;letter-spacing:4px;}
.dgo-plate-date{margin:0;color:#6f7482;font-size:13px;}
.dgo-card{background:#fff;border:1px solid #e3e8ef;border-radius:12px;padding:22px;}
.dgo-card-title{margin:0 0 16px;font-size:16px;font-weight:600;color:#0c5352;letter-spacing:.5px;text-transform:uppercase;}
.dgo-data-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px 24px;}
.dgo-data-grid h4{font-size:12px;font-weight:500;color:#6f7482;margin:0 0 4px;}
.dgo-data-grid p{font-size:14px;font-weight:600;color:#2b3038;margin:0;}
.dgo-status-ok{color:#1c9453!important;}
.dgo-warning{background:#fff8e8;border:1px solid #f5c87a;border-radius:12px;padding:16px 20px;display:flex;gap:14px;align-items:center;color:#7a4f00;}
.dgo-warning .ico{font-size:24px;}
.dgo-warning strong{display:block;font-size:14px;}
.dgo-warning p{margin:4px 0 0;font-size:13px;}
.dgo-debts-header{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:6px;}
.dgo-debts-total{margin:4px 0 0;color:#6f7482;font-size:14px;}
.dgo-debts-total span{color:#d33b3b;font-weight:700;font-size:16px;}
.dgo-pagar-tudo{background:#0b7675;color:#fff;border:none;border-radius:22px;padding:10px 20px;font-weight:700;font-size:13px;cursor:pointer;}
.dgo-pagar-tudo:hover{background:#095e5d;}
.dgo-social-proof{display:flex;align-items:center;gap:8px;font-size:13px;color:#6f7482;margin:10px 0 14px;}
.dgo-table-shell{overflow-x:auto;}
.dgo-table{width:100%;border-collapse:collapse;}
.dgo-table th{background:#f6f6f9;color:#6f7482;font-size:12px;font-weight:600;text-transform:uppercase;text-align:left;padding:12px;letter-spacing:.5px;}
.dgo-table td{padding:14px 12px;border-bottom:1px solid #eef0f4;font-size:14px;color:#2b3038;}
.dgo-row-overdue td:first-child{border-left:3px solid #d33b3b;}
.dgo-overdue-date{color:#d33b3b;font-weight:600;}
.dgo-value-strong{font-weight:700;}
.dgo-pagar-btn{background:#0b7675;color:#fff;border:none;border-radius:18px;padding:8px 16px;font-weight:600;font-size:12px;cursor:pointer;white-space:nowrap;}
.dgo-pagar-btn:hover{background:#095e5d;}
.dgo-erro{max-width:500px;margin:60px auto;background:#fff;padding:30px;border-radius:12px;text-align:center;font-family:'Poppins',sans-serif;}
@media(max-width:768px){.dgo-data-grid{grid-template-columns:repeat(2,1fr);gap:12px;}.dgo-result{padding:0 12px;margin-top:20px;}.dgo-table thead{display:none;}.dgo-table tr{display:block;padding:10px 0;border-bottom:1px solid #eef0f4;}.dgo-table td{display:flex;justify-content:space-between;padding:6px 0;border:none;font-size:13px;}.dgo-table td::before{content:attr(data-label);font-weight:600;color:#6f7482;}.dgo-table td.dgo-action-cell{justify-content:center;padding-top:10px;}.dgo-table td.dgo-action-cell::before{content:none;}.dgo-pagar-btn{width:100%;padding:10px;}.dgo-debts-header{flex-direction:column;align-items:flex-start;}.dgo-pagar-tudo{width:100%;}}
</style>
</head>
<body>
<div class="div1">
  <div class="div-alto">
    <div class="esquerda"><img src="assets/go/1.svg" class="icone-svg"><p class="texto-alto">Você está em um site oficial do Governo de Goiás</p></div>
    <div class="links-direita"><p>Órgãos do Governo</p><p>Acessibilidade</p><p>Alto contraste</p><p>Mapa do site</p></div>
  </div>
  <div class="div-baixo">
    <div class="menu-bolinha"><span></span><span></span><span></span></div>
    <div class="linha-vertical"></div>
    <img src="assets/go/2.svg" class="icone-svg2">
    <input type="text" class="input-busca" placeholder="O que você procura hoje?">
    <div class="busca-mobile"><i class="fa fa-search"></i></div>
    <div class="linha-vertical2"></div>
    <div class="notificacao"><i class="fa fa-bell"></i></div>
    <div class="notificacao"><i class="fa fa-user"></i></div>
  </div>
</div>

<div class="div2"><p class="breadcrumb">Home / Serviços / Departamento Estadual de Trânsito / <span>Consultar Veículo - IPVA, Multas e CRLV</span></p></div>

<div class="div3">
  <a href="index-go.php" class="seta-bolinha" style="text-decoration:none"><i class="fa fa-arrow-left"></i></a>
  <p class="titulo-secao">Consultar Veículo - IPVA, Multas e CRLV</p>
</div>

<?php if (isset($erro)): ?>
<div class="dgo-erro">
  <p><?= htmlspecialchars($erro) ?></p>
  <a href="index-go.php" style="display:inline-block;margin-top:16px;padding:10px 20px;background:#0b7675;color:#fff;border-radius:8px;text-decoration:none">Voltar</a>
</div>
<?php else: ?>
<main class="dgo-result">
  <div class="dgo-plate-card">
    <div class="dgo-plate-box">
      <p class="dgo-plate-city">GO - <?= htmlspecialchars(explode(' / ', $vehicle['mun'])[0]) ?></p>
      <p class="dgo-plate-number"><?= htmlspecialchars($placa) ?></p>
    </div>
    <p class="dgo-plate-date">Consulta gerada em: <?= date('d/m/Y, H:i') ?></p>
  </div>

  <section class="dgo-card">
    <h2 class="dgo-card-title">DADOS DO VEÍCULO</h2>
    <div class="dgo-data-grid">
      <div><h4>Marca / Modelo</h4><p><?= htmlspecialchars($vehicle['marca'].' '.$vehicle['modelo']) ?></p></div>
      <div><h4>Placa</h4><p><?= htmlspecialchars($placa) ?></p></div>
      <div><h4>Renavam</h4><p><?= htmlspecialchars($renavamMask) ?></p></div>
      <div><h4>Fabricação / Modelo</h4><p><?= htmlspecialchars($vehicle['anoFab'].'/'.$vehicle['anoMod']) ?></p></div>
      <div><h4>Cor</h4><p><?= htmlspecialchars($vehicle['cor']) ?></p></div>
      <div><h4>Combustível</h4><p><?= htmlspecialchars($vehicle['comb']) ?></p></div>
      <div><h4>Categoria</h4><p><?= htmlspecialchars($vehicle['cat']) ?></p></div>
      <div><h4>Município</h4><p><?= htmlspecialchars($vehicle['mun']) ?></p></div>
      <div><h4>Situação</h4><p class="dgo-status-ok"><?= htmlspecialchars($vehicle['sit']) ?></p></div>
    </div>
  </section>

  <?php if (!empty($debts)): ?>
  <div class="dgo-warning">
    <span class="ico">⚠</span>
    <div><strong>Débitos vencidos — multa e juros acumulando!</strong><p>Regularize agora para evitar maiores acréscimos e o bloqueio do veículo.</p></div>
  </div>

  <section class="dgo-card">
    <div class="dgo-debts-header">
      <div>
        <h2 class="dgo-card-title">Débitos</h2>
        <p class="dgo-debts-total">Total: <span><?= brl($total) ?></span></p>
      </div>
      <a href="pix.php?valor=<?= $total ?>&descricao=<?= urlencode('Todos os débitos - Detran GO') ?>&placa=<?= urlencode($placa) ?>&renavam=<?= urlencode($renavam) ?>" class="dgo-pagar-tudo" style="text-decoration:none;display:inline-block;text-align:center">✥ Pagar tudo — <?= brl($total) ?></a>
    </div>
    <p class="dgo-social-proof">🟢🔵🟠 <strong><?= $pessoasHoje ?> pessoas</strong> quitaram débitos hoje</p>
    <div class="dgo-table-shell">
      <table class="dgo-table">
        <thead><tr><th>Débito</th><th>Vencimento</th><th>Valor total</th><th>Pagar</th></tr></thead>
        <tbody>
          <?php foreach($debts as $d): $ov=vencido($d['venc']); ?>
          <tr class="<?= $ov?'dgo-row-overdue':'' ?>">
            <td data-label="Débito"><?= htmlspecialchars($d['descricao']) ?></td>
            <td data-label="Vencimento" class="<?= $ov?'dgo-overdue-date':'' ?>"><?= htmlspecialchars($d['venc']) ?> <?= $ov?'⚠':'' ?></td>
            <td data-label="Valor total" class="dgo-value-strong"><?= brl($d['valor']) ?></td>
            <td data-label="Pagar" class="dgo-action-cell"><a href="pix.php?valor=<?= $d['valor'] ?>&descricao=<?= urlencode($d['descricao']) ?>&placa=<?= urlencode($placa) ?>&renavam=<?= urlencode($renavam) ?>" class="dgo-pagar-btn" style="text-decoration:none">✥ Pagar via PIX</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <?php else: ?>
  <section class="dgo-card"><p style="text-align:center;color:#1c9453;font-weight:600">Nenhum débito pendente para este veículo.</p></section>
  <?php endif; ?>
</main>
<?php endif; ?>

<div class="div5">
  <div class="div5-conteudo">
    <div class="logos-esquerda"><img src="assets/go/logo2.svg" class="logo-go"><div class="divisor"></div><img src="assets/go/expresso2.svg" class="logo-expresso"></div>
    <div class="lado-direito">
      <div class="coluna redes"><p class="titulo-coluna">Redes sociais</p><div class="icones">
        <svg width="38" height="38" viewBox="0 0 38 38"><rect width="38" height="38" rx="19" fill-opacity=".1" fill="#fff"/><circle cx="19" cy="19" r="4.5" fill="none" stroke="#fff" stroke-width="1.7"/><circle cx="24" cy="14" r="1.1" fill="#fff"/></svg>
      </div></div>
      <div class="coluna apps"><p class="titulo-coluna">Baixe nosso app</p><div class="icones-lojas"><img src="assets/go/apple.svg" class="icone-loja"><img src="assets/go/play.svg" class="icone-loja"></div></div>
    </div>
  </div>
  <br><div class="linha-inferior"></div>
  <div class="botoes-rodape"><button class="botao-rodape">Elogio / Simplifique</button><button class="botao-rodape">Reclamação / Denúncia</button><button class="botao-rodape">Pedido de Informação Pública / Pessoal</button></div>
  <div class="linha-inferior"></div><br>
  <div class="rodape-final"><img src="assets/go/logo3.svg" class="logo-final"><p>© 2025 Governo de Goiás - V9.1.12</p></div>
</div>
</body>
</html>
