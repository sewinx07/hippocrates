<?php
declare(strict_types=1);

/**
 * Hippocrates - Layout partagé de l'espace professionnel.
 * CORE : structure/variables conservées, thème visuel uniquement.
 * Variables attendues : $pageTitle, $content, $currentUsername, $currentRole, $csrfToken.
 */
$pageTitle       = $pageTitle ?? 'Espace professionnel - Hippocrates';
$content         = $content ?? '';
$currentUsername = $currentUsername ?? '';
$currentRole     = $currentRole ?? '';

function nexus_e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$currentAction = (string)($_GET['action'] ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= nexus_e($pageTitle) ?></title>
    <link rel="stylesheet" href="views/layouts/nexus.css">
</head>
<body class="pro">
<div class="dashboard">
    <aside class="sidebar pro-sidebar">
        <a class="brand" href="index.php" aria-label="Hippocrates - Accueil">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 3v18"/><path d="M7 7c0 3 2 5 5 5s5-2 5-5"/><path d="M7 7H5a2 2 0 0 0-2 2v0a3 3 0 0 0 3 3h1"/><path d="M17 7h2a2 2 0 0 1 2 2v0a3 3 0 0 1-3 3h-1"/>
                </svg>
            </span>
            <span class="brand-name">Hippocrates</span>
        </a>
        <div class="sidebar-group">Espace professionnel</div>
        <a href="index.php?action=mod2_programs" class="<?= $currentAction === 'mod2_programs' ? 'active' : '' ?>"><span class="sidebar-icon">&#127891;</span> Programmes sportifs</a>
        <a href="index.php?action=mod4_manage" class="<?= $currentAction === 'mod4_manage' ? 'active' : '' ?>"><span class="sidebar-icon">&#128197;</span> Consultations</a>
        <a href="index.php?action=mod5_manage" class="<?= $currentAction === 'mod5_manage' ? 'active' : '' ?>"><span class="sidebar-icon">&#128218;</span> Publications</a>
        <div class="sidebar-group">Espace personnel</div>
        <a href="index.php?action=mod1_profile" class="<?= $currentAction === 'mod1_profile' ? 'active' : '' ?>"><span class="sidebar-icon">&#128100;</span> Mon profil</a>
        <a href="index.php?action=mod6_mental" class="<?= $currentAction === 'mod6_mental' ? 'active' : '' ?>"><span class="sidebar-icon">&#129504;</span> Bien-être</a>
    </aside>

    <div class="content-area">
        <header class="topbar">
            <h1><?= nexus_e($pageTitle) ?></h1>
            <div class="user-chip">
                <span class="avatar" aria-hidden="true"><?= nexus_e(mb_substr($currentUsername, 0, 1)) ?></span>
                <span>
                    <strong><?= nexus_e($currentUsername) ?></strong><br>
                    <span class="role-pill professionnel">Professionnel</span>
                </span>
                <form class="inline-form" method="post" action="index.php?action=mod1_logout">
                    <input type="hidden" name="csrf_token" value="<?= nexus_e($csrfToken) ?>">
                    <button type="submit" class="btn btn-sm btn-outline">Déconnexion</button>
                </form>
            </div>
        </header>

        <main class="page-content">
            <?= $content ?>
        </main>

        <footer class="content-footer">Hippocrates &middot; Espace professionnel &middot; ESPRIT 2026-2027</footer>
    </div>
</div>
</body>
</html>
