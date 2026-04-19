<?php
// ══════════════════════════════════════════════════════
//  config.php — Minewater Tickets · Supabase config
// ══════════════════════════════════════════════════════

define('SUPABASE_URL',         'https://YOUR_PROJECT_ID.supabase.co');
define('SUPABASE_ANON_KEY',    'YOUR_ANON_KEY_HERE');
define('SUPABASE_SERVICE_KEY', 'YOUR_SERVICE_ROLE_KEY_HERE');

define('ROLES',           ['user','soporte','mod','admin','coowner','owner']);
define('STAFF_ROLES',     ['soporte','mod','admin','coowner','owner']);
define('MANAGEMENT_ROLES',['admin','coowner','owner']);
define('SUPER_ROLES',     ['coowner','owner']);

define('ROLE_COLOR', [
    'user'    => '#78c8e0',
    'soporte' => '#4caf50',
    'mod'     => '#ff9800',
    'admin'   => '#e53935',
    'coowner' => '#ab47bc',
    'owner'   => '#ffd700',
]);

define('ROLE_BADGE', [
    'user'    => '👤 User',
    'soporte' => '🎧 Soporte',
    'mod'     => '🛡️ Mod',
    'admin'   => '⚡ Admin',
    'coowner' => '💎 Co-Owner',
    'owner'   => '👑 Owner',
]);

// ── Supabase REST helper ───────────────────────────────
function sb(string $table, string $method = 'GET', array $body = [], string $query = '', bool $service = false): ?array {
    $url = SUPABASE_URL . '/rest/v1/' . $table . ($query ? '?' . $query : '');
    $key = $service ? SUPABASE_SERVICE_KEY : SUPABASE_ANON_KEY;

    $opts = [
        'http' => [
            'method'  => $method,
            'header'  => implode("\r\n", [
                'apikey: ' . $key,
                'Authorization: Bearer ' . $key,
                'Content-Type: application/json',
                'Prefer: return=representation',
            ]),
            'content' => $body ? json_encode($body) : null,
            'ignore_errors' => true,
        ]
    ];
    $raw = @file_get_contents($url, false, stream_context_create($opts));
    return $raw !== false ? json_decode($raw, true) : null;
}

// ── Supabase Auth helper ───────────────────────────────
function sb_auth(string $endpoint, array $body): ?array {
    $url  = SUPABASE_URL . '/auth/v1/' . $endpoint;
    $opts = [
        'http' => [
            'method'  => 'POST',
            'header'  => implode("\r\n", [
                'apikey: ' . SUPABASE_ANON_KEY,
                'Content-Type: application/json',
            ]),
            'content' => json_encode($body),
            'ignore_errors' => true,
        ]
    ];
    $raw = @file_get_contents($url, false, stream_context_create($opts));
    return $raw !== false ? json_decode($raw, true) : null;
}

// ── Role helpers ───────────────────────────────────────
function role_gte(string $role, string $min): bool {
    return array_search($role, ROLES) >= array_search($min, ROLES);
}
function is_staff(string $role): bool  { return in_array($role, STAFF_ROLES); }
function is_mgmt(string $role): bool   { return in_array($role, MANAGEMENT_ROLES); }
function is_super(string $role): bool  { return in_array($role, SUPER_ROLES); }

// ── Session bootstrap ──────────────────────────────────
function get_session(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return $_SESSION['mw_user'] ?? null;
}
function require_login(): array {
    $u = get_session();
    if (!$u) { header('Location: index.php'); exit; }
    return $u;
}
function require_staff(): array {
    $u = require_login();
    if (!is_staff($u['role'])) { header('Location: app.php'); exit; }
    return $u;
}
