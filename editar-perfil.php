<?php
session_start();

if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/conexao.php';

$usuario_id = $_SESSION['usuario_id'];
$erro       = '';
$sucesso    = '';


//  BUSCA DADOS ATUAIS DO USUÁRIO

$stmt = $pdo->prepare("
    SELECT ID_Cliente, Nome_Cliente, Email_Cliente, Senha_Cliente, Telefone_Cliente, Foto_Cliente, Bio_Cliente
    FROM clientes
    WHERE ID_Cliente = ? LIMIT 1
");
$stmt->execute([$usuario_id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    session_destroy();
    header('Location: login.php');
    exit;
}


//  PROCESSAMENTO

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome      = trim($_POST['nome']      ?? '');
    $email     = trim($_POST['email']     ?? '');
    $telefone  = preg_replace('/\D/', '', $_POST['telefone'] ?? '');
    $bio       = trim($_POST['bio']       ?? '');
    $senha_atual  = $_POST['senha_atual']     ?? '';
    $nova_senha   = $_POST['nova_senha']      ?? '';
    $confirmar    = $_POST['confirmar_senha'] ?? '';

    // --- Validações básicas ---
    if (!$nome || !$email || !$telefone) {
        $erro = 'Nome, e-mail e telefone são obrigatórios.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';

    } elseif (strlen($telefone) < 10) {
        $erro = 'Informe um telefone válido com DDD.';

    } else {

        // Verifica e-mail duplicado (de outro usuário)
        $stmt = $pdo->prepare("SELECT ID_Cliente FROM clientes WHERE Email_Cliente = ? AND ID_Cliente != ? LIMIT 1");
        $stmt->execute([$email, $usuario_id]);
        if ($stmt->fetch()) {
            $erro = 'Este e-mail já está em uso por outra conta.';
        }
    }

    // --- Validação de senha (só se preencheu algum campo de senha) ---
    $nova_hash = null;
    if (!$erro && ($senha_atual || $nova_senha || $confirmar)) {
        if (!$senha_atual) {
            $erro = 'Informe sua senha atual para alterá-la.';

        } elseif (!password_verify($senha_atual, $usuario['Senha_Cliente'] ?? '')) {
            $erro = 'Senha atual incorreta.';

        } elseif (strlen($nova_senha) < 8) {
            $erro = 'A nova senha deve ter no mínimo 8 caracteres.';

        } elseif ($nova_senha !== $confirmar) {
            $erro = 'A confirmação da nova senha não confere.';

        } else {
            $nova_hash = password_hash($nova_senha, PASSWORD_BCRYPT);
        }
    }

    // --- Upload de nova foto ---
    $foto_path = $usuario['Foto_Cliente'];
    if (!$erro && !empty($_FILES['foto_perfil']['name'])) {
        $arquivo = $_FILES['foto_perfil'];
        $tipo    = mime_content_type($arquivo['tmp_name']);
        $tamanho = $arquivo['size'];
        $ext     = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        $tipos_validos = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($tipo, $tipos_validos)) {
            $erro = 'Formato de imagem inválido. Use JPG, PNG ou WEBP.';

        } elseif ($tamanho > 2 * 1024 * 1024) {
            $erro = 'A imagem deve ter no máximo 2MB.';

        } else {
            $dir = __DIR__ . '/uploads/avatars/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $nome_arquivo = uniqid('avatar_', true) . '.' . $ext;
            if (move_uploaded_file($arquivo['tmp_name'], $dir . $nome_arquivo)) {
                // Remove foto antiga
                if (!empty($usuario['Foto_Cliente']) && file_exists(__DIR__ . '/' . $usuario['Foto_Cliente'])) {
                    unlink(__DIR__ . '/' . $usuario['Foto_Cliente']);
                }
                $foto_path = 'uploads/avatars/' . $nome_arquivo;
            } else {
                $erro = 'Não foi possível salvar a imagem. Tente novamente.';
            }
        }
    }

    // Remover foto
    if (!$erro && isset($_POST['remover_foto'])) {
        if (!empty($usuario['Foto_Cliente']) && file_exists(__DIR__ . '/' . $usuario['Foto_Cliente'])) {
            unlink(__DIR__ . '/' . $usuario['Foto_Cliente']);
        }
        $foto_path = null;
    }

    // --- Atualiza no banco ---
    if (!$erro) {
        if ($nova_hash) {
            $pdo->prepare("
                UPDATE clientes SET
                    Nome_Cliente     = ?,
                    Email_Cliente    = ?,
                    Senha_Cliente    = ?,
                    Telefone_Cliente = ?,
                    Bio_Cliente      = ?,
                    Foto_Cliente     = ?
                WHERE ID_Cliente      = ?
            ")->execute([$nome, $email, $nova_hash, $telefone, $bio ?: null, $foto_path,  $usuario_id]);
        } else {
            $pdo->prepare("
                UPDATE clientes SET
                    Nome_Cliente     = ?,
                    Email_Cliente    = ?,
                    Telefone_Cliente = ?,
                    Bio_Cliente      = ?,
                    Foto_Cliente     = ?
                WHERE ID_Cliente = ?
            ")->execute([$nome, $email, $telefone, $bio ?: null, $foto_path, $usuario_id]);
        }

        // Atualiza sessão
        $_SESSION['usuario_nome'] = $nome;
        $_SESSION['usuario_foto'] = $foto_path;

        // Atualiza dados locais para o form refletir
        $usuario['Nome_Cliente']     = $nome;
        $usuario['Email_Cliente']            = $email;
        $usuario['Telefone_Cliente'] = $telefone;
        $usuario['Bio_Cliente']              = $bio;
        $usuario['Foto_Cliente']      = $foto_path;

        $sucesso = 'Perfil atualizado com sucesso!';
    }
}

// Formata telefone para exibição
function formatar_telefone(string $tel): string {
    $t = preg_replace('/\D/', '', $tel);
    if (strlen($t) === 11) return '(' . substr($t,0,2) . ') ' . substr($t,2,5) . '-' . substr($t,7);
    if (strlen($t) === 10) return '(' . substr($t,0,2) . ') ' . substr($t,2,4) . '-' . substr($t,6);
    return $tel;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar perfil – Letraria</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
  <a href="index.php" class="nav-logo">Letr<span>a</span>ria</a>
  <div class="nav-links">
    <a href="obras.php">Obras</a>
    <a href="perfil.php">Meu perfil</a>
    <a href="perfil.php" class="btn-nav">Voltar</a>
  </div>
</nav>

<div class="perfil-wrapper">

  <div class="section-label">Configurações</div>
  <h1 class="section-title">Editar perfil</h1>
  <p class="section-sub" style="margin-bottom:2rem;">Mantenha suas informações atualizadas.</p>

  <?php if (!empty($erro)): ?>
    <div class="alert alert-error">⚠️ <?= htmlspecialchars($erro) ?></div>
  <?php endif; ?>
  <?php if (!empty($sucesso)): ?>
    <div class="alert alert-success">✅ <?= htmlspecialchars($sucesso) ?></div>
  <?php endif; ?>

  <form action="editar-perfil.php" method="POST" enctype="multipart/form-data">
    <div class="publicar-layout">

      <!-- COLUNA PRINCIPAL -->
      <div class="publicar-main">

        <!-- Dados pessoais -->
        <div class="sidebar-card" style="margin-bottom:1.2rem;">
          <div class="sidebar-card-title">👤 Dados pessoais</div>

          <div class="form-group">
            <label for="nome">Nome completo *</label>
            <input type="text" id="nome" name="nome"
                   value="<?= htmlspecialchars($usuario['Nome_Cliente']) ?>"
                   required>
          </div>

          <div class="form-group">
            <label for="email">E-mail *</label>
            <input type="email" id="email" name="email"
                   value="<?= htmlspecialchars($usuario['Email_Cliente']) ?>"
                   required>
          </div>

          <div class="form-group">
            <label for="telefone">Telefone *</label>
            <input type="tel" id="telefone" name="telefone"
                   placeholder="(00) 00000-0000"
                   value="<?= htmlspecialchars(formatar_telefone($usuario['Telefone_Cliente'])) ?>"
                   maxlength="15" required>
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label for="bio">Bio <span style="color:var(--ink3)">(opcional)</span></label>
            <textarea id="bio" name="bio"
                      placeholder="Conte um pouco sobre você como escritor..."
                      maxlength="300"><?= htmlspecialchars($usuario['Bio_Cliente'] ?? '') ?></textarea>
            <div class="char-count"><span id="bioCount"><?= strlen($usuario['Bio_Cliente'] ?? '') ?></span>/300 caracteres</div>
          </div>
        </div>

        <!-- Alterar senha -->
        <div class="sidebar-card">
          <div class="sidebar-card-title">🔒 Alterar senha <span style="font-weight:400;color:var(--ink3)">(deixe em branco para não alterar)</span></div>

          <div class="form-group">
            <label for="senha_atual">Senha atual</label>
            <div class="password-wrap">
              <input type="password" id="senha_atual" name="senha_atual" placeholder="Sua senha atual">
              <button type="button" class="toggle-pass" onclick="togglePass('senha_atual')">👁️</button>
            </div>
          </div>

          <div class="form-group">
            <label for="nova_senha">Nova senha</label>
            <div class="password-wrap">
              <input type="password" id="nova_senha" name="nova_senha"
                     placeholder="Mínimo 8 caracteres"
                     oninput="checkStrength(this.value)">
              <button type="button" class="toggle-pass" onclick="togglePass('nova_senha')">👁️</button>
            </div>
            <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
            <div class="strength-label" id="strengthLabel"></div>
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label for="confirmar_senha">Confirmar nova senha</label>
            <div class="password-wrap">
              <input type="password" id="confirmar_senha" name="confirmar_senha" placeholder="Repita a nova senha">
              <button type="button" class="toggle-pass" onclick="togglePass('confirmar_senha')">👁️</button>
            </div>
          </div>
        </div>

      </div>

      <!-- SIDEBAR -->
      <div class="publicar-sidebar">

        <!-- Foto de perfil -->
        <div class="sidebar-card">
          <div class="sidebar-card-title">📷 Foto de perfil</div>
          <div style="display:flex;flex-direction:column;align-items:center;gap:1rem;">
            <div class="perfil-avatar" id="avatarPreview" style="width:100px;height:100px;font-size:2.5rem;">
              <?php if (!empty($usuario['Foto_Cliente'])): ?>
                <img src="<?= htmlspecialchars($usuario['Foto_Cliente']) ?>" alt="Foto atual">
              <?php else: ?>
                ✍️
              <?php endif; ?>
            </div>
            <label for="foto_perfil" class="btn-upload" style="width:100%;text-align:center;">
              📁 Trocar foto
            </label>
            <input type="file" id="foto_perfil" name="foto_perfil"
                   accept="image/jpeg,image/png,image/webp"
                   style="display:none" onchange="previewAvatar(this)">
            <span style="font-size:.72rem;color:var(--ink3);">JPG, PNG ou WEBP · Máx. 2MB</span>
            <?php if (!empty($usuario['Foto_Cliente'])): ?>
              <label style="display:flex;align-items:center;gap:6px;font-size:.8rem;color:var(--ink3);cursor:pointer;">
                <input type="checkbox" name="remover_foto" value="1"> Remover foto atual
              </label>
            <?php endif; ?>
          </div>
        </div>

        <button type="submit" class="form-submit">💾 Salvar alterações</button>
        <a href="perfil.php"
           style="display:block;text-align:center;margin-top:.8rem;font-size:.85rem;color:var(--ink3);text-decoration:none;">
          ← Voltar para o perfil
        </a>

      </div>
    </div>
  </form>

</div>

<script>
  function togglePass(id) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
  }

  function checkStrength(val) {
    const fill  = document.getElementById('strengthFill');
    const label = document.getElementById('strengthLabel');
    let score = 0;
    if (val.length >= 8)           score++;
    if (/[A-Z]/.test(val))         score++;
    if (/[0-9]/.test(val))         score++;
    if (/[^A-Za-z0-9]/.test(val))  score++;
    const levels = [
      { w: '0%',   bg: '',          txt: '' },
      { w: '25%',  bg: '#C4622D',   txt: '🔴 Fraca' },
      { w: '50%',  bg: '#C8941A',   txt: '🟡 Razoável' },
      { w: '75%',  bg: '#4A8A50',   txt: '🟢 Boa' },
      { w: '100%', bg: '#2D5A2D',   txt: '✅ Forte' },
    ];
    fill.style.width      = levels[score].w;
    fill.style.background = levels[score].bg;
    label.textContent     = levels[score].txt;
  }

  function previewAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
      const preview = document.getElementById('avatarPreview');
      preview.innerHTML = `<img src="${e.target.result}" alt="Preview" style="width:100%;height:100%;object-fit:cover;">`;
    };
    reader.readAsDataURL(input.files[0]);
  }

  document.getElementById('bio').addEventListener('input', function() {
    document.getElementById('bioCount').textContent = this.value.length;
  });

  document.getElementById('telefone').addEventListener('input', function() {
    let v = this.value.replace(/\D/g, '').substring(0, 11);
    if (v.length > 6) v = `(${v.slice(0,2)}) ${v.slice(2,7)}-${v.slice(7)}`;
    else if (v.length > 2) v = `(${v.slice(0,2)}) ${v.slice(2)}`;
    else if (v.length > 0) v = `(${v}`;
    this.value = v;
  });
</script>

</body>
</html>
