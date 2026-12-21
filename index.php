<?php
/*
 * Greylisting manager for iRedAPD (iRedMail 1.8.x, MariaDB)
 * Login with the same global admin accounts as iRedAdmin.
 * Nginx restricts access to allowed networks.
 */
declare(strict_types=1);

$cfg = require '/etc/greylist-ui/config.php';
$secure   = $cfg['cookie_secure'] ?? true;
$VMAIL    = preg_replace('/[^a-z0-9_]/i', '', $cfg['vmail_db'] ?? 'vmail');
$STATE    = $cfg['state_dir'] ?? '/var/lib/greylist-ui';
const BASE = '/greylist/';
const SESSION_TTL = 8 * 3600;
const MAX_FAILS = 5;
const LOCK_SECONDS = 900;

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$db = new PDO(
    'mysql:host=' . $cfg['db_host'] . ';dbname=' . $cfg['db_name'] . ';charset=utf8mb4',
    $cfg['db_user'], $cfg['db_pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

/* ================= language ================= */

const L = [
'en' => [
  'app' => 'Greylisting', 'tab.rules' => 'Rules', 'tab.wl' => 'Exceptions', 'tab.domains' => 'SPF domains',
  'tab.rdns' => 'Reverse DNS', 'tab.pending' => 'Delayed mail',
  'intro.rules' => 'Turn greylisting on or off for selected recipients and senders. The more specific rule wins: an address beats a domain, a domain beats the whole server.',
  'intro.wl' => 'Mail from these IP addresses, networks and senders is accepted on the first attempt.',
  'intro.domains' => 'Servers listed in the SPF record of these domains are never greylisted. A cron job refreshes the addresses every hour.',
  'intro.rdns' => 'Applies to all incoming mail. <b>Block</b> rejects the message, <b>allow</b> skips the other iRedAPD checks. A name starting with a dot covers the whole domain.',
  'intro.pending' => 'The sending server has to retry. If you are waiting for an important message, add its IP to the exceptions and the next attempt goes through.',
  'g.on' => 'Greylisting is on', 'g.off' => 'Greylisting is off', 'g.none' => 'No server-wide rule',
  'g.on.sub' => 'Unknown servers must retry delivery.', 'g.off.sub' => 'Only the per-domain and per-address rules apply.',
  'g.switch.on' => 'Turn on for the whole server', 'g.switch.off' => 'Turn off for the whole server',
  'g.confirm' => 'Change the setting for the whole server?',
  'st.wl' => 'sender exceptions', 'st.domains' => 'trusted domains', 'st.spf' => 'addresses from SPF', 'st.pending' => 'delayed / passed',
  'f.recipient' => 'Recipient', 'f.sender' => 'Sender', 'f.greylisting' => 'Greylisting', 'f.comment' => 'Comment',
  'f.for' => 'For recipient', 'f.domain' => 'Domain', 'f.rdns' => 'Reverse name', 'f.action' => 'Action',
  'f.status' => 'Status', 'f.time' => 'Time', 'f.server' => 'Server', 'f.tries' => 'Attempts',
  'ph.recipient' => '@domain.com or user@domain.com', 'ph.anyone' => '@. = anyone', 'ph.optional' => 'optional',
  'ph.wlsender' => '192.0.2.10 · 2001:db8::/32 · @company.com', 'ph.all' => '@. = everyone',
  'o.off' => 'turn off', 'o.on' => 'turn on', 'o.block' => 'block', 'o.allow' => 'allow',
  'b.add' => 'Add', 'b.disable' => 'Disable', 'b.enable' => 'Enable', 'b.delete' => 'Delete', 'b.remove' => 'Remove',
  'b.allowip' => 'Allow IP', 'b.signin' => 'Sign in', 'b.signout' => 'Sign out',
  's.on' => 'on', 's.off' => 'off', 's.allow' => 'allow', 's.block' => 'block', 's.waiting' => 'waiting', 's.addrs' => '%d addresses',
  'hint.sender' => 'Sender:', 'hint.rest' => 'address, IP or network',
  'any' => 'anyone', 'type.domain' => 'domain', 'type.subdomain' => 'domain + subdomains', 'type.email' => 'address',
  'type.ip' => 'IP', 'type.cidr' => 'network', 'type.wildcard_ip' => 'IP wildcard',
  'e.rules' => 'No rules. The server-wide setting above applies.', 'e.wl' => 'No exceptions yet.',
  'e.domains' => 'No domains.', 'e.rdns' => 'No entries.', 'e.pending' => 'Nothing is being delayed right now.',
  'c.delete' => 'Delete this item?', 'c.domain' => 'Remove domain %s and its SPF addresses?', 'tip.waiting' => 'the cron job will add SPF addresses',
  'm.global.on' => 'Greylisting is on for the whole server.', 'm.global.off' => 'Greylisting is off for the whole server.',
  'm.saved' => 'Rule saved.', 'm.changed' => 'Rule changed.', 'm.deleted' => 'Deleted.',
  'm.wl.saved' => 'Exception saved: %s', 'm.dom.added' => 'Domain %s added. The cron job adds its SPF addresses within an hour.',
  'm.dom.removed' => 'Domain %s and its SPF addresses removed.', 'm.rdns.saved' => 'Entry saved.',
  'm.ip.allowed' => 'IP %s added to exceptions. The sender\'s next attempt goes through.',
  'err.form' => 'The form expired, please try again.', 'err.rcpt' => 'Recipient must be @., @domain.com, @.domain.com or an address.',
  'err.sender' => 'Invalid sender.', 'err.global' => 'Use the switch at the top for the server-wide setting.',
  'err.wlsender' => 'Sender must be an IP, a network (CIDR), an address or @domain.com.', 'err.domain' => 'Invalid domain.',
  'err.rdns' => 'Invalid name. Example: .dynamic.example.com', 'err.ip' => 'Invalid IP address.', 'err.action' => 'Unknown action.',
  'err.db' => 'Database error: %s',
  'login.title' => 'Sign in', 'login.sub' => 'Use your iRedAdmin global administrator account.',
  'login.user' => 'Email', 'login.pass' => 'Password', 'login.bad' => 'Wrong email or password, or the account is not a global administrator.',
  'login.locked' => 'Too many failed attempts. Try again in %d minutes.', 'login.out' => 'You have been signed out.',
  'login.expired' => 'Your session expired, please sign in again.',
  'date' => 'M j, H:i',
  'b.cancel' => 'Cancel', 'b.confirm' => 'Confirm', 'b.yesdelete' => 'Delete', 'c.title' => 'Are you sure?', 'c.title.global' => 'Server-wide setting',
  'search' => 'Search…', 'search.none' => 'Nothing matches your search.',
],
'cs' => [
  'app' => 'Greylisting', 'tab.rules' => 'Pravidla', 'tab.wl' => 'Výjimky', 'tab.domains' => 'Domény se SPF',
  'tab.rdns' => 'Reverzní DNS', 'tab.pending' => 'Zadržené zprávy',
  'intro.rules' => 'Zapnutí nebo vypnutí greylistingu pro vybrané příjemce a odesílatele. Konkrétnější pravidlo má přednost: adresa před doménou, doména před celým serverem.',
  'intro.wl' => 'Zprávy od těchto IP adres, sítí a odesílatelů projdou hned na první pokus.',
  'intro.domains' => 'Servery uvedené v SPF záznamu těchto domén greylisting nezdržuje. Adresy aktualizuje cron každou hodinu.',
  'intro.rdns' => 'Platí pro veškerou příchozí poštu. <b>Blokovat</b> zprávu odmítne, <b>povolit</b> ji pustí bez dalších kontrol iRedAPD. Jméno s tečkou na začátku platí pro celou doménu.',
  'intro.pending' => 'Odesílající server musí doručení zopakovat. Pokud čekáte důležitou zprávu, přidejte jeho IP do výjimek a další pokus projde hned.',
  'g.on' => 'Greylisting je zapnutý', 'g.off' => 'Greylisting je vypnutý', 'g.none' => 'Globální pravidlo chybí',
  'g.on.sub' => 'Neznámé servery musí doručení zopakovat.', 'g.off.sub' => 'Platí jen výjimky pro jednotlivé domény a adresy.',
  'g.switch.on' => 'Zapnout pro celý server', 'g.switch.off' => 'Vypnout pro celý server',
  'g.confirm' => 'Opravdu změnit nastavení pro celý server?',
  'st.wl' => 'výjimek pro odesílatele', 'st.domains' => 'důvěryhodných domén', 'st.spf' => 'adres ze SPF', 'st.pending' => 'zdržených / prošlých',
  'f.recipient' => 'Příjemce', 'f.sender' => 'Odesílatel', 'f.greylisting' => 'Greylisting', 'f.comment' => 'Poznámka',
  'f.for' => 'Pro příjemce', 'f.domain' => 'Doména', 'f.rdns' => 'Reverzní jméno', 'f.action' => 'Akce',
  'f.status' => 'Stav', 'f.time' => 'Čas', 'f.server' => 'Server', 'f.tries' => 'Pokusů',
  'ph.recipient' => '@domena.cz nebo user@domena.cz', 'ph.anyone' => '@. = kdokoli', 'ph.optional' => 'nepovinné',
  'ph.wlsender' => '192.0.2.10 · 2001:db8::/32 · @firma.cz', 'ph.all' => '@. = všechny',
  'o.off' => 'vypnout', 'o.on' => 'zapnout', 'o.block' => 'blokovat', 'o.allow' => 'povolit',
  'b.add' => 'Přidat', 'b.disable' => 'Vypnout', 'b.enable' => 'Zapnout', 'b.delete' => 'Smazat', 'b.remove' => 'Odebrat',
  'b.allowip' => 'Povolit IP', 'b.signin' => 'Přihlásit', 'b.signout' => 'Odhlásit',
  's.on' => 'zapnutý', 's.off' => 'vypnutý', 's.allow' => 'povolit', 's.block' => 'blokovat', 's.waiting' => 'čeká', 's.addrs' => '%d adres',
  'hint.sender' => 'Odesílatel:', 'hint.rest' => 'adresa, IP nebo síť',
  'any' => 'kdokoli', 'type.domain' => 'doména', 'type.subdomain' => 'doména a subdomény', 'type.email' => 'adresa',
  'type.ip' => 'IP', 'type.cidr' => 'síť', 'type.wildcard_ip' => 'IP se zástupným znakem',
  'e.rules' => 'Žádná pravidla. Platí globální nastavení nahoře.', 'e.wl' => 'Zatím žádné výjimky.',
  'e.domains' => 'Žádné domény.', 'e.rdns' => 'Žádné záznamy.', 'e.pending' => 'Nic se právě nezdržuje.',
  'c.delete' => 'Opravdu smazat?', 'c.domain' => 'Odebrat doménu %s i její adresy ze SPF?', 'tip.waiting' => 'adresy ze SPF doplní cron',
  'm.global.on' => 'Greylisting je zapnutý pro celý server.', 'm.global.off' => 'Greylisting je vypnutý pro celý server.',
  'm.saved' => 'Pravidlo uloženo.', 'm.changed' => 'Pravidlo změněno.', 'm.deleted' => 'Smazáno.',
  'm.wl.saved' => 'Výjimka uložena: %s', 'm.dom.added' => 'Doména %s přidána. Adresy z jejího SPF záznamu doplní cron nejpozději do hodiny.',
  'm.dom.removed' => 'Doména %s a její adresy ze SPF odebrány.', 'm.rdns.saved' => 'Záznam uložen.',
  'm.ip.allowed' => 'IP %s je ve výjimkách. Další pokus odesílatele projde hned.',
  'err.form' => 'Formulář vypršel, zkuste to znovu.', 'err.rcpt' => 'Příjemce musí být @., @domena.cz, @.domena.cz nebo adresa.',
  'err.sender' => 'Neplatný odesílatel.', 'err.global' => 'Globální nastavení měňte přepínačem nahoře.',
  'err.wlsender' => 'Odesílatel musí být IP, síť (CIDR), adresa nebo @domena.cz.', 'err.domain' => 'Neplatná doména.',
  'err.rdns' => 'Neplatné jméno. Příklad: .dynamic.example.com', 'err.ip' => 'Neplatná IP adresa.', 'err.action' => 'Neznámá akce.',
  'err.db' => 'Chyba databáze: %s',
  'login.title' => 'Přihlášení', 'login.sub' => 'Použijte účet globálního administrátora iRedAdminu.',
  'login.user' => 'E-mail', 'login.pass' => 'Heslo', 'login.bad' => 'Špatný e-mail nebo heslo, nebo účet není globální administrátor.',
  'login.locked' => 'Příliš mnoho neúspěšných pokusů. Zkuste to znovu za %d minut.', 'login.out' => 'Byli jste odhlášeni.',
  'login.expired' => 'Přihlášení vypršelo, přihlaste se znovu.',
  'date' => 'j. n. H:i',
  'b.cancel' => 'Zrušit', 'b.confirm' => 'Potvrdit', 'b.yesdelete' => 'Smazat', 'c.title' => 'Opravdu?', 'c.title.global' => 'Nastavení pro celý server',
  'search' => 'Hledat…', 'search.none' => 'Hledání nic nenašlo.',
],
];

$lang = ($_COOKIE['glui_lang'] ?? 'en') === 'cs' ? 'cs' : 'en';
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'cs'], true)) {
    setcookie('glui_lang', $_GET['lang'], ['expires' => time() + 31536000, 'path' => BASE, 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    $q = $_GET; unset($q['lang']);
    header('Location: ' . BASE . ($q ? '?' . http_build_query($q) : ''), true, 303);
    exit;
}
function t(string $k, ...$a): string { global $lang; $s = L[$lang][$k] ?? L['en'][$k] ?? $k; return $a ? sprintf($s, ...$a) : $s; }
function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/* ================= flash messages ================= */

$FLASH = [];
function flash(string $msg, bool $ok = true): void { global $FLASH; $FLASH[] = [$ok, $msg]; }
function cookie(string $name, string $value, int $expires, string $samesite = 'Strict'): void {
    global $secure;
    setcookie($name, $value, ['expires' => $expires, 'path' => BASE, 'secure' => $secure, 'httponly' => true, 'samesite' => $samesite]);
}
function redirect(string $q = ''): never {
    global $FLASH;
    if ($FLASH) cookie('glui_flash', base64_encode(json_encode($FLASH, JSON_UNESCAPED_UNICODE)), 0);
    header('Location: ' . BASE . ($q !== '' ? '?' . $q : ''), true, 303);
    exit;
}
$flashes = [];
if (isset($_COOKIE['glui_flash'])) {
    $f = json_decode((string)base64_decode((string)$_COOKIE['glui_flash'], true), true);
    if (is_array($f)) foreach ($f as $x) if (is_array($x) && count($x) === 2) $flashes[] = [(bool)$x[0], (string)$x[1]];
    cookie('glui_flash', '', 1);
}

/* ================= authentication (iRedAdmin accounts) ================= */

/* Same schemes as iRedAdmin libs/iredpwd.py */
function verify_password(string $hash, string $pw): bool {
    $u = strtoupper($hash);
    $body = fn(string $p) => substr($hash, strlen($p));
    $salted = function (string $b64, string $algo, int $len) use ($pw): bool {
        $raw = base64_decode($b64, true);
        if ($raw === false || strlen($raw) < $len) return false;
        return hash_equals(substr($raw, 0, $len), hash($algo, $pw . substr($raw, $len), true));
    };
    if (str_starts_with($u, '{PLAIN}'))     return hash_equals($body('{PLAIN}'), $pw);
    if (str_starts_with($u, '{SSHA512}'))   return $salted($body('{SSHA512}'), 'sha512', 64);
    if (str_starts_with($u, '{SHA512}'))    return $salted($body('{SHA512}'), 'sha512', 64);
    if (str_starts_with($u, '{SSHA256}'))   return $salted($body('{SSHA256}'), 'sha256', 32);
    if (str_starts_with($u, '{SHA256}'))    return $salted($body('{SHA256}'), 'sha256', 32);
    if (str_starts_with($u, '{SSHA}'))      return $salted($body('{SSHA}'), 'sha1', 20);
    if (str_starts_with($u, '{SHA}'))       return $salted($body('{SHA}'), 'sha1', 20);
    if (str_starts_with($u, '{PLAIN-MD5}')) return hash_equals($body('{PLAIN-MD5}'), md5($pw));
    foreach (['{CRYPT}', '{MD5}', '{MD5-CRYPT}', '{SHA256-CRYPT}', '{SHA512-CRYPT}', '{BLF-CRYPT}'] as $p) {
        if (str_starts_with($u, $p)) return crypt_ok($body($p), $pw);
    }
    if (str_starts_with($hash, '$')) return crypt_ok($hash, $pw);
    return false;
}
function crypt_ok(string $h, string $pw): bool {
    if (!str_starts_with($h, '$')) return false;
    if (str_starts_with($h, '$2b$')) $h = '$2y$' . substr($h, 4);
    $c = crypt($pw, $h);
    return strlen($c) > 13 && hash_equals($h, $c);
}

/* Global admin like iRedAdmin: separate admin with domain_admins ALL, or mailbox with isglobaladmin=1 */
function find_admin(PDO $db, string $user): ?array {
    global $VMAIL;
    $q = $db->prepare("SELECT a.password FROM `$VMAIL`.admin a
                        WHERE a.username = ? AND a.active = 1
                          AND EXISTS (SELECT 1 FROM `$VMAIL`.domain_admins d
                                       WHERE d.username = a.username AND d.domain = 'ALL' AND d.active = 1)
                       UNION ALL
                       SELECT m.password FROM `$VMAIL`.mailbox m
                        WHERE m.username = ? AND m.active = 1 AND m.isglobaladmin = 1
                       LIMIT 1");
    $q->execute([$user, $user]);
    $r = $q->fetch();
    return $r ?: null;
}

function auth_sig(string $user, int $exp, string $pwhash): string {
    global $cfg;
    return hash_hmac('sha256', "auth|$user|$exp|" . hash('sha256', $pwhash), $cfg['secret']);
}

function throttle_file(): ?string {
    global $STATE;
    if (!is_dir($STATE) || !is_writable($STATE)) return null;
    return $STATE . '/login-' . hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')) . '.json';
}
function throttle_state(): array {
    $f = throttle_file();
    if ($f === null || !is_file($f)) return ['n' => 0, 't' => 0];
    $s = json_decode((string)@file_get_contents($f), true);
    if (!is_array($s) || time() - (int)($s['t'] ?? 0) > LOCK_SECONDS) return ['n' => 0, 't' => 0];
    return ['n' => (int)$s['n'], 't' => (int)$s['t']];
}
function throttle_fail(): void {
    $f = throttle_file();
    if ($f === null) return;
    $s = throttle_state();
    @file_put_contents($f, json_encode(['n' => $s['n'] + 1, 't' => time()]), LOCK_EX);
}
function throttle_clear(): void { $f = throttle_file(); if ($f !== null) @unlink($f); }

$user = '';
$authExp = 0;
if (isset($_COOKIE['glui_auth'])) {
    $parts = explode('|', (string)base64_decode((string)$_COOKIE['glui_auth'], true));
    if (count($parts) === 3 && (int)$parts[1] > time()) {
        $acc = find_admin($db, $parts[0]);
        if ($acc && hash_equals(auth_sig($parts[0], (int)$parts[1], $acc['password']), $parts[2])) {
            $user = $parts[0];
            $authExp = (int)$parts[1];
        }
    }
}

$sameOrigin = ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') === 'same-origin';
$loginCsrf = hash_hmac('sha256', 'login|' . ($_SERVER['REMOTE_ADDR'] ?? ''), $cfg['secret']);
$csrf = hash_hmac('sha256', "csrf|$user|$authExp", $cfg['secret']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'login') {
    if (!$sameOrigin || !hash_equals($loginCsrf, (string)($_POST['csrf'] ?? ''))) { flash(t('err.form'), false); redirect(); }
    $st = throttle_state();
    if ($st['n'] >= MAX_FAILS) {
        flash(t('login.locked', (int)ceil((LOCK_SECONDS - (time() - $st['t'])) / 60)), false);
        redirect();
    }
    $u = strtolower(trim((string)($_POST['username'] ?? '')));
    $p = (string)($_POST['password'] ?? '');
    $acc = ($u !== '' && $p !== '' && strlen($p) < 1024) ? find_admin($db, $u) : null;
    if ($acc && verify_password((string)$acc['password'], $p)) {
        throttle_clear();
        $exp = time() + SESSION_TTL;
        cookie('glui_auth', base64_encode($u . '|' . $exp . '|' . auth_sig($u, $exp, $acc['password'])), 0, 'Lax');
        error_log("greylist-ui: login ok user=$u ip=" . ($_SERVER['REMOTE_ADDR'] ?? ''));
        redirect();
    }
    throttle_fail();
    usleep(random_int(400000, 900000));
    error_log("greylist-ui: login failed user=$u ip=" . ($_SERVER['REMOTE_ADDR'] ?? ''));
    flash(t('login.bad'), false);
    redirect();
}


/* ================= addresses ================= */

function is_domain(string $d): bool {
    return (bool)preg_match('/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9][a-z0-9-]{0,61}[a-z0-9]$/i', $d);
}
function is_cidr(string $s): bool {
    if (!preg_match('#^([0-9a-f:.]+)/(\d{1,3})$#i', $s, $m)) return false;
    if (filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) return (int)$m[2] <= 32;
    if (filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) return (int)$m[2] <= 128;
    return false;
}
/* Address type and priority as in iRedAPD (libs/__init__.py ACCOUNT_PRIORITIES) */
function addr_type(string $a): ?string {
    if ($a === '@.') return 'catchall';
    if (str_starts_with($a, '@.')) return is_domain(substr($a, 2)) ? 'subdomain' : null;
    if (str_starts_with($a, '@'))  return is_domain(substr($a, 1)) ? 'domain' : null;
    if (filter_var($a, FILTER_VALIDATE_IP)) return 'ip';
    if (is_cidr($a)) return 'cidr';
    if (preg_match('/^(\d{1,3}\.){1,3}\*$/', $a)) return 'wildcard_ip';
    if (filter_var($a, FILTER_VALIDATE_EMAIL) && is_domain(substr(strrchr($a, '@'), 1))) return 'email';
    return null;
}
const PRIO = ['email' => 100, 'ip' => 80, 'wildcard_ip' => 70, 'cidr' => 70, 'domain' => 60, 'subdomain' => 50, 'catchall' => 0];
const RCPT_TYPES = ['catchall', 'domain', 'subdomain', 'email'];
const TABS = ['rules', 'wl', 'domains', 'rdns', 'pending'];
const ICON = [
    'shield' => '<svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.6-3.4 8.4-8 9-4.6-.6-8-4.4-8-9V6l8-3z"/></svg>',
    'rules'  => '<svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h10M4 18h6"/><circle cx="18" cy="12" r="2"/><circle cx="14" cy="18" r="2"/></svg>',
    'wl'     => '<svg viewBox="0 0 24 24"><path d="M5 12l4 4L19 6"/></svg>',
    'domains'=> '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 3.7 5.7 3.7 9s-1.2 6.3-3.7 9c-2.5-2.7-3.7-5.7-3.7-9S9.5 5.7 12 3z"/></svg>',
    'rdns'   => '<svg viewBox="0 0 24 24"><path d="M4 7h16v4H4zM4 13h16v4H4z"/><path d="M8 9h.01M8 15h.01"/></svg>',
    'pending'=> '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    'trash'  => '<svg viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>',
    'plus'   => '<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>',
    'out'    => '<svg viewBox="0 0 24 24"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg>',
    'search' => '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>',
    'alert'  => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>',
];
function norm(string $s): string { return strtolower(trim($s)); }
function describe(string $a): string {
    $tp = addr_type($a);
    if ($tp === 'catchall') return '<span class="any">' . h(t('any')) . '</span>';
    return '<span class="addr">' . h($a) . '</span><span class="type">' . h(t('type.' . ($tp ?? 'email'))) . '</span>';
}

/* ================= actions ================= */

if ($user === '') {
    if (isset($_COOKIE['glui_auth'])) { cookie('glui_auth', '', 1, 'Lax'); if (!$flashes) $flashes[] = [false, t('login.expired')]; }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') redirect();
    render_login($flashes);
    exit;
}


$tab = $_GET['tab'] ?? 'rules';
if (!in_array($tab, TABS, true)) $tab = 'rules';

function fail(string $tab, string $msg): never { flash($msg, false); redirect('tab=' . rawurlencode($tab)); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = (string)($_POST['tab'] ?? 'rules');
    if (!in_array($back, TABS, true)) $back = 'rules';
    if (!$sameOrigin || !hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) fail($back, t('err.form'));
    $act = (string)($_POST['act'] ?? '');
    $id  = (int)($_POST['id'] ?? 0);
    $comment = mb_substr(trim((string)($_POST['comment'] ?? '')), 0, 255);

    if ($act === 'logout') {
        cookie('glui_auth', '', 1, 'Lax');
        flash(t('login.out'));
        redirect();
    }

    try {
        switch ($act) {
        case 'global':
            $on = ($_POST['on'] ?? '') === '1' ? 1 : 0;
            $db->prepare("INSERT INTO greylisting (account, priority, sender, sender_priority, active)
                          VALUES ('@.', 0, '@.', 0, ?) ON DUPLICATE KEY UPDATE active = VALUES(active)")->execute([$on]);
            flash(t($on ? 'm.global.on' : 'm.global.off'));
            break;
        case 'rule_add':
            $rcpt = norm((string)($_POST['account'] ?? '')) ?: '@.';
            $snd  = norm((string)($_POST['sender'] ?? '')) ?: '@.';
            $rt = addr_type($rcpt); $st = addr_type($snd);
            if (!in_array($rt, RCPT_TYPES, true)) fail($back, t('err.rcpt'));
            if ($st === null) fail($back, t('err.sender'));
            if ($rcpt === '@.' && $snd === '@.') fail($back, t('err.global'));
            $active = ($_POST['active'] ?? '0') === '1' ? 1 : 0;
            $db->prepare("INSERT INTO greylisting (account, priority, sender, sender_priority, comment, active)
                          VALUES (?, ?, ?, ?, ?, ?)
                          ON DUPLICATE KEY UPDATE priority = VALUES(priority), sender_priority = VALUES(sender_priority),
                                                  comment = VALUES(comment), active = VALUES(active)")
               ->execute([$rcpt, PRIO[$rt], $snd, PRIO[$st], $comment, $active]);
            flash(t('m.saved'));
            break;
        case 'rule_toggle':
            $db->prepare("UPDATE greylisting SET active = 1 - active WHERE id = ? AND NOT (account = '@.' AND sender = '@.')")->execute([$id]);
            flash(t('m.changed'));
            break;
        case 'rule_del':
            $db->prepare("DELETE FROM greylisting WHERE id = ? AND NOT (account = '@.' AND sender = '@.')")->execute([$id]);
            flash(t('m.deleted'));
            break;
        case 'wl_add':
            $rcpt = norm((string)($_POST['account'] ?? '')) ?: '@.';
            $snd  = norm((string)($_POST['sender'] ?? ''));
            if (!in_array(addr_type($rcpt), RCPT_TYPES, true)) fail($back, t('err.rcpt'));
            if ($snd === '' || addr_type($snd) === null || addr_type($snd) === 'catchall') fail($back, t('err.wlsender'));
            $db->prepare("INSERT INTO greylisting_whitelists (account, sender, comment) VALUES (?, ?, ?)
                          ON DUPLICATE KEY UPDATE comment = VALUES(comment)")->execute([$rcpt, $snd, $comment]);
            flash(t('m.wl.saved', $snd));
            break;
        case 'wl_del':
            $db->prepare("DELETE FROM greylisting_whitelists WHERE id = ?")->execute([$id]);
            flash(t('m.deleted'));
            break;
        case 'dom_add':
            $d = ltrim(norm((string)($_POST['domain'] ?? '')), '@');
            if (!is_domain($d)) fail($back, t('err.domain'));
            $db->prepare("INSERT IGNORE INTO greylisting_whitelist_domains (domain) VALUES (?)")->execute([$d]);
            flash(t('m.dom.added', $d));
            break;
        case 'dom_del':
            $d = norm((string)($_POST['domain'] ?? ''));
            if (!is_domain($d)) fail($back, t('err.domain'));
            $db->beginTransaction();
            $db->prepare("DELETE FROM greylisting_whitelist_domains WHERE domain = ?")->execute([$d]);
            $db->prepare("DELETE FROM greylisting_whitelist_domain_spf WHERE comment = ?")->execute(['AUTO-UPDATE: ' . $d]);
            $db->commit();
            flash(t('m.dom.removed', $d));
            break;
        case 'rdns_add':
            $r = norm((string)($_POST['rdns'] ?? ''));
            $wb = ($_POST['wb'] ?? '') === 'W' ? 'W' : 'B';
            if (!preg_match('/^\.?([a-z0-9-]+\.)+[a-z0-9-]+$/', $r)) fail($back, t('err.rdns'));
            $db->prepare("INSERT INTO wblist_rdns (rdns, wb) VALUES (?, ?) ON DUPLICATE KEY UPDATE wb = VALUES(wb)")->execute([$r, $wb]);
            flash(t('m.rdns.saved'));
            break;
        case 'rdns_del':
            $db->prepare("DELETE FROM wblist_rdns WHERE id = ?")->execute([$id]);
            flash(t('m.deleted'));
            break;
        case 'pending_wl':
            $ip = trim((string)($_POST['ip'] ?? ''));
            if (!filter_var($ip, FILTER_VALIDATE_IP)) fail($back, t('err.ip'));
            $db->prepare("INSERT INTO greylisting_whitelists (account, sender, comment) VALUES ('@.', ?, ?)
                          ON DUPLICATE KEY UPDATE comment = VALUES(comment)")->execute([$ip, $comment !== '' ? $comment : 'web']);
            $db->prepare("UPDATE greylisting_tracking SET passed = 1 WHERE client_address = ?")->execute([$ip]);
            flash(t('m.ip.allowed', $ip));
            break;
        default:
            fail($back, t('err.action'));
        }
        error_log("greylist-ui: user=$user action=$act");
    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('greylist-ui: ' . $e->getMessage());
        fail($back, t('err.db', $e->getMessage()));
    }
    redirect('tab=' . rawurlencode($back));
}

/* ================= data ================= */

$global = $db->query("SELECT active FROM greylisting WHERE account = '@.' AND sender = '@.'")->fetchColumn();
$global = $global === false ? null : (int)$global;
$stats = $db->query("SELECT
    (SELECT COUNT(*) FROM greylisting WHERE NOT (account='@.' AND sender='@.')) AS rules,
    (SELECT COUNT(*) FROM greylisting_whitelists) AS wl,
    (SELECT COUNT(*) FROM greylisting_whitelist_domains) AS domains,
    (SELECT COUNT(*) FROM greylisting_whitelist_domain_spf) AS spf,
    (SELECT COUNT(*) FROM wblist_rdns) AS rdns,
    (SELECT COUNT(*) FROM greylisting_tracking WHERE passed = 0) AS pending,
    (SELECT COUNT(*) FROM greylisting_tracking WHERE passed = 1) AS passed")->fetch();

function form_open(string $tab, string $act, string $extra = ''): string {
    global $csrf;
    return '<form method="post" action="' . BASE . '" ' . $extra . '>'
         . '<input type="hidden" name="csrf" value="' . h($csrf) . '">'
         . '<input type="hidden" name="tab" value="' . h($tab) . '">'
         . '<input type="hidden" name="act" value="' . h($act) . '">';
}
function del_button(string $tab, string $act, array $fields, ?string $confirm = null): string {
    $s = form_open($tab, $act, 'class="inline" data-confirm="' . h($confirm ?? t('c.delete')) . '" data-title="' . h(t('c.title')) . '" data-ok="' . h(t('b.yesdelete')) . '" data-danger="1"');
    foreach ($fields as $k => $v) $s .= '<input type="hidden" name="' . h($k) . '" value="' . h((string)$v) . '">';
    return $s . '<button class="icon-btn danger" title="' . h(t('b.delete')) . '" aria-label="' . h(t('b.delete')) . '">' . ICON['trash'] . '</button></form>';
}
function search_bar(int $total): string {
    if ($total === 0) return '';
    return '<div class="search">' . ICON['search'] . '<input type="search" data-filter placeholder="' . h(t('search')) . '" autocomplete="off" spellcheck="false">'
         . '<span class="sc" data-total="' . $total . '">' . $total . '</span><kbd>/</kbd></div>'
         . '<div class="empty nomatch" hidden>' . ICON['search'] . '<br>' . h(t('search.none')) . '</div>';
}
function lang_switch(string $q = ''): string {
    global $lang;
    $out = '<div class="lang">';
    foreach (['en' => 'EN', 'cs' => 'CZ'] as $k => $l) {
        $href = BASE . '?' . ($q !== '' ? $q . '&' : '') . 'lang=' . $k;
        $out .= '<a href="' . h($href) . '" class="' . ($k === $lang ? 'on' : '') . '">' . $l . '</a>';
    }
    return $out . '</div>';
}

/* ================= views ================= */

function page_head(string $title): void {
    global $lang; ?><!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<title><?= h($title) ?> · <?= h(t('app')) ?></title>
<style>
:root{
  --bg:#0a0c10; --bg2:#0f1218; --panel:#13171f; --panel2:#181d27; --line:#222936; --line2:#2c3544;
  --text:#e7eaf0; --soft:#aab3c2; --mute:#6f7a8c;
  --acc:#8b7cff; --acc2:#5eead4; --ok:#34d399; --bad:#fb7185; --warn:#fbbf24;
  --r:14px; --mono:ui-monospace,"JetBrains Mono","SF Mono",Menlo,Consolas,monospace;
}
*{box-sizing:border-box}
[hidden]{display:none!important}
html,body{margin:0;background:var(--bg);color:var(--text)}
body{font:14.5px/1.55 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased;
  background:radial-gradient(900px 500px at 85% -10%,rgba(139,124,255,.13),transparent 60%),radial-gradient(700px 400px at -10% 110%,rgba(94,234,212,.07),transparent 60%),var(--bg);min-height:100vh}
svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:none}
.app{display:grid;grid-template-columns:248px 1fr;min-height:100vh}
aside{border-right:1px solid var(--line);background:linear-gradient(180deg,rgba(19,23,31,.85),rgba(10,12,16,.6));padding:22px 14px;position:sticky;top:0;height:100vh;display:flex;flex-direction:column;gap:22px}
.brand{display:flex;align-items:center;gap:11px;padding:0 8px}
.logo{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;background:linear-gradient(135deg,var(--acc),var(--acc2));color:#0a0c10;box-shadow:0 6px 24px -6px rgba(139,124,255,.6)}
.logo svg{width:20px;height:20px;stroke-width:2.2}
.brand b{display:block;font-size:15px;letter-spacing:.2px}.brand small{color:var(--mute);font-size:12px}
nav{display:flex;flex-direction:column;gap:2px}
nav a{display:flex;align-items:center;gap:11px;padding:9px 11px;border-radius:10px;color:var(--soft);text-decoration:none;font-weight:500;transition:.15s}
nav a:hover{background:var(--panel2);color:var(--text)}
nav a.on{background:linear-gradient(90deg,rgba(139,124,255,.18),rgba(139,124,255,.04));color:#fff;box-shadow:inset 2px 0 0 var(--acc)}
nav a.on svg{color:var(--acc)}
nav .count{margin-left:auto;font-size:11.5px;color:var(--mute);background:var(--bg2);border:1px solid var(--line);border-radius:20px;padding:0 8px;font-variant-numeric:tabular-nums}
nav a.on .count{color:var(--soft)}
nav .count.hot{color:var(--warn);border-color:rgba(251,191,36,.35)}
.side-foot{margin-top:auto;padding:0 4px;color:var(--mute);font-size:12px}

main{padding:34px 40px 60px;max-width:1180px;width:100%}
.top{margin-bottom:22px}
h1{font-size:26px;letter-spacing:-.4px;margin:0;font-weight:650}
.top p{margin:5px 0 0;color:var(--soft);max-width:640px}
.hero{display:flex;align-items:center;gap:18px;padding:18px 22px;border-radius:var(--r);border:1px solid var(--line);background:linear-gradient(135deg,var(--panel),var(--panel2));margin-bottom:18px;position:relative;overflow:hidden}
.hero:before{content:"";position:absolute;inset:0;background:radial-gradient(400px 120px at 0% 50%,var(--glow),transparent 70%);pointer-events:none}
.hero.on{--glow:rgba(52,211,153,.14)}.hero.off{--glow:rgba(251,113,133,.14)}
.pulse{width:12px;height:12px;border-radius:50%;background:var(--c);box-shadow:0 0 0 0 var(--c);animation:p 2.4s infinite;flex:none}
.hero.on .pulse{--c:var(--ok)}.hero.off .pulse{--c:var(--bad);animation:none}
@keyframes p{0%{box-shadow:0 0 0 0 rgba(52,211,153,.55)}70%{box-shadow:0 0 0 10px rgba(52,211,153,0)}100%{box-shadow:0 0 0 0 rgba(52,211,153,0)}}
.hero .t{font-weight:600;font-size:15.5px}.hero .s{color:var(--soft);font-size:13px}
.hero form{margin-left:auto}
.switch{position:relative;width:52px;height:30px;border-radius:30px;border:1px solid var(--line2);background:var(--bg2);cursor:pointer;padding:0;transition:.2s}
.switch:after{content:"";position:absolute;top:3px;left:3px;width:22px;height:22px;border-radius:50%;background:var(--mute);transition:.2s}
.switch.on{background:rgba(52,211,153,.2);border-color:rgba(52,211,153,.5)}
.switch.on:after{left:25px;background:var(--ok);box-shadow:0 0 12px rgba(52,211,153,.6)}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:26px}
.stat{padding:14px 16px;border-radius:12px;background:var(--panel);border:1px solid var(--line)}
.stat .n{font-size:22px;font-weight:650;font-variant-numeric:tabular-nums;letter-spacing:-.3px}
.stat .l{color:var(--mute);font-size:12.5px}
.card{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);margin-bottom:18px;overflow:hidden}
.card-h{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;border-bottom:1px solid var(--line)}
.card-h h2{font-size:15px;margin:0;font-weight:600}
.card-h span{color:var(--mute);font-size:12.5px}
.add{padding:16px 20px;background:var(--bg2);border-bottom:1px solid var(--line);display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.add .f{display:flex;flex-direction:column;gap:5px;flex:1 1 170px}
.add .f.sm{flex:0 1 150px}
.add label{font-size:11.5px;color:var(--mute);text-transform:uppercase;letter-spacing:.6px;font-weight:600}
input,select{font:inherit;color:var(--text);background:var(--panel);border:1px solid var(--line2);border-radius:9px;padding:8px 11px;outline:none;transition:.15s;width:100%}
input::placeholder{color:#4f596a}
input:focus,select:focus{border-color:var(--acc);box-shadow:0 0 0 3px rgba(139,124,255,.18)}
select{appearance:none;background-image:linear-gradient(45deg,transparent 50%,var(--mute) 50%),linear-gradient(135deg,var(--mute) 50%,transparent 50%);background-position:calc(100% - 16px) 52%,calc(100% - 11px) 52%;background-size:5px 5px;background-repeat:no-repeat;padding-right:30px}
.btn{display:inline-flex;align-items:center;gap:7px;font:inherit;font-weight:600;border:0;border-radius:9px;padding:9px 16px;cursor:pointer;color:#0a0c10;background:linear-gradient(135deg,#a194ff,var(--acc));box-shadow:0 6px 20px -8px rgba(139,124,255,.8);transition:.15s;white-space:nowrap}
.btn:hover{filter:brightness(1.1);transform:translateY(-1px)}
.btn svg{width:16px;height:16px;stroke-width:2.4}
.hint{padding:10px 20px 14px;color:var(--mute);font-size:12.5px;background:var(--bg2);border-bottom:1px solid var(--line);margin-top:-1px}
.hint code{font-family:var(--mono);font-size:12px;color:var(--soft);background:var(--panel);border:1px solid var(--line);border-radius:5px;padding:0 5px}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:11.5px;text-transform:uppercase;letter-spacing:.6px;color:var(--mute);font-weight:600;padding:11px 20px;border-bottom:1px solid var(--line)}
td{padding:12px 20px;border-bottom:1px solid var(--line);vertical-align:middle}
tr:last-child td{border-bottom:0}
tbody tr{transition:background .12s}
tbody tr:hover{background:rgba(255,255,255,.02)}
td.r,th.r{text-align:right}
td.act{text-align:right;white-space:nowrap;width:1%}
.addr{font-family:var(--mono);font-size:13px;color:var(--text)}
.type{margin-left:8px;font-size:11px;color:var(--mute);border:1px solid var(--line2);border-radius:20px;padding:1px 7px}
.any{color:var(--soft);font-style:italic}
.note{color:var(--soft);font-size:13px}
.num{font-variant-numeric:tabular-nums;font-family:var(--mono);font-size:13px}
.badge{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;border-radius:20px;padding:3px 10px}
.badge:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.badge.on{color:var(--ok);background:rgba(52,211,153,.1)}
.badge.off{color:var(--bad);background:rgba(251,113,133,.1)}
.badge.wait{color:var(--warn);background:rgba(251,191,36,.1)}
.icon-btn{display:inline-grid;place-items:center;width:32px;height:32px;border-radius:8px;border:1px solid transparent;background:transparent;color:var(--mute);cursor:pointer;transition:.15s;vertical-align:middle}
.icon-btn:hover{background:var(--panel2);border-color:var(--line2);color:var(--text)}
.icon-btn.danger:hover{color:var(--bad);border-color:rgba(251,113,133,.35);background:rgba(251,113,133,.08)}
.icon-btn svg{width:16px;height:16px}
.ghost{font:inherit;font-size:13px;font-weight:600;border:1px solid var(--line2);background:transparent;color:var(--soft);border-radius:8px;padding:5px 11px;cursor:pointer;transition:.15s}
.ghost:hover{color:var(--text);border-color:var(--acc);background:rgba(139,124,255,.08)}
form.inline{display:inline}
.empty{padding:38px 20px;text-align:center;color:var(--mute)}
.empty svg{width:28px;height:28px;margin-bottom:8px;opacity:.6}
.toast{display:flex;align-items:center;gap:10px;padding:11px 15px;border-radius:11px;margin-bottom:14px;font-weight:500;border:1px solid;animation:in .3s ease}
.toast.ok{color:var(--ok);background:rgba(52,211,153,.07);border-color:rgba(52,211,153,.25)}
.toast.bad{color:var(--bad);background:rgba(251,113,133,.07);border-color:rgba(251,113,133,.25)}
@keyframes in{from{opacity:0;transform:translateY(-6px)}}
.toast.ok{animation:in .3s ease,out .5s ease 6s forwards}
@keyframes out{to{opacity:0;height:0;padding:0 15px;margin:0;border-width:0}}
.time{color:var(--soft);font-family:var(--mono);font-size:12.5px;white-space:nowrap}
.domains{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:0;background:var(--panel)}
.dom{display:flex;align-items:center;gap:10px;padding:12px 10px 12px 18px;background:var(--panel);box-shadow:inset -1px -1px 0 var(--line);transition:.12s}
.dom:hover{background:var(--panel2)}
.dom .d{font-family:var(--mono);font-size:13px;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis}
.dom .c{font-size:11.5px;color:var(--mute);font-variant-numeric:tabular-nums}
.dom .c.w{color:var(--warn)}
.dom form{opacity:0;transition:.12s}.dom:hover form{opacity:1}
@media (max-width:900px){.app{grid-template-columns:1fr}aside{position:static;height:auto;border-right:0;border-bottom:1px solid var(--line)}nav{flex-direction:row;flex-wrap:wrap}.side-foot{display:none}main{padding:22px 18px}.stats{grid-template-columns:repeat(2,1fr)}.dom form{opacity:1}}

.lang{display:inline-flex;border:1px solid var(--line2);border-radius:8px;overflow:hidden;font-size:12px;font-weight:600}
.lang a{padding:4px 9px;color:var(--mute);text-decoration:none;transition:.15s}
.lang a:hover{color:var(--text)}
.lang a.on{background:rgba(139,124,255,.18);color:#fff}
.side-foot{display:flex;flex-direction:column;gap:12px}
.who{display:flex;align-items:center;gap:10px;padding:10px;border:1px solid var(--line);border-radius:11px;background:var(--bg2)}
.avatar{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;font-weight:700;font-size:13px;color:#0a0c10;background:linear-gradient(135deg,var(--acc2),var(--acc));flex:none}
.who .u{font-size:12.5px;color:var(--soft);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;min-width:0}
.who form{margin:0}
.side-row{display:flex;align-items:center;justify-content:space-between;color:var(--mute);font-size:12px;padding:0 2px}
.login-wrap{min-height:100vh;display:grid;place-items:center;padding:24px}
.login{width:100%;max-width:400px;background:linear-gradient(180deg,var(--panel),var(--bg2));border:1px solid var(--line);border-radius:18px;padding:34px 32px 30px;box-shadow:0 30px 80px -30px rgba(0,0,0,.8),0 0 0 1px rgba(139,124,255,.04)}
.login .logo{width:46px;height:46px;border-radius:13px;margin-bottom:18px}
.login .logo svg{width:24px;height:24px}
.login h1{font-size:22px;margin:0 0 6px}
.login p.sub{color:var(--soft);margin:0 0 24px;font-size:13.5px}
.login .fld{display:flex;flex-direction:column;gap:6px;margin-bottom:14px}
.login label{font-size:11.5px;color:var(--mute);text-transform:uppercase;letter-spacing:.6px;font-weight:600}
.login input{padding:11px 13px}
.login .btn{width:100%;justify-content:center;padding:11px;margin-top:8px}
.login-foot{display:flex;justify-content:space-between;align-items:center;margin-top:22px;color:var(--mute);font-size:12px}

.search{display:flex;align-items:center;gap:10px;padding:10px 20px;border-bottom:1px solid var(--line);background:var(--panel)}
.search svg{color:var(--mute);width:17px;height:17px}
.search input{border:0;background:transparent;padding:6px 0;box-shadow:none!important;font-size:14px}
.search input::-webkit-search-cancel-button{filter:invert(.6)}
.search .sc{font-size:12px;color:var(--mute);font-variant-numeric:tabular-nums;white-space:nowrap}
.search kbd{font-family:var(--mono);font-size:11px;color:var(--mute);border:1px solid var(--line2);border-radius:5px;padding:0 6px;line-height:18px}
.search:focus-within{background:var(--panel2)}
.search:focus-within kbd{display:none}
mark{background:rgba(139,124,255,.32);color:#fff;border-radius:3px;padding:0 1px}

.modal{border:1px solid var(--line2);border-radius:16px;background:linear-gradient(180deg,var(--panel2),var(--panel));color:var(--text);padding:0;width:min(420px,calc(100vw - 32px));box-shadow:0 30px 90px -20px rgba(0,0,0,.9)}
.modal::backdrop{background:rgba(5,6,9,.62);backdrop-filter:blur(4px)}
.modal[open]{animation:pop .16s ease-out}
.modal[open]::backdrop{animation:fade .16s ease-out}
@keyframes pop{from{opacity:0;transform:translateY(8px) scale(.98)}}
@keyframes fade{from{opacity:0}}
.modal form{padding:24px 24px 20px}
.m-ico{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;margin-bottom:14px;color:var(--acc);background:rgba(139,124,255,.14)}
.modal.danger .m-ico{color:var(--bad);background:rgba(251,113,133,.12)}
.m-ico svg{width:21px;height:21px}
.modal h3{margin:0 0 6px;font-size:17px;font-weight:650}
.modal p{margin:0 0 22px;color:var(--soft);line-height:1.5;overflow-wrap:anywhere}
.m-btns{display:flex;justify-content:flex-end;gap:10px}
.m-btns .ghost{padding:9px 16px;font-size:14px}
.modal.danger .m-ok{background:linear-gradient(135deg,#fb8aa0,var(--bad));box-shadow:0 6px 20px -8px rgba(251,113,133,.8)}
</style>
</head>
<body>
<?php }

function toasts(array $flashes): void {
    foreach ($flashes as [$ok, $msg]) {
        echo '<div class="toast ' . ($ok ? 'ok' : 'bad') . '">' . ($ok ? ICON['wl'] : ICON['alert']) . h($msg) . '</div>';
    }
}

function render_login(array $flashes): void {
    global $loginCsrf;
    page_head(t('login.title')); ?>
<div class="login-wrap"><div class="login">
  <div class="logo"><?= ICON['shield'] ?></div>
  <h1><?= h(t('app')) ?></h1>
  <p class="sub"><?= h(t('login.sub')) ?></p>
  <?php toasts($flashes); ?>
  <form method="post" action="<?= BASE ?>" autocomplete="on">
    <input type="hidden" name="act" value="login">
    <input type="hidden" name="csrf" value="<?= h($loginCsrf) ?>">
    <div class="fld"><label for="u"><?= h(t('login.user')) ?></label><input id="u" name="username" type="email" autocomplete="username" required autofocus placeholder="postmaster@<?= h(preg_replace('/^[^.]+\./', '', (string)gethostname())) ?>"></div>
    <div class="fld"><label for="p"><?= h(t('login.pass')) ?></label><input id="p" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn"><?= h(t('b.signin')) ?></button>
  </form>
  <div class="login-foot"><span><?= h((string)gethostname()) ?></span><?= lang_switch() ?></div>
</div></div>
</body></html>
<?php }

page_head(t('tab.' . $tab));
$cnt = ['rules' => $stats['rules'], 'wl' => $stats['wl'], 'domains' => $stats['domains'], 'rdns' => $stats['rdns'], 'pending' => $stats['pending']];
?>
<div class="app">
<aside>
  <div class="brand"><div class="logo"><?= ICON['shield'] ?></div><div><b><?= h(t('app')) ?></b><small><?= h((string)gethostname()) ?></small></div></div>
  <nav>
  <?php foreach (TABS as $k): ?>
    <a href="<?= BASE ?>?tab=<?= h($k) ?>" class="<?= $k === $tab ? 'on' : '' ?>"><?= ICON[$k] ?><?= h(t('tab.' . $k)) ?><span class="count<?= $k === 'pending' && $cnt[$k] > 0 ? ' hot' : '' ?>"><?= (int)$cnt[$k] ?></span></a>
  <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <div class="side-row"><span>iRedAPD</span><?= lang_switch('tab=' . $tab) ?></div>
    <div class="who"><span class="avatar"><?= h(strtoupper(substr($user, 0, 1))) ?></span><span class="u" title="<?= h($user) ?>"><?= h($user) ?></span>
      <?= form_open($tab, 'logout') ?><button class="icon-btn" title="<?= h(t('b.signout')) ?>" aria-label="<?= h(t('b.signout')) ?>"><?= ICON['out'] ?></button></form></div>
  </div>
</aside>
<main>
<div class="top"><div><h1><?= h(t('tab.' . $tab)) ?></h1><p><?= t('intro.' . $tab) ?></p></div></div>
<?php toasts($flashes); ?>

<div class="hero <?= $global === 1 ? 'on' : 'off' ?>">
  <span class="pulse"></span>
  <div>
    <div class="t"><?= h(t($global === 1 ? 'g.on' : ($global === 0 ? 'g.off' : 'g.none'))) ?></div>
    <div class="s"><?= h(t($global === 1 ? 'g.on.sub' : 'g.off.sub')) ?></div>
  </div>
  <?= form_open($tab, 'global', 'data-confirm="' . h(t('g.confirm')) . '" data-title="' . h(t('c.title.global')) . '" data-ok="' . h(t('b.confirm')) . '"') ?>
    <input type="hidden" name="on" value="<?= $global === 1 ? '0' : '1' ?>">
    <button class="switch <?= $global === 1 ? 'on' : '' ?>" title="<?= h(t($global === 1 ? 'g.switch.off' : 'g.switch.on')) ?>" aria-label="<?= h(t($global === 1 ? 'g.switch.off' : 'g.switch.on')) ?>"></button>
  </form>
</div>

<div class="stats">
  <div class="stat"><div class="n"><?= (int)$stats['wl'] ?></div><div class="l"><?= h(t('st.wl')) ?></div></div>
  <div class="stat"><div class="n"><?= (int)$stats['domains'] ?></div><div class="l"><?= h(t('st.domains')) ?></div></div>
  <div class="stat"><div class="n"><?= number_format((int)$stats['spf'], 0, ',', ' ') ?></div><div class="l"><?= h(t('st.spf')) ?></div></div>
  <div class="stat"><div class="n"><?= (int)$stats['pending'] ?> <span style="font-size:14px;color:var(--mute);font-weight:500">/ <?= (int)$stats['passed'] ?></span></div><div class="l"><?= h(t('st.pending')) ?></div></div>
</div>

<?php if ($tab === 'rules'):
    $rows = $db->query("SELECT * FROM greylisting WHERE NOT (account = '@.' AND sender = '@.') ORDER BY priority DESC, sender_priority DESC, account, sender")->fetchAll(); ?>
<div class="card">
  <?= form_open($tab, 'rule_add', 'class="add"') ?>
    <div class="f"><label><?= h(t('f.recipient')) ?></label><input name="account" placeholder="<?= h(t('ph.recipient')) ?>" required></div>
    <div class="f"><label><?= h(t('f.sender')) ?></label><input name="sender" value="@." placeholder="<?= h(t('ph.anyone')) ?>"></div>
    <div class="f sm"><label><?= h(t('f.greylisting')) ?></label><select name="active"><option value="0"><?= h(t('o.off')) ?></option><option value="1"><?= h(t('o.on')) ?></option></select></div>
    <div class="f"><label><?= h(t('f.comment')) ?></label><input name="comment" maxlength="255" placeholder="<?= h(t('ph.optional')) ?>"></div>
    <button class="btn"><?= ICON['plus'] ?><?= h(t('b.add')) ?></button>
  </form>
  <div class="hint"><?= h(t('hint.sender')) ?> <code>@.</code> <code>@domain.com</code> <code>@.domain.com</code> <?= h(t('hint.rest')) ?> <code>192.0.2.0/24</code></div>
  <?= search_bar(count($rows)) ?>
  <?php if ($rows): ?>
  <table><thead><tr><th><?= h(t('f.recipient')) ?></th><th><?= h(t('f.sender')) ?></th><th><?= h(t('f.status')) ?></th><th><?= h(t('f.comment')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= describe($r['account']) ?></td><td><?= describe($r['sender']) ?></td>
      <td><span class="badge <?= $r['active'] ? 'on' : 'off' ?>"><?= h(t($r['active'] ? 's.on' : 's.off')) ?></span></td>
      <td class="note"><?= h($r['comment']) ?></td>
      <td class="act"><?= form_open($tab, 'rule_toggle', 'class="inline"') ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="ghost"><?= h(t($r['active'] ? 'b.disable' : 'b.enable')) ?></button></form>
        <?= del_button($tab, 'rule_del', ['id' => $r['id']]) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php else: ?><div class="empty"><?= ICON['rules'] ?><br><?= h(t('e.rules')) ?></div><?php endif; ?>
</div>

<?php elseif ($tab === 'wl'):
    $rows = $db->query("SELECT * FROM greylisting_whitelists ORDER BY account, sender")->fetchAll(); ?>
<div class="card">
  <?= form_open($tab, 'wl_add', 'class="add"') ?>
    <div class="f"><label><?= h(t('f.sender')) ?></label><input name="sender" placeholder="<?= h(t('ph.wlsender')) ?>" required></div>
    <div class="f sm"><label><?= h(t('f.for')) ?></label><input name="account" value="@." placeholder="<?= h(t('ph.all')) ?>"></div>
    <div class="f"><label><?= h(t('f.comment')) ?></label><input name="comment" maxlength="255" placeholder="<?= h(t('ph.optional')) ?>"></div>
    <button class="btn"><?= ICON['plus'] ?><?= h(t('b.add')) ?></button>
  </form>
  <?= search_bar(count($rows)) ?>
  <?php if ($rows): ?>
  <table><thead><tr><th><?= h(t('f.sender')) ?></th><th><?= h(t('f.for')) ?></th><th><?= h(t('f.comment')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= describe($r['sender']) ?></td><td><?= describe($r['account']) ?></td><td class="note"><?= h($r['comment']) ?></td>
      <td class="act"><?= del_button($tab, 'wl_del', ['id' => $r['id']]) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php else: ?><div class="empty"><?= ICON['wl'] ?><br><?= h(t('e.wl')) ?></div><?php endif; ?>
</div>

<?php elseif ($tab === 'domains'):
    $rows = $db->query("SELECT d.id, d.domain, COUNT(s.id) AS n
                          FROM greylisting_whitelist_domains d
                          LEFT JOIN greylisting_whitelist_domain_spf s ON s.comment = CONCAT('AUTO-UPDATE: ', d.domain)
                         GROUP BY d.id, d.domain ORDER BY d.domain")->fetchAll(); ?>
<div class="card">
  <?= form_open($tab, 'dom_add', 'class="add"') ?>
    <div class="f"><label><?= h(t('f.domain')) ?></label><input name="domain" placeholder="example.com" required></div>
    <button class="btn"><?= ICON['plus'] ?><?= h(t('b.add')) ?></button>
  </form>
  <?= search_bar(count($rows)) ?>
  <?php if ($rows): ?>
  <div class="domains">
  <?php foreach ($rows as $r): ?>
    <div class="dom"><span class="d" title="<?= h($r['domain'] . ($r['n'] ? '' : ' (' . t('tip.waiting') . ')')) ?>"><?= h($r['domain']) ?></span>
      <span class="c<?= $r['n'] ? '' : ' w' ?>"><?= h($r['n'] ? t('s.addrs', (int)$r['n']) : t('s.waiting')) ?></span>
      <?= del_button($tab, 'dom_del', ['domain' => $r['domain']], t('c.domain', $r['domain'])) ?></div>
  <?php endforeach; ?>
  </div>
  <?php else: ?><div class="empty"><?= ICON['domains'] ?><br><?= h(t('e.domains')) ?></div><?php endif; ?>
</div>

<?php elseif ($tab === 'rdns'):
    $rows = $db->query("SELECT * FROM wblist_rdns ORDER BY wb, rdns")->fetchAll(); ?>
<div class="card">
  <?= form_open($tab, 'rdns_add', 'class="add"') ?>
    <div class="f"><label><?= h(t('f.rdns')) ?></label><input name="rdns" placeholder=".dynamic.example.com" required></div>
    <div class="f sm"><label><?= h(t('f.action')) ?></label><select name="wb"><option value="B"><?= h(t('o.block')) ?></option><option value="W"><?= h(t('o.allow')) ?></option></select></div>
    <button class="btn"><?= ICON['plus'] ?><?= h(t('b.add')) ?></button>
  </form>
  <?= search_bar(count($rows)) ?>
  <?php if ($rows): ?>
  <table><thead><tr><th><?= h(t('f.rdns')) ?></th><th><?= h(t('f.action')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><span class="addr"><?= h($r['rdns']) ?></span></td>
      <td><span class="badge <?= $r['wb'] === 'W' ? 'on' : 'off' ?>"><?= h(t($r['wb'] === 'W' ? 's.allow' : 's.block')) ?></span></td>
      <td class="act"><?= del_button($tab, 'rdns_del', ['id' => $r['id']]) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php else: ?><div class="empty"><?= ICON['rdns'] ?><br><?= h(t('e.rdns')) ?></div><?php endif; ?>
</div>

<?php elseif ($tab === 'pending'):
    $rows = $db->query("SELECT client_address, sender, recipient, init_time, blocked_count
                          FROM greylisting_tracking WHERE passed = 0
                         ORDER BY init_time DESC LIMIT 200")->fetchAll(); ?>
<div class="card">
  <?= search_bar(count($rows)) ?>
  <?php if ($rows): ?>
  <table><thead><tr><th><?= h(t('f.time')) ?></th><th><?= h(t('f.server')) ?></th><th><?= h(t('f.sender')) ?></th><th><?= h(t('f.recipient')) ?></th><th class="r"><?= h(t('f.tries')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td class="time"><?= h(date(t('date'), (int)$r['init_time'])) ?></td>
      <td><span class="addr"><?= h($r['client_address']) ?></span></td>
      <td class="note"><?= h($r['sender']) ?></td><td class="note"><?= h($r['recipient']) ?></td>
      <td class="r num"><?= (int)$r['blocked_count'] ?></td>
      <td class="act"><?= form_open($tab, 'pending_wl', 'class="inline"') ?>
        <input type="hidden" name="ip" value="<?= h($r['client_address']) ?>">
        <input type="hidden" name="comment" value="<?= h('web: ' . $r['sender']) ?>">
        <button class="ghost"><?= h(t('b.allowip')) ?></button></form></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php else: ?><div class="empty"><?= ICON['pending'] ?><br><?= h(t('e.pending')) ?></div><?php endif; ?>
</div>
<?php endif; ?>
</main>
</div>
<dialog class="modal" id="modal">
  <form method="dialog">
    <div class="m-ico"></div>
    <h3 id="m-title"></h3>
    <p id="m-text"></p>
    <div class="m-btns"><button value="cancel" class="ghost m-cancel"><?= h(t('b.cancel')) ?></button><button value="ok" class="btn m-ok" id="m-ok"></button></div>
  </form>
</dialog>
<script>
(function () {
  function esc(s) { return s.replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
  document.querySelectorAll('[data-filter]').forEach(function (inp) {
    var card = inp.closest('.card');
    var items = Array.prototype.slice.call(card.querySelectorAll('tbody tr, .dom'));
    var cells = items.map(function (it) { return Array.prototype.slice.call(it.querySelectorAll('.addr, .any, .note, .d, .time, .badge')); });
    cells.forEach(function (cs) { cs.forEach(function (c) { c.dataset.raw = c.textContent; }); });
    var sc = card.querySelector('.sc'), none = card.querySelector('.nomatch'), total = sc.dataset.total;
    var table = card.querySelector('table, .domains');
    function run() {
      var q = inp.value.trim().toLowerCase(), shown = 0;
      items.forEach(function (it, i) {
        var hit = !q || it.textContent.toLowerCase().indexOf(q) !== -1;
        it.hidden = !hit; if (hit) shown++;
        cells[i].forEach(function (c) {
          var raw = c.dataset.raw;
          if (!q) { c.textContent = raw; return; }
          var k = raw.toLowerCase().indexOf(q);
          c.innerHTML = k === -1 ? esc(raw) : esc(raw.slice(0, k)) + '<mark>' + esc(raw.slice(k, k + q.length)) + '</mark>' + esc(raw.slice(k + q.length));
        });
      });
      sc.textContent = q ? shown + ' / ' + total : total;
      none.hidden = shown !== 0;
      if (table) table.hidden = shown === 0;
    }
    inp.addEventListener('input', run);
    inp.addEventListener('keydown', function (e) { if (e.key === 'Escape') { inp.value = ''; run(); inp.blur(); } });
  });

  var modal = document.getElementById('modal'), pendingForm = null;
  var icoTrash = <?= json_encode(ICON['trash']) ?>, icoAlert = <?= json_encode(ICON['alert']) ?>;
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (f.dataset.ok_) return;
      e.preventDefault();
      if (!modal || !modal.showModal) { if (window.confirm(f.dataset.confirm)) { f.dataset.ok_ = 1; f.submit(); } return; }
      pendingForm = f;
      var danger = f.dataset.danger === '1';
      modal.classList.toggle('danger', danger);
      modal.querySelector('.m-ico').innerHTML = danger ? icoTrash : icoAlert;
      document.getElementById('m-title').textContent = f.dataset.title || '';
      document.getElementById('m-text').textContent = f.dataset.confirm;
      document.getElementById('m-ok').textContent = f.dataset.ok || 'OK';
      modal.returnValue = '';
      modal.showModal();
      modal.querySelector(danger ? '.m-cancel' : '.m-ok').focus();
    });
  });
  if (modal) {
    modal.addEventListener('close', function () {
      if (modal.returnValue === 'ok' && pendingForm) { pendingForm.dataset.ok_ = 1; pendingForm.submit(); }
      pendingForm = null;
    });
    modal.addEventListener('click', function (e) { if (e.target === modal) modal.close('cancel'); });
  }
  document.addEventListener('keydown', function (e) {
    var a = document.activeElement;
    if (e.key === '/' && !(a && /INPUT|SELECT|TEXTAREA/.test(a.tagName))) {
      var f = document.querySelector('[data-filter]'); if (f) { e.preventDefault(); f.focus(); }
    }
  });
})();
</script>
</body>
</html>
