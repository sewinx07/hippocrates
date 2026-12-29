<?php
declare(strict_types=1);

if (!function_exists('e')) {
    /** Échappe une valeur avant affichage (protection XSS). */
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('url_for')) {
    /** Construit un lien du module : url_for('articles', ['page' => 2]) -> index.php?action=articles&page=2 */
    function url_for(string $action, array $params = []): string
    {
        return 'index.php?' . http_build_query(['action' => $action] + $params);
    }
}

if (!function_exists('excerpt')) {
    /** Début d'un texte (sans retours à la ligne), tronqué proprement. */
    function excerpt(string $text, int $length = 140): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', $text));
        return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length)) . '…' : $text;
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date): string
    {
        return ($date === null || $date === '') ? '—' : substr($date, 0, 10);
    }
}

if (!function_exists('status_label')) {
    function status_label(string $status): string
    {
        return ['draft' => 'Brouillon', 'pending' => 'En attente', 'published' => 'Publié', 'rejected' => 'Rejeté'][$status] ?? $status;
    }
}

if (!function_exists('current_return_url')) {
    /** URL courante (sans le message flash), pour revenir à la même page après un POST. */
    function current_return_url(): string
    {
        parse_str((string) ($_SERVER['QUERY_STRING'] ?? ''), $query);
        unset($query['notice']);
        return 'index.php?' . http_build_query($query);
    }
}

if (!function_exists('filter_params')) {
    /** Paramètres d'URL non vides à conserver d'une page à l'autre (recherche, filtres, tri). */
    function filter_params(array $filters, array $keys = ['q', 'category', 'status', 'sort']): array
    {
        $params = [];
        foreach ($keys as $key) {
            if (!empty($filters[$key]) && !($key === 'sort' && $filters[$key] === 'recent')) {
                $params[$key] = $filters[$key];
            }
        }
        return $params;
    }
}
