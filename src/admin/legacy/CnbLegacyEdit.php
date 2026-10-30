<?php

namespace cnb\admin\legacy;

use cnb\utils\CnbAdminFunctions;
use cnb\utils\CnbUtils;

// don't load directly
defined( 'ABSPATH' ) || die( '-1' );

class CnbLegacyEdit {
    public function render() {
        do_action( 'cnb_init', __METHOD__ );

        wp_enqueue_script( CNB_SLUG . '-legacy-edit' );

        // The Scheduler tab shows the real control in a read-only state, so it needs the
        // same jQuery UI slider assets as the (cloud) action editor.
        wp_enqueue_style( CNB_SLUG . '-jquery-ui' );
        wp_enqueue_script( 'jquery-ui-core' );
        wp_enqueue_script( 'jquery-ui-slider' );
        wp_enqueue_script( CNB_SLUG . '-action-edit-scheduler' );

        add_action( 'cnb_header_name', array( $this, 'header' ) );

        do_action( 'cnb_header' );
        $this->render_form();
        do_action( 'cnb_footer' );
        do_action( 'cnb_finish' );
    }

    private function create_tab_url( $tab ) {
        $url = admin_url( 'admin.php' );

        return add_query_arg(
            array(
                'page'   => 'call-now-button',
                'action' => 'edit',
                'tab'    => $tab,
            ),
            $url );
    }

    public function render_tracking() {
        $cnb_options = get_option( 'cnb' );
        $cnb_utils   = new CnbUtils();
        ?>
        <tr>
            <th scope="row">Click tracking</th>
            <td>
                <input type="hidden" name="cnb[tracking]" value="0"/>
                <input id="cnb_tracking" class="cnb_toggle_checkbox" name="cnb[tracking]"
                        type="checkbox"
                        value="3" <?php checked( '3', $cnb_options['tracking'] ); ?> />
                <label for="cnb_tracking" class="cnb_toggle_label">Enable click tracking</label>
                <span data-cnb_toggle_state_label="cnb_tracking"
                        class="cnb_toggle_state cnb_toggle_false">(Disabled)</span>
                <span data-cnb_toggle_state_label="cnb_tracking"
                        class="cnb_toggle_state cnb_toggle_true">Active</span>
                <p class="description">Sends a click event to Google Analytics 4 (gtag.js).</p>
                <p class="description">Using Google Tag Manager? Set up click tracking in GTM. <a
                            href="<?php echo esc_url( $cnb_utils->get_support_url( 'wordpress-free/settings/google-tag-manager-event-tracking/', 'legacy-settings-description', 'google-tag-manager-event-tracking', 'legacy' ) ) ?>"
                            target="_blank">Learn how to do this...</a></p>
            </td>
        </tr>
        <?php
    }

    public function render_conversions() {
        $cnb_options = get_option( 'cnb' );
        $cnb_utils   = new CnbUtils();
        ?>
        <tr>
            <th scope="row">Google Ads <a
                        href="<?php echo esc_url( $cnb_utils->get_support_url( 'wordpress-free/settings/google-ads/', 'legacy-settings-question-mark', 'google-ads', 'legacy' ) ) ?>"
                        target="_blank" class="cnb-nounderscore">
                    <span class="dashicons dashicons-editor-help"></span>
                </a></th>
            <td class="conversions">
                <div class="cnb-radio-item">
                    <input id="cnb_conversions_0" name="cnb[conversions]" type="radio"
                            value="0" <?php checked( '0', $cnb_options['conversions'] ); ?> /> <label
                            for="cnb_conversions_0">Off </label>
                </div>
                <div class="cnb-radio-item">
                    <input id="cnb_conversions_1" name="cnb[conversions]" type="radio"
                            value="1" <?php checked( '1', $cnb_options['conversions'] ); ?> /> <label
                            for="cnb_conversions_1">Conversion Tracking using Google's global site tag </label>
                </div>
                <div class="cnb-radio-item">
                    <input id="cnb_conversions_2" name="cnb[conversions]" type="radio"
                            value="2" <?php checked( '2', $cnb_options['conversions'] ); ?> /> <label
                            for="cnb_conversions_2">Conversion Tracking using JavaScript</label>
                </div>
                <p class="description">Select this option if you want to track clicks on the button as Google Ads
                    conversions. This option requires the Event snippet to be present on the page. <a
                            href="<?php echo esc_url( $cnb_utils->get_support_url( 'wordpress-free/settings/google-ads/', 'legacy-settings-description', 'google-ads', 'legacy' ) ) ?>"
                            target="_blank">Learn more...</a></p>
            </td>
        </tr>
        <?php
    }

    public function render_zoom() {
        $cnb_options = get_option( 'cnb' );
        ?>
        <tr class="zoom">
            <th scope="row"><label for="cnb_slider">Button size <span id="cnb_slider_value"></span></label></th>
            <td>
                <label class="cnb_slider_value">Smaller&nbsp;&laquo;&nbsp;</label>
                <input type="range" min="0.7" max="1.3" name="cnb[zoom]"
                        value="<?php echo esc_attr( $cnb_options['zoom'] ) ?>" class="slider" id="cnb_slider" step="0.1">
                <label class="cnb_slider_value">&nbsp;&raquo;&nbsp;Bigger</label>
            </td>
        </tr>
        <?php
    }

    public function render_zindex() {
        $cnb_options = get_option( 'cnb' );
        $cnb_utils   = new CnbUtils();
        ?>
        <tr class="z-index">
            <th scope="row"><label for="cnb_order_slider">Order (<span id="cnb_order_value"></span>)</label> <a
                        href="<?php echo esc_url( $cnb_utils->get_support_url( 'wordpress-free/settings/set-order/', 'legacy-settings-question-mark', 'Order', 'legacy' ) ) ?>"
                        target="_blank"
                        class="cnb-nounderscore">
                    <span class="dashicons dashicons-editor-help"></span>
                </a></th>
            <td>
                <label class="cnb_slider_value">Backwards&nbsp;&laquo;&nbsp;</label>
                <input type="range" min="1" max="10" name="cnb[z-index]"
                        value="<?php echo esc_attr( $cnb_options['z-index'] ) ?>" class="slider2" id="cnb_order_slider"
                        step="1">
                <label class="cnb_slider_value">&nbsp;&raquo;&nbsp;Front</label>
                <p class="description">The default (and recommended) value is all the way to the front so the button
                    sits on top of everything else. In case you have a specific usecase where you want something else to
                    sit in front of the Call Now Button (e.g. a chat window or a cookie notice) you can move this
                    backwards one step at a time to adapt it to your situation.</p>
            </td>
        </tr>

        <?php
    }

    public function header() {
        echo esc_html( CNB_NAME ) . ' <span class="cnb-version">v' . esc_html( CNB_VERSION ) . '</span>';
    }

    private function render_form() {
        $cnb_options    = get_option( 'cnb' );
        $adminFunctions = new CnbAdminFunctions();
        $cnb_utils      = new CnbUtils();

        $display_mode = isset( $cnb_options['displaymode'] ) ? $cnb_options['displaymode'] : 'MOBILE_ONLY';

        ?>
        <div class="cnb-two-column-section">
            <div class="cnb-body-column">
                <div class="cnb-body-content">

                    <h2 class="nav-tab-wrapper">
                        <a href="<?php echo esc_url( $this->create_tab_url( 'basic_options' ) ) ?>"
                            class="nav-tab <?php echo esc_attr( $adminFunctions->is_active_tab( 'basic_options' ) ) ?>"
                            data-tab-name="basic_options">Basics</a>
                        <a href="<?php echo esc_url( $this->create_tab_url( 'extra_options' ) ) ?>"
                            class="nav-tab <?php echo esc_attr( $adminFunctions->is_active_tab( 'extra_options' ) ) ?>"
                            data-tab-name="extra_options">Presentation</a>
                        <a href="<?php echo esc_url( $this->create_tab_url( 'scheduler' ) ) ?>" class="nav-tab <?php echo esc_attr( $adminFunctions->is_active_tab( 'scheduler' ) ) ?> cnb_disabled_feature"
                            data-tab-name="scheduler"><span class="dashicons dashicons-lock"></span> Scheduler</a>
                    </h2>

                    <form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ) ?>"
                            class="cnb-container">
                        <?php settings_fields( 'cnb_options' ); ?>
                        <table class="form-table <?php echo esc_attr( $adminFunctions->is_active_tab( 'basic_options' ) ) ?>"
                                data-tab-name="basic_options">
                            <tr>
                                <th colspan="2"></th>
                            </tr>

                            <tr>
                                <th scope="row"><label for="cnb-active">Button status</label></th>

                                <td>
                                    <input type="hidden" name="cnb[active]" value="0"/>
                                    <input id="cnb-active" class="cnb_toggle_checkbox" type="checkbox" name="cnb[active]"
                                            value="1" <?php checked( '1', $cnb_options['active'] ); ?> />
                                    <label for="cnb-active" class="cnb_toggle_label">Toggle</label>
                                    <span data-cnb_toggle_state_label="cnb-active" class="cnb_toggle_state cnb_toggle_false">(Inactive)</span>
                                    <span data-cnb_toggle_state_label="cnb-active"
                                            class="cnb_toggle_state cnb_toggle_true">Active</span>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="cnb_action_type">Button action</label></th>
                                <td>
                                    <?php
                                    // The free plugin can only do PHONE. Every other action type needs an
                                    // account, so group them by what unlocks them instead of flagging them
                                    // all with an asterisk.
                                    $action_types      = $adminFunctions->cnb_get_action_types();
                                    $phone_action_name = isset( $action_types['PHONE'] ) ? $action_types['PHONE']->name : 'Phone';
                                    $account_actions   = array();
                                    $pro_actions       = array();
                                    foreach ( $action_types as $action_type ) {
                                        if ( $action_type->type === 'PHONE' ) {
                                            continue;
                                        }
                                        if ( in_array( 'STARTER', $action_type->plans, true ) ) {
                                            $account_actions[] = $action_type->name;
                                        } else {
                                            $pro_actions[] = $action_type->name;
                                        }
                                    }
                                    ?>
                                    <select id="cnb_action_type">
                                        <option selected="selected"><?php echo esc_html( $phone_action_name ) ?></option>
                                        <?php if ( $account_actions ) { ?>
                                            <optgroup disabled label="🔒 Included with a free account">
                                                <?php foreach ( $account_actions as $account_action ) { ?>
                                                    <option disabled><?php echo esc_html( $account_action ) ?></option>
                                                <?php } ?>
                                            </optgroup>
                                        <?php } ?>
                                        <?php if ( $pro_actions ) { ?>
                                            <optgroup disabled label="🔒 Included with PRO">
                                                <?php foreach ( $pro_actions as $pro_action ) { ?>
                                                    <option disabled><?php echo esc_html( $pro_action ) ?></option>
                                                <?php } ?>
                                            </optgroup>
                                        <?php } ?>
                                    </select>
                                    <p class="description">
                                        <a href="<?php echo esc_url( $adminFunctions->cnb_legacy_upgrade_page() ); ?>">Sign up (free)</a>
                                        to enable WhatsApp, email, SMS and more.
                                    </p>
                                </td>
                            </tr>

                            <tr>
                                <th scope="row"><label for="cnb-number">Phone number</label> <a
                                            href="<?php echo esc_url( $cnb_utils->get_support_url( 'wordpress-free/basics/phone-number/', 'legacy-basics-question-mark', 'phone-number', 'legacy' ) ) ?>"
                                            target="_blank" class="cnb-nounderscore">
                                        <span class="dashicons dashicons-editor-help"></span>
                                    </a></th>
                                <td><input type="text" id="cnb-number" name="cnb[number]"
                                            value="<?php echo esc_attr( $cnb_options['number'] ) ?>"/></td>
                            </tr>
                            <tr class="button-text">
                                <th scope="row"><label for="buttonTextField">Button text</label></th>
                                <td>
                                    <input id="buttonTextField" type="text" name="cnb[text]"
                                            value="<?php echo esc_attr( $cnb_options['text'] ) ?>" maxlength="30" placeholder="Optional"/>
                                    <p class="description">Leave this field empty to only show an icon.</p>
                                </td>
                            </tr>
                        </table>

                        <table class="form-table <?php echo esc_attr( $adminFunctions->is_active_tab( 'extra_options' ) ) ?>"
                                data-tab-name="extra_options">
                            <tr>
                                <th colspan="2"></th>
                            </tr>

                            <tr>
                                <th scope="row"><label for="cnb-color">Button color</label></th>
                                <td><input id="cnb-color" name="cnb[color]" type="text"
                                            value="<?php echo esc_attr( $cnb_options['color'] ) ?>"
                                            class="cnb-color-field" data-default-color="#009900"/></td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="cnb-icon-color">Icon color</label></th>
                                <td><input id="cnb-icon-color" name="cnb[iconcolor]" type="text"
                                            value="<?php echo esc_attr( $cnb_options['iconcolor'] ) ?>"
                                            class="cnb-color-field" data-default-color="#ffffff"/></td>
                            </tr>
                            <tr>
                                <th scope="row">Position</th>
                                <td class="appearance">
                                    <?php
                                    $adminFunctions->cnb_placement_picker(
                                            'cnb[appearance]',
                                            $cnb_options['appearance'],
                                            array(
                                                'full_top'      => array( 'value' => 'tfull', 'label' => 'Full top' ),
                                                'top_left'      => array( 'value' => 'tleft', 'label' => 'Top left corner' ),
                                                'top_center'    => array( 'value' => 'tmiddle', 'label' => 'Center top' ),
                                                'top_right'     => array( 'value' => 'tright', 'label' => 'Top right corner' ),
                                                'middle_left'   => array( 'value' => 'mleft', 'label' => 'Middle left' ),
                                                'middle_right'  => array( 'value' => 'mright', 'label' => 'Middle right' ),
                                                'bottom_left'   => array( 'value' => 'left', 'label' => 'Left corner' ),
                                                'bottom_center' => array( 'value' => 'middle', 'label' => 'Center' ),
                                                'bottom_right'  => array( 'value' => 'right', 'label' => 'Right corner' ),
                                                'full_bottom'   => array( 'value' => 'full', 'label' => 'Full bottom' ),
                                            ),
                                            'cnb-legacy-placement'
                                    );
                                    ?>

                                    <div id="hideIconTR">
                                        <br>
                                        <input type="hidden" name="cnb[hideIcon]" value="0"/>
                                        <input id="hide_icon" type="checkbox" name="cnb[hideIcon]"
                                                value="1" <?php checked( '1', $cnb_options['hideIcon'] ); ?>>
                                        <label title="right" for="hide_icon">Remove icon</label>
                                    </div>
                                </td>
                            </tr>
                            <tr class="appearance">
                                <th scope="row"><label for="button_options_displaymode">Display on </label></th>
                                <td class="appearance">
                                    <select name="cnb[displaymode]" id="button_options_displaymode">
                                        <option value="MOBILE_ONLY"<?php selected( 'MOBILE_ONLY', $display_mode ) ?>>
                                            Mobile only
                                        </option>
                                        <option value="DESKTOP_ONLY"<?php selected( 'DESKTOP_ONLY', $display_mode ) ?>>
                                            Desktop only
                                        </option>
                                        <option value="ALWAYS"<?php selected( 'ALWAYS', $display_mode ) ?>>
                                            All screens
                                        </option>
                                    </select>
                                </td>
                            </tr>
                            <tr class="appearance">
                                <th scope="row"><label for="cnb-show">Limit appearance</label> <a
                                            href="<?php echo esc_url( $cnb_utils->get_support_url( 'wordpress-free/presentation/limit-appearance/', 'legacy-presentation-question-mark', 'limit-appearance', 'legacy' ) ) ?>"
                                            target="_blank" class="cnb-nounderscore">
                                        <span class="dashicons dashicons-editor-help"></span>
                                    </a></th>
                                <td>
                                    <input type="text" id="cnb-show" name="cnb[show]"
                                            value="<?php echo esc_attr( $cnb_options['show'] ) ?>"
                                            placeholder="E.g. 14, 345"/>
                                    <p class="description">Enter IDs of the posts &amp; pages, separated by commas
                                        (leave blank for all). <a
                                                href="<?php echo esc_url( $cnb_utils->get_support_url( 'wordpress-free/presentation/limit-appearance/', 'legacy-presentation-description', 'limit-appearance', 'legacy' ) ) ?>"
                                                target="_blank">Learn more...</a></p>
                                    <div class="cnb-radio-item">
                                        <input id="limit1" type="radio" name="cnb[limit]"
                                                value="include" <?php checked( 'include', $cnb_options['limit'] ); ?> />
                                        <label for="limit1">Limit to these posts and pages.</label>
                                    </div>
                                    <div class="cnb-radio-item">
                                        <input id="limit2" type="radio" name="cnb[limit]"
                                                value="exclude" <?php checked( 'exclude', $cnb_options['limit'] ); ?> />
                                        <label for="limit2">Exclude these posts and pages.</label>
                                    </div>
                                    <p class="description">Display Rules give you more control. <a href="<?php echo esc_url(( new CnbAdminFunctions() )->cnb_legacy_upgrade_page()); ?>">Sign up now</a> (it's free).</p>
                                </td>
                            </tr>
                            <tr class="appearance">
                                <th scope="row"><label for="cnb-show-fp">Show button on front page</label></th>
                                <td>
                                    <input type="hidden" name="cnb[frontpage]" value="1"/>
                                    <input id="cnb-show-fp" class="cnb_toggle_checkbox" type="checkbox" name="cnb[frontpage]"
                                            value="0" <?php checked( '0', $cnb_options['frontpage'] ); ?> />
                                    <label for="cnb-show-fp" class="cnb_toggle_label">Toggle</label>
                                    <span data-cnb_toggle_state_label="cnb-show-fp" class="cnb_toggle_state cnb_toggle_false">(No)</span>
                                    <span data-cnb_toggle_state_label="cnb-show-fp"
                                            class="cnb_toggle_state cnb_toggle_true">Yes</span>
                                </td>
                            </tr>



                        </table>
                        <table class="form-table <?php echo esc_attr( $adminFunctions->is_active_tab( 'scheduler' ) ) ?>" data-tab-name="scheduler">
                            <tr>
                                <th colspan="2"><a href="<?php echo esc_url(( new CnbAdminFunctions() )->cnb_legacy_upgrade_page()); ?>">Upgrade</a> to enable the scheduler.</th>
                            </tr>
                            <tr class="cnb_disabled_feature">
                            <th scope="row">Show at all times</th>
                            <td>
                                <input class="cnb_toggle_checkbox" type="checkbox" checked="checked" disabled>
                                <label for="actions_schedule_show_always" class="cnb_toggle_label" style="background-color:#b3afaf">Toggle</label>
                                <span data-cnb_toggle_state_label="actions_schedule_show_always" class="cnb_toggle_state cnb_toggle_true">Yes</span>
                                <span data-cnb_toggle_state_label="actions_schedule_show_always" class="cnb_toggle_state cnb_toggle_false">(No)</span>
                            </td>
                            </tr>
                            <tr class="cnb_disabled_feature">
                            <th>Set days</th>
                            <td>
                                <input disabled class="cnb_day_selector" id="cnb_weekday_0" type="checkbox">
                                <label title="Monday" class="cnb_day_selector" for="cnb_weekday_0">Mon</label>

                                <input disabled class="cnb_day_selector" id="cnb_weekday_1" type="checkbox">
                                <label title="Tuesday" class="cnb_day_selector" for="cnb_weekday_1">Tue</label>

                                <input disabled class="cnb_day_selector" id="cnb_weekday_2" type="checkbox">
                                <label title="Wednesday" class="cnb_day_selector" for="cnb_weekday_2">Wed</label>

                                <input disabled class="cnb_day_selector" id="cnb_weekday_3" type="checkbox">
                                <label title="Thursday" class="cnb_day_selector" for="cnb_weekday_3">Thu</label>

                                <input disabled class="cnb_day_selector" id="cnb_weekday_4" type="checkbox">
                                <label title="Friday" class="cnb_day_selector" for="cnb_weekday_4">Fri</label>

                                <input disabled class="cnb_day_selector" id="cnb_weekday_5" type="checkbox">
                                <label title="Saturday" class="cnb_day_selector" for="cnb_weekday_5">Sat</label>

                                <input disabled class="cnb_day_selector" id="cnb_weekday_6" type="checkbox">
                                <label title="Sunday" class="cnb_day_selector" for="cnb_weekday_6">Sun</label>
                            </td>
                            </tr>
                            <tr class="cnb_disabled_feature">
                                <th><label for="actions_schedule_outside_hours">After hours</label></th>
                                <td>
                                    <input id="actions_schedule_outside_hours" disabled class="cnb_toggle_checkbox" type="checkbox">
                                    <label for="actions_schedule_outside_hours" class="cnb_toggle_label">Toggle</label>
                                </td>
                            </tr>
                            <tr class="cnb_disabled_feature">
                                <th>Set times</th>
                                <td class="cnb-scheduler-slider">
                                    <p id="cnb-schedule-range-text">From <strong>8:00 am</strong> till <strong>5:00 pm</strong></p>
                                    <div id="cnb-schedule-range" data-cnb-disabled="1" style="max-width: 300px"></div>
                                </td>
                            </tr>
                        </table>
                        <table class="form-table <?php echo esc_attr( $adminFunctions->is_active_tab( 'advanced_options' ) ) ?>">
                            <tr>
                                <th colspan="2"><h2>Advanced Settings</h2></th>
                            </tr>
                            <?php
                            $this->render_tracking();
                            $this->render_conversions();
                            $this->render_zoom();
                            $this->render_zindex();
                            ?>
                        </table>
                        <?php submit_button(); ?>

                    </form>
                </div>
            </div>
            <div class="cnb-postbox-container cnb-side-column">
                <div class="cnb-on-active-tab <?php echo esc_attr( $adminFunctions->is_active_tab( 'basic_options' ) ) ?>" data-tab-name="basic_options">
                    <?php
                    ( new CnbAdminFunctions() )->cnb_promobox(
                            'Action booster',
                            'green',
                            'Need more actions?',
                            '<div class="cnb-promobox-feature">
                                <div class="cnb-promobox-feature-check">✓</div>
                                <span>WhatsApp</span>
                            </div>
                            <div class="cnb-promobox-feature">
                                <div class="cnb-promobox-feature-check">✓</div>
                                <span>Email</span>
                            </div>
                            <div class="cnb-promobox-feature">
                                <div class="cnb-promobox-feature-check">✓</div>
                                <span>SMS</span>
                            </div>
                            <div class="cnb-promobox-feature">
                                <div class="cnb-promobox-feature-check">✓</div>
                                <span>Signal</span>
                            </div>
                            <div class="cnb-promobox-feature">
                                <div class="cnb-promobox-feature-check">✓</div>
                                <span>Viber</span>
                            </div>
                            <div class="cnb-promobox-feature">
                                <div class="cnb-promobox-feature-check">✓</div>
                                <span>Links</span>
                            </div>
                            <div class="cnb-promobox-feature">
                                <div class="cnb-promobox-feature-check">✓</div>
                                <span>And many more!</span>
                            </div>',
                            '✨',
                            'Enable it now',
                            '<strong>100% Free</strong>',
                            'Create Account',
                            ( new CnbAdminFunctions() )->cnb_legacy_upgrade_page()
                    );
                    ?>
                </div>
                <div class="cnb-on-active-tab <?php echo esc_attr( $adminFunctions->is_active_tab( 'extra_options' ) ) ?>" data-tab-name="extra_options">
                    <?php
                    ( new CnbAdminFunctions() )->cnb_promobox(
                            'Custom buttons',
                            'purple',
                            'Make It Truly Yours',
                            '<div class="cnb-promobox-feature-group">
                                <div class="cnb-promobox-feature-icon">📸</div>
                                <div class="cnb-promobox-feature-text">
                                    Upload your own visuals
                                </div>
                            </div><div class="cnb-promobox-feature-group">
                                <div class="cnb-promobox-feature-icon">🎭</div>
                                <div class="cnb-promobox-feature-text">
                                    Select different icons
                                </div>
                            </div>',
                            '🎨',
                            'Unlock with PRO',
                            'Try 14 days free',
                            'Upgrade Now',
                            ( new CnbAdminFunctions() )->cnb_legacy_upgrade_page()
                    );

                    ?>
                </div>
                <div class="cnb-on-active-tab <?php echo esc_attr( $adminFunctions->is_active_tab( 'scheduler' ) ) ?>" data-tab-name="scheduler">
                    <?php
                    ( new CnbAdminFunctions() )->cnb_promobox(
                            'Scheduler',
                            'blue',
                            'Smart Scheduling,<br>Smarter Conversions',
                            '<div class="cnb-promobox-feature">
                                <div class="cnb-promobox-feature-check">✓</div>
                                <span>Automatically switch buttons based on your hours</span>
                            </div>
                            <div class="cnb-promobox-feature">
                                <div class="cnb-promobox-feature-check">✓</div>
                                <span>Never miss a lead again</span>
                            </div>',
                            '🕙',
                            'Unlock with PRO',
                            'Try 14 days free',
                            'Upgrade Now',
                            ( new CnbAdminFunctions() )->cnb_legacy_upgrade_page()
                    );
                    ?>
                </div>
            </div>
        </div>

        <?php
    }

}
