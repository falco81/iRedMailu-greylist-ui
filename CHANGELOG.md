# Changelog

Every change of the application gets a new version. The notes below are shown in the web interface when an update is offered.

## 1.3.0 - 2026-12-31

- New: Backups. One encrypted file with the whole mail server, sent to a folder, SFTP, SCP, FTPS, FTP or a Windows share (SMB).
- New: a schedule for backups, automatic removal of old ones, and regular checks that a backup can be restored.
- New: restore in the browser, by parts: mail server, mailboxes, this application. If a service does not start, the previous state is returned.
- New: a single command builds the mail server again from a backup on a freshly installed system.
- New: an icon of the application in the browser tab.
- After the update, the page Backups asks once for your password.

## 1.2.1 - 2026-12-31

- Fixed: the Mail log page was empty on servers with PHP 8.1 or newer.
- New: Queue history. All messages that left the queue, with search, and buttons to clear one message, selected messages or the whole history.
- If a mail page cannot be loaded, it shows the reason instead of an empty page.

## 1.2.0 - 2026-12-30

- New: Mail log. Every received, sent and refused message with a chart, filters, search, live updates and its complete path through the server.
- New: spam and virus diagnostics of every message: the score, every matching SpamAssassin rule with its points and description, and the result of the virus check.
- New: Queue. Send, hold, release, requeue or delete one message, selected messages, or send or delete all.
- New: Server log with search and live updates.
- The new service greylist-ui-maillog imports the existing logs and keeps the history for 1 year. The time can be changed in the settings.
- The Mail log is now the first page.

## 1.1.2 - 2026-12-30

- Fixed: the loading bar at the top stayed visible after closing a detail panel with the close button.

## 1.1.1 - 2026-12-30

- The settings page shows the project name with a link to GitHub.

## 1.1.0 - 2026-12-30

- The project is now called iRedMailu-greylist-ui.
- Settings page with online updates: check for new versions, read the release notes and install a version from the browser.
- Signed releases: every file is verified with the release key before an online update installs anything.
- The update location can be changed in the settings.
- `greylist-ui-update` runs the same signed online updates from the command line.
- `install.sh` has the options `--upgrade` (offline upgrade) and `--help`, and restores all previous files if an installation fails.
- The installed version is shown in the sidebar.

## 1.0.0 - 2026-12-21

- First version: rules, exceptions, SPF domains, reverse DNS and delayed mail.
