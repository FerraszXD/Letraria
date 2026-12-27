<?php
session_start();

if (!empty($_SESSION['usuario_id'])) {
    header('Location: perfil.php');
    exit;
}

require_once 'config/conexao.php';

$token  = trim($_GET['token_recuperacao'] ?? '');
$erro   = '';
$sucesso = '';

// Valida o token
$usuario = null;
if ($token) {
    $stmt = $pdo->prepare("
        SELECT r.Id_Recuperacao AS rec_id, r.Fk_IdCliente, r.expiracao, r.usado,
               c.Email_Cliente
        FROM recuperacao_senha r
        JOIN clientes c ON c.ID_Cliente = r.Fk_IdCliente
        WHERE r.token_recuperacao = ? LIMIT 1
    ");
    $stmt->execute([$token]);
    $rec = $stmt->fetch();

    if (!$rec) {
        $erro = 'Link inválido ou inexistente.';
    } elseif ($rec['usado']) {
        $erro = 'Este link já foi utilizado. Solicite um novo.';
    } elseif (strtotime($rec['expiracao']) < time()) {
        $erro = 'Este link expirou. Solicite um novo.';
    } else {
        $usuario = $rec;
    }
} else {
    $erro = 'Token não informado.';
}

// Processamento da nova senha
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $usuario) {

    $nova_senha = $_POST['nova_senha']      ?? '';
    $confirmar  = $_POST['confirmar_senha'] ?? '';

    if (strlen($nova_senha) < 8) {
        $erro = 'A nova senha deve ter no mínimo 8 caracteres.';

    } elseif ($nova_senha !== $confirmar) {
        $erro = 'As senhas não coincidem.';

    } else {
        $hash = password_hash($nova_senha, PASSWORD_BCRYPT);

        // Atualiza a senha
        $pdo->prepare("UPDATE clientes SET Senha_Cliente = ? WHERE ID_Cliente = ?")
            ->execute([$hash, $usuario['Fk_IdCliente']]);

        // Marca token como usado
        $pdo->prepare("UPDATE recuperacao_senha SET usado = 1 WHERE Id_Recuperacao = ?")
            ->execute([$usuario['rec_id']]);

        $sucesso = 'Senha redefinida com sucesso!';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Redefinir senha – Letraria</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
  <a href="index.php" class="nav-logo">Letr<span>a</span>ria</a>
  <div class="nav-links">
    <a href="login.php">Entrar</a>
    <a href="cadastro.php" class="btn-nav">Criar conta</a>
  </div>
</nav>

<div class="page-bg">
  <div class="form-card">

    <div class="section-label">Acesso</div>
    <h1 style="font-family:'Playfair Display',serif; font-size:1.9rem; color:var(--ink); margin-bottom:.4rem;">
      Redefinir senha
    </h1>
    <p class="form-sub">Escolha uma nova senha para sua conta.</p>

    <?php if (!empty($erro)): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($erro) ?></div>
      <div class="form-alt" style="margin-top:1.5rem;">
        <a href="recuperar-senha.php">← Solicitar novo link</a>
      </div>

    <?php elseif ($sucesso): ?>
      <div class="alert alert-success">✅ <?= htmlspecialchars($sucesso) ?></div>
      <div class="form-alt" style="margin-top:1.5rem;">
        <a href="login.php">Ir para o login →</a>
      </div>

    <?php else: ?>
      <form action="redefinir-senha.php?token_recuperacao=<?= htmlspecialchars($token) ?>" method="POST">

        <div class="form-group">
          <label for="nova_senha">Nova senha *</label>
          <div class="password-wrap">
            <input type="password" id="nova_senha" name="nova_senha"
                   placeholder="Mínimo 8 caracteres"
                   oninput="checkStrength(this.value)"
                   required autofocus>
            <button type="button" class="toggle-pass" onclick="togglePass('nova_senha')">👁️</button>
          </div>
          <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
          <div class="strength-label" id="strengthLabel"></div>
        </div>

        <div class="form-group">
          <label for="confirmar_senha">Confirmar nova senha *</label>
          <div class="password-wrap">
            <input type="password" id="confirmar_senha" name="confirmar_senha"
                   placeholder="Repita a nova senha" required>
            <button type="button" class="toggle-pass" onclick="togglePass('confirmar_senha')">👁️</button>
          </div>
        </div>

        <button type="submit" class="form-submit">🔒 Redefinir senha</button>
      </form>
    <?php endif; ?>

    <div class="form-divider"><span>lembrou a senha?</span></div>
    <div class="form-alt">
      <a href="login.php">← Voltar para o login</a>
    </div>

  </div>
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
</script>

</body>
</html>
