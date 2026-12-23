<?php
/**
 * WPMind contextual regional vocabulary proofreading bridge (WP 6.x + WP 7.0+ AI Client).
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPCC_WPMind {

	/**
	 * Whether WPMind contextual proofreading is enabled and runtime-ready.
	 *
	 * @param array<string, mixed>|null $options Optional wpcc_options override.
	 * @return bool
	 */
	public static function is_ready( ?array $options = null ): bool {
		if ( null === $options ) {
			$stored  = function_exists( 'get_option' ) ? get_option( 'wpcc_options', array() ) : array();
			$options = is_array( $stored ) ? $stored : array();
		}
		if ( empty( $options['wpcc_wpmind_context_proofread'] ) ) {
			return false;
		}
		if ( ! WPCC_Settings_IO::is_required_plugin_active( 'wpmind' ) ) {
			return false;
		}
		if ( function_exists( 'wpmind_is_available' ) ) {
			return (bool) wpmind_is_available();
		}
		return function_exists( 'wpmind_chat' ) || function_exists( 'wp_ai_client_prompt' );
	}

	/**
	 * Request contextual regional term proofreading and disambiguation suggestions via WPMind.
	 *
	 * @param string                    $text           Source text to proofread.
	 * @param string                    $target_variant Target Chinese variant code (e.g. zh-tw, zh-hk).
	 * @param array<string, mixed>|null $options        Optional wpcc_options override.
	 * @return mixed Suggestion payload or null when disabled/unavailable.
	 */
	public static function proofread_context( string $text, string $target_variant = 'zh-tw', ?array $options = null ) {
		if ( ! self::is_ready( $options ) || '' === trim( $text ) ) {
			return null;
		}
		$variant = sanitize_key( $target_variant );
		if ( '' === $variant ) {
			$variant = 'zh-tw';
		}
		$prompt = sprintf(
			'请针对目标中文变体（%s）校对以下文本中的地区习惯词与歧义词，列出建议替换项及简短理由：%s',
			$variant,
			$text
		);
		if ( function_exists( 'wpmind_chat' ) ) {
			return wpmind_chat(
				array(
					array( 'role' => 'user', 'content' => $prompt ),
				),
				array( 'context' => 'wpcc_context_proofread' )
			);
		}
		if ( function_exists( 'wp_ai_client_prompt' ) ) {
			return wp_ai_client_prompt( $prompt );
		}
		return null;
	}
}
