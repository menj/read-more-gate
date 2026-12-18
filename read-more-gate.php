<?php
/**
 * Plugin Name:       Read More Gate
 * Description:       Folds long single posts behind a fade and a "Read Full Article" button. The full text stays in the HTML for search engines and AI crawlers. Works with any theme, as a plugin or dropped into a theme folder.
 * Version:           1.1.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Mohd Elfie Nieshaem Juferi
 * Author URI:        https://menj.me
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       read-more-gate
 * Domain Path:       /languages
 *
 * Folds the article body behind a fade and a "Read Full Article" button.
 * The complete text is always present in the HTML that the server sends,
 * so search engines and AI crawlers read the whole article; only the
 * on-screen presentation changes. Without JavaScript, or in a browser
 * without CSS :has() support, the article shows in full.
 *
 * Two ways to use it, with any theme:
 *
 * 1. As a plugin: upload the read-more-gate folder to wp-content/plugins
 *    (or upload the ZIP under Plugins > Add New) and activate it.
 *
 * 2. Inside a theme: copy the read-more-gate folder anywhere in the theme
 *    and load it from functions.php, for example:
 *        require_once get_theme_file_path( 'read-more-gate/read-more-gate.php' );
 *
 * The module works out its own URL in either case, so its css/ and js/
 * folders travel with it. If both copies are present, the first one
 * loaded runs and the second stands down.
 *
 * Files:
 *     read-more-gate.php        Settings, markup and asset loading (this file).
 *     css/read-more.css         Front-end styles.
 *     js/read-more.js           Front-end behaviour.
 *     css/admin-read-more.css   Settings screen styles.
 *     js/admin-read-more.js     Settings screen tabs, colour pickers and preview.
 *
 * @package Read_More_Gate
 * @version 1.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'MENJ_Read_More' ) ) {

	/**
	 * Read More gate module.
	 */
	final class MENJ_Read_More {

		const VERSION = '1.1.0';
		const OPTION  = 'menj_rmf_settings';
		const GROUP   = 'menj_rmf';
		const SLUG    = 'menj-read-more';

		/**
		 * Singleton instance.
		 *
		 * @var MENJ_Read_More|null
		 */
		private static $instance = null;

		/**
		 * Cached settings for the current request.
		 *
		 * @var array|null
		 */
		private $settings = null;

		/**
		 * Cached decision for the current request.
		 *
		 * @var bool|null
		 */
		private $applies = null;

		/**
		 * Admin page hook suffix.
		 *
		 * @var string
		 */
		private $hook = '';

		/**
		 * Returns the module instance.
		 *
		 * @return MENJ_Read_More
		 */
		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Registers hooks.
		 */
		private function __construct() {
			add_action( 'init', array( $this, 'load_textdomain' ) );
			add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );

			add_action( 'admin_menu', array( $this, 'add_page' ) );
			add_action( 'admin_init', array( $this, 'register' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
			add_filter( 'option_page_capability_' . self::GROUP, array( $this, 'capability' ) );

			add_action( 'wp_enqueue_scripts', array( $this, 'front_assets' ) );
			add_action( 'wp_head', array( $this, 'print_flag' ), 1 );

			// Late, so that themes and plugins can filter the priority first.
			add_action( 'after_setup_theme', array( $this, 'hook_content' ), 99 );
		}

		/**
		 * Attaches the content filter.
		 */
		public function hook_content() {
			/**
			 * Filters the priority at which the gate is appended to the content.
			 * The high default places footnotes and other appended content
			 * inside the folded area.
			 *
			 * @param int $priority Filter priority.
			 */
			$priority = (int) apply_filters( 'menj_rmf_content_priority', 9999 );
			add_filter( 'the_content', array( $this, 'append_gate' ), $priority );
		}

		/* ------------------------------------------------------------------
		 * Location
		 * ------------------------------------------------------------------ */

		/**
		 * URL of a file inside this module's folder. Works when the module
		 * runs as a plugin (including a must-use plugin) and when it sits
		 * anywhere inside the active parent or child theme.
		 *
		 * @param string $relative Path relative to this folder.
		 * @return string
		 */
		private static function url( $relative ) {
			static $base = null;

			if ( null === $base ) {
				$dir  = trailingslashit( wp_normalize_path( __DIR__ ) );
				$base = '';

				$themes = array(
					array( get_stylesheet_directory(), get_stylesheet_directory_uri() ),
					array( get_template_directory(), get_template_directory_uri() ),
				);

				foreach ( $themes as $theme ) {
					$root = trailingslashit( wp_normalize_path( $theme[0] ) );
					if ( 0 === strpos( $dir, $root ) ) {
						$base = trailingslashit( $theme[1] ) . substr( $dir, strlen( $root ) );
						break;
					}
				}

				if ( '' === $base ) {
					$base = plugin_dir_url( __FILE__ );
				}
			}

			return $base . ltrim( $relative, '/' );
		}

		/**
		 * Cache-busting version for a file inside this module's folder.
		 *
		 * @param string $relative Path relative to this folder.
		 * @return string
		 */
		private static function asset_version( $relative ) {
			$path = __DIR__ . '/' . ltrim( $relative, '/' );
			return file_exists( $path ) ? self::VERSION . '.' . filemtime( $path ) : self::VERSION;
		}

		/**
		 * Loads translations from the module's languages folder.
		 */
		public function load_textdomain() {
			$locale = determine_locale();
			$mofile = __DIR__ . '/languages/read-more-gate-' . $locale . '.mo';

			if ( is_readable( $mofile ) ) {
				load_textdomain( 'read-more-gate', $mofile );
			}
		}

		/**
		 * Adds a Settings link on the Plugins screen (plugin mode only).
		 *
		 * @param array $links Existing links.
		 * @return array
		 */
		public function action_links( $links ) {
			array_unshift(
				$links,
				sprintf(
					'<a href="%s">%s</a>',
					esc_url( admin_url( 'themes.php?page=' . self::SLUG ) ),
					esc_html__( 'Settings', 'read-more-gate' )
				)
			);
			return $links;
		}

		/* ------------------------------------------------------------------
		 * Settings
		 * ------------------------------------------------------------------ */

		/**
		 * Default settings.
		 *
		 * @return array
		 */
		public static function defaults() {
			return array(
				'enabled'           => 1,
				'post_types'        => array( 'post' ),
				'devices'           => 'all',
				'breakpoint'        => 782,
				'height'            => 600,
				'min_words'         => 350,
				'label'             => __( 'Read Full Article', 'read-more-gate' ),
				'scheme'            => 'auto',
				'fade_height'       => 160,
				'radius'            => 4,
				'fade'              => '#ffffff',
				'button_bg'         => '#ffffff',
				'button_text'       => '#111111',
				'button_border'     => '#111111',
				'button_hover_bg'   => '#111111',
				'button_hover_text' => '#ffffff',
				'exclude_terms'     => array(),
				'exclude_ids'       => '',
				'skip_logged_in'    => 0,
			);
		}

		/**
		 * Colour keys shared by every scheme.
		 *
		 * @return string[]
		 */
		private static function colour_keys() {
			return array( 'fade', 'button_bg', 'button_text', 'button_border', 'button_hover_bg', 'button_hover_text' );
		}

		/**
		 * Colour schemes. "Automatic" starts from the block theme palette (or
		 * neutral values in a classic theme), and js/read-more.js then reads
		 * the real background and text colours around the article. "Custom"
		 * uses saved colours.
		 *
		 * @return array
		 */
		private static function schemes() {
			$base     = 'var(--wp--preset--color--base, #ffffff)';
			$contrast = 'var(--wp--preset--color--contrast, #111111)';

			return array(
				'auto'   => array(
					'label'             => __( 'Automatic', 'read-more-gate' ),
					'fade'              => $base,
					'button_bg'         => $base,
					'button_text'       => $contrast,
					'button_border'     => $contrast,
					'button_hover_bg'   => $contrast,
					'button_hover_text' => $base,
				),
				'light'  => array(
					'label'             => __( 'Light', 'read-more-gate' ),
					'fade'              => '#ffffff',
					'button_bg'         => '#ffffff',
					'button_text'       => '#111111',
					'button_border'     => '#111111',
					'button_hover_bg'   => '#111111',
					'button_hover_text' => '#ffffff',
				),
				'dark'   => array(
					'label'             => __( 'Dark', 'read-more-gate' ),
					'fade'              => '#121212',
					'button_bg'         => '#121212',
					'button_text'       => '#f2f2f2',
					'button_border'     => '#f2f2f2',
					'button_hover_bg'   => '#f2f2f2',
					'button_hover_text' => '#121212',
				),
				'custom' => array(
					'label' => __( 'Custom', 'read-more-gate' ),
				),
			);
		}

		/**
		 * Saved settings merged over defaults.
		 *
		 * @return array
		 */
		public function settings() {
			if ( null === $this->settings ) {
				$saved          = get_option( self::OPTION, array() );
				$this->settings = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );

				// The "theme" scheme became "auto" in 1.1.0.
				if ( 'theme' === $this->settings['scheme'] ) {
					$this->settings['scheme'] = 'auto';
				}
			}
			return $this->settings;
		}

		/**
		 * Public post types offered on the settings screen.
		 *
		 * @return array Post type name => label.
		 */
		private static function post_type_choices() {
			$objects = get_post_types( array( 'public' => true ), 'objects' );
			unset( $objects['attachment'] );

			$choices = array();
			foreach ( $objects as $name => $object ) {
				$choices[ $name ] = $object->labels->singular_name;
			}
			return $choices;
		}

		/**
		 * Parses a comma- or space-separated list of IDs.
		 *
		 * @param string $value Raw list.
		 * @return int[]
		 */
		private static function parse_ids( $value ) {
			$parts = preg_split( '/[\s,]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY );
			$ids   = array_filter( array_map( 'absint', (array) $parts ) );
			return array_values( array_unique( $ids ) );
		}

		/**
		 * Counts words in post content. Splits on whitespace so that Malay,
		 * Arabic and other scripts count correctly.
		 *
		 * @param string $content Raw post content.
		 * @return int
		 */
		private static function word_count( $content ) {
			$text  = wp_strip_all_tags( strip_shortcodes( (string) $content ) );
			$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
			return is_array( $words ) ? count( $words ) : str_word_count( $text );
		}

		/* ------------------------------------------------------------------
		 * Front end
		 * ------------------------------------------------------------------ */

		/**
		 * Whether the gate applies to the current request.
		 *
		 * @return bool
		 */
		public function applies() {
			if ( null !== $this->applies ) {
				return $this->applies;
			}
			if ( is_admin() || ! did_action( 'wp' ) ) {
				return false;
			}
			$this->applies = $this->evaluate();
			return $this->applies;
		}

		/**
		 * Evaluates the settings against the queried post.
		 *
		 * @return bool
		 */
		private function evaluate() {
			$s = $this->settings();

			if ( empty( $s['enabled'] ) || empty( $s['post_types'] ) || is_feed() || ! is_singular( $s['post_types'] ) ) {
				return false;
			}
			if ( ! empty( $s['skip_logged_in'] ) && is_user_logged_in() ) {
				return false;
			}

			$post = get_queried_object();
			if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
				return false;
			}
			if ( in_array( (int) $post->ID, self::parse_ids( $s['exclude_ids'] ), true ) ) {
				return false;
			}
			if ( ! empty( $s['exclude_terms'] ) && has_term( array_map( 'intval', (array) $s['exclude_terms'] ), 'category', $post ) ) {
				return false;
			}
			if ( self::word_count( $post->post_content ) < (int) $s['min_words'] ) {
				return false;
			}

			/**
			 * Filters whether the gate applies to a post.
			 *
			 * @param bool    $applies  Whether the gate applies.
			 * @param WP_Post $post     Queried post.
			 * @param array   $settings Module settings.
			 */
			return (bool) apply_filters( 'menj_rmf_applies', true, $post, $s );
		}

		/**
		 * Appends the gate to the main post's content. The gate is a sibling
		 * of the article blocks, so CSS finds the content container with
		 * :has() in any theme, classic or block, without an extra wrapper
		 * that would disturb the theme's layout rules.
		 *
		 * @param string $content Post content.
		 * @return string
		 */
		public function append_gate( $content ) {
			if ( ! $this->applies()
				|| doing_action( 'wp_head' )
				|| doing_filter( 'get_the_excerpt' )
				|| doing_filter( 'wp_trim_excerpt' )
				|| (int) get_the_ID() !== (int) get_queried_object_id()
				|| false !== strpos( (string) $content, 'class="rmf-gate"' ) ) {
				return $content;
			}

			$s = $this->settings();

			return $content . sprintf(
				'<div class="rmf-gate" data-nosnippet><button type="button" class="rmf-gate__button" aria-expanded="false">%s</button></div>',
				esc_html( $s['label'] )
			);
		}

		/**
		 * Values the front-end script needs.
		 *
		 * @return array
		 */
		private function client_config() {
			$s = $this->settings();
			return array(
				'devices'    => $s['devices'],
				'breakpoint' => (int) $s['breakpoint'],
				'height'     => (int) $s['height'],
				'fadeHeight' => (int) $s['fade_height'],
				'auto'       => 'auto' === $s['scheme'],
			);
		}

		/**
		 * Prints a tiny script at the top of <head> that marks <html> with
		 * .rmf-on before the first paint, so the fold appears without a
		 * layout shift. It also hands the configuration to js/read-more.js.
		 */
		public function print_flag() {
			if ( ! $this->applies() ) {
				return;
			}

			$js = sprintf(
				'(function(d,w){var c=w.menjRmf=%s;if(c.devices==="all"||(w.matchMedia&&w.matchMedia("(max-width: "+c.breakpoint+"px)").matches)){d.documentElement.classList.add("rmf-on");}})(document,window);',
				wp_json_encode( $this->client_config() )
			);

			wp_print_inline_script_tag( $js, array( 'id' => 'menj-rmf-flag' ) );
		}

		/**
		 * Enqueues front-end assets on qualifying posts only.
		 */
		public function front_assets() {
			if ( ! $this->applies() ) {
				return;
			}

			wp_enqueue_style(
				'read-more-gate',
				self::url( 'css/read-more.css' ),
				array(),
				self::asset_version( 'css/read-more.css' )
			);
			wp_add_inline_style( 'read-more-gate', $this->css_variables() );

			wp_enqueue_script(
				'read-more-gate',
				self::url( 'js/read-more.js' ),
				array(),
				self::asset_version( 'js/read-more.js' ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		/**
		 * Builds the CSS custom properties for the active scheme.
		 *
		 * @return string
		 */
		private function css_variables() {
			$s        = $this->settings();
			$defaults = self::defaults();
			$schemes  = self::schemes();
			$scheme   = isset( $schemes[ $s['scheme'] ] ) ? $s['scheme'] : 'auto';

			$vars = array(
				'--rmf-height'      => (int) $s['height'] . 'px',
				'--rmf-fade-height' => (int) $s['fade_height'] . 'px',
				'--rmf-radius'      => (int) $s['radius'] . 'px',
			);

			foreach ( self::colour_keys() as $key ) {
				if ( 'custom' === $scheme ) {
					$value = sanitize_hex_color( $s[ $key ] );
					$value = $value ? $value : $defaults[ $key ];
				} else {
					$value = $schemes[ $scheme ][ $key ];
				}
				$vars[ '--rmf-' . str_replace( '_', '-', $key ) ] = $value;
			}

			$css = '';
			foreach ( $vars as $name => $value ) {
				$css .= $name . ':' . $value . ';';
			}

			return ':root{' . $css . '}';
		}

		/* ------------------------------------------------------------------
		 * Admin
		 * ------------------------------------------------------------------ */

		/**
		 * Capability required to save the settings.
		 *
		 * @return string
		 */
		public function capability() {
			return 'edit_theme_options';
		}

		/**
		 * Adds Appearance > Read More.
		 */
		public function add_page() {
			$this->hook = (string) add_theme_page(
				__( 'Read More', 'read-more-gate' ),
				__( 'Read More', 'read-more-gate' ),
				'edit_theme_options',
				self::SLUG,
				array( $this, 'render_page' )
			);
		}

		/**
		 * Registers the option.
		 */
		public function register() {
			register_setting(
				self::GROUP,
				self::OPTION,
				array(
					'type'              => 'array',
					'sanitize_callback' => array( $this, 'sanitize' ),
					'default'           => self::defaults(),
				)
			);
		}

		/**
		 * Reads an integer from input and clamps it to a range.
		 *
		 * @param array  $in       Raw input.
		 * @param string $key      Setting key.
		 * @param int    $min      Minimum.
		 * @param int    $max      Maximum.
		 * @param array  $defaults Defaults.
		 * @return int
		 */
		private static function clamp_int( $in, $key, $min, $max, $defaults ) {
			if ( ! isset( $in[ $key ] ) || ! is_numeric( $in[ $key ] ) ) {
				return (int) $defaults[ $key ];
			}
			return max( $min, min( $max, (int) $in[ $key ] ) );
		}

		/**
		 * Sanitises the settings array.
		 *
		 * @param mixed $input Raw input.
		 * @return array
		 */
		public function sanitize( $input ) {
			$d   = self::defaults();
			$in  = is_array( $input ) ? $input : array();
			$out = array();

			// General.
			$out['enabled'] = empty( $in['enabled'] ) ? 0 : 1;

			$types             = isset( $in['post_types'] ) ? array_map( 'sanitize_key', (array) $in['post_types'] ) : array();
			$out['post_types'] = array_values( array_intersect( $types, array_keys( self::post_type_choices() ) ) );

			$out['devices']    = ( isset( $in['devices'] ) && 'mobile' === $in['devices'] ) ? 'mobile' : 'all';
			$out['breakpoint'] = self::clamp_int( $in, 'breakpoint', 320, 1600, $d );
			$out['height']     = self::clamp_int( $in, 'height', 200, 4000, $d );
			$out['min_words']  = self::clamp_int( $in, 'min_words', 0, 20000, $d );

			// Appearance.
			$label        = ( isset( $in['label'] ) && is_scalar( $in['label'] ) ) ? sanitize_text_field( (string) $in['label'] ) : '';
			$out['label'] = '' !== $label ? $label : $d['label'];

			$scheme        = ( isset( $in['scheme'] ) && is_string( $in['scheme'] ) ) ? $in['scheme'] : '';
			$scheme        = 'theme' === $scheme ? 'auto' : $scheme; // Renamed in 1.1.0.
			$out['scheme'] = array_key_exists( $scheme, self::schemes() ) ? $scheme : 'auto';

			$out['fade_height'] = self::clamp_int( $in, 'fade_height', 40, 400, $d );
			$out['radius']      = self::clamp_int( $in, 'radius', 0, 40, $d );

			foreach ( self::colour_keys() as $key ) {
				$colour      = ( isset( $in[ $key ] ) && is_string( $in[ $key ] ) ) ? sanitize_hex_color( $in[ $key ] ) : '';
				$out[ $key ] = $colour ? $colour : $d[ $key ];
			}

			// Advanced.
			$terms                 = isset( $in['exclude_terms'] ) ? array_map( 'absint', (array) $in['exclude_terms'] ) : array();
			$out['exclude_terms']  = array_values( array_filter( array_unique( $terms ) ) );
			$out['exclude_ids']    = implode( ', ', self::parse_ids( isset( $in['exclude_ids'] ) && is_scalar( $in['exclude_ids'] ) ? $in['exclude_ids'] : '' ) );
			$out['skip_logged_in'] = empty( $in['skip_logged_in'] ) ? 0 : 1;

			return $out;
		}

		/**
		 * Enqueues settings screen assets.
		 *
		 * @param string $hook Current admin page hook.
		 */
		public function admin_assets( $hook ) {
			if ( '' === $this->hook || $hook !== $this->hook ) {
				return;
			}

			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_style(
				'menj-rmf-admin',
				self::url( 'css/admin-read-more.css' ),
				array( 'wp-color-picker' ),
				self::asset_version( 'css/admin-read-more.css' )
			);

			wp_enqueue_script(
				'menj-rmf-admin',
				self::url( 'js/admin-read-more.js' ),
				array( 'jquery', 'wp-color-picker' ),
				self::asset_version( 'js/admin-read-more.js' ),
				true
			);

			wp_add_inline_script(
				'menj-rmf-admin',
				'window.menjRmfAdmin = ' . wp_json_encode( array( 'schemes' => self::preview_colours() ) ) . ';',
				'before'
			);
		}

		/**
		 * Hex values of the preset schemes for the settings preview. The
		 * Theme scheme uses CSS variables, so its fallback values stand in.
		 *
		 * @return array Scheme slug => colour key => hex.
		 */
		private static function preview_colours() {
			$preview = array();
			foreach ( self::schemes() as $slug => $scheme ) {
				if ( 'custom' === $slug ) {
					continue;
				}
				foreach ( self::colour_keys() as $key ) {
					$preview[ $slug ][ $key ] = preg_match( '/#[0-9a-f]{3,8}/i', $scheme[ $key ], $m ) ? $m[0] : '#ffffff';
				}
			}
			return $preview;
		}

		/**
		 * Field name attribute.
		 *
		 * @param string $key Setting key.
		 * @return string
		 */
		private function name( $key ) {
			return self::OPTION . '[' . $key . ']';
		}

		/**
		 * Field id attribute.
		 *
		 * @param string $key Setting key.
		 * @return string
		 */
		private function id( $key ) {
			return 'rmf-' . str_replace( '_', '-', $key );
		}

		/**
		 * Opens a settings row.
		 *
		 * @param string $label Row label.
		 * @param string $for   Control id for a single control, or '' for a group.
		 * @param string $show  Optional "key=value" visibility condition.
		 */
		private function field_open( $label, $for = '', $show = '' ) {
			printf( '<div class="rmf-field"%s>', $show ? ' data-rmf-show="' . esc_attr( $show ) . '"' : '' );

			if ( $for ) {
				printf(
					'<div class="rmf-field__label"><label for="%1$s">%2$s</label></div><div class="rmf-field__control">',
					esc_attr( $for ),
					esc_html( $label )
				);
				return;
			}

			$legend = 'rmf-legend-' . sanitize_title( $label );
			printf(
				'<div class="rmf-field__label"><span id="%1$s">%2$s</span></div><div class="rmf-field__control" role="group" aria-labelledby="%1$s">',
				esc_attr( $legend ),
				esc_html( $label )
			);
		}

		/**
		 * Closes a settings row.
		 *
		 * @param string $help Optional help text.
		 */
		private function field_close( $help = '' ) {
			if ( $help ) {
				printf( '<p class="rmf-field__help">%s</p>', esc_html( $help ) );
			}
			echo '</div></div>';
		}

		/**
		 * Switch control for a boolean setting.
		 *
		 * @param string $key  Setting key.
		 * @param string $text Visible text.
		 */
		private function toggle( $key, $text ) {
			$s = $this->settings();
			printf(
				'<label class="rmf-switch"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s><span class="rmf-switch__track" aria-hidden="true"></span><span class="rmf-switch__text">%4$s</span></label>',
				esc_attr( $this->id( $key ) ),
				esc_attr( $this->name( $key ) ),
				checked( (int) $s[ $key ], 1, false ),
				esc_html( $text )
			);
		}

		/**
		 * Number input with a unit.
		 *
		 * @param string $key  Setting key.
		 * @param int    $min  Minimum.
		 * @param int    $max  Maximum.
		 * @param string $unit Unit label.
		 */
		private function number( $key, $min, $max, $unit ) {
			$s = $this->settings();
			printf(
				'<span class="rmf-number"><input type="number" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d" step="1" inputmode="numeric"><span class="rmf-number__unit">%6$s</span></span>',
				esc_attr( $this->id( $key ) ),
				esc_attr( $this->name( $key ) ),
				(int) $s[ $key ],
				(int) $min,
				(int) $max,
				esc_html( $unit )
			);
		}

		/**
		 * Segmented radio control.
		 *
		 * @param string $key     Setting key.
		 * @param array  $choices Value => label.
		 */
		private function segmented( $key, $choices ) {
			$s = $this->settings();
			echo '<div class="rmf-segmented">';
			foreach ( $choices as $value => $label ) {
				printf(
					'<label class="rmf-segmented__item"><input type="radio" name="%1$s" value="%2$s"%3$s><span>%4$s</span></label>',
					esc_attr( $this->name( $key ) ),
					esc_attr( $value ),
					checked( $s[ $key ], $value, false ),
					esc_html( $label )
				);
			}
			echo '</div>';
		}

		/**
		 * Checkbox list for an array setting.
		 *
		 * @param string $key     Setting key.
		 * @param array  $choices Value => label.
		 * @param bool   $scroll  Whether the list scrolls.
		 */
		private function checklist( $key, $choices, $scroll = false ) {
			$s       = $this->settings();
			$current = array_map( 'strval', (array) $s[ $key ] );

			printf( '<div class="rmf-checklist%s">', $scroll ? ' rmf-checklist--scroll' : '' );
			foreach ( $choices as $value => $label ) {
				printf(
					'<label class="rmf-check"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s><span>%4$s</span></label>',
					esc_attr( $this->name( $key ) ),
					esc_attr( $value ),
					checked( in_array( (string) $value, $current, true ), true, false ),
					esc_html( $label )
				);
			}
			echo '</div>';
		}

		/**
		 * Renders Appearance > Read More.
		 */
		public function render_page() {
			if ( ! current_user_can( 'edit_theme_options' ) ) {
				return;
			}

			$s        = $this->settings();
			$defaults = self::defaults();
			$schemes  = self::schemes();
			$preview  = self::preview_colours();

			$tabs = array(
				'general'    => __( 'General', 'read-more-gate' ),
				'appearance' => __( 'Appearance', 'read-more-gate' ),
				'advanced'   => __( 'Advanced', 'read-more-gate' ),
			);

			$colour_labels = array(
				'fade'              => __( 'Fade (page background)', 'read-more-gate' ),
				'button_bg'         => __( 'Button background', 'read-more-gate' ),
				'button_text'       => __( 'Button text', 'read-more-gate' ),
				'button_border'     => __( 'Button border', 'read-more-gate' ),
				'button_hover_bg'   => __( 'Hover background', 'read-more-gate' ),
				'button_hover_text' => __( 'Hover text', 'read-more-gate' ),
			);

			$categories = array();
			foreach ( get_categories( array( 'hide_empty' => false ) ) as $term ) {
				$categories[ $term->term_id ] = $term->name;
			}
			?>
			<div class="wrap rmf-admin">
				<header class="rmf-admin__header">
					<h1 class="rmf-admin__title"><?php esc_html_e( 'Read More', 'read-more-gate' ); ?></h1>
					<p class="rmf-admin__lead"><?php esc_html_e( 'Folds long articles behind a fade and a button. The full text stays in the page source, so search engines and AI crawlers read the whole article.', 'read-more-gate' ); ?></p>
				</header>

				<?php settings_errors(); ?>

				<div class="rmf-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Read More settings', 'read-more-gate' ); ?>">
					<?php
					$first = true;
					foreach ( $tabs as $slug => $label ) {
						printf(
							'<button type="button" role="tab" class="rmf-tabs__tab%1$s" id="rmf-tab-%2$s" aria-controls="rmf-panel-%2$s" aria-selected="%3$s" tabindex="%4$s" data-tab="%2$s">%5$s</button>',
							$first ? ' is-active' : '',
							esc_attr( $slug ),
							$first ? 'true' : 'false',
							$first ? '0' : '-1',
							esc_html( $label )
						);
						$first = false;
					}
					?>
				</div>

				<form method="post" action="options.php" class="rmf-form" novalidate>
					<?php settings_fields( self::GROUP ); ?>

					<section class="rmf-panel" id="rmf-panel-general" role="tabpanel" aria-labelledby="rmf-tab-general" data-panel="general">
						<div class="rmf-card">
							<?php
							$this->field_open( __( 'Status', 'read-more-gate' ), $this->id( 'enabled' ) );
							$this->toggle( 'enabled', __( 'Fold long articles', 'read-more-gate' ) );
							$this->field_close();

							$this->field_open( __( 'Post types', 'read-more-gate' ) );
							$this->checklist( 'post_types', self::post_type_choices() );
							$this->field_close( __( 'The fold applies to single views of these post types.', 'read-more-gate' ) );

							$this->field_open( __( 'Devices', 'read-more-gate' ) );
							$this->segmented(
								'devices',
								array(
									'all'    => __( 'All devices', 'read-more-gate' ),
									'mobile' => __( 'Mobile only', 'read-more-gate' ),
								)
							);
							$this->field_close();

							$this->field_open( __( 'Mobile breakpoint', 'read-more-gate' ), $this->id( 'breakpoint' ), 'devices=mobile' );
							$this->number( 'breakpoint', 320, 1600, 'px' );
							$this->field_close( __( 'Screens at or below this width count as mobile.', 'read-more-gate' ) );

							$this->field_open( __( 'Visible height', 'read-more-gate' ), $this->id( 'height' ) );
							$this->number( 'height', 200, 4000, 'px' );
							$this->field_close( __( 'How much of the article shows before the fade. Keep the lede and the first few paragraphs in view.', 'read-more-gate' ) );

							$this->field_open( __( 'Minimum length', 'read-more-gate' ), $this->id( 'min_words' ) );
							$this->number( 'min_words', 0, 20000, __( 'words', 'read-more-gate' ) );
							$this->field_close( __( 'Shorter articles show in full.', 'read-more-gate' ) );
							?>
						</div>
					</section>

					<section class="rmf-panel" id="rmf-panel-appearance" role="tabpanel" aria-labelledby="rmf-tab-appearance" data-panel="appearance" hidden>
						<div class="rmf-card">
							<?php
							$this->field_open( __( 'Button label', 'read-more-gate' ), $this->id( 'label' ) );
							printf(
								'<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s">',
								esc_attr( $this->id( 'label' ) ),
								esc_attr( $this->name( 'label' ) ),
								esc_attr( $s['label'] ),
								esc_attr( $defaults['label'] )
							);
							$this->field_close();

							$this->field_open( __( 'Colour scheme', 'read-more-gate' ) );
							echo '<div class="rmf-schemes">';
							foreach ( $schemes as $slug => $scheme ) {
								$swatch = '';
								if ( isset( $preview[ $slug ] ) ) {
									foreach ( array( 'fade', 'button_border', 'button_hover_bg' ) as $key ) {
										$swatch .= sprintf( '<i style="background:%s"></i>', esc_attr( $preview[ $slug ][ $key ] ) );
									}
								} else {
									$swatch = '<i class="rmf-schemes__custom"></i>';
								}
								printf(
									'<label class="rmf-schemes__item"><input type="radio" name="%1$s" value="%2$s"%3$s><span class="rmf-schemes__card"><span class="rmf-schemes__swatch" aria-hidden="true">%4$s</span><span class="rmf-schemes__name">%5$s</span></span></label>',
									esc_attr( $this->name( 'scheme' ) ),
									esc_attr( $slug ),
									checked( $s['scheme'], $slug, false ),
									$swatch, // Built from escaped values above.
									esc_html( $scheme['label'] )
								);
							}
							echo '</div>';
							$this->field_close( __( 'Automatic reads the background and text colours around the article, so the fade matches light and dark themes alike. Choose Custom when the article sits on an image or pattern.', 'read-more-gate' ) );

							$this->field_open( __( 'Custom colours', 'read-more-gate' ), '', 'scheme=custom' );
							echo '<div class="rmf-colours">';
							foreach ( $colour_labels as $key => $label ) {
								printf(
									'<div class="rmf-colour"><label for="%1$s">%2$s</label><input type="text" class="rmf-colour__input" id="%1$s" name="%3$s" value="%4$s" data-key="%5$s" data-default-color="%6$s"></div>',
									esc_attr( $this->id( $key ) ),
									esc_html( $label ),
									esc_attr( $this->name( $key ) ),
									esc_attr( $s[ $key ] ),
									esc_attr( $key ),
									esc_attr( $defaults[ $key ] )
								);
							}
							echo '</div>';
							$this->field_close();

							$this->field_open( __( 'Fade height', 'read-more-gate' ), $this->id( 'fade_height' ) );
							$this->number( 'fade_height', 40, 400, 'px' );
							$this->field_close();

							$this->field_open( __( 'Button corners', 'read-more-gate' ), $this->id( 'radius' ) );
							$this->number( 'radius', 0, 40, 'px' );
							$this->field_close();

							$this->field_open( __( 'Preview', 'read-more-gate' ) );
							?>
							<div class="rmf-preview" id="rmf-preview" aria-hidden="true">
								<div class="rmf-preview__page">
									<span class="rmf-preview__line" style="width:92%"></span>
									<span class="rmf-preview__line" style="width:100%"></span>
									<span class="rmf-preview__line" style="width:86%"></span>
									<span class="rmf-preview__line" style="width:97%"></span>
									<span class="rmf-preview__line" style="width:74%"></span>
									<span class="rmf-preview__line" style="width:95%"></span>
									<span class="rmf-preview__line" style="width:88%"></span>
									<span class="rmf-preview__line" style="width:100%"></span>
									<div class="rmf-preview__gate"><span class="rmf-preview__button"><?php echo esc_html( $s['label'] ); ?></span></div>
								</div>
							</div>
							<?php
							$this->field_close();
							?>
						</div>
					</section>

					<section class="rmf-panel" id="rmf-panel-advanced" role="tabpanel" aria-labelledby="rmf-tab-advanced" data-panel="advanced" hidden>
						<div class="rmf-card">
							<?php
							$this->field_open( __( 'Excluded categories', 'read-more-gate' ) );
							if ( $categories ) {
								$this->checklist( 'exclude_terms', $categories, count( $categories ) > 8 );
							} else {
								printf( '<p class="rmf-field__help">%s</p>', esc_html__( 'No categories yet.', 'read-more-gate' ) );
							}
							$this->field_close( __( 'Posts in any ticked category always show in full.', 'read-more-gate' ) );

							$this->field_open( __( 'Excluded posts', 'read-more-gate' ), $this->id( 'exclude_ids' ) );
							printf(
								'<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s" placeholder="12, 345, 6789" inputmode="numeric">',
								esc_attr( $this->id( 'exclude_ids' ) ),
								esc_attr( $this->name( 'exclude_ids' ) ),
								esc_attr( $s['exclude_ids'] )
							);
							$this->field_close( __( 'Post IDs, separated by commas.', 'read-more-gate' ) );

							$this->field_open( __( 'Logged-in users', 'read-more-gate' ), $this->id( 'skip_logged_in' ) );
							$this->toggle( 'skip_logged_in', __( 'Show full articles to logged-in users', 'read-more-gate' ) );
							$this->field_close( __( 'Useful for editors who check articles on the front end.', 'read-more-gate' ) );
							?>
						</div>
					</section>

					<div class="rmf-actions">
						<?php submit_button( __( 'Save changes', 'read-more-gate' ), 'primary', 'submit', false ); ?>
					</div>
				</form>
			</div>
			<?php
		}
	}

	MENJ_Read_More::instance();
}
