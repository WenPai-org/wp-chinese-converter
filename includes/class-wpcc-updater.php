<?php
/**
 * 译词（WP Chinese Converter）云桥插件更新器。
 *
 * 通过文派云桥（https://updates.wenpai.net/api/v1）检查插件更新并响应 WordPress
 * 的 Update URI 机制（update_plugins_updates.wenpai.net）与插件详情弹窗（plugins_api）。
 *
 * 当 wp-china-yes 激活集中更新时，可通过 wpcc_updater_override / wenpai_updater_override
 * filter 自动让位。
 *
 * @package WPChineseConverter
 * @requires WordPress 6.3+
 * @requires PHP 8.1+
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'WPCC_Updater' ) ) {
	return;
}

final class WPCC_Updater {
	public const VERSION         = '1.2.0';
	public const API_URL         = 'https://updates.wenpai.net/api/v1';
	public const PLUGIN_HOME_URL = 'https://wpcy.com/wp-chinese-converter';

	/** @var string */
	private $plugin_file;

	/** @var string */
	private $slug;

	/** @var string */
	private $version;

	/** @var callable|null */
	private $http_transport;

	/**
	 * @param string        $plugin_file    插件主文件 basename（如 wp-chinese-converter/wp-chinese-converter.php）。
	 * @param string        $version        当前插件版本号。
	 * @param callable|null $http_transport 可选离线测试 HTTP 传输桩：fn(string $url, array $args, bool $is_post) => array|WP_Error。
	 */
	public function __construct( string $plugin_file, string $version, ?callable $http_transport = null ) {
		$this->plugin_file    = $plugin_file;
		$dir                  = dirname( $plugin_file );
		$this->slug           = ( $dir !== '' && $dir !== '.' ) ? $dir : 'wp-chinese-converter';
		$this->version        = $version;
		$this->http_transport = $http_transport;

		$is_overridden = false;
		if ( function_exists( 'apply_filters' ) ) {
			$is_overridden = (bool) apply_filters( 'wpcc_updater_override', false, $this->slug );
			if ( ! $is_overridden ) {
				$is_overridden = (bool) apply_filters( 'wenpai_updater_override', false, $this->slug );
			}
		}

		if ( ! $is_overridden ) {
			$this->register_hooks();
		}
	}

	private function register_hooks(): void {
		if ( ! function_exists( 'add_filter' ) ) {
			return;
		}
		add_filter( 'update_plugins_updates.wenpai.net', array( $this, 'check_update' ), 10, 4 );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
	}

	/**
	 * 响应 WordPress Update URI 更新检查。
	 *
	 * @param array<string, mixed>|false|object $update
	 * @param array<string, mixed>              $plugin_data
	 * @param string                            $plugin_file
	 * @param string[]                          $locales
	 * @return array<string, mixed>|false|object
	 */
	public function check_update( $update, array $plugin_data, string $plugin_file, array $locales ) {
		unset( $plugin_data, $locales );

		if ( $plugin_file !== $this->plugin_file ) {
			return $update;
		}

		$response = $this->api_request(
			'update-check',
			array(
				'plugins' => array(
					$this->plugin_file => array(
						'Version' => $this->version,
					),
				),
			)
		);

		if ( self::is_error( $response ) || ! is_array( $response ) ) {
			return $update;
		}

		$data = $response['plugins'][ $this->plugin_file ] ?? null;
		if ( ! is_array( $data ) ) {
			return $update;
		}

		$remote_version = isset( $data['version'] ) ? trim( (string) $data['version'] ) : '';
		if ( $remote_version === '' || ! version_compare( $remote_version, $this->version, '>' ) ) {
			return $update;
		}

		$media = self::normalize_update_assets(
			isset( $data['icons'] ) && is_array( $data['icons'] ) ? $data['icons'] : array(),
			isset( $data['url'] ) ? (string) $data['url'] : ''
		);

		return (object) array(
			'id'           => isset( $data['id'] ) ? (string) $data['id'] : '',
			'slug'         => isset( $data['slug'] ) && (string) $data['slug'] !== '' ? (string) $data['slug'] : $this->slug,
			'plugin'       => $this->plugin_file,
			'version'      => $remote_version,
			'new_version'  => $remote_version,
			'url'          => $media['url'],
			'package'      => isset( $data['package'] ) ? (string) $data['package'] : '',
			'icons'        => $media['icons'],
			'banners'      => isset( $data['banners'] ) && is_array( $data['banners'] ) ? $data['banners'] : array(),
			'requires'     => isset( $data['requires'] ) ? (string) $data['requires'] : '',
			'tested'       => isset( $data['tested'] ) ? (string) $data['tested'] : '',
			'requires_php' => isset( $data['requires_php'] ) ? (string) $data['requires_php'] : '',
		);
	}

	/**
	 * 规范更新器图标与产品主页链接，避免损坏的远端 SVG 图标破坏后台更新表格。
	 *
	 * @param array<string, string> $icons
	 * @return array{icons: array<string, string>, url: string}
	 */
	public static function normalize_update_assets( array $icons, string $url = '' ): array {
		unset( $icons['svg'] );

		if ( $url === '' || strpos( $url, 'wpcy.com/' ) === false ) {
			$url = self::PLUGIN_HOME_URL;
		}

		return array(
			'icons' => $icons,
			'url'   => $url,
		);
	}

	/**
	 * 插件详情弹窗数据（plugins_api）。
	 *
	 * @param false|object|array<string, mixed> $result
	 * @param string                            $action
	 * @param object                            $args
	 * @return false|object|array<string, mixed>
	 */
	public function plugin_info( $result, string $action, object $args ) {
		if ( $action !== 'plugin_information' ) {
			return $result;
		}

		if ( ! isset( $args->slug ) || (string) $args->slug !== $this->slug ) {
			return $result;
		}

		$response = $this->api_request( "plugins/{$this->slug}/info" );
		if ( ! self::is_error( $response ) && is_array( $response ) && empty( $response['error'] ) && ! empty( $response['name'] ) ) {
			$media = self::normalize_update_assets(
				isset( $response['icons'] ) && is_array( $response['icons'] ) ? $response['icons'] : array(),
				isset( $response['homepage'] ) ? (string) $response['homepage'] : ''
			);

			$info                = new stdClass();
			$info->name          = (string) $response['name'];
			$info->slug          = isset( $response['slug'] ) && (string) $response['slug'] !== '' ? (string) $response['slug'] : $this->slug;
			$info->version       = isset( $response['version'] ) ? (string) $response['version'] : $this->version;
			$info->author        = isset( $response['author'] ) ? (string) $response['author'] : '文派';
			$info->homepage      = $media['url'];
			$info->download_link = isset( $response['download_link'] ) ? (string) $response['download_link'] : '';
			$info->requires      = isset( $response['requires'] ) ? (string) $response['requires'] : '6.3';
			$info->tested        = isset( $response['tested'] ) ? (string) $response['tested'] : '7.2';
			$info->requires_php  = isset( $response['requires_php'] ) ? (string) $response['requires_php'] : '8.1';
			$info->last_updated  = isset( $response['last_updated'] ) ? (string) $response['last_updated'] : '';
			$info->icons         = $media['icons'];
			$info->banners       = isset( $response['banners'] ) && is_array( $response['banners'] ) ? $response['banners'] : array();
			$info->sections      = isset( $response['sections'] ) && is_array( $response['sections'] ) ? $response['sections'] : array();
			$info->external      = true;

			return $info;
		}

		return $result;
	}

	/**
	 * 向云桥 API 发送请求，任何网络/状态码/JSON 异常均返回 WP_Error（离线环境安全降级）。
	 *
	 * @param string                    $endpoint
	 * @param array<string, mixed>|null $body
	 * @return array<string, mixed>|WP_Error|null
	 */
	private function api_request( string $endpoint, ?array $body = null ) {
		$url  = self::API_URL . '/' . ltrim( $endpoint, '/' );
		$args = array(
			'timeout' => 10,
			'headers' => array(
				'Accept' => 'application/json',
			),
		);

		$is_post = $body !== null;
		if ( $is_post ) {
			$args['headers']['Content-Type'] = 'application/json';
			$encoded                         = function_exists( 'wp_json_encode' ) ? wp_json_encode( $body ) : json_encode( $body );
			$args['body']                    = is_string( $encoded ) ? $encoded : '{}';
		}

		if ( $this->http_transport !== null ) {
			$response = ( $this->http_transport )( $url, $args, $is_post );
		} elseif ( $is_post && function_exists( 'wp_remote_post' ) ) {
			$response = wp_remote_post( $url, $args );
		} elseif ( ! $is_post && function_exists( 'wp_remote_get' ) ) {
			$response = wp_remote_get( $url, $args );
		} else {
			return null;
		}

		if ( self::is_error( $response ) ) {
			return $response;
		}

		$code = self::retrieve_code( $response );
		if ( $code !== 200 ) {
			return class_exists( 'WP_Error' )
				? new WP_Error( 'wenpai_bridge_error', sprintf( 'WenPai Bridge API returned %d', $code ) )
				: null;
		}

		$raw_body = self::retrieve_body( $response );
		$data     = json_decode( $raw_body, true );
		if ( ! is_array( $data ) ) {
			return class_exists( 'WP_Error' )
				? new WP_Error( 'wenpai_bridge_parse_error', 'Invalid JSON response from WenPai Bridge' )
				: null;
		}

		return $data;
	}

	/**
	 * @param mixed $value
	 */
	private static function is_error( $value ): bool {
		if ( function_exists( 'is_wp_error' ) ) {
			return (bool) is_wp_error( $value );
		}
		return class_exists( 'WP_Error' ) && $value instanceof WP_Error;
	}

	/**
	 * @param mixed $response
	 */
	private static function retrieve_code( $response ): int {
		if ( function_exists( 'wp_remote_retrieve_response_code' ) ) {
			return (int) wp_remote_retrieve_response_code( $response );
		}
		if ( is_array( $response ) && isset( $response['response']['code'] ) ) {
			return (int) $response['response']['code'];
		}
		return 0;
	}

	/**
	 * @param mixed $response
	 */
	private static function retrieve_body( $response ): string {
		if ( function_exists( 'wp_remote_retrieve_body' ) ) {
			return (string) wp_remote_retrieve_body( $response );
		}
		if ( is_array( $response ) && isset( $response['body'] ) ) {
			return (string) $response['body'];
		}
		return '';
	}
}
