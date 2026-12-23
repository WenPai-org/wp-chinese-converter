<?php
/**
 * Shared admin view shell and field helpers for WP Chinese Converter.
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPCC_Admin_Renderer {

	/**
	 * Render the requested WPCC admin tab and sub-section.
	 *
	 * @param array<string, mixed> $ctx Rendering context from wpcc_Admin.
	 * @return void
	 */
	public static function render( array $ctx ): void {
		$options    = isset( $ctx['options'] ) && is_array( $ctx['options'] ) ? $ctx['options'] : wpcc_Admin::default_options();
		$is_success = ! empty( $ctx['is_success'] );
		$is_error   = ! empty( $ctx['is_error'] );
		$message    = isset( $ctx['message'] ) ? (string) $ctx['message'] : '';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin tab routing.
		$raw_tab = isset( $_GET['tab'] ) && is_scalar( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'converter';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin subnav routing.
		$raw_sub = isset( $_GET['sub'] ) && is_scalar( $_GET['sub'] )
			? sanitize_key( wp_unslash( (string) $_GET['sub'] ) )
			: ( isset( $_GET['section'] ) && is_scalar( $_GET['section'] ) ? sanitize_key( wp_unslash( (string) $_GET['section'] ) ) : '' );

		list( $tab, $sub ) = self::resolve_route( $raw_tab, $raw_sub );

		$shell = self::shell_config( $tab );
		if ( class_exists( 'Wenpai_Admin_Shell', false ) ) {
			Wenpai_Admin_Shell::open( $shell );
		} else {
			echo '<div class="wrap">';
		}

		$view_ctx = array(
			'options'    => $options,
			'tab'        => $tab,
			'sub'        => $sub,
			'is_success' => $is_success,
			'is_error'   => $is_error,
			'message'    => $message,
			'display'    => WPCC_Suite_Integration::display(),
		);

		switch ( $tab ) {
			case 'rules':
				require_once __DIR__ . '/view-rules.php';
				wpcc_render_view_rules( $view_ctx );
				break;
			case 'tools':
				require_once __DIR__ . '/view-tools.php';
				wpcc_render_view_tools( $view_ctx );
				break;
			case 'help':
				require_once __DIR__ . '/view-help.php';
				wpcc_render_view_help( $view_ctx );
				break;
			case 'converter':
			default:
				require_once __DIR__ . '/view-converter.php';
				wpcc_render_view_converter( $view_ctx );
				break;
		}

		if ( class_exists( 'Wenpai_Admin_Shell', false ) ) {
			Wenpai_Admin_Shell::close( $shell );
		} else {
			echo '</div>';
		}
	}

	/**
	 * Map current & legacy tab/sub query params to canonical 3-tab + help routes.
	 *
	 * @param string $raw_tab Raw tab slug.
	 * @param string $raw_sub Raw sub/section slug.
	 * @return array{0: string, 1: string}
	 */
	public static function resolve_route( string $raw_tab, string $raw_sub ): array {
		$legacy_map = array(
			'basic'      => array( 'converter', '' ),
			'routing'    => array( 'rules', 'routing' ),
			'exclusions' => array( 'rules', 'exclusions' ),
			'advanced'   => array( 'rules', 'exclusions' ),
			'seo'        => array( 'rules', 'seo' ),
			'migration'  => array( 'tools', 'migration' ),
		);
		if ( isset( $legacy_map[ $raw_tab ] ) ) {
			$tab = $legacy_map[ $raw_tab ][0];
			$sub = '' !== $raw_sub ? $raw_sub : $legacy_map[ $raw_tab ][1];
		} elseif ( in_array( $raw_tab, array( 'converter', 'rules', 'tools', 'help' ), true ) ) {
			$tab = $raw_tab;
			$sub = $raw_sub;
		} else {
			$tab = 'converter';
			$sub = '';
		}

		if ( 'rules' === $tab && ! in_array( $sub, array( 'routing', 'exclusions', 'seo' ), true ) ) {
			$sub = 'routing';
		}
		if ( 'tools' === $tab && ! in_array( $sub, array( 'tools', 'migration' ), true ) ) {
			$sub = 'tools';
		}

		return array( $tab, $sub );
	}

	/**
	 * Build the Wenpai_Admin_Shell configuration (strictly 3 top tabs + Help/Feedback).
	 *
	 * @param string $current Active tab id.
	 * @return array<string, mixed>
	 */
	public static function shell_config( string $current ): array {
		$display = WPCC_Suite_Integration::display();
		$version = defined( 'wpcc_VERSION' ) ? (string) wpcc_VERSION : '1.5.2';
		$ico     = static function ( string $name ): string {
			return class_exists( 'Wenpai_Admin_Icons', false ) ? Wenpai_Admin_Icons::svg( $name ) : '';
		};

		$cfg = array(
			'slug'               => WPCC_Suite_Integration::SLUG,
			'name'               => $display['brand'],
			'mark_html'          => self::brand_mark_svg(),
			'home_url'           => WPCC_Suite_Integration::settings_url( array( 'tab' => 'converter' ) ),
			'current'            => $current,
			'row_icon_style'     => 'bare',
			'whitelabel'         => $display['whitelabel'],
			'tabs'               => array(
				array(
					'id'        => 'converter',
					'label'     => __( '译词与语种', 'wp-chinese-converter' ),
					'url'       => WPCC_Suite_Integration::settings_url( array( 'tab' => 'converter' ) ),
					'icon_html' => self::translate_icon_svg(),
				),
				array(
					'id'        => 'rules',
					'label'     => __( '转换规则', 'wp-chinese-converter' ),
					'url'       => WPCC_Suite_Integration::settings_url( array( 'tab' => 'rules', 'sub' => 'routing' ) ),
					'icon_html' => $ico( 'equalizer' ),
				),
				array(
					'id'        => 'tools',
					'label'     => __( '维护工具', 'wp-chinese-converter' ),
					'url'       => WPCC_Suite_Integration::settings_url( array( 'tab' => 'tools', 'sub' => 'tools' ) ),
					'icon_html' => $ico( 'tools' ),
				),
			),
			'help_url'           => WPCC_Suite_Integration::settings_url( array( 'tab' => 'help' ) ),
			'help_label'         => __( '帮助', 'wp-chinese-converter' ),
			'help_icon_html'     => $ico( 'help' ),
			'version'            => $display['plugin_name'] . ' ' . $version,
		);

		if ( ! $display['hide_links'] && '' !== $display['feedback_url'] ) {
			$cfg['feedback_url']       = $display['feedback_url'];
			$cfg['feedback_label']     = __( '反馈', 'wp-chinese-converter' );
			$cfg['feedback_icon_html'] = $ico( 'feedback' );
		}

		if ( ! $display['hide_links'] && '' !== $display['docs_url'] ) {
			$cfg['doc_url']   = $display['docs_url'];
			$cfg['doc_label'] = __( '使用文档', 'wp-chinese-converter' );
		}

		return $cfg;
	}

	/**
	 * Render status feedback banner if a save/reset/import message exists.
	 *
	 * @param array<string, mixed> $ctx View context.
	 * @return void
	 */
	public static function render_notice( array $ctx ): void {
		if ( class_exists( 'WPCC_Multisite_UI', false ) ) {
			WPCC_Multisite_UI::render_scope_banner( false );
		}
		if ( class_exists( '\WPCC\Demo\DemoFixtures', false ) && class_exists( 'Wenpai_Admin_UI', false ) ) {
			$demo_notice = \WPCC\Demo\DemoFixtures::active_notice();
			if ( is_array( $demo_notice ) ) {
				Wenpai_Admin_UI::notice( $demo_notice );
			}
		}
		if ( empty( $ctx['message'] ) ) {
			return;
		}
		$tone = ! empty( $ctx['is_error'] ) ? 'bad' : 'ok';
		if ( class_exists( 'Wenpai_Admin_UI', false ) ) {
			Wenpai_Admin_UI::notice(
				array(
					'tone' => $tone,
					'text' => (string) $ctx['message'],
				)
			);
		}
	}

	/**
	 * Render aligned two-column field row matching Wenpai_Admin_Settings layout.
	 *
	 * @param string $label    Left label text.
	 * @param string $ctl_html Right control HTML.
	 * @param string $tip      Optional popover tip text.
	 * @param string $desc     Optional permanent helper description below control.
	 * @param string $row_id   Optional wrapper DOM ID.
	 * @param bool   $hidden   Whether hidden initially.
	 * @param string $for_id   Optional label `for` attribute.
	 * @return string
	 */
	public static function aligned_field_row(
		string $label,
		string $ctl_html,
		string $tip = '',
		string $desc = '',
		string $row_id = '',
		bool $hidden = false,
		string $for_id = '',
		string $field_key = '',
		bool $is_network = false
	): string {
		$tip_markup = '' !== $tip && class_exists( 'Wenpai_Admin_UI', false )
			? Wenpai_Admin_UI::tip_html(
				array(
					'text'  => $tip,
					'label' => sprintf(
						/* translators: %s: field label */
						__( '查看「%s」说明', 'wp-chinese-converter' ),
						$label
					),
				)
			)
			: '';

		$id_attr  = '' !== $row_id ? ' id="' . esc_attr( $row_id ) . '"' : '';
		$hid_attr = $hidden ? ' hidden' : '';
		$label_el = '' !== $for_id
			? '<label class="wenpai-field__label" for="' . esc_attr( $for_id ) . '">' . esc_html( $label ) . '</label>'
			: esc_html( $label );
		$desc_el  = '' !== $desc ? '<p class="wenpai-field__desc">' . esc_html( $desc ) . '</p>' : '';

		$row = '<div class="wenpai-field field wenpai-field--row"' . $id_attr . $hid_attr . '>'
			. '<div class="field-label">' . $label_el . $tip_markup . '</div>'
			. '<div class="field-ctl">' . $ctl_html . $desc_el . '</div>'
			. '</div>';
		if ( '' === $field_key && 1 === preg_match( '/name="wpcc_options\[([a-z0-9_]+)\]/i', $ctl_html, $m ) ) {
			$field_key = $m[1];
		}
		if ( '' !== $field_key && class_exists( 'WPCC_Multisite_UI', false ) ) {
			$row = WPCC_Multisite_UI::enrich_field_row( $row, $field_key, $is_network );
		}
		return $row;
	}

	/**
	 * Render a boolean switch control bound to wpcc_options[$key].
	 *
	 * @param string $key     Option key.
	 * @param bool   $checked Current checked state.
	 * @param string $id      Optional input ID.
	 * @return string
	 */
	public static function switch_control( string $key, bool $checked, string $id = '', bool $disabled = false ): string {
		$fid = '' !== $id ? $id : 'wpcc-field-' . sanitize_key( $key );
		if ( class_exists( 'Wenpai_Admin_Settings', false ) && method_exists( 'Wenpai_Admin_Settings', 'switch_html' ) ) {
			return Wenpai_Admin_Settings::switch_html(
				array(
					'id'       => $fid,
					'name'     => 'wpcc_options[' . $key . ']',
					'value'    => '1',
					'checked'  => $checked,
					'disabled' => $disabled,
					'on'       => __( '已开启', 'wp-chinese-converter' ),
					'off'      => __( '未开启', 'wp-chinese-converter' ),
				)
			);
		}
		return '<input type="checkbox" id="' . esc_attr( $fid ) . '" name="wpcc_options[' . esc_attr( $key ) . ']" value="1"' . ( $checked ? ' checked' : '' ) . ( $disabled ? ' disabled="disabled"' : '' ) . '>';
	}

	/**
	 * Render a segmented radio control bound to wpcc_options[$key].
	 *
	 * @param string                $key     Option key.
	 * @param string                $value   Active value.
	 * @param array<string, string> $choices Choice map.
	 * @return string
	 */
	public static function seg_radio_control( string $key, string $value, array $choices ): string {
		$items = array();
		foreach ( $choices as $k => $label ) {
			$items[] = array( (string) $k, (string) $label );
		}
		return Wenpai_Admin_UI::seg_radio_html(
			array(
				'name'  => 'wpcc_options[' . $key . ']',
				'value' => $value,
				'items' => $items,
			)
		);
	}

	/**
	 * Render a select control bound to wpcc_options[$key].
	 *
	 * @param string                $key     Option key.
	 * @param string                $value   Active value.
	 * @param array<string, string> $choices Choice map.
	 * @param string                $id      Optional input ID.
	 * @return string
	 */
	public static function select_control( string $key, string $value, array $choices, string $id = '' ): string {
		$fid  = '' !== $id ? $id : 'wpcc-field-' . sanitize_key( $key );
		$html = '<select id="' . esc_attr( $fid ) . '" name="wpcc_options[' . esc_attr( $key ) . ']">';
		foreach ( $choices as $k => $label ) {
			$sel   = ( (string) $k === $value ) ? ' selected' : '';
			$html .= '<option value="' . esc_attr( (string) $k ) . '"' . $sel . '>' . esc_html( (string) $label ) . '</option>';
		}
		return $html . '</select>';
	}

	/**
	 * Render a text input bound to wpcc_options[$key].
	 *
	 * @param string $key         Option key.
	 * @param string $value       Current value.
	 * @param string $placeholder Placeholder text.
	 * @param string $id          Optional input ID.
	 * @return string
	 */
	public static function text_control( string $key, string $value, string $placeholder = '', string $id = '' ): string {
		$fid = '' !== $id ? $id : 'wpcc-field-' . sanitize_key( $key );
		$ph  = '' !== $placeholder ? ' placeholder="' . esc_attr( $placeholder ) . '"' : '';
		return '<input type="text" id="' . esc_attr( $fid ) . '" name="wpcc_options[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '"' . $ph . ' autocomplete="off">';
	}

	/**
	 * Brand mark monochrome SVG (18x18, follows currentColor).
	 *
	 * @return string
	 */
	public static function brand_mark_svg(): string {
		return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
			. '<path d="M4 6h9"/>'
			. '<path d="M8.5 4v2"/>'
			. '<path d="M5.5 6c.4 3.4 2.1 6.3 5 8.5"/>'
			. '<path d="M11.5 6c-.6 3.5-2.7 6.5-6.5 8.5"/>'
			. '<path d="M13.5 19l3.2-8.5L20 19"/>'
			. '<path d="M14.7 16.2h4.1"/>'
			. '</svg>';
	}

	/**
	 * Top tab icon SVG for 「译词与语种」.
	 *
	 * @return string
	 */
	public static function translate_icon_svg(): string {
		return '<svg class="wenpai-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
			. '<circle cx="12" cy="12" r="9"/>'
			. '<path d="M3 12h18"/>'
			. '<path d="M12 3a13.5 13.5 0 0 1 0 18"/>'
			. '<path d="M12 3a13.5 13.5 0 0 0 0 18"/>'
			. '</svg>';
	}
}
