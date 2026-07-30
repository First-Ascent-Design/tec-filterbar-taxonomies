<?php
/**
 * Plugin Name:       The Events Calendar: Filter Bar Taxonomies
 * Description:       Filters for the Events Calendar Filter Bar that allow filtering by venue category and organizer category.
 * Version:           1.2.0
 * Author:            First Ascent Design
 * Author URI:        https://firstascentdesign.com/
 * License:           GPL version 3 or any later version
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       tec-filterbar-taxonomies
 *
 *     This plugin is free software: you can redistribute it and/or modify
 *     it under the terms of the GNU General Public License as published by
 *     the Free Software Foundation, either version 3 of the License, or
 *     any later version.
 *
 *     This plugin is distributed in the hope that it will be useful,
 *     but WITHOUT ANY WARRANTY; without even the implied warranty of
 *     MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 *     GNU General Public License for more details.
 *
 * NOTE: This plugin intentionally does NOT use Tribe's `Tribe__Extension` /
 * `Tribe__Extension_Loader` scaffolding. That mechanism only auto-discovers and
 * instantiates extensions living in plugin folders whose name starts with
 * `tribe-ext-` (see Tribe__Extension_Loader::get_extension_file_prefixes()).
 * Since this plugin's folder is `tec-filterbar-taxonomies`, that loader
 * would never find it, and the extension class would simply never run. Instead
 * we register directly with plain WordPress hooks below, which works
 * regardless of the plugin's folder name.
 */

namespace TEC_Filterbar_Venue_Categories;

if ( ! defined( 'ABSPATH' ) ) {
	die( '-1' );
}

// Venue Category filter.
if ( ! defined( __NAMESPACE__ . '\VENUE_CAT_FILTER_SLUG' ) ) {
	define( __NAMESPACE__ . '\VENUE_CAT_FILTER_SLUG', 'filterbar_venue_categories' );
}

if ( ! defined( __NAMESPACE__ . '\VENUE_CAT_FILTER_QUERY_VAR' ) ) {
	define( __NAMESPACE__ . '\VENUE_CAT_FILTER_QUERY_VAR', 'tribe_filterbar_venue_categories' );
}

// Organizer Category filter.
if ( ! defined( __NAMESPACE__ . '\ORGANIZER_CAT_FILTER_SLUG' ) ) {
	define( __NAMESPACE__ . '\ORGANIZER_CAT_FILTER_SLUG', 'filterbar_organizer_categories' );
}

if ( ! defined( __NAMESPACE__ . '\ORGANIZER_CAT_FILTER_QUERY_VAR' ) ) {
	define( __NAMESPACE__ . '\ORGANIZER_CAT_FILTER_QUERY_VAR', 'tribe_filterbar_organizer_categories' );
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\bootstrap' );

/**
 * Registers all the hooks needed to make both filters available, both on the
 * classic Filter Bar (v1) and on block-based Views (v2).
 */
function bootstrap() {
	// Make it work in Filter Bar v1 (classic Filter Bar).
	add_action( 'tribe_events_filters_create_filters', __NAMESPACE__ . '\create_filters' );

	// Make it work in Filter Bar v2 (block-based Views).
	add_filter( 'tribe_context_locations', __NAMESPACE__ . '\filter_context_locations' );
	add_filter( 'tribe_events_filter_bar_context_to_filter_map', __NAMESPACE__ . '\filter_map' );
	add_filter( 'tribe_events_filter_bar_default_filter_names_map', __NAMESPACE__ . '\filter_default_name_map' );
}

/**
 * Includes the custom filter classes and creates an instance of each (Filter Bar v1).
 *
 * This is also what makes the filters show up in Events > Settings > Filters >
 * Available Filters, since the base `Tribe__Events__Filterbar__Filter` constructor
 * hooks `tribe_events_all_filters_array` for every instantiated filter, and that
 * settings screen triggers `tribe_events_filters_create_filters` itself when loaded.
 */
function create_filters() {
	if ( ! class_exists( 'Tribe__Events__Filterbar__Filter' ) ) {
		return;
	}

	require_once __DIR__ . '/src/Venue_Category.php';
	new \TEC_Filterbar_Venue_Category( __( 'Venue Categories', 'tribe-events-filter-view' ), VENUE_CAT_FILTER_SLUG );

	require_once __DIR__ . '/src/Organizer_Category.php';
	new \TEC_Filterbar_Organizer_Category( __( 'Organizer Categories', 'tribe-events-filter-view' ), ORGANIZER_CAT_FILTER_SLUG );
}

/**
 * Filters the map of filters available on the front-end to include the custom ones (Filter Bar v2).
 *
 * Views v2 (block-based views) builds its filters per-Context via
 * `Tribe\Events\Filterbar\Views\V2\Filters\Factory`, which requires the mapped class to
 * provide `build_for_context()` / `is_available()`. Those only exist on classes using the
 * `Context_Filter` trait, so we register the V2-specific subclasses here rather than the
 * plain v1 filter classes used by `create_filters()` above.
 *
 * @param array<string,string> $map A map relating the filter slugs to their respective classes.
 *
 * @return array<string,string> The filtered slug to filter class map.
 */
function filter_map( array $map ) {
	if (
		! class_exists( 'Tribe__Events__Filterbar__Filter' )
		|| ! trait_exists( 'Tribe\Events\Filterbar\Views\V2\Filters\Context_Filter' )
	) {
		// Either Filter Bar isn't active, or this site's Filter Bar version doesn't ship
		// the v2 Context_Filter trait. Leave the map untouched; v1 filtering still works.
		return $map;
	}

	require_once __DIR__ . '/src/Venue_Category_V2.php';
	$map[ VENUE_CAT_FILTER_SLUG ] = 'TEC_Filterbar_Venue_Category_V2';

	require_once __DIR__ . '/src/Organizer_Category_V2.php';
	$map[ ORGANIZER_CAT_FILTER_SLUG ] = 'TEC_Filterbar_Organizer_Category_V2';

	return $map;
}

/**
 * Filters the Context locations to let the Context know how to fetch the value of each
 * filter from a request.
 *
 * @param array<string,array> $locations A map of the locations the Context supports and is able to read from and
 *                                       write to.
 *
 * @return array<string,array> The filtered map of Context locations, with the ones required by these filters added
 *                              to it.
 */
function filter_context_locations( array $locations ) {
	$locations[ VENUE_CAT_FILTER_SLUG ] = [
		'read' => [
			\Tribe__Context::QUERY_VAR   => [ VENUE_CAT_FILTER_QUERY_VAR ],
			\Tribe__Context::REQUEST_VAR => [ VENUE_CAT_FILTER_QUERY_VAR ],
		],
	];

	$locations[ ORGANIZER_CAT_FILTER_SLUG ] = [
		'read' => [
			\Tribe__Context::QUERY_VAR   => [ ORGANIZER_CAT_FILTER_QUERY_VAR ],
			\Tribe__Context::REQUEST_VAR => [ ORGANIZER_CAT_FILTER_QUERY_VAR ],
		],
	];

	return $locations;
}

/**
 * Gives each v2 filter a friendly default label instead of falling back to its raw
 * context key.
 *
 * @param array<string,string> $map The map of classes to filter names.
 *
 * @return array<string,string> The filtered map of classes to filter names.
 */
function filter_default_name_map( array $map ) {
	$map['TEC_Filterbar_Venue_Category_V2']     = __( 'Venue Categories', 'tribe-events-filter-view' );
	$map['TEC_Filterbar_Organizer_Category_V2'] = __( 'Organizer Categories', 'tribe-events-filter-view' );

	return $map;
}

/*
 * Note: we deliberately do NOT hook `tribe_events_filter_bar_option_key_map` to give these
 * filters their own settings keys. Context_Filter::get_filter_option_key() falls back to the
 * raw context key (e.g. `filterbar_venue_categories`) when a class isn't in that map — and
 * that's exactly the key the admin "Available Filters" screen already saves under (it stores
 * `$_POST['tribe_active_filters']` values, which come from each v1 filter's `$slug`, i.e.
 * VENUE_CAT_FILTER_SLUG / ORGANIZER_CAT_FILTER_SLUG). Introducing a different option key here
 * would make `Context_Filter::is_available()` look up a key that was never saved, so the v2
 * filter would report itself as unavailable and Views v2 would silently skip building it.
 */
