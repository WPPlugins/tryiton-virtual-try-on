<?php
/**
 * First-run wizard screens.
 *
 * @package TryItOn\WooCommerce
 */

namespace TryItOn\WooCommerce\Admin;

use TryItOn\WooCommerce\Generated\Categories;
use TryItOn\WooCommerce\Infra\BackendException;
use TryItOn\WooCommerce\Infra\Options;
use TryItOn\WooCommerce\Services\AccountService;

defined( 'ABSPATH' ) || exit;

/**
 * Connect → What you sell → Products → Button style → Plan → Done. Every step after Connect can be skipped.
 * OnboardingController saves the steps.
 */
class OnboardingPage {

	const STEPS = array( 'connect', 'sell', 'products', 'button', 'plan', 'done' );

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Account service.
	 *
	 * @var AccountService
	 */
	private $account;

	/**
	 * Constructor.
	 *
	 * @param Options        $options Options.
	 * @param AccountService $account Account service.
	 */
	public function __construct( Options $options, AccountService $account ) {
		$this->options = $options;
		$this->account = $account;
	}

	/**
	 * URL of a wizard step.
	 *
	 * @param string $step Step name.
	 * @return string
	 */
	public static function step_url( $step ) {
		return AdminUi::page_url( Menu::ONBOARDING, array( 'step' => $step ) );
	}

	/**
	 * The step after $step ("done" stays "done").
	 *
	 * @param string $step Step name.
	 * @return string
	 */
	public static function next_step( $step ) {
		$index = array_search( $step, self::STEPS, true );
		if ( false === $index || $index >= count( self::STEPS ) - 1 ) {
			return 'done';
		}
		return self::STEPS[ $index + 1 ];
	}

	/**
	 * Renders the current step.
	 *
	 * @return void
	 */
	public function render() {
		AdminUi::guard();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation only.
		$step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : 'connect';
		$step = in_array( $step, self::STEPS, true ) ? $step : 'connect';
		if ( 'connect' !== $step && ! $this->options->is_connected() ) {
			$step = 'connect';
		}

		AdminUi::header();
		echo '<div class="wrap tryiton-admin tryiton-wizard">';
		echo '<h1 class="tryiton-title">' . esc_html__( 'Welcome to TryItOn', 'tryiton-virtual-try-on' ) . '</h1>';
		AdminUi::render_flashes();
		$this->progress( $step );
		echo '<div class="tryiton-card tryiton-wizard-card">';
		$method = 'step_' . $step;
		$this->$method();
		echo '</div>';
		if ( 'done' !== $step ) {
			printf( '<p class="tryiton-wizard-exit"><a href="%1$s">%2$s</a></p>', esc_url( OnboardingController::finish_url() ), esc_html__( 'Skip setup and go to the dashboard', 'tryiton-virtual-try-on' ) );
		}
		echo '</div>';
	}

	/**
	 * Step 1: connect.
	 *
	 * @return void
	 */
	private function step_connect() {
		if ( ! $this->options->is_connected() ) {
			echo '<h2>' . esc_html__( 'Virtual try-on for your store', 'tryiton-virtual-try-on' ) . '</h2>';
			echo '<p>' . esc_html__( 'Shoppers upload one photo and see your clothes, glasses, shoes and jewelry on themselves. Shoppers who try on are more likely to buy and less likely to return.', 'tryiton-virtual-try-on' ) . '</p>';
			ConnectController::render_connect_card( 'onboarding' );
			return;
		}
		$account = $this->options->account();
		echo '<h2>' . esc_html__( 'You are connected', 'tryiton-virtual-try-on' ) . '</h2>';
		if ( ! empty( $account['email'] ) ) {
			/* translators: %s: account email. */
			echo '<p>' . esc_html( sprintf( __( 'This store uses the TryItOn account %s.', 'tryiton-virtual-try-on' ), $account['email'] ) ) . '</p>';
		}
		$this->continue_link( 'connect' );
	}

	/**
	 * Step 2: what do you sell (store default category).
	 *
	 * @return void
	 */
	private function step_sell() {
		$current = (string) $this->options->settings()['default_category'];
		echo '<h2>' . esc_html__( 'What do you mainly sell?', 'tryiton-virtual-try-on' ) . '</h2>';
		echo '<p>' . esc_html__( 'We use it as the try-on type for your products. You can change it for any product later.', 'tryiton-virtual-try-on' ) . '</p>';
		$this->open_form( 'sell' );
		echo '<fieldset class="tryiton-choices">';
		foreach ( $this->sell_choices() as $value => $label ) {
			printf(
				'<label class="tryiton-choice"><input type="radio" name="tryiton_primary" value="%1$s" %2$s> %3$s</label>',
				esc_attr( $value ),
				checked( $current === $value || ( 'auto' === $value && ! in_array( $current, array( 'clothing', 'eyewear', 'footwear', 'headwear' ), true ) ), true, false ),
				esc_html( $label )
			);
		}
		echo '</fieldset>';
		$this->close_form( 'sell' );
	}

	/**
	 * Step 3: which products.
	 *
	 * @return void
	 */
	private function step_products() {
		echo '<h2>' . esc_html__( 'Where should the button appear?', 'tryiton-virtual-try-on' ) . '</h2>';
		$this->open_form( 'products' );
		ProductsPage::targeting_fields( $this->options->settings() );
		$this->close_form( 'products' );
	}

	/**
	 * Step 4: button style.
	 *
	 * @return void
	 */
	private function step_button() {
		echo '<h2>' . esc_html__( 'Style your button', 'tryiton-virtual-try-on' ) . '</h2>';
		$this->open_form( 'button' );
		Fields::button_style( $this->options->button_style() );
		$this->close_form( 'button' );
	}

	/**
	 * Step 5: plan.
	 *
	 * @return void
	 */
	private function step_plan() {
		echo '<h2>' . esc_html__( 'Choose your plan', 'tryiton-virtual-try-on' ) . '</h2>';
		echo '<p>' . esc_html__( 'You can start on the free plan and change your plan any time under Plans & billing.', 'tryiton-virtual-try-on' ) . '</p>';
		$has_plan = false;
		try {
			$catalog = $this->account->plans();
			BillingPage::plans( $catalog, BillingController::RETURN_ONBOARDING, Menu::ONBOARDING, array( 'step' => 'plan' ) );
			$has_plan = BillingPage::has_current_plan( isset( $catalog['plans'] ) ? (array) $catalog['plans'] : array() );
		} catch ( BackendException $e ) {
			AdminUi::notice( 'warning', __( 'We could not load the plans right now. You can pick one later under Plans & billing.', 'tryiton-virtual-try-on' ) );
		}
		// An account that already pays (a second store, or a reconnect) keeps its plan: no "free plan" wording.
		$label = $has_plan ? __( 'Continue with my plan', 'tryiton-virtual-try-on' ) : __( 'Continue on the free plan', 'tryiton-virtual-try-on' );
		printf( '<p><a class="button" href="%1$s">%2$s</a></p>', esc_url( self::step_url( 'done' ) ), esc_html( $label ) );
	}

	/**
	 * Step 6: done.
	 *
	 * @return void
	 */
	private function step_done() {
		echo '<h2>' . esc_html__( 'You are all set!', 'tryiton-virtual-try-on' ) . '</h2>';
		echo '<p>' . esc_html__( 'The try-on button now shows on your product pages. Open a product in your store to see it.', 'tryiton-virtual-try-on' ) . '</p>';
		printf( '<p><a class="button button-primary button-hero" href="%1$s">%2$s</a></p>', esc_url( OnboardingController::finish_url() ), esc_html__( 'Go to the dashboard', 'tryiton-virtual-try-on' ) );
	}

	/**
	 * Step dots.
	 *
	 * @param string $current Current step.
	 * @return void
	 */
	private function progress( $current ) {
		$labels  = array(
			'connect'  => __( 'Connect', 'tryiton-virtual-try-on' ),
			'sell'     => __( 'What you sell', 'tryiton-virtual-try-on' ),
			'products' => __( 'Products', 'tryiton-virtual-try-on' ),
			'button'   => __( 'Button', 'tryiton-virtual-try-on' ),
			'plan'     => __( 'Plan', 'tryiton-virtual-try-on' ),
			'done'     => __( 'Done', 'tryiton-virtual-try-on' ),
		);
		$reached = true;
		echo '<ol class="tryiton-steps">';
		foreach ( $labels as $step => $label ) {
			$class   = $step === $current ? 'is-current' : ( $reached ? 'is-done' : '' );
			$reached = $reached && $step !== $current;
			printf( '<li class="%1$s">%2$s</li>', esc_attr( $class ), esc_html( $label ) );
		}
		echo '</ol>';
	}

	/**
	 * Choices for "What do you sell": the try-on categories plus a mix.
	 *
	 * @return array<string, string>
	 */
	private function sell_choices() {
		$choices = array();
		foreach ( Categories::all() as $row ) {
			if ( Categories::DEFAULT_CATEGORY !== $row['value'] ) {
				$choices[ $row['value'] ] = $row['label'];
			}
		}
		$choices['auto'] = __( 'A mix of everything', 'tryiton-virtual-try-on' );
		return $choices;
	}

	/**
	 * Opening of a step form.
	 *
	 * @param string $step Step name.
	 * @return void
	 */
	private function open_form( $step ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( OnboardingController::SAVE ) . '">';
		echo '<input type="hidden" name="tryiton_step" value="' . esc_attr( $step ) . '">';
		wp_nonce_field( OnboardingController::SAVE );
	}

	/**
	 * Save and Skip buttons, then the end of the form.
	 *
	 * @param string $step Step name.
	 * @return void
	 */
	private function close_form( $step ) {
		echo '<p class="tryiton-wizard-actions">';
		submit_button( __( 'Save and continue', 'tryiton-virtual-try-on' ), 'primary', 'submit', false );
		printf( ' <a class="button-link" href="%1$s">%2$s</a>', esc_url( self::step_url( self::next_step( $step ) ) ), esc_html__( 'Skip this step', 'tryiton-virtual-try-on' ) );
		echo '</p></form>';
	}

	/**
	 * A "Continue" link to the next step.
	 *
	 * @param string $step Current step.
	 * @return void
	 */
	private function continue_link( $step ) {
		printf( '<p><a class="button button-primary" href="%1$s">%2$s</a></p>', esc_url( self::step_url( self::next_step( $step ) ) ), esc_html__( 'Continue', 'tryiton-virtual-try-on' ) );
	}
}
