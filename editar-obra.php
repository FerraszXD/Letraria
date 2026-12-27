<?php
session_start();

if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/conexao.php';

$usuario_id = $_SESSION['usuario_id'];
$obra_id    = (int)($_GET['id'] ?? 0);

if (!$obra_id) {
    header('Location: perfil.php');
    exit;
}

// Busca a obra e confirma que pertence ao usuário
$stmt = $pdo->prepare("SELECT * FROM obras WHERE Id_Obras = ? AND Fk_IdUsuario = ? LIMIT 1");
$stmt->execute([$obra_id, $usuario_id]);
$obra = $stmt->fetch();

if (!$obra) {
    header('Location: perfil.php');
    exit;
}

// Busca categorias
$categorias = $pdo->query("SELECT Id_Categoria, Nome_Categoria FROM categorias ORDER BY Nome_Categoria ASC")->fetchAll();

$erro    = '';
$sucesso = '';


//  PROCESSAMENTO

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $titulo    = trim($_POST['titulo']    ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $conteudo  = trim($_POST['conteudo']  ?? '');
    $categoria = (int)($_POST['categoria'] ?? 0);

    if (!$titulo || !$conteudo || !$categoria) {
        $erro = 'Preencha todos os campos obrigatórios.';

    } elseif (strlen($titulo) > 200) {
        $erro = 'O título pode ter no máximo 200 caracteres.';

    } else {

        $capa_path = $obra['Capa_Obras']; // mantém a capa atual por padrão

        // Nova capa enviada
        if (!empty($_FILES['capa']['name'])) {
            $arquivo = $_FILES['capa'];
            $tipo    = mime_content_type($arquivo['tmp_name']);
            $tamanho = $arquivo['size'];
            $ext     = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
            $tipos_validos = ['image/jpeg', 'image/png', 'image/webp'];

            if (!in_array($tipo, $tipos_validos)) {
                $erro = 'Formato de capa inválido. Use JPG, PNG ou WEBP.';

            } elseif ($tamanho > 3 * 1024 * 1024) {
                $erro = 'A capa deve ter no máximo 3MB.';

            } else {
                $dir = __DIR__ . '/uploads/capas/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $nome_arquivo = uniqid('capa_', true) . '.' . $ext;
                if (move_uploaded_file($arquivo['tmp_name'], $dir . $nome_arquivo)) {
                    // Remove capa antiga
                    if (!empty($obra['Capa_Obras']) && file_exists(__DIR__ . '/' . $obra['Capa_Obras'])) {
                        unlink(__DIR__ . '/' . $obra['Capa_Obras']);
                    }
                    $capa_path = 'uploads/capas/' . $nome_arquivo;
                } else {
                    $erro = 'Não foi possível salvar a capa. Tente novamente.';
                }
            }
        }

        // Remover capa
        if (isset($_POST['remover_capa']) && !$erro) {
            if (!empty($obra['Capa_Obras']) && file_exists(__DIR__ . '/' . $obra['Capa_Obras'])) {
                unlink(__DIR__ . '/' . $obra['Capa_Obras']);
            }
            $capa_path = null;
        }

        if (!$erro) {
            $pdo->prepare("
                UPDATE obras SET
                    Titulo_Obras    = ?,
                    Descricao_Obras = ?,
                    Conteudo_Obras  = ?,
                    Fk_IdCategoria  = ?,
                    Capa_Obras      = ?
                WHERE Id_Obras = ? AND Fk_IdUsuario = ?
            ")->execute([
                $titulo,
                $descricao ?: null,
                $conteudo,
                $categoria,
                $capa_path,
                $obra_id,
                $usuario_id,
            ]);

            // Atualiza dados locais para o formulário refletir
            $obra['Titulo_Obras']    = $titulo;
            $obra['Descricao_Obras'] = $descricao;
            $obra['Conteudo_Obras']  = $conteudo;
            $obra['Fk_IdCategoria']  = $categoria;
            $obra['Capa_Obras']      = $capa_path;

            $sucesso = 'Obra atualizada com sucesso!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar obra – Letraria</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
  <a href="index.php" class="nav-logo">Letr<span>a</span>ria</a>
  <div class="nav-links">
    <a href="obras.php">Obras</a>
    <a href="perfil.php">Meu perfil</a>
    <a href="logout.php" class="btn-nav">Sair</a>
  </div>
</nav>

<div class="perfil-wrapper">

  <div class="section-label">Edição</div>
  <h1 class="section-title">Editar obra</h1>
  <p class="section-sub" style="margin-bottom:2rem;">Atualize as informações da sua obra.</p>

  <?php if (!empty($erro)): ?>
    <div class="alert alert-error">⚠️ <?= htmlspecialchars($erro) ?></div>
  <?php endif; ?>
  <?php if (!empty($sucesso)): ?>
    <div class="alert alert-success">✅ <?= htmlspecialchars($sucesso) ?></div>
  <?php endif; ?>

  <form action="editar-obra.php?id=<?= $obra_id ?>" method="POST" enctype="multipart/form-data">
    <div class="publicar-layout">

      <!-- COLUNA PRINCIPAL -->
      <div class="publicar-main">

        <div class="form-group">
          <label for="titulo">Título *</label>
          <input type="text" id="titulo" name="titulo"
                 maxlength="200"
                 value="<?= htmlspecialchars($obra['Titulo_Obras']) ?>"
                 required>
          <div class="char-count"><span id="tituloCount"><?= strlen($obra['Titulo_Obras']) ?></span>/200 caracteres</div>
        </div>

        <div class="form-group">
          <label for="descricao">Sinopse <span style="color:var(--ink3)">(opcional)</span></label>
          <textarea id="descricao" name="descricao"
                    maxlength="500"
                    style="min-height:90px;"><?= htmlspecialchars($obra['Descricao_Obras'] ?? '') ?></textarea>
          <div class="char-count"><span id="descCount"><?= strlen($obra['Descricao_Obras'] ?? '') ?></span>/500 caracteres</div>
        </div>

        <div class="form-group">
          <label for="conteudo">Conteúdo *</label>
          <textarea id="conteudo" name="conteudo"
                    style="min-height:400px;"
                    required><?= htmlspecialchars($obra['Conteudo_Obras']) ?></textarea>
          <div class="char-count"><span id="conteudoCount"><?= strlen($obra['Conteudo_Obras']) ?></span> caracteres</div>
        </div>

      </div>

      <!-- SIDEBAR -->
      <div class="publicar-sidebar">

        <!-- Capa -->
        <div class="sidebar-card">
          <div class="sidebar-card-title">🖼️ Capa da obra</div>
          <div class="capa-upload-area" id="capaArea" onclick="document.getElementById('capa').click()">
            <div class="capa-preview" id="capaPreview">
              <?php if (!empty($obra['Capa_Obras'])): ?>
                <img src="<?= htmlspecialchars($obra['Capa_Obras']) ?>"
                     style="width:100%;height:100%;object-fit:cover;border-radius:8px;" alt="Capa atual">
              <?php else: ?>
                <span class="capa-upload-icon">📁</span>
                <span class="capa-upload-txt">Clique para escolher</span>
                <span class="capa-upload-sub">JPG, PNG ou WEBP · Máx. 3MB</span>
              <?php endif; ?>
            </div>
          </div>
          <input type="file" id="capa" name="capa"
                 accept="image/jpeg,image/png,image/webp"
                 style="display:none" onchange="previewCapa(this)">
          <?php if (!empty($obra['Capa_Obras'])): ?>
            <label style="display:flex;align-items:center;gap:6px;margin-top:8px;font-size:.8rem;color:var(--ink3);cursor:pointer;">
              <input type="checkbox" name="remover_capa" value="1"> Remover capa atual
            </label>
          <?php endif; ?>
        </div>

        <!-- Categoria -->
        <div class="sidebar-card">
          <div class="sidebar-card-title">🏷️ Categoria *</div>
          <div class="form-group" style="margin:0;">
            <select name="categoria" required>
              <?php foreach ($categorias as $cat): ?>
                <option value="<?= $cat['Id_Categoria'] ?>"
                  <?= $obra['Fk_IdCategoria'] == $cat['Id_Categoria'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($cat['Nome_Categoria']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <button type="submit" class="form-submit">💾 Salvar alterações</button>
        <a href="obra.php?id=<?= $obra_id ?>"
           style="display:block;text-align:center;margin-top:.8rem;font-size:.85rem;color:var(--ink3);text-decoration:none;">
          ← Voltar para a obra
        </a>

      </div>
    </div>
  </form>
</div>

<script>
  function contador(inputId, spanId) {
    const el = document.getElementById(inputId);
    const sp = document.getElementById(spanId);
    if (!el || !sp) return;
    el.addEventListener('input', () => sp.textContent = el.value.length);
  }
  contador('titulo',    'tituloCount');
  contador('descricao', 'descCount');
  contador('conteudo',  'conteudoCount');

  function previewCapa(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
      document.getElementById('capaPreview').innerHTML =
        `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;border-radius:8px;" alt="Capa">`;
    };
    reader.readAsDataURL(input.files[0]);
  }
</script>

</body>
</html>
