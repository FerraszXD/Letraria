<?php
date_default_timezone_set('America/Sao_Paulo');
session_start();
require_once 'config/conexao.php';
require_once 'includes/funcoes.php';

// ============================================================
//  FILTRO DE CATEGORIA E CONTAGEM DE OBRAS
// ============================================================
$categoria_selecionada = isset($_GET['categoria']) ? (int)$_GET['categoria'] : 0;
$total_obras = $pdo->query("SELECT COUNT(*) FROM obras")->fetchColumn();

// ============================================================
//  BUSCA CATEGORIAS (para montar os filtros)
// ============================================================
$categorias = $pdo->query("
    SELECT c.Id_Categoria, c.Nome_Categoria,
           COUNT(o.Id_Obras) AS Total_Obras
    FROM categorias c
    LEFT JOIN obras o ON o.Fk_IdCategoria = c.Id_Categoria
    GROUP BY c.Id_Categoria
    ORDER BY c.Nome_Categoria ASC
")->fetchAll();

// ============================================================
//  BUSCA OBRAS (com filtro opcional por categoria)
// ============================================================
if ($categoria_selecionada > 0) {
    $stmt = $pdo->prepare("
        SELECT o.Id_Obras, o.Titulo_Obras, o.Descricao_Obras,
               o.Capa_Obras, o.Data_Obras,
               c.Nome_Categoria AS Categoria,
               cl.Nome_Cliente AS Autor,
               COALESCE(AVG(a.Nota_avaliacoes), 0) AS Media_Nota,
               COUNT(DISTINCT a.Id_Avaliacoes)      AS Total_Avaliacoes
        FROM obras o
        JOIN clientes cl        ON cl.ID_Cliente = o.Fk_IdUsuario
        LEFT JOIN categorias c  ON c.Id_Categoria = o.Fk_IdCategoria
        LEFT JOIN avaliacoes a  ON a.Fk_IdObra = o.Id_Obras
        WHERE o.Fk_IdCategoria = ?
        GROUP BY o.Id_Obras
        ORDER BY o.Data_Obras DESC
    ");
    $stmt->execute([$categoria_selecionada]);
} else {
    $stmt = $pdo->query("
        SELECT o.Id_Obras, o.Titulo_Obras, o.Descricao_Obras,
               o.Capa_Obras, o.Data_Obras,
               c.Nome_Categoria AS Categoria,
               cl.Nome_Cliente AS Autor,
               COALESCE(AVG(a.Nota_avaliacoes), 0) AS Media_Nota,
               COUNT(DISTINCT a.Id_Avaliacoes)      AS Total_Avaliacoes
        FROM obras o
        JOIN clientes cl        ON cl.ID_Cliente = o.Fk_IdUsuario
        LEFT JOIN categorias c  ON c.Id_Categoria = o.Fk_IdCategoria
        LEFT JOIN avaliacoes a  ON a.Fk_IdObra = o.Id_Obras
        GROUP BY o.Id_Obras
        ORDER BY o.Data_Obras DESC
    ");
}
$obras = $stmt->fetchAll();

// estrelas() vem de includes/funcoes.php

$nome_categoria_atual = '';
if ($categoria_selecionada > 0) {
    foreach ($categorias as $cat) {
        if ($cat['Id_Categoria'] == $categoria_selecionada) {
            $nome_categoria_atual = $cat['Nome_Categoria'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Obras – Letraria</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAV -->
<nav>
  <a href="index.php" class="nav-logo">Letr<span>a</span>ria</a>
  <div class="nav-links">
    <a href="obras.php">Obras</a>
    <a href="autores.php">Autores</a>
    <?php if (!empty($_SESSION['usuario_id'])): ?>
      <a href="perfil.php">Meu perfil</a>
      <a href="publicar.php" class="btn-nav"> Publicar</a>
    <?php else: ?>
      <a href="login.php">Entrar</a>
      <a href="cadastro.php" class="btn-nav">Criar conta</a>
    <?php endif; ?>
  </div>
</nav>

<div class="perfil-wrapper">

  <!-- CABEÇALHO -->
  <div class="section-label">Explorar</div>
  <h1 class="section-title">
    <?= $categoria_selecionada > 0
        ? htmlspecialchars($nome_categoria_atual)
        : 'Todas as obras' ?>
  </h1>
  <p class="section-sub" style="margin-bottom: 2rem;">
    <span id="totalObrasEncontradas"><?= count($obras) ?> obra<?= count($obras) !== 1 ? 's' : '' ?> encontrada<?= count($obras) !== 1 ? 's' : '' ?></span>
  </p>

  <!-- FILTROS POR CATEGORIA -->
  <div class="cats-grid" style="margin-bottom: 2.5rem;">
    <a class="cat-pill <?= $categoria_selecionada === 0 ? 'cat-pill-ativa' : '' ?>"
       href="obras.php">
       Todas <span class="cat-count"><?= $total_obras ?></span>
    </a>
    <?php foreach ($categorias as $cat): ?>
      <a class="cat-pill <?= $categoria_selecionada === (int)$cat['Id_Categoria'] ? 'cat-pill-ativa' : '' ?>"
         href="obras.php?categoria=<?= $cat['Id_Categoria'] ?>">
        <?= htmlspecialchars($cat['Nome_Categoria']) ?>
        <span class="cat-count"><?= $cat['Total_Obras'] ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- BUSCA -->
  <div class="obras-busca">
    <span>🔍</span>
    <input type="text" id="campoBuscaObras"
           placeholder="Buscar obra pelo título ou autor..."
           oninput="filtrarObras(this.value)">
  </div>

  <!-- GRADE DE OBRAS -->
  <?php if (empty($obras)): ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <p>Nenhuma obra encontrada nesta categoria ainda.<br>Que tal ser o primeiro a publicar?</p>
      <a href="publicar.php" class="btn-primary">✍️ Publicar obra</a>
    </div>

  <?php else: ?>
    <div class="obras-grid" id="obrasGrid">
      <?php $cores = ['capa-1','capa-2','capa-3','capa-4']; ?>
      <?php foreach ($obras as $i => $obra): ?>
        <a href="obra.php?id=<?= $obra['Id_Obras'] ?>" class="obra-card"
           data-busca="<?= htmlspecialchars($obra['Titulo_Obras'] . ' ' . $obra['Autor']) ?>">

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
            <div class="obra-autor">por <?= htmlspecialchars($obra['Autor']) ?></div>
            <div class="obra-meta">
              <span class="obra-categoria"><?= htmlspecialchars($obra['Categoria'] ?? '—') ?></span>
              <span class="obra-estrelas" title="<?= number_format($obra['Media_Nota'], 1) ?>/5">
                <?= $obra['Total_Avaliacoes'] > 0
                    ? estrelas((float)$obra['Media_Nota'])
                    : '<span style="color:var(--ink3);font-size:.7rem;">sem avaliações</span>' ?>
              </span>
            </div>
          </div>

        </a>
      <?php endforeach; ?>
    </div>

    <div class="empty-state" id="semResultadosObras" style="display:none;">
      <div class="empty-icon">🔍</div>
      <p>Nenhuma obra encontrada com esse título ou autor.</p>
    </div>
  <?php endif; ?>

</div>

<script>
  function filtrarObras(termo) {
    const grid = document.getElementById('obrasGrid');
    const semResultados = document.getElementById('semResultadosObras');
    const total = document.getElementById('totalObrasEncontradas');
    const busca = termo.toLocaleLowerCase('pt-BR').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
    const cards = grid.querySelectorAll('.obra-card');
    let visiveis = 0;

    cards.forEach(card => {
      const texto = (card.dataset.busca || '')
        .toLocaleLowerCase('pt-BR')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');
      const corresponde = !busca || texto.includes(busca);
      card.style.display = corresponde ? '' : 'none';
      if (corresponde) visiveis++;
    });

    total.textContent = visiveis + ' obra' + (visiveis !== 1 ? 's' : '')
      + ' encontrada' + (visiveis !== 1 ? 's' : '');
    semResultados.style.display = visiveis === 0 ? 'block' : 'none';
  }
</script>

</body>
</html>
