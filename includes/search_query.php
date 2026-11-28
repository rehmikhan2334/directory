<?php
// Members search ki common query (search.php aur index.php dono use karte hain)

function member_select_sql()
{
    return "SELECT u.id, p.company, p.slug, p.tagline, p.logo, c.name AS city_name,
              pl.featured, pl.search_priority,
              (SELECT AVG(r.rating) FROM reviews r WHERE r.member_id = u.id AND r.status = 'approved') AS avg_rating,
              (SELECT COUNT(*) FROM reviews r WHERE r.member_id = u.id AND r.status = 'approved') AS review_count
            FROM users u
            JOIN member_profiles p ON p.user_id = u.id
            LEFT JOIN plans pl ON pl.id = u.plan_id
            LEFT JOIN cities c ON c.id = p.city_id";
}

/** $filters: q, category_id, city_id. Wapas: [rows, total] */
function search_members($filters, $limit = 10, $offset = 0)
{
    $where = ["u.role = 'member'", "u.status = 'active'"];
    $params = [];

    if (!empty($filters['q'])) {
        $where[] = "(p.company LIKE ? OR p.tagline LIKE ? OR p.about LIKE ?)";
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like, $like);
    }
    if (!empty($filters['category_id'])) {
        $where[] = "EXISTS (SELECT 1 FROM member_categories mc JOIN categories cc ON cc.id = mc.category_id
                    WHERE mc.user_id = u.id AND (cc.id = ? OR cc.parent_id = ?))";
        array_push($params, (int)$filters['category_id'], (int)$filters['category_id']);
    }
    if (!empty($filters['city_id'])) {
        $where[] = "p.city_id = ?";
        $params[] = (int)$filters['city_id'];
    }

    $whereSql = ' WHERE ' . implode(' AND ', $where);
    $total = (int)db_val("SELECT COUNT(*) FROM users u JOIN member_profiles p ON p.user_id = u.id" . $whereSql, $params);

    $sql = member_select_sql() . $whereSql .
        " ORDER BY pl.featured DESC, pl.search_priority DESC, avg_rating DESC, u.id DESC LIMIT ? OFFSET ?";
    $rows = db_all($sql, array_merge($params, [(int)$limit, (int)$offset]));
    return [$rows, $total];
}
