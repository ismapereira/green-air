<?php
namespace GreenAir\Controllers;

use GreenAir\Core\Request;
use GreenAir\Core\Validator;
use GreenAir\Models\CommunitySuggestion;
use GreenAir\Models\User;
use GreenAir\Services\AuthService;
use GreenAir\Services\BadgeService;
use Database;

/**
 * CommunityController — Sugestões da comunidade e roadmap participativo
 *
 * @package GreenAir\Controllers
 */
class CommunityController extends Controller
{
    /**
     * Lista de sugestões do usuário + sugestões aceitas da comunidade
     */
    public function suggestions(Request $request): void
    {
        $user = $this->auth();
        $model = new CommunitySuggestion();

        $this->view('community.suggestions', [
            'pageTitle'         => 'Comunidade & Sugestões — Green Air',
            'suggestions'       => $model->getUserSuggestions((int) $user['id'], 30),
            'publicSuggestions' => $model->getPublicSuggestions(10),
        ]);
    }

    /**
     * Formulário de nova sugestão
     */
    public function createSuggestion(Request $request): void
    {
        $this->view('community.create', [
            'pageTitle' => 'Nova Sugestão — Green Air',
        ]);
    }

    /**
     * Salvar nova sugestão da comunidade
     */
    public function storeSuggestion(Request $request): void
    {
        $this->validateCsrf();
        $user = $this->auth();
        $userId = (int) $user['id'];

        $category    = trim((string) $request->input('category', 'other'));
        $title       = trim((string) $request->input('title', ''));
        $description = trim((string) $request->input('description', ''));

        $validator = (new Validator())
            ->required('title', $title, 'Informe um título para a sugestão.')
            ->minLength('title', $title, 5, 'O título deve ter pelo menos 5 caracteres.')
            ->maxLength('title', $title, 150, 'O título deve ter no máximo 150 caracteres.')
            ->required('description', $description, 'Descreva os detalhes da sua sugestão.')
            ->minLength('description', $description, 10, 'A descrição deve ter pelo menos 10 caracteres.')
            ->maxLength('description', $description, 2000, 'A descrição deve ter no máximo 2000 caracteres.')
            ->in('category', $category, ['feature', 'species', 'improvement', 'bug', 'other'], 'Categoria inválida.');

        if ($validator->fails()) {
            $this->view('community.create', [
                'pageTitle' => 'Nova Sugestão — Green Air',
                'errors'    => $validator->errors(),
                'error'     => 'Corrija os campos destacados antes de enviar.',
                'old'       => [
                    'category'    => $category,
                    'title'       => $title,
                    'description' => $description,
                ],
            ]);
            return;
        }

        $model = new CommunitySuggestion();
        $model->createSuggestion($userId, $category, $title, $description);

        // Registrar pontos e log de contribuição
        (new User())->addPoints($userId, POINTS_TREE_SUGGESTION);
        $db = Database::getConnection();
        $db->prepare(
            "INSERT INTO contributions_log (user_id, tree_id, action, points_awarded)
             VALUES (:uid, NULL, 'suggestion', :pts)"
        )->execute([
            'uid' => $userId,
            'pts' => POINTS_TREE_SUGGESTION,
        ]);

        // Verificar conquistas e atualizar sessão
        $newBadges = (new BadgeService())->checkAndAward($userId);
        (new AuthService())->refreshSession($userId);

        $msg = 'Sugestão enviada com sucesso! +' . POINTS_TREE_SUGGESTION . ' pontos.';
        if (!empty($newBadges)) {
            $names = array_map(fn($b) => $b['name'], $newBadges);
            $msg .= ' Nova conquista: ' . implode(', ', $names) . '.';
        }
        $_SESSION['flash_success'] = $msg;
        $this->redirect('comunidade/sugestoes');
    }
}
