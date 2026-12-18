<?php

declare(strict_types=1);

namespace OCA\AdminPage\Service;

use OCP\IDBConnection;

/**
 * What a member handover would do, read-only, for the admin page's
 * Organization Members.
 *
 * The handover itself is the organization app's account handover, which runs
 * projectcreatoraio's ProjectHandoverService::handoverUserInOrganization. This
 * mirrors that method's selection so the preview names exactly what it moves:
 *
 *  - the projects the source owns or is in (project group membership); the
 *    target joins each one and takes over the ones the source owns;
 *  - the Deck boards of those projects the source owns; with remapDeckContent
 *    the source's cards (owned or assigned) on those boards go to the target;
 *  - nothing else: cards assigned to the source on boards they do not own stay
 *    with them, the same as superadminpage's handover and Deck's own transfer.
 *    Those are listed so the admin can reassign them in Deck.
 *
 * The organization app's dry run returns counts only and records a job for
 * every preview, which would fill the Handovers history; hence this query.
 */
class MemberHandoverService {
    use SqlDialectTrait;

    private const DONE_STACK = 'Approved/Done';

    public function __construct(
        private IDBConnection $db,
    ) {
    }

    public function isMember(int $orgId, string $uid): bool {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM *PREFIX*organization_members WHERE organization_id = ? AND user_uid = ?'
        );
        $stmt->execute([$orgId, $uid]);
        return $stmt->fetch() !== false;
    }

    /**
     * @return array{
     *   sourceUserId: string,
     *   targetUserId: ?string,
     *   projects: list<array{id: int, name: string, owned: bool, targetIsMember: ?bool}>,
     *   boards: list<array{boardId: int, title: string, projectId: int, projectName: string, cards: int}>,
     *   cardsStaying: list<array{projectId: int, projectName: string, cards: int}>,
     *   ownsWork: bool
     * }
     */
    public function preview(int $orgId, string $sourceUid, ?string $targetUid): array {
        $projects = $this->projects($orgId, $sourceUid, $targetUid);
        $boards = $this->ownedBoards($orgId, $sourceUid);

        $ownsWork = $boards !== [];
        foreach ($projects as $project) {
            if ($project['owned']) {
                $ownsWork = true;
                break;
            }
        }

        return [
            'sourceUserId' => $sourceUid,
            'targetUserId' => $targetUid,
            'projects' => $projects,
            'boards' => $boards,
            'cardsStaying' => $this->cardsStaying($orgId, $sourceUid),
            'ownsWork' => $ownsWork,
        ];
    }

    /**
     * The projects the handover touches: owned by the source or with the source
     * in the project group, as ProjectMapper's findOwnedByUserAndOrganization
     * and findByUserIdAndOrganizationId select them.
     *
     * @return list<array{id: int, name: string, owned: bool, targetIsMember: ?bool}>
     */
    private function projects(int $orgId, string $sourceUid, ?string $targetUid): array {
        $targetSql = $targetUid === null
            ? 'NULL AS target_in'
            : 'CASE WHEN EXISTS (SELECT 1 FROM *PREFIX*group_user gt WHERE gt.gid = p.project_group_gid AND gt.uid = ?) THEN 1 ELSE 0 END AS target_in';
        $sql = "SELECT p.id, p.name, p.owner_id, $targetSql
                FROM *PREFIX*custom_projects p
                WHERE p.organization_id = ?
                  AND (p.owner_id = ?
                       OR EXISTS (SELECT 1 FROM *PREFIX*group_user gs WHERE gs.gid = p.project_group_gid AND gs.uid = ?))
                ORDER BY p.name ASC, p.id ASC";
        $params = $targetUid === null ? [] : [$targetUid];
        array_push($params, $orgId, $sourceUid, $sourceUid);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $out = [];
        while (($row = $stmt->fetch()) !== false) {
            $out[] = [
                'id' => (int)$row['id'],
                'name' => (string)($row['name'] ?? ''),
                'owned' => (string)$row['owner_id'] === $sourceUid,
                'targetIsMember' => $row['target_in'] === null ? null : ((int)$row['target_in'] === 1),
            ];
        }
        return $out;
    }

    /**
     * The boards that change owner: a board of one of those projects that the
     * source owns (transferDeckBoard checks the board's owner, not the
     * project's). `cards` counts the cards remapDeckContent moves to the
     * target: those the source made or is assigned to.
     *
     * @return list<array{boardId: int, title: string, projectId: int, projectName: string, cards: int}>
     */
    private function ownedBoards(int $orgId, string $sourceUid): array {
        $boardId = $this->castInt('p.board_id');
        $sql = "SELECT b.id AS board_id, b.title, p.id AS project_id, p.name AS project_name,
                       (SELECT COUNT(DISTINCT c.id)
                          FROM *PREFIX*deck_cards c
                          JOIN *PREFIX*deck_stacks s ON s.id = c.stack_id
                         WHERE s.board_id = b.id AND c.deleted_at = 0
                           AND (c.owner = ?
                                OR EXISTS (SELECT 1 FROM *PREFIX*deck_assigned_users a
                                            WHERE a.card_id = c.id AND a.type = 0 AND a.participant = ?))
                       ) AS cards
                FROM *PREFIX*custom_projects p
                JOIN *PREFIX*deck_boards b ON b.id = $boardId
                WHERE p.organization_id = ?
                  AND b.owner = ?
                  AND b.deleted_at = 0
                  AND (p.owner_id = ?
                       OR EXISTS (SELECT 1 FROM *PREFIX*group_user gs WHERE gs.gid = p.project_group_gid AND gs.uid = ?))
                ORDER BY p.name ASC, b.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sourceUid, $sourceUid, $orgId, $sourceUid, $sourceUid, $sourceUid]);

        $out = [];
        $seen = [];
        while (($row = $stmt->fetch()) !== false) {
            $id = (int)$row['board_id'];
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $out[] = [
                'boardId' => $id,
                'title' => (string)($row['title'] ?? ''),
                'projectId' => (int)$row['project_id'],
                'projectName' => (string)($row['project_name'] ?? ''),
                'cards' => (int)$row['cards'],
            ];
        }
        return $out;
    }

    /**
     * Open cards assigned to the source on this organisation's project boards
     * the source does not own: the handover leaves these with them.
     *
     * @return list<array{projectId: int, projectName: string, cards: int}>
     */
    private function cardsStaying(int $orgId, string $sourceUid): array {
        $boardId = $this->castInt('p.board_id');
        $sql = "SELECT p.id AS project_id, p.name AS project_name, COUNT(DISTINCT c.id) AS cards
                FROM *PREFIX*custom_projects p
                JOIN *PREFIX*deck_boards b ON b.id = $boardId
                JOIN *PREFIX*deck_stacks s ON s.board_id = b.id
                JOIN *PREFIX*deck_cards c ON c.stack_id = s.id
                JOIN *PREFIX*deck_assigned_users a ON a.card_id = c.id AND a.type = 0 AND a.participant = ?
                WHERE p.organization_id = ?
                  AND b.deleted_at = 0
                  AND (b.owner IS NULL OR b.owner <> ?)
                  AND c.deleted_at = 0
                  AND c.archived = false
                  AND c.done IS NULL
                  AND s.title <> ?
                GROUP BY p.id, p.name
                ORDER BY p.name ASC, p.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sourceUid, $orgId, $sourceUid, self::DONE_STACK]);

        $out = [];
        while (($row = $stmt->fetch()) !== false) {
            $out[] = [
                'projectId' => (int)$row['project_id'],
                'projectName' => (string)($row['project_name'] ?? ''),
                'cards' => (int)$row['cards'],
            ];
        }
        return $out;
    }
}
