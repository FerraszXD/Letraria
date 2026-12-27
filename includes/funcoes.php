<?php
// ============================================================
//  FUNÇÕES UTILITÁRIAS – LETRARIA
//  Inclua com: require_once 'includes/funcoes.php';
// ============================================================

/**
 * Converte uma nota numérica (0-5) em estrelas Unicode.
 * Exemplo: 4.5 → ★★★★½☆
 */
function estrelas(float $nota): string {
    $cheia = (int) floor($nota);
    $meia  = ($nota - $cheia) >= 0.5 ? 1 : 0;
    $vazia = 5 - $cheia - $meia;

    return str_repeat('★', $cheia)
         . ($meia ? '<span class="meia-estrela">★</span>' : '')
         . str_repeat('☆', $vazia);
}


/**
 * Converte uma data do banco em tempo relativo legível.
 * Exemplo: "2025-06-01 10:00:00" → "3 dias atrás"
 */
function tempo_relativo(string $data): string {
    $diff = time() - strtotime($data);
    if ($diff < 60)      return 'agora mesmo';
    if ($diff < 3600)    return floor($diff / 60) . ' min atrás';
    if ($diff < 86400)   return floor($diff / 3600) . 'h atrás';
    if ($diff < 2592000) return floor($diff / 86400) . ' dias atrás';
    return date('d/m/Y', strtotime($data));
}

/**
 * Formata um número de telefone para exibição.
 * Exemplo: "18991110001" → "(18) 99111-0001"
 */
function formatar_telefone(string $tel): string {
    $t = preg_replace('/\D/', '', $tel);
    if (strlen($t) === 11) return '(' . substr($t,0,2) . ') ' . substr($t,2,5) . '-' . substr($t,7);
    if (strlen($t) === 10) return '(' . substr($t,0,2) . ') ' . substr($t,2,4) . '-' . substr($t,6);
    return $tel;
}

/**
 * Retorna as cores de capa disponíveis para obras sem imagem.
 */
function cores_capa(): array {
    return ['capa-1', 'capa-2', 'capa-3', 'capa-4'];
}

/**
 * Retorna o emoji correspondente a uma categoria literária.
 */
function emoji_categoria(string $categoria): string {
    $emojis = [
        'Romance'          => '📖',
        'Fantasia'         => '🐉',
        'Terror'           => '👻',
        'Conto'            => '✍️',
        'Poesia'           => '🌸',
        'Ficção Científica'=> '🚀',
        'Aventura'         => '⚔️',
        'Drama'            => '🎭',
    ];
    return $emojis[$categoria] ?? '📚';
}
