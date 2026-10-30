<?php

namespace cnb\admin\domain;

// don't load directly
defined( 'ABSPATH' ) || die( '-1' );

use cnb\admin\models\CnbAgencyPlan;
use cnb\admin\models\CnbPlan;
use cnb\admin\onboarding\CnbOnboardingProButtons;
use cnb\admin\models\CnbUser;
use cnb\utils\CnbUtils;
use WP_Error;

/**
 * The "upgrade this website to PRO" page.
 *
 * The reader is the same person the getting-started and free-account screens
 * were written for: someone who runs a shop, a salon or a one-van plumbing
 * business, is here because they want more enquiries, and has no interest in
 * what a "Multibutton" or a "display rule" is. So the page is built the same
 * way those two are -- white cards on the onboarding stylesheet, one decision
 * per card, product names introduced by a picture rather than by their name,
 * and the money questions ("what does this cover", "can I stop") answered
 * where the price is rather than left to the reader to go and find.
 *
 * The pieces the JS reaches for are kept exactly as they were: the currency
 * toggle hooks (.cnb-currency-toggle-cb, .cnb_currency_active_*), the two
 * currency panes (.currency-box-eur / -usd, shown with display:flex), the
 * checkout calls (cnb_get_checkout), the hidden domain id (#cnb_domain_id),
 * and the starter rows the comparison table reveals (.cnb-starter).
 */
class CnbDomainViewUpgradeOverview {

    /**
     * The one bundle size offered on this page.
     */
    const BUNDLE_SEATS = 20;

    /**
     * @param $user CnbUser|WP_Error
     *
     * @return string|null
     */
    private function get_active_currency( $user ) {
        $active_currency = null;
        if ( $user && ! is_wp_error( $user ) && isset( $user->stripeDetails ) && ! empty( $user->stripeDetails->currency ) ) {
            $active_currency = $user->stripeDetails->currency;
        }

        return $active_currency;
    }

    /**
     * How many days of trial the plans carry, or 0 when there is no trial.
     *
     * Every "try it free" line on the page keys off this one number, so a trial
     * being switched off in Stripe takes all of them with it rather than leaving
     * a heading promising something the buttons no longer offer.
     *
     * @param $plans CnbPlan[]
     *
     * @return int
     */
    private function get_trial_days( $plans ) {
        $plan = $this->get_plan( $plans, 'powered-by-eur-yearly' );
        if ( $plan && ! empty( $plan->trialPeriodDays ) ) {
            return (int) $plan->trialPeriodDays;
        }

        return 0;
    }

    /**
     * The saving on yearly billing, worded as whole months.
     *
     * Worked out from the two live prices rather than written into the copy: the
     * page used to claim "3 months free" in three places while the prices on it
     * said something else, and a promise that does not match the number directly
     * underneath it is exactly the kind of thing this reader notices.
     *
     * @param $plans CnbPlan[]
     * @param $currency string eur or usd
     *
     * @return int months, or 0 when it cannot be worked out
     */
    private function get_months_free( $plans, $currency ) {
        $yearly  = $this->get_plan( $plans, 'powered-by-' . $currency . '-yearly' );
        $monthly = $this->get_plan( $plans, 'powered-by-' . $currency . '-monthly' );

        if ( ! $yearly || ! $monthly || empty( $monthly->price ) || empty( $yearly->price ) ) {
            return 0;
        }

        $months = 12 - ( $yearly->price / $monthly->price );

        return $months >= 1 ? (int) floor( $months ) : 0;
    }

    /**
     * Render upgrade page
     *
     * @param $domain CnbDomain
     *
     * @return void
     */
    function render( $domain ) {
        wp_enqueue_script( CNB_SLUG . '-tally' );
        wp_enqueue_script( CNB_SLUG . '-settings' );

        global $cnb_plans;

        $trial_days = $this->get_trial_days( $cnb_plans );
        ?>
        <div class="cnb-onboarding cnb-onboarding--upgrade">
            <?php
            $this->render_payment_cancelled_message();
            $this->render_coupon();
            ?>

            <input type="hidden" name="cnb_domain_id" id="cnb_domain_id" value="<?php echo esc_attr( $domain->id ) ?>">

            <div class="cnb-onb-card cnb-onb-hero">
                <p class="cnb-onb-section-label cnb-onb-section-label--accent">PRO</p>

                <?php if ( $trial_days > 0 ) : ?>
                    <h1>Try PRO free for <?php echo esc_html( $trial_days ) ?> days</h1>
                <?php else : ?>
                    <h1>Give people more ways to get in touch</h1>
                <?php endif; ?>

                <p>PRO adds the things your customers notice: a button that only shows while
                    you're open, a WhatsApp chat that starts on your own website, and room for
                    more than one way to reach you. On
                    <strong><?php echo esc_html( $domain->name ) ?></strong>.</p>

                <p id="domain_status" class="cnb_advanced_view"></p>

                <?php $this->render_upgrade_form( $domain ); ?>
            </div>

            <?php
            $this->render_pro_features();
            $this->render_pro_extras();
            $this->render_faq( $domain );
            ?>

            <div class="cnb-onb-card cnb-onb-compare">
                <h2>The full list</h2>
                <p class="cnb-onb-compare-intro">Everything PRO adds to what you have today. Your
                    current buttons keep working exactly as they do now.</p>
                <?php $this->render_pro_feature_comparison(); ?>
            </div>

            <div class="cnb-onb-card cnb-onb-hero">
                <?php if ( $trial_days > 0 ) : ?>
                    <h2>Ready to give PRO a try?</h2>
                    <p><?php echo esc_html( $trial_days ) ?> days free. Nothing is charged until
                        they're up, and you can stop before then.</p>
                <?php else : ?>
                    <h2>Ready to upgrade <?php echo esc_html( $domain->name ) ?>?</h2>
                    <p>Your buttons keep everything they have now, plus everything above.</p>
                <?php endif; ?>

                <?php $this->render_upgrade_form( $domain ); ?>
            </div>

            <div class="cnb-message notice"><p class="cnb-error-message"></p></div>
        </div>
        <?php
    }

    private function render_coupon() {
        global $cnb_coupon;
        $cnb_utils        = new CnbUtils();
        $notshowingcoupon = $cnb_utils->get_query_val( 'notshowingcoupon' );
        if ( $notshowingcoupon ) { // hiding this block for now
            if ( $cnb_coupon != null && ! is_wp_error( $cnb_coupon ) ) { ?>
                <div class="cnb-onb-card cnb-coupon-details">
                    <h2>Use coupon <code class="cnb-coupon-code"><?php echo esc_html( $cnb_coupon->code ); ?></code>
                        for an extra <?php echo esc_html( $cnb_coupon->get_discount() ); ?> off</h2>
                    <p>Enter the code <code class="cnb-coupon-code"><?php echo esc_html( $cnb_coupon->code ); ?></code>
                        at checkout for an extra
                        <strong><?php echo esc_html( $cnb_coupon->get_discount() ); ?></strong>
                        off <?php echo esc_html( $cnb_coupon->get_period() ); ?> <?php echo esc_html( $cnb_coupon->get_plan() ); ?>.</p>
                    <?php if ( $cnb_coupon->redeemByDate ) { ?>
                        <p class="cnb-coupon-timer" id="cnb-coupon-expiration-countdown"
                            data-coupon-expiration-time="<?php echo esc_attr( $cnb_coupon->redeemBy ); ?>">
                            Coupon expires in <?php echo esc_html( $cnb_coupon->get_redeem_by() ) ?>
                        </p>
                    <?php } ?>
                </div>
                <?php
            }
        }
    }

    private function render_payment_cancelled_message() {
        $cnb_utils   = new CnbUtils();
        $upgrade_msg = $cnb_utils->get_query_val( 'upgrade' );
        if ( $upgrade_msg === 'success?payment=cancelled' ) { ?>
            <div class="cnb-onb-card cnb-onb-cancelled">
                <h2>You didn't finish checking out</h2>
                <p>No payment was taken and nothing has changed. If something put you off, or there's
                    something we should add, we'd genuinely like to hear it.</p>
                <iframe data-tally-src="https://tally.so/embed/mBEj51?alignLeft=1&hideTitle=1&transparentBackground=1&dynamicHeight=1" loading="lazy" width="100%" height="233" frameborder="0" marginheight="0" marginwidth="0" title="Abandoned checkout"></iframe>
                <script>jQuery(function () {cnb_show_tally_abandoned_checkout()})</script>
            </div>
        <?php }
    }

    /**
     * The 20-seat bundle, for one interval.
     *
     * Only the 20 is offered on this page. The 50 and 100 seat plans exist too,
     * but someone looking after that many sites is a sales conversation, not a
     * third card on a page written for a plumber, so the foot points them at us.
     *
     * @param $plans    CnbAgencyPlan[]
     * @param $interval string monthly or yearly
     *
     * @return CnbAgencyPlan|null
     */
    private function get_agency_plan( $plans, $interval ) {
        if ( ! is_array( $plans ) ) {
            return null;
        }
        foreach ( $plans as $plan ) {
            if ( (int) $plan->seats === self::BUNDLE_SEATS && $plan->interval === $interval ) {
                return $plan;
            }
        }

        return null;
    }

    /**
     * @param $plan     CnbAgencyPlan|null
     * @param $currency string eur or usd
     *
     * @return float|null
     */
    private function get_agency_price( $plan, $currency ) {
        if ( ! $plan || ! isset( $plan->prices[ $currency ] ) ) {
            return null;
        }

        return (float) $plan->prices[ $currency ]->price;
    }

    /**
     * The four price boxes for one currency: two products across two billing
     * intervals, of which the toggle shows one interval at a time.
     *
     * @param $currency   string eur or usd
     * @param $symbol     string
     * @param $visible    bool
     * @param $trial_days int
     *
     * @return void
     */
    private function render_currency_pane( $currency, $symbol, $visible, $trial_days ) {
        global $cnb_plans, $cnb_agency_plans;

        $single_yearly  = $this->get_plan( $cnb_plans, 'powered-by-' . $currency . '-yearly' );
        $single_monthly = $this->get_plan( $cnb_plans, 'powered-by-' . $currency . '-monthly' );

        if ( ! $single_yearly || ! $single_monthly ) {
            return;
        }

        $bundle_yearly  = $this->get_agency_plan( $cnb_agency_plans, 'yearly' );
        $bundle_monthly = $this->get_agency_plan( $cnb_agency_plans, 'monthly' );

        $cta         = $trial_days > 0 ? 'Start my ' . $trial_days . ' days free' : 'Upgrade to PRO';
        $months_free = $this->get_months_free( $cnb_plans, $currency );
        ?>
        <div class="cnb-onb-plans currency-box currency-box-<?php echo esc_attr( $currency ) ?>"
                data-cnb-term-active="yearly"
                style="display:<?php echo $visible ? 'flex' : 'none' ?>">

            <?php
            // Every headline price on the page is a per-month figure, whichever
            // interval is showing, so the four cards can be read against each
            // other without the reader doing arithmetic. What is actually taken,
            // and when, goes in the line underneath.
            $this->render_plan_card( array(
                'term'    => 'yearly',
                'best'    => true,
                'flag'    => $months_free > 0 ? $months_free . ' months free' : '',
                'title'   => 'One website',
                'price'   => $single_yearly->price / 12,
                'symbol'  => $symbol,
                'period'  => 'a month',
                'sub'     => 'Billed annually.',
                'cta'     => $cta,
                'onclick' => "cnb_get_checkout('" . esc_js( $single_yearly->id ) . "')",
            ) );

            $this->render_plan_card( array(
                'term'    => 'monthly',
                'best'    => true,
                'title'   => 'One website',
                'price'   => $single_monthly->price,
                'symbol'  => $symbol,
                'period'  => 'a month',
                'sub'     => 'Billed monthly. Cancel whenever you like.',
                'cta'     => $cta,
                'onclick' => "cnb_get_checkout('" . esc_js( $single_monthly->id ) . "')",
            ) );

            $this->render_bundle_card( 'yearly', $bundle_yearly, $single_yearly->price, $currency, $symbol, 12 );
            $this->render_bundle_card( 'monthly', $bundle_monthly, $single_monthly->price, $currency, $symbol, 1 );
            ?>
        </div>
        <?php
    }

    /**
     * The bundle card, with its per-website saving worked out rather than written
     * down. A bundle at ten times the price of a single site looks ten times more
     * expensive until you divide it by twenty, which is the whole argument, so the
     * card makes that division for the reader instead of leaving it to them.
     *
     * @param $term          string yearly or monthly
     * @param $plan          CnbAgencyPlan|null
     * @param $single_price  float what one website costs over this same interval,
     *                       so the two sides of the comparison cover the same span
     * @param $currency      string
     * @param $symbol        string
     * @param $months        int months this interval covers, for the per-month figure
     *
     * @return void
     */
    private function render_bundle_card( $term, $plan, $single_price, $currency, $symbol, $months ) {
        $price = $this->get_agency_price( $plan, $currency );
        if ( $price === null ) {
            return;
        }

        $per_site_month = $price / self::BUNDLE_SEATS / $months;
        $per_site       = $price / self::BUNDLE_SEATS;
        $saving         = $single_price > 0 ? (int) round( ( 1 - ( $per_site / $single_price ) ) * 100 ) : 0;

        $sub = $this->format_money( $per_site_month, $symbol ) . ' per website, per month.';
        if ( $months > 1 ) {
            $sub = $this->format_money( $per_site_month, $symbol ) . ' per website. Billed annually.';
        }

        $this->render_plan_card( array(
            'term'    => $term,
            'best'    => false,
            'flag'    => $saving > 0 ? $saving . '% less per website' : '',
            'title'   => self::BUNDLE_SEATS . ' websites bundle',
            'price'   => $price / $months,
            'symbol'  => $symbol,
            'period'  => 'a month',
            'cta'     => 'Get the bundle deal',
            'sub'     => $sub,
            'onclick' => "cnb_get_agency_checkout('" . esc_js( $plan->id ) . "', '" . esc_js( $currency ) . "')",
        ) );
    }

    /**
     * @param array $args
     *
     * @return void
     */
    private function render_plan_card( $args ) {
        $args = array_merge( array( 'flag' => '', 'best' => false ), $args );

        $classes = 'cnb-onb-plan currency-box-active';
        if ( $args['best'] ) {
            $classes .= ' cnb-onb-plan--best';
        }
        ?>
        <div class="<?php echo esc_attr( $classes ) ?>" data-cnb-term="<?php echo esc_attr( $args['term'] ) ?>">
            <?php if ( $args['flag'] !== '' ) : ?>
                <span class="cnb-onb-plan-flag<?php echo $args['best'] ? '' : ' cnb-onb-plan-flag--quiet' ?>"><?php echo esc_html( $args['flag'] ) ?></span>
            <?php endif; ?>
            <h3><?php echo esc_html( $args['title'] ) ?></h3>
            <?php $this->render_price( $args['price'], $args['symbol'], $args['period'] ); ?>
            <p class="cnb-onb-plan-sub"><?php echo esc_html( $args['sub'] ) ?></p>
            <a class="cnb-onb-plan-cta<?php echo $args['best'] ? '' : ' cnb-onb-plan-cta--quiet' ?>" href="#"
                    onclick="<?php echo esc_attr( $args['onclick'] ) ?>"><?php echo esc_html( $args['cta'] ) ?></a>
        </div>
        <?php
    }

    /**
     * A price in running text: "EUR 499" rather than "EUR 499.00", since whole
     * amounts with two zeroes bolted on read as a form field rather than a price.
     *
     * @param $price  float
     * @param $symbol string
     *
     * @return string
     */
    private function format_money( $price, $symbol ) {
        $decimals = fmod( round( $price, 2 ), 1 ) == 0 ? 0 : 2;

        return $symbol . number_format( $price, $decimals );
    }

    /**
     * @param $price  float
     * @param $symbol string
     * @param $period string
     *
     * @return void
     */
    private function render_price( $price, $symbol, $period ) {
        $whole = (int) floor( $price );
        $cents = (int) round( ( $price - $whole ) * 100 );

        // Rounding the fraction up can carry past 99 (9.999 -> 9 and 100), which
        // would print as "9.100". Carry it into the whole part instead.
        if ( $cents >= 100 ) {
            $whole += (int) ( $cents / 100 );
            $cents  = $cents % 100;
        }
        ?>
        <p class="cnb-onb-plan-price">
            <span class="cnb-onb-plan-currency"><?php echo esc_html( $symbol ) ?></span><span
                    class="cnb-onb-plan-amount"><?php echo esc_html( $whole ) ?></span><?php
            if ( $cents > 0 ) { ?><span class="cnb-onb-plan-cents">.<?php echo esc_html( str_pad( (string) $cents, 2, '0', STR_PAD_LEFT ) ) ?></span><?php } ?>
            <span class="cnb-onb-plan-period"><?php echo esc_html( $period ) ?></span>
        </p>
        <?php
    }

    /**
     * The picker: one card per product, for the interval and currency the two
     * switches above them select.
     *
     * It appears twice on the page and carries no ids of its own, so the copies
     * cannot collide; the switches are addressed by class and data attribute,
     * and their handlers keep every copy in step.
     *
     * @param $domain CnbDomain
     *
     * @return void
     */
    public function render_upgrade_form( $domain ) {
        global $cnb_user, $cnb_plans;

        $active_currency = $this->get_active_currency( $cnb_user );
        $trial_days      = $this->get_trial_days( $cnb_plans );
        $sales_url       = ( new CnbUtils() )->get_support_url( 'contact/contact-sales/', 'upgrade-page', 'bigger-bundle' );
        ?>
        <form class="wp_domain_upgrade cnb-onb-plans-form" method="post">
            <?php
            // Two controls that both change what the prices say rather than what
            // you get, so they sit together above the cards. Everything in the row
            // below is something you can buy; nothing down there is a switch.
            ?>
            <div class="cnb-onb-plan-controls">
                <div class="cnb-onb-switch" role="group" aria-label="Billing period">
                    <?php
                    // The saving rides on the card it applies to, not on the
                    // switch: the switch picks a view, and a green badge on it
                    // made one of the two views look like the correct answer
                    // before the reader had seen either price.
                    ?>
                    <button type="button" class="cnb-onb-switch-option cnb-onb-term is-active"
                            data-cnb-term="yearly" aria-pressed="true">Pay yearly</button>
                    <button type="button" class="cnb-onb-switch-option cnb-onb-term"
                            data-cnb-term="monthly" aria-pressed="false">Pay monthly</button>
                </div>

                <?php if ( ! $active_currency ) { ?>
                    <?php
                    // The same control as the one beside it, because it answers
                    // the same kind of question. It replaces the sliding checkbox
                    // this page used to carry, which read as "switch something on"
                    // rather than "pick one of two", and left the reader working
                    // out which end of it was currently selected.
                    ?>
                    <div class="cnb-onb-switch" role="group" aria-label="Currency">
                        <button type="button" class="cnb-onb-switch-option cnb-onb-currency is-active"
                                data-cnb-currency="eur" aria-pressed="true">EUR</button>
                        <button type="button" class="cnb-onb-switch-option cnb-onb-currency"
                                data-cnb-currency="usd" aria-pressed="false">USD</button>
                    </div>
                <?php } ?>
            </div>

            <?php
            $this->render_currency_pane( 'eur', '€', $active_currency !== 'usd', $trial_days );
            $this->render_currency_pane( 'usd', '$', $active_currency === 'usd', $trial_days );
            ?>
        </form>

        <p class="cnb-onb-plans-foot">
            <?php if ( $trial_days > 0 ) : ?>
                The first <?php echo esc_html( $trial_days ) ?> days of a single-website plan are free.
            <?php endif; ?>
            A single-website plan covers <strong><?php echo esc_html( $domain->name ) ?></strong>; the
            bundle covers any <?php echo esc_html( self::BUNDLE_SEATS ) ?> websites in your account, and
            you can swap them whenever you like. VAT may apply. You can cancel at any time, and your
            buttons go back to your free plan rather than disappearing.
            Need 50 or 100 websites?
            <a href="<?php echo esc_url( $sales_url ) ?>" target="_blank" rel="noopener">Get in touch</a>.
        </p>
        <?php
    }

    /**
     * The PRO features that are easier shown than described.
     *
     * @return void
     */
    public function render_pro_features() {
        ?>
        <div class="cnb-onb-card">
            <h2>What PRO adds</h2>

            <div class="cnb-onb-feature">
                <h3>Show a different button when you're closed</h3>
                <p>Put the phone button up during opening hours and swap it for an email or
                    contact form button in the evening, so nobody rings a phone nobody is
                    answering. You set the days and times once.</p>
                <span class="cnb-onb-feature-shot">
                    <img src="<?php echo esc_url( plugins_url( 'resources/images/button-scheduler.png', CNB_PLUGINS_URL_BASE ) ); ?>"
                            alt="A weekly grid showing which buttons appear on which days and at which times."
                            loading="lazy"/>
                </span>
            </div>

            <div class="cnb-onb-feature">
                <h3>Start a WhatsApp chat on your own website</h3>
                <p>A chat window opens on your page with a message from you already in it. Your
                    visitor types a reply without leaving your website, and the conversation
                    carries on in WhatsApp as normal.</p>
                <span class="cnb-onb-feature-shot">
                    <img src="<?php echo esc_url( plugins_url( 'resources/images/whatsapp-modal.png', CNB_PLUGINS_URL_BASE ) ); ?>"
                            alt="A WhatsApp-style chat window open on a website, with a greeting already written."
                            loading="lazy"/>
                </span>
            </div>

            <div class="cnb-onb-feature">
                <h3>More than one way to reach you, without the clutter</h3>
                <p>A free plan gives you one button at a time. PRO gives you these four shapes,
                    each holding several ways to get in touch in the space of one button.</p>

                <div class="cnb-onb-shapes">
                    <?php foreach ( CnbOnboardingProButtons::get_button_types() as $type ) : ?>
                        <div class="cnb-onb-shape">
                            <h4><?php echo esc_html( $type['label'] ) ?></h4>
                            <p><?php echo esc_html( $type['blurb'] ) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php
                // The same strip the PRO upgrade page shows: four pictures in a
                // row, under the four descriptions rather than inside them, so
                // the shapes can be compared against each other at one glance.
                CnbOnboardingProButtons::render( '' );
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * The rest of PRO, in one line each.
     *
     * @return void
     */
    public function render_pro_extras() {
        ?>
        <div class="cnb-onb-card">
            <h2>And also</h2>
            <div class="cnb-onb-extras">
                <div class="cnb-onb-extra">
                    <h4>Live chat</h4>
                    <p>Answer questions yourself, in a chat window on your own page, while the
                        visitor is still on it. (In beta.)</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>A button that moves</h4>
                    <p>A gentle wiggle or pulse, so the button gets noticed without getting in
                        the way.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>A panel that slides in</h4>
                    <p>Put a booking form, your price list or a video behind a button, without
                        sending anyone to another page.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>Choose how your buttons look</h4>
                    <p>Pick a different icon for every button, or upload your own picture. A face
                        makes a contact button feel a lot less like a form.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>Finer control over where buttons show</h4>
                    <p>Show a button only on certain pages, or only to people who arrived from a
                        particular advert.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>Different buttons in different countries</h4>
                    <p>Show a local number, or a different way to get in touch, depending on
                        where the visitor is.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>Appear once someone scrolls</h4>
                    <p>Keep the top of your page clear and let the button arrive after they've
                        started reading.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>Works with Intercom</h4>
                    <p>If you already use Intercom, open its chat from one of our buttons so
                        everything matches.</p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * The questions that come before a card number does.
     *
     * @param $domain CnbDomain
     *
     * @return void
     */
    private function render_faq( $domain ) {
        global $cnb_plans;

        $cnb_utils   = new CnbUtils();
        $trial_days  = $this->get_trial_days( $cnb_plans );
        $support_url = $cnb_utils->get_support_url( 'contact/', 'upgrade-page', 'faq-contact' );
        ?>
        <div class="cnb-onb-card cnb-onb-why">
            <h2>Questions people ask us</h2>

            <?php if ( $trial_days > 0 ) : ?>
                <h3>Do I get charged during the free <?php echo esc_html( $trial_days ) ?> days?</h3>
                <p>No. You enter your card details at the start, nothing is taken for
                    <?php echo esc_html( $trial_days ) ?> days, and if you cancel before then you
                    are not charged at all.</p>
            <?php endif; ?>

            <h3>What happens if I cancel later?</h3>
            <p>Your buttons stay where they are and go back to what your free plan covers. Nothing
                is deleted, and nothing disappears off your website overnight.</p>

            <h3>Which website does this cover?</h3>
            <p>This upgrade applies to <strong><?php echo esc_html( $domain->name ) ?></strong>. If
                you have other websites, each one needs its own PRO plan, or you can put up to 20
                of them on one account with the bundle at the bottom of this page.</p>

            <h3>Do I need someone technical to set this up?</h3>
            <p>No. Everything is set up from this WordPress dashboard, or from your account on
                nowbuttons.com. There is nothing to install and no code to paste anywhere.</p>

            <h3>Can I switch between paying monthly and yearly?</h3>
            <p>Yes, from your billing settings, whenever you like.</p>

            <h3>I have a question that isn't here.</h3>
            <p><a href="<?php echo esc_url( $support_url ) ?>" target="_blank" rel="noopener">Ask us</a>
                — a real person reads it.</p>
        </div>
        <?php
    }

    /**
     * One row of the comparison table.
     *
     * The labels carry a plain-language line underneath rather than a hover
     * tooltip: the old tooltips were invisible on a phone, which is where a
     * fair share of this audience reads their dashboard, and half of them
     * explained the feature name rather than the feature.
     *
     * @param string $label
     * @param string $note  plain-language explanation, or '' when the label says it all
     * @param bool   $in_free
     *
     * @return void
     */
    private function render_compare_row( $label, $note, $in_free ) {
        ?>
        <tr<?php echo $in_free ? ' class="cnb-starter"' : '' ?>>
            <th>
                <?php echo esc_html( $label ) ?>
                <?php if ( $note !== '' ) : ?>
                    <span class="cnb-onb-table-note"><?php echo esc_html( $note ) ?></span>
                <?php endif; ?>
            </th>
            <td class="cnb-starter"><?php echo $in_free // phpcs:ignore WordPress.Security
                ? '<span class="cnb-onb-check-yes">&#10003;</span>'
                : '<span class="cnb-onb-check-no">&#10007;</span>' ?></td>
            <td><span class="cnb-onb-check-yes">&#10003;</span></td>
        </tr>
        <?php
    }

    /**
     * @param string $label
     * @param bool   $starter_only Whether every row in the section is one the free
     *                             plan already covers, in which case the heading is
     *                             hidden with them rather than left over an empty gap.
     *
     * @return void
     */
    private function render_compare_section( $label, $starter_only = false ) {
        ?>
        <tr class="cnb-onb-table-section<?php echo $starter_only ? ' cnb-starter' : '' ?>">
            <th colspan="3"><?php echo esc_html( $label ) ?></th>
        </tr>
        <?php
    }

    public function render_pro_feature_comparison() {
        ?>
        <div class="cnb-onb-table-wrap">
            <table class="cnb-onb-table">
                <thead>
                <tr>
                    <th></th>
                    <th class="cnb-starter">
                        <span class="cnb-onb-table-plan">Free</span>
                        <span class="cnb-onb-table-plan-note">what you have now</span>
                    </th>
                    <th>
                        <span class="cnb-onb-table-plan">PRO</span>
                        <span class="cnb-onb-table-plan-note">this page</span>
                    </th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <th>Buttons you can make
                        <span class="cnb-onb-table-note">Different buttons for different pages.</span>
                    </th>
                    <td class="value cnb-starter">5</td>
                    <td class="value">100</td>
                </tr>
                <tr>
                    <th>Buttons on one page at the same time</th>
                    <td class="value cnb-starter">1</td>
                    <td class="value">Up to 8</td>
                </tr>

                <?php
                $this->render_compare_section( 'Button shapes' );
                $this->render_compare_row( 'A single button', '', true );
                $this->render_compare_row( 'Buttonbar with one option', 'A bar along the top or bottom of the page.', true );
                $this->render_compare_row( 'Buttonbar with up to five options', '', false );
                $this->render_compare_row( 'Multibutton', 'One corner button that opens into a labelled list.', false );
                $this->render_compare_row( 'Button Dots', 'A row of round icon buttons, in any corner or edge.', false );
                $this->render_compare_row( 'Button Flower', 'One corner button that opens into a fan of round buttons.', false );

                $this->render_compare_section( 'How they look' );
                $this->render_compare_row( 'Change the icon on a button', '', false );
                $this->render_compare_row( 'Use your own photo or image', '', false );
                $this->render_compare_row( 'Animate the button', 'A wiggle or pulse to draw the eye.', false );

                $this->render_compare_section( 'Ways people can reach you' );
                $this->render_compare_row( 'Phone, text and email', '', true );
                $this->render_compare_row( 'WhatsApp, Messenger, Telegram, Signal, Viber, WeChat and Line', 'Opens the app on the visitor\'s phone.', true );
                $this->render_compare_row( 'Directions to your address', 'Opens Google Maps or Apple Maps.', true );
                $this->render_compare_row( 'A link to any page', 'Your booking page, your menu, a form.', true );
                $this->render_compare_row( 'Jump to a spot on the page', 'A back-to-top button, for instance.', true );
                $this->render_compare_row( 'WhatsApp chat window on your site', 'The conversation starts on your page and moves to WhatsApp.', false );
                $this->render_compare_row( 'Live chat', 'Answer visitors yourself while they are on your page. In beta.', false );
                $this->render_compare_row( 'A panel that slides in', 'Put a form, a price list or a video behind a button.', false );
                $this->render_compare_row( 'Tally contact form', 'Drop a Tally form into that sliding panel with just its ID.', false );
                $this->render_compare_row( 'Intercom chat', 'Open the Intercom window you already use from one of our buttons.', false );
                $this->render_compare_row( 'Appointment booking', 'Coming soon.', false );

                $this->render_compare_section( 'When and where buttons appear' );
                $this->render_compare_row( 'Choose which pages show a button', 'By address, or part of one.', true );
                $this->render_compare_row( 'Opening hours', 'Show a different button when you are closed.', false );
                $this->render_compare_row( 'Appear after scrolling', '', false );
                $this->render_compare_row( 'Match trickier page addresses', 'Includes people arriving from a particular advert.', false );
                $this->render_compare_row( 'Different buttons per country', '', false );

                $this->render_compare_section( 'Included either way', true );
                $this->render_compare_row( 'Works on phones and computers', '', true );
                $this->render_compare_row( 'See the button while you build it', '', true );
                $this->render_compare_row( 'Click tracking in Google Analytics', '', true );
                $this->render_compare_row( 'Google Ads conversion tracking', '', true );
                ?>
                </tbody>
            </table>
        </div>
        <p class="cnb-onb-table-reveal">
            <a class="cnbShowStarterFeatures" onclick="cnbShowStarterFeatures()">Also show what your free plan already covers</a>
        </p>
        <?php
    }

    /**
     * @param $plans CnbPlan[]
     * @param $name string
     *
     * @return CnbPlan|null
     */
    private function get_plan( $plans, $name ) {
        if ( ! is_array( $plans ) ) {
            return null;
        }
        foreach ( $plans as $plan ) {
            if ( $plan->nickname === $name ) {
                return $plan;
            }
        }

        return null;
    }
}
