<?php
declare(strict_types=1);

/**
 * Hippocrates - Layout partagé du front office.
 * CORE : structure/variables conservées, thème visuel uniquement.
 * Variables attendues : $pageTitle, $content, $currentUsername, $currentRole, $csrfToken.
 */
$pageTitle       = $pageTitle ?? 'Hippocrates';
$content         = $content ?? '';
$currentUsername = $currentUsername ?? '';
$currentRole     = $currentRole ?? '';

/** Échappement systématique de toute variable dynamique. */
function nexus_e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$loggedIn = !empty($_SESSION['user_id']);
$currentAction = (string)($_GET['action'] ?? 'home');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Hippocrates - Plateforme de suivi du bien-être et de mise en relation avec les professionnels de santé.">
    <title><?= nexus_e($pageTitle) ?></title>
    <link rel="stylesheet" href="views/layouts/nexus.css">
</head>
<body class="front">
    <header class="site-header">
        <div class="shell header-inner">
            <a class="brand" href="index.php" aria-label="Hippocrates - Accueil">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3v18"/>
                        <path d="M7 7c0 3 2 5 5 5s5-2 5-5"/>
                        <path d="M7 7H5a2 2 0 0 0-2 2v0a3 3 0 0 0 3 3h1"/>
                        <path d="M17 7h2a2 2 0 0 1 2 2v0a3 3 0 0 1-3 3h-1"/>
                    </svg>
                </span>
                <span class="brand-name">Hippocrates</span>
            </a>

            <nav class="site-nav" aria-label="Navigation principale">
                <a href="index.php" class="<?= $currentAction === 'home' ? 'active' : '' ?>">Accueil</a>
                <?php if ($loggedIn): ?>
                    <a href="index.php?action=mod1_profile" class="<?= $currentAction === 'mod1_profile' ? 'active' : '' ?>">Mon profil</a>
                    <a href="index.php?action=mod2_activity" class="<?= $currentAction === 'mod2_activity' ? 'active' : '' ?>">Activité</a>
                    <a href="index.php?action=mod3_nutrition" class="<?= $currentAction === 'mod3_nutrition' ? 'active' : '' ?>">Nutrition</a>
                    <a href="index.php?action=mod4_appointments" class="<?= $currentAction === 'mod4_appointments' ? 'active' : '' ?>">Rendez-vous</a>
                    <a href="index.php?action=mod5_articles" class="<?= $currentAction === 'mod5_articles' ? 'active' : '' ?>">Articles</a>
                    <a href="index.php?action=mod6_mental" class="<?= $currentAction === 'mod6_mental' ? 'active' : '' ?>">Bien-être</a>
                    <?php if ($currentRole === 'admin'): ?>
                        <a href="index.php?action=mod1_admin_users">Administration</a>
                    <?php elseif ($currentRole === 'professionnel'): ?>
                        <a href="index.php?action=mod4_manage">Espace pro</a>
                    <?php endif; ?>
                    <span class="nav-user"><?= nexus_e($currentUsername) ?></span>
                    <form class="inline-form" method="post" action="index.php?action=mod1_logout">
                        <input type="hidden" name="csrf_token" value="<?= nexus_e($csrfToken) ?>">
                        <button type="submit" class="nav-pill">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a href="index.php?action=mod5_articles">Articles</a>
                    <a href="index.php?action=mod1_register">Inscription</a>
                    <a class="nav-pill" href="index.php?action=mod1_login">Connexion</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="page-main">
        <div class="shell">
            <?= $content ?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="shell">
            <div class="footer-divider"></div>
            <div class="footer-grid">
                <div class="footer-col">
                    <div class="footer-brand">
                        <span class="footer-brand-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3v18"/>
                                <path d="M7 7c0 3 2 5 5 5s5-2 5-5"/>
                                <path d="M7 7H5a2 2 0 0 0-2 2v0a3 3 0 0 0 3 3h1"/>
                                <path d="M17 7h2a2 2 0 0 1 2 2v0a3 3 0 0 1-3 3h-1"/>
                            </svg>
                        </span>
                        <span>Hippocrates</span>
                    </div>
                    <p class="footer-note">Une plateforme calme et claire pour suivre votre bien-être et rester en lien avec les professionnels de santé.</p>
                </div>
                <div class="footer-col">
                    <h2 class="footer-title">Parcours</h2>
                    <ul class="footer-links">
                        <li><a href="index.php?action=mod1_profile">Profil santé</a></li>
                        <li><a href="index.php?action=mod2_activity">Activité physique</a></li>
                        <li><a href="index.php?action=mod3_nutrition">Nutrition</a></li>
                        <li><a href="index.php?action=mod6_mental">Bien-être mental</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h2 class="footer-title">Espace</h2>
                    <ul class="footer-links">
                        <li><a href="index.php?action=mod4_appointments">Rendez-vous</a></li>
                        <li><a href="index.php?action=mod5_articles">Articles</a></li>
                        <?php if ($loggedIn): ?>
                            <li><a href="index.php?action=mod1_profile">Mon compte</a></li>
                        <?php else: ?>
                            <li><a href="index.php?action=mod1_login">Connexion</a></li>
                            <li><a href="index.php?action=mod1_register">Inscription</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="footer-col">
                    <h2 class="footer-title">Plateforme</h2>
                    <ul class="footer-links">
                        <li><a href="index.php">Accueil</a></li>
                        <li><a href="extensions/rdv/index.php">Rendez-vous avancés</a></li>
                        <li><a href="extensions/mental/index.php">Santé mentale avancée</a></li>
                        <li><a href="extensions/articles/index.php">Articles avancés</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span>Hippocrates - Suivi du bien-être et mise en relation avec les professionnels de santé.</span>
                <span>Projet Web Technologies, ESPRIT 2026-2027</span>
            </div>
        </div>
    </footer>
</body>
</html>
