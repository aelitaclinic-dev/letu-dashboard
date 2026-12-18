<?php
/**
 * Plugin Name: SINKO Google Site Verification
 * Description: Adds Google Search Console verification meta tag in wp_head. Must-use so it survives theme updates.
 * Version: 1.0.0
 * Author: SINKO STYLING
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print Google Search Console ownership meta tag.
 */
function sinko_google_site_verification_meta() {
	echo '<meta name="google-site-verification" content="gP5txqbUlBlGF9avpowVXIvTCmUdbFEA69rTrnyUCao" />' . "\n";
}

add_action( 'wp_head', 'sinko_google_site_verification_meta', 1 );
