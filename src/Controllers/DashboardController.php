<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Models\User;
use GreenAir\Models\Badge;
use GreenAir\Models\TreeFollower;
use GreenAir\Services\UploadService;
use GreenAir\Services\AuthService;
use GreenAir\Services\GoogleAuthService;
use GreenAir\Services\StatsService;
use GreenAir\Services\BadgeService;
use Database;

/**
 * DashboardController — Painel do Contribuidor, Conquistas, Ranking e Perfil
 *
 * @package GreenAir\Controllers
 */
class DashboardController extends Controller
{
    /**
     * Painel principal do usuário logado
     */
    public function index(Request $request): void
    {
        $user = $this->auth();
        $userId = (int) $user['id'];
        $userModel = new User();

        // Sincronizar dados atualizados do banco (pontos/nível sempre frescos)
        $freshUser = $userModel->findWithLevel($userId) ?? $user;
        $totalTrees = $userModel->countTrees($userId);
        $myTrees = $userModel->getUserTrees($userId, 12);
        $followedTrees = (new TreeFollower())->getFollowedTreesByUser($userId, 8);

        $badgeModel = new Badge();
        $recentBadges = $badgeModel->getUserBadges($userId);

        // Calcular progresso até o próximo nível
        $nextLevel = $this->getNextLevelProgress((int) ($freshUser['points'] ?? 0));

        $this->view('dashboard.index', [
            'pageTitle'     => 'Meu Painel — Green Air',
            'user'          => $freshUser,
            'emailVerified' => $userModel->isUserEmailVerified($freshUser),
            'totalTrees'    => $totalTrees,
            'myTrees'       => $myTrees,
            'followedTrees' => $followedTrees,
            'recentBadges'  => array_slice($recentBadges, 0, 4),
            'totalBadges'  => count($recentBadges),
            'nextLevel'    => $nextLevel,
        ]);
    }

    /**
     * Página de Badges (Conquistas) com progresso real por critério
     */
    public function badges(Request $request): void
    {
        $user = $this->auth();
        $userId = (int) $user['id'];

        // Garantir sincronização de novas conquistas elegíveis e obter progresso
        $badgeService = new BadgeService();
        $badgeService->checkAndAward($userId);

        $allBadges = $badgeService->getBadgesWithProgress($userId);
        $unlockedCount = count(array_filter($allBadges, fn($b) => !empty($b['unlocked_at'])));

        $this->view('dashboard.badges', [
            'pageTitle'     => 'Minhas Conquistas — Green Air',
            'allBadges'     => $allBadges,
            'unlockedCount' => $unlockedCount,
            'totalBadges'   => count($allBadges),
        ]);
    }

    /**
     * Ranking de contribuidores (público)
     */
    public function ranking(Request $request): void
    {
        $statsService = new StatsService();

        $this->view('dashboard.ranking', [
            'pageTitle'    => 'Ranking de Guardiões — Green Air',
            'contributors' => $statsService->getTopContributors(30),
            'summary'      => $statsService->getSummary(),
        ]);
    }

    /**
     * Formulário de edição de perfil
     */
    public function profileForm(Request $request): void
    {
        $user = $this->auth();
        $userModel = new User();
        $fullUser = $userModel->findWithLevel((int) $user['id']);

        $this->view('dashboard.profile', [
            'pageTitle'     => 'Meu Perfil — Green Air',
            'user'          => $fullUser,
            'nextLevel'     => $this->getNextLevelProgress((int) ($fullUser['points'] ?? 0)),
            'emailVerified' => $fullUser ? $userModel->isUserEmailVerified($fullUser) : true,
            'hasGoogle'     => !empty($fullUser['google_id']),
            'googleEnabled' => (new GoogleAuthService())->isConfigured(),
        ]);
    }

    /**
     * Processa atualização do perfil com validação completa
     */
    public function updateProfile(Request $request): void
    {
        $this->validateCsrf();
        $user = $this->auth();
        $userId = (int) $user['id'];
        $userModel = new User();
        $uploadService = new UploadService();

        $name = trim((string) $request->input('name', ''));
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $passwordConfirm = (string) $request->input('password_confirm', '');

        $errors = [];
        if ($name === '' || mb_strlen($name) < 3) {
            $errors['name'] = 'Nome deve ter pelo menos 3 caracteres.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Informe um e-mail válido.';
        } elseif ($userModel->emailExists($email, $userId)) {
            $errors['email'] = 'Este e-mail já está em uso por outra conta.';
        }
        if ($password !== '') {
            if (mb_strlen($password) < 6) {
                $errors['password'] = 'A nova senha deve ter pelo menos 6 caracteres.';
            } elseif ($passwordConfirm !== '' && $password !== $passwordConfirm) {
                $errors['password_confirm'] = 'A confirmação de senha não coincide.';
            }
        }

        if (!empty($errors)) {
            $fullUser = $userModel->findWithLevel($userId);
            $this->view('dashboard.profile', [
                'pageTitle'     => 'Meu Perfil — Green Air',
                'user'          => $fullUser,
                'nextLevel'     => $this->getNextLevelProgress((int) ($fullUser['points'] ?? 0)),
                'emailVerified' => $fullUser ? $userModel->isUserEmailVerified($fullUser) : true,
                'hasGoogle'     => !empty($fullUser['google_id']),
                'googleEnabled' => (new GoogleAuthService())->isConfigured(),
                'errors'        => $errors,
                'error'         => 'Corrija os campos destacados abaixo.',
            ]);
            return;
        }

        $data = [
            'name'  => $name,
            'email' => $email,
        ];
        if ($password !== '') {
            $data['password'] = $password;
        }

        $photoFile = $request->file('photo');
        if ($photoFile && $photoFile['error'] === UPLOAD_ERR_OK) {
            $uploadResult = $uploadService->uploadImage($photoFile, UPLOAD_USERS, 'user');
            if (!$uploadResult['success']) {
                $fullUser = $userModel->findWithLevel($userId);
                $this->view('dashboard.profile', [
                    'pageTitle'     => 'Meu Perfil — Green Air',
                    'user'          => $fullUser,
                    'nextLevel'     => $this->getNextLevelProgress((int) ($fullUser['points'] ?? 0)),
                    'emailVerified' => $fullUser ? $userModel->isUserEmailVerified($fullUser) : true,
                    'hasGoogle'     => !empty($fullUser['google_id']),
                    'googleEnabled' => (new GoogleAuthService())->isConfigured(),
                    'errors'        => ['photo' => $uploadResult['message']],
                    'error'         => $uploadResult['message'],
                ]);
                return;
            }
            if (!empty($user['photo'])) {
                $uploadService->delete($user['photo'], UPLOAD_USERS);
            }
            $data['photo'] = $uploadResult['filename'];
        }

        $userModel->updateProfile($userId, $data);
        (new AuthService())->refreshSession($userId);

        $_SESSION['flash_success'] = 'Perfil atualizado com sucesso!';
        $this->redirect('perfil');
    }

    /**
     * Calcula informações do próximo nível de gamificação
     */
    private function getNextLevelProgress(int $points): array
    {
        $db = Database::getConnection();
        $levels = $db->query("SELECT * FROM user_levels ORDER BY min_points ASC")->fetchAll();

        $current = $levels[0] ?? ['name' => 'Bronze', 'min_points' => 0];
        $next = null;

        foreach ($levels as $lvl) {
            if ($points >= (int) $lvl['min_points']) {
                $current = $lvl;
            } else {
                $next = $lvl;
                break;
            }
        }

        if (!$next) {
            return [
                'currentName' => $current['name'],
                'nextName'    => null,
                'remaining'   => 0,
                'percent'     => 100,
            ];
        }

        $span = max(1, (int) $next['min_points'] - (int) $current['min_points']);
        $progress = max(0, $points - (int) $current['min_points']);
        $percent = min(100, (int) round(($progress / $span) * 100));

        return [
            'currentName' => $current['name'],
            'nextName'    => $next['name'],
            'remaining'   => max(0, (int) $next['min_points'] - $points),
            'percent'     => $percent,
        ];
    }
}
