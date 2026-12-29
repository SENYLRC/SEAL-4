<?php
/**
 * Request form, "Use library profile" list: every library shows its name, not only the selected one.
 * Run: php tests/test-request-profile-names.php
 */
define( 'ABSPATH', __DIR__ . '/' );
abstract class SEAL_Page_Base {}
class SEAL_Functions {
    public static function fetch_lib_profile( string $loc ): array {
        $rows = [ 'AAA' => 'Town Library', 'BBB' => 'River & Valley Library', 'EEE' => '' ];
        return isset( $rows[ $loc ] ) ? [ 'ok' => true, 'loc' => $loc, 'Name' => $rows[ $loc ] ] : [ 'ok' => false ];
    }
}
require dirname( __DIR__ ) . '/includes/pages/class-seal-page-request.php';

$class = new ReflectionClass( 'SEAL_Page_Request' );
$page  = $class->newInstanceWithoutConstructor();
$set   = function ( string $prop, $v ) use ( $class, $page ) { $class->getProperty( $prop )->setValue( $page, $v ); };
$label = fn( string $loc ) => $class->getMethod( 'loc_label' )->invoke( $page, $loc );
$set( 'selected_loc', 'AAA' );
$set( 'profile', SEAL_Functions::fetch_lib_profile( 'AAA' ) );

$fail = 0;
foreach ( [
    'selected library'           => [ 'AAA', 'Town Library (AAA)' ],
    'another library'            => [ 'BBB', 'River & Valley Library (BBB)' ],
    'code not in the directory'  => [ 'ZZZ', 'ZZZ' ],
    'library without a name'     => [ 'EEE', 'EEE' ],
] as $what => [ $loc, $want ] ) {
    $got = $label( $loc );
    $ok  = $got === $want;
    $fail += $ok ? 0 : 1;
    echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . ': ' . $got . "\n";
}
exit( $fail ? 1 : 0 );
