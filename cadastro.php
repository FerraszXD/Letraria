<?php
session_start();

// Redireciona se já estiver logado
if (!empty($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'config/conexao.php';

//  CONFIGURAÇÃO DE UPLOAD

define('UPLOAD_DIR',       __DIR__ . '/uploads/avatars/');
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2MB
define('UPLOAD_TIPOS',     ['image/jpeg', 'image/png', 'image/webp']);
$ext = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'][$tipo];

$erro    = '';
$sucesso = '';


//  PROCESSAMENTO DO FORMULÁRIO

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Coleta e sanitização ---
    $nome         = trim($_POST['nome']  ?? '');
    $email        = trim($_POST['email'] ?? '');
    $telefone     = preg_replace('/\D/', '', $_POST['telefone'] ?? ''); // só números
    $senha        = $_POST['senha']             ?? '';
    $confirmar    = $_POST['confirmar_senha']   ?? '';
    $bio          = trim($_POST['bio']          ?? '');
    $termos       = isset($_POST['termos']);

    // --- Validações ---
    if (!$nome || !$email || !$telefone || !$senha || !$confirmar) {
        $erro = 'Preencha todos os campos obrigatórios.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';

    } elseif (strlen($telefone) < 10) {
        $erro = 'Informe um telefone válido com DDD.';

    } elseif (strlen($senha) < 8) {
        $erro = 'A senha deve ter no mínimo 8 caracteres.';

    } elseif ($senha !== $confirmar) {
        $erro = 'As senhas não coincidem.';

    } elseif (!$termos) {
        $erro = 'Você precisa aceitar os Termos de Uso para continuar.';

    } else {

        // --- Verifica e-mail duplicado ---
        $stmt = $pdo->prepare("SELECT ID_Cliente FROM clientes WHERE Email_Cliente = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $erro = 'Este e-mail já está cadastrado. Tente fazer login.';
        }
    }

    // --- Upload da foto de perfil ---
    $foto_path = null;
    if (!$erro && !empty($_FILES['foto_perfil']['name'])) {
        $arquivo = $_FILES['foto_perfil'];
        $tipo    = mime_content_type($arquivo['tmp_name']);
        $tamanho = $arquivo['size'];
        $ext     = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));

        if (!in_array($tipo, UPLOAD_TIPOS)) {
            $erro = 'Formato de imagem inválido. Use JPG, PNG ou WEBP.';

        } elseif ($tamanho > UPLOAD_MAX_BYTES) {
            $erro = 'A imagem deve ter no máximo 2MB.';

        } else {
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }
            $nome_arquivo = uniqid('avatar_', true) . '.' . $ext;
            $destino      = UPLOAD_DIR . $nome_arquivo;

            if (move_uploaded_file($arquivo['tmp_name'], $destino)) {
                $foto_path = 'uploads/avatars/' . $nome_arquivo;
            } else {
                $erro = 'Não foi possível salvar a imagem. Tente novamente.';
            }
        }
    }

    // --- Insere no banco ---
    if (!$erro) {
        $hash_senha = password_hash($senha, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("
            INSERT INTO clientes
                (Nome_Cliente, Email_Cliente,  Senha_Cliente, Telefone_Cliente, Foto_Cliente, Bio_Cliente)
            VALUES
                (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $nome,
            $email,
            $hash_senha,
            $telefone,
            $foto_path,
            $bio ?: null,
        ]);

        // Inicia sessão automaticamente após o cadastro
        $_SESSION['usuario_id']   = $pdo->lastInsertId();
        $_SESSION['usuario_nome'] = $nome;
        $_SESSION['usuario_foto'] = $foto_path;

        header('Location: index.php?cadastro=sucesso');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Criar conta – Letraria</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
  <a href="index.php" class="nav-logo">Letr<span>a</span>ria</a>
  <div class="nav-links">
    <a href="obras.php">Obras</a>
    <a href="autores.php">Autores</a>
    <a href="login.php">Entrar</a>
  </div>
</nav>

<div class="page-bg">
  <div class="form-card wide">

    <div class="section-label">Bem-vindo</div>
    <h1 style="font-family:'Playfair Display',serif; font-size:1.9rem; color:var(--ink); margin-bottom:.4rem;">
      Crie sua conta
    </h1>
    <p class="form-sub">Junte-se à Letraria e comece a publicar suas histórias.</p>

    <?php if (!empty($erro)): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <?php if (!empty($sucesso)): ?>
      <div class="alert alert-success">✅ <?= htmlspecialchars($sucesso) ?></div>
    <?php endif; ?>

    <form action="cadastro.php" method="POST" enctype="multipart/form-data">

      <div class="avatar-upload">
        <div class="avatar-preview" id="avatarPreview">📷</div>
        <div class="avatar-info">
          <p><strong>Foto de perfil</strong> (opcional)</p>
          <label for="foto_perfil" class="btn-upload">📁 Escolher imagem</label>
          <input type="file" id="foto_perfil" name="foto_perfil"
                 accept="image/jpeg,image/png,image/webp"
                 style="display:none" onchange="previewAvatar(this)">
          <br><span>JPG, PNG ou WEBP · Máx. 2MB</span>
        </div>
      </div>

      <div class="form-group">
        <label for="nome">Nome completo *</label>
        <input type="text" id="nome" name="nome"
               placeholder="Ex: Maria Silva"
               value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>"
               required>
      </div>

      <div class="form-group">
        <label for="email">E-mail *</label>
        <input type="email" id="email" name="email"
               placeholder="seu@email.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               required>
      </div>

      <div class="form-group">
        <label for="telefone">Telefone *</label>
        <input type="tel" id="telefone" name="telefone"
               placeholder="(00) 00000-0000"
               value="<?= htmlspecialchars($_POST['telefone'] ?? '') ?>"
               maxlength="15" required>
      </div>

      <div class="form-group">
        <label for="senha">Senha *</label>
        <div class="password-wrap">
          <input type="password" id="senha" name="senha"
                 placeholder="Mínimo 8 caracteres"
                 oninput="checkStrength(this.value)" required>
          <button type="button" class="toggle-pass" onclick="togglePass('senha')">👁️</button>
        </div>
        <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
        <div class="strength-label" id="strengthLabel"></div>
      </div>

      <div class="form-group">
        <label for="confirmar_senha">Confirmar senha *</label>
        <div class="password-wrap">
          <input type="password" id="confirmar_senha" name="confirmar_senha"
                 placeholder="Repita a senha" required>
          <button type="button" class="toggle-pass" onclick="togglePass('confirmar_senha')">👁️</button>
        </div>
      </div>

      <div class="form-group">
        <label for="bio">Bio <span style="color:var(--ink3)">(opcional)</span></label>
        <textarea id="bio" name="bio"
                  placeholder="Conte um pouco sobre você como escritor..."
                  maxlength="300"><?= htmlspecialchars($_POST['bio'] ?? '') ?></textarea>
        <div class="char-count"><span id="bioCount">0</span>/300 caracteres</div>
      </div>

      <div class="terms">
        <input type="checkbox" id="termos" name="termos" required>
        <label for="termos">
          Li e aceito os <a href="termos.php">Termos de Uso</a> e a
          <a href="termos.php">Política de Privacidade</a> da Letraria.
        </label>
      </div>

      <button type="submit" class="form-submit">Criar minha conta</button>
    </form>

    <div class="form-divider"><span>já tem conta?</span></div>
    <div class="form-alt">
      <a href="login.php">Entrar na minha conta →</a>
    </div>

  </div>
</div>

<script>
  function previewAvatar(input) {
    if (input.files && input.files[0]) {
      const reader = new FileReader();
      reader.onload = e => {
        document.getElementById('avatarPreview').innerHTML =
          `<img src="${e.target.result}" alt="Preview">`;
      };
      reader.readAsDataURL(input.files[0]);
    }
  }

  function togglePass(id) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
  }

  // nivel de dificuldade da senha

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

  document.getElementById('bio').addEventListener('input', function() {
    document.getElementById('bioCount').textContent = this.value.length;
  });


//parenteses do ddd do telefone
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