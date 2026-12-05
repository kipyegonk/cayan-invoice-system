<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Invoices')</title>
<style>
:root{--maroon:#760014;--gold:#d0a95e;--red:#c0392b;--line:#cfcfcf}
*{box-sizing:border-box}
body{font-family:Helvetica,Arial,sans-serif;background:#f6f4ef;color:#111;margin:0;font-size:14px}
header{background:var(--maroon);padding:14px 24px}
header a{color:var(--gold);text-decoration:none;font-weight:700;letter-spacing:.5px}
main{max-width:920px;margin:24px auto;padding:0 16px}
.card{background:#fff;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.1);padding:24px;margin-bottom:20px}
.card h2,.card h3{margin-top:0;color:var(--maroon)}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:12px;padding:8px;background:var(--maroon);color:var(--gold)}
td{padding:9px 8px;border-bottom:1px solid #eee}
a.row-link{color:var(--maroon);text-decoration:none;font-weight:600}
a.row-link:hover{text-decoration:underline}
input,select{padding:8px;border:1px solid #bbb;border-radius:6px;font-size:14px;font-family:inherit}
label{font-size:12px;color:#555}
.row{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.right{text-align:right}.center{text-align:center}
.muted{color:#777;font-size:13px}
.empty{color:#888;padding:40px 0;text-align:center}
.status{display:inline-block;padding:3px 10px;border-radius:3px;font-size:11px;font-weight:700}
.status.unpaid{background:#fde2e2;color:#b42318}
.status.paid{background:#d1fae5;color:#027a48}
.status.partial{background:#fef3c7;color:#92400e}
.status.void{background:#eee;color:#666}
.status.overdue{background:#7f1d1d;color:#fff}
.btn{display:inline-block;background:var(--maroon);color:var(--gold);padding:9px 18px;border-radius:6px;text-decoration:none;font-size:14px;font-weight:700;border:none;cursor:pointer}
.btn:hover{background:#5a0010}
.btn.secondary{background:#eee;color:#222}
.actions{display:flex;gap:10px;flex-wrap:wrap}
.flash{border-left:4px solid}
.flash.ok{color:#027a48;border-color:#027a48}
.flash.bad{color:#b42318;border-color:#b42318}
.paper-top{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap}
.contact{font-size:13px;line-height:1.8;padding-top:14px}
.company{color:var(--red);font-weight:700;font-style:italic;font-size:22px;margin-top:6px}
.doc-title{text-align:center;font-size:32px;letter-spacing:1px;margin:14px 0 18px}
table.meta td{border:none;padding:3px 0}
table.items{margin-top:14px;border:1px solid var(--line)}
table.items td{border:1px solid var(--line)}
table.items tr.section td{background:#efe2bf;font-weight:700}
table.sum{width:340px;max-width:100%;margin:14px 0 0 auto;border:1px solid var(--line)}
table.sum td{padding:8px 10px;border:1px solid var(--line);font-size:14px}
table.sum tr.strong td{font-weight:700}
table.sum tr.gold td{background:var(--gold);font-weight:700}
.pill{display:inline-block;background:var(--maroon);color:var(--gold);font-weight:700;padding:6px 22px;border-radius:3px;margin-top:22px}
table.terms{margin-top:8px}
table.terms td{border:none;padding:4px 0;font-size:12px;vertical-align:top}
table.terms td.box{width:22px;color:#444}
.sign{display:flex;gap:40px;flex-wrap:wrap;margin-top:18px;font-size:13px}
.sign .line{border-bottom:1px solid #444;width:230px;min-height:34px;padding-top:6px}
@media print{header,.noprint{display:none!important}body{background:#fff}main{margin:0;max-width:none;padding:0}.card{box-shadow:none;padding:0}}
</style>
</head>
<body>
<header style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
  <a href="/invoices">CAYAN EVENTS KE. - INVOICES</a>
  @if(session('cayan_user'))
  <form method="POST" action="/logout" style="margin:0;display:flex;align-items:center;gap:12px;">
    @csrf
    <span style="color:#d0a95e;font-size:13px;">{{ session('cayan_user.name') }}</span>
    <button type="submit" class="btn secondary" style="padding:5px 12px;font-size:12px;">Sign out</button>
  </form>
  @endif
</header>
<main>
@yield('content')
</main>
</body>
</html>
