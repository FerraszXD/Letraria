<?php
session_start();

if (!empty($_SESSION['usuario_id'])) {
    header('Location: perfil.php');
    exit;
}

require_once 'config/conexao.php';
require_once 'config/email.php';
require_once 'includes/PHPMailer/src/Exception.php';
require_once 'includes/PHPMailer/src/PHPMailer.php';
require_once 'includes/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$erro    = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';

    } else {
        // Verifica se o e-mail existe
        $stmt = $pdo->prepare("SELECT ID_Cliente FROM clientes WHERE Email_Cliente = ? LIMIT 1");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

               if ($usuario) {
            // Gera token único
            $token  = bin2hex(random_bytes(32));
            $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Remove tokens antigos desse usuário
            $pdo->prepare("DELETE FROM recuperacao_senha WHERE Fk_IdCliente = ?")
                ->execute([$usuario['ID_Cliente']]);

            // Salva novo token
            $pdo->prepare("
                INSERT INTO recuperacao_senha (Fk_IdCliente, token_recuperacao, expiracao)
                VALUES (?, ?, ?)
            ")->execute([$usuario['ID_Cliente'], $token, $expira]);

            // Monta o link e envia por e-mail
            $link = SITE_URL . '/redefinir-senha.php?token_recuperacao=' . $token;

            try {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = EMAIL_USUARIO;
                $mail->Password   = EMAIL_SENHA_APP;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;
                $mail->CharSet    = 'UTF-8';

                $mail->setFrom(EMAIL_USUARIO, 'Letraria');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = 'Recuperação de senha – Letraria';
                $mail->Body    = '
                    <div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;">
                        <h2>Recuperação de senha</h2>
                        <p>Recebemos um pedido para redefinir a senha da sua conta na Letraria.</p>
                        <p>
                            <a href="' . $link . '"
                               style="display:inline-block;background:#8B3A2A;color:#fff;
                                      padding:12px 24px;border-radius:6px;text-decoration:none;">
                                Redefinir minha senha
                            </a>
                        </p>
                        <p style="font-size:13px;color:#666;">
                            Este link expira em 1 hora. Se você não fez esse pedido, ignore este e-mail.
                        </p>
                    </div>';
                $mail->AltBody = "Para redefinir sua senha acesse: $link (válido por 1 hora).";

                $mail->send();
            } catch (Exception $e) {
                error_log('Erro ao enviar e-mail de recuperação: ' . $e->getMessage());
            }
        }

        // Mensagem genérica por segurança (não revela se o e-mail existe)
        $sucesso = 'email_enviado';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Recuperar senha – Letraria</title>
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
      Recuperar senha
    </h1>
    <p class="form-sub">Informe seu e-mail e geraremos um link para redefinir sua senha.</p>

    <?php if (!empty($erro)): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>


    <?php if ($sucesso === 'email_enviado'): ?>
      <div class="alert alert-success">
       ✅ Se este e-mail estiver cadastrado, enviamos o link de recuperação. Verifique também a caixa de spam.
      </div>

    <?php else: ?>
      <form action="recuperar-senha.php" method="POST">
        <div class="form-group">
          <label for="email">E-mail cadastrado</label>
          <input type="email" id="email" name="email"
                 placeholder="seu@email.com"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                 required autofocus>
        </div>
        <button type="submit" class="form-submit">Gerar link de recuperação</button>
      </form>
    <?php endif; ?>

    <div class="form-divider"><span>lembrou a senha?</span></div>
    <div class="form-alt">
      <a href="login.php">← Voltar para o login</a>
    </div>

  </div>
</div>

</body>
</html>
