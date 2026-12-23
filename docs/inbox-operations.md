# ITM-owned inbox

The staff inbox at `/admin/inbox` keeps website enquiries, consultancy bookings,
email, WhatsApp, Messenger and Instagram conversations in ITM's Laravel database.
Only verified administrators can open it. Website requests enter the inbox as
soon as they are submitted. Staff can assign a conversation, link an ITM lead,
add internal notes, change its status and reply on the same channel.

## Activate the cPanel mailbox

1. Create or select the ITM business mailbox in cPanel. Add its address, IMAP
   host, username and password to the server's private `.env` using the
   `INBOX_EMAIL_*` keys in `.env.example`. Use port 993 with a valid TLS
   certificate. Do not commit credentials.
2. Configure the existing `MAIL_*` settings for that mailbox's cPanel SMTP
   endpoint. Replies and existing client notifications use this mailer.
3. Ensure the PHP CLI used by Laravel's scheduler has the `imap` extension and
   the cPanel cron runs `php artisan schedule:run` every minute. The sync command
   is `php artisan inbox:sync-email`; the scheduler runs it every five minutes.
4. Run the command once and check `/admin/inbox` for the email connection badge
   and any sync error. The sync reads the INBOX without marking messages read.
   It stores the IMAP UIDVALIDITY and UID, so reruns do not duplicate messages.

The production cPanel account's CLI was checked on 15 December 2026. It runs
PHP 8.3.37 and has `imap` enabled. The local Windows PHP lacks `imap`, so live
mailbox polling cannot be exercised locally.

## Activate Meta channels

Set `INBOX_META_APP_SECRET` and a random `INBOX_META_VERIFY_TOKEN` in the private
server `.env`. Add `https://itmbusinesssolutions.co.zw/inbox/meta/webhook` as the
Meta app's HTTPS callback URL and use the same verify token in Meta's setup.
The endpoint verifies every POST with Meta's `X-Hub-Signature-256` before it
stores messages. Keep the app secret and access tokens out of the repo.

For WhatsApp Cloud API, set `INBOX_WHATSAPP_PHONE_ID` and
`INBOX_WHATSAPP_TOKEN`, then subscribe the app to WhatsApp message webhooks.
For a Facebook Page, set `INBOX_FACEBOOK_PAGE_ID` and
`INBOX_FACEBOOK_PAGE_TOKEN`, and subscribe to Page `messages` events. For an
Instagram professional account using Instagram Login, set
`INBOX_INSTAGRAM_ACCOUNT_ID` and `INBOX_INSTAGRAM_TOKEN`, grant messaging
permissions, and subscribe to Instagram `messages` events. Meta's App Review
and account permissions determine whether customer accounts outside app roles
can message the integration.

Staff can attach JPG, PNG or PDF files to outgoing replies. Email accepts up to
five files (20 MB total); Meta channels accept one file per reply (10 MB).
Files are stored on the private local disk. Admins can download them from the
thread. Messenger and Instagram receive a ten-minute signed media URL so Meta
can fetch the file; `APP_URL` must be the public HTTPS site URL. WhatsApp media
is uploaded directly to the Cloud API. Incoming media still appears as a
placeholder and is not fetched or stored. Staff replies on Meta channels require an inbound message within the previous 24 hours for free-form text and attachments. On **WhatsApp Cloud API**, when the 24-hour window closes (or when initiating a new chat via **Compose → WhatsApp Template**), staff can switch to the **WhatsApp template** tab in the composer to send a Meta-approved message template (`type: "template"`). Adding the optional **WhatsApp Business Account ID (WABA ID)** on `/admin/integrations` (or `INBOX_WHATSAPP_WABA_ID`) lets staff click **Sync from Meta** to pull approved templates automatically. On **Messenger** and **Instagram**, expired 24-hour threads offer a 1-click **Follow up via Email** shortcut when the contact or linked lead has an email address. Failed outbound attempts remain visible in the conversation with an error reason.

The `/admin/catalogue` module curates published services and packages for the
inbox Catalogue button. Prices are read from the existing service/package
records, so staff shares current values and public links. This is a local sales
catalogue; it does not sync products to Meta Commerce Manager or send native
WhatsApp product cards.

Meta's own WhatsApp Business Platform fees can apply to messages even when ITM
hosts the inbox and connects directly. There is no paid inbox vendor in this
implementation. Check the business account's current Meta rate card before
enabling billable message categories.

## Operational checks

- `/admin` shows open conversations. `/admin/inbox` shows connection badges and
  the latest email sync error.
- Run `php artisan inbox:sync-email` manually to diagnose mailbox access.
- Check the Laravel scheduler and queue worker after a deployment. The inbox
  writes incoming messages synchronously; other lead notifications use the
  existing queue.
- Back up the database before migrations. The inbox migration creates three new
  tables and does not alter existing leads or client records.
- Credentials, webhook subscriptions and the live mailbox are configured only
  in production. A code merge alone does not activate those external channels.

References: [Meta webhook verification](https://developers.facebook.com/docs/graph-api/webhooks/getting-started/),
[Messenger Send API](https://developers.facebook.com/docs/messenger-platform/send-messages/),
[WhatsApp Cloud API](https://developers.facebook.com/documentation/business-messaging/whatsapp/overview/),
[Instagram platform](https://developers.facebook.com/docs/instagram/platform/instagram-api/changelog/).
