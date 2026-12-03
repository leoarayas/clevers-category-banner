<?php

define( 'ABSPATH', __DIR__ );
define( 'MONTH_IN_SECONDS', 2592000 );

$hooks = array();
$transients = array();
$images = array( 10 => array( 'width' => 1200 ), 11 => array( 'width' => 1400 ) );
$render_count = 0;
$term_queries = 0;
$scripts = array();
$screen = (object) array( 'taxonomy' => 'product_cat' );
$ordering = true;

function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function plugin_dir_url( $file ) { return 'https://example.invalid/plugin/'; }
function add_action( $hook, $callback, $priority = 10, $argc = 1 ) { $GLOBALS['hooks'][ $hook ][] = $callback; }
function add_filter( $hook, $callback, $priority = 10, $argc = 1 ) { add_action( $hook, $callback, $priority, $argc ); }
function add_shortcode( $tag, $callback ) {}
function wp_parse_args( $args, $defaults ) { return array_merge( $defaults, $args ); }
function wp_json_encode( $value ) { return json_encode( $value ); }
function get_transient( $key ) { return $GLOBALS['transients'][ $key ] ?? false; }
function set_transient( $key, $value, $expiration ) { $GLOBALS['transients'][ $key ] = $value; }
function delete_transient( $key ) { unset( $GLOBALS['transients'][ $key ] ); }
function get_terms( $args ) { ++$GLOBALS['term_queries']; return array( 1 ); }
function term_description( $term ) { return $term->description; }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_attr( $value ) { return esc_html( $value ); }
function wp_kses_post( $value ) { return $value; }
function wp_get_attachment_metadata( $id ) { return $GLOBALS['images'][ $id ] ?? false; }
function wp_get_attachment_url( $id ) { return isset( $GLOBALS['images'][ $id ] ) ? "/uploads/$id.png" : false; }
function wp_get_attachment_image( $id, ...$args ) {
    ++$GLOBALS['render_count'];
    $data = wp_get_attachment_metadata( $id );
    return $data ? "<img src=\"/uploads/$id.png\" width=\"{$data['width']}\">" : '';
}
function get_current_screen() { return $GLOBALS['screen']; }
function wp_script_is( $handle, $status ) { return $handle === 'woocommerce_term_ordering' && $GLOBALS['ordering']; }
function wp_enqueue_media() {}
function wp_add_inline_script( $handle, $code ) { throw new RuntimeException( 'Global inline JavaScript must not be registered.' ); }
function wp_enqueue_script( $handle, $uri, $deps, $version, $footer ) { $GLOBALS['scripts'][ $handle ] = $uri; }

require dirname( __DIR__ ) . '/clevers-category-banner.php';

function expect( $expected, $actual, $message ) {
    if ( $expected !== $actual ) {
        throw new RuntimeException( $message . ': ' . var_export( $actual, true ) );
    }
}

$term = (object) array( 'term_id' => 1, 'name' => 'Old name', 'description' => 'Old description' );
$variant = array( 'id' => '1', 'show_desc' => 'no', 'full_width' => 'no' );
$default = clevers_catban_get_html( $term, 10 );
$contained = clevers_catban_get_html( $term, 10, $variant );
expect( true, strpos( $contained, 'clevers-catban--contained' ) !== false, 'Contained markup' );
expect( false, strpos( $contained, 'Old description' ) !== false, 'Hidden description' );
expect( $contained, clevers_catban_get_html( $term, 10, array( 'slug' => 'example', 'show_desc' => 'false', 'full_width' => 'false' ) ), 'Equivalent view' );
expect( 2, $render_count, 'Equivalent views reuse the same render' );

clevers_catban_flush_term_cache( 1 );
expect( $default, clevers_catban_get_html( $term, 10 ), 'Rebuild default view' );
expect( $contained, clevers_catban_get_html( $term, 10, $variant ), 'Rebuild shortcode view' );
expect( 4, $render_count, 'Term flush invalidates both views' );
$term->name = 'New name';
expect( true, strpos( clevers_catban_get_html( $term, 10, $variant ), 'New name' ) !== false, 'Category edit rebuilds shortcode' );
expect( true, strpos( clevers_catban_get_html( $term, 11, $variant ), '/uploads/11.png' ) !== false, 'Attachment reassignment rebuilds shortcode' );

$incoming = array( 'width' => 1600 );
foreach ( $hooks['wp_update_attachment_metadata'] ?? array() as $filter ) {
    expect( $incoming, $filter( $incoming, 99 ), 'Attachment filter preserves metadata' );
}
expect( 0, $term_queries, 'Updating unrelated media does not look up terms' );

$images[11] = $incoming;
expect( true, strpos( clevers_catban_get_html( $term, 11, $variant ), 'width="1600"' ) !== false, 'Responsive metadata changes rebuild the shortcode' );
unset( $images[11] );
expect( '', clevers_catban_get_html( $term, 11, $variant ), 'Removed attachment does not return cached markup' );

clevers_catban_admin_assets( 'term.php' );
expect( array( 'clevers-catban-admin' ), array_keys( $scripts ), 'Term editor only loads picker' );
$scripts = array();
clevers_catban_admin_assets( 'edit-tags.php' );
expect( true, isset( $scripts['clevers-catban-admin-ajax'] ), 'Ordering screen gets the upload compatibility script' );
$scripts = array();
$ordering = false;
clevers_catban_admin_assets( 'edit-tags.php' );
expect( array( 'clevers-catban-admin' ), array_keys( $scripts ), 'List without term ordering only loads picker' );

echo "Cache and admin hook tests passed.\n";
