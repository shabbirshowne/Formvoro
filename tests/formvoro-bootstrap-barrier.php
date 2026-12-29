<?php
/** Test-only MU plugin that pauses a selected WordPress bootstrap after MU loading. */
if ( 0 !== strpos( ABSPATH, '/tmp/formvoro-dash.' ) || ! file_exists( ABSPATH . 'stage-prefix.txt' ) ) {
    throw new Exception( 'Refusing to run outside the isolated test installation.' );
}
add_action( 'muplugins_loaded', function () {
    if ( '1' !== getenv( 'FORMVORO_BOOTSTRAP_BARRIER' ) ) return;
    file_put_contents( ABSPATH . 'formvoro-worker-ready', 'ready' );
    for ( $i = 0; $i < 300; $i++ ) {
        if ( file_exists( ABSPATH . 'formvoro-worker-release' ) ) {
            if ( '1' === getenv( 'FORMVORO_BARRIER_INVALIDATE' ) ) {
                wp_cache_delete( 'alloptions', 'options' );
                wp_cache_delete( 'active_plugins', 'options' );
            }
            return;
        }
        usleep( 100000 );
    }
    throw new Exception( 'Test barrier timed out.' );
}, 2 );
