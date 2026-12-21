<?php
/**
 * Backward-compatible settings page shim.
 *
 * Delegates rendering to the modular wenpai-admin-ui v0.15.0 views under
 * `includes/admin/views/`.
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/admin/views/class-wpcc-admin-renderer.php';

WPCC_Admin_Renderer::render(
	array(
		'admin'      => isset( $this ) && $this instanceof wpcc_Admin ? $this : null,
		'options'    => isset( $this->options ) && is_array( $this->options ) ? $this->options : ( is_array( $GLOBALS['wpcc_options'] ?? null ) ? $GLOBALS['wpcc_options'] : array() ),
		'is_success' => isset( $this->is_success ) ? (bool) $this->is_success : false,
		'is_error'   => isset( $this->is_error ) ? (bool) $this->is_error : false,
		'message'    => isset( $this->message ) ? (string) $this->message : '',
	)
);
