<?php

namespace cnb\admin\chat;

// don't load directly
defined( 'ABSPATH' ) || die( '-1' );

use cnb\utils\CnbUtils;

/**
 * The "here's what Live chat is" page.
 *
 * Written for the same reader as the getting-started, free-account and PRO
 * upgrade screens: someone who runs a salon, a garage or a one-van plumbing
 * business, is here because they want more enquiries, and has never had to
 * care what "multi-agent support" or "real-time communication" mean. So the
 * page is built the way those three are -- white cards on the onboarding
 * stylesheet, one idea per card, a benefit in the heading and the product
 * detail underneath -- rather than as a product announcement.
 *
 * Two things this reader worries about before anything else, and which the
 * old page never addressed: "do I have to sit and watch a chat window all
 * day", and "what does it cost me". Both are answered on the page rather
 * than left to be discovered.
 *
 * The hooks the JS reaches for are kept exactly as they were: the consent
 * checkbox (#cnb-accept-privacy-policy), the button it enables
 * (#cnb-enable-chat) and the feedback notice (#cnb-enable-chat-feedback).
 */
class CnbChatMarketingView {

    public function render() {
        // Remove the notice, this payment page will explain it further
        add_filter( 'cnb_admin_notice_filter', function ( $notice ) {
            if ( $notice && $notice->name === 'cnb-pro-chat-notice' ) return null;
            if ( $notice && $notice->name === 'cnb-starter-chat-notice' ) return null;
            if ( $notice && $notice->name === 'cnb-show-advanced-notice' ) return null;

            return $notice;
        } );

        add_action( 'cnb_header_name', array( $this, 'header' ) );
        do_action( 'cnb_header' );

        $this->render_content();

        do_action( 'cnb_footer' );
    }

    public function header() {
        echo 'Live Chat';
    }

    private function render_content() {
        global $cnb_domain;

        ?>
        <div class="cnb-onboarding cnb-onboarding--chat">

            <div class="cnb-onb-card cnb-onb-hero">
                <div class="cnb-onb-hero-icon cnb-font-icon">
                    <i>chat</i>
                </div>
                <p class="cnb-onb-section-label cnb-onb-section-label--accent">PRO &middot; Beta</p>
                <h1>Catch the visitors who won't pick up the phone</h1>
                <p>Plenty of people will read your page, wonder about a price or an
                    appointment, and leave without ever asking. Live chat gives them
                    somewhere to type that question, and gives you an enquiry you would
                    otherwise never have heard about.</p>
            </div>

            <?php
            $this->render_how_it_works();
            $this->render_what_you_get();
            $this->render_faq();
            $this->render_cta( $cnb_domain );
            ?>

        </div>

        <?php
        // Enqueue the chat marketing script
        wp_enqueue_script( CNB_SLUG . '-chat-marketing' );
    }

    /**
     * Three steps, because "live chat" means something slightly different on
     * every website that has one and the reader needs to picture theirs.
     *
     * @return void
     */
    private function render_how_it_works() {
        ?>
        <div class="cnb-onb-card">
            <h2>How it works</h2>
            <p>Three things happen, and only the last one needs you.</p>

            <div class="cnb-onb-steps">
                <div class="cnb-onb-step">
                    <span class="cnb-onb-step-number">1</span>
                    <h3>You put a chat button on your site</h3>
                    <p>Live chat is an action, the same as a phone number or a WhatsApp
                        link. Add it to a button and you're done. Nothing to install, no
                        code to paste.</p>
                </div>
                <div class="cnb-onb-step">
                    <span class="cnb-onb-step-number">2</span>
                    <h3>A visitor types their question</h3>
                    <p>They get the greeting you wrote, ask what they want to know, and
                        never have to leave your page to do it.</p>
                </div>
                <div class="cnb-onb-step">
                    <span class="cnb-onb-step-number">3</span>
                    <h3>You answer when you can</h3>
                    <p>New messages show up in your browser and in your inbox. You can
                        say up front how quickly you normally reply.</p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * The rest of it, one line each -- the same "And also" shape the PRO
     * upgrade page uses, so the two pages read as one product.
     *
     * @return void
     */
    private function render_what_you_get() {
        ?>
        <div class="cnb-onb-card">
            <h2>What you get</h2>
            <div class="cnb-onb-extras">
                <div class="cnb-onb-extra">
                    <h4>A greeting in your own words</h4>
                    <p>Write what people see when the chat opens. Each line arrives as its
                        own message, so it reads like a person rather than a form.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>Say when you'll get back to them</h4>
                    <p>A line like "usually replies within an hour" means nobody sits
                        waiting for an answer that's coming this evening.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>A nudge while you're working</h4>
                    <p>Your browser lets you know a message came in, even once you've
                        clicked away to something else.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>Straight to the conversation</h4>
                    <p>The email we send links to that exact chat, so you're not hunting
                        for which one it was.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>Answer from wherever you are</h4>
                    <p>Live chat lives in your NowButtons account, so you can reply from
                        your laptop, a tablet or your phone.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>More than one of you can answer</h4>
                    <p>Whoever is free picks it up. Handy when the person holding the
                        phone isn't the person sat at a desk.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>A count on the button</h4>
                    <p>Show a small badge with the number of unread replies, so someone
                        coming back to your site notices you answered.</p>
                </div>
                <div class="cnb-onb-extra">
                    <h4>Ask people to agree first</h4>
                    <p>If you need it, visitors tick your privacy policy or terms before
                        they can send. You choose the wording and the links.</p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * The questions that come before switching something on.
     *
     * @return void
     */
    private function render_faq() {
        $cnb_utils   = new CnbUtils();
        $support_url = $cnb_utils->get_support_url( 'contact/', 'chat-marketing', 'faq-contact' );
        ?>
        <div class="cnb-onb-card cnb-onb-why">
            <h2>Questions people ask us</h2>

            <h3>Do I have to sit and watch it all day?</h3>
            <p>No. Tell people how quickly you normally reply and then answer when you get
                a moment. Your browser and your inbox both let you know when something has
                come in, so you're not refreshing a page to check.</p>

            <h3>What does it cost?</h3>
            <p>Nothing on top of PRO while it's in beta. When Live chat is finished we'll
                set the price and what's included then, and we'll tell you before anything
                changes for you.</p>

            <h3>What happens to the messages people send?</h3>
            <p>They're stored and handled by NowButtons so that you can read them and reply.
                What that involves is set out in our
                <a href="https://nowbuttons.com/legal/privacy/" target="_blank" rel="noopener noreferrer">Privacy
                    Policy</a>.</p>

            <h3>Do I need someone technical to set it up?</h3>
            <p>No. It's set up from this dashboard, exactly the way you set up any other
                button. There's nothing to install and no code to paste anywhere.</p>

            <h3>What if it turns out not to be for me?</h3>
            <p>Take the Live chat action off your button, or swap it back to a phone or
                WhatsApp button. Nothing else about your buttons changes.</p>

            <h3>I have a question that isn't here.</h3>
            <p><a href="<?php echo esc_url( $support_url ) ?>" target="_blank" rel="noopener">Ask
                    us</a>. A real person reads it.</p>
        </div>
        <?php
    }

    /**
     * The one thing to act on, in the one place on the page that asks for it.
     *
     * @param $cnb_domain CnbDomain|null
     *
     * @return void
     */
    private function render_cta( $cnb_domain ) {
        $is_pro = $cnb_domain && $cnb_domain->type == 'PRO';

        if ( ! $is_pro ) {
            $this->render_cta_upgrade();

            return;
        }

        $cnb_utils = new CnbUtils();
        if ( $cnb_utils->is_chat_api_enabled() ) {
            $this->render_cta_already_on();

            return;
        }

        $this->render_cta_enable();
    }

    /**
     * PRO, chat not switched on yet: the beta opt-in.
     *
     * The three bullets are the acknowledgement the tick box records, so they
     * stay next to it. Everything else the old wall of text carried -- cost,
     * privacy, getting back out again -- has moved up into the questions,
     * where someone deciding actually reads it.
     *
     * @return void
     */
    private function render_cta_enable() {
        ?>
        <div class="cnb-onb-card cnb-onb-hero cnb-onb-chat-cta">
            <h2>Ready to switch it on?</h2>
            <p>Live chat is included in your PRO plan while it's in beta, at no extra
                cost.</p>

            <div class="cnb-onb-chat-consent">
                <div class="cnb-onb-chat-consent-check">
                    <input type="checkbox" id="cnb-accept-privacy-policy" name="accept_privacy_policy">
                    <label for="cnb-accept-privacy-policy">
                        I understand Live chat is still in beta, which means:
                        <ul>
                            <li>It's still being built, so things will move around, including
                                what's included and what it costs once it's finished.</li>
                            <li>Some parts of it may become a paid extra later on.</li>
                            <li>Telling us what works and what doesn't is the point of a beta,
                                and it's what shapes the finished thing.</li>
                        </ul>
                    </label>
                </div>
                <p class="cnb-onb-chat-consent-note">Switching it on means chat messages are
                    stored and handled as described in our
                    <a href="https://nowbuttons.com/legal/privacy/" target="_blank" rel="noopener noreferrer">Privacy
                        Policy</a>.</p>
            </div>

            <p class="cnb-onb-chat-action">
                <button id="cnb-enable-chat" class="cnb-onb-chat-button" disabled>Turn on Live chat</button>
            </p>

            <div id="cnb-enable-chat-feedback" class="notice" style="display: none;">
                <p></p>
            </div>
        </div>
        <?php
    }

    /**
     * PRO, chat already switched on.
     *
     * @return void
     */
    private function render_cta_already_on() {
        ?>
        <div class="cnb-onb-card cnb-onb-hero cnb-onb-chat-cta">
            <h2>Live chat is switched on</h2>
            <p>Add the Live chat action to a button and your visitors can start typing
                straight away.</p>

            <p class="cnb-onb-chat-action">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CNB_SLUG . '&action=new' ) ); ?>"
                        class="cnb-onb-chat-button">Create a button with Live chat</a>
            </p>
        </div>
        <?php
    }

    /**
     * Not on PRO.
     *
     * The old copy listed nine PRO features in one breath. Three of them,
     * named the way the upgrade page names them, is enough to get someone to
     * the page where the whole list and the price live together.
     *
     * @return void
     */
    private function render_cta_upgrade() {
        ?>
        <div class="cnb-onb-card cnb-onb-hero cnb-onb-chat-cta">
            <h2>Live chat comes with PRO</h2>
            <p>Along with a button that only shows while you're open, a WhatsApp chat that
                starts on your own website, and room for more than one way to reach you.</p>

            <p class="cnb-onb-chat-action">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . CNB_SLUG . '-domains&action=upgrade' ) ); ?>"
                        class="cnb-onb-chat-button">See what PRO costs</a>
            </p>
        </div>
        <?php
    }
}
