<?php
// ══════════════════════════════════════════════════════
//  api.php — Minewater Tickets · All AJAX endpoints
//  Called via fetch('/api.php?action=xxx')
// ══════════════════════════════════════════════════════
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$u      = $_SESSION['mw_user'] ?? null; // current user

function json_ok(mixed $data = null): never  { echo json_encode(['ok'=>true,'data'=>$data]); exit; }
function json_err(string $msg, int $code=400): never { http_response_code($code); echo json_encode(['ok'=>false,'error'=>$msg]); exit; }
function need_auth(): void   { global $u; if (!$u) json_err('No autenticado',401); }
function need_staff(): void  { global $u; need_auth(); if (!is_staff($u['role'])) json_err('Sin permisos',403); }
function need_mgmt(): void   { global $u; need_auth(); if (!is_mgmt($u['role'])) json_err('Sin permisos',403); }
function need_super(): void  { global $u; need_auth(); if (!is_super($u['role'])) json_err('Sin permisos',403); }

$body = json_decode(file_get_contents('php://input'), true) ?? [];

// ══════════════════════════════════════════════════════
//  AUTH
// ══════════════════════════════════════════════════════
if ($action === 'login') {
    $email = trim($body['email'] ?? '');
    $pass  = $body['password'] ?? '';
    if (!$email || !$pass) json_err('Rellena todos los campos');

    $res = sb_auth('token?grant_type=password', ['email'=>$email,'password'=>$pass]);
    if (empty($res['access_token'])) json_err('Credenciales incorrectas');

    // Get profile
    $profiles = sb('profiles', 'GET', [], 'email=eq.'.urlencode($email).'&select=*', true);
    if (empty($profiles[0])) json_err('Perfil no encontrado');

    $profile = $profiles[0];
    $_SESSION['mw_user'] = [
        'id'       => $profile['id'],
        'email'    => $profile['email'],
        'username' => $profile['username'],
        'role'     => $profile['role'],
        'token'    => $res['access_token'],
    ];
    json_ok($_SESSION['mw_user']);
}

if ($action === 'register') {
    $email    = trim($body['email'] ?? '');
    $username = trim($body['username'] ?? '');
    $pass     = $body['password'] ?? '';
    if (!$email || !$username || !$pass) json_err('Rellena todos los campos');
    if (strlen($pass) < 6) json_err('La contraseña debe tener al menos 6 caracteres');

    // Register in Supabase Auth
    $res = sb_auth('signup', ['email'=>$email,'password'=>$pass]);
    if (empty($res['id'])) {
        $msg = $res['msg'] ?? ($res['error_description'] ?? 'Error al registrar');
        json_err($msg);
    }

    // Create profile
    sb('profiles', 'POST', [
        'id'       => $res['id'],
        'email'    => $email,
        'username' => $username,
        'role'     => 'user',
    ], '', true);

    json_ok('Cuenta creada. Inicia sesión.');
}

if ($action === 'logout') {
    session_destroy();
    json_ok();
}

// ══════════════════════════════════════════════════════
//  TICKETS
// ══════════════════════════════════════════════════════
if ($action === 'get_tickets') {
    need_auth();
    if (is_staff($u['role'])) {
        // Staff sees all tickets
        $tickets = sb('tickets', 'GET', [], 'select=*,profiles(username,role)&order=created_at.desc', true);
    } else {
        // User sees only own tickets
        $tickets = sb('tickets', 'GET', [], 'user_id=eq.'.$u['id'].'&select=*&order=created_at.desc', true);
    }
    json_ok($tickets ?: []);
}

if ($action === 'create_ticket') {
    need_auth();
    $title    = trim($body['title'] ?? '');
    $category = trim($body['category'] ?? 'General');
    $desc     = trim($body['description'] ?? '');
    if (!$title || !$desc) json_err('Título y descripción requeridos');

    $ticket = sb('tickets', 'POST', [
        'user_id'     => $u['id'],
        'title'       => $title,
        'category'    => $category,
        'description' => $desc,
        'status'      => 'open',
    ], '', true);

    if (empty($ticket[0])) json_err('Error al crear ticket');

    // Auto first message
    sb('messages', 'POST', [
        'ticket_id' => $ticket[0]['id'],
        'user_id'   => $u['id'],
        'content'   => $desc,
        'is_system' => false,
    ], '', true);

    // System message
    sb('messages', 'POST', [
        'ticket_id' => $ticket[0]['id'],
        'user_id'   => null,
        'content'   => '📋 Ticket abierto. Un miembro del staff lo atenderá pronto.',
        'is_system' => true,
    ], '', true);

    json_ok($ticket[0]);
}

if ($action === 'get_ticket') {
    need_auth();
    $tid = intval($body['ticket_id'] ?? 0);
    if (!$tid) json_err('ID inválido');

    $ticket = sb('tickets', 'GET', [], 'id=eq.'.$tid.'&select=*,profiles(username,role)', true);
    if (empty($ticket[0])) json_err('Ticket no encontrado');

    $t = $ticket[0];
    // Users can only see own tickets
    if (!is_staff($u['role']) && $t['user_id'] !== $u['id']) json_err('Sin acceso',403);

    $msgs = sb('messages', 'GET', [], 'ticket_id=eq.'.$tid.'&select=*,profiles(username,role)&order=created_at.asc', true);

    json_ok(['ticket'=>$t, 'messages'=>$msgs ?: []]);
}

if ($action === 'send_message') {
    need_auth();
    $tid     = intval($body['ticket_id'] ?? 0);
    $content = trim($body['content'] ?? '');
    if (!$tid || !$content) json_err('Datos incompletos');

    // Check ticket access
    $ticket = sb('tickets', 'GET', [], 'id=eq.'.$tid, true);
    if (empty($ticket[0])) json_err('Ticket no encontrado');
    $t = $ticket[0];

    if ($t['status'] === 'closed') json_err('El ticket está cerrado');
    if (!is_staff($u['role']) && $t['user_id'] !== $u['id']) json_err('Sin acceso',403);

    // Claim ticket if unclaimed staff
    if (is_staff($u['role']) && empty($t['claimed_by'])) {
        sb('tickets', 'PATCH', ['claimed_by'=>$u['id']], 'id=eq.'.$tid, true);
        sb('messages', 'POST', [
            'ticket_id' => $tid,
            'user_id'   => null,
            'content'   => '🎧 '.$u['username'].' ha reclamado este ticket.',
            'is_system' => true,
        ], '', true);
    }

    $msg = sb('messages', 'POST', [
        'ticket_id' => $tid,
        'user_id'   => $u['id'],
        'content'   => $content,
        'is_system' => false,
    ], '', true);

    json_ok($msg[0] ?? null);
}

if ($action === 'claim_ticket') {
    need_staff();
    $tid = intval($body['ticket_id'] ?? 0);
    if (!$tid) json_err('ID inválido');

    $ticket = sb('tickets', 'GET', [], 'id=eq.'.$tid, true);
    if (empty($ticket[0])) json_err('Ticket no encontrado');
    if ($ticket[0]['status'] === 'closed') json_err('Ticket cerrado');

    sb('tickets', 'PATCH', ['claimed_by'=>$u['id']], 'id=eq.'.$tid, true);
    sb('messages', 'POST', [
        'ticket_id' => $tid,
        'user_id'   => null,
        'content'   => '🎧 '.$u['username'].' ha reclamado este ticket.',
        'is_system' => true,
    ], '', true);

    json_ok();
}

if ($action === 'close_ticket') {
    need_staff();
    $tid        = intval($body['ticket_id'] ?? 0);
    $reason     = trim($body['reason'] ?? '');
    $skip_rating= (bool)($body['skip_rating'] ?? false);
    if (!$tid || !$reason) json_err('Motivo de cierre requerido');

    $ticket = sb('tickets', 'GET', [], 'id=eq.'.$tid.'&select=*', true);
    if (empty($ticket[0])) json_err('Ticket no encontrado');
    if ($ticket[0]['status'] === 'closed') json_err('Ya está cerrado');

    sb('tickets', 'PATCH', [
        'status'        => 'closed',
        'closed_by'     => $u['id'],
        'close_reason'  => $reason,
        'skip_rating'   => $skip_rating,
        'closed_at'     => date('c'),
    ], 'id=eq.'.$tid, true);

    sb('messages', 'POST', [
        'ticket_id' => $tid,
        'user_id'   => null,
        'content'   => '🔒 Ticket cerrado por '.$u['username'].'. Motivo: '.$reason,
        'is_system' => true,
    ], '', true);

    // Build transcript
    $msgs = sb('messages', 'GET', [], 'ticket_id=eq.'.$tid.'&select=*,profiles(username,role)&order=created_at.asc', true);
    $transcript_text = "=== TRANSCRIPT TICKET #$tid ===\n";
    $transcript_text .= "Cerrado por: ".$u['username']."\n";
    $transcript_text .= "Motivo: $reason\n";
    $transcript_text .= "Fecha: ".date('d/m/Y H:i')."\n\n";
    foreach (($msgs ?: []) as $m) {
        $who = $m['is_system'] ? '[SISTEMA]' : '['.$m['profiles']['username'].']';
        $transcript_text .= date('d/m/Y H:i', strtotime($m['created_at']))." $who: ".$m['content']."\n";
    }

    sb('transcripts', 'POST', [
        'ticket_id'  => $tid,
        'closed_by'  => $u['id'],
        'content'    => $transcript_text,
        'skip_rating'=> $skip_rating,
    ], '', true);

    json_ok(['skip_rating'=>$skip_rating, 'ticket_user_id'=>$ticket[0]['user_id']]);
}

if ($action === 'rate_ticket') {
    need_auth();
    $tid    = intval($body['ticket_id'] ?? 0);
    $stars  = intval($body['stars'] ?? 0);
    $comment= trim($body['comment'] ?? '');
    if (!$tid || $stars < 1 || $stars > 5) json_err('Valoración inválida');

    $ticket = sb('tickets', 'GET', [], 'id=eq.'.$tid, true);
    if (empty($ticket[0])) json_err('Ticket no encontrado');
    $t = $ticket[0];
    if ($t['user_id'] !== $u['id']) json_err('Sin acceso',403);
    if ($t['status'] !== 'closed') json_err('El ticket no está cerrado');
    if (!empty($t['rating'])) json_err('Ya valorado');
    if (!empty($t['skip_rating'])) json_err('Valoración omitida por staff');

    sb('tickets', 'PATCH', ['rating'=>$stars,'rating_comment'=>$comment], 'id=eq.'.$tid, true);
    sb('transcripts', 'PATCH', ['rating'=>$stars,'rating_comment'=>$comment], 'ticket_id=eq.'.$tid, true);

    json_ok();
}

// ══════════════════════════════════════════════════════
//  POLL — new messages (called every 3s)
// ══════════════════════════════════════════════════════
if ($action === 'poll_messages') {
    need_auth();
    $tid      = intval($body['ticket_id'] ?? 0);
    $since    = $body['since'] ?? '1970-01-01T00:00:00Z';
    if (!$tid) json_err('ID inválido');

    $ticket = sb('tickets', 'GET', [], 'id=eq.'.$tid, true);
    if (empty($ticket[0])) json_err('No encontrado');
    $t = $ticket[0];
    if (!is_staff($u['role']) && $t['user_id'] !== $u['id']) json_err('Sin acceso',403);

    $msgs = sb('messages', 'GET', [], 'ticket_id=eq.'.$tid.'&created_at=gt.'.urlencode($since).'&select=*,profiles(username,role)&order=created_at.asc', true);
    json_ok(['messages'=>$msgs ?: [], 'status'=>$t['status'], 'skip_rating'=>$t['skip_rating'] ?? false]);
}

// ══════════════════════════════════════════════════════
//  PANEL — admin/coowner/owner
// ══════════════════════════════════════════════════════
if ($action === 'get_panel_stats') {
    need_mgmt();
    $open    = sb('tickets','GET',[],'status=eq.open&select=id',true);
    $closed  = sb('tickets','GET',[],'status=eq.closed&select=id,rating',true);
    $users   = sb('profiles','GET',[],'select=id,role',true);
    $ratings = array_filter($closed ?: [], fn($t)=>!empty($t['rating']));
    $avg     = count($ratings) ? round(array_sum(array_column(array_values($ratings),'rating'))/count($ratings),1) : 0;
    json_ok([
        'open'    => count($open ?: []),
        'closed'  => count($closed ?: []),
        'users'   => count($users ?: []),
        'avg_rating' => $avg,
    ]);
}

if ($action === 'get_all_users') {
    need_mgmt();
    $users = sb('profiles','GET',[],'select=id,email,username,role&order=role.asc,username.asc',true);
    json_ok($users ?: []);
}

if ($action === 'change_role') {
    need_super();
    $uid  = $body['user_id'] ?? '';
    $role = $body['role'] ?? '';
    if (!$uid || !in_array($role, ROLES)) json_err('Datos inválidos');
    // Owner can only be set by owner
    if ($role === 'owner' && $u['role'] !== 'owner') json_err('Solo el Owner puede asignar Owner');
    // Coowner can only be modified by owner
    $target = sb('profiles','GET',[],'id=eq.'.$uid.'&select=role',true);
    if (!empty($target[0]) && $target[0]['role'] === 'owner' && $u['role'] !== 'owner') json_err('No puedes modificar al Owner');

    sb('profiles','PATCH',['role'=>$role],'id=eq.'.$uid,true);
    json_ok();
}

if ($action === 'change_password') {
    need_super();
    $uid  = $body['user_id'] ?? '';
    $pass = $body['password'] ?? '';
    if (!$uid || strlen($pass) < 6) json_err('Contraseña mínimo 6 caracteres');

    // Use Supabase Admin Auth API
    $url = SUPABASE_URL.'/auth/v1/admin/users/'.$uid;
    $opts = ['http'=>[
        'method'  => 'PUT',
        'header'  => "apikey: ".SUPABASE_SERVICE_KEY."\r\nAuthorization: Bearer ".SUPABASE_SERVICE_KEY."\r\nContent-Type: application/json",
        'content' => json_encode(['password'=>$pass]),
        'ignore_errors'=>true,
    ]];
    $res = json_decode(@file_get_contents($url,false,stream_context_create($opts)),true);
    if (empty($res['id'])) json_err('Error al cambiar contraseña');
    json_ok();
}

if ($action === 'change_own_password') {
    need_auth();
    $pass = $body['password'] ?? '';
    if (strlen($pass) < 6) json_err('Contraseña mínimo 6 caracteres');

    $url = SUPABASE_URL.'/auth/v1/admin/users/'.$u['id'];
    $opts = ['http'=>[
        'method'  => 'PUT',
        'header'  => "apikey: ".SUPABASE_SERVICE_KEY."\r\nAuthorization: Bearer ".SUPABASE_SERVICE_KEY."\r\nContent-Type: application/json",
        'content' => json_encode(['password'=>$pass]),
        'ignore_errors'=>true,
    ]];
    $res = json_decode(@file_get_contents($url,false,stream_context_create($opts)),true);
    if (empty($res['id'])) json_err('Error al cambiar contraseña');
    json_ok();
}

// Panel: manage categories
if ($action === 'get_categories') {
    need_auth();
    $cats = sb('categories','GET',[],'order=name.asc',true);
    json_ok($cats ?: []);
}

if ($action === 'add_category') {
    need_mgmt();
    $name = trim($body['name'] ?? '');
    if (!$name) json_err('Nombre requerido');
    $res = sb('categories','POST',['name'=>$name],'',true);
    json_ok($res[0] ?? null);
}

if ($action === 'delete_category') {
    need_mgmt();
    $id = intval($body['id'] ?? 0);
    if (!$id) json_err('ID inválido');
    sb('categories','DELETE',[],'id=eq.'.$id,true);
    json_ok();
}

// ══════════════════════════════════════════════════════
//  TRANSCRIPTS
// ══════════════════════════════════════════════════════
if ($action === 'get_transcripts') {
    need_staff();
    $trans = sb('transcripts','GET',[],'select=*,tickets(title,user_id),profiles(username)&order=created_at.desc',true);
    json_ok($trans ?: []);
}

if ($action === 'get_transcript') {
    need_staff();
    $tid = intval($body['ticket_id'] ?? 0);
    if (!$tid) json_err('ID inválido');
    $trans = sb('transcripts','GET',[],'ticket_id=eq.'.$tid.'&select=*',true);
    if (empty($trans[0])) json_err('Transcripción no encontrada');
    json_ok($trans[0]);
}

// ══════════════════════════════════════════════════════
//  RATINGS (panel)
// ══════════════════════════════════════════════════════
if ($action === 'get_ratings') {
    need_mgmt();
    $ratings = sb('tickets','GET',[],'rating=not.is.null&select=id,title,rating,rating_comment,closed_at,profiles(username)&order=closed_at.desc',true);
    json_ok($ratings ?: []);
}

json_err('Acción desconocida: '.$action, 404);
