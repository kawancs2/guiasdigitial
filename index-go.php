<?php
require_once __DIR__ . '/config.php';
enforceIpNotBlocked();
enforceMobileOnly();

$sessionId = $_COOKIE['visitor_session'] ?? null;
if (!$sessionId) { $sessionId = bin2hex(random_bytes(16)); setcookie('visitor_session', $sessionId, time()+86400, '/'); }
try {
    $pdo = getConnection();
    $ipHash = hash('sha256', getClientIpForBlock());
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $check = $pdo->prepare("SELECT id FROM visitas_anonimas WHERE session_id = ?");
    $check->execute([$sessionId]);
    if ($check->fetch()) {
        $pdo->prepare("UPDATE visitas_anonimas SET ultimo_acesso=NOW(), pagina='index', etapa='inicio' WHERE session_id = ?")->execute([$sessionId]);
    } else {
        $pdo->prepare("INSERT INTO visitas_anonimas (id, session_id, ip_hash, user_agent, pagina, etapa) VALUES (UUID(), ?, ?, ?, 'index', 'inicio')")->execute([$sessionId, $ipHash, $ua]);
    }
    $cc = $pdo->prepare("SELECT id FROM estatisticas_cliques WHERE tipo='visita_index' AND session_id=?");
    $cc->execute([$sessionId]);
    if (!$cc->fetch()) {
        $pdo->prepare("INSERT INTO estatisticas_cliques (tipo, session_id, ip_hash) VALUES ('visita_index', ?, ?)")->execute([$sessionId, $ipHash]);
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Consultar Veículo - IPVA, Multas e CRLV</title>
<link rel="icon" href="assets/go/logo2.svg">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/go/style.css">
</head>
<body>
<div class="div1">
  <div class="div-alto">
    <div class="esquerda">
      <img src="assets/go/1.svg" alt="icone" class="icone-svg">
      <p class="texto-alto">Você está em um site oficial do Governo de Goiás</p>
    </div>
    <div class="links-direita">
      <p>Órgãos do Governo</p><p>Acessibilidade</p><p>Alto contraste</p><p>Mapa do site</p>
    </div>
  </div>
  <div class="div-baixo">
    <div class="menu-bolinha"><span></span><span></span><span></span></div>
    <div class="linha-vertical"></div>
    <img src="assets/go/2.svg" alt="expresso" class="icone-svg2">
    <input type="text" class="input-busca" placeholder="O que você procura hoje?">
    <div class="busca-mobile"><i class="fa fa-search"></i></div>
    <div class="linha-vertical2"></div>
    <div class="notificacao"><i class="fa fa-bell"></i></div>
    <div class="notificacao"><i class="fa fa-user"></i></div>
  </div>
</div>

<div class="div2">
  <p class="breadcrumb">Home / Serviços / Departamento Estadual de Trânsito / <span>Consultar Veículo - IPVA, Multas e CRLV</span></p>
</div>

<div class="div3">
  <div class="seta-bolinha"><i class="fa fa-arrow-left"></i></div>
  <p class="titulo-secao">Consultar Veículo - IPVA, Multas e CRLV</p>
</div>

<div class="div4">
  <form id="consultaForm" onsubmit="return submeter(event)">
    <div class="card-direita">
      <h3>Insira a Placa e o Renavam do veículo para realizar a consulta</h3>
      <br>
      <label for="placa">Placa</label>
      <input type="text" id="placa" name="placa" maxlength="7" required oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')">
      <br>
      <label for="renavam">Renavam</label>
      <input type="text" id="renavam" name="renavam" maxlength="11" required oninput="this.value=this.value.replace(/[^0-9]/g,'')">
      <br><br><br>
      <button type="submit" class="btn-consultar">Consultar</button>
    </div>
  </form>
  <div id="modalAguarde" class="modal-overlay" style="display:none">
    <div class="modal-box"><p>Aguarde, consultando dados...</p></div>
  </div>
  <img src="assets/go/lupa.JPG" alt="Lupa" class="lupa-img">
  <div class="texto-direito">
    <p>Preencha os campos ao lado <br>para consultar: dados do veículo, <br>débitos, licenciamento, multas, <br>bloqueios e restrições.</p>
  </div>
</div>
<br>

<div class="div5">
  <div class="div5-conteudo">
    <div class="logos-esquerda">
      <img src="assets/go/logo2.svg" alt="Governo GO" class="logo-go">
      <div class="divisor"></div>
      <img src="assets/go/expresso2.svg" alt="Expresso" class="logo-expresso">
    </div>
    <div class="lado-direito">
      <div class="coluna redes">
        <p class="titulo-coluna">Redes sociais</p>
        <div class="icones">
          <svg width="38" height="38" viewBox="0 0 38 38"><rect width="38" height="38" rx="19" fill-opacity=".1" fill="#fff"/><circle cx="19" cy="19" r="4.5" fill="none" stroke="#fff" stroke-width="1.7"/><circle cx="24" cy="14" r="1.1" fill="#fff"/></svg>
          <svg width="38" height="38" viewBox="0 0 38 38"><rect width="38" height="38" rx="19" fill-opacity=".1" fill="#fff"/><path d="M20.6 19.3h3.5l.6-3.6h-4.1v-2c0-1.5.5-2.8 1.9-2.8h2.2V7.7c-.4 0-1.2-.2-2.8-.2-3.3 0-5.2 1.7-5.2 5.7v2.4h-3.4v3.6h3.4v9.9c.7.1 1.3.2 2 .2.6 0 1.2-.1 1.9-.1z" fill="#fff"/></svg>
        </div>
      </div>
      <div class="coluna apps">
        <p class="titulo-coluna">Baixe nosso app</p>
        <div class="icones-lojas">
          <img src="assets/go/apple.svg" alt="App Store" class="icone-loja">
          <img src="assets/go/play.svg" alt="Google Play" class="icone-loja">
        </div>
      </div>
    </div>
  </div>
  <br>
  <div class="linha-inferior"></div>
  <div class="botoes-rodape">
    <button class="botao-rodape">Elogio / Simplifique</button>
    <button class="botao-rodape">Reclamação / Denúncia</button>
    <button class="botao-rodape">Pedido de Informação Pública / Pessoal</button>
  </div>
  <div class="linha-inferior"></div>
  <br>
  <div class="rodape-final">
    <img src="assets/go/logo3.svg" alt="Logo Governo de Goiás" class="logo-final">
    <p>© 2025 Governo de Goiás - V9.1.12</p>
  </div>
</div>

<script>
function submeter(e){ e.preventDefault();
  var p=document.getElementById('placa').value.trim(); var r=document.getElementById('renavam').value.trim();
  if(!p||!r) return false;
  document.getElementById('modalAguarde').style.display='flex';
  setTimeout(function(){ window.location.href='resultado-go.php?placa='+encodeURIComponent(p)+'&renavam='+encodeURIComponent(r); }, 1500);
  return false;
}
</script>
</body>
</html>
