<?php
declare(strict_types=1);
$pageTitle = 'Accueil - Hippocrates';
$modules = [
    [
        'action' => 'mod1_profile',
        'title' => 'Mon profil santé',
        'description' => 'Vos informations essentielles, vos mesures et le suivi de votre évolution au même endroit.',
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>',
    ],
    [
        'action' => 'mod2_activity',
        'title' => 'Activité physique',
        'description' => 'Des séances claires, des objectifs réalistes et une vue simple sur vos progrès.',
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>',
    ],
    [
        'action' => 'mod3_nutrition',
        'title' => 'Nutrition',
        'description' => 'Suivez vos repas et vos habitudes alimentaires avec une lecture calme et utile.',
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c-3 2-6 5.5-6 9a6 6 0 0 0 12 0c0-3.5-3-7-6-9Z"/><path d="M9 14c.5 1.5 1.8 2.5 3 2.5s2.5-1 3-2.5"/></svg>',
    ],
    [
        'action' => 'mod4_appointments',
        'title' => 'Rendez-vous',
        'description' => 'Prenez contact avec un professionnel de santé et gardez vos consultations en ordre.',
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>',
    ],
    [
        'action' => 'mod5_articles',
        'title' => 'Articles santé',
        'description' => 'Des repères fiables pour mieux comprendre les sujets qui comptent pour vous.',
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>',
    ],
    [
        'action' => 'mod6_mental',
        'title' => 'Bien-être mental',
        'description' => 'Un espace discret pour suivre votre humeur, votre stress et vos moments de respiration.',
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M9.5 2a3.5 3.5 0 0 0-3.1 5.1A3.5 3.5 0 0 0 4 10.5c0 1 .4 1.9 1.1 2.5A3.5 3.5 0 0 0 7.5 19H10V5.5A3.5 3.5 0 0 0 9.5 2Z"/><path d="M14.5 2A3.5 3.5 0 0 1 17.6 7.1 3.5 3.5 0 0 1 20 10.5c0 1-.4 1.9-1.1 2.5A3.5 3.5 0 0 1 16.5 19H14V5.5A3.5 3.5 0 0 1 14.5 2Z"/></svg>',
    ],
    [
        'action' => 'rdv',
        'title' => 'Rendez-vous avancés',
        'description' => 'La version complète pour organiser les consultations avec plus de confort et de visibilité.',
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>',
    ],
    [
        'action' => 'mental',
        'title' => 'Santé mentale avancée',
        'description' => 'Un espace dédié au journal d’humeur, aux exercices et aux notifications de suivi.',
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 16l4-6 4 3 5-8"/></svg>',
    ],
];

function home_module_href(string $action): string
{
    $extensions = [
        'rdv' => 'extensions/rdv/index.php',
        'mental' => 'extensions/mental/index.php',
    ];
    if (isset($extensions[$action])) {
        return $extensions[$action];
    }
    return 'index.php?action=' . $action;
}

ob_start();
?>
<section class="home-hero">
    <div class="hero-intro">
        <p class="hero-eyebrow">Votre espace santé</p>
        <h1>Prenez soin de votre santé, en toute sérénité.</h1>
        <p class="hero-subtitle">Un espace clair pour suivre votre quotidien, comprendre vos besoins et rester en lien avec les bons professionnels.</p>
        <div class="hero-actions">
            <?php if (!empty($userId)): ?>
                <a class="btn btn-dark" href="index.php?action=mod1_profile">Accéder à mon espace</a>
                <a class="btn btn-outline" href="index.php?action=mod4_appointments">Prendre rendez-vous</a>
            <?php else: ?>
                <a class="btn btn-dark" href="index.php?action=mod1_register">Commencer maintenant</a>
                <a class="btn btn-outline" href="index.php?action=mod1_login">Se connecter</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero-panel" aria-label="Aperçu de la plateforme">
        <div class="hero-panel-top">
            <div class="panel-links" aria-label="Accès rapides">
                <a href="index.php?action=mod2_activity">Activité</a>
                <a href="index.php?action=mod3_nutrition">Nutrition</a>
                <a href="index.php?action=mod6_mental">Bien-être</a>
                <a href="index.php?action=mod5_articles">Articles</a>
            </div>
            <a class="btn btn-primary btn-sm" href="index.php?action=mod4_appointments">Prendre rendez-vous</a>
        </div>

        <div class="hero-stage">
            <div class="hero-glow hero-glow-a" aria-hidden="true"></div>
            <div class="hero-glow hero-glow-b" aria-hidden="true"></div>
            <div class="hero-glow hero-glow-c" aria-hidden="true"></div>
            <div class="hero-word" aria-hidden="true">Santé</div>

            <div class="hero-bubbles" aria-hidden="true">
                <span class="bubble bubble-1">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.4-7-10a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 5.6-7 10-7 10Z"/></svg>
                </span>
                <span class="bubble bubble-2">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                </span>
                <span class="bubble bubble-3">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18"/><path d="M7 7c0 3 2 5 5 5s5-2 5-5"/></svg>
                </span>
            </div>

            <div class="floating-card white">
                <span class="fc-label">Suivi quotidien</span>
                <strong>Un regard simple sur votre équilibre.</strong>
                <p>Activité, nutrition et bien-être réunis dans un même espace.</p>
            </div>

            <div class="floating-card dark">
                <span class="fc-label">Accompagnement</span>
                <strong>Des professionnels à votre écoute.</strong>
                <p>Planifiez vos rendez-vous avec clarté et confiance.</p>
            </div>
        </div>

        <div class="hero-panel-bottom">
            <a class="hero-cta-bar" href="index.php?action=mod4_appointments">
                <span>Prendre rendez-vous</span>
                <span class="hero-cta-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </span>
            </a>
        </div>
    </div>
</section>

<section class="services-section" aria-labelledby="services-title">
    <div class="section-heading">
        <h2 id="services-title">Nos services</h2>
        <p>Des espaces pensés pour vous accompagner avec douceur, clarté et continuité.</p>
    </div>

    <div class="services-grid">
        <?php foreach ($modules as $module): ?>
            <a class="service-card" href="<?= htmlspecialchars(home_module_href($module['action']), ENT_QUOTES, 'UTF-8') ?>">
                <div class="service-top">
                    <span class="service-icon" aria-hidden="true"><?= $module['icon'] ?></span>
                    <span class="service-fav" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.4-7-10a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 5.6-7 10-7 10Z"/></svg>
                    </span>
                </div>
                <h3><?= htmlspecialchars($module['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($module['description'], ENT_QUOTES, 'UTF-8') ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layouts/layout.php';
