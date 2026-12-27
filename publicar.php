<?php
date_default_timezone_set('America/Sao_Paulo');
session_start();

// Apenas usuários logados podem publicar
if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/conexao.php';

$usuario_id = $_SESSION['usuario_id'];
$erro       = '';


//  BUSCA CATEGORIAS PARA O SELECT

$categorias = $pdo->query("
    SELECT Id_Categoria, Nome_Categoria
    FROM categorias
    ORDER BY Nome_Categoria ASC
")->fetchAll();


//  PROCESSAMENTO DO FORMULÁRIO

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Coleta ---
    $titulo    = trim($_POST['titulo']    ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $conteudo  = trim($_POST['conteudo']  ?? '');
    $categoria = (int)($_POST['categoria'] ?? 0);

    // --- Validações ---
    if (!$titulo || !$conteudo || !$categoria) {
        $erro = 'Preencha todos os campos obrigatórios.';

    } elseif (strlen($titulo) > 200) {
        $erro = 'O título pode ter no máximo 200 caracteres.';

    } elseif ($categoria === 0) {
        $erro = 'Selecione uma categoria válida.';

    } else {

        // --- Upload da capa ---
        $capa_path = null;
        if (!empty($_FILES['capa']['name'])) {
            $arquivo = $_FILES['capa'];
            $tipo    = mime_content_type($arquivo['tmp_name']);
            $tamanho = $arquivo['size'];
            $ext     = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
            $tipos_validos = ['image/jpeg', 'image/png', 'image/webp'];
            $ext = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'][$tipo];

            if (!in_array($tipo, $tipos_validos)) {
                $erro = 'Formato de capa inválido. Use JPG, PNG ou WEBP.';

            } elseif ($tamanho > 3 * 1024 * 1024) {
                $erro = 'A capa deve ter no máximo 3MB.';

            } else {
                $dir = __DIR__ . '/uploads/capas/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $nome_arquivo = uniqid('capa_', true) . '.' . $ext;
                if (move_uploaded_file($arquivo['tmp_name'], $dir . $nome_arquivo)) {
                    $capa_path = 'uploads/capas/' . $nome_arquivo;
                } else {
                    $erro = 'Não foi possível salvar a capa. Tente novamente.';
                }
            }
        }

        // --- Insere no banco ---
        if (!$erro) {
            $stmt = $pdo->prepare("
                INSERT INTO obras
                    (Titulo_Obras, Descricao_Obras, Conteudo_Obras,
                     Fk_IdUsuario, Fk_IdCategoria, Capa_Obras)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $titulo,
                $descricao ?: null,
                $conteudo,
                $usuario_id,
                $categoria,
                $capa_path,
            ]);

            $obra_id = $pdo->lastInsertId();
            header('Location: obra.php?id=' . $obra_id . '&publicada=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Publicar obra – Letraria</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAV -->
<nav>
  <a href="index.php" class="nav-logo">Letr<span>a</span>ria</a>
  <div class="nav-links">
    <a href="obras.php">Obras</a>
    <a href="autores.php">Autores</a>
    <a href="perfil.php">Meu perfil</a>
    <a href="perfil.php" class="btn-nav">Voltar</a>
  </div>
</nav>

<div class="perfil-wrapper">

  <div class="section-label">Nova publicação</div>
  <h1 class="section-title">Publicar obra</h1>
  <p class="section-sub" style="margin-bottom:2rem;">
    Compartilhe sua história com os leitores da Letraria.
  </p>

  <?php if (!empty($erro)): ?>
    <div class="alert alert-error">⚠️ <?= htmlspecialchars($erro) ?></div>
  <?php endif; ?>

  <form action="publicar.php" method="POST" enctype="multipart/form-data">
    <div class="publicar-layout">

      <!-- COLUNA PRINCIPAL -->
      <div class="publicar-main">

        <div class="form-group">
          <label for="titulo">Título *</label>
          <input type="text" id="titulo" name="titulo"
                 placeholder="O título da sua obra"
                 maxlength="200"
                 value="<?= htmlspecialchars($_POST['titulo'] ?? '') ?>"
                 required>
          <div class="char-count"><span id="tituloCount">0</span>/200 caracteres</div>
        </div>

        <div class="form-group">
          <label for="descricao">Sinopse <span style="color:var(--ink3)">(opcional)</span></label>
          <textarea id="descricao" name="descricao"
                    placeholder="Uma breve descrição para despertar a curiosidade do leitor..."
                    maxlength="500"
                    style="min-height:90px;"><?= htmlspecialchars($_POST['descricao'] ?? '') ?></textarea>
          <div class="char-count"><span id="descCount">0</span>/500 caracteres</div>
        </div>

        <div class="form-group">
          <label for="conteudo">Conteúdo *</label>
          <textarea id="conteudo" name="conteudo"
                    placeholder="Escreva ou cole sua obra aqui..."
                    style="min-height:400px;"
                    required><?= htmlspecialchars($_POST['conteudo'] ?? '') ?></textarea>
          <div class="char-count"><span id="conteudoCount">0</span> caracteres</div>
        </div>

      </div>

      <!-- COLUNA LATERAL -->
      <div class="publicar-sidebar">

        <!-- Capa -->
        <div class="sidebar-card">
          <div class="sidebar-card-title">🖼️ Capa da obra</div>
          <div class="capa-upload-area" id="capaArea" onclick="document.getElementById('capa').click()">
            <div class="capa-preview" id="capaPreview">
              <span class="capa-upload-icon">📁</span>
              <span class="capa-upload-txt">Clique para escolher</span>
              <span class="capa-upload-sub">JPG, PNG ou WEBP · Máx. 3MB</span>
            </div>
          </div>
          <input type="file" id="capa" name="capa"
                 accept="image/jpeg,image/png,image/webp"
                 style="display:none" onchange="previewCapa(this)">
          <button type="button" class="btn-remover-capa" id="btnRemoverCapa"
                  style="display:none" onclick="removerCapa()">
            🗑️ Remover capa
          </button>
        </div>

        <!-- Categoria -->
        <div class="sidebar-card">
          <div class="sidebar-card-title">🏷️ Categoria *</div>
          <div class="form-group" style="margin:0;">
            <select id="categoria" name="categoria" required>
              <option value="">Selecione...</option>
              <?php foreach ($categorias as $cat): ?>
                <option value="<?= $cat['Id_Categoria'] ?>"
                  <?= (($_POST['categoria'] ?? '') == $cat['Id_Categoria']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($cat['Nome_Categoria']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Botões -->
        <button type="submit" class="form-submit">
          📖 Publicar obra
        </button>
        <a href="perfil.php" style="display:block; text-align:center; margin-top:.8rem;
           font-size:.85rem; color:var(--ink3); text-decoration:none;">
          Cancelar
        </a>

      </div>
    </div>
  </form>

</div>

<script>
  // Contadores de caracteres
  function contador(inputId, spanId) {
    const el = document.getElementById(inputId);
    const sp = document.getElementById(spanId);
    if (!el || !sp) return;
    sp.textContent = el.value.length;
    el.addEventListener('input', () => sp.textContent = el.value.length);
  }
  contador('titulo',    'tituloCount');
  contador('descricao', 'descCount');
  contador('conteudo',  'conteudoCount');

  // Preview da capa
  function previewCapa(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
      const preview = document.getElementById('capaPreview');
      preview.innerHTML = `<img src="${e.target.result}"
        style="width:100%;height:100%;object-fit:cover;border-radius:8px;" alt="Capa">`;
      document.getElementById('btnRemoverCapa').style.display = 'block';
    };
    reader.readAsDataURL(input.files[0]);
  }

  function removerCapa() {
    document.getElementById('capa').value = '';
    document.getElementById('capaPreview').innerHTML = `
      <span class="capa-upload-icon">📁</span>
      <span class="capa-upload-txt">Clique para escolher</span>
      <span class="capa-upload-sub">JPG, PNG ou WEBP · Máx. 3MB</span>`;
    document.getElementById('btnRemoverCapa').style.display = 'none';
  }
</script>

</body>
</html>