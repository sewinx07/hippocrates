<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';

final class AuthController
{
    private static function redirect(string $action): void
    {
        header('Location: index.php?action=' . $action);
        exit;
    }

    public static function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            self::redirect('mh_login');
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::addToast('error', 'Session expirée', 'Votre session a expiré. Veuillez réessayer.');
            self::redirect('mh_login');
        }

        $login = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $old = ['login' => $login];

        if ($login === '' || $password === '') {
            Security::addToast('error', 'Erreur', 'Veuillez remplir tous les champs obligatoires.');
            $_SESSION['hippocrates_old'] = $old;
            self::redirect('mh_login');
        }

        $pdo = Database::getConnexion();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :login_email OR username = :login_username LIMIT 1');
        $stmt->execute([':login_email' => $login, ':login_username' => $login]);
        $row = $stmt->fetch();

        if ($row === false || !password_verify($password, (string)$row['password'])) {
            Security::addToast('error', 'Erreur', 'Identifiant ou mot de passe incorrect.');
            $_SESSION['hippocrates_old'] = $old;
            self::redirect('mh_login');
        }
        if (($row['status'] ?? '') !== 'active') {
            Security::addToast('error', 'Erreur', 'Ce compte est bloqué. Contactez l\'administrateur.');
            $_SESSION['hippocrates_old'] = $old;
            self::redirect('mh_login');
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$row['id'];
        $_SESSION['username'] = (string)$row['username'];
        $_SESSION['full_name'] = (string)($row['full_name'] ?? $row['username'] ?? '');
        $_SESSION['role'] = (string)$row['role'];
        $_SESSION['last_activity'] = time();

        Security::addToast('success', 'Connexion réussie', 'Bienvenue sur Hippocrates.');
        $destination = ($row['role'] ?? '') === 'admin' ? 'mh_admin' : 'mh_front';
        self::redirect($destination);
    }

    public static function logout(): void
    {
        if (!Security::isAuthenticated()) {
            self::redirect('mh_login');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            self::redirect('home');
        }

        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            Security::addToast('error', 'Session expirée', 'Votre session a expiré. Veuillez réessayer.');
            self::redirect('home');
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
        Security::addToast('success', 'Déconnexion', 'Vous avez été déconnecté avec succès.');
        self::redirect('mh_login');
    }
}
