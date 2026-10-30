/**
 *
 * Range of minutes is 0 - 1439:
 * - 0 == midnight
 * - 24*60-1 (1439) = minute before end of day
 *
 * This is the inverse of fromFormattedToMinutes
 *
 * @param {number} time amount of minutes from midnight
 * @returns {string} hh:mm in 24h time notation, padded with 0 were needed
 */
function getFormattedTime(time) {
    let hour = Math.floor(time / 60);
    let minutes = time - (hour * 60);

    if (hour < 10) hour = "0" + hour
    if (hour === 0) hour = "00"

    if (minutes< 10) minutes = "0" + minutes
    if (minutes === 0) minutes = "00"
    return hour + ':' + minutes
}

/**
 * The inverse of getFormattedTime
 *
 * @param {string} time Formatted time string ("16:39")
 * @returns {number} number between 0 (inclusive) and 1440 (exclusive)
 */
function fromFormattedToMinutes(time) {
    const splitTime = time.split(":")
    return (splitTime[0] * 60) + (splitTime[1] * 1)
}

/**
 * This sets the actual <input> elements that are submitted as part of the scheduler
 *
 * Note that "stop" should be later than "start".
 *
 * @param {string} start Formatted 24h time ("13:00")
 * @param {string} stop Formatted 24h time ("14:50")
 */
function cnbUpdateTime(start, stop) {
    const startEle = jQuery('#actions-schedule-start')
    const stopEle = jQuery('#actions-schedule-stop')
    startEle.val(start)
    stopEle.val(stop)

    // This ensures that a rerender is triggered
    startEle.trigger('change')
}

function cnbUpdateColors() {
    const reverse = jQuery('#actions_schedule_outside_hours').prop('checked')
    const headerColor = reverse ? '#b3afaf' : '#3582c4';
    const widgetColor = headerColor === '#b3afaf' ? '#3582c4' : '#b3afaf';
    jQuery('#cnb-schedule-range .ui-widget-header').css({"background-color": headerColor});
    jQuery('#cnb-schedule-range.ui-widget-content').css({"background": widgetColor});
}

/**
 * Formats a 24h time into the site's own time format (Settings -> General -> Time Format),
 * entirely in the browser via the wp-date package (the JS counterpart of date_i18n).
 *
 * Only used for display. The <input> elements that get submitted always keep the 24h
 * "hh:mm" notation (see cnbUpdateTime).
 *
 * @param {string} time Formatted 24h time ("13:00")
 * @returns {string} Time in the site's format ("1:00 pm"), or the input unchanged if wp-date is unavailable
 */
function cnbFormatTimeForDisplay(time) {
    if (typeof wp === 'undefined' || !wp.date) return time

    const minutes = fromFormattedToMinutes(time)
    // Build and format the time in UTC, so the browser's timezone can never shift it
    const utcTime = Date.UTC(1970, 0, 1, Math.floor(minutes / 60), minutes % 60)
    return wp.date.gmdateI18n(wp.date.getSettings().formats.time, utcTime)
}

/**
 * @param {string} start Formatted 24h time ("13:00")
 * @param {string} stop Formatted 24h time ("14:50")
 */
function cnbUpdateTimeText(start, stop) {
    const outsideHoursEle = jQuery('#actions_schedule_outside_hours')
    const reverse1 = outsideHoursEle.prop('checked') ? 'Before': 'From';
    const reverse2 = outsideHoursEle.prop('checked') ? 'and after': 'till';

    jQuery( "#cnb-schedule-range-text" ).empty().append(
        reverse1 + ' ',
        jQuery('<strong>').text(cnbFormatTimeForDisplay(start)),
        ' ' + reverse2 + ' ',
        jQuery('<strong>').text(cnbFormatTimeForDisplay(stop))
    )
}

function cnbRangeInverter() {
    jQuery('#actions_schedule_outside_hours').on('change', () => {
        cnbUpdateColors();

        const start = jQuery('#actions-schedule-start').val()
        const stop = jQuery('#actions-schedule-stop').val()
        cnbUpdateTimeText(start, stop)
    });
}

/**
 * @param {number} start minutes from midnight
 * @param {number} stop minutes from midnight
 * @param {boolean} disabled When true the slider is rendered read-only (used on the
 *                  legacy Scheduler tab, where the feature is a preview of what an
 *                  account unlocks). jQuery UI then skips the slide handler.
 */
function cnbSetupScheduleStartStopSlider(start, stop, disabled) {
    jQuery( "#cnb-schedule-range" ).slider({
        range: true,
        min: 0,
        max: 24 * 60, // Do not include midnight, since "min" is inclusive
        values: [ start, stop ],
        step: 15,
        disabled: !!disabled,
        slide: function( event, ui ) {
            const start = getFormattedTime(ui.values[ 0 ])
            let stop = getFormattedTime(ui.values[ 1 ])
            stop = stop !== "24:00" ? stop : "23:59"

            cnbUpdateTimeText(start, stop)
            cnbUpdateTime(start, stop)
            cnbUpdateColors()
        }
    });
}

function cnbSetupActionEditScheduler(start, stop, disabled) {
    if (disabled) {
        // Read-only preview: there are no <input> elements to keep in sync and the time
        // label is already rendered server side. Only draw the slider itself.
        cnbSetupScheduleStartStopSlider(start, stop, true)
        return
    }

    // Set time
    cnbUpdateTimeText(getFormattedTime(start), getFormattedTime(stop))
    cnbUpdateTime(getFormattedTime(start), getFormattedTime(stop))
    cnbSetupScheduleStartStopSlider(start, stop, false)

    // First time setup
    cnbRangeInverter();
    cnbUpdateColors();
}

function cnbInitActionEditScheduler() {
    const rangeEle = jQuery('#cnb-schedule-range')
    if (!rangeEle.length) return

    // Get the current value
    const startVal = jQuery('#actions-schedule-start').val()
    let stopVal = jQuery('#actions-schedule-stop').val()
    stopVal = stopVal !== "24:00" ? stopVal : "23:59"

    // Set it or use the default
    const start = fromFormattedToMinutes(startVal ? startVal : '08:00');
    const stop = fromFormattedToMinutes(stopVal ? stopVal : '17:00');

    // The legacy Scheduler tab marks its read-only preview with a data-cnb-disabled attribute
    cnbSetupActionEditScheduler(start, stop, rangeEle.is('[data-cnb-disabled]'))
}

if (typeof jQuery !== 'undefined') {
    jQuery(cnbInitActionEditScheduler)
}

// Exposed for the unit tests, which load this file in Node (see
// tests/js/action-edit-scheduler.test.js). No-op in the browser, where `module` is
// undefined and this file runs as a plain global script.
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        cnbInitActionEditScheduler,
        cnbFormatTimeForDisplay,
    }
}
