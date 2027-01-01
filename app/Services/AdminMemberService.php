<?php
declare(strict_types=1);

namespace Monoverse\Services;

use Monoverse\Core\Database;

final class AdminMemberService
{
    private const PAGE_SIZE = 25;
    private const IS_PUBLIC = "CASE WHEN public_profile = 1 AND username <> '' THEN 1 ELSE 0 END";

    public function __construct(private Database $database)
    {
    }

    public function page(string $query, string $visibility, int $page, bool $recent = false): array
    {
        $where = ['external_account_exists = 1'];
        $params = [];

        if ($query !== '') {
            $where[] = "username LIKE ? ESCAPE '!'";
            $params[] = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }

        if ($visibility === 'public' || $visibility === 'private') {
            $where[] = self::IS_PUBLIC . ' = ' . ($visibility === 'public' ? '1' : '0');
        }

        if ($recent) {
            $now = time();
            $where[] = 'created_at BETWEEN ? AND ?';
            $params[] = $now - 7 * 86400;
            $params[] = $now;
        }

        $from = ' FROM profiles WHERE ' . implode(' AND ', $where);
        $row = $this->database->fetchOne('SELECT COUNT(*) AS total' . $from, $params);
        $total = (int) ($row['total'] ?? 0);
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = max(1, min($pages, $page));
        $offset = ($page - 1) * self::PAGE_SIZE;

        $members = $total === 0 ? [] : $this->database->fetchAll(
            'SELECT username, created_at, ' . self::IS_PUBLIC . ' AS is_public'
            . $from
            . ' ORDER BY created_at DESC, username ASC, oauth_sub ASC'
            . ' LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset,
            $params
        );

        return [
            'members' => $members,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }
}
