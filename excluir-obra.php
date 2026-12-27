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
$stmt = $pdo->prepare("SELECT Id_Obras, Capa_Obras FROM obras WHERE Id_Obras = ? AND Fk_IdUsuario = ? LIMIT 1");
$stmt->execute([$obra_id, $usuario_id]);
$obra = $stmt->fetch();

if (!$obra) {
    header('Location: perfil.php');
    exit;
}

// Remove a capa do servidor se existir
if (!empty($obra['Capa_Obras']) && file_exists(__DIR__ . '/' . $obra['Capa_Obras'])) {
    unlink(__DIR__ . '/' . $obra['Capa_Obras']);
}

// Remove avaliações e favoritos relacionados
$pdo->prepare("DELETE FROM avaliacoes WHERE Fk_IdObra = ?")->execute([$obra_id]);
$pdo->prepare("DELETE FROM favoritos  WHERE Fk_IdObra = ?")->execute([$obra_id]);

// Remove a obra
$pdo->prepare("DELETE FROM obras WHERE Id_Obras = ? AND Fk_IdUsuario = ?")->execute([$obra_id, $usuario_id]);

header('Location: perfil.php?excluida=1');
exit;
