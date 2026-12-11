/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  CONTROLE,
  Icone,
  afterReset,
  bindInternals,
  bindPageLocale,
  bindValueInput,
  contentAnchor,
  createChange,
  createFocusRecovery,
  createParts,
  createPopup,
  createRovingFocus,
  cx,
  datePickerPreset,
  definePrimitive,
  deriveOpen,
  dispatch,
  elements,
  extendHandle,
  flagWhileBound,
  formInternals,
  initialApple,
  isDisabled,
  keepsValueOnReset,
  localeOf,
  openAttrs,
  openerOf,
  opensElsewhere,
  ownDescription,
  ownsEvent,
  pageLocale,
  placementOptions,
  popupContentAttrs,
  popupState,
  popupTriggerAttrs,
  registerPopupElement,
  renderElement,
  renderPopup,
  require_jsx_runtime,
  require_react,
  setComponentValidity,
  sheetViewport,
  slotIn,
  takeTypedText,
  useFieldControl,
  useHandle,
  useOwnContainer,
  usePart,
  usePopupContainer,
  usePrimitive
} from "./telas-chunk-YSAJBDF3.js";
import {
  onProps,
  selects
} from "./telas-chunk-DX7PXALH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// node_modules/@ui-sdk/core/dist/foundation/date/plain-date.js
var firstDay = toDays(1, 1, 1);
var lastDay = toDays(9999, 12, 31);
function isISODate(value) {
  return typeof value === "string" && dateParts(value) !== void 0;
}
function dateParts(date) {
  const match = date ? /^(\d{4})-(\d{2})-(\d{2})$/.exec(date) : null;
  if (!match) {
    return void 0;
  }
  const parts3 = {
    year: Number(match[1]),
    month: Number(match[2]),
    day: Number(match[3])
  };
  return isRealDate(parts3) ? parts3 : void 0;
}
function isoDate(year, month, day) {
  const parts3 = { year, month, day };
  return isRealDate(parts3) ? format(parts3) : void 0;
}
function daysInMonth(year, month) {
  return month === 2 && isLeapYear(year) ? 29 : monthLengths[month - 1] ?? 0;
}
var monthLengths = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
function addDays(date, days) {
  return fromDays(clampDays(daysOf(date) + days));
}
function addMonths(date, months2) {
  const { year, month, day } = partsOf(date);
  const index = year * 12 + month - 1 + months2;
  const nextYear = Math.floor(index / 12);
  if (nextYear < 1) {
    return format(fromDayNumber(firstDay));
  }
  if (nextYear > 9999) {
    return format(fromDayNumber(lastDay));
  }
  const nextMonth = index - nextYear * 12 + 1;
  return format({
    year: nextYear,
    month: nextMonth,
    day: Math.min(day, daysInMonth(nextYear, nextMonth))
  });
}
function addYears(date, years) {
  return addMonths(date, years * 12);
}
function daysBetween(from, to) {
  return daysOf(to) - daysOf(from);
}
function weekday(date) {
  return ((daysOf(date) + 4) % 7 + 7) % 7;
}
function startOfWeek(date, weekStartsOn = 0) {
  return addDays(date, -((weekday(date) - weekStartsOn + 7) % 7));
}
function endOfWeek(date, weekStartsOn = 0) {
  return addDays(startOfWeek(date, weekStartsOn), 6);
}
function startOfMonth(date) {
  return `${date.slice(0, 8)}01`;
}
function endOfMonth(date) {
  const { year, month } = partsOf(date);
  return format({ year, month, day: daysInMonth(year, month) });
}
function clampDate(date, min, max) {
  if (min && date < min) {
    return min;
  }
  if (max && date > max) {
    return max;
  }
  return date;
}
function monthGrid(month, options = {}) {
  const first = startOfMonth(month);
  const start = daysOf(startOfWeek(first, options.weekStartsOn ?? 0));
  const end = daysOf(endOfMonth(first));
  const count2 = options.fixedWeeks === false ? Math.ceil((end - start + 1) / 7) : 6;
  const weeks = [];
  for (let row = 0; row < count2; row++) {
    const week = [];
    for (let column = 0; column < 7; column++) {
      week.push(fromDays(clampDays(start + row * 7 + column)));
    }
    weeks.push(week);
  }
  return weeks;
}
function toDays(year, month, day) {
  const shifted = month <= 2 ? year - 1 : year;
  const era = Math.floor(shifted / 400);
  const yearOfEra = shifted - era * 400;
  const dayOfYear = Math.floor((153 * ((month + 9) % 12) + 2) / 5) + day - 1;
  const dayOfEra = yearOfEra * 365 + Math.floor(yearOfEra / 4) - Math.floor(yearOfEra / 100) + dayOfYear;
  return era * 146097 + dayOfEra - 719468;
}
function fromDayNumber(days) {
  const shifted = days + 719468;
  const era = Math.floor(shifted / 146097);
  const dayOfEra = shifted - era * 146097;
  const yearOfEra = Math.floor(
    (dayOfEra - Math.floor(dayOfEra / 1460) + Math.floor(dayOfEra / 36524) - Math.floor(dayOfEra / 146096)) / 365
  );
  const dayOfYear = dayOfEra - (365 * yearOfEra + Math.floor(yearOfEra / 4) - Math.floor(yearOfEra / 100));
  const shiftedMonth = Math.floor((5 * dayOfYear + 2) / 153);
  const month = shiftedMonth < 10 ? shiftedMonth + 3 : shiftedMonth - 9;
  const day = dayOfYear - Math.floor((153 * shiftedMonth + 2) / 5) + 1;
  return { year: yearOfEra + era * 400 + (month <= 2 ? 1 : 0), month, day };
}
var fromDays = (days) => format(fromDayNumber(days));
var clampDays = (days) => Math.min(Math.max(days, firstDay), lastDay);
function partsOf(date) {
  const parts3 = dateParts(date);
  if (!parts3) {
    throw new RangeError(`"${date}" is not an ISO date (YYYY-MM-DD).`);
  }
  return parts3;
}
function daysOf(date) {
  const { year, month, day } = partsOf(date);
  return toDays(year, month, day);
}
var isLeapYear = (year) => year % 4 === 0 && (year % 100 !== 0 || year % 400 === 0);
function isRealDate({ year, month, day }) {
  return Number.isInteger(year) && Number.isInteger(month) && Number.isInteger(day) && year >= 1 && year <= 9999 && month >= 1 && month <= 12 && day >= 1 && day <= daysInMonth(year, month);
}
var pad = (value, length) => String(value).padStart(length, "0");
function format({ year, month, day }) {
  return `${pad(year, 4)}-${pad(month, 2)}-${pad(day, 2)}`;
}

// node_modules/@ui-sdk/core/dist/components/calendar/calendar-model.js
function matchesDate(date, matchers) {
  if (!matchers) {
    return false;
  }
  const list = Array.isArray(matchers) ? matchers : [matchers];
  return list.some((matcher) => matchesOne(date, matcher));
}
function matchesOne(date, matcher) {
  if (typeof matcher === "string") {
    return date === matcher;
  }
  if (typeof matcher === "function") {
    return matcher(date);
  }
  if ("from" in matcher) {
    return date >= matcher.from && date <= matcher.to;
  }
  if ("weekday" in matcher) {
    return matcher.weekday.includes(weekday(date));
  }
  if ("before" in matcher) {
    return date < matcher.before;
  }
  return date > matcher.after;
}
var monthOf = (date) => date.slice(0, 7);
var addMonthsTo = (month, months2) => monthOf(addMonths(`${month}-01`, months2));
var isISOMonth = (value) => typeof value === "string" && /^\d{4}-\d{2}$/.test(value) && isISODate(`${value}-01`);
function selectedDates(value) {
  if (typeof value === "string") {
    return isISODate(value) ? [value] : [];
  }
  if (!Array.isArray(value)) {
    return [];
  }
  return value.filter(isISODate).sort();
}
function normalizeValue(mode, value) {
  const dates = selectedDates(value);
  if (mode === "multiple") {
    return [...new Set(dates)];
  }
  if (mode === "range") {
    return dates.length === 2 ? [dates[0], dates[1]] : null;
  }
  return dates[0] ?? null;
}
function isAllowedRange(start, end, rules) {
  const length = daysBetween(start, end) + 1;
  if (rules.minDays !== void 0 && length < rules.minDays) {
    return false;
  }
  if (rules.maxDays !== void 0 && length > rules.maxDays) {
    return false;
  }
  if (rules.allowUnavailable) {
    return true;
  }
  for (let date = start; date <= end; date = addDays(date, 1)) {
    if (rules.isUnavailable(date)) {
      return false;
    }
  }
  return true;
}
function rangeTo(anchor, date, rules) {
  const range = date < anchor ? [date, anchor] : [anchor, date];
  return isAllowedRange(range[0], range[1], rules) ? range : null;
}
function pressRange(anchor, date, rules) {
  if (anchor === null) {
    return { anchor: date, value: void 0 };
  }
  const value = rangeTo(anchor, date, rules);
  return value ? { anchor: null, value } : { anchor, value: void 0 };
}
function dateForKey(event, from, options) {
  const back = options.rtl ? 1 : -1;
  switch (event.key) {
    case "ArrowLeft":
      return addDays(from, back);
    case "ArrowRight":
      return addDays(from, -back);
    case "ArrowUp":
      return addDays(from, -7);
    case "ArrowDown":
      return addDays(from, 7);
    case "Home":
      return startOfWeek(from, options.weekStartsOn);
    case "End":
      return endOfWeek(from, options.weekStartsOn);
    case "PageUp":
      return event.shiftKey ? addYears(from, -1) : addMonths(from, -1);
    case "PageDown":
      return event.shiftKey ? addYears(from, 1) : addMonths(from, 1);
  }
}
function moveDate(event, from, options) {
  const to = dateForKey(event, from, options);
  return to === void 0 ? void 0 : clampDate(to, options.min, options.max);
}
function monthToShow(date, first, count2, pageBy) {
  const target = monthOf(date);
  const last = addMonthsTo(first, count2 - 1);
  if (target >= first && target <= last) {
    return first;
  }
  const offset = monthsBetween(first, target);
  if (pageBy === "page") {
    return addMonthsTo(first, Math.floor(offset / count2) * count2);
  }
  return target < first ? target : addMonthsTo(target, -(count2 - 1));
}
function monthsBetween(from, to) {
  const [fromYear, fromMonth] = from.split("-").map(Number);
  const [toYear, toMonth] = to.split("-").map(Number);
  return (toYear - fromYear) * 12 + toMonth - fromMonth;
}
function gridWeeks(month, options) {
  return monthGrid(`${month}-01`, options).map(
    (week) => week.map((date) => {
      const outside = monthOf(date) !== month;
      const hidden = outside && (!options.showOutsideDays || (date < `${month}-01` ? !options.first : !options.last));
      return { date, outside, hidden };
    })
  );
}
function visibleRange(first, count2) {
  return {
    start: `${first}-01`,
    end: addDays(`${addMonthsTo(first, count2)}-01`, -1)
  };
}

// node_modules/@ui-sdk/core/dist/foundation/date/week.js
var regionDays = /* @__PURE__ */ new Map();
for (const [day, regions] of [
  [
    0,
    "AG AS BD BR BS BT BW BZ CA CO DM DO ET GT GU HK HN ID IL IN IS JM JP KE KH KR LA MH MM MO MT MX MZ NI NP PA PE PH PK PR PT PY SA SG SV TH TT TW UM US VE VI WS YE ZA ZW"
  ],
  [5, "MV"],
  [6, "AF BH DJ DZ EG IQ IR JO KW LY OM QA SD SY"]
]) {
  for (const region of regions.split(" ")) {
    regionDays.set(region, day);
  }
}
var extensionDays = ["sun", "mon", "tue", "wed", "thu", "fri", "sat"];
var cache = /* @__PURE__ */ new Map();
function firstDayOfWeek(locale) {
  const key = locale ?? "";
  let day = cache.get(key);
  if (day === void 0) {
    cache.set(key, day = resolveFirstDay(locale));
  }
  return day;
}
function resolveFirstDay(locale) {
  let tag;
  try {
    tag = new Intl.Locale(
      locale ?? new Intl.DateTimeFormat().resolvedOptions().locale
    );
  } catch {
    return 1;
  }
  const extension = /-u(?:-[a-z0-9]{2,8})*?-fw-([a-z]{3})\b/i.exec(tag.toString())?.[1]?.toLowerCase();
  if (extension && extensionDays.includes(extension)) {
    return extensionDays.indexOf(extension);
  }
  const info = weekInfo(tag);
  if (info) {
    return info.firstDay % 7;
  }
  return regionDays.get(tag.maximize().region ?? "") ?? 1;
}
function weekInfo(tag) {
  const locale = tag;
  try {
    return locale.getWeekInfo?.() ?? locale.weekInfo;
  } catch {
    return void 0;
  }
}

// node_modules/@ui-sdk/core/dist/foundation/date/format.js
var gregorianMonths = /* @__PURE__ */ new Set([
  "gregory",
  "iso8601",
  "buddhist",
  "japanese",
  "roc"
]);
var formatters = /* @__PURE__ */ new Map();
function dateFormatter(locale, options = {}) {
  const key = `${locale ?? ""}|${JSON.stringify(options)}`;
  let formatter = formatters.get(key);
  if (!formatter) {
    formatter = new Intl.DateTimeFormat(locale, { ...options, timeZone: "UTC" });
    if (!gregorianMonths.has(formatter.resolvedOptions().calendar)) {
      formatter = new Intl.DateTimeFormat(locale, {
        ...options,
        calendar: "gregory",
        timeZone: "UTC"
      });
    }
    formatters.set(key, formatter);
  }
  return formatter;
}
function utc(date) {
  const parts3 = dateParts(date);
  if (!parts3) {
    throw new RangeError(`"${date}" is not an ISO date (YYYY-MM-DD).`);
  }
  const time = /* @__PURE__ */ new Date(0);
  time.setUTCFullYear(parts3.year, parts3.month - 1, parts3.day);
  return time;
}
function formatDate(date, locale, options = longDate) {
  return dateFormatter(locale, options).format(utc(date));
}
function formatDateRange(start, end, locale, options = mediumDate) {
  return dateFormatter(locale, options).formatRange(utc(start), utc(end)).replace(thinSpaces, " ");
}
function monthNames(locale, width = "long") {
  const formatter = dateFormatter(locale, { month: width });
  return Array.from(
    { length: 12 },
    (_, index) => formatter.format(Date.UTC(2026, index, 1))
  );
}
function twoLetter(names) {
  const graphemes = new Intl.Segmenter(void 0, { granularity: "grapheme" });
  const cut = names.map(
    (name) => Array.from(
      graphemes.segment(name.replace(/\.$/, "")),
      (part) => part.segment
    ).slice(0, 2).join("")
  );
  return new Set(cut).size === names.length ? cut : names;
}
function weekdayNames(locale, width = "short", weekStartsOn = 0) {
  const formatter = dateFormatter(locale, {
    weekday: width === "two-letter" ? "short" : width
  });
  const names = Array.from(
    { length: 7 },
    (_, index) => formatter.format(Date.UTC(2026, 0, 4 + (weekStartsOn + index) % 7))
  );
  return width === "two-letter" ? twoLetter(names) : names;
}
function todayDate(timeZone) {
  const parts3 = todayFormatter(timeZone).formatToParts(Date.now());
  const read = (type) => parts3.find((part) => part.type === type).value;
  return `${read("year").padStart(4, "0")}-${read("month")}-${read("day")}`;
}
var todayFormatters = /* @__PURE__ */ new Map();
function todayFormatter(timeZone) {
  const key = timeZone ?? "";
  let formatter = todayFormatters.get(key);
  if (!formatter) {
    formatter = new Intl.DateTimeFormat("en-US-u-ca-gregory-nu-latn", {
      timeZone,
      year: "numeric",
      month: "2-digit",
      day: "2-digit"
    });
    todayFormatters.set(key, formatter);
  }
  return formatter;
}
var longDate = {
  weekday: "long",
  year: "numeric",
  month: "long",
  day: "numeric"
};
var mediumDate = {
  year: "numeric",
  month: "short",
  day: "numeric"
};
var thinSpaces = /[\u2009\u202F]/g;

// node_modules/@ui-sdk/core/dist/components/calendar/calendar-api.js
var dateOrNull = (value) => isISODate(value) ? value : null;
var calendarSettings = (options) => ({
  mode: options.mode ?? "single",
  min: dateOrNull(options.min),
  max: dateOrNull(options.max),
  unavailable: options.unavailable ?? null,
  disabled: !!options.disabled,
  readOnly: !!options.readOnly,
  deselectable: !!options.deselectable,
  months: Number.isFinite(options.months) ? Math.max(1, Math.floor(options.months)) : 1,
  pageBy: options.pageBy ?? "month",
  locale: options.locale ?? null,
  weekStartsOn: options.weekStartsOn === void 0 ? null : (options.weekStartsOn % 7 + 7) % 7,
  weekdayFormat: options.weekdayFormat ?? "short",
  monthFormat: options.monthFormat ?? "long",
  fixedWeeks: options.fixedWeeks ?? false,
  showOutsideDays: options.showOutsideDays ?? true,
  minDays: options.minDays,
  maxDays: options.maxDays,
  allowUnavailable: options.allowUnavailable ?? false
});
var weekStartOf = (state) => state.weekStartsOn ?? firstDayOfWeek(localeOf(state));
var unavailableDate = (state, date) => matchesDate(date, state.unavailable);
var outOfBounds = (state, date) => state.min !== null && date < state.min || state.max !== null && date > state.max;
var blockedDate = (state, date) => outOfBounds(state, date) || unavailableDate(state, date);
var sameDates = (a, b) => String(a) === String(b);
var gridMonth = (state, offset) => addMonthsTo(state.month, offset ?? 0);
var isOutside = (state, props) => monthOf(props.value) !== gridMonth(state, props.offset);
var rangeRules = (state) => ({
  minDays: state.minDays,
  maxDays: state.maxDays,
  allowUnavailable: state.allowUnavailable,
  isUnavailable: (date) => unavailableDate(state, date)
});
function isPickable(state, value) {
  if (isDisabled(state) || state.readOnly) {
    return false;
  }
  const dates = selectedDates(normalizeValue(state.mode, value));
  if ([value].flat().some((date) => date != null && !dates.includes(date)) || dates.some((date) => blockedDate(state, date))) {
    return false;
  }
  return state.mode !== "range" || !dates.length || isAllowedRange(dates[0], dates[1], rangeRules(state));
}
var refusedEnd = (state, date) => state.mode === "range" && state.anchor !== null && date !== state.anchor && rangeTo(state.anchor, date, rangeRules(state)) === null;
function initialMonth(options, value) {
  if (isISOMonth(options.month)) {
    return options.month;
  }
  if (isISOMonth(options.defaultMonth)) {
    return options.defaultMonth;
  }
  const [selected] = selectedDates(value);
  if (selected) {
    return monthOf(selected);
  }
  const today = dateOrNull(options.today) ?? todayDate(options.timeZone);
  return monthOf(
    clampDate(today, dateOrNull(options.min), dateOrNull(options.max))
  );
}
function shownRange(state) {
  if (state.mode !== "range") {
    return null;
  }
  if (state.anchor !== null) {
    const preview = state.hover === null ? null : rangeTo(state.anchor, state.hover, rangeRules(state));
    return preview ?? [state.anchor, state.anchor];
  }
  return state.value;
}
var preferredFor;
function preferredDate(state) {
  if (preferredFor?.state === state) {
    return preferredFor.date;
  }
  const { start, end } = visibleRange(state.month, state.months);
  const shows = (date2) => date2 >= start && date2 <= end && !blockedDate(state, date2);
  let date = selectedDates(state.value).find(shows) ?? (state.today !== null && shows(state.today) ? state.today : void 0);
  if (date === void 0) {
    const first = clampDate(start, state.min, state.max);
    date = first;
    for (let day = first; day <= end; day = addDays(day, 1)) {
      if (!blockedDate(state, day)) {
        date = day;
        break;
      }
    }
  }
  preferredFor = { state, date };
  return date;
}
function headingLabel(state) {
  const locale = localeOf(state);
  const options = { month: state.monthFormat, year: "numeric" };
  const first = `${state.month}-01`;
  if (state.months === 1) {
    return formatDate(first, locale, options);
  }
  return formatDateRange(
    first,
    `${addMonthsTo(state.month, state.months - 1)}-01`,
    locale,
    options
  );
}
var selectCache = /* @__PURE__ */ new Map();
function selectState(state, kind) {
  const locale = localeOf(state);
  const key = `${kind}|${state.month}|${locale}|${state.monthFormat}|${state.min}|${state.max}|${isDisabled(state)}`;
  let cached = selectCache.get(key);
  if (!cached) {
    if (selectCache.size > 50) {
      selectCache.clear();
    }
    selectCache.set(key, cached = buildSelectState(state, kind, locale));
  }
  return cached;
}
function buildSelectState(state, kind, locale) {
  const year = Number(state.month.slice(0, 4));
  const first = state.min && monthOf(state.min);
  const last = state.max && monthOf(state.max);
  const months2 = kind === "month";
  const from = months2 ? 1 : Math.min(year, first ? Number(first.slice(0, 4)) : year - 10);
  const to = months2 ? 12 : Math.max(year, last ? Number(last.slice(0, 4)) : year + 10);
  const names = monthNames(locale, state.monthFormat);
  const format2 = dateFormatter(locale, { year: "numeric" });
  const select = {
    value: months2 ? Number(state.month.slice(5, 7)) : year,
    options: Array.from({ length: to - from + 1 }, (_, index) => {
      const value = from + index;
      const month = `${year}-${String(value).padStart(2, "0")}`;
      return {
        value,
        // `setUTCFullYear` keeps years below 100 as they are, which `Date.UTC` doesn't.
        label: months2 ? names[index] : format2.format((/* @__PURE__ */ new Date(0)).setUTCFullYear(value, 0, 1)),
        disabled: months2 && (!!first && month < first || !!last && month > last)
      };
    }),
    disabled: isDisabled(state)
  };
  return select;
}
function selectedMonth(state, kind, picked) {
  const [year, month] = state.month.split("-");
  const target = kind === "month" ? `${year}-${String(picked).padStart(2, "0")}` : `${String(picked).padStart(4, "0")}-${month}`;
  if (state.min !== null && target < monthOf(state.min)) {
    return monthOf(state.min);
  }
  if (state.max !== null && target > monthOf(state.max)) {
    return monthOf(state.max);
  }
  return target;
}
function stepTarget(state, direction) {
  const by = state.pageBy === "page" ? state.months : 1;
  const month = addMonthsTo(state.month, direction * by);
  const disabled = isDisabled(state) || (direction < 0 ? state.min !== null && monthOf(state.min) >= state.month : state.max !== null && monthOf(state.max) <= addMonthsTo(state.month, state.months - 1));
  return { month, disabled };
}
var grids = /* @__PURE__ */ new Map();
function gridState(state, offset) {
  const month = gridMonth(state, offset);
  const weekStartsOn = weekStartOf(state);
  const locale = localeOf(state);
  const first = offset === 0;
  const last = offset === state.months - 1;
  const key = `${month}|${locale}|${state.monthFormat}|${weekStartsOn}|${state.fixedWeeks}|${state.showOutsideDays}|${first}|${last}`;
  let grid = grids.get(key);
  if (!grid) {
    if (grids.size > 50) {
      grids.clear();
    }
    grid = {
      month,
      label: formatDate(`${month}-01`, locale, {
        month: state.monthFormat,
        year: "numeric"
      }),
      weekdays: Array.from(
        { length: 7 },
        (_, index) => (weekStartsOn + index) % 7
      ),
      weeks: gridWeeks(month, {
        weekStartsOn,
        fixedWeeks: state.fixedWeeks,
        showOutsideDays: state.showOutsideDays,
        first,
        last
      })
    };
    grids.set(key, grid);
  }
  return grid;
}
function dayState(state, props) {
  const date = props.value;
  const range = shownRange(state);
  const selected = range ? date >= range[0] && date <= range[1] : state.mode === "multiple" ? state.value.includes(date) : state.value === date;
  return {
    date,
    label: dateFormatter(localeOf(state), { day: "numeric" }).format(
      Date.UTC(2e3, 0, Number(date.slice(8)))
    ),
    selected,
    today: state.today === date,
    outside: isOutside(state, props),
    disabled: isDisabled(state) || blockedDate(state, date) || refusedEnd(state, date),
    unavailable: unavailableDate(state, date),
    rangeStart: !!range && range[0] === date,
    rangeEnd: !!range && range[1] === date,
    inRange: selected && !!range
  };
}
function calendarApi(shared, hooks = {}) {
  const context = shared;
  const { store, options, element } = context;
  const change = createChange(context);
  const roving = createRovingFocus(context, {
    slot: "day",
    key: "focused",
    // Unavailable dates stay focusable, as the date picker pattern asks; they just can't be picked.
    disabled: (day) => blockedDate(store.get(), day.key),
    // Days of the months around a grid show it, but focus moves through each
    // grid's own. Days past min and max can't take focus at all.
    focusable: (day) => !isDisabled(store.get()) && !isOutside(store.get(), day.props) && !outOfBounds(store.get(), day.key),
    preferred: (day) => day.key === preferredDate(store.get()),
    claims: (state, day) => !isOutside(state, day.props) && day.key === preferredDate(state),
    move: (event, { from, rtl }) => {
      if (event.ctrlKey || event.metaKey) {
        return;
      }
      const state = store.get();
      const to = moveDate(event, from.key, {
        rtl,
        weekStartsOn: weekStartOf(state),
        min: state.min,
        max: state.max
      });
      return to === void 0 || moveFocus(to, "list-navigation", event) ? to : from.key;
    }
  });
  const recovery = createFocusRecovery({
    fallback: (lost) => element("day", lost.key)
  });
  let approved = null;
  let pointer;
  let refused = null;
  function moveFocus(date, reason, event) {
    if (date === store.get().focused) {
      return true;
    }
    if (dispatch(context, "onFocusedChange", date, { reason, event })) {
      return false;
    }
    approved = date;
    return true;
  }
  function focusLanded(date, event) {
    const from = store.get().focused;
    const press = pointer;
    pointer = void 0;
    if (date === approved) {
      approved = null;
    } else if (date !== from && from !== null && dispatch(
      context,
      "onFocusedChange",
      date,
      press ? { reason: "item-press", event: press } : { reason: "focus-in", event }
    )) {
      event.stopImmediatePropagation();
      if (press) {
        refused = date;
      }
      roving.focus(from);
    }
  }
  function setAnchor(anchor, hover, reason, event) {
    if (anchor !== store.get().anchor && dispatch(context, "onAnchorChange", anchor, { reason, event })) {
      return false;
    }
    store.set({ anchor, hover });
    return true;
  }
  function setMonth(month, reason, event) {
    if (!isISOMonth(month)) {
      return false;
    }
    return change("month", month, { reason, event });
  }
  function setValue(value, reason, event) {
    const state = store.get();
    return change("value", normalizeValue(state.mode, value), { reason, event });
  }
  function reveal(date, reason, event) {
    const state = store.get();
    const first = monthToShow(date, state.month, state.months, state.pageBy);
    if (first !== state.month) {
      setMonth(first, reason, event);
    }
  }
  function step(direction, reason, event) {
    const target = stepTarget(store.get(), direction);
    return !target.disabled && setMonth(target.month, reason, event);
  }
  function pick(date, event) {
    const state = store.get();
    if (isDisabled(state) || state.readOnly || blockedDate(state, date)) {
      return;
    }
    if (state.mode === "multiple") {
      const value = state.value;
      setValue(
        value.includes(date) ? value.filter((selected) => selected !== date) : [...value, date],
        "item-press",
        event
      );
    } else if (state.mode === "range") {
      const pressed = pressRange(state.anchor, date, rangeRules(state));
      if (!setAnchor(
        pressed.anchor,
        pressed.anchor === null ? null : date,
        "item-press",
        event
      )) {
        return;
      }
      if (pressed.value && (setValue(pressed.value, "item-press", event) || sameDates(store.get().value, pressed.value))) {
        hooks.picked?.(event);
      }
    } else if (state.deselectable && state.value === date) {
      setValue(null, "item-press", event);
    } else if (setValue(date, "item-press", event) || store.get().value === date) {
      hooks.picked?.(event);
    }
  }
  const api = {
    getValue: () => store.get().value,
    setValue: (value, {
      reason = "imperative",
      event
    } = {}) => isPickable(store.get(), value) && setValue(value, reason, event),
    getMonth: () => store.get().month,
    setMonth: (month, {
      reason = "imperative",
      event
    } = {}) => setMonth(month, reason, event),
    previous: ({
      reason = "imperative",
      event
    } = {}) => step(-1, reason, event),
    next: ({
      reason = "imperative",
      event
    } = {}) => step(1, reason, event),
    focus(date) {
      if (date === void 0) {
        return roving.focus(store.get().focused ?? void 0);
      }
      if (!isISODate(date)) {
        return;
      }
      const state = store.get();
      const target = clampDate(date, state.min, state.max);
      if (!moveFocus(target, "imperative")) {
        return;
      }
      reveal(target, "imperative");
      roving.focus(target);
    },
    internal: {
      roving,
      recovery,
      focusLanded,
      setValue,
      setMonth,
      reveal,
      // A press on a day, or Enter or Space on one. A day of another month turns the months to it.
      press(props, event, el) {
        const state = store.get();
        if (isDisabled(state)) {
          return;
        }
        if (el && !isOutside(state, props) && !outOfBounds(state, props.value) && el.ownerDocument.activeElement !== el && // Only the refused press's own click counts clicks; a script's click() on that day still focuses it.
        (refused !== props.value || !event?.detail)) {
          el.focus({ preventScroll: true });
        }
        pointer = void 0;
        refused = null;
        pick(props.value, event);
        if (isOutside(store.get(), props) && !outOfBounds(state, props.value) && moveFocus(props.value, "item-press", event)) {
          reveal(props.value, "item-press", event);
          roving.focus(props.value);
        }
      },
      step: (direction, event) => step(direction, direction < 0 ? "previous-press" : "next-press", event),
      select(kind, value, event) {
        if (Number.isInteger(value)) {
          setMonth(
            selectedMonth(store.get(), kind, value),
            "select-change",
            event
          );
        }
      },
      keydown(event, el, props) {
        if (event.defaultPrevented) {
          return;
        }
        const state = store.get();
        if ((event.key === "Enter" || event.key === " ") && !event.altKey && !event.ctrlKey && !event.metaKey) {
          event.preventDefault();
          pick(props.value, event);
          return;
        }
        if (event.key === "Escape" && state.anchor !== null && setAnchor(null, null, "escape-key", event)) {
          event.preventDefault();
          return;
        }
        const moved = roving.keydown(event, el);
        if (!moved || moved.key === moved.from) {
          return;
        }
        reveal(moved.key, "list-navigation", event);
        if (store.get().anchor !== null) {
          store.set({ hover: moved.key });
        }
      },
      pointerdown(event) {
        pointer = event;
        refused = null;
      },
      // A press on a day past min or max changes nothing, so the focused day
      // keeps focus. That cell has no tabindex, and the page would blur it.
      mousedown(event, props) {
        if (outOfBounds(store.get(), props.value)) {
          event.preventDefault();
        }
      },
      hover(date) {
        if (store.get().anchor !== null) {
          store.set({ hover: date });
        }
      },
      bindRoot(el) {
        bindPageLocale(el, (pageLocale2) => store.set({ pageLocale: pageLocale2 }));
        if (options().today === void 0) {
          store.set({ today: todayDate(options().timeZone) });
        }
      }
    }
  };
  return api;
}
function calendarState(options) {
  const mode = options.mode ?? "single";
  const value = normalizeValue(
    mode,
    options.value ?? options.defaultValue ?? null
  );
  const state = {
    ...calendarSettings(options),
    value,
    month: initialMonth(options, value),
    focused: null,
    anchor: null,
    hover: null,
    today: dateOrNull(options.today),
    pageLocale: null,
    formDisabled: false
  };
  return state;
}
var calendarSync = (options) => ({
  ...calendarSettings(options),
  ...options.value === void 0 ? {} : { value: normalizeValue(options.mode ?? "single", options.value) },
  ...isISOMonth(options.month) ? { month: options.month } : {},
  ...options.today === void 0 ? {} : { today: dateOrNull(options.today) }
});
function selectSlot(slot, kind) {
  return slot({
    state: (state) => selectState(state, kind),
    attrs: (state) => ({
      value: String(selectState(state, kind).value),
      "aria-label": kind === "month" ? "Month" : "Year",
      disabled: isDisabled(state) ? "" : void 0,
      "data-disabled": isDisabled(state) ? "" : void 0
    }),
    on: {
      change: (event, { api, el }) => el && api.internal.select(
        kind,
        Number(el.value),
        event
      )
    },
    // The selected option is written here, after the framework renders the options.
    bind(el, { store }) {
      const select = el;
      const write = () => {
        const value = String(selectState(store.get(), kind).value);
        if (select.value !== value) {
          select.value = value;
        }
      };
      write();
      return store.subscribe(write);
    }
  });
}
function calendarSlots(slot) {
  return {
    heading: slot({
      state: (state) => ({ month: state.month, label: headingLabel(state) }),
      // Screen readers hear the month change after Previous, Next or a key turns it.
      attrs: (state, { id }) => ({
        id: `${id}-heading`,
        "aria-live": "polite"
      })
    }),
    previous: slot({
      state: (state) => stepTarget(state, -1),
      attrs: (state) => {
        const { disabled } = stepTarget(state, -1);
        return {
          type: "button",
          "aria-label": "Previous month",
          "aria-disabled": disabled ? "true" : void 0,
          "data-disabled": disabled ? "" : void 0
        };
      },
      press: ({ api }, event) => api.internal.step(-1, event)
    }),
    next: slot({
      state: (state) => stepTarget(state, 1),
      attrs: (state) => {
        const { disabled } = stepTarget(state, 1);
        return {
          type: "button",
          "aria-label": "Next month",
          "aria-disabled": disabled ? "true" : void 0,
          "data-disabled": disabled ? "" : void 0
        };
      },
      press: ({ api }, event) => api.internal.step(1, event)
    }),
    "month-select": selectSlot(slot, "month"),
    "year-select": selectSlot(slot, "year"),
    grid: slot({
      role: "grid",
      keys: { none: "Focus stays on a day, whose keydown handles them." },
      props: { offset: "number" },
      state: (state, { props }) => gridState(state, props.offset ?? 0),
      attrs: (state, { props }) => {
        const month = gridMonth(state, props.offset);
        return {
          "aria-label": formatDate(`${month}-01`, localeOf(state), {
            month: "long",
            year: "numeric"
          }),
          "aria-multiselectable": state.mode === "single" ? void 0 : "true",
          "aria-readonly": state.readOnly ? "true" : void 0,
          "aria-disabled": isDisabled(state) ? "true" : void 0,
          "data-disabled": isDisabled(state) ? "" : void 0
        };
      }
    }),
    weekdays: slot({ role: "row" }),
    weekday: slot({
      role: "columnheader",
      props: { index: "number" },
      state: (state, { props }) => {
        const weekStartsOn = weekStartOf(state);
        const locale = localeOf(state);
        return {
          weekday: (weekStartsOn + props.index) % 7,
          label: weekdayNames(locale, state.weekdayFormat, weekStartsOn)[props.index],
          name: weekdayNames(locale, "long", weekStartsOn)[props.index]
        };
      },
      attrs: (state, { props }) => ({
        "aria-label": weekdayNames(localeOf(state), "long", weekStartOf(state))[props.index]
      })
    }),
    week: slot({ role: "row" }),
    day: slot({
      role: "gridcell",
      focus: (state, { props }) => dayState(state, props).outside ? {
        none: "Days of the months around show here, but focus moves through each grid's own."
      } : "roving",
      props: { value: "string", offset: { kind: "number", from: "grid" } },
      // A key press moves the stop between two days; only they render again.
      selects: selects({
        focused: ({ key }) => [key, null]
      }),
      state: (state, { props }) => dayState(state, props),
      attrs: (state, part) => {
        const { props, api } = part;
        const day = dayState(state, props);
        const range = shownRange(state);
        return {
          tabindex: isDisabled(state) || day.outside || outOfBounds(state, props.value) ? void 0 : api.internal.roving.tabIndex(state, part),
          "aria-label": formatDate(props.value, localeOf(state)),
          "aria-selected": day.outside ? void 0 : String(day.selected),
          "aria-disabled": day.disabled ? "true" : void 0,
          "aria-current": day.today ? "date" : void 0,
          "data-value": props.value,
          "data-selected": day.selected ? "" : void 0,
          "data-today": day.today ? "" : void 0,
          "data-outside": day.outside ? "" : void 0,
          "data-disabled": day.disabled ? "" : void 0,
          "data-unavailable": day.unavailable ? "" : void 0,
          "data-range-start": day.rangeStart ? "" : void 0,
          "data-range-end": day.rangeEnd ? "" : void 0,
          "data-range-middle": day.inRange && !day.rangeStart && !day.rangeEnd ? "" : void 0,
          "data-preview": range && state.anchor !== null && day.inRange ? "" : void 0
        };
      },
      press: ({ api, props, el }, event) => api.internal.press(props, event, el),
      on: {
        keydown: (event, { api, el, props }) => api.internal.keydown(event, el, props),
        pointerdown: (event, { api }) => api.internal.pointerdown(event),
        mousedown: (event, { api, props }) => api.internal.mousedown(event, props),
        pointerenter: (_event, { api, props }) => api.internal.hover(props.value)
      },
      bind: (el, part) => {
        const landed = (event) => part.api.internal.focusLanded(part.props.value, event);
        el.addEventListener("focus", landed);
        const cleanups = [
          part.api.internal.roving.bind(el, part),
          part.api.internal.recovery.bind(el, part),
          () => el.removeEventListener("focus", landed)
        ];
        return () => cleanups.forEach((cleanup) => cleanup());
      }
    })
  };
}

// node_modules/@ui-sdk/react/dist/calendar.js
var React2 = __toESM(require_react(), 1);

// node_modules/@ui-sdk/react/dist/calendar-context.js
var React = __toESM(require_react(), 1);
var CalendarContext = React.createContext(null);
var GridContext = React.createContext(null);

// node_modules/@ui-sdk/react/dist/calendar.js
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
function useCalendar(part) {
  const context = React2.useContext(CalendarContext);
  if (!context) {
    throw new Error(
      `${part} must be used inside <Calendar> or <DatePickerContent>.`
    );
  }
  return context;
}
function useGrid(part) {
  const context = React2.useContext(GridContext);
  if (!context) {
    throw new Error(`${part} must be used inside <CalendarGrid>.`);
  }
  return context;
}
function CalendarHeading({
  children = label,
  ...props
}) {
  return usePart(
    useCalendar("CalendarHeading"),
    "heading",
    {},
    { ...props, children },
    "h2"
  );
}
var label = (state) => state.label;
function useStep(name, part, { children, ...props }) {
  const content = children ?? (name === "previous" ? "‹" : "›");
  return usePart(
    useCalendar(part),
    name,
    {},
    { ...props, children: content },
    "button"
  );
}
function CalendarPrevious(props) {
  return useStep("previous", "CalendarPrevious", props);
}
function CalendarNext(props) {
  return useStep("next", "CalendarNext", props);
}
function CalendarGrid({
  offset = 0,
  children = defaultGrid,
  ...props
}) {
  const content = (state) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(GridScope, { offset, state, children: typeof children === "function" ? children(state) : children });
  return usePart(
    useCalendar("CalendarGrid"),
    "grid",
    { offset, id: String(offset) },
    { ...props, children: content },
    "table"
  );
}
var defaultGrid = /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
  /* @__PURE__ */ (0, import_jsx_runtime.jsx)(CalendarWeekdays, {}),
  /* @__PURE__ */ (0, import_jsx_runtime.jsx)(CalendarWeeks, {})
] });
function GridScope({
  offset,
  state,
  children
}) {
  const grid = React2.useMemo(
    () => ({ offset, state }),
    [offset, state.month, state.weeks]
  );
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(GridContext.Provider, { value: grid, children });
}
function CalendarWeekdays({
  children,
  ...props
}) {
  const calendar = useCalendar("CalendarWeekdays");
  const { offset, state } = useGrid("CalendarWeekdays");
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("thead", { ...props, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("tr", { ...slotIn(calendar, "weekdays", { id: String(offset) }), children: state.weekdays.map((weekday2, index) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(React2.Fragment, { children: children ? children(index) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(CalendarWeekday, { index }) }, weekday2)) }) });
}
function CalendarWeekday({
  index,
  children = label,
  ...props
}) {
  const { offset } = useGrid("CalendarWeekday");
  const part = { index, id: `${offset}-${index}` };
  return usePart(
    useCalendar("CalendarWeekday"),
    "weekday",
    part,
    { scope: "col", ...props, children },
    "th"
  );
}
function CalendarWeeks({
  children,
  ...props
}) {
  const calendar = useCalendar("CalendarWeeks");
  const { offset, state } = useGrid("CalendarWeeks");
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("tbody", { ...props, children: state.weeks.map((week, index) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    "tr",
    {
      ...slotIn(calendar, "week", { id: `${offset}-${index}` }),
      children: week.map(
        (cell) => cell.hidden ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("td", {}, cell.date) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(React2.Fragment, { children: children ? children(cell) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(CalendarDay, { value: cell.date }) }, cell.date)
      )
    },
    week[0].date
  )) });
}
function CalendarDay({
  value,
  children = label,
  ...props
}) {
  const grid = React2.useContext(GridContext);
  const part = { value, offset: grid?.offset ?? 0 };
  return usePart(
    useCalendar("CalendarDay"),
    "day",
    part,
    { ...props, children },
    "td"
  );
}

// node_modules/@ui-sdk/core/dist/foundation/date/parse.js
var directionMarks = /[‎‏؜]/g;
var fieldLetters = { year: "Y", month: "M", day: "D" };
var numericDate = {
  year: "numeric",
  month: "2-digit",
  day: "2-digit"
};
var patterns = /* @__PURE__ */ new Map();
function datePattern(locale) {
  const key = locale ?? "";
  let pattern = patterns.get(key);
  if (!pattern) {
    patterns.set(key, pattern = readPattern(locale));
  }
  return pattern;
}
function readPattern(locale) {
  const year = (/* @__PURE__ */ new Date()).getFullYear();
  const parts3 = dateFormatter(locale, numericDate).formatToParts(
    Date.UTC(year, 11, 31)
  );
  const names = fieldNames(locale);
  const fields = [];
  let separator = "";
  let placeholder = "";
  for (const part of parts3) {
    const value = part.value.replace(directionMarks, "");
    if (part.type === "year" || part.type === "month" || part.type === "day") {
      fields.push(part.type);
      placeholder += names[part.type].repeat(part.type === "year" ? 4 : 2);
    } else {
      if (fields.length === 1 && !separator) {
        separator = value;
      }
      placeholder += value;
    }
  }
  const example = parts3.map((part) => part.value.replace(directionMarks, "")).join("");
  return { fields, separator, placeholder, example };
}
function fieldNames(locale) {
  try {
    const names = new Intl.DisplayNames(locale, { type: "dateTimeField" });
    const letter = (field) => {
      const first = names.of(field)?.[0]?.toLocaleUpperCase(locale);
      return first && first !== first.toLocaleLowerCase(locale) ? first : fieldLetters[field];
    };
    return { year: letter("year"), month: letter("month"), day: letter("day") };
  } catch {
    return fieldLetters;
  }
}
function parseDate(text, locale, options = {}) {
  const normalized = toLatinDigits(
    text.replace(directionMarks, "").trim(),
    locale
  );
  if (!normalized) {
    return void 0;
  }
  const { fields, separator } = datePattern(locale);
  if (!(separator === "-" && fields[0] === "year" && fields[1] !== "month") && dateParts(normalized)) {
    return normalized;
  }
  const referenceYear = Number((options.referenceDate ?? "").slice(0, 4)) || (/* @__PURE__ */ new Date()).getFullYear();
  let namedMonth;
  let words = normalized.toLocaleLowerCase(locale);
  const { named, first } = eras(locale);
  for (const [name] of named) {
    for (const word of first) {
      words = words.replaceAll(name + word, `${name}1`);
    }
  }
  const era = named.find(([name]) => wordIndex(words, name, true) >= 0);
  if (era) {
    const at = wordIndex(words, era[0], true);
    words = `${words.slice(0, at)} ${words.slice(at + era[0].length)}`;
  }
  for (const [name, month] of months(locale).spaced) {
    const at = wordIndex(words, name);
    if (at >= 0) {
      namedMonth = month;
      words = `${words.slice(0, at)} ${words.slice(at + name.length)}`;
      break;
    }
  }
  const numbers = [];
  for (const token of words.match(/\p{N}+|[\p{L}\p{M}]+/gu) ?? []) {
    if (/^\d+$/.test(token)) {
      numbers.push(token);
      continue;
    }
    const month = monthFromName(token, locale);
    if (month !== void 0 && namedMonth === void 0) {
      namedMonth = month;
    } else if (!isPatternWord(token, locale)) {
      return void 0;
    }
  }
  const values = {};
  if (namedMonth !== void 0) {
    if (numbers.length > 2 || numbers.length === 0) {
      return void 0;
    }
    const orders = numbers.length === 1 ? [["day"]] : [namedOrder(locale), fields];
    for (const order of orders) {
      const named2 = {
        month: String(namedMonth)
      };
      order.filter((field) => field !== "month").forEach((field, index) => named2[field] = numbers[index]);
      const date = dateOf(named2, locale, referenceYear, era);
      if (date) {
        return date;
      }
    }
    return void 0;
  } else if (numbers.length === 1) {
    const digits = numbers[0];
    if (digits.length !== 8 && digits.length !== 6) {
      return void 0;
    }
    const yearLength = digits.length - 4;
    let offset = 0;
    for (const field of fields) {
      const length = field === "year" ? yearLength : 2;
      values[field] = digits.slice(offset, offset += length);
    }
  } else if (numbers.length === 2 || numbers.length === 3) {
    const short = shortPattern(locale);
    const typed = normalized.match(/\d(\D+)\d/)?.[1]?.trim();
    const all = typed === short.separator && short.separator !== separator.trim() ? short.fields : fields;
    const order = numbers.length === 3 ? all : all.filter((field) => field !== "year");
    order.forEach((field, index) => values[field] = numbers[index]);
  } else {
    return void 0;
  }
  return dateOf(values, locale, referenceYear, era);
}
function dateOf(values, locale, referenceYear, era) {
  if (era) {
    if (values.year === void 0) {
      return void 0;
    }
    const date = isoDate(
      Number(values.year) + era[1],
      Number(values.month),
      Number(values.day)
    );
    return date && eraNamesOf(date, locale).includes(era[0]) ? date : void 0;
  }
  const offset = yearOffset(locale);
  const year = values.year === void 0 ? referenceYear : fullYear(values.year, referenceYear + offset) - offset;
  return isoDate(year, Number(values.month), Number(values.day));
}
var eraStyles = [
  numericDate,
  { dateStyle: "short" },
  { dateStyle: "long" }
];
var eraLists = /* @__PURE__ */ new Map();
function eras(locale) {
  const key = locale ?? "";
  let list = eraLists.get(key);
  if (!list) {
    eraLists.set(key, list = readEras(locale));
  }
  return list;
}
function readEras(locale) {
  if (!eraNamesOf("2026-10-16", locale).length) {
    return { named: [], first: [] };
  }
  const offsets = /* @__PURE__ */ new Map();
  const counting = /* @__PURE__ */ new Set();
  const first = /* @__PURE__ */ new Set();
  for (let year = 1868; year <= 2100; year++) {
    for (const style of eraStyles) {
      const parts3 = dateFormatter(locale, style).formatToParts(
        Date.UTC(year, 6, 1)
      );
      const name = parts3.find((part) => part.type === "era");
      const written = parts3.find((part) => part.type === "year");
      if (!name || !written) {
        continue;
      }
      const era = name.value.replace(directionMarks, "").toLocaleLowerCase(locale);
      const offset = year - Number(toLatinDigits(written.value, locale));
      if (Number.isNaN(offset)) {
        first.add(written.value.toLocaleLowerCase(locale));
        continue;
      }
      if (offsets.has(era) && offsets.get(era) !== offset) {
        counting.add(era);
      }
      offsets.set(era, offset);
    }
  }
  const named = [...offsets].filter(([name]) => !counting.has(name)).sort(([a], [b]) => b.length - a.length);
  return { named, first: [...first] };
}
function eraNamesOf(date, locale) {
  const [year, month, day] = date.split("-").map(Number);
  return eraStyles.flatMap(
    (style) => dateFormatter(locale, style).formatToParts(Date.UTC(year, month - 1, day)).filter((part) => part.type === "era").map(
      (part) => part.value.replace(directionMarks, "").toLocaleLowerCase(locale)
    )
  );
}
var yearOffsets = /* @__PURE__ */ new Map();
function yearOffset(locale) {
  const key = locale ?? "";
  let offset = yearOffsets.get(key);
  if (offset === void 0) {
    yearOffsets.set(key, offset = readYearOffset(locale));
  }
  return offset;
}
function readYearOffset(locale) {
  const formatter = dateFormatter(locale, numericDate);
  const parts3 = formatter.formatToParts(Date.UTC(2026, 11, 31));
  const year = Number(
    toLatinDigits(
      parts3.find((part) => part.type === "year")?.value ?? "",
      locale
    )
  );
  if (!year || formatter.resolvedOptions().calendar === "japanese") {
    return 0;
  }
  return year - 2026;
}
function fullYear(text, referenceYear) {
  const year = Number(text);
  if (text.length > 2) {
    return year;
  }
  const century = Math.floor((referenceYear + 20) / 100) * 100;
  return century + year > referenceYear + 20 ? century - 100 + year : century + year;
}
var fieldOrders = /* @__PURE__ */ new Map();
function fieldOrdersOf(locale) {
  const key = locale ?? "";
  let orders = fieldOrders.get(key);
  if (!orders) {
    const fieldsOf = (options) => dateFormatter(locale, options).formatToParts(Date.UTC(2026, 9, 16)).filter(
      (part) => ["year", "month", "day"].includes(part.type)
    );
    const shortParts = dateFormatter(locale, {
      dateStyle: "short"
    }).formatToParts(Date.UTC(2026, 9, 16));
    const firstField = shortParts.findIndex(
      (part) => ["year", "month", "day"].includes(part.type)
    );
    orders = {
      named: fieldsOf({ year: "numeric", month: "long", day: "numeric" }).map(
        (part) => part.type
      ),
      short: {
        ...datePattern(locale),
        fields: fieldsOf({ dateStyle: "short" }).map((part) => part.type),
        separator: shortParts[firstField + 1]?.value.replace(directionMarks, "").trim() ?? ""
      }
    };
    fieldOrders.set(key, orders);
  }
  return orders;
}
var namedOrder = (locale) => fieldOrdersOf(locale).named;
var shortPattern = (locale) => fieldOrdersOf(locale).short;
function wordIndex(text, name, beforeDigits = false) {
  for (let at = text.indexOf(name); at >= 0; at = text.indexOf(name, at + 1)) {
    const after = text[at + name.length] ?? "";
    if (!(beforeDigits ? /[\p{L}\p{M}]/u : /[\p{L}\p{M}\p{N}]/u).test(after) && !/[\p{L}\p{M}]/u.test(text[at - 1] ?? "")) {
      return at;
    }
  }
  return -1;
}
var monthLookups = /* @__PURE__ */ new Map();
function months(locale) {
  const key = locale ?? "";
  let found = monthLookups.get(key);
  if (!found) {
    const lookup = monthLookup(locale);
    const spaced = [...lookup].filter(([name]) => /\p{L}/u.test(name) && /[^\p{L}\p{M}]/u.test(name)).sort(([a], [b]) => b.length - a.length);
    monthLookups.set(key, found = { lookup, spaced });
  }
  return found;
}
function monthFromName(word, locale) {
  const { lookup } = months(locale);
  const exact = lookup.get(word);
  if (exact !== void 0) {
    return exact;
  }
  for (let index = 1; index < word.length - 2; index++) {
    const month = lookup.get(word.slice(index));
    if (month !== void 0 && isPatternWord(word.slice(0, index), locale)) {
      return month;
    }
  }
  if (word.length < 3) {
    return void 0;
  }
  let found;
  for (const [name, month] of lookup) {
    if (name.startsWith(word)) {
      if (found !== void 0 && found !== month) {
        return void 0;
      }
      found = month;
    }
  }
  return found;
}
function monthLookup(locale) {
  const lookup = /* @__PURE__ */ new Map();
  const add = (name, month) => lookup.set(name.toLocaleLowerCase(locale).replace(/\.$/, ""), month);
  for (const width of ["long", "short"]) {
    monthNames(locale, width).forEach((name, index) => add(name, index + 1));
    const inDate = dateFormatter(locale, { day: "numeric", month: width });
    for (let index = 0; index < 12; index++) {
      const name = inDate.formatToParts(Date.UTC(2026, index, 16)).find((part) => part.type === "month");
      if (name) {
        add(name.value, index + 1);
      }
    }
  }
  const short = dateFormatter(locale, { dateStyle: "short" });
  for (let index = 0; index < 12; index++) {
    const name = short.formatToParts(Date.UTC(2026, index, 16)).find((part) => part.type === "month");
    if (name && /\p{L}/u.test(name.value)) {
      add(name.value, index + 1);
    }
  }
  return lookup;
}
var patternWords = /* @__PURE__ */ new Map();
function isPatternWord(word, locale) {
  const key = locale ?? "";
  let words = patternWords.get(key);
  if (!words) {
    words = /* @__PURE__ */ new Set();
    for (const options of [
      { dateStyle: "short" },
      { dateStyle: "medium" },
      { dateStyle: "long" },
      { dateStyle: "full" }
    ]) {
      for (const part of dateFormatter(locale, options).formatToParts(
        Date.UTC(2026, 9, 16)
      )) {
        if (part.type === "literal") {
          for (const literal of part.value.toLocaleLowerCase(locale).match(/[\p{L}\p{M}]+/gu) ?? []) {
            words.add(literal);
          }
        }
      }
    }
    for (const width of ["long", "short"]) {
      for (const name of weekdayNames(locale, width)) {
        words.add(name.toLocaleLowerCase(locale).replace(/\.$/, ""));
      }
    }
    patternWords.set(key, words);
  }
  return words.has(word);
}
var digitMaps = /* @__PURE__ */ new Map();
function toLatinDigits(text, locale) {
  const key = locale ?? "";
  let digits = digitMaps.get(key);
  if (!digits) {
    const native = new Intl.NumberFormat(locale, { useGrouping: false }).format(
      9876543210
    );
    digits = new Map(
      [...native].map((digit, index) => [digit, String(9 - index)])
    );
    digitMaps.set(key, digits);
  }
  const latin = digits;
  return text.replace(
    /\p{Nd}/gu,
    (digit) => latin.get(digit) ?? digit.normalize("NFKC")
  );
}

// node_modules/@ui-sdk/core/dist/components/date-picker/date-picker-api.js
var valueKey = (value) => JSON.stringify(value ?? null);
var shortDate = (date, locale) => formatDate(date, locale, {
  year: "numeric",
  month: "2-digit",
  day: "2-digit"
}).replace(/[‎‏]/g, "");
function dateAt(state, index) {
  if (state.mode !== "range") {
    return index ? null : state.value;
  }
  if (state.anchor !== null) {
    return index ? null : state.anchor;
  }
  return state.value?.[index] ?? null;
}
function textOf(state, index) {
  const draft = state.draftFor === valueKey(state.value) ? state.drafts[index] : null;
  if (draft !== null) {
    return draft;
  }
  const date = dateAt(state, index);
  return date ? shortDate(date, localeOf(state)) : "";
}
var invalidAt = (state, index) => state.draftFor === valueKey(state.value) && state.invalid[index];
var settings = (options) => ({
  closeOnSelect: options.closeOnSelect ?? true,
  name: options.name,
  startName: options.startName,
  endName: options.endName,
  form: options.form,
  required: !!options.required
});
function nameAt(state, index) {
  if (state.mode !== "range") {
    return index ? void 0 : state.name;
  }
  return (index ? state.endName : state.startName) ?? state.name;
}
function submitted(state) {
  const start = dateAt(state, 0);
  if (state.mode !== "range") {
    return start ?? "";
  }
  const data = new FormData();
  const value = state.value;
  for (const index of [0, 1]) {
    const name = nameAt(state, index);
    if (name) {
      data.append(name, value?.[index] ?? "");
    }
  }
  return data;
}
function datePickerApiBody(context) {
  const { store, element } = context;
  deriveOpen(
    context,
    ["focused"],
    (open) => open ? { focused: null } : void 0
  );
  const calendar = calendarApi(context, {
    picked(event) {
      if (store.get().closeOnSelect) {
        control.hide({ reason: "item-press", event });
      }
    }
  });
  const { setValue, setMonth, reveal } = calendar.internal;
  function showValue() {
    const [first] = selectedDates(store.get().value);
    if (first) {
      reveal(first, "imperative");
    }
  }
  let awaited = false;
  let last = store.get().value;
  let opened = store.get().open;
  const firstMonth = store.get().month;
  store.subscribe(() => {
    const state = store.get();
    if (state.open !== opened) {
      opened = state.open;
      const [date] = selectedDates(state.value);
      if (opened && date) {
        reveal(clampDate(date, state.min, state.max), "imperative");
      } else if (opened && state.month !== firstMonth) {
        setMonth(firstMonth, "imperative");
      }
    }
    if (state.value === last) {
      return;
    }
    last = state.value;
    if (awaited) {
      awaited = false;
      showValue();
    }
  });
  const triggerElement = () => element("trigger") ?? element("input", "start") ?? element("input");
  const inputElement = () => element("input", "start") ?? element("input");
  const invalidInput = () => {
    const state = store.get();
    return elements(context, "input").find(
      ({ props }) => invalidAt(state, props.end ? 1 : 0)
    )?.el;
  };
  const kit = createPopup(context, {
    preset: datePickerPreset,
    rules: () => ({
      trigger: triggerElement,
      // Pressing the trigger toggles the popup, and pressing an input leaves it to focus.
      contains: (target) => elements(context, "trigger").some(({ el }) => el.contains(target)),
      onOpenChange(open) {
        if (open) {
          store.set({ focused: null });
        }
      }
    })
  });
  const { control, popup } = kit.internal;
  const presentation = kit.internal.presentation;
  const contentProps = () => kit.internal.contentProps();
  function clearDrafts() {
    store.set({ drafts: [null, null], invalid: [false, false] });
  }
  function setText(index, text) {
    const state = store.get();
    const key = valueKey(state.value);
    const fresh = state.draftFor === key;
    const drafts = fresh ? [...state.drafts] : [null, null];
    drafts[index] = text;
    store.set({
      drafts,
      draftFor: key,
      invalid: fresh ? state.invalid : [false, false]
    });
  }
  function markInvalid(index) {
    const invalid = [...store.get().invalid];
    invalid[index] = true;
    store.set({ invalid });
  }
  function read(text) {
    const state = store.get();
    if (text.trim() === "") {
      return null;
    }
    return parseDate(text, localeOf(state), {
      referenceDate: state.today ?? void 0
    });
  }
  function commit(index, event) {
    const state = store.get();
    if (state.draftFor !== valueKey(state.value)) {
      return;
    }
    const text = state.drafts[index];
    if (text === null) {
      return;
    }
    const parsed = read(text);
    if (parsed === void 0 || parsed !== null && blockedDate(state, parsed)) {
      return markInvalid(index);
    }
    if (state.mode !== "range") {
      setValue(parsed, "input-commit", event);
      clearDrafts();
      if (parsed) {
        reveal(parsed, "input-commit", event);
      }
      return;
    }
    const ends = [0, 1].map((at) => {
      if (at === index) {
        return parsed;
      }
      const draft = state.drafts[at];
      return draft === null ? dateAt(state, at) : read(draft);
    });
    const [start, end] = ends;
    if (start && end) {
      if (start > end || !isAllowedRange(start, end, rangeRules(state))) {
        return markInvalid(index);
      }
      setValue([start, end], "input-commit", event);
      store.set({ anchor: null, hover: null });
      clearDrafts();
      if (parsed) {
        reveal(parsed, "input-commit", event);
      }
      return;
    }
    if (start === null && end === null) {
      setValue(null, "input-commit", event);
      store.set({ anchor: null, hover: null });
      clearDrafts();
      return;
    }
    setValue(null, "input-commit", event);
    const drafts = ends.map(
      (date, at) => date ? shortDate(date, localeOf(state)) : date === null ? "" : state.drafts[at]
    );
    const invalid = [false, false];
    invalid[1 - index] = state.invalid[1 - index];
    store.set({
      anchor: start ?? null,
      hover: start ?? null,
      drafts,
      draftFor: valueKey(store.get().value),
      invalid
    });
    if (parsed) {
      reveal(parsed, "input-commit", event);
    }
  }
  function pickValue(value, reason, event) {
    const state = store.get();
    if (!isPickable(state, value)) {
      return false;
    }
    const normalized = normalizeValue(state.mode, value);
    store.set({ anchor: null, hover: null });
    clearDrafts();
    const changed = setValue(normalized, reason, event);
    const first = Array.isArray(normalized) ? normalized[0] : normalized;
    if (first && isISODate(first) && reason === "preset-press") {
      reveal(first, reason, event);
    }
    return changed;
  }
  function reset() {
    const { value, defaultValue } = context.options();
    if (keepsValueOnReset(value, defaultValue)) {
      return;
    }
    store.set({ anchor: null, hover: null });
    clearDrafts();
    setValue(store.get().initial, "reset");
  }
  function restore(saved) {
    try {
      setValue(
        normalizeValue(store.get().mode, JSON.parse(saved)),
        "restore"
      );
    } catch {
    }
  }
  const api = {
    isOpen: kit.isOpen,
    setOpen: kit.setOpen,
    open: kit.open,
    close: kit.close,
    toggle: kit.toggle,
    getValue: () => store.get().value,
    setValue: (value, {
      reason = "imperative",
      event
    } = {}) => {
      if (!isPickable(store.get(), value)) {
        return false;
      }
      store.set({ anchor: null, hover: null });
      const before = store.get().value;
      const result = setValue(value, reason, event);
      const held = store.get().value;
      const asked = normalizeValue(store.get().mode, value);
      if (held !== before || valueKey(held) === valueKey(asked)) {
        showValue();
      } else if (result && context.options().value !== void 0) {
        awaited = true;
      }
      return result;
    },
    clear: ({
      reason = "imperative",
      event
    } = {}) => pickValue(null, reason, event),
    getMonth: calendar.getMonth,
    setMonth: (month, {
      reason = "imperative",
      event
    } = {}) => setMonth(month, reason, event),
    previous: (options) => calendar.previous(options),
    next: (options) => calendar.next(options),
    focus: calendar.focus,
    internal: {
      ...calendar.internal,
      show: control.show,
      hide: control.hide,
      popup,
      presentation,
      commit,
      setText,
      pickValue,
      reset,
      restore,
      submitted: () => submitted(store.get()),
      setFormDisabled: (formDisabled) => store.set({ formDisabled }),
      // The input whose text isn't a date, else the start's.
      focusInput: () => (invalidInput() ?? inputElement())?.focus(),
      invalidInput,
      // A form-associated root, like a custom element's, reports the inputs' problems itself.
      rootValidates: () => !!formInternals(element("root")),
      contentProps,
      // The popup lines up with the start input, or the trigger without one.
      anchorElement: () => inputElement() ?? element("trigger"),
      // Focus goes to the calendar's tab stop: the selected date, else today, else the first that can be picked.
      initialFocus() {
        const state = store.get();
        const content = popup.element();
        return element("day", state.focused ?? preferredDate(state)) ?? content;
      },
      inputKeydown(event, index) {
        if (event.key === "Enter") {
          commit(index, event);
        } else if (event.key === "ArrowDown" && event.altKey && !store.get().open) {
          event.preventDefault();
          control.show({ event, by: "keyboard" });
        }
      }
    }
  };
  return api;
}
var datePickerApi = datePickerApiBody;
var initialDatePickerState = (options) => {
  const calendar = calendarState(options);
  return {
    ...calendar,
    ...settings(options),
    ...popupState(options),
    presentation: "popover",
    apple: initialApple(),
    drafts: [null, null],
    draftFor: "",
    invalid: [false, false],
    initial: normalizeValue(
      calendar.mode,
      options.defaultValue ?? null
    ),
    hinted: false
  };
};
var syncDatePickerState = (options) => ({
  ...calendarSync(options),
  ...settings(options),
  ...options.defaultValue === void 0 ? {} : {
    initial: normalizeValue(
      calendarSettings(options).mode,
      options.defaultValue
    )
  },
  ...options.open === void 0 ? {} : { open: options.open }
});

// node_modules/@ui-sdk/core/dist/components/date-picker/date-picker-parts.js
var indexOf = (props) => props.end ? 1 : 0;
var invalidDateMessage = "Enter a valid date.";
function triggerLabel(state) {
  const label2 = state.mode === "range" ? "Choose dates" : "Choose date";
  const locale = localeOf(state);
  if (state.value === null) {
    return label2;
  }
  if (state.mode === "range") {
    const [start, end] = state.value;
    return `${label2}, ${formatDate(start, locale)} to ${formatDate(end, locale)}`;
  }
  return `${label2}, ${formatDate(state.value, locale)}`;
}
var presetDisabled = (state, value) => !isPickable(state, value);
var datePickerSlots = (slot) => ({
  root: slot({
    state: (state) => ({
      value: state.value,
      mode: state.mode,
      open: state.open,
      disabled: isDisabled(state),
      readOnly: state.readOnly,
      invalid: invalidAt(state, 0) || invalidAt(state, 1)
    }),
    attrs: (state) => ({
      "data-mode": state.mode,
      ...openAttrs(state.open),
      "data-disabled": isDisabled(state) ? "" : void 0,
      "data-readonly": state.readOnly ? "" : void 0,
      "data-invalid": invalidAt(state, 0) || invalidAt(state, 1) ? "" : void 0
    }),
    // A field can disable it without the `disabled` attribute the browser
    // leaves a control out of the form by, so disabled it submits and
    // validates nothing.
    bind(el, { api, store }) {
      const cleanups = [
        api.internal.bindRoot(el),
        bindInternals(el, {
          value: () => isDisabled(store.get()) ? null : api.internal.submitted(),
          state: () => valueKey(store.get().value),
          restore: api.internal.restore,
          valueMissing: () => false,
          message: () => "",
          // Text that isn't a date is a bad input, like a native date input's.
          invalid: () => {
            const state = store.get();
            if (isDisabled(state) || !invalidAt(state, 0) && !invalidAt(state, 1)) {
              return void 0;
            }
            return {
              flags: { badInput: true },
              message: invalidDateMessage,
              anchor: api.internal.invalidInput()
            };
          },
          focus: api.internal.focusInput,
          reset: api.internal.reset,
          disabled: api.internal.setFormDisabled,
          subscribe: store.subscribe
        })
      ];
      return () => cleanups.forEach((cleanup) => cleanup?.());
    }
  }),
  // A text input that reads a date typed in the locale's order, with any
  // separator, month names or digits alone, on Enter or blur.
  input: slot({
    props: { end: "boolean" },
    state: (state, { props }) => ({
      invalid: invalidAt(state, indexOf(props)),
      disabled: isDisabled(state),
      readOnly: state.readOnly
    }),
    attrs: (state, { id, props }) => {
      const index = indexOf(props);
      const invalid = invalidAt(state, index);
      return {
        type: "text",
        value: textOf(state, index),
        autocomplete: "off",
        autocorrect: "off",
        spellcheck: "false",
        required: state.required ? "" : void 0,
        disabled: isDisabled(state) ? "" : void 0,
        readonly: state.readOnly ? "" : void 0,
        "aria-invalid": invalid ? "true" : void 0,
        "aria-describedby": state.hinted ? `${id}-hint` : void 0,
        "data-invalid": invalid ? "" : void 0,
        "data-disabled": isDisabled(state) ? "" : void 0
      };
    },
    on: {
      input: (event, { api, el, props }) => el && api.internal.setText(indexOf(props), el.value),
      keydown: (event, { api, props }) => api.internal.inputKeydown(event, indexOf(props)),
      focusout: (event, { api, props }) => api.internal.commit(indexOf(props), event)
    },
    bind(el, { api, store, props }) {
      const input = el;
      const write = () => {
        const state = store.get();
        const text = textOf(state, indexOf(props));
        if (input.value !== text) {
          input.value = text;
        }
        if (api.internal.rootValidates()) {
          return;
        }
        setComponentValidity(
          input,
          invalidAt(state, indexOf(props)) ? invalidDateMessage : ""
        );
      };
      takeTypedText(
        input,
        () => {
          const state = store.get();
          return [
            textOf(state, indexOf(props)),
            textOf({ ...state, pageLocale: null }, indexOf(props))
          ];
        },
        () => {
          if (store.get().pageLocale === null) {
            store.set({ pageLocale: pageLocale(input) ?? null });
          }
          api.internal.setText(indexOf(props), input.value);
          if (!input.matches(":focus")) {
            api.internal.commit(indexOf(props));
          }
        }
      );
      const onReset = (event) => {
        if (event.target === input.form) {
          afterReset(
            event,
            () => setTimeout(() => {
              input.value = textOf(store.get(), indexOf(props));
            })
          );
        }
      };
      input.ownerDocument.addEventListener("reset", onReset, true);
      write();
      const unsubscribe = store.subscribe(write);
      return () => {
        input.ownerDocument.removeEventListener("reset", onReset, true);
        unsubscribe();
        if (!input.isConnected) {
          setComponentValidity(input, "");
        }
      };
    }
  }),
  // React and Vue: the hidden input a date, or a range's end, submits with.
  "hidden-input": slot({
    props: { end: "boolean" },
    attrs: (state, { props }) => ({
      type: "hidden",
      name: nameAt(state, indexOf(props)),
      value: dateAt(state, indexOf(props)) ?? "",
      form: state.form,
      disabled: isDisabled(state) ? "" : void 0
    }),
    bind: (el, { api, store, props }) => bindValueInput(el, {
      value: () => {
        const state = store.get();
        return state.mode === "range" ? state.value?.[indexOf(props)] ?? "" : state.value ?? "";
      },
      subscribe: store.subscribe,
      focus: api.internal.focusInput,
      reset: api.internal.reset,
      disabled: api.internal.setFormDisabled
    })
  }),
  trigger: slot({
    state: (state) => ({ open: state.open, disabled: isDisabled(state) }),
    attrs: (state, { id }) => ({
      ...popupTriggerAttrs(state, id, "dialog"),
      type: "button",
      // English by default, like Calendar's Previous and Next. Pass `aria-label` in another language.
      "aria-label": triggerLabel(state),
      disabled: isDisabled(state) ? "" : void 0,
      "data-disabled": isDisabled(state) ? "" : void 0
    }),
    on: {
      keydown: (event, { api }) => api.internal.popup.triggerKeydown(event)
    },
    press({ api, store }, event) {
      if (isDisabled(store.get())) {
        return;
      }
      if (api.isOpen()) {
        return api.internal.hide({ reason: "trigger-press", event });
      }
      api.internal.show({ event, by: openerOf(event), reason: "trigger-press" });
    }
  }),
  content: slot({
    role: "dialog",
    props: {
      side: "string",
      align: "string",
      sideOffset: "number",
      alignOffset: "number",
      collisionPadding: "number",
      arrowPadding: "number",
      container: "value",
      anchor: "string",
      finalFocus: "string",
      keepMounted: "boolean"
    },
    connect: registerPopupElement,
    state: (state) => ({ open: state.open, presentation: state.presentation }),
    present: (state, { props }) => state.mounted || !!props.keepMounted,
    attrs: (state, { id }) => ({
      ...popupContentAttrs(state, id),
      // English by default. Pass `aria-label` in another language.
      "aria-label": state.mode === "range" ? "Choose dates" : "Choose date",
      "data-presentation": state.presentation
    }),
    on: {
      keydown(event, { api, el }) {
        if (ownsEvent(el, event)) {
          api.internal.popup.keydown(event);
        }
      }
    },
    bind(el, part) {
      const { internal } = part.api;
      return internal.presentation.bind(el, {
        anchor: () => contentAnchor(
          el,
          internal.contentProps().anchor,
          internal.anchorElement
        ),
        position: () => placementOptions(internal.contentProps(), { align: "start" }),
        rendered: (listener) => onProps(part, listener),
        initialFocus: internal.initialFocus
      });
    }
  }),
  // The full-screen element a popup presented as a sheet sits in.
  viewport: slot({ present: (state) => state.presentation === "sheet" }),
  // The format to type, like "MM/DD/YYYY". Inputs are described by it.
  hint: slot({
    state: (state) => {
      const { placeholder, example } = datePattern(localeOf(state));
      return { placeholder, example };
    },
    attrs: (state, { id }) => ({ id: `${id}-hint` }),
    bind: (el, { store }) => flagWhileBound(store, "hinted")
  }),
  clear: slot({
    state: (state) => ({
      empty: state.value === null && state.anchor === null,
      disabled: isDisabled(state) || state.readOnly
    }),
    attrs: (state) => ({
      type: "button",
      disabled: isDisabled(state) || state.readOnly ? "" : void 0,
      "data-empty": state.value === null && state.anchor === null ? "" : void 0
    }),
    press({ api }, event) {
      api.internal.pickValue(null, "clear-press", event);
      api.internal.focusInput();
    }
  }),
  // Selects a value it holds, like "Last 7 days". Relative dates are the app's to work out.
  preset: slot({
    props: { value: "list" },
    state: (state, { props }) => ({
      selected: valueKey(state.value) === valueKey(normalizeValue(state.mode, props.value)),
      disabled: presetDisabled(state, props.value)
    }),
    attrs: (state, { props }) => {
      const selected = valueKey(state.value) === valueKey(normalizeValue(state.mode, props.value));
      return {
        type: "button",
        disabled: presetDisabled(state, props.value) ? "" : void 0,
        "aria-pressed": String(selected),
        "data-selected": selected ? "" : void 0
      };
    },
    press({ api, props, store }, event) {
      if (presetDisabled(store.get(), props.value)) {
        return;
      }
      api.internal.pickValue(props.value, "preset-press", event);
      if (store.get().closeOnSelect) {
        api.internal.hide({ reason: "preset-press", event });
      }
    }
  }),
  ...asCalendar(calendarSlots(slot))
});
function asCalendar(slots) {
  for (const key in slots) {
    const attrs = slots[key].attrs;
    slots[key] = {
      ...slots[key],
      attrs: (...args) => ({
        "data-slot": `calendar-${key}`,
        ...attrs?.(...args)
      })
    };
  }
  return slots;
}

// node_modules/@ui-sdk/core/dist/components/date-picker/date-picker.js
var datePickerPrimitive = /* @__PURE__ */ definePrimitive({
  name: "date-picker",
  options: {
    month: "string",
    defaultMonth: "string",
    min: "string",
    max: "string",
    unavailable: "list",
    disabled: "boolean",
    readOnly: "boolean",
    months: "number",
    pageBy: "string",
    locale: "string",
    weekStartsOn: "number",
    weekdayFormat: "string",
    monthFormat: "string",
    fixedWeeks: "boolean",
    showOutsideDays: "boolean",
    today: "string",
    timeZone: "string",
    minDays: "number",
    maxDays: "number",
    allowUnavailable: "boolean",
    container: "value",
    mode: "string",
    value: "list",
    defaultValue: "list",
    onValueChange: "callback",
    onMonthChange: "callback",
    open: "boolean",
    defaultOpen: "boolean",
    onOpenChange: "callback",
    onOpenChangeComplete: "callback",
    closeOnSelect: "boolean",
    presentation: "string",
    name: "string",
    startName: "string",
    endName: "string",
    form: "string",
    required: "boolean",
    controller: "value",
    dismissible: "boolean",
    onDismissAttempt: "callback"
  },
  state: initialDatePickerState,
  controlled: ["value", "month", "open"],
  sync: syncDatePickerState,
  api: datePickerApi,
  // An arrow function, so TypeScript infers the slot names before it checks the parts.
  slots: (slot) => datePickerSlots(slot),
  agent: {
    actions: ["setOpen", "setValue", "clear", "setMonth", "previous", "next"],
    // Its value is a date, not an item, so a step never opens the calendar to look for one.
    items: () => []
  }
});
var datePicker = datePickerPrimitive;

// node_modules/@ui-sdk/react/dist/date-picker.js
var React3 = __toESM(require_react(), 1);
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
var parts = createParts(datePicker, { clear: "button" });
var DatePickerContext = React3.createContext(
  null
);
var ContainerContext = React3.createContext(void 0);
function useDatePicker(part) {
  const context = React3.useContext(DatePickerContext);
  if (!context) {
    throw new Error(`${part} must be used inside <DatePicker>.`);
  }
  return context;
}
function DatePicker({
  mode,
  value,
  defaultValue,
  onValueChange,
  month,
  defaultMonth,
  onMonthChange,
  open,
  defaultOpen,
  onOpenChange,
  onOpenChangeComplete,
  closeOnSelect,
  presentation,
  dismissible,
  onDismissAttempt,
  min,
  max,
  unavailable,
  disabled,
  readOnly,
  months: months2,
  pageBy,
  locale,
  weekStartsOn,
  weekdayFormat,
  monthFormat,
  fixedWeeks,
  showOutsideDays,
  today,
  timeZone,
  minDays,
  maxDays,
  allowUnavailable,
  name,
  startName,
  endName,
  form,
  required,
  container,
  controller,
  debug,
  children,
  ...props
}) {
  const field = useFieldControl();
  const picker = usePrimitive(datePicker, {
    mode,
    value,
    defaultValue,
    onValueChange,
    month,
    defaultMonth,
    onMonthChange,
    open,
    defaultOpen,
    onOpenChange,
    onOpenChangeComplete,
    closeOnSelect,
    presentation,
    dismissible,
    onDismissAttempt,
    min,
    max,
    unavailable,
    disabled: disabled || field?.disabled,
    readOnly,
    months: months2,
    pageBy,
    locale,
    weekStartsOn,
    weekdayFormat,
    monthFormat,
    fixedWeeks,
    showOutsideDays,
    today,
    timeZone,
    minDays,
    maxDays,
    allowUnavailable,
    name: name ?? field?.name,
    startName,
    endName,
    form,
    required,
    controller,
    debug
  });
  const context = React3.useMemo(
    () => extendHandle(picker, { field }),
    [picker, field]
  );
  const content = (state) => {
    const range = state.mode === "range";
    const submitsStart = range ? startName ?? name ?? field?.name : name ?? field?.name;
    const submitsEnd = range && (endName ?? name ?? field?.name);
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
      children === void 0 ? /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(DatePickerInput, {}),
        range && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(DatePickerInput, { end: true }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(DatePickerTrigger, {}),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(DatePickerContent, {})
      ] }) : typeof children === "function" ? children(state) : children,
      submitsStart && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("input", { ...slotIn(picker, "hidden-input", { id: "start" }) }),
      submitsEnd && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
        "input",
        {
          ...slotIn(picker, "hidden-input", { end: true, id: "end" })
        }
      )
    ] });
  };
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(DatePickerContext.Provider, { value: context, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(CalendarContext.Provider, { value: picker, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ContainerContext.Provider, { value: container, children: usePart(picker, "root", {}, { ...props, children: content }) }) }) });
}
function DatePickerInput({
  end,
  render,
  ...props
}) {
  const picker = useDatePicker("DatePickerInput");
  const start = React3.useRef(void 0);
  const input = (merged, state) => {
    const field = picker.field && !end ? picker.field : void 0;
    const [own, element] = field ? ownDescription(merged, render) : [merged, render];
    const { value, ...rest } = field ? field.props(own) : own;
    start.current ?? (start.current = { text: value });
    return renderElement(
      "input",
      { ...rest, defaultValue: start.current.text },
      element,
      state
    );
  };
  return usePart(
    picker,
    "input",
    { end, id: end ? "end" : "start" },
    { ...props, render: input },
    "input"
  );
}
var calendarIcon = /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
  "svg",
  {
    width: "16",
    height: "16",
    viewBox: "0 0 16 16",
    fill: "none",
    stroke: "currentColor",
    "aria-hidden": "true",
    children: [
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("rect", { x: "2", y: "3", width: "12", height: "11", rx: "1.5" }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("path", { d: "M2 6.5h12M5.5 1.5v3M10.5 1.5v3" })
    ]
  }
);
function DatePickerTrigger({
  children = calendarIcon,
  ...props
}) {
  return usePart(
    useDatePicker("DatePickerTrigger"),
    "trigger",
    {},
    { ...props, children },
    "button"
  );
}
function DatePickerContent({
  side,
  align,
  sideOffset,
  alignOffset,
  collisionPadding,
  arrowPadding,
  anchor,
  finalFocus,
  keepMounted,
  container,
  render,
  children,
  ...props
}) {
  const picker = useDatePicker("DatePickerContent");
  const target = usePopupContainer(useOwnContainer(container, ContainerContext));
  const content = {
    side,
    align,
    sideOffset,
    alignOffset,
    collisionPadding,
    arrowPadding,
    anchor,
    finalFocus,
    keepMounted
  };
  const { months: months2 } = picker.state;
  const body = children === void 0 ? /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { children: [
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(CalendarPrevious, {}),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(CalendarHeading, {}),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(CalendarNext, {})
    ] }),
    Array.from({ length: months2 }, (_, offset) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(CalendarGrid, { offset }, offset))
  ] }) : children;
  const element = usePart(picker, "content", content, {
    ...props,
    children: body,
    render: sheetViewport(picker, render)
  });
  return element && renderPopup(element, target);
}
var DatePickerClear = parts.Clear;

// src/desktop/componentes/Data.tsx
var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
var GATILHO = "tw:absolute tw:inset-y-0 tw:right-0 tw:grid tw:w-7 tw:place-items-center tw:border-0 tw:bg-transparent tw:p-0 tw:text-muted tw:outline-none tw:focus-visible:shadow-foco tw:data-disabled:opacity-55";
var PASSO = "tw:grid tw:size-7 tw:place-items-center tw:rounded-sm tw:border-0 tw:bg-transparent tw:p-0 tw:text-ink tw:outline-none tw:hover:bg-accent-soft tw:focus-visible:shadow-foco tw:data-disabled:opacity-40";
var DIA = "tw:size-7 tw:rounded-sm tw:border-0 tw:bg-transparent tw:p-0 tw:text-center tw:align-middle tw:text-passo tw:text-ink tw:tabular-nums tw:outline-none tw:hover:bg-accent-soft tw:data-selected:bg-accent tw:data-selected:text-on-accent tw:data-selected:hover:bg-accent tw:data-range-start:bg-accent tw:data-range-end:bg-accent tw:data-range-start:text-on-accent tw:data-range-end:text-on-accent tw:data-range-middle:bg-accent-soft tw:data-range-middle:text-ink tw:data-range-middle:data-selected:bg-accent-soft tw:data-range-middle:data-selected:text-ink tw:data-today:font-semibold tw:data-outside:text-muted tw:data-disabled:opacity-40 tw:focus-visible:shadow-foco";
function isoDe(valor) {
  const texto = valor.trim();
  const iso = /^(\d{4})-(\d{2})-(\d{2})/.exec(texto);
  const br = /^(\d{2})\/(\d{2})\/(\d{4})/.exec(texto);
  const dia = iso?.[3] ?? br?.[1];
  const mes = iso?.[2] ?? br?.[2];
  const ano = iso?.[1] ?? br?.[3];
  if (!dia || !mes || !ano || dia === "00" || mes === "00" || ano === "0000") return null;
  return `${ano}-${mes}-${dia}`;
}
function Gatilho({ rotulo }) {
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(DatePickerTrigger, { "aria-label": rotulo, className: GATILHO, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Icone, { nome: "calendario" }) });
}
function Calendario() {
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
    DatePickerContent,
    {
      sideOffset: 2,
      className: "tw:z-30 tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-2 tw:text-passo tw:text-ink tw:shadow-flutuante tw:outline-none",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "tw:mb-1 tw:flex tw:items-center tw:gap-1", children: [
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(CalendarPrevious, { "aria-label": "Mês anterior", className: PASSO, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Icone, { nome: "seta", className: "tw:rotate-90" }) }),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(CalendarHeading, { className: "tw:min-w-0 tw:flex-1 tw:text-center tw:text-passo tw:font-medium tw:text-ink" }),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(CalendarNext, { "aria-label": "Próximo mês", className: PASSO, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Icone, { nome: "seta", className: "tw:-rotate-90" }) })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(CalendarGrid, { className: "tw:w-full tw:border-collapse", children: [
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(CalendarWeekdays, { children: (indice) => /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
            CalendarWeekday,
            {
              index: indice,
              className: "tw:pb-1 tw:text-center tw:text-cromado-rotulo tw:font-medium tw:text-muted"
            }
          ) }),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(CalendarWeeks, { children: (celula) => /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(CalendarDay, { value: celula.date, className: DIA }) })
        ] })
      ]
    }
  );
}
function Data({ valor, aoMudar, aoSair, required, readOnly }) {
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
    DatePicker,
    {
      locale: "pt-BR",
      weekStartsOn: 0,
      defaultValue: isoDe(valor),
      readOnly,
      required,
      closeOnSelect: true,
      onValueChange: (proxima) => aoMudar(typeof proxima === "string" ? proxima : ""),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "tw:relative tw:flex tw:min-w-0", children: [
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
            DatePickerInput,
            {
              name: "",
              className: cx(CONTROLE, !readOnly && "tw:pr-7"),
              onBlur: aoSair ? (evento) => aoSair(evento.currentTarget.value) : void 0
            }
          ),
          !readOnly && /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Gatilho, { rotulo: "Escolher a data" })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Calendario, {})
      ]
    }
  );
}
function Intervalo({ nome }) {
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
    DatePicker,
    {
      mode: "range",
      locale: "pt-BR",
      weekStartsOn: 0,
      startName: `${nome}[0]`,
      endName: `${nome}[1]`,
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "tw:flex tw:items-center tw:gap-1", children: [
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("div", { className: "tw:w-28", children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(DatePickerInput, { name: "", "aria-label": "De", className: CONTROLE }) }),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("span", { "aria-hidden": "true", className: "tw:text-muted", children: "–" }),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "tw:relative tw:w-28", children: [
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(DatePickerInput, { end: true, name: "", "aria-label": "Até", className: cx(CONTROLE, "tw:pr-7") }),
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Gatilho, { rotulo: "Escolher o período" })
          ] })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Calendario, {})
      ]
    }
  );
}

// node_modules/@ui-sdk/core/dist/components/pagination/pagination-range.js
var count = (value, fallback) => Number.isFinite(value) ? Math.max(0, Math.floor(value)) : fallback;
var span = (start, end) => Array.from({ length: end - start + 1 }, (_, index) => start + index);
function paginationRange({
  page,
  pageCount,
  siblings,
  boundaries
}) {
  const total = count(pageCount, 0);
  const around = count(siblings, 1);
  const ends = count(boundaries, 1);
  if (total === 0) {
    return [];
  }
  const current = clampPage(page, total);
  const slots = 2 * ends + 2 * around + 3;
  if (total <= slots) {
    return span(1, total);
  }
  const start = Math.min(
    Math.max(current - around, ends + 2),
    total - ends - 1 - 2 * around
  );
  const end = start + 2 * around;
  return [
    ...span(1, ends),
    start > ends + 2 ? "ellipsis-start" : ends + 1,
    ...span(start, end),
    end < total - ends - 1 ? "ellipsis-end" : total - ends,
    ...span(total - ends + 1, total)
  ];
}
function clampPage(page, pageCount) {
  if (!Number.isFinite(page)) {
    return 1;
  }
  return Math.min(Math.max(Math.round(page), 1), Math.max(1, pageCount));
}
function pageCountOf(total, pageSize) {
  if (!Number.isFinite(total) || !Number.isFinite(pageSize) || pageSize <= 0) {
    return 1;
  }
  return Math.max(1, Math.ceil(total / pageSize));
}

// node_modules/@ui-sdk/core/dist/components/pagination/pagination.js
var currentPage = (state) => clampPage(state.page, state.pageCount);
function stepTarget2(state, step, holds = true) {
  if (holds && state.held?.step === step) {
    return { page: state.held.page, disabled: false };
  }
  const page = currentPage(state);
  const target = {
    previous: page - 1,
    next: page + 1,
    first: 1,
    last: state.pageCount
  }[step];
  const atEnd = step === "previous" || step === "first" ? page === 1 : page === state.pageCount;
  return { page: clampPage(target, state.pageCount), disabled: atEnd };
}
function stepPart(state, step) {
  const target = stepTarget2(state, step);
  return state.disabled ? { ...target, disabled: true } : target;
}
function partAttrs(state, page, disabled) {
  const disabledAttrs = {
    "aria-disabled": disabled ? "true" : void 0,
    "data-disabled": disabled ? "" : void 0
  };
  if (!state.getHref) {
    return { type: "button", ...disabledAttrs };
  }
  if (disabled) {
    return { tabindex: "-1", ...disabledAttrs };
  }
  return { href: state.getHref(page) };
}
var settings2 = (options) => ({
  pageCount: options.pageCount !== void 0 ? Math.max(1, Math.floor(options.pageCount) || 1) : options.total !== void 0 ? pageCountOf(options.total, options.pageSize ?? 10) : 1,
  siblings: options.siblings ?? 1,
  boundaries: options.boundaries ?? 1,
  getHref: options.getHref,
  disabled: !!options.disabled
});
var paginationPrimitive = /* @__PURE__ */ definePrimitive({
  name: "pagination",
  options: {
    page: "number",
    defaultPage: "number",
    onPageChange: "callback",
    pageCount: "number",
    total: "number",
    pageSize: "number",
    siblings: "number",
    boundaries: "number",
    getHref: "value",
    disabled: "boolean",
    controller: "value"
  },
  state: (options) => ({
    page: options.page ?? options.defaultPage ?? 1,
    held: null,
    ...settings2(options)
  }),
  controlled: ["page"],
  sync: (options) => ({
    ...options.page === void 0 ? {} : { page: options.page },
    ...settings2(options)
  }),
  api: (context) => {
    const { store, element } = context;
    const change = createChange(context);
    let cached;
    function items() {
      const state = store.get();
      const page = currentPage(state);
      const key = `${page}:${state.pageCount}:${state.siblings}:${state.boundaries}`;
      if (cached?.key !== key) {
        cached = {
          key,
          items: paginationRange({
            ...state,
            page,
            pageCount: state.pageCount
          })
        };
      }
      return cached.items;
    }
    function keepFocus(pressed) {
      const root = element("root");
      const doc = root?.ownerDocument;
      if (!pressed || !doc || !root.contains(doc.activeElement)) {
        return;
      }
      requestAnimationFrame(() => {
        if (doc.activeElement && doc.activeElement !== doc.body) {
          return;
        }
        const page = currentPage(store.get());
        const target = pressed.el.isConnected ? pressed.el : pressed.slot === "link" ? elements(context, "link").find(
          (link) => link.props?.page === page
        )?.el : element(pressed.slot);
        target?.focus({ preventScroll: true });
      });
    }
    function go(page, reason, event, pressed) {
      const state = store.get();
      const target = clampPage(page, state.pageCount);
      if (target === currentPage(state)) {
        return false;
      }
      keepFocus(pressed);
      return change("page", target, { reason, event });
    }
    const step = (kind) => ({ reason = "imperative", event } = {}) => {
      const target = stepTarget2(store.get(), kind, false);
      return !target.disabled && go(target.page, reason, event);
    };
    return {
      getPage: () => currentPage(store.get()),
      getPageCount: () => store.get().pageCount,
      setPage: (page, { reason = "imperative", event } = {}) => go(page, reason, event),
      next: step("next"),
      previous: step("previous"),
      first: step("first"),
      last: step("last"),
      internal: {
        items,
        // A press on a page link or a step part. A link pressed with a
        // modifier opens elsewhere and leaves the page as it is. A canceled
        // change stops a link from navigating.
        press(slot, target, event, el) {
          if (target.disabled) {
            return event?.preventDefault();
          }
          if (opensElsewhere(event, el) || target.page === currentPage(store.get())) {
            return;
          }
          const reason = slot === "link" ? "item-press" : `${slot}-press`;
          if (slot !== "link" && el?.matches("a[href]")) {
            store.set({ held: { step: slot, page: target.page } });
            setTimeout(() => store.set({ held: null }));
          }
          if (!go(target.page, reason, event, el && { el, slot })) {
            event?.preventDefault();
          }
        }
      }
    };
  },
  slots: (slot) => {
    const rangeState = (state, { api }) => ({
      page: currentPage(state),
      pageCount: state.pageCount,
      items: api.internal.items()
    });
    const stepSlot = (kind) => slot({
      role: (state) => state.getHref && stepPart(state, kind).disabled ? "link" : void 0,
      roles: ["link"],
      focus: "native",
      state: (state) => stepPart(state, kind),
      attrs: (state) => {
        const target = stepPart(state, kind);
        return partAttrs(state, target.page, target.disabled);
      },
      press: ({ api, store, el }, event) => api.internal.press(kind, stepPart(store.get(), kind), event, el)
    });
    return {
      root: slot({
        // A <nav>, or a web component, which needs the role.
        role: "navigation",
        state: rangeState,
        attrs: (state) => ({
          "data-disabled": state.disabled ? "" : void 0
        })
      }),
      list: slot({
        // Safari drops list semantics from lists styled with `list-style: none`, like Tailwind's reset does.
        role: "list",
        state: rangeState
      }),
      item: slot({ role: "listitem" }),
      link: slot({
        props: { page: "number" },
        role: (state) => state.getHref && state.disabled ? "link" : void 0,
        roles: ["link"],
        focus: "native",
        state: (state, { props }) => ({
          page: props.page,
          current: props.page === currentPage(state)
        }),
        attrs: (state, { props }) => {
          const current = props.page === currentPage(state);
          return {
            ...partAttrs(state, props.page, state.disabled),
            "aria-current": current ? "page" : void 0,
            "data-current": current ? "" : void 0
          };
        },
        press: ({ api, props, store, el }, event) => api.internal.press(
          "link",
          { page: props.page, disabled: store.get().disabled },
          event,
          el
        )
      }),
      previous: stepSlot("previous"),
      next: stepSlot("next"),
      first: stepSlot("first"),
      last: stepSlot("last"),
      // Only the gap's look. The links on each side already say which pages there are.
      ellipsis: slot({ attrs: () => ({ "aria-hidden": "true" }) })
    };
  },
  agent: {
    actions: ["setPage", "next", "previous", "first", "last"],
    reveals: true
  }
});
var pagination = paginationPrimitive;

// node_modules/@ui-sdk/react/dist/pagination.js
var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
var parts2 = createParts(pagination, {
  root: "nav",
  list: "ul",
  item: "li",
  ellipsis: "span"
});
function useTag() {
  return useHandle(pagination).state.getHref ? "a" : "button";
}
var Pagination = parts2.Root;
var PaginationList = parts2.List;
var PaginationItem = parts2.Item;
function PaginationLink({
  page,
  children = page,
  ...props
}) {
  return usePart(
    pagination,
    "link",
    { page, id: String(page) },
    { ...props, children },
    useTag()
  );
}
function useStep2(name, props) {
  return usePart(pagination, name, {}, props, useTag());
}
function PaginationPrevious(props) {
  return useStep2("previous", props);
}
function PaginationNext(props) {
  return useStep2("next", props);
}
function PaginationEllipsis({ children = "…", ...props }) {
  return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(parts2.Ellipsis, { ...props, children });
}

// src/desktop/componentes/Paginacao.tsx
var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);
var ITEM = "tw:inline-flex tw:h-campo tw:min-w-(--fx-campo) tw:items-center tw:justify-center tw:rounded-md tw:border tw:border-transparent tw:px-1.5 tw:text-passo tw:tabular-nums tw:text-ink tw:outline-none tw:hover:bg-hover tw:focus-visible:border-accent tw:focus-visible:shadow-foco tw:data-current:border-line-strong tw:data-current:bg-paper tw:data-current:font-semibold tw:data-disabled:opacity-55";
function Paginacao({ total, porPagina, pagina, aoMudar }) {
  return /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Pagination, { "aria-label": "Páginas", total, pageSize: porPagina, page: pagina, onPageChange: aoMudar, children: /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(PaginationList, { className: "tw:flex tw:items-center tw:gap-0.5", children: ({ items }) => /* @__PURE__ */ (0, import_jsx_runtime5.jsxs)(import_jsx_runtime5.Fragment, { children: [
    /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(PaginationItem, { children: /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(PaginationPrevious, { className: ITEM, children: "Anterior" }) }),
    items.map((item) => /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(PaginationItem, { children: typeof item === "number" ? /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(PaginationLink, { page: item, className: ITEM }) : /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(PaginationEllipsis, { className: "tw:px-1 tw:text-muted" }) }, item)),
    /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(PaginationItem, { children: /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(PaginationNext, { className: ITEM, children: "Próxima" }) })
  ] }) }) });
}

export {
  Data,
  Intervalo,
  Paginacao
};
