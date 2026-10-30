<?php

namespace cnb\admin\legacy;

// don't load directly
defined( 'ABSPATH' ) || die( '-1' );

use cnb\admin\onboarding\CnbOnboardingActions;
use cnb\admin\onboarding\CnbOnboardingProButtons;
use cnb\CnbHeaderNotices;
use cnb\utils\CnbUtils;

class CnbLegacyUpgrade {

    function header() {
        echo 'Get a free account';
    }

    private function render_signup_form() {
        ?>
        <div class="cnb-onb-signup">
            <?php echo CnbHeaderNotices::cnb_settings_email_activation_input(); // phpcs:ignore WordPress.Security ?>
        </div>
        <?php
    }

    /**
     * The "I already have an account" path, collapsed by default.
     *
     * Signing in and signing up are the same action here: the email box above
     * sends a link either way, and an address we already know connects this site
     * to that account instead of making a second one. So this says so in two
     * lines and points back up at the form, rather than opening a different one.
     */
    private function render_existing_account() {
        ?>
        <details class="cnb-onb-existing">
            <summary>Already have a NowButtons account?</summary>
            <div class="cnb-onb-existing-body">
                <h3>Already have a NowButtons account?</h3>
                <p>Use the same box above. Enter the email address your account is on and we send
                    you a link that connects this website to it. No second account, and nothing to
                    copy across by hand.</p>
            </div>
        </details>
        <?php
    }

    /**
     * One row of the comparison table.
     *
     * @param string $label
     * @param bool   $free_now     Already available without an account (legacy/free)?
     * @param bool   $with_account Available with a free Starter account?
     */
    private function render_compare_row( $label, $free_now, $with_account ) {
        ?>
        <tr>
            <th><?php echo esc_html( $label ) ?></th>
            <td><?php echo $free_now ? '<span class="cnb-onb-check-yes">&#10003;</span>' : '<span class="cnb-onb-check-no">&#10007;</span>' // phpcs:ignore WordPress.Security ?></td>
            <td><?php echo $with_account ? '<span class="cnb-onb-check-yes">&#10003;</span>' : '<span class="cnb-onb-check-no">&#10007;</span>' // phpcs:ignore WordPress.Security ?></td>
        </tr>
        <?php
    }

    private function feature_comparison_free_promobox() {
        ?>
        <div class="cnb-onb-card cnb-onb-hero">
            <h2><?php esc_html_e( 'Give your customers more options to contact you', 'call-now-button' ) ?></h2>
            <p><?php esc_html_e( 'Right now your visitors can call you, and that\'s it. A free NowButtons account adds up to 5 buttons and all the channels below.', 'call-now-button' ) ?></p>

            <?php CnbOnboardingActions::render_grouped_grid(); ?>

            <?php $this->render_signup_form(); ?>

            <div class="cnb-onb-signup-foot">
                <?php $this->render_existing_account(); ?>
            </div>
        </div>

        <div class="cnb-onb-card cnb-onb-compare">
            <h2>What changes when you connect</h2>
            <p class="cnb-onb-compare-intro">Only the rows that actually differ. Everything you have
                today keeps working exactly as it does now.</p>
            <div class="cnb-onb-table-wrap">
                <table class="cnb-onb-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th><span class="cnb-onb-table-plan">No account</span><span class="cnb-onb-table-plan-note">what you have now</span></th>
                            <th><span class="cnb-onb-table-plan">Free account</span><span class="cnb-onb-table-plan-note">no card needed</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th>Ways people can reach you</th>
                            <td>Phone call only</td>
                            <td>14, including WhatsApp, text and email</td>
                        </tr>
                        <tr>
                            <th>Buttons on your site</th>
                            <td>1</td>
                            <td>5</td>
                        </tr>
                        <tr>
                            <th>Control over where your button shows up</th>
                            <td>Filter by ID</td>
                            <td>Detailed display rules</td>
                        </tr>
                        <?php
                        $this->render_compare_row( 'Live preview when creating your buttons', false, true );
                        $this->render_compare_row( 'Manage your buttons from your phone or any computer', false, true );
                        $this->render_compare_row( 'Keep your buttons if you leave WordPress', false, true );
                        ?>
                    </tbody>
                </table>
            </div>
            <p class="cnb-onb-compare-foot">Both include: the button on mobile and desktop, click
                tracking in Google Analytics, and Google Ads conversion tracking.</p>
        </div>

        <div class="cnb-onb-card cnb-onb-pro">
            <p class="cnb-onb-section-label cnb-onb-section-label--muted">PRO</p>
            <h2>There's more when you're ready.</h2>
            <p class="cnb-onb-pro-intro">Everything above is free. PRO is the paid plan, for when you
                outgrow it. A year of it costs less than a coffee a month, and one new customer pays
                for years of it.</p>

            <div class="cnb-onb-pro-groups">
                <div class="cnb-onb-pro-group">
                    <h4>More buttons</h4>
                    <p>Multiple buttons on a page &middot; Up to 200 buttons &middot; Four more button
                        types, shown below</p>
                </div>
                <div class="cnb-onb-pro-group">
                    <h4>Live Chat, Scheduling &amp; Geo rules</h4>
                    <p>A WhatsApp chat window on your site &middot; Live chat (beta)
                        &middot; Show the button only during your opening hours &middot; Show different
                        buttons in different countries</p>
                </div>
                <div class="cnb-onb-pro-group">
                    <h4>Make it yours</h4>
                    <p>Pick your own icons or upload an image &middot; Movement to catch the eye
                        &middot; Have the button appear once someone scrolls down</p>
                </div>
                <div class="cnb-onb-pro-group">
                    <h4>Go further</h4>
                    <p>A panel that slides in with your own text, a form, a video, a map or a booking page.</p>
                </div>
            </div>

            <?php CnbOnboardingProButtons::render(); ?>
        </div>
        <?php
    }

    function upgrade_faq() {
        $cnb_utils   = new CnbUtils();
        $pricing_url = $cnb_utils->get_website_url( 'pricing/', 'legacy-upgrade', 'pro-pricing' );
        $app_url     = $cnb_utils->get_app_url( '', 'legacy-upgrade', 'web-app' );
        ?>
        <div class="cnb-onb-card cnb-onb-why">
            <h2>Questions people ask us</h2>

            <h3>Will my call button stop working if I don't sign up?</h3>
            <p>No. Your call button keeps working exactly as it does today, for as long as you keep the
                plugin installed. An account only adds things; it takes nothing away.</p>

            <h3>What happens to my button and my number when I connect?</h3>
            <p>We copy your current settings (your phone number, colour and position) into your new
                account, so your button carries on looking and working the same. You can change or undo
                anything afterwards.</p>

            <h3>Is a NowButtons account really free?</h3>
            <p>Yes. Everything on this page is free, with no card needed and no trial that runs out.
                There's a paid PRO plan as well, for larger needs, and a year of that costs less than
                a coffee a month.</p>

            <h3>What's included in PRO?</h3>
            <p>Opening-hours scheduling, one button that opens into several, animations, the WhatsApp
                chat window and more. See the full list and the prices at <a
                        href="<?php echo esc_url( $pricing_url ) ?>" target="_blank" rel="noopener">nowbuttons.com/pricing</a>.</p>

            <h3>Why do I have to sign up for <?php echo esc_html( CNB_CLOUD_NAME ); ?>?</h3>
            <p>NowButtons is a cloud service, so it isn't tied to WordPress. Once you sign up you can
                manage your buttons from here or from the web app at <a
                        href="<?php echo esc_url( $app_url ) ?>" target="_blank" rel="noopener">app.nowbuttons.com</a>,
                including from your phone. And if you ever move to a different platform, your buttons
                move with you.</p>
        </div>

        <div class="cnb-onb-card cnb-onb-hero">
            <h2>Ready to unlock the rest?</h2>
            <p>Create your free account and get everything above.</p>

            <?php $this->render_signup_form(); ?>
        </div>
        <?php
    }

    public function render() {
        do_action( 'cnb_init', __METHOD__ );
        wp_enqueue_script( CNB_SLUG . '-settings' );
        wp_enqueue_script( CNB_SLUG . '-premium-activation' );

        add_action( 'cnb_header_name', array( $this, 'header' ) );
        do_action( 'cnb_header' );
        ?>

        <div class="cnb-onboarding">
            <?php
            $this->feature_comparison_free_promobox();
            $this->upgrade_faq();
            ?>
        </div>

        <?php
        do_action( 'cnb_footer' );
        do_action( 'cnb_finish' );
    }
}
