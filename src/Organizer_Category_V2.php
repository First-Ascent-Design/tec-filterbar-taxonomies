<?php

/**
 * Class TEC_Filterbar_Organizer_Category_V2
 *
 * The Filter Bar v2 (block-based Views) counterpart of TEC_Filterbar_Organizer_Category.
 *
 * The v1 class alone is only ever built by the classic `tribe_events_filters_create_filters`
 * flow. Views v2 builds its filters per-Context through
 * `Tribe\Events\Filterbar\Views\V2\Filters\Factory::build_for_context()`, which requires the
 * filter class to provide `build_for_context()` / `is_available()` — those only exist on
 * classes using the `Context_Filter` trait. Without this class (and its registration in
 * `tribe_events_filter_bar_context_to_filter_map`), the filter silently never gets built on
 * block-based (Views v2) calendars, even though it works fine on the classic Filter Bar.
 */

use Tribe\Events\Filterbar\Views\V2\Filters\Context_Filter;
use Tribe__Context as Context;
use Tribe__Utils__Array as Arr;

require_once __DIR__ . '/Organizer_Category.php';

class TEC_Filterbar_Organizer_Category_V2 extends TEC_Filterbar_Organizer_Category {
	use Context_Filter;

	/**
	 * Parses the raw value read from the Context into an array of organizer category term IDs.
	 *
	 * @param array|string $raw_value Either an array of term IDs, or a comma-separated list of term IDs.
	 *
	 * @return array An array of organizer category term IDs.
	 */
	protected function parse_value( $raw_value ) {
		if ( empty( $raw_value ) ) {
			return [];
		}

		$values = is_array( $raw_value ) ? $raw_value : explode( ',', $raw_value );
		$values = array_map( 'absint', $values );

		return array_filter( $values );
	}

	/**
	 * Builds the value that should be set in the query argument for this filter, e.g. when
	 * building canonical/pagination URLs.
	 *
	 * @param string|array $value       The value, as received from the context.
	 * @param string       $context_key The key used to fetch the `$value` from the Context.
	 * @param Context      $context     The context instance.
	 *
	 * @return array<string> An array of organizer category term IDs.
	 */
	public static function build_query_arg_value( $value, $context_key, Context $context ) {
		return Arr::list_to_array( $value, ',' );
	}
}
