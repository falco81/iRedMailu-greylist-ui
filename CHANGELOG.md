# Changelog

Every change of the application gets a new version. The notes below are shown in the web interface when an update is offered.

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
