<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (get_session()) { header('Location: app.php'); exit; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Minewater · Soporte</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;800&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
/* ── Reset & Base ── */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#070d1a;
  --surface:#0d1829;
  --surface2:#122034;
  --border:#1e3a5a;
  --accent:#00b4d8;
  --accent2:#0077b6;
  --gold:#ffd700;
  --text:#c8e6f5;
  --text2:#6a9ab8;
  --danger:#e53935;
  --success:#00c896;
  --radius:12px;
  --shadow:0 8px 32px rgba(0,30,60,.7);
}
html,body{height:100%;font-family:'Nunito',sans-serif;background:var(--bg);color:var(--text)}

/* ── Background ── */
body{
  background:
    radial-gradient(ellipse 80% 50% at 50% 0%,rgba(0,100,160,.25) 0%,transparent 70%),
    radial-gradient(ellipse 60% 40% at 80% 80%,rgba(0,60,120,.2) 0%,transparent 60%),
    var(--bg);
  display:flex;align-items:center;justify-content:center;min-height:100vh;
  overflow:hidden;
}

/* ── Bubbles ── */
.bubbles{position:fixed;inset:0;pointer-events:none;z-index:0;overflow:hidden}
.bubble{
  position:absolute;bottom:-60px;border-radius:50%;
  background:radial-gradient(circle at 40% 35%,rgba(0,180,216,.35),rgba(0,80,140,.1));
  border:1px solid rgba(0,180,216,.2);
  animation:rise linear infinite;
}
@keyframes rise{0%{transform:translateY(0) scale(1);opacity:.6}100%{transform:translateY(-110vh) scale(1.2);opacity:0}}
.b1{width:30px;height:30px;left:10%;animation-duration:14s;animation-delay:0s}
.b2{width:18px;height:18px;left:25%;animation-duration:10s;animation-delay:2s}
.b3{width:45px;height:45px;left:50%;animation-duration:18s;animation-delay:4s}
.b4{width:22px;height:22px;left:70%;animation-duration:12s;animation-delay:1s}
.b5{width:35px;height:35px;left:85%;animation-duration:16s;animation-delay:6s}
.b6{width:14px;height:14px;left:40%;animation-duration:9s;animation-delay:3s}

/* ── Card ── */
.card{
  position:relative;z-index:1;
  background:linear-gradient(160deg,var(--surface) 0%,#0a1520 100%);
  border:1px solid var(--border);
  border-radius:20px;
  padding:48px 44px 40px;
  width:100%;max-width:440px;
  box-shadow:var(--shadow),0 0 60px rgba(0,100,180,.15);
}

/* ── Logo ── */
.logo{text-align:center;margin-bottom:36px}
.logo-icon{
  font-size:52px;display:block;margin-bottom:8px;
  filter:drop-shadow(0 0 20px rgba(0,180,216,.8));
  animation:float 3s ease-in-out infinite;
}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
.logo h1{
  font-family:'Cinzel',serif;font-size:1.9rem;font-weight:800;
  background:linear-gradient(135deg,var(--accent),var(--gold));
  -webkit-background-clip:text;-webkit-text-fill-color:transparent;
  letter-spacing:.04em;
}
.logo p{color:var(--text2);font-size:.82rem;margin-top:4px;letter-spacing:.08em;text-transform:uppercase}

/* ── Tabs ── */
.tabs{display:flex;background:var(--surface2);border-radius:10px;padding:4px;margin-bottom:28px;gap:4px}
.tab{
  flex:1;padding:8px;text-align:center;border-radius:8px;cursor:pointer;
  font-size:.88rem;font-weight:600;color:var(--text2);transition:all .2s;border:none;background:none;
}
.tab.active{background:var(--accent2);color:#fff;box-shadow:0 2px 8px rgba(0,119,182,.5)}

/* ── Form ── */
.form-group{margin-bottom:18px}
label{display:block;font-size:.8rem;font-weight:700;color:var(--text2);margin-bottom:6px;text-transform:uppercase;letter-spacing:.06em}
input{
  width:100%;padding:11px 14px;border-radius:9px;
  background:var(--surface2);border:1.5px solid var(--border);
  color:var(--text);font-family:inherit;font-size:.95rem;
  transition:border-color .2s,box-shadow .2s;outline:none;
}
input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(0,180,216,.15)}
input::placeholder{color:var(--text2);opacity:.7}

/* ── Button ── */
.btn{
  width:100%;padding:13px;border:none;border-radius:10px;
  background:linear-gradient(135deg,var(--accent2),var(--accent));
  color:#fff;font-family:inherit;font-size:1rem;font-weight:700;
  cursor:pointer;letter-spacing:.04em;
  transition:transform .15s,box-shadow .15s;
  box-shadow:0 4px 16px rgba(0,119,182,.5);
}
.btn:hover{transform:translateY(-1px);box-shadow:0 6px 22px rgba(0,119,182,.6)}
.btn:active{transform:translateY(0)}
.btn:disabled{opacity:.55;cursor:not-allowed;transform:none}

/* ── Alert ── */
.alert{
  padding:10px 14px;border-radius:8px;font-size:.88rem;
  margin-bottom:18px;display:none;
}
.alert.error{background:rgba(229,57,53,.15);border:1px solid rgba(229,57,53,.4);color:#ff8a80}
.alert.success{background:rgba(0,200,150,.12);border:1px solid rgba(0,200,150,.35);color:#5fffd7}
.alert.show{display:block}

/* ── Panel switch ── */
.panel{display:none}.panel.active{display:block}
</style>
</head>
<body>
<div class="bubbles">
  <div class="bubble b1"></div><div class="bubble b2"></div>
  <div class="bubble b3"></div><div class="bubble b4"></div>
  <div class="bubble b5"></div><div class="bubble b6"></div>
</div>

<div class="card">
  <div class="logo">
    <span class="logo-icon">💧</span>
    <h1>Minewater</h1>
    <p>Sistema de Soporte</p>
  </div>

  <div class="tabs">
    <button class="tab active" onclick="switchTab('login')">Iniciar Sesión</button>
    <button class="tab" onclick="switchTab('register')">Registrarse</button>
  </div>

  <div id="alert" class="alert"></div>

  <!-- LOGIN -->
  <div id="panel-login" class="panel active">
    <div class="form-group">
      <label>Correo electrónico</label>
      <input type="email" id="login-email" placeholder="tu@email.com" autocomplete="email">
    </div>
    <div class="form-group">
      <label>Contraseña</label>
      <input type="password" id="login-pass" placeholder="••••••••" autocomplete="current-password">
    </div>
    <button class="btn" id="btn-login" onclick="doLogin()">Entrar</button>
  </div>

  <!-- REGISTER -->
  <div id="panel-register" class="panel">
    <div class="form-group">
      <label>Nombre de usuario</label>
      <input type="text" id="reg-username" placeholder="Steve123">
    </div>
    <div class="form-group">
      <label>Correo electrónico</label>
      <input type="email" id="reg-email" placeholder="tu@email.com">
    </div>
    <div class="form-group">
      <label>Contraseña</label>
      <input type="password" id="reg-pass" placeholder="Mínimo 6 caracteres">
    </div>
    <button class="btn" id="btn-register" onclick="doRegister()">Crear cuenta</button>
  </div>
</div>

<script>
function switchTab(t){
  document.querySelectorAll('.tab').forEach((el,i)=>el.classList.toggle('active',i===(t==='login'?0:1)));
  document.getElementById('panel-login').classList.toggle('active',t==='login');
  document.getElementById('panel-register').classList.toggle('active',t==='register');
  hideAlert();
}
function showAlert(msg,type='error'){
  const el=document.getElementById('alert');
  el.textContent=msg; el.className='alert '+type+' show';
}
function hideAlert(){
  const el=document.getElementById('alert');
  el.className='alert';
}

async function api(action,body){
  const r=await fetch('api.php?action='+action,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  return r.json();
}

async function doLogin(){
  const btn=document.getElementById('btn-login');
  const email=document.getElementById('login-email').value.trim();
  const password=document.getElementById('login-pass').value;
  if(!email||!password){showAlert('Rellena todos los campos');return;}
  btn.disabled=true; btn.textContent='Conectando…';
  const res=await api('login',{email,password});
  if(res.ok){ window.location='app.php'; }
  else{ showAlert(res.error||'Error'); btn.disabled=false; btn.textContent='Entrar'; }
}

async function doRegister(){
  const btn=document.getElementById('btn-register');
  const username=document.getElementById('reg-username').value.trim();
  const email=document.getElementById('reg-email').value.trim();
  const password=document.getElementById('reg-pass').value;
  if(!username||!email||!password){showAlert('Rellena todos los campos');return;}
  btn.disabled=true; btn.textContent='Creando…';
  const res=await api('register',{username,email,password});
  if(res.ok){ showAlert(res.data,'success'); document.getElementById('btn-register').textContent='Crear cuenta'; btn.disabled=false; switchTab('login'); }
  else{ showAlert(res.error||'Error'); btn.disabled=false; btn.textContent='Crear cuenta'; }
}

// Enter key
document.addEventListener('keydown',e=>{
  if(e.key==='Enter'){
    if(document.getElementById('panel-login').classList.contains('active')) doLogin();
    else doRegister();
  }
});
</script>
</body>
</html>
