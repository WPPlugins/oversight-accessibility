<?php
/**
 * Public accessibility-statement rendering (shortcode).
 *
 * @package Oversight\Accessibility
 */

namespace Oversight\Accessibility\Frontend;

use Oversight\Accessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the accessibility statement from stored settings via a shortcode.
 *
 * Using a shortcode (rather than baking HTML into the page) means the
 * statement always reflects the latest coordinator details.
 *
 * All text is translatable (English source, Hebrew via translate.wordpress.org), so the
 * statement follows the plugin language setting. Markup and user-entered
 * values are passed in as placeholders: translations are escaped first, then
 * the already-escaped arguments are inserted, and the result is filtered
 * through wp_kses() with a small allow-list.
 */
class StatementPage {

	/**
	 * Shortcode tag placed inside the generated statement page.
	 */
	const SHORTCODE = 'oversight_a11y_statement';

	/**
	 * Tags allowed in the rendered statement fragments.
	 *
	 * @var array
	 */
	protected static $allowed_html = array(
		'strong' => array(),
		'em'     => array(),
		'abbr'   => array( 'title' => true ),
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
		'br'     => array(),
	);

	/**
	 * Register the shortcode.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( self::SHORTCODE, array( $this, 'render' ) );
	}

	/**
	 * Render the statement HTML.
	 *
	 * @return string
	 */
	public function render() {
		$s        = Options::get( 'statement' );
		$site     = $s['org_name'] ? $s['org_name'] : get_bloginfo( 'name' );
		$level    = ( 'AA' === $s['conformance_level'] ) ? 'AA' : 'A';
		$reviewed = $s['last_review_date'] ? $this->format_date( $s['last_review_date'] ) : '';

		ob_start();
		echo '<div class="oversight-a11y-statement"' . ( $this->is_hebrew() ? ' dir="rtl"' : '' ) . '>';

		$this->render_body( $s, $site, $level, $reviewed );

		// Attribution + disclaimer footer. Only the company name links to the
		// Oversight site (new tab). The attribution is opt-in (Settings >
		// General); the disclaimer always shows.
		echo '<hr />';
		echo '<p style="font-size:13px;color:#666;">';
		if ( ! Options::get( 'show_credit' ) ) {
			echo esc_html__( 'This statement was generated using an automated tool. The tool provides no warranty, undertaking, or assurance regarding legal compliance or legal immunity. Use of the tool is at the user\'s sole responsibility and does not replace professional accessibility consulting or auditing.', 'oversight-accessibility' );
		} else {
			$oa_link = '<a href="' . esc_url( OVERSIGHT_A11Y_SITE_URL ) . '" target="_blank" rel="noopener noreferrer">Oversight</a>';
			/* translators: %s: "Oversight" company name, linked to the Oversight website. */
			$this->kses_e( sprintf( esc_html__( '© This statement was generated using the Oversight Accessibility plugin by %s. The plugin provides no warranty, undertaking, or assurance regarding legal compliance or legal immunity. Use of the plugin is at the user\'s sole responsibility and does not replace professional accessibility consulting or auditing.', 'oversight-accessibility' ), $oa_link ) );
		}
		echo '</p>';

		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Statement body.
	 *
	 * @param array  $s        Statement settings.
	 * @param string $site     Site/org name.
	 * @param string $level    Conformance level.
	 * @param string $reviewed Formatted review date.
	 * @return void
	 */
	protected function render_body( $s, $site, $level, $reviewed ) {
		?>
		<h2><?php esc_html_e( 'Accessibility Statement', 'oversight-accessibility' ); ?></h2>

		<p>
			<?php
			/* translators: %s: site or organization name (bold). */
			$this->kses_e( sprintf( esc_html__( 'At %s we work hard to make the website and its services accessible to the entire public, including people with disabilities, in the belief that every person deserves to live with equality, dignity, comfort and independence.', 'oversight-accessibility' ), $this->strong( $site ) ) );
			?>
		</p>

		<h3><?php esc_html_e( 'What is an accessible website?', 'oversight-accessibility' ); ?></h3>
		<p><?php esc_html_e( 'An accessible website lets people with disabilities and older people browse it with the same efficiency and enjoyment as other users, using assistive technologies and the adjustments built into the site.', 'oversight-accessibility' ); ?></p>

		<h3><?php esc_html_e( 'How the site was made accessible, and its accessibility level', 'oversight-accessibility' ); ?></h3>
		<p>
			<?php
			$this->kses_e(
				sprintf(
					/* translators: 1: "WCAG 2.0" abbreviation, 2: "W3C" abbreviation, 3: conformance level (A or AA, bold). */
					esc_html__( 'The site was made accessible in accordance with the Israeli standard (IS 5568), which is based on the %1$s guidelines of the %2$s organization, at conformance level %3$s. The site includes an accessibility component that lets users adjust the display to their needs.', 'oversight-accessibility' ),
					'<abbr title="Web Content Accessibility Guidelines">WCAG 2.0</abbr>',
					'<abbr title="World Wide Web Consortium">W3C</abbr>',
					$this->strong( $level )
				)
			);
			?>
		</p>
		<?php if ( $reviewed ) : ?>
			<p>
				<?php
				/* translators: %s: date of the last accessibility review (bold). */
				$this->kses_e( sprintf( esc_html__( 'The site\'s most recent accessibility review was carried out on: %s.', 'oversight-accessibility' ), $this->strong( $reviewed ) ) );
				?>
			</p>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Guide to using the accessibility component', 'oversight-accessibility' ); ?></h3>
		<p><?php esc_html_e( 'To open the accessibility menu, click the accessibility icon in the corner of the screen. In the menu you can make, among others, the following adjustments:', 'oversight-accessibility' ); ?></p>
		<ul>
			<?php foreach ( $this->feature_list() as $item ) : ?>
				<li><?php echo esc_html( $item ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p>
			<?php
			/* translators: %s: label of the toolbar's reset button. */
			echo esc_html( sprintf( __( 'Adjustments are saved in the user\'s browser and can be reset at any time with the "%s" button in the menu.', 'oversight-accessibility' ), _x( 'Reset settings', 'accessibility toolbar', 'oversight-accessibility' ) ) );
			?>
		</p>

		<h3><?php esc_html_e( 'Keyboard shortcuts', 'oversight-accessibility' ); ?></h3>
		<ul>
			<li>
				<?php
				$this->kses_e(
					sprintf(
						/* translators: 1: Tab key, 2: Shift + Tab keys, 3: Enter key, 4: Space key (all bold). */
						esc_html__( 'Move between elements on the site — the %1$s key (backwards: %2$s); activate an element — %3$s or %4$s.', 'oversight-accessibility' ),
						$this->strong( 'Tab' ),
						$this->strong( 'Shift + Tab' ),
						$this->strong( 'Enter' ),
						$this->strong( _x( 'Space', 'keyboard key', 'oversight-accessibility' ) )
					)
				);
				?>
			</li>
			<li>
				<?php
				/* translators: %s: Esc key (bold). */
				$this->kses_e( sprintf( esc_html__( 'Close the accessibility menu — the %s key.', 'oversight-accessibility' ), $this->strong( 'Esc' ) ) );
				?>
			</li>
			<li>
				<?php
				$this->kses_e(
					sprintf(
						/* translators: 1: Ctrl key, 2: plus key, 3: minus key, 4: Cmd key (all bold). */
						esc_html__( 'Zoom the browser view in or out — %1$s together with %2$s or %3$s (on Mac computers: %4$s).', 'oversight-accessibility' ),
						$this->strong( 'Ctrl' ),
						$this->strong( '+' ),
						$this->strong( '−' ),
						$this->strong( 'Cmd' )
					)
				);
				?>
			</li>
			<li>
				<?php
				/* translators: 1: Ctrl key, 2: zero key (both bold). */
				$this->kses_e( sprintf( esc_html__( 'Reset the browser zoom — %1$s together with %2$s.', 'oversight-accessibility' ), $this->strong( 'Ctrl' ), $this->strong( '0' ) ) );
				?>
			</li>
			<li>
				<?php
				/* translators: %s: name of the toolbar's keyboard-navigation mode. */
				echo esc_html( sprintf( __( 'When "%s" mode is turned on in the accessibility menu, you can activate any tool by pressing the key shown on it.', 'oversight-accessibility' ), _x( 'Keyboard navigation', 'accessibility toolbar', 'oversight-accessibility' ) ) );
				?>
			</li>
		</ul>

		<h3><?php esc_html_e( 'Browser and assistive technology compatibility', 'oversight-accessibility' ); ?></h3>
		<p><?php esc_html_e( 'The site has been tested with and supports the latest versions of the common browsers — Google Chrome, Microsoft Edge, Mozilla Firefox and Safari — together with screen-reading assistive technologies such as NVDA, JAWS and VoiceOver.', 'oversight-accessibility' ); ?></p>

		<?php if ( ! empty( $s['remediation_method'] ) ) : ?>
			<h3><?php esc_html_e( 'Additional accessibility arrangements', 'oversight-accessibility' ); ?></h3>
			<p><?php echo nl2br( esc_html( $s['remediation_method'] ) ); ?></p>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Exclusions and known limitations', 'oversight-accessibility' ); ?></h3>
		<?php if ( ! empty( $s['known_limitations'] ) ) : ?>
			<p><?php echo nl2br( esc_html( $s['known_limitations'] ) ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'We make every effort to make all pages and content on the site accessible. Some parts or content may not yet be fully accessible, or may be only partly accessible. We continue to improve the site\'s accessibility on an ongoing basis.', 'oversight-accessibility' ); ?></p>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Contact the accessibility coordinator', 'oversight-accessibility' ); ?></h3>
		<p><?php esc_html_e( 'If you encountered any difficulty or accessibility problem while browsing, we will be glad to hear from you. Your request will be handled promptly and professionally. You can reach the accessibility coordinator at:', 'oversight-accessibility' ); ?></p>
		<ul>
			<?php if ( ! empty( $s['coordinator_name'] ) ) : ?>
				<li>
					<?php
					/* translators: %s: accessibility coordinator's name (bold). */
					$this->kses_e( sprintf( esc_html__( 'Accessibility coordinator: %s', 'oversight-accessibility' ), $this->strong( $s['coordinator_name'] ) ) );
					?>
				</li>
			<?php endif; ?>
			<?php if ( ! empty( $s['coordinator_phone'] ) ) : ?>
				<li>
					<?php
					/* translators: %s: coordinator's phone number (linked). */
					$this->kses_e( sprintf( esc_html__( 'Phone: %s', 'oversight-accessibility' ), '<a href="' . esc_url( 'tel:' . $s['coordinator_phone'], array( 'tel' ) ) . '">' . esc_html( $s['coordinator_phone'] ) . '</a>' ) );
					?>
				</li>
			<?php endif; ?>
			<?php if ( ! empty( $s['coordinator_email'] ) ) : ?>
				<li>
					<?php
					/* translators: %s: coordinator's email address (linked). */
					$this->kses_e( sprintf( esc_html__( 'Email: %s', 'oversight-accessibility' ), '<a href="' . esc_url( 'mailto:' . $s['coordinator_email'], array( 'mailto' ) ) . '">' . esc_html( $s['coordinator_email'] ) . '</a>' ) );
					?>
				</li>
			<?php endif; ?>
			<?php if ( ! empty( $s['coordinator_addr'] ) ) : ?>
				<li>
					<?php
					/* translators: %s: coordinator's postal address. */
					echo esc_html( sprintf( __( 'Address: %s', 'oversight-accessibility' ), $s['coordinator_addr'] ) );
					?>
				</li>
			<?php endif; ?>
		</ul>

		<?php if ( $reviewed ) : ?>
			<p>
				<em>
					<?php
					/* translators: %s: date the statement was last updated. */
					echo esc_html( sprintf( __( 'Last updated: %s', 'oversight-accessibility' ), $reviewed ) );
					?>
				</em>
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Build the list of enabled toolbar adjustments for the statement's
	 * "how to use" section.
	 *
	 * @return string[]
	 */
	protected function feature_list() {
		$features = Options::get( 'features' );
		$features = is_array( $features ) ? $features : array();

		$labels = array(
			'font_size'        => _x( 'Increasing and decreasing the text size', 'statement feature list', 'oversight-accessibility' ),
			'word_spacing'     => _x( 'Adjusting the spacing between words', 'statement feature list', 'oversight-accessibility' ),
			'letter_spacing'   => _x( 'Adjusting the spacing between letters', 'statement feature list', 'oversight-accessibility' ),
			'line_spacing'     => _x( 'Adjusting the spacing between lines', 'statement feature list', 'oversight-accessibility' ),
			'high_contrast'    => _x( 'Increasing contrast (high contrast)', 'statement feature list', 'oversight-accessibility' ),
			'invert_colors'    => _x( 'Inverting colors (inverted contrast)', 'statement feature list', 'oversight-accessibility' ),
			'grayscale'        => _x( 'Grayscale display', 'statement feature list', 'oversight-accessibility' ),
			'monochrome'       => _x( 'Black-and-white display', 'statement feature list', 'oversight-accessibility' ),
			'dark_mode'        => _x( 'Dark display mode', 'statement feature list', 'oversight-accessibility' ),
			'light_mode'       => _x( 'Light display mode', 'statement feature list', 'oversight-accessibility' ),
			'highlight_links'  => _x( 'Highlighting links', 'statement feature list', 'oversight-accessibility' ),
			'highlight_titles' => _x( 'Highlighting headings', 'statement feature list', 'oversight-accessibility' ),
			'readable_font'    => _x( 'Switching to a readable font', 'statement feature list', 'oversight-accessibility' ),
			'hide_images'      => _x( 'Hiding images to reduce distractions', 'statement feature list', 'oversight-accessibility' ),
			'image_alt_show'   => _x( 'Showing image descriptions (alternative text)', 'statement feature list', 'oversight-accessibility' ),
			'image_alt_hover'  => _x( 'Showing an image description on mouse hover', 'statement feature list', 'oversight-accessibility' ),
			'stop_animations'  => _x( 'Stopping animations and flashing', 'statement feature list', 'oversight-accessibility' ),
			'reading_guide'    => _x( 'Reading ruler / guide', 'statement feature list', 'oversight-accessibility' ),
			'big_cursor'       => _x( 'Enlarging the mouse cursor (light or dark)', 'statement feature list', 'oversight-accessibility' ),
			'read_aloud'       => _x( 'Reading text aloud on click', 'statement feature list', 'oversight-accessibility' ),
			'screen_reader'    => _x( 'Screen reader mode (built-in reading)', 'statement feature list', 'oversight-accessibility' ),
			'keyboard_nav'     => _x( 'Keyboard navigation and shortcuts', 'statement feature list', 'oversight-accessibility' ),
		);

		$items = array();
		foreach ( $labels as $key => $text ) {
			if ( ! empty( $features[ $key ] ) ) {
				$items[] = $text;
			}
		}
		// Fallback so the section is never empty.
		if ( empty( $items ) ) {
			$items = array(
				_x( 'Larger text', 'statement feature list', 'oversight-accessibility' ),
				_x( 'Contrast', 'statement feature list', 'oversight-accessibility' ),
				_x( 'Highlighting links', 'statement feature list', 'oversight-accessibility' ),
				_x( 'Readable font', 'statement feature list', 'oversight-accessibility' ),
			);
		}
		return $items;
	}

	/**
	 * Wrap an escaped value in <strong>.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	protected function strong( $text ) {
		return '<strong>' . esc_html( $text ) . '</strong>';
	}

	/**
	 * Echo a statement fragment built from an escaped translation and
	 * escaped arguments, limited to the statement's allowed tags.
	 *
	 * @param string $html HTML fragment.
	 * @return void
	 */
	protected function kses_e( $html ) {
		echo wp_kses( $html, self::$allowed_html );
	}

	/**
	 * Format a Y-m-d date for display.
	 *
	 * @param string $date Raw date (Y-m-d).
	 * @return string
	 */
	protected function format_date( $date ) {
		$ts = strtotime( $date );
		if ( ! $ts ) {
			return $date;
		}
		return date_i18n( get_option( 'date_format', 'd/m/Y' ), $ts );
	}

	/**
	 * Whether the statement renders right-to-left.
	 *
	 * @return bool
	 */
	protected function is_hebrew() {
		$lang = Options::get( 'language', 'auto' );
		if ( 'auto' === $lang ) {
			return is_rtl() || 0 === strpos( get_locale(), 'he' );
		}
		return 'he' === $lang;
	}
}
