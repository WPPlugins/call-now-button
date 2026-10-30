<?php

namespace cnb\admin\agency;

// don't load directly
defined( 'ABSPATH' ) || die( '-1' );

use cnb\admin\api\CnbAppRemote;
use cnb\admin\api\CnbAppRemotePayment;
use cnb\admin\models\CnbAgencyPlan;
use cnb\admin\settings\CnbSettingsController;
use cnb\notices\CnbAdminNotices;
use cnb\notices\CnbNotice;
use cnb\utils\CnbUtils;

/**
 * Where Stripe returns someone after a bundle checkout.
 *
 * One URL, three outcomes, which is worth spelling out because the code reads
 * like one page: CnbAdminAjax::agency_upgrade_get_checkout() sends Stripe a
 * callback of ?page=call-now-button-agency&action=upgrade&upgrade=success, and
 * the backend appends "?payment=success" or "?payment=cancelled" to that last
 * value -- hence the odd 'success?payment=success' comparisons below.
 *
 * - paid: the account is now a PRO account, and this says so and hands over the
 *   two or three things worth doing next.
 * - backed out: the "are you sure?" page, which is the one that gets read by
 *   someone still deciding.
 * - the lookup failed: say so plainly and get them to a human. This is reached
 *   on any API hiccup straight after a card has been charged, so it is the last
 *   place to show somebody a stack of escaped markup.
 */
class CnbAgencyViewUpgrade {

    /**
     * The bundle this page sells. The 50 and 100 seat plans are quoted further
     * down as a "we go bigger" note rather than offered as buttons.
     */
    const BUNDLE_SEATS = 20;

    function header() {
        echo 'Your PRO account';
    }

    public function render() {
        wp_enqueue_script( CNB_SLUG . '-profile' );
        wp_enqueue_script( CNB_SLUG . '-domain-upgrade' );
        wp_enqueue_script( CNB_SLUG . '-billing-portal' );

        add_action( 'cnb_header_name', array( $this, 'header' ) );
        do_action( 'cnb_header' );
        $this->render_content();
        do_action( 'cnb_footer' );
    }

    /**
     * @return string eur or usd
     */
    private function get_currency() {
        global $cnb_user;

        if ( $cnb_user && ! is_wp_error( $cnb_user ) && isset( $cnb_user->stripeDetails )
            && ! empty( $cnb_user->stripeDetails->currency ) ) {
            return $cnb_user->stripeDetails->currency;
        }

        return 'eur';
    }

    /**
     * @return string
     */
    private function get_symbol() {
        return $this->get_currency() === 'usd' ? '$' : '€';
    }

    /**
     * @param $seats    int
     * @param $interval string monthly or yearly
     *
     * @return CnbAgencyPlan|null
     */
    private function get_agency_plan( $seats, $interval ) {
        /** @var CnbAgencyPlan[] $cnb_agency_plans */
        global $cnb_agency_plans;

        if ( ! is_array( $cnb_agency_plans ) ) {
            return null;
        }
        foreach ( $cnb_agency_plans as $plan ) {
            if ( (int) $plan->seats === $seats && $plan->interval === $interval ) {
                return $plan;
            }
        }

        return null;
    }

    /**
     * @param $plan CnbAgencyPlan|null
     *
     * @return float|null
     */
    private function get_price( $plan ) {
        $currency = $this->get_currency();
        if ( ! $plan || ! isset( $plan->prices[ $currency ] ) ) {
            return null;
        }

        return (float) $plan->prices[ $currency ]->price;
    }

    /**
     * A price in running text, without the two zeroes on a whole amount.
     *
     * @param $price float
     *
     * @return string
     */
    private function format_money( $price ) {
        $decimals = fmod( round( $price, 2 ), 1 ) == 0 ? 0 : 2;

        return $this->get_symbol() . number_format( $price, $decimals );
    }

    /**
     * What the bundle saves against buying the same number of single-website
     * plans, as a percentage.
     *
     * Worked out from the live prices rather than written into the copy. The
     * page used to claim "Save 55%" and "more than 10 websites" against a
     * 20-seat bundle, and a number that does not survive the reader checking it
     * costs more trust than it buys.
     *
     * @param $interval string
     *
     * @return int 0 when it cannot be worked out
     */
    private function get_saving( $interval ) {
        global $cnb_plans;

        $bundle = $this->get_price( $this->get_agency_plan( self::BUNDLE_SEATS, $interval ) );
        $single = null;
        if ( is_array( $cnb_plans ) ) {
            foreach ( $cnb_plans as $plan ) {
                if ( $plan->nickname === 'powered-by-' . $this->get_currency() . '-' . $interval ) {
                    $single = (float) $plan->price;
                    break;
                }
            }
        }

        if ( ! $bundle || ! $single ) {
            return 0;
        }

        $per_site = $bundle / self::BUNDLE_SEATS;

        return (int) round( ( 1 - ( $per_site / $single ) ) * 100 );
    }

    /**
     * The discount for paying a year at a time rather than twelve months.
     *
     * @return int 0 when it cannot be worked out
     */
    private function get_yearly_saving() {
        $yearly  = $this->get_price( $this->get_agency_plan( self::BUNDLE_SEATS, 'yearly' ) );
        $monthly = $this->get_price( $this->get_agency_plan( self::BUNDLE_SEATS, 'monthly' ) );

        if ( ! $yearly || ! $monthly ) {
            return 0;
        }

        return (int) round( ( 1 - ( $yearly / ( $monthly * 12 ) ) ) * 100 );
    }

    /**
     * Where someone adds the websites they have just bought room for.
     *
     * The Domains screen only exists when the advanced view is switched on, so
     * anyone without it is sent to the web app, where the same list lives.
     *
     * @return array{url:string, label:string, external:bool}
     */
    private function get_websites_link() {
        if ( CnbSettingsController::is_advanced_view() ) {
            return array(
                'url'      => add_query_arg( array( 'page' => CNB_SLUG . '-domains' ), admin_url( 'admin.php' ) ),
                'label'    => 'My websites',
                'external' => false,
            );
        }

        return array(
            'url'      => ( new CnbUtils() )->get_app_url( '', 'agency-upgrade', 'websites' ),
            'label'    => 'Open the web app',
            'external' => true,
        );
    }

    /**
     * Decides which of the three outcomes to render.
     *
     * @return void
     */
    public function render_content() {
        $upgrade_status = sanitize_text_field( filter_input( INPUT_GET, 'upgrade' ) );
        $notice         = $this->get_upgrade_notice();

        if ( $notice ) {
            // flush the cache
            do_action( 'cnb_after_button_changed' );
            // The notice carries its own complete message. It used to be printed
            // and then wrapped in a second copy of the same sentence, which left
            // the reader looking at escaped <p> tags.
            CnbAdminNotices::get_instance()->renderNotice( $notice );
        }

        if ( $notice && $notice->type === 'success' ) {
            $this->render_paid();

            return;
        }

        if ( $upgrade_status === 'success?payment=cancelled' ) {
            $this->render_cancelled();

            return;
        }

        if ( $notice && $notice->type === 'warning' ) {
            $this->render_lookup_failed();

            return;
        }

        // A direct visit, with nothing to report either way.
        $this->render_plain();
    }

    /**
     * A tick, matching the one the single-website upgrade ends on.
     *
     * @return void
     */
    private function render_tick_icon() {
        ?>
        <div class="cnb-onb-hero-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M9.55 17.6 4 12.05l1.4-1.4 4.15 4.15L18.6 5.7 20 7.1z"/>
            </svg>
        </div>
        <?php
    }

    /**
     * Paid. Says so, then gets out of the way.
     *
     * @return void
     */
    private function render_paid() {
        wp_enqueue_script( CNB_SLUG . '-confetti' );
        wp_add_inline_script( CNB_SLUG . '-confetti', 'jQuery(function () { cnb_confetti(); });' );

        $cnb_utils = new CnbUtils();
        $websites  = $this->get_websites_link();
        ?>
        <div class="cnb-onboarding cnb-onboarding--upgrade">
            <div class="cnb-onb-card cnb-onb-hero">
                <?php $this->render_tick_icon(); ?>
                <h1>Your PRO account is live</h1>
                <p>Your payment went through. Every website in your account is on PRO now, and any
                    website you add is too. There is nothing to switch on per site.</p>
            </div>

            <div class="cnb-onb-card">
                <h2>What now?</h2>
                <div class="cnb-onb-steps">
                    <div class="cnb-onb-step">
                        <h3>Add your websites</h3>
                        <p>
                            <a class="button button-primary" href="<?php echo esc_url( $websites['url'] ) ?>"
                                <?php echo $websites['external'] ? 'target="_blank" rel="noopener"' : '' // phpcs:ignore WordPress.Security ?>><?php echo esc_html( $websites['label'] ) ?></a>
                        </p>
                    </div>
                    <div class="cnb-onb-step">
                        <h3>Build a button</h3>
                        <p><a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => CNB_SLUG ), admin_url( 'admin.php' ) ) ) ?>">My buttons</a></p>
                    </div>
                    <div class="cnb-onb-step">
                        <h3>Invoices and billing</h3>
                        <p><a class="button" href="#" onclick="return cnb_goto_billing_portal()">View invoices</a></p>
                    </div>
                </div>
            </div>

            <div class="cnb-onb-card cnb-onb-why">
                <h2>Stuck on something?</h2>
                <p>Our <a target="_blank" rel="noopener"
                            href="<?php echo esc_url( $cnb_utils->get_support_url( 'wordpress/', 'agency-upgrade', 'help-center' ) ) ?>">help
                        centre</a> covers every PRO feature step by step. If you would rather ask a
                    person, email <a href="mailto:hello@nowbuttons.com">hello@nowbuttons.com</a> and
                    one will answer.</p>
            </div>
        </div>
        <?php
    }

    /**
     * Backed out of checkout. The one page here read by somebody still deciding,
     * so it argues the case; the numbers in it are worked out from the plans.
     *
     * @return void
     */
    private function render_cancelled() {
        wp_enqueue_script( CNB_SLUG . '-tally' );

        $cnb_utils      = new CnbUtils();
        $currency       = $this->get_currency();
        $monthly_plan   = $this->get_agency_plan( self::BUNDLE_SEATS, 'monthly' );
        $yearly_saving  = $this->get_yearly_saving();
        $saving         = $this->get_saving( 'yearly' );
        $bundle_yearly  = $this->get_price( $this->get_agency_plan( self::BUNDLE_SEATS, 'yearly' ) );
        $per_site_month = $bundle_yearly ? $bundle_yearly / self::BUNDLE_SEATS / 12 : null;
        $sales_url      = $cnb_utils->get_support_url( 'contact/contact-sales/', 'agency-upgrade', 'bigger-bundle' );
        ?>
        <div class="cnb-onboarding cnb-onboarding--upgrade">
            <div class="cnb-onb-card cnb-onb-hero">
                <h1>Not sure the bundle is right for you?</h1>
                <p>Nothing was charged and nothing has changed. Here is the case for it, and a way
                    to tell us what put you off.</p>
            </div>

            <div class="cnb-onb-card">
                <h2>What the bundle gives you</h2>
                <ul class="cnb-onb-checklist">
                    <li><strong>PRO on up to <?php echo esc_html( self::BUNDLE_SEATS ) ?> websites</strong>
                        from one account<?php if ( $per_site_month ) : ?>, which works out at
                        <?php echo esc_html( $this->format_money( $per_site_month ) ) ?> per website a month<?php endif; ?>.</li>
                    <?php if ( $saving > 0 ) : ?>
                        <li><strong><?php echo esc_html( $saving ) ?>% cheaper per website</strong> than
                            buying the same websites a plan at a time.</li>
                    <?php endif; ?>
                    <li><strong>Every PRO feature on every site</strong>, switched on the moment you
                        add it. Nothing to set up per website.</li>
                    <li><strong>Swap websites whenever you like</strong>, so a site you stop looking
                        after frees up its place.</li>
                    <li><strong>One invoice</strong>, monthly or yearly, instead of one per website.</li>
                    <?php if ( $yearly_saving > 0 ) : ?>
                        <li><strong>A further <?php echo esc_html( $yearly_saving ) ?>% off</strong> if
                            you pay for the year in one go.</li>
                    <?php endif; ?>
                </ul>

                <?php if ( $monthly_plan ) : ?>
                    <p class="cnb-onb-checklist-cta">
                        <a class="cnb-onb-plan-cta" href="#"
                                onclick="cnb_get_agency_checkout('<?php echo esc_js( $monthly_plan->id ) ?>', '<?php echo esc_js( $currency ) ?>')">Finish
                            checking out</a>
                    </p>
                <?php endif; ?>
            </div>

            <?php $this->render_bigger_bundles( $sales_url ); ?>

            <div class="cnb-onb-card">
                <h2>What put you off?</h2>
                <p>If something was missing, unclear or too expensive, we would genuinely like to
                    know. It is read by the people who build this.</p>
                <iframe data-tally-src="https://tally.so/embed/wdZLdV?alignLeft=1&hideTitle=1&transparentBackground=1&dynamicHeight=1" loading="lazy" width="100%" height="228" frameborder="0" marginheight="0" marginwidth="0" title="Abandoned PRO Account checkout"></iframe>
                <script>jQuery(function () {cnb_show_tally_abandoned_checkout()})</script>
            </div>
        </div>
        <?php
    }

    /**
     * The larger bundles, quoted per website per month so they can be compared
     * with the one above rather than read as three big numbers.
     *
     * @param $sales_url string
     *
     * @return void
     */
    private function render_bigger_bundles( $sales_url ) {
        $sizes = array();
        foreach ( array( 50, 100 ) as $seats ) {
            $price = $this->get_price( $this->get_agency_plan( $seats, 'yearly' ) );
            if ( $price ) {
                $sizes[ $seats ] = $price / $seats / 12;
            }
        }
        ?>
        <div class="cnb-onb-card cnb-onb-why">
            <h2>More than <?php echo esc_html( self::BUNDLE_SEATS ) ?> websites?</h2>
            <?php if ( $sizes ) : ?>
                <p>The bundles carry on going, and the price per website keeps dropping:</p>
                <ul class="cnb-onb-checklist">
                    <?php foreach ( $sizes as $seats => $per_site_month ) : ?>
                        <li><strong><?php echo esc_html( $seats ) ?> websites</strong> at
                            <?php echo esc_html( $this->format_money( $per_site_month ) ) ?> per website a month.</li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <p>Need something larger, or a setup of your own?
                <a href="<?php echo esc_url( $sales_url ) ?>" target="_blank" rel="noopener">Talk to us</a>.
                We deal with agencies and multi-site businesses every day.</p>
        </div>
        <?php
    }

    /**
     * The API could not confirm the checkout. Only ever seen right after a card
     * has been charged, so it does not speculate and it does not leave anyone
     * without a way to reach a person.
     *
     * @return void
     */
    private function render_lookup_failed() {
        $cnb_utils = new CnbUtils();
        ?>
        <div class="cnb-onboarding cnb-onboarding--upgrade">
            <div class="cnb-onb-card cnb-onb-why">
                <h2>We could not confirm this just yet</h2>
                <p>If you have just paid, the payment itself is safe. This is only us failing
                    to read it back. It usually sorts itself out within a few minutes, so reload
                    this page shortly.</p>
                <p>If it is still saying this after that, email
                    <a href="mailto:hello@nowbuttons.com">hello@nowbuttons.com</a> and we will sort
                    it out for you. There is no need to pay again, and please don't.</p>
                <p><a target="_blank" rel="noopener"
                        href="<?php echo esc_url( $cnb_utils->get_support_url( 'contact/', 'agency-upgrade', 'lookup-failed' ) ) ?>">Contact support</a></p>
            </div>
        </div>
        <?php
    }

    /**
     * Someone arrived here with no outcome to report, which the page used to
     * answer with an entirely blank screen.
     *
     * @return void
     */
    private function render_plain() {
        $websites = $this->get_websites_link();
        ?>
        <div class="cnb-onboarding cnb-onboarding--upgrade">
            <div class="cnb-onb-card cnb-onb-why">
                <h2>Nothing to do here</h2>
                <p>This page turns up after you buy or renew a PRO account. Nothing is waiting on
                    you right now.</p>
                <p><a href="<?php echo esc_url( $websites['url'] ) ?>"
                        <?php echo $websites['external'] ? 'target="_blank" rel="noopener"' : '' // phpcs:ignore WordPress.Security ?>><?php echo esc_html( $websites['label'] ) ?></a></p>
            </div>
        </div>
        <?php
    }

    /**
     * @return CnbNotice|null
     */
    private function get_upgrade_notice() {
        $upgradeStatus      = sanitize_text_field( filter_input( INPUT_GET, 'upgrade' ) );
        $checkoutSessionId  = sanitize_text_field( filter_input( INPUT_GET, 'checkout_session_id' ) );
        $remote_payment_api = new CnbAppRemotePayment();
        if ( $upgradeStatus === 'success?payment=success' ) {
            // Get checkout Session Details
            $session = $remote_payment_api->cnb_remote_get_subscription_session( $checkoutSessionId );
            if ( ! is_wp_error( $session ) ) {
                // This increases the cache ID if needed, since the Domain cache might have changed
                CnbAppRemote::cnb_incr_transient_base();

                return new CnbNotice( 'success', '<p>Your account has been successfully upgraded to a <strong>PRO account</strong>!</p>' );
            }

            return new CnbNotice( 'warning', '<p>We could not confirm your <strong>PRO account</strong> upgrade.</p><p>Error: ' . esc_html( $session->get_error_message() ) . '</p>' );
        }

        return null;
    }
}
