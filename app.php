<?php
require_once 'config.php';
$u = require_login();
$role       = $u['role'];
$is_staff   = is_staff($role);
$is_mgmt    = is_mgmt($role);
$is_super   = is_super($role);
$role_color = ROLE_COLOR[$role] ?? '#78c8e0';
$role_badge = ROLE_BADGE[$role] ?? $role;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Minewater · Panel</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;800&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#070d1a; --surface:#0d1829; --surface2:#101f33; --surface3:#122034;
  --border:#1e3a5a; --accent:#00b4d8; --accent2:#0077b6; --gold:#ffd700;
  --text:#c8e6f5; --text2:#6a9ab8; --danger:#e53935; --success:#00c896;
  --warn:#ff9800; --radius:12px; --shadow:0 8px 32px rgba(0,30,60,.7);
  --sidebar:240px;
}
html,body{height:100%;font-family:'Nunito',sans-serif;background:var(--bg);color:var(--text);overflow:hidden}

/* ── Layout ── */
.layout{display:flex;height:100vh}

/* ── Sidebar ── */
.sidebar{
  width:var(--sidebar);flex-shrink:0;
  background:linear-gradient(180deg,#0a1422 0%,#070d18 100%);
  border-right:1px solid var(--border);
  display:flex;flex-direction:column;
  padding:0 0 16px;z-index:10;
}
.sidebar-logo{
  padding:24px 20px 20px;
  border-bottom:1px solid var(--border);
  display:flex;align-items:center;gap:10px;
}
.sidebar-logo .icon{font-size:28px;filter:drop-shadow(0 0 8px rgba(0,180,216,.7))}
.sidebar-logo h2{font-family:'Cinzel',serif;font-size:1.1rem;font-weight:800;
  background:linear-gradient(135deg,var(--accent),var(--gold));
  -webkit-background-clip:text;-webkit-text-fill-color:transparent}

.nav{flex:1;padding:16px 10px;overflow-y:auto}
.nav-item{
  display:flex;align-items:center;gap:10px;padding:10px 12px;
  border-radius:9px;cursor:pointer;color:var(--text2);font-weight:600;font-size:.9rem;
  transition:all .18s;margin-bottom:2px;border:none;background:none;width:100%;text-align:left;
}
.nav-item:hover{background:rgba(0,180,216,.08);color:var(--text)}
.nav-item.active{background:rgba(0,119,182,.25);color:var(--accent);box-shadow:inset 3px 0 0 var(--accent)}
.nav-item .ni{font-size:1.1rem;width:20px;text-align:center}
.nav-sep{height:1px;background:var(--border);margin:10px 4px}
.nav-label{font-size:.7rem;font-weight:700;color:var(--text2);text-transform:uppercase;
  letter-spacing:.1em;padding:6px 12px 2px;opacity:.6}

.sidebar-footer{padding:12px 10px}
.user-info{
  display:flex;align-items:center;gap:10px;padding:10px 12px;
  background:var(--surface2);border-radius:10px;border:1px solid var(--border);
}
.user-avatar{
  width:34px;height:34px;border-radius:50%;
  background:linear-gradient(135deg,var(--accent2),var(--accent));
  display:flex;align-items:center;justify-content:center;
  font-size:.9rem;font-weight:800;flex-shrink:0;
}
.user-name{font-size:.82rem;font-weight:700;color:var(--text);
  white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:110px}
.user-role{font-size:.7rem;font-weight:700}
.btn-logout{
  margin-top:6px;width:100%;padding:7px;border:1px solid var(--border);
  border-radius:8px;background:transparent;color:var(--text2);
  font-family:inherit;font-size:.82rem;cursor:pointer;transition:all .18s;
}
.btn-logout:hover{background:rgba(229,57,53,.15);border-color:var(--danger);color:var(--danger)}

/* ── Main ── */
.main{flex:1;display:flex;flex-direction:column;overflow:hidden}
.topbar{
  padding:14px 28px;border-bottom:1px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;
  background:rgba(10,20,34,.8);backdrop-filter:blur(8px);flex-shrink:0;
}
.topbar h1{font-family:'Cinzel',serif;font-size:1.1rem;font-weight:700;color:var(--text)}
.topbar-actions{display:flex;gap:8px}

.content{flex:1;overflow-y:auto;padding:24px 28px}

/* ── Sections ── */
.section{display:none}.section.active{display:block}

/* ── Cards ── */
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:20px}
.card-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;margin-bottom:24px}
.stat-card{
  background:linear-gradient(135deg,var(--surface) 0%,var(--surface2) 100%);
  border:1px solid var(--border);border-radius:var(--radius);padding:20px;
  display:flex;flex-direction:column;gap:6px;
}
.stat-val{font-size:2rem;font-weight:800;color:var(--accent)}
.stat-label{font-size:.78rem;color:var(--text2);font-weight:600;text-transform:uppercase;letter-spacing:.06em}

/* ── Buttons ── */
.btn{
  padding:9px 18px;border:none;border-radius:9px;
  font-family:inherit;font-size:.88rem;font-weight:700;cursor:pointer;
  transition:all .15s;display:inline-flex;align-items:center;gap:6px;
}
.btn-primary{background:linear-gradient(135deg,var(--accent2),var(--accent));color:#fff;box-shadow:0 2px 10px rgba(0,119,182,.4)}
.btn-primary:hover{box-shadow:0 4px 16px rgba(0,119,182,.55);transform:translateY(-1px)}
.btn-danger{background:rgba(229,57,53,.15);border:1px solid rgba(229,57,53,.4);color:#ff8a80}
.btn-danger:hover{background:rgba(229,57,53,.28)}
.btn-ghost{background:transparent;border:1px solid var(--border);color:var(--text2)}
.btn-ghost:hover{border-color:var(--accent);color:var(--accent)}
.btn-success{background:rgba(0,200,150,.15);border:1px solid rgba(0,200,150,.35);color:var(--success)}
.btn-success:hover{background:rgba(0,200,150,.28)}
.btn-warn{background:rgba(255,152,0,.15);border:1px solid rgba(255,152,0,.35);color:var(--warn)}
.btn-warn:hover{background:rgba(255,152,0,.28)}
.btn-sm{padding:5px 12px;font-size:.78rem}
.btn:disabled{opacity:.5;cursor:not-allowed;transform:none!important}

/* ── Tables ── */
.tbl{width:100%;border-collapse:collapse;margin-top:12px}
.tbl th,.tbl td{padding:10px 14px;text-align:left;font-size:.88rem}
.tbl th{color:var(--text2);font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;border-bottom:1px solid var(--border)}
.tbl tr{border-bottom:1px solid rgba(30,58,90,.5)}
.tbl tr:hover td{background:rgba(0,100,160,.05)}
.tbl td:last-child{white-space:nowrap}

/* ── Badges ── */
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:.73rem;font-weight:700;white-space:nowrap}
.badge-open{background:rgba(0,200,150,.15);color:var(--success);border:1px solid rgba(0,200,150,.3)}
.badge-closed{background:rgba(100,120,150,.12);color:var(--text2);border:1px solid var(--border)}
.badge-role{border:1px solid currentColor;background:rgba(255,255,255,.05)}

/* ── Ticket view ── */
.ticket-layout{display:grid;grid-template-columns:1fr 280px;gap:16px;height:calc(100vh - 140px)}
.chat-area{display:flex;flex-direction:column;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.chat-header{padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.chat-header h3{font-size:.95rem;font-weight:700}
.chat-messages{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:10px}
.message{max-width:75%;padding:10px 14px;border-radius:12px;font-size:.88rem;line-height:1.5}
.message.own{
  align-self:flex-end;
  background:linear-gradient(135deg,var(--accent2),rgba(0,119,182,.7));
  color:#fff;border-bottom-right-radius:3px;
}
.message.other{
  align-self:flex-start;
  background:var(--surface2);border:1px solid var(--border);
  border-bottom-left-radius:3px;
}
.message.system{
  align-self:center;max-width:90%;
  background:rgba(0,100,180,.1);border:1px solid rgba(0,180,216,.2);
  color:var(--text2);font-size:.8rem;font-style:italic;text-align:center;border-radius:20px;
}
.msg-meta{font-size:.7rem;opacity:.7;margin-bottom:4px;font-weight:600}
.chat-input{padding:12px;border-top:1px solid var(--border);display:flex;gap:8px}
.chat-input textarea{
  flex:1;background:var(--surface2);border:1.5px solid var(--border);
  border-radius:9px;color:var(--text);font-family:inherit;font-size:.88rem;
  padding:9px 12px;resize:none;height:44px;outline:none;transition:border-color .2s;
}
.chat-input textarea:focus{border-color:var(--accent)}

.ticket-sidebar{display:flex;flex-direction:column;gap:12px;overflow-y:auto}
.ticket-info-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:16px}
.ticket-info-card h4{font-size:.78rem;color:var(--text2);text-transform:uppercase;letter-spacing:.08em;margin-bottom:10px;font-weight:700}
.info-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:.85rem}
.info-row span:first-child{color:var(--text2)}

/* ── Forms ── */
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:.78rem;font-weight:700;color:var(--text2);margin-bottom:6px;text-transform:uppercase;letter-spacing:.06em}
.form-group input,.form-group select,.form-group textarea{
  width:100%;padding:10px 13px;border-radius:9px;
  background:var(--surface2);border:1.5px solid var(--border);
  color:var(--text);font-family:inherit;font-size:.92rem;outline:none;
  transition:border-color .2s;
}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--accent)}
.form-group select option{background:var(--surface)}
.form-group textarea{resize:vertical;min-height:80px}

/* ── Modal ── */
.modal-bg{
  display:none;position:fixed;inset:0;background:rgba(0,5,15,.75);
  backdrop-filter:blur(4px);z-index:100;align-items:center;justify-content:center;
}
.modal-bg.open{display:flex}
.modal{
  background:linear-gradient(160deg,var(--surface) 0%,#0a1520 100%);
  border:1px solid var(--border);border-radius:18px;padding:30px;
  width:100%;max-width:460px;box-shadow:var(--shadow);
  animation:modalIn .2s ease;
}
@keyframes modalIn{from{transform:scale(.94);opacity:0}to{transform:scale(1);opacity:1}}
.modal h2{font-family:'Cinzel',serif;font-size:1.1rem;margin-bottom:20px;color:var(--text)}
.modal-footer{display:flex;gap:8px;justify-content:flex-end;margin-top:20px}

/* ── Stars ── */
.stars{display:flex;gap:6px;margin:8px 0}
.star{font-size:1.8rem;cursor:pointer;transition:transform .1s;filter:grayscale(1);opacity:.4}
.star.active{filter:none;opacity:1;transform:scale(1.1)}
.star:hover{filter:none;opacity:.85}

/* ── Alert ── */
.toast{
  position:fixed;bottom:24px;right:24px;z-index:200;
  padding:12px 18px;border-radius:10px;font-size:.88rem;font-weight:600;
  box-shadow:0 4px 20px rgba(0,0,0,.4);animation:toastIn .25s ease;
  max-width:320px;
}
@keyframes toastIn{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
.toast.success{background:rgba(0,200,150,.2);border:1px solid rgba(0,200,150,.5);color:#5fffd7}
.toast.error{background:rgba(229,57,53,.2);border:1px solid rgba(229,57,53,.5);color:#ff8a80}
.toast.info{background:rgba(0,119,182,.2);border:1px solid rgba(0,119,182,.5);color:var(--accent)}

/* ── Panel admin stuff ── */
.panel-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:8px}
.user-row{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgba(30,58,90,.5)}
.user-row:last-child{border-bottom:none}
.user-row-info{display:flex;align-items:center;gap:10px}
.user-row-avatar{width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,var(--accent2),var(--accent));display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700}
.user-row-actions{display:flex;gap:6px;align-items:center}

/* ── Transcript ── */
.transcript-text{
  white-space:pre-wrap;font-family:monospace;font-size:.78rem;
  line-height:1.7;color:var(--text2);background:var(--surface2);
  border:1px solid var(--border);border-radius:9px;padding:14px;
  max-height:400px;overflow-y:auto;
}

/* ── Rating stars display ── */
.star-display{color:var(--gold);font-size:1rem}

/* ── Scrollbar ── */
::-webkit-scrollbar{width:5px;height:5px}
::-webkit-scrollbar-track{background:transparent}
::-webkit-scrollbar-thumb{background:var(--border);border-radius:4px}
::-webkit-scrollbar-thumb:hover{background:var(--accent2)}

/* ── Responsive ── */
@media(max-width:900px){
  .sidebar{width:56px;padding-bottom:8px}
  .sidebar-logo h2,.nav-item span:not(.ni),.user-name,.user-role,.btn-logout{display:none}
  .nav-label{display:none}
  .nav-sep{margin:6px 2px}
  .user-info{padding:6px;justify-content:center}
  .content{padding:14px}
  .topbar{padding:10px 14px}
  .ticket-layout{grid-template-columns:1fr;grid-template-rows:1fr auto}
  .ticket-sidebar{flex-direction:row;overflow-x:auto;overflow-y:hidden}
  .ticket-info-card{min-width:220px}
  .panel-grid{grid-template-columns:1fr}
}
</style>
</head>
<body>
<div class="layout">

  <!-- ══ SIDEBAR ══ -->
  <nav class="sidebar">
    <div class="sidebar-logo">
      <span class="icon">💧</span>
      <h2>Minewater</h2>
    </div>

    <div class="nav">
      <button class="nav-item active" onclick="showSection('dashboard')" data-sec="dashboard">
        <span class="ni">🏠</span><span>Dashboard</span>
      </button>
      <button class="nav-item" onclick="showSection('tickets')" data-sec="tickets">
        <span class="ni">🎫</span><span>Mis Tickets</span>
      </button>
      <?php if (!$is_staff): ?>
      <button class="nav-item" onclick="showSection('create')" data-sec="create">
        <span class="ni">✏️</span><span>Nuevo Ticket</span>
      </button>
      <?php endif; ?>

      <?php if ($is_staff): ?>
      <div class="nav-sep"></div>
      <div class="nav-label">Staff</div>
      <button class="nav-item" onclick="showSection('all-tickets')" data-sec="all-tickets">
        <span class="ni">📋</span><span>Todos los Tickets</span>
      </button>
      <button class="nav-item" onclick="showSection('transcripts')" data-sec="transcripts">
        <span class="ni">📜</span><span>Transcripciones</span>
      </button>
      <?php endif; ?>

      <?php if ($is_mgmt): ?>
      <div class="nav-sep"></div>
      <div class="nav-label">Administración</div>
      <button class="nav-item" onclick="showSection('panel')" data-sec="panel">
        <span class="ni">⚙️</span><span>Panel</span>
      </button>
      <button class="nav-item" onclick="showSection('ratings')" data-sec="ratings">
        <span class="ni">⭐</span><span>Valoraciones</span>
      </button>
      <?php if ($is_super): ?>
      <button class="nav-item" onclick="showSection('users')" data-sec="users">
        <span class="ni">👥</span><span>Usuarios</span>
      </button>
      <?php endif; ?>
      <?php endif; ?>

      <div class="nav-sep"></div>
      <button class="nav-item" onclick="showSection('settings')" data-sec="settings">
        <span class="ni">🔑</span><span>Contraseña</span>
      </button>
    </div>

    <div class="sidebar-footer">
      <div class="user-info">
        <div class="user-avatar"><?= strtoupper(substr($u['username'],0,1)) ?></div>
        <div>
          <div class="user-name"><?= htmlspecialchars($u['username']) ?></div>
          <div class="user-role" style="color:<?= $role_color ?>"><?= $role_badge ?></div>
        </div>
      </div>
      <button class="btn-logout" onclick="doLogout()">🚪 Cerrar sesión</button>
    </div>
  </nav>

  <!-- ══ MAIN ══ -->
  <div class="main">
    <div class="topbar">
      <h1 id="topbar-title">Dashboard</h1>
      <div class="topbar-actions" id="topbar-actions"></div>
    </div>

    <div class="content">

      <!-- ── Dashboard ── -->
      <div id="section-dashboard" class="section active">
        <div class="card-grid" id="stat-cards">
          <div class="stat-card"><div class="stat-val" id="st-open">–</div><div class="stat-label">Tickets Abiertos</div></div>
          <div class="stat-card"><div class="stat-val" id="st-myopen" style="color:var(--gold)">–</div><div class="stat-label">Mis Tickets</div></div>
          <?php if ($is_mgmt): ?>
          <div class="stat-card"><div class="stat-val" id="st-closed" style="color:var(--text2)">–</div><div class="stat-label">Cerrados</div></div>
          <div class="stat-card"><div class="stat-val" id="st-rating" style="color:var(--gold)">–</div><div class="stat-label">Valoración Media</div></div>
          <?php endif; ?>
        </div>
        <div class="card">
          <h3 style="margin-bottom:14px;font-size:.95rem">Actividad Reciente</h3>
          <div id="recent-tickets"></div>
        </div>
      </div>

      <!-- ── My Tickets ── -->
      <div id="section-tickets" class="section">
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
            <h3 style="font-size:.95rem">Mis Tickets</h3>
            <?php if (!$is_staff): ?>
            <button class="btn btn-primary btn-sm" onclick="showSection('create')">✏️ Nuevo</button>
            <?php endif; ?>
          </div>
          <table class="tbl">
            <thead><tr><th>#</th><th>Título</th><th>Categoría</th><th>Estado</th><th>Creado</th><th></th></tr></thead>
            <tbody id="my-tickets-tbody"></tbody>
          </table>
        </div>
      </div>

      <!-- ── Create Ticket ── -->
      <?php if (!$is_staff): ?>
      <div id="section-create" class="section">
        <div class="card" style="max-width:580px">
          <h3 style="font-family:'Cinzel',serif;margin-bottom:20px;font-size:1rem">Abrir Nuevo Ticket</h3>
          <div class="form-group"><label>Título</label><input type="text" id="new-title" placeholder="Describe el problema brevemente"></div>
          <div class="form-group"><label>Categoría</label>
            <select id="new-category"><option>General</option></select>
          </div>
          <div class="form-group"><label>Descripción</label>
            <textarea id="new-desc" style="min-height:120px" placeholder="Explica tu problema con detalle..."></textarea>
          </div>
          <button class="btn btn-primary" onclick="submitTicket()">🎫 Abrir Ticket</button>
        </div>
      </div>
      <?php endif; ?>

      <!-- ── Ticket view (shared) ── -->
      <div id="section-ticket" class="section">
        <div class="ticket-layout">
          <div class="chat-area">
            <div class="chat-header">
              <div>
                <span style="color:var(--text2);font-size:.8rem">Ticket #<span id="ct-id"></span></span>
                <h3 id="ct-title" style="margin-top:2px"></h3>
              </div>
              <div style="display:flex;gap:6px;align-items:center">
                <span id="ct-status-badge"></span>
                <?php if ($is_staff): ?>
                <button class="btn btn-warn btn-sm" id="btn-claim" onclick="claimTicket()" style="display:none">📌 Reclamar</button>
                <button class="btn btn-danger btn-sm" id="btn-close" onclick="openCloseModal()">🔒 Cerrar</button>
                <?php endif; ?>
              </div>
            </div>
            <div class="chat-messages" id="chat-messages"></div>
            <div class="chat-input" id="chat-input-area">
              <textarea id="msg-input" placeholder="Escribe un mensaje…" onkeydown="msgKeydown(event)"></textarea>
              <button class="btn btn-primary" onclick="sendMessage()">➤</button>
            </div>
          </div>

          <div class="ticket-sidebar">
            <div class="ticket-info-card">
              <h4>Información</h4>
              <div class="info-row"><span>Categoría</span><span id="ct-category">–</span></div>
              <div class="info-row"><span>Creado por</span><span id="ct-user">–</span></div>
              <div class="info-row"><span>Asignado a</span><span id="ct-claimed">Sin reclamar</span></div>
              <div class="info-row"><span>Fecha</span><span id="ct-date">–</span></div>
            </div>
            <div class="ticket-info-card" id="ct-rating-section" style="display:none">
              <h4>Valoración</h4>
              <div id="ct-rating-display"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- ── All Tickets (staff) ── -->
      <?php if ($is_staff): ?>
      <div id="section-all-tickets" class="section">
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
            <h3 style="font-size:.95rem">Todos los Tickets</h3>
            <div style="display:flex;gap:8px">
              <select id="filter-status" onchange="loadAllTickets()" style="padding:6px 10px;border-radius:8px;background:var(--surface2);border:1px solid var(--border);color:var(--text);font-family:inherit;font-size:.82rem">
                <option value="">Todos</option><option value="open">Abiertos</option><option value="closed">Cerrados</option>
              </select>
            </div>
          </div>
          <table class="tbl">
            <thead><tr><th>#</th><th>Título</th><th>Usuario</th><th>Categoría</th><th>Estado</th><th>Reclamado</th><th></th></tr></thead>
            <tbody id="all-tickets-tbody"></tbody>
          </table>
        </div>
      </div>

      <!-- ── Transcripts ── -->
      <div id="section-transcripts" class="section">
        <div class="card">
          <h3 style="font-size:.95rem;margin-bottom:14px">Transcripciones</h3>
          <table class="tbl">
            <thead><tr><th>#</th><th>Ticket</th><th>Cerrado por</th><th>Valoración</th><th>Fecha</th><th></th></tr></thead>
            <tbody id="transcripts-tbody"></tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <!-- ── Panel (mgmt) ── -->
      <?php if ($is_mgmt): ?>
      <div id="section-panel" class="section">
        <div class="panel-grid">
          <div class="card">
            <h3 style="font-size:.95rem;margin-bottom:14px">⚙️ Categorías de Tickets</h3>
            <div id="categories-list" style="margin-bottom:12px"></div>
            <div style="display:flex;gap:8px">
              <input type="text" id="new-cat-name" placeholder="Nueva categoría…" style="flex:1;padding:8px 12px;border-radius:8px;background:var(--surface2);border:1px solid var(--border);color:var(--text);font-family:inherit">
              <button class="btn btn-primary btn-sm" onclick="addCategory()">+ Añadir</button>
            </div>
          </div>
          <div class="card">
            <h3 style="font-size:.95rem;margin-bottom:14px">📊 Estadísticas</h3>
            <div id="panel-stats"></div>
          </div>
        </div>
      </div>

      <!-- ── Ratings ── -->
      <div id="section-ratings" class="section">
        <div class="card">
          <h3 style="font-size:.95rem;margin-bottom:14px">⭐ Valoraciones de Usuarios</h3>
          <table class="tbl">
            <thead><tr><th>#</th><th>Ticket</th><th>Usuario</th><th>Estrellas</th><th>Comentario</th><th>Fecha</th></tr></thead>
            <tbody id="ratings-tbody"></tbody>
          </table>
        </div>
      </div>

      <!-- ── Users (super) ── -->
      <?php if ($is_super): ?>
      <div id="section-users" class="section">
        <div class="card">
          <h3 style="font-size:.95rem;margin-bottom:14px">👥 Gestión de Usuarios</h3>
          <div id="users-list"></div>
        </div>
      </div>
      <?php endif; ?>
      <?php endif; ?>

      <!-- ── Settings ── -->
      <div id="section-settings" class="section">
        <div class="card" style="max-width:420px">
          <h3 style="font-family:'Cinzel',serif;margin-bottom:20px;font-size:1rem">🔑 Cambiar Contraseña</h3>
          <div class="form-group"><label>Nueva Contraseña</label><input type="password" id="own-pass" placeholder="Mínimo 6 caracteres"></div>
          <div class="form-group"><label>Confirmar</label><input type="password" id="own-pass2" placeholder="Repite la contraseña"></div>
          <button class="btn btn-primary" onclick="changeOwnPass()">Guardar Contraseña</button>
        </div>
      </div>

    </div><!-- /content -->
  </div><!-- /main -->
</div><!-- /layout -->

<!-- ══ MODALS ══ -->

<!-- Close ticket -->
<div id="modal-close" class="modal-bg">
  <div class="modal">
    <h2>🔒 Cerrar Ticket</h2>
    <div class="form-group"><label>Motivo de cierre</label>
      <textarea id="close-reason" placeholder="Describe el motivo…" style="min-height:80px"></textarea>
    </div>
    <?php if ($is_staff): ?>
    <label style="display:flex;align-items:center;gap:8px;font-size:.85rem;cursor:pointer;margin-bottom:8px">
      <input type="checkbox" id="skip-rating"> Cerrar sin solicitar valoración al usuario
    </label>
    <?php endif; ?>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modal-close')">Cancelar</button>
      <button class="btn btn-danger" onclick="closeTicket()">Cerrar Ticket</button>
    </div>
  </div>
</div>

<!-- Rating -->
<div id="modal-rating" class="modal-bg">
  <div class="modal">
    <h2>⭐ Valorar Atención</h2>
    <p style="color:var(--text2);font-size:.88rem;margin-bottom:14px">Tu ticket ha sido cerrado. ¿Cómo fue la atención recibida?</p>
    <div class="stars" id="rating-stars">
      <span class="star" data-v="1" onclick="setStar(1)">⭐</span>
      <span class="star" data-v="2" onclick="setStar(2)">⭐</span>
      <span class="star" data-v="3" onclick="setStar(3)">⭐</span>
      <span class="star" data-v="4" onclick="setStar(4)">⭐</span>
      <span class="star" data-v="5" onclick="setStar(5)">⭐</span>
    </div>
    <div class="form-group" style="margin-top:10px"><label>Comentario (opcional)</label>
      <textarea id="rating-comment" placeholder="¿Qué mejorarías?" style="min-height:60px"></textarea>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modal-rating')">Ahora no</button>
      <button class="btn btn-primary" onclick="submitRating()">Enviar Valoración</button>
    </div>
  </div>
</div>

<!-- Transcript view -->
<div id="modal-transcript" class="modal-bg">
  <div class="modal" style="max-width:640px">
    <h2>📜 Transcripción</h2>
    <div id="transcript-content" class="transcript-text" style="margin:14px 0"></div>
    <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal('modal-transcript')">Cerrar</button></div>
  </div>
</div>

<!-- Change user password (super) -->
<?php if ($is_super): ?>
<div id="modal-chpass" class="modal-bg">
  <div class="modal">
    <h2>🔑 Cambiar Contraseña</h2>
    <p id="chpass-uname" style="color:var(--text2);font-size:.85rem;margin-bottom:14px"></p>
    <input type="hidden" id="chpass-uid">
    <div class="form-group"><label>Nueva Contraseña</label><input type="password" id="chpass-val" placeholder="Mínimo 6 caracteres"></div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modal-chpass')">Cancelar</button>
      <button class="btn btn-primary" onclick="submitChPass()">Guardar</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
// ══ Global state ══
const ME = {
  id:       '<?= $u['id'] ?>',
  username: <?= json_encode($u['username']) ?>,
  role:     '<?= $role ?>',
  isStaff:  <?= $is_staff ? 'true' : 'false' ?>,
  isMgmt:   <?= $is_mgmt ? 'true' : 'false' ?>,
  isSuper:  <?= $is_super ? 'true' : 'false' ?>,
};
const ROLE_COLOR = <?= json_encode(ROLE_COLOR) ?>;
const ROLE_BADGE = <?= json_encode(ROLE_BADGE) ?>;

let activeTicketId = null;
let pollTimer      = null;
let lastMsgTime    = '1970-01-01T00:00:00Z';
let ratingTicketId = null;
let ratingStars    = 0;
let categories     = [];

// ══ API ══
async function api(action, body = {}) {
  const r = await fetch('api.php?action=' + action, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  });
  return r.json();
}

// ══ Toast ══
function toast(msg, type = 'info') {
  const el = document.createElement('div');
  el.className = 'toast ' + type;
  el.textContent = msg;
  document.body.appendChild(el);
  setTimeout(() => el.remove(), 3500);
}

// ══ Navigation ══
const SECTION_TITLES = {
  'dashboard':'Dashboard','tickets':'Mis Tickets','create':'Nuevo Ticket',
  'all-tickets':'Todos los Tickets','transcripts':'Transcripciones',
  'panel':'Panel de Control','ratings':'Valoraciones','users':'Usuarios',
  'settings':'Cambiar Contraseña','ticket':'Ticket',
};
function showSection(sec) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n => n.classList.toggle('active', n.dataset.sec === sec));
  const el = document.getElementById('section-' + sec);
  if (el) el.classList.add('active');
  document.getElementById('topbar-title').textContent = SECTION_TITLES[sec] || sec;
  document.getElementById('topbar-actions').innerHTML = '';

  if (sec === 'dashboard')    loadDashboard();
  if (sec === 'tickets')      loadMyTickets();
  if (sec === 'all-tickets')  loadAllTickets();
  if (sec === 'transcripts')  loadTranscripts();
  if (sec === 'panel')        loadPanel();
  if (sec === 'ratings')      loadRatings();
  if (sec === 'users')        loadUsers();
  if (sec === 'create')       loadCategories();
}

// ══ Dashboard ══
async function loadDashboard() {
  const [my, stats] = await Promise.all([
    api('get_tickets'),
    ME.isMgmt ? api('get_panel_stats') : Promise.resolve(null),
  ]);
  const myOpen = (my.data || []).filter(t => t.status === 'open').length;
  document.getElementById('st-myopen').textContent = myOpen;

  if (stats?.ok) {
    document.getElementById('st-open').textContent  = stats.data.open;
    const stCl = document.getElementById('st-closed');
    const stRt = document.getElementById('st-rating');
    if (stCl) stCl.textContent = stats.data.closed;
    if (stRt) stRt.textContent = stats.data.avg_rating ? stats.data.avg_rating + '★' : '–';
  } else {
    document.getElementById('st-open').textContent = myOpen;
  }

  const recent = (my.data || []).slice(0, 5);
  const rec = document.getElementById('recent-tickets');
  if (!recent.length) { rec.innerHTML = '<p style="color:var(--text2);font-size:.88rem">No hay tickets aún.</p>'; return; }
  rec.innerHTML = '<table class="tbl"><thead><tr><th>#</th><th>Título</th><th>Estado</th><th></th></tr></thead><tbody>' +
    recent.map(t => `<tr>
      <td style="color:var(--text2)">#${t.id}</td>
      <td>${esc(t.title)}</td>
      <td>${statusBadge(t.status)}</td>
      <td><button class="btn btn-ghost btn-sm" onclick="openTicket(${t.id})">Ver</button></td>
    </tr>`).join('') + '</tbody></table>';
}

// ══ My Tickets ══
async function loadMyTickets() {
  const res = await api('get_tickets');
  const tbody = document.getElementById('my-tickets-tbody');
  const tickets = res.data || [];
  if (!tickets.length) { tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text2);padding:24px">No tienes tickets aún.</td></tr>'; return; }
  tbody.innerHTML = tickets.map(t => `<tr>
    <td style="color:var(--text2)">#${t.id}</td>
    <td>${esc(t.title)}</td>
    <td><span style="font-size:.82rem;color:var(--text2)">${esc(t.category||'General')}</span></td>
    <td>${statusBadge(t.status)}</td>
    <td style="font-size:.78rem;color:var(--text2)">${fmtDate(t.created_at)}</td>
    <td><button class="btn btn-ghost btn-sm" onclick="openTicket(${t.id})">Ver →</button></td>
  </tr>`).join('');
}

// ══ All Tickets (staff) ══
async function loadAllTickets() {
  const status = document.getElementById('filter-status')?.value || '';
  const res = await api('get_tickets');
  let tickets = res.data || [];
  if (status) tickets = tickets.filter(t => t.status === status);
  const tbody = document.getElementById('all-tickets-tbody');
  if (!tbody) return;
  if (!tickets.length) { tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--text2);padding:24px">No hay tickets.</td></tr>'; return; }
  tbody.innerHTML = tickets.map(t => {
    const prof = t.profiles || {};
    const rb = ROLE_BADGE[prof.role] || prof.role || '?';
    const rc = ROLE_COLOR[prof.role] || '#78c8e0';
    return `<tr>
      <td style="color:var(--text2)">#${t.id}</td>
      <td>${esc(t.title)}</td>
      <td><span class="badge badge-role" style="color:${rc};border-color:${rc}">${rb}</span> ${esc(prof.username||'?')}</td>
      <td style="font-size:.82rem;color:var(--text2)">${esc(t.category||'General')}</td>
      <td>${statusBadge(t.status)}</td>
      <td style="font-size:.82rem;color:var(--text2)">${t.claimed_by ? '✅ Reclamado' : '–'}</td>
      <td><button class="btn btn-ghost btn-sm" onclick="openTicket(${t.id})">Ver →</button></td>
    </tr>`;
  }).join('');
}

// ══ Open Ticket ══
async function openTicket(id) {
  if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
  activeTicketId = id;
  showSection('ticket');

  const res = await api('get_ticket', { ticket_id: id });
  if (!res.ok) { toast(res.error, 'error'); return; }
  const { ticket: t, messages } = res.data;

  document.getElementById('ct-id').textContent       = t.id;
  document.getElementById('ct-title').textContent    = t.title;
  document.getElementById('ct-category').textContent = t.category || 'General';
  document.getElementById('ct-date').textContent     = fmtDate(t.created_at);
  document.getElementById('ct-status-badge').innerHTML = statusBadge(t.status);

  const prof = t.profiles || {};
  const rc = ROLE_COLOR[prof.role] || '#78c8e0';
  const rb = ROLE_BADGE[prof.role] || prof.role || '?';
  document.getElementById('ct-user').innerHTML = `<span class="badge badge-role" style="color:${rc};border-color:${rc};font-size:.68rem">${rb}</span> ${esc(prof.username||'?')}`;
  document.getElementById('ct-claimed').textContent = t.claimed_by ? '✅ Asignado' : 'Sin reclamar';

  // Rating display
  const ratSec = document.getElementById('ct-rating-section');
  if (t.rating) {
    ratSec.style.display = '';
    document.getElementById('ct-rating-display').innerHTML = `
      <div class="star-display">${'⭐'.repeat(t.rating)}</div>
      <p style="font-size:.82rem;color:var(--text2);margin-top:6px">${esc(t.rating_comment||'Sin comentario')}</p>`;
  } else { ratSec.style.display = 'none'; }

  // Staff claim button
  const btnClaim = document.getElementById('btn-claim');
  if (btnClaim) btnClaim.style.display = (ME.isStaff && !t.claimed_by && t.status === 'open') ? '' : 'none';

  // Input
  const inputArea = document.getElementById('chat-input-area');
  const btnClose  = document.getElementById('btn-close');
  if (t.status === 'closed') {
    inputArea.style.display = 'none';
    if (btnClose) btnClose.style.display = 'none';
  } else {
    inputArea.style.display = '';
    if (btnClose) btnClose.style.display = '';
  }

  // Render messages
  const box = document.getElementById('chat-messages');
  box.innerHTML = '';
  messages.forEach(m => appendMessage(m));
  box.scrollTop = box.scrollHeight;

  if (messages.length) lastMsgTime = messages[messages.length-1].created_at;

  // Start polling every 3s
  pollTimer = setInterval(() => pollMessages(), 3000);
}

async function pollMessages() {
  if (!activeTicketId) return;
  const res = await api('poll_messages', { ticket_id: activeTicketId, since: lastMsgTime });
  if (!res.ok) return;
  const { messages, status, skip_rating } = res.data;
  messages.forEach(m => {
    appendMessage(m);
    if (!m.is_system) lastMsgTime = m.created_at;
  });
  if (messages.length) {
    const box = document.getElementById('chat-messages');
    box.scrollTop = box.scrollHeight;
  }
  // Ticket just got closed?
  if (status === 'closed') {
    document.getElementById('chat-input-area').style.display = 'none';
    const btnClose = document.getElementById('btn-close');
    if (btnClose) btnClose.style.display = 'none';
    document.getElementById('ct-status-badge').innerHTML = statusBadge('closed');
    clearInterval(pollTimer); pollTimer = null;
    // Show rating modal if user and not skip
    if (!ME.isStaff && !skip_rating) {
      ratingTicketId = activeTicketId;
      openModal('modal-rating');
    }
  }
}

function appendMessage(m) {
  const box = document.getElementById('chat-messages');
  const div = document.createElement('div');
  if (m.is_system) {
    div.className = 'message system';
    div.textContent = m.content;
  } else {
    const isOwn = m.user_id === ME.id;
    div.className = 'message ' + (isOwn ? 'own' : 'other');
    const prof = m.profiles || {};
    const rc = ROLE_COLOR[prof.role] || '#78c8e0';
    const rb = ROLE_BADGE[prof.role] || prof.role || '?';
    div.innerHTML = `<div class="msg-meta"><span class="badge badge-role" style="color:${rc};border-color:${rc};font-size:.62rem;padding:1px 6px">${rb}</span> <strong>${esc(prof.username || ME.username)}</strong> · ${fmtTime(m.created_at)}</div>${esc(m.content)}`;
  }
  box.appendChild(div);
}

async function sendMessage() {
  const inp = document.getElementById('msg-input');
  const content = inp.value.trim();
  if (!content || !activeTicketId) return;
  inp.value = '';
  const res = await api('send_message', { ticket_id: activeTicketId, content });
  if (!res.ok) { toast(res.error, 'error'); inp.value = content; }
}

function msgKeydown(e) {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
}

async function claimTicket() {
  const res = await api('claim_ticket', { ticket_id: activeTicketId });
  if (res.ok) { toast('Ticket reclamado', 'success'); document.getElementById('btn-claim').style.display = 'none'; }
  else toast(res.error, 'error');
}

// ══ Close ticket ══
function openCloseModal() { openModal('modal-close'); }
async function closeTicket() {
  const reason = document.getElementById('close-reason').value.trim();
  const skipRating = document.getElementById('skip-rating')?.checked || false;
  if (!reason) { toast('El motivo es obligatorio', 'error'); return; }
  const res = await api('close_ticket', { ticket_id: activeTicketId, reason, skip_rating: skipRating });
  if (res.ok) {
    closeModal('modal-close');
    toast('Ticket cerrado', 'success');
    document.getElementById('close-reason').value = '';
    if (document.getElementById('skip-rating')) document.getElementById('skip-rating').checked = false;
  } else toast(res.error, 'error');
}

// ══ Rating ══
function setStar(n) {
  ratingStars = n;
  document.querySelectorAll('.star').forEach((s, i) => s.classList.toggle('active', i < n));
}
async function submitRating() {
  if (!ratingStars) { toast('Selecciona al menos 1 estrella', 'error'); return; }
  const comment = document.getElementById('rating-comment').value.trim();
  const res = await api('rate_ticket', { ticket_id: ratingTicketId, stars: ratingStars, comment });
  if (res.ok) { closeModal('modal-rating'); toast('¡Gracias por tu valoración!', 'success'); }
  else toast(res.error, 'error');
}

// ══ Create Ticket ══
async function loadCategories() {
  const res = await api('get_categories');
  categories = res.data || [];
  const sel = document.getElementById('new-category');
  if (!sel) return;
  sel.innerHTML = '<option>General</option>' + categories.map(c => `<option>${esc(c.name)}</option>`).join('');
}
async function submitTicket() {
  const title = document.getElementById('new-title').value.trim();
  const category = document.getElementById('new-category').value;
  const description = document.getElementById('new-desc').value.trim();
  if (!title || !description) { toast('Rellena título y descripción', 'error'); return; }
  const res = await api('create_ticket', { title, category, description });
  if (res.ok) {
    toast('Ticket creado', 'success');
    document.getElementById('new-title').value = '';
    document.getElementById('new-desc').value = '';
    openTicket(res.data.id);
  } else toast(res.error, 'error');
}

// ══ Transcripts ══
async function loadTranscripts() {
  const res = await api('get_transcripts');
  const tbody = document.getElementById('transcripts-tbody');
  if (!tbody) return;
  const trans = res.data || [];
  if (!trans.length) { tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text2);padding:24px">No hay transcripciones.</td></tr>'; return; }
  tbody.innerHTML = trans.map(t => `<tr>
    <td style="color:var(--text2)">#${t.ticket_id}</td>
    <td>${esc(t.tickets?.title || '–')}</td>
    <td>${esc(t.profiles?.username || '–')}</td>
    <td>${t.rating ? '⭐'.repeat(t.rating) : '<span style="color:var(--text2);font-size:.78rem">Sin valorar</span>'}</td>
    <td style="font-size:.78rem;color:var(--text2)">${fmtDate(t.created_at)}</td>
    <td><button class="btn btn-ghost btn-sm" onclick="viewTranscript(${t.ticket_id})">Ver</button></td>
  </tr>`).join('');
}
async function viewTranscript(tid) {
  const res = await api('get_transcript', { ticket_id: tid });
  if (res.ok) {
    document.getElementById('transcript-content').textContent = res.data.content;
    openModal('modal-transcript');
  } else toast(res.error, 'error');
}

// ══ Panel ══
async function loadPanel() {
  const [catRes, statsRes] = await Promise.all([api('get_categories'), api('get_panel_stats')]);
  categories = catRes.data || [];
  renderCategories();
  if (statsRes.ok) {
    const s = statsRes.data;
    document.getElementById('panel-stats').innerHTML = `
      <div class="info-row"><span>Tickets abiertos</span><strong style="color:var(--success)">${s.open}</strong></div>
      <div class="info-row"><span>Tickets cerrados</span><strong style="color:var(--text2)">${s.closed}</strong></div>
      <div class="info-row"><span>Total usuarios</span><strong style="color:var(--accent)">${s.users}</strong></div>
      <div class="info-row"><span>Valoración media</span><strong style="color:var(--gold)">${s.avg_rating ? s.avg_rating + ' ⭐' : 'Sin datos'}</strong></div>`;
  }
}
function renderCategories() {
  const list = document.getElementById('categories-list');
  if (!list) return;
  if (!categories.length) { list.innerHTML = '<p style="color:var(--text2);font-size:.85rem">No hay categorías extra.</p>'; return; }
  list.innerHTML = categories.map(c => `
    <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid var(--border)">
      <span style="font-size:.88rem">${esc(c.name)}</span>
      <button class="btn btn-danger btn-sm" onclick="delCategory(${c.id})">✕</button>
    </div>`).join('');
}
async function addCategory() {
  const name = document.getElementById('new-cat-name').value.trim();
  if (!name) return;
  const res = await api('add_category', { name });
  if (res.ok) {
    document.getElementById('new-cat-name').value = '';
    categories.push(res.data);
    renderCategories();
    toast('Categoría añadida', 'success');
  } else toast(res.error, 'error');
}
async function delCategory(id) {
  const res = await api('delete_category', { id });
  if (res.ok) { categories = categories.filter(c => c.id !== id); renderCategories(); toast('Categoría eliminada'); }
  else toast(res.error, 'error');
}

// ══ Ratings ══
async function loadRatings() {
  const res = await api('get_ratings');
  const tbody = document.getElementById('ratings-tbody');
  if (!tbody) return;
  const rats = res.data || [];
  if (!rats.length) { tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text2);padding:24px">Sin valoraciones aún.</td></tr>'; return; }
  tbody.innerHTML = rats.map(r => `<tr>
    <td style="color:var(--text2)">#${r.id}</td>
    <td>${esc(r.title)}</td>
    <td>${esc(r.profiles?.username||'?')}</td>
    <td class="star-display">${'⭐'.repeat(r.rating)}</td>
    <td style="font-size:.82rem;color:var(--text2)">${esc(r.rating_comment||'–')}</td>
    <td style="font-size:.78rem;color:var(--text2)">${fmtDate(r.closed_at)}</td>
  </tr>`).join('');
}

// ══ Users ══
async function loadUsers() {
  const res = await api('get_all_users');
  const list = document.getElementById('users-list');
  if (!list) return;
  const users = res.data || [];
  list.innerHTML = users.map(user => {
    const rc = ROLE_COLOR[user.role] || '#78c8e0';
    const rb = ROLE_BADGE[user.role] || user.role;
    const roleSelect = ROLES_LIST.map(r =>
      `<option value="${r}" ${r === user.role ? 'selected' : ''}>${ROLE_BADGE_JS[r]||r}</option>`
    ).join('');
    return `<div class="user-row">
      <div class="user-row-info">
        <div class="user-row-avatar">${esc(user.username[0]?.toUpperCase()||'?')}</div>
        <div>
          <div style="font-weight:700;font-size:.9rem">${esc(user.username)}</div>
          <div style="font-size:.75rem;color:var(--text2)">${esc(user.email)}</div>
        </div>
      </div>
      <div class="user-row-actions">
        <span class="badge badge-role" style="color:${rc};border-color:${rc}">${rb}</span>
        <select onchange="changeRole('${user.id}',this.value,this)" style="padding:5px 8px;border-radius:7px;background:var(--surface2);border:1px solid var(--border);color:var(--text);font-family:inherit;font-size:.78rem">${roleSelect}</select>
        <button class="btn btn-ghost btn-sm" onclick="openChPass('${user.id}','${esc(user.username)}')">🔑</button>
      </div>
    </div>`;
  }).join('');
}
const ROLES_LIST = <?= json_encode(ROLES) ?>;
const ROLE_BADGE_JS = <?= json_encode(ROLE_BADGE) ?>;

async function changeRole(uid, role, sel) {
  const res = await api('change_role', { user_id: uid, role });
  if (res.ok) toast('Rol actualizado', 'success');
  else { toast(res.error, 'error'); loadUsers(); }
}
function openChPass(uid, uname) {
  document.getElementById('chpass-uid').value = uid;
  document.getElementById('chpass-uname').textContent = 'Usuario: ' + uname;
  document.getElementById('chpass-val').value = '';
  openModal('modal-chpass');
}
async function submitChPass() {
  const uid  = document.getElementById('chpass-uid').value;
  const pass = document.getElementById('chpass-val').value;
  const res  = await api('change_password', { user_id: uid, password: pass });
  if (res.ok) { closeModal('modal-chpass'); toast('Contraseña cambiada', 'success'); }
  else toast(res.error, 'error');
}

// ══ Own password ══
async function changeOwnPass() {
  const p1 = document.getElementById('own-pass').value;
  const p2 = document.getElementById('own-pass2').value;
  if (p1 !== p2) { toast('Las contraseñas no coinciden', 'error'); return; }
  if (p1.length < 6) { toast('Mínimo 6 caracteres', 'error'); return; }
  const res = await api('change_own_password', { password: p1 });
  if (res.ok) { toast('Contraseña actualizada', 'success'); document.getElementById('own-pass').value = ''; document.getElementById('own-pass2').value = ''; }
  else toast(res.error, 'error');
}

// ══ Logout ══
async function doLogout() {
  await api('logout');
  window.location = 'index.php';
}

// ══ Modals ══
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-bg').forEach(m => m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); }));

// ══ Helpers ══
function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function fmtDate(s) { if (!s) return '–'; const d = new Date(s); return d.toLocaleDateString('es-ES',{day:'2-digit',month:'2-digit',year:'numeric'}); }
function fmtTime(s) { if (!s) return ''; const d = new Date(s); return d.toLocaleTimeString('es-ES',{hour:'2-digit',minute:'2-digit'}); }
function statusBadge(st) {
  return st === 'open'
    ? '<span class="badge badge-open">🟢 Abierto</span>'
    : '<span class="badge badge-closed">🔒 Cerrado</span>';
}

// ── Init ──
loadDashboard();
</script>
</body>
</html>
