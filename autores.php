<?php
date_default_timezone_set('America/Sao_Paulo');
session_start();
require_once 'config/conexao.php';
require_once 'includes/funcoes.php';

// ============================================================
//  BUSCA AUTORES COM ESTATÍSTICAS
// ============================================================
$autores = $pdo->query("
    SELECT
        cl.ID_Cliente,
        cl.Nome_Cliente,
        cl.Bio_Cliente,
        cl.Foto_Cliente,
        cl.Data_Cadastro,
        COUNT(DISTINCT o.Id_Obras)                          AS total_obras,
        COALESCE(AVG(a.Nota_avaliacoes), 0)                 AS media_nota,
        COUNT(DISTINCT a.Id_Avaliacoes)                     AS total_avaliacoes,
        GROUP_CONCAT(DISTINCT c.Nome_Categoria ORDER BY c.Nome_Categoria SEPARATOR ', ')
                                                            AS categorias
    FROM clientes cl
    LEFT JOIN obras o      ON o.Fk_IdUsuario  = cl.ID_Cliente
    LEFT JOIN avaliacoes a ON a.Fk_IdObra     = o.Id_Obras
    LEFT JOIN categorias c ON c.Id_Categoria  = o.Fk_IdCategoria
    GROUP BY cl.ID_Cliente
    ORDER BY total_obras DESC, cl.Nome_Cliente ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Autores – Letraria</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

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
  <div class="section-label">Comunidade</div>
  <h1 class="section-title">Autores</h1>
  <p class="section-sub" style="margin-bottom:2rem;">
    Conheça os <?= count($autores) ?> escritor<?= count($autores) !== 1 ? 'es' : '' ?> que publicam na Letraria.
  </p>

  <!-- BUSCA -->
  <div class="autores-busca">
    <span>🔍</span>
    <input type="text" id="campoBusca"
           placeholder="Buscar autor pelo nome..."
           oninput="filtrarAutores(this.value)">
  </div>

  <!-- GRID DE AUTORES -->
  <?php if (empty($autores)): ?>
    <div class="empty-state">
      <div class="empty-icon">✍️</div>
      <p>Nenhum autor cadastrado ainda.</p>
      <a href="cadastro.php" class="btn-primary">Criar minha conta</a>
    </div>

  <?php else: ?>
    <div class="autores-grid" id="autoresGrid">
      <?php foreach ($autores as $autor): ?>
        <a href="perfil.php?id=<?= $autor['ID_Cliente'] ?>"
           class="autor-card"
           data-nome="<?= strtolower(htmlspecialchars($autor['Nome_Cliente'])) ?>">

          <!-- Avatar -->
          <div class="autor-card-avatar">
            <?php if (!empty($autor['Foto_Cliente'])): ?>
              <img src="<?= htmlspecialchars($autor['Foto_Cliente']) ?>"
                   alt="<?= htmlspecialchars($autor['Nome_Cliente']) ?>">
            <?php else: ?>
              <img src="uploads/avatars/generico.jpg" alt="foto_generica">
            <?php endif; ?>
          </div>

          <!-- Info -->
          <div class="autor-card-info">
            <div class="autor-card-nome"><?= htmlspecialchars($autor['Nome_Cliente']) ?></div>

            <?php if (!empty($autor['Bio_Cliente'])): ?>
              <p class="autor-card-bio"><?= htmlspecialchars($autor['Bio_Cliente']) ?></p>
            <?php else: ?>
              <p class="autor-card-bio autor-card-bio-vazia">Sem bio adicionada.</p>
            <?php endif; ?>

            <!-- Categorias que escreve -->
            <?php if (!empty($autor['categorias'])): ?>
              <div class="autor-card-cats">
                <?php foreach (explode(', ', $autor['categorias']) as $cat): ?>
                  <span class="obra-categoria"><?= htmlspecialchars(trim($cat)) ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- Estatísticas -->
          <div class="autor-card-stats">
            <div class="autor-stat">
              <span class="autor-stat-n"><?= (int)$autor['total_obras'] ?></span>
              <span class="autor-stat-l">obra<?= $autor['total_obras'] != 1 ? 's' : '' ?></span>
            </div>
            <div class="autor-stat">
              <span class="autor-stat-n"><?= number_format($autor['media_nota'], 1) ?></span>
              <span class="autor-stat-l">média ⭐</span>
            </div>
            <div class="autor-stat">
              <span class="autor-stat-n"><?= (int)$autor['total_avaliacoes'] ?></span>
              <span class="autor-stat-l">avaliação<?= $autor['total_avaliacoes'] != 1 ? 'ões' : '' ?></span>
            </div>
          </div>

        </a>
      <?php endforeach; ?>
    </div>

    <!-- Estado vazio da busca -->
    <div class="empty-state" id="semResultados" style="display:none;">
      <div class="empty-icon">🔍</div>
      <p>Nenhum autor encontrado com esse nome.</p>
    </div>

  <?php endif; ?>

</div>

<script>
  function filtrarAutores(termo) {
    const grid      = document.getElementById('autoresGrid');
    const semResult = document.getElementById('semResultados');
    const cards     = grid.querySelectorAll('.autor-card');
    const busca     = termo.toLowerCase().trim();
    let visiveis    = 0;

    cards.forEach(card => {
      const nome = card.dataset.nome || '';
      if (!busca || nome.includes(busca)) {
        card.style.display = '';
        visiveis++;
      } else {
        card.style.display = 'none';
      }
    });

    semResult.style.display = visiveis === 0 ? 'block' : 'none';
  }
</script>

</body>
</html>
