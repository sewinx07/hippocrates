<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/UserModel.php';

/**
 * Authentification minimale du module (session, mot de passe haché, rôles, CSRF).
 * API identique à celle utilisée par les autres modules : requireAuth(), requireRole(), getCsrfToken().
 * Intégration : remplacer ce fichier par l'AuthController du module Utilisateurs de l'équipe.
 */
class AuthController
{
    /** Redirige vers la page de connexion si personne n'est connecté. */
    public static function requireAuth(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: index.php?action=login');
            exit;
        }
    }

    /** Exige un rôle précis (ex. « admin »). */
    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? '') !== $role) {
            http_response_code(403);
            die('403 - Accès refusé.');
        }
    }

    /** Exige l'un des rôles listés (ex. professionnel ou admin). */
    public static function requireAnyRole(array $roles): void
    {
        self::requireAuth();
        if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
            http_response_code(403);
            die('403 - Accès refusé.');
        }
    }

    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    public function showLogin(array $errors = [], string $oldLogin = ''): void
    {
        if (!empty($_SESSION['user_id'])) {
            header('Location: index.php?action=' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard' : 'articles'));
            exit;
        }
        $csrfToken = $this->getCsrfToken();
        $notice = null;
        if (($_GET['notice'] ?? '') === 'logged_out') {
            $notice = ['type' => 'success', 'text' => 'Vous êtes déconnecté.'];
        }
        require __DIR__ . '/../views/frontoffice/login.php';
    }

    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            die('405 - Méthode non autorisée.');
        }
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }

        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $errors = [];
        if ($login === '' || mb_strlen($login) > 150) {
            $errors[] = 'Saisissez votre nom d\'utilisateur ou votre e-mail.';
        }
        if ($password === '') {
            $errors[] = 'Saisissez votre mot de passe.';
        }
        if ($errors) {
            $this->showLogin($errors, $login);
            return;
        }

        $user = UserModel::findByLogin($login);
        // Message volontairement identique dans les deux cas (pas d'énumération de comptes).
        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            $this->showLogin(['Identifiants incorrects.'], $login);
            return;
        }

        session_regenerate_id(true); // contre la fixation de session
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['role'] = $user->getRole();

        // Redirection selon le rôle : Back Office pour l'admin, Front Office sinon.
        header('Location: index.php?action=' . ($user->getRole() === 'admin' ? 'admin_dashboard' : 'articles'));
        exit;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        }
        session_destroy();
        header('Location: index.php?action=login&notice=logged_out');
        exit;
    }
}
