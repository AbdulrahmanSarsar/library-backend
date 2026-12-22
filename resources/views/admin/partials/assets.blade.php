@vite(['resources/css/app.css', 'resources/js/app.js'])
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<style>
:root{--bg-page:#F5EEF4;--bg-card:#fff;--primary:#6D3B63;--primary-dark:#4A2545;--primary-soft:#EBDCE8;--text-main:#2D182A;--text-muted:#7B6A78;--border-color:#E8DDE6}
body{font-family:Tajawal,Arial,sans-serif;background:var(--bg-page);color:var(--text-main)}
.sidebar-gradient,.bg-custom-gradient{background:linear-gradient(135deg,var(--primary-dark),var(--primary))}
.sidebar-link{display:flex;align-items:center;gap:.75rem;padding:.75rem 1rem;border-radius:.75rem;font-size:.9rem;font-weight:700;transition:background .2s}
.sidebar-link:hover{background:var(--primary-soft);color:var(--primary-dark)}
.sidebar-link.active{background:var(--primary);color:#fff}
.sidebar-gradient .sidebar-link.active,.sidebar-gradient .sidebar-link:hover{background:#ffffff26;color:#fff}
.card{background:#fff;border:1px solid var(--border-color);border-radius:1rem;box-shadow:0 2px 8px #2d182a08}
.btn-primary,.btn-secondary,.btn-danger{display:inline-flex;align-items:center;justify-content:center;gap:.25rem;border-radius:.75rem;padding:.6rem 1rem;font-size:.875rem;font-weight:700;cursor:pointer;white-space:nowrap}
.btn-primary{background:linear-gradient(135deg,var(--primary-dark),var(--primary));color:#fff}
.btn-secondary{background:#fff;border:1px solid var(--border-color);color:var(--text-main)}
.btn-danger{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
.btn-primary:hover,.btn-secondary:hover,.btn-danger:hover{opacity:.85}
.field{width:100%;padding:.65rem .9rem;border:1px solid var(--border-color);border-radius:.75rem;background:#faf6fa;font-size:.875rem}
.field:focus{outline:2px solid var(--primary-soft);border-color:var(--primary)}
.muted{color:var(--text-muted)}
.admin-table{width:100%;text-align:start;font-size:.875rem;border-collapse:collapse}
.admin-table th{padding:.8rem 1rem;background:#faf6fa;color:var(--text-muted);font-weight:700;text-align:start;white-space:nowrap}
.admin-table td{padding:.85rem 1rem;border-top:1px solid var(--border-color);vertical-align:middle}
.badge{display:inline-block;border-radius:999px;padding:.3rem .8rem;font-size:.75rem;font-weight:700;white-space:nowrap}
.cover-fallback{background:linear-gradient(135deg,#6d3b63,#3d213a);color:white;display:flex;align-items:center;justify-content:center}
@media print{aside,header,.no-print,button{display:none!important}body{background:#fff}.card{box-shadow:none}}
</style>
