<?php
/**
 * Elementor widget: Smarfle reviews (drawn by the same renderer as the block and the shortcode).
 *
 * @package Smarfle_Reviews
 */

defined( 'ABSPATH' ) || exit;

/**
 * The reviews widget.
 */
class Smarfle_Reviews_Elementor_List extends \Elementor\Widget_Base {

	/**
	 * Widget id.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'smarfle-reviews';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Smarfle reviews', 'smarfle-reviews' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-review';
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
		return array( 'reviews', 'google', 'testimonials', 'smarfle' );
	}

	/**
	 * Settings.
	 */
	protected function register_controls() {
		$data     = Smarfle_Reviews_Render::editor_data();
		$services = array( '' => __( 'Match the page by itself', 'smarfle-reviews' ) );
		foreach ( $data['services'] as $s ) {
			$services[ $s['id'] ] = $s['name'];
		}
		$offices = array( '' => __( 'Every location', 'smarfle-reviews' ) );
		foreach ( $data['offices'] as $o ) {
			$offices[ $o['id'] ] = $o['name'];
		}
		$this->start_controls_section( 'smarfle_content', array( 'label' => __( 'Reviews', 'smarfle-reviews' ) ) );
		$this->add_control(
			'heading',
			array(
				'label' => __( 'Heading', 'smarfle-reviews' ),
				'type'  => \Elementor\Controls_Manager::TEXT,
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'smarfle-reviews' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid'     => __( 'Grid', 'smarfle-reviews' ),
					'carousel' => __( 'Carousel', 'smarfle-reviews' ),
					'list'     => __( 'List', 'smarfle-reviews' ),
				),
			)
		);
		$this->add_control(
			'count',
			array(
				'label'   => __( 'How many', 'smarfle-reviews' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 12,
				'default' => 6,
			)
		);
		$this->add_control(
			'service',
			array(
				'label'   => __( 'Service', 'smarfle-reviews' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $services,
				'default' => '',
			)
		);
		if ( count( $data['offices'] ) > 1 ) {
			$this->add_control(
				'office',
				array(
					'label'   => __( 'Location', 'smarfle-reviews' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $offices,
					'default' => '',
				)
			);
		}
		$this->add_control(
			'stars',
			array(
				'label'   => __( 'Stars', 'smarfle-reviews' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '4',
				'options' => array(
					'4' => __( '4 and 5 stars', 'smarfle-reviews' ),
					'5' => __( '5 stars only', 'smarfle-reviews' ),
				),
			)
		);
		$this->add_control(
			'photos',
			array(
				'label'   => __( 'Reviewer photos', 'smarfle-reviews' ),
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'replies',
			array(
				'label'   => __( 'Your replies', 'smarfle-reviews' ),
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => '',
			)
		);
		$this->add_control(
			'write',
			array(
				'label'   => __( '"Write a review" button', 'smarfle-reviews' ),
				'type'    => \Elementor\Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Prints the reviews.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = Smarfle_Reviews_Render::reviews(
			array(
				'heading'     => isset( $s['heading'] ) ? $s['heading'] : '',
				'layout'      => isset( $s['layout'] ) ? $s['layout'] : 'grid',
				'count'       => isset( $s['count'] ) ? $s['count'] : 6,
				'service'     => isset( $s['service'] ) ? $s['service'] : '',
				'office'      => isset( $s['office'] ) ? $s['office'] : '',
				'minStars'    => isset( $s['stars'] ) ? $s['stars'] : 4,
				'showPhotos'  => ! isset( $s['photos'] ) || 'yes' === $s['photos'],
				'showReplies' => isset( $s['replies'] ) && 'yes' === $s['replies'],
				'showWrite'   => ! isset( $s['write'] ) || 'yes' === $s['write'],
			)
		);
		echo wp_kses( $html, Smarfle_Core::allowed_html() );
	}
}
