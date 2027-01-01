=== IRNoti Service ===
Contributors: irnoti
Tags: sms, woocommerce, telegram, seo, voip
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WordPress and WooCommerce to IRNoti: SMS rules, shop bot (Bale/Telegram) sync, email, site chat widget and VoIP softphone.

== Description ==

**IRNoti Service** connects WordPress and WooCommerce to the [IRNoti](https://irnoti.com) platform: SMS, shop bots, email, a site chat widget, AI-assisted SEO and a VoIP softphone, all from one Persian (RTL) admin screen. Set it up in minutes: enter your API key, switch on the services you need.

= Features =

* Free SEO: titles, descriptions, Open Graph, schema, breadcrumbs, sitemap settings, redirects, 404 log, bulk editing and import from Yoast SEO or Rank Math.
* IRNoti Rank: one-click ownership proof, score, rank, most important fixes and a page audit inside WordPress.

* **SMS rule engine** – send a text or an approved pattern on WooCommerce order events, new registrations and more. Conditions (for example order total), placeholders, live preview with character count, pattern manager, test send and delivery log.
* **Passwordless SMS login** – one-time-code login with the `[irnoti_login]` shortcode, rate-limited per IP and per number, respecting lockouts and 2FA plugins. The plugin never creates users.
* **Shop bot (Bale / Telegram)** – mirrors WooCommerce products, prices and stock to your shop bot and pulls bot orders into WooCommerce.
* **Email** – sends `wp_mail()` through IRNoti with automatic fallback to the default WordPress mailer on error.
* **Site chat widget** – IRNoti support and AI chat on every page, the home page or the shop only; delay, position and the `[irnoti_widget]` shortcode, with a live preview.
* **Content & SEO (AI)** – per-item SEO score and problem list for posts, pages and products; in the editor generate SEO title, meta description, keyword, rewrite, FAQ, excerpt and featured image; topic ideas with one-click drafts.
* **Site rank link** – optional read-only hourly health summary for your IRNoti Rank report; applies only the SEO title/description and JSON-LD changes you approved. The plugin opens no endpoint; IRNoti cannot call into your site.
* **VoIP and softphone** – click-to-call, browser softphone, live calls, call reports, recordings and voicemail, block list and SIP accounts.
* **Webhooks** – HMAC-verified events with `irnoti_webhook_{event}` actions for developers.
* **System health** – one screen that checks the API key, connectivity, cron and widget script.
* **Overview dashboard** – module status, setup checklist, wallet credit and quick links.

= External services =
This plugin requires an IRNoti account and API key. It sends data to the IRNoti API (`https://api.irnoti.com/v1`) only for features you enable:

* SMS: recipient mobile number and message text (or pattern values) when a rule fires, on test send, or on SMS login.
* Email: recipient, subject and body of WordPress emails when "send via IRNoti" is on.
* Bot: product data (title, price, stock, image URL) and order status changes.
* AI tools: the title and text of the post you ask the AI to optimise, sent to IRNoti AI only when you press an AI button.
* Site rank link (only when you enter a site token): every hour, WordPress/PHP/theme versions, the list of plugin names and versions with whether each is active or has an update, indexability, HTTPS, permalink and debug settings, the SEO plugin in use, and the number of published posts and pages. No post content, users, orders or credentials. It receives only changes you approved.
* Setup wizard AI suggestion (only when you press the button): site name, tagline, your one-sentence description and the titles of up to 10 published pages.
* Rank (when you open "SEO IRNoti → Site rank" with an API key): this site's domain is sent to read its score. Claiming adds a verification meta tag to your home page, which IRNoti reads from outside. A site audit asks IRNoti to read public pages of your sitemap.
* VoIP: numbers you dial or block, and SIP account requests.
* Widget: when enabled, visitors' browsers load `https://api.irnoti.com/v1/embed/widget.js`, which contacts IRNoti to run the chat.

Service provided by IRNoti (https://irnoti.com): [Terms of service](https://irnoti.com/terms) · [Privacy policy](https://irnoti.com/privacy).

The health check in **IRNoti → System health** calls `https://api.irnoti.com/v1` (and fetches the widget script URL above) to test connectivity; it sends only your API key and this site's domain. SMS login one-time codes are sent through the same SMS service and are never written to the plugin's SMS log.

== Installation ==

1. Upload the plugin and activate it.
2. Open **IRNoti → Connection**, enter your API key (`irn_…`) and save.
3. Configure the services you need from the other tabs.

== Frequently Asked Questions ==

= Do I need an IRNoti account? =
Yes. Create an account at https://irnoti.com, then generate an API key (`irn_…`) and paste it under **IRNoti → Connection**.

= Does it work without WooCommerce? =
Yes. SMS login, email, widget, SEO tools and VoIP work without WooCommerce. Order SMS rules and the shop bot need it.

= Does the plugin send data without my action? =
Only for features you enable. See the External services section for exactly what is sent and when.

= What can I rely on in the IRNoti API? =
The **IRNoti → API reliability** tab explains it in full. In short:

* Versioning: `/v1`; a breaking change is announced at least 6 months ahead, with `Deprecation` and `Sunset` headers.
* Contract tests: the platform tests routes, request rules and the answers of its main endpoints; the plugin has no contract test against the server.
* Breaking changes: 6 months' notice; a security or legal fix can come sooner.
* Retries: the plugin does not repeat a failed request; the IRNoti SDKs follow their own rules.
* Rate limits: per IP and per endpoint (default 120 requests/min, SMS send 600, pattern 1200), not per API key. An account may also have a daily quota.
* Webhooks: retried after 1 min, 5 min, 30 min, 2 h and 6 h; a finished delivery can be sent again from the panel. The plugin handles an event once within 24 hours.
* SLA: none published. Live status: https://irnoti.com/server-status

== Screenshots ==

1. Overview: service status, setup progress and quick links.
2. SMS rules: events, conditions, placeholders and live message preview.
3. Shop bot: product sync and bot orders imported into WooCommerce.
4. Content & SEO: per-item score and one-click AI improvements.
5. Site widget: placement, delay and live preview.
6. VoIP: softphone, call statistics, reports and recordings.

== Changelog ==

= 1.3.0 =
* Guided setup after activation: a few questions, a suggested home title and description (optionally written by IRNoti AI, applied only after you confirm), import and rank claim.
* New "SEO IRNoti" menu with side navigation, and a redesigned menu for the whole plugin.
* Basic SEO (free, off until you turn it on): title templates with a Google preview, meta description, canonical, noindex, Open Graph and X cards, schema (Organization, WebSite, WebPage, Article, BreadcrumbList), fields for categories and tags. Prints nothing while Yoast SEO, Rank Math or another SEO plugin is active.
* Redirects (301, 302, 307, 410) with automatic redirect on slug change, and a 404 log (no IP addresses).
* Breadcrumbs shortcode `[irnoti_breadcrumbs]`, sitemap and indexing settings, bulk editing of titles and descriptions.
* Import from Yoast SEO and Rank Math; existing values are never overwritten.
* Rank: claim the site with one click, see score, rank and top fixes, and audit pages (the site audit needs the domain's professional plan).

= 1.2.5 =
* Fix: a webhook event that arrives again within 24 hours is no longer processed twice.
* New: "API reliability" tab that states what you can rely on (versioning, contract tests, breaking changes, retries, rate limits, webhooks, SLA), gaps included.

= 1.2.4 =
* New: sign-up offer on the plugin screen (one free month of professional services for new accounts, 30% off the first purchase) and a link in the plugins list. The banner can be closed for 30 days.

= 1.2.3 =
* Security: SMS login no longer uses wp_signon() or an `authenticate` filter that could mask another plugin's error. A user is signed in only after a valid one-time code, and only if the core `wp_authenticate_user` filter (lockouts, blocked accounts, 2FA gates) allows it; `wp_login` still fires. Verification is now rate-limited per IP and per number. The plugin never creates users.
* New: rank and statistics summary (score, rank, visits, site-ownership status) on the Site rank tab; full details open on irnoti.com.

= 1.2.2 =
* Security: SMS one-time-code login signs in through wp_signon(), so WordPress authenticate filters, login limiters and 2FA plugins apply.

= 1.2.1 =
* Maintenance release.

= 1.2.0 =
* New: "Site rank" tab and link to IRNoti Rank (professional plan): hourly read-only health summary, approved SEO title/description and JSON-LD applied from the IRNoti studio, applied-changes list, health check. Pull-only, two allowed actions, separate site token.

= 1.1.8 =
* New: Content & SEO tab with per-item SEO score and problems for posts, pages and products.
* New: editor box with live score and AI tools (title, meta description, keyword, SEO rewrite, FAQ, excerpt, featured image) using IRNoti AI.
* New: AI topic ideas box with one-click SEO draft.
* API key scopes for these tools: ai.read, ai.chat, ai.image.

= 0.1.0 =
* Initial release: SMS rules, bot/WooCommerce sync, email, site widget, VoIP, overview dashboard.
