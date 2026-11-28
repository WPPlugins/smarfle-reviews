<?php
/**
 * Elementor widget: Smarfle review badge (drawn by the same renderer as the block and the shortcode).
 *
 * @package Smarfle_Reviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * The badge widget.
 */
class Smarfle_Reviews_Elementor_Badge extends \Elementor\Widget_Base {

	/**
	 * Widget id.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'smarfle-review-badge';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Smarfle review badge', 'smarfle-reviews' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-rating';
	}

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'rating', 'reviews', 'google', 'badge', 'smarfle' );
	}

	/**
	 * Settings: office.
	 */
	protected function register_controls() {
		$data    = Smarfle_Reviews_Render::editor_data();
		$offices = array( '' => __( 'Every location', 'smarfle-reviews' ) );
		foreach ( $data['offices'] as $o ) {
			$offices[ $o['id'] ] = $o['name'];
		}
		$this->start_controls_section( 'smarfle_content', array( 'label' => __( 'Review badge', 'smarfle-reviews' ) ) );
		$this->add_control(
			'office',
			array(
				'label'   => __( 'Location', 'smarfle-reviews' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $offices,
				'default' => '',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Prints the badge.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = Smarfle_Reviews_Render::badge( array( 'office' => isset( $s['office'] ) ? $s['office'] : '' ) );
		echo wp_kses( $html, Smarfle_Core::allowed_html() );
	}
}
