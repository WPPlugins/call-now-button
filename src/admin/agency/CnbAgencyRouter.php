<?php

namespace cnb\admin\agency;

// don't load directly
defined( 'ABSPATH' ) || die( '-1' );

class CnbAgencyRouter {
    /**
     * There is only one agency screen, so there is nothing to route.
     *
     * This used to branch on ?action, with anything other than 'upgrade'
     * rendering a standalone "buy the bundle" page. That branch never ran: the
     * menu entry in CallNowButton::admin_menu() is only registered when action
     * is 'upgrade', so any other value gets WordPress's own "you are not
     * allowed to access this page" before this class is reached. The page it
     * pointed at has been removed, and the bundle is now offered in the plan
     * picker on the PRO upgrade page, where the reader is already deciding.
     *
     * @return void
     */
    public function render() {
        do_action( 'cnb_init', __METHOD__ );
        ( new CnbAgencyViewUpgrade() )->render();
        do_action( 'cnb_finish' );
    }
}
