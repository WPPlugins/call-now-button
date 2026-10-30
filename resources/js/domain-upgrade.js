function cnb_domain_upgrade_hide_notice() {
    const cnb_notice = jQuery('.cnb-message');
    const message = jQuery('.cnb-error-message').text();
    if (!message) {
        cnb_notice.hide();
    }
}

function cnb_stripe_hide_message() {
    const cnb_notice = jQuery('.cnb-message')
    cnb_notice.hide()
}

function cnb_stripe_show_message(type = 'success', message = '') {
    const cnb_notice = jQuery('.cnb-message')

    cnb_stripe_hide_message()
    if (message) {
        jQuery('.cnb-error-message').text(message);
        cnb_notice.removeClass('notice-error notice-warning notice-success')
        cnb_notice.addClass('notice notice-' + type)
        cnb_notice.show()
    }
}

/**
 * function for the currency selector on the Upgrade page
 */
function cnb_domain_upgrade_currency() {
    jQuery(".cnb-currency-select").on('click', function () {
        jQuery(".cnb-currency-select").removeClass('nav-tab-active');
        jQuery(".currency-box").removeClass('currency-box-active');
        jQuery(this).addClass("nav-tab-active");
        const currencyType = jQuery(this).attr("data-cnb-currency");
        const currencySelector = 'currency-box-' + currencyType;
        jQuery('.' + currencySelector).addClass('currency-box-active');
    });
}

/**
 * Billing-interval switch on the Upgrade page.
 *
 * The price cards are all rendered, both intervals at once, and CSS shows the
 * ones matching the active interval. Every card in that row is something you
 * can buy, so switching what the prices say belongs to a control above them,
 * not to a card that looks purchasable but is really a tab.
 *
 * State is kept on each .cnb-onb-plans row so the copies of the form at the top
 * and the bottom of the page, and the hidden currency pane, all stay in step.
 */
function cnb_set_plan_term(term) {
    if (term !== 'yearly' && term !== 'monthly') return;

    jQuery('.cnb-onb-plans').attr('data-cnb-term-active', term);
    jQuery('.cnb-onb-term')
        .removeClass('is-active')
        .attr('aria-pressed', 'false');
    jQuery('.cnb-onb-term[data-cnb-term="' + term + '"]')
        .addClass('is-active')
        .attr('aria-pressed', 'true');
}

/**
 * Currency switch on the Upgrade page.
 *
 * Same control as the interval switch beside it, and the same approach: both
 * currency panes are already on the page, so this only decides which one shows.
 * The panes are laid out with flex, hence 'flex' rather than 'block'.
 */
function cnb_set_plan_currency(currency) {
    if (currency !== 'eur' && currency !== 'usd') return;

    jQuery('.cnb-onb-currency')
        .removeClass('is-active')
        .attr('aria-pressed', 'false');
    jQuery('.cnb-onb-currency[data-cnb-currency="' + currency + '"]')
        .addClass('is-active')
        .attr('aria-pressed', 'true');

    jQuery('.currency-box-eur').css('display', currency === 'eur' ? 'flex' : 'none');
    jQuery('.currency-box-usd').css('display', currency === 'usd' ? 'flex' : 'none');
}

function cnb_domain_upgrade_term() {
    jQuery(document).on('click', '.cnb-onb-term', function (e) {
        e.preventDefault();
        cnb_set_plan_term(jQuery(this).attr('data-cnb-term'));
    });

    jQuery(document).on('click', '.cnb-onb-currency', function (e) {
        e.preventDefault();
        cnb_set_plan_currency(jQuery(this).attr('data-cnb-currency'));
    });
}

function cnbShowStarterFeatures() {
  jQuery(".cnb-starter").show();
  jQuery(".cnbShowStarterFeatures").remove();
}

/**
 * Request a Stripe Checkout Session ID for a given domain and a selected plan
 *
 * Used on the Domain upgrade page.
 * @param planId
 */
function cnb_get_checkout(planId) {
    cnb_stripe_show_message('warning', 'Processing your request, please wait...')

    const data = {
        action: 'cnb_get_checkout',
        planId: planId,
        domainId: jQuery('#cnb_domain_id').val(),
        _ajax_nonce: cnb_get_checkout_data.nonce,
    };

    jQuery.post(ajaxurl, data, function (response) {
        cnb_goto_checkout(response)
    });
}

/**
 * Request a Stripe Checkout Session ID for a given domain and a selected plan
 *
 * Used on the Domain upgrade page.
 * @param planId Stripe ID of the price Plan
 * @param currency usd or eur
 */
function cnb_get_agency_checkout(planId, currency) {
    cnb_stripe_show_message('warning', 'Processing your agency account request, please wait...')

    const data = {
        action: 'cnb_get_agency_checkout',
        planId: planId,
        currency: currency,
        _ajax_nonce: cnb_get_agency_checkout_data.nonce
    };

    jQuery.post(ajaxurl, data, function (response) {
        cnb_goto_checkout(response)
    });
}

/**
 * The callback function once an API response for a Stripe Checkout Session ID is received.
 * @param response
 */
function cnb_goto_checkout(response) {
    if (response.status === 'success') {
        cnb_stripe_show_message('success', 'Redirecting you...')
        location.href = response.url
    } else if (response.status === 'error') {
        cnb_stripe_show_message('warning', response.message)
    }
}

/**
 * Countdown timer to be used with coupon codes
 */
function cnb_countdown_timer() {
    const ele = jQuery("#cnb-coupon-expiration-countdown")
    const countDownDate = ele.data("coupon-expiration-time") * 1000;
    if (!countDownDate) return

    const countDownInterval = setInterval(function () {
        const now = new Date().getTime();
        const distance = countDownDate - now;

        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)).toLocaleString('en-US', {
            minimumIntegerDigits: 2,
            useGrouping: false
        });
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60)).toLocaleString('en-US', {
            minimumIntegerDigits: 2,
            useGrouping: false
        });
        const seconds = Math.floor((distance % (1000 * 60)) / 1000).toLocaleString('en-US', {
            minimumIntegerDigits: 2,
            useGrouping: false
        });

        ele.text("Coupon expires in " + days + "d " + hours + "h " + minutes + "m " + seconds + "s ")

        if (distance < 0) {
            clearInterval(countDownInterval)
            ele.parent().remove()
        }
    }, 1000);
}

function cnb_show_tally_abandoned_checkout() {
    // Guard against `Tally` not being a declared global (see the identical
    // fix in resources/js/settings.js for #1484): referencing an undeclared
    // identifier throws ReferenceError instead of evaluating to falsy.
    if (typeof Tally !== 'undefined') {
        Tally.loadEmbeds();
    }
}

jQuery(function () {
    cnb_domain_upgrade_hide_notice()
    cnb_domain_upgrade_currency()
    cnb_domain_upgrade_term()
    cnb_countdown_timer()
});
