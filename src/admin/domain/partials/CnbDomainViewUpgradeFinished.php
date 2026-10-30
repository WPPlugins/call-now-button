<?php

namespace cnb\admin\domain;

// don't load directly
defined( 'ABSPATH' ) || die( '-1' );

use cnb\notices\CnbAdminNotices;
use cnb\notices\CnbNotice;
use cnb\utils\CnbUtils;

/**
 * What the reader sees the moment Stripe sends them back.
 *
 * Same cards and same voice as the upgrade page they just came from
 * (CnbDomainViewUpgradeOverview), because it is the same page and the same
 * person. The one job here is to say the payment worked and hand them the
 * two or three things worth doing next, rather than list the features they
 * have already read about and decided to pay for.
 */
class CnbDomainViewUpgradeFinished {

    /**
     * @return string
     */
    private function get_settings_url() {
        return add_query_arg( array( 'page' => 'call-now-button-settings' ), admin_url( 'admin.php' ) );
    }

    /**
     * @return string
     */
    private function get_button_overview_url() {
        return add_query_arg( array( 'page' => 'call-now-button' ), admin_url( 'admin.php' ) );
    }

    /**
     * @return string
     */
    private function get_templates_url() {
        return add_query_arg( array( 'page' => 'call-now-button-templates' ), admin_url( 'admin.php' ) );
    }

    /**
     * A tick, borrowed from the getting-started screen: the icon font has no
     * tick ligature, and .cnb-onb-hero-icon is already set up to carry an SVG.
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
     * The three things worth doing next, and a shortcut past all three.
     *
     * A template is the fastest way to see what was just paid for, so it gets
     * a card of its own rather than a line under the buttons.
     *
     * @return void
     */
    private function render_lets_go() {
        $templates_link = $this->get_templates_url();
        ?>
        <div class="cnb-onb-card">
            <h2>What now?</h2>
            <div class="cnb-onb-steps">
                <div class="cnb-onb-step">
                    <h3>Build a button</h3>
                    <p><a class="button button-primary" href="<?php echo esc_url( $this->get_button_overview_url() ) ?>">My buttons</a></p>
                </div>
                <div class="cnb-onb-step">
                    <h3>Check your settings</h3>
                    <p><a class="button" href="<?php echo esc_url( $this->get_settings_url() ) ?>">Open settings</a></p>
                </div>
                <div class="cnb-onb-step">
                    <h3>Invoices and billing</h3>
                    <p><a class="button" href="#" onclick="return cnb_goto_billing_portal()">View invoices</a></p>
                </div>
            </div>
        </div>

        <div class="cnb-onb-card">
            <h2>Or start from a ready-made one</h2>
            <p>Pick one of these, put your own phone number and details in, and you have a PRO
                button on your site in a couple of minutes.</p>
            <ul class="cnb-onb-pro-buttons-grid cnb-onb-templates-grid">
                <li>
                    <a class="cnb-onb-pro-button-shot" href="<?php echo esc_url( $templates_link ) ?>">
                        <img src="<?php echo esc_url( plugins_url( 'resources/images/templates/5-noicon-buttonbar-template.png', CNB_PLUGINS_URL_BASE ) ) ?>"
                                alt="A bar across the bottom of the page holding five ways to get in touch." loading="lazy"/>
                    </a>
                    <span class="cnb-onb-pro-button-label">A bar along the bottom</span>
                </li>
                <li>
                    <a class="cnb-onb-pro-button-shot" href="<?php echo esc_url( $templates_link ) ?>">
                        <img src="<?php echo esc_url( plugins_url( 'resources/images/templates/multibutton-3-template.png', CNB_PLUGINS_URL_BASE ) ) ?>"
                                alt="One corner button that opens into three ways to get in touch." loading="lazy"/>
                    </a>
                    <span class="cnb-onb-pro-button-label">One button, three options</span>
                </li>
                <li>
                    <a class="cnb-onb-pro-button-shot" href="<?php echo esc_url( $templates_link ) ?>">
                        <img src="<?php echo esc_url( plugins_url( 'resources/images/templates/wa_chat-template.png', CNB_PLUGINS_URL_BASE ) ) ?>"
                                alt="A WhatsApp chat window opening on the page." loading="lazy"/>
                    </a>
                    <span class="cnb-onb-pro-button-label">A WhatsApp chat</span>
                </li>
            </ul>
            <p class="cnb-onb-pro-link">
                <a href="<?php echo esc_url( $templates_link ) ?>">See all the ready-made buttons</a>
            </p>
        </div>
        <?php
    }

    /**
     * @param $domain CnbDomain
     * @param $notice CnbNotice
     *
     * @return void
     */
    function render( $domain, $notice = null ) {

        // Reached without a notice, which happens on a direct visit rather than on
        // the redirect back from checkout. Nothing has just happened, so this only
        // says where the website stands.
        if ( ! $notice ) {
            ?>
            <div class="cnb-onboarding cnb-onboarding--upgrade">
                <div class="cnb-onb-card cnb-onb-hero">
                    <?php if ( $domain->type === 'PRO' ) : ?>
                        <?php $this->render_tick_icon(); ?>
                        <h2><?php echo esc_html( $domain->name ) ?> is already on PRO</h2>
                        <p>Every PRO feature is switched on for this website. There is nothing
                            left to do here.</p>
                        <p><a class="button button-primary" href="<?php echo esc_url( $this->get_button_overview_url() ) ?>">My buttons</a></p>
                    <?php else : ?>
                        <h2><?php echo esc_html( $domain->name ) ?> is on the
                            <?php echo esc_html( $domain->type ) ?> plan</h2>
                        <p>Nothing has changed on this website.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php

            return;
        }

        wp_enqueue_script( CNB_SLUG . '-confetti' );
        wp_add_inline_script( CNB_SLUG . '-confetti', 'jQuery(function () { cnb_confetti(); });' );
        wp_enqueue_script( CNB_SLUG . '-settings' );

        $cnb_utils = new CnbUtils();
        // The page below already celebrates the upgrade, so a success notice would
        // only repeat it. A warning (the checkout session could not be read) still
        // needs saying.
        if ( $notice->type !== 'success' ) {
            CnbAdminNotices::get_instance()->renderNotice( $notice );
        }
        ?>
        <div class="cnb-onboarding cnb-onboarding--upgrade">
            <div class="cnb-onb-card cnb-onb-hero">
                <?php $this->render_tick_icon(); ?>
                <h1>That's PRO switched on for <?php echo esc_html( $domain->name ) ?></h1>
                <p>Your payment went through and every PRO feature has been enabled on your website
                    right now: scheduling, the WhatsApp chat window, your own icons, and
                    the rest. Your existing buttons carry on exactly as they were.</p>
            </div>

            <?php $this->render_lets_go(); ?>

            <div class="cnb-onb-card cnb-onb-why">
                <h2>Stuck on something?</h2>
                <p>Our <a target="_blank" rel="noopener"
                            href="<?php echo esc_url( $cnb_utils->get_support_url( 'wordpress/', 'upgrade-success-page', 'help-center' ) ); ?>">help
                        centre</a> walks through each feature step by step. Or email
                    <a href="mailto:hello@nowbuttons.com">hello@nowbuttons.com</a> and a real
                    person will answer.</p>
            </div>
        </div>
        <?php
    }
}
