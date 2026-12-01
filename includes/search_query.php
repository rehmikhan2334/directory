<?php
// Search helpers (search.php, homepage, profile "related" etc.)

/** $distExpr: optional SQL expression for distance in miles (with ? placeholders already bound by caller) */
function member_select_sql($distExpr = '')
{
    return "SELECT u.id, u.is_demo, p.company, p.slug, p.tagline, p.logo, p.cover, p.about, p.verified, p.lat, p.lng, p.address, p.zip, p.state_code,
              p.telehealth, p.accepts_insurance, p.accepting_new, c.name AS city_name, c.country,
              pl.featured, pl.search_priority,
              (SELECT cc.name FROM member_categories mc JOIN categories cc ON cc.id = mc.category_id
                 WHERE mc.user_id = u.id ORDER BY cc.parent_id IS NULL, cc.id LIMIT 1) AS cat_name,
              (SELECT cc.icon FROM member_categories mc JOIN categories cc ON cc.id = mc.category_id
                 WHERE mc.user_id = u.id ORDER BY cc.parent_id IS NULL, cc.id LIMIT 1) AS cat_icon,
              (SELECT AVG(r.rating) FROM reviews r WHERE r.member_id = u.id AND r.status = 'approved') AS avg_rating,
              (SELECT COUNT(*) FROM reviews r WHERE r.member_id = u.id AND r.status = 'approved') AS review_count"
        . ($distExpr ? ", $distExpr AS distance" : ", NULL AS distance") . "
            FROM users u
            JOIN member_profiles p ON p.user_id = u.id
            LEFT JOIN plans pl ON pl.id = u.plan_id
            LEFT JOIN cities c ON c.id = p.city_id";
}

/** Haversine (miles) SQL; params: lat, lng, lat */
function distance_sql()
{
    return "(3959 * ACOS(LEAST(1, COS(RADIANS(?)) * COS(RADIANS(p.lat)) * COS(RADIANS(p.lng) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(p.lat)))))";
}

/**
 * Parse the free-text "loc": ZIP, state (code/name), "City, ST" or a city name.
 * Returns: ['type' => zip|state|city|text, ...]
 */
function parse_location($loc)
{
    $loc = trim((string)$loc);
    if ($loc === '') return null;
    if (preg_match('/^\d{5}(-\d{4})?$/', $loc)) return ['type' => 'zip', 'zip' => substr($loc, 0, 5), 'label' => $loc];
    $st = db_one("SELECT * FROM states WHERE code = ? OR name = ?", [strtoupper($loc), $loc]);
    if ($st) return ['type' => 'state', 'code' => $st['code'], 'label' => $st['name'], 'lat' => $st['lat'], 'lng' => $st['lng']];
    $parts = array_map('trim', explode(',', $loc));
    $city = !empty($parts[1]) ? db_one("SELECT * FROM cities WHERE name = ? AND state_code = ?", [$parts[0], strtoupper(substr($parts[1], 0, 2))]) : null;
    if (!$city) $city = db_one("SELECT * FROM cities WHERE name = ? ORDER BY id LIMIT 1", [$parts[0]]);
    if ($city) return ['type' => 'city', 'id' => (int)$city['id'], 'label' => $city['name'] . ($city['state_code'] ? ', ' . $city['state_code'] : ''), 'lat' => $city['lat'], 'lng' => $city['lng']];
    return ['type' => 'text', 'text' => $loc, 'label' => $loc];
}

/**
 * $filters: q, category_id, city_id, state, zip, loc_text, treatment (slug), telehealth, insurance, accepting,
 *           verified, rating, lat, lng, radius, sort.  Returns: [rows, total]
 */
function search_members($filters, $limit = 12, $offset = 0)
{
    $where = ["u.role = 'member'", "u.status = 'active'"];
    $params = [];

    if (!empty($filters['q'])) {
        $where[] = "(p.company LIKE ? OR p.tagline LIKE ? OR p.about LIKE ? OR p.services LIKE ?
                    OR EXISTS (SELECT 1 FROM member_categories mq JOIN categories cq ON cq.id = mq.category_id WHERE mq.user_id = u.id AND cq.name LIKE ?)
                    OR EXISTS (SELECT 1 FROM member_treatments mtq JOIN treatments tq ON tq.id = mtq.treatment_id WHERE mtq.user_id = u.id AND tq.name LIKE ?))";
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }
    if (!empty($filters['category_id'])) {
        $where[] = "EXISTS (SELECT 1 FROM member_categories mc JOIN categories cc ON cc.id = mc.category_id
                    WHERE mc.user_id = u.id AND (cc.id = ? OR cc.parent_id = ?))";
        array_push($params, (int)$filters['category_id'], (int)$filters['category_id']);
    }
    if (!empty($filters['treatment'])) {
        $where[] = "EXISTS (SELECT 1 FROM member_treatments mt JOIN treatments t ON t.id = mt.treatment_id WHERE mt.user_id = u.id AND t.slug = ?)";
        $params[] = $filters['treatment'];
    }
    if (!empty($filters['city_id'])) { $where[] = "p.city_id = ?"; $params[] = (int)$filters['city_id']; }
    if (!empty($filters['state'])) { $where[] = "p.state_code = ?"; $params[] = $filters['state']; }
    if (!empty($filters['zip'])) {
        // Exact ZIP or the same 3-digit area
        $where[] = "(p.zip = ? OR LEFT(p.zip, 3) = ?)";
        array_push($params, $filters['zip'], substr($filters['zip'], 0, 3));
    }
    if (!empty($filters['loc_text'])) {
        $where[] = "(p.address LIKE ? OR c.name LIKE ? OR p.zip LIKE ?)";
        $l = '%' . $filters['loc_text'] . '%';
        array_push($params, $l, $l, $l);
    }
    if (!empty($filters['telehealth'])) $where[] = "p.telehealth = 1";
    if (!empty($filters['insurance'])) $where[] = "p.accepts_insurance = 1";
    if (!empty($filters['accepting'])) $where[] = "p.accepting_new = 1";
    if (!empty($filters['verified'])) $where[] = "p.verified = 1";
    if (!empty($filters['rating'])) {
        $where[] = "(SELECT AVG(r2.rating) FROM reviews r2 WHERE r2.member_id = u.id AND r2.status = 'approved') >= ?";
        $params[] = (float)$filters['rating'];
    }

    // Distance (near me / city / state center)
    $hasGeo = isset($filters['lat'], $filters['lng']) && $filters['lat'] !== null && $filters['lat'] !== '';
    $distExpr = '';
    $distParams = [];
    if ($hasGeo) {
        $distExpr = distance_sql();
        $distParams = [(float)$filters['lat'], (float)$filters['lng'], (float)$filters['lat']];
        if (!empty($filters['radius'])) {
            $where[] = "p.lat IS NOT NULL AND " . $distExpr . " <= ?";
            $params = array_merge($params, $distParams, [(int)$filters['radius']]);
        }
    }

    $whereSql = ' WHERE ' . implode(' AND ', $where);
    $total = (int)db_val("SELECT COUNT(*) FROM users u JOIN member_profiles p ON p.user_id = u.id LEFT JOIN cities c ON c.id = p.city_id" . $whereSql, $params);

    $orders = [
        'rating'   => 'avg_rating DESC, review_count DESC',
        'newest'   => 'u.id DESC',
        'name'     => 'p.company ASC',
        'reviews'  => 'review_count DESC',
        'distance' => 'distance IS NULL, distance ASC',
    ];
    $sort = $filters['sort'] ?? '';
    if ($sort === 'distance' && !$hasGeo) $sort = '';
    $order = $orders[$sort] ?? 'pl.featured DESC, pl.search_priority DESC, p.verified DESC, avg_rating DESC, u.id DESC';

    $sql = member_select_sql($distExpr) . $whereSql . " ORDER BY $order LIMIT ? OFFSET ?";
    $rows = db_all($sql, array_merge($distParams, $params, [(int)$limit, (int)$offset]));
    return [$rows, $total];
}

/**
 * Natural-language search: "PTSD clinic in Austin with telehealth that takes insurance"
 * -> treatment=ptsd, category=Clinics, city=Austin, telehealth=1, insurance=1. Uses only real DB values.
 * Returns: [filters array, leftover keyword text, human summary]
 */
function parse_natural_query($q)
{
    $text = ' ' . mb_strtolower(trim($q)) . ' ';
    $f = [];
    $found = [];
    $take = function ($phrase) use (&$text) { $text = preg_replace('/\b' . preg_quote($phrase, '/') . '\b/u', ' ', $text, 1); };
    // Flags
    foreach (['telehealth' => ['telehealth', 'telemedicine', 'online', 'virtual', 'video'], 'insurance' => ['takes insurance', 'accepts insurance', 'insurance', 'insured'],
              'accepting' => ['accepting new patients', 'new patients', 'accepting'], 'verified' => ['verified', 'licensed']] as $k => $words) {
        foreach ($words as $w) if (preg_match('/\b' . preg_quote($w, '/') . '\b/u', $text)) { $f[$k] = true; $take($w); $found[] = ucfirst($k === 'accepting' ? 'accepting new patients' : $k); break; }
    }
    if (preg_match('/\bnear me\b|\bnearby\b|\bclose to me\b/u', $text, $m)) { $f['near'] = true; $take($m[0]); }
    // Treatments (longest names first; also common aliases)
    $aliases = ['trd' => 'treatment-resistant-depression', 'treatment resistant depression' => 'treatment-resistant-depression', 'post-traumatic stress' => 'ptsd', 'post traumatic stress' => 'ptsd', 'pain' => 'chronic-pain', 'ppd' => 'postpartum-depression', 'addiction' => 'substance-use-support'];
    $tr = db_all("SELECT name, slug FROM treatments ORDER BY CHAR_LENGTH(name) DESC");
    foreach ($tr as $t) if (preg_match('/\b' . preg_quote(mb_strtolower($t['name']), '/') . '\b/u', $text)) { $f['treatment'] = $t['slug']; $take(mb_strtolower($t['name'])); $found[] = $t['name']; break; }
    if (empty($f['treatment'])) foreach ($aliases as $a => $slug) if (preg_match('/\b' . preg_quote($a, '/') . '\b/u', $text)) { $f['treatment'] = $slug; $take($a); $found[] = db_val("SELECT name FROM treatments WHERE slug = ?", [$slug]) ?: $a; break; }
    // Provider type (singular or plural)
    foreach (db_all("SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY CHAR_LENGTH(name) DESC") as $c) {
        $n = mb_strtolower($c['name']); $sing = preg_replace('/(?<=[cs]h)es$|s$/', '', $n);
        if (preg_match('/\b(' . preg_quote($n, '/') . '|' . preg_quote($sing, '/') . ')\b/u', $text, $m)) { $f['category_id'] = (int)$c['id']; $take($m[0]); $found[] = $c['name']; break; }
    }
    // Location: ZIP, then "in/near <place>", then any known city/state name
    if (preg_match('/\b(\d{5})\b/', $text, $m)) { $f['zip'] = $m[1]; $take($m[1]); $found[] = 'ZIP ' . $m[1]; }
    else {
        foreach (db_all("SELECT id, name, state_code FROM cities ORDER BY CHAR_LENGTH(name) DESC") as $c)
            if (preg_match('/\b' . preg_quote(mb_strtolower($c['name']), '/') . '\b/u', $text)) { $f['city_id'] = (int)$c['id']; $take(mb_strtolower($c['name'])); $found[] = $c['name']; break; }
        if (empty($f['city_id'])) foreach (db_all("SELECT code, name FROM states ORDER BY CHAR_LENGTH(name) DESC") as $s)
            if (preg_match('/\b' . preg_quote(mb_strtolower($s['name']), '/') . '\b/u', $text)) { $f['state'] = $s['code']; $take(mb_strtolower($s['name'])); $found[] = $s['name']; break; }
    }
    // Drop filler words; whatever is left stays a keyword search
    $left = preg_replace('/\b(in|near|at|for|with|and|that|who|which|a|an|the|me|my|i|need|looking|find|want|provider|providers|doctor|doctors|ketamine|therapy|treatment|takes|accept|accepts|offers?|clinic\'?s?|around|of|to|someone|best|care|help|support|options|services|center|centre|place|places|good|top|nearest|closest)\b/u', ' ', $text);
    $left = trim(preg_replace('/[^\p{L}\p{N}\s\'-]+|\s+/u', ' ', $left));
    return [$f, $left, $found];
}
