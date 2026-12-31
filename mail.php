<?php
/*
 * iRedMailu-greylist-ui: mail log, queue and server log pages. Included by index.php.
 * The data comes from the "greylistui" database, which greylist-ui-maillog fills. The web can only read it
 * and add requests to queue_action.
 *
 * No strict_types here: depending on its version, PHP returns numbers from the database as numbers or as text.
 */
if (!defined('APP_VERSION')) exit;

const LM = [
'en' => [
  'tab.mail' => 'Mail log', 'tab.queue' => 'Queue', 'tab.log' => 'Server log', 'nav.mail' => 'Mail', 'nav.grey' => 'Greylisting', 'nav.sys' => 'System',
  'intro.mail' => 'Every message this server received, sent or refused, with its complete path, spam score and virus check.',
  'intro.queue' => 'Messages waiting for delivery. Send them now, hold them or remove them.',
  'intro.log' => 'All lines of the mail server logs, searchable and live.',
  'ml.search' => 'Address, subject, message ID, queue ID, IP…', 'ml.live' => 'Live', 'ml.dir.all' => 'All', 'ml.dir.in' => 'Incoming', 'ml.dir.out' => 'Outgoing', 'ml.dir.int' => 'Internal',
  'ml.p.1h' => '1 h', 'ml.p.24h' => '24 h', 'ml.p.7d' => '7 days', 'ml.p.30d' => '30 days', 'ml.p.90d' => '90 days', 'ml.p.all' => 'All', 'ml.from' => 'From', 'ml.to' => 'To', 'ml.more' => 'Custom range', 'ml.clear' => 'Clear filters',
  'ml.c.in' => 'Received', 'ml.c.out' => 'Sent', 'ml.c.grey' => 'Greylisted', 'ml.c.rej' => 'Rejected', 'ml.c.spam' => 'Spam and viruses', 'ml.c.prob' => 'Delayed or failed',
  'ml.none' => 'No messages match the filters.', 'ml.count' => '%s messages', 'ml.page' => 'Page %d of %d', 'ml.prev' => 'Newer', 'ml.next' => 'Older', 'ml.table' => 'Show as a table', 'ml.time' => 'Time', 'ml.total' => 'Total',
  'ml.nosubject' => '(no subject)', 'ml.bounce' => 'mail system', 'ml.chart' => 'Messages over time', 'ml.zoom' => 'click a column to zoom in',
  'ms.queued' => 'In progress', 'ms.sent' => 'Delivered', 'ms.deferred' => 'Delayed', 'ms.bounced' => 'Not delivered', 'ms.rejected' => 'Rejected', 'ms.greylisted' => 'Greylisted', 'ms.blocked' => 'Blocked', 'ms.held' => 'On hold', 'ms.deleted' => 'Deleted', 'ms.pending' => 'Waiting',
  'v.CLEAN' => 'Clean', 'v.SPAM' => 'Spam', 'v.SPAMMY' => 'Likely spam', 'v.INFECTED' => 'Virus', 'v.BANNED' => 'Banned attachment', 'v.BAD-HEADER' => 'Bad header', 'v.UNCHECKED' => 'Not checked',
  'md.eyebrow.in' => 'Incoming message', 'md.eyebrow.out' => 'Outgoing message', 'md.eyebrow.int' => 'Internal message',
  'md.sum.sent' => 'Delivered to all recipients in %s.', 'md.sum.junk' => 'Delivered, but into the folder %s, because it looks like spam.', 'md.sum.queued' => 'The server is still working on this message.',
  'md.sum.deferred' => 'The delivery is delayed and the server keeps trying. Last answer: %s', 'md.sum.bounced' => 'The message could not be delivered: %s', 'md.sum.rejected' => 'The server refused the message: %s',
  'md.sum.greylisted' => 'Greylisting asked the sending server to try again later. If it does, the message is accepted.', 'md.sum.held' => 'The message is on hold and is not delivered until it is released.', 'md.sum.deleted' => 'An administrator removed the message from the queue.',
  'md.sum.virus' => 'Blocked because of a virus: %s', 'md.sum.banned' => 'Blocked because of a banned attachment: %s', 'md.sum.spam' => 'Blocked as spam with a score of %s.', 'md.sum.header' => 'Blocked because of an invalid header.',
  'md.path' => 'Path of the message', 'md.policy' => 'Greylisting decision', 'md.s.source' => 'Sender', 'md.s.server' => 'Accepted by the server', 'md.s.stop' => 'Refused by the server', 'md.s.filter' => 'Virus and spam check', 'md.s.dest' => 'Destination', 'md.local' => 'this server', 'md.signedin' => 'signed in as %s', 'md.notls' => 'no encryption', 'md.nofilter' => 'not checked',
  'md.mailbox' => 'folder %s', 'md.inqueue' => 'in the queue',
  'md.spam' => 'Spam analysis', 'md.score' => 'Score', 'md.tag2' => 'spam from %s', 'md.kill' => 'blocked from %s', 'md.spam.clean' => 'The score %1$s is below the limit %2$s, so the message is not spam.', 'md.spam.spam' => 'The score %1$s reached the limit %2$s, so the message was marked as spam.', 'md.spam.kill' => 'The score %1$s reached the limit %2$s, so the message was blocked as spam.',
  'md.spam.none' => 'The message was not scored. This is normal for messages that are blocked by the virus check or skip the spam check.', 'md.spam.most' => 'Most points: %s.', 'md.rule' => 'Rule', 'md.points' => 'Points', 'md.norules' => 'No spam rule matched.', 'md.nodescr' => 'no description', 'md.learn' => 'Automatic learning', 'md.learn.ham' => 'learned as good mail', 'md.learn.spam' => 'learned as spam', 'md.learn.no' => 'not learned', 'md.learn.unavailable' => 'not available',
  'md.virus' => 'Virus check', 'md.virus.ok' => 'No virus found', 'md.virus.ok.sub' => 'Amavis checked the message and reported no virus and no banned attachment.', 'md.virus.bad' => 'Virus found', 'md.banned' => 'Banned attachment', 'md.unchecked' => 'The content could not be checked', 'md.unchecked.sub' => 'For example an encrypted archive.', 'md.quar' => 'Stored in the quarantine as %s', 'md.scan.for' => 'Check for %s', 'md.took' => 'took %s',
  'md.dkim.ok' => 'Valid DKIM signature: %s', 'md.dkim.new' => 'Signed with DKIM: %s', 'md.dkim.none' => 'No valid DKIM signature',
  'md.rcpts' => 'Recipients', 'md.origto' => 'originally %s', 'md.relay' => 'Server', 'md.answer' => 'Answer', 'md.dsn' => 'Code', 'md.attempts' => 'Attempts', 'md.enc' => 'Encryption', 'md.delay' => 'Time', 'md.d1' => 'receiving', 'md.d2' => 'waiting in the queue', 'md.d3' => 'connecting', 'md.d4' => 'transfer',
  'md.facts' => 'Details', 'md.f.sender' => 'Envelope sender', 'md.f.from' => 'From header', 'md.f.msgid' => 'Message ID', 'md.f.qids' => 'Queue IDs', 'md.f.size' => 'Size', 'md.f.client' => 'Sending server', 'md.f.helo' => 'HELO name', 'md.f.tls' => 'Encryption', 'md.f.user' => 'Signed-in user', 'md.f.mailer' => 'Mail program', 'md.f.origin' => 'Received through', 'md.f.first' => 'First record', 'md.f.last' => 'Last record',
  'md.log' => 'Complete log', 'md.lines' => '%d lines', 'md.gone' => 'This message is no longer in the history.', 'md.more' => 'Everything from', 'md.copy' => 'Copy', 'md.copied' => 'Copied',
  'q.total' => 'in the queue', 'q.active' => 'being sent', 'q.deferred' => 'delayed', 'q.hold' => 'on hold', 'q.oldest' => 'oldest', 'q.size' => 'total size', 'q.empty' => 'The queue is empty. All messages are delivered.',
  'q.s.active' => 'Being sent', 'q.s.deferred' => 'Delayed', 'q.s.hold' => 'On hold', 'q.s.incoming' => 'Incoming', 'q.s.maildrop' => 'Submitted', 'q.sel' => '%d selected', 'q.selall' => 'Select all', 'q.all' => 'All messages', 'q.filter' => 'Filter the queue…',
  'q.b.send' => 'Send now', 'q.b.hold' => 'Hold', 'q.b.release' => 'Release', 'q.b.requeue' => 'Requeue', 'q.b.delete' => 'Delete', 'q.b.sendall' => 'Send all', 'q.b.deleteall' => 'Delete all', 'q.b.headers' => 'Show headers',
  'q.c.delete' => 'Delete the selected messages (%d) from the queue? They will not be delivered and this cannot be undone.', 'q.c.deleteall' => 'Delete ALL messages from the queue? They will not be delivered and this cannot be undone.', 'q.c.requeue' => 'Process the selected messages (%d) again from the start?', 'q.c.sendall' => 'Try to deliver all messages in the queue now, including those on hold?', 'q.c.title' => 'Queue',
  'q.r.send' => 'Delivery started. Messages: %d.', 'q.r.hold' => 'Messages put on hold: %d.', 'q.r.release' => 'Messages released: %d.', 'q.r.requeue' => 'Messages requeued: %d.', 'q.r.delete' => 'Messages deleted: %d.', 'q.r.none' => 'None of the messages is in the queue any more.', 'q.r.wait' => 'The request was sent, but the service did not answer yet.', 'q.r.error' => 'The operation failed: %s',
  'q.now' => 'Waiting now', 'q.empty.f' => 'No waiting message matches the search.', 'q.search' => 'Search the queue and its history…',
  'qh.title' => 'Queue history', 'qh.sub' => 'messages that already left the queue', 'qh.none' => 'The history is empty.', 'qh.time' => 'in the queue %s', 'qh.attempts' => 'attempts: %d', 'qh.clear' => 'Clear selected', 'qh.clearall' => 'Clear history', 'qh.clear1' => 'Remove from the history',
  'qh.c.sel' => 'Remove the selected messages (%d) from the queue history? They stay in the Mail log.', 'qh.c.all' => 'Clear the whole queue history? The messages stay in the Mail log.', 'qh.done' => 'Removed from the queue history: %d.', 'pg.err' => 'The page could not be loaded', 'pg.err.sub' => 'The error is in the PHP-FPM log on the server (grep greylist-ui /var/log/php-fpm/*.log): %s',
  'q.actions' => 'Recent operations', 'q.a.user' => 'User', 'q.a.what' => 'Operation', 'q.a.n' => 'Messages', 'q.a.state' => 'Result', 'q.a.done' => 'done', 'q.a.error' => 'error', 'q.a.new' => 'waiting', 'q.a.running' => 'running', 'q.age' => 'Age', 'q.reason' => 'Reason', 'q.none.sel' => 'Nothing is selected.',
  'lg.all' => 'All programs', 'lg.lvl0' => 'All lines', 'lg.lvl1' => 'Warnings and errors', 'lg.lvl2' => 'Errors only', 'lg.search' => 'Text in the log…', 'lg.none' => 'No lines match the filters.', 'lg.open' => 'Open the message',
  'sv.off' => 'The mail log service is not running', 'sv.off.sub' => 'New messages are not shown and queue operations do not work. Check on the server: systemctl status greylist-ui-maillog', 'sv.backlog' => 'The history is being loaded', 'sv.backlog.sub' => 'The service is reading older logs. The numbers keep growing until it is done.', 'sv.nodb' => 'The mail history is not available', 'sv.nodb.sub' => 'Run install.sh again on the server.',
  'rt.title' => 'Mail history', 'rt.label' => 'Keep the history for', 'rt.hint' => 'Older messages and log lines are deleted from the history. The mailboxes are not affected.', 'rt.days' => '%d days', 'rt.year' => '1 year', 'rt.years' => '%d years', 'rt.ever' => 'forever', 'rt.saved' => 'Saved.', 'rt.stat' => '%1$s messages and %2$s log lines, %3$s on disk',
  'dt.long' => 'M j, Y, H:i:s', 'dt.day' => 'M j', 'num.dec' => '.', 'num.sep' => ',', 'today' => 'Today', 'yesterday' => 'Yesterday',
],
'cs' => [
  'tab.mail' => 'Pošta', 'tab.queue' => 'Fronta', 'tab.log' => 'Log serveru', 'nav.mail' => 'Pošta', 'nav.grey' => 'Greylisting', 'nav.sys' => 'Systém',
  'intro.mail' => 'Každá zpráva, kterou server přijal, odeslal nebo odmítl, s celou cestou, spam skóre a antivirovou kontrolou.',
  'intro.queue' => 'Zprávy, které čekají na doručení. Můžete je hned odeslat, pozastavit nebo smazat.',
  'intro.log' => 'Všechny řádky logů poštovního serveru, s hledáním a živě.',
  'ml.search' => 'Adresa, předmět, Message-ID, ID fronty, IP…', 'ml.live' => 'Živě', 'ml.dir.all' => 'Vše', 'ml.dir.in' => 'Příchozí', 'ml.dir.out' => 'Odchozí', 'ml.dir.int' => 'Interní',
  'ml.p.1h' => '1 h', 'ml.p.24h' => '24 h', 'ml.p.7d' => '7 dní', 'ml.p.30d' => '30 dní', 'ml.p.90d' => '90 dní', 'ml.p.all' => 'Vše', 'ml.from' => 'Od', 'ml.to' => 'Do', 'ml.more' => 'Vlastní období', 'ml.clear' => 'Zrušit filtry',
  'ml.c.in' => 'Přijaté', 'ml.c.out' => 'Odeslané', 'ml.c.grey' => 'Greylisting', 'ml.c.rej' => 'Odmítnuté', 'ml.c.spam' => 'Spam a viry', 'ml.c.prob' => 'Zdržené a nedoručené',
  'ml.none' => 'Filtrům neodpovídá žádná zpráva.', 'ml.count' => 'Zpráv: %s', 'ml.page' => 'Strana %d z %d', 'ml.prev' => 'Novější', 'ml.next' => 'Starší', 'ml.table' => 'Zobrazit jako tabulku', 'ml.time' => 'Čas', 'ml.total' => 'Celkem',
  'ml.nosubject' => '(bez předmětu)', 'ml.bounce' => 'poštovní systém', 'ml.chart' => 'Zprávy v čase', 'ml.zoom' => 'kliknutím na sloupec období přiblížíte',
  'ms.queued' => 'Zpracovává se', 'ms.sent' => 'Doručeno', 'ms.deferred' => 'Zdrženo', 'ms.bounced' => 'Nedoručeno', 'ms.rejected' => 'Odmítnuto', 'ms.greylisted' => 'Greylisting', 'ms.blocked' => 'Zablokováno', 'ms.held' => 'Pozastaveno', 'ms.deleted' => 'Smazáno', 'ms.pending' => 'Čeká',
  'v.CLEAN' => 'V pořádku', 'v.SPAM' => 'Spam', 'v.SPAMMY' => 'Asi spam', 'v.INFECTED' => 'Virus', 'v.BANNED' => 'Zakázaná příloha', 'v.BAD-HEADER' => 'Chybná hlavička', 'v.UNCHECKED' => 'Nezkontrolováno',
  'md.eyebrow.in' => 'Příchozí zpráva', 'md.eyebrow.out' => 'Odchozí zpráva', 'md.eyebrow.int' => 'Interní zpráva',
  'md.sum.sent' => 'Doručeno všem příjemcům za %s.', 'md.sum.junk' => 'Doručeno, ale do složky %s, protože zpráva vypadá jako spam.', 'md.sum.queued' => 'Server zprávu ještě zpracovává.',
  'md.sum.deferred' => 'Doručení se zdrželo a server to zkouší dál. Poslední odpověď: %s', 'md.sum.bounced' => 'Zprávu se nepodařilo doručit: %s', 'md.sum.rejected' => 'Server zprávu odmítl: %s',
  'md.sum.greylisted' => 'Greylisting požádal odesílající server, aby to zkusil později. Když to udělá, zpráva projde.', 'md.sum.held' => 'Zpráva je pozastavená a nedoručí se, dokud ji neuvolníte.', 'md.sum.deleted' => 'Správce zprávu smazal z fronty.',
  'md.sum.virus' => 'Zablokováno kvůli viru: %s', 'md.sum.banned' => 'Zablokováno kvůli zakázané příloze: %s', 'md.sum.spam' => 'Zablokováno jako spam se skóre %s.', 'md.sum.header' => 'Zablokováno kvůli neplatné hlavičce.',
  'md.path' => 'Cesta zprávy', 'md.policy' => 'Rozhodnutí greylistingu', 'md.s.source' => 'Odesílatel', 'md.s.server' => 'Přijato serverem', 'md.s.stop' => 'Odmítnuto serverem', 'md.s.filter' => 'Antivirus a antispam', 'md.s.dest' => 'Cíl', 'md.local' => 'tento server', 'md.signedin' => 'přihlášen jako %s', 'md.notls' => 'bez šifrování', 'md.nofilter' => 'bez kontroly',
  'md.mailbox' => 'složka %s', 'md.inqueue' => 've frontě',
  'md.spam' => 'Rozbor spamu', 'md.score' => 'Skóre', 'md.tag2' => 'spam od %s', 'md.kill' => 'blokace od %s', 'md.spam.clean' => 'Skóre %1$s je pod hranicí %2$s, zpráva tedy není spam.', 'md.spam.spam' => 'Skóre %1$s dosáhlo hranice %2$s, proto byla zpráva označena jako spam.', 'md.spam.kill' => 'Skóre %1$s dosáhlo hranice %2$s, proto byla zpráva zablokována jako spam.',
  'md.spam.none' => 'Zpráva nedostala skóre. To je běžné u zpráv, které zablokoval antivirus nebo které antispam přeskakují.', 'md.spam.most' => 'Nejvíc bodů: %s.', 'md.rule' => 'Pravidlo', 'md.points' => 'Body', 'md.norules' => 'Žádné spamové pravidlo se neuplatnilo.', 'md.nodescr' => 'bez popisu', 'md.learn' => 'Automatické učení', 'md.learn.ham' => 'naučeno jako dobrá pošta', 'md.learn.spam' => 'naučeno jako spam', 'md.learn.no' => 'neučilo se', 'md.learn.unavailable' => 'není k dispozici',
  'md.virus' => 'Antivirus', 'md.virus.ok' => 'Žádný virus', 'md.virus.ok.sub' => 'Amavis zprávu zkontroloval a nehlásil virus ani zakázanou přílohu.', 'md.virus.bad' => 'Nalezen virus', 'md.banned' => 'Zakázaná příloha', 'md.unchecked' => 'Obsah nešlo zkontrolovat', 'md.unchecked.sub' => 'Například šifrovaný archiv.', 'md.quar' => 'Uloženo v karanténě jako %s', 'md.scan.for' => 'Kontrola pro %s', 'md.took' => 'trvala %s',
  'md.dkim.ok' => 'Platný podpis DKIM: %s', 'md.dkim.new' => 'Podepsáno DKIM: %s', 'md.dkim.none' => 'Bez platného podpisu DKIM',
  'md.rcpts' => 'Příjemci', 'md.origto' => 'původně %s', 'md.relay' => 'Server', 'md.answer' => 'Odpověď', 'md.dsn' => 'Kód', 'md.attempts' => 'Pokusů', 'md.enc' => 'Šifrování', 'md.delay' => 'Čas', 'md.d1' => 'příjem', 'md.d2' => 'čekání ve frontě', 'md.d3' => 'spojení', 'md.d4' => 'přenos',
  'md.facts' => 'Podrobnosti', 'md.f.sender' => 'Odesílatel (obálka)', 'md.f.from' => 'Hlavička From', 'md.f.msgid' => 'Message-ID', 'md.f.qids' => 'ID ve frontě', 'md.f.size' => 'Velikost', 'md.f.client' => 'Odesílající server', 'md.f.helo' => 'Jméno v HELO', 'md.f.tls' => 'Šifrování', 'md.f.user' => 'Přihlášený uživatel', 'md.f.mailer' => 'Poštovní program', 'md.f.origin' => 'Přijato přes', 'md.f.first' => 'První záznam', 'md.f.last' => 'Poslední záznam',
  'md.log' => 'Kompletní log', 'md.lines' => 'řádků: %d', 'md.gone' => 'Tato zpráva už v historii není.', 'md.more' => 'Vše od', 'md.copy' => 'Kopírovat', 'md.copied' => 'Zkopírováno',
  'q.total' => 've frontě', 'q.active' => 'odesílá se', 'q.deferred' => 'zdrženo', 'q.hold' => 'pozastaveno', 'q.oldest' => 'nejstarší', 'q.size' => 'celková velikost', 'q.empty' => 'Fronta je prázdná. Všechny zprávy jsou doručené.',
  'q.s.active' => 'Odesílá se', 'q.s.deferred' => 'Zdrženo', 'q.s.hold' => 'Pozastaveno', 'q.s.incoming' => 'Příjem', 'q.s.maildrop' => 'Předáno', 'q.sel' => 'Vybráno: %d', 'q.selall' => 'Vybrat vše', 'q.all' => 'Všechny zprávy', 'q.filter' => 'Filtrovat frontu…',
  'q.b.send' => 'Odeslat hned', 'q.b.hold' => 'Pozastavit', 'q.b.release' => 'Uvolnit', 'q.b.requeue' => 'Zařadit znovu', 'q.b.delete' => 'Smazat', 'q.b.sendall' => 'Odeslat vše', 'q.b.deleteall' => 'Smazat vše', 'q.b.headers' => 'Zobrazit hlavičky',
  'q.c.delete' => 'Smazat vybrané zprávy (%d) z fronty? Nedoručí se a nejde to vrátit.', 'q.c.deleteall' => 'Smazat z fronty VŠECHNY zprávy? Nedoručí se a nejde to vrátit.', 'q.c.requeue' => 'Zpracovat vybrané zprávy (%d) znovu od začátku?', 'q.c.sendall' => 'Zkusit teď doručit všechny zprávy ve frontě, i ty pozastavené?', 'q.c.title' => 'Fronta',
  'q.r.send' => 'Spuštěno doručování, zpráv: %d.', 'q.r.hold' => 'Pozastaveno zpráv: %d.', 'q.r.release' => 'Uvolněno zpráv: %d.', 'q.r.requeue' => 'Znovu zařazeno zpráv: %d.', 'q.r.delete' => 'Smazáno zpráv: %d.', 'q.r.none' => 'Žádná z těchto zpráv už ve frontě není.', 'q.r.wait' => 'Požadavek je odeslaný, ale služba zatím neodpověděla.', 'q.r.error' => 'Operace se nezdařila: %s',
  'q.now' => 'Právě čeká', 'q.empty.f' => 'Hledání neodpovídá žádná čekající zpráva.', 'q.search' => 'Hledat ve frontě a její historii…',
  'qh.title' => 'Historie fronty', 'qh.sub' => 'zprávy, které už frontu opustily', 'qh.none' => 'Historie je prázdná.', 'qh.time' => 've frontě %s', 'qh.attempts' => 'pokusů: %d', 'qh.clear' => 'Vymazat vybrané', 'qh.clearall' => 'Vymazat historii', 'qh.clear1' => 'Odebrat z historie',
  'qh.c.sel' => 'Odebrat vybrané zprávy (%d) z historie fronty? V přehledu Pošta zůstanou.', 'qh.c.all' => 'Vymazat celou historii fronty? V přehledu Pošta zprávy zůstanou.', 'qh.done' => 'Odebráno z historie fronty: %d.', 'pg.err' => 'Stránku se nepodařilo načíst', 'pg.err.sub' => 'Chyba je v logu PHP-FPM na serveru (grep greylist-ui /var/log/php-fpm/*.log): %s',
  'q.actions' => 'Poslední operace', 'q.a.user' => 'Uživatel', 'q.a.what' => 'Operace', 'q.a.n' => 'Zpráv', 'q.a.state' => 'Výsledek', 'q.a.done' => 'hotovo', 'q.a.error' => 'chyba', 'q.a.new' => 'čeká', 'q.a.running' => 'probíhá', 'q.age' => 'Stáří', 'q.reason' => 'Důvod', 'q.none.sel' => 'Nic není vybráno.',
  'lg.all' => 'Všechny programy', 'lg.lvl0' => 'Všechny řádky', 'lg.lvl1' => 'Varování a chyby', 'lg.lvl2' => 'Jen chyby', 'lg.search' => 'Text v logu…', 'lg.none' => 'Filtrům neodpovídá žádný řádek.', 'lg.open' => 'Otevřít zprávu',
  'sv.off' => 'Služba pro logy pošty neběží', 'sv.off.sub' => 'Nové zprávy se nezobrazují a operace s frontou nefungují. Zkontrolujte na serveru: systemctl status greylist-ui-maillog', 'sv.backlog' => 'Načítá se historie', 'sv.backlog.sub' => 'Služba čte starší logy. Než skončí, čísla porostou.', 'sv.nodb' => 'Historie pošty není k dispozici', 'sv.nodb.sub' => 'Spusťte na serveru znovu install.sh.',
  'rt.title' => 'Historie pošty', 'rt.label' => 'Uchovávat historii', 'rt.hint' => 'Starší zprávy a řádky logu se z historie smažou. Schránek se to netýká.', 'rt.days' => '%d dní', 'rt.year' => '1 rok', 'rt.years' => '%d roky', 'rt.ever' => 'navždy', 'rt.saved' => 'Uloženo.', 'rt.stat' => 'Zpráv: %1$s, řádků logu: %2$s, na disku %3$s',
  'dt.long' => 'j. n. Y H:i:s', 'dt.day' => 'j. n.', 'num.dec' => ',', 'num.sep' => ' ', 'today' => 'Dnes', 'yesterday' => 'Včera',
],
];

/* order = stacking order in the chart; the colours are checked for colour-blind separation on the panel colour */
const MCAT = ['in' => '#338ced', 'out' => '#00a888', 'grey' => '#d28e05', 'rej' => '#e24d8b', 'spam' => '#9887ef', 'prob' => '#eb6263'];
const MCAT_SQL = "CASE WHEN m.status = 'greylisted' THEN 'grey' WHEN m.status = 'rejected' THEN 'rej'
    WHEN m.status = 'blocked' OR m.verdict IN ('SPAM','SPAMMY','INFECTED','BANNED') THEN 'spam'
    WHEN m.status IN ('deferred','bounced','held','deleted') THEN 'prob' WHEN m.direction = 'in' THEN 'in' ELSE 'out' END";
const MSTATUS = ['queued' => 'info', 'sent' => 'on', 'deferred' => 'wait', 'bounced' => 'off', 'rejected' => 'off', 'greylisted' => 'wait', 'blocked' => 'off', 'held' => 'info', 'deleted' => 'mut', 'pending' => 'info'];
const MPERIODS = ['1h' => 3600, '24h' => 86400, '7d' => 604800, '30d' => 2592000, '90d' => 7776000, 'all' => 0];
const MPAGE = 50;
const QOPS = ['send', 'hold', 'release', 'requeue', 'delete'];
const RETENTION = [30, 90, 180, 365, 730, 1095, 0];
const MICON = [
    'mail'   => '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M4 7.5l8 6 8-6"/></svg>',
    'queue'  => '<svg viewBox="0 0 24 24"><path d="M4 7l8-4 8 4-8 4-8-4zM4 12l8 4 8-4M4 17l8 4 8-4"/></svg>',
    'log'    => '<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2.5"/><path d="M7 9l3 3-3 3M13 15h4"/></svg>',
    'in'     => '<svg viewBox="0 0 24 24"><path d="M18 6L7 17M7 8v9h9"/></svg>',
    'out_'   => '<svg viewBox="0 0 24 24"><path d="M6 18L17 7M8 7h9v9"/></svg>',
    'int'    => '<svg viewBox="0 0 24 24"><path d="M4 9h14l-4-4M20 15H6l4 4"/></svg>',
    'pause'  => '<svg viewBox="0 0 24 24"><path d="M9 5v14M15 5v14"/></svg>',
    'play'   => '<svg viewBox="0 0 24 24"><path d="M7 5l11 7-11 7z"/></svg>',
    'bug'    => '<svg viewBox="0 0 24 24"><rect x="8" y="8" width="8" height="11" rx="4"/><path d="M9 8a3 3 0 016 0M12 12v7M4 13h4M16 13h4M5 7l3 3M19 7l-3 3M5 20l3-3M19 20l-3-3"/></svg>',
    'user'   => '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c1-4 4-6 8-6s7 2 8 6"/></svg>',
    'inbox'  => '<svg viewBox="0 0 24 24"><path d="M4 13l3-8h10l3 8v6H4v-6zM4 13h5l1 3h4l1-3h5"/></svg>',
    'globe'  => ICON['domains'],
];

function mic(string $k): string { return MICON[$k] ?? ICON[$k]; }
function mdb(): PDO {   // utf8mb4 connection of index.php, tables are addressed with the database name
    return $GLOBALS['db'];
}
function mq(string $sql, array $p = []): PDOStatement { $q = mdb()->prepare($sql); $q->execute($p); return $q; }
function mnum(float|int|string $n, int $dec = 0): string { return number_format((float)$n, $dec, t('num.dec'), t('num.sep')); }
function mscore(float|int|string $n): string { return rtrim(rtrim(mnum((float)$n, 2), '0'), t('num.dec')) ?: '0'; }
function msize(int|float|string $b): string { $b = (float)$b; return $b < 1024 ? $b . ' B' : ($b < 1048576 ? mnum($b / 1024, $b < 10240 ? 1 : 0) . ' kB' : ($b < 1073741824 ? mnum($b / 1048576, 1) . ' MB' : mnum($b / 1073741824, 1) . ' GB')); }
function mdur(float $s): string {
    if ($s < 1) return mnum($s * 1000) . ' ms';
    if ($s < 60) return mnum($s, $s < 10 ? 1 : 0) . ' s';
    if ($s < 3600) return intdiv((int)$s, 60) . ' min';
    if ($s < 172800) return intdiv((int)$s, 3600) . ' h ' . intdiv((int)$s % 3600, 60) . ' min';
    return intdiv((int)$s, 86400) . ' d';
}
function mday(int $ts): string {
    $d = date('Y-m-d', $ts);
    return $d === date('Y-m-d') ? t('today') : ($d === date('Y-m-d', time() - 86400) ? t('yesterday') : date(t('dt.day'), $ts));
}
function mlike(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }
function mbadge(string $st): string { return '<span class="badge ' . (MSTATUS[$st] ?? 'mut') . '">' . h(t('ms.' . $st)) . '</span>'; }
function mmeta(): array {
    static $m = null;
    return $m ??= mq('SELECT name, value FROM greylistui.meta')->fetchAll(PDO::FETCH_KEY_PAIR);
}
function mlimits(): array { $m = mmeta(); return [(float)($m['sa_tag2'] ?? 6.2), (float)($m['sa_kill'] ?? 6.9)]; }
function mverdict(array $m): string {
    if ($m['verdict'] === '' || $m['verdict'] === 'CLEAN') return '';
    $c = in_array($m['verdict'], ['SPAM', 'INFECTED', 'BANNED'], true) ? 'off' : 'wait';
    return '<span class="tag ' . $c . '">' . h(isset(LM['en']['v.' . $m['verdict']]) ? t('v.' . $m['verdict']) : $m['verdict']) . '</span>';
}
function mscore_pill(float|string|null $s): string {
    if ($s === null) return '';
    [$tag2, $kill] = mlimits();
    $c = (float)$s >= $kill ? 'off' : ((float)$s >= $tag2 ? 'wait' : 'ok');
    return '<span class="score ' . $c . '" title="' . h(t('md.score')) . '">' . ((float)$s >= 100 ? mnum((float)$s) : mnum((float)$s, 1)) . '</span>';
}

/* ================= service state ================= */

function mail_ready(): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try { mmeta(); mq('SELECT 1 FROM greylistui.mail LIMIT 1'); return $ok = true; } catch (PDOException) { return $ok = false; }
}
function mail_service_box(): string {
    if (!mail_ready()) return status_box('bad', 'alert', t('sv.nodb'), h(t('sv.nodb.sub')));
    $m = mmeta();
    if (time() - (int)($m['heartbeat'] ?? 0) > 60) return status_box('bad', 'alert', t('sv.off'), h(t('sv.off.sub')));
    if (($m['backlog'] ?? '0') === '1') return status_box('info spin', 'refresh', t('sv.backlog'), h(t('sv.backlog.sub')));
    return '';
}

/* ================= mail list ================= */

function mail_filters(): array {
    $g = fn(string $k) => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
    $f = ['p' => isset(MPERIODS[$g('p')]) ? $g('p') : '24h', 'q' => mb_substr($g('q'), 0, 200), 'dir' => in_array($g('dir'), ['in', 'out', 'int'], true) ? $g('dir') : '',
          'c' => isset(MCAT[$g('c')]) ? $g('c') : '', 'from' => '', 'to' => '', 'pg' => max(1, min(100000, (int)$g('pg')))];
    foreach (['from', 'to'] as $k) if (preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d$/D', $g($k)) && strtotime($g($k)) !== false) $f[$k] = $g($k);
    return $f;
}
function mail_url(array $f, array $set = []): string {
    $f = array_merge($f, ['pg' => 1], $set);
    if (isset($set['p'])) $f['from'] = $f['to'] = '';
    if ($f['pg'] === 1) unset($f['pg']);
    if ($f['from'] === '' && $f['to'] === '' ) { if ($f['p'] === '24h') unset($f['p']); } else unset($f['p']);
    return BASE . '?' . http_build_query(array_filter(['tab' => 'mail'] + $f, fn($v) => $v !== ''));
}
/* The time range and the conditions shared by the numbers, the chart and the list */
function mail_where(array $f): array {
    $now = time();
    $to = $f['to'] !== '' ? strtotime($f['to']) + 59 : $now + 60;
    if ($f['from'] !== '') $from = strtotime($f['from']);
    elseif ($f['to'] !== '' || $f['p'] === 'all') $from = (int)mq('SELECT IFNULL(MIN(ts), ?) FROM greylistui.mail', [$now - 86400])->fetchColumn();
    else $from = $now - MPERIODS[$f['p']];
    if ($from > $to) [$from, $to] = [$to, $from];
    $w = 'm.ts BETWEEN ? AND ?'; $p = [$from, $to];
    if ($f['dir'] !== '') { $w .= ' AND m.direction = ?'; $p[] = $f['dir']; }
    foreach (array_slice(preg_split('/\s+/', $f['q'], -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $word) {
        $w .= ' AND (m.sender LIKE ? OR m.rcpts LIKE ? OR m.subject LIKE ? OR m.message_id LIKE ? OR m.client_ip LIKE ? OR m.client_name LIKE ? OR m.sasl_user LIKE ? OR m.reason LIKE ? OR m.virus LIKE ?
                 OR m.id IN (SELECT mail_id FROM greylistui.mail_qid WHERE qid = ?))';
        array_push($p, ...array_fill(0, 9, mlike($word)));
        $p[] = preg_match('/^[0-9A-Za-z]{6,20}$/D', $word) ? $word : '-';
    }
    return [$w, $p, $from, $to];
}
function mail_chart(array $f, string $w, array $p, int $from, int $to): string {
    $span = max(60, $to - $from);
    foreach ([300, 900, 3600, 10800, 21600, 86400, 259200, 604800, 2592000] as $step) if ($span / $step <= 50) break;
    $off = (int)date('Z', $from);
    $start = intdiv($from + $off, $step) * $step - $off;
    $n = min(400, intdiv($to - 60 - $start, $step) + 1);
    $data = array_fill(0, $n, []);
    foreach (mq('SELECT FLOOR((m.ts - ' . $start . ') / ' . $step . ') AS b, ' . MCAT_SQL . " AS c, COUNT(*) AS n FROM greylistui.mail m WHERE $w GROUP BY b, c", $p) as $r)
        if (isset($data[(int)$r['b']])) $data[(int)$r['b']][$r['c']] = (int)$r['n'];
    if ($f['c'] !== '') $data = array_map(fn($d) => array_intersect_key($d, [$f['c'] => 1]), $data);
    $max = max(1, max(array_map('array_sum', $data)));
    $mag = 10 ** floor(log10($max));
    foreach ([1, 2, 4, 5, 10] as $k) if ($k * $mag >= $max) { $top = (int)max(2, $k * $mag); break; }
    if ($top % 2) $top++;
    $fmt = fn(int $ts) => $step >= 86400 ? date(t('dt.day'), $ts) : ($span > 90000 ? date(t('dt.day') . ' H:i', $ts) : date('H:i', $ts));
    $o = '<div class="mchart"><div class="yax"><span>' . mnum($top) . '</span><span>' . mnum($top / 2) . '</span><span>0</span></div><div class="plot">';
    $every = max(1, (int)ceil($n / 8)); $rows = '';
    foreach ($data as $i => $d) {
        $ts = $start + $i * $step; $sum = array_sum($d); $label = $fmt($ts) . ' – ' . $fmt($ts + $step);
        $tip = [];
        foreach (MCAT as $c => $col) if (!empty($d[$c])) $tip[] = [t('ml.c.' . $c), mnum($d[$c]), $col];
        $o .= '<a class="col" data-tip="' . h(json_encode(['t' => $label, 'n' => mnum($sum), 'r' => $tip], JSON_UNESCAPED_UNICODE)) . '" aria-label="' . h($label . ': ' . mnum($sum)) . '"'
            . ' href="' . h(mail_url($f, ['from' => date('Y-m-d\TH:i', $ts), 'to' => date('Y-m-d\TH:i', $ts + $step - 60)])) . '" data-nav><span class="stack" style="height:' . round(100 * $sum / $top, 2) . '%">';
        foreach (array_reverse(MCAT, true) as $c => $col) if (!empty($d[$c])) $o .= '<i style="flex:' . $d[$c] . ' 1 0;background:' . $col . '"></i>';
        $o .= '</span>' . ($i % $every === 0 ? '<em>' . h($fmt($ts)) . '</em>' : '') . '</a>';
        if ($sum) $rows .= '<tr><td>' . h($label) . '</td>' . implode('', array_map(fn($c) => '<td class="r num">' . mnum($d[$c] ?? 0) . '</td>', array_keys(MCAT))) . '<td class="r num">' . mnum($sum) . '</td></tr>';
    }
    return $o . '</div></div><details class="mtable"><summary>' . h(t('ml.table')) . '</summary><div class="tw"><table><thead><tr><th>' . h(t('ml.time')) . '</th>'
        . implode('', array_map(fn($c) => '<th class="r">' . h(t('ml.c.' . $c)) . '</th>', array_keys(MCAT))) . '<th class="r">' . h(t('ml.total')) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div></details>';
}
function mail_row(array $m): string {
    $rc = array_values(array_filter(explode(' ', $m['rcpts'])));
    $to = h($rc[0] ?? '?') . (count($rc) > 1 ? ' <span class="more">+' . (count($rc) - 1) . '</span>' : '');
    $dir = ['in' => 'in', 'out' => 'out_', 'int' => 'int'][$m['direction']];
    return '<a class="mrow" href="' . h(BASE . '?tab=mail&mid=' . $m['id']) . '" data-mail="' . (int)$m['id'] . '"><span class="mdir ' . $m['direction'] . '" title="' . h(t('ml.dir.' . $m['direction'])) . '">' . mic($dir) . '</span>'
        . '<span class="mmain"><b class="' . ($m['subject'] === '' ? 'nos' : '') . '">' . h($m['subject'] !== '' ? $m['subject'] : ($m['reason'] !== '' ? $m['reason'] : t('ml.nosubject'))) . '</b>'
        . '<span class="who2"><span>' . h($m['sender'] !== '' ? $m['sender'] : t('ml.bounce')) . '</span>' . ICON['chev'] . '<span>' . $to . '</span></span></span>'
        . '<span class="mtags">' . mverdict($m) . mscore_pill($m['score']) . '</span><span class="mst">' . mbadge($m['status']) . '</span>'
        . '<span class="msz">' . ($m['size'] > 0 ? h(msize((int)$m['size'])) : '') . '</span><span class="mtm">' . date('H:i:s', (int)$m['ts']) . '</span></a>';
}
function mail_body(array $f): string {
    [$w, $p, $from, $to] = mail_where($f);
    $cnt = mq('SELECT ' . MCAT_SQL . " AS c, COUNT(*) FROM greylistui.mail m WHERE $w GROUP BY c", $p)->fetchAll(PDO::FETCH_KEY_PAIR);
    $o = '<div class="tiles">';
    foreach (MCAT as $c => $col)
        $o .= '<a class="tile' . ($f['c'] === $c ? ' on' : '') . '" style="--c:' . $col . '" data-nav href="' . h(mail_url($f, ['c' => $f['c'] === $c ? '' : $c])) . '"><span class="tl2"><i></i>' . h(t('ml.c.' . $c)) . '</span><b>' . mnum($cnt[$c] ?? 0) . '</b></a>';
    $o .= '</div><div class="card pad"><div class="ch"><h2>' . h(t('ml.chart')) . '</h2><span>' . h(date(t('date'), $from) . ' – ' . date(t('date'), min($to, time()))) . ' · ' . h(t('ml.zoom')) . '</span></div>' . mail_chart($f, $w, $p, $from, $to) . '</div>';
    $total = $f['c'] !== '' ? (int)($cnt[$f['c']] ?? 0) : array_sum($cnt);
    if ($f['c'] !== '') { $w .= ' AND ' . MCAT_SQL . ' = ?'; $p[] = $f['c']; }
    $pages = max(1, (int)ceil($total / MPAGE)); $pg = min($f['pg'], $pages);
    $rows = mq("SELECT m.* FROM greylistui.mail m WHERE $w ORDER BY m.ts DESC, m.id DESC LIMIT " . MPAGE . ' OFFSET ' . (($pg - 1) * MPAGE), $p)->fetchAll();
    $o .= '<div class="card mlist">';
    if (!$rows) $o .= '<div class="empty">' . mic('mail') . '<br>' . h(t('ml.none')) . '</div>';
    $day = '';
    foreach ($rows as $m) {
        $d = mday((int)$m['ts']);
        if ($d !== $day) { $o .= '<div class="mday">' . h($d) . '</div>'; $day = $d; }
        $o .= mail_row($m);
    }
    $o .= '</div><div class="pager"><span>' . h(t('ml.count', mnum($total))) . '</span>';
    if ($pages > 1) $o .= '<span class="pg">' . ($pg > 1 ? '<a class="ghost" data-nav href="' . h(mail_url($f, ['pg' => $pg - 1])) . '">' . h(t('ml.prev')) . '</a>' : '') . h(t('ml.page', $pg, $pages))
        . ($pg < $pages ? '<a class="ghost" data-nav href="' . h(mail_url($f, ['pg' => $pg + 1])) . '">' . h(t('ml.next')) . '</a>' : '') . '</span>';
    return $o . '</div>';
}
function mail_page(): string {
    $f = mail_filters();
    $seg = function (string $k, array $opts, string $cur) use ($f): string {
        $o = '<div class="seg2">';
        foreach ($opts as $v => $l) $o .= '<a data-nav data-k="' . $k . '" data-v="' . h((string)$v) . '" class="' . ((string)$v === $cur ? 'on' : '') . '" href="' . h(mail_url($f, [$k => (string)$v])) . '">' . h($l) . '</a>';
        return $o . '</div>';
    };
    $custom = $f['from'] !== '' || $f['to'] !== '';
    $o = '<div class="fbar" data-list="mail">' . $seg('p', array_combine(array_keys(MPERIODS), array_map(fn($k) => t('ml.p.' . $k), array_keys(MPERIODS))), $custom ? '-' : $f['p'])
        . $seg('dir', ['' => t('ml.dir.all'), 'in' => t('ml.dir.in'), 'out' => t('ml.dir.out'), 'int' => t('ml.dir.int')], $f['dir'])
        . '<label class="live"><input type="checkbox" data-live><i></i>' . h(t('ml.live')) . '</label>'
        . '<form class="fsearch" method="get" action="' . BASE . '"><input type="hidden" name="tab" value="mail">' . ICON['search'] . '<input type="search" name="q" value="' . h($f['q']) . '" placeholder="' . h(t('ml.search')) . '" autocomplete="off" spellcheck="false" data-q><kbd>/</kbd></form>'
        . '<details class="range"' . ($custom ? ' open' : '') . '><summary>' . ICON['pending'] . h(t('ml.more')) . '</summary><div><label>' . h(t('ml.from')) . '<input type="datetime-local" data-k="from" value="' . h($f['from']) . '"></label><label>' . h(t('ml.to')) . '<input type="datetime-local" data-k="to" value="' . h($f['to']) . '"></label>'
        . '<a class="ghost" href="' . BASE . '?tab=mail">' . h(t('ml.clear')) . '</a></div></details></div>';
    return $o . '<div id="mbody">' . mail_body($f) . '</div>';
}

/* ================= one message ================= */

function mail_find(): ?array {
    if (isset($_GET['qid']) && is_string($_GET['qid']) && preg_match('/^[0-9A-Za-z]{6,20}$/D', $_GET['qid']))
        $m = mq('SELECT m.* FROM greylistui.mail m JOIN greylistui.mail_qid q ON q.mail_id = m.id WHERE q.qid = ?', [$_GET['qid']])->fetch();
    else $m = mq('SELECT * FROM greylistui.mail WHERE id = ?', [(int)($_GET['mid'] ?? 0)])->fetch();
    return $m ?: null;
}
function mstep(string $state, string $icon, string $label, string $title, array $sub): string {
    return '<li class="' . $state . '"><span class="ji">' . mic($icon) . '</span><small>' . h($label) . '</small><b>' . h($title) . '</b>' . implode('', array_map(fn($s) => '<span>' . h($s) . '</span>', array_filter($sub))) . '</li>';
}
function mail_scan_view(array $s, array $rules, bool $many): string {
    [$tag2, $kill] = mlimits();
    $o = '<div class="scan">';
    if ($many) $o .= '<div class="scan-h">' . h(t('md.scan.for', str_replace(' ', ', ', $s['rcpts']))) . '</div>';
    $v = $s['verdict'];
    $quar = str_contains($s['tags'], 'Quarantined') ? '<div class="st-n">' . h(t('md.quar', $s['quarantine'])) . '</div>' : '';
    $o .= '<h4>' . h(t('md.virus')) . '</h4>';
    if ($v === 'INFECTED')      $o .= status_box('bad', 'alert', t('md.virus.bad'), '<span class="addr">' . h($s['detail']) . '</span>', $quar);
    elseif ($v === 'BANNED')    $o .= status_box('bad', 'alert', t('md.banned'), '<span class="addr">' . h($s['detail']) . '</span>', $quar);
    elseif ($v === 'UNCHECKED') $o .= status_box('warn', 'alert', t('md.unchecked'), h($s['detail'] !== '' ? $s['detail'] : t('md.unchecked.sub')));
    else                        $o .= status_box('ok', 'shield', t('md.virus.ok'), h(t('md.virus.ok.sub')));
    $o .= '<h4>' . h(t('md.spam')) . '</h4>';
    if ($s['score'] === null) return $o . '<p class="foot-note">' . h(t('md.spam.none')) . '</p></div>';
    $sc = (float)$s['score'];
    $tests = [];
    foreach (explode(',', $s['tests']) as $x) if (preg_match('/^(\w+)=(-?[\d.]+)$/', trim($x), $mm)) $tests[$mm[1]] = (float)$mm[2];
    uasort($tests, fn($a, $b) => abs($b) <=> abs($a) ?: $b <=> $a);
    $lo = -5.0; $hi = max($kill * 1.6, 10); $pos = fn(float $x) => round(100 * (max($lo, min($hi, $x)) - $lo) / ($hi - $lo), 1);
    $lvl = $sc >= $kill ? 'off' : ($sc >= $tag2 ? 'wait' : 'ok');
    $text = $lvl === 'ok' ? t('md.spam.clean', mscore($sc), mscore($tag2)) : ($s['action'] === 'Blocked' ? t('md.spam.kill', mscore($sc), mscore($kill)) : t('md.spam.spam', mscore($sc), mscore($tag2)));
    $best = array_slice(array_filter($tests, fn($x) => $x >= 0.1), 0, 3, true); arsort($best);
    if ($best && $lvl !== 'ok') $text .= ' ' . t('md.spam.most', implode(', ', array_map(fn($k, $x) => $k . ' (+' . mscore($x) . ')', array_keys($best), $best)));
    $o .= '<div class="gauge ' . $lvl . '"><div class="gv"><b>' . mscore($sc) . '</b><span>' . h($text) . '</span></div>'
        . '<div class="gbar"><i class="g1" style="width:' . $pos($tag2) . '%"></i><i class="g2" style="width:' . max(0, $pos($kill) - $pos($tag2)) . '%"></i><i class="g3" style="flex:1"></i><u style="left:' . $pos($sc) . '%"></u></div>'
        . '<div class="gl"><span style="left:' . $pos($tag2) . '%" class="a">' . h(t('md.tag2', mscore($tag2))) . '</span><span style="left:' . $pos($kill) . '%" class="b">' . h(t('md.kill', mscore($kill))) . '</span></div></div>';
    if ($tests) {
        $max = max(1, min(8, max(array_map('abs', $tests))));
        $o .= '<div class="rules"><div class="rl hd"><span>' . h(t('md.rule')) . '</span><span></span><span class="r">' . h(t('md.points')) . '</span></div>';
        foreach ($tests as $k => $x) $o .= '<div class="rl"><span><b>' . h($k) . '</b><small>' . h($rules[$k] ?? t('md.nodescr')) . '</small></span>'
            . '<span class="dv"><i class="' . ($x < 0 ? 'neg' : 'pos') . '" style="width:' . round(50 * min(1, abs($x) / $max), 1) . '%"></i></span><span class="r num ' . ($x < 0 ? 'neg' : ($x > 0 ? 'pos' : '')) . '">' . ($x > 0 ? '+' : '') . mnum($x, abs($x) < 0.1 && $x != 0 ? 3 : 1) . '</span></div>';
        $o .= '</div>';
    } else $o .= '<p class="foot-note">' . h(t('md.norules')) . '</p>';
    $info = [];
    if ($s['dkim'] !== '') $info[] = ['ok', t('md.dkim.ok', $s['dkim'])];
    if ($s['dkim_new'] !== '') $info[] = ['ok', t('md.dkim.new', $s['dkim_new'])];
    if ($s['dkim'] === '' && $s['dkim_new'] === '') $info[] = ['mut', t('md.dkim.none')];
    if ($s['autolearn'] !== '') $info[] = ['mut', t('md.learn') . ': ' . (isset(LM['en']['md.learn.' . $s['autolearn']]) ? t('md.learn.' . $s['autolearn']) : $s['autolearn'])];
    $info[] = ['mut', 'Amavis ' . $s['am_id'] . ' · ' . t('md.took', mdur($s['ms'] / 1000))];
    if ($quar !== '' && $v !== 'INFECTED' && $v !== 'BANNED') $info[] = ['mut', t('md.quar', $s['quarantine'])];
    return $o . '<div class="infos">' . implode('', array_map(fn($i) => '<span class="' . $i[0] . '">' . h($i[1]) . '</span>', $info)) . '</div></div>';
}
function mail_drawer(): string {
    $m = mail_find();
    $close = BASE . '?tab=' . ($GLOBALS['tab'] === 'queue' ? 'queue' : 'mail');
    if (!$m) return drawer_head(t('tab.mail'), t('md.gone'), $close) . '<div class="dr-b"></div>';
    $id = (int)$m['id'];
    $rc = mq('SELECT * FROM greylistui.mail_rcpt WHERE mail_id = ? ORDER BY rcpt LIMIT 500', [$id])->fetchAll();
    $scans = mq('SELECT * FROM greylistui.mail_scan WHERE mail_id = ? ORDER BY id LIMIT 50', [$id])->fetchAll();
    $qids = mq('SELECT q.qid, w.state FROM greylistui.mail_qid q LEFT JOIN greylistui.queue w ON w.qid = q.qid WHERE q.mail_id = ? LIMIT 100', [$id])->fetchAll();
    $logs = mq('SELECT ts, prog, level, msg FROM greylistui.mail_log WHERE mail_id = ? ORDER BY ts, id LIMIT 2000', [$id])->fetchAll();
    $live = array_values(array_filter($qids, fn($q) => $q['state'] !== null));
    $v = $m['verdict']; $st = $m['status'];
    $junk = ''; foreach ($rc as $r) if (preg_match('/junk|spam/i', $r['mailbox'])) $junk = $r['mailbox'];
    [$kind, $icon] = ['sent' => ['ok', 'wl'], 'queued' => ['info', 'send'], 'deferred' => ['warn', 'pending'], 'greylisted' => ['warn', 'pending'], 'held' => ['info', 'pause'], 'deleted' => ['info', 'trash']][$st] ?? ['bad', 'alert'];
    $why = $m['reason'];
    $sum = match (true) {
        $st === 'blocked' && $v === 'INFECTED' => t('md.sum.virus', $m['virus']),
        $st === 'blocked' && $v === 'BANNED' => t('md.sum.banned', $m['virus']),
        $st === 'blocked' && $v === 'SPAM' => t('md.sum.spam', mscore((float)$m['score'])),
        $st === 'blocked' && $v === 'BAD-HEADER' => t('md.sum.header'),
        $st === 'blocked' => t('md.sum.rejected', $why),
        $st === 'sent' && $junk !== '' => t('md.sum.junk', $junk),
        $st === 'sent' => t('md.sum.sent', mdur(max(0.001, $rc ? max(array_map(fn($r) => max((float)$r['delay'], (float)$r['ts'] - (float)$m['ts']), $rc)) : 0))),
        in_array($st, ['deferred', 'bounced', 'rejected'], true) => t('md.sum.' . $st, $why),
        default => t('md.sum.' . $st),
    };
    if ($st === 'sent' && $junk !== '') [$kind, $icon] = ['warn', 'alert'];
    $o = '<div class="dr-b wide">' . status_box($kind, $icon, t('ms.' . $st), h($sum));

    if ($live) {
        $o .= '<div class="qact">';
        $ids = h(json_encode(array_column($live, 'qid')));
        $held = in_array('hold', array_column($live, 'state'), true);
        foreach (['send' => 'send', $held ? 'release' : 'hold' => $held ? 'play' : 'pause', 'requeue' => 'refresh', 'delete' => 'trash'] as $op => $ic)
            $o .= '<button type="button" class="' . ($op === 'send' ? 'btn' : 'ghost') . ($op === 'delete' ? ' danger' : '') . '" data-op="' . $op . '" data-ids="' . $ids . '">' . mic($ic) . h(t('q.b.' . $op)) . '</button>';
        $o .= '<button type="button" class="ghost" data-headers="' . h($live[0]['qid']) . '">' . mic('log') . h(t('q.b.headers')) . '</button></div><pre class="hdrs" hidden></pre>';
    }

    $refused = in_array($st, ['rejected', 'greylisted'], true);
    $done = array_filter($rc, fn($r) => $r['status'] === 'sent');
    $o .= '<section><h4>' . h(t('md.path')) . '</h4><ol class="journey">'
        . mstep('ok', $m['sasl_user'] !== '' ? 'user' : ($m['client_ip'] !== '' ? 'globe' : 'server'), t('md.s.source'), $m['sasl_user'] !== '' ? $m['sasl_user'] : ($m['client_name'] !== '' && $m['client_name'] !== 'unknown' ? $m['client_name'] : ($m['client_ip'] ?: t('md.local'))),
            [$m['client_ip'], $m['client_ip'] !== '' ? ($m['tls'] !== '' ? strtok($m['tls'], ' ') : t('md.notls')) : ''])
        . mstep($refused ? ($st === 'greylisted' ? 'warn' : 'bad') : 'ok', $refused ? 'x' : 'shield', t($refused ? 'md.s.stop' : 'md.s.server'), $refused ? t('ms.' . $st) : 'Postfix', [$refused ? $m['stage'] : $m['qid'], date('H:i:s', (int)$m['ts'])]);
    if (!$refused) {
        $bad = $st === 'blocked';
        $o .= mstep($scans ? ($bad ? 'bad' : (in_array($v, ['SPAMMY', 'BAD-HEADER', 'UNCHECKED', 'SPAM'], true) ? 'warn' : 'ok')) : 'off', $v === 'INFECTED' ? 'bug' : 'search', t('md.s.filter'), $scans ? (isset(LM['en']['v.' . $v]) ? t('v.' . $v) : $v) : t('md.nofilter'),
            [$m['score'] !== null ? t('md.score') . ' ' . mscore((float)$m['score']) : '', $scans ? mdur(max(array_column($scans, 'ms')) / 1000) : '']);
        $box = array_values(array_unique(array_filter(array_column($rc, 'mailbox')))); $ext = array_values(array_filter(array_column($done, 'relay'), fn($x) => str_contains($x, '[')));
        $o .= mstep($bad ? 'off' : (MSTATUS[$st] === 'on' ? ($junk !== '' ? 'warn' : 'ok') : (MSTATUS[$st] === 'off' ? 'bad' : 'warn')), $ext ? 'globe' : 'inbox', t('md.s.dest'), t('ms.' . $st),
            [$box ? t('md.mailbox', implode(', ', $box)) : ($ext ? (string)strtok($ext[0], '[') : ($live ? t('md.inqueue') : '')), $done ? date('H:i:s', (int)max(array_column($done, 'ts'))) : '']);
    }
    $o .= '</ol></section>';

    $pol = [];
    foreach ($logs as $l) if ($l['prog'] === 'iredapd' && preg_match('/^(?:iredapd )?\[[^\]]+\]:? ((?!RCPT|END-OF).+)$/s', $l['msg'], $mm)) $pol[] = $mm[1];
    foreach (array_unique($pol) as $x) $o .= '<div class="infos"><span>' . h(t('md.policy')) . ': ' . h($x) . '</span></div>';

    if ($scans) {
        $names = []; foreach ($scans as $s) if (preg_match_all('/(\w+)=/', $s['tests'], $mm)) $names = array_merge($names, $mm[1]);
        $names = array_values(array_unique($names));
        $rules = $names ? mq('SELECT name, descr FROM greylistui.sa_rule WHERE name IN (' . implode(',', array_fill(0, count($names), '?')) . ')', $names)->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        $groups = [];   // the same result for more recipients is shown once
        foreach ($scans as $s) {
            $k = $s['verdict'] . '|' . $s['score'] . '|' . $s['tests'] . '|' . $s['detail'];
            if (isset($groups[$k])) $groups[$k]['rcpts'] .= ' ' . $s['rcpts']; else $groups[$k] = $s;
        }
        $o .= '<section class="scans">';
        foreach ($groups as $s) $o .= mail_scan_view($s, $rules, count($groups) > 1);
        $o .= '</section>';
    }

    if ($rc) {
        $o .= '<section><h4>' . h(t('md.rcpts')) . ' <span class="cnt">' . count($rc) . '</span></h4>';
        foreach ($rc as $r) {
            $o .= '<div class="rcp"><div class="rcp-h"><b class="addr">' . h($r['rcpt']) . '</b>' . ($r['orig_to'] !== '' && $r['orig_to'] !== $r['rcpt'] ? '<span class="note">' . h(t('md.origto', $r['orig_to'])) . '</span>' : '')
                . ($r['mailbox'] !== '' ? '<span class="tag' . (preg_match('/junk|spam/i', $r['mailbox']) ? ' wait' : '') . '">' . mic('inbox') . h($r['mailbox']) . '</span>' : '') . mbadge($r['status']) . '</div>';
            if ($r['response'] !== '') $o .= '<p class="resp">' . h($r['response']) . '</p>';
            $kv = array_filter([t('md.relay') => $r['relay'], t('md.enc') => $r['tls'], t('md.dsn') => $r['dsn'], t('md.attempts') => $r['attempts'] > 1 ? (string)$r['attempts'] : '']);
            if ($kv) $o .= '<div class="kv">' . implode('', array_map(fn($k, $x) => '<span><small>' . h($k) . '</small>' . h($x) . '</span>', array_keys($kv), $kv)) . '</div>';
            $d = array_map('floatval', explode('/', $r['delays']));
            if (count($d) === 4 && array_sum($d) > 0) {
                $o .= '<div class="dl4"><div class="dbar">';
                foreach ($d as $i => $x) if ($x > 0) $o .= '<i class="d' . $i . '" style="flex:' . round($x * 1000) . ' 1 0" title="' . h(t('md.d' . ($i + 1)) . ' ' . mdur($x)) . '"></i>';
                $o .= '</div><div class="dleg"><b>' . h(mdur((float)$r['delay'])) . '</b>';
                foreach ($d as $i => $x) $o .= '<span><i class="d' . $i . '"></i>' . h(t('md.d' . ($i + 1)) . ' ' . ($x > 0 ? mdur($x) : '0')) . '</span>';
                $o .= '</div></div>';
            }
            $o .= '</div>';
        }
        $o .= '</section>';
    }

    $find = fn(string $x) => '<a class="dlink" href="' . h(mail_url(['p' => 'all', 'q' => $x, 'dir' => '', 'c' => '', 'from' => '', 'to' => '', 'pg' => 1])) . '" title="' . h(t('md.more') . ' ' . $x) . '">' . h($x) . '</a>';
    $facts = [
        'md.f.sender' => $m['sender'] !== '' ? $find($m['sender']) : '&lt;&gt;', 'md.f.from' => h($m['from_hdr']), 'md.f.user' => $m['sasl_user'] !== '' ? $find($m['sasl_user']) . ' <small>' . h($m['sasl_method']) . '</small>' : '',
        'md.f.client' => $m['client_ip'] !== '' ? h($m['client_name']) . ' ' . $find($m['client_ip']) : '', 'md.f.helo' => h($m['helo']), 'md.f.tls' => h($m['tls']),
        'md.f.msgid' => h($m['message_id']), 'md.f.qids' => implode(' → ', array_map(fn($q) => h($q['qid']), $qids)), 'md.f.origin' => h($m['origin']), 'md.f.mailer' => h($m['mailer']),
        'md.f.size' => $m['size'] > 0 ? h(msize((int)$m['size'])) : '', 'md.f.first' => h(date(t('dt.long'), (int)$m['ts'])), 'md.f.last' => h(date(t('dt.long'), (int)$m['last_ts'])),
    ];
    $o .= '<section><h4>' . h(t('md.facts')) . '</h4><dl class="mf">';
    foreach ($facts as $k => $x) if ($x !== '') $o .= '<div><dt>' . h(t($k)) . '</dt><dd>' . $x . '</dd></div>';
    $o .= '</dl></section><section><h4>' . h(t('md.log')) . ' <span class="cnt">' . h(t('md.lines', count($logs))) . '</span><button type="button" class="ghost cp" data-copy="' . h(t('md.copied')) . '">' . h(t('md.copy')) . '</button></h4><div class="rawlog" data-raw>';
    foreach ($logs as $l) $o .= log_line($l, false);
    return drawer_head(t('md.eyebrow.' . $m['direction']) . ' · ' . date(t('dt.long'), (int)$m['ts']), $m['subject'] !== '' ? $m['subject'] : t('ml.nosubject'), $close) . $o . '</div></section></div>';
}
function log_line(array $l, bool $full): string {
    $cls = ['smtpd' => 'p1', 'postscreen' => 'p1', 'dnsblog' => 'p1', 'cleanup' => 'p2', 'qmgr' => 'p2', 'pickup' => 'p2', 'amavis' => 'p3', 'smtp' => 'p4', 'pipe' => 'p5', 'local' => 'p5', 'dovecot' => 'p5', 'iredapd' => 'p6'][basename($l['prog'])] ?? 'p0';
    $time = $full ? date('Y-m-d H:i:s', (int)$l['ts']) : date('H:i:s', (int)$l['ts']);
    return '<div class="ln l' . (int)$l['level'] . '"><time>' . $time . '</time><span class="pr ' . $cls . '">' . h($l['prog']) . '</span><code>' . h($l['msg']) . '</code>'
        . ($full && $l['mail_id'] ? '<a href="' . h(BASE . '?tab=mail&mid=' . (int)$l['mail_id']) . '" data-mail="' . (int)$l['mail_id'] . '" title="' . h(t('lg.open')) . '" aria-label="' . h(t('lg.open')) . '">' . ICON['chev'] . '</a>' : '') . '</div>';
}

/* ================= queue ================= */

function queue_words(): array {
    $q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 200) : '';
    return array_slice(preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6);
}
/* Messages that went through the queue and are not in it any more */
const QH_WHERE = "m.qid <> '' AND m.id NOT IN (SELECT mail_id FROM greylistui.queue_cleared)
    AND m.id NOT IN (SELECT i.mail_id FROM greylistui.queue w JOIN greylistui.mail_qid i ON i.qid = w.qid)";
function queue_past(): string {
    $w = QH_WHERE; $p = [];
    foreach (queue_words() as $x) {
        $w .= ' AND (m.sender LIKE ? OR m.rcpts LIKE ? OR m.subject LIKE ? OR m.reason LIKE ? OR m.id IN (SELECT mail_id FROM greylistui.mail_qid WHERE qid = ?))';
        array_push($p, mlike($x), mlike($x), mlike($x), mlike($x), preg_match('/^[0-9A-Za-z]{6,20}$/D', $x) ? $x : '-');
    }
    $total = (int)mq("SELECT COUNT(*) FROM greylistui.mail m WHERE $w", $p)->fetchColumn();
    $pages = max(1, (int)ceil($total / MPAGE)); $pg = max(1, min($pages, (int)($_GET['pg'] ?? 1)));
    $rows = mq("SELECT m.*, (SELECT MAX(r.ts) FROM greylistui.mail_rcpt r WHERE r.mail_id = m.id) AS done, (SELECT MAX(r.delay) FROM greylistui.mail_rcpt r WHERE r.mail_id = m.id) AS delay,
        (SELECT MAX(r.attempts) FROM greylistui.mail_rcpt r WHERE r.mail_id = m.id) AS attempts FROM greylistui.mail m WHERE $w ORDER BY m.ts DESC, m.id DESC LIMIT " . MPAGE . ' OFFSET ' . (($pg - 1) * MPAGE), $p)->fetchAll();
    $o = '<div class="card qlist"><div class="card-h"><h2>' . h(t('qh.title')) . ' <span class="cnt">' . mnum($total) . '</span></h2><span>' . h(t('qh.sub')) . '</span></div>';
    if (!$rows) return $o . '<div class="empty">' . mic('queue') . '<br>' . h(t('qh.none')) . '</div></div>';
    $o .= '<div class="qbar"><label class="ck2"><input type="checkbox" data-all aria-label="' . h(t('q.selall')) . '"><span data-selected>' . h(t('q.selall')) . '</span></label><div class="qb"><button type="button" class="ghost danger" data-op="clear" data-sel disabled>' . ICON['trash'] . h(t('qh.clear')) . '</button></div>'
        . '<div class="qb end"><button type="button" class="ghost danger" data-op="clear" data-ids="ALL">' . ICON['trash'] . h(t('qh.clearall')) . '</button></div></div>';
    $day = '';
    foreach ($rows as $m) {
        $d = mday((int)$m['ts']);
        if ($d !== $day) { $o .= '<div class="mday flow">' . h($d) . '</div>'; $day = $d; }
        $rc = array_values(array_filter(explode(' ', $m['rcpts'])));
        $o .= '<div class="qrow past" data-href="' . h(BASE . '?tab=queue&mid=' . $m['id']) . '"><input type="checkbox" value="' . (int)$m['id'] . '" aria-label="' . h($m['subject'] !== '' ? $m['subject'] : $m['qid']) . '"><div class="mmain"><b class="' . ($m['subject'] === '' ? 'nos' : '') . '">' . h($m['subject'] !== '' ? $m['subject'] : t('ml.nosubject')) . '</b>'
            . '<span class="who2"><span>' . h($m['sender'] !== '' ? $m['sender'] : t('ml.bounce')) . '</span>' . ICON['chev'] . '<span>' . h($rc[0] ?? '?') . (count($rc) > 1 ? ' <span class="more">+' . (count($rc) - 1) . '</span>' : '') . '</span></span>'
            . ($m['status'] !== 'sent' && $m['reason'] !== '' ? '<span class="qwhy">' . h($m['reason']) . '</span>' : '') . '</div>' . mbadge($m['status'])
            . '<span class="qmeta"><b>' . date('H:i:s', (int)$m['ts']) . '</b><small>' . h(t('qh.time', mdur(max(0.001, (float)$m['delay'], (float)$m['done'] - (float)$m['ts'])))) . '</small>' . ($m['attempts'] > 1 ? '<small>' . h(t('qh.attempts', (int)$m['attempts'])) . '</small>' : '') . '</span>'
            . '<span class="qi"><button type="button" class="icon-btn danger" data-op="clear" data-ids="[' . (int)$m['id'] . ']" title="' . h(t('qh.clear1')) . '" aria-label="' . h(t('qh.clear1')) . '">' . ICON['trash'] . '</button></span></div>';
    }
    $o .= '</div>';
    if ($pages === 1) return $o;
    $url = fn(int $n) => h(BASE . '?' . http_build_query(array_filter(['tab' => 'queue', 'q' => implode(' ', queue_words()), 'pg' => $n > 1 ? $n : ''], fn($v) => $v !== '')));
    return $o . '<div class="pager"><span>' . h(t('ml.count', mnum($total))) . '</span><span class="pg">' . ($pg > 1 ? '<a class="ghost" data-nav href="' . $url($pg - 1) . '">' . h(t('ml.prev')) . '</a>' : '') . h(t('ml.page', $pg, $pages))
        . ($pg < $pages ? '<a class="ghost" data-nav href="' . $url($pg + 1) . '">' . h(t('ml.next')) . '</a>' : '') . '</span></div>';
}
function queue_body(): string {
    $w = '1 = 1'; $p = [];
    foreach (queue_words() as $x) { $w .= ' AND (q.qid = ? OR q.sender LIKE ? OR q.rcpts LIKE ? OR m.subject LIKE ?)'; array_push($p, $x, mlike($x), mlike($x), mlike($x)); }
    $rows = mq("SELECT q.*, m.subject, m.id AS mid FROM greylistui.queue q LEFT JOIN greylistui.mail_qid i ON i.qid = q.qid LEFT JOIN greylistui.mail m ON m.id = i.mail_id WHERE $w ORDER BY q.arrival DESC LIMIT 2000", $p)->fetchAll();
    $n = mq('SELECT COUNT(*) AS n, IFNULL(SUM(state = \'active\'), 0) AS a, IFNULL(SUM(state = \'deferred\'), 0) AS d, IFNULL(SUM(state = \'hold\'), 0) AS h, IFNULL(SUM(size), 0) AS s, MIN(arrival) AS o FROM greylistui.queue')->fetch();
    $o = '<div class="tiles six">';
    foreach ([['q.total', mnum((int)$n['n'])], ['q.active', mnum((int)$n['a'])], ['q.deferred', mnum((int)$n['d'])], ['q.hold', mnum((int)$n['h'])], ['q.size', msize((int)$n['s'])], ['q.oldest', $n['o'] ? mdur(max(0, time() - (int)$n['o'])) : '–']] as $x)
        $o .= '<div class="tile flat"><span class="tl2">' . h(t($x[0])) . '</span><b>' . h($x[1]) . '</b></div>';
    $o .= '</div>';
    if (!$rows) return $o . '<div class="card"><div class="empty' . ($n['n'] ? '' : ' big') . '">' . ICON[$n['n'] ? 'search' : 'wl'] . '<br>' . h(t($n['n'] ? 'q.empty.f' : 'q.empty')) . '</div></div>' . queue_past() . queue_history();
    $o .= '<div class="card qlist"><div class="card-h"><h2>' . h(t('q.now')) . ' <span class="cnt">' . count($rows) . '</span></h2></div><div class="qbar"><label class="ck2"><input type="checkbox" data-all aria-label="' . h(t('q.selall')) . '"><span data-selected>' . h(t('q.selall')) . '</span></label><div class="qb">';
    foreach (['send' => 'send', 'hold' => 'pause', 'release' => 'play', 'requeue' => 'refresh', 'delete' => 'trash'] as $op => $ic)
        $o .= '<button type="button" class="ghost' . ($op === 'delete' ? ' danger' : '') . '" data-op="' . $op . '" data-sel disabled>' . mic($ic) . h(t('q.b.' . $op)) . '</button>';
    $o .= '</div><div class="qb end"><button type="button" class="btn" data-op="send" data-ids="ALL">' . ICON['send'] . h(t('q.b.sendall')) . '</button><button type="button" class="ghost danger" data-op="delete" data-ids="ALL">' . ICON['trash'] . h(t('q.b.deleteall')) . '</button></div></div>';
    foreach ($rows as $r) {
        $to = json_decode($r['rcpts'], true) ?: []; $why = '';
        foreach ($to as $x) if (!empty($x[1])) { $why = (string)$x[1]; break; }
        $cl = ['active' => 'on', 'incoming' => 'info', 'maildrop' => 'info', 'hold' => 'info'][$r['state']] ?? 'wait';
        $one = h(json_encode([$r['qid']])); $held = $r['state'] === 'hold';
        $o .= '<div class="qrow" data-href="' . h(BASE . '?tab=queue&qid=' . $r['qid']) . '"><input type="checkbox" value="' . h($r['qid']) . '" aria-label="' . h($r['qid']) . '"><div class="mmain"><b class="' . ((string)$r['subject'] === '' ? 'nos' : '') . '">' . h((string)$r['subject'] !== '' ? $r['subject'] : t('ml.nosubject')) . '</b>'
            . '<span class="who2"><span>' . h($r['sender'] !== '' && $r['sender'] !== 'MAILER-DAEMON' ? $r['sender'] : t('ml.bounce')) . '</span>' . ICON['chev'] . '<span>' . h((string)($to[0][0] ?? '')) . (count($to) > 1 ? ' <span class="more">+' . (count($to) - 1) . '</span>' : '') . '</span></span>'
            . ($why !== '' ? '<span class="qwhy">' . h($why) . '</span>' : '') . '</div><span class="badge ' . $cl . '">' . h(isset(LM['en']['q.s.' . $r['state']]) ? t('q.s.' . $r['state']) : $r['state']) . '</span>'
            . '<span class="qmeta"><b>' . h(mdur(max(0, time() - (int)$r['arrival']))) . '</b><small>' . h(msize((int)$r['size'])) . '</small></span>'
            . '<span class="qi"><button type="button" class="icon-btn" data-op="send" data-ids="' . $one . '" title="' . h(t('q.b.send')) . '" aria-label="' . h(t('q.b.send')) . '">' . ICON['send'] . '</button>'
            . '<button type="button" class="icon-btn" data-op="' . ($held ? 'release' : 'hold') . '" data-ids="' . $one . '" title="' . h(t($held ? 'q.b.release' : 'q.b.hold')) . '" aria-label="' . h(t($held ? 'q.b.release' : 'q.b.hold')) . '">' . mic($held ? 'play' : 'pause') . '</button>'
            . '<button type="button" class="icon-btn danger" data-op="delete" data-ids="' . $one . '" title="' . h(t('q.b.delete')) . '" aria-label="' . h(t('q.b.delete')) . '">' . ICON['trash'] . '</button></span></div>';
    }
    return $o . '</div>' . queue_past() . queue_history();
}
function queue_history(): string {
    $rows = mq("SELECT ts, user, action, state, affected, IF(state = 'error', LEFT(result, 300), '') AS result FROM greylistui.queue_action WHERE action <> 'headers' ORDER BY id DESC LIMIT 10")->fetchAll();
    if (!$rows) return '';
    $o = '<div class="card"><div class="card-h"><h2>' . h(t('q.actions')) . '</h2></div><table><thead><tr><th>' . h(t('ml.time')) . '</th><th>' . h(t('q.a.user')) . '</th><th>' . h(t('q.a.what')) . '</th><th class="r">' . h(t('q.a.n')) . '</th><th>' . h(t('q.a.state')) . '</th></tr></thead><tbody>';
    foreach ($rows as $r) $o .= '<tr><td class="time">' . h(date(t('date'), (int)$r['ts'])) . '</td><td class="note">' . h($r['user']) . '</td><td>' . h(t('q.b.' . $r['action'])) . '</td><td class="r num">' . (int)$r['affected'] . '</td><td><span class="badge ' . ($r['state'] === 'done' ? 'on' : ($r['state'] === 'error' ? 'off' : 'wait')) . '">' . h(t('q.a.' . $r['state'])) . '</span> <span class="note">' . h((string)$r['result']) . '</span></td></tr>';
    return $o . '</tbody></table></div>';
}
function queue_page(): string {
    return '<div class="fbar" data-list="queue"><form class="fsearch" method="get" action="' . BASE . '"><input type="hidden" name="tab" value="queue">' . ICON['search'] . '<input type="search" name="q" value="' . h(implode(' ', queue_words())) . '" placeholder="' . h(t('q.search')) . '" autocomplete="off" spellcheck="false" data-q><kbd>/</kbd></form></div><div id="mbody">' . queue_body() . '</div>';
}
/* Adds a request and waits a moment for greylist-ui-maillog to carry it out */
function queue_request(string $action, string $ids): ?array {
    global $user;
    mq('INSERT INTO greylistui.queue_action (ts, user, action, ids) VALUES (?, ?, ?, ?)', [time(), $user, $action, $ids]);
    $id = (int)mdb()->lastInsertId();
    for ($i = 0; $i < 40; $i++) {
        usleep(200000);
        $r = mq('SELECT state, affected, result FROM greylistui.queue_action WHERE id = ?', [$id])->fetch();
        if ($r && ($r['state'] === 'done' || $r['state'] === 'error')) return $r;
    }
    return null;
}
function queue_ids(string $s): ?string {
    if ($s === 'ALL') return $s;
    $a = json_decode($s, true);
    if (!is_array($a) || !$a || count($a) > 5000) return null;
    foreach ($a as $x) if (!is_string($x) || !preg_match('/^[0-9A-Za-z]{6,20}$/D', $x)) return null;
    return json_encode(array_values($a));
}
/* POST actions of these pages; false = not one of them */
function mail_action(string $act, string $back): bool {
    if ($act === 'queue') {
        $op = (string)($_POST['op'] ?? '');
        if ($op === 'clear') {
            $ids = (string)($_POST['ids'] ?? ''); $w = QH_WHERE; $p = [];
            if ($ids !== 'ALL') {
                $p = array_values(array_filter(array_map('intval', array_filter((array)json_decode($ids, true), 'is_scalar'))));
                if (!$p || count($p) > 5000) fail($back, t('err.action'));
                $w .= ' AND m.id IN (' . implode(',', array_fill(0, count($p), '?')) . ')';
            }
            flash(t('qh.done', mq("INSERT IGNORE INTO greylistui.queue_cleared (mail_id) SELECT m.id FROM greylistui.mail m WHERE $w", $p)->rowCount()));
            return true;
        }
        $ids = queue_ids((string)($_POST['ids'] ?? ''));
        if (!in_array($op, QOPS, true) || $ids === null) fail($back, t('err.action'));
        $r = queue_request($op, $ids);
        if ($r === null) flash(t('q.r.wait'), false);
        elseif ($r['state'] === 'error') flash(t('q.r.error', mb_substr((string)$r['result'], 0, 300)), false);
        elseif ((int)$r['affected'] === 0) flash(t('q.r.none'), false);
        else flash(t('q.r.' . $op, (int)$r['affected']));
        return true;
    }
    if ($act === 'queue_headers') {
        $ids = queue_ids((string)($_POST['ids'] ?? ''));
        $r = $ids !== null && $ids !== 'ALL' ? queue_request('headers', $ids) : null;
        header('Content-Type: application/json');
        echo json_encode(['text' => $r && $r['state'] === 'done' && $r['affected'] ? $r['result'] : t($r ? 'q.r.none' : 'q.r.wait')], JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    if ($act === 'retention') {
        $d = (int)($_POST['days'] ?? 365);
        if (!in_array($d, RETENTION, true)) fail($back, t('err.action'));
        mq("INSERT INTO greylistui.setting (name, value) VALUES ('retention', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)", [(string)$d]);
        flash(t('rt.saved'));
        return true;
    }
    return false;
}

/* ================= server log ================= */

function log_filters(): array {
    $g = fn(string $k) => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
    return ['q' => mb_substr($g('q'), 0, 200), 'prog' => preg_match('~^[\w./-]{1,50}$~D', $g('prog')) ? $g('prog') : '', 'lvl' => max(0, min(2, (int)$g('lvl'))), 'to' => max(0, (int)$g('to'))];
}
function log_body(): string {
    $f = log_filters(); $w = '1 = 1'; $p = [];
    if ($f['prog'] !== '') { $w .= ' AND prog LIKE ?'; $p[] = addcslashes($f['prog'], '%_\\') . '%'; }
    if ($f['lvl'] > 0) { $w .= ' AND level >= ?'; $p[] = $f['lvl']; }
    if ($f['q'] !== '') { $w .= ' AND msg LIKE ?'; $p[] = mlike($f['q']); }
    if ($f['to'] > 0) { $w .= ' AND ts <= ?'; $p[] = $f['to']; }
    $rows = mq("SELECT ts, prog, level, msg, mail_id FROM greylistui.mail_log WHERE $w ORDER BY ts DESC, id DESC LIMIT 300", $p)->fetchAll();
    if (!$rows) return '<div class="card"><div class="empty">' . mic('log') . '<br>' . h(t('lg.none')) . '</div></div>';
    $o = '<div class="card"><div class="rawlog full">';
    foreach ($rows as $l) $o .= log_line($l, true);
    $o .= '</div></div>';
    if (count($rows) === 300) $o .= '<div class="pager"><span></span><span class="pg"><a class="ghost" data-nav href="' . h(BASE . '?' . http_build_query(array_filter(['tab' => 'log', 'to' => (int)$rows[299]['ts']] + $f))) . '">' . h(t('ml.next')) . '</a></span></div>';
    return $o;
}
function log_page(): string {
    $f = log_filters();
    $sel = function (string $k, array $o, string $cur): string {
        $s = '<select data-k="' . $k . '">';
        foreach ($o as $v => $l) $s .= '<option value="' . h((string)$v) . '"' . ((string)$v === $cur ? ' selected' : '') . '>' . h($l) . '</option>';
        return $s . '</select>';
    };
    $progs = ['' => t('lg.all'), 'postfix' => 'Postfix', 'postfix/postscreen' => 'postscreen', 'postfix/smtpd' => 'smtpd', 'postfix/submission' => 'submission', 'postfix/smtps' => 'smtps', 'postfix/smtp' => 'smtp', 'postfix/qmgr' => 'qmgr', 'amavis' => 'Amavis', 'dovecot' => 'Dovecot', 'iredapd' => 'iRedAPD', 'clamd' => 'ClamAV'];
    return '<div class="fbar" data-list="log">' . $sel('prog', $progs, $f['prog']) . $sel('lvl', [t('lg.lvl0'), t('lg.lvl1'), t('lg.lvl2')], (string)$f['lvl'])
        . '<label class="live"><input type="checkbox" data-live><i></i>' . h(t('ml.live')) . '</label>'
        . '<form class="fsearch" method="get" action="' . BASE . '"><input type="hidden" name="tab" value="log">' . ICON['search'] . '<input type="search" name="q" value="' . h($f['q']) . '" placeholder="' . h(t('lg.search')) . '" autocomplete="off" spellcheck="false" data-q><kbd>/</kbd></form></div><div id="mbody">' . log_body() . '</div>';
}

/* ================= shared ================= */

function mail_settings(): string {
    if (!mail_ready()) return '';
    $cur = mq("SELECT value FROM greylistui.setting WHERE name = 'retention'")->fetchColumn(); $cur = $cur === false ? 365 : (int)$cur;
    $s = mq("SELECT (SELECT COUNT(*) FROM greylistui.mail) AS m, (SELECT COUNT(*) FROM greylistui.mail_log) AS l, (SELECT IFNULL(SUM(data_length + index_length), 0) FROM information_schema.tables WHERE table_schema = 'greylistui') AS b")->fetch();
    $o = '<div class="card"><div class="card-h"><h2>' . h(t('rt.title')) . '</h2><span>' . h(t('rt.stat', mnum((int)$s['m']), mnum((int)$s['l']), msize((int)$s['b']))) . '</span></div>' . form_open('settings', 'retention', 'class="add"') . '<div class="f"><label for="rdays">' . h(t('rt.label')) . '</label><select id="rdays" name="days">';
    foreach (RETENTION as $d) $o .= '<option value="' . $d . '"' . ($d === $cur ? ' selected' : '') . '>' . h($d === 0 ? t('rt.ever') : ($d === 365 ? t('rt.year') : ($d > 365 ? t('rt.years', intdiv($d, 365)) : t('rt.days', $d)))) . '</option>';
    return $o . '</select></div><button class="btn">' . h(t('b.save')) . '</button></form><div class="hint">' . h(t('rt.hint')) . '</div></div>';
}
/* Parts of a page loaded by JavaScript */
function mail_part(string $tab, string $part): never {
    header('Content-Type: text/html; charset=utf-8');
    try {
        if ($part === 'drawer') echo mail_drawer();
        else echo match ($tab) { 'mail' => mail_body(mail_filters()), 'queue' => queue_body(), default => log_body() };
    } catch (Throwable $e) {
        error_log('greylist-ui: ' . $e);
        http_response_code(500);
    }
    exit;
}
function mail_view(string $tab): string {
    $box = mail_service_box();
    if (!mail_ready()) return $box;
    try {
        $page = match ($tab) { 'mail' => mail_page(), 'queue' => queue_page(), default => log_page() };
    } catch (Throwable $e) {   // never an empty page
        error_log('greylist-ui: ' . $e);
        return $box . status_box('bad', 'alert', t('pg.err'), h(t('pg.err.sub', $e->getMessage())));
    }
    $o = ($box !== '' ? '<div class="svc">' . $box . '</div>' : '') . $page;
    $o .= form_open($tab, 'queue', 'id="qform" hidden data-confirm="" data-title="' . h(t('q.c.title')) . '"') . '<input type="hidden" name="op"><input type="hidden" name="ids"></form>';
    $txt = ['sel' => t('q.sel', 0), 'selall' => t('q.selall'), 'delete' => t('q.c.delete', 0), 'deleteall' => t('q.c.deleteall'), 'requeue' => t('q.c.requeue', 0), 'sendall' => t('q.c.sendall'), 'clear' => t('qh.c.sel', 0), 'clearall' => t('qh.c.all'), 'ok.clear' => t('qh.clear1')];
    foreach (QOPS as $op) $txt['ok.' . $op] = t('q.b.' . $op);
    $open = isset($_GET['mid']) || isset($_GET['qid']);
    return $o . '<dialog class="drawer xl" id="mdrawer"' . ($open ? ' data-open' : '') . '>' . ($open ? mail_drawer() : '') . '</dialog><div class="ctip" hidden></div><script type="application/json" id="mtxt">' . json_encode($txt, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}

const MAIL_CSS = <<<'CSS'
nav .ng{font-size:11px;letter-spacing:.7px;text-transform:uppercase;font-weight:700;color:var(--mute);padding:14px 11px 5px}nav .ng:first-child{padding-top:0}
main.wide{max-width:1480px}
.svc{margin-bottom:16px}
.badge.info{color:#8fc1ff;background:rgba(51,140,237,.13)}.badge.mut{color:var(--mute);background:rgba(255,255,255,.05)}
.fbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:16px}
.fbar select{width:auto;min-width:170px;background-color:var(--panel)}
.seg2{display:inline-flex;padding:3px;gap:2px;border:1px solid var(--line);border-radius:11px;background:var(--panel)}
.seg2 a{padding:6px 12px;border-radius:8px;color:var(--soft);text-decoration:none;font-size:13px;font-weight:600;transition:.15s;white-space:nowrap}
.seg2 a:hover{color:var(--text)}.seg2 a.on{color:#fff;background:linear-gradient(135deg,rgba(139,124,255,.32),rgba(139,124,255,.14));box-shadow:inset 0 0 0 1px rgba(139,124,255,.35)}
.live{display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:var(--mute);cursor:pointer;padding:7px 12px;border:1px solid var(--line);border-radius:11px;background:var(--panel)}
.live input{position:absolute;opacity:0;width:1px;height:1px}.live i{width:8px;height:8px;border-radius:50%;background:var(--mute)}
.live:has(input:checked){color:var(--ok);border-color:rgba(52,211,153,.35)}.live input:checked+i{background:var(--ok);animation:p 2.4s infinite}.live:has(input:focus-visible){box-shadow:0 0 0 3px rgba(139,124,255,.3)}
.fsearch{flex:1 1 380px;display:flex;align-items:center;gap:9px;padding:0 13px;border:1px solid var(--line);border-radius:11px;background:var(--panel);transition:.15s;margin:0}
.fsearch:focus-within{border-color:var(--acc);box-shadow:0 0 0 3px rgba(139,124,255,.18)}.fsearch svg{color:var(--mute);width:16px;height:16px}
.fsearch input{border:0;background:none;box-shadow:none!important;padding:9px 0}.fsearch kbd{font:11px var(--mono);color:var(--mute);border:1px solid var(--line2);border-radius:5px;padding:0 6px;line-height:18px}.fsearch:focus-within kbd{display:none}
.range summary{list-style:none;display:inline-flex;align-items:center;gap:7px;font-size:13px;font-weight:600;color:var(--mute);cursor:pointer;padding:7px 4px}.range summary svg{width:15px;height:15px}.range[open]{flex-basis:100%;order:9}
.range>div{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;padding-top:8px}.range label{font-size:12px;color:var(--mute);display:grid;gap:4px}.range .ghost{text-decoration:none;padding:8px 12px}
#mbody{transition:opacity .15s}#mbody.busy{opacity:.55}
.tiles{display:grid;grid-template-columns:repeat(6,1fr);gap:12px;margin-bottom:16px}
.tile{--c:var(--acc);position:relative;display:block;padding:14px 16px 13px;border-radius:14px;border:1px solid var(--line);background:linear-gradient(160deg,color-mix(in srgb,var(--c) 9%,var(--panel)),var(--panel) 60%);text-decoration:none;color:inherit;transition:.15s;overflow:hidden}
.tile.flat{background:var(--panel)}a.tile:hover{border-color:color-mix(in srgb,var(--c) 55%,var(--line));transform:translateY(-1px)}
.tile.on{border-color:var(--c);box-shadow:0 0 0 1px var(--c),0 12px 34px -18px var(--c)}
.tl2{display:flex;align-items:center;gap:8px;color:var(--soft);font-size:12.5px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.tl2 i{width:9px;height:9px;border-radius:3px;background:var(--c);flex:none}
.tile b{display:block;font-size:25px;font-weight:650;letter-spacing:-.5px;margin-top:3px}
.card.pad{padding:18px 20px 14px}.ch{display:flex;justify-content:space-between;gap:12px;align-items:baseline;margin-bottom:14px;flex-wrap:wrap}.ch h2{font-size:15px;margin:0;font-weight:600}.ch span{font-size:12.5px;color:var(--mute)}
.mchart{display:flex;gap:10px;height:172px;padding-bottom:24px}
.yax{display:flex;flex-direction:column;justify-content:space-between;font-size:11.5px;color:var(--mute);text-align:right;min-width:26px;margin:-8px 0;font-variant-numeric:tabular-nums}
.plot{flex:1;display:flex;position:relative;min-width:0;border-bottom:1px solid var(--line2);background:linear-gradient(var(--line),var(--line)) 0 0/100% 1px no-repeat,linear-gradient(var(--line),var(--line)) 0 50%/100% 1px no-repeat}
.col{flex:1 1 0;min-width:0;position:relative;display:flex;align-items:flex-end;justify-content:center;padding:0 1px;text-decoration:none}
.col:hover,.col:focus-visible{background:rgba(255,255,255,.045);outline:0}
.stack{display:flex;flex-direction:column;gap:2px;width:100%;max-width:24px;border-radius:4px 4px 0 0;overflow:hidden;transition:height .3s}.stack i{min-height:2px;display:block}.col:hover .stack{filter:brightness(1.15)}
.col em{position:absolute;top:calc(100% + 6px);left:0;font-style:normal;font-size:11.5px;color:var(--mute);white-space:nowrap}
.ctip{position:fixed;z-index:60;pointer-events:none;min-width:170px;padding:10px 13px;border-radius:11px;background:#1d2330;border:1px solid var(--line2);box-shadow:0 18px 50px -12px rgba(0,0,0,.8);font-size:12.5px;color:var(--soft)}
.ctip b{color:var(--text)}.ctip .h{display:flex;justify-content:space-between;gap:16px;margin-bottom:6px}.ctip .w{display:grid;grid-template-columns:12px auto 1fr;gap:7px;align-items:center;line-height:1.7}.ctip .w i{height:3px;border-radius:2px}
.mtable{margin-top:8px;font-size:12.5px;color:var(--mute)}.mtable summary{cursor:pointer}.mtable .tw{max-height:300px;overflow:auto;margin-top:8px}.mtable th,.mtable td{padding:6px 12px;white-space:nowrap}
.mday{padding:9px 20px;font-size:12px;font-weight:700;color:var(--mute);background:var(--bg2);border-bottom:1px solid var(--line);position:sticky;top:0;z-index:2}
.card.mlist,.card.qlist{overflow:clip}
.mrow{display:grid;grid-template-columns:34px minmax(0,1fr) auto 122px 62px 62px;gap:14px;align-items:center;padding:11px 20px;border-bottom:1px solid var(--line);color:inherit;text-decoration:none;transition:background .12s}
.mrow:last-child{border-bottom:0}.mrow:hover,.mrow:focus-visible{background:rgba(139,124,255,.06);outline:0}.mrow.sel{background:rgba(139,124,255,.11);box-shadow:inset 2px 0 0 var(--acc)}
.mdir{width:32px;height:32px;border-radius:10px;display:grid;place-items:center;color:#8fc1ff;background:rgba(51,140,237,.13)}.mdir.out{color:#4fe0c4;background:rgba(0,168,136,.15)}.mdir.int{color:var(--soft);background:rgba(255,255,255,.06)}.mdir svg{width:16px;height:16px;stroke-width:2.2}
.mmain{min-width:0;display:grid;gap:1px}.mmain>b{font-weight:600;font-size:14px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mmain>b.nos{color:var(--mute);font-weight:500}
.who2{display:flex;align-items:center;gap:5px;font-size:12.5px;color:var(--soft);min-width:0}.who2>span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.who2 svg{width:12px;height:12px;color:var(--mute)}.more{color:var(--mute);font-size:11.5px}
.mtags{display:flex;gap:7px;align-items:center;justify-content:flex-end}
.tag{display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:600;border-radius:7px;padding:2px 8px;color:var(--soft);background:rgba(255,255,255,.06);white-space:nowrap}.tag svg{width:13px;height:13px}.tag.off{color:var(--bad);background:rgba(251,113,133,.12)}.tag.wait{color:var(--warn);background:rgba(251,191,36,.12)}
.score{font:600 12px var(--mono);min-width:42px;text-align:center;border-radius:7px;padding:3px 6px;color:var(--soft);background:rgba(255,255,255,.05)}.score.wait{color:var(--warn);background:rgba(251,191,36,.12)}.score.off{color:var(--bad);background:rgba(251,113,133,.12)}
.msz,.mtm{font-size:12.5px;color:var(--mute);text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}.mtm{color:var(--soft)}
.pager{display:flex;justify-content:space-between;align-items:center;color:var(--mute);font-size:13px;margin:-4px 4px 20px;flex-wrap:wrap;gap:10px}.pg{display:inline-flex;gap:12px;align-items:center}.pg a{text-decoration:none}
/* message */
.drawer.xl{width:min(920px,100vw)}.drawer.xl .dr-h h2{font-family:inherit}
.journey{list-style:none;margin:0;padding:0;display:grid;grid-auto-flow:column;grid-auto-columns:1fr}
.journey li{--k:var(--ok);position:relative;padding:0 10px;text-align:center;display:grid;gap:1px;justify-items:center;align-content:start;min-width:0}
.journey li.bad{--k:var(--bad)}.journey li.warn{--k:var(--warn)}.journey li.off{--k:var(--mute)}
.journey li+li:before{content:"";position:absolute;top:22px;right:calc(50% + 28px);left:calc(-50% + 28px);height:2px;border-radius:2px;background:linear-gradient(90deg,var(--line2),var(--k))}
.ji{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;color:var(--k);background:color-mix(in srgb,var(--k) 13%,transparent);box-shadow:inset 0 0 0 1px color-mix(in srgb,var(--k) 35%,transparent);margin-bottom:8px}
.journey small{color:var(--mute);font-size:11.5px}.journey b{font-size:13.5px;overflow-wrap:anywhere}.journey li>span:not(.ji){font-size:12px;color:var(--soft);overflow-wrap:anywhere}
.scan+.scan{margin-top:26px;padding-top:6px;border-top:1px solid var(--line)}.scan-h{font-weight:600;margin:12px 0}.scan h4+.st{margin-bottom:22px}
.gauge{--k:var(--ok);padding:18px 20px 16px;border:1px solid var(--line);border-radius:14px;background:var(--bg2)}.gauge.wait{--k:var(--warn)}.gauge.off{--k:var(--bad)}
.gv{display:flex;align-items:center;gap:18px;margin-bottom:22px}.gv b{font-size:40px;line-height:1;font-weight:680;letter-spacing:-1.5px;color:var(--k)}.gv span{color:var(--soft);font-size:13.5px;line-height:1.5;overflow-wrap:anywhere;min-width:0}
.gbar{position:relative;display:flex;gap:2px;height:8px}.gbar i{border-radius:4px;background:rgba(52,211,153,.32)}.gbar .g2{background:rgba(251,191,36,.45);min-width:4px}.gbar .g3{background:rgba(251,113,133,.38)}
.gbar u{position:absolute;top:50%;width:18px;height:18px;margin:-9px 0 0 -9px;border-radius:50%;background:var(--k);box-shadow:0 0 0 3px var(--bg2),0 0 20px var(--k)}
.gl{position:relative;height:18px;margin-top:9px;font-size:11.5px;color:var(--mute)}.gl span{position:absolute;white-space:nowrap}.gl .a{transform:translateX(calc(-100% - 2px))}.gl .b{transform:translateX(2px)}
.rules{margin-top:12px;border:1px solid var(--line);border-radius:14px;overflow:hidden}
.rl{display:grid;grid-template-columns:minmax(0,1fr) 150px 58px;gap:16px;align-items:center;padding:9px 16px;border-top:1px solid var(--line)}.rl.hd{border:0;font-size:11.5px;color:var(--mute);font-weight:600;padding:7px 16px;background:var(--bg2)}
.rl b{font:600 12.5px var(--mono);display:block;overflow-wrap:anywhere}.rl small{color:var(--soft);font-size:12.5px;line-height:1.4;display:block}.rl .r{text-align:right}.rl .num.pos{color:var(--bad)}.rl .num.neg{color:var(--ok)}
.dv{position:relative;height:8px;background:linear-gradient(var(--line2),var(--line2)) 50% 0/1px 100% no-repeat}.dv i{position:absolute;top:0;bottom:0;min-width:2px}.dv .pos{left:50%;background:var(--bad);border-radius:0 4px 4px 0}.dv .neg{right:50%;background:var(--ok);border-radius:4px 0 0 4px}
.infos{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}.infos span{font-size:12px;color:var(--mute);border:1px solid var(--line);border-radius:8px;padding:4px 10px;overflow-wrap:anywhere}.infos .ok{color:var(--ok);border-color:rgba(52,211,153,.3)}
.rcp{border:1px solid var(--line);border-radius:14px;padding:13px 16px;background:var(--bg2);margin-bottom:10px}.rcp-h{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.rcp-h .badge{margin-left:auto}
.resp{margin:9px 0 0;font:12.5px/1.55 var(--mono);color:var(--soft);overflow-wrap:anywhere}
.kv{display:flex;flex-wrap:wrap;gap:8px 26px;margin-top:11px;font-size:13px}.kv span{overflow-wrap:anywhere}.kv small{display:block;color:var(--mute);font-size:11.5px}
.dl4{margin-top:13px}.dbar{display:flex;gap:2px;height:6px}.dbar i{border-radius:3px;min-width:3px}.d0{background:#338ced}.d1{background:#e76624}.d2{background:#00a888}.d3{background:#d28e05}
.dleg{display:flex;flex-wrap:wrap;gap:4px 16px;margin-top:7px;font-size:12px;color:var(--mute)}.dleg b{color:var(--text)}.dleg span{display:inline-flex;align-items:center;gap:6px}.dleg i{width:8px;height:8px;border-radius:3px}
.mf{margin:0;border:1px solid var(--line);border-radius:14px;overflow:hidden}.mf>div{display:grid;grid-template-columns:180px minmax(0,1fr);gap:14px;padding:8px 16px;border-top:1px solid var(--line)}.mf>div:first-child{border:0}.mf dt{color:var(--mute);font-size:13px}.mf dd{margin:0;font:12.5px/1.6 var(--mono);overflow-wrap:anywhere}
.cp{margin-left:auto;text-transform:none;letter-spacing:0;padding:3px 10px!important;font-size:12px!important}
.rawlog{border:1px solid var(--line);border-radius:12px;background:#090b0f;padding:6px 0}.rawlog.full{border:0;border-radius:0}
.ln{display:grid;grid-template-columns:auto 190px minmax(0,1fr) auto;gap:12px;padding:3px 14px;font:12px/1.6 var(--mono);align-items:baseline}.ln:hover{background:rgba(255,255,255,.03)}
.ln time{color:var(--mute);white-space:nowrap}.ln code{font:inherit;color:var(--soft);overflow-wrap:anywhere;white-space:pre-wrap}.ln .pr{color:var(--soft);white-space:nowrap}.pr.p1{color:#7cb8ff}.pr.p2{color:#9aa6b8}.pr.p3{color:#b9adff}.pr.p4{color:#4fe0c4}.pr.p5{color:#f3c15a}.pr.p6{color:#ff9cc0}
.ln.l1{background:rgba(251,191,36,.06)}.ln.l1 code{color:var(--warn)}.ln.l2{background:rgba(251,113,133,.09)}.ln.l2 code{color:var(--bad)}.ln a{color:var(--mute);display:inline-grid;place-items:center;width:24px;height:20px}.ln a:hover{color:var(--acc)}.ln a svg{width:14px;height:14px}
.qact{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}.qact button,.qb button{display:inline-flex;align-items:center;gap:7px;padding:7px 12px}.qact svg,.qb svg{width:15px;height:15px}
.ghost.danger:hover{color:var(--bad);border-color:rgba(251,113,133,.5);background:rgba(251,113,133,.08)}
.hdrs{margin:12px 0 0;padding:14px;max-height:340px;overflow:auto;border:1px solid var(--line);border-radius:12px;background:#090b0f;font:12px/1.55 var(--mono);color:var(--soft);white-space:pre-wrap;overflow-wrap:anywhere}
/* queue */
.qbar{display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:12px 20px;border-bottom:1px solid var(--line);background:color-mix(in srgb,var(--bg2) 94%,transparent);position:sticky;top:0;z-index:3}
.ck2{display:inline-flex;align-items:center;gap:11px;font-size:13px;font-weight:600;color:var(--soft);cursor:pointer;min-width:112px}.qb{display:flex;gap:7px;flex-wrap:wrap}.qb.end{margin-left:auto}
.qlist input[type=checkbox]{width:17px;height:17px;margin:0;padding:0;accent-color:var(--acc);cursor:pointer;flex:none}
.qrow{display:grid;grid-template-columns:17px minmax(0,1fr) auto 78px auto;gap:14px;align-items:center;padding:12px 20px;border-bottom:1px solid var(--line);cursor:pointer;transition:background .12s}.qrow:last-child{border:0}.qrow:hover{background:rgba(139,124,255,.05)}.qrow:has(input:checked){background:rgba(139,124,255,.10)}
.qrow.past{grid-template-columns:17px minmax(0,1fr) 122px 116px auto}.qrow.past .badge{justify-self:start}.mday.flow{position:static}.qrow.past .qwhy{color:var(--mute)}
.card-h h2 .cnt{margin-left:6px}
.qwhy{font-size:12.5px;color:var(--warn);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.qmeta{text-align:right}.qmeta b{display:block;font-size:13px;font-weight:600;white-space:nowrap}.qmeta small{color:var(--mute);font-size:12px}
.empty.big{padding:70px 20px;font-size:15px}.empty.big svg{width:46px;height:46px;color:var(--ok);opacity:1;padding:11px;border-radius:50%;background:rgba(52,211,153,.12);margin-bottom:14px}
@media (max-width:1150px){.tiles{grid-template-columns:repeat(3,1fr)}}
@media (max-width:760px){nav .ng{display:none}.tiles{grid-template-columns:repeat(2,1fr)}.mrow{grid-template-columns:32px minmax(0,1fr) auto;gap:4px 12px;padding:11px 14px}.mrow .mtags{grid-column:2;grid-row:2;justify-content:flex-start}.mrow .mst{grid-column:3;grid-row:1}.mrow .mtm{grid-column:3;grid-row:2}.mrow .msz{display:none}
.qrow,.qrow.past{grid-template-columns:17px minmax(0,1fr) auto;padding:12px 14px}.qrow .qmeta{display:none}.qrow .qi{grid-column:2/-1}.seg2{overflow-x:auto;max-width:100%}.journey{grid-auto-flow:row;gap:16px}.journey li{grid-template-columns:44px 1fr;justify-items:start;text-align:left;column-gap:14px}.journey .ji{grid-row:1/6}.journey li>*:not(.ji){grid-column:2}.journey li+li:before{display:none}
.rl{grid-template-columns:minmax(0,1fr) 52px}.rl>:nth-child(2){display:none}.mf>div{grid-template-columns:1fr;gap:0}.ln{grid-template-columns:auto minmax(0,1fr) auto}.ln code{grid-column:1/-1}.gv{align-items:flex-start;flex-direction:column;gap:8px}.dr-b,.dr-h{padding-left:16px;padding-right:16px}}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
CSS;

const MAIL_JS = <<<'JS'
(function () {
  var bar = document.querySelector('[data-list]'), body = document.getElementById('mbody'), dr = document.getElementById('mdrawer');
  if (!bar || !body) return;
  var kind = bar.dataset.list, txt = JSON.parse(document.getElementById('mtxt').textContent), url = new URL(location.href), seq = 0;
  ['mid', 'qid'].forEach(function (k) { url.searchParams.delete(k); });
  function part(u, p) { var x = new URL(u, location.href); x.searchParams.set('part', p); return x; }
  function get(u) { return fetch(u, { credentials: 'same-origin', redirect: 'error' }).then(function (r) { if (!r.ok) throw 0; return r.text(); }); }
  function checked(list) { return Array.prototype.map.call((list || body).querySelectorAll('.qrow input:checked'), function (c) { return c.value; }); }
  function load(quiet) {
    var n = ++seq, keep = checked(), open = body.querySelector('.mtable[open]');
    if (!quiet) body.classList.add('busy');
    return get(part(url, 'list')).then(function (t) {
      if (n !== seq) return;
      if (quiet && JSON.stringify(checked()) !== JSON.stringify(keep)) keep = checked();
      body.innerHTML = t; body.classList.remove('busy');
      if (open && body.querySelector('.mtable')) body.querySelector('.mtable').open = true;
      keep.forEach(function (v) { var c = body.querySelector('.qrow input[value="' + v + '"]'); if (c) c.checked = true; });
      count();
    }).catch(function () { if (n === seq) body.classList.remove('busy'); });
  }
  function go(u) {
    url = new URL(u, location.href);
    history.replaceState(null, '', url);
    document.querySelectorAll('.fbar .seg2 a').forEach(function (a) {
      var custom = url.searchParams.get('from') || url.searchParams.get('to');
      var v = url.searchParams.get(a.dataset.k) || (a.dataset.k === 'p' ? (custom ? '-' : '24h') : '');
      a.classList.toggle('on', v === a.dataset.v);
    });
    bar.querySelectorAll('input[data-k]').forEach(function (i) { i.value = url.searchParams.get(i.dataset.k) || ''; });
    tip.hidden = true;
    return load();
  }
  function param(k, v) {
    var u = new URL(url); u.searchParams.delete('pg'); if (kind === 'log') u.searchParams.delete('to');
    if (k === 'p') { u.searchParams.delete('from'); u.searchParams.delete('to'); }
    if (v) u.searchParams.set(k, v); else u.searchParams.delete(k);
    return u;
  }
  bar.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-k]'); if (!a || e.ctrlKey || e.metaKey) return;
    e.preventDefault(); go(param(a.dataset.k, a.dataset.v));
  });
  bar.addEventListener('change', function (e) { if (e.target.dataset.k) go(param(e.target.dataset.k, e.target.value)); });
  var q = bar.querySelector('[data-q]'), timer;
  if (q) {
    q.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { go(param('q', q.value.trim())); }, 300); });
    q.form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); go(param('q', q.value.trim())); });
    q.addEventListener('keydown', function (e) { if (e.key === 'Escape') { q.value = ''; go(param('q', '')); q.blur(); } });
    document.addEventListener('keydown', function (e) { var a = document.activeElement; if (e.key === '/' && !(a && /INPUT|SELECT|TEXTAREA/.test(a.tagName))) { e.preventDefault(); q.focus(); } });
  }

  /* live refresh */
  var live = bar.querySelector('[data-live]');
  if (live) {
    try { live.checked = localStorage.getItem('glui_live') !== '0'; } catch (e) { live.checked = true; }
    live.addEventListener('change', function () { try { localStorage.setItem('glui_live', live.checked ? '1' : '0'); } catch (e) {} if (live.checked) load(true); });
  }
  setInterval(function () {
    var modal = document.getElementById('modal');
    if (document.hidden || dr.open || (modal && modal.open) || body.matches('.busy') || (live && !live.checked)) return;
    if (url.searchParams.get('pg') || (kind === 'log' && url.searchParams.get('to')) || String(getSelection())) return;
    load(true);
  }, 5000);

  /* message drawer */
  function openMail(u, row) {
    document.body.classList.add('loading');
    get(part(u, 'drawer')).then(function (t) {
      dr.innerHTML = t; document.body.classList.remove('loading');
      body.querySelectorAll('.sel').forEach(function (x) { x.classList.remove('sel'); }); if (row) row.classList.add('sel');
      history.replaceState(null, '', u);
      if (!dr.open) dr.showModal();
      dr.querySelector('.dr-b').scrollTop = 0;
    }).catch(function () { location.href = u; });
  }
  dr.addEventListener('close', function () { history.replaceState(null, '', url); });
  dr.addEventListener('click', function (e) {
    if (e.target === dr || e.target.closest('[data-close]')) { e.preventDefault(); dr.close(); return; }
    var c = e.target.closest('[data-copy]');
    if (c) {
      var lines = Array.prototype.map.call(dr.querySelectorAll('[data-raw] .ln'), function (l) { return Array.prototype.map.call(l.children, function (x) { return x.textContent; }).join(' '); }).join('\n');
      navigator.clipboard.writeText(lines).then(function () { c.textContent = c.dataset.copy; });
    }
    var hb = e.target.closest('[data-headers]');
    if (hb) {
      var out = dr.querySelector('.hdrs'), fd = new FormData(document.getElementById('qform'));
      fd.set('act', 'queue_headers'); fd.set('ids', JSON.stringify([hb.dataset.headers])); hb.disabled = true;
      fetch(document.getElementById('qform').getAttribute('action'), { method: 'POST', body: fd, credentials: 'same-origin', redirect: 'error' }).then(function (r) { return r.json(); })
        .then(function (j) { out.textContent = j.text; out.hidden = false; }).finally(function () { hb.disabled = false; });
    }
  });
  if (dr.hasAttribute('data-open') && dr.showModal) dr.showModal();
  body.addEventListener('click', function (e) {
    if (e.ctrlKey || e.metaKey || e.target.closest('button,input,label')) return;
    var a = e.target.closest('a[data-mail]'), n = e.target.closest('a[data-nav]'), r = e.target.closest('.qrow');
    if (a) { e.preventDefault(); openMail(a.href, a.classList.contains('mrow') ? a : null); }
    else if (n) { e.preventDefault(); go(n.href); if (n.closest('.pager') && kind !== 'queue') scrollTo({ top: 0, behavior: 'smooth' }); }
    else if (r && !String(getSelection())) openMail(new URL(r.dataset.href, location.href).href, r);
  });

  /* queue */
  function count() {
    body.querySelectorAll('.qlist').forEach(function (list) {
      var all = list.querySelector('[data-all]'); if (!all) return;
      var n = checked(list).length, total = list.querySelectorAll('.qrow').length;
      all.checked = n > 0 && n === total; all.indeterminate = n > 0 && n < total;
      list.querySelector('[data-selected]').textContent = n ? txt.sel.replace('0', n) : txt.selall;
      list.querySelectorAll('[data-sel]').forEach(function (b) { b.disabled = !n; });
    });
  }
  body.addEventListener('change', function (e) {
    if (e.target.matches('[data-all]')) e.target.closest('.qlist').querySelectorAll('.qrow input').forEach(function (c) { c.checked = e.target.checked; });
    count();
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-op]'); if (!b) return;
    var f = document.getElementById('qform'), op = b.dataset.op, ids = b.hasAttribute('data-sel') ? JSON.stringify(checked(b.closest('.qlist'))) : b.dataset.ids, all = ids === 'ALL';
    f.elements.op.value = op; f.elements.ids.value = ids;
    var ask = op === 'delete' ? (all ? txt.deleteall : txt.delete) : op === 'clear' ? (all ? txt.clearall : txt.clear) : op === 'requeue' ? txt.requeue : all ? txt.sendall : '';
    if (dr.open) dr.close();
    if (!ask) { document.body.classList.add('loading'); f.submit(); return; }
    f.dataset.confirm = all ? ask : ask.replace('0', JSON.parse(ids).length);
    f.dataset.ok = txt['ok.' + op]; f.dataset.danger = op === 'delete' || op === 'clear' ? '1' : '';
    f.requestSubmit();
  });

  /* chart tooltip */
  var tip = document.querySelector('.ctip');
  function show(c) {
    var d = JSON.parse(c.dataset.tip), r = c.getBoundingClientRect();
    tip.textContent = '';
    function el(p, n, cl, s) { var x = document.createElement(n); if (cl) x.className = cl; if (s !== undefined) x.textContent = s; p.appendChild(x); return x; }
    var head = el(tip, 'div', 'h'); el(head, 'span', '', d.t); el(head, 'b', '', d.n);
    d.r.forEach(function (x) { var w = el(tip, 'div', 'w'); el(w, 'i').style.background = x[2]; el(w, 'b', '', x[1]); el(w, 'span', '', x[0]); });
    tip.hidden = false;
    tip.style.left = Math.max(8, Math.min(innerWidth - tip.offsetWidth - 8, r.left + r.width / 2 - tip.offsetWidth / 2)) + 'px';
    tip.style.top = Math.max(8, r.top - tip.offsetHeight + 10) + 'px';
  }
  ['pointerover', 'focusin'].forEach(function (ev) { body.addEventListener(ev, function (e) { var c = e.target.closest('.col'); if (c) show(c); else tip.hidden = true; }); });
  body.addEventListener('pointerleave', function () { tip.hidden = true; });
  addEventListener('scroll', function () { tip.hidden = true; }, { passive: true });
})();
JS;
