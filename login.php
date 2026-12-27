<?php
session_start();

// Redireciona se já estiver logado
if (!empty($_SESSION['usuario_id'])) {
    header('Location: perfil.php');
    exit;
}

require_once 'config/conexao.php';


//  PROCESSAMENTO DO FORMULÁRIO

$erro    = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha']     ?? '';

    // --- Validação básica ---
    if (empty($email) || empty($senha)) {
        $erro = 'Preencha e-mail e senha para continuar.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';

    } else {
        $stmt = $pdo->prepare("
            SELECT ID_Cliente, Nome_Cliente, Senha_Cliente, Foto_Cliente
            FROM clientes
            WHERE Email_Cliente = ?
            LIMIT 1
        ");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            $erro = 'E-mail ou senha incorretos.';

        } elseif (!password_verify($senha, $usuario['Senha_Cliente'])) {
            $erro = 'E-mail ou senha incorretos.';

        } else {
            $_SESSION['usuario_id']   = $usuario['ID_Cliente'];
            $_SESSION['usuario_nome'] = $usuario['Nome_Cliente'];
            $_SESSION['usuario_foto'] = $usuario['Foto_Cliente'];
            header('Location: perfil.php');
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
<title>Entrar – Letraria</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAV -->
<nav>
  <a href="index.php" class="nav-logo">Letr<span>a</span>ria</a>
  <div class="nav-links">
    <a href="obras.php">Obras</a>
    <a href="autores.php">Autores</a>
    <a href="cadastro.php" class="btn-nav">Criar conta</a>
  </div>
</nav>

<div class="page-bg">
  <div class="form-card">

    <!-- Cabeçalho -->
    <div class="section-label">Bem-vindo de volta</div>
    <h1 style="font-family:'Playfair Display',serif; font-size:1.9rem; color:var(--ink); margin-bottom:.4rem;">
      Entre na sua conta
    </h1>
    <p class="form-sub">Continue de onde parou e publique sua próxima obra.</p>

    <!-- Alertas PHP -->
    <?php if (!empty($erro)): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <?php if (!empty($sucesso)): ?>
      <div class="alert alert-success">✅ <?= htmlspecialchars($sucesso) ?></div>
    <?php endif; ?>

    <!-- Formulário -->
    <form action="login.php" method="POST">

      <div class="form-group">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email"
               placeholder="seu@email.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               required autofocus>
      </div>

      <div class="form-group">
        <label for="senha">
          Senha
          <a href="recuperar-senha.php"
             style="float:right; font-size:0.78rem; color:var(--accent); text-decoration:none; font-weight:400;">
            Esqueci minha senha
          </a>
        </label>
        <div class="password-wrap">
          <input type="password" id="senha" name="senha"
                 placeholder="Sua senha" required>
          <button type="button" class="toggle-pass" onclick="togglePass('senha')">👁️</button>
        </div>
      </div>

      <div class="terms">
        <input type="checkbox" id="lembrar" name="lembrar">
        <label for="lembrar">Manter-me conectado</label>
      </div>

      <button type="submit" class="form-submit">Entrar</button>
    </form>

    <div class="form-divider"><span>não tem conta?</span></div>
    <div class="form-alt">
      <a href="cadastro.php">Criar minha conta gratuitamente →</a>
    </div>

  </div>
</div>

<script>
  function togglePass(id) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
  }
</script>

</body>
</html>