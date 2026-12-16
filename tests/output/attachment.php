<?php

namespace WPJsonSchemas;

$parent = wp_insert_post(
	[
		'post_title' => 'I am a parent',
		'post_type'  => 'post',
	],
	true
);

if ( is_wp_error( $parent ) ) {
	throw new \Exception( 'Failed to create parent post: ' . $parent->get_error_message() );
}

$attachment_with_parent = wp_insert_attachment(
	[
		'post_title' => 'I am an attachment with a parent',
	],
	false,
	$parent,
	true
);

if ( is_wp_error( $attachment_with_parent ) ) {
	throw new \Exception( 'Failed to create attachment with parent: ' . $attachment_with_parent->get_error_message() );
}

$attachment_without_parent = wp_insert_attachment(
	[
		'post_title' => 'I am an attachment without a parent',
	],
	false,
	0,
	true
);

if ( is_wp_error( $attachment_without_parent ) ) {
	throw new \Exception( 'Failed to create attachment without parent: ' . $attachment_without_parent->get_error_message() );
}

require_once ABSPATH . 'wp-admin/includes/image.php';

$image_source = get_theme_root() . '/twentytwentyone/assets/images/in-the-bois-de-boulogne.jpg';
$image_upload = wp_upload_bits( 'in-the-bois-de-boulogne.jpg', null, file_get_contents( $image_source ) );

if ( ! empty( $image_upload['error'] ) ) {
	throw new \Exception( 'Failed to upload image: ' . $image_upload['error'] );
}

$image_attachment = wp_insert_attachment(
	[
		'post_title'     => 'I am an image attachment',
		'post_mime_type' => 'image/jpeg',
		'guid'           => $image_upload['url'],
	],
	$image_upload['file'],
	0,
	true
);

if ( is_wp_error( $image_attachment ) ) {
	throw new \Exception( 'Failed to create image attachment: ' . $image_attachment->get_error_message() );
}

wp_update_attachment_metadata( $image_attachment, wp_generate_attachment_metadata( $image_attachment, $image_upload['file'] ) );

$post_process_data = get_rest_response( 'POST', "/wp/v2/media/{$image_attachment}/post-process", [
	'action' => 'create-image-subsizes',
] );

$edited_image_data = get_rest_response( 'POST', "/wp/v2/media/{$image_attachment}/edit", [
	'src'      => wp_get_attachment_url( $image_attachment ),
	'rotation' => 90,
] );

save_rest_array( [
	$post_process_data,
	$edited_image_data,
], 'attachment', true );

$attachments = get_posts( [
	'post_type'      => 'attachment',
	'posts_per_page' => -1,
	'post_status'    => 'any',
	'orderby'        => 'ID',
	'order'          => 'ASC',
] );

save_object_array( $attachments, 'attachment' );

$view_data = get_rest_response( 'GET', '/wp/v2/media', [
	'context' => 'view',
	'per_page' => 100,
] );
$edit_data = get_rest_response( 'GET', '/wp/v2/media', [
	'context' => 'edit',
	'per_page' => 100,
] );

$empty_response = get_rest_response( 'GET', '/wp/v2/media', [
	'search' => '1234567890',
] );

save_rest_array( [
	$view_data,
	$edit_data,
	$empty_response,
], 'media' );

// The database is recreated on each run but the uploads directory isn't.
wp_delete_attachment( $image_attachment, true );
wp_delete_attachment( $edited_image_data->get_data()['id'], true );
