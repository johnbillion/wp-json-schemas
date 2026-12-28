<?php

namespace WPJsonSchemas;

register_sidebar( [
	'id'   => 'test-widgets-sidebar',
	'name' => 'Test Widgets Sidebar',
] );

// A widget that supports instances but doesn't expose its raw instance in the REST API.
$no_raw_widget = new class extends \WP_Widget {
	public function __construct() {
		parent::__construct( 'test-no-raw', 'Test No Raw Instance' );
	}

	public function widget( $args, $instance ) {
		echo '<p>Hello</p>';
	}
};

register_widget( $no_raw_widget );

// The widgets_init action has already fired, so the widget needs to be registered manually.
$no_raw_widget->_register();

// A widget that doesn't extend WP_Widget, so it has no instance and no form.
wp_register_sidebar_widget( 'test-function-widget', 'Test Function Widget', function() : void {
	echo '<p>Hello</p>';
} );

$text_instance = [
	'title' => 'I am a text widget',
	'text'  => 'Hello, World!',
];

$created_text = get_rest_response( 'POST', '/wp/v2/widgets', [
	'id_base'  => 'text',
	'sidebar'  => 'test-widgets-sidebar',
	'instance' => [
		'raw' => $text_instance,
	],
] );

$created_no_raw = get_rest_response( 'POST', '/wp/v2/widgets', [
	'id_base'   => 'test-no-raw',
	'sidebar'   => 'test-widgets-sidebar',
	'form_data' => 'widget-test-no-raw[2][title]=Hello',
] );

wp_assign_widget_to_sidebar( 'test-function-widget', 'test-widgets-sidebar' );

$text_id = $created_text->get_data()['id'];

$view_data = get_rest_response( 'GET', '/wp/v2/widgets', [
	'context' => 'view',
] );
$edit_data = get_rest_response( 'GET', '/wp/v2/widgets', [
	'context' => 'edit',
] );
$embed_data = get_rest_response( 'GET', '/wp/v2/widgets', [
	'context' => 'embed',
] );
$empty_data = get_rest_response( 'GET', '/wp/v2/widgets', [
	'sidebar' => 'does-not-exist',
] );

save_rest_array( [
	$view_data,
	$edit_data,
	$embed_data,
	$empty_data,
], 'widgets' );

$single_data = [
	$created_text,
	$created_no_raw,
	get_rest_response( 'GET', "/wp/v2/widgets/{$text_id}", [
		'context' => 'view',
	] ),
	get_rest_response( 'GET', '/wp/v2/widgets/test-function-widget', [
		'context' => 'edit',
	] ),
	get_rest_response( 'PUT', "/wp/v2/widgets/{$text_id}", [
		'instance' => [
			'raw' => [
				'title' => 'I am an updated text widget',
			] + $text_instance,
		],
	] ),
	// Without the `force` parameter this moves the widget to the inactive widgets sidebar.
	get_rest_response( 'DELETE', "/wp/v2/widgets/{$text_id}" ),
];

save_rest_array( $single_data, 'widget', true );

$types_view_data = get_rest_response( 'GET', '/wp/v2/widget-types', [
	'context' => 'view',
] );
$types_edit_data = get_rest_response( 'GET', '/wp/v2/widget-types', [
	'context' => 'edit',
] );
$types_embed_data = get_rest_response( 'GET', '/wp/v2/widget-types', [
	'context' => 'embed',
] );

save_rest_array( [
	$types_view_data,
	$types_edit_data,
	$types_embed_data,
], 'widget-types' );

save_rest_array( [
	get_rest_response( 'GET', '/wp/v2/widget-types/text' ),
	get_rest_response( 'GET', '/wp/v2/widget-types/test-function-widget' ),
], 'widget-type', true );

save_rest_array( [
	get_rest_response( 'POST', '/wp/v2/widget-types/text/encode', [
		'form_data' => 'widget-text[1][title]=Hello&widget-text[1][text]=World',
	] ),
	// No instance settings, so `raw` is an empty object.
	get_rest_response( 'POST', '/wp/v2/widget-types/search/encode' ),
	get_rest_response( 'POST', '/wp/v2/widget-types/test-no-raw/encode' ),
], 'encoded-widget', true );

save_rest_array( [
	get_rest_response( 'POST', '/wp/v2/widget-types/text/render', [
		'instance' => $created_text->get_data()['instance'],
	] ),
	get_rest_response( 'POST', '/wp/v2/widget-types/search/render' ),
], 'rendered-widget', true );
