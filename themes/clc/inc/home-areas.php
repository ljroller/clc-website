<?php
/**
 * Editable home page areas (task 3.8): the welcome texts, an optional notice and the four door texts,
 * set in Appearance > Customize > Home page. Empty fields fall back to the built-in wording.
 *
 * @package CLC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editable home page texts and their defaults.
 *
 * @return array<string,array{label:string,default:string,type:string}>
 */
function clc_home_fields() {
	return array(
		'hero_eyebrow' => array(
			'label'   => __( 'Welcome line', 'clc' ),
			'default' => __( 'Welcome to the Concordia Lutheran Conference', 'clc' ),
			'type'    => 'text',
		),
		'hero_title'   => array(
			'label'   => __( 'Main heading', 'clc' ),
			'default' => __( 'A fellowship of congregations united in the truth of God’s Word', 'clc' ),
			'type'    => 'text',
		),
		'hero_text'    => array(
			'label'   => __( 'Text under the heading', 'clc' ),
			'default' => __( 'Not just “conservative,” not just “confessional,” but orthodox in both doctrine and practice.', 'clc' ),
			'type'    => 'textarea',
		),
		'hero_verse'   => array(
			'label'   => __( 'Bible verse', 'clc' ),
			'default' => __( '“If ye continue in My word, then are ye My disciples indeed.”', 'clc' ),
			'type'    => 'textarea',
		),
		'hero_ref'     => array(
			'label'   => __( 'Verse reference', 'clc' ),
			'default' => __( 'John 8:31', 'clc' ),
			'type'    => 'text',
		),
		'notice'       => array(
			'label'   => __( 'Notice (optional): shown under the welcome, for news such as a convention or a change of service times. Leave empty to hide it.', 'clc' ),
			'default' => '',
			'type'    => 'textarea',
		),
		'door1_text'   => array(
			'label'   => __( 'Daily Devotion: description', 'clc' ),
			'default' => __( 'A short reading from God’s Word for every day of the church year.', 'clc' ),
			'type'    => 'textarea',
		),
		'door2_text'   => array(
			'label'   => __( 'What We Believe: description', 'clc' ),
			'default' => __( 'Our confession of faith, drawn from Holy Scripture and the Lutheran Confessions.', 'clc' ),
			'type'    => 'textarea',
		),
		'door3_text'   => array(
			'label'   => __( 'The Library: description', 'clc' ),
			'default' => __( 'Seventy years of writing for study and teaching.', 'clc' ),
			'type'    => 'textarea',
		),
		'door4_text'   => array(
			'label'   => __( 'Find a Congregation: description', 'clc' ),
			'default' => __( 'Worship with us. Our congregations, pastors and Conference officers.', 'clc' ),
			'type'    => 'textarea',
		),
	);
}

/**
 * A home page text: the saved one, or the default.
 *
 * @param string $key Field key.
 * @return string Plain text (the notice may hold simple links and emphasis).
 */
function clc_home_text( $key ) {
	$fields = clc_home_fields();
	if ( ! isset( $fields[ $key ] ) ) {
		return '';
	}
	$value = trim( (string) get_theme_mod( 'clc_home_' . $key, '' ) );
	return '' === $value ? $fields[ $key ]['default'] : $value;
}

add_action( 'customize_register', 'clc_home_customize' );
/**
 * Customizer section "Home page".
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function clc_home_customize( $wp_customize ) {
	$wp_customize->add_section(
		'clc_home',
		array(
			'title'       => __( 'Home page', 'clc' ),
			'description' => __( 'The texts on the home page. Leave a box empty to use the standard wording.', 'clc' ),
			'priority'    => 30,
		)
	);
	foreach ( clc_home_fields() as $key => $field ) {
		$wp_customize->add_setting(
			'clc_home_' . $key,
			array(
				'default'           => '',
				'capability'        => 'edit_theme_options',
				'sanitize_callback' => 'notice' === $key ? 'clc_home_sanitize_notice' : ( 'textarea' === $field['type'] ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			'clc_home_' . $key,
			array(
				'label'       => $field['label'],
				'section'     => 'clc_home',
				'type'        => $field['type'],
				'input_attrs' => array( 'placeholder' => $field['default'] ),
			)
		);
	}
}

/**
 * Notice: plain text with links, bold and italics only.
 *
 * @param string $value Input.
 * @return string
 */
function clc_home_sanitize_notice( $value ) {
	return wp_kses(
		(string) $value,
		array(
			'a'      => array( 'href' => true ),
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
		)
	);
}
