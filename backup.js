'use strict';
/* The page Backups. Everything is drawn here, the server only answers with data. */
(() => {
/* Every visible text of the page: [English, Czech]. */
const TEXT = {
  settings: ['Game settings', 'Nastavení hry'],
  password: ['Password', 'Heslo'],
  server: ['Server', 'Server'],
  working: ['Working…', 'Pracuji…'],
  value: ['Company value', 'Hodnota firmy'],
  name: ['Name', 'Jméno'],
  address: ['Address', 'Adresa'],
  save: ['Save', 'Uložit'],
  on: ['on', 'zapnuto'],
  off: ['off', 'vypnuto'],
  file: ['File', 'Soubor'],
  size: ['Size', 'Velikost'],
  time: ['Time', 'Čas'],
  upload: ['Upload a save', 'Nahrát uloženou hru'],
  download: ['Download', 'Stáhnout'],
  delete: ['Delete', 'Smazat'],
  delete_ask: ['Delete {0}?', 'Smazat {0}?'],
  delete_help: ['The file is removed from the server for good.', 'Soubor se ze serveru odstraní natrvalo.'],
  run: ['Run', 'Spustit'],
  who: ['Who', 'Kdo'],
  action: ['Action', 'Akce'],
  nothing_yet: ['Nothing recorded yet.', 'Zatím žádné záznamy.'],
  never: ['never', 'nikdy'],
  remove: ['Remove', 'Odebrat'],
  cancel: ['Cancel', 'Zrušit'],
  ok: ['OK', 'OK'],
  edit: ['Edit', 'Upravit'],
  change: ['Change', 'Změnit'],
  set: ['Set', 'Nastavit'],
  copy: ['Copy', 'Kopírovat'],
  copied: ['Copied', 'Zkopírováno'],
  show_value: ['Show', 'Zobrazit'],
  not_set: ['not set', 'není nastaveno'],
  repeat_password: ['Repeat the password', 'Heslo znovu'],
  password_saved: ['Password saved', 'Heslo uloženo'],
  status: ['Status', 'Stav'],
  kind: ['Type', 'Druh'],
  state: ['State', 'Stav'],
  place: ['Position', 'Pozice'],
  days: ['Days', 'Dní'],
  e_passwords_differ: ['The two passwords differ.', 'Hesla se neshodují.'],
  plan_every: ['How often', 'Jak často'],
  plan_off: ['Never', 'Nikdy'],
  plan_day: ['Every day', 'Každý den'],
  plan_week: ['Every week', 'Každý týden'],
  plan_weekday: ['Day', 'Den'],
  plan_zone: ['Time of the server, it is {0} there now ({1}).', 'Čas serveru, teď je tam {0} ({1}).'],
  e_internal: ['Something failed on the server:', 'Na serveru se něco nepovedlo:'],
  e_network: ['The web service did not answer.', 'Webová služba neodpověděla.'],
  backups: ['Backups', 'Zálohy'],
  close: ['Close', 'Zavřít'],
  saved: ['Saved', 'Uloženo'],
  bk_about: ['One backup holds the whole mail server: all databases, all mailboxes, configuration, certificates, DKIM keys and everything else that is needed to build the server again after a disaster. It is locked with your password and goes to every place that is switched on.', 'Jedna záloha obsahuje celý poštovní server: všechny databáze, všechny schránky, konfiguraci, certifikáty, DKIM klíče i všechno ostatní, z čeho se server po havárii znovu postaví. Je zamčená vaším heslem a posílá se do každého zapnutého úložiště.'],
  bk_need_password: ['Set a password of the backups first', 'Nejdřív nastavte heslo záloh'],
  bk_need_place: ['Add a place where the backups go', 'Přidejte úložiště, kam se zálohy pošlou'],
  bk_never: ['No backup has been made yet', 'Zatím žádná záloha nevznikla'],
  bk_good: ['The last backup has reached every place', 'Poslední záloha došla do všech úložišť'],
  bk_bad: ['The last backup failed', 'Poslední záloha se nepovedla'],
  bk_partly: ['The last backup has not reached every place', 'Poslední záloha nedošla do všech úložišť'],
  bk_last: ['Last', 'Naposledy'],
  bk_next: ['Next', 'Další'],
  bk_no_plan: ['only by hand', 'jen ručně'],
  bk_locked: ['Locked', 'Zamčeno'],
  bk_locked_yes: ['with a password (AES-256)', 'heslem (AES-256)'],
  bk_locked_no: ['no password', 'chybí heslo'],
  bk_places: ['Places', 'Úložiště'],
  bk_places_on: ['{0} of {1} switched on', 'zapnuto {0} z {1}'],
  bk_tried: ['Tried', 'Vyzkoušeno'],
  bk_ok: ['can be restored', 'lze obnovit'],
  bk_not_ok: ['cannot be restored', 'nelze obnovit'],
  bk_now: ['Back up now', 'Zálohovat teď'],
  bk_try_newest: ['Try the newest', 'Vyzkoušet nejnovější'],
  bk_here: ['Download here', 'Stáhnout sem'],
  bk_from_file: ['Restore from a file…', 'Obnovit ze souboru…'],
  bk_guide: ['How to restore', 'Jak zálohu obnovit'],
  bk_step: ['Step {0} of {1}', 'Krok {0} z {1}'],
  bks_database: ['Copying the databases {0}', 'Kopíruji databáze {0}'],
  bks_pack: ['Packing and locking {0}', 'Balím a zamykám {0}'],
  bks_send: ['Sending to {0}', 'Posílám do {0}'],
  bks_fetch: ['Fetching the backup', 'Stahuji zálohu'],
  bks_check: ['Checking the contents {0}', 'Kontroluji obsah {0}'],
  bks_open: ['Checking the backup {0}', 'Kontroluji zálohu {0}'],
  bks_before: ['Saving what is here now', 'Ukládám současný stav'],
  bks_database_back: ['Restoring the databases {0}', 'Obnovuji databáze {0}'],
  bks_done: ['Finishing', 'Dokončuji'],
  bk_run_good: ['The backup is done', 'Záloha je hotová'],
  bk_check_good: ['The backup can be restored', 'Zálohu lze obnovit'],
  bk_restored: ['The backup was restored', 'Záloha je obnovená'],
  bk_restored_login: ['The backup was restored. Sign in again.', 'Záloha je obnovená. Přihlaste se znovu.'],
  bk_trials: ['Tried backups', 'Vyzkoušené zálohy'],
  bk_clear: ['Clear the list', 'Vymazat seznam'],
  bk_plan: ['schedule', 'plán'],
  bkc_fetch: ['Fetched from the place', 'Stažena z úložiště'],
  bkc_password: ['The password is known', 'Heslo je k dispozici'],
  bkc_files: ['Opens, all files are complete', 'Otevře se, všechny soubory jsou v pořádku'],
  bkc_database: ['All databases read to their end', 'Všechny databáze se přečtou až do konce'],
  bkc_rows: ['No table is missing', 'Nechybí žádná tabulka'],
  bkc_admin: ['A global administrator is in it', 'Je v ní globální správce'],
  bkc_secrets: ['Settings of the backups and places are in it', 'Je v ní nastavení záloh a úložišť'],
  bkc_config: ['The configuration of the mail server is in it', 'Je v ní konfigurace poštovního serveru'],
  bk_when: ['When, how many and the password', 'Kdy, kolik a heslo'],
  bk_every_help: ['A backup to every place that is switched on.', 'Záloha do všech zapnutých úložišť.'],
  bk_keep: ['Backups kept at each place', 'Kolik záloh v úložišti nechat'],
  bk_keep_help: ['The oldest ones go first, the newest one never.', 'Mažou se nejstarší, nejnovější nikdy.'],
  bk_days: ['And none older than (days)', 'A žádnou starší než (dní)'],
  bk_days_help: ['0: only the number decides.', '0: rozhoduje jen počet.'],
  bk_verify: ['Try backups', 'Zkoušet zálohy'],
  bk_verify_after: ['After every backup', 'Po každé záloze'],
  bk_verify_week: ['Once a week', 'Jednou týdně'],
  bk_verify_help: ['Fetches the newest backup and checks that it can be restored. Nothing is changed.', 'Stáhne nejnovější zálohu a ověří, že půjde obnovit. Nic se přitom nemění.'],
  bk_password: ['Password of the backups', 'Heslo záloh'],
  bk_password_set: ['set', 'nastaveno'],
  bk_password_none: ['not set', 'není nastaveno'],
  bk_password_help: ['Keep it outside this server too. Nobody can open the backups without it, not even you.', 'Mějte ho i mimo tento server. Bez něj zálohy nikdo neotevře, ani vy.'],
  bk_password_ask: ['Every new backup is locked with it. Older backups keep the password they were made with. Write it down somewhere else than on this server.', 'Zamkne se jím každá nová záloha. Starší zálohy mají dál to heslo, se kterým vznikly. Uložte si ho jinam než na tento server.'],
  bk_strong: ['Make a strong one and copy it', 'Vytvořit silné a zkopírovat'],
  bk_where: ['Where they go', 'Kam chodí'],
  bk_add: ['Add a place', 'Přidat úložiště'],
  bk_no_places: ['No places yet. Add a folder of this server or another server.', 'Zatím žádné úložiště. Přidejte složku na tomto serveru, nebo jiný server.'],
  bk_only_here: ['The backups are only on this server. When its disk fails, they are lost with it. Add another server too.', 'Zálohy jsou jen na tomto serveru. Když selže jeho disk, přijdete i o ně. Přidejte i jiný server.'],
  bk_folder: ['Folder on this server', 'Složka na tomto serveru'],
  bkk_folder: ['A local folder or a mounted disk. The quickest one, but it does not survive a failure of the server.', 'Místní složka nebo připojený disk. Nejrychlejší, ale výpadek serveru nepřežije.'],
  bkk_sftp: ['A server with SSH, a NAS or a hosting. The best choice.', 'Server s SSH, NAS nebo hosting. Nejlepší volba.'],
  bkk_scp: ['A server with SSH that has no SFTP.', 'Server s SSH, který neumí SFTP.'],
  bkk_ftps: ['FTP encrypted with TLS.', 'FTP šifrované pomocí TLS.'],
  bkk_ftp: ['Without encryption, only for your own network.', 'Bez šifrování, jen pro vlastní síť.'],
  bkk_smb: ['A shared folder of Windows, Samba or a NAS.', 'Sdílená složka Windows, Samby nebo NASu.'],
  bkt_here: ['only on this server', 'jen na tomto serveru'],
  bkt_key: ['SSH key', 'SSH klíč'],
  bkt_host_ok: ['server is trusted', 'ověřený server'],
  bkt_host_no: ['server not confirmed yet', 'server zatím neověřen'],
  bkt_plain: ['not encrypted', 'nešifrováno'],
  bkt_tls: ['TLS certificate checked', 'TLS certifikát se ověřuje'],
  bkt_tls_ca: ['own authority', 'vlastní autorita'],
  bkt_tls_pin: ['one certificate only', 'jen jeden certifikát'],
  bkt_tls_none: ['certificate not checked', 'certifikát se neověřuje'],
  bkt_client: ['client certificate', 'klientský certifikát'],
  bkt_smb: ['encrypted SMB', 'šifrované SMB'],
  bk_enabled: ['Backups go here', 'Zálohy jdou sem'],
  bk_nothing_sent: ['Nothing sent here yet', 'Zatím sem nic neodešlo'],
  bk_try: ['Try', 'Vyzkoušet'],
  bk_there: ['Backups there', 'Zálohy tam'],
  bk_there_at: ['Backups at {0}', 'Zálohy v úložišti {0}'],
  bk_none_there: ['There are no backups.', 'Žádné zálohy tam nejsou.'],
  bk_other_server: ['from {0}', 'ze serveru {0}'],
  bk_check_one: ['Try', 'Vyzkoušet'],
  bk_remove_ask: ['Remove the place {0}?', 'Odebrat úložiště {0}?'],
  bk_remove_help: ['Backups will not go there any more. Those that are there stay.', 'Zálohy už tam nepůjdou. Ty, které tam jsou, zůstanou.'],
  bk_try_good: ['It works.', 'Funguje to.'],
  bk_try_good_help: ['A small file was written, read and removed.', 'Malý soubor se zapsal, přečetl a smazal.'],
  bk_try_bad: ['It does not work.', 'Nefunguje to.'],
  bk_try_steps: ['Went well: {0}', 'V pořádku: {0}'],
  bkx_open: ['signing in', 'přihlášení'],
  bkx_write: ['writing', 'zápis'],
  bkx_list: ['listing', 'výpis'],
  bkx_read: ['reading', 'čtení'],
  bkx_remove: ['removing', 'mazání'],
  bk_place: ['Where', 'Kde'],
  bk_login: ['Signing in', 'Přihlášení'],
  bk_login_ssh: ['A key (below), a password, or both.', 'Klíč (níže), heslo, nebo obojí.'],
  bf_name: ['Name', 'Jméno'],
  bf_kind: ['Kind', 'Druh'],
  bf_path: ['Folder', 'Složka'],
  bf_host: ['Server', 'Server'],
  bf_port: ['Port', 'Port'],
  bf_user: ['User', 'Uživatel'],
  bf_password: ['Password', 'Heslo'],
  bf_share: ['Share', 'Sdílená složka'],
  bf_domain: ['Domain', 'Doména'],
  bf_ca: ['Certificate of the authority (PEM)', 'Certifikát autority (PEM)'],
  bf_pin: ['SHA-256 fingerprint', 'Otisk SHA-256'],
  bf_tlsCheck: ['Checking the server', 'Ověření serveru'],
  bf_sshCert: ['SSH certificate of the key (only when the server wants it)', 'SSH certifikát klíče (jen když ho server chce)'],
  bk_folder_help: ['A full path. The folder is made when it is missing.', 'Celá cesta. Když složka chybí, vytvoří se.'],
  bk_folder_warn: ['When the disk of this server fails, these backups are lost with it. Use another server too.', 'Když selže disk tohoto serveru, přijdete i o tyto zálohy. Přidejte ještě jiný server.'],
  bk_path_help: ['Made when it is missing. Without / at the beginning it is in the home folder.', 'Když chybí, vytvoří se. Bez / na začátku je v domovské složce.'],
  bk_path_smb: ['Inside the share, empty for its top.', 'Uvnitř sdílené složky, prázdné znamená přímo v ní.'],
  bk_domain_help: ['Only for a Windows domain.', 'Jen pro doménu Windows.'],
  bk_passive: ['Passive mode (right behind a router or a firewall)', 'Pasivní režim (správně za routerem nebo firewallem)'],
  bk_implicit: ['TLS from the beginning (port 990)', 'TLS od začátku (port 990)'],
  bk_smb_encrypt: ['Encrypt the transfer (SMB 3)', 'Šifrovat přenos (SMB 3)'],
  bk_ftp_warn: ['FTP sends your user name and password unencrypted. The backup itself is locked.', 'FTP posílá jméno a heslo nešifrovaně. Samotná záloha je zamčená.'],
  bk_password_keep: ['saved, empty keeps it', 'uložené, prázdné ho nechá'],
  bk_ssh_key: ['SSH key', 'SSH klíč'],
  bk_ssh_key_help: ['Safer than a password. The private half stays on this server, the other server gets only the public one.', 'Bezpečnější než heslo. Soukromá půlka zůstane na tomto serveru, druhý server dostane jen veřejnou.'],
  bk_key_new: ['Make a key', 'Vytvořit klíč'],
  bk_key_own: ['Use your own', 'Použít vlastní'],
  bk_forget: ['Forget', 'Zapomenout'],
  bk_key_new_ask: ['Replace the key?', 'Nahradit klíč?'],
  bk_key_new_help: ['The current key stops working here. The public half of the new one has to be put on the other server.', 'Současný klíč se tu přestane používat. Veřejnou půlku nového je potřeba dát na druhý server.'],
  bk_key_own_help: ['Paste a private key (OpenSSH or PEM).', 'Vložte soukromý klíč (OpenSSH nebo PEM).'],
  bk_key_password: ['Password of the key, if it has one', 'Heslo klíče, pokud nějaké má'],
  bk_choose_file: ['Choose a file', 'Vybrat soubor'],
  bk_pub: ['The public half:', 'Veřejná půlka:'],
  bk_pub_command: ['Run this on the other server as {0}:', 'Na druhém serveru spusťte jako {0}:'],
  bk_host_key: ['Key of the server', 'Klíč serveru'],
  bk_host_key_help: ['The server proves itself with this key. If it ever shows another one, nothing is sent.', 'Tímhle klíčem se server prokazuje. Kdyby někdy ukázal jiný, nic se neodešle.'],
  bk_host_none: ['Not confirmed yet. Click Try and compare the fingerprint.', 'Zatím neověřen. Klikněte na Vyzkoušet a porovnejte otisk.'],
  bk_host_new: ['The server shows this key for the first time:', 'Server poprvé ukázal tento klíč:'],
  bk_host_help: ['Compare it with the output of this command on the server: ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub', 'Porovnejte ho s výstupem tohoto příkazu na serveru: ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub'],
  bk_host_trust: ['It is my server, trust it', 'Je to můj server, důvěřovat'],
  bk_host_forget: ['Forget the old key of the server', 'Zapomenout starý klíč serveru'],
  bk_tls: ['Encryption', 'Šifrování'],
  bk_tls_check: ['How to recognize the server', 'Podle čeho poznat server'],
  bk_tls_system: ['A certificate of a public authority', 'Certifikát od veřejné autority'],
  bk_tls_ca: ['A certificate of my own authority', 'Certifikát od vlastní autority'],
  bk_tls_pin: ['Exactly one certificate (self-signed)', 'Přesně jeden certifikát (podepsaný sám sebou)'],
  bk_tls_none: ['Do not check', 'Neověřovat'],
  bk_tls_none_warn: ['Anybody on the way can pretend to be the server and learn the password.', 'Kdokoli po cestě se může vydávat za server a zjistit heslo.'],
  bk_pin_help: ['Try fills it in by itself.', 'Vyzkoušet ho doplní samo.'],
  bk_cert_seen: ['The server has shown this certificate:', 'Server ukázal tento certifikát:'],
  bk_cert_help: ['If the server is yours, trust exactly this certificate. When it is replaced, you will have to confirm the new one.', 'Pokud je server váš, důvěřujte přesně tomuto certifikátu. Až se vymění, bude potřeba potvrdit nový.'],
  bk_cert_trust: ['Trust this certificate', 'Důvěřovat certifikátu'],
  bk_until: ['valid until {0}', 'platí do {0}'],
  bk_client_cert: ['Client certificate', 'Klientský certifikát'],
  bk_client_help: ['Only when the server wants it.', 'Jen když ho server vyžaduje.'],
  bk_cert_new: ['Make one', 'Vytvořit'],
  bk_cert_own: ['Use your own', 'Použít vlastní'],
  bk_cert_own_help: ['A PEM with the certificate and its key, or a PFX file.', 'PEM s certifikátem i klíčem, nebo soubor PFX.'],
  bk_password_other: ['This backup has another password than the one set here.', 'Tato záloha má jiné heslo, než je tu nastavené.'],
  bk_restore: ['Restore', 'Obnovit'],
  bk_restore_ask: ['Restore this backup?', 'Obnovit tuto zálohu?'],
  bk_restore_nothing: ['Choose at least one part.', 'Vyberte aspoň jednu část.'],
  bk_made: ['Made', 'Vznikla'],
  bk_versions: ['Versions', 'Verze'],
  bk_admins: ['Administrators', 'Správci'],
  bk_restore_app: ['iRedMailu-greylist-ui', 'iRedMailu-greylist-ui'],
  bk_restore_app_help: ['Mail history, its settings, and the settings and places of the backups.', 'Historie pošty, její nastavení a nastavení i úložiště záloh.'],
  bk_restore_help: ['The databases and the configuration that are here now are saved first into {0} on the server. If a service does not start, they are returned.', 'Současné databáze a konfigurace se nejdřív uloží na serveru do {0}. Když některá služba nenaběhne, vrátí se.'],
  bk_sent: ['What was sent', 'Co se odeslalo'],
  bk_reached: ['Reached', 'Kam došla'],
  bk_old_stay: ['old backups could not be removed: {0}', 'staré zálohy se nepodařilo smazat: {0}'],
  e_bak_field: ['Check the field “{0}”.', 'Zkontrolujte pole „{0}“.'],
  e_bak_connect: ['The server does not answer.', 'Server neodpovídá.'],
  e_bak_login: ['The server refused the user name, the password or the key.', 'Server odmítl jméno, heslo nebo klíč.'],
  e_bak_no_login: ['Enter a password or make a key.', 'Zadejte heslo, nebo vytvořte klíč.'],
  e_bak_transfer: ['The transfer failed.', 'Přenos se nepovedl.'],
  e_bak_folder: ['It is not possible to write into this folder.', 'Do této složky nejde zapisovat.'],
  e_bak_folder_there: ['The folder cannot be made or written into.', 'Složku nejde vytvořit nebo se do ní nedá zapisovat.'],
  e_bak_share: ['The server has no such share.', 'Taková sdílená složka na serveru není.'],
  e_bak_tool: ['A program is missing on this server. Install it with: dnf install', 'Na serveru chybí program. Nainstalujte ho příkazem: dnf install'],
  e_bak_cert: ['The certificate of the server cannot be verified.', 'Certifikát serveru se nedá ověřit.'],
  e_bak_pin: ['The server shows another certificate than the trusted one.', 'Server ukazuje jiný certifikát, než kterému důvěřujete.'],
  e_bak_client_cert: ['The client certificate cannot be used. It needs its key and the right password.', 'Klientský certifikát nejde použít. Musí mít svůj klíč a správné heslo.'],
  e_bak_host_key: ['The server shows another key than the trusted one. Somebody may be pretending to be it, or it was reinstalled. Nothing was sent.', 'Server ukazuje jiný klíč než ten ověřený. Buď se za něj někdo vydává, nebo byl přeinstalován. Nic se neodeslalo.'],
  e_bak_no_host_key: ['The key of the server is not confirmed yet. Click Try.', 'Klíč serveru zatím není ověřený. Klikněte na Vyzkoušet.'],
  e_bak_key: ['This is not a usable private key.', 'Tohle není použitelný soukromý klíč.'],
  e_bak_key_locked: ['The key needs its password.', 'Klíč potřebuje své heslo.'],
  e_bak_ssh_cert: ['The SSH certificate does not belong to this key.', 'SSH certifikát nepatří k tomuto klíči.'],
  e_bak_password_again: ['The server has changed, so enter its password again.', 'Server se změnil, zadejte proto jeho heslo znovu.'],
  e_bak_no_target: ['This place does not exist any more.', 'Toto úložiště už neexistuje.'],
  e_bak_many: ['There can be 20 places at most.', 'Úložišť může být nejvýš 20.'],
  e_bak_nowhere: ['No place is switched on.', 'Žádné úložiště není zapnuté.'],
  e_bak_none_there: ['There is no backup of this server.', 'Není tam žádná záloha tohoto serveru.'],
  e_bak_not_there: ['The file was sent, but the place does not show it complete.', 'Soubor se odeslal, ale v úložišti není celý.'],
  e_bak_not_everywhere: ['The backup has not reached every place.', 'Záloha nedošla do všech úložišť.'],
  e_bak_busy: ['Another backup or restore is running.', 'Právě běží jiná záloha nebo obnova.'],
  e_bak_space: ['There is not enough free space on the server.', 'Na serveru není dost volného místa.'],
  e_bak_database: ['The database could not be copied.', 'Databázi se nepodařilo zkopírovat.'],
  e_bak_no_password: ['Set a password of the backups first.', 'Nejdřív nastavte heslo záloh.'],
  e_bak_password_short: ['The password needs at least 10 characters.', 'Heslo musí mít aspoň 10 znaků.'],
  e_bak_check: ['The backup did not pass the check.', 'Záloha neprošla kontrolou.'],
  e_bak_not_backup: ['This is not a backup of this application.', 'Tohle není záloha z této aplikace.'],
  e_bak_damaged: ['The backup is damaged.', 'Záloha je poškozená.'],
  e_bak_wrong_password: ['The password does not fit.', 'Heslo nesedí.'],
  e_bak_newer: ['The backup is from a newer version of this application. Update it first.', 'Záloha je z novější verze této aplikace. Nejdřív ji aktualizujte.'],
  e_bak_no_admin: ['There is no administrator in the backup, nobody could sign in.', 'V záloze není žádný správce, nikdo by se nepřihlásil.'],
  e_bak_file_gone: ['The prepared file is not there any more, start again.', 'Připravený soubor už není k dispozici, začněte znovu.'],
  e_bak_database_back: ['A database could not be restored.', 'Databázi se nepodařilo obnovit.'],
  e_bak_restore_back: ['The mail server did not start with the restored state, so the previous one was returned.', 'Poštovní server s obnoveným stavem nenaběhl, proto se vrátil předchozí.'],
  e_bak_restore_broken: ['The restore failed and the previous state could not be returned completely.', 'Obnova se nepovedla a předchozí stav se nepodařilo úplně vrátit.'],
  text: ['Text', 'Text'],
  bks_files_back: ['Putting files back {0}', 'Vracím soubory {0}'],
  bks_services: ['Starting the services', 'Spouštím služby'],
  bks_upload: ['Uploading the file {0}', 'Nahrávám soubor {0}'],
  bkc_keys: ['Certificates and DKIM keys are in it', 'Jsou v ní certifikáty a DKIM klíče'],
  bkc_mail: ['Messages are in it', 'Jsou v ní zprávy'],
  bk_logs: ['Logs too', 'I logy'],
  bk_logs_help: ['Adds /var/log and the daily SQL dumps of iRedMail. The mail history of this application is always in the backup.', 'Přidá /var/log a denní SQL výpisy iRedMailu. Historie pošty z této aplikace je v záloze vždycky.'],
  bk_extra: ['Other folders', 'Další složky'],
  bk_extra_help: ['Everything of iRedMail is found by itself. Add only your own folders, separated by commas.', 'Vše od iRedMailu se najde samo. Přidejte jen vlastní složky, oddělené čárkou.'],
  bk_system: ['System', 'Systém'],
  bk_in_it: ['In it', 'Obsahuje'],
  bk_in_it_text: ['{0} databases, {1} domains, {2} mailboxes', 'databází: {0}, domén: {1}, schránek: {2}'],
  bk_restore_server: ['Mail server', 'Poštovní server'],
  bk_restore_server_help: ['Databases, accounts and configuration as they were. Mail services stop for a moment. Accounts, passwords, contacts and calendars changed since the backup are lost.', 'Databáze, účty a konfigurace tak, jak byly. Poštovní služby se na chvíli zastaví. O změny účtů, hesel, kontaktů a kalendářů od vzniku zálohy se přijde.'],
  bk_restore_mail: ['Mailboxes', 'Schránky'],
  bk_restore_mail_help: ['Missing messages are returned. Messages that are here stay, nothing is deleted.', 'Vrátí chybějící zprávy. Ty, které tu jsou, zůstanou, nic se nemaže.'],
  bk_messages: ['messages: {0}', 'zpráv: {0}'],
  bk_skipped: ['files that could not be read: {0}', 'nepřečtených souborů: {0}'],
  unlock_title: ['Confirm your password', 'Potvrďte své heslo'],
  unlock_help: ['Backups hold the whole server, so they are opened only with the password of the administrator {0}. You will not be asked again until you sign in the next time.', 'Zálohy obsahují celý server, proto se otevřou jen s heslem správce {0}. Do příštího přihlášení se to nebude opakovat.'],
  unlock_ok: ['Continue', 'Pokračovat'],
  e_login: ['You were signed out. Reload the page.', 'Byli jste odhlášeni. Načtěte stránku znovu.'],
  e_form: ['The page has expired. Reload it.', 'Platnost stránky vypršela. Načtěte ji znovu.'],
  e_bak_service: ['The backup service does not answer. On the server: systemctl status greylist-ui-backup', 'Služba záloh neodpovídá. Na serveru: systemctl status greylist-ui-backup'],
  e_bak_unlock: ['Confirm your password first.', 'Nejdřív potvrďte své heslo.'],
  e_bak_locked: ['Too many wrong passwords. Try again in 15 minutes.', 'Příliš mnoho chybných hesel. Zkuste to znovu za 15 minut.'],
  e_bak_password_bad: ['The password is wrong.', 'Heslo není správné.'],
  bf_extra: ['Other folders', 'Další složky'],
  again: ['Try again', 'Zkusit znovu'],
};
const {base: BASE, lang: LANG, csrf: CSRF, user: USER} = JSON.parse(document.getElementById('backup-data').textContent);
const S = {backups: null};
const $ = (id) => document.getElementById('bk-' + id);
const ICONS = {folder: 'M3 6h6l2 2h10v11H3z', terminal: 'M3 5h18v14H3zM7 9.500l3 2.5-3 2.500M12.5 15H17', lock: 'M5 11h14v9H5zM8 11V8a4 4 0 0 1 8 0v3', network: 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM3 12h18M12 3c2.500 2.700 3.700 5.700 3.700 9s-1.200 6.300-3.700 9c-2.500-2.700-3.700-5.700-3.700-9S9.500 5.700 12 3z',
  share: 'M4 5h16v10H4zM9 19h6M12 15v4', trash: 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5', close: 'M6 6l12 12M18 6L6 18', eye: 'M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12zM12 9.500a2.500 2.500 0 1 0 0 5 2.500 2.500 0 0 0 0-5', eyeoff: 'M4 4l16 16M9.500 5.900A9 9 0 0 1 12 5.500c6 0 9.500 6.500 9.500 6.500a17 17 0 0 1-2.700 3.400M6.200 7.700A16 16 0 0 0 2.500 12S6 18.500 12 18.500a9 9 0 0 0 4-.9', copy: 'M9 9h11v11H9zM5 15H4V4h11v1'};

function t(key, ...args) {
  const x = TEXT[key];
  return (x ? x[LANG === 'cs' ? 1 : 0] : key).replace(/\{(\d)\}/g, (_, i) => (args[i] === undefined ? '' : args[i])).trim();
}
const locale = () => (LANG === 'cs' ? 'cs-CZ' : 'en-GB');
const num = (n) => new Intl.NumberFormat(locale()).format(n);
const when = (d) => new Date(d).toLocaleString(locale(), {dateStyle: 'medium', timeStyle: 'short'});
function size(n) {
  let i = 0;
  while (n >= 1024 && i < 4) { n /= 1024; i++; }
  return `${new Intl.NumberFormat(locale(), {maximumFractionDigits: i > 1 && n < 100 ? 1 : 0}).format(n)} ${['B', 'kB', 'MB', 'GB', 'TB'][i]}`;
}
/** Makes an element. Classes and identifiers get the prefix bk-, so that they never meet those of the other pages. */
function h(tag, props, ...kids) {
  const e = document.createElement(tag);
  for (const [k, v] of Object.entries(props || {})) {
    if (v == null || v === false) continue;
    if (k.startsWith('on')) e.addEventListener(k.slice(2), v);
    else if (k === 'class') e.className = v.split(' ').filter(Boolean).map((c) => 'bk-' + c).join(' ');
    else if (k === 'id') e.id = 'bk-' + v;
    else if (k === 'style') Object.assign(e.style, v);
    else if (k in e && k !== 'list' && typeof v !== 'string') e[k] = v;
    else if (k === 'value' && k in e) e.value = v;
    else e.setAttribute(k, v === true ? '' : v);
  }
  e.append(...kids.flat(9).filter((x) => x != null && x !== false));
  if (tag === 'select' && props && props.value === undefined) { const i = [...e.options].findIndex((o) => o.hasAttribute('selected') || o.selected); if (i >= 0) e.selectedIndex = i; }
  return e;
}
function icon(n) {
  const s = document.createElementNS('http://www.w3.org/2000/svg', 'svg'), p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
  s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('aria-hidden', 'true'); p.setAttribute('d', ICONS[n]); s.append(p);
  return s;
}
const button = (label, onclick, cls, more) => h('button', {class: 'btn ' + (cls || ''), type: 'button', onclick, ...more}, label);
class ApiError extends Error {}
function errorText(d) {
  const code = d.error || 'internal', text = TEXT['e_' + code] ? t('e_' + code, code === 'bak_field' ? t('bf_' + d.detail) : '') : t('e_internal') + ' ' + code;
  return d.detail && code !== 'bak_field' ? `${text} ${d.detail}` : text;
}
/** Asks the server. A long answer comes later, and the password is asked for when it is needed. */
async function api(body, query = '', opt = null) {
  let d;
  try {
    const r = await fetch(`${BASE}?tab=backups&api=1${query}`, opt || {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(body)});
    d = await r.json();
  } catch (e) { throw new ApiError(t('e_network')); }
  if (d.later) return api({action: 'later', id: d.later});
  if (d.error === 'bak_unlock' && !(body && body.action === 'job') && await unlock()) return api(body, query, opt);
  if (!d.error || (body && ['job', 'try', 'later'].includes(body.action) && d.error && ('kind' in d || 'steps' in d || 'step' in d))) return d;
  const err = new ApiError(errorText(d));
  err.code = d.error;
  throw err;
}
async function unlock() {
  for (let help = t('unlock_help', USER); ;) {
    const d = await ask({title: t('unlock_title'), help, ok: t('unlock_ok'), fields: passwordField('password', 'password', {required: true, autocomplete: 'current-password'})});
    if (!d) return false;
    try { await api({action: 'login', password: d.password}); return true; } catch (e) { help = e.message; }
  }
}
function toast(text, bad) {
  const host = [...document.querySelectorAll('dialog[open]')].pop() || document.body;
  const old = $('toasts'); if (old) old.remove();
  const n = h('div', {id: 'toasts', class: bad ? 'bad' : 'good', role: bad ? 'alert' : 'status'}, text);
  host.append(n);
  clearTimeout(toast.timer); toast.timer = setTimeout(() => n.remove(), bad ? 9000 : 4000);
}
const report = (e) => { if (!(e instanceof ApiError)) console.error(e); toast(e.message, true); };
/** Runs a handler of an event and reports what went wrong. */
function act(fn, done) {
  return async (ev) => {
    const b = ev && ev.currentTarget instanceof HTMLButtonElement ? ev.currentTarget : null;
    if (b) b.disabled = true;
    try { await fn(ev); if (done) toast(t(done)); } catch (e) { report(e); } finally { if (b) b.disabled = false; }
  };
}
/** Asks a question in a dialog, gives the values of its form or null. */
function ask({title, help, ok, bad, fields, check, wide}) {
  return new Promise((resolve) => {
    let result = null;
    const problem = h('div', {class: 'note bad', role: 'alert', hidden: true});
    const form = h('form', {method: 'dialog', onsubmit: (e) => {
      const data = Object.fromEntries(new FormData(form)), wrong = check && check(data);
      if (wrong) { e.preventDefault(); problem.textContent = wrong; problem.hidden = false; return; }
      result = data;
    }}, h('h2', {}, title), help && h('p', {class: 'soft'}, help), problem, fields,
      h('div', {class: 'row ask-foot'}, h('button', {class: 'btn', type: 'button', onclick: () => d.close()}, t('cancel')), h('button', {class: 'btn go' + (bad ? ' danger' : '')}, ok)));
    const d = h('dialog', {class: 'ask' + (wide ? ' wide' : ''), 'aria-label': title}, form);
    d.addEventListener('close', () => { d.remove(); resolve(result); });
    document.body.append(d);
    d.showModal();
    const first = form.querySelector('input:not([type=checkbox]),select,textarea'); if (first) first.focus();
  });
}
function passwordField(name, label, props) {
  const i = h('input', {name, type: 'password', autocomplete: 'off', ...props});
  const b = h('button', {class: 'icon', type: 'button', title: t('show_value'), 'aria-label': t('show_value'), 'aria-pressed': 'false', onclick: () => { const on = i.type === 'password'; i.type = on ? 'text' : 'password'; b.replaceChildren(icon(on ? 'eyeoff' : 'eye')); b.setAttribute('aria-pressed', String(on)); i.focus(); }}, icon('eye'));
  return h('label', {class: 'field'}, h('b', {}, t(label)), h('span', {class: 'secret'}, i, b));
}
const samePasswords = (d) => (d.repeat === d.password ? null : t('e_passwords_differ'));
async function copyText(text) { try { await navigator.clipboard.writeText(text); toast(t('copied')); } catch (e) { await ask({title: t('copy'), ok: t('ok'), fields: h('input', {value: text, readOnly: true})}); } }
const copyButton = (get) => h('button', {class: 'icon', type: 'button', title: t('copy'), 'aria-label': t('copy'), onclick: () => copyText(get())}, icon('copy'));

const KINDS = {folder: ['folder', 'bk_folder'], sftp: ['terminal', 'SFTP'], scp: ['terminal', 'SCP'], ftps: ['lock', 'FTPS'], ftp: ['network', 'FTP'], smb: ['share', 'SMB']};
const kindName = (k) => (k === 'folder' ? t('bk_folder') : KINDS[k][1]);
const kindIcon = (k) => h('span', {class: 'kind-icon', 'aria-hidden': 'true'}, icon(KINDS[k][0]));
const bk = (action, more) => api({action, ...more});
const bkDo = (action, more, done) => act(async () => { await bk(action, more); if (done) toast(t(done)); await loadBackups(); drawView(); });
const runOk = (r) => !r.error && !(r.targets || []).some((x) => x.error);
let backupTimer = null, waiting = null, following = 0; // the number of the work whose end is awaited, -1 for the next one

async function loadBackups() {
  S.backups = await bk('state');
  refreshTop();
  const j = S.backups.job;
  if (j.running) following = j.id; else if (following && (following === -1 || following === j.id)) { following = 0; jobDone(j); return; }
  watchBackup();
}
/** Follows a running work and draws only its progress, so that nobody is disturbed while typing. */
function watchBackup() {
  clearTimeout(backupTimer);
  if (!S.backups || !S.backups.job.running) return;
  backupTimer = setTimeout(async () => {
    const kind = S.backups.job.kind;
    try {
      const j = await bk('job');
      S.backups.job = j;
      const box = $('backup-job'); if (box) box.replaceChildren(jobProgress(j));
      if (!j.running) { if (following === j.id) { following = 0; await jobDone(j); } return; }
    } catch (e) {
      // A restore may sign everybody out, and the web server restarts at its end.
      if (kind === 'restore' && ['login', 'bak_unlock'].includes(e.code)) { toast(t('bk_restored_login')); setTimeout(() => location.reload(), 4000); return; }
      if (['login', 'bak_unlock'].includes(e.code)) { report(e); return; }
    }
    watchBackup();
  }, 1000);
}
async function jobDone(j) {
  const w = waiting; waiting = null;
  if (j.restart && j.ok) { toast(t('bk_restored_login')); setTimeout(() => location.reload(), 5000); return; }
  if (j.kind === 'restore' && j.ok) toast(t('bk_restored'));
  if (j.kind === 'check' && j.ok) toast(t('bk_check_good'));
  if (j.kind === 'run' && j.ok) toast(t('bk_run_good'));
  if (!j.ok) toast(errorText(j), true);
  try { await loadBackups(); } catch (e) { report(e); }
  refreshView();
  if (w) w(j);
}
/** Starts a work and waits for its end. */
async function job(action, more) {
  await bk(action, more);
  const end = new Promise((r) => { waiting = r; });
  following = -1;
  await loadBackups(); drawView();
  return end;
}
function jobProgress(j) {
  const text = t('bks_' + j.step, j.what || '');
  return h('div', {class: 'stack', style: {gap: '8px'}}, h('div', {class: 'row', role: 'status'}, h('b', {class: 'grow'}, j.step ? text : t('working')), j.whole ? h('span', {class: 'soft'}, t('bk_step', j.done, j.whole)) : null),
    h('div', {class: 'busy-bar'}, h('i', {style: {width: `${j.whole ? Math.max(6, (j.done - 0.5) / j.whole * 100) : 6}%`}})));
}
const save = (name, text) => { const a = h('a', {href: URL.createObjectURL(new Blob([text])), download: name}); a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 5000); };
const pick = (accept, use) => { const i = h('input', {type: 'file', accept, onchange: () => { if (i.files[0]) act(() => use(i.files[0]))(); }}); i.click(); };

/* ---- the page ---- */
function hero() {
  const b = S.backups, j = b.job, last = b.runs[0], tried = b.trials[0], on = b.targets.filter((x) => x.enabled).length, busy = j.running;
  const ready = b.hasPassword && on > 0;
  const [cls, title] = !b.hasPassword ? ['warn', 'bk_need_password'] : !on ? ['warn', 'bk_need_place'] : !last ? ['warn', 'bk_never'] : runOk(last) ? ['good', 'bk_good'] : ['bad', last.error ? 'bk_bad' : 'bk_partly'];
  const fact = (label, value, c) => h('div', {}, h('dt', {}, t(label)), h('dd', {class: c || null}, value));
  const plan = b.settings.plan;
  return h('section', {class: 'sheet hero ' + cls}, h('div', {class: 'pad stack', style: {gap: '14px'}},
    h('h2', {}, t(title)),
    last && last.error && ready ? h('div', {class: 'bad-text'}, errorText(last)) : null,
    h('dl', {class: 'hero-facts'},
      fact('bk_last', last ? `${when(last.time)}${last.size ? ' · ' + size(last.size) : ''}` : t('never')),
      fact('bk_next', b.next ? when(b.next) : t('bk_no_plan'), plan.every === 'off' ? 'warn-text' : null),
      fact('bk_locked', t(b.hasPassword ? 'bk_locked_yes' : 'bk_locked_no'), b.hasPassword ? 'good-text' : 'bad-text'),
      fact('bk_places', t('bk_places_on', on, b.targets.length)),
      fact('bk_tried', tried ? `${t(tried.ok ? 'bk_ok' : 'bk_not_ok')} · ${when(tried.time)}` : t('never'), tried ? (tried.ok ? 'good-text' : 'bad-text') : null)),
    h('div', {id: 'backup-job'}, busy ? jobProgress(j) : null),
    h('div', {class: 'row'},
      button(t('bk_now'), bkDo('run'), 'go', {disabled: busy || !ready, 'data-focus': 'bknow'}),
      button(t('bk_try_newest'), bkDo('check'), '', {disabled: busy || !ready, 'data-focus': 'bktry'}),
      button(t('bk_here'), act(async () => download(await job('make'))), '', {disabled: busy || !b.hasPassword, 'data-focus': 'bkhere'}),
      button(t('bk_from_file'), act(fromFile), '', {disabled: busy, 'data-focus': 'bkfile'}),
      button(t('bk_guide'), act(guide), '', {'data-focus': 'bkguide'}))));
}
function download(j) { if (j.ok && j.token) h('a', {href: `${BASE}?tab=backups&file=${j.token}`, download: j.file}).click(); }
function trials() {
  const list = S.backups.trials;
  if (!list.length) return null;
  return h('section', {class: 'sheet'}, h('div', {class: 'title'}, h('h2', {class: 'grow'}, t('bk_trials')), button(t('bk_clear'), bkDo('forget', {name: 'trials'}), 'small', {'data-focus': 'bkct'})),
    list.map((x) => h('details', {class: 'trial', 'data-key': x.id, open: !x.ok && x === list[0]}, h('summary', {}, h('b', {class: x.ok ? 'good-text' : 'bad-text'}, t(x.ok ? 'bk_ok' : 'bk_not_ok')), h('span', {class: 'file-name'}, x.file || '–'), h('span', {class: 'soft'}, [x.target, when(x.time), x.by === 'plan' ? t('bk_plan') : x.by].filter(Boolean).join(' · '))),
      h('ul', {}, x.checks.map((c) => h('li', {class: c.ok ? null : 'bad-text'}, `${c.ok ? '✓' : '✗'} ${t('bkc_' + c.what)}`, c.detail ? h('span', {class: 'soft'}, ' ' + (c.ok ? c.detail : checkDetail(c.detail))) : null))))));
}
const checkDetail = (d) => { const [, code, rest] = /^(\w+):?\s*([^]*)$/.exec(d) || []; return TEXT['e_' + code] ? errorText({error: code, detail: rest}) : d; };

/** When, how many and the password. Every change is saved at once. */
function planSheet() {
  const b = S.backups, s = b.settings, p = s.plan;
  const change = (values) => act(async () => { await bk('settings', {settings: {...s, ...values}}); await loadBackups(); drawView(); }, 'saved')();
  const plan = (values) => change({plan: {...p, ...values}});
  const field = (label, control, help) => h('label', {class: 'field'}, h('b', {}, t(label)), control, help ? h('span', {class: 'soft hint'}, help) : null);
  const choose = (id, value, options, set) => h('select', {'data-focus': 'bkp' + id, onchange: (e) => set(e.target.value)}, options.map(([v, text]) => h('option', {value: v, selected: String(v) === String(value)}, text)));
  const number = (id, value, min, max, set) => h('input', {type: 'number', min, max, required: true, value: String(value), 'data-focus': 'bkp' + id, onchange: (e) => { if (e.target.reportValidity()) set(+e.target.value); }});
  const weekday = (d) => new Date(Date.UTC(2023, 0, 1 + d)).toLocaleDateString(locale(), {weekday: 'long', timeZone: 'UTC'});
  return h('section', {class: 'sheet'}, h('div', {class: 'title'}, h('h2', {}, t('bk_when'))), h('div', {class: 'pad fields3'},
    field('plan_every', choose('every', p.every, [['off', t('plan_off')], ['day', t('plan_day')], ['week', t('plan_week')]], (v) => plan({every: v})), t('bk_every_help')),
    p.every === 'week' ? field('plan_weekday', choose('day', p.day, [1, 2, 3, 4, 5, 6, 0].map((d) => [d, weekday(d)]), (v) => plan({day: +v}))) : null,
    p.every === 'off' ? null : field('time', h('input', {type: 'time', required: true, value: p.time, 'data-focus': 'bkptime', onchange: (e) => { if (e.target.value) plan({time: e.target.value.slice(0, 5)}); }}), t('plan_zone', b.now, b.zone)),
    field('bk_keep', number('keep', s.keep, 1, 1000, (v) => change({keep: v})), t('bk_keep_help')),
    field('bk_days', number('days', s.keepDays, 0, 3650, (v) => change({keepDays: v})), t('bk_days_help')),
    field('bk_verify', choose('verify', s.verify, [['off', t('plan_off')], ['after', t('bk_verify_after')], ['week', t('bk_verify_week')]], (v) => change({verify: v})), t('bk_verify_help')),
    h('div', {class: 'field'}, h('b', {}, t('bk_logs')), toggle(s.logs, t('bk_logs'), (v) => change({logs: v}), 'bkplogs'), h('span', {class: 'soft hint'}, t('bk_logs_help'))),
    field('bk_extra', h('input', {value: s.extra.join(', '), placeholder: '/data, /scripts', spellcheck: 'false', autocomplete: 'off', 'data-focus': 'bkpextra', onchange: (e) => change({extra: e.target.value.split(',').map((x) => x.trim()).filter(Boolean)})}), t('bk_extra_help')),
    h('div', {class: 'field'}, h('b', {}, t('bk_password')), h('div', {class: 'row'}, h('span', {class: b.hasPassword ? 'good-text' : 'bad-text'}, t(b.hasPassword ? 'bk_password_set' : 'bk_password_none')), button(t(b.hasPassword ? 'change' : 'set'), act(setPassword), b.hasPassword ? 'small' : 'small go', {'data-focus': 'bkpw'})), h('span', {class: 'soft hint'}, t('bk_password_help')))));
}
const toggle = (on, label, set, focus) => h('label', {class: 'switch'}, h('input', {type: 'checkbox', checked: on, 'aria-label': label, 'data-focus': focus, onchange: (e) => set(e.target.checked)}), h('span'));
async function setPassword() {
  const first = passwordField('password', 'password', {minlength: '10', maxlength: '200', required: true, autocomplete: 'new-password'}), again = passwordField('repeat', 'repeat_password', {required: true, autocomplete: 'new-password'});
  const both = [first, again].map((f) => f.querySelector('input'));
  const strong = act(async () => {
    const abc = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789', r = [];
    while (r.length < 24) for (const x of crypto.getRandomValues(new Uint8Array(32))) if (x < 228 && r.length < 24) r.push(abc[x % 57]); // no letter is more likely than another
    both.forEach((i) => { i.value = r.join(''); if (i.type === 'password') i.nextSibling.click(); });
    await copyText(r.join(''));
  });
  const d = await ask({title: t('bk_password'), help: t('bk_password_ask'), ok: t('save'), check: samePasswords, fields: h('div', {class: 'stack', style: {gap: '14px'}}, first, again, h('div', {}, button(t('bk_strong'), strong)))});
  if (!d) return;
  await bk('password', {password: d.password});
  toast(t('password_saved')); await loadBackups(); drawView();
}

/* ---- places ---- */
function address(x) {
  if (x.kind === 'folder') return x.path;
  const port = x.port === S.backups.ports[x.kind] ? '' : ':' + x.port, user = x.user ? x.user + '@' : '';
  if (x.kind === 'smb') return `\\\\${x.host}${port}\\${x.share}${x.path ? '\\' + x.path.replace(/^[/\\]+/, '').replaceAll('/', '\\') : ''}`;
  return `${user}${x.host}${port}${x.path ? (x.path.startsWith('/') ? '' : '/') + x.path : ''}`;
}
function placeTags(x) {
  const tag = (label, c) => h('span', {class: 'tag ' + (c || '')}, t(label)), out = [];
  if (x.kind === 'folder') return [tag('bkt_here', 'warn')];
  if (x.hasPassword) out.push(tag('password'));
  if (x.hasKey) out.push(tag('bkt_key'));
  if (x.kind === 'sftp' || x.kind === 'scp') out.push(x.hostKeyPrint ? tag('bkt_host_ok', 'good') : tag('bkt_host_no', 'bad'));
  if (x.kind === 'ftp') out.push(tag('bkt_plain', 'warn'));
  if (x.kind === 'ftps') out.push(tag({system: 'bkt_tls', ca: 'bkt_tls_ca', pin: 'bkt_tls_pin', none: 'bkt_tls_none'}[x.tlsCheck], x.tlsCheck === 'none' ? 'bad' : 'good'));
  if (x.hasClientKey) out.push(tag('bkt_client'));
  if (x.kind === 'smb') out.push(x.smbEncrypt ? tag('bkt_smb', 'good') : tag('bkt_plain', 'warn'));
  return out;
}
function placeCard(x) {
  const busy = S.backups.job.running, r = x.last;
  return h('div', {class: 'place' + (x.enabled ? '' : ' off')},
    h('div', {class: 'place-head'}, kindIcon(x.kind), h('div', {class: 'grow'}, h('b', {}, x.name), h('div', {class: 'soft hint'}, kindName(x.kind))), toggle(x.enabled, `${t('bk_enabled')}: ${x.name}`, () => bkDo('switch', {id: x.id})(), 'bksw' + x.id)),
    h('div', {class: 'address'}, address(x)), h('div', {class: 'name-tags'}, placeTags(x)),
    !r ? h('div', {class: 'soft hint'}, t('bk_nothing_sent')) : r.error ? h('div', {class: 'bad-text hint'}, `✗ ${when(r.time)}: ${errorText(r)}`) : h('div', {class: 'good-text hint'}, `✓ ${when(r.time)} · ${size(r.size)}`),
    x.kind === 'smb' && !S.backups.smb ? h('div', {class: 'note bad'}, errorText({error: 'bak_tool', detail: 'samba-client'})) : null,
    (x.kind === 'sftp' || x.kind === 'scp') && !S.backups.ssh ? h('div', {class: 'note bad'}, errorText({error: 'bak_tool', detail: 'openssh-clients'})) : null,
    h('div', {class: 'row'}, button(t('bk_try'), act(() => tryPlace(x)), 'small', {'data-focus': 'bkt' + x.id}), button(t('edit'), () => editor(x), 'small', {'data-focus': 'bke' + x.id}), button(t('bk_there'), act(() => there(x)), 'small', {'data-focus': 'bkl' + x.id, disabled: busy}), h('span', {class: 'grow'}),
      h('button', {class: 'icon', type: 'button', title: t('remove'), 'aria-label': `${t('remove')}: ${x.name}`, 'data-focus': 'bkd' + x.id, onclick: act(async () => { if (await ask({title: t('bk_remove_ask', x.name), help: t('bk_remove_help'), ok: t('remove'), bad: true})) { await bk('delete', {id: x.id}); await loadBackups(); drawView(); } })}, icon('trash'))));
}
const places = () => h('section', {class: 'sheet'}, h('div', {class: 'title'}, h('h2', {class: 'grow'}, t('bk_where')), button(t('bk_add'), act(addPlace), S.backups.targets.length ? 'small' : 'small go', {'data-focus': 'bkadd'})),
  S.backups.targets.length ? h('div', {class: 'places'}, S.backups.targets.map(placeCard)) : h('div', {class: 'empty'}, t('bk_no_places')),
  S.backups.targets.some((x) => x.enabled) && !S.backups.targets.some((x) => x.enabled && x.kind !== 'folder') ? h('div', {class: 'pad'}, h('div', {class: 'note'}, t('bk_only_here'))) : null);
/** A dialog with its own contents. build(close) gives [title, body, foot]. */
function sheet(build) {
  const d = h('dialog', {class: 'editor'});
  const close = () => d.close();
  const draw = () => {
    const top = d.children[1] ? d.children[1].scrollTop : 0, mark = d.contains(document.activeElement) && document.activeElement.dataset.focus;
    const [title, body, foot] = build(close, draw);
    d.setAttribute('aria-label', title);
    d.replaceChildren(h('div', {class: 'editor-head'}, h('h2', {class: 'grow'}, title), h('button', {class: 'icon', type: 'button', title: t('close'), 'aria-label': t('close'), onclick: close}, icon('close'))), h('div', {class: 'editor-body'}, body), foot ? h('div', {class: 'editor-foot'}, foot) : '');
    d.children[1].scrollTop = top;
    const n = mark && d.querySelector(`[data-focus="${CSS.escape(mark)}"]`); if (n) n.focus({preventScroll: true});
  };
  document.body.append(d);
  d.addEventListener('close', () => d.remove());
  draw(); d.showModal();
  return {draw, close, dialog: d};
}
async function addPlace() {
  sheet((close) => [t('bk_add'), h('div', {class: 'kinds'}, Object.keys(KINDS).map((k) => h('button', {type: 'button', onclick: () => { close(); editor({kind: k, name: '', enabled: true, path: k === 'folder' ? S.backups.folder : '', host: '', port: S.backups.ports[k] || 0, user: '', passive: true, tlsCheck: 'system', smbEncrypt: true}); }}, kindIcon(k), h('span', {}, h('b', {}, kindName(k)), h('span', {class: 'soft hint', style: {display: 'block'}}, t('bkk_' + k))))))]);
}
function triedNote(r) {
  if (r.ok) return h('div', {class: 'note good'}, h('b', {}, t('bk_try_good')), ' ', t('bk_try_good_help'));
  if (r.hostKey) return null;
  return h('div', {class: 'note bad'}, h('b', {}, t('bk_try_bad')), ' ', errorText(r), r.steps && r.steps.length ? h('div', {class: 'soft hint'}, t('bk_try_steps', r.steps.map((s) => t('bkx_' + s)).join(', '))) : null);
}
async function tryPlace(x) {
  toast(t('working'));
  const r = await bk('try', {id: x.id});
  if (r.ok) { toast(`${x.name}: ${t('bk_try_good')}`); return; }
  editor(x, r); // everything needed to put it right is there
}
/** The editor of one place. The keys belong to a saved place, so their buttons save it first. */
function editor(x, tried) {
  const f = {...x, newPassword: null};
  const send = () => ({...f, port: +f.port || 0, newPassword: f.newPassword || null});
  const take = (v) => { const p = f.newPassword; Object.assign(f, v); f.newPassword = p; };
  const store = async () => { const v = await bk('save', {id: f.id || '', target: send()}); f.newPassword = null; take(v); await loadBackups(); drawView(); return v; };
  let result = tried || null;
  const ed = sheet((close, draw) => {
    const ssh = f.kind === 'sftp' || f.kind === 'scp', ftp = f.kind === 'ftp' || f.kind === 'ftps';
    const field = (label, control, help) => h('label', {class: 'field'}, h('b', {}, t(label)), control, help ? h('span', {class: 'soft hint'}, t(help)) : null);
    const text = (key, props) => h('input', {value: String(f[key] || ''), autocomplete: 'off', spellcheck: 'false', 'data-focus': 'ed' + key, oninput: (e) => { f[key] = e.target.value; }, ...props});
    const check = (key, label) => h('label', {class: 'check-line'}, h('input', {type: 'checkbox', checked: !!f[key], 'data-focus': 'ed' + key, onchange: (e) => { f[key] = e.target.checked; if (key === 'implicit') f.port = f.implicit ? 990 : 21; draw(); }}), h('span', {}, t(label)));
    const part = (title, ...kids) => h('section', {}, h('h3', {}, t(title)), kids);
    const copyable = (value) => h('div', {class: 'copyable'}, h('code', {}, value), copyButton(() => value));
    const doIt = (action, more, before) => act(async () => { let extra = {}; if (before) { extra = await before(); if (!extra) return; } await store(); take(await bk(action, {id: f.id, ...more, ...extra})); await loadBackups(); drawView(); draw(); });
    const attempt = act(async () => { toast(t('working')); result = await bk('try', {id: f.id || '', target: send()}); draw(); ed.dialog.children[1].scrollTop = 0; });
    const trust = act(async () => { await store(); take(await bk('host_trust', {id: f.id, text: result.hostKey})); result = await bk('try', {id: f.id}); await loadBackups(); drawView(); draw(); });
    const ownText = (title, help, withFile) => async () => {
      const area = h('textarea', {name: 'text', required: true, spellcheck: 'false', autocomplete: 'off'});
      const load = async (file) => { const raw = new Uint8Array(await file.arrayBuffer()), s = new TextDecoder().decode(raw); area.value = s.includes('-----BEGIN') ? s : btoa(String.fromCharCode(...raw)); };
      const d = await ask({title: t(title), help: t(help), ok: t('save'), wide: true, fields: h('div', {class: 'stack', style: {gap: '14px'}}, area, h('div', {}, button(t('bk_choose_file'), () => pick(withFile, load))), passwordField('password', 'bk_key_password', {}))});
      return d && {text: d.text, password: d.password};
    };
    const body = [];
    if (result) body.push(triedNote(result) || '');
    if (result && result.hostKey) body.push(h('div', {class: 'note'}, h('b', {}, t('bk_host_new')), h('div', {class: 'file-name', style: {margin: '8px 0'}}, result.hostKey), h('div', {}, t('bk_host_help')), h('div', {class: 'row', style: {marginTop: '10px'}}, button(t('bk_host_trust'), trust, 'go', {'data-focus': 'edtrust'}))));
    if (result && result.pin && !result.ok && ['bak_cert', 'bak_pin'].includes(result.error)) body.push(h('div', {class: 'note'}, h('b', {}, t('bk_cert_seen')), h('div', {}, `${result.cert.subject} · ${t('bk_until', when(result.cert.until))}`), h('div', {class: 'file-name', style: {margin: '8px 0'}}, result.pin), h('div', {}, t('bk_cert_help')), h('div', {class: 'row', style: {marginTop: '10px'}}, button(t('bk_cert_trust'), act(async () => { f.tlsCheck = 'pin'; f.pin = result.pin; result = await bk('try', {id: f.id || '', target: send()}); draw(); }), 'go', {'data-focus': 'edpin'}))));
    if (result && result.error === 'bak_host_key' && f.id) body.push(h('div', {class: 'row'}, button(t('bk_host_forget'), doIt('host_forget'), 'bad', {'data-focus': 'edhostf'})));
    body.push(h('section', {}, h('div', {class: 'fields3'}, field('name', text('name', {maxlength: '80', placeholder: kindName(f.kind)})), h('div', {class: 'field'}, h('b', {}, t('bk_enabled')), toggle(f.enabled, t('bk_enabled'), (v) => { f.enabled = v; }, 'eden')))));
    if (f.kind === 'folder') body.push(part('bk_place', field('bf_path', text('path', {placeholder: S.backups.folder}), 'bk_folder_help'), h('div', {class: 'note'}, t('bk_folder_warn'))));
    else {
      body.push(part('bk_place', h('div', {class: 'fields3'}, field('bf_host', text('host', {placeholder: 'backup.example.net', autocapitalize: 'none'})), field('bf_port', text('port', {type: 'number', min: 1, max: 65535})),
        f.kind === 'smb' ? field('bf_share', text('share')) : null, field('bf_path', text('path'), f.kind === 'smb' ? 'bk_path_smb' : 'bk_path_help')),
        ftp ? check('passive', 'bk_passive') : null, f.kind === 'ftps' ? check('implicit', 'bk_implicit') : null, f.kind === 'smb' ? check('smbEncrypt', 'bk_smb_encrypt') : null, f.kind === 'ftp' ? h('div', {class: 'note'}, t('bk_ftp_warn')) : null));
      const pw = passwordField('newPassword', 'password', {'data-focus': 'edpw', autocomplete: 'new-password', value: f.newPassword || '', placeholder: t(f.hasPassword ? 'bk_password_keep' : 'not_set'), oninput: (e) => { f.newPassword = e.target.value; }});
      body.push(part('bk_login', ssh ? h('div', {class: 'soft'}, t('bk_login_ssh')) : null, h('div', {class: 'fields3'}, field('bf_user', text('user', {autocapitalize: 'none'})), pw, f.kind === 'smb' ? field('bf_domain', text('domain'), 'bk_domain_help') : null)));
    }
    if (ssh) {
      body.push(part('bk_ssh_key', h('div', {class: 'soft'}, t('bk_ssh_key_help')), h('div', {class: 'row'}, button(t('bk_key_new'), doIt('key_new', {}, async () => !f.hasKey || await ask({title: t('bk_key_new_ask'), help: t('bk_key_new_help'), ok: t('bk_key_new')})), f.hasKey ? '' : 'go', {'data-focus': 'edknew'}), button(t('bk_key_own'), doIt('key_own', {}, ownText('bk_key_own', 'bk_key_own_help', ''))),
        f.hasKey ? button(t('download'), act(async () => save('iRedMail-backup.key', (await bk('key_get', {id: f.id})).text))) : null, f.hasKey ? button(t('bk_forget'), doIt('key_forget'), 'bad') : null),
        f.pub ? [h('div', {class: 'soft hint'}, t('bk_pub')), copyable(f.pub), h('div', {class: 'soft hint'}, t('bk_pub_command', f.user)), copyable(`mkdir -p ~/.ssh && chmod 700 ~/.ssh && echo '${f.pub}' >> ~/.ssh/authorized_keys && chmod 600 ~/.ssh/authorized_keys`)] : null,
        f.hasKey ? h('details', {}, h('summary', {class: 'soft'}, t('bf_sshCert')), h('textarea', {'aria-label': t('bf_sshCert'), spellcheck: 'false', placeholder: 'ssh-ed25519-cert-v01@openssh.com AAAA…', value: f.sshCert || '', oninput: (e) => { f.sshCert = e.target.value; }})) : null));
      body.push(part('bk_host_key', h('div', {class: 'soft'}, t('bk_host_key_help')), f.hostKeyPrint ? [copyable(f.hostKeyPrint), h('div', {class: 'row'}, h('span', {class: 'good-text grow'}, t('bkt_host_ok')), button(t('bk_forget'), doIt('host_forget'), 'bad'))] : h('div', {class: 'warn-text'}, t('bk_host_none'))));
    }
    if (f.kind === 'ftps') {
      body.push(part('bk_tls', field('bk_tls_check', h('select', {'data-focus': 'edtls', onchange: (e) => { f.tlsCheck = e.target.value; draw(); }}, ['system', 'ca', 'pin', 'none'].map((v) => h('option', {value: v, selected: f.tlsCheck === v}, t('bk_tls_' + v))))),
        f.tlsCheck === 'ca' ? field('bf_ca', h('textarea', {spellcheck: 'false', placeholder: '-----BEGIN CERTIFICATE-----', value: f.ca || '', oninput: (e) => { f.ca = e.target.value; }})) : null, f.tlsCheck === 'pin' ? field('bf_pin', text('pin'), 'bk_pin_help') : null, f.tlsCheck === 'none' ? h('div', {class: 'note bad'}, t('bk_tls_none_warn')) : null));
      body.push(part('bk_client_cert', h('div', {class: 'soft'}, t('bk_client_help')), h('div', {class: 'row'}, button(t('bk_cert_new'), doIt('cert_new')), button(t('bk_cert_own'), doIt('cert_own', {}, ownText('bk_cert_own', 'bk_cert_own_help', '.pem,.crt,.pfx,.p12'))), f.hasClientKey ? button(t('download'), () => save('iRedMail-backup.crt', f.clientCert)) : null, f.hasClientKey ? button(t('bk_forget'), doIt('cert_forget'), 'bad') : null),
        f.clientCertInfo ? h('div', {class: 'good-text'}, `${f.clientCertInfo.subject} · ${t('bk_until', when(f.clientCertInfo.until))}`) : null));
    }
    return [f.name || kindName(f.kind), body, [button(t('close'), close), button(t('bk_try'), attempt, '', {'data-focus': 'edtry'}), button(t('save'), act(async () => { await store(); toast(t('saved')); close(); }), 'go', {'data-focus': 'edsave'})]];
  });
}
async function there(x) {
  toast(t('working'));
  let {list} = await bk('list', {id: x.id});
  sheet((close, draw) => [t('bk_there_at', x.name), list.length ? h('div', {class: 'table runs'}, h('table', {}, h('thead', {}, h('tr', {}, h('th', {}, t('file')), h('th', {}, t('time')), h('th', {class: 'num'}, t('size')), h('th', {}, h('span', {class: 'sr'}, t('action'))))), h('tbody', {}, list.map((b) => h('tr', {}, h('td', {}, h('span', {class: 'file-name'}, b.name), b.mine ? null : h('span', {class: 'tag warn'}, t('bk_other_server', b.host))), h('td', {class: 'nowrap'}, when(b.time)), h('td', {class: 'num nowrap'}, size(b.size)),
    h('td', {}, h('div', {class: 'row', style: {flexWrap: 'nowrap'}}, button(t('download'), act(async () => { close(); download(await job('fetch', {id: x.id, name: b.name})); }), 'small'), button(t('bk_check_one'), act(async () => { close(); await job('check', {id: x.id, name: b.name}); }), 'small'), button(t('bk_restore'), act(async () => { close(); const j = await job('fetch', {id: x.id, name: b.name}); if (j.ok) await restore(j.token); }), 'small'),
      h('button', {class: 'icon', type: 'button', title: t('delete'), 'aria-label': `${t('delete')}: ${b.name}`, onclick: act(async () => { if (await ask({title: t('delete_ask', b.name), help: t('delete_help'), ok: t('delete'), bad: true})) { await bk('remove', {id: x.id, name: b.name}); list = list.filter((o) => o !== b); draw(); } })}, icon('trash'))))))))) : h('div', {class: 'empty'}, t('bk_none_there'))]);
}

/* ---- restore ---- */
async function fromFile() {
  pick('.enc', async (file) => {
    const step = 4 << 20, bar = h('div', {id: 'backup-upload'});
    let token = '';
    const box = $('backup-job'); if (box) box.replaceChildren(bar);
    for (let at = 0; at < file.size || !at; at += step) {
      bar.replaceChildren(jobProgress({step: 'upload', what: `${Math.round(at / file.size * 100)} %`, done: at / file.size * 100 + 0.5, whole: 100}));
      token = (await api(null, `&upload=1&at=${at}&whole=${file.size}&token=${token}`, {method: 'POST', headers: {'Content-Type': 'application/octet-stream', 'X-CSRF': CSRF}, body: file.slice(at, at + step)})).file;
    }
    bar.remove();
    await restore(token);
  });
}
async function restore(file) {
  let password = '', info = null;
  while (!info) {
    try { info = await bk('look', {file, password}); } catch (e) {
      if (e.code !== 'bak_wrong_password') throw e;
      const d = await ask({title: t('bk_password'), help: t(password ? 'e_bak_wrong_password' : 'bk_password_other'), ok: t('ok'), fields: passwordField('password', 'password', {required: true})});
      if (!d) return;
      password = d.password;
    }
  }
  const fact = (label, value) => [h('dt', {}, t(label)), h('dd', {}, value)];
  const line = (name, label, help, on = true) => h('label', {class: 'check-line'}, h('input', {type: 'checkbox', name, value: '1', checked: on, disabled: !on}), h('span', {}, h('b', {}, t(label)), h('span', {class: 'soft hint', style: {display: 'block'}}, t(help))));
  const d = await ask({title: t('bk_restore_ask'), ok: t('bk_restore'), bad: true, wide: true, check: (v) => (v.app || v.server || v.mail ? null : t('bk_restore_nothing')), fields: h('div', {class: 'stack', style: {gap: '16px'}},
    h('dl', {class: 'facts'}, fact('bk_made', `${when(info.made)} · ${info.host}`), fact('bk_versions', `iRedMail ${info.iredmail || '?'} · iRedMailu-greylist-ui ${info.version}`), fact('bk_system', info.os), fact('bk_in_it', t('bk_in_it_text', num(info.databases), num(info.domains), num(info.mailboxes))), fact('bk_admins', num(info.admins))),
    line('server', 'bk_restore_server', 'bk_restore_server_help'), line('mail', 'bk_restore_mail', 'bk_restore_mail_help', info.mail), line('app', 'bk_restore_app', 'bk_restore_app_help'), h('div', {class: 'note'}, t('bk_restore_help', S.backups.before)))});
  if (!d) return;
  await job('restore', {file, password, app: !!d.app, server: !!d.server, mail: !!d.mail});
}
async function guide() {
  const g = await bk('guide');
  sheet((close) => [t('bk_guide'), h('pre', {class: 'guide', lang: 'en', tabindex: '0'}, g.text), [button(t('close'), close), copyButton(() => g.text), button(t('download'), () => save(g.name, g.text), 'go')]]);
}
function sent() {
  const b = S.backups;
  return h('section', {class: 'sheet'}, h('div', {class: 'title'}, h('h2', {class: 'grow'}, t('bk_sent')), b.runs.length ? button(t('bk_clear'), bkDo('forget', {name: 'runs'}), 'small', {'data-focus': 'bkcr'}) : null),
    b.runs.length ? h('div', {class: 'table runs'}, h('table', {}, h('thead', {}, h('tr', {}, ['time', 'file', 'size', 'bk_reached', 'who'].map((k) => h('th', {class: k === 'size' ? 'num' : null}, t(k))), h('th', {}, h('span', {class: 'sr'}, t('action'))))), h('tbody', {}, b.runs.map((r) => h('tr', {},
      h('td', {class: 'nowrap'}, when(r.time)), h('td', {}, r.file ? h('span', {class: 'file-name'}, r.file) : null, r.file ? h('div', {class: 'soft hint'}, t('bk_messages', num(r.messages || 0)), r.skipped ? ' · ' + t('bk_skipped', num(r.skipped)) : null) : null, r.error ? h('div', {class: 'bad-text'}, errorText(r)) : null), h('td', {class: 'num nowrap'}, r.size ? size(r.size) : '–'),
      h('td', {}, h('div', {class: 'name-tags'}, (r.targets || []).map((x) => h('span', {class: 'tag ' + (x.error ? 'bad' : 'good')}, `${x.error ? '✗' : '✓'} ${x.name}`))), (r.targets || []).filter((x) => x.error || x.old).map((x) => h('div', {class: 'hint ' + (x.error ? 'bad-text' : 'warn-text')}, `${x.name}: ${x.error ? errorText(x) : t('bk_old_stay', x.old)}`))),
      h('td', {}, r.by === 'plan' ? t('bk_plan') : r.by), h('td', {class: 'num'}, h('button', {class: 'icon', type: 'button', title: t('remove'), 'aria-label': t('remove'), 'data-focus': 'bkr' + r.id, onclick: bkDo('forget', {name: 'runs', entry: r.id})}, icon('close')))))))) : h('div', {class: 'empty'}, t('nothing_yet')));
}

/** Draws the page again and keeps the focus where it was. */
function drawView() {
  const root = document.getElementById('backups'), at = document.activeElement, mark = root.contains(at) && at.dataset.focus, y = scrollY;
  const open = new Set([...root.querySelectorAll('details[open]')].map((d) => d.dataset.key));
  root.replaceChildren(h('div', {class: 'stack'}, h('p', {class: 'about'}, t('bk_about')), hero(), planSheet(), places(), trials(), sent()));
  root.querySelectorAll('details').forEach((d) => { if (open.has(d.dataset.key)) d.open = true; });
  const n = mark && root.querySelector(`[data-focus="${CSS.escape(mark)}"]`); if (n) n.focus({preventScroll: true});
  scrollTo(0, y);
}
const refreshView = () => { if (S.backups) drawView(); };
/** The menu shows an exclamation mark when the last backup or its check failed. */
function refreshTop() {
  const a = document.querySelector('nav a[href$="tab=backups"]'), n = a && a.querySelector('.count');
  if (!a) return;
  if (n) n.remove();
  if (S.backups.problem) { const c = document.createElement('span'); c.className = 'count hot'; c.textContent = '!'; a.append(c); }
}
(async () => {
  const root = document.getElementById('backups');
  try { await loadBackups(); drawView(); } catch (e) {
    root.replaceChildren(h('section', {class: 'sheet hero bad'}, h('div', {class: 'pad stack'}, h('h2', {}, e.message), h('div', {}, button(t('again'), () => location.reload(), 'go')))));
  }
})();
})();
