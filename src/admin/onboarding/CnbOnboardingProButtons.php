<?php

namespace cnb\admin\onboarding;

// don't load directly
defined( 'ABSPATH' ) || die( '-1' );

/**
 * The PRO button types, shown as pictures rather than described in words.
 *
 * "Buttonbar", "Multibutton", "Button Dots" and "Button Flower" are product names
 * that mean nothing to someone who has not seen them, and three of the four are
 * about placement or behaviour rather than appearance, which a sentence cannot
 * convey. Two of them only differ from a plain button once they are opened, so
 * those two use the existing animations instead of a still.
 *
 * The images are the same ones the button editor uses to pick a button type
 * (class-button-edit-table.php), so this adds no new assets: one transparent
 * 284x304 canvas each, with the button placed where it would sit on a page.
 */
class CnbOnboardingProButtons {

    /**
     * The 'blurb' is only used where there is room for a sentence (the PRO
     * upgrade page); the compact strip below shows the label alone. It lives
     * here so a shape cannot end up described one way on one screen and
     * another way on the next.
     *
     * @return array<int, array{file:string, label:string, alt:string, blurb:string}>
     */
    public static function get_button_types() {
        return array(
            array(
                'file'  => 'button-new-buttonbar.png',
                'label' => 'Buttonbar',
                'alt'   => 'A bar across the bottom of the screen holding several buttons side by side.',
                'blurb' => 'A bar across the bottom or top of the page holding up to five options, always in view.',
            ),
            array(
                'file'  => 'button-new-multibutton.gif',
                'label' => 'Multibutton',
                'alt'   => 'One button in the corner that opens upwards into a labelled list of ways to get in touch.',
                'blurb' => 'One button in the corner. Tap it and your options fan out, each with its own label.',
            ),
            array(
                'file'  => 'button-new-dots.png',
                'label' => 'Button Dots',
                'alt'   => 'A row of separate round buttons along the bottom of the screen.',
                'blurb' => 'A short row of round buttons. No words, just clear icons, in any corner or edge you like.',
            ),
            array(
                'file'  => 'button-new-flower.gif',
                'label' => 'Button Flower',
                'alt'   => 'One button in the corner that opens into a fan of smaller round buttons.',
                'blurb' => 'Like the Multibutton, but the options open in a circle around it. Takes up almost no room until it\'s used.',
            ),
        );
    }

    /**
     * Renders the strip of button-type thumbnails.
     *
     * @param string $intro The line above the strip. Pass an empty string where
     *                      the surrounding copy has already named the four types,
     *                      so the strip does not introduce them a second time.
     *
     * @return void
     */
    public static function render( $intro = 'The button types PRO unlocks:' ) {
        ?>
        <div class="cnb-onb-pro-buttons">
            <?php if ( $intro ) : ?>
                <p class="cnb-onb-pro-buttons-intro"><?php echo esc_html( $intro ) ?></p>
            <?php endif; ?>
            <ul class="cnb-onb-pro-buttons-grid">
                <?php foreach ( self::get_button_types() as $type ) : ?>
                    <li>
                        <span class="cnb-onb-pro-button-shot">
                            <img src="<?php echo esc_url( plugins_url( 'resources/images/' . $type['file'], CNB_PLUGINS_URL_BASE ) ) ?>"
                                    alt="<?php echo esc_attr( $type['alt'] ) ?>" loading="lazy"/>
                        </span>
                        <span class="cnb-onb-pro-button-label"><?php echo esc_html( $type['label'] ) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
    }
}
