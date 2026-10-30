<?php

namespace cnb\utils;

// don't load directly
use cnb\admin\action\CnbActionType;

defined( 'ABSPATH' ) || die( '-1' );

class CnbAdminFunctions {
    /**
     * Get the active tab name (?tab=<name>)
     *
     * @return string
     */
    function get_active_tab_name() {
        $cnb_utils = new CnbUtils();

        return $cnb_utils->get_query_val( 'tab', 'basic_options' );
    }

    /**
     * Returns the CSS class used for active tabs
     *
     * @param $tab_name string name of tab to check
     *
     * @return string
     */
    function is_active_tab( $tab_name ) {
        $active_tab = $this->get_active_tab_name();

        return $active_tab === $tab_name ? 'nav-tab-active' : '';
    }

    /**
     * Return an array of all ButtonTypes
     *
     * @return string[] array of ButtonTypes to their nice names
     */
    function cnb_get_button_types() {
        return array(
            'SINGLE' => 'Single button',
            'FULL'   => 'Buttonbar',
            'MULTI'  => 'Multibutton',
            'DOTS'   => 'Dots',
            'FLOWER' => 'Flower',
        );
    }

    /**
     * Return an array of all ActionTypes
     *
     * Note(s):
     * - This is NOT in alphabetical order, but rather in order of
     *   what feels more likely to be chosen
     *
     * @return array<string, CnbActionType> of ActionType to their nice names
     */
    function cnb_get_action_types(): array {
        $all_types = array(
            'PHONE'    => new CnbActionType('PHONE', 'Phone', array( 'STARTER', 'PRO', 'FREE' )),
            'BOOKING'  => new CnbActionType('BOOKING', 'Booking slots', array( 'PRO' )),
            'CHAT'     => new CnbActionType('CHAT', 'Live chat', array( 'PRO' )),
            'EMAIL'    => new CnbActionType('EMAIL', 'Email', array( 'STARTER', 'PRO', 'FREE' )),
            'SMS'      => new CnbActionType('SMS', 'SMS/Text', array( 'STARTER', 'PRO', 'FREE' )),
            'WHATSAPP' => new CnbActionType('WHATSAPP', 'WhatsApp', array( 'STARTER', 'PRO', 'FREE' )),
            'FACEBOOK' => new CnbActionType('FACEBOOK', 'Messenger', array( 'STARTER', 'PRO', 'FREE' )),
            'SIGNAL'   => new CnbActionType('SIGNAL', 'Signal', array( 'STARTER', 'PRO', 'FREE' )),
            'TELEGRAM' => new CnbActionType('TELEGRAM', 'Telegram', array( 'STARTER', 'PRO', 'FREE' )),
            'ANCHOR'   => new CnbActionType('ANCHOR', 'Scroll to point', array( 'STARTER', 'PRO', 'FREE' )),
            'LINK'     => new CnbActionType('LINK', 'Link', array( 'STARTER', 'PRO', 'FREE' )),
            'MAP'      => new CnbActionType('MAP', 'Location', array( 'STARTER', 'PRO', 'FREE' )),
            'TALLY'    => new CnbActionType('TALLY', 'Tally form window', array( 'PRO', 'FREE' )),
            'IFRAME'   => new CnbActionType('IFRAME', 'Content window', array( 'PRO' )),
            'INTERCOM' => new CnbActionType('INTERCOM', 'Intercom chat', array( 'PRO' )),
            'ZALO'     => new CnbActionType('ZALO', 'Zalo', array( 'STARTER', 'PRO', 'FREE' )),
            'VIBER'    => new CnbActionType('VIBER', 'Viber', array( 'STARTER', 'PRO', 'FREE' )),
            'LINE'     => new CnbActionType('LINE', 'Line', array( 'STARTER', 'PRO', 'FREE' )),
            'WECHAT'   => new CnbActionType('WECHAT', 'WeChat', array( 'STARTER', 'PRO', 'FREE' )),
        );

        return apply_filters('cnb_get_action_types', $all_types);
    }

    function get_display_modes() {
        return array(
            'MOBILE_ONLY' => 'Mobile only',
            'DESKTOP_ONLY' => 'Desktop only',
            'ALWAYS' => 'All screens',
        );
    }

    function cnb_get_condition_filter_types() {
        return array(
            'INCLUDE' => 'Display the button',
            'EXCLUDE' => 'Hide the button',
        );
    }

    function cnb_get_condition_types() {
        //TODO Check the ROLE_CHAT_USER and only include the chat condition if the user has the role

        $all_types = array(
            'URL' => array(
                'name' => 'Page URL',
                'proOnly' => false,
                ),
            'GEO' => array(
                'name' => 'Visitor location',
                'proOnly' => true,
                ),
            'CHAT' => array(
                'name' => 'Chat',
                'proOnly' => true,
            ),
        );
        return apply_filters('cnb_get_condition_types', $all_types);
    }

    /**
     * Only users with the CHAT_USER role can create CHAT conditions
     *
     * @param array $condition_types
     *
     * @return array
     */
    function filter_condition_types( $condition_types ) {
        $chat_enabled = (new CnbUtils())->is_chat_api_enabled();

        // remove CHAT key if chat is not enabled for this user
        if ( !$chat_enabled ) {
            unset( $condition_types['CHAT'] );
        }

        return $condition_types;
    }

    /**
     * These apply to URL only
     * @return array[]
     */
    function cnb_get_condition_match_types_url() {
        return array(
            'SIMPLE'    => array(
                'name' => 'Page path starts with',
                'plans' => array( 'STARTER', 'PRO', 'FREE' ),
            ),
            'EXACT'     => array(
                'name' => 'Page URL is',
                'plans' => array( 'STARTER', 'PRO', 'FREE' ),
            ),
            'SUBSTRING' => array(
                'name' => 'Page URL contains',
                'plans' => array( 'STARTER', 'PRO', 'FREE' ),
            ),
            'REGEX'     => array(
                'name' => 'Page URL matches RegEx',
                'plans' => array( 'PRO', 'FREE' ),
            ),
        );
    }

    /**
     * These apply to GEO only
     *
     * @return string[]
     */
    function cnb_get_condition_match_types_geo() {
        return array(
            'COUNTRY_CODE'    => 'Country code is',
        );
    }

    /**
     * These apply to GEO only
     *
     * @return string[]
     */
    function cnb_get_condition_match_types_chat() {
        return array(
            'AGENTS_AVAILABLE'    => 'Agents are available',
        );
    }
    /**
     * @param array $original Array of "daysOfWeek", index 0 == Monday, values should be strings and contain "true"
     * in order to be evaulated correctly.
     *
     * @return array cleaned up array with proper booleans for the days.
     */
    function cnb_create_days_of_week_array( $original ) {
        // If original does not exist, leave it as it is
        if ( ! is_array( $original ) ) {
            return $original;
        }

        // Default everything is NOT selected, then we enable only those days that are passed in via $original
        $result = array( false, false, false, false, false, false, false );
        foreach ( $result as $day_of_week_index => $day_of_week ) {
            $day_of_week_is_enabled       = isset( $original[ $day_of_week_index ] ) && ( $original[ $day_of_week_index ] === 'true' || $original[ $day_of_week_index ] === true );
            $result[ $day_of_week_index ] = $day_of_week_is_enabled;
        }

        return $result;
    }

    /**
     * <p>Echo the promobox.</p>
     * <p>The CTA block is optional and displays only when there's a link provided or $cta_button_text = 'none'.</p>
     * <p>Defaut CTA text is "Let's go". Default <code>$icon</code> is flag (value should be a dashicon name)</p>
     *
     * <p><strong>NOTE: $body and $cta_pretext are NOT escaped and are assumed to be pre-escaped (or contain no User input)</strong></p>
     *
     * @param $cta_button_text string
     * @param $color string
     * @param $headline string Assumed to be pre-escaped HTML (or static HTML), so this will not be (re)escaped
     * @param $body string Assumed to be pre-escaped HTML, so this will not be (re)escaped
     * @param $icon string
     * @param $cta_pretext string Assumed to be pre-escaped HTML, so this will not be (re)escaped
     * @param $cta_pretext_big string Assumed to be pre-escaped HTML, so this will not be (re)escaped
     * @param $cta_button_link string URL
     *
     * @return void It <code>echo</code>s html output of the promobox
     */
    function cnb_promobox( $tag, $color, $headline, $body, $icon = '✨', $cta_pretext = null, $cta_pretext_big = null, $cta_button_text = 'Upgrade Now', $cta_button_link = null ) {

        echo '<div class="cnb-promobox-container cnb-promobox-' . esc_attr( $color ) . '">
            <div class="cnb-promobox-content">
                <div class="cnb-promobox-header">
                    <div class="cnb-promobox-icon">' . esc_attr( $icon ) . '</div>
                    <div class="cnb-promobox-header-text">' . esc_attr( $tag ) . '</div>
                </div>

                <div class="cnb-promobox-headline">' .
                // phpcs:ignore WordPress.Security
                    $headline
                . '</div>

                <div class="cnb-promobox-features">' .
                    // phpcs:ignore WordPress.Security
                    $body
                . '</div>

                <div class="cnb-promobox-cta-section">
                    <div class="cnb-promobox-trial-text">' .
                    // phpcs:ignore WordPress.Security
                    $cta_pretext
                    . '</div>
                    <div class="cnb-promobox-trial-days">' .
                    // phpcs:ignore WordPress.Security
                    $cta_pretext_big
                    . '</div>
                    <a href="' . esc_url( $cta_button_link ) . '" class="cnb-promobox-upgrade-btn">' . esc_html( $cta_button_text ) . '</a>
                </div>
            </div>
        </div>';
    }

    /**
     * <p>Echo the button position picker as a visual grid instead of a list of radio buttons.</p>
     *
     * <p>The grid is drawn as a mock page: every cell sits where the button would sit on the
     * visitor's screen, so the position is read from the layout rather than from a label.
     * The selected state (tile highlight and the caption naming the position) is pure CSS via
     * <code>input:checked + label</code>, and the caption is hidden by default in the
     * stylesheet. Nothing here depends on JavaScript, so the correct tile is already
     * highlighted on first paint.</p>
     *
     * <p>Slots are fixed: <code>full_top</code>, <code>top_left</code>,
     * <code>top_center</code>, <code>top_right</code>, <code>middle_left</code>,
     * <code>middle_center</code>, <code>middle_right</code>, <code>bottom_left</code>,
     * <code>bottom_center</code>, <code>bottom_right</code>, <code>full_bottom</code>.
     * A slot that is not passed in renders as an empty cell so the grid keeps its page shape,
     * except for the two full-width rows, which are dropped entirely. A button type with no
     * side positions at all (the full-width bar, which only sits top or bottom) gets a drawn
     * page between its two bars instead of an empty 3x3 body.</p>
     *
     * @param $field_name string The <code>name</code> attribute shared by the radio group
     * @param $current string|null The currently selected value
     * @param $placements array Map of slot => array( 'value' => string, 'label' => string )
     * @param $id_prefix string Prefix used to build the input ids (must be unique on the page)
     *
     * @return void It <code>echo</code>s the html output of the picker
     */
    function cnb_placement_picker( $field_name, $current, $placements, $id_prefix = 'cnb-placement' ) {
        $body_rows = array(
            array( 'top_left', 'top_center', 'top_right' ),
            array( 'middle_left', 'middle_center', 'middle_right' ),
            array( 'bottom_left', 'bottom_center', 'bottom_right' ),
        );

        // Does this button type have any positions along the sides of the page?
        $has_body = false;
        foreach ( $body_rows as $body_row ) {
            foreach ( $body_row as $slot ) {
                if ( isset( $placements[ $slot ] ) ) {
                    $has_body = true;
                    break 2;
                }
            }
        }
        $has_bars = isset( $placements['full_top'] ) || isset( $placements['full_bottom'] );

        echo '<div class="cnb-placement-picker"><div class="cnb-placement-grid">';

        $this->cnb_placement_tile( $placements, 'full_top', true, $field_name, $current, $id_prefix );

        if ( $has_body ) {
            foreach ( $body_rows as $body_row ) {
                foreach ( $body_row as $slot ) {
                    $this->cnb_placement_tile( $placements, $slot, false, $field_name, $current, $id_prefix );
                }
            }
        } elseif ( $has_bars ) {
            // A full-width button only sits against the top or the bottom edge, so the
            // 3x3 body is empty. Without something between them the two bars read as two
            // loose dashes rather than as the top and the bottom of a page, so draw the
            // page itself here. It is decoration, never a choice.
            echo '<div class="cnb-placement-page" aria-hidden="true">'
                . '<span></span><span></span><span></span>'
                . '</div>';
        }

        $this->cnb_placement_tile( $placements, 'full_bottom', true, $field_name, $current, $id_prefix );

        echo '</div></div>';
    }

    /**
     * One cell of the placement grid: either a selectable tile, or a placeholder keeping
     * the page outline intact where nothing can be placed.
     *
     * @param $placements array The full slot map handed to cnb_placement_picker()
     * @param $slot string The slot this cell represents
     * @param $is_wide boolean Whether the cell spans the full width of the grid
     * @param $field_name string The `name` attribute shared by the radio group
     * @param $current string|null The currently selected value
     * @param $id_prefix string Prefix used to build the input id
     *
     * @return void It <code>echo</code>s the html output of the cell
     */
    private function cnb_placement_tile( $placements, $slot, $is_wide, $field_name, $current, $id_prefix ) {
        $wide_class = $is_wide ? ' cnb-placement-wide' : '';

        if ( ! isset( $placements[ $slot ] ) ) {
            // A full-width row nobody can pick is dropped entirely; a gap in the 3x3 body
            // (the middle of the page) stays, so the grid keeps its page shape.
            if ( ! $is_wide ) {
                echo '<div class="cnb-placement-empty" aria-hidden="true"></div>';
            }

            return;
        }

        $placement = $placements[ $slot ];
        $input_id  = $id_prefix . '-' . $slot;

        if ( $is_wide ) {
            // A full-width bar: the marker's shape says what the button looks like, and the
            // drawn page above/below it already says which edge it sits against.
            $marker = '<span class="cnb-placement-bar" aria-hidden="true"></span>';
        } else {
            // An arrow pointing at the corner or edge the button sits against. The cell's
            // place in the grid says it too, but the arrow makes "middle left" and "left
            // corner" tell themselves apart without counting rows. One glyph, rotated per
            // slot in CSS.
            $marker = '<span class="cnb-placement-arrow cnb-placement-arrow-' . esc_attr( $slot ) . '" aria-hidden="true">'
                . '<svg viewBox="0 0 16 16" width="15" height="15" focusable="false" aria-hidden="true">'
                . '<path d="M8 2 L13 7.5 H10 V13.5 H6 V7.5 H3 Z" fill="currentColor"/>'
                . '</svg>'
                . '</span>';
        }

        echo '<div class="cnb-placement-option' . esc_attr( $wide_class ) . '">'
            . '<input type="radio" id="' . esc_attr( $input_id ) . '"'
            . ' name="' . esc_attr( $field_name ) . '"'
            . ' value="' . esc_attr( $placement['value'] ) . '"'
            . checked( $placement['value'], $current, false ) . '>'
            . '<label for="' . esc_attr( $input_id ) . '" title="' . esc_attr( $placement['label'] ) . '">'
            // phpcs:ignore WordPress.Security -- static markup built above
            . $marker
            . '<span class="screen-reader-text">' . esc_html( $placement['label'] ) . '</span>'
            . '<span class="cnb-placement-caption" aria-hidden="true">' . esc_html( $placement['label'] ) . '</span>'
            . '</label>'
            . '</div>';
    }

    /**
     *
     * Returns the url for the Upgrade to cloud page
     *
     * @return string upgrade page url
     */
    function cnb_legacy_upgrade_page() {
        $url = admin_url( 'admin.php' );

        return add_query_arg( 'page', 'call-now-button-upgrade', $url );
    }
}
