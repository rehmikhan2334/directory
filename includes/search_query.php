<?php
// Members search ki common query (search.php, index.php waghaira use karte hain)

function member_select_sql()
{
    return "SELECT u.id, p.company, p.slug, p.tagline, p.logo, p.cover, p.about, p.verified, p.lat, p.lng, p.address, c.name AS city_name, c.country,
              pl.featured, pl.search_priority,
              (SELECT cc.name FROM member_categories mc JOIN categories cc ON cc.id = mc.category_id
                 WHERE mc.user_id = u.id ORDER BY cc.parent_id IS NULL, cc.id LIMIT 1) AS cat_name,
              (SELECT cc.icon FROM member_categories mc JOIN categories cc ON cc.id = mc.category_id
                 WHERE mc.user_id = u.id ORDER BY cc.parent_id IS NULL, cc.id LIMIT 1) AS cat_icon,
              (SELECT AVG(r.rating) FROM reviews r WHERE r.member_id = u.id AND r.status = 'approved') AS avg_rating,
              (SELECT COUNT(*) FROM reviews r WHERE r.member_id = u.id AND r.status = 'approved') AS review_count
            FROM users u
            JOIN member_profiles p ON p.user_id = u.id
            LEFT JOIN plans pl ON pl.id = u.plan_id
            LEFT JOIN cities c ON c.id = p.city_id";
}

/** $filters: q, category_id, city_id, sort. Wapas: [rows, total] */
function search_members($filters, $limit = 12, $offset = 0)
{
    $where = ["u.role = 'member'", "u.status = 'active'"];
    $params = [];

    if (!empty($filters['q'])) {
        $where[] = "(p.company LIKE ? OR p.tagline LIKE ? OR p.about LIKE ?
                    OR EXISTS (SELECT 1 FROM member_categories mq JOIN categories cq ON cq.id = mq.category_id WHERE mq.user_id = u.id AND cq.name LIKE ?))";
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like, $like, $like);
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
    if (!empty($filters['verified'])) $where[] = "p.verified = 1";
    if (!empty($filters['rating'])) {
        $where[] = "(SELECT AVG(r2.rating) FROM reviews r2 WHERE r2.member_id = u.id AND r2.status = 'approved') >= ?";
        $params[] = (float)$filters['rating'];
    }

    $whereSql = ' WHERE ' . implode(' AND ', $where);
    $total = (int)db_val("SELECT COUNT(*) FROM users u JOIN member_profiles p ON p.user_id = u.id" . $whereSql, $params);

    $orders = [
        'rating' => 'avg_rating DESC, review_count DESC',
        'newest' => 'u.id DESC',
        'name'   => 'p.company ASC',
        'reviews' => 'review_count DESC',
    ];
    $order = $orders[$filters['sort'] ?? ''] ?? 'pl.featured DESC, pl.search_priority DESC, avg_rating DESC, u.id DESC';

    $sql = member_select_sql() . $whereSql . " ORDER BY $order LIMIT ? OFFSET ?";
    $rows = db_all($sql, array_merge($params, [(int)$limit, (int)$offset]));
    return [$rows, $total];
}
