<?php
/**
 * Read the active WP Recipe Maker recipe without modifying the post.
 *
 * @package SmartFoodAdvisor_Pantry
 */

defined( 'ABSPATH' ) || exit;

/**
 * Preserve ranges and fractions exactly. Never truncate a name, quantity or unit.
 *
 * @param mixed $value Raw recipe field.
 * @param int   $limit Maximum byte length.
 * @return string|null
 */
function smartfoodadvisor_pantry_plain( $value, $limit = 500 ) {
	if ( ! is_scalar( $value ) || is_bool( $value ) ) {
		return null;
	}
	$text = wp_check_invalid_utf8( (string) $value );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = wp_strip_all_tags( $text, true );
	$text = preg_replace( '/[\x00-\x1f\x7f\x{00a0}]/u', ' ', $text );
	if ( ! is_string( $text ) || strlen( $text ) > $limit ) {
		return null;
	}
	return trim( $text );
}

/**
 * Use the canonical recipe page without visitor parameters or tracking tags.
 *
 * @param mixed $url Recipe permalink.
 * @param int   $id  Recipe ID.
 * @return string
 */
function smartfoodadvisor_pantry_permalink( $url, $id ) {
	if ( ! is_string( $url ) || strlen( $url ) > 2048 || preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	if ( empty( $parts['host'] ) || ! in_array( $parts['scheme'] ?? '', array( 'https', 'http' ), true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return '';
	}
	$base = $parts['scheme'] . '://' . $parts['host'];
	if ( isset( $parts['port'] ) ) {
		$base .= ':' . (int) $parts['port'];
	}
	$base .= $parts['path'] ?? '/';
	if ( isset( $parts['query'] ) && preg_match( '/(?:^|&)(p|page_id)=([1-9][0-9]{0,17})(?:&|$)/', $parts['query'], $match ) ) {
		$base .= '?' . $match[1] . '=' . $match[2];
	}
	return esc_url_raw( $base . '#wprm-recipe-container-' . $id, array( 'http', 'https' ) );
}

/**
 * Reject an incomplete list rather than presenting a partial shopping result.
 *
 * @param mixed $raw Ingredient groups from the current card.
 * @return array|null
 */
function smartfoodadvisor_pantry_groups( $raw ) {
	if ( ! is_array( $raw ) || count( $raw ) > 50 ) {
		return null;
	}
	$groups = array();
	$total  = 0;
	foreach ( $raw as $group ) {
		if ( ! is_array( $group ) || ! isset( $group['ingredients'] ) || ! is_array( $group['ingredients'] ) ) {
			return null;
		}
		$label = smartfoodadvisor_pantry_plain( $group['name'] ?? '', 240 );
		$items = array();
		foreach ( $group['ingredients'] as $entry ) {
			if ( ! is_array( $entry ) ) {
				return null;
			}
			$name   = smartfoodadvisor_pantry_plain( $entry['name'] ?? '' );
			$amount = smartfoodadvisor_pantry_plain( $entry['amount'] ?? '', 100 );
			$unit   = smartfoodadvisor_pantry_plain( $entry['unit'] ?? '', 100 );
			if ( null === $name || null === $amount || null === $unit || null === $label ) {
				return null;
			}
			if ( '' === $name && '' === $amount && '' === $unit ) {
				continue;
			}
			++$total;
			if ( '' === $name || $total > 200 ) {
				return null;
			}
			$items[] = array(
				'name'   => $name,
				'amount' => $amount,
				'unit'   => $unit,
			);
		}
		if ( $items ) {
			$groups[] = array(
				'name'        => $label,
				'ingredients' => $items,
			);
		}
	}
	return $groups ? $groups : null;
}

/**
 * Resolve the recipe through WPRM's template context only.
 *
 * @return array|null
 */
function smartfoodadvisor_pantry_recipe() {
	if ( ! is_callable( array( 'WPRM_Template_Shortcodes', 'get_current_recipe_id' ) ) ||
		! is_callable( array( 'WPRM_Recipe_Manager', 'get_recipe' ) ) ) {
		return null;
	}
	try {
		$raw_id = WPRM_Template_Shortcodes::get_current_recipe_id();
		if ( ! ( is_int( $raw_id ) || is_string( $raw_id ) ) || ! preg_match( '/^[1-9][0-9]{0,17}$/D', (string) $raw_id ) || (string) (int) $raw_id !== (string) $raw_id ) {
			return null;
		}
		$id     = (int) $raw_id;
		$recipe = WPRM_Recipe_Manager::get_recipe( $id );
		if ( ! is_object( $recipe ) || ! is_callable( array( $recipe, 'ingredients' ) ) ) {
			return null;
		}
		$groups = smartfoodadvisor_pantry_groups( $recipe->ingredients() );
		if ( ! $groups ) {
			return null;
		}
		$title    = is_callable( array( $recipe, 'name' ) ) ? smartfoodadvisor_pantry_plain( $recipe->name(), 400 ) : '';
		$servings = is_callable( array( $recipe, 'servings' ) ) ? smartfoodadvisor_pantry_plain( $recipe->servings(), 100 ) : '';
		$source   = is_callable( array( $recipe, 'permalink' ) ) ? smartfoodadvisor_pantry_permalink( $recipe->permalink(), $id ) : '';
		$language = strtolower( substr( determine_locale(), 0, 2 ) );
		return array(
			'schema_version' => 1,
			'language'       => in_array( $language, array( 'en', 'de', 'fr', 'it', 'es' ), true ) ? $language : 'en',
			'recipe_id'      => (string) $id,
			'title'          => $title ?? '',
			'source_url'     => $source,
			'servings'       => $servings ?? '',
			'ingredients'    => $groups,
		);
	} catch ( Throwable $error ) {
		// An incompatible card must never prevent the rest of the recipe from rendering.
		return null;
	}
}
