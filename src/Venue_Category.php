<?php

/**
 * Class TEC_Filterbar_Venue_Category
 *
 * A Filter Bar filter that lets visitors filter events by the category
 * assigned to the event's Venue (taxonomy: tec_venue_category), as opposed
 * to the event's own Category or a specific Venue.
 */

use Tribe__Cache_Listener as Cache_Listener;

class TEC_Filterbar_Venue_Category extends Tribe__Events__Filterbar__Filter {

	/**
	 * Slug of the taxonomy that holds venue categories.
	 * Change this if your taxonomy is registered under a different slug.
	 */
	public static $taxonomy = 'tec_venue_category';

	public static $cache_key_terms = 'tribe_filterbar_venue_category_terms';

	public $type = 'select';

	public function get_admin_form() {
		$title = $this->get_title_field();
		$type  = $this->get_multichoice_type_field();
		return $title . $type;
	}

	/**
	 * Returns the list of options shown in the filter (venue category terms).
	 */
	protected function get_values() {
		$terms = tribe( 'cache' )->get_transient( self::$cache_key_terms, Cache_Listener::TRIGGER_SAVE_POST );

		if ( empty( $terms ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => self::$taxonomy,
					'hide_empty' => false,
					'orderby'    => 'name',
					'order'      => 'ASC',
				)
			);

			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				return array();
			}

			tribe( 'cache' )->set_transient( self::$cache_key_terms, $terms, DAY_IN_SECONDS, Cache_Listener::TRIGGER_SAVE_POST );
		}

		$values = array();
		foreach ( $terms as $term ) {
			$values[] = array(
				'name'  => $term->name,
				'value' => $term->term_id,
			);
		}

		return $values;
	}

	/**
	 * Joins events -> venue (via _EventVenueID postmeta) -> the venue's
	 * terms in the venue category taxonomy.
	 */
	protected function setup_join_clause() {
		global $wpdb;

		$taxonomy = esc_sql( self::$taxonomy );

		$this->joinClause =
			"INNER JOIN {$wpdb->postmeta}
				AS venue_cat_filter_meta
				ON ( {$wpdb->posts}.ID = venue_cat_filter_meta.post_id
				AND venue_cat_filter_meta.meta_key = '_EventVenueID' )
			INNER JOIN {$wpdb->term_relationships}
				AS venue_cat_filter_tr
				ON ( venue_cat_filter_meta.meta_value = venue_cat_filter_tr.object_id )
			INNER JOIN {$wpdb->term_taxonomy}
				AS venue_cat_filter_tt
				ON ( venue_cat_filter_tr.term_taxonomy_id = venue_cat_filter_tt.term_taxonomy_id
				AND venue_cat_filter_tt.taxonomy = '{$taxonomy}' )
			";
	}

	/**
	 * Restricts results to events whose venue belongs to one of the
	 * selected venue category terms.
	 */
	protected function setup_where_clause() {
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$current_value = (array) $this->currentValue;

		// Convert term IDs to integers.
		$term_ids = array_map( 'intval', $current_value );
		$term_ids = array_filter( $term_ids );

		if ( empty( $term_ids ) ) {
			$this->whereClause = '';
			return;
		}

		/**
		 * Filter the venue category term IDs used by this Filter Bar filter,
		 * e.g. to translate IDs if WPML/Polylang is active.
		 *
		 * @param array $term_ids Array of venue category term IDs.
		 */
		$term_ids = (array) apply_filters( 'tribe_filterbar_venue_category_term_ids', $term_ids );

		$term_ids = implode( ',', array_map( 'intval', $term_ids ) );

		$this->whereClause = " AND venue_cat_filter_tt.term_id IN ({$term_ids}) ";
	}
}
