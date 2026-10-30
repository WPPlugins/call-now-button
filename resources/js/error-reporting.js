/**
 * Error reporting is optional and disabled by default.
 *
 * It needs to be enabled via Settings in order to take effect.
 */

// The id WordPress renders for this script tag: `wp_register_script()`
// generates `<handle>-js` from the handle registered as
// CNB_SLUG . '-error-reporting' in src/CallNowButton.php (CNB_SLUG resolves
// to 'call-now-button') - if either changes, update both call sites together.
const CNB_ERROR_REPORTING_SCRIPT_ID = 'call-now-button-error-reporting-js'

/**
 * Determines the URL this very script (error-reporting.js) was loaded from.
 *
 * `document.currentScript` is the preferred, most reliable source, but it is
 * only valid synchronously while a script is initially executing, and can be
 * null in other cases too - e.g. when an optimizer/minify plugin rewrites or
 * defers the script tag, or the code otherwise runs outside the initial
 * synchronous execution (see WP-PLUGIN-XY). Without a script URL,
 * cnb_sentry_allow_urls() falls back to the broader
 * CNB_SENTRY_FALLBACK_ALLOW_URLS plugin-directory match rather than the exact
 * origin + path this script was served from, so resolving it keeps the filter
 * as tight as possible.
 *
 * When `currentScript` is unavailable, fall back to the classic
 * getElementById-by-id polyfill: this script is registered without an
 * async/defer loading strategy (`wp_register_script(..., $in_footer = true)`
 * with no strategy set), so the browser has already inserted its `<script
 * id=... src=...>` element into the DOM by the time this file starts
 * executing.
 *
 * As a last resort - e.g. if the id above ever drifts from what WordPress
 * actually renders - scan every `<script>` tag on the page for one whose
 * `src` ends with this file's own path.
 *
 * @param {Document} doc the global `document` (passed in rather than read
 *  directly so this stays a pure, unit-testable function).
 * @return {string|undefined} this script's own src, or undefined if it could
 *  not be determined by any of the above methods.
 */
function cnb_find_own_script_url(doc) {
    if (!doc) {
        return undefined
    }

    if (doc.currentScript && doc.currentScript.src) {
        return doc.currentScript.src
    }

    const byId = typeof doc.getElementById === 'function' && doc.getElementById(CNB_ERROR_REPORTING_SCRIPT_ID)
    // Guard against some other element on the page coincidentally reusing
    // this id (ids are global to the document) and merely happening to
    // expose a truthy `.src`-like property.
    if (byId && (!byId.tagName || byId.tagName.toUpperCase() === 'SCRIPT') && byId.src) {
        return byId.src
    }

    const scripts = doc.scripts || []
    for (let i = 0; i < scripts.length; i++) {
        const src = scripts[i] && scripts[i].src
        if (src && /\/resources\/js\/error-reporting\.js(?:[?#].*)?$/.test(src)) {
            return src
        }
    }

    return undefined
}

// Captured synchronously at parse time: `document.currentScript` (used by
// cnb_find_own_script_url() above) is only valid while this script is
// initially executing, so the result must NOT be recomputed lazily inside
// any of the functions below (they all run asynchronously, by which point
// document.currentScript would be null).
//
// The `typeof document` guard is for the unit tests, which load this file
// in Node (see tests/js/error-reporting.test.js); in the browser it is
// always defined.
const cnb_error_reporting_script_url =
    (typeof document !== 'undefined' && cnb_find_own_script_url(document)) || undefined

/**
 * Hard-coded fallback used whenever our own script URL cannot be derived
 * (see cnb_sentry_allow_urls()). Deliberately not anchored to an origin, since
 * the origin is exactly what we failed to learn; it still only matches files
 * under this plugin's own directory, so unrelated theme/plugin/core scripts
 * (and inline/page-URL frames) are dropped. It matches `/plugins/call-now-button/`
 * rather than `/wp-content/plugins/...` so installs with a custom
 * WP_CONTENT_DIR / WP_PLUGIN_URL (e.g. Bedrock's `/app/plugins/`) still report.
 */
const CNB_SENTRY_FALLBACK_ALLOW_URLS = [ /\/plugins\/call-now-button\// ]

function cnb_capture_js_errors() {
    cnb_sentry_add_to_head()
    return cnb_sentry_wait()
}

function cnb_sentry_add_to_head() {
    // <script src='https://js.sentry-cdn.com/c88ed2804458402cad2a13537dac603f.min.js' crossorigin="anonymous"></script>
    const s = document.createElement("script")
    s.type = "text/javascript"
    s.async = true
    s.defer = true
    s.crossOrigin = "anonymous"
    s.src = "https://js.sentry-cdn.com/c88ed2804458402cad2a13537dac603f.min.js"
    jQuery("head").append(s)
}

function cnb_sentry_wait() {
    const timeout = 10000 //10 seconds
    const start = Date.now()
    return new Promise(cnb_wait_for_sentry)

    function cnb_wait_for_sentry(resolve, reject) {
        if (window.Sentry && window.Sentry.init)
            resolve(cnb_sentry_onload())
        else if (timeout && (Date.now() - start) >= timeout)
            reject(new Error("window.Sentry not found (after waiting for " + timeout + "ms)"))
        else
            setTimeout(cnb_wait_for_sentry.bind(this, resolve, reject), 30)
    }
}

/**
 * Sentry's default global window.onerror/onunhandledrejection handlers
 * capture EVERY uncaught error on the page, including ones thrown by
 * unrelated plugins/themes that happen to run on the same page (see
 * https://github.com/callnowbutton/wp-plugin/issues/1415). Scope capture to
 * only Call Now Button's own script files by matching the directory this
 * very script (error-reporting.js) was loaded from.
 *
 * This deliberately does NOT cover CNB's own externally-hosted preview
 * widget (`client.js`, e.g. static.callnowbutton.com, registered via
 * CnbAppRemote::get_client_js()): that ships from a separate codebase with
 * its own release lifecycle, so attributing its errors to this plugin's
 * release would just be misattribution in the other direction. It's also
 * loaded without a `crossorigin` attribute, so browsers normally report its
 * errors as opaque, filename-less "Script error." events that this filter
 * can't (and doesn't need to) match against anyway.
 *
 * Tradeoff: because allowUrls only matches the top-most stack frame, an
 * error thrown inside jQuery, WordPress core JS, or any other third-party/
 * cross-origin script is dropped even when a CNB code path triggered it -
 * accepted here in exchange for eliminating third-party noise.
 *
 * The events allowUrls can't filter (no derivable URL at all) are handled by
 * cnb_sentry_make_before_send() below.
 *
 * @param {string|undefined} scriptUrl the URL this script itself was loaded
 *  from (cnb_error_reporting_script_url); passed in rather than read from the
 *  module scope so this stays a pure, unit-testable function.
 * @return {RegExp[]} a single-entry allowUrls list matching only scripts
 *  served from this plugin's own directory. When our own script URL could not
 *  be determined (e.g. a minify/combine/defer plugin rewrote or inlined it, so
 *  document.currentScript.src is empty or has an unexpected shape) this fails
 *  CLOSED: it returns CNB_SENTRY_FALLBACK_ALLOW_URLS, which matches the
 *  conventional plugin directory on any origin, instead of letting every
 *  third-party error through (see WP-PLUGIN-XT).
 */
function cnb_sentry_allow_urls(scriptUrl) {
    if (!scriptUrl) {
        return CNB_SENTRY_FALLBACK_ALLOW_URLS
    }

    // The literal '/resources/js/error-reporting.js' suffix is coupled to
    // how this file is registered in wp_register_script(CNB_SLUG . '-error-reporting', ...)
    // in src/CallNowButton.php - if this file is ever moved/renamed, update
    // both call sites together.
    const pluginBaseUrl = scriptUrl.replace(/\/resources\/js\/error-reporting\.js.*$/, '')
    if (pluginBaseUrl === scriptUrl) {
        // Unexpected URL shape (couldn't find the known suffix, e.g. because
        // the two call sites drifted apart) - don't risk building a bad
        // filter, use the hard-coded plugin directory match instead.
        return CNB_SENTRY_FALLBACK_ALLOW_URLS
    }

    const escapedBaseUrl = pluginBaseUrl.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
    return [ new RegExp('^' + escapedBaseUrl + '/') ]
}

/**
 * Fail-closed backstop for cnb_sentry_allow_urls(), used as Sentry's
 * `beforeSend` hook.
 *
 * `allowUrls` is Sentry's built-in filter and does the heavy lifting, but it
 * *allows* an event whenever it cannot derive a URL to test at all - which is
 * exactly what happens for opaque cross-origin "Script error." events, and for
 * anything else that reaches us without usable stack frames. Those events are
 * unattributable, so they are the ones still capable of polluting this
 * plugin's Sentry project (see issues #1415 / #1416). This hook drops them.
 *
 * It deliberately does NOT tighten allowUrls in the other direction: it accepts
 * a match on *any* frame rather than only the thrown-from frame, so it never
 * discards an event that allowUrls already decided to keep.
 *
 * Caveat: attribution is based on stack frames, so this only passes
 * exception-shaped events. That covers everything we send today (we rely
 * purely on Sentry's automatic window.onerror/onunhandledrejection capture),
 * but message-only events have no `exception.values` and would be dropped -
 * so anyone adding a Sentry.captureMessage() call needs to extend this first.
 *
 * @param {RegExp[]|undefined} allowUrls the patterns from
 *  cnb_sentry_allow_urls(). When missing/empty this fails closed too, using
 *  CNB_SENTRY_FALLBACK_ALLOW_URLS, so a bypass of the URL derivation can never
 *  turn into "let every third-party error through" (WP-PLUGIN-XT).
 * @return {function(object): (object|null)} a Sentry `beforeSend` callback.
 */
function cnb_sentry_make_before_send(allowUrls) {
    const patterns = (allowUrls && allowUrls.length) ? allowUrls : CNB_SENTRY_FALLBACK_ALLOW_URLS
    return function (event) {
        return cnb_sentry_event_has_own_frame(event, patterns) ? event : null
    }
}

/**
 * @param {object} event a Sentry event.
 * @param {RegExp[]} allowUrls patterns identifying this plugin's own scripts.
 * @return {boolean} whether any stack frame of the event can be positively
 *  attributed to one of our own script files.
 */
function cnb_sentry_event_has_own_frame(event, allowUrls) {
    const values = event && event.exception && event.exception.values
    if (!values || !values.length) {
        return false
    }

    return values.some(function (value) {
        const frames = value && value.stacktrace && value.stacktrace.frames
        if (!frames || !frames.length) {
            return false
        }
        return frames.some(function (frame) {
            const url = frame && (frame.filename || frame.abs_path)
            return !!url && allowUrls.some(function (pattern) {
                return pattern.test(url)
            })
        })
    })
}

/**
 * Runs once Sentry.onLoad() reports the real SDK is ready.
 *
 * This callback runs detached from the cnb_sentry_wait() promise chain (see
 * cnb_sentry_onload() below), so nothing thrown in here is ever caught by the
 * `.catch()` attached to cnb_capture_js_errors() - it would otherwise surface
 * as an uncaught global error, which is exactly what Sentry itself would then
 * report (see WP-PLUGIN-XP: `TypeError: Sentry.setContext is not a function`).
 *
 * The CDN Loader Script's shim briefly exposes only a limited proxy/queue API
 * on window.Sentry before the real @sentry/browser SDK swaps in; that swap
 * isn't guaranteed to make every SDK method (e.g. Sentry.setContext, a
 * Scope-forwarding convenience export, or even Sentry.init itself) available
 * in the same tick this callback fires. Rather than guard each individual
 * call - which would just move the same race to whichever call is added
 * next - the whole body is wrapped in one try/catch, so any method that
 * turns out to be missing/not-yet-ready degrades to a logged no-op, the same
 * way the rest of this optional feature already degrades.
 */
function cnb_sentry_on_real_sdk_ready() {
    try {
        // The three data-* attributes read below are set on this element in
        // src/admin/partials/CnbFooter.php - if that markup ever drops or
        // renames one, update both call sites together.
        const data = jQuery('#cnb-data')

        // Derived once so both filter layers are guaranteed to agree.
        const allowUrls = cnb_sentry_allow_urls(cnb_error_reporting_script_url)

        // Always call Sentry.init with our filters, even when #cnb-data is
        // missing. Once the CDN loader has been added, an onLoad() callback that
        // never calls init would leave the loader free to initialise itself
        // with its own unfiltered defaults and report every third-party error
        // on the page (WP-PLUGIN-XT). Without #cnb-data we simply have no
        // release/environment metadata to attach.
        Sentry.init({
            release: data.data('pluginVersion'),
            environment: data.data('wordpressEnvironment'),
            allowUrls: allowUrls,
            // An extra layer on top of allowUrls/beforeSend, aimed at events
            // that carry no usable URL at all. Those are already dropped by
            // beforeSend (which fails closed, see
            // cnb_sentry_make_before_send()), but filtering them by source /
            // message here too keeps them out even if that hook ever changes,
            // and doesn't depend on cnb_error_reporting_script_url being
            // resolvable (see WP-PLUGIN-XY).
            //
            // - denyUrls: a `file:///...` page can never be real customer
            //   traffic (there is no live site to serve it), and browser
            //   extensions are never part of this plugin's own code. Modern
            //   Safari Web Extensions (Safari 14+) use the
            //   `safari-web-extension:` scheme; `safari-extension:` is the
            //   older, legacy Safari App Extension scheme. Match both.
            // - ignoreErrors: opaque cross-origin "Script error." events
            //   carry no filename/stack at all, so there is nothing for
            //   allowUrls/denyUrls to match against; matching on the
            //   message text is the only way to name them explicitly.
            denyUrls: [ /^file:/i, /^(chrome|moz|safari(-web)?)-extension:/i ],
            ignoreErrors: [ 'Script error.', 'Script error' ],
            beforeSend: cnb_sentry_make_before_send(allowUrls),
        })

        if (data.length) {
            Sentry.setContext("WordPress", {
                version: data.data('wordpressVersion'),
            })
        }
    } catch (e) {
        // Ignore, same as the top-level .catch() in cnb_capture_js_errors().
        console.debug('Could not fully initialize Sentry, client side JS errors will not be sent', e)
    }
}

function cnb_sentry_onload() {
    Sentry.onLoad(cnb_sentry_on_real_sdk_ready)
    return true
}

if (typeof jQuery !== 'undefined') {
    jQuery( function() {
        cnb_capture_js_errors()
            .catch((e) => {
                // Ignore
                console.debug('Could not load Sentry, client side JS errors will not be sent', e)
            })
    })
}

// Exposed for the unit tests, which load this file in Node (see
// tests/js/error-reporting.test.js). No-op in the browser, where `module` is
// undefined and this file runs as a plain global script.
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        cnb_find_own_script_url,
        cnb_sentry_allow_urls,
        cnb_sentry_make_before_send,
        cnb_sentry_on_real_sdk_ready,
        CNB_ERROR_REPORTING_SCRIPT_ID,
    }
}
