<?php
// author: pablo rotem
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="he" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>אדמין – מערכת צילום ומשתמשים</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: system-ui, Arial; margin:0; background:#020617; color:#e5e7eb; }
        .topbar { display:flex; justify-content:space-between; align-items:center; padding:10px 16px; background:#020617; border-bottom:1px solid #111827; }
        .topbar h1 { margin:0; font-size:18px; }
        .layout { display:flex; height:calc(100vh - 48px); }
        .sidebar { width:280px; border-left:1px solid #111827; padding:10px; overflow-y:auto; background:#020617; }
        .main { flex:1; display:flex; flex-direction:column; padding:12px; gap:12px; overflow-y:auto; }
        .user-item { padding:8px; border-radius:8px; margin-bottom:6px; cursor:pointer; background:#020617; border:1px solid #1f2937; }
        .user-item.active { border-color:#f97316; background:#111827; }
        .card { background:#020617; border-radius:12px; padding:10px; border:1px solid #1f2937; }
        h2 { margin:0 0 6px; font-size:16px; }
        .gallery { display:flex; flex-wrap:wrap; gap:6px; }
        .gallery img { width:100px; height:100px; object-fit:cover; border-radius:8px; border:1px solid #1f2937; }
        .logs { max-height:200px; overflow-y:auto; font-size:12px; background:#020617; }
        .log-line { padding:2px 0; border-bottom:1px solid #111827; }
        button { border-radius:999px; padding:6px 12px; border:none; background:#f97316; color:#111827; font-size:13px; cursor:pointer; }
    </style>
</head>
<body>
<div class="topbar">
    <h1>אזור אדמין – מצלמות / לוגים / משתמשים</h1>
    <div>מנהל: <?= htmlspecialchars($_SESSION['admin_username'], ENT_QUOTES, 'UTF-8') ?></div>
</div>
<div class="layout">
    <aside class="sidebar">
        <h2>משתמשים מחוברים</h2>
        <div id="usersList"></div>
    </aside>
    <main class="main">
        <div class="card" id="userDetailsCard">
            <h2>פרטי משתמש</h2>
            <div id="userDetails">בחר משתמש מהרשימה.</div>
        </div>

        <div class="card">
            <h2>גלריית תמונות</h2>
            <div class="gallery" id="userGallery"></div>
        </div>

        <div class="card">
            <h2>לוג ריאלטיים</h2>
            <div class="logs" id="logsBox"></div>
        </div>
    </main>
</div>

<script>
// author: pablo rotem

let selectedUserId = null;

// טעינת רשימת משתמשים
async function loadUsers() {
    try {
        const res = await fetch('api_users.php');
        if (!res.ok) return;
        const data = await res.json();
        renderUsers(data.users || []);
    } catch (e) {
        console.error('loadUsers error', e);
    }
}

function renderUsers(users) {
    const box = document.getElementById('usersList');
    box.innerHTML = '';
    users.forEach(u => {
        const div = document.createElement('div');
        div.className = 'user-item' + (u.user_numeric_id == selectedUserId ? ' active' : '');
        div.textContent = `User #${u.user_numeric_id} • ${u.last_device_type} • ${u.last_seen}`;
        div.onclick = () => {
            selectedUserId = u.user_numeric_id;
            loadUserDetails();
            loadUserGallery();
            loadUsers(); // לרענן אקטיבי
        };
        box.appendChild(div);
    });
}

// טעינת פרטי משתמש
async function loadUserDetails() {
    if (!selectedUserId) return;
    try {
        const res = await fetch('api_user_details.php?user=' + encodeURIComponent(selectedUserId));
        if (!res.ok) return;
        const data = await res.json();
        const box = document.getElementById('userDetails');
        if (data.user) {
            box.innerHTML = `
                <div>מזהה: ${data.user.user_numeric_id}</div>
                <div>IP: ${data.user.last_ip || ''}</div>
                <div>מדינה: ${data.user.last_country_name || ''} (${data.user.last_country_code || ''})</div>
                <div>מיקום אחרון: ${data.user.last_latitude || ''}, ${data.user.last_longitude || ''}</div>
                <div>נראה לאחרונה: ${data.user.last_seen}</div>
                <br>
                <button onclick="requestSnapshot()">בקש צילום עכשיו</button>
            `;
        } else {
            box.textContent = 'לא נמצאו פרטי משתמש';
        }
    } catch (e) {
        console.error('loadUserDetails error', e);
    }
}

// בקשת צילום מהמשתמש
async function requestSnapshot() {
    if (!selectedUserId) return;
    try {
        const res = await fetch('api_request_snapshot.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ user_numeric_id: selectedUserId })
        });
        const data = await res.json();
        alert(data.message || 'בקשה נשלחה');
    } catch (e) {
        console.error('requestSnapshot error', e);
    }
}

// טעינת גלריית המשתמש
async function loadUserGallery() {
    if (!selectedUserId) return;
    try {
        const res = await fetch('api_user_gallery.php?user=' + encodeURIComponent(selectedUserId));
        if (!res.ok) return;
        const data = await res.json();
        const box = document.getElementById('userGallery');
        box.innerHTML = '';
        (data.snapshots || []).forEach(s => {
            const img = document.createElement('img');
            img.src = s.image_url;
            img.title = s.created_at;
            box.appendChild(img);
        });
    } catch (e) {
        console.error('loadUserGallery error', e);
    }
}

// לוג ריאלטיים – polling
async function loadLogs() {
    try {
        const res = await fetch('api_logs.php');
        if (!res.ok) return;
        const data = await res.json();
        const box = document.getElementById('logsBox');
        box.innerHTML = '';
        (data.logs || []).forEach(l => {
            const div = document.createElement('div');
            div.className = 'log-line';
            div.textContent = `[${l.created_at}] user#${l.user_numeric_id} ${l.device_type} – ${l.image_url}`;
            box.appendChild(div);
        });
        box.scrollTop = box.scrollHeight;
    } catch (e) {
        console.error('loadLogs error', e);
    }
}

// רענון תקופתי
setInterval(loadUsers, 7000);
setInterval(loadLogs, 5000);

// טעינה ראשונית
loadUsers();
loadLogs();
</script>
</body>
</html>
