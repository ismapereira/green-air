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
 *    e notificam automaticamente administradores e moderadores.
 * 2) Na central /admin/sugestoes, o administrador revisa nome popular/científico e aprova em 1 clique
 *    (com opção de aprovar e re-vincular em lote outras propostas pendentes equivalentes),
 *    criando a espécie sem duplicatas e re-vinculando automaticamente todas as árvores afetadas.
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
     * Verifica se duas propostas botânicas representam a mesma espécie (nome popular ou científico normalizado)
     */
    public static function proposalsMatch(array $a, array $b): bool
    {
        $aCommon = self::normalize((string) ($a['common_name'] ?? ''));
        $bCommon = self::normalize((string) ($b['common_name'] ?? ''));
        if ($aCommon !== '' && $bCommon !== '' && $aCommon === $bCommon) {
            return true;
        }

        $aSci = self::normalize((string) ($a['scientific_name'] ?? ''));
        $bSci = self::normalize((string) ($b['scientific_name'] ?? ''));
        if ($aSci !== '' && $bSci !== '' && $aSci === $bSci) {
            return true;
        }

        return false;
    }

    /**
     * Filtra, a partir de uma lista de sugestões pendentes/em análise, todas as propostas irmãs equivalentes
     * (evita queries N+1 e facilita aprovação em lote)
     *
     * @param array<int, array> $pendingRows
     * @param array<int, array{common_name: string, scientific_name?: string}> $targets
     * @return array<int, array{row: array, proposal: array}>
     */
    public static function filterMatchingSiblings(array $pendingRows, int $excludeId, array $targets): array
    {
        $matches = [];
        foreach ($pendingRows as $row) {
            if ((int) ($row['id'] ?? 0) === $excludeId) {
                continue;
            }
            $extracted = self::extractProposalFromSuggestion($row);
            if ($extracted === null) {
                continue;
            }
            foreach ($targets as $target) {
                if (self::proposalsMatch($extracted, $target)) {
                    $matches[] = [
                        'row'      => $row,
                        'proposal' => $extracted,
                    ];
                    break;
                }
            }
        }
        return $matches;
    }

    /**
     * Cria uma proposta pendente em `community_suggestions` (evitando duplicata pendente para a mesma árvore)
     * e notifica automaticamente administradores e moderadores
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

        // Alerta imediato no sino de notificações de administradores e moderadores
        $code = function_exists('specimen_code')
            ? specimen_code($treeId)
            : '#GA-' . str_pad((string) $treeId, 4, '0', STR_PAD_LEFT);
        $sciLabel = ($proposal['scientific_name'] ?? '') !== '' ? " ({$proposal['scientific_name']})" : '';
        (new Notification())->notifyAdmins(
            'species_proposal',
            'Nova espécie sugerida via IA',
            "Espécie \"{$proposal['common_name']}\"{$sciLabel} sugerida para a árvore {$code}. Revise e aprove em 1 clique na central de moderação.",
            'admin/sugestoes?tab=community&status=pending',
            $userId
        );

        return $suggestionId;
    }

    /**
     * Aprova uma proposta de espécie em 1 clique (com suporte opcional a aprovação em lote de propostas irmãs):
     * - Cria a espécie em `tree_species` (ou reutiliza caso já exista nome equivalente)
     * - Re-vincula automaticamente a árvore originária (e árvores irmãs se $alsoApproveSiblings = true)
     * - Marca as sugestões como 'implemented', premia e notifica autores + seguidores
     *
     * @return array{success: bool, species_id?: int, species_created?: bool, tree_updated?: bool, tree_id?: ?int, siblings_approved?: int, trees_updated?: int, message: string}
     */
    public function approveAndLinkSpecies(
        PDO $db,
        array $suggestion,
        int $adminId,
        ?string $overrideCommonName = null,
        ?string $overrideScientificName = null,
        string $adminNote = '',
        bool $alsoApproveSiblings = false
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

        // Coleta propostas irmãs equivalentes antes de abrir transação (caso aprovação em lote esteja ativada)
        $siblingEntries = [];
        if ($alsoApproveSiblings) {
            $pendingRows = $db->query(
                "SELECT id, user_id, category, title, description, status
                 FROM community_suggestions
                 WHERE category = 'species' AND status IN ('pending', 'reviewed')"
            )->fetchAll();

            $targets = [$proposal];
            if ($extracted !== null) {
                $targets[] = $extracted;
            }
            $siblingEntries = self::filterMatchingSiblings($pendingRows, (int) $suggestion['id'], $targets);
        }

        $primaryTreeId = $extracted['tree_id'] ?? null;
        $speciesId = 0;
        $speciesCreated = false;
        $primaryTreeUpdated = false;
        $updatedTreeIds = [];
        $approvedRecords = []; // Para disparo pós-transação de pontos, badges e notificações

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

            // 2. Processa a proposta principal + eventuais propostas irmãs selecionadas em lote
            $queue = [[
                'row'     => $suggestion,
                'tree_id' => $primaryTreeId,
                'primary' => true,
            ]];
            foreach ($siblingEntries as $sib) {
                $queue[] = [
                    'row'     => $sib['row'],
                    'tree_id' => $sib['proposal']['tree_id'] ?? null,
                    'primary' => false,
                ];
            }

            $checkTreeStmt  = $db->prepare("SELECT id FROM trees WHERE id = :id LIMIT 1");
            $updateTreeStmt = $db->prepare("UPDATE trees SET species_id = :sid WHERE id = :tid");
            $updateSugStmt  = $db->prepare(
                "UPDATE community_suggestions
                 SET status = 'implemented', admin_response = :resp, reviewed_by = :rev, reviewed_at = NOW()
                 WHERE id = :id"
            );

            foreach ($queue as $item) {
                $row = $item['row'];
                $tid = $item['tree_id'];
                $didUpdateTree = false;

                if ($tid !== null && !in_array($tid, $updatedTreeIds, true)) {
                    $checkTreeStmt->execute(['id' => $tid]);
                    if ($checkTreeStmt->fetchColumn()) {
                        $updateTreeStmt->execute(['sid' => $speciesId, 'tid' => $tid]);
                        $updatedTreeIds[] = $tid;
                        $didUpdateTree = true;
                        if ($item['primary']) {
                            $primaryTreeUpdated = true;
                        }
                    }
                }

                $autoResponse = ($item['primary'] && $adminNote !== '')
                    ? $adminNote
                    : sprintf(
                        'Espécie "%s"%s aprovada pela curadoria%s.',
                        $proposal['common_name'],
                        $proposal['scientific_name'] !== '' ? " ({$proposal['scientific_name']})" : '',
                        $didUpdateTree && $tid !== null ? ' e vinculada automaticamente à árvore ' . specimen_code($tid) : ''
                    );

                $updateSugStmt->execute([
                    'resp' => $autoResponse,
                    'rev'  => $adminId,
                    'id'   => (int) $row['id'],
                ]);

                $approvedRecords[] = [
                    'suggestion_id' => (int) $row['id'],
                    'author_id'     => (int) ($row['user_id'] ?? 0),
                    'prev_status'   => (string) ($row['status'] ?? ''),
                    'tree_id'       => $didUpdateTree ? $tid : null,
                ];
            }

            $db->commit();
        } catch (\Throwable) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return [
                'success' => false,
                'message' => 'Falha ao aprovar e vincular a espécie no banco de dados.',
            ];
        }

        // 3. Pós-transação: Prontuário, Pontos, Badges, Notificações, Auditoria e Cache
        $historyModel  = new TreeHistory();
        $followerModel = new TreeFollower();
        $userModel     = new User();
        $badgeService  = new BadgeService();
        $notifModel    = new Notification();

        foreach ($approvedRecords as $rec) {
            $recTreeId = $rec['tree_id'];
            $authorId  = $rec['author_id'];

            if ($recTreeId !== null) {
                $historyModel->record(
                    $recTreeId,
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
                $followerModel->notifyFollowers(
                    $recTreeId,
                    'Espécie identificada em ' . specimen_code($recTreeId),
                    'A curadoria confirmou a espécie "' . $proposal['common_name'] . '" para a árvore ' . specimen_code($recTreeId) . '.',
                    $authorId
                );
            }

            if ($authorId > 0) {
                if (!in_array($rec['prev_status'], ['implemented', 'accepted'], true)) {
                    $userModel->addPoints($authorId, POINTS_SUGGESTION_APPROVED);
                    $badgeService->checkAndAward($authorId);
                }
                $notifModel->create(
                    $authorId,
                    'suggestion',
                    'Espécie aprovada pela curadoria',
                    sprintf(
                        'Sua sugestão de espécie "%s" foi aprovada e adicionada ao catálogo%s (+%d pts).',
                        $proposal['common_name'],
                        $recTreeId !== null ? ' e aplicada à árvore ' . specimen_code($recTreeId) : '',
                        POINTS_SUGGESTION_APPROVED
                    ),
                    $recTreeId !== null ? 'arvore/' . $recTreeId : 'comunidade/sugestoes'
                );
            }
        }

        $siblingsApproved = count($siblingEntries);
        $treesUpdatedCount = count($updatedTreeIds);

        AuditService::log('species_proposal.approve', 'species', $speciesId, [
            'suggestion_id'     => (int) $suggestion['id'],
            'species_created'   => $speciesCreated,
            'siblings_approved' => $siblingsApproved,
            'trees_updated_ids' => $updatedTreeIds,
            'common_name'       => $proposal['common_name'],
            'scientific_name'   => $proposal['scientific_name'],
        ]);
        StatsService::invalidateCache();

        $msg = $speciesCreated
            ? "Espécie \"{$proposal['common_name']}\" cadastrada no catálogo oficial"
            : "Espécie existente \"{$proposal['common_name']}\" reutilizada sem duplicata";

        if ($treesUpdatedCount > 1) {
            $msg .= " e vinculada automaticamente a {$treesUpdatedCount} árvores";
        } elseif ($treesUpdatedCount === 1) {
            $msg .= ' e vinculada automaticamente à árvore ' . specimen_code($updatedTreeIds[0]);
        }

        if ($siblingsApproved > 0) {
            $msg .= " (incluindo {$siblingsApproved} proposta(s) pendente(s) equivalente(s) aprovada(s) em lote)";
        }
        $msg .= '!';

        return [
            'success'           => true,
            'species_id'        => $speciesId,
            'species_created'   => $speciesCreated,
            'tree_updated'      => $primaryTreeUpdated,
            'tree_id'           => $primaryTreeId,
            'siblings_approved' => $siblingsApproved,
            'trees_updated'     => $treesUpdatedCount,
            'message'           => $msg,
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
