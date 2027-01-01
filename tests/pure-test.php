<?php
// Dependency-free checks for the pure helpers. Run: php tests/pure-test.php
define( 'ABSPATH', __DIR__ );
// Minimal stubs for WordPress functions used by the pure helpers.
function wp_strip_all_tags( $s ) { return trim( strip_tags( preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $s ) ) ); }
function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); }
// Just enough of WordPress to drive the webhook receiver.
$GLOBALS['transients'] = array(); $GLOBALS['fired'] = 0; $GLOBALS['throw'] = false;
function get_transient( $k ) { return $GLOBALS['transients'][ $k ] ?? false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['transients'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['transients'][ $k ] ); return true; }
function sanitize_text_field( $s ) { return trim( (string) $s ); }
function get_option( $k, $d = false ) { return $d; }
function update_option( $k, $v, $a = null ) { return true; }
function do_action( $h, ...$args ) { if ( 'irnoti_webhook' === $h ) { if ( $GLOBALS['throw'] ) { throw new RuntimeException( 'handler failed' ); } $GLOBALS['fired']++; } }
class IRNoti_Settings { public static function webhook_secret() { return 's3cret'; } }
class WP_REST_Response { public $data; public $status; public function __construct( $d, $s ) { $this->data = $d; $this->status = $s; } }
class WP_REST_Request { private $b; public function __construct( $b ) { $this->b = $b; } public function get_body() { return $this->b; } public function get_header( $h ) { $t = time(); return 't=' . $t . ',v1=' . hash_hmac( 'sha256', $t . '.' . $this->b, 's3cret' ); } }
require __DIR__ . '/../irnoti-service/includes/class-irnoti-sms.php';
require __DIR__ . '/../irnoti-service/includes/class-irnoti-webhooks.php';
require __DIR__ . '/../irnoti-service/includes/class-irnoti-sms-rules.php';
require __DIR__ . '/../irnoti-service/includes/class-irnoti-widget.php';
require __DIR__ . '/../irnoti-service/includes/class-irnoti-seo.php';
require __DIR__ . '/../irnoti-service/includes/class-irnoti-ai.php';
require __DIR__ . '/../irnoti-service/includes/class-irnoti-rank.php';
require __DIR__ . '/../irnoti-service/includes/class-irnoti-seo-head.php';
defined( 'DAY_IN_SECONDS' ) || define( 'DAY_IN_SECONDS', 86400 );
require __DIR__ . '/../irnoti-service/includes/class-irnoti-promo.php';
foreach ( array( 'redirects', 'breadcrumbs', 'seo-import', 'nav', 'setup' ) as $f ) {
	require __DIR__ . '/../irnoti-service/includes/class-irnoti-' . $f . '.php';
}
$fail = 0;
if ( ! function_exists( '__' ) ) {
	function __( $s ) { return $s; }
}
function check( $name, $cond ) { global $fail; echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n"; $fail += $cond ? 0 : 1; }

check( 'normalize 98', IRNoti_SMS::normalize( '+98 912 345 6789' ) === '09123456789' );
check( 'normalize 0098', IRNoti_SMS::normalize( '00989123456789' ) === '09123456789' );
check( 'normalize persian digits', IRNoti_SMS::normalize( '۰۹۱۲۳۴۵۶۷۸۹' ) === '09123456789' );
check( 'normalize 9xxxxxxxxx', IRNoti_SMS::normalize( '9123456789' ) === '09123456789' );

$secret = 's3cret'; $body = '{"event":"message.sent"}'; $t = 1700000000;
$sig = 't=' . $t . ',v1=' . hash_hmac( 'sha256', $t . '.' . $body, $secret );
check( 'webhook valid', IRNoti_Webhooks::verify( $secret, $body, $sig, 300, $t + 10 ) );
check( 'webhook wrong secret', ! IRNoti_Webhooks::verify( 'x', $body, $sig, 300, $t + 10 ) );
check( 'webhook tampered body', ! IRNoti_Webhooks::verify( $secret, $body . ' ', $sig, 300, $t + 10 ) );
check( 'webhook stale', ! IRNoti_Webhooks::verify( $secret, $body, $sig, 300, $t + 301 ) );
check( 'webhook empty secret', ! IRNoti_Webhooks::verify( '', $body, $sig, 300, $t ) );
check( 'webhook garbage header', ! IRNoti_Webhooks::verify( $secret, $body, 'nope', 300, $t ) );
$deliver = static function ( $id ) { return IRNoti_Webhooks::handle( new WP_REST_Request( json_encode( array( 'id' => $id, 'event' => 'message.sent', 'data' => array() ) ) ) ); };
$deliver( '41' ); $again = $deliver( '41' );
check( 'webhook duplicate delivery runs once', 1 === $GLOBALS['fired'] && 200 === $again->status && ! empty( $again->data['duplicate'] ) );
$deliver( '42' );
check( 'webhook new delivery runs', 2 === $GLOBALS['fired'] );
$deliver( 'test' ); $deliver( 'test' );
check( 'webhook panel test is never deduplicated', 4 === $GLOBALS['fired'] );
$GLOBALS['transients']['irnoti_wh_43'] = 'busy';
check( 'webhook concurrent duplicate asks for a retry', 409 === $deliver( '43' )->status && 4 === $GLOBALS['fired'] );
$GLOBALS['throw'] = true;
try { $deliver( '44' ); } catch ( RuntimeException $e ) {}
$GLOBALS['throw'] = false; $deliver( '44' );
check( 'webhook failed handler is run again on retry', 5 === $GLOBALS['fired'] );
check( 'render vars', IRNoti_SMS_Rules::render( 'سلام {name}، سفارش {order_id} {missing}', array( 'name' => 'سارا', 'order_id' => '12' ) ) === 'سلام سارا، سفارش 12' );
check( 'segments empty', IRNoti_SMS_Rules::segments( '' ) === 0 );
check( 'segments persian 70', IRNoti_SMS_Rules::segments( str_repeat( 'س', 70 ) ) === 1 );
check( 'segments persian 71', IRNoti_SMS_Rules::segments( str_repeat( 'س', 71 ) ) === 2 );
check( 'segments ascii 160', IRNoti_SMS_Rules::segments( str_repeat( 'a', 160 ) ) === 1 );
check( 'segments ascii 161', IRNoti_SMS_Rules::segments( str_repeat( 'a', 161 ) ) === 2 );
$w = IRNoti_Widget::parse_embed( '<script async src="https://cdn.irnoti.com/w.js" data-key="abc" onload="evil()" data-position="left"></script>' );
check( 'widget src', 'https://cdn.irnoti.com/w.js' === $w['src'] );
check( 'widget data attrs only', array( 'data-key' => 'abc', 'data-position' => 'left' ) === $w['attrs'] );
check( 'widget bare url', 'https://api.irnoti.com/a.js' === IRNoti_Widget::parse_embed( 'https://api.irnoti.com/a.js' )['src'] );
check( 'widget rejects http', '' === IRNoti_Widget::parse_embed( '<script src="http://x.io/a.js"></script>' )['src'] );
check( 'widget rejects js url', '' === IRNoti_Widget::parse_embed( '<script src="javascript:alert(1)"></script>' )['src'] );
check( 'widget empty', '' === IRNoti_Widget::parse_embed( '' )['src'] );
check( 'widget default src is https', 0 === strpos( IRNoti_Widget::DEFAULT_SRC, 'https://' ) );
check( 'widget rejects foreign host', '' === IRNoti_Widget::parse_embed( 'https://evil.example/a.js' )['src'] );
check( 'widget api base', 'https://api.irnoti.com/v1' === IRNoti_Widget::api_base( IRNoti_Widget::DEFAULT_SRC ) );

// SEO analyzer
$ids = static function ( $r, $state ) { return array_column( array_filter( $r['checks'], static function ( $c ) use ( $state ) { return $c['state'] === $state; } ), 'id' ); };
$empty = IRNoti_SEO::analyze( array() );
check( 'seo empty is low', 'low' === $empty['grade'] && $empty['score'] < 50 );
$body  = '<p>' . str_repeat( 'خرید کفش ورزشی مردانه با کیفیت و قیمت مناسب از فروشگاه ما. ', 3 ) . '</p><h2>راهنمای انتخاب کفش ورزشی</h2><p>' . str_repeat( 'کفش ورزشی باید سبک باشد و پا را خوب نگه دارد. ', 25 ) . '</p><img src="a.jpg" alt="کفش ورزشی"><a href="/shop">فروشگاه</a> <a href="https://example.org/x">منبع</a>';
$good  = IRNoti_SEO::analyze( array( 'title' => 'راهنمای خرید کفش ورزشی مردانه برای دویدن', 'content' => $body, 'desc' => 'در این راهنما کفش ورزشی مناسب را با نکات کلیدی انتخاب کنید و بهترین گزینه‌ها را با قیمت مناسب از فروشگاه ما بخرید.', 'kw' => 'کفش ورزشی', 'slug' => 'sport-shoes-guide', 'has_thumb' => true, 'host' => 'shop.test' ) );
check( 'seo title ok', in_array( 'title_len', $ids( $good, 'ok' ), true ) );
check( 'seo kw in title', in_array( 'kw_title', $ids( $good, 'ok' ), true ) );
check( 'seo heading + links', in_array( 'headings', $ids( $good, 'ok' ), true ) && in_array( 'links_internal', $ids( $good, 'ok' ), true ) && in_array( 'links_external', $ids( $good, 'ok' ), true ) );
check( 'seo alt present', in_array( 'img_alt', $ids( $good, 'ok' ), true ) );
check( 'seo slug lacks kw (latin slug, persian kw)', in_array( 'kw_slug', $ids( $good, 'warn' ), true ) );
check( 'seo good beats empty', $good['score'] > 70 && $good['score'] > $empty['score'] );
$noalt = IRNoti_SEO::analyze( array( 'content' => '<img src="a.jpg"><img src="b.jpg" alt="">' ) );
check( 'seo missing alt is bad', in_array( 'img_alt', $ids( $noalt, 'bad' ), true ) );
$arabic = IRNoti_SEO::analyze( array( 'title' => 'كتاب خوب', 'kw' => 'کتاب', 'content' => '<p>x</p>' ) );
check( 'seo arabic/persian letters match', in_array( 'kw_title', $ids( $arabic, 'ok' ), true ) );
check( 'seo no kw skips kw checks', ! in_array( 'kw_title', array_column( $empty['checks'], 'id' ), true ) && in_array( 'kw_missing', array_column( $empty['checks'], 'id' ), true ) );
check( 'seo product needs fewer words', in_array( 'words', $ids( IRNoti_SEO::analyze( array( 'type' => 'product', 'content' => '<p>' . str_repeat( 'کفش ', 130 ) . '</p>' ) ), 'ok' ), true ) );
check( 'seo text strips script and shortcode', 'سلام' === IRNoti_SEO::text( '<script>x()</script><p>سلام</p>[gallery ids="1"]' ) );

// AI helpers
check( 'ai extract text', 'hi' === IRNoti_AI::extract_text( array( 'text' => 'hi' ) ) );
check( 'ai extract openai-like', 'yo' === IRNoti_AI::extract_text( array( 'choices' => array( array( 'message' => array( 'content' => 'yo' ) ) ) ) ) );
check( 'ai extract nested data', 'n' === IRNoti_AI::extract_text( array( 'data' => array( 'output' => 'n' ) ) ) );
check( 'ai extract empty', '' === IRNoti_AI::extract_text( array( 'x' => 1 ) ) );
check( 'ai image url', array( 'url' => 'https://a/b.png' ) === IRNoti_AI::extract_image( array( 'data' => array( array( 'url' => 'https://a/b.png' ) ) ) ) );
check( 'ai image b64 strips prefix', array( 'b64' => 'AAA' ) === IRNoti_AI::extract_image( array( 'image' => 'data:image/png;base64,AAA' ) ) );
check( 'ai image openai b64', array( 'b64' => 'QQ==' ) === IRNoti_AI::extract_image( array( 'data' => array( array( 'b64_json' => 'QQ==' ) ) ) ) );
check( 'ai parse ideas from fenced json', 1 === count( IRNoti_AI::parse_ideas( "```json\n[{\"title\":\"x\",\"keywords\":[\"a\"]}]\n```" ) ) );
check( 'ai parse ideas garbage', array() === IRNoti_AI::parse_ideas( 'نمی‌دانم' ) );
check( 'ai split lines', array( 'a', 'b' ) === IRNoti_AI::split_lines( "1. a\n- b\n\n۲) b" ) );
check( 'ai split title', array( 'سلام دنیا', '<p>x</p>' ) === IRNoti_AI::split_title_body( "عنوان: «سلام دنیا»\n<p>x</p>" ) );
$t = IRNoti_AI::normalize_trends( array( 'items' => array( array( 'title' => 'الف', 'keywords' => 'a, b', 'score' => '3' ), 'ب', array( 'x' => 1 ) ) ) );
check( 'ai trends normalize', 2 === count( $t ) && array( 'a', 'b' ) === $t[0]['keywords'] && 'ب' === $t[1]['title'] );
$p = IRNoti_AI::build_prompt( 'title', array( 'title' => 'T', 'kw' => 'K' ) );
check( 'ai prompt has keyword and type', false !== strpos( $p[1], 'K' ) && 'lines' === $p[2] );
check( 'ai prompt truncates text', mb_strlen( IRNoti_AI::build_prompt( 'optimize', array( 'text' => str_repeat( 'x', 20000 ) ) )[1] ) < 6600 );

// Rank link: the allow-list and the output escaping (the same cases the IRNoti server checks when a change is proposed)
check( 'rank plain strips tags and controls', 'عنوان تست' === IRNoti_Rank::plain( "  <b>عنوان</b>\x00 \n تست " ) );
check( 'rank path ok', '/blog/a' === IRNoti_Rank::clean_path( 'blog/a' ) && '/a/b' === IRNoti_Rank::clean_path( '/a/b' ) );
foreach ( array( '', '/', 'https://evil.com/a', '//evil.com/a', 'javascript:alert(1)', '/a/../b', '/a?x=1', '/a#x', "/a\x00b", '/a\\b' ) as $bad ) {
	check( 'rank path refused: ' . json_encode( $bad ), '' === IRNoti_Rank::clean_path( $bad ) );
}
check( 'rank schema ok', IRNoti_Rank::schema_ok( '{"@context":"https://schema.org","@type":"Article"}' ) );
check( 'rank schema needs context', ! IRNoti_Rank::schema_ok( '{"@type":"Article"}' ) );
check( 'rank schema rejects list and junk', ! IRNoti_Rank::schema_ok( '[1]' ) && ! IRNoti_Rank::schema_ok( 'nope' ) && ! IRNoti_Rank::schema_ok( '' ) );
check( 'rank schema rejects foreign context', ! IRNoti_Rank::schema_ok( '{"@context":"https://evil.test/x"}' ) );
check( 'rank schema size cap', ! IRNoti_Rank::schema_ok( '{"@context":"https://schema.org","x":"' . str_repeat( 'a', 6000 ) . '"}' ) );
$ld = IRNoti_Rank::encode_ld( array( '@context' => 'https://schema.org', 'name' => 'x</script><script>alert(1)</script> & "q"' ) );
check( 'rank json-ld cannot close the script tag', false === stripos( $ld, '</' ) && false === strpos( $ld, '<' ) );
check( 'rank json-ld round-trips', 'x</script><script>alert(1)</script> & "q"' === json_decode( $ld, true )['name'] );
list( $ok, $why, $d ) = IRNoti_Rank::clean_command( array( 'kind' => 'post_meta', 'post' => '/a', 'title' => 'عنوان', 'description' => '' ) );
check( 'rank meta ok', $ok && 'عنوان' === $d['title'] && '/a' === $d['post'] );
check( 'rank meta needs something', 'empty' === IRNoti_Rank::clean_command( array( 'kind' => 'post_meta', 'post' => '/a' ) )[1] );
check( 'rank meta title limit', 'too_long' === IRNoti_Rank::clean_command( array( 'kind' => 'post_meta', 'post' => '/a', 'title' => str_repeat( 'ا', 71 ) ) )[1] );
check( 'rank meta description limit', 'too_long' === IRNoti_Rank::clean_command( array( 'kind' => 'post_meta', 'post' => '/a', 'description' => str_repeat( 'ا', 201 ) ) )[1] );
check( 'rank meta limit counts letters not bytes', IRNoti_Rank::clean_command( array( 'kind' => 'post_meta', 'post' => '/a', 'title' => str_repeat( 'ا', 70 ) ) )[0] );
check( 'rank jsonld ok', IRNoti_Rank::clean_command( array( 'kind' => 'jsonld', 'post' => '/a', 'json' => '{"@context":"https://schema.org"}' ) )[0] );
check( 'rank jsonld not schema', 'not_schema' === IRNoti_Rank::clean_command( array( 'kind' => 'jsonld', 'post' => '/a', 'json' => '{"x":1}' ) )[1] );
foreach ( array( 'run_php', 'option', 'file', 'eval', '' ) as $kind ) {
	check( 'rank refuses kind: ' . $kind, 'unknown_kind' === IRNoti_Rank::clean_command( array( 'kind' => $kind, 'post' => '/a' ) )[1] );
}
check( 'rank bad path first', 'bad_path' === IRNoti_Rank::clean_command( array( 'kind' => 'post_meta', 'post' => 'https://evil.com/a', 'title' => 'x' ) )[1] );
$src = (string) file_get_contents( __DIR__ . '/../irnoti-service/includes/class-irnoti-rank.php' );
foreach ( array( 'register_rest_route', 'wp_ajax_nopriv', 'admin_post_nopriv', 'eval(', 'shell_exec', 'system(', 'passthru', 'file_put_contents', 'unserialize(', "'sslverify'           => false" ) as $bad ) {
	check( 'rank source has no ' . $bad, false === strpos( $src, $bad ) );
}
check( 'rank source verifies certificates, no redirects, safe remote', false !== strpos( $src, "'sslverify'           => true" ) && false !== strpos( $src, "'redirection'         => 0" ) && false !== strpos( $src, 'wp_safe_remote_post' ) );
check( 'rank source keeps php 8.0 compatibility (no array_is_list)', false === strpos( $src, 'array_is_list' ) );
check( 'promo never closed', ! IRNoti_Promo::hidden( 0, 1800000000 ) );
check( 'promo snoozed', IRNoti_Promo::hidden( 1800000000, 1800000000 + 29 * DAY_IN_SECONDS ) );
check( 'promo returns after 30 days', ! IRNoti_Promo::hidden( 1800000000, 1800000000 + 30 * DAY_IN_SECONDS ) );
// Basic SEO
$tpl = '%title% %sep% %page% %sep% %sitename%';
check( 'title template drops the empty page', 'الف | سایت' === IRNoti_SEO_Head::template( $tpl, array( 'title' => 'الف', 'sitename' => 'سایت' ), '|' ) );
check( 'title template keeps the page', 'الف - صفحهٔ ۲ - سایت' === IRNoti_SEO_Head::template( $tpl, array( 'title' => 'الف', 'page' => 'صفحهٔ ۲', 'sitename' => 'سایت' ), '-' ) );
check( 'title template trims edge separators', 'سایت' === IRNoti_SEO_Head::template( '%sitename% %sep% %tagline%', array( 'sitename' => 'سایت' ), '|' ) );
check( 'title template keeps separator characters inside a title', 'A | B - C | S' === IRNoti_SEO_Head::template( $tpl, array( 'title' => 'A | B - C', 'sitename' => 'S' ), '|' ) );
check( 'summary short text untouched', 'سلام دنیا' === IRNoti_SEO_Head::summarize( "سلام \n دنیا" ) );
$sum = IRNoti_SEO_Head::summarize( str_repeat( 'کلمه ', 100 ) );
check( 'summary cuts at a word', mb_strlen( $sum ) <= 156 && 'کلمه…' === mb_substr( $sum, -5 ) );
check( 'web url', 'https://a.ir/x.png' === IRNoti_SEO_Head::web_url( ' https://a.ir/x.png ' ) && '' === IRNoti_SEO_Head::web_url( 'javascript:alert(1)' ) && '' === IRNoti_SEO_Head::web_url( '/x.png' ) );
$g = IRNoti_SEO_Head::graph( array( 'home' => 'https://a.ir/', 'site' => 'S', 'url' => 'https://a.ir/p/', 'title' => 'T', 'article' => array( 'published' => 'x', 'modified' => 'y', 'author' => 'z' ) ) );
check( 'schema graph types', array( 'Organization', 'WebSite', 'WebPage', 'Article' ) === array_column( $g['@graph'], '@type' ) );
check( 'schema graph without article', 3 === count( IRNoti_SEO_Head::graph( array( 'home' => 'h', 'site' => 's', 'url' => 'u', 'title' => 't' ) )['@graph'] ) );
$st = IRNoti_SEO::analyze( array( 'title' => 'کوتاه', 'seo_title' => 'راهنمای خرید کفش ورزشی مردانه برای دویدن' ) );
check( 'seo title checks read the SEO title', in_array( 'title_len', $ids( $st, 'ok' ), true ) );
// Redirects
check( 'redirect source from a full address', '/old/page' === IRNoti_Redirects::normalize( 'https://a.ir/old/page/?utm=1#x' ) );
check( 'redirect source in a subfolder install', '/old' === IRNoti_Redirects::normalize( '/shop/old/', '/shop' ) );
check( 'redirect target refuses other schemes and protocol-relative hosts', '' === IRNoti_Redirects::clean_target( 'javascript:alert(1)' ) && '' === IRNoti_Redirects::clean_target( '//evil.example' ) && '' === IRNoti_Redirects::clean_target( "/a\r\nSet-Cookie: x" ) );
check( 'redirect never takes the home page or the admin', '' !== IRNoti_Redirects::problem( '/', '/a', 301 ) && '' !== IRNoti_Redirects::problem( '/wp-login.php', '/a', 301 ) );
check( 'redirect needs a target except for 410', '' !== IRNoti_Redirects::problem( '/a', '', 301 ) && '' === IRNoti_Redirects::problem( '/a', '', 410 ) );
// Import and breadcrumbs
check( 'import reads noindex from both plugins', '1' === IRNoti_SEO_Import::convert( '_irnoti_seo_noindex', '1' ) && '1' === IRNoti_SEO_Import::convert( '_irnoti_seo_noindex', array( 'noindex' ) ) && '' === IRNoti_SEO_Import::convert( '_irnoti_seo_noindex', '2' ) );
check( 'breadcrumb schema needs two steps', null === IRNoti_Breadcrumbs::schema( array( array( 'name' => 'خانه', 'url' => 'https://a.ir/' ) ), 'https://a.ir/' ) );
// Menu
check( 'menu first tabs are the menus', 'irnoti' === IRNoti_Nav::page( 'overview' ) && 'irnoti-seo' === IRNoti_Nav::page( 'seo-home' ) && 'irnoti-bulk' === IRNoti_Nav::page( 'bulk' ) );
check( 'old and new addresses open the same screen', 'content' === IRNoti_Nav::resolve( 'irnoti', 'content' ) && 'content' === IRNoti_Nav::resolve( 'irnoti-content', '' ) && 'overview' === IRNoti_Nav::resolve( 'irnoti', 'nope' ) );
check( 'menu hooks recognised', IRNoti_Nav::is_ours( 'x_page_irnoti-bulk' ) && ! IRNoti_Nav::is_ours( 'toplevel_page_irnotify' ) );
// Guided setup
$seps = array( '|', '-' );
$plan = IRNoti_Setup::parse_plan( "```json\n{\"home_title\":\"<b>قهوه</b> تازه\",\"home_desc\":\"توضیح\",\"sep\":\"<\",\"tips\":[\"یک\",5],\"seo_head\":0}\n```", $seps );
check( 'setup plan keeps only known plain fields', array( 'home_title', 'home_desc', 'sep', 'tips' ) === array_keys( $plan ) && 'قهوه تازه' === $plan['home_title'] && '|' === $plan['sep'] && array( 'یک' ) === $plan['tips'] );
check( 'setup plan refuses an unreadable answer', null === IRNoti_Setup::parse_plan( 'نمی‌دانم', $seps ) && null === IRNoti_Setup::parse_plan( '{"home_title":""}', $seps ) );
check( 'setup without AI writes a title', 'S %sep% آموزش' === IRNoti_Setup::rules( 'school', '', 'S', '' )['home_title'] );
exit( $fail ? 1 : 0 );
