<?php
date_default_timezone_set('America/Sao_Paulo');
session_start();
require_once 'config/conexao.php';
require_once 'includes/funcoes.php';

// ── Estatísticas reais ───────────────────────────────────────
$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM obras)                          AS total_obras,
        (SELECT COUNT(*) FROM clientes)                       AS total_autores,
        (SELECT COUNT(*) FROM categorias)                     AS total_categorias
")->fetch();

// ── 4 obras mais recentes para o destaque ───────────────────
$obras_destaque = $pdo->query("
    SELECT o.Id_Obras, o.Titulo_Obras, o.Capa_Obras,
           c.Nome_Categoria AS Categoria,
           cl.Nome_Cliente  AS Autor,
           COALESCE(AVG(a.Nota_avaliacoes), 0) AS Media_Nota,
           COUNT(DISTINCT a.Id_Avaliacoes)      AS Total_Aval
    FROM obras o
    JOIN clientes cl        ON cl.ID_Cliente    = o.Fk_IdUsuario
    LEFT JOIN categorias c  ON c.Id_Categoria   = o.Fk_IdCategoria
    LEFT JOIN avaliacoes a  ON a.Fk_IdObra      = o.Id_Obras
    GROUP BY o.Id_Obras
    ORDER BY o.Data_Obras DESC
    LIMIT 4
")->fetchAll();

// ── Categorias com contagem ──────────────────────────────────
$categorias = $pdo->query("
    SELECT c.Id_Categoria, c.Nome_Categoria,
           COUNT(o.Id_Obras) AS Total
    FROM categorias c
    LEFT JOIN obras o ON o.Fk_IdCategoria = c.Id_Categoria
    GROUP BY c.Id_Categoria
    ORDER BY Total DESC
")->fetchAll();

// ── 3 obras para os livros do hero ──────────────────────────
$livros_hero = $pdo->query("
    SELECT o.Titulo_Obras, cl.Nome_Cliente AS Autor
    FROM obras o
    JOIN clientes cl ON cl.ID_Cliente = o.Fk_IdUsuario
    ORDER BY RAND()
    LIMIT 3
")->fetchAll();

// emojis por categoria via emoji_categoria() de includes/funcoes.php

// estrelas() e emoji_categoria() vêm de includes/funcoes.php

$cores = ['capa-1', 'capa-2', 'capa-3', 'capa-4'];
$cores_livro = ['book-1', 'book-2', 'book-3'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Letraria – Publique sua história</title>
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

<!-- HERO -->
<section class="hero">
  <div class="hero-text">
    <span class="hero-eyebrow">Plataforma de autopublicação literária</span>
    <h1>Sua história<br>merece ser <em>lida.</em></h1>
    <p class="hero-desc">A Letraria é o espaço onde escritores amadores publicam seus contos, romances e poesias — e leitores descobrem novos talentos brasileiros.</p>
    <div class="hero-cta">
      <a href="publicar.php " class="btn-primary"> Começar a escrever</a>
      <a href="obras.php" class="btn-secondary"> Explorar obras</a>
    </div>
    <div class="hero-stats">
      <div>
        <div class="stat-n"><?= $stats['total_obras'] ?></div>
        <div class="stat-l">Obras publicadas</div>
      </div>
      <div>
        <div class="stat-n"><?= $stats['total_autores'] ?></div>
        <div class="stat-l">Autores ativos</div>
      </div>
      <div>
        <div class="stat-n"><?= $stats['total_categorias'] ?></div>
        <div class="stat-l">Gêneros literários</div>
      </div>
    </div>
  </div>

  <!-- Livros do hero puxados do banco -->
  <div class="hero-visual">
    <span class="floating-quote fq1">"</span>
    <span class="floating-quote fq2">"</span>
    <div class="book-stack">
      <?php foreach ($livros_hero as $i => $livro): ?>
        <div class="book <?= $cores_livro[$i] ?>">
          <div class="book-spine"></div>
          <div class="book-deco"></div>
          <div class="book-title"><?= htmlspecialchars($livro['Titulo_Obras']) ?></div>
          <div class="book-author"><?= htmlspecialchars($livro['Autor']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- COMO FUNCIONA -->
<section class="how" id="como">
  <div class="section-label">Como funciona</div>
  <div class="section-title">Simples do começo ao fim</div>
  <p class="section-sub">Em três passos você já está publicando para leitores de todo o Brasil.</p>
  <div class="how-grid">
    <div class="how-card"><div class="how-num">1</div><div class="how-icon">👤</div><h3>Crie sua conta</h3><p>Cadastro rápido com nome, e-mail e senha. Em segundos você tem seu perfil de autor na plataforma.</p></div>
    <div class="how-card"><div class="how-num">2</div><div class="how-icon">📝</div><h3>Publique sua obra</h3><p>Escreva ou cole seu texto, adicione título, descrição, gênero e uma capa. Sua obra fica disponível imediatamente.</p></div>
    <div class="how-card"><div class="how-num">3</div><div class="how-icon">🌟</div><h3>Receba feedback</h3><p>Leitores avaliam, comentam e favoritam suas obras. Construa sua audiência e aprimore sua escrita.</p></div>
  </div>
</section>

<!-- OBRAS EM DESTAQUE -->
<section id="obras">
  <div class="section-label">Em destaque</div>
  <div class="section-title">Obras recentes</div>
  <p class="section-sub">Descubra o que os autores da Letraria estão publicando agora.</p>
  <div class="obras-grid">
    <?php foreach ($obras_destaque as $i => $obra): ?>
      <a href="obra.php?id=<?= $obra['Id_Obras'] ?>" class="obra-card">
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
            <span class="obra-estrelas">
              <?= $obra['Total_Aval'] > 0
                  ? estrelas((float)$obra['Media_Nota'])
                  : '<span style="color:var(--ink3);font-size:.7rem;">sem avaliações</span>' ?>
            </span>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- CATEGORIAS -->
<section class="cats" id="categorias">
  <div class="section-label">Explorar por gênero</div>
  <div class="section-title">Encontre o que amar</div>
  <p class="section-sub">Do romance à ficção científica, há histórias para todos os gostos.</p>
  <div class="cats-grid">
    <?php foreach ($categorias as $cat): ?>
      <?php $emoji = emoji_categoria($cat['Nome_Categoria']); ?>
      <a class="cat-pill" href="obras.php?categoria=<?= $cat['Id_Categoria'] ?>">
        <?= $emoji ?> <?= htmlspecialchars($cat['Nome_Categoria']) ?>
        <span class="cat-count"><?= $cat['Total'] ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- CTA FINAL -->
<section class="cta-section">
  <div class="section-label">Sua vez</div>
  <h2 class="section-title">Toda grande obra<br>começa com uma primeira linha.</h2>
  <p class="section-sub">Junte-se a centenas de escritores que já encontraram seus leitores na Letraria.</p>
  <a href="perfil.php" class="btn-primary" style="font-size:1rem; padding: 16px 36px;"> Criar minha conta grátis</a>
</section>

<!-- FOOTER -->
<footer>
  <a href="index.php" class="nav-logo" style="color:#C8941A;">Letr<span style="color:#8B3A2A;">a</span>ria</a>
  <div class="footer-links">
    <a href="termos.php">Sobre</a>
    <a href="termos.php">Termos de uso</a>
    <a href="termos.php">Privacidade</a>
    <a href="termos.php">Contato</a>
  </div>
  <p>© 2026 Letraria — Trabalho de Conclusão de Curso</p>
</footer>

</body>
</html>
