<?php

/**
 * Class TEC_Filterbar_Organizer_Category
 *
 * A Filter Bar filter that lets visitors filter events by the category
 * assigned to the event's Organizer (taxonomy: tec_organizer_category), as
 * opposed to the event's own Category or a specific Organizer.
 */

use Tribe__Cache_Listener as Cache_Listener;

class TEC_Filterbar_Organizer_Category extends Tribe__Events__Filterbar__Filter {

	/**
	 * Slug of the taxonomy that holds organizer categories.
	 * Change this if your taxonomy is registered under a different slug.
	 */
	public static $taxonomy = 'tec_organizer_category';

	public static $cache_key_terms = 'tribe_filterbar_organizer_category_terms';

	public $type = 'select';

	public function get_admin_form() {
		$title = $this->get_title_field();
		$type  = $this->get_multichoice_type_field();
		return $title . $type;
	}

	/**
	 * Returns the list of options shown in the filter (organizer category terms).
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
	 * Joins events -> organizer (via _EventOrganizerID postmeta) -> the organizer's
	 * terms in the organizer category taxonomy.
	 */
	protected function setup_join_clause() {
		global $wpdb;

		$taxonomy = esc_sql( self::$taxonomy );

		$this->joinClause =
			"INNER JOIN {$wpdb->postmeta}
				AS organizer_cat_filter_meta
				ON ( {$wpdb->posts}.ID = organizer_cat_filter_meta.post_id
				AND organizer_cat_filter_meta.meta_key = '_EventOrganizerID' )
			INNER JOIN {$wpdb->term_relationships}
				AS organizer_cat_filter_tr
				ON ( organizer_cat_filter_meta.meta_value = organizer_cat_filter_tr.object_id )
			INNER JOIN {$wpdb->term_taxonomy}
				AS organizer_cat_filter_tt
				ON ( organizer_cat_filter_tr.term_taxonomy_id = organizer_cat_filter_tt.term_taxonomy_id
				AND organizer_cat_filter_tt.taxonomy = '{$taxonomy}' )
			";
	}

	/**
	 * Restricts results to events whose organizer belongs to one of the
	 * selected organizer category terms.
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
		 * Filter the organizer category term IDs used by this Filter Bar filter,
		 * e.g. to translate IDs if WPML/Polylang is active.
		 *
		 * @param array $term_ids Array of organizer category term IDs.
		 */
		$term_ids = (array) apply_filters( 'tribe_filterbar_organizer_category_term_ids', $term_ids );

		$term_ids = implode( ',', array_map( 'intval', $term_ids ) );

		$this->whereClause = " AND organizer_cat_filter_tt.term_id IN ({$term_ids}) ";
	}
}
