<?php
/**
 * Admin controller for WP Chinese Converter (wenpai-admin-ui v0.15.0).
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-wpcc-settings-io.php';
require_once __DIR__ . '/class-wpcc-wpmind.php';

class wpcc_Admin {

	private string $base = '';
	private bool $is_submitted = false;
	private bool $is_success = false;
	private bool $is_error = false;
	private string $message = '';
	private $options = false;
	private $langs = false;
	private string $url = '';

	private array $network_controlled_options = array();
	private bool $is_network_enforced = false;
	private array $network_options = array();
	private bool $menu_registered = false;

	public function __construct() {
		global $wpcc_options, $wpcc_langs;

		if ( function_exists( 'wpcc_init_languages' ) ) {
			wpcc_init_languages();
		}
		if ( false === $wpcc_options || ! is_array( $wpcc_options ) ) {
			$wpcc_options = function_exists( 'get_wpcc_option' )
				? get_wpcc_option( 'wpcc_options', array() )
				: ( function_exists( 'get_option' ) ? get_option( 'wpcc_options', array() ) : array() );
		}

		$this->langs   = &$wpcc_langs;
		$this->options = is_array( $wpcc_options ) ? $wpcc_options : array();
		$this->init_network_control();

		if ( empty( $this->options ) ) {
			$this->options = WPCC_Settings_IO::default_options();
		}
		$this->clean_invalid_langs();

		$plugin_root = dirname( __DIR__, 2 ) . '/wp-chinese-converter.php';
		$this->base  = function_exists( 'plugin_basename' ) ? dirname( plugin_basename( $plugin_root ) ) . '/' : 'wp-chinese-converter/';
		$this->url   = class_exists( 'WPCC_Suite_Integration', false )
			? WPCC_Suite_Integration::settings_url()
			: ( function_exists( 'admin_url' ) ? admin_url( 'options-general.php?page=wp-chinese-converter' ) : 'options-general.php?page=wp-chinese-converter' );

		if ( function_exists( 'add_action' ) ) {
			add_action( 'admin_menu', array( $this, 'register_menu' ), 10 );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ), 10 );
			add_action( 'wp_ajax_wpcc_clear_cache', array( $this, 'ajax_clear_cache' ) );
			add_action( 'wp_ajax_wpcc_preload_conversions', array( $this, 'ajax_preload_conversions' ) );
			add_action( 'wp_ajax_wpcc_optimize_database', array( $this, 'ajax_optimize_database' ) );
			add_action( 'wp_ajax_wpcc_apply_preset', array( $this, 'ajax_apply_preset' ) );
			add_action( 'admin_post_wpcc_export_settings', array( $this, 'handle_export_settings' ) );
			add_action( 'admin_post_wpcc_import_settings', array( $this, 'handle_import_settings' ) );
			add_action( 'admin_post_wpcc_reset_defaults', array( $this, 'handle_reset_defaults' ) );
			add_action( 'admin_post_wpcc_uninstall_cleanup', array( $this, 'handle_uninstall_cleanup' ) );
		}
	}

	public static function default_options(): array {
		return WPCC_Settings_IO::default_options();
	}

	public function register_menu() {
		if ( $this->menu_registered ) {
			return false;
		}
		$this->menu_registered = true;

		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return false;
		}
		if ( class_exists( 'WPCC_Multisite_Store', false ) && WPCC_Multisite_Store::should_hide_subsite_menu() ) {
			return false;
		}

		if ( class_exists( 'WPCC_Suite_Integration', false ) ) {
			return WPCC_Suite_Integration::register_menu( array( $this, 'display_options' ) );
		}
		return function_exists( 'add_options_page' )
			? add_options_page( '文派译词', '译词', 'manage_options', 'wp-chinese-converter', array( $this, 'display_options' ) )
			: false;
	}

	public function enqueue_assets( string $hook_suffix = '' ): void {
		if ( ! class_exists( 'WPCC_Suite_Integration', false ) || ! WPCC_Suite_Integration::is_plugin_screen( $hook_suffix ) ) {
			return;
		}

		if ( class_exists( 'Wenpai_Admin_Loader', false ) ) {
			Wenpai_Admin_Loader::enqueue(
				array(
					'full' => true,
					'body' => 'wpcc-admin',
				)
			);
		}

		$plugin_file = dirname( __DIR__, 2 ) . '/wp-chinese-converter.php';
		$base_url    = function_exists( 'plugin_dir_url' ) ? plugin_dir_url( $plugin_file ) : '/wp-content/plugins/wp-chinese-converter/';
		$version     = defined( 'wpcc_VERSION' ) ? (string) wpcc_VERSION : '1.5.2';
		$css_path    = dirname( __DIR__, 2 ) . '/assets/admin/wpcc-admin.css';
		$js_path     = dirname( __DIR__, 2 ) . '/assets/admin/wpcc-admin.js';
		$css_ver     = is_readable( $css_path ) ? $version . '.' . (string) filemtime( $css_path ) : $version;
		$js_ver      = is_readable( $js_path ) ? $version . '.' . (string) filemtime( $js_path ) : $version;

		if ( function_exists( 'wp_enqueue_style' ) ) {
			wp_enqueue_style( 'wpcc-admin', $base_url . 'assets/admin/wpcc-admin.css', array( 'wenpai-admin-ui' ), $css_ver );
		}
		if ( function_exists( 'wp_enqueue_script' ) ) {
			wp_enqueue_script( 'wpcc-admin', $base_url . 'assets/admin/wpcc-admin.js', array( 'wenpai-admin-ui' ), $js_ver, true );
		}
		if ( function_exists( 'wp_localize_script' ) ) {
			wp_localize_script(
				'wpcc-admin',
				'wpccAdminConfig',
				array(
					'restConvertUrl'  => function_exists( 'rest_url' ) ? rest_url( 'wpcc/v1/convert' ) : '/wp-json/wpcc/v1/convert',
					'restNonce'       => function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'wp_rest' ) : '',
					'ajaxUrl'         => function_exists( 'admin_url' ) ? admin_url( 'admin-ajax.php' ) : 'admin-ajax.php',
					'toolsNonce'      => function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'wpcc_tools' ) : '',
					'flushNonce'      => function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'wpcc_admin_nonce' ) : '',
					'presetNonce'     => function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'wpcc_apply_preset' ) : '',
					'openccAvailable' => class_exists( 'Overtrue\\PHPOpenCC\\OpenCC' ),
					'siteBase'        => function_exists( 'home_url' ) ? home_url( '/' ) : '',
				)
			);
		}
	}

	public function display_options(): void {
		$cap = ( function_exists( 'is_network_admin' ) && is_network_admin() ) ? 'manage_network_options' : 'manage_options';
		if ( function_exists( 'current_user_can' ) && ! current_user_can( $cap ) ) {
			wp_die( esc_html__( '您没有权限管理文派译词设置。', 'wp-chinese-converter' ) );
		}

		if ( ! empty( $_POST['wpcco_uninstall_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified below.
			$this->run_uninstall_cleanup();
		} elseif ( ! empty( $_POST['wpcc_reset_defaults'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified below.
			$this->run_reset_defaults();
		} elseif ( ! empty( $_POST['wpcc_apply_preset'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified below.
			$this->run_apply_preset_post();
		} elseif ( ! empty( $_POST['wpcco_submitted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in process().
			$this->is_submitted = true;
			$this->process();
		}

		$this->read_redirect_feedback();

		require_once __DIR__ . '/views/class-wpcc-admin-renderer.php';
		WPCC_Admin_Renderer::render(
			array(
				'admin'      => $this,
				'options'    => ( class_exists( 'WPCC_Multisite_Store', false ) && function_exists( 'is_multisite' ) && is_multisite() )
					? WPCC_Multisite_Store::effective_options( is_array( $this->options ) ? $this->options : null )
					: ( is_array( $this->options ) ? $this->options : WPCC_Settings_IO::default_options() ),
				'is_success' => $this->is_success,
				'is_error'   => $this->is_error,
				'message'    => $this->message,
			)
		);
	}

	public function process(): void {
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			$this->is_error = true;
			$this->message  = __( '权限不足，无法保存设置。', 'wp-chinese-converter' );
			return;
		}
		check_admin_referer( 'wpcc_save_settings', 'wpcc_settings_nonce' );
		global $wp_rewrite;

		$prev    = is_array( $this->options ) ? $this->options : WPCC_Settings_IO::default_options();
		$post    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per key inside merge_from_post().
		$updated = WPCC_Settings_IO::merge_from_post( $prev, is_array( $post ) ? $post : array() );
		if ( class_exists( 'WPCC_Multisite_Store', false ) ) {
			$updated = WPCC_Multisite_Store::filter_subsite_save( $updated, $prev );
		}

		$this->options = $updated;
		WPCC_Settings_IO::persist( $updated, $prev, $wp_rewrite );
		$this->is_success = true;
		$this->message    = __( '设置已保存。', 'wp-chinese-converter' );
	}

	public function export_settings_payload(): array {
		return WPCC_Settings_IO::export_payload( is_array( $this->options ) ? $this->options : array() );
	}

	public function import_settings_json( string $raw_json ): array {
		$parsed = WPCC_Settings_IO::parse_import_json( $raw_json );
		if ( ! $parsed['ok'] || empty( $parsed['values'] ) ) {
			return array( 'ok' => false, 'message' => $parsed['message'] );
		}
		global $wp_rewrite;
		$prev          = is_array( $this->options ) ? $this->options : WPCC_Settings_IO::default_options();
		$merged        = array_merge( WPCC_Settings_IO::default_options(), $prev, $parsed['values'] );
		$this->options = $merged;
		WPCC_Settings_IO::persist( $merged, $prev, $wp_rewrite );
		return array( 'ok' => true, 'message' => $parsed['message'] );
	}

	public function apply_preset_by_slug( string $slug ): array {
		$clean   = sanitize_key( $slug );
		$allowed = array( 'content_site', 'corporate', 'docs', 'performance', 'factory_default' );
		if ( ! in_array( $clean, $allowed, true ) || ! class_exists( 'WPCC_Presets', false ) ) {
			return array( 'ok' => false, 'message' => __( '未找到对应的场景预设。', 'wp-chinese-converter' ) );
		}

		$ok      = WPCC_Presets::apply_preset( $clean );
		$updated = function_exists( 'get_option' ) ? get_option( 'wpcc_options', array() ) : array();
		if ( is_array( $updated ) && ! empty( $updated ) ) {
			$this->options           = $updated;
			$GLOBALS['wpcc_options'] = $updated;
			WPCC_Settings_IO::sync_config_singleton( $updated );
		}
		if ( function_exists( 'do_action' ) ) {
			do_action( 'wpcc_settings_updated' );
		}

		$labels = array(
			'content_site'    => __( '已套用「内容资讯站」预设并保存设置。', 'wp-chinese-converter' ),
			'corporate'       => __( '已套用「企业官网」预设并保存设置。', 'wp-chinese-converter' ),
			'docs'            => __( '已套用「技术文档站」预设并保存设置。', 'wp-chinese-converter' ),
			'performance'     => __( '已套用「高性能轻量」预设并保存设置。', 'wp-chinese-converter' ),
			'factory_default' => __( '已恢复为默认设置。', 'wp-chinese-converter' ),
		);

		return array(
			'ok'      => true,
			'message' => $labels[ $clean ] ?? ( $ok ? __( '预设已生效。', 'wp-chinese-converter' ) : __( '预设参数与当前配置一致。', 'wp-chinese-converter' ) ),
			'options' => is_array( $this->options ) ? $this->options : array(),
		);
	}

	public function ajax_apply_preset(): void {
		if ( ! $this->verify_ajax( 'wpcc_apply_preset' ) ) {
			return;
		}
		$slug   = isset( $_POST['preset'] ) && is_scalar( $_POST['preset'] ) ? sanitize_key( wp_unslash( (string) $_POST['preset'] ) ) : '';
		$result = $this->apply_preset_by_slug( $slug );
		if ( ! $result['ok'] ) {
			wp_send_json_error( $result['message'], 400 );
			return;
		}
		wp_send_json_success( $result );
	}

	public function ajax_clear_cache(): void {
		if ( ! $this->verify_ajax( 'wpcc_tools' ) ) {
			return;
		}
		if ( class_exists( 'WPCC_Modern_Cache' ) ) {
			( new WPCC_Modern_Cache() )->clear_all_cache();
			wp_send_json_success( array( 'message' => __( '已清除全部转换结果缓存。', 'wp-chinese-converter' ) ) );
			return;
		}
		wp_send_json_error( __( '缓存模块未加载。', 'wp-chinese-converter' ), 500 );
	}

	public function ajax_preload_conversions(): void {
		if ( ! $this->verify_ajax( 'wpcc_tools' ) ) {
			return;
		}
		if ( class_exists( 'WPCC_Modern_Cache' ) ) {
			( new WPCC_Modern_Cache() )->preload_common_conversions();
			wp_send_json_success( array( 'message' => __( '常用词汇转换缓存预热已完成。', 'wp-chinese-converter' ) ) );
			return;
		}
		wp_send_json_error( __( '缓存模块未加载。', 'wp-chinese-converter' ), 500 );
	}

	public function ajax_optimize_database(): void {
		if ( ! $this->verify_ajax( 'wpcc_tools' ) ) {
			return;
		}
		global $wpdb, $wp_version;
		if ( version_compare( (string) $wp_version, '6.2', '<' ) ) {
			wp_send_json_error( __( '配置表整理需要 WordPress 6.2 及以上版本。', 'wp-chinese-converter' ), 400 );
			return;
		}
		$optimized = 0;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQLPlaceholders.UnsupportedIdentifierPlaceholder -- Admin-triggered table maintenance gated to WP 6.2+.
		if ( false !== $wpdb->query( $wpdb->prepare( 'OPTIMIZE TABLE %i', $wpdb->options ) ) ) {
			++$optimized;
		}
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}
		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: optimized table count */
					__( '已完成 %d 张配置数据表整理并刷新缓存。', 'wp-chinese-converter' ),
					$optimized
				),
			)
		);
	}

	public function handle_export_settings(): void {
		$this->assert_admin_post( 'wpcc_export_settings', 'wpcc_export_nonce' );
		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}
		$filename = 'wp-chinese-converter-settings-' . gmdate( 'Ymd-His' ) . '.json';
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo wp_json_encode( $this->export_settings_payload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file download.
		exit;
	}

	public function handle_import_settings(): void {
		$this->assert_admin_post( 'wpcc_import_settings', 'wpcc_import_nonce' );
		if ( empty( $_POST['wpcc_import_confirm'] ) ) {
			$this->redirect_migration( 'import-confirm' );
		}
		if ( empty( $_FILES['wpcc_settings_file']['tmp_name'] ) || ! is_uploaded_file( (string) $_FILES['wpcc_settings_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked via is_uploaded_file().
			$this->redirect_migration( 'import-invalid' );
		}
		$tmp  = (string) $_FILES['wpcc_settings_file']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated via is_uploaded_file().
		$size = filesize( $tmp );
		if ( false === $size || $size > WPCC_Settings_IO::MAX_IMPORT_BYTES ) {
			$this->redirect_migration( 'import-size' );
		}
		$body = file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- uploaded temp file.
		$res  = $this->import_settings_json( is_string( $body ) ? $body : '' );
		$this->redirect_migration( $res['ok'] ? 'imported' : 'import-invalid' );
	}

	public function handle_reset_defaults(): void {
		$this->assert_admin_post( 'wpcc_reset_defaults', 'wpcc_reset_nonce' );
		if ( empty( $_POST['wpcc_reset_confirm'] ) ) {
			$this->redirect_migration( 'reset-confirm' );
		}
		$this->apply_preset_by_slug( 'factory_default' );
		$this->redirect_migration( 'reset' );
	}

	public function handle_uninstall_cleanup(): void {
		$this->assert_admin_post( 'wpcc_uninstall', 'wpcc_uninstall_nonce' );
		if ( empty( $_POST['wpcco_uninstall_confirm'] ) ) {
			$this->redirect_migration( 'uninstall-confirm' );
		}
		delete_option( 'wpcc_options' );
		update_option( 'rewrite_rules', '' );
		$this->redirect_migration( 'uninstalled' );
	}

	public function is_option_controlled( $option_name ): bool {
		return function_exists( 'is_multisite' ) && is_multisite() && in_array( $option_name, $this->network_controlled_options, true );
	}

	public function is_network_enforced(): bool {
		return $this->is_network_enforced;
	}

	private function verify_ajax( string $action ): bool {
		if ( ! check_ajax_referer( $action, 'nonce', false ) ) {
			wp_send_json_error( __( '安全验证失败，请刷新页面后重试。', 'wp-chinese-converter' ), 403 );
			return false;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( '权限不足。', 'wp-chinese-converter' ), 403 );
			return false;
		}
		return true;
	}

	private function assert_admin_post( string $action, string $nonce_field ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '权限不足。', 'wp-chinese-converter' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action, $nonce_field );
	}

	private function clean_invalid_langs(): void {
		$valid = WPCC_Settings_IO::valid_language_codes();
		if ( isset( $this->options['wpcc_used_langs'] ) && is_array( $this->options['wpcc_used_langs'] ) ) {
			$this->options['wpcc_used_langs'] = array_values( array_intersect( array_map( 'strval', $this->options['wpcc_used_langs'] ), $valid ) );
		}
	}

	private function init_network_control(): void {
		if ( ! function_exists( 'is_multisite' ) || ! is_multisite() ) {
			return;
		}
		$this->network_controlled_options = (array) get_site_option( 'wpcc_network_controlled_options', array() );
		$this->is_network_enforced        = (bool) get_site_option( 'wpcc_network_enforce', false );
		if ( $this->is_network_enforced ) {
			$this->network_options = (array) get_site_option( 'wpcc_network_options', array() );
			foreach ( $this->network_controlled_options as $opt ) {
				if ( isset( $this->network_options[ $opt ] ) ) {
					$this->options[ $opt ] = $this->network_options[ $opt ];
				}
			}
		}
	}

	private function run_uninstall_cleanup(): void {
		check_admin_referer( 'wpcc_uninstall', 'wpcc_uninstall_nonce' );
		delete_option( 'wpcc_options' );
		update_option( 'rewrite_rules', '' );
		$this->options    = WPCC_Settings_IO::default_options();
		$this->is_success = true;
		$this->message    = __( '已清空本插件配置并重置路由规则，现在可在插件列表停用本插件。', 'wp-chinese-converter' );
	}

	private function run_reset_defaults(): void {
		check_admin_referer( 'wpcc_reset_defaults', 'wpcc_reset_nonce' );
		$res              = $this->apply_preset_by_slug( 'factory_default' );
		$this->is_success = $res['ok'];
		$this->is_error   = ! $res['ok'];
		$this->message    = $res['message'];
	}

	private function run_apply_preset_post(): void {
		check_admin_referer( 'wpcc_apply_preset', 'wpcc_preset_nonce' );
		$slug             = isset( $_POST['wpcc_apply_preset'] ) && is_scalar( $_POST['wpcc_apply_preset'] ) ? sanitize_key( wp_unslash( (string) $_POST['wpcc_apply_preset'] ) ) : '';
		$res              = $this->apply_preset_by_slug( $slug );
		$this->is_success = $res['ok'];
		$this->is_error   = ! $res['ok'];
		$this->message    = $res['message'];
	}

	private function redirect_migration( string $code ): void {
		$url = class_exists( 'WPCC_Suite_Integration', false )
			? WPCC_Suite_Integration::settings_url( array( 'tab' => 'tools', 'sub' => 'migration', 'wpcc_notice' => sanitize_key( $code ) ) )
			: admin_url( 'options-general.php?page=wp-chinese-converter&tab=tools&sub=migration&wpcc_notice=' . rawurlencode( $code ) );
		wp_safe_redirect( $url );
		exit;
	}

	private function read_redirect_feedback(): void {
		if ( '' !== $this->message ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only post-redirect status notice code.
		$code = isset( $_GET['wpcc_notice'] ) && is_scalar( $_GET['wpcc_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['wpcc_notice'] ) ) : '';
		$map  = array(
			'imported'          => array( true, __( '已导入备份设置并更新配置。', 'wp-chinese-converter' ) ),
			'import-confirm'    => array( false, __( '请先勾选确认框后再导入设置文件。', 'wp-chinese-converter' ) ),
			'import-invalid'    => array( false, __( '导入文件无效或格式不正确，未修改当前设置。', 'wp-chinese-converter' ) ),
			'import-size'       => array( false, __( '导入文件超过 256 KB 上限，已取消导入。', 'wp-chinese-converter' ) ),
			'reset'             => array( true, __( '已恢复为默认设置。', 'wp-chinese-converter' ) ),
			'reset-confirm'     => array( false, __( '请先勾选确认框后再恢复默认设置。', 'wp-chinese-converter' ) ),
			'uninstalled'       => array( true, __( '已清空本插件配置并重置路由规则，现在可在插件列表停用本插件。', 'wp-chinese-converter' ) ),
			'uninstall-confirm' => array( false, __( '请先勾选确认框后再执行清空配置操作。', 'wp-chinese-converter' ) ),
		);
		if ( isset( $map[ $code ] ) ) {
			$this->is_success = $map[ $code ][0];
			$this->is_error   = ! $map[ $code ][0];
			$this->message    = $map[ $code ][1];
		}
	}
}
