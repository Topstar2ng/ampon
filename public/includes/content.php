<?php
/**
 * Public content from the database, falling back to config.php when the database is unavailable.
 */
declare(strict_types=1);

function siteStat(string $key): int
{
    $map = ['members' => 'stat_members', 'organisations' => 'stat_organisations', 'professional' => 'stat_professional', 'associate' => 'stat_associate', 'corporate' => 'stat_corporate'];
    return isset($map[$key]) ? (int)getSetting($map[$key], (string)STATS[$key]) : (int)(STATS[$key] ?? 0);
}

function org(string $key): string
{
    return match ($key) {
        'email'    => getSetting('org_email', ORG['emails'][0]),
        'email2'   => getSetting('org_email_2', ORG['emails'][1]),
        'phone'    => getSetting('org_phone', ORG['phones'][0]),
        'phone2'   => getSetting('org_phone_2', ORG['phones'][1]),
        'address'  => getSetting('org_address', ORG['address']['street'] . ', ' . ORG['address']['locality']),
        'x'        => getSetting('social_x', ORG['social']['x']),
        'facebook' => getSetting('social_facebook', ORG['social']['facebook']),
        'bank'     => getSetting('bank_name', ORG['bank']['bank']),
        'bank_name'=> getSetting('bank_account_name', ORG['bank']['name']),
        'bank_no'  => getSetting('bank_account_no', ORG['bank']['account']),
        default    => '',
    };
}

function orgPhones(): array { return array_values(array_filter([org('phone'), org('phone2')])); }
function orgEmails(): array { return array_values(array_filter([org('email'), org('email2')])); }

function getLeaders(): array
{
    $rows = dbReady() ? dbAll("SELECT * FROM am_leaders WHERE is_active = 1 ORDER BY sort_order, id") : [];
    return $rows ?: array_map(fn($l) => $l + ['photo' => null, 'bio' => null], LEADERSHIP);
}

function getAffiliations(): array
{
    $rows = dbReady() ? dbAll("SELECT name, url, logo, description AS text FROM am_affiliations WHERE is_active = 1 ORDER BY sort_order, id") : [];
    return $rows ?: array_map(fn($a) => ['logo' => '/assets/img/partners/' . $a['logo']] + $a, AFFILIATIONS);
}

// ---------------------------------------------------------------- News

const POSTS_PER_PAGE = 9;

function postWhere(array $o, array &$params): string
{
    $w = ["status = 'published'", 'published_at <= NOW()'];
    if (!empty($o['category'])) { $w[] = 'category = ?'; $params[] = $o['category']; }
    if (!empty($o['q'])) { $w[] = '(title LIKE ? OR excerpt LIKE ? OR body LIKE ?)'; $like = '%' . $o['q'] . '%'; array_push($params, $like, $like, $like); }
    return implode(' AND ', $w);
}

function getPosts(array $o = []): array
{
    if (!dbReady()) return [];
    $params = [];
    $where = postWhere($o, $params);
    $limit = (int)($o['limit'] ?? POSTS_PER_PAGE);
    $offset = max(0, ((int)($o['page'] ?? 1) - 1) * $limit);
    return dbAll("SELECT * FROM am_posts WHERE $where ORDER BY featured DESC, published_at DESC LIMIT $limit OFFSET $offset", $params);
}

function countPosts(array $o = []): int
{
    if (!dbReady()) return 0;
    $params = [];
    return (int)dbValue("SELECT COUNT(*) FROM am_posts WHERE " . postWhere($o, $params), $params);
}

function getPostBySlug(string $slug): ?array
{
    return dbReady() ? dbOne("SELECT * FROM am_posts WHERE slug = ? AND status = 'published' AND published_at <= NOW()", [$slug]) : null;
}

function postCategories(): array
{
    return dbReady() ? array_column(dbAll("SELECT category, COUNT(*) n FROM am_posts WHERE status = 'published' AND published_at <= NOW() GROUP BY category ORDER BY n DESC"), 'n', 'category') : [];
}

function postUrl(array $p): string { return '/news/' . $p['slug']; }

function postImage(array $p): string { return $p['cover_image'] ?: '/assets/img/photos/hero-obudu-1600.webp'; }

// ---------------------------------------------------------------- Events

function getEvents(string $when, int $limit = 20): array
{
    if (!dbReady()) return [];
    return $when === 'upcoming'
        ? dbAll("SELECT * FROM am_events WHERE status = 'published' AND COALESCE(ends_at, starts_at) >= CURDATE() ORDER BY starts_at ASC LIMIT $limit")
        : dbAll("SELECT * FROM am_events WHERE status = 'published' AND COALESCE(ends_at, starts_at) < CURDATE() ORDER BY starts_at DESC LIMIT $limit");
}

function getEventBySlug(string $slug): ?array
{
    return dbReady() ? dbOne("SELECT * FROM am_events WHERE slug = ? AND status = 'published'", [$slug]) : null;
}

function eventUrl(array $e): string { return '/events/' . $e['slug']; }

function eventDate(array $e): string
{
    $start = strtotime($e['starts_at']);
    $hasTime = date('H:i', $start) !== '00:00';
    $out = date('l, j F Y', $start) . ($hasTime ? ' · ' . date('g:ia', $start) : '');
    if (!empty($e['ends_at']) && date('Y-m-d', strtotime($e['ends_at'])) !== date('Y-m-d', $start)) $out = date('j M', $start) . ' – ' . date('j M Y', strtotime($e['ends_at']));
    return $out;
}

// ---------------------------------------------------------------- Page SEO overrides

function pageMetaOverride(string $path): array
{
    return dbReady() ? (dbOne("SELECT title, description FROM am_page_meta WHERE path = ?", [$path]) ?: []) : [];
}
