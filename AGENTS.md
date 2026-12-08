# MageSuite_NotificationDashboardSlack

## Overview

- Module: `MageSuite_NotificationDashboardSlack`
- Namespace: `MageSuite\NotificationDashboardSlack`
- Package: `creativestyle/magesuite-notification-dashboard-slack`
- GitLab repo: `magesuite/notification-dashboard-slack`
- Project: reusable MageSuite module
- Depends on:
  - `MageSuite_NotificationDashboard` (composer only, not in `etc/module.xml` sequence): channel resolver, logger, tables and admin forms it extends
  - `guzzlehttp/guzzle` (via Magento): HTTP client
- Admin config: MageSuite tab, section `notification_dashboard`, group `slack` (default scope only)
- ACL: inherited from `MageSuite_NotificationDashboard::notification_dashboard`
- Config reader: `Helper/Configuration.php`

## Summary

Adds a Slack channel to the MageSuite Notification Dashboard: each dashboard user gets a Slack channel field, each collector recipient row gets "Slack channel" and "Add @here" toggles, and every notification of a collector is posted through a Slack incoming webhook to the channels of the recipients who have Slack enabled.

## Features

### 1. Slack notification channel (IPET-837)

- Entry: `Service/NotificationSender/Channel/Slack.php`, added as `send_to_slack` to the `channels` argument of `MageSuite\NotificationDashboard\Service\NotificationSender\Channel\Resolver` in global `etc/di.xml`
- Config: `notification_dashboard/slack/webhook_url` (default `https://hooks.slack.com/services/`), `webhook_token` (obscure, encrypted, no default), `username` (`Notification Dashboard`), `icon_emoji` (`:warning:`), `is_debug_mode_enabled` (`0`)
- DB: `notification_dashboard_user.slack` (channel), `notification_dashboard_collector_user.send_to_slack`, `.slack_add_here`
- Logic:
  - webhook = `webhook_url` + `/` + decrypted token; without a token nothing is sent
  - one POST per recipient with a non-empty Slack channel, `channel` set to that value, 30 s total timeout (MGS-5648); Guzzle errors are logged to the dashboard logger and do not stop other recipients
  - debug mode logs the payload after a successful post
- Gotchas:
  - the column names follow the core resolver convention: flag `send_to_slack` on the collector-user row, address in the user column `slack`; renaming either breaks the channel silently
  - the payload is reused across recipients: each recipient with "Add @here" prepends one more `<!here>`, and all later recipients (with or without the flag) inherit the accumulated prefixes
  - `attachments` is sent as an object (`fallback` + `fields.title/text/color`), not as the list of attachment objects Slack documents; how Slack renders it is unclear from the code
  - Slack app webhooks ignore the `channel` override (only legacy webhooks honour it), so per-recipient channels depend on the webhook type
  - only a total `timeout` is set, no `connect_timeout`

### 2. Admin form and grid extensions

- Entry: `view/adminhtml/ui_component/user_form.xml` (field `slack`), `user_listing.xml` (column via `Ui/Component/Listing/Column/Slack.php`), `collector_form.xml` (two toggles in the `users` dynamic rows)
- Gotchas:
  - the listing column loads each user through the repository again (one query per row) although `slack` is already in the row data

## Known inaccuracies

- `etc/module.xml` has an empty `<sequence>`; `MageSuite_NotificationDashboard` should be listed, since this module extends its tables and UI components
- no `etc/db_schema_whitelist.json` for the three added columns

## Tests

- `Test/Integration/Service/NotificationSender/Channel/SlackTest.php`: a notification for a collector with a Slack-enabled recipient calls the Slack channel once (channel mocked); uses fixtures from `MageSuite_NotificationDashboard`
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-notification-dashboard-slack/Test/` (run as in `mgs-cli`)
- Not covered: payload shape, webhook URL building, `@here` handling
