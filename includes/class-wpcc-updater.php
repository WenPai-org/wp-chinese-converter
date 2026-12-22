<?php
/**
 * 译词（WP Chinese Converter）云桥插件更新器。
 *
 * 生产环境委托 WenPai PluginCore 的 UpdaterClient（https://updates.wenpai.net/api/v1）
 * 响应 WordPress Update URI（update_plugins_updates.wenpai.net）与插件详情弹窗（plugins_api）。
 * 当 wp-china-yes 激活集中更新时，通过 wpcc_updater_override / wenpai_updater_override 让位。
 *
 * @package WPChineseConverter
 * @requires WordPress 6.3+
 * @requires PHP 8.1+
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( class_exists( 'WPCC_Updater' ) ) {
	return;
}

final class WPCC_Updater {
	public const VERSION         = '1.3.0';
	public const API_URL         = 'https://updates.wenpai.net/api/v1';
	public const PLUGIN_HOME_URL = 'https://wpcy.com/wp-chinese-converter';

	/** @var string */
	private string $plugin_file;

	/** @var string */
	private string $slug;

	/** @var string */
	private string $version;

	/** @var callable|null */
	private $http_transport;

	/** @var \WenPai\PluginCore\Updater\UpdaterClient|null */
	private ?\WenPai\PluginCore\Updater\UpdaterClient $core_client = null;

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

		if ( null === $this->http_transport ) {
			$this->ensure_core_loaded();
			$this->core_client = $this->build_core_client();
		}

		if ( $this->is_overridden() ) {
			return;
		}

		if ( null !== $this->core_client && null === $this->http_transport ) {
			$this->core_client->register();
			return;
		}

		$this->register_hooks();
	}

	/**
	 * Return the underlying PluginCore UpdaterClient instance when active.
	 *
	 * @return \WenPai\PluginCore\Updater\UpdaterClient|null
	 */
	public function get_core_client(): ?\WenPai\PluginCore\Updater\UpdaterClient {
		return $this->core_client;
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
		if ( $plugin_file !== $this->plugin_file ) {
			return $update;
		}

		if ( null !== $this->core_client && null === $this->http_transport ) {
			return $this->core_client->check_update( $update, $plugin_data, $plugin_file, $locales );
		}

		unset( $plugin_data, $locales );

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
		if ( class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) ) {
			$normalized = \WenPai\PluginCore\Updater\UpdaterClient::normalize_update_assets( $icons, $url, self::PLUGIN_HOME_URL );
			if ( $normalized['url'] === '' || strpos( $normalized['url'], 'wpcy.com/' ) === false ) {
				$normalized['url'] = self::PLUGIN_HOME_URL;
			}
			return $normalized;
		}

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

		if ( null !== $this->core_client && null === $this->http_transport ) {
			return $this->core_client->plugin_info( $result, $action, $args );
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

	private function ensure_core_loaded(): void {
		if ( class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) ) {
			return;
		}
		$core_loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
		if ( is_readable( $core_loader ) ) {
			require_once $core_loader;
		}
		if ( ! class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
			wenpai_plugin_core_boot();
		}
	}

	private function build_core_client(): ?\WenPai\PluginCore\Updater\UpdaterClient {
		if ( ! class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) ) {
			return null;
		}
		return new \WenPai\PluginCore\Updater\UpdaterClient(
			$this->plugin_file,
			$this->version,
			array(
				'slug'            => $this->slug,
				'home_url'        => self::PLUGIN_HOME_URL,
				'api_url'         => self::API_URL,
				'override_filter' => 'wpcc_updater_override',
			)
		);
	}

	private function is_overridden(): bool {
		if ( ! function_exists( 'apply_filters' ) ) {
			return false;
		}
		if ( (bool) apply_filters( 'wpcc_updater_override', false, $this->slug ) ) {
			return true;
		}
		return (bool) apply_filters( 'wenpai_updater_override', false, $this->slug );
	}

	/**
	 * @param string                    $endpoint
	 * @param array<string, mixed>|null $body
	 * @return array<string, mixed>|null
	 */
	private function api_request( string $endpoint, ?array $body = null ): ?array {
		$base_url = self::API_URL;
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'wenpai_updater_api_url', $base_url, $this->slug );
			if ( is_string( $filtered ) && strpos( trim( $filtered ), 'https://' ) === 0 ) {
				$base_url = rtrim( trim( $filtered ), '/' );
			}
		}

		$url  = $base_url . '/' . ltrim( $endpoint, '/' );
		$args = array(
			'timeout' => 10,
			'headers' => array(
				'Accept'     => 'application/json',
				'User-Agent' => 'WenPai-Updater/' . self::VERSION . ' (WPCC/' . $this->version . ')',
			),
		);

		$is_post = $body !== null;
		if ( $is_post ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body'] = function_exists( 'wp_json_encode' ) ? wp_json_encode( $body ) : json_encode( $body );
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
			return null;
		}

		$code = self::retrieve_status_code( $response );
		if ( $code !== 200 ) {
			return null;
		}

		$decoded = json_decode( self::retrieve_body( $response ), true );
		return is_array( $decoded ) ? $decoded : null;
	}

	/**
	 * @param mixed $thing
	 */
	private static function is_error( $thing ): bool {
		return function_exists( 'is_wp_error' ) && is_wp_error( $thing );
	}

	/**
	 * @param mixed $response
	 */
	private static function retrieve_status_code( $response ): int {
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
