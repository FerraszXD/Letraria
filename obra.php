<?php
date_default_timezone_set('America/Sao_Paulo');
session_start();
require_once 'config/conexao.php';
require_once 'includes/funcoes.php';

$usuario_id = $_SESSION['usuario_id'] ?? null;
$obra_id    = (int)($_GET['id'] ?? 0);

if (!$obra_id) {
  header('Location: obras.php');
  exit;
}

// ============================================================
//  BUSCA A OBRA
// ============================================================
$stmt = $pdo->prepare("
    SELECT o.*, c.Nome_Categoria AS Categoria, cl.Nome_Cliente AS Autor,
           cl.ID_Cliente AS Autor_Id, cl.Foto_Cliente AS Autor_Foto,
           cl.Bio_Cliente AS Autor_Bio
    FROM obras o
    JOIN clientes cl       ON cl.ID_Cliente = o.Fk_IdUsuario
    LEFT JOIN categorias c ON c.Id_Categoria = o.Fk_IdCategoria
    WHERE o.Id_Obras = ?
    LIMIT 1
");
$stmt->execute([$obra_id]);
$obra = $stmt->fetch();

if (!$obra) {
  header('Location: obras.php');
  exit;
}

// ============================================================
//  BUSCA AVALIAÇÕES
// ============================================================
$stmt = $pdo->prepare("
    SELECT a.*, cl.Nome_Cliente AS Avaliador
    FROM avaliacoes a
    JOIN clientes cl ON cl.ID_Cliente = a.Fk_IdUsuario
    WHERE a.Fk_IdObra = ?
    ORDER BY a.Id_Avaliacoes DESC
");
$stmt->execute([$obra_id]);
$avaliacoes = $stmt->fetchAll();

$media_nota   = count($avaliacoes) > 0
  ? array_sum(array_column($avaliacoes, 'Nota_avaliacoes')) / count($avaliacoes)
  : 0;

// Verifica se usuário já avaliou
$ja_avaliou = false;
$avaliacao_usuario = null;
if ($usuario_id) {
  foreach ($avaliacoes as $av) {
    if ($av['Fk_IdUsuario'] == $usuario_id) {
      $ja_avaliou = true;
      $avaliacao_usuario = $av;
      break;
    }
  }
}

// Verifica se é favorito
$e_favorito = false;
if ($usuario_id) {
  $stmt = $pdo->prepare("SELECT Id_favoritos FROM favoritos WHERE Fk_IdCliente = ? AND Fk_IdObra = ? LIMIT 1");
  $stmt->execute([$usuario_id, $obra_id]);
  $e_favorito = (bool)$stmt->fetch();
}

// ============================================================
//  AÇÕES: FAVORITAR / AVALIAR
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $usuario_id) {

  // Favoritar / Desfavoritar
  if (isset($_POST['acao_favorito'])) {
    if ($e_favorito) {
      $pdo->prepare("DELETE FROM favoritos WHERE Fk_IdCliente = ? AND Fk_IdObra = ?")
        ->execute([$usuario_id, $obra_id]);
    } else {
      $pdo->prepare("INSERT INTO favoritos (Fk_IdCliente, Fk_IdObra) VALUES (?, ?)")
        ->execute([$usuario_id, $obra_id]);
    }
    header("Location: obra.php?id=$obra_id");
    exit;
  }

  // Avaliar
  if (isset($_POST['acao_avaliar']) && !$ja_avaliou) {
    $nota       = (int)($_POST['nota'] ?? 0);
    $comentario = trim($_POST['comentario'] ?? '');
    if ($nota >= 1 && $nota <= 5) {
      $pdo->prepare("
                INSERT INTO avaliacoes (Fk_IdUsuario, Fk_IdObra, Nota_avaliacoes, Comentario_Avaliacoes,Data_Avaliacao)
                VALUES (?, ?, ?, ?, NOW())
            ")->execute([$usuario_id, $obra_id, $nota, $comentario ?: null]);
      header("Location: obra.php?id=$obra_id");
      exit;
    }
  }
}

// estrelas() e tempo_relativo() vêm de includes/funcoes.php

$e_autor = $usuario_id && $usuario_id == $obra['Autor_Id'];
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($obra['Titulo_Obras']) ?> – Letraria</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>

  <!-- NAV -->
  <nav>
    <a href="index.php" class="nav-logo">Letr<span>a</span>ria</a>
    <div class="nav-links">
      <a href="obras.php">Obras</a>
      <?php if ($usuario_id): ?>
        <a href="publicar.php" class="btn-nav"> Publicar</a>
        <a href="perfil.php">Meu perfil</a>
      <?php else: ?>
        <a href="login.php">Entrar</a>
        <a href="cadastro.php" class="btn-nav">Criar conta</a>
      <?php endif; ?>
    </div>
  </nav>

  <div class="perfil-wrapper">

    <?php if (isset($_GET['publicada'])): ?>
      <div class="alert alert-success" style="margin-bottom:1.5rem;">
        ✅ Obra publicada com sucesso! Agora ela está disponível para todos os leitores.
      </div>
    <?php endif; ?>

    <div class="obra-layout">

      <!-- CONTEÚDO PRINCIPAL -->
      <div class="obra-main">

        <!-- Cabeçalho da obra -->
        <div class="obra-header">
          <span class="obra-categoria"><?= htmlspecialchars($obra['Categoria'] ?? '—') ?></span>
          <h1 class="obra-titulo-grande"><?= htmlspecialchars($obra['Titulo_Obras']) ?></h1>

          <?php if (!empty($obra['Descricao_Obras'])): ?>
            <p class="obra-sinopse"><?= htmlspecialchars($obra['Descricao_Obras']) ?></p>
          <?php endif; ?>

          <div class="obra-meta-linha">
            <span>📅 <?= tempo_relativo($obra['Data_obras']) ?></span>
            <span>⭐ <?= number_format($media_nota, 1) ?>/5
              (<?= count($avaliacoes) ?> avaliação<?= count($avaliacoes) !== 1 ? 'ões' : '' ?>)
            </span>
          </div>

          <!-- Ações do autor -->
          <?php if ($e_autor): ?>
            <div class="obra-acoes-autor">
              <a href="editar-obra.php?id=<?= $obra_id ?>" class="btn-editar">✏️ Editar obra</a>
              <a href="excluir-obra.php?id=<?= $obra_id ?>"
                class="btn-obra-acao danger"
                style="padding:9px 18px; border-radius:50px;"
                onclick="return confirm('Tem certeza que deseja excluir esta obra?')">
                🗑️ Excluir
              </a>
            </div>
          <?php endif; ?>
        </div>

        <!-- Conteúdo da obra -->
        <div class="obra-conteudo">
          <?= nl2br(htmlspecialchars($obra['Conteudo_Obras'])) ?>
        </div>

        <!-- AVALIAÇÕES -->
        <div class="avaliacoes-section">
          <h2 class="avaliacoes-titulo">Avaliações <span>(<?= count($avaliacoes) ?>)</span></h2>

          <!-- Formulário de avaliação -->
          <?php if ($usuario_id && !$e_autor && !$ja_avaliou): ?>
            <form action="obra.php?id=<?= $obra_id ?>" method="POST" class="form-avaliar">
              <div class="stars-input">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                  <input type="radio" name="nota" id="star<?= $i ?>" value="<?= $i ?>" required>
                  <label for="star<?= $i ?>">★</label>
                <?php endfor; ?>
              </div>
              <div class="form-group" style="margin-top:1rem;">
                <textarea name="comentario"
                  placeholder="Escreva um comentário (opcional)..."
                  style="min-height:80px;"></textarea>
              </div>
              <button type="submit" name="acao_avaliar" class="form-submit" style="width:auto; padding:10px 28px;">
                Enviar avaliação
              </button>
            </form>

          <?php elseif ($ja_avaliou): ?>
            <div class="alert alert-success" style="margin-bottom:1.5rem;">
              ✅ Você já avaliou esta obra com <?= $avaliacao_usuario['Nota_avaliacoes'] ?> estrela<?= $avaliacao_usuario['Nota_avaliacoes'] > 1 ? 's' : '' ?>.
            </div>

          <?php elseif (!$usuario_id): ?>
            <div class="alert" style="background:var(--bg2); border:1px solid var(--border); margin-bottom:1.5rem; font-size:.88rem;">
              <a href="login.php" style="color:var(--accent); font-weight:500;">Entre na sua conta</a> para avaliar esta obra.
            </div>
          <?php endif; ?>

          <!-- Lista de avaliações -->
          <?php if (empty($avaliacoes)): ?>
            <div class="empty-state" style="padding:2rem;">
              <div class="empty-icon">💬</div>
              <p>Nenhuma avaliação ainda. Seja o primeiro!</p>
            </div>
          <?php else: ?>
            <div class="avaliacoes-lista">
              <?php foreach ($avaliacoes as $av): ?>
                <div class="avaliacao-card">
                  <div class="avaliacao-header">
                    <strong><?= htmlspecialchars($av['Avaliador']) ?></strong>
                    <span class="avaliacao-estrelas"><?= estrelas((float)$av['Nota_avaliacoes']) ?></span>
                    <span class="avaliacao-data"><?= tempo_relativo($av['Data_Avaliacao']) ?></span>
                  </div>
                  <?php if (!empty($av['Comentario_Avaliacoes'])): ?>
                    <p class="avaliacao-comentario"><?= htmlspecialchars($av['Comentario_Avaliacoes']) ?></p>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

      </div>

      <!-- SIDEBAR -->
      <div class="obra-sidebar">

        <!-- Capa -->
        <?php if (!empty($obra['Capa_Obras'])): ?>
          <div class="obra-capa-grande">
            <img src="<?= htmlspecialchars($obra['Capa_Obras']) ?>" alt="Capa">
          </div>
        <?php endif; ?>

        <!-- Favoritar -->
        <?php if ($usuario_id && !$e_autor): ?>
          <form action="obra.php?id=<?= $obra_id ?>" method="POST">
            <button type="submit" name="acao_favorito"
              class="btn-favoritar <?= $e_favorito ? 'favoritado' : '' ?>">
              <?= $e_favorito ? '❤️ Favoritado' : '🤍 Favoritar' ?>
            </button>
          </form>
        <?php endif; ?>

        <!-- Info do autor -->
        <div class="sidebar-card">
          <div class="sidebar-card-title"> Sobre o autor</div>
          <div class="autor-info">
            <div class="autor-avatar">
              <?php if (!empty($obra['Autor_Foto'])): ?>
                <img src="<?= htmlspecialchars($obra['Autor_Foto']) ?>" alt="">
              <?php else: ?>
                <img src="uploads/avatars/generico.jpg" alt="foto_generica">
              <?php endif; ?>
            </div>
            <div>
              <div class="autor-nome">
                <a href="perfil.php?id=<?= $obra['Autor_Id'] ?>" style="color:var(--ink);text-decoration:none;">
                  <?= htmlspecialchars($obra['Autor']) ?>
                </a>
              </div>
              <?php if (!empty($obra['Autor_Bio'])): ?>
                <div class="autor-bio"><?= htmlspecialchars($obra['Autor_Bio']) ?></div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Mais obras -->
        <div class="sidebar-card">
          <div class="sidebar-card-title"> Mais obras desta categoria</div>
          <?php
          $stmt = $pdo->prepare("
            SELECT Id_Obras, Titulo_Obras
            FROM obras
            WHERE Fk_IdCategoria = ? AND Id_Obras != ?
            ORDER BY Data_Obras DESC
            LIMIT 4
        ");
          $stmt->execute([$obra['Fk_IdCategoria'], $obra_id]);
          $mais_obras = $stmt->fetchAll();
          ?>
          <?php if (empty($mais_obras)): ?>
            <p style="font-size:.82rem; color:var(--ink3);">Nenhuma outra obra nesta categoria.</p>
          <?php else: ?>
            <ul class="mais-obras-lista">
              <?php foreach ($mais_obras as $mo): ?>
                <li><a href="obra.php?id=<?= $mo['Id_Obras'] ?>"><?= htmlspecialchars($mo['Titulo_Obras']) ?></a></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

      </div>
    </div>
  </div>

</body>

</html>