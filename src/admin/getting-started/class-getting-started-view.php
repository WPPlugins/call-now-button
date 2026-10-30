<?php

namespace cnb\admin\gettingstarted;

// don't load directly
defined( 'ABSPATH' ) || die( '-1' );

use cnb\admin\onboarding\CnbOnboardingActions;
use cnb\CnbHeaderNotices;
use cnb\utils\CnbUtils;

/**
 * The two post-install screens.
 *
 * Screen 1 puts the call button on the site: all it needs is a phone number.
 * Screen 2 makes the case for a free NowButtons account, which is what unlocks
 * every other way of being contacted. They are sequential, but only the first
 * one is setup; the second is an offer, and the screens are styled that way
 * rather than as a wizard whose second step looks compulsory.
 */
class GettingStartedView {

    const LAST_STEP = 2;

    /**
     * The plugin's own settings screen, where the full set of button options lives.
     *
     * @return string
     */
    private function settings_url() {
        return add_query_arg( array( 'page' => CNB_SLUG ), admin_url( 'admin.php' ) );
    }

    /**
     * A tab of the legacy button's own edit screen, for the quick links under the
     * celebration on screen 2.
     *
     * This URL carries no button id, which is what the legacy editor expects and the
     * cloud editor does not. Only ever use it from the celebration, which
     * render_step_account() shows in legacy mode only.
     *
     * @param string $tab basic_options or extra_options
     *
     * @return string
     */
    private function button_tab_url( $tab ) {
        return add_query_arg(
            array(
                'page'   => CNB_SLUG,
                'action' => 'edit',
                'tab'    => $tab,
            ),
            admin_url( 'admin.php' )
        );
    }

    /**
     * The free-account page, where the extra contact options are explained and
     * unlocked.
     *
     * @return string
     */
    private function upgrade_url() {
        return add_query_arg( array( 'page' => CNB_SLUG . '-upgrade' ), admin_url( 'admin.php' ) );
    }

    /**
     * The plugin-wide settings screen (tracking, size, stacking order).
     *
     * @return string
     */
    private function plugin_settings_url() {
        return add_query_arg( array( 'page' => CNB_SLUG . '-settings' ), admin_url( 'admin.php' ) );
    }

    /**
     * One of the two screens.
     *
     * @param int $step
     *
     * @return string
     */
    private function step_url( $step ) {
        return add_query_arg(
            array(
                'page' => CNB_SLUG . '-getting-started',
                'step' => $step,
            ),
            admin_url( 'index.php' )
        );
    }

    /**
     * Which screen to render. Anything unrecognised falls back to the first one,
     * so a hand-edited or stale URL can't land on a blank page.
     *
     * @return int
     */
    private function current_step() {
        $step = (int) ( new CnbUtils() )->get_query_val( 'step', 1 );

        return ( $step >= 1 && $step <= self::LAST_STEP ) ? $step : 1;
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
            <summary><?php esc_html_e( 'Already have a NowButtons account?', 'call-now-button' ) ?></summary>
            <div class="cnb-onb-existing-body">
                <h3><?php esc_html_e( 'Already have a NowButtons account?', 'call-now-button' ) ?></h3>
                <p><?php esc_html_e( 'Use the same box above. Enter the email address your account is on and we send you a link that connects this website to it. No second account, and nothing to copy across by hand.', 'call-now-button' ) ?></p>
            </div>
        </details>
        <?php
    }

    /**
     * Country calling codes by ISO country, for the countries the hint and the
     * number formatting below know about.
     *
     * @return array<string, string>
     */
    private static function calling_codes() {
        return array(
            'US' => '1',
            'CA' => '1',
            'GB' => '44',
            'IE' => '353',
            'AU' => '61',
            'NZ' => '64',
            'ZA' => '27',
            'IN' => '91',
            'NL' => '31',
            'BE' => '32',
            'LU' => '352',
            'DE' => '49',
            'AT' => '43',
            'CH' => '41',
            'FR' => '33',
            'ES' => '34',
            'PT' => '351',
            'IT' => '39',
            'DK' => '45',
            'SE' => '46',
            'NO' => '47',
            'FI' => '358',
            'PL' => '48',
            'CZ' => '420',
            'GR' => '30',
            'TR' => '90',
            'BR' => '55',
            'MX' => '52',
            'AR' => '54',
        );
    }

    /**
     * The country calling code for the site's own language, so the placeholder
     * and the hint under the number field use this site's country as their
     * example rather than the US.
     *
     * Only the example changes: the number is saved exactly as typed. Locales
     * without a country (or with one not listed here) fall back to the generic
     * "+1, +44, +31" hint.
     *
     * @return string|null The code including its "+", or null if unknown.
     */
    private function site_calling_code() {
        $codes = self::calling_codes();

        if ( ! preg_match( '/^[a-z]{2,3}_([A-Z]{2})/', get_locale(), $matches ) ) {
            return null;
        }

        return isset( $codes[ $matches[1] ] ) ? '+' . $codes[ $matches[1] ] : null;
    }

    /**
     * The saved number, made easy to read back. Shown on the screens that
     * confirm which number the button calls, where a typo has to be spotted.
     *
     * A number someone typed with their own spacing is shown as they typed it.
     * A run of digits with a country code we know is split after the code and
     * then into groups of three, the last group taking a stray single digit.
     * That isn't each country's own national format, but it is enough to read
     * a number back digit by digit. Anything else is shown as saved.
     * Display only: the stored value is never changed.
     *
     * @param string $number
     *
     * @return string
     */
    private function format_number_for_display( $number ) {
        if ( ! preg_match( '/^\+(\d{7,15})$/', $number, $matches ) ) {
            return $number;
        }

        $digits = $matches[1];
        $known  = array_unique( array_values( self::calling_codes() ) );
        $code   = null;
        for ( $length = 3; $length >= 1; $length-- ) {
            if ( in_array( substr( $digits, 0, $length ), $known, true ) ) {
                $code = substr( $digits, 0, $length );
                break;
            }
        }
        if ( $code === null ) {
            return $number;
        }

        $groups = str_split( substr( $digits, strlen( $code ) ), 3 );
        $count  = count( $groups );
        if ( $count > 1 && strlen( $groups[ $count - 1 ] ) === 1 ) {
            $groups[ $count - 2 ] .= array_pop( $groups );
        }

        return '+' . $code . ' ' . implode( ' ', $groups );
    }

    /**
     * A phone with a website on it and the call button in its corner: what the
     * form below is about to add, so people see the result before they commit.
     * Purely illustrative, so it is hidden from screen readers; the caption
     * carries what it shows.
     *
     * @param bool $is_live
     */
    private function render_phone_preview( $is_live ) {
        ?>
        <figure class="cnb-onb-preview">
            <div class="cnb-onb-preview-phone" aria-hidden="true">
                <span class="cnb-onb-preview-line cnb-onb-preview-line--title"></span>
                <span class="cnb-onb-preview-block"></span>
                <span class="cnb-onb-preview-line"></span>
                <span class="cnb-onb-preview-line"></span>
                <span class="cnb-onb-preview-line cnb-onb-preview-line--short"></span>
                <span class="cnb-onb-preview-block cnb-onb-preview-block--small"></span>
                <span class="cnb-onb-preview-line"></span>
                <span class="cnb-onb-preview-line cnb-onb-preview-line--short"></span>
                <span class="cnb-onb-preview-button cnb-font-icon"><i>call</i></span>
            </div>
            <figcaption>
                <?php
                if ( $is_live ) {
                    esc_html_e( 'Live on your website now', 'call-now-button' );
                } else {
                    esc_html_e( 'What visitors on a phone will see', 'call-now-button' );
                }
                ?>
            </figcaption>
        </figure>
        <?php
    }

    /**
     * Screen 1: the call button itself.
     *
     * A call button needs exactly one thing, a phone number, so the screen that
     * says "set your number" takes it here, rather than sending people off to the
     * settings screen.
     *
     * Activating the plugin changes nothing on the site, and people who have just
     * clicked "Activate" want to know two things: did it work, and what happens
     * now. The bar above the card answers the first, the label and the preview
     * answer the second.
     *
     * The form posts to options.php like the full settings form does, so it goes
     * through the same register_setting() validation. Only the two fields it owns
     * are submitted; CnbSettingsController::validate_options() merges those over the
     * stored options, so nothing else is touched. The referer is pointed at screen
     * 2, so that is where options.php sends them once it has saved.
     *
     * Skipping goes to the button editor rather than to screen 2: someone who
     * isn't ready to add a number is not ready to be offered an account either.
     */
    private function render_step_button( $cnb_options ) {
        $number       = isset( $cnb_options['number'] ) ? $cnb_options['number'] : '';
        $is_live      = $number !== '' && isset( $cnb_options['active'] ) && $cnb_options['active'] == 1;
        $cnb_utils    = new CnbUtils();
        $help_url     = $cnb_utils->get_support_url(
            'wordpress-free/basics/phone-number/',
            'getting-started',
            'phone-number',
            'legacy'
        );
        $calling_code = $this->site_calling_code();
        $placeholder  = $calling_code && $calling_code !== '+1' ? $calling_code . ' 123 456 789' : '+1 555 123 4567';
        ?>
        <?php if ( ! $is_live ) : ?>
            <div class="cnb-onb-done cnb-onb-installed">
                <span class="cnb-onb-done-mark" aria-hidden="true">&#10003;</span>
                <p>
                    <strong><?php esc_html_e( 'Call Now Button is installed and active.', 'call-now-button' ) ?></strong>
                    <?php esc_html_e( 'Nothing on your website has changed yet. Visitors won\'t see anything until you add your number.', 'call-now-button' ) ?>
                </p>
            </div>
        <?php endif; ?>

        <div class="cnb-onb-card cnb-onb-start">
            <div class="cnb-onb-start-main">
                <?php if ( $is_live ) : ?>
                    <h1><?php esc_html_e( 'Your call button is up', 'call-now-button' ) ?></h1>
                    <p><?php esc_html_e( 'Anyone visiting your website on a phone can now reach you in one tap.', 'call-now-button' ) ?></p>
                <?php else : ?>
                    <span class="cnb-onb-section-label"><?php esc_html_e( 'One step · about 30 seconds', 'call-now-button' ) ?></span>
                    <h1><?php esc_html_e( 'Add a call button to your website', 'call-now-button' ) ?></h1>
                    <p><?php esc_html_e( 'Enter the number you want customers to call. We\'ll add a tap-to-call button to the corner of your website, so anyone on a phone can reach you in one tap.', 'call-now-button' ) ?></p>
                <?php endif; ?>

                <div class="cnb-onb-number">
                    <?php if ( $is_live ) : ?>
                        <p class="cnb-onb-number-live">
                            <span class="cnb-onb-number-live-mark">&#10003;</span>
                            <?php
                            printf(
                                /* translators: %s: the phone number the call button calls */
                                esc_html__( 'Your call button is live, calling %s.', 'call-now-button' ),
                                '<strong>' . esc_html( $this->format_number_for_display( $number ) ) . '</strong>'
                            );
                            ?>
                        </p>
                        <p class="cnb-onb-number-live-sub">
                            <a href="<?php echo esc_url( $this->settings_url() ) ?>"><?php esc_html_e( 'Change the number or how it looks', 'call-now-button' ) ?></a>
                        </p>
                        <p class="cnb-onb-number-next">
                            <a class="button button-primary" href="<?php echo esc_url( $this->upgrade_url() ) ?>"><?php esc_html_e( 'Enable more contact options', 'call-now-button' ) ?></a>
                        </p>
                    <?php else : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ) ?>" class="cnb-onb-number-form">
                            <input type="hidden" name="option_page" value="cnb_options"/>
                            <input type="hidden" name="action" value="update"/>
                            <?php wp_nonce_field( 'cnb_options-options', '_wpnonce', false ); ?>
                            <input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( $this->step_url( 2 ) ) ?>"/>
                            <input type="hidden" name="cnb[active]" value="1"/>

                            <label for="cnb-onb-number"><?php esc_html_e( 'Your phone number', 'call-now-button' ) ?></label>
                            <input type="tel" id="cnb-onb-number" name="cnb[number]" required="required"
                                    autocomplete="tel" placeholder="<?php echo esc_attr( $placeholder ) ?>"
                                    aria-describedby="cnb-onb-number-help cnb-onb-number-note"
                                    value="<?php echo esc_attr( $number ) ?>"/>
                            <?php submit_button( __( 'Add my call button', 'call-now-button' ), 'primary', 'cnb-onb-number-submit', false ); ?>

                            <p class="cnb-onb-number-help" id="cnb-onb-number-help">
                                <?php
                                if ( $calling_code ) {
                                    printf(
                                        /* translators: %s: a country calling code, e.g. +31 */
                                        esc_html__( 'Start with your country code, like %s, so the button also works for visitors from abroad.', 'call-now-button' ),
                                        esc_html( $calling_code )
                                    );
                                } else {
                                    esc_html_e( 'Start with your country code (+1, +44, +31…) so the button also works for visitors from abroad.', 'call-now-button' );
                                }
                                ?>
                                <a href="<?php echo esc_url( $help_url ) ?>" target="_blank" rel="noopener"><?php esc_html_e( 'More about phone numbers', 'call-now-button' ) ?></a>.
                            </p>
                            <p class="cnb-onb-number-help" id="cnb-onb-number-note">
                                <?php esc_html_e( 'Visitors who tap the button will see this number on their phone. You can change the color, position and when it shows at any time.', 'call-now-button' ) ?>
                            </p>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if ( ! $is_live ) : ?>
                    <p class="cnb-onb-start-skip">
                        <a href="<?php echo esc_url( $this->settings_url() ) ?>"><?php esc_html_e( 'Skip for now, I\'ll set it up later', 'call-now-button' ) ?></a>
                        <span><?php esc_html_e( 'You\'ll find it under Call Now Button in the menu.', 'call-now-button' ) ?></span>
                    </p>
                <?php endif; ?>
            </div>

            <?php $this->render_phone_preview( $is_live ); ?>
        </div>
        <?php
    }

    /**
     * The phone icon at the top of the celebration card, from the plugin's own
     * icon font, so it matches the call button now on their site.
     */
    private function render_call_button() {
        ?>
        <div class="cnb-onb-hero-icon cnb-onb-hero-icon--celebrate cnb-font-icon">
            <i>call</i>
        </div>
        <?php
    }

    /**
     * Confetti, once, on arrival from screen 1.
     *
     * options.php appends settings-updated=true when it sends them here after
     * saving, so a reload or a later visit to this screen stays quiet.
     * cnb_confetti() itself skips anyone who has asked for reduced motion.
     */
    private function enqueue_confetti() {
        if ( ( new CnbUtils() )->get_query_val( 'settings-updated', '' ) !== 'true' ) {
            return;
        }

        wp_enqueue_script( CNB_SLUG . '-confetti' );
        wp_add_inline_script( CNB_SLUG . '-confetti', 'jQuery(function () { cnb_confetti(); });' );
    }

    /**
     * The first milestone: a working call button on their site.
     *
     * It gets the top of the screen and the page's h1, rather than a one-line
     * notice above an offer, because this is the thing they came to do. The
     * quick links under it go straight to the tab that holds each setting, so
     * "what next?" has an answer that doesn't involve an account.
     *
     * @param string $number The phone number the button calls.
     */
    private function render_celebration( $number ) {
        $links = array(
            array(
                'icon'  => 'dashicons-tag',
                'title' => __( 'Add a label', 'call-now-button' ),
                'text'  => __( 'Show text like "Call us" next to the button.', 'call-now-button' ),
                'url'   => $this->button_tab_url( 'basic_options' ),
            ),
            array(
                'icon'  => 'dashicons-art',
                'title' => __( 'Placement & colors', 'call-now-button' ),
                'text'  => __( 'Move it, recolor it, or make it a full-width bar.', 'call-now-button' ),
                'url'   => $this->button_tab_url( 'extra_options' ),
            ),
            array(
                'icon'  => 'dashicons-admin-generic',
                'title' => __( 'Tracking & size', 'call-now-button' ),
                'text'  => __( 'Count clicks in Google Analytics and set the button size.', 'call-now-button' ),
                'url'   => $this->plugin_settings_url(),
            ),
        );
        ?>
        <div class="cnb-onb-card cnb-onb-hero cnb-onb-celebrate">
            <?php $this->render_call_button(); ?>

            <h1>
                <?php
                printf(
                    /* translators: %s: the plugin name, emphasised */
                    esc_html__( 'Your %s is live!', 'call-now-button' ),
                    '<em>' . esc_html__( 'Call Now Button', 'call-now-button' ) . '</em>'
                );
                ?>
            </h1>
            <p class="cnb-onb-celebrate-lead">
                <?php
                // The number is also the link to change it. It goes into the
                // sentence as one %s, so translators can put it wherever their
                // language needs it.
                $number_link = sprintf(
                    '<a class="cnb-onb-number-edit" href="%1$s" title="%2$s"><strong>%3$s</strong><span class="dashicons dashicons-edit" aria-hidden="true"></span><span class="screen-reader-text"> %4$s</span></a>',
                    esc_url( $this->button_tab_url( 'basic_options' ) ),
                    esc_attr__( 'Change number', 'call-now-button' ),
                    esc_html( $this->format_number_for_display( $number ) ),
                    esc_html__( '(change number)', 'call-now-button' )
                );
                printf(
                    /* translators: %s: the phone number the call button calls, as a link to change it */
                    esc_html__( 'Anyone visiting your website on a phone can now call %s in a single tap!', 'call-now-button' ),
                    $number_link // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above
                );
                ?>
            </p>

            <p class="cnb-onb-try">
                <strong><?php esc_html_e( 'Try it yourself:', 'call-now-button' ) ?></strong>
                <?php esc_html_e( 'open your website on your phone and tap the button. Your phone should offer to call the number above.', 'call-now-button' ) ?>
            </p>

            <div class="cnb-onb-quicklinks">
                <?php foreach ( $links as $link ) : ?>
                    <a class="cnb-onb-quicklink" href="<?php echo esc_url( $link['url'] ) ?>">
                        <span class="cnb-onb-quicklink-icon dashicons <?php echo esc_attr( $link['icon'] ) ?>" aria-hidden="true"></span>
                        <span class="cnb-onb-quicklink-title"><?php echo esc_html( $link['title'] ) ?></span>
                        <span class="cnb-onb-quicklink-text"><?php echo esc_html( $link['text'] ) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Screen 2: the celebration, then the free account.
     *
     * The grid of action types is the argument for the account, so it leads that
     * card. It leaves out PHONE: the celebration above already covers the button
     * they have, and this card is about the ways an account adds.
     */
    private function render_step_account( $cnb_options ) {
        $cnb_utils   = new CnbUtils();
        $pricing_url = $cnb_utils->get_website_url( 'pricing/', 'getting-started', 'pro-pricing' );
        $number      = isset( $cnb_options['number'] ) ? $cnb_options['number'] : '';
        // The celebration is entirely about the legacy button: the number it shows, the
        // quick links into that button's tabs, and the claim that it is on the site. None
        // of it holds once the cloud is on. RendererFactory then serves the cloud
        // renderer, so this number is not what visitors get, and the editor behind those
        // links is the cloud one, which needs a button id this screen has no way of
        // knowing. Cloud therefore leaves the celebration out, and step 2 is the offer
        // on its own, exactly as it is for someone who skipped the number on step 1.
        $is_live     = ! $cnb_utils->isCloudActive( $cnb_options )
            && $number !== ''
            && isset( $cnb_options['active'] ) && $cnb_options['active'] == 1;

        // Saving step 1 leaves CnbSettingsController::validate_options()'s "settings
        // updated" notice in a transient that only the plugin's own header renders,
        // and this screen has no such header. Left alone it would surface unprompted
        // on whichever plugin page they opened next. Clearing it here and confirming
        // the save inline keeps the confirmation attached to the step it belongs to.
        delete_transient( 'cnb-options' );

        if ( $is_live ) {
            $this->enqueue_confetti();
            $this->render_celebration( $number );
        }

        // With the celebration above it, the offer is the page's second heading.
        $heading = $is_live ? 'h2' : 'h1';
        ?>
        <div class="cnb-onb-card cnb-onb-hero cnb-onb-offer">
            <<?php echo tag_escape( $heading ) ?>>
                <?php
                printf(
                    /* translators: %s: the word "Free.", emphasised */
                    esc_html__( 'Add more ways to reach you. %s', 'call-now-button' ),
                    '<em>' . esc_html__( 'Free.', 'call-now-button' ) . '</em>'
                );
                ?>
            </<?php echo tag_escape( $heading ) ?>>
            <p><?php esc_html_e( 'WhatsApp, text, email and more, on up to 5 buttons. All of these are included in a NowButtons account.', 'call-now-button' ) ?></p>

            <?php CnbOnboardingActions::render_grouped_grid(); ?>

            <?php $this->render_signup_form(); ?>

            <div class="cnb-onb-signup-foot">
                <?php $this->render_existing_account(); ?>
            </div>
        </div>

        <div class="cnb-onb-card cnb-onb-why">
            <h2><?php esc_html_e( 'Do I need an account?', 'call-now-button' ) ?></h2>
            <p><strong><?php esc_html_e( 'Not for your call button.', 'call-now-button' ) ?></strong>
                <?php esc_html_e( 'It works on its own, and it keeps working whether or not you ever sign up.', 'call-now-button' ) ?></p>
            <p><strong><?php esc_html_e( 'The extra buttons do need one.', 'call-now-button' ) ?></strong>
                <?php esc_html_e( 'WhatsApp, email and the other channels above are managed from nowbuttons.com rather than inside this plugin. That\'s what makes them possible, and it also means your buttons move with you if you ever change website platforms. You can manage them from this dashboard or from the web app.', 'call-now-button' ) ?></p>
        </div>

        <div class="cnb-onb-card cnb-onb-pro cnb-onb-pro--compact">
            <p class="cnb-onb-section-label cnb-onb-section-label--muted"><?php esc_html_e( 'PRO', 'call-now-button' ) ?></p>
            <h2><?php esc_html_e( 'There\'s more when you\'re ready.', 'call-now-button' ) ?></h2>
            <p class="cnb-onb-pro-intro"><?php esc_html_e( 'Need 200 buttons, a WhatsApp chat window, opening-hours scheduling or your own icons? That\'s our paid PRO plan. A year of it costs less than a coffee a month, and one new customer pays for years of it. Nothing to decide today.', 'call-now-button' ) ?></p>
            <p class="cnb-onb-pro-more">
                <a href="<?php echo esc_url( $pricing_url ) ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See what PRO adds', 'call-now-button' ) ?></a>
            </p>
        </div>

        <p class="cnb-onb-decline">
            <a href="<?php echo esc_url( $this->settings_url() ) ?>"><?php esc_html_e( 'No thanks, take me to my button', 'call-now-button' ) ?></a>
        </p>
        <?php
    }

    public function render() {

        wp_enqueue_style( CNB_SLUG . '-styling' );
        wp_enqueue_script( CNB_SLUG . '-premium-activation' );

        $cnb_options = get_option( 'cnb' );
        $step        = $this->current_step();
        ?>
        <div class="cnb-onboarding cnb-onboarding--steps">
            <?php
            if ( $step === 2 ) {
                $this->render_step_account( $cnb_options );
            } else {
                $this->render_step_button( $cnb_options );
            }
            ?>
        </div>
        <?php
    }
}
