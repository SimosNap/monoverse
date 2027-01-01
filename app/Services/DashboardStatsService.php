<?php
declare(strict_types=1);

namespace Monoverse\Services;

use Monoverse\Core\Database;
use PDOException;

final class DashboardStatsService
{
    public function __construct(private Database $database)
    {
    }

    /** Each group contains counts, or null if its query failed. */
    public function overview(bool $includeMembers): array
    {
        $now = time();
        $since = $now - 7 * 86400;

        $stats['chanzine'] = $this->counts(
            <<<'SQL'
            SELECT
                COUNT(CASE WHEN status = 'published' AND published_at IS NOT NULL THEN 1 END) AS published_articles,
                COUNT(CASE WHEN status = 'submitted' THEN 1 END) AS submitted_articles,
                COUNT(CASE WHEN status = 'draft' THEN 1 END) AS drafts
            FROM mv_articles
            SQL
        );

        // Count replies separately so a Ping with several Pongs still counts once.
        $stats['ping'] = $this->counts(
            <<<'SQL'
            SELECT
                COUNT(*) AS public_pings,
                COUNT(CASE WHEN published_at BETWEEN ? AND ? THEN 1 END) AS recent_pings,
                (
                    SELECT COUNT(*)
                    FROM community_post_comments c
                    JOIN community_posts p ON p.id = c.post_id
                    WHERE c.status = 'published' AND c.deleted_at IS NULL
                      AND p.status = 'published' AND p.deleted_at IS NULL AND p.visibility = 'public'
                ) AS public_pongs
            FROM community_posts
            WHERE status = 'published' AND deleted_at IS NULL AND visibility = 'public'
            SQL,
            [date('Y-m-d H:i:s', $since), date('Y-m-d H:i:s', $now)]
        );

        if ($includeMembers) {
            // Public profiles follow the same criteria as ProfileService::countPublicProfiles().
            $stats['members'] = $this->counts(
                <<<'SQL'
                SELECT
                    COUNT(*) AS registered_members,
                    COUNT(CASE WHEN created_at BETWEEN ? AND ? THEN 1 END) AS recent_members,
                    COUNT(CASE WHEN public_profile = 1 AND username <> '' THEN 1 END) AS public_profiles
                FROM profiles
                WHERE external_account_exists = 1
                SQL,
                [$since, $now]
            );
        }

        return $stats;
    }

    private function counts(string $sql, array $params = []): ?array
    {
        try {
            $row = $this->database->fetchOne($sql, $params);
            return $row === false ? null : array_map('intval', $row);
        } catch (PDOException $error) {
            error_log('Dashboard statistics unavailable (SQLSTATE ' . $error->getCode() . ')');
            return null;
        }
    }
}
