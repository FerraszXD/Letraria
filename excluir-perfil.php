<?php
session_start();

if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/conexao.php';

$usuario_id = (int) $_SESSION['usuario_id'];
$erro = '';

if (empty($_SESSION['csrf_excluir_conta'])) {
    $_SESSION['csrf_excluir_conta'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $senha = $_POST['senha_atual'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_excluir_conta'], $token)) {
        $erro = 'Sua sessão de segurança expirou. Atualize a página e tente novamente.';
    } elseif ($senha === '') {
        $erro = 'Informe sua senha para confirmar a exclusão.';
    } else {
        try {
            // Confere a senha e recupera os arquivos pertencentes à conta.
            $stmt = $pdo->prepare(
                'SELECT Senha_Cliente, Foto_Cliente FROM clientes WHERE ID_Cliente = ? LIMIT 1'
            );
            $stmt->execute([$usuario_id]);
            $usuario = $stmt->fetch();

            if (!$usuario || !password_verify($senha, $usuario['Senha_Cliente'])) {
                $erro = 'Senha incorreta. A conta não foi excluída.';
            } else {
                $stmt = $pdo->prepare(
                    'SELECT Id_Obras, Capa_Obras FROM obras WHERE Fk_IdUsuario = ?'
                );
                $stmt->execute([$usuario_id]);
                $obras = $stmt->fetchAll();

                $arquivos_para_remover = [];
                if (!empty($usuario['Foto_Cliente'])) {
                    $arquivos_para_remover[] = [
                        'path' => $usuario['Foto_Cliente'],
                        'pasta' => 'uploads/avatars'
                    ];
                }
                foreach ($obras as $obra) {
                    if (!empty($obra['Capa_Obras'])) {
                        $arquivos_para_remover[] = [
                            'path' => $obra['Capa_Obras'],
                            'pasta' => 'uploads/capas'
                        ];
                    }
                }

                // O dump SQL não define ON DELETE CASCADE. Por isso, removemos
                // manualmente os registros dependentes, dentro de uma transação.
                $pdo->beginTransaction();

                // Avaliações feitas pelo usuário em obras de outras pessoas.
                $stmt = $pdo->prepare('DELETE FROM avaliacoes WHERE Fk_IdUsuario = ?');
                $stmt->execute([$usuario_id]);

                // Favoritos salvos pelo usuário.
                $stmt = $pdo->prepare('DELETE FROM favoritos WHERE Fk_IdCliente = ?');
                $stmt->execute([$usuario_id]);

                // Avaliações e favoritos associados às obras que serão excluídas.
                $stmt = $pdo->prepare(
                    'DELETE avaliacoes FROM avaliacoes
                     INNER JOIN obras ON obras.Id_Obras = avaliacoes.Fk_IdObra
                     WHERE obras.Fk_IdUsuario = ?'
                );
                $stmt->execute([$usuario_id]);

                $stmt = $pdo->prepare(
                    'DELETE favoritos FROM favoritos
                     INNER JOIN obras ON obras.Id_Obras = favoritos.Fk_IdObra
                     WHERE obras.Fk_IdUsuario = ?'
                );
                $stmt->execute([$usuario_id]);

                // Tokens de recuperação de senha da conta.
                $stmt = $pdo->prepare('DELETE FROM recuperacao_senha WHERE Fk_IdCliente = ?');
                $stmt->execute([$usuario_id]);

                // Obras publicadas pelo usuário e, por último, a própria conta.
                $stmt = $pdo->prepare('DELETE FROM obras WHERE Fk_IdUsuario = ?');
                $stmt->execute([$usuario_id]);

                $stmt = $pdo->prepare('DELETE FROM clientes WHERE ID_Cliente = ?');
                $stmt->execute([$usuario_id]);

                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('A conta não foi encontrada para exclusão.');
                }

                $pdo->commit();

                // Arquivos são removidos somente depois do commit do banco.
                // A validação impede apagar arquivos fora das pastas de upload previstas.
                foreach ($arquivos_para_remover as $arquivo) {
                    $caminho_relativo = str_replace('\\', '/', $arquivo['path']);
                    $prefixo = $arquivo['pasta'] . '/';

                    if (strpos($caminho_relativo, $prefixo) !== 0) {
                        continue;
                    }

                    $nome = basename($caminho_relativo);
                    if ($nome === '' || $nome === '.' || $nome === '..') {
                        continue;
                    }

                    $pasta_real = realpath(__DIR__ . '/' . $arquivo['pasta']);
                    $arquivo_real = $pasta_real
                        ? realpath($pasta_real . DIRECTORY_SEPARATOR . $nome)
                        : false;

                    if ($pasta_real && $arquivo_real &&
                        dirname($arquivo_real) === $pasta_real &&
                        is_file($arquivo_real)) {
                        @unlink($arquivo_real);
                    }
                }

                // Encerra a sessão da conta excluída.
                $_SESSION = [];

                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(
                        session_name(),
                        '',
                        time() - 42000,
                        $params['path'],
                        $params['domain'],
                        $params['secure'],
                        $params['httponly']
                    );
                }

                session_destroy();
                header('Location: index.php?conta_excluida=1');
                exit;
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erro ao excluir conta Letraria: ' . $e->getMessage());
            $erro = 'Não foi possível excluir sua conta. Nenhum dado foi removido parcialmente. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Excluir conta – Letraria</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
  <a href="index.php" class="nav-logo">Letr<span>a</span>ria</a>
  <div class="nav-links">
    <a href="perfil.php">Meu perfil</a>
    <a href="logout.php" class="btn-nav">Sair</a>
  </div>
</nav>

<div class="page-bg">
  <div class="form-card">
    <div class="section-label">Configurações da conta</div>
    <h1 style="font-family:'Playfair Display',serif;font-size:1.9rem;color:var(--ink);margin-bottom:.5rem;">
      Excluir minha conta
    </h1>
    <p class="form-sub">
      Esta ação é permanente. Seu perfil, suas obras publicadas, avaliações,
      favoritos e dados de recuperação de senha serão removidos.
    </p>

    <?php if ($erro !== ''): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form action="excluir-perfil.php" method="POST">
      <input type="hidden" name="csrf_token"
             value="<?= htmlspecialchars($_SESSION['csrf_excluir_conta'], ENT_QUOTES, 'UTF-8') ?>">

      <div class="form-group">
        <label for="senha_atual">Digite sua senha atual para confirmar</label>
        <input type="password" id="senha_atual" name="senha_atual"
               autocomplete="current-password" required>
      </div>

      <button type="submit" class="form-submit"
              style="background:#a83232;"
              onclick="return confirm('Tem certeza? Esta ação não poderá ser desfeita.');">
        Excluir minha conta permanentemente
      </button>
    </form>

    <a href="perfil.php"
       style="display:block;text-align:center;margin-top:1rem;font-size:.9rem;color:var(--ink3);text-decoration:none;">
      Cancelar e voltar ao perfil
    </a>
  </div>
</div>
</body>
</html>
