<?php

namespace cnb\admin\settings;

use cnb\admin\api\CnbAdminCloud;
use cnb\admin\api\CnbAppRemote;
use cnb\admin\domain\CnbDomainViewEdit;
use cnb\admin\models\CnbActivation;
use cnb\admin\models\CnbUser;
use cnb\admin\onboarding\CnbOnboardingProButtons;
use cnb\notices\CnbAdminNotices;
use cnb\utils\CnbUtils;
use WP_Error;

class CnbApiKeyActivatedView {
    /**
     * @var CnbActivation
     */
    private $activation;

    function header() {
        echo 'Your NowButtons account';
    }

    public function __construct() {
        $this->activation = get_transient('cnb_activation');
    }

    /**
     * @param $error WP_Error
     *
     * @return void
     */
    private function renderButtonError( $error ) {
        $notice = CnbAdminCloud::cnb_admin_get_error_message( 'create', 'Button', $error );
        CnbAdminNotices::get_instance()->renderNotice( $notice );
    }

    /**
     *
     * @return void
     */
    private function renderButtonCreated() {
        $message = '<p>Your existing button has been migrated.</p>';
        CnbAdminNotices::get_instance()->renderSuccess( $message );
    }

    private function getAllButtonsLink() {
        $url = admin_url( 'admin.php' );

        return add_query_arg(
            array(
                'page' => 'call-now-button',
            ),
            $url );
    }

    private function getNewButtonLink() {
        $url = admin_url( 'admin.php' );

        return add_query_arg(
            array(
                'page'   => 'call-now-button',
                'action' => 'new',
            ),
            $url );
    }

    private function getSettingsLink() {
        $url = admin_url( 'admin.php' );

        return add_query_arg(
            array(
                'page' => 'call-now-button-settings',
            ),
            $url );
    }

    private function renderButtonInfo() {
        if ( ! $this->activation ) return;

        $button = $this->activation->button;

        if ( is_wp_error( $button ) ) {
            $this->renderButtonError( $button );

            return;
        }

        // If the activation was not successful, don't assume anything about the button
        if ( ! $this->activation->success ) {
            return;
        }

        // If a button is created, tell the user
        if ( $button ) {
            $this->renderButtonCreated();
        }
    }

    /**
     * The domain for the currently connected account, regardless of whether we still
     * have the (short-lived) activation transient from however we got to this page.
     *
     * @return \cnb\admin\domain\CnbDomain|WP_Error|null
     */
    private function getCurrentDomain() {
        global $cnb_domain;

        $domain = $this->activation ? $this->activation->domain : null;

        return $domain === null ? $cnb_domain : $domain;
    }

    /**
     * The cloud icon above the activation result.
     *
     * Both variants used to draw the same cloud-with-a-tick and differ only in the
     * colour behind it, so a FAILED activation was headed by a checkmark. The two
     * states now use opposite glyphs, and the shape carries the meaning rather than
     * the background alone (which matters for anyone who cannot separate the green
     * from the grey).
     *
     * @param string $variant 'success' or 'muted'
     *
     * @return void
     */
    private function renderStatusIcon( $variant = 'success' ) {
        $is_muted = $variant === 'muted';
        $class    = 'cnb-onb-hero-icon' . ( $is_muted ? ' cnb-onb-hero-icon--muted' : '' );
        $path     = $is_muted
            ? 'M27.21484,5.06055a1.49984,1.49984,0,0,0-2.12109-2.1211L20.603,7.43018A8.96547,8.96547,0,0,0,5.5,14c0,.26465.0127.53223.03809.80078A5.93806,5.93806,0,0,0,2.5,20a5.03407,5.03407,0,0,0,.96777,2.96484,4.16428,4.16428,0,0,0,.78241.81812L2.93945,25.09375a1.49984,1.49984,0,1,0,2.1211,2.12109ZM6.40442,21.62891a1.56976,1.56976,0,0,1-.49036-.40039A2.01441,2.01441,0,0,1,5.5,20a2.97242,2.97242,0,0,1,2.1377-2.85156l.89862-.27149a.50011.50011,0,0,0,.34222-.59253l-.2135-.91333a5.97887,5.97887,0,0,1,6.44427-7.34082,5.8191,5.8191,0,0,1,3.35462,1.53907ZM30.5,18a7.45207,7.45207,0,0,1-1.92773,5,6.49979,6.49979,0,0,1-4.61915,2H10.9668l3-3h9.98632a3.50194,3.50194,0,0,0,2.39258-1.01074A4.45541,4.45541,0,0,0,27.5,18a4.98981,4.98981,0,0,0-4.576-4.957L25.41,10.55664A8.006,8.006,0,0,1,30.5,18Z'
            : 'M30.5,18a7.45207,7.45207,0,0,1-1.92773,5,6.389,6.389,0,0,1-3.81873,1.93469,7.52112,7.52112,0,0,0,.15118-3.10339,3.19012,3.19012,0,0,0,1.441-.842A4.45541,4.45541,0,0,0,27.5,18a5.00588,5.00588,0,0,0-5-5c-.16486,0-1.01178.10578-1.527.17216a.497.497,0,0,1-.53424-.33408l-.20362-.594A6.16993,6.16993,0,0,0,15.1093,8.03026,5.97887,5.97887,0,0,0,8.665,15.37109l.21353.91336a.5.5,0,0,1-.34225.59245l-.89862.27154A2.97242,2.97242,0,0,0,5.5,20a2.01441,2.01441,0,0,0,.41406,1.22852A2.42324,2.42324,0,0,0,7.70312,22H9.06946a7.55663,7.55663,0,0,0,.19385,3H7.70312a5.35308,5.35308,0,0,1-4.23535-2.03516A5.03407,5.03407,0,0,1,2.5,20a5.93806,5.93806,0,0,1,3.03809-5.19922C5.5127,14.53223,5.5,14.26465,5.5,14a8.99653,8.99653,0,0,1,17.05664-4A8.00931,8.00931,0,0,1,30.5,18ZM23,23a6,6,0,1,1-6-6A6,6,0,0,1,23,23Zm-2.85236-2.23358-.51147-.37879a.29677.29677,0,0,0-.37677.02674l-3.15,2.96063-1.766-.84467a.32278.32278,0,0,0-.37695.09528l-.43353.55444a.29685.29685,0,0,0,.02673.37683l2.23328,2.236a.83043.83043,0,0,0,1.29761-.1L20.2,21.11816A.25358.25358,0,0,0,20.14764,20.76642Z';

        echo '<div class="' . esc_attr( $class ) . '">';
        echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" role="img" aria-label="' .
            esc_attr( $is_muted ? 'Not connected' : 'Connected' ) . '"><path d="' .
            esc_attr( $path ) . '"/></svg>';
        echo '</div>';
    }

    private function renderActivationSuccess() {
        ?>
        <div class="cnb-onb-card cnb-onb-hero">
            <?php $this->renderStatusIcon( 'success' ); ?>
            <h1>You're connected.</h1>
            <p>Your NowButtons account is set up. Here's where to go next.</p>
        </div>
        <?php
    }

    private function renderGetStarted() {
        $domain = $this->getCurrentDomain();

        $nonce_field    = wp_nonce_field( 'cnb_update_domain_timezone', '_wpnonce', true, false );
        $timezoneSelect = ( new CnbDomainViewEdit() )->getTimezoneSelect( $domain );
        printf( '
            <div class="cnb-onb-card">
                <p class="cnb-onb-section-label">Let&#8217;s get started</p>
                <div class="cnb-onb-steps">
                    <div class="cnb-onb-step">
                        <h3>Is this your time zone?</h3>
                        %4$s
                        %5$s
                    </div>
                    <div class="cnb-onb-step">
                        <h3>Manage your buttons</h3>
                        <p>
                            <a class="button button-primary" href="%1$s">Create new</a>
                            <a class="button" href="%2$s">Button overview</a>
                        </p>
                    </div>
                    <div class="cnb-onb-step">
                        <h3>Check your settings</h3>
                        <p><a class="button" href="%3$s">Open settings</a></p>
                    </div>
                </div>
            </div>',
            esc_url( $this->getNewButtonLink() ),
            esc_url( $this->getAllButtonsLink() ),
            esc_url( $this->getSettingsLink() ),
            // phpcs:ignore WordPress.Security
            $timezoneSelect,
            // phpcs:ignore WordPress.Security
            $nonce_field );
    }

    private function renderOnboarding() {
        $img_add_action   = plugins_url('resources/images/onboarding/add-action.png', CNB_PLUGINS_URL_BASE );
        $img_add_rule     = plugins_url('resources/images/onboarding/add-display-rule.png', CNB_PLUGINS_URL_BASE );
        $img_presentation = plugins_url('resources/images/onboarding/button-presentation.png', CNB_PLUGINS_URL_BASE );
        $img_buttons      = plugins_url('resources/images/onboarding/buttons-overview.png', CNB_PLUGINS_URL_BASE );
        $img_nav_position = plugins_url('resources/images/onboarding/nav-position.png', CNB_PLUGINS_URL_BASE );
        $img_new_button   = plugins_url('resources/images/onboarding/new-button.png', CNB_PLUGINS_URL_BASE );
        $img_preview      = plugins_url('resources/images/onboarding/preview.png', CNB_PLUGINS_URL_BASE );
        $img_visibility   = plugins_url('resources/images/onboarding/visibility-settings.png', CNB_PLUGINS_URL_BASE );
        ?>
        <details class="cnb-onb-card cnb-onb-carousel">
            <summary>
                <span>
                    <span class="cnb-onb-section-label">Quick start guide</span>
                    <span class="cnb-onb-carousel-summary-sub">8 short steps: locate, create, present, target</span>
                </span>
                <span class="cnb-onb-carousel-chevron">
                    <span class="cnb-onb-carousel-chevron-closed">Expand &#9662;</span>
                    <span class="cnb-onb-carousel-chevron-open">Collapse &#9652;</span>
                </span>
            </summary>
            <div class="cnb-slides-outer">
                <div class="cnb-slides-inner">
                <div class="cnb-slide cnb-slide1 cnb-slide-active">
                    <h2 class="cnb-left">Locating your buttons</h2>
                    <p class="cnb-left">You can find the Buttons in the side nav of your WordPress dashboard.</p>
                    <div class="cnb_screenshot">
                    <img src="<?php echo esc_url( $img_nav_position ) ?>" alt="Find your Buttons in the side nav of your WordPress dashboard."></div>

                </div>
                <div class="cnb-slide cnb-slide2">
                    <h2 class="cnb-left">Your buttons overview</h2>
                    <p class="cnb-left">The buttons overview page where you can add, edit and remove buttons.</p> <p class="cnb-left">Click <strong>Add
                            New</strong> at the top to create a new button.</p>
                    <div class="cnb_screenshot">
                    <img src="<?php echo esc_url( $img_buttons ) ?>" alt="The buttons overview page where you can add, edit and remove buttons.">
                    </div>

                </div>
                <div class="cnb-slide cnb-slide3">
                    <h2 class="cnb-left">Create a new button</h2>
                    <p class="cnb-left">When creating a new button, start with selecting your button type.</p>
                    <div class="cnb_screenshot">
                    <img src="<?php echo esc_url( $img_new_button ) ?>" alt="When creating a new button, start with selecting your button type.">
                    </div>

                </div>
                <div class="cnb-slide cnb-slide4">
                    <h2 class="cnb-left">Add an action to your button</h2>
                    <p class="cnb-left">Every button contains at least one action. The action is what the button does when it
                        is clicked. For example a call button has a Phone action.</p>
                    <div class="cnb_screenshot">
                    <img src="<?php echo esc_url( $img_add_action ) ?>" alt="Every button contains one or more actions."></div>

                </div>
                <div class="cnb-slide cnb-slide5">
                    <h2 class="cnb-left">Change the presentation of your button</h2>
                    <p class="cnb-left">In the Presentation tab you can set placement and the colors of your button.</p>
                    <div class="cnb_screenshot">
                    <img src="<?php echo esc_url( $img_presentation ) ?>" alt="In the Presentation tab you can set placement, the colors and pick an animation effect for your button.">
                    </div>

                </div>
                <div class="cnb-slide cnb-slide6">
                    <h2 class="cnb-left">Decide where your button should appear</h2>
                    <p class="cnb-left">On the Visibility tab you can decide where your button should appear. Here you also see
                        an overview of all active Display Rules.</p>
                    <div class="cnb_screenshot">
                    <img src="<?php echo esc_url( $img_visibility ) ?>" alt="On the Visibility tab you can decide where your button should appear. Here you also see an overview of all active Display Rules.">
                    </div>

                </div>
                <div class="cnb-slide cnb-slide7">
                    <h2 class="cnb-left">Adding Display Rules</h2>
                    <p class="cnb-left">Add display rules to select the pages where the button should appear or not.</p>
                    <div class="cnb_screenshot">
                    <img src="<?php echo esc_url( $img_add_rule ) ?>" alt="Add display rules to select the pages where the button should appear or not.">
                    </div>

                </div>
                <div class="cnb-slide cnb-slide8">
                    <h2 class="cnb-left">The preview phone</h2>
                    <p class="cnb-left">A preview phone is always visible to validate your edits. The time in the phone can be
                        changed to test your scheduled actions.</p>
                    <div class="cnb_screenshot">
                    <img src="<?php echo esc_url( $img_preview ) ?>" alt="A preview phone is always visible to validate your edits. The time in the phone can be changed to test your scheduled actions.">
                    </div>

                </div>
                </div>
                <div class="cnb-slide-controls cnb-onb-carousel-nav">
                    <button class="cnb-slide-prev" aria-label="Previous step"><span class="dashicons dashicons-arrow-left-alt2"></span></button>
                    <button class="cnb-slide-next" aria-label="Next step"><span class="dashicons dashicons-arrow-right-alt2"></span></button>
                </div>
            </div>
        </details>

        <?php
    }

    /**
     * A condensed, informational-only PRO teaser, matching the pattern used on the
     * getting-started and upgrade pages. The full pricing/checkout experience
     * (CnbDomainViewUpgradeOverview::render(), with payment/coupon handling included)
     * already lives at its own dedicated page; this links there rather than
     * re-embedding a partial copy of a live billing flow inline here.
     *
     * @return void
     */
    private function renderUpgradeToPro() {
        $domain = $this->getCurrentDomain();

        if ( $domain === null || is_wp_error( $domain ) ) {
            // Something went wrong
            return;
        }
        if ( $domain->type === 'PRO' ) {
            // Already upgraded, so skip all of this
            return;
        }

        $upgrade_link = ( new CnbUtils() )->get_cnb_domain_upgrade();
        if ( ! $upgrade_link ) {
            return;
        }
        ?>
        <div class="cnb-onb-card cnb-onb-pro">
            <p class="cnb-onb-section-label cnb-onb-section-label--accent">PRO</p>
            <h2>There's more when you're ready.</h2>
            <p class="cnb-onb-pro-intro">Your free account gets you 5 buttons and 14 actions. PRO is
                the paid plan, for when you outgrow that. A year of it costs less than a coffee a
                month, and one new customer pays for years of it. PRO adds:</p>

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

            <p class="cnb-onb-pro-link">
                <a href="<?php echo esc_url( $upgrade_link ) ?>">See PRO plans &amp; pricing &rarr;</a>
            </p>
        </div>
        <?php
    }

    /**
     * @param $user WP_Error
     *
     * @return void
     */
    private function renderActivationFailure( $user ) {
        ?>
        <div class="cnb-onb-card cnb-onb-hero">
            <?php $this->renderStatusIcon( 'muted' ); ?>
            <h1>Something went wrong connecting to NowButtons.</h1>
            <p>If you're trying to switch to a different account or email address, an old API key may still be stored in the plugin. To remove it, go to <strong>Settings &gt; Account</strong>, click <strong>Disconnect account</strong>, save, then try activating again.</p>
        </div>
        <?php
    }

    private function renderActivationStatus() {
        $cnb_remote = new CnbAppRemote();
        $user = $cnb_remote->get_user();

        // Notices tied to this specific activation attempt (a migrated button, a
        // domain update problem) only make sense right after it happened.
        if ( $this->activation && $this->activation->notices ) {
            foreach ( $this->activation->notices as $notice ) {
                CnbAdminNotices::get_instance()->renderNotice( $notice );
            }
        }
        if ( $this->activation && ! $this->activation->success && is_wp_error( $this->activation->domain ) ) {
            $notice = CnbAdminCloud::cnb_admin_get_error_message( 'update', 'domain', $this->activation->domain );
            CnbAdminNotices::get_instance()->renderNotice( $notice );
        }

        // Whether the account is connected and working *right now*, independent of
        // whether we still have the transient from the request that landed us here.
        // A fresh, valid $user is proof enough on its own; a just-succeeded
        // activation counts too, even on the rare request where the immediate
        // follow-up user lookup hiccups. This used to require the transient to be
        // present no matter what, which made this page a dead end (a checkmark and
        // nothing else) on any visit after the transient expired.
        $connected = ( $this->activation && $this->activation->success ) || ! is_wp_error( $user );

        if ( $connected ) {
            $this->renderActivationSuccess();
            $this->renderGetStarted();
            $this->renderOnboarding();
            $this->renderUpgradeToPro();
        } else {
            $this->renderActivationFailure( $user );
        }
    }

    public function render() {
        add_action( 'cnb_header_name', array( $this, 'header' ) );
        wp_enqueue_script( CNB_SLUG . '-settings-activated' );
        wp_enqueue_script( CNB_SLUG . '-profile' );
        wp_enqueue_script( CNB_SLUG . '-domain-upgrade' );
        wp_enqueue_script( CNB_SLUG . '-timezone-picker-fix' );

        // Hide "timezone warning" - that is already covered in the "Is this your timezone?" question
        add_filter('cnb_admin_notice_filter', function ($notice) {
            if ($notice && $notice->name === 'cnb-timezone-missing') return null;
            return $notice;
        });

        do_action( 'cnb_header' );
        ?>
        <div class="cnb-onboarding">
            <?php
            $this->renderActivationStatus();

            // Link to Button (if present)
            $this->renderButtonInfo();
            ?>
        </div>
        <?php
        do_action( 'cnb_footer' );
    }

    /**
     * @param CnbActivation $activation
     *
     * @return void
     */
    public function setActivation( $activation ) {
        $this->activation = $activation;
    }
}
