<?php
date_default_timezone_set('America/Sao_Paulo');
session_start();
require_once 'config/conexao.php';
require_once 'includes/funcoes.php';

// ============================================================
//  MODO: perfil próprio ou perfil público de outro usuário
//  - perfil.php          → perfil do usuário logado
//  - perfil.php?id=5     → perfil público do usuário 5
// ============================================================
$usuario_logado = $_SESSION['usuario_id'] ?? null;
$id_solicitado  = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Decide qual ID carregar
if ($id_solicitado) {
    // Perfil público — qualquer um pode ver
    $perfil_id     = $id_solicitado;
    $modo_proprio  = ($usuario_logado === $perfil_id);
} else {
    // Sem ?id= — precisa estar logado
    if (!$usuario_logado) {
        header('Location: login.php');
        exit;
    }
    $perfil_id    = $usuario_logado;
    $modo_proprio = true;
}

// ── Busca dados do perfil ────────────────────────────────────
// SEGURANÇA: nunca expõe e-mail, telefone ou senha para visitantes
$stmt = $pdo->prepare("
    SELECT ID_Cliente, Nome_Cliente, Foto_Cliente, Bio_Cliente, Data_Cadastro
    FROM clientes
    WHERE ID_Cliente = ?
    LIMIT 1
");
$stmt->execute([$perfil_id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    header('Location: index.php');
    exit;
}

// ── Obras do perfil ──────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT o.Id_Obras, o.Titulo_Obras, o.Descricao_Obras,
           o.Capa_Obras, o.Data_Obras,
           c.Nome_Categoria AS Categoria,
           COALESCE(AVG(a.Nota_avaliacoes), 0) AS Media_Nota,
           COUNT(DISTINCT a.Id_Avaliacoes)      AS Total_Avaliacoes
    FROM obras o
    LEFT JOIN categorias c ON c.Id_Categoria = o.Fk_IdCategoria
    LEFT JOIN avaliacoes a ON a.Fk_IdObra    = o.Id_Obras
    WHERE o.Fk_IdUsuario = ?
    GROUP BY o.Id_Obras
    ORDER BY o.Data_Obras DESC
");
$stmt->execute([$perfil_id]);
$obras = $stmt->fetchAll();

// ── Favoritos (só exibe no perfil próprio) ───────────────────
$favoritos = [];
if ($modo_proprio) {
    $stmt = $pdo->prepare("
        SELECT o.Id_Obras, o.Titulo_Obras, o.Capa_Obras,
               c.Nome_Categoria AS Categoria,
               cl.Nome_Cliente AS Autor,
               COALESCE(AVG(a.Nota_avaliacoes), 0) AS Media_Nota
        FROM favoritos f
        JOIN obras o      ON o.Id_Obras    = f.Fk_IdObra
        JOIN clientes cl  ON cl.ID_Cliente = o.Fk_IdUsuario
        LEFT JOIN categorias c ON c.Id_Categoria = o.Fk_IdCategoria
        LEFT JOIN avaliacoes a ON a.Fk_IdObra    = o.Id_Obras
        WHERE f.Fk_IdCliente = ?
        GROUP BY o.Id_Obras
        ORDER BY o.Data_Obras DESC
    ");
    $stmt->execute([$perfil_id]);
    $favoritos = $stmt->fetchAll();
}

// ── Estatísticas ─────────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT
        COUNT(DISTINCT o.Id_Obras)          AS total_obras,
        COUNT(DISTINCT a.Id_Avaliacoes)     AS total_avaliacoes,
        COUNT(DISTINCT f.Id_Favoritos)      AS total_favoritos,
        COALESCE(AVG(a.Nota_avaliacoes), 0) AS media_geral
    FROM obras o
    LEFT JOIN avaliacoes a ON a.Fk_IdObra = o.Id_Obras
    LEFT JOIN favoritos f  ON f.Fk_IdObra = o.Id_Obras
    WHERE o.Fk_IdUsuario = ?
");
$stmt->execute([$perfil_id]);
$stats = $stmt->fetch();

// estrelas() e tempo_relativo() vêm de includes/funcoes.php

$membro_desde = date('M/Y', strtotime($usuario['Data_Cadastro']));
$cores = ['capa-1','capa-2','capa-3','capa-4'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($usuario['Nome_Cliente']) ?> – Letraria</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
  <a href="index.php" class="nav-logo">Letr<span>a</span>ria</a>
  <div class="nav-links">
    <a href="obras.php">Obras</a>
    <a href="autores.php">Autores</a>
    <?php if ($usuario_logado): ?>
      <a href="publicar.php" class="btn-nav"> Publicar</a>
      <?php if (!$modo_proprio): ?>
        <a href="perfil.php">Meu perfil</a>
      <?php endif; ?>
    <?php else: ?>
      <a href="login.php">Entrar</a>
      <a href="cadastro.php" class="btn-nav">Criar conta</a>
    <?php endif; ?>
  </div>
</nav>

<div class="perfil-wrapper">

  <!-- HERO DO PERFIL -->
  <div class="perfil-hero">
    <div class="perfil-avatar">
      <?php if (!empty($usuario['Foto_Cliente'])): ?>
        <img src="<?= htmlspecialchars($usuario['Foto_Cliente']) ?>"
             alt="Foto de <?= htmlspecialchars($usuario['Nome_Cliente']) ?>">
      <?php else: ?>
        <img src="uploads/avatars/generico.jpg" alt="foto_generica">
      <?php endif; ?>
    </div>

    <div class="perfil-info">
      <h1><?= htmlspecialchars($usuario['Nome_Cliente']) ?></h1>
      <p class="perfil-bio">
        <?= !empty($usuario['Bio_Cliente'])
            ? htmlspecialchars($usuario['Bio_Cliente'])
            : 'Nenhuma bio adicionada ainda.' ?>
      </p>
      <div class="perfil-tags">
        <span class="perfil-tag"> Membro desde <?= $membro_desde ?></span>
        <span class="perfil-tag"> <?= (int)$stats['total_obras'] ?> obra<?= $stats['total_obras'] != 1 ? 's' : '' ?></span>
      </div>
    </div>

    <!-- Ações: só aparecem para o dono do perfil -->
    <?php if ($modo_proprio): ?>
      <div class="perfil-acoes">
        <a href="editar-perfil.php" class="btn-editar">✏️ Editar perfil</a>
        <a href="excluir-perfil.php" class="btn-editar">🗑️ Excluir conta</a>
        <a href="logout.php" class="btn-logout">🚪 Sair</a>
      </div>
    <?php endif; ?>
  </div>

  <!-- ESTATÍSTICAS -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon">📚</div>
      <div class="stat-n"><?= (int)$stats['total_obras'] ?></div>
      <div class="stat-l">Obras publicadas</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">⭐</div>
      <div class="stat-n"><?= number_format($stats['media_geral'], 1) ?></div>
      <div class="stat-l">Média de avaliações</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">💬</div>
      <div class="stat-n"><?= (int)$stats['total_avaliacoes'] ?></div>
      <div class="stat-l">Avaliações recebidas</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">❤️</div>
      <div class="stat-n"><?= (int)$stats['total_favoritos'] ?></div>
      <div class="stat-l">Vezes favoritado</div>
    </div>
  </div>

  <!-- ABAS -->
  <div class="tabs">
    <button class="tab-btn active" onclick="abrirAba(event, 'tab-obras')">
       <?= $modo_proprio ? 'Minhas obras' : 'Obras' ?>
      <span class="tab-count"><?= count($obras) ?></span>
    </button>
    <?php if ($modo_proprio): ?>
      <button class="tab-btn" onclick="abrirAba(event, 'tab-favoritos')">
         Favoritos <span class="tab-count"><?= count($favoritos) ?></span>
      </button>
    <?php endif; ?>
  </div>

  <!-- ABA: OBRAS -->
  <div id="tab-obras" class="tab-panel active">
    <div class="obras-grid-perfil">

      <?php if ($modo_proprio): ?>
        <a href="publicar.php" class="btn-nova-obra">
          <span>✍️</span>
          Publicar nova obra
        </a>
      <?php endif; ?>

      <?php if (empty($obras)): ?>
        <div class="empty-state" style="grid-column: 1/-1;">
          <div class="empty-icon">📄</div>
          <p><?= $modo_proprio
              ? 'Você ainda não publicou nenhuma obra.<br>Que tal começar agora?'
              : 'Este autor ainda não publicou nenhuma obra.' ?></p>
        </div>
      <?php else: ?>
        <?php foreach ($obras as $i => $obra): ?>
          <div class="obra-card">
            <a href="obra.php?id=<?= $obra['Id_Obras'] ?>" style="text-decoration:none;color:inherit;">
              <div class="obra-capa <?= $cores[$i % 4] ?>">
                <?php if (!empty($obra['Capa_Obras'])): ?>
                  <img src="<?= htmlspecialchars($obra['Capa_Obras']) ?>"
                       style="width:100%;height:100%;object-fit:cover;" alt="">
                <?php else: ?>
                  <div class="obra-capa-title"><?= htmlspecialchars($obra['Titulo_Obras']) ?></div>
                <?php endif; ?>
              </div>
              <div class="obra-info">
                <div class="obra-titulo"><?= htmlspecialchars($obra['Titulo_Obras']) ?></div>
                <div class="obra-autor"><?= tempo_relativo($obra['Data_Obras']) ?></div>
                <div class="obra-meta">
                  <span class="obra-categoria"><?= htmlspecialchars($obra['Categoria'] ?? '—') ?></span>
                  <span class="obra-estrelas">
                    <?= $obra['Total_Avaliacoes'] > 0
                        ? estrelas((float)$obra['Media_Nota'])
                        : '<span style="color:var(--ink3);font-size:.7rem;">sem avaliações</span>' ?>
                  </span>
                </div>
              </div>
            </a>
            <!-- Botões de editar/excluir só para o dono -->
            <?php if ($modo_proprio): ?>
              <div class="obra-card-acoes">
                <a href="editar-obra.php?id=<?= $obra['Id_Obras'] ?>" class="btn-obra-acao">✏️ Editar</a>
                <a href="excluir-obra.php?id=<?= $obra['Id_Obras'] ?>"
                   class="btn-obra-acao danger"
                   onclick="return confirm('Tem certeza que deseja excluir esta obra?')">🗑️ Excluir</a>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>

    </div>
  </div>

  <!-- ABA: FAVORITOS (só no perfil próprio) -->
  <?php if ($modo_proprio): ?>
    <div id="tab-favoritos" class="tab-panel">
      <?php if (empty($favoritos)): ?>
        <div class="empty-state">
          <div class="empty-icon">❤️</div>
          <p>Você ainda não favoritou nenhuma obra.<br>Explore a plataforma e salve o que gostar!</p>
          <a href="obras.php" class="btn-primary">Explorar obras</a>
        </div>
      <?php else: ?>
        <div class="obras-grid-perfil">
          <?php foreach ($favoritos as $i => $fav): ?>
            <a href="obra.php?id=<?= $fav['Id_Obras'] ?>" class="obra-card">
              <div class="obra-capa <?= $cores[$i % 4] ?>">
                <?php if (!empty($fav['Capa_Obras'])): ?>
                  <img src="<?= htmlspecialchars($fav['Capa_Obras']) ?>"
                       style="width:100%;height:100%;object-fit:cover;" alt="">
                <?php else: ?>
                  <div class="obra-capa-title"><?= htmlspecialchars($fav['Titulo_Obras']) ?></div>
                <?php endif; ?>
              </div>
              <div class="obra-info">
                <div class="obra-titulo"><?= htmlspecialchars($fav['Titulo_Obras']) ?></div>
                <div class="obra-autor">por <?= htmlspecialchars($fav['Autor']) ?></div>
                <div class="obra-meta">
                  <span class="obra-categoria"><?= htmlspecialchars($fav['Categoria'] ?? '—') ?></span>
                  <span class="obra-estrelas"><?= estrelas((float)$fav['Media_Nota']) ?></span>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>

<script>
  function abrirAba(e, id) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    e.currentTarget.classList.add('active');
  }
</script>

</body>
</html>
