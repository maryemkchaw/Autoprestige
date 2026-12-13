<?php
class AuthController extends Controller
{
    // GET : affiche le formulaire / POST : vérifie les identifiants
    public function login(): void
    {
        if (isset($_SESSION['admin'])) {
            unset($_SESSION['client'], $_SESSION['commande_envoyee']);
            $this->redirect('index.php?controller=admin&action=dashboard');
        }

        $erreur = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_is_valid($_POST['_token'] ?? null)) {
                $erreur = 'Le formulaire a expiré. Rechargez la page et réessayez.';
            } else {
                $login = isset($_POST['login']) && is_string($_POST['login'])
                    ? trim($_POST['login'])
                    : '';
                $password = isset($_POST['password']) && is_string($_POST['password'])
                    ? $_POST['password']
                    : '';

                try {
                    $admin = (new AdminModel())->findByLogin($login);
                } catch (PDOException $e) {
                    $admin = null;
                    $erreur = "Erreur d'accès à la base de données.";
                }

                if ($admin && password_verify($password, $admin['password'])) {
                    session_regenerate_id(true);
                    unset($_SESSION['client'], $_SESSION['commande_envoyee']);
                    $_SESSION['admin'] = $admin['login'];
                    $this->redirect('index.php?controller=admin&action=dashboard');
                }
                $erreur = $erreur ?? 'Login ou mot de passe incorrect.';
            }
        }

        $this->render('auth/login', ['title' => 'Connexion', 'erreur' => $erreur]);
    }

    public function connexion(): void
    {
        if (isset($_SESSION['admin'])) {
            $this->redirect('index.php?controller=admin&action=dashboard');
        }
        if (isset($_SESSION['client'])) {
            $this->redirectAfterClientLogin();
        }

        $erreur = null;
        $info = isset($_GET['msg']) && $_GET['msg'] === 'commande'
            ? 'Connectez-vous pour envoyer votre commande.'
            : null;
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = isset($_POST['email']) && is_string($_POST['email'])
                ? strtolower(trim($_POST['email']))
                : '';
            $password = isset($_POST['password']) && is_string($_POST['password'])
                ? $_POST['password']
                : '';

            if (!csrf_is_valid($_POST['_token'] ?? null)) {
                $erreur = 'Le formulaire a expiré. Rechargez la page et réessayez.';
            } else {
                $client = (new ClientModel())->findByEmail($email);
                if ($client !== null && password_verify($password, $client['password'])) {
                    session_regenerate_id(true);
                    unset($_SESSION['admin'], $_SESSION['commande_envoyee']);
                    $_SESSION['client'] = [
                        'code'  => (int) $client['code'],
                        'nom'   => $client['nom'],
                        'email' => $client['email'],
                    ];
                    $this->redirectAfterClientLogin();
                }
                $erreur = 'Adresse e-mail ou mot de passe incorrect.';
            }
        }

        $this->render('auth/connexion', [
            'title'  => 'Connexion client',
            'erreur' => $erreur,
            'info'   => $info,
            'email'  => $email,
        ]);
    }

    public function inscription(): void
    {
        if (isset($_SESSION['admin'])) {
            $this->redirect('index.php?controller=admin&action=dashboard');
        }
        if (isset($_SESSION['client'])) {
            $this->redirectAfterClientLogin();
        }

        $erreurs = [];
        $nom = '';
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = isset($_POST['nom']) && is_string($_POST['nom']) ? trim($_POST['nom']) : '';
            $email = isset($_POST['email']) && is_string($_POST['email'])
                ? strtolower(trim($_POST['email']))
                : '';
            $password = isset($_POST['password']) && is_string($_POST['password'])
                ? $_POST['password']
                : '';
            $confirmation = isset($_POST['confirmation']) && is_string($_POST['confirmation'])
                ? $_POST['confirmation']
                : '';

            if (!csrf_is_valid($_POST['_token'] ?? null)) {
                $erreurs[] = 'Le formulaire a expiré. Rechargez la page et réessayez.';
            } else {
                if ($nom === '' || strlen($nom) > 100) {
                    $erreurs[] = 'Indiquez un nom de 100 caractères maximum.';
                }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191) {
                    $erreurs[] = 'Indiquez une adresse e-mail valide.';
                }
                if (strlen($password) < 8) {
                    $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
                }
                if ($password !== $confirmation) {
                    $erreurs[] = 'La confirmation du mot de passe ne correspond pas.';
                }
                if (count($erreurs) === 0 && (new ClientModel())->findByEmail($email) !== null) {
                    $erreurs[] = 'Cette adresse e-mail possède déjà un compte.';
                }
            }

            if (count($erreurs) === 0) {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $clientCode = (new ClientModel())->createClient($nom, $email, $passwordHash);
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') {
                        throw $e;
                    }
                    $erreurs[] = 'Cette adresse e-mail possède déjà un compte.';
                }

                if (isset($clientCode)) {
                    session_regenerate_id(true);
                    unset($_SESSION['admin'], $_SESSION['commande_envoyee']);
                    $_SESSION['client'] = [
                        'code'  => $clientCode,
                        'nom'   => $nom,
                        'email' => $email,
                    ];
                    $this->redirectAfterClientLogin();
                }
            }
        }

        $this->render('auth/inscription', [
            'title'   => 'Créer un compte',
            'erreurs' => $erreurs,
            'nom'     => $nom,
            'email'   => $email,
        ]);
    }

    public function deconnexion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid($_POST['_token'] ?? null)) {
            $this->redirect('index.php');
        }
        unset($_SESSION['client'], $_SESSION['admin'], $_SESSION['commande_envoyee']);
        session_regenerate_id(true);
        $this->redirect('index.php');
    }

    public function logout(): void
    {
        unset($_SESSION['admin'], $_SESSION['client'], $_SESSION['commande_envoyee']);
        session_regenerate_id(true);
        $this->redirect('index.php');
    }

    private function redirectAfterClientLogin(): void
    {
        if (isset($_SESSION['panier']) && is_array($_SESSION['panier']) && count($_SESSION['panier']) > 0) {
            $this->redirect('index.php?controller=voiture&action=panier');
        }
        $this->redirect('index.php');
    }
}
