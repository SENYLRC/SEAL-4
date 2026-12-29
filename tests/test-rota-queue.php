<?php
/**
 * Automatic Fallback queue: each library is a backup once, however many copies the catalog lists.
 * Run: php tests/test-rota-queue.php
 */
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['cfg'] = [ 'rota_max_candidates' => '3' ];
function seal_config( $k ): string { return $GLOBALS['cfg'][ $k ] ?? ''; }
require dirname( __DIR__ ) . '/includes/class-seal-rota.php';

$fail = 0;
function t( string $what, bool $ok, string $got = '' ): void {
    global $fail;
    $fail += $ok ? 0 : 1;
    echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . ( $ok ? '' : " (got $got)" ) . "\n";
}
$c    = static fn( string $loc, string $call ): array => [ 'loc' => $loc, 'avail' => 'Available', 'call' => $call, 'alias' => $loc ];
$locs = static fn( array $q ): string => implode( ',', array_column( $q, 'loc' ) );
$many = [ $c( 'AAA', '1' ), $c( 'AAA', '2' ), $c( 'aaa ', '3' ), $c( 'BBB', '4' ), $c( 'BBB', '5' ), $c( 'CCC', '6' ) ];

$q = SEAL_Rota::build_queue( $many );
t( 'no picks: next two different libraries', $locs( $q ) === 'AAA,BBB', $locs( $q ) );
t( 'the first copy listed is the one kept', array_column( $q, 'call' ) === [ '1', '4' ], json_encode( $q ) );
$q = SEAL_Rota::build_queue( $many, [ 'AAA', 'CCC' ] );
t( 'two picks, one with several copies: both are used', $locs( $q ) === 'AAA,CCC', $locs( $q ) );
$q = SEAL_Rota::build_queue( $many, [ 'bbb', 'BBB' ] );
t( 'same library picked twice: queued once', $locs( $q ) === 'BBB', $locs( $q ) );
$q = SEAL_Rota::build_queue( $many, [ 'ZZZ' ] );
t( 'pick that was not offered: automatic order', $locs( $q ) === 'AAA,BBB', $locs( $q ) );
t( 'nothing left: empty queue', SEAL_Rota::build_queue( [] ) === [] );
$u = SEAL_Rota::unique_libraries( [ $c( '', '0' ), [ 'avail' => 'x' ], $c( 'AAA', '1' ) ] );
t( 'entries without a LOC code are dropped', $locs( $u ) === 'AAA', $locs( $u ) );
$GLOBALS['cfg']['rota_max_candidates'] = '1';
t( 'chain of one library: no backups', SEAL_Rota::build_queue( $many ) === [] );
exit( $fail ? 1 : 0 );
