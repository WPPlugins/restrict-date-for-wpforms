(function ($) {
    "use strict";
    var FIELD = "input.wpforms-restrict_date-field";
    var messages = (window.wpforms_restrict_date || {}).messages || {};
    var option = function (el, name) { return String(el.attr("data-" + name) || ""); };
    /** "2027-01-31" as a day of the visitor. new Date("2027-01-31") is the day before in America. */
    function day(text) {
        var p = /^\s*(\d{4})-(\d{1,2})-(\d{1,2})/.exec(text || "");
        return p ? new Date(+p[1], p[2] - 1, +p[3]) : null;
    }
    function move(date, days) {
        return new Date(date.getFullYear(), date.getMonth(), date.getDate() + days);
    }
    function ymd(date) {
        return $.datepicker.formatDate("yy-mm-dd", date);
    }
    /** "current_date|+|2|d" or "2027-01-31" */
    function bound(el, side) {
        var text = option(el, side);
        if (text.indexOf("current_date") !== 0) {
            return day(text);
        }
        var p = text.split("|"), now = new Date(), count = parseInt(p[2], 10) || 0, n = count * (p[1] === "-" ? -1 : 1);
        if (count && p[3] === "d" && option(el, "exclude_offset") === "1") {
            // Only open days are counted.
            var date = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            for (var i = 0; count > 0 && i < 3660; i++) {
                date = move(date, n > 0 ? 1 : -1);
                count -= isOpen(el, date) ? 1 : 0;
            }
            return date;
        }
        return new Date(now.getFullYear() + (p[3] === "y" ? n : 0), now.getMonth() + (p[3] === "m" ? n : 0), now.getDate() + (p[3] === "y" || p[3] === "m" ? 0 : n));
    }
    /** "2026-12-31|2027-01-18to2027-01-22" as a set of days */
    function specialDays(text) {
        var days = {};
        text.split("|").forEach(function (item) {
            var p = item.split("to"), from = day(p[0]), to = day(p[p.length - 1]);
            for (var i = 0; from && to && from <= to && i < 3660; i++) {
                days[ymd(from)] = true;
                from = move(from, 1);
            }
        });
        return days;
    }
    function value(el) {
        try {
            return $.datepicker.parseDate(option(el, "format") || "yy-mm-dd", $.trim(el.val()), $.datepicker._defaults) || null;
        } catch (e) {
            return null;
        }
    }
    /** The field with this name in the same row of a repeater, or in the same form. */
    function find(el, test) {
        var form = el.closest("form"), row = el.closest(".repeater-field-item, .wpforms-field-layout-row, .wpforms-field-repeater-display-rows, .wpforms-field-repeater-clone-wrap");
        var match = function (scope) { return scope.find(FIELD).not(el).filter(function () { return test($(this)); }).first(); };
        var found = row.length ? match(row) : $();
        return found.length ? found : match(form);
    }
    var startOf = function (el) {
        return find(el, function (o) { return option(o, "restrict_id") === option(el, "sync_min") || option(o, "sync_max") === option(el, "restrict_id"); });
    };
    var endOf = function (el) {
        return find(el, function (o) { return option(o, "restrict_id") === option(el, "sync_max") || option(o, "sync_min") === option(el, "restrict_id"); });
    };
    function between(a, b, name) {
        return Math.max(parseInt(option(a, name), 10) || 0, parseInt(option(b, name), 10) || 0);
    }
    /** The first and the last day at this moment, with the linked field. */
    function limits(el) {
        var min = bound(el, "min"), max = bound(el, "max"), other = startOf(el), date;
        if (other.length && (date = value(other))) {
            var from = move(date, between(other, el, "sync_min_number")), most = between(other, el, "sync_max_number");
            min = !min || from > min ? from : min;
            if (most) {
                var to = move(date, most);
                max = !max || to < max ? to : max;
            }
        } else if (!value(el) && (other = endOf(el)).length && (date = value(other))) {
            var last = move(date, -between(other, el, "sync_min_number"));
            max = !max || last < max ? last : max;
        }
        return { minDate: min, maxDate: max };
    }
    function isOpen(el, date) {
        var week = option(el, "weekdays"), open = !week || week === "allday" || week.split("|").indexOf(String(date.getDay())) > -1;
        return el.data("restrictSpecial")[ymd(date)] ? !open : open;
    }
    function isAllowed(el, date) {
        var l = limits(el);
        return !(l.minDate && date < l.minDate) && !(l.maxDate && date > l.maxDate) && isOpen(el, date);
    }
    function tell(el) {
        el.trigger("change");
        // Some plugins listen without jQuery.
        el[0].dispatchEvent(new Event("input", { bubbles: true }));
    }
    /** After a change: a linked date that is no longer possible goes away. */
    function follow(el) {
        var end = endOf(el), date;
        if (end.length && (date = value(end)) && !isAllowed(end, date)) {
            end.val("");
            tell(end);
        }
    }
    function setup(el) {
        if (el.data("restrictReady")) {
            return;
        }
        // A new row of a repeater is a copy with the class and the id of the old calendar.
        el.removeClass("hasDatepicker");
        if (/^dp\d+$/.test(el.attr("id") || "")) {
            el.removeAttr("id");
        }
        el.data({ restrictReady: true, restrictSpecial: specialDays(option(el, "special")) });
        var settings = {
            dateFormat: option(el, "format") || "yy-mm-dd",
            changeMonth: true,
            changeYear: true,
            yearRange: "c-100:c+100",
            beforeShowDay: function (date) { return [isOpen(el, date), ""]; }
        };
        el.on("change.restrict", function () { follow(el); });
        if (window.matchMedia && window.matchMedia("(pointer: coarse)").matches) {
            el.attr("inputmode", "none"); // The keyboard of a phone would cover the calendar.
        }
        el.datepicker($.extend(settings, {
            beforeShow: function () { return limits(el); },
            onSelect: function () { tell(el); }
        }));
    }
    function setupAll() {
        $(FIELD).each(function () { setup($(this)); });
    }
    /** Elementor closes a popup after a click outside, and the calendar stands outside. So the popup does not hear these clicks. */
    window.addEventListener("click", function (e) {
        var calendar = e.target.closest && e.target.closest("#ui-datepicker-div");
        if (!calendar || !document.querySelector(".elementor-popup-modal")) {
            return;
        }
        e.stopImmediatePropagation();
        var button = e.target.closest("[data-handler][data-event='click']");
        if (button) {
            e.preventDefault();
            $(button).triggerHandler("click");
        }
    }, true);
    /** The same check while typing, and before the next page of the form opens. */
    function addRule() {
        if (!$.validator) {
            return;
        }
        var problem = function (el) {
            if (!$.trim(el.val())) {
                return "";
            }
            var date = value(el);
            if (!date) {
                return "format";
            }
            var l = limits(el);
            return l.minDate && date < l.minDate ? "min" : l.maxDate && date > l.maxDate ? "max" : isOpen(el, date) ? "" : "closed";
        };
        $.validator.addMethod("restrict-date", function (text, el) {
            return !$(el).data("restrictReady") || !problem($(el));
        }, function (unused, el) {
            return messages[problem($(el))] || messages.format || "";
        });
        $.validator.addClassRules("wpforms-restrict_date-field", { "restrict-date": true });
    }
    $(function () {
        addRule();
        setupAll();
        $(document).on("elementor/popup/show wpformsReady wpformsRepeaterFieldCloneCreated", function () { setTimeout(setupAll, 50); });
        $(document).on("done_load_repeater", function () { setTimeout(setupAll, 0); });
    });
})(jQuery);
