<?php

namespace cnb\admin\onboarding;

// don't load directly
defined( 'ABSPATH' ) || die( '-1' );

/**
 * Shared data for the two "no cloud account yet" conversion screens: the
 * getting-started splash and the legacy upgrade page. Both show the same
 * "here's what connecting unlocks" icon grid, so the ligature name, brand
 * color and label per action type live here once instead of drifting
 * between two copies.
 */
class CnbOnboardingActions {

    /**
     * Ligatures of the action types that don't open a conversation.
     *
     * @var string[]
     */
    private static $page_action_icons = array( 'directions', 'link', 'anchor' );

    /**
     * The action types a free NowButtons (Starter) account unlocks — i.e. every
     * Starter-plan action except PHONE, which already works without an account.
     * Ligature names match CnbUtils::cnb_actiontype_to_icontext(); keep them in
     * sync if that function's mapping ever changes.
     *
     * @return array<int, array{icon:string, color:string, label:string}>
     */
    public static function get_unlockable_actions() {
        return array(
            array( 'icon' => 'whatsapp', 'color' => '#25d366', 'label' => 'WhatsApp' ),
            array( 'icon' => 'facebook_messenger', 'color' => '#1778f2', 'label' => 'Messenger' ),
            array( 'icon' => 'telegram', 'color' => '#0088cc', 'label' => 'Telegram' ),
            array( 'icon' => 'signal', 'color' => '#3A76F0', 'label' => 'Signal' ),
            array( 'icon' => 'viber', 'color' => '#59267c', 'label' => 'Viber' ),
            array( 'icon' => 'line', 'color' => '#06c755', 'label' => 'Line' ),
            array( 'icon' => 'zalo', 'color' => '#0573ff', 'label' => 'Zalo' ),
            array( 'icon' => 'wechat', 'color' => '#7bb32e', 'label' => 'WeChat' ),
            array( 'icon' => 'chat', 'color' => '#374151', 'label' => __( 'SMS/Text', 'call-now-button' ) ),
            array( 'icon' => 'email', 'color' => '#374151', 'label' => __( 'Email', 'call-now-button' ) ),
            array( 'icon' => 'directions', 'color' => '#374151', 'label' => __( 'Location', 'call-now-button' ) ),
            array( 'icon' => 'link', 'color' => '#374151', 'label' => __( 'URLs', 'call-now-button' ) ),
            array( 'icon' => 'anchor', 'color' => '#374151', 'label' => __( 'Scroll', 'call-now-button' ) ),
        );
    }

    /**
     * Just the ways a person can contact the business: the action types above,
     * minus the three that go somewhere or do something on the page rather than
     * opening a conversation (Location, URLs, Scroll).
     *
     * Used where the icons stand in for the idea "more ways to be reached" with
     * no labels to explain them, so every icon in the row has to make that point
     * on its own.
     *
     * @return array<int, array{icon:string, color:string, label:string}>
     */
    public static function get_contact_actions() {
        return array_values(
            array_filter(
                self::get_unlockable_actions(),
                function ( $action ) {
                    return ! in_array( $action['icon'], self::$page_action_icons, true );
                }
            )
        );
    }

    /**
     * The other side of get_contact_actions(): the action types that go
     * somewhere or do something on the page (Location, URLs, Scroll).
     *
     * @return array<int, array{icon:string, color:string, label:string}>
     */
    public static function get_page_actions() {
        return array_values(
            array_filter(
                self::get_unlockable_actions(),
                function ( $action ) {
                    return in_array( $action['icon'], self::$page_action_icons, true );
                }
            )
        );
    }

    /**
     * The "what an account adds" grid, in two labelled rows: the ways people
     * can reach you, then the actions that do something on the page. Brand
     * apps keep their own colors and the generic actions are slate, so the
     * labels say why the two rows look different.
     *
     * Shared by the getting-started screen and the free-account page, so
     * someone who goes from one to the other sees the same pitch.
     */
    public static function render_grouped_grid() {
        ?>
        <p class="cnb-onb-action-group-label"><?php esc_html_e( 'Ways to reach you', 'call-now-button' ) ?></p>
        <?php self::render_grid( self::get_contact_actions() ); ?>

        <p class="cnb-onb-action-group-label"><?php esc_html_e( 'Also on your buttons', 'call-now-button' ) ?></p>
        <?php self::render_grid( self::get_page_actions() ); ?>
        <?php
    }

    /**
     * One row of action types: a badge in the channel's color with its name under it.
     *
     * @param array<int, array{icon:string, color:string, label:string}> $actions
     */
    private static function render_grid( $actions ) {
        ?>
        <div class="cnb-onb-actions-grid cnb-onb-actions-grid--wide cnb-onb-actions-grid--grouped">
            <?php foreach ( $actions as $action ) : ?>
                <div class="cnb-onb-action-item">
                    <div class="cnb-onb-action-badge cnb-font-icon">
                        <i style="color:<?php echo esc_attr( $action['color'] ) ?>"><?php echo esc_html( $action['icon'] ) ?></i>
                    </div>
                    <span><?php echo esc_html( $action['label'] ) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }
}
