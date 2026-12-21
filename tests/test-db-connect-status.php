<?php
/**
 * Tests the Database screen's connection message (SEAL_Admin::render_db_status) and SEAL_DB::connect_problem():
 * not set up, a server that can't be reached, a password that can't be decrypted, a missing CA file; and that the
 * page goes on after a failed connection. No MySQL needed (connects to a closed local port).
 *
 *   php tests/test-db-connect-status.php
 */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 403 ); exit; }
define( 'ABSPATH', __DIR__ . '/' );
define( 'AUTH_KEY', str_repeat( 'a', 64 ) ); define( 'SECURE_AUTH_KEY', str_repeat( 'b', 64 ) );
$GLOBALS['cfg'] = [ 'system_name' => 'Town', 'db_host' => '127.0.0.1:1', 'db_user' => 'ill', 'db_name' => 'ill_beta' ];
function seal_config( string $k ): string { return $GLOBALS['cfg'][ $k ] ?? ''; }
function current_user_can( $c ): bool { return true; }
function esc_html( $s ): string { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ): string { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function add_action( ...$a ) {} function add_filter( ...$a ) {}
if ( ! extension_loaded( 'mysqli' ) ) {
    // Stand-in for a server without the mysqli extension: connecting fails like a closed port does, thrown as
    // mysqli_sql_exception when $GLOBALS['strict'] (PHP 8.1+ default report mode), else returned as false.
    define( 'MYSQLI_CLIENT_SSL', 2048 );
    class mysqli_sql_exception extends RuntimeException {}
    class mysqli {
        public int $connect_errno = 0; public ?string $connect_error = null;
        public function options( ...$a ) { return true; } public function ssl_set( ...$a ) { return true; } public function close() {}
        public function real_connect( ...$a ) {
            $this->connect_errno = 2002; $this->connect_error = 'Connection refused';
            if ( $GLOBALS['strict'] ) { throw new mysqli_sql_exception( 'Connection refused' ); }
            return false;
        }
    }
    function mysqli_init() { return new mysqli(); }
    function mysqli_report( $m ) { $GLOBALS['strict'] = (bool) ( $m & 2 ); }
}
require dirname( __DIR__ ) . '/includes/class-seal-db.php';
require dirname( __DIR__ ) . '/admin/class-seal-admin.php';
mysqli_report( 3 );   // MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT, PHP 8.1+ default: failed connects throw

$fail = 0;
function t( string $name, bool $ok, string $extra = '' ): void { global $fail; if ( ! $ok ) { $fail++; } echo ( $ok ? 'PASS ' : 'FAIL ' ) . $name . ( $ok ? '' : "  $extra" ) . "\n"; }
$out = static function (): string { ob_start(); SEAL_Admin::render_db_status(); return (string) ob_get_clean(); };

$GLOBALS['cfg']['db_pass'] = SEAL_DB::encrypt_pass( 'secret' );
$h = $out();
t( 'unreachable server: error notice, names database and host', str_contains( $h, 'notice-error' ) && str_contains( $h, 'ill_beta' ) && str_contains( $h, '127.0.0.1:1' ), $h );
t( 'unreachable server: MySQL\'s reason shown', str_contains( $h, 'MySQL said:' ), $h );
t( 'good password: no decrypt note', ! str_contains( $h, 'decrypted' ), $h );

$GLOBALS['cfg']['db_pass'] = 'sod:' . base64_encode( random_bytes( 60 ) );   // saved under other secret keys
$GLOBALS['cfg']['db_ssl_ca'] = '/nonexistent/global-bundle.pem';
$_GET['settings-updated'] = 'true';
$h = $out();
t( 'undecryptable password: says enter it again', str_contains( $h, 'can&#039;t be decrypted' ) && str_contains( $h, 'Enter the password again' ), $h );
t( 'missing CA file: named', str_contains( $h, '/nonexistent/global-bundle.pem' ), $h );
t( 'after Save: starts with "Saved."', str_contains( $h, 'Saved. ❌' ), $h );
t( 'connect_problem() kept for other callers', str_contains( SEAL_DB::connect_problem(), 'MySQL said:' ) );

$GLOBALS['cfg']['db_name'] = '';
$h = $out();
t( 'not set up: warning, no connection attempt', str_contains( $h, 'notice-warning' ) && str_contains( $h, 'not set up yet' ), $h );

mysqli_report( 0 );   // as WordPress sets it: failed connects return false
$GLOBALS['cfg']['db_name'] = 'ill_beta';
$h = $out();
t( 'report mode off: same error notice', str_contains( $h, 'notice-error' ) && str_contains( $h, 'MySQL said: Connection refused' ), $h );

echo $fail ? "\nFAILURES: $fail\n" : "\nAll passed.\n";
exit( $fail ? 1 : 0 );
