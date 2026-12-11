<?php
namespace GreenAir\Services;

use GreenAir\Models\Notification;
use GreenAir\Models\TreeFollower;
use GreenAir\Models\TreeHistory;
use GreenAir\Models\User;
use PDO;

/**
 * SpeciesCuratorService — Fluxo curado de novas espécies sugeridas pela IA ou comunidade
 * Mantém a integridade taxonômica da tabela `tree_species`:
 * 1) No cadastro da árvore, espécies inéditas viram propostas pendentes em `community_suggestions` (category='species')
 * 2) Na central /admin/sugestoes, o administrador revisa nome popular/científico e aprova em 1 clique,
 *    criando a espécie sem duplicatas e re-vinculando automaticamente a árvore originária.
 *
 * @package GreenAir\Services
 */
class SpeciesCuratorService
{
    /**
     * Valida e sanitiza uma proposta de nova espécie enviada pelo formulário
     *
     * @return array{common_name: string, scientific_name: string, confidence: int}|null
     */
    public static function sanitizeProposal(?string $commonName, ?string $scientificName = null, int $confidence = 0): ?array
    {
        $cleanCommon = self::cleanSingleLine((string) ($commonName ?? ''), 100);
        $cleanSci    = self::cleanSingleLine((string) ($scientificName ?? ''), 100);

        if ($cleanCommon === '' && $cleanSci !== '') {
            $cleanCommon = $cleanSci;
        }

        if (mb_strlen($cleanCommon) < 2) {
            return null;
        }

        // Ignora caso alguém envie literalmente "Não identificada"
        if (str_contains(self::normalize($cleanCommon), 'nao identificada')) {
            return null;
        }

        return [
            'common_name'     => $cleanCommon,
            'scientific_name' => $cleanSci,
            'confidence'      => max(0, min(100, $confidence)),
        ];
    }

    /**
     * Gera o título editorial para `community_suggestions` (máx. 150 caracteres)
     */
    public static function buildSuggestionTitle(array $proposal): string
    {
        $title = 'Nova espécie sugerida (IA): ' . ($proposal['common_name'] ?? 'Espécie');
        return mb_substr($title, 0, 150);
    }

    /**
     * Gera descrição estruturada legível para humanos e parseável na aprovação em 1 clique
     */
    public static function buildSuggestionDescription(array $proposal, int $treeId): string
    {
        $code = function_exists('specimen_code')
            ? specimen_code($treeId)
            : '#GA-' . str_pad((string) $treeId, 4, '0', STR_PAD_LEFT);

        $lines = [
            "Solicitação automática de inclusão no catálogo botânico gerada durante o registro da árvore {$code}.",
            'Nome popular: ' . $proposal['common_name'],
        ];

        if (($proposal['scientific_name'] ?? '') !== '') {
            $lines[] = 'Nome científico: ' . $proposal['scientific_name'];
        }
        if ((int) ($proposal['confidence'] ?? 0) > 0) {
            $lines[] = 'Confiança da IA: ' . (int) $proposal['confidence'] . '%';
        }
        $lines[] = "Árvore vinculada: {$code} (ID: {$treeId})";

        return implode("\n", $lines);
    }

    /**
     * Acrescenta nota padronizada de identificação por IA às observações da árvore sem duplicar
     */
    public static function appendObservationNote(string $existingObservations, array $proposal): string
    {
        $base = trim($existingObservations);
        $label = $proposal['common_name'];
        if (($proposal['scientific_name'] ?? '') !== '') {
            $label .= ' (' . $proposal['scientific_name'] . ')';
        }
        if ((int) ($proposal['confidence'] ?? 0) > 0) {
            $label .= ' — ' . (int) $proposal['confidence'] . '%';
        }

        $note = "Identificação sugerida por IA (aguardando curadoria): {$label}.";
        if (str_contains(mb_strtolower($base), mb_strtolower($proposal['common_name'])) && str_contains(mb_strtolower($base), 'sugerida por ia')) {
            return mb_substr($base, 0, 2000);
        }

        $combined = $base === '' ? $note : ($base . "\n" . $note);
        return mb_substr($combined, 0, 2000);
    }

    /**
     * Extrai dados estruturados (nome popular, nome científico e ID da árvore) de uma sugestão de categoria 'species'
     *
     * @return array{common_name: string, scientific_name: string, tree_id: ?int}|null
     */
    public static function extractProposalFromSuggestion(array $suggestion): ?array
    {
        if (($suggestion['category'] ?? '') !== 'species') {
            return null;
        }

        $desc  = (string) ($suggestion['description'] ?? '');
        $title = (string) ($suggestion['title'] ?? '');

        $common = '';
        $sci    = '';
        $treeId = null;

        if (preg_match('/^Nome popular:\s*(.+)$/miu', $desc, $m)) {
            $common = self::cleanSingleLine($m[1], 100);
        } elseif (preg_match('/Nova esp[eé]cie sugerida \(IA\):\s*(.+)$/iu', $title, $m)) {
            $common = self::cleanSingleLine($m[1], 100);
        } else {
            $common = self::cleanSingleLine($title, 100);
        }

        if (preg_match('/^Nome cient[ií]fico:\s*(.+)$/miu', $desc, $m)) {
            $sci = self::cleanSingleLine($m[1], 100);
        }

        if (preg_match('/[ÁA]rvore vinculada:.*?\(ID:\s*(\d+)\)/iu', $desc, $m)) {
            $parsedId = (int) $m[1];
            if ($parsedId > 0) {
                $treeId = $parsedId;
            }
        }

        if ($common === '') {
            return null;
        }

        return [
            'common_name'     => $common,
            'scientific_name' => $sci,
            'tree_id'         => $treeId,
        ];
    }

    /**
     * Cria uma proposta pendente em `community_suggestions` (evitando duplicata pendente para a mesma árvore)
     */
    public function createPendingProposal(PDO $db, int $userId, int $treeId, array $proposal): ?int
    {
        $title = self::buildSuggestionTitle($proposal);
        $desc  = self::buildSuggestionDescription($proposal, $treeId);

        // Evita duplicar solicitação pendente para o mesmo par árvore + título
        $check = $db->prepare(
            "SELECT id FROM community_suggestions
             WHERE category = 'species' AND status = 'pending' AND title = :title AND description LIKE :tree_ref
             LIMIT 1"
        );
        $check->execute([
            'title'    => $title,
            'tree_ref' => "%(ID: {$treeId})%",
        ]);
        $existingId = $check->fetchColumn();
        if ($existingId) {
            return (int) $existingId;
        }

        $stmt = $db->prepare(
            "INSERT INTO community_suggestions (user_id, category, title, description, status)
             VALUES (:uid, 'species', :title, :desc, 'pending')"
        );
        $ok = $stmt->execute([
            'uid'   => $userId,
            'title' => $title,
            'desc'  => $desc,
        ]);

        if (!$ok) {
            return null;
        }

        $suggestionId = (int) $db->lastInsertId();
        AuditService::log('species_proposal.create', 'suggestion', $suggestionId, [
            'tree_id'         => $treeId,
            'common_name'     => $proposal['common_name'],
            'scientific_name' => $proposal['scientific_name'],
        ]);

        return $suggestionId;
    }

    /**
     * Aprova uma proposta de espécie em 1 clique:
     * - Cria a espécie em `tree_species` (ou reutiliza caso já exista nome equivalente)
     * - Re-vincula automaticamente a árvore originária (se informada) e grava no `tree_history`
     * - Marca a sugestão como 'implemented', premia e notifica o autor + seguidores
     *
     * @return array{success: bool, species_id?: int, species_created?: bool, tree_updated?: bool, tree_id?: ?int, message: string}
     */
    public function approveAndLinkSpecies(
        PDO $db,
        array $suggestion,
        int $adminId,
        ?string $overrideCommonName = null,
        ?string $overrideScientificName = null,
        string $adminNote = ''
    ): array {
        $extracted = self::extractProposalFromSuggestion($suggestion);
        $commonInput = $overrideCommonName !== null && trim($overrideCommonName) !== ''
            ? $overrideCommonName
            : ($extracted['common_name'] ?? '');
        $sciInput = $overrideScientificName !== null
            ? $overrideScientificName
            : ($extracted['scientific_name'] ?? '');

        $proposal = self::sanitizeProposal($commonInput, $sciInput);
        if (!$proposal) {
            return [
                'success' => false,
                'message' => 'Informe um nome popular válido (mínimo 2 caracteres) para cadastrar a espécie.',
            ];
        }

        $treeId = $extracted['tree_id'] ?? null;
        $speciesId = 0;
        $speciesCreated = false;
        $treeUpdated = false;

        $db->beginTransaction();
        try {
            // 1. Verifica se já existe espécie equivalente em `tree_species` (evita duplicatas)
            $existingSpecies = $db->query("SELECT id, name, scientific_name FROM tree_species")->fetchAll();
            $targetCommonNorm = self::normalize($proposal['common_name']);
            $targetSciNorm    = self::normalize($proposal['scientific_name']);

            foreach ($existingSpecies as $sp) {
                $spCommonNorm = self::normalize((string) ($sp['name'] ?? ''));
                $spSciNorm    = self::normalize((string) ($sp['scientific_name'] ?? ''));
                if (
                    $spCommonNorm === $targetCommonNorm
                    || ($targetSciNorm !== '' && $spSciNorm !== '' && $spSciNorm === $targetSciNorm)
                ) {
                    $speciesId = (int) $sp['id'];
                    break;
                }
            }

            if ($speciesId === 0) {
                $ins = $db->prepare(
                    "INSERT INTO tree_species (name, scientific_name) VALUES (:name, :sci)"
                );
                $ins->execute([
                    'name' => $proposal['common_name'],
                    'sci'  => $proposal['scientific_name'] !== '' ? $proposal['scientific_name'] : null,
                ]);
                $speciesId = (int) $db->lastInsertId();
                $speciesCreated = true;
            }

            // 2. Re-vincula automaticamente a árvore originária (se existir)
            if ($treeId !== null) {
                $treeStmt = $db->prepare("SELECT id, status_id FROM trees WHERE id = :id LIMIT 1");
                $treeStmt->execute(['id' => $treeId]);
                $treeRow = $treeStmt->fetch();

                if ($treeRow) {
                    $db->prepare("UPDATE trees SET species_id = :sid WHERE id = :tid")
                        ->execute(['sid' => $speciesId, 'tid' => $treeId]);
                    $treeUpdated = true;
                }
            }

            // 3. Atualiza status da sugestão comunitária para 'implemented'
            $autoResponse = $adminNote !== ''
                ? $adminNote
                : sprintf(
                    'Espécie "%s"%s aprovada pela curadoria%s.',
                    $proposal['common_name'],
                    $proposal['scientific_name'] !== '' ? " ({$proposal['scientific_name']})" : '',
                    $treeUpdated ? ' e vinculada automaticamente à árvore ' . specimen_code($treeId) : ''
                );

            $db->prepare(
                "UPDATE community_suggestions
                 SET status = 'implemented', admin_response = :resp, reviewed_by = :rev, reviewed_at = NOW()
                 WHERE id = :id"
            )->execute([
                'resp' => $autoResponse,
                'rev'  => $adminId,
                'id'   => (int) $suggestion['id'],
            ]);

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return [
                'success' => false,
                'message' => 'Falha ao aprovar e vincular a espécie no banco de dados.',
            ];
        }

        // 4. Pós-transação: Prontuário, Pontos, Badges, Notificações, Auditoria e Cache
        $authorId = (int) ($suggestion['user_id'] ?? 0);
        if ($treeUpdated && $treeId !== null) {
            (new TreeHistory())->record(
                $treeId,
                $adminId,
                'suggestion_approved',
                null,
                null,
                sprintf(
                    'Espécie oficializada pela curadoria: %s%s.',
                    $proposal['common_name'],
                    $proposal['scientific_name'] !== '' ? " ({$proposal['scientific_name']})" : ''
                )
            );
            (new TreeFollower())->notifyFollowers(
                $treeId,
                'Espécie identificada em ' . specimen_code($treeId),
                'A curadoria confirmou a espécie "' . $proposal['common_name'] . '" para a árvore ' . specimen_code($treeId) . '.',
                $authorId
            );
        }

        if ($authorId > 0) {
            if (($suggestion['status'] ?? '') !== 'implemented' && ($suggestion['status'] ?? '') !== 'accepted') {
                (new User())->addPoints($authorId, POINTS_SUGGESTION_APPROVED);
                (new BadgeService())->checkAndAward($authorId);
            }
            (new Notification())->create(
                $authorId,
                'suggestion',
                'Espécie aprovada pela curadoria',
                sprintf(
                    'Sua sugestão de espécie "%s" foi aprovada e adicionada ao catálogo%s (+%d pts).',
                    $proposal['common_name'],
                    $treeUpdated && $treeId !== null ? ' e aplicada à árvore ' . specimen_code($treeId) : '',
                    POINTS_SUGGESTION_APPROVED
                ),
                $treeUpdated && $treeId !== null ? 'arvore/' . $treeId : 'comunidade/sugestoes'
            );
        }

        AuditService::log('species_proposal.approve', 'species', $speciesId, [
            'suggestion_id'   => (int) $suggestion['id'],
            'species_created' => $speciesCreated,
            'tree_id'         => $treeUpdated ? $treeId : null,
            'common_name'     => $proposal['common_name'],
            'scientific_name' => $proposal['scientific_name'],
        ]);
        StatsService::invalidateCache();

        $msg = $speciesCreated
            ? "Espécie \"{$proposal['common_name']}\" cadastrada no catálogo oficial"
            : "Espécie existente \"{$proposal['common_name']}\" reutilizada sem duplicata";
        if ($treeUpdated && $treeId !== null) {
            $msg .= ' e vinculada automaticamente à árvore ' . specimen_code($treeId) . '!';
        } else {
            $msg .= '!';
        }

        return [
            'success'         => true,
            'species_id'      => $speciesId,
            'species_created' => $speciesCreated,
            'tree_updated'    => $treeUpdated,
            'tree_id'         => $treeId,
            'message'         => $msg,
        ];
    }

    /**
     * Remove quebras de linha, tags HTML e espaços excedentes de campos curtos
     */
    private static function cleanSingleLine(string $value, int $maxLen): string
    {
        $stripped = strip_tags($value);
        $single = trim((string) preg_replace('/\s+/', ' ', $stripped));
        return mb_substr($single, 0, $maxLen);
    }

    /**
     * Normaliza texto (minúsculas, sem acentos/hífens) para detecção de duplicatas
     */
    private static function normalize(string $value): string
    {
        $v = mb_strtolower(trim($value));
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', '-' => ' ',
        ];
        return trim((string) preg_replace('/\s+/', ' ', strtr($v, $map)));
    }
}
