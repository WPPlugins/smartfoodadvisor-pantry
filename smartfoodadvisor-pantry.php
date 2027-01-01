<?php
/**
 * Plugin Name: SmartFoodAdvisor Pantry
 * Description: Check ingredient quantities and copy what is missing directly on a recipe card. Works with WP Recipe Maker.
 * Version: 1.0.1
 * Requires at least: 6.8
 * Requires PHP: 7.4
 * Requires Plugins: wp-recipe-maker
 * Author: Rosato Solutions GmbH
 * Author URI: https://www.smartfoodadvisor.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: smartfoodadvisor-pantry
 *
 * @package SmartFoodAdvisor_Pantry
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/recipe.php';

/** Register the pantry shortcode. */
function smartfoodadvisor_pantry_init() {
	add_shortcode( 'smartfoodadvisor_pantry', 'smartfoodadvisor_pantry_render' );
}
add_action( 'init', 'smartfoodadvisor_pantry_init' );

/** Register once per page, including pages that insert recipe cards dynamically. */
function smartfoodadvisor_pantry_assets() {
	if ( ! class_exists( 'WPRM_Template_Shortcodes' ) || is_feed() ) {
		return;
	}
	wp_enqueue_style( 'smartfoodadvisor-pantry', plugins_url( 'assets/pantry.css', __FILE__ ), array(), '1.0.1' );
	wp_enqueue_script( 'smartfoodadvisor-pantry', plugins_url( 'assets/pantry.js', __FILE__ ), array(), '1.0.1', true );
}
add_action( 'wp_enqueue_scripts', 'smartfoodadvisor_pantry_assets' );

/**
 * Render one independent check for the recipe currently being rendered by WPRM.
 *
 * @param array|string $attributes Attributes chosen by the recipe template editor.
 * @return string Inert markup until the script has validated the recipe.
 */
function smartfoodadvisor_pantry_render( $attributes = array() ) {
	if ( is_feed() ) {
		return '';
	}
	$recipe = smartfoodadvisor_pantry_recipe();
	if ( ! $recipe ) {
		return '';
	}
	$labels = array(
		'title'    => __( 'Pantry check', 'smartfoodadvisor-pantry' ),
		'portions' => __( 'Original servings', 'smartfoodadvisor-pantry' ),
		'hint'     => __( 'Use the original quantities shown here. Tick what you have in full or enter the amount you have in the listed unit.', 'smartfoodadvisor-pantry' ),
		'have'     => __( 'On hand', 'smartfoodadvisor-pantry' ),
		'enough'   => __( 'Enough', 'smartfoodadvisor-pantry' ),
		'missing'  => __( 'Missing', 'smartfoodadvisor-pantry' ),
		'check'    => __( 'Check amount', 'smartfoodadvisor-pantry' ),
		'invalid'  => __( 'Enter a valid amount, for example 1.5 or 1/2.', 'smartfoodadvisor-pantry' ),
		'list'     => __( 'Still needed or to check', 'smartfoodadvisor-pantry' ),
		'ready'    => __( 'You have everything for this recipe.', 'smartfoodadvisor-pantry' ),
		'copy'     => __( 'Copy list', 'smartfoodadvisor-pantry' ),
		'copied'   => __( 'List copied.', 'smartfoodadvisor-pantry' ),
		'manual'   => __( 'Select and copy the list below.', 'smartfoodadvisor-pantry' ),
		'reset'    => __( 'Reset', 'smartfoodadvisor-pantry' ),
		'close'    => __( 'Close', 'smartfoodadvisor-pantry' ),
	);
	$flags  = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
	$data   = wp_json_encode( $recipe, $flags );
	$text   = wp_json_encode( $labels, $flags );
	if ( ! $data || ! $text ) {
		return '';
	}
	// Opt in per template. Never append a recipe, referrer, campaign or reader ID.
	$info = '';
	if ( is_array( $attributes ) && 'yes' === ( $attributes['show_info_link'] ?? '' ) ) {
		$info = sprintf(
			'<div class="sfa-pantry-info"><a href="https://www.smartfoodadvisor.com/" target="_blank" rel="noopener noreferrer nofollow" referrerpolicy="no-referrer">%1$s <span aria-hidden="true">↗</span><span class="screen-reader-text"> (%2$s)</span></a></div>',
			esc_html__( 'About SmartFoodAdvisor', 'smartfoodadvisor-pantry' ),
			esc_html__( 'Opens in a new tab', 'smartfoodadvisor-pantry' )
		);
	}
	return sprintf(
		'<div class="smartfoodadvisor-pantry" data-recipe="%1$s" data-labels="%2$s"><button type="button" class="sfa-pantry-toggle" aria-expanded="false" hidden>%3$s</button><div class="sfa-pantry-panel" hidden>%4$s</div></div>',
		esc_attr( $data ),
		esc_attr( $text ),
		esc_html__( 'Check my pantry', 'smartfoodadvisor-pantry' ),
		$info
	);
}

/** Provide placement instructions without changing the publisher's templates. */
function smartfoodadvisor_pantry_menu() {
	$title = __( 'SmartFoodAdvisor Pantry', 'smartfoodadvisor-pantry' );
	add_options_page( $title, $title, 'manage_options', 'smartfoodadvisor-pantry', 'smartfoodadvisor_pantry_help' );
}
add_action( 'admin_menu', 'smartfoodadvisor_pantry_menu' );

/**
 * Link to the setup guide on the Plugins page.
 *
 * @param array $links Existing plugin actions.
 * @return array
 */
function smartfoodadvisor_pantry_actions( $links ) {
	if ( current_user_can( 'manage_options' ) ) {
		$links[] = '<a href="' . esc_url( admin_url( 'options-general.php?page=smartfoodadvisor-pantry' ) ) . '">' . esc_html__( 'Settings', 'smartfoodadvisor-pantry' ) . '</a>';
	}
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'smartfoodadvisor_pantry_actions' );

/** Display setup and privacy information for site administrators. */
function smartfoodadvisor_pantry_help() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'SmartFoodAdvisor Pantry', 'smartfoodadvisor-pantry' ); ?></h1>
		<h2><?php esc_html_e( 'Add the pantry check to a recipe card', 'smartfoodadvisor-pantry' ); ?></h2>
		<?php if ( ! class_exists( 'WPRM_Template_Shortcodes' ) ) : ?>
			<p><?php esc_html_e( 'Install and activate WP Recipe Maker to use this shortcode.', 'smartfoodadvisor-pantry' ); ?></p>
		<?php endif; ?>
		<ol>
			<li><?php esc_html_e( 'Open the WP Recipe Maker template editor, duplicate your recipe template and choose Edit HTML.', 'smartfoodadvisor-pantry' ); ?></li>
			<li><?php esc_html_e( 'Paste this shortcode below the ingredients in the copy.', 'smartfoodadvisor-pantry' ); ?> <code>[smartfoodadvisor_pantry]</code></li>
			<li><?php esc_html_e( 'Save, then preview a post using this template. Choose the new template only for recipes where you want the button.', 'smartfoodadvisor-pantry' ); ?></li>
		</ol>
		<details>
			<summary><?php esc_html_e( 'Show an optional link to www.smartfoodadvisor.com below the open check in this template.', 'smartfoodadvisor-pantry' ); ?></summary>
			<p><?php esc_html_e( 'Only use the following shortcode if you want to display the link. It opens the SmartFoodAdvisor website in a new tab without passing the recipe or pantry entries.', 'smartfoodadvisor-pantry' ); ?></p>
			<code>[smartfoodadvisor_pantry show_info_link="yes"]</code>
		</details>
		<p><?php esc_html_e( 'Before deactivation, restore the original template or remove the shortcode.', 'smartfoodadvisor-pantry' ); ?></p>
		<p><?php esc_html_e( 'The check runs in the reader’s browser. Quantities use the original serving count. Closing the page clears the entries.', 'smartfoodadvisor-pantry' ); ?></p>
		<p><a href="https://help.bootstrapped.ventures/wp-recipe-maker/template-editor/features/adding-text-html-or-3rd-party-shortcodes/"><?php esc_html_e( 'How to add a shortcode to a recipe template', 'smartfoodadvisor-pantry' ); ?></a></p>
	</div>
	<?php
}
