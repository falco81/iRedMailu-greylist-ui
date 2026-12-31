<?php
/* Backups: the page and the way to the root service greylist-ui-backup. All work is done there. */
const BACKUP_SOCK = '/run/greylist-ui-backup/api.sock';
const BACKUP_PROBLEM = '/run/greylist-ui-backup/problem';
const LB = [
'en' => ['tab.backups' => 'Backups', 'intro.backups' => 'Remote backups of the whole mail server, their schedule and restore.', 'bf.gone' => 'The prepared file is not there any more, start again.'],
'cs' => ['tab.backups' => 'Zálohy', 'intro.backups' => 'Vzdálené zálohy celého poštovního serveru, jejich plán a obnova.', 'bf.gone' => 'Připravený soubor už není k dispozici, začněte znovu.'],
];

/* One question for the service. The token proves that the person entered an administrator's password. */
function backup_call(array $m, string $body = '', int $wait = 45): array {
    global $user;
    $s = @stream_socket_client('unix://' . BACKUP_SOCK, $no, $err, 3);
    if (!$s) return ['error' => 'bak_service'];
    stream_set_timeout($s, $wait);
    $m += ['user' => $user, 'token' => (string)($_COOKIE['glui_bak'] ?? '')];
    $m['size'] = strlen($body);
    $out = json_encode($m, JSON_INVALID_UTF8_SUBSTITUTE) . "\n" . $body;
    for ($n = 0, $l = strlen($out); $n < $l; $n += $w) {
        $w = @fwrite($s, $n ? substr($out, $n, 1 << 18) : substr($out, 0, 1 << 18));
        if (!$w) return ['error' => 'bak_service'];
    }
    $r = json_decode((string)stream_get_contents($s), true);
    fclose($s);
    return is_array($r) ? $r : ['error' => 'bak_service'];
}

/* Called after a successful sign-in, so that the password is not needed again. */
function backup_login(string $u, string $pw): array {
    $r = backup_call(['action' => 'login', 'user' => $u, 'password' => $pw], '', 5);
    if (isset($r['token'])) { cookie('glui_bak', $r['token'], 0); return []; }
    return $r;
}
function backup_logout(): void {
    if (isset($_COOKIE['glui_bak'])) { backup_call(['action' => 'logout'], '', 3); cookie('glui_bak', '', 1); }
}

function backup_json(array $d): never {
    header('Content-Type: application/json; charset=utf-8');
    echo $d ? json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : '{"ok":true}';
    exit;
}

function backup_api(): never {
    global $csrf, $sameOrigin, $user;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$sameOrigin || !hash_equals($csrf, (string)($_SERVER['HTTP_X_CSRF'] ?? ''))) backup_json(['error' => 'form']);
    $body = (string)file_get_contents('php://input');
    if (isset($_GET['upload'])) {
        backup_json(backup_call(['action' => 'upload', 'at' => (int)($_GET['at'] ?? 0), 'whole' => (int)($_GET['whole'] ?? 0), 'file' => (string)($_GET['token'] ?? '')], $body));
    }
    $m = json_decode($body, true);
    if (!is_array($m) || !is_string($m['action'] ?? null)) backup_json(['error' => 'form']);
    unset($m['user'], $m['token'], $m['size']);
    if ($m['action'] === 'login') backup_json(backup_login($user, (string)($m['password'] ?? '')));
    if ($m['action'] === 'logout') backup_json(['error' => 'form']);
    backup_json(backup_call($m));
}

/* A prepared file is sent by nginx, see greylist.tmpl. PHP would not live long enough for it. */
function backup_file(string $token): never {
    $r = backup_call(['action' => 'file', 'file' => $token]);
    if (!isset($r['path'])) fail('backups', t('bf.gone'));
    [$dir, $name] = explode('/', $r['path'], 2) + ['', ''];
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $name) . '"');
    header('X-Accel-Redirect: /greylist-backup-files/' . rawurlencode($dir) . '/' . rawurlencode($name));
    exit;
}

function backup_view(): string {
    global $lang, $csrf, $user;
    $d = ['base' => BASE, 'lang' => $lang, 'csrf' => $csrf, 'user' => $user];
    return '<style>' . BACKUP_CSS . '</style><div id="backups"><div class="bk-empty">' . h(t('u.busy')) . '</div></div>'
        . '<script type="application/json" id="backup-data">' . json_encode($d, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}
function backup_js(): string { return (string)file_get_contents(__DIR__ . '/backup.js'); }

const BACKUP_CSS = <<<'CSS'
#backups,.bk-ask,.bk-editor{--wash:rgba(139,124,255,.12);--sunk:var(--bg2)}
.bk-stack{display:flex;flex-direction:column;gap:18px;min-width:0}
.bk-row{display:flex;flex-wrap:wrap;gap:9px;align-items:center}
.bk-grow{flex:1;min-width:0}
.bk-soft{color:var(--soft)}
.bk-hint{font-size:12.5px;line-height:1.5}.bk-field .bk-hint,.bk-place .bk-soft.bk-hint{color:var(--mute)}
.bk-nowrap{white-space:nowrap}.bk-num{text-align:right;font-variant-numeric:tabular-nums}
.bk-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
.bk-about{margin:0;color:var(--soft);max-width:92ch}
.bk-pad{padding:20px 22px}
.bk-empty{padding:38px 20px;text-align:center;color:var(--mute)}
.bk-sheet{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);overflow:hidden;min-width:0}
.bk-title{display:flex;align-items:center;gap:12px;padding:15px 22px;border-bottom:1px solid var(--line)}
.bk-title h2{margin:0;font-size:15px;font-weight:600}
.bk-btn{font:inherit;font-size:13.5px;font-weight:600;display:inline-flex;align-items:center;gap:7px;border:1px solid var(--line2);background:var(--bg2);color:var(--text);border-radius:9px;padding:8px 14px;cursor:pointer;transition:.15s}
.bk-btn:hover{border-color:var(--acc);background:rgba(139,124,255,.1)}
.bk-btn.bk-go{border-color:transparent;color:#0a0c10;background:linear-gradient(135deg,#a194ff,var(--acc));box-shadow:0 6px 20px -8px rgba(139,124,255,.8)}
.bk-btn.bk-go:hover{filter:brightness(1.1)}
.bk-btn.bk-danger{background:linear-gradient(135deg,#fb8aa0,var(--bad));box-shadow:0 6px 20px -8px rgba(251,113,133,.8)}
.bk-btn.bk-bad{color:var(--bad)}.bk-btn.bk-bad:hover{border-color:rgba(251,113,133,.5);background:rgba(251,113,133,.08)}
.bk-btn.bk-small{font-size:13px;padding:5px 11px;border-radius:8px}
.bk-btn[disabled],.bk-icon[disabled]{opacity:.42;cursor:default;pointer-events:none}
.bk-btn:focus-visible,.bk-icon:focus-visible,.bk-kinds button:focus-visible,.bk-trial summary:focus-visible{outline:2px solid var(--acc);outline-offset:2px}
.bk-icon{display:inline-grid;place-items:center;width:34px;height:34px;flex:none;border-radius:8px;border:1px solid transparent;background:transparent;color:var(--mute);cursor:pointer;transition:.15s}
.bk-icon:hover{background:var(--panel2);border-color:var(--line2);color:var(--text)}.bk-icon svg{width:17px;height:17px}
.bk-hero{position:relative;background:linear-gradient(135deg,var(--panel),var(--panel2));--c:var(--mute);--glow:transparent}
.bk-hero:before{content:"";position:absolute;inset:0;background:radial-gradient(520px 200px at 0 0,var(--glow),transparent 70%);pointer-events:none}
.bk-hero>*{position:relative}
.bk-hero.bk-good{--c:var(--ok);--glow:rgba(52,211,153,.15)}.bk-hero.bk-bad{--c:var(--bad);--glow:rgba(251,113,133,.15)}.bk-hero.bk-warn{--c:var(--warn);--glow:rgba(251,191,36,.12)}
.bk-hero h2{margin:0;font-size:19px;font-weight:650;letter-spacing:-.2px;display:flex;align-items:center;gap:12px}
.bk-hero h2:before{content:"";flex:none;width:11px;height:11px;border-radius:50%;background:var(--c);box-shadow:0 0 14px var(--c)}
.bk-hero-facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:1px;margin:0;border:1px solid var(--line);border-radius:12px;overflow:hidden;background:var(--line)}
.bk-hero-facts div{background:var(--panel);padding:11px 15px;min-width:0}
.bk-hero-facts dt{color:var(--mute);font-size:12px}.bk-hero-facts dd{margin:2px 0 0;font-weight:600;font-size:13.5px;overflow-wrap:anywhere}
.bk-good-text{color:var(--ok)}.bk-bad-text{color:var(--bad)}.bk-warn-text{color:var(--warn)}
.bk-bad-text,.bk-warn-text{overflow-wrap:anywhere}
.bk-busy-bar{height:8px;border-radius:8px;background:var(--bg);overflow:hidden;border:1px solid var(--line)}
.bk-busy-bar i{display:block;height:100%;border-radius:8px;background:linear-gradient(90deg,var(--acc),var(--acc2));transition:width .4s;animation:bkbusy 1.6s ease-in-out infinite}
@keyframes bkbusy{50%{opacity:.55}}
.bk-fields3{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(240px,100%),1fr));gap:20px 26px;align-items:start}
.bk-field{display:flex;flex-direction:column;gap:7px;min-width:0}
.bk-field>b{font-size:13px;font-weight:600;color:var(--soft)}
.bk-switch{position:relative;width:46px;height:26px;display:inline-block;flex:none;align-self:flex-start;cursor:pointer}
.bk-switch input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.bk-switch span{position:absolute;inset:0;border-radius:30px;border:1px solid var(--line2);background:var(--bg2);transition:.2s;pointer-events:none}
.bk-switch span:after{content:"";position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:var(--mute);transition:.2s}
.bk-switch input:checked+span{background:rgba(52,211,153,.2);border-color:rgba(52,211,153,.5)}
.bk-switch input:checked+span:after{left:23px;background:var(--ok);box-shadow:0 0 12px rgba(52,211,153,.6)}
.bk-switch input:focus-visible+span{box-shadow:0 0 0 3px rgba(139,124,255,.3)}
.bk-places{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(370px,100%),1fr));gap:14px;padding:18px 22px}
.bk-place{border:1px solid var(--line2);border-radius:13px;padding:15px 16px;display:flex;flex-direction:column;gap:10px;min-width:0;background:linear-gradient(160deg,var(--panel2),var(--bg2));transition:.15s}
.bk-place:hover{border-color:rgba(139,124,255,.45)}
.bk-place.bk-off{border-style:dashed}.bk-place.bk-off>:not(.bk-place-head):not(.bk-row){opacity:.55}
.bk-place-head{display:flex;gap:12px;align-items:center}.bk-place-head>div{min-width:0;overflow-wrap:anywhere}.bk-place-head .bk-switch{align-self:center}
.bk-place>.bk-row{margin-top:auto;gap:6px;padding-top:2px}
.bk-kind-icon{display:grid;place-items:center;width:38px;height:38px;border-radius:11px;background:var(--wash);color:var(--acc);flex:none}.bk-kind-icon svg{width:20px;height:20px}
.bk-address{font:12.5px var(--mono);overflow-wrap:anywhere;color:var(--soft);background:var(--bg);border:1px solid var(--line);border-radius:8px;padding:7px 10px}
.bk-file-name{font:12.5px var(--mono);overflow-wrap:anywhere}
.bk-name-tags{display:flex;flex-wrap:wrap;gap:6px}
.bk-tag{font-size:11.5px;font-weight:600;border:1px solid var(--line2);color:var(--soft);border-radius:20px;padding:1px 9px;overflow-wrap:anywhere}
.bk-tag.bk-good{color:var(--ok);border-color:rgba(52,211,153,.35);background:rgba(52,211,153,.07)}.bk-tag.bk-bad{color:var(--bad);border-color:rgba(251,113,133,.35);background:rgba(251,113,133,.07)}.bk-tag.bk-warn{color:var(--warn);border-color:rgba(251,191,36,.35);background:rgba(251,191,36,.07)}
.bk-file-name+.bk-tag{margin-left:8px}
.bk-note{border:1px solid rgba(251,191,36,.28);background:rgba(251,191,36,.07);border-radius:11px;padding:12px 15px;font-size:13.5px;line-height:1.55;overflow-wrap:anywhere}
.bk-note.bk-bad{border-color:rgba(251,113,133,.32);background:rgba(251,113,133,.08)}.bk-note.bk-good{border-color:rgba(52,211,153,.3);background:rgba(52,211,153,.08)}
.bk-note code{font-family:var(--mono)}
.bk-trial{border-top:1px solid var(--line)}.bk-title+.bk-trial{border-top:0}
.bk-trial summary{cursor:pointer;padding:12px 22px;display:flex;gap:4px 14px;flex-wrap:wrap;align-items:center;font-size:13.5px;list-style:none}
.bk-trial summary::-webkit-details-marker{display:none}
.bk-trial summary:before{content:"";width:7px;height:7px;border:solid var(--mute);border-width:0 1.8px 1.8px 0;transform:rotate(-45deg);transition:.15s;flex:none}.bk-trial[open] summary:before{transform:rotate(45deg)}
.bk-trial summary:hover{background:rgba(255,255,255,.02)}
.bk-trial ul{list-style:none;margin:0;padding:2px 22px 16px 44px;display:grid;gap:5px;font-size:13.5px}.bk-trial li{overflow-wrap:anywhere}
.bk-table{overflow-x:auto}.bk-table td{font-size:13.5px;padding:12px 14px}.bk-table th{padding:11px 14px}.bk-table td:first-child,.bk-table th:first-child{padding-left:22px}.bk-table td:last-child,.bk-table th:last-child{padding-right:16px}
.bk-table th.bk-num{text-align:right}
.bk-kinds{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(300px,100%),1fr));gap:12px}
.bk-kinds button{display:flex;gap:13px;align-items:flex-start;text-align:left;background:var(--bg2);border:1px solid var(--line2);border-radius:13px;padding:15px;cursor:pointer;color:inherit;font:inherit;transition:.15s}.bk-kinds button:hover{border-color:var(--acc);background:var(--wash);transform:translateY(-1px)}
.bk-ask,.bk-editor{border:1px solid var(--line2);border-radius:16px;background:linear-gradient(180deg,var(--panel2),var(--panel));color:var(--text);padding:0;box-shadow:0 30px 90px -20px rgba(0,0,0,.9)}
.bk-ask::backdrop,.bk-editor::backdrop{background:rgba(5,6,9,.62);backdrop-filter:blur(4px)}
.bk-ask[open],.bk-editor[open]{animation:pop .16s ease-out}
.bk-ask{width:min(460px,calc(100vw - 24px));max-height:calc(100dvh - 24px);overflow:auto}.bk-ask.bk-wide{width:min(660px,calc(100vw - 24px))}
.bk-ask form{padding:24px;display:flex;flex-direction:column;gap:16px}
.bk-ask h2{margin:0;font-size:18px;font-weight:650;overflow-wrap:anywhere}.bk-ask p{margin:0;line-height:1.55;font-size:14px}
.bk-ask-foot{justify-content:flex-end;padding-top:4px}
.bk-editor{width:min(860px,calc(100vw - 24px));max-height:calc(100dvh - 24px);overflow:hidden}.bk-editor[open]{display:flex;flex-direction:column}
.bk-editor-head,.bk-editor-foot{display:flex;gap:9px;align-items:center;padding:14px 22px;flex:none;flex-wrap:wrap}
.bk-editor-head{border-bottom:1px solid var(--line)}.bk-editor-head h2{margin:0;font-size:18px;font-weight:650;overflow-wrap:anywhere;min-width:0}
.bk-editor-foot{border-top:1px solid var(--line);justify-content:flex-end;background:var(--bg2)}
.bk-editor-body{overflow:auto;padding:20px 22px;display:grid;gap:20px;grid-template-columns:minmax(0,1fr)}
.bk-editor section{display:grid;gap:13px;grid-template-columns:minmax(0,1fr)}.bk-editor section+section{border-top:1px solid var(--line);padding-top:18px}
.bk-editor section h3{margin:0;font-size:11.5px;text-transform:uppercase;letter-spacing:.7px;color:var(--acc);font-weight:700}
.bk-editor textarea,.bk-ask textarea{width:100%;font:12.5px var(--mono);min-height:84px;color:var(--text);background:var(--panel);border:1px solid var(--line2);border-radius:9px;padding:9px 11px;outline:none}
.bk-editor textarea:focus,.bk-ask textarea:focus{border-color:var(--acc);box-shadow:0 0 0 3px rgba(139,124,255,.18)}
.bk-ask textarea{min-height:170px}
.bk-secret{display:flex;gap:6px;align-items:center}.bk-secret input{flex:1;min-width:0}
.bk-copyable{display:flex;gap:8px;align-items:center;background:var(--bg);border:1px solid var(--line);border-radius:9px;padding:7px 8px 7px 12px;min-width:0}.bk-copyable code{flex:1;overflow-wrap:anywhere;min-width:0;font:12px var(--mono)}
.bk-guide{white-space:pre-wrap;overflow-wrap:anywhere;background:var(--bg);border:1px solid var(--line);border-radius:11px;padding:16px;margin:0;font:12.5px/1.6 var(--mono);color:var(--soft)}
.bk-check-line{display:flex;gap:12px;align-items:flex-start;cursor:pointer}.bk-check-line input{width:17px;height:17px;margin:3px 0 0;flex:none;accent-color:var(--acc)}.bk-check-line b{font-weight:600}
.bk-facts{display:grid;grid-template-columns:auto 1fr;gap:6px 18px;margin:0;font-size:13.5px;background:var(--bg2);border:1px solid var(--line);border-radius:11px;padding:13px 16px}.bk-facts dt{color:var(--mute)}.bk-facts dd{margin:0;overflow-wrap:anywhere}
#bk-toasts{position:fixed;left:50%;bottom:26px;transform:translateX(-50%);z-index:60;max-width:min(640px,calc(100vw - 32px));padding:12px 18px;border-radius:12px;font-weight:550;overflow-wrap:anywhere;background:#141a22;border:1px solid rgba(52,211,153,.4);color:var(--ok);box-shadow:0 20px 60px -15px rgba(0,0,0,.9);animation:in .25s ease}
#bk-toasts.bk-bad{border-color:rgba(251,113,133,.45);color:var(--bad)}
@media (max-width:640px){.bk-hero .bk-row .bk-btn{flex:1 1 auto;justify-content:center}.bk-runs thead{display:none}.bk-runs tr{display:grid;padding:10px 0;border-bottom:1px solid var(--line)}.bk-table td,.bk-table td:first-child,.bk-table td:last-child{border:0;padding:3px 16px}.bk-runs td.bk-num{text-align:left}.bk-pad,.bk-places{padding:16px}.bk-title{padding:14px 16px}}
@media (prefers-reduced-motion:reduce){.bk-busy-bar i{animation:none}}
CSS;
