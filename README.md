# IRNoti Service for WordPress

The official plugin that connects WordPress / WooCommerce to [IRNoti](https://irnoti.com): SMS, shop bots (Bale/Telegram), email and VoIP, all from the WordPress admin.

## Features

| Area | What it does | IRNoti API |
|---|---|---|
| SMS | Rule engine (events → text or pattern → customer/admin/custom number, with conditions and live preview); pattern manager; test send and log | `POST /sms/send`, `POST /sms/pattern` |
| Bot – products | Mirrors WooCommerce products and categories into the shop bot: price, sale price, stock, image, active flag, deletion. Auto-sync on save (debounced via WP-Cron) plus a manual "sync all" | `PUT/DELETE /botbuilder/bots/:id/shop/*` |
| Bot – orders | Pulls bot orders into WooCommerce every 5 minutes and syncs statuses both ways (`confirmed` / `done` / `canceled`) | `GET …/shop/orders`, `POST …/shop/orders/:id/status` |
| Email | Routes every `wp_mail()` through IRNoti; falls back to the normal WordPress transport if the API fails. Test email included | `POST /email/send` |
| VoIP | WebRTC softphone (JsSIP), click-to-call, live calls (hang up / hold / transfer), call reports with CSV export, recordings and voicemail (play / transcribe / delete), block list, SIP account management | `/voip/*` |
| Webhooks | Receives IRNoti events at `/wp-json/irnoti/v1/webhook` with HMAC verification; exposes `irnoti_webhook_{event}` actions for developers | – |
| Account & credit | Overview shows wallet (Rial/Toman, gift part and expiry), SMS credit (nearest expiry), AI tokens, email quota and the last wallet transactions; WordPress dashboard widget; balance in the admin bar; low-balance e-mail alert (once a day) | `GET /wallet`, `/wallet/transactions`, `/ai/balance`, `/email/me` |
| Health check | **IRNoti → System health**: PHP/WP/OpenSSL/HTTPS, API reachability and response time, key validity, each key scope, widget code format, the widget server's answer for this site's Origin (catches `validation_error` and unlisted domains), WP-Cron and jobs, speed/SMTP plugins known to interfere; copyable report for support. The widget tab also has a live in-browser test and can open the real widget on the admin page | – |
| Site widget | Enter the project code (`pj_…`) from the IRNoti agent studio (or paste the full embed code); the plugin injects `<script src="https://api.irnoti.com/v1/embed/widget.js" data-agent="pj_…" async>` in the footer (https + `data-*` only). Look, position, hours and mobile hiding are set in the studio; the plugin adds scope (all / home / shop), excluded page IDs, load delay, hide for admins, `[irnoti_widget]` shortcode, live preview | – |
| Content & SEO (AI) | **IRNoti → Content & SEO**: lists posts, pages and products with a local SEO score and the list of problems (title/description length, focus keyword placement and density, word count, headings, images and alt, links, slug, readability), sortable by worst score. An **editor box** on each post/page/product shows the live score and AI tools: title, meta description and keyword suggestions, SEO rewrite, expand, FAQ, excerpt and a generated featured image (saved into the media library). Works with Yoast SEO / Rank Math fields, or prints the meta description itself. An **ideas box** (also in the editor) suggests new topics from the site's own categories and posts and creates an SEO draft in one click | `GET /ai/models`, `POST /ai/chat/completions`, `POST /ai/images/generations` |
| Rank link | **IRNoti → Site rank**: connects the site to its IRNoti Rank report (professional plan). Every hour (WP-Cron) and on demand the site sends a read-only health summary (WordPress/PHP/theme/plugin versions, pending updates, indexability, HTTPS, permalinks, debug display, SEO plugin, post counts; never content, users or orders) and takes the changes the owner **approved in the studio**. Only two actions exist: a post's SEO title/description (Yoast / Rank Math fields, or our own) and JSON-LD. Pull-only: the plugin opens no endpoint; the token (`irnwp_…`) is separate from the API key, works for this one site only and is stored encrypted. Applied changes are listed in the tab | `POST /rank/wp/hello`, `POST /rank/wp/result` |
| Login & registration | Mobile + code or password, register, password reset, popup, WooCommerce / wp-login forms, verified number change (`[irnoti_login]`, `[irnoti_login_button]`, `[irnoti_mobile_verify]`) | `sms/send` or `sms/pattern` |
| Store SMS extras | Bulk send, back-in-stock / sale alerts, tracking code and manual SMS on orders, product manager recipient, checkout consent, CF7 / Elementor / Gravity / WPForms events | `sms/send`, `sms/pattern` |

## Design

The admin UI follows the IRNoti platform design: RTL, Vazirmatn (bundled locally under the SIL OFL, no external font requests), brand `#FF3300`, warm `#FAF8F6` background, dark header, pill tabs, cards and status badges. Styles live in `assets/css/admin.css` (scoped to `.irn`, so they never leak into other admin pages) and `assets/css/otp.css` for the login form.

### Admin dashboard

**IRNoti → Overview** shows the status of every service, a setup-progress ring and a checklist. Tabs use icons, toggles are switches, and the widget tab has a live placement preview.

## Requirements

- WordPress 6.3+, PHP 8.0+ (with OpenSSL)
- WooCommerce for order SMS and bot product/order sync (optional)
- An IRNoti account and an API key (`irn_…`)

## Installation

1. Copy the `irnoti-service/` folder into `wp-content/plugins/` (or zip it and upload it) and activate it.
2. For the softphone, run `bin/vendor-jssip.sh` once (needs Node/npm). It builds `irnoti-service/assets/js/jssip.min.js`. Alternatively, set an `https://` JsSIP 3.x URL under **IRNoti → VoIP → Settings**. Without JsSIP everything works except the in-browser softphone.
3. Go to **IRNoti → Connection**, enter your API key and save.

### API key scopes

Create the key in the IRNoti panel with the scopes for the features you use:
`sms.send`, `sms.read`, `email.send`, `email.read`, `bot.read`, `bot.send`, and `wallet.read` / `ai.read` for the balances, and `ai.read`, `ai.chat`, `ai.image` for the content tools.
Note: the VoIP endpoints use `sms.read` / `sms.send`.

## Configuration guide

### SMS rules, patterns and templates
**IRNoti → SMS** has four sections:

- **Rules** – "when *event* happens (and *conditions* hold), send *text or pattern* to *recipient*".
  - Events: order status changes (every WooCommerce status), new order, order from the bot, note to customer, refund, low stock, out of stock, new customer, WordPress user registration.
  - Recipients: customer/user, admin (from Settings) or custom numbers.
  - Conditions (orders): minimum total, payment method, source (site / bot / any).
  - Text rules: click variable chips (`{order_id}`, `{first_name}`, `{total}`, `{items}`, `{order_url}` …) to insert them; live preview with sample data and a character/part counter (70 chars per Persian part, 67 when multi-part).
  - Pattern rules: pick an approved pattern; its `{placeholders}` become fields that are auto-mapped to matching variables (e.g. `{name}` → `{first_name}`, `{price}` → `{total}`), and you can edit each mapping. Values are cut to the API's 200-character limit.
  - Every send is idempotent (rule + order + event), so repeated WooCommerce hooks never double-send.
- **Patterns** – list your patterns with review status and create new ones (they go to review; once approved they appear in the rule editor).
- **Settings** – default line (picked from your lines), admin mobile, SMS login.
- **Send & log** – test send and the last 50 messages.

Rules from v0.1 (per-status templates and the admin new-order number) are migrated automatically.

- **Bulk send** – users (optionally one role), buyers (optionally of one product) or a pasted list; the first press only counts, sending goes through WP-Cron in batches of 100.

### Login and registration (replaces a mobile-login plugin)
**IRNoti → ورود و ثبت‌نام**. Turn on login, then registration, password login, popup and the WooCommerce / wp-login forms as needed. Any link to `#irnoti-login` opens the popup.

- A number is matched to an account by the plugin's verified number, then the Digits number, then (opt-in, unverified) the WooCommerce billing phone. The last two never open a staff account.
- Administrators cannot log in this way unless a filter allows it: `add_filter( 'irnoti_otp_allow_admins', '__return_true' );`
- Code pages must not be served from a full-page cache older than 12 hours (WordPress nonces expire).
- "Sign in before checkout" covers classic and block checkout.

### Store extras
- Order screen: tracking code and carrier (rule event "ثبت کد رهگیری", variables `{tracking_code}` `{tracking_carrier}`), and a manual SMS box.
- Product screen: "manager mobile"; rules with that recipient get only that manager's items.
- Product page: "tell me" alerts, confirmed by a code unless it is the signed-in user's own number.
- Dates in variables are Jalali when the site language is Persian.

### Bot (products and orders)
1. In the IRNoti panel create a **shop bot** and connect it to Bale/Telegram.
2. In **IRNoti → Bot**, pick the bot and enable auto-sync.
3. Click **Sync all products** for the initial import.
4. Enable **order pulling** to create WooCommerce orders from bot orders.

How the bot and WooCommerce stay in sync:

- **WooCommerce is the source of truth for the catalog and stock.** Any product save, and any stock movement (web order, refund, manual edit, bot order), is pushed to the bot, so the bot never sells what the store no longer has.
- **Bot orders become real WooCommerce orders** (every 5 minutes, or on demand): items are matched to your products, the customer is linked by mobile number when a matching user exists (no accounts are created), and WooCommerce's own order hooks reduce stock. Orders the bot marks as paid are completed with `payment_complete()`.
- If stock would go negative a warning order note is added.
- Status changes flow both ways. The "SMS rules" can react to bot orders (event "order from the bot", or the *source* condition).
- The Bot tab shows recent bot orders with a link to the matching WooCommerce order.

Prices are stored as integer Rials on the server. WooCommerce currency `IRR` is sent as is, `IRT` (Toman) is multiplied by 10. Any other currency is rejected rather than guessed.

Status mapping:

| Bot | WooCommerce |
|---|---|
| `new` | on-hold |
| `confirmed` | processing |
| `shipped` | processing |
| `done` | completed |
| `canceled` | cancelled |

Only `processing → confirmed`, `completed → done` and `cancelled → canceled` are pushed back to the bot.

### Email
Enable it, set a sender address on a domain you verified in IRNoti, and use **Send test email**. Failed API calls fall back to the default WordPress mailer, so mail is never silently lost.

### Webhooks
Webhooks can only be created in the IRNoti panel (the API does not accept API keys for this).
1. Copy the endpoint URL shown in **IRNoti → Connection**.
2. Create a webhook in the panel with that URL and choose the events.
3. Paste the signing secret back into the plugin.

Every verified event fires `do_action( 'irnoti_webhook_' . $event, $data, $payload )` and `do_action( 'irnoti_webhook', $event, $data, $payload )`. Example events: `message.delivered`, `email.bounced`, `call.inbound`.

### VoIP
- **Phone** – click-to-call (server bridges your line and the target) and the softphone. Create a SIP account first (see *SIP accounts*), choose it and press **Connect**.
- **Live calls** – refreshes every 5 seconds; hang up, hold or transfer.
- **Reports** – filter by date, direction, status and number; summary cards; "load more"; CSV export.
- **Recordings** – play, transcribe and delete call recordings and voicemail.
- **Block list** – block or unblock numbers.
- **SIP accounts** – create, rotate the password, delete.
- **Settings** – your from-number for click-to-call and an optional JsSIP URL.

The softphone requires the VoIP server to expose a WebSocket (WSS) endpoint for PJSIP.

## API reliability and guarantees

The same answers are in **IRNoti → پایداری API** in the plugin. Reviewed 2026-12-29; gaps are stated as gaps.

| Question | Today |
|---|---|
| Stable API versioning? | `/v1`. A breaking change is announced at least 6 months ahead, with `Deprecation` and `Sunset` headers. |
| Automated API contract tests? | On the platform: routes, request rules and the answers of the main endpoints. This plugin has no contract test against the server. |
| Are breaking changes managed? | Yes: 6 months' notice; a security or legal fix can come sooner. |
| Same retry policy everywhere? | The server SDKs share one rule. The plugin never repeats a failed request. |
| Rate limits per account, key, IP, service? | Per IP and endpoint (default 120/min, SMS 600, pattern 1200), not per key; optional daily quota per account. |
| Webhook retry and replay? | 6 attempts (1 min, 5 min, 30 min, 2 h, 6 h), and replay from the panel. The plugin skips an event it handled in the last 24 hours. |
| Published SLA / response time? | No. Live status: <https://irnoti.com/server-status>. |

## Security

- The API key is encrypted with AES-256-GCM (key derived from the WordPress salts) and is never sent to the browser. All API calls originate from the WordPress server.
- The API base URL must be `https://` (plain `http://localhost` is only accepted when `WP_DEBUG` is on).
- Every admin action requires the `manage_options` capability and a nonce.
- The VoIP proxy only forwards operations listed in `IRNoti_VoIP::OPS` and sanitizes every parameter.
- SMS sends use an `Idempotency-Key` (order + status) so a re-fired hook never double-bills.
- One-time codes are stored only as HMACs, expire after 5 minutes, allow 5 attempts and are limited per number, per IP and per day site-wide. With registration off, answers never reveal whether a number is registered. Profile numbers are typed by user managers only; everyone else verifies by code.
- Webhooks are authenticated by HMAC-SHA256 with a 5-minute timestamp tolerance.

## Development

```bash
php tests/pure-test.php     # dependency-free tests for helpers (mobile normalizing, webhook signature)
php bin/make-pot.php        # regenerate irnoti-service/languages/irnoti-service.pot
bin/vendor-jssip.sh         # build the JsSIP browser bundle
```

The admin UI strings are currently Persian (the default language of the platform); source strings are in the `irnoti-service` text domain and can be translated with the generated `.pot` file.

## Known assumptions to verify against a live server


- Response shape of `GET /botbuilder/bots` (array or `items`) and that `PUT …/shop/products` returns `id`.
- Field names of the softphone credentials response (`sipWsUrl`/`wsUrl`, `sipDomain`/`domain`, `username`, `secret`).
- Column names in the recordings and block-list tables.
- Bot order item prices are in Rials.

## License

GPL-2.0-or-later

## Not available yet
- **Live trends** and **learning from widget conversations** have no routes in the public API (OpenAPI), so they are not implemented. The ideas box is a model suggestion based on the site's own content, not search-volume data.
