<?php
/*
 * iRedMailu-greylist-ui: greylisting manager for iRedAPD (iRedMail 1.8.x, MariaDB)
 * Login with the same global admin accounts as iRedAdmin.
 * Nginx restricts access to allowed networks.
 */
declare(strict_types=1);

// Read by install.sh, greylist-ui-update and tools/build-release.sh; keep it on one line.
const APP_VERSION = '1.3.0';

// Show times in the server's own time zone (php.ini often says UTC).
if (true) {
    $lt = @readlink('/etc/localtime');
    if ($lt && preg_match('~zoneinfo/(.+)$~', $lt, $m) && in_array($m[1], timezone_identifiers_list(), true)) date_default_timezone_set($m[1]);
    elseif (is_readable('/etc/timezone') && in_array($tz = trim((string)file_get_contents('/etc/timezone')), timezone_identifiers_list(), true)) date_default_timezone_set($tz);
}

$cfg = require '/etc/greylist-ui/config.php';
$secure   = $cfg['cookie_secure'] ?? true;
$VMAIL    = preg_replace('/[^a-z0-9_]/i', '', $cfg['vmail_db'] ?? 'vmail');
$STATE    = $cfg['state_dir'] ?? '/var/lib/greylist-ui';
const BASE = '/greylist/';
const SESSION_TTL = 8 * 3600;
const MAX_FAILS = 5;
const LOCK_SECONDS = 900;
const UPDATE_URL = 'https://raw.githubusercontent.com/falco81/iRedMailu-greylist-ui/main/release';
const UPDATE_OUT = '/var/lib/greylist-ui-update';   // written by the root updater, read only for PHP

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; connect-src 'self'; img-src data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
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
  'tab.rdns' => 'Reverse DNS', 'tab.pending' => 'Delayed mail', 'tab.settings' => 'Settings',
  'intro.settings' => 'Application version, signed online updates and the update location.',
  'u.title' => 'Software update', 'u.installed' => 'Installed version', 'u.checked' => 'Last check', 'u.never' => 'never',
  'b.check' => 'Check for updates', 'b.install' => 'Install %s', 'b.save' => 'Save', 'b.default' => 'Restore default',
  'u.current' => 'Up to date', 'u.current.sub' => 'Version %s is the newest one at the update location.',
  'u.unknown' => 'Not checked yet', 'u.unknown.sub' => 'Check for updates to see the available versions.',
  'u.avail' => 'Version %s is available', 'u.avail.sub' => 'You have version %s. Your settings are kept, and the previous version is restored if the installation fails.',
  'u.versions' => 'Available versions', 'u.newest' => 'newest', 'u.nonotes' => 'No release notes.',
  'u.confirm' => 'Install version %s now? The page reloads when it is done. Mail delivery is not affected.', 'u.confirm.title' => 'Install update',
  'u.busy' => 'Working…', 'u.s.queued' => 'Waiting for the updater to start.', 'u.s.checking' => 'Reading the list of versions and checking its signature.',
  'u.s.downloading' => 'Downloading the package.', 'u.s.verifying' => 'Checking the signature of the package and of every file in it.',
  'u.s.installing' => 'Installing. Do not restart the server.',
  'u.done' => 'Version %s is installed', 'u.done.sub' => 'The update finished successfully.',
  'u.failed.check' => 'The check failed', 'u.failed.update' => 'The update failed',
  'u.e.network' => 'The update location cannot be reached, or the file does not exist. Check the address below and the server\'s internet access.',
  'u.e.signature' => 'The signature is not valid, so nothing was installed. If the release keys were replaced, upgrade once from the command line: bash install.sh --upgrade',
  'u.e.notfound' => 'This version is no longer offered at the update location.', 'u.e.notnewer' => 'This version is not newer than the installed one.',
  'u.e.package' => 'The package is damaged, so nothing was installed.', 'u.e.install' => 'The installer failed and the previous files were restored. See the log for details.',
  'u.e.url' => 'The update location is not a valid https:// address.', 'u.e.stale' => 'The update did not finish. See: journalctl -u greylist-ui-update',
  'u.e.dead' => 'The updater did not start. Check it on the server: systemctl status greylist-ui-update.path', 'u.e.other' => 'Unexpected error.',
  'u.log' => 'Log', 'u.signed' => 'Every download must carry a valid signature of the release key stored on this server.',
  'u.url' => 'Update location', 'u.url.hint' => 'Address of the folder with index.json and the packages. A link to a folder on github.com works too.',
  'm.url.saved' => 'Update location saved.', 'm.url.default' => 'The default update location is set.',
  'err.url' => 'The update location must be an https:// address without a query string.', 'err.busy' => 'Another check or update is running.',
  'err.version' => 'This version is not available.', 'err.state' => 'Cannot write to %s.', 'dateonly' => 'M j, Y',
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
  'm.spf.now' => 'SPF of %s resolved: %d addresses added to the whitelist, %d already listed.',
  's.zero' => 'details', 'leg.own' => 'own addresses', 'leg.zero' => '0 own addresses',
  'leg.text' => 'A domain with 0 own addresses is usually already covered by another domain (shared providers such as Google or Microsoft), or it waits for the next cron run at %s. Click a domain to see its live SPF analysis.',
  'ds.ok' => 'Whitelisted', 'ds.ok.sub' => 'Its servers skip greylisting. %d addresses are stored for this domain.',
  'ds.covered' => 'Covered by other domains', 'ds.covered.sub' => 'All its servers are already whitelisted under %s. The cron job stores each address only once, so this domain keeps 0 addresses of its own. Nothing to do.',
  'ds.pending' => 'Waiting for the cron job', 'ds.pending.sub' => '%d addresses are not whitelisted yet. The next run is at %s, in %d min. You can also resolve it now.',
  'ds.none' => 'Nothing to whitelist', 'ds.none.sub' => 'The domain has no SPF record and no usable MX hosts, so mail from it is greylisted as usual. Consider an exception instead.',
  'ds.partial' => '%d of %d addresses are not whitelisted yet. They are added at the next cron run at %s.',
  'd.eyebrow' => 'Trusted SPF domain', 'd.record' => 'SPF record', 'd.nospf' => 'No SPF record. The cron job whitelists the domain\'s MX hosts instead.',
  'd.tree' => 'How it resolves', 'd.addresses' => 'Whitelisted addresses', 'd.stored' => 'Stored under', 'd.notyet' => 'not yet',
  'd.this' => 'this domain', 'd.dup' => 'already counted', 'd.unsupported' => 'ignored by iRedAPD', 'd.all' => 'policy',
  'd.modifier' => 'modifier', 'd.noips' => 'no addresses', 'd.queries' => '%d DNS lookups, live from this server',
  'd.limited' => 'Stopped after %d DNS lookups; some addresses may be missing.', 'd.ips' => '%d entries',
  'b.resolve' => 'Resolve now', 'b.close' => 'Close',
  'v.waiting' => 'Waiting', 'v.passed' => 'Passed', 'e.passed' => 'No sender has passed greylisting yet.',
  'p.eyebrow' => 'Delayed message', 'p.eyebrow.passed' => 'Passed greylisting',
  'p.st.wait' => 'Retry not accepted yet', 'p.st.wait.sub' => 'Retries until %s are rejected again. %d min left.',
  'p.st.ready' => 'Next retry will be accepted', 'p.st.ready.sub' => 'The waiting time ended at %s. The message arrives with the sender\'s next retry, usually within minutes.',
  'p.st.expired' => 'Expired', 'p.st.expired.sub' => 'The sender did not retry in time. A new attempt starts greylisting again.',
  'p.st.passed' => 'Passed', 'p.st.passed.sub' => 'Mail from this server to this recipient is accepted without delay until %s.',
  'p.first' => 'First attempt', 'p.allowed' => 'Retry accepted from', 'p.expires' => 'Record expires', 'p.now' => 'now',
  'p.attempts' => 'Rejected attempts', 'p.server' => 'Sending server', 'p.nordns' => 'no reverse DNS', 'p.from' => 'From', 'p.to' => 'To',
  'p.others' => 'Other delayed messages from this server', 'p.why' => 'Why was it delayed?', 'p.actions' => 'Let it through',
  'p.c.exc' => 'Sender exceptions', 'p.c.exc.no' => 'No exception matches this server, sender or recipient.', 'p.c.exc.yes' => 'Now matches the exception %s, so the next retry passes.',
  'p.c.spfwl' => 'Trusted SPF domains', 'p.c.spfwl.no' => 'This server is not listed under any trusted domain.', 'p.c.spfwl.yes' => 'This server is now whitelisted via %s.',
  'p.c.spf' => 'Sender\'s SPF record', 'p.c.spf.none' => '%s has no SPF record, so iRedAPD cannot verify its servers.',
  'p.c.spf.no' => 'The SPF record of %s does not list this server.', 'p.c.spf.yes' => 'The SPF record of %s lists this server, so the next retry bypasses greylisting.',
  'p.c.spf.bounce' => 'The sender address is empty (a bounce or delivery report).',
  'p.c.trusted' => 'Trusted domain list', 'p.c.trusted.no' => '%s is not a trusted domain.', 'p.c.trusted.yes' => '%s is a trusted domain.',
  'b.allow.ip' => 'Allow this server', 'p.hint.ip' => 'Only %s skips greylisting, for all senders.',
  'b.allow.domain' => 'Allow sender domain', 'p.hint.domain' => 'Every server sending as @%s skips greylisting. Sender addresses can be forged, so use this for partners you know.',
  'b.trust.domain' => 'Trust its SPF', 'p.hint.trust' => 'Servers in the SPF record of %s skip greylisting, and the list updates every hour.',
  'p.wl.comment' => 'from delayed mail',
  'p.st.cleared' => 'Whitelisted now', 'p.st.cleared.sub' => 'This server is on a whitelist now, so the sender\'s next retry is accepted right away.',
  'p.c.trusted.soon' => '%s is a trusted domain and this server belongs to it, but the cron job has not stored it yet. Next run at %s, or use Resolve now in the domain details.',
  'p.c.trusted.miss' => '%s is a trusted domain, but this server is not in its SPF record.',
  'l.wait' => 'Waiting %d min', 'l.ready' => 'Retry accepted', 'l.expired' => 'Expired', 'l.passed' => 'Passed',
  'd.net' => 'network', 'd.addr' => 'address', 'd.ip1' => '1 entry',
  'p.hint.trust.mx' => '%s has no SPF record, but this server is one of its MX hosts. Trusting the domain whitelists its MX hosts right away.',
  'search' => 'Search…', 'search.none' => 'Nothing matches your search.',
],
'cs' => [
  'app' => 'Greylisting', 'tab.rules' => 'Pravidla', 'tab.wl' => 'Výjimky', 'tab.domains' => 'Domény se SPF',
  'tab.rdns' => 'Reverzní DNS', 'tab.pending' => 'Zadržené zprávy', 'tab.settings' => 'Nastavení',
  'intro.settings' => 'Verze aplikace, podepsané online aktualizace a jejich umístění.',
  'u.title' => 'Aktualizace aplikace', 'u.installed' => 'Nainstalovaná verze', 'u.checked' => 'Poslední kontrola', 'u.never' => 'nikdy',
  'b.check' => 'Zkontrolovat aktualizace', 'b.install' => 'Nainstalovat %s', 'b.save' => 'Uložit', 'b.default' => 'Obnovit výchozí',
  'u.current' => 'Aplikace je aktuální', 'u.current.sub' => 'Verze %s je na umístění aktualizací nejnovější.',
  'u.unknown' => 'Zatím nezkontrolováno', 'u.unknown.sub' => 'Dostupné verze se zobrazí po kontrole aktualizací.',
  'u.avail' => 'Je dostupná verze %s', 'u.avail.sub' => 'Máte verzi %s. Nastavení zůstane zachováno a při neúspěšné instalaci se obnoví předchozí verze.',
  'u.versions' => 'Dostupné verze', 'u.newest' => 'nejnovější', 'u.nonotes' => 'Bez poznámek k vydání.',
  'u.confirm' => 'Nainstalovat verzi %s? Po dokončení se stránka znovu načte. Doručování pošty to neovlivní.', 'u.confirm.title' => 'Instalace aktualizace',
  'u.busy' => 'Probíhá…', 'u.s.queued' => 'Čeká se na spuštění aktualizační služby.', 'u.s.checking' => 'Načítá se seznam verzí a ověřuje se jeho podpis.',
  'u.s.downloading' => 'Stahuje se balíček.', 'u.s.verifying' => 'Ověřuje se podpis balíčku a všech souborů v něm.',
  'u.s.installing' => 'Probíhá instalace. Nerestartujte server.',
  'u.done' => 'Verze %s je nainstalovaná', 'u.done.sub' => 'Aktualizace proběhla úspěšně.',
  'u.failed.check' => 'Kontrola se nezdařila', 'u.failed.update' => 'Aktualizace se nezdařila',
  'u.e.network' => 'Umístění aktualizací není dostupné nebo soubor neexistuje. Zkontrolujte adresu níže a přístup serveru k internetu.',
  'u.e.signature' => 'Podpis není platný, proto se nic nenainstalovalo. Pokud byly vyměněny klíče pro podpis vydání, proveďte jednou upgrade z příkazové řádky: bash install.sh --upgrade',
  'u.e.notfound' => 'Tato verze už na umístění aktualizací není.', 'u.e.notnewer' => 'Tato verze není novější než nainstalovaná.',
  'u.e.package' => 'Balíček je poškozený, proto se nic nenainstalovalo.', 'u.e.install' => 'Instalace selhala a předchozí soubory byly obnoveny. Podrobnosti jsou v logu.',
  'u.e.url' => 'Umístění aktualizací není platná adresa https://.', 'u.e.stale' => 'Aktualizace se nedokončila. Podrobnosti: journalctl -u greylist-ui-update',
  'u.e.dead' => 'Aktualizační služba se nespustila. Zkontrolujte ji na serveru: systemctl status greylist-ui-update.path', 'u.e.other' => 'Neočekávaná chyba.',
  'u.log' => 'Log', 'u.signed' => 'Každý stažený soubor musí mít platný podpis klíčem uloženým na tomto serveru.',
  'u.url' => 'Umístění aktualizací', 'u.url.hint' => 'Adresa složky se souborem index.json a balíčky. Funguje i odkaz na složku na github.com.',
  'm.url.saved' => 'Umístění aktualizací uloženo.', 'm.url.default' => 'Je nastaveno výchozí umístění aktualizací.',
  'err.url' => 'Umístění aktualizací musí být adresa https:// bez parametrů.', 'err.busy' => 'Jiná kontrola nebo aktualizace už běží.',
  'err.version' => 'Tato verze není dostupná.', 'err.state' => 'Nelze zapisovat do %s.', 'dateonly' => 'j. n. Y',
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
  'm.spf.now' => 'SPF domény %s načteno: %d adres přidáno do whitelistu, %d už tam bylo.',
  's.zero' => 'podrobnosti', 'leg.own' => 'vlastní adresy', 'leg.zero' => '0 vlastních adres',
  'leg.text' => 'Doména s 0 vlastními adresami je obvykle pokrytá jinou doménou (sdílení poskytovatelé jako Google nebo Microsoft), nebo čeká na další běh cronu v %s. Kliknutím na doménu zobrazíte živou analýzu SPF.',
  'ds.ok' => 'Ve whitelistu', 'ds.ok.sub' => 'Její servery greylisting nezdržuje. Pro doménu je uloženo %d adres.',
  'ds.covered' => 'Pokrytá jinými doménami', 'ds.covered.sub' => 'Všechny její servery už jsou ve whitelistu pod %s. Cron ukládá každou adresu jen jednou, proto má tato doména 0 vlastních adres. Není potřeba nic dělat.',
  'ds.pending' => 'Čeká na cron', 'ds.pending.sub' => '%d adres ještě není ve whitelistu. Další běh je v %s, za %d min. Můžete je načíst i hned.',
  'ds.none' => 'Není co přidat', 'ds.none.sub' => 'Doména nemá SPF záznam ani použitelné MX servery, takže její poštu greylisting zdržuje jako obvykle. Zvažte raději výjimku.',
  'ds.partial' => '%d z %d adres ještě není ve whitelistu. Přidá je další běh cronu v %s.',
  'd.eyebrow' => 'Důvěryhodná doména', 'd.record' => 'SPF záznam', 'd.nospf' => 'Doména nemá SPF záznam. Cron místo něj přidává její MX servery.',
  'd.tree' => 'Jak se záznam rozkládá', 'd.addresses' => 'Adresy ve whitelistu', 'd.stored' => 'Uloženo pod', 'd.notyet' => 'zatím ne',
  'd.this' => 'tato doména', 'd.dup' => 'už započteno', 'd.unsupported' => 'iRedAPD ignoruje', 'd.all' => 'pravidlo',
  'd.modifier' => 'modifikátor', 'd.noips' => 'žádné adresy', 'd.queries' => '%d DNS dotazů, živě z tohoto serveru',
  'd.limited' => 'Zastaveno po %d DNS dotazech, některé adresy mohou chybět.', 'd.ips' => '%d položek',
  'b.resolve' => 'Načíst hned', 'b.close' => 'Zavřít',
  'v.waiting' => 'Čekají', 'v.passed' => 'Prošly', 'e.passed' => 'Greylistingem zatím žádný odesílatel neprošel.',
  'p.eyebrow' => 'Zadržená zpráva', 'p.eyebrow.passed' => 'Prošla greylistingem',
  'p.st.wait' => 'Opakování se ještě nepřijme', 'p.st.wait.sub' => 'Pokusy do %s se znovu odmítnou. Zbývá %d min.',
  'p.st.ready' => 'Další pokus projde', 'p.st.ready.sub' => 'Čekací doba skončila v %s. Zpráva dorazí s dalším pokusem odesílatele, obvykle během několika minut.',
  'p.st.expired' => 'Vypršelo', 'p.st.expired.sub' => 'Odesílatel to včas nezkusil znovu. Nový pokus spustí greylisting od začátku.',
  'p.st.passed' => 'Prošla', 'p.st.passed.sub' => 'Pošta z tohoto serveru tomuto příjemci prochází bez zdržení do %s.',
  'p.first' => 'První pokus', 'p.allowed' => 'Opakování přijato od', 'p.expires' => 'Záznam vyprší', 'p.now' => 'teď',
  'p.attempts' => 'Odmítnuté pokusy', 'p.server' => 'Odesílající server', 'p.nordns' => 'bez reverzního DNS', 'p.from' => 'Od', 'p.to' => 'Komu',
  'p.others' => 'Další zadržené zprávy z tohoto serveru', 'p.why' => 'Proč byla zdržena?', 'p.actions' => 'Pustit dál',
  'p.c.exc' => 'Výjimky', 'p.c.exc.no' => 'Na tento server, odesílatele ani příjemce se nevztahuje žádná výjimka.', 'p.c.exc.yes' => 'Teď platí výjimka %s, další pokus projde.',
  'p.c.spfwl' => 'Důvěryhodné domény', 'p.c.spfwl.no' => 'Server není ve whitelistu žádné důvěryhodné domény.', 'p.c.spfwl.yes' => 'Server je teď ve whitelistu přes doménu %s.',
  'p.c.spf' => 'SPF odesílatele', 'p.c.spf.none' => '%s nemá SPF záznam, iRedAPD tedy nemůže ověřit její servery.',
  'p.c.spf.no' => 'SPF záznam domény %s tento server neuvádí.', 'p.c.spf.yes' => 'SPF záznam domény %s tento server uvádí, další pokus greylisting obejde.',
  'p.c.spf.bounce' => 'Adresa odesílatele je prázdná (vrácená zpráva nebo doručenka).',
  'p.c.trusted' => 'Seznam důvěryhodných domén', 'p.c.trusted.no' => '%s není mezi důvěryhodnými doménami.', 'p.c.trusted.yes' => '%s je mezi důvěryhodnými doménami.',
  'b.allow.ip' => 'Povolit tento server', 'p.hint.ip' => 'Greylisting přeskočí jen %s, pro všechny odesílatele.',
  'b.allow.domain' => 'Povolit doménu odesílatele', 'p.hint.domain' => 'Greylisting přeskočí každý server, který posílá jako @%s. Adresu odesílatele lze podvrhnout, proto to používejte pro známé partnery.',
  'b.trust.domain' => 'Důvěřovat jejímu SPF', 'p.hint.trust' => 'Servery ze SPF záznamu domény %s greylisting přeskočí a seznam se každou hodinu aktualizuje.',
  'p.wl.comment' => 'ze zadržených zpráv',
  'p.st.cleared' => 'Už je ve whitelistu', 'p.st.cleared.sub' => 'Server je teď na whitelistu, takže další pokus odesílatele projde hned.',
  'p.c.trusted.soon' => '%s je důvěryhodná doména a tento server k ní patří, cron ho ale ještě neuložil. Další běh v %s, nebo použijte Načíst hned v detailu domény.',
  'p.c.trusted.miss' => '%s je důvěryhodná doména, ale tento server v jejím SPF záznamu není.',
  'l.wait' => 'Čeká %d min', 'l.ready' => 'Další pokus projde', 'l.expired' => 'Vypršelo', 'l.passed' => 'Prošla',
  'd.net' => 'síť', 'd.addr' => 'adresa', 'd.ip1' => '1 položka', 'd.ips24' => '%d položky',
  'p.hint.trust.mx' => '%s nemá SPF záznam, ale tento server je jedním z jejích MX. Přidání domény její MX servery hned zařadí do whitelistu.',
  'search' => 'Hledat…', 'search.none' => 'Hledání nic nenašlo.',
],
];

require_once __DIR__ . '/backup.php';
$lang = ($_COOKIE['glui_lang'] ?? 'en') === 'cs' ? 'cs' : 'en';
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'cs'], true)) {
    setcookie('glui_lang', $_GET['lang'], ['expires' => time() + 31536000, 'path' => BASE, 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    $q = $_GET; unset($q['lang']);
    header('Location: ' . BASE . ($q ? '?' . http_build_query($q) : ''), true, 303);
    exit;
}
function t(string $k, ...$a): string { global $lang; $s = L[$lang][$k] ?? LM[$lang][$k] ?? LB[$lang][$k] ?? L['en'][$k] ?? LM['en'][$k] ?? LB['en'][$k] ?? $k; return $a ? sprintf($s, ...$a) : $s; }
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
        backup_login($u, $p);   // the backup service checks the password by itself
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
const NAV = ['nav.mail' => ['mail', 'queue', 'log'], 'nav.grey' => ['rules', 'wl', 'domains', 'rdns', 'pending'], 'nav.sys' => ['backups', 'settings']];
const TABS = ['mail', 'queue', 'log', 'rules', 'wl', 'domains', 'rdns', 'pending', 'backups', 'settings'];
const MAIL_TABS = ['mail', 'queue', 'log'];
const ICON = [
    'shield' => '<svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.6-3.4 8.4-8 9-4.6-.6-8-4.4-8-9V6l8-3z"/></svg>',
    'rules'  => '<svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h10M4 18h6"/><circle cx="18" cy="12" r="2"/><circle cx="14" cy="18" r="2"/></svg>',
    'wl'     => '<svg viewBox="0 0 24 24"><path d="M5 12l4 4L19 6"/></svg>',
    'domains'=> '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 3.7 5.7 3.7 9s-1.2 6.3-3.7 9c-2.5-2.7-3.7-5.7-3.7-9S9.5 5.7 12 3z"/></svg>',
    'rdns'   => '<svg viewBox="0 0 24 24"><path d="M4 7h16v4H4zM4 13h16v4H4z"/><path d="M8 9h.01M8 15h.01"/></svg>',
    'pending'=> '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    'settings'=> '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.2 2.2M16.2 16.2l2.2 2.2M18.4 5.6l-2.2 2.2M7.8 16.2l-2.2 2.2"/></svg>',
    'download'=> '<svg viewBox="0 0 24 24"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>',
    'trash'  => '<svg viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>',
    'plus'   => '<svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>',
    'out'    => '<svg viewBox="0 0 24 24"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg>',
    'search' => '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>',
    'alert'  => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>',
    'x'      => '<svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    'info'   => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>',
    'link'   => '<svg viewBox="0 0 24 24"><path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/></svg>',
    'refresh'=> '<svg viewBox="0 0 24 24"><path d="M20 11a8 8 0 00-14.9-3M4 4v4h4M4 13a8 8 0 0014.9 3M20 20v-4h-4"/></svg>',
    'server' => '<svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="7" rx="2"/><rect x="4" y="13" width="16" height="7" rx="2"/><path d="M8 7.5h.01M8 16.5h.01"/></svg>',
    'send'   => '<svg viewBox="0 0 24 24"><path d="M4 12l16-8-6 16-2-6-8-2z"/></svg>',
    'backups'=> '<svg viewBox="0 0 24 24"><path d="M3 4h18v5H3zM5 9v11h14V9M10 13h4"/></svg>',
    'chev'   => '<svg viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg>',
];
require __DIR__ . '/mail.php';
function norm(string $s): string { return strtolower(trim($s)); }
function describe(string $a): string {
    $tp = addr_type($a);
    if ($tp === 'catchall') return '<span class="any">' . h(t('any')) . '</span>';
    return '<span class="addr">' . h($a) . '</span><span class="type">' . h(t('type.' . ($tp ?? 'email'))) . '</span>';
}

/* ================= SPF analysis (mirrors iRedAPD libs/dnsspf.py) ================= */

function ip_in(string $ip, string $net): bool {
    if (!str_contains($net, '/')) return @inet_pton($ip) !== false && @inet_pton($ip) === @inet_pton($net);
    [$base, $bits] = explode('/', $net, 2);
    $a = @inet_pton($ip); $b = @inet_pton($base); $bits = (int)$bits;
    if ($a === false || $b === false || strlen($a) !== strlen($b)) return false;
    $bytes = intdiv($bits, 8); $rem = $bits % 8;
    if (substr($a, 0, $bytes) !== substr($b, 0, $bytes)) return false;
    if ($rem === 0) return true;
    $mask = chr((0xff << (8 - $rem)) & 0xff);
    return (($a[$bytes] & $mask) === ($b[$bytes] & $mask));
}

final class Spf {
    public const MAX = 20;
    public int $queries = 0;
    public array $seen = [];
    public bool $limited = false;

    private function q(string $name, int $type): array {
        if ($this->queries >= self::MAX) { $this->limited = true; return []; }
        $this->queries++;
        $r = @dns_get_record($name, $type);
        return is_array($r) ? $r : [];
    }
    public function txt(string $d): ?string {
        foreach ($this->q($d, DNS_TXT) as $x) {
            $t = isset($x['entries']) ? implode('', $x['entries']) : (string)($x['txt'] ?? '');
            $t = trim(str_replace('" "', '', $t), "\"' ");
            if (stripos($t, 'v=spf1') === 0) return $t;
        }
        return null;
    }
    public function a(string $h): array {
        $out = [];
        foreach ($this->q($h, DNS_A) as $x) if (!empty($x['ip'])) $out[] = $x['ip'];
        return $out;
    }
    public function mx(string $d): array {
        $hosts = [];
        foreach ($this->q($d, DNS_MX) as $x) if (!empty($x['target'])) $hosts[] = rtrim($x['target'], '.');
        $ips = [];
        foreach ($hosts as $h) foreach ($this->a($h) as $ip) $ips[] = $ip;
        return ['hosts' => $hosts, 'ips' => $ips];
    }
    /* $mxFallback: the cron tool whitelists MX hosts of a domain that has no SPF record */
    public function resolve(string $domain, bool $mxFallback, int $depth = 0): array {
        $node = ['domain' => $domain, 'record' => null, 'fallback' => false, 'terms' => [], 'ips' => []];
        $rec = $this->txt($domain);
        $this->seen['spf:' . $domain] = true;
        $node['record'] = $rec;
        if ($rec === null) {
            if ($mxFallback && $depth === 0) {
                $node['fallback'] = true;
                $m = $this->mx($domain);
                $node['terms'][] = ['t' => 'mx', 'v' => $domain, 'ips' => $m['ips'], 'hosts' => $m['hosts']];
                $node['ips'] = array_values(array_unique($m['ips']));
            }
            return $node;
        }
        foreach (preg_split('/\s+/', $rec) as $tag) {
            if ($tag === '' || stripos($tag, 'v=spf1') === 0) continue;
            $tl = strtolower($tag);
            $bare = ltrim($tl, '+');
            $v = str_contains($tag, ':') ? substr($tag, strpos($tag, ':') + 1) : '';
            $term = ['t' => 'other', 'v' => $tag, 'ips' => []];
            if (str_starts_with($bare, 'include:') || str_starts_with($tl, 'redirect=')) {
                $d = str_starts_with($tl, 'redirect=') ? substr($tag, 9) : $v;
                $term = ['t' => str_starts_with($tl, 'redirect=') ? 'redirect' : 'include', 'v' => $d, 'ips' => []];
                if (isset($this->seen['spf:' . strtolower($d)])) { $term['dup'] = true; }
                elseif ($depth < 8) { $term['child'] = $this->resolve(strtolower($d), false, $depth + 1); $term['ips'] = $term['child']['ips']; }
            } elseif (str_starts_with($bare, 'ip4:') || str_starts_with($bare, 'ip6:')) {
                $ok = filter_var($v, FILTER_VALIDATE_IP) || is_cidr($v);
                $term = ['t' => substr($bare, 0, 3), 'v' => $v, 'ips' => $ok ? [$v] : [], 'bad' => !$ok];
            } elseif ($bare === 'a' || str_starts_with($bare, 'a:')) {
                $h = $bare === 'a' ? $domain : $v;
                $term = ['t' => 'a', 'v' => $h, 'ips' => isset($this->seen['a:' . $h]) ? [] : $this->a($h)];
                $this->seen['a:' . $h] = true;
            } elseif ($bare === 'mx' || str_starts_with($bare, 'mx:')) {
                $h = $bare === 'mx' ? $domain : $v;
                $m = isset($this->seen['mx:' . $h]) ? ['hosts' => [], 'ips' => []] : $this->mx($h);
                $this->seen['mx:' . $h] = true;
                $term = ['t' => 'mx', 'v' => $h, 'ips' => $m['ips'], 'hosts' => $m['hosts']];
            } elseif (preg_match('/^[~?\-+]?all$/', $tl)) {
                $term = ['t' => 'all', 'v' => $tag, 'ips' => []];
            } elseif (preg_match('/^[~?\-+]?(a|mx)\//', $tl) || preg_match('/^[~?\-+]?(a|mx):[^\/]+\//', $tl)
                   || str_starts_with($bare, 'exists:') || str_starts_with($bare, 'ptr') || preg_match('/^[~?\-]/', $tl)) {
                $term = ['t' => 'unsupported', 'v' => $tag, 'ips' => []];
            } elseif (str_contains($tl, '=')) {
                $term = ['t' => 'modifier', 'v' => $tag, 'ips' => []];
            }
            $node['terms'][] = $term;
            foreach ($term['ips'] as $ip) $node['ips'][] = $ip;
        }
        $node['ips'] = array_values(array_unique($node['ips']));
        return $node;
    }
}

/* Same as spf_to_greylist_whitelists.py does for one domain. Returns [added, already listed]. */
function spf_store(PDO $db, string $d): array {
    $tree = (new Spf())->resolve($d, true);
    $comment = 'AUTO-UPDATE: ' . $d;
    $db->beginTransaction();
    $db->prepare("DELETE FROM greylisting_whitelist_domain_spf WHERE comment = ?")->execute([$comment]);
    $ins = $db->prepare("INSERT IGNORE INTO greylisting_whitelist_domain_spf (account, sender, comment) VALUES ('@.', ?, ?)");
    $clr = $db->prepare("DELETE FROM greylisting_tracking WHERE client_address = ? AND passed = 0");
    $added = 0;
    foreach ($tree['ips'] as $ip) {
        $ins->execute([$ip, $comment]);
        if ($ins->rowCount() > 0) { $added++; if (filter_var($ip, FILTER_VALIDATE_IP)) $clr->execute([$ip]); }
    }
    $db->commit();
    return [$added, count($tree['ips']) - $added];
}

function next_cron_run(): int {
    $n = time();
    $t = mktime((int)date('G', $n), 2, 0, (int)date('n', $n), (int)date('j', $n), (int)date('Y', $n));
    return $t > $n ? $t : $t + 3600;
}

/* Where each IP/network from a domain's SPF is stored in greylisting_whitelist_domain_spf */
function domain_analysis(PDO $db, string $domain): array {
    $spf = new Spf();
    $tree = $spf->resolve($domain, true);
    $own = $db->prepare("SELECT sender FROM greylisting_whitelist_domain_spf WHERE comment = ? ORDER BY sender");
    $own->execute(['AUTO-UPDATE: ' . $domain]);
    $own = $own->fetchAll(PDO::FETCH_COLUMN);
    $where = [];
    if ($tree['ips']) {
        $in = implode(',', array_fill(0, count($tree['ips']), '?'));
        $q = $db->prepare("SELECT sender, comment FROM greylisting_whitelist_domain_spf WHERE account = '@.' AND sender IN ($in)");
        $q->execute($tree['ips']);
        foreach ($q->fetchAll() as $r) $where[$r['sender']] = preg_replace('/^AUTO-UPDATE: /', '', $r['comment']);
    }
    $missing = array_values(array_filter($tree['ips'], fn($ip) => !isset($where[$ip])));
    $others = array_values(array_unique(array_filter($where, fn($d) => $d !== $domain)));
    if (!$tree['ips'])      $status = 'none';
    elseif ($missing)       $status = 'pending';
    elseif ($own)           $status = 'ok';
    else                    $status = 'covered';
    return ['tree' => $tree, 'own' => $own, 'where' => $where, 'missing' => $missing, 'others' => $others,
            'status' => $status, 'queries' => $spf->queries, 'limited' => $spf->limited];
}

function ptr_lookup(string $ip): ?string {
    $p = @inet_pton($ip);
    if ($p === false) return null;
    if (strlen($p) === 4) $name = implode('.', array_reverse(explode('.', $ip))) . '.in-addr.arpa';
    else $name = implode('.', array_reverse(str_split(bin2hex($p)))) . '.ip6.arpa';
    $r = @dns_get_record($name, DNS_PTR);
    return ($r && !empty($r[0]['target'])) ? rtrim($r[0]['target'], '.') : null;
}

/* Which greylisting exception (if any) matches this triplet */
function exception_for(PDO $db, string $ip, string $sender, string $rcpt): ?array {
    $sd = strtolower((string)substr(strrchr($sender, '@') ?: '', 1));
    $rd = strtolower((string)substr(strrchr($rcpt, '@') ?: '', 1));
    $q = $db->prepare("SELECT account, sender, comment FROM greylisting_whitelists WHERE account IN ('@.', ?, ?)");
    $q->execute(['@' . $rd, strtolower($rcpt)]);
    foreach ($q->fetchAll() as $r) {
        $s = $r['sender'];
        if ((addr_type($s) === 'ip' || addr_type($s) === 'cidr') && ip_in($ip, $s)) return $r;
        if ($s === strtolower($sender) || $s === '@' . $sd || ($sd !== '' && str_starts_with($s, '@.') && str_ends_with('.' . $sd, substr($s, 1)))) return $r;
    }
    return null;
}
function spf_whitelist_for(PDO $db, string $ip): ?string {
    foreach ($db->query("SELECT sender, comment FROM greylisting_whitelist_domain_spf WHERE account = '@.'") as $r) {
        if (ip_in($ip, $r['sender'])) return preg_replace('/^AUTO-UPDATE: /', '', $r['comment']);
    }
    return null;
}

/* ================= updates ================= */

/* The web only writes a request to $STATE. A root systemd service downloads, verifies and installs
 * (see greylist-ui-update) and reports back in UPDATE_OUT. */
function update_url(): string {
    global $STATE;
    $u = trim((string)@file_get_contents($STATE . '/update-url'));
    return $u !== '' ? $u : UPDATE_URL;
}
/* Turns a github.com page link into the address the files are served from; null = not usable */
function update_url_clean(string $u): ?string {
    $u = rtrim(trim($u), '/');
    if (preg_match('~^https://github\.com/([\w.-]+)/([\w.-]+?)(?:\.git)?(?:/tree/([\w.-]+)(/.+)?)?$~', $u, $m)) {
        $u = "https://raw.githubusercontent.com/$m[1]/$m[2]/" . (isset($m[3]) ? $m[3] . ($m[4] ?? '') : 'main/release');
    }
    return strlen($u) <= 500 && preg_match('~^https://[A-Za-z0-9._:\~/%+@-]+$~D', $u) && parse_url($u, PHP_URL_HOST) ? $u : null;
}
function state_write(string $name, string $data): bool {
    global $STATE;
    $tmp = $STATE . '/.' . $name . '.tmp';
    return @file_put_contents($tmp, $data) !== false && @rename($tmp, $STATE . '/' . $name);
}
/* state: '' (never used), queued, checking, downloading, verifying, installing, idle, done, error */
function update_status(): array {
    global $STATE;
    clearstatcache();
    $s = json_decode((string)@file_get_contents(UPDATE_OUT . '/status.json'), true);
    $s = (is_array($s) ? $s : []) + ['state' => '', 'action' => '', 'version' => '', 'error' => '', 'time' => 0];
    $q = @filemtime($STATE . '/update-request');
    $s['busy'] = in_array($s['state'], ['checking', 'downloading', 'verifying', 'installing'], true);
    if ($s['busy'] && time() - (int)$s['time'] > 900) $s = ['state' => 'error', 'error' => 'stale', 'busy' => false] + $s;
    if ($q !== false && !$s['busy']) {
        if (time() - $q > 60) $s = ['state' => 'error', 'error' => 'dead', 'action' => 'check', 'busy' => false] + $s;
        else $s = ['state' => 'queued', 'error' => '', 'busy' => true] + $s;
    }
    return $s;
}
/* Releases from the last verified index, newest first */
function update_releases(): array {
    $i = json_decode((string)@file_get_contents(UPDATE_OUT . '/index.json'), true);
    $out = array_filter(is_array($i['releases'] ?? null) ? $i['releases'] : [], fn($r) => is_string($r['version'] ?? null) && preg_match('/^\d+\.\d+\.\d+$/D', $r['version']));
    usort($out, fn($a, $b) => version_compare($b['version'], $a['version']));
    return $out;
}
function update_newer(): array {
    return array_values(array_filter(update_releases(), fn($r) => version_compare($r['version'], APP_VERSION, '>')));
}

/* ================= actions ================= */

if ($user === '') {
    if (($_GET['tab'] ?? '') === 'backups' && isset($_GET['api'])) backup_json(['error' => 'login']);
    if (isset($_COOKIE['glui_auth'])) { cookie('glui_auth', '', 1, 'Lax'); if (!$flashes) $flashes[] = [false, t('login.expired')]; }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') redirect();
    render_login($flashes);
    exit;
}


$tab = $_GET['tab'] ?? 'mail';
if (!in_array($tab, TABS, true)) $tab = 'mail';

function fail(string $tab, string $msg): never { flash($msg, false); redirect('tab=' . rawurlencode($tab)); }

// Polled by the settings page while the updater runs.
if ($tab === 'settings' && isset($_GET['status'])) {
    $s = update_status();
    if ($s['state'] === 'done' && function_exists('opcache_invalidate')) @opcache_invalidate(__FILE__, true);
    header('Content-Type: application/json');
    echo json_encode(['busy' => $s['busy'], 'text' => $s['busy'] ? t('u.s.' . $s['state']) : '']);
    exit;
}

if (in_array($tab, MAIL_TABS, true) && isset($_GET['part']) && $_SERVER['REQUEST_METHOD'] === 'GET') mail_part($tab, (string)$_GET['part']);

if ($tab === 'backups' && isset($_GET['api'])) backup_api();
if ($tab === 'backups' && isset($_GET['file']) && $_SERVER['REQUEST_METHOD'] === 'GET') backup_file((string)$_GET['file']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = (string)($_POST['tab'] ?? 'rules');
    if (!in_array($back, TABS, true)) $back = 'rules';
    if (!$sameOrigin || !hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) fail($back, t('err.form'));
    $act = (string)($_POST['act'] ?? '');
    $id  = (int)($_POST['id'] ?? 0);
    $comment = mb_substr(trim((string)($_POST['comment'] ?? '')), 0, 255);

    if ($act === 'logout') {
        backup_logout();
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
            if (($_POST['resolve'] ?? '') === '1') { [$added, $had] = spf_store($db, $d); flash(t('m.spf.now', $d, $added, $had)); }
            else flash(t('m.dom.added', $d));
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
        case 'spf_now':
            $d = norm((string)($_POST['domain'] ?? ''));
            if (!is_domain($d)) fail($back, t('err.domain'));
            [$added, $had] = spf_store($db, $d);
            flash(t('m.spf.now', $d, $added, $had));
            redirect('tab=domains&domain=' . rawurlencode($d));
        case 'pending_wl':
            $ip = trim((string)($_POST['ip'] ?? ''));
            if (!filter_var($ip, FILTER_VALIDATE_IP)) fail($back, t('err.ip'));
            $db->prepare("INSERT INTO greylisting_whitelists (account, sender, comment) VALUES ('@.', ?, ?)
                          ON DUPLICATE KEY UPDATE comment = VALUES(comment)")->execute([$ip, $comment !== '' ? $comment : 'web']);
            $db->prepare("UPDATE greylisting_tracking SET passed = 1 WHERE client_address = ?")->execute([$ip]);
            flash(t('m.ip.allowed', $ip));
            break;
        case 'upd_check':
        case 'upd_install':
            if (update_status()['busy']) fail($back, t('err.busy'));
            $v = (string)($_POST['version'] ?? '');
            if ($act === 'upd_install' && !in_array($v, array_column(update_newer(), 'version'), true)) fail($back, t('err.version'));
            if (!state_write('update-request', ($act === 'upd_check' ? 'check' : 'update ' . $v) . "\n")) fail($back, t('err.state', $STATE));
            break;
        case 'upd_url':
            $reset = isset($_POST['reset']);
            $u = $reset ? UPDATE_URL : update_url_clean((string)($_POST['url'] ?? ''));
            if ($u === null) fail($back, t('err.url'));
            if (!state_write('update-url', $u . "\n")) fail($back, t('err.state', $STATE));
            flash(t($reset ? 'm.url.default' : 'm.url.saved'));
            break;
        default:
            if (!mail_action($act, $back)) fail($back, t('err.action'));
        }
        error_log("greylist-ui: user=$user action=$act");
    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('greylist-ui: ' . $e->getMessage());
        fail($back, t('err.db', $e->getMessage()));
    }
    $ret = (string)($_POST['ret'] ?? '');
    redirect('tab=' . rawurlencode($back) . (preg_match('/^(id=\d+|domain=[a-z0-9.-]+)$/', $ret) ? '&' . $ret : ''));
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
function plural_key(int $n): string {
    if ($n === 1) return 'd.ip1';
    return ($n >= 2 && $n <= 4 && isset(L[$GLOBALS['lang']]['d.ips24'])) ? 'd.ips24' : 'd.ips';
}
function spf_chip(array $term): string {
    $t = $term['t'];
    $cls = ['ip4' => 'ip', 'ip6' => 'ip', 'a' => 'host', 'mx' => 'host', 'include' => 'inc', 'redirect' => 'inc',
            'all' => 'pol', 'unsupported' => 'skip', 'modifier' => 'pol', 'other' => 'skip'][$t] ?? 'skip';
    $label = in_array($t, ['unsupported', 'modifier', 'other', 'all'], true) ? $term['v'] : $t . ($term['v'] !== '' ? ':' : '') . $term['v'];
    if ($t === 'a' || $t === 'mx') $label = $t . ':' . $term['v'];
    return '<span class="chip ' . $cls . '">' . h($label) . '</span>';
}
function spf_tree(array $node): string {
    $o = '<ul class="tree">';
    foreach ($node['terms'] as $tm) {
        $n = count($tm['ips']);
        if (!empty($tm['dup']))                       $meta = '<span class="tm dim">' . h(t('d.dup')) . '</span>';
        elseif ($tm['t'] === 'unsupported' || $tm['t'] === 'other') $meta = '<span class="tm dim">' . h(t('d.unsupported')) . '</span>';
        elseif ($tm['t'] === 'all')                   $meta = '<span class="tm dim">' . h(t('d.all')) . '</span>';
        elseif ($tm['t'] === 'modifier')              $meta = '<span class="tm dim">' . h(t('d.modifier')) . '</span>';
        elseif ($n === 0)                             $meta = '<span class="tm warn">' . h(t('d.noips')) . '</span>';
        elseif ($tm['t'] === 'ip4' || $tm['t'] === 'ip6') $meta = '<span class="tm">' . h(t(str_contains($tm['v'], '/') ? 'd.net' : 'd.addr')) . '</span>';
        else                                          $meta = '<span class="tm">' . h(t(plural_key($n), $n)) . '</span>';
        $hosts = !empty($tm['hosts']) ? '<span class="hosts">' . h(implode(', ', $tm['hosts'])) . '</span>' : '';
        $o .= '<li><div class="tl">' . spf_chip($tm) . $hosts . $meta . '</div>';
        if (!empty($tm['child'])) {
            $c = $tm['child'];
            if ($c['record'] !== null) $o .= spf_tree($c);
            else $o .= '<ul class="tree"><li><div class="tl"><span class="tm warn">' . h(t('d.nospf')) . '</span></div></li></ul>';
        }
        $o .= '</li>';
    }
    return $o . '</ul>';
}
function status_box(string $kind, string $icon, string $title, string $sub, string $extra = ''): string {
    return '<div class="st ' . $kind . '"><div class="st-i">' . ICON[$icon] . '</div><div><div class="st-t">' . h($title) . '</div><div class="st-s">' . $sub . '</div>' . $extra . '</div></div>';
}
function drawer_head(string $eyebrow, string $title, string $closeHref): string {
    return '<header class="dr-h"><div><div class="eyebrow">' . h($eyebrow) . '</div><h2>' . h($title) . '</h2></div>'
         . '<a class="icon-btn" href="' . h($closeHref) . '" data-close title="' . h(t('b.close')) . '" aria-label="' . h(t('b.close')) . '">' . ICON['x'] . '</a></header>';
}

function render_domain_drawer(PDO $db, string $domain): string {
    $an = domain_analysis($db, $domain);
    $tree = $an['tree']; $next = next_cron_run(); $mins = max(1, (int)ceil(($next - time()) / 60));
    $links = implode(', ', array_map(fn($d) => '<a href="' . h(BASE . '?tab=domains&domain=' . rawurlencode($d)) . '">' . h($d) . '</a>', array_slice($an['others'], 0, 6)))
           . (count($an['others']) > 6 ? ' …' : '');
    $o = '<div class="dr-b">';
    switch ($an['status']) {
        case 'ok':
            $extra = $an['missing'] ? '<div class="st-n">' . h(t('ds.partial', count($an['missing']), count($tree['ips']), date('H:i', $next))) . '</div>' : '';
            $o .= status_box('ok', 'wl', t('ds.ok'), h(t('ds.ok.sub', count($an['own']))), $extra); break;
        case 'covered':
            $o .= status_box('info', 'link', t('ds.covered'), sprintf(h(t('ds.covered.sub', '%s')), $links)); break;
        case 'pending':
            $o .= status_box('warn', 'pending', t('ds.pending'), h(t('ds.pending.sub', count($an['missing']), date('H:i', $next), $mins))); break;
        default:
            $o .= status_box('bad', 'alert', t('ds.none'), h(t('ds.none.sub')));
    }
    $o .= '<section><h4>' . h(t('d.record')) . '</h4>';
    if ($tree['record'] !== null) {
        $o .= '<div class="rec"><span class="chip ver">v=spf1</span>' . implode('', array_map('spf_chip', $tree['terms'])) . '</div>';
    } else {
        $o .= '<div class="rec none">' . ICON['alert'] . h(t('d.nospf')) . '</div>';
    }
    $o .= '</section>';
    if ($tree['terms']) $o .= '<section><h4>' . h(t('d.tree')) . '</h4>' . spf_tree($tree) . '</section>';
    if ($tree['ips']) {
        $o .= '<section><h4>' . h(t('d.addresses')) . ' <span class="cnt">' . count($tree['ips']) . '</span></h4><div class="iplist"><table><thead><tr><th>IP</th><th>' . h(t('d.stored')) . '</th></tr></thead><tbody>';
        foreach (array_slice($tree['ips'], 0, 500) as $ip) {
            $w = $an['where'][$ip] ?? null;
            $cell = $w === null ? '<span class="badge wait">' . h(t('d.notyet')) . '</span>'
                  : ($w === $domain ? '<span class="badge on">' . h(t('d.this')) . '</span>'
                  : '<a class="dlink" href="' . h(BASE . '?tab=domains&domain=' . rawurlencode($w)) . '">' . h($w) . '</a>');
            $o .= '<tr><td><span class="addr">' . h($ip) . '</span></td><td>' . $cell . '</td></tr>';
        }
        $o .= '</tbody></table></div></section>';
    }
    $o .= '<p class="foot-note">' . h(t('d.queries', $an['queries'])) . ($an['limited'] ? ' · ' . h(t('d.limited', Spf::MAX)) : '') . '</p></div>';
    $o .= '<footer class="dr-f">' . form_open('domains', 'spf_now', 'class="inline"') . '<input type="hidden" name="domain" value="' . h($domain) . '">'
        . '<button class="btn"' . ($tree['ips'] ? '' : ' disabled') . '>' . ICON['refresh'] . h(t('b.resolve')) . '</button></form>'
        . del_button('domains', 'dom_del', ['domain' => $domain], t('c.domain', $domain)) . '</footer>';
    return drawer_head(t('d.eyebrow'), $domain, BASE . '?tab=domains') . $o;
}

function render_pending_drawer(PDO $db, array $r, string $view): string {
    $now = time(); $ip = $r['client_address'];
    $sd = strtolower((string)substr(strrchr($r['sender'], '@') ?: '', 1));
    $init = (int)$r['init_time']; $blk = (int)$r['block_expired']; $exp = (int)$r['record_expired'];
    $back = BASE . '?tab=pending' . ($view === 'passed' ? '&view=passed' : '');
    $ret = 'id=' . (int)$r['id'];
    $o = '<div class="dr-b">';
    $exc = exception_for($db, $ip, $r['sender'], $r['recipient']);
    $spfwl = spf_whitelist_for($db, $ip);
    if ((int)$r['passed'] === 1)      $o .= status_box('ok', 'wl', t('p.st.passed'), h(t('p.st.passed.sub', date(t('date'), $exp))));
    elseif ($exc !== null || $spfwl !== null) $o .= status_box('ok', 'send', t('p.st.cleared'), h(t('p.st.cleared.sub')));
    elseif ($now >= $exp)             $o .= status_box('bad', 'alert', t('p.st.expired'), h(t('p.st.expired.sub')));
    elseif ($now < $blk)              $o .= status_box('warn', 'pending', t('p.st.wait'), h(t('p.st.wait.sub', date('H:i', $blk), max(1, (int)ceil(($blk - $now) / 60)))));
    else                              $o .= status_box('ok', 'send', t('p.st.ready'), h(t('p.st.ready.sub', date('H:i', $blk))));

    // timeline: two equal-width segments (waiting, accepting)
    if ($now < $blk) $pos = 50 * ($now - $init) / max(1, $blk - $init);
    else $pos = 50 + 50 * min(1, ($now - $blk) / max(1, $exp - $blk));
    $pos = max(0, min(100, $pos));
    $o .= '<div class="tline"><div class="bar"><span class="seg w"></span><span class="seg a"></span><span class="now" style="left:' . round($pos, 1) . '%"><i>' . h(t('p.now')) . '</i></span></div>'
        . '<div class="ticks"><div><b>' . h(date(t('date'), $init)) . '</b><span>' . h(t('p.first')) . '</span></div>'
        . '<div class="m"><b>' . h(date(t('date'), $blk)) . '</b><span>' . h(t('p.allowed')) . '</span></div>'
        . '<div class="e"><b>' . h(date(t('date'), $exp)) . '</b><span>' . h(t('p.expires')) . '</span></div></div></div>';

    $ptr = ptr_lookup($ip);
    $o .= '<dl class="facts">'
        . '<div><dt>' . h(t('p.server')) . '</dt><dd><span class="addr">' . h($ip) . '</span><small>' . h($ptr ?? t('p.nordns')) . '</small></dd></div>'
        . '<div><dt>' . h(t('p.attempts')) . '</dt><dd class="big">' . (int)$r['blocked_count'] . '</dd></div>'
        . '<div><dt>' . h(t('p.from')) . '</dt><dd class="addr">' . h($r['sender'] !== '' ? $r['sender'] : '<>') . '</dd></div>'
        . '<div><dt>' . h(t('p.to')) . '</dt><dd class="addr">' . h($r['recipient']) . '</dd></div></dl>';

    // why
    $trusted = false;
    if ($sd !== '') { $q = $db->prepare("SELECT 1 FROM greylisting_whitelist_domains WHERE domain = ?"); $q->execute([$sd]); $trusted = (bool)$q->fetchColumn(); }
    $spfState = 'bounce'; $mxHit = false; $noSpf = false;
    if ($sd !== '') {
        $tree = (new Spf())->resolve($sd, false);
        if ($tree['record'] === null) {
            $spfState = 'none'; $noSpf = true;
            $mxIps = (new Spf())->mx($sd)['ips'];
            foreach ($mxIps as $m) if ($m === $ip) $mxHit = true;
        } else {
            $spfState = 'no';
            foreach ($tree['ips'] as $n) if (ip_in($ip, $n)) { $spfState = 'yes'; break; }
        }
    }
    $chk = function (bool $good, string $title, string $text, bool $warn = false): string {
        return '<li class="' . ($good ? 'g' : ($warn ? 'w' : 'b')) . '"><span class="ck">' . ICON[$good ? 'wl' : ($warn ? 'pending' : 'x')] . '</span><div><b>' . h($title) . '</b><span>' . h($text) . '</span></div></li>';
    };
    $o .= '<section><h4>' . h(t('p.why')) . '</h4><ul class="checks">';
    $o .= $chk($exc !== null, t('p.c.exc'), $exc ? t('p.c.exc.yes', $exc['sender']) : t('p.c.exc.no'));
    $o .= $chk($spfwl !== null, t('p.c.spfwl'), $spfwl ? t('p.c.spfwl.yes', $spfwl) : t('p.c.spfwl.no'));
    $o .= $chk($spfState === 'yes', t('p.c.spf'), match ($spfState) { 'yes' => t('p.c.spf.yes', $sd), 'no' => t('p.c.spf.no', $sd), 'none' => t('p.c.spf.none', $sd), default => t('p.c.spf.bounce') });
    if ($sd !== '') {
        if (!$trusted)            $o .= $chk(false, t('p.c.trusted'), t('p.c.trusted.no', $sd));
        elseif ($spfwl !== null)  $o .= $chk(true, t('p.c.trusted'), t('p.c.trusted.yes', $sd));
        elseif ($mxHit || $spfState === 'yes') $o .= $chk(false, t('p.c.trusted'), t('p.c.trusted.soon', $sd, date('H:i', next_cron_run())), true);
        else                      $o .= $chk(false, t('p.c.trusted'), t('p.c.trusted.miss', $sd), true);
    }
    $o .= '</ul></section>';

    // actions
    if ((int)$r['passed'] === 0 && $exc === null && $spfwl === null) {
        $o .= '<section><h4>' . h(t('p.actions')) . '</h4><div class="acts">';
        $o .= '<div class="actc">' . form_open('pending', 'pending_wl') . '<input type="hidden" name="ret" value="' . h($ret) . '"><input type="hidden" name="ip" value="' . h($ip) . '"><input type="hidden" name="comment" value="' . h(t('p.wl.comment') . ': ' . $r['sender']) . '">'
            . '<button class="btn">' . ICON['server'] . h(t('b.allow.ip')) . '</button></form><p>' . h(t('p.hint.ip', $ip)) . '</p></div>';
        if ($sd !== '') {
            $o .= '<div class="actc">' . form_open('pending', 'wl_add') . '<input type="hidden" name="ret" value="' . h($ret) . '"><input type="hidden" name="account" value="@."><input type="hidden" name="sender" value="' . h('@' . $sd) . '"><input type="hidden" name="comment" value="' . h(t('p.wl.comment')) . '">'
                . '<button class="ghost">' . ICON['wl'] . h(t('b.allow.domain')) . '</button></form><p>' . h(t('p.hint.domain', $sd)) . '</p></div>';
        }
        if ($sd !== '' && !$trusted && ($spfState === 'no' || $mxHit)) {
            $o .= '<div class="actc">' . form_open('pending', 'dom_add') . '<input type="hidden" name="ret" value="' . h($ret) . '"><input type="hidden" name="resolve" value="1"><input type="hidden" name="domain" value="' . h($sd) . '">'
                . '<button class="ghost">' . ICON['domains'] . h(t('b.trust.domain')) . '</button></form><p>' . h(t($mxHit ? 'p.hint.trust.mx' : 'p.hint.trust', $sd)) . '</p></div>';
        }
        $o .= '</div></section>';
    }

    $q = $db->prepare("SELECT id, sender, recipient, init_time, passed FROM greylisting_tracking WHERE client_address = ? AND id <> ? ORDER BY init_time DESC LIMIT 10");
    $q->execute([$ip, (int)$r['id']]);
    $others = $q->fetchAll();
    if ($others) {
        $o .= '<section><h4>' . h(t('p.others')) . '</h4><ul class="others">';
        foreach ($others as $x) {
            $o .= '<li><a href="' . h(BASE . '?tab=pending' . ($x['passed'] ? '&view=passed' : '') . '&id=' . (int)$x['id']) . '"><span class="time">' . h(date(t('date'), (int)$x['init_time'])) . '</span><span class="note">' . h($x['sender']) . ' → ' . h($x['recipient']) . '</span></a></li>';
        }
        $o .= '</ul></section>';
    }
    $o .= '</div>';
    $title = ($r['sender'] !== '' ? $r['sender'] : '<>');
    return drawer_head(t((int)$r['passed'] ? 'p.eyebrow.passed' : 'p.eyebrow'), $title, $back) . $o;
}
function render_settings(): string {
    $s = update_status();
    $new = update_newer();
    $checked = @filemtime(UPDATE_OUT . '/index.json');
    $day = fn(string $d) => ($ts = strtotime($d)) ? date(t('dateonly'), $ts) : $d;
    $o = '<div class="card"><div class="card-h"><h2>' . h(t('u.title')) . '</h2>' . form_open('settings', 'upd_check', 'class="inline"')
       . '<button class="btn"' . ($s['busy'] ? ' disabled' : '') . '>' . ICON['refresh'] . h(t('b.check')) . '</button></form></div><div class="set">'
       . '<dl class="facts"><div><dt>' . h(t('u.installed')) . '</dt><dd class="big">' . h(APP_VERSION) . '</dd></div>'
       . '<div><dt>' . h(t('u.checked')) . '</dt><dd class="big">' . h($checked ? date(t('date'), $checked) : t('u.never')) . '</dd></div></dl>';
    if ($s['busy']) {
        $o .= '<div data-poll="' . h(BASE . '?tab=settings&status=1') . '">' . status_box('info spin', 'refresh', t('u.busy'), h(t('u.s.' . $s['state']))) . '</div>';
    } else {
        if ($s['state'] === 'error') {
            $key = 'u.e.' . $s['error'];
            $log = (string)@file_get_contents(UPDATE_OUT . '/update.log', false, null, 0, 20000);
            $o .= status_box('bad', 'alert', t($s['action'] === 'update' ? 'u.failed.update' : 'u.failed.check'), h(isset(L['en'][$key]) ? t($key) : t('u.e.other')),
                $log !== '' && $s['error'] !== 'dead' ? '<details class="log"><summary>' . h(t('u.log')) . '</summary><pre>' . h($log) . '</pre></details>' : '');
        } elseif ($s['state'] === 'done' && $s['version'] === APP_VERSION) {
            $o .= status_box('ok', 'wl', t('u.done', $s['version']), h(t('u.done.sub')));
        }
        if ($new) $o .= status_box('info', 'download', t('u.avail', $new[0]['version']), h(t('u.avail.sub', APP_VERSION)));
        elseif ($checked && $s['state'] === 'idle') $o .= status_box('ok', 'wl', t('u.current'), h(t('u.current.sub', APP_VERSION)));
        elseif (!$checked && $s['state'] !== 'error') $o .= status_box('info', 'info', t('u.unknown'), h(t('u.unknown.sub')));
    }
    if ($new) {
        $o .= '<h4>' . h(t('u.versions')) . '</h4><ul class="rels">';
        foreach ($new as $i => $r) {
            $notes = array_filter((array)($r['notes'] ?? []), 'is_string');
            $o .= '<li><div class="rel-h"><b>' . h($r['version']) . '</b>' . ($i === 0 ? '<span class="badge on">' . h(t('u.newest')) . '</span>' : '')
                . '<span class="note">' . h($day((string)($r['date'] ?? ''))) . '</span>'
                . form_open('settings', 'upd_install', 'class="inline" data-confirm="' . h(t('u.confirm', $r['version'])) . '" data-title="' . h(t('u.confirm.title')) . '" data-ok="' . h(t('b.install', $r['version'])) . '"')
                . '<input type="hidden" name="version" value="' . h($r['version']) . '"><button class="' . ($i === 0 ? 'btn' : 'ghost') . '"' . ($s['busy'] ? ' disabled' : '') . '>' . h(t('b.install', $r['version'])) . '</button></form></div>'
                . ($notes ? '<ul lang="en">' . implode('', array_map(fn($n) => '<li>' . h($n) . '</li>', $notes)) . '</ul>' : '<p class="note">' . h(t('u.nonotes')) . '</p>') . '</li>';
        }
        $o .= '</ul>';
    }
    $o .= '<p class="foot-note">' . h(t('u.signed')) . '<br><a class="dlink" href="https://github.com/falco81/iRedMailu-greylist-ui" target="_blank" rel="noopener noreferrer">iRedMailu-greylist-ui</a></p></div></div>';
    $url = update_url();
    return $o . '<div class="card"><div class="card-h"><h2>' . h(t('u.url')) . '</h2></div>'
        . form_open('settings', 'upd_url', 'class="add"') . '<div class="f"><label for="uurl">URL</label><input id="uurl" name="url" type="url" required maxlength="500" pattern="https://.+" value="' . h($url) . '"></div>'
        . '<button class="btn">' . h(t('b.save')) . '</button>'
        . ($url !== UPDATE_URL ? '<button class="ghost" name="reset" value="1" formnovalidate>' . h(t('b.default')) . '</button>' : '') . '</form>'
        . '<div class="hint">' . h(t('u.url.hint')) . '</div></div>';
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
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop stop-color='%238b7cff'/%3E%3Cstop offset='1' stop-color='%235eead4'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='32' height='32' rx='8.500' fill='url(%23g)'/%3E%3Cpath d='M16 4.500l9.500 3.500v7.300c0 6-4 10.700-9.500 12.200-5.500-1.500-9.500-6.200-9.500-12.200V8z' fill='%230b0e14'/%3E%3Cpath d='M10.500 12.200l5.500 4.600 5.500-4.600' fill='none' stroke='%237fe9d8' stroke-width='2.400' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
<meta name="theme-color" content="#0a0c10">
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
html{color-scheme:dark;scrollbar-color:#2a3140 transparent}
*{scrollbar-width:thin;scrollbar-color:#2a3140 transparent}
::-webkit-scrollbar{width:10px;height:10px}
::-webkit-scrollbar-track{background:transparent}
::-webkit-scrollbar-thumb{background:#2a3140;border-radius:10px;border:2px solid transparent;background-clip:padding-box}
::-webkit-scrollbar-thumb:hover{background-color:#3a4356}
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

main{padding:34px 40px 60px;max-width:1180px;width:100%;min-width:0}
.card{overflow-x:auto}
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
.badge{white-space:nowrap;display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;border-radius:20px;padding:3px 10px}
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
.dom .d{font-family:var(--mono);font-size:13px;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.dom .c{white-space:nowrap}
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
/* ---- domains: legend + tiles ---- */
.legend{padding:14px 20px;border-bottom:1px solid var(--line);background:linear-gradient(90deg,rgba(139,124,255,.06),transparent);display:flex;flex-wrap:wrap;gap:8px 18px;align-items:center}
.legend .lg{display:inline-flex;align-items:center;gap:7px;font-size:12.5px;color:var(--soft);font-weight:500}
.legend p{flex-basis:100%;margin:2px 0 0;display:flex;gap:9px;color:var(--mute);font-size:12.5px;line-height:1.5}
.legend p svg{width:16px;height:16px;color:var(--acc);margin-top:1px}
.dot{width:8px;height:8px;border-radius:50%;display:inline-block;flex:none;background:var(--ok);box-shadow:0 0 8px rgba(52,211,153,.55)}
.dot.z{background:transparent;border:1.5px solid var(--acc);box-shadow:none}
.dom{padding:0 10px 0 0}
.dom .dl{display:flex;align-items:center;gap:10px;flex:1;min-width:0;padding:12px 4px 12px 18px;color:inherit;text-decoration:none}
.dom .dl>svg{width:15px;height:15px;color:var(--mute);opacity:0;transform:translateX(-4px);transition:.15s}
.dom:hover .dl>svg{opacity:1;transform:none}
.dom.zero .c{color:var(--acc)}
.dom.sel{background:rgba(139,124,255,.10);box-shadow:inset -1px -1px 0 var(--line),inset 2px 0 0 var(--acc)}
/* ---- pending ---- */
.seg-tabs{display:inline-flex;gap:4px;padding:4px;border:1px solid var(--line);border-radius:12px;background:var(--panel);margin-bottom:14px}
.seg-tabs a{display:inline-flex;align-items:center;gap:8px;padding:7px 14px;border-radius:9px;color:var(--soft);text-decoration:none;font-weight:600;font-size:13.5px;transition:.15s}
.seg-tabs a svg{width:16px;height:16px}
.seg-tabs a span{font-size:11.5px;color:var(--mute);background:var(--bg2);border-radius:20px;padding:0 7px;font-variant-numeric:tabular-nums}
.seg-tabs a.on{background:linear-gradient(135deg,rgba(139,124,255,.22),rgba(139,124,255,.08));color:#fff}
.seg-tabs a:hover:not(.on){color:var(--text);background:var(--panel2)}
table.rows tbody tr{cursor:pointer}
table.rows tbody tr.sel{background:rgba(139,124,255,.08);box-shadow:inset 2px 0 0 var(--acc)}
a.time{text-decoration:none}
a.time:hover{color:var(--text)}
table.rows th,table.rows td{padding-left:14px;padding-right:14px}
table.rows th:first-child,table.rows td:first-child{padding-left:20px}
table.rows td:last-child{padding-right:20px}
/* ---- drawer ---- */
.drawer{overflow:hidden;margin:0 0 0 auto;height:100vh;max-height:100vh;width:min(600px,100vw);border:0;border-left:1px solid var(--line2);padding:0;background:linear-gradient(180deg,#141822,var(--panel));color:var(--text);box-shadow:-30px 0 90px -20px rgba(0,0,0,.85);display:none;flex-direction:column}
html:has(dialog[open]),html:has(dialog[open]) body{overflow:hidden}
.drawer[open]{display:flex;animation:slide .22s cubic-bezier(.2,.8,.2,1)}
.drawer::backdrop{background:rgba(5,6,9,.55);backdrop-filter:blur(3px)}
.drawer[open]::backdrop{animation:fade .2s ease-out}
@keyframes slide{from{transform:translateX(40px);opacity:0}}
.dr-h{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:24px 26px 18px;border-bottom:1px solid var(--line)}
.dr-h h2{margin:3px 0 0;font-size:20px;font-weight:650;letter-spacing:-.3px;font-family:var(--mono);overflow-wrap:anywhere}
.eyebrow{font-size:11.5px;text-transform:uppercase;letter-spacing:.8px;color:var(--acc);font-weight:700}
.dr-b{padding:20px 26px 10px;overflow-y:auto;overscroll-behavior:contain;flex:1}
.dr-f{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:14px 26px;border-top:1px solid var(--line);background:var(--bg2)}
.dr-f .btn[disabled]{opacity:.4;pointer-events:none}
.dr-b section{margin-top:22px}
.dr-b h4{margin:0 0 10px;font-size:11.5px;text-transform:uppercase;letter-spacing:.7px;color:var(--mute);font-weight:700;display:flex;align-items:center;gap:8px}
.dr-b h4 .cnt{color:var(--soft);background:var(--bg2);border:1px solid var(--line);border-radius:20px;padding:0 7px;letter-spacing:0}
.st{display:flex;gap:14px;padding:16px 18px;border-radius:14px;border:1px solid var(--bd);background:linear-gradient(135deg,var(--bgc),transparent 80%)}
.st-i{width:38px;height:38px;border-radius:11px;display:grid;place-items:center;flex:none;color:var(--fc);background:var(--bgc)}
.st-i svg{width:20px;height:20px}
.st-t{font-weight:650;font-size:15.5px;color:var(--fc)}
.st-s{color:var(--soft);font-size:13.5px;margin-top:2px;line-height:1.55}
.st-s a{color:var(--text)}
.st-n{margin-top:8px;font-size:12.5px;color:var(--warn)}
.st.ok{--fc:var(--ok);--bd:rgba(52,211,153,.28);--bgc:rgba(52,211,153,.10)}
.st.info{--fc:var(--acc);--bd:rgba(139,124,255,.32);--bgc:rgba(139,124,255,.12)}
.st.warn{--fc:var(--warn);--bd:rgba(251,191,36,.3);--bgc:rgba(251,191,36,.09)}
.st.bad{--fc:var(--bad);--bd:rgba(251,113,133,.3);--bgc:rgba(251,113,133,.09)}
.rec{display:flex;flex-wrap:wrap;gap:6px;padding:12px;border-radius:11px;background:var(--bg2);border:1px solid var(--line)}
.rec.none{color:var(--warn);gap:9px;align-items:center;font-size:13px}
.rec.none svg{width:17px;height:17px}
.chip{font-family:var(--mono);font-size:12px;padding:3px 8px;border-radius:7px;border:1px solid var(--c2);color:var(--c1);background:var(--c3);overflow-wrap:anywhere}
.chip.ip{--c1:#6ee7b7;--c2:rgba(52,211,153,.3);--c3:rgba(52,211,153,.07)}
.chip.host{--c1:#7dd3fc;--c2:rgba(56,189,248,.3);--c3:rgba(56,189,248,.07)}
.chip.inc{--c1:#c4b5fd;--c2:rgba(139,124,255,.35);--c3:rgba(139,124,255,.09)}
.chip.pol,.chip.ver{--c1:var(--soft);--c2:var(--line2);--c3:transparent}
.chip.skip{--c1:var(--mute);--c2:var(--line2);--c3:transparent;text-decoration:line-through;text-decoration-color:rgba(255,255,255,.25)}
.tree{list-style:none;margin:0;padding:0}
.tree .tree{margin-left:12px;padding-left:16px;border-left:1px dashed var(--line2)}
.tree li{position:relative}
.tl{display:flex;align-items:center;gap:9px;padding:5px 0;flex-wrap:wrap}
.tm{font-size:12px;color:var(--soft);font-variant-numeric:tabular-nums;margin-left:auto}
.tm.dim{color:var(--mute)}.tm.warn{color:var(--warn)}
.hosts{font-size:12px;color:var(--mute);font-family:var(--mono)}
.iplist{overflow:clip;border:1px solid var(--line);border-radius:11px}
.iplist th{position:sticky;top:-20px;z-index:1;background:var(--panel2);padding:9px 14px}
.iplist td{padding:8px 14px}
.dlink{color:var(--acc);text-decoration:none;font-family:var(--mono);font-size:12.5px}
.dlink:hover{text-decoration:underline}
.foot-note{color:var(--mute);font-size:12px;margin:18px 0 6px}
.tline{margin-top:22px;padding:16px 18px 14px;border:1px solid var(--line);border-radius:14px;background:var(--bg2)}
.bar{position:relative;display:flex;height:8px;border-radius:8px;gap:3px;margin:22px 0 12px}
.seg{flex:1;border-radius:8px}
.seg.w{background:linear-gradient(90deg,rgba(251,191,36,.25),rgba(251,191,36,.6))}
.seg.a{background:linear-gradient(90deg,rgba(52,211,153,.55),rgba(52,211,153,.15))}
.now{position:absolute;top:50%;width:16px;height:16px;margin:-8px 0 0 -8px;border-radius:50%;background:#fff;box-shadow:0 0 0 4px rgba(139,124,255,.45),0 0 18px rgba(139,124,255,.8)}
.now i{position:absolute;bottom:22px;left:50%;transform:translateX(-50%);font-style:normal;font-size:11px;font-weight:700;color:#fff;background:var(--acc);padding:1px 7px;border-radius:6px;white-space:nowrap}
.ticks{display:grid;grid-template-columns:1fr 1fr 1fr;font-size:12px}
.ticks b{display:block;font-family:var(--mono);font-weight:600;color:var(--text);font-size:12.5px}
.ticks span{color:var(--mute)}
.ticks .m{text-align:center}.ticks .e{text-align:right}
.facts{display:grid;grid-template-columns:1fr 1fr;gap:1px;margin:18px 0 0;border:1px solid var(--line);border-radius:14px;overflow:hidden;background:var(--line)}
.facts>div{background:var(--panel);padding:12px 16px;min-width:0}
.facts dt{font-size:11.5px;color:var(--mute);text-transform:uppercase;letter-spacing:.6px;font-weight:600;margin-bottom:3px}
.facts dd{margin:0;overflow-wrap:anywhere}
.facts dd small{display:block;color:var(--mute);font-size:12px;font-family:var(--mono)}
.facts dd.big{font-size:22px;font-weight:650;font-variant-numeric:tabular-nums}
.checks{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px}
.checks li{display:flex;gap:12px;padding:11px 14px;border-radius:11px;background:var(--bg2);border:1px solid var(--line)}
.checks .ck{width:24px;height:24px;border-radius:50%;display:grid;place-items:center;flex:none}
.checks .ck svg{width:14px;height:14px;stroke-width:2.6}
.checks li.b .ck{color:var(--bad);background:rgba(251,113,133,.12)}
.checks li.w .ck{color:var(--warn);background:rgba(251,191,36,.12)}
.checks li.g .ck{color:var(--ok);background:rgba(52,211,153,.12)}
.checks b{display:block;font-size:13.5px;font-weight:600}
.checks span{color:var(--soft);font-size:13px}
.acts{display:flex;flex-direction:column;gap:10px}
.actc{display:flex;gap:14px;align-items:center;padding:12px 14px;border:1px solid var(--line);border-radius:12px}
.actc form{flex:none}
.actc .ghost{display:inline-flex;align-items:center;gap:7px;padding:8px 13px}
.actc .ghost svg,.actc .btn svg{width:16px;height:16px}
.actc p{margin:0;color:var(--mute);font-size:12.5px;line-height:1.45}
.others{list-style:none;margin:0;padding:0;border:1px solid var(--line);border-radius:11px;overflow:hidden}
.others a{display:flex;gap:14px;padding:9px 14px;text-decoration:none;border-bottom:1px solid var(--line);color:inherit}
.others li:last-child a{border-bottom:0}
.others a:hover{background:var(--panel2)}
.loadbar{position:fixed;top:0;left:0;height:2px;width:0;background:linear-gradient(90deg,var(--acc2),var(--acc));z-index:99;box-shadow:0 0 10px var(--acc)}
body.loading .loadbar{animation:lb 2.5s cubic-bezier(.1,.7,.2,1) forwards}
@keyframes lb{to{width:85%}}
/* ---- settings ---- */
@media (max-width:640px){.card-h{flex-wrap:wrap}}
<?= MAIL_CSS ?>
.set{padding:20px}.set .facts{margin:0 0 14px}.set .st{margin-bottom:14px}
.set h4{margin:22px 0 10px;font-size:11.5px;text-transform:uppercase;letter-spacing:.7px;color:var(--mute)}
.btn[disabled],.ghost[disabled]{opacity:.4;pointer-events:none}
.spin .st-i svg{animation:sp 1.4s linear infinite}
@keyframes sp{to{transform:rotate(360deg)}}
.rels{list-style:none;margin:0;padding:0;border:1px solid var(--line);border-radius:12px}
.rels>li{padding:14px 18px;border-bottom:1px solid var(--line)}.rels>li:last-child{border-bottom:0}
.rel-h{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.rel-h b{font-size:16px;font-variant-numeric:tabular-nums}.rel-h form{margin-left:auto}
.rels ul{margin:8px 0 0;padding-left:18px;color:var(--soft);font-size:13.5px}
.log{margin-top:10px}.log summary{cursor:pointer;color:var(--soft);font-size:13px}
.log pre{margin:8px 0 0;padding:12px;max-height:280px;overflow:auto;border:1px solid var(--line);border-radius:9px;background:var(--bg);font:12px/1.5 var(--mono);color:var(--soft);white-space:pre-wrap;overflow-wrap:anywhere}
.st>div:last-child{min-width:0;flex:1}
.add .ghost{padding:9px 14px}
.appver{color:var(--mute);text-decoration:none}.appver:hover{color:var(--text)}
@media (max-width:640px){.facts{grid-template-columns:1fr}.actc{flex-direction:column;align-items:flex-start}}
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
$cnt = ['rules' => $stats['rules'], 'wl' => $stats['wl'], 'domains' => $stats['domains'], 'rdns' => $stats['rdns'], 'pending' => $stats['pending'], 'settings' => count(update_newer()), 'mail' => 0, 'log' => 0, 'backups' => is_file(BACKUP_PROBLEM) ? 1 : 0, 'queue' => mail_ready() ? (int)$db->query('SELECT COUNT(*) FROM greylistui.queue')->fetchColumn() : 0];
?>
<div class="app">
<aside>
  <div class="brand"><div class="logo"><?= ICON['shield'] ?></div><div><b><?= h(t('app')) ?></b><small><?= h((string)gethostname()) ?></small></div></div>
  <nav>
  <?php foreach (NAV as $group => $tabs): ?><div class="ng"><?= h(t($group)) ?></div>
  <?php foreach ($tabs as $k): ?>
    <a href="<?= BASE ?>?tab=<?= h($k) ?>" class="<?= $k === $tab ? 'on' : '' ?>"><?= mic($k) ?><?= h(t('tab.' . $k)) ?><?php if (!in_array($k, ['settings', 'mail', 'log', 'queue', 'backups'], true) || $cnt[$k]): ?><span class="count<?= in_array($k, ['pending', 'settings', 'queue', 'backups'], true) && $cnt[$k] > 0 ? ' hot' : '' ?>"><?= $k === 'backups' ? '!' : (int)$cnt[$k] ?></span><?php endif; ?></a>
  <?php endforeach; endforeach; ?>
  </nav>
  <div class="side-foot">
    <div class="side-row"><a class="appver" href="<?= BASE ?>?tab=settings" title="iRedMailu-greylist-ui">v<?= h(APP_VERSION) ?></a><?= lang_switch('tab=' . $tab) ?></div>
    <div class="who"><span class="avatar"><?= h(strtoupper(substr($user, 0, 1))) ?></span><span class="u" title="<?= h($user) ?>"><?= h($user) ?></span>
      <?= form_open($tab, 'logout') ?><button class="icon-btn" title="<?= h(t('b.signout')) ?>" aria-label="<?= h(t('b.signout')) ?>"><?= ICON['out'] ?></button></form></div>
  </div>
</aside>
<main<?= $tab === 'backups' || in_array($tab, MAIL_TABS, true) ? ' class="wide"' : '' ?>>
<div class="top"><div><h1><?= h(t('tab.' . $tab)) ?></h1><p><?= t('intro.' . $tab) ?></p></div></div>
<?php toasts($flashes); ?>

<?php if ($tab === 'settings'): echo render_settings() . mail_settings(); elseif ($tab === 'backups'): echo backup_view(); elseif (in_array($tab, MAIL_TABS, true)): echo mail_view($tab); else: ?>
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
                         GROUP BY d.id, d.domain ORDER BY d.domain")->fetchAll();
    $zero = count(array_filter($rows, fn($r) => !$r['n']));
    $sel = norm((string)($_GET['domain'] ?? ''));
    if ($sel !== '' && is_domain($sel) && in_array($sel, array_column($rows, 'domain'), true)) $drawer = render_domain_drawer($db, $sel); ?>
<div class="card">
  <?= form_open($tab, 'dom_add', 'class="add"') ?>
    <div class="f"><label><?= h(t('f.domain')) ?></label><input name="domain" placeholder="example.com" required></div>
    <button class="btn"><?= ICON['plus'] ?><?= h(t('b.add')) ?></button>
  </form>
  <?php if ($zero): ?>
  <div class="legend"><span class="lg"><i class="dot ok"></i><?= h(t('leg.own')) ?></span><span class="lg"><i class="dot z"></i><?= h(t('leg.zero')) ?> · <?= $zero ?></span>
    <p><?= ICON['info'] ?><span><?= h(t('leg.text', date('H:i', next_cron_run()))) ?></span></p></div>
  <?php endif; ?>
  <?= search_bar(count($rows)) ?>
  <?php if ($rows): ?>
  <div class="domains">
  <?php foreach ($rows as $r): $href = BASE . '?tab=domains&domain=' . rawurlencode($r['domain']); ?>
    <div class="dom<?= $r['n'] ? '' : ' zero' ?><?= $r['domain'] === $sel ? ' sel' : '' ?>"><a class="dl" href="<?= h($href) ?>" data-drawer><i class="dot <?= $r['n'] ? 'ok' : 'z' ?>"></i><span class="d"><?= h($r['domain']) ?></span>
      <span class="c"><?= $r['n'] ? h(t('s.addrs', (int)$r['n'])) : h(t('s.zero')) ?></span><?= ICON['chev'] ?></a>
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
    $view = ($_GET['view'] ?? '') === 'passed' ? 'passed' : 'waiting';
    $q = $db->prepare("SELECT id, client_address, sender, recipient, init_time, block_expired, record_expired, blocked_count
                         FROM greylisting_tracking WHERE passed = ? ORDER BY init_time DESC LIMIT 300");
    $q->execute([$view === 'passed' ? 1 : 0]);
    $rows = $q->fetchAll();
    $sid = (int)($_GET['id'] ?? 0);
    if ($sid > 0) {
        $q = $db->prepare("SELECT * FROM greylisting_tracking WHERE id = ?"); $q->execute([$sid]);
        if ($one = $q->fetch()) $drawer = render_pending_drawer($db, $one, $view);
    }
    $now = time(); ?>
<div class="seg-tabs">
  <a href="<?= h(BASE . '?tab=pending') ?>" class="<?= $view === 'waiting' ? 'on' : '' ?>"><?= ICON['pending'] ?><?= h(t('v.waiting')) ?><span><?= (int)$stats['pending'] ?></span></a>
  <a href="<?= h(BASE . '?tab=pending&view=passed') ?>" class="<?= $view === 'passed' ? 'on' : '' ?>"><?= ICON['wl'] ?><?= h(t('v.passed')) ?><span><?= (int)$stats['passed'] ?></span></a>
</div>
<div class="card">
  <?= search_bar(count($rows)) ?>
  <?php if ($rows): ?>
  <table class="rows"><thead><tr><th><?= h(t('f.time')) ?></th><th><?= h(t('f.server')) ?></th><th><?= h(t('f.sender')) ?></th><th><?= h(t('f.recipient')) ?></th><th><?= h(t('f.status')) ?></th><th class="r"><?= h(t('f.tries')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r):
      $href = BASE . '?tab=pending' . ($view === 'passed' ? '&view=passed' : '') . '&id=' . (int)$r['id'];
      if ($view === 'passed')                    { $bc = 'on';   $bt = t('l.passed'); }
      elseif ($now >= (int)$r['record_expired']) { $bc = 'off';  $bt = t('l.expired'); }
      elseif ($now < (int)$r['block_expired'])   { $bc = 'wait'; $bt = t('l.wait', max(1, (int)ceil(((int)$r['block_expired'] - $now) / 60))); }
      else                                       { $bc = 'on';   $bt = t('l.ready'); } ?>
    <tr data-href="<?= h($href) ?>"<?= (int)$r['id'] === $sid ? ' class="sel"' : '' ?>><td><a class="time" href="<?= h($href) ?>" data-drawer><?= h(date(t('date'), (int)$r['init_time'])) ?></a></td>
      <td><span class="addr"><?= h($r['client_address']) ?></span></td>
      <td class="note"><?= h($r['sender']) ?></td><td class="note"><?= h($r['recipient']) ?></td>
      <td><span class="badge <?= $bc ?>"><?= h($bt) ?></span></td>
      <td class="r num"><?= (int)$r['blocked_count'] ?></td>
      <td class="act"><?php if ($view === 'waiting'): ?><?= form_open($tab, 'pending_wl', 'class="inline"') ?>
        <input type="hidden" name="ip" value="<?= h($r['client_address']) ?>">
        <input type="hidden" name="comment" value="<?= h(t('p.wl.comment') . ': ' . $r['sender']) ?>">
        <button class="ghost"><?= h(t('b.allowip')) ?></button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php else: ?><div class="empty"><?= ICON['pending'] ?><br><?= h(t($view === 'passed' ? 'e.passed' : 'e.pending')) ?></div><?php endif; ?>
</div>
<?php endif; endif; ?>
</main>
</div>
<?php if (!empty($drawer)): ?><dialog class="drawer" id="drawer"><?= $drawer ?></dialog><?php endif; ?>
<div class="loadbar"></div>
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

  var poll = document.querySelector('[data-poll]');
  if (poll) {
    var done = function () { location.replace(location.pathname + '?tab=settings'); };
    var tick = function () {
      fetch(poll.dataset.poll, { credentials: 'same-origin', redirect: 'error' })
        .then(function (r) { return r.json(); })
        .then(function (s) {
          if (!s.busy) return done();
          poll.querySelector('.st-s').textContent = s.text;
          setTimeout(tick, 1000);
        }).catch(function () { setTimeout(done, 3000); });
    };
    setTimeout(tick, 1000);
  }

  var drawer = document.getElementById('drawer');
  if (drawer && drawer.showModal) {
    drawer.showModal();
    var closeHref = drawer.querySelector('[data-close]').getAttribute('href');
    drawer.addEventListener('close', function () {
      try { history.replaceState(null, '', closeHref); } catch (e) {}
      document.querySelectorAll('.sel').forEach(function (x) { x.classList.remove('sel'); });
    });
    drawer.querySelector('[data-close]').addEventListener('click', function (e) { e.preventDefault(); drawer.close(); });
    drawer.addEventListener('click', function (e) { if (e.target === drawer) drawer.close(); });
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-drawer], .drawer a[href]:not([data-close])');
    if (a && !e.ctrlKey && !e.metaKey) document.body.classList.add('loading');
    var tr = e.target.closest('tr[data-href]');
    if (tr && !e.target.closest('a,button,form,input')) { document.body.classList.add('loading'); location.href = tr.dataset.href; }
  });
  window.addEventListener('pageshow', function () { document.body.classList.remove('loading'); });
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
<?php if (in_array($tab, MAIL_TABS, true)) echo MAIL_JS; ?>
<?php if ($tab === 'backups') echo backup_js(); ?>
</script>
</body>
</html>
