/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  CONTROLE,
  CONTROLE_SEM_ALTURA,
  afterReset,
  checkFieldOutside,
  claimInvalidFocus,
  componentFlagOf,
  createChange,
  createParts,
  cx,
  definePrimitive,
  extendHandle,
  fieldControlId,
  fieldOutsideAttrs,
  fieldOutsideErrorShown,
  fieldOutsideState,
  formInternals,
  inputSource,
  invalidFocusClaimed,
  isApple,
  isDisabledElement,
  isLabelable,
  mergeProps,
  onValidityChange,
  pageDocument,
  renderElement,
  renderVersion,
  require_jsx_runtime,
  require_react,
  resolveLazy,
  slotIn,
  usePart,
  usePrimitive,
  watchFieldsets,
  watchValue,
  writeValue
} from "./telas-chunk-GSELL4XN.js";
import {
  afterBind,
  held,
  madeLabel,
  select
} from "./telas-chunk-I6QYNWBF.js";
import {
  isComposing,
  on
} from "./telas-chunk-BXD244GH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// node_modules/@maskito/core/index.esm.js
function getContentEditableSelection(element) {
  const { anchorOffset = 0, focusOffset = 0 } = element.ownerDocument.getSelection() || {};
  const from = Math.min(anchorOffset, focusOffset);
  const to = Math.max(anchorOffset, focusOffset);
  return [from, to];
}
function setContentEditableSelection(element, [from, to]) {
  const document = element.ownerDocument;
  const range = document.createRange();
  range.setStart(element.firstChild || element, Math.min(from, element.textContent?.length ?? 0));
  range.setEnd(element.lastChild || element, Math.min(to, element.textContent?.length ?? 0));
  const selection = document.getSelection();
  if (selection) {
    selection.removeAllRanges();
    selection.addRange(range);
  }
}
var ContentEditableAdapter = class {
  constructor(element) {
    this.element = element;
    this.maxLength = Infinity;
  }
  get value() {
    return this.element.innerText.replace(/\n\n$/, "\n");
  }
  set value(value) {
    this.element.innerHTML = value.replace(/\n$/, "\n\n");
  }
  get selectionStart() {
    return getContentEditableSelection(this.element)[0];
  }
  get selectionEnd() {
    return getContentEditableSelection(this.element)[1];
  }
  setSelectionRange(from, to) {
    setContentEditableSelection(this.element, [from ?? 0, to ?? 0]);
  }
  select() {
    this.setSelectionRange(0, this.value.length);
  }
};
function maskitoAdaptContentEditable(element) {
  const adapter = new ContentEditableAdapter(element);
  return new Proxy(element, {
    get(target, prop) {
      if (prop in adapter) {
        return adapter[prop];
      }
      const nativeProperty = target[prop];
      return typeof nativeProperty === "function" ? nativeProperty.bind(target) : nativeProperty;
    },
    set(target, prop, val, receiver) {
      return Reflect.set(prop in adapter ? adapter : target, prop, val, receiver);
    }
  });
}
var MASKITO_DEFAULT_ELEMENT_PREDICATE = (e) => e.isContentEditable ? maskitoAdaptContentEditable(e) : e.querySelector("input,textarea") || e;
var MASKITO_DEFAULT_OPTIONS = {
  mask: /^.*$/,
  preprocessors: [],
  postprocessors: [],
  plugins: [],
  overwriteMode: "shift"
};
var MaskHistory = class {
  constructor() {
    this.now = null;
    this.past = [];
    this.future = [];
  }
  undo() {
    const state = this.past.pop();
    if (state && this.now) {
      this.future.push(this.now);
      this.updateElement(state, "historyUndo");
    }
  }
  redo() {
    const state = this.future.pop();
    if (state && this.now) {
      this.past.push(this.now);
      this.updateElement(state, "historyRedo");
    }
  }
  updateHistory(state) {
    if (!this.now) {
      this.now = state;
      return;
    }
    const isValueChanged = this.now.value !== state.value;
    const isSelectionChanged = this.now.selection.some((item, index) => item !== state.selection[index]);
    if (!isValueChanged && !isSelectionChanged) {
      return;
    }
    if (isValueChanged) {
      this.past.push(this.now);
      this.future = [];
    }
    this.now = state;
  }
  updateElement(state, inputType) {
    this.now = state;
    this.updateElementState(state, { inputType, data: null });
  }
};
function areElementValuesEqual(sampleState, ...states) {
  return states.every(({ value }) => value === sampleState.value);
}
function areElementStatesEqual(sampleState, ...states) {
  return states.every(({ value, selection }) => value === sampleState.value && selection[0] === sampleState.selection[0] && selection[1] === sampleState.selection[1]);
}
function applyOverwriteMode({ value, selection }, newCharacters, mode) {
  const [from, to] = selection;
  const computedMode = typeof mode === "function" ? mode({ value, selection }) : mode;
  return {
    value,
    selection: computedMode === "replace" ? [from, Math.max(from + newCharacters.length, to)] : [from, to]
  };
}
function isFixedCharacter(char) {
  return typeof char === "string";
}
function getLeadingFixedCharacters(mask, validatedValuePart, newCharacter, initialElementState) {
  let leadingFixedCharacters = "";
  for (let i = validatedValuePart.length; i < mask.length; i++) {
    const charConstraint = mask[i] || "";
    const isInitiallyExisted = initialElementState?.value[i] === charConstraint;
    if (!isFixedCharacter(charConstraint) || charConstraint === newCharacter && !isInitiallyExisted) {
      return leadingFixedCharacters;
    }
    leadingFixedCharacters += charConstraint;
  }
  return leadingFixedCharacters;
}
function validateValueWithMask(value, maskExpression) {
  return Array.isArray(maskExpression) ? value.length === maskExpression.length && Array.from(value).every((char, i) => {
    const charConstraint = maskExpression[i] || "";
    return isFixedCharacter(charConstraint) ? char === charConstraint : char.match(charConstraint);
  }) : maskExpression.test(value);
}
function guessValidValueByPattern(elementState, mask, initialElementState) {
  let maskedFrom = null;
  let maskedTo = null;
  const maskedValue = Array.from(elementState.value).reduce((validatedCharacters, char, charIndex) => {
    const leadingCharacters = getLeadingFixedCharacters(mask, validatedCharacters, char, initialElementState);
    const newValidatedChars = `${validatedCharacters}${leadingCharacters}`;
    const charConstraint = mask[newValidatedChars.length] || "";
    if (maskedFrom === null && charIndex >= elementState.selection[0]) {
      maskedFrom = newValidatedChars.length;
    }
    if (maskedTo === null && charIndex >= elementState.selection[1]) {
      maskedTo = newValidatedChars.length;
    }
    if (isFixedCharacter(charConstraint)) {
      return `${newValidatedChars}${charConstraint}`;
    }
    if (char.match(charConstraint)) {
      return `${newValidatedChars}${char}`;
    }
    return leadingCharacters.startsWith(char) ? newValidatedChars : validatedCharacters;
  }, "");
  const trailingFixedCharacters = getLeadingFixedCharacters(mask, maskedValue, "", initialElementState);
  return {
    value: validateValueWithMask(`${maskedValue}${trailingFixedCharacters}`, mask) ? `${maskedValue}${trailingFixedCharacters}` : maskedValue,
    // issues: https://github.com/typescript-eslint/typescript-eslint/issues/12069
    // eslint-disable-next-line @typescript-eslint/no-unnecessary-condition
    selection: [maskedFrom ?? maskedValue.length, maskedTo ?? maskedValue.length]
  };
}
function guessValidValueByRegExp({ value, selection }, maskRegExp) {
  const [from, to] = selection;
  let newFrom = from;
  let newTo = to;
  const validatedValue = Array.from(value).reduce((validatedValuePart, char, i) => {
    const newPossibleValue = `${validatedValuePart}${char}`;
    if (from === i) {
      newFrom = validatedValuePart.length;
    }
    if (to === i) {
      newTo = validatedValuePart.length;
    }
    return newPossibleValue.match(maskRegExp) ? newPossibleValue : validatedValuePart;
  }, "");
  return {
    value: validatedValue,
    selection: [
      Math.min(newFrom, validatedValue.length),
      Math.min(newTo, validatedValue.length)
    ]
  };
}
function calibrateValueByMask(elementState, mask, initialElementState = null) {
  if (validateValueWithMask(elementState.value, mask)) {
    return elementState;
  }
  const { value, selection } = Array.isArray(mask) ? guessValidValueByPattern(elementState, mask, initialElementState) : guessValidValueByRegExp(elementState, mask);
  return {
    selection,
    value: Array.isArray(mask) ? value.slice(0, mask.length) : value
  };
}
function removeFixedMaskCharacters(initialElementState, mask) {
  if (!Array.isArray(mask)) {
    return initialElementState;
  }
  const [from, to] = initialElementState.selection;
  const selection = [];
  const unmaskedValue = Array.from(initialElementState.value).reduce((rawValue, char, i) => {
    const charConstraint = mask[i] || "";
    if (i === from) {
      selection.push(rawValue.length);
    }
    if (i === to) {
      selection.push(rawValue.length);
    }
    return isFixedCharacter(charConstraint) && charConstraint === char ? rawValue : `${rawValue}${char}`;
  }, "");
  if (selection.length < 2) {
    selection.push(...Array.from({ length: 2 - selection.length }).fill(unmaskedValue.length));
  }
  return {
    value: unmaskedValue,
    selection: [selection[0], selection[1]]
  };
}
var MaskModel = class {
  constructor(initialElementState, maskOptions) {
    this.maskOptions = maskOptions;
    this.unmaskInitialState = { value: "", selection: [0, 0] };
    this.value = "";
    this.selection = [0, 0];
    const expression = this.getMaskExpression(initialElementState);
    const { value, selection } = calibrateValueByMask(initialElementState, expression);
    this.unmaskInitialState = removeFixedMaskCharacters({ value, selection }, expression);
    this.value = value;
    this.selection = selection;
  }
  addCharacters(newCharacters) {
    const { value, selection, maskOptions } = this;
    const initialElementState = { value, selection };
    const { selection: [from, to] } = applyOverwriteMode(initialElementState, newCharacters, maskOptions.overwriteMode);
    const maskExpression = this.getMaskExpression({
      value: `${value.slice(0, from)}${newCharacters}${value.slice(to)}`,
      selection: [from + newCharacters.length, from + newCharacters.length]
    });
    const [unmaskedFrom, unmaskedTo] = applyOverwriteMode(this.unmaskInitialState, newCharacters, maskOptions.overwriteMode).selection;
    const newUnmaskedLeadingValuePart = `${this.unmaskInitialState.value.slice(0, unmaskedFrom)}${newCharacters}`;
    const newCaretIndex = newUnmaskedLeadingValuePart.length;
    const maskedElementState = calibrateValueByMask({
      value: `${newUnmaskedLeadingValuePart}${this.unmaskInitialState.value.slice(unmaskedTo)}`,
      selection: [newCaretIndex, newCaretIndex]
    }, maskExpression, initialElementState);
    const prevLeadingPart = value.slice(0, from);
    const newLeadingPartState = calibrateValueByMask({
      value: newUnmaskedLeadingValuePart,
      selection: [newCaretIndex, newCaretIndex]
    }, maskExpression, initialElementState);
    const isInvalidCharsInsertion = newLeadingPartState.value === prevLeadingPart || newLeadingPartState.value.length < prevLeadingPart.length && removeFixedMaskCharacters(newLeadingPartState, maskExpression).value === this.unmaskInitialState.value.slice(0, unmaskedFrom);
    if (isInvalidCharsInsertion || areElementStatesEqual(this, maskedElementState)) {
      throw new Error("Invalid mask value");
    }
    this.value = maskedElementState.value;
    this.selection = maskedElementState.selection;
  }
  deleteCharacters() {
    const [from, to] = this.selection;
    if (from === to || !to) {
      return;
    }
    const { value } = this;
    const maskExpression = this.getMaskExpression({
      value: `${value.slice(0, from)}${value.slice(to)}`,
      selection: [from, from]
    });
    const initialElementState = { value };
    const [unmaskedFrom, unmaskedTo] = this.unmaskInitialState.selection;
    const newUnmaskedValue = `${this.unmaskInitialState.value.slice(0, unmaskedFrom)}${this.unmaskInitialState.value.slice(unmaskedTo)}`;
    const maskedElementState = calibrateValueByMask({ value: newUnmaskedValue, selection: [unmaskedFrom, unmaskedFrom] }, maskExpression, initialElementState);
    this.value = maskedElementState.value;
    this.selection = maskedElementState.selection;
  }
  getMaskExpression(elementState) {
    const { mask } = this.maskOptions;
    return typeof mask === "function" ? mask(elementState) : mask;
  }
};
var EventListener = class {
  constructor(element) {
    this.element = element;
    this.listeners = [];
  }
  listen(eventType, fn, options) {
    const untypedFn = fn;
    this.element.addEventListener(eventType, untypedFn, options);
    this.listeners.push(() => this.element.removeEventListener(eventType, untypedFn, options));
  }
  destroy() {
    this.listeners.forEach((stopListen) => stopListen());
  }
};
var HotkeyModifier = {
  CTRL: 1 << 0,
  ALT: 1 << 1,
  SHIFT: 1 << 2,
  META: 1 << 3
};
var HotkeyCode = {
  Y: 89,
  Z: 90
};
function isHotkey(event, modifiers, hotkeyCode) {
  return event.ctrlKey === !!(modifiers & HotkeyModifier.CTRL) && event.altKey === !!(modifiers & HotkeyModifier.ALT) && event.shiftKey === !!(modifiers & HotkeyModifier.SHIFT) && event.metaKey === !!(modifiers & HotkeyModifier.META) && /**
   * We intentionally use legacy {@link KeyboardEvent#keyCode `keyCode`} property. It is more
   * "keyboard-layout"-independent than {@link KeyboardEvent#key `key`} or {@link KeyboardEvent#code `code`} properties.
   * @see {@link https://github.com/taiga-family/maskito/issues/315 `KeyboardEvent#code` issue}
   */
  event.keyCode === hotkeyCode;
}
function isRedo(event) {
  return isHotkey(event, HotkeyModifier.CTRL, HotkeyCode.Y) || // Windows
  isHotkey(event, HotkeyModifier.CTRL | HotkeyModifier.SHIFT, HotkeyCode.Z) || // Windows & Android
  isHotkey(event, HotkeyModifier.META | HotkeyModifier.SHIFT, HotkeyCode.Z);
}
function isUndo(event) {
  return isHotkey(event, HotkeyModifier.CTRL, HotkeyCode.Z) || // Windows & Android
  isHotkey(event, HotkeyModifier.META, HotkeyCode.Z);
}
function getLineSelection({ value, selection }, isForward) {
  const [from, to] = selection;
  if (from !== to) {
    return [from, to];
  }
  const nearestBreak = isForward ? value.slice(from).indexOf("\n") + 1 || value.length : value.slice(0, to).lastIndexOf("\n") + 1;
  const selectFrom = isForward ? from : nearestBreak;
  const selectTo = isForward ? nearestBreak : to;
  return [selectFrom, selectTo];
}
function getNotEmptySelection({ value, selection }, isForward) {
  const [from, to] = selection;
  if (from !== to) {
    return [from, to];
  }
  const notEmptySelection = isForward ? [from, to + 1] : [from - 1, to];
  return notEmptySelection.map((x) => Math.min(Math.max(x, 0), value.length));
}
var TRAILING_SPACES_REG = /\s+$/g;
var LEADING_SPACES_REG = /^\s+/g;
var SPACE_REG = /\s/;
function getWordSelection({ value, selection }, isForward) {
  const [from, to] = selection;
  if (from !== to) {
    return [from, to];
  }
  if (isForward) {
    const valueAfterSelectionStart = value.slice(from);
    const [leadingSpaces] = valueAfterSelectionStart.match(LEADING_SPACES_REG) || [
      ""
    ];
    const nearestWordEndIndex = valueAfterSelectionStart.trimStart().search(SPACE_REG);
    return [
      from,
      nearestWordEndIndex === -1 ? value.length : from + leadingSpaces.length + nearestWordEndIndex
    ];
  }
  const valueBeforeSelectionEnd = value.slice(0, to);
  const [trailingSpaces] = valueBeforeSelectionEnd.match(TRAILING_SPACES_REG) || [""];
  const selectedWordLength = valueBeforeSelectionEnd.trimEnd().split("").reverse().findIndex((char) => SPACE_REG.exec(char));
  return [
    selectedWordLength === -1 ? 0 : to - trailingSpaces.length - selectedWordLength,
    to
  ];
}
function maskitoPipe(processors = []) {
  return (initialData, ...args) => processors.reduce((data, fn) => ({ ...data, ...fn(data, ...args) }), initialData);
}
function maskitoTransform(valueOrState, maskitoOptions) {
  const options = {
    ...MASKITO_DEFAULT_OPTIONS,
    ...maskitoOptions
  };
  const preprocessor = maskitoPipe(options.preprocessors);
  const postprocessor = maskitoPipe(options.postprocessors);
  const initialElementState = typeof valueOrState === "string" ? { value: valueOrState, selection: [0, 0] } : valueOrState;
  const { elementState } = preprocessor({ elementState: initialElementState, data: "" }, "validation");
  const maskModel = new MaskModel(elementState, options);
  const { value, selection } = postprocessor(maskModel, initialElementState);
  return typeof valueOrState === "string" ? value : { value, selection };
}
function createBrokenDefaultPlugin() {
  return (element) => {
    const eventListener = new EventListener(element);
    let isVirtualAndroidKeyboard = false;
    let beforeinputEvent = null;
    let value = element.value;
    eventListener.listen("keydown", ({ key }) => {
      isVirtualAndroidKeyboard = key === "Unidentified";
    });
    eventListener.listen("beforeinput", (event) => {
      beforeinputEvent = event;
      value = element.value;
    });
    eventListener.listen("input", (event) => {
      if (isVirtualAndroidKeyboard && beforeinputEvent?.defaultPrevented && beforeinputEvent.inputType === "deleteContentBackward" && event.inputType === "deleteContentBackward") {
        element.value = value;
        beforeinputEvent = null;
      }
    }, { capture: true });
    return () => eventListener.destroy();
  };
}
var SPACE = " ";
function createDoubleSpacePlugin() {
  let prevValue = "";
  let prevCaretIndex = 0;
  let prevEvent = null;
  let prevRejectedSpace = false;
  return (element) => {
    const eventListener = new EventListener(element);
    eventListener.listen("beforeinput", (event) => {
      const { value, selectionStart, selectionEnd } = element;
      const rejectedSpace = prevEvent?.inputType === "insertText" && prevEvent.data === SPACE && !value.slice(0, Number(selectionEnd)).endsWith(SPACE);
      if (event.inputType === "insertText" && event.data === `.${SPACE}`) {
        if (prevEvent?.inputType === "deleteContentBackward" && prevRejectedSpace) {
          element.value = prevValue;
          element.setSelectionRange(prevCaretIndex, prevCaretIndex);
        } else if (rejectedSpace) {
          element.setSelectionRange(selectionStart, selectionStart);
        }
      }
      prevRejectedSpace = rejectedSpace;
      prevEvent = event;
      prevValue = value;
      prevCaretIndex = Number((rejectedSpace ? prevCaretIndex : selectionEnd) === value.length ? selectionEnd : selectionStart);
    });
    return () => eventListener.destroy();
  };
}
var BUILT_IN_PLUGINS = [createDoubleSpacePlugin(), createBrokenDefaultPlugin()];
var Maskito = class extends MaskHistory {
  constructor(element, maskitoOptions) {
    super();
    this.element = element;
    this.maskitoOptions = maskitoOptions;
    this.isTextArea = this.element.nodeName === "TEXTAREA";
    this.eventListener = new EventListener(this.element);
    this.options = {
      ...MASKITO_DEFAULT_OPTIONS,
      ...this.maskitoOptions
    };
    this.preprocessor = maskitoPipe(this.options.preprocessors);
    this.postprocessor = maskitoPipe(this.options.postprocessors);
    this.teardowns = this.options.plugins.concat(BUILT_IN_PLUGINS).map((plugin) => plugin(this.element, this.options));
    this.upcomingElementState = null;
    this.updateHistory(this.elementState);
    this.eventListener.listen("keydown", (event) => {
      if (isRedo(event)) {
        event.preventDefault();
        return this.redo();
      }
      if (isUndo(event)) {
        event.preventDefault();
        return this.undo();
      }
    });
    this.eventListener.listen("beforeinput", (event) => {
      const isForward = event.inputType.includes("Forward");
      this.updateHistory(this.elementState);
      switch (event.inputType) {
        case "deleteByCut":
        case "deleteContentBackward":
        case "deleteContentForward":
          return this.delete(getNotEmptySelection(this.elementState, isForward), event);
        case "deleteHardLineBackward":
        case "deleteHardLineForward":
        case "deleteSoftLineBackward":
        case "deleteSoftLineForward":
          return this.delete(getLineSelection(this.elementState, isForward), event);
        case "deleteWordBackward":
        case "deleteWordForward":
          return this.delete(getWordSelection(this.elementState, isForward), event);
        case "historyRedo":
          event.preventDefault();
          return this.redo();
        // historyUndo/historyRedo will not be triggered if value was modified programmatically
        case "historyUndo":
          event.preventDefault();
          return this.undo();
        case "insertCompositionText":
          return;
        // will be handled inside `compositionend` event
        case "insertLineBreak":
        case "insertParagraph":
          return this.handleEnter(event);
        case "insertReplacementText":
          return;
        case "insertFromDrop":
        case "insertFromPaste":
        case "insertText":
        default:
          return this.insert(event.data ?? // `event.data` for `contentEditable` is always `null` for paste/drop events
          event.dataTransfer?.getData("text/plain") ?? "", event);
      }
    });
    this.eventListener.listen("input", () => {
      if (this.upcomingElementState && !areElementStatesEqual(this.upcomingElementState, this.elementState)) {
        this.updateElementState(this.upcomingElementState);
      }
      this.upcomingElementState = null;
    }, { capture: true });
    this.eventListener.listen("input", ({ inputType }) => {
      if (inputType === "insertCompositionText") {
        return;
      }
      this.ensureValueFitsMask();
      this.updateHistory(this.elementState);
    });
    this.eventListener.listen("compositionend", () => {
      this.ensureValueFitsMask();
      this.updateHistory(this.elementState);
    });
  }
  destroy() {
    this.eventListener.destroy();
    this.teardowns.forEach((teardown) => teardown?.());
  }
  delete(selection, event) {
    const isForward = event?.inputType.includes("Forward");
    const initialState = {
      value: this.elementState.value,
      selection
    };
    const { elementState } = this.preprocessor({
      elementState: initialState,
      data: ""
    }, isForward ? "deleteForward" : "deleteBackward");
    const maskModel = new MaskModel(elementState, this.options);
    maskModel.deleteCharacters();
    const newElementState = this.postprocessor(maskModel, initialState);
    if (areElementValuesEqual(initialState, elementState, maskModel, newElementState)) {
      const [from, to] = elementState.selection;
      event?.preventDefault();
      return this.updateSelectionRange(isForward ? [to, to] : [from, from]);
    }
    this.upcomingElementState = newElementState;
  }
  insert(data, event) {
    const { options, maxLength, elementState: initialElementState } = this;
    const [from, to] = initialElementState.selection;
    const { elementState, data: insertedText = data } = this.preprocessor({
      data,
      elementState: initialElementState
    }, "insert");
    const maskModel = new MaskModel(elementState, options);
    try {
      maskModel.addCharacters(insertedText);
    } catch {
      return event?.preventDefault();
    }
    this.upcomingElementState = this.clampState(this.postprocessor(maskModel, initialElementState));
    const noInputEventDispatch = initialElementState.value.length >= maxLength && from === to;
    if (noInputEventDispatch) {
      if (options.overwriteMode === "replace" && !areElementStatesEqual(this.upcomingElementState, initialElementState)) {
        this.dispatchInputEvent({ inputType: "insertText", data });
      } else {
        this.upcomingElementState = null;
      }
    }
  }
  updateElementState({ value, selection }, eventInit) {
    const initialValue = this.elementState.value;
    this.updateValue(value);
    this.updateSelectionRange(selection);
    if (eventInit && initialValue !== this.element.value) {
      this.dispatchInputEvent(eventInit);
    }
  }
  get elementState() {
    const { value, selectionStart, selectionEnd } = this.element;
    return {
      value,
      selection: [selectionStart ?? 0, selectionEnd ?? 0]
    };
  }
  get maxLength() {
    const { maxLength } = this.element;
    return maxLength === -1 ? Infinity : maxLength;
  }
  updateSelectionRange([from, to]) {
    const { element } = this;
    if (element.matches(":focus") && (element.selectionStart !== from || element.selectionEnd !== to)) {
      element.setSelectionRange(from, to);
    }
  }
  updateValue(value) {
    if (this.element.value !== value || this.element.isContentEditable) {
      this.element.value = value;
    }
  }
  ensureValueFitsMask() {
    this.updateElementState(maskitoTransform(this.elementState, this.options), {
      inputType: "insertText",
      data: null
    });
  }
  dispatchInputEvent(eventInit = {
    inputType: "insertText",
    data: null
  }) {
    this.element.dispatchEvent(new InputEvent("input", {
      ...eventInit,
      bubbles: true,
      cancelable: false
    }));
  }
  handleEnter(event) {
    if (this.isTextArea || this.element.isContentEditable) {
      this.insert("\n", event);
    }
  }
  clampState({ value, selection }) {
    const [from, to] = selection;
    const max = this.maxLength;
    return {
      value: value.slice(0, max),
      selection: [Math.min(from, max), Math.min(to, max)]
    };
  }
};

// src/desktop/mascaras.ts
var DIGITO = /\d/;
var LETRA_OU_DIGITO = /[A-Za-z\d]/;
function vezes(parte, quantas) {
  return Array.from({ length: quantas }, () => parte);
}
var MAIUSCULAS = ({ value, selection }) => ({
  value: value.toUpperCase(),
  selection
});
var MASCARAS = {
  cnpj: {
    mask: [
      ...vezes(LETRA_OU_DIGITO, 2),
      ".",
      ...vezes(LETRA_OU_DIGITO, 3),
      ".",
      ...vezes(LETRA_OU_DIGITO, 3),
      "/",
      ...vezes(LETRA_OU_DIGITO, 4),
      "-",
      ...vezes(DIGITO, 2)
    ],
    postprocessors: [MAIUSCULAS]
  },
  cpf: {
    mask: [...vezes(DIGITO, 3), ".", ...vezes(DIGITO, 3), ".", ...vezes(DIGITO, 3), "-", ...vezes(DIGITO, 2)]
  },
  cep: { mask: [...vezes(DIGITO, 5), "-", ...vezes(DIGITO, 3)] },
  // Sem o DDD, que fica em campo próprio: oito dígitos, ou nove no celular.
  telefone: {
    mask: ({ value }) => value.replace(/\D/g, "").length > 8 ? [...vezes(DIGITO, 5), "-", ...vezes(DIGITO, 4)] : [...vezes(DIGITO, 4), "-", ...vezes(DIGITO, 4)]
  },
  data: { mask: [...vezes(DIGITO, 2), "/", ...vezes(DIGITO, 2), "/", ...vezes(DIGITO, 4)] },
  dataHora: {
    mask: [...vezes(DIGITO, 2), "/", ...vezes(DIGITO, 2), "/", ...vezes(DIGITO, 4), " ", ...vezes(DIGITO, 2), ":", ...vezes(DIGITO, 2)]
  },
  tempo: { mask: [...vezes(DIGITO, 2), ":", ...vezes(DIGITO, 2)] },
  inteiro: { mask: /^\d*$/ }
};
var EXEMPLOS = {
  cnpj: "00.000.000/0000-00",
  cpf: "000.000.000-00",
  cep: "00000-000",
  telefone: "0000-0000",
  data: "dd/mm/aaaa",
  dataHora: "dd/mm/aaaa hh:mm",
  tempo: "hh:mm",
  inteiro: ""
};
function mascaraDeValor(casas) {
  return { mask: new RegExp(String.raw`^-?[\d.]*` + (casas > 0 ? String.raw`(,\d{0,` + casas + "})?" : "") + "$") };
}
function comMascara(valor, mascara) {
  return valor === "" ? "" : maskitoTransform(valor, MASCARAS[mascara]);
}

// node_modules/@ui-sdk/core/dist/foundation/forms/control.js
var controlSelector = '[data-slot="slider"],[data-slot="color-picker"],[data-slot="date-input"],[data-slot="time-input"],input:not([type="hidden"]):not([aria-hidden="true"]),select,textarea,[data-slot="checkbox-group"],[role="checkbox"],[role="switch"],[role="radiogroup"],[role="radio"],[role="combobox"],[role="slider"],[role="spinbutton"],[role="textbox"],[role="listbox"],[data-slot="file-input-trigger"]';
var isSingleSlider = (el) => el.matches('[data-slot="slider"]') && !el.querySelector('[data-slot="slider-thumb"][data-index="1"]');
var isControl = (el) => el.matches(controlSelector) && !isSingleSlider(el);
function findControl(root, accepts = () => true) {
  if (isControl(root)) {
    return root;
  }
  for (const el of Array.from(
    root.querySelectorAll(controlSelector)
  )) {
    if (accepts(el) && !isSingleSlider(el)) {
      return el;
    }
  }
}
function activateControl(control, event) {
  const role = control.getAttribute("role");
  const checkable = role === "checkbox" || role === "switch" || role === "radio" || control instanceof HTMLInputElement && (control.type === "checkbox" || control.type === "radio");
  const plainButton = control instanceof HTMLButtonElement && !role;
  if (checkable || plainButton || role === "radiogroup") {
    if (checkable && !isDisabledElement(control)) {
      control.focus();
    }
    control.click();
  } else if (role === "group") {
    ;
    (control.querySelector("input:not([type='hidden'])") ?? control.querySelector('[tabindex="0"]'))?.focus();
  } else {
    control.focus();
  }
  event?.preventDefault();
}
function unfocusableControl(label) {
  const control = label instanceof HTMLLabelElement ? label.control : null;
  return control instanceof HTMLElement && control.tabIndex < 0 && !control.hasAttribute("tabindex") ? control : void 0;
}
function pressesInside(event, el, control) {
  const target = event.target;
  if (control?.contains(target) && !(control.contains(el) && el.contains(target))) {
    return true;
  }
  const inner = target.closest?.("a[href], button, input, select, textarea");
  return !!inner && inner !== el && el.contains(inner);
}

// node_modules/@ui-sdk/core/dist/foundation/forms/field-root.js
var roots = /* @__PURE__ */ new WeakSet();
function holdRoot(el) {
  roots.add(el);
  return () => roots.delete(el);
}
function fieldOf(el) {
  const slotted = el.closest('[data-slot="field"]');
  for (let node = el; node && node !== slotted; node = node.parentElement) {
    if (roots.has(node)) {
      return node;
    }
  }
  return slotted;
}

// node_modules/@ui-sdk/core/dist/components/field/field-control.js
var validityKeys = [
  "valueMissing",
  "typeMismatch",
  "patternMismatch",
  "tooLong",
  "tooShort",
  "rangeUnderflow",
  "rangeOverflow",
  "stepMismatch",
  "badInput",
  "customError"
];
var valid = { valid: true, flags: {}, message: "" };
function validates(el) {
  return el instanceof HTMLInputElement || el instanceof HTMLSelectElement || el instanceof HTMLTextAreaElement || !!formInternals(el) || isFormAssociated(el);
}
function isFormAssociated(el) {
  return !!el.constructor.formAssociated && "validity" in el;
}
function controlsIn(root) {
  return Array.from(root.querySelectorAll("*")).filter(
    (el) => validates(el) && el.type !== "hidden" && fieldOf(el) === root
  );
}
function validityOf(el) {
  const internals = formInternals(el);
  const target = internals ?? el;
  return {
    willValidate: target.willValidate,
    validity: target.validity,
    message: target.validationMessage
  };
}
var isRequired = (el) => el.hasAttribute("required") || el.getAttribute("aria-required") === "true";

// node_modules/@ui-sdk/core/dist/components/field/field-attrs.js
function fieldState(state, api) {
  const show = api.shown();
  const bad = api.invalid();
  return {
    disabled: api.disabled(),
    required: state.required,
    focused: state.focused,
    invalid: show && bad,
    // Only the browser's own validation says a value is valid.
    valid: state.external === void 0 && show && !bad
  };
}
function dataAttrs(state, api) {
  const { disabled, required, focused, invalid, valid: valid2 } = fieldState(state, api);
  return {
    "data-disabled": disabled ? "" : void 0,
    "data-required": required ? "" : void 0,
    "data-focused": focused ? "" : void 0,
    "data-invalid": invalid ? "" : void 0,
    "data-valid": valid2 ? "" : void 0
  };
}
function errorState(state, api) {
  return { ...fieldState(state, api), message: state.validity.message };
}
function errorShown(state, api, props) {
  if (typeof props.match === "boolean") {
    return props.match;
  }
  if (api.disabled() || !api.shown() || !api.invalid()) {
    return false;
  }
  if (typeof props.match === "string") {
    return state.external === void 0 && !!state.validity.flags[props.match];
  }
  return true;
}
function references(state, api) {
  if (state.bound) {
    return state;
  }
  return {
    labels: [`${api.id}-label`],
    descriptions: [`${api.id}-description`],
    errors: errorShown(state, api, {}) ? [`${api.id}-error`] : []
  };
}
function controlAttrs(state, api, props, fallback) {
  const { invalid } = fieldState(state, api);
  const { labels, descriptions, errors } = references(state, api);
  const described = [props.describedBy, ...descriptions, ...errors].filter(
    Boolean
  );
  const id = props.id ?? fallback;
  const named = state.namedByContent && labels.length ? [...labels, id] : labels;
  return {
    id,
    // Also set beside a native <label for>, so labels that aren't one, and
    // controls a <label> can't point at, are named too.
    "aria-labelledby": named.length ? named.join(" ") : void 0,
    "aria-describedby": described.length ? described.join(" ") : void 0,
    "aria-invalid": invalid ? "true" : void 0,
    disabled: state.disabled ? "" : void 0,
    ...dataAttrs(state, api)
  };
}
function bindFoundControl(root, api, store) {
  let current;
  let written = /* @__PURE__ */ new Map();
  let added = /* @__PURE__ */ new Set();
  let gave;
  let replaced;
  let had = /* @__PURE__ */ new Map();
  const write = () => {
    const control = current;
    if (!control || !root.contains(control) || api.internal.hasControlPart()) {
      return;
    }
    const state = store.get();
    const describedBy = (control.getAttribute("aria-describedby") ?? "").split(/\s+/).filter((id) => id && !added.has(id)).join(" ");
    const { id: _id, ...attrs } = controlAttrs(
      state,
      api,
      { id: control.id, describedBy },
      fieldControlId(api.id)
    );
    const { descriptions, errors } = references(state, api);
    added = /* @__PURE__ */ new Set([...descriptions, ...errors]);
    const next = /* @__PURE__ */ new Map();
    for (const [name2, value] of Object.entries(attrs)) {
      if (value === void 0) {
        if (written.has(name2)) {
          if (name2 === "aria-labelledby" && replaced) {
            control.setAttribute(name2, replaced);
          } else {
            control.removeAttribute(name2);
          }
        }
        continue;
      }
      const current2 = control.getAttribute(name2);
      if (name2 === "aria-labelledby" && current2 !== null && current2 !== written.get(name2)) {
        if (!madeLabel(current2)) {
          continue;
        }
        replaced = current2;
      } else if (current2 !== null && !written.has(name2)) {
        had.set(name2, current2);
      }
      next.set(name2, value);
      if (current2 !== value) {
        control.setAttribute(name2, value);
      }
    }
    written = next;
    const name = state.name;
    const named = submitterOf(control, root);
    const own = named?.getAttribute("name");
    if (!named || own != null && (gave?.el !== named || own !== gave.name)) {
      return;
    }
    if (name) {
      named.setAttribute("name", name);
    } else if (own != null) {
      named.removeAttribute("name");
    }
    gave = { el: named, name };
  };
  const release = (control) => {
    for (const [name, value] of written) {
      const now = control.getAttribute(name);
      if (name === "aria-describedby") {
        const own = (now ?? "").split(/\s+/).filter((id) => id && !added.has(id)).join(" ");
        if (own) {
          control.setAttribute(name, own);
        } else {
          control.removeAttribute(name);
        }
      } else if (now === value) {
        const kept = name === "aria-labelledby" ? replaced : had.get(name);
        if (kept != null) {
          control.setAttribute(name, kept);
        } else {
          control.removeAttribute(name);
        }
      }
    }
    if (gave?.name && gave.el.getAttribute("name") === gave.name) {
      gave.el.removeAttribute("name");
    }
    if (control.id === fieldControlId(api.id)) {
      control.removeAttribute("id");
    }
    written = /* @__PURE__ */ new Map();
    added = /* @__PURE__ */ new Set();
    replaced = void 0;
    had = /* @__PURE__ */ new Map();
    gave = void 0;
  };
  const adopt = (control) => {
    if (!control.id) {
      control.id = fieldControlId(api.id);
    }
    api.internal.adopt(control);
  };
  const described = typeof MutationObserver === "undefined" ? void 0 : new MutationObserver((records) => {
    if (current && records.some((record) => record.attributeName === "id")) {
      adopt(current);
    }
    write();
  });
  const find = () => {
    if (api.internal.hasControlPart()) {
      return;
    }
    const next = api.control();
    if (next === current) {
      return;
    }
    if (current) {
      release(current);
    }
    current = next;
    if (!next) {
      described?.disconnect();
      store.set({ controlId: null, labelable: true, namedByContent: false });
      return;
    }
    adopt(next);
    described?.disconnect();
    described?.observe(next, { attributeFilter: ["aria-describedby", "id"] });
    write();
  };
  queueMicrotask(find);
  const unsubscribe = store.subscribe(() => {
    find();
    write();
  });
  const observer = typeof MutationObserver === "undefined" ? void 0 : new MutationObserver(find);
  observer?.observe(root, {
    childList: true,
    subtree: true,
    attributeFilter: ["role", "data-slot"]
  });
  return () => {
    unsubscribe();
    observer?.disconnect();
    described?.disconnect();
  };
}
function submitterOf(control, root) {
  for (let node = control; node && node !== root; node = node.parentElement) {
    if (formInternals(node)) {
      return node;
    }
  }
  return control.matches("input, select, textarea") ? control : void 0;
}
function descriptionId(parts2, id, key) {
  const first = [...parts2].find((part) => part.slot === "description")?.key;
  return !key || first === key ? `${id}-description` : `${id}-description-${key}`;
}

// node_modules/@ui-sdk/core/dist/components/field/field-set.js
function registerById(el, register) {
  let id = el.id;
  let unregister = register(id);
  if (typeof MutationObserver === "undefined") {
    return () => unregister();
  }
  const observer = new MutationObserver(() => {
    if (el.id === id) {
      return;
    }
    id = el.id;
    unregister();
    unregister = register(id);
  });
  observer.observe(el, { attributeFilter: ["id"] });
  return () => {
    observer.disconnect();
    unregister();
  };
}

// node_modules/@ui-sdk/core/dist/components/field/field.js
var matchAttribute = (attribute) => attribute === null ? void 0 : attribute === "" || attribute === "true" ? true : attribute === "false" ? false : attribute;
var ownControl = (root) => (el) => fieldOf(el) === root;
function fieldApiBody(context) {
  const { id, store, element, parts: parts2 } = context;
  let root;
  const shown = () => store.get().external ?? store.get().revealed;
  const disabled = () => store.get().disabled || store.get().formDisabled;
  const invalid = () => store.get().external ?? !store.get().validity.valid;
  const errorInPage = () => {
    const state = store.get();
    for (const part of parts2()) {
      if (part.slot !== "error" || !held(part) || part.el?.isConnected === false) {
        continue;
      }
      if (errorShown(state, api, part.props)) {
        return true;
      }
    }
    return false;
  };
  let holder;
  const errorId = (state, key) => {
    const first = holder ?? [...parts2()].find(
      (part) => part.slot === "error" && part.props.id === void 0 && errorShown(state, api, part.props)
    )?.key;
    return !key || first === key ? `${id}-error` : `${id}-error-${key}`;
  };
  let wired = [];
  let quiet = true;
  let quietTimer;
  function hush() {
    quiet = true;
    clearTimeout(quietTimer);
    quietTimer = setTimeout(() => quiet = false);
  }
  function readValidity(controls) {
    wired = controls;
    let next = valid;
    for (const el of controls) {
      const { willValidate, validity, message: message2 } = validityOf(el);
      if (!willValidate || validity.valid) {
        continue;
      }
      const flags = {};
      for (const key of validityKeys) {
        if (validity[key]) {
          flags[key] = true;
        }
      }
      const flag = componentFlagOf(el);
      if (flag && flags.customError) {
        delete flags.customError;
        flags[flag] = true;
      }
      next = { valid: false, flags, message: message2 };
      break;
    }
    const required = controls.some(isRequired);
    if (required !== store.get().required) {
      store.set({ required });
    }
    const current = store.get().validity;
    if (current.valid !== next.valid || current.message !== next.message || validityKeys.some((key) => !!current.flags[key] !== !!next.flags[key])) {
      store.set({ validity: next });
    }
  }
  const api = {
    id,
    shown,
    disabled,
    invalid,
    // The element labels and messages are wired to.
    control: () => element("control") ?? (root ? findControl(root, ownControl(root)) : void 0),
    activate(event) {
      const control = api.control();
      if (control && !disabled()) {
        activateControl(control, event);
      }
    },
    internal: {
      errorId,
      descriptionId: (key) => descriptionId(parts2(), id, key),
      bindRoot(el) {
        root = el;
        const release = holdRoot(el);
        const cleanup = bindRoot(el);
        return () => {
          release();
          cleanup();
        };
      },
      // A microtask after binding, since Vue binds mid-hydration. Each takes out
      // only its own entry, so two parts sharing an id don't drop each other.
      register(list, partId) {
        let active = true;
        let added = false;
        afterBind(() => {
          if (active) {
            added = true;
            store.set({ [list]: [...store.get()[list], partId] });
          }
        });
        return () => {
          active = false;
          afterBind(() => {
            const items = store.get()[list];
            const index = items.indexOf(partId);
            if (added && index !== -1) {
              store.set({ [list]: items.filter((_, at) => at !== index) });
            }
          });
        };
      },
      holdError(el, key) {
        if (el.id !== `${id}-error`) {
          return () => {
          };
        }
        holder = key;
        return () => queueMicrotask(() => {
          if (holder === key && !el.isConnected) {
            holder = void 0;
          }
        });
      },
      // The browser's message for the current problem, which an empty error shows.
      message: () => store.get().validity.message,
      // Controls rendered by a framework bind before their field's root.
      hasControlPart: () => !!element("control"),
      // Screen readers don't read an error that appears or changes while the
      // person stays where they are, so its text goes to the shared announcer.
      announce(el) {
        if (typeof MutationObserver === "undefined") {
          return () => {
          };
        }
        const textOf = () => el.textContent?.replace(/\s+/g, " ").trim() ?? "";
        let silent = quiet;
        let said = "";
        const say = () => {
          const text = textOf();
          if (!text || text === said) {
            return;
          }
          said = text;
          if (silent) {
            return;
          }
          import("./telas-announce-U3XDCCKK.js").then(
            ({ announce }) => el.isConnected && announce(text, { doc: el.ownerDocument }),
            () => {
            }
          );
        };
        const timer = setTimeout(() => {
          if (silent) {
            said = textOf();
          }
          silent = false;
          say();
        });
        const observer = new MutationObserver(say);
        observer.observe(el, {
          childList: true,
          characterData: true,
          subtree: true
        });
        return () => {
          clearTimeout(timer);
          observer.disconnect();
        };
      },
      adopt(el) {
        const namedByContent = el instanceof HTMLButtonElement && !el.hasAttribute("role");
        afterBind(
          () => store.set({
            controlId: el.id || null,
            labelable: isLabelable(el) && !namedByContent,
            namedByContent
          })
        );
      }
    }
  };
  let queued = false;
  const check = () => {
    if (queued) {
      return;
    }
    queued = true;
    queueMicrotask(() => {
      queued = false;
      if (root) {
        readValidity(controlsIn(root));
      }
    });
  };
  function bindRoot(el) {
    check();
    hush();
    afterBind(() => store.set({ bound: true }));
    const form = () => {
      const control = controlsIn(el)[0];
      return formInternals(control)?.form ?? control?.form ?? el.closest("form");
    };
    const cleanups = [
      watchFieldsets(el, (formDisabled) => store.set({ formDisabled })),
      on(el, "focusin", () => store.set({ focused: true })),
      on(el, "focusout", (event) => {
        if (event.relatedTarget instanceof Node && el.contains(event.relatedTarget)) {
          return;
        }
        store.set({ focused: false });
      })
    ];
    const focused = el.contains(el.ownerDocument.activeElement);
    if (focused !== store.get().focused) {
      store.set({ focused });
    }
    const onChange = (event) => {
      if (event.target instanceof Node && el.contains(event.target)) {
        check();
      }
    };
    for (const type of ["input", "change"]) {
      el.ownerDocument.addEventListener(type, onChange);
      cleanups.push(() => el.ownerDocument.removeEventListener(type, onChange));
    }
    const onInvalid = (event) => {
      const target = event.target;
      hush();
      store.set({ revealed: true });
      readValidity(controlsIn(el));
      if (!errorInPage()) {
        if (invalidFocusClaimed(target, form())) {
          event.preventDefault();
        }
        return;
      }
      event.preventDefault();
      claimInvalidFocus(target, form());
    };
    el.addEventListener("invalid", onInvalid, true);
    cleanups.push(() => el.removeEventListener("invalid", onInvalid, true));
    const onReset = (event) => {
      if (event.target !== form()) {
        return;
      }
      afterReset(event, () => {
        store.set({ revealed: false });
        readValidity(controlsIn(el));
      });
    };
    el.ownerDocument.addEventListener("reset", onReset, true);
    cleanups.push(
      () => el.ownerDocument.removeEventListener("reset", onReset, true)
    );
    let external = store.get().external;
    cleanups.push(
      store.subscribe(() => {
        const next = store.get().external;
        if (next === void 0 === (external === void 0)) {
          external = next;
          return;
        }
        external = next;
        store.set({ revealed: false });
        check();
      })
    );
    cleanups.push(
      onValidityChange((control) => {
        if (el.contains(control)) {
          check();
        }
      })
    );
    if (typeof MutationObserver !== "undefined") {
      const observer = new MutationObserver((records) => {
        const left = wired.some((control) => !el.contains(control));
        if (left || records.some((record) => record.type === "attributes")) {
          check();
        }
      });
      observer.observe(el, {
        subtree: true,
        childList: true,
        attributeFilter: ["required", "aria-required", "disabled", "pattern"]
      });
      cleanups.push(() => observer.disconnect());
    }
    return () => {
      clearTimeout(quietTimer);
      cleanups.forEach((cleanup) => cleanup());
    };
  }
  return api;
}
var fieldApi = fieldApiBody;
var fieldPrimitive = /* @__PURE__ */ definePrimitive({
  name: "field",
  options: {
    name: "string",
    disabled: "boolean",
    invalid: "boolean"
  },
  state: (options) => ({
    disabled: !!options.disabled,
    name: options.name,
    external: options.invalid,
    focused: false,
    revealed: false,
    formDisabled: false,
    validity: valid,
    labels: [],
    descriptions: [],
    errors: [],
    bound: false,
    controlId: null,
    labelable: true,
    namedByContent: false,
    required: false
  }),
  sync: (options) => ({
    disabled: !!options.disabled,
    name: options.name,
    external: options.invalid
  }),
  api: (context) => fieldApi(context),
  slots: (slot) => ({
    root: slot({
      state: (state, { api }) => fieldState(state, api),
      attrs: (state, { api }) => dataAttrs(state, api),
      bind: (el, { api, store }) => {
        const cleanups = [api.internal.bindRoot(el)];
        if (!api.internal.hasControlPart()) {
          cleanups.push(bindFoundControl(el, api, store));
        }
        return () => cleanups.forEach((cleanup) => cleanup());
      }
    }),
    label: slot({
      props: { id: "string" },
      state: (state, { api }) => fieldState(state, api),
      attrs: (state, { id, props, api }) => ({
        id: props.id ?? `${id}-label`,
        for: state.labelable ? state.controlId ?? fieldControlId(id) : void 0,
        ...dataAttrs(state, api)
      }),
      // A label that isn't a native one for the control activates it all the
      // same, and so does a native one whose control takes no focus itself,
      // like a color picker's group, which the browser would leave unfocused.
      press({ api, el }, event) {
        const label = el instanceof HTMLLabelElement ? el : void 0;
        if (label?.control && (!unfocusableControl(label) || event && pressesInside(event, label, label.control))) {
          return;
        }
        api.activate(event);
      },
      bind: (el, { api }) => registerById(el, (id) => api.internal.register("labels", id))
    }),
    description: slot({
      // Renderers key each description by a made value, like errors.
      props: { id: "string", value: { kind: "string", from: "field" } },
      state: (state, { api }) => fieldState(state, api),
      attrs: (state, { key, props, api }) => ({
        id: props.id ?? api.internal.descriptionId(key),
        ...dataAttrs(state, api)
      }),
      bind: (el, { api }) => registerById(el, (id) => api.internal.register("descriptions", id))
    }),
    error: slot({
      props: {
        id: "id",
        match: matchAttribute,
        // Internal: renderers key each error by a made value, so an invalid
        // submit reads every error's own `match`. Field has no `field` slot,
        // so no element attribute either.
        value: { kind: "string", from: "field" }
      },
      present: (state, { props, api }) => errorShown(state, api, props),
      state: (state, { api }) => errorState(state, api),
      attrs: (state, { id, key, props, api }) => ({
        id: props.id ?? api.internal.errorId(state, key),
        ...dataAttrs(state, api)
      }),
      bind: (el, { api, key }) => {
        const unregister = registerById(
          el,
          (id) => api.internal.register("errors", id)
        );
        const unhold = api.internal.holdError(el, key);
        const unannounce = api.internal.announce(el);
        return () => {
          unregister();
          unhold();
          unannounce();
        };
      }
    }),
    // The control, when a framework renders it: a control of this package, or
    // a native input through the field's own control part.
    control: slot({
      props: { id: "string", describedBy: "string" },
      state: (state, { api }) => fieldState(state, api),
      attrs: (state, { id, props, api }) => controlAttrs(state, api, props, fieldControlId(id)),
      bind: (el, { api }) => {
        api.internal.adopt(el);
        return () => {
        };
      }
    })
  }),
  agent: { shown: (state) => !!state.errors.length }
});
var field = fieldPrimitive;

// node_modules/@ui-sdk/react/dist/field.js
var React2 = __toESM(require_react(), 1);

// node_modules/@ui-sdk/react/dist/field-context.js
var React = __toESM(require_react(), 1);
var FieldContext = React.createContext(null);
var noop = () => () => {
};
var zero = () => 0;
function useFieldControl(own) {
  return useJoinField(React.useContext(FieldContext), own);
}
function useJoinField(field2, own) {
  const version = field2 ? () => renderVersion(field2.instance) : zero;
  React.useSyncExternalStore(
    field2 ? field2.instance.subscribe : noop,
    version,
    version
  );
  if (!field2) {
    return null;
  }
  return {
    name: field2.name,
    disabled: field2.disabled,
    // Merges the field's attributes for its control into the control's props,
    // keeping the control's own description ahead of the field's. The field
    // decides the id.
    props: (props) => {
      const label = props["aria-labelledby"];
      const merged = slotIn(
        field2,
        "control",
        { id: (own ?? props).id, describedBy: props["aria-describedby"] },
        {
          ...props,
          id: void 0,
          "aria-labelledby": madeLabel(label) ? void 0 : label
        }
      );
      return {
        ...merged,
        "aria-labelledby": merged["aria-labelledby"] ?? label,
        "data-slot": props["data-slot"]
      };
    }
  };
}
function ownDescription(props, render) {
  const rendered = resolveLazy(render);
  const own = React.isValidElement(rendered) ? rendered.props["aria-describedby"] : void 0;
  if (own === void 0 || !React.isValidElement(rendered)) {
    return [props, rendered];
  }
  const element = React.cloneElement(rendered, {
    "aria-describedby": void 0
  });
  return [{ ...props, "aria-describedby": own }, element];
}
function controlRender(field2, tag, render, after) {
  if (!field2 && !after) {
    return render;
  }
  return (props, state) => {
    const [own, element] = field2 ? ownDescription(props, render) : [props, render];
    return React.createElement(
      React.Fragment,
      null,
      renderElement(tag, field2 ? field2.props(own) : own, element, state),
      after
    );
  };
}

// node_modules/@ui-sdk/react/dist/field.js
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var DescribedContext = React2.createContext(null);
var outsideRefs = {
  label: (el) => checkFieldOutside(
    el,
    "label",
    "Put the control inside it, or point its `htmlFor` at the control."
  ),
  control: (el) => checkFieldOutside(el, "control")
};
function outside(slot, tag, { render, ...props }) {
  const ref = outsideRefs[slot];
  return renderElement(
    tag,
    mergeProps(fieldOutsideAttrs(slot), props, { ref }),
    render,
    fieldOutsideState
  );
}
function InField({
  field: field2,
  slot,
  part,
  props,
  tag
}) {
  return usePart(field2, slot, part, props, tag);
}
function Field({
  name,
  disabled,
  invalid,
  debug,
  ...props
}) {
  const field2 = usePrimitive(field, { name, disabled, invalid, debug });
  const context = React2.useMemo(
    () => extendHandle(field2, { name, disabled }),
    [field2, name, disabled]
  );
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(FieldContext.Provider, { value: context, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(DescribedContext.Provider, { value: field2, children: usePart(field2, "root", {}, props, "div") }) });
}
function FieldLabel(props) {
  const field2 = React2.useContext(FieldContext);
  if (!field2) {
    return outside("label", "label", props);
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    InField,
    {
      field: field2,
      slot: "label",
      part: { id: props.id },
      props,
      tag: "label"
    }
  );
}
function FieldDescription(props) {
  const described = React2.useContext(DescribedContext);
  const made = React2.useId();
  if (!described) {
    return outside("description", "p", props);
  }
  const owner = described;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    InField,
    {
      field: owner,
      slot: "description",
      part: { id: props.id, value: made },
      props,
      tag: "p"
    }
  );
}
function FieldError({
  match,
  children = message,
  ...props
}) {
  const field2 = React2.useContext(FieldContext);
  const made = React2.useId();
  if (!field2) {
    return fieldOutsideErrorShown({ match }) ? outside("error", "div", { ...props, children }) : null;
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    InField,
    {
      field: field2,
      slot: "error",
      part: { id: props.id, value: made, match },
      props: { ...props, children },
      tag: "div"
    }
  );
}
var message = (state) => state.message;

// node_modules/@ui-sdk/core/dist/foundation/forms/text-field.js
var textFields = /* @__PURE__ */ new WeakMap();
var initialText = (options) => {
  const value = options.value ?? options.defaultValue ?? "";
  return { value, filled: value !== "" };
};
var syncText = (options) => options.value === void 0 ? {} : { value: options.value, filled: options.value !== "" };
function textFieldApi({
  store,
  options,
  element
}, change, slot) {
  const control = () => element(slot);
  const isControlled = () => options().value !== void 0;
  let writing = false;
  const read = (value) => store.set({ value, filled: value !== "" });
  function write(value, reason, event) {
    const el = control();
    if (el?.type === "file" && value !== "") {
      return false;
    }
    if (!change("value", value, { reason, event })) {
      return false;
    }
    if (!isControlled()) {
      read(value);
    }
    if (!el || el.value === value) {
      return true;
    }
    writing = true;
    writeValue(el, value, { asUser: true });
    writing = false;
    return true;
  }
  function typed(el, event) {
    if (writing) {
      return;
    }
    const previous = store.get().value;
    const next = el.value;
    if (next === previous) {
      return;
    }
    if (change("value", next, { reason: "input-change", event })) {
      if (!isControlled()) {
        read(next);
      }
      return;
    }
    if (event.isComposing) {
      return;
    }
    const { selectionStart } = el;
    el.value = previous;
    if (selectionStart !== null) {
      const caret = Math.max(
        0,
        selectionStart - (next.length - previous.length)
      );
      el.setSelectionRange(caret, caret);
    }
  }
  const api = {
    getValue: () => store.get().value,
    setValue: (value, {
      reason = "imperative",
      event
    } = {}) => write(value, reason, event),
    clear: ({
      reason = "imperative",
      event
    } = {}) => write("", reason, event),
    focus: () => control()?.focus(),
    internal: {
      control,
      clearPress: (event) => write("", "clear-press", event),
      bind(el) {
        textFields.set(el, api);
        if (!isControlled()) {
          if (el.value === "" && el.defaultValue === "") {
            writeValue(el, store.get().value);
          }
          read(el.value);
        }
        const cleanups = [
          // Typing goes through `change` below, and resets through the reset listener.
          watchValue(el, (source) => {
            if (source === "write" && !isControlled()) {
              read(el.value);
            }
          }),
          // Bound on the element, so it runs before frameworks hear the event at their root.
          on(el, "input", (event) => typed(el, event)),
          // Browsers differ on whether an `input` follows the end of a composition.
          on(el, "compositionend", (event) => typed(el, event)),
          // A reset puts the default back, unless the change is canceled. The
          // browser restores the element's own default, which React moves with
          // a controlled input's value, so `defaultValue` wins when it's set.
          on(
            pageDocument(el),
            "reset",
            (event) => {
              if (event.target !== el.form) {
                return;
              }
              afterReset(event, () => {
                const target = options().defaultValue ?? el.value;
                const show = (value) => {
                  if (el.value !== value) {
                    el.value = value;
                  }
                };
                if (target === store.get().value) {
                  show(target);
                  return;
                }
                if (!change("value", target, { reason: "reset" })) {
                  show(store.get().value);
                } else if (!isControlled()) {
                  show(target);
                  read(target);
                }
              });
            },
            { capture: true }
          )
        ];
        return () => {
          textFields.delete(el);
          cleanups.forEach((cleanup) => cleanup());
        };
      }
    }
  };
  return api;
}
function focusFromSurroundings(event, container, field2) {
  const target = event?.target;
  if (!(target instanceof Element) || !target.isConnected || !container || !field2) {
    return;
  }
  const interactive = target.closest(
    "button, a[href], input, textarea, select, label, [tabindex]"
  );
  if (interactive && container.contains(interactive)) {
    return;
  }
  field2.focus();
}

// node_modules/@ui-sdk/core/dist/components/input/input.js
function textState(state, props) {
  return {
    filled: state.filled,
    disabled: !!props.disabled,
    readOnly: !!props.readOnly,
    required: !!props.required
  };
}
function textAttrs(state, props) {
  return {
    "data-filled": state.filled ? "" : void 0,
    "data-disabled": props.disabled ? "" : void 0,
    "data-readonly": props.readOnly ? "" : void 0,
    "data-required": props.required ? "" : void 0
  };
}
var inputPrimitive = /* @__PURE__ */ definePrimitive({
  name: "input",
  options: {
    value: "string",
    defaultValue: "string",
    onValueChange: "callback",
    controller: "value"
  },
  state: (options) => initialText(options),
  live: ["value"],
  sync: syncText,
  api: (context) => textFieldApi(context, createChange(context), "root"),
  slots: (slot) => ({
    root: slot({
      props: { disabled: "boolean", readOnly: "boolean", required: "boolean" },
      state: (state, { props }) => textState(state, props),
      attrs: (state, { props }) => textAttrs(state, props),
      bind: (el, { api }) => api.internal.bind(el)
    })
  }),
  agent: { actions: ["setValue", "clear"] }
});
var input = inputPrimitive;
function fitContent(el) {
  if (typeof CSS !== "undefined" && CSS.supports("field-sizing", "content")) {
    el.style.setProperty("field-sizing", "content");
    return () => el.style.removeProperty("field-sizing");
  }
  let width = -1;
  const fit = () => {
    el.style.height = "auto";
    const borders = el.offsetHeight - el.clientHeight;
    el.style.height = `${el.scrollHeight + borders}px`;
  };
  fit();
  const unwatch = watchValue(el, fit);
  const observer = typeof ResizeObserver === "undefined" ? void 0 : new ResizeObserver(([entry]) => {
    if (entry.contentRect.width === width) {
      return;
    }
    width = entry.contentRect.width;
    fit();
  });
  observer?.observe(el);
  return () => {
    unwatch();
    observer?.disconnect();
    el.style.removeProperty("height");
  };
}
var textareaPrimitive = /* @__PURE__ */ definePrimitive({
  name: "textarea",
  options: {
    value: "string",
    defaultValue: "string",
    onValueChange: "callback",
    controller: "value",
    autoResize: "boolean",
    onSubmit: "callback",
    submitShortcut: "string"
  },
  // `autoResize` is state, so turning it on or off after mount reaches the bound root.
  state: (options) => ({
    ...initialText(options),
    autoResize: !!options.autoResize
  }),
  live: ["value"],
  sync: (options) => ({
    ...syncText(options),
    autoResize: !!options.autoResize
  }),
  api: (context) => {
    const field2 = textFieldApi(context, createChange(context), "root");
    const { options, store, element } = context;
    function submitKey(event) {
      const shortcut = options().submitShortcut;
      if (!shortcut || event.key !== "Enter") {
        return;
      }
      const mod = isApple() ? event.metaKey : event.ctrlKey;
      const submits = shortcut === "enter" ? !event.shiftKey && !mod && !event.altKey : mod && !event.shiftKey;
      if (!submits) {
        return;
      }
      const { onSubmit } = options();
      const form = element("root")?.form;
      if (!onSubmit && !form) {
        return;
      }
      event.preventDefault();
      if (onSubmit) {
        onSubmit(store.get().value, { event });
      } else {
        form?.requestSubmit();
      }
    }
    return { ...field2, internal: { ...field2.internal, submitKey } };
  },
  slots: (slot) => ({
    root: slot({
      props: { disabled: "boolean", readOnly: "boolean", required: "boolean" },
      state: (state, { props }) => textState(state, props),
      attrs: (state, { props }) => textAttrs(state, props),
      on: { keydown: (event, { api }) => api.internal.submitKey(event) },
      bind: (el, { api, store }) => {
        const unbind = api.internal.bind(el);
        let unfit;
        const follow = () => {
          const { autoResize } = store.get();
          if (autoResize && !unfit) {
            unfit = fitContent(el);
          } else if (!autoResize && unfit) {
            unfit();
            unfit = void 0;
          }
        };
        follow();
        const unfollow = select(store, "autoResize", true, follow);
        return () => {
          unbind();
          unfollow();
          unfit?.();
        };
      }
    })
  }),
  agent: { actions: ["setValue", "clear"] }
});
var textarea = textareaPrimitive;
var fieldSelector = 'input:not([type="hidden"]), textarea';
function groupAttrs(state) {
  return {
    "data-filled": state.filled ? "" : void 0,
    "data-disabled": state.disabled ? "" : void 0,
    "data-readonly": state.readOnly ? "" : void 0
  };
}
var inputGroupPrimitive = /* @__PURE__ */ definePrimitive({
  // Its parts are `input-group` and `input-clear`.
  name: "input",
  state: (_options) => ({
    filled: false,
    disabled: false,
    readOnly: false
  }),
  api: ({ store, element }) => {
    inputSource();
    const control = () => element("group")?.querySelector(fieldSelector) ?? void 0;
    function clear(event) {
      const el = control();
      if (!el || store.get().disabled || store.get().readOnly) {
        return;
      }
      const field2 = textFields.get(el);
      if (field2) {
        field2.internal.clearPress(event);
      } else {
        writeValue(el, "", { asUser: true });
      }
      el.focus();
    }
    return {
      control,
      clear,
      internal: {
        // Sets the state the group shows, like the docs' attribute tables do without a field.
        update: (state) => store.set(state),
        // Escape empties a filled field that has a Clear part, like a native
        // search field, and a dialog around it stays open until it's empty.
        escapeKey(event) {
          const { filled, disabled, readOnly } = store.get();
          if (event.key !== "Escape" || event.defaultPrevented || isComposing(event) || event.target !== control() || !element("clear") || !filled || disabled || readOnly) {
            return;
          }
          event.preventDefault();
          clear(event);
        }
      }
    };
  },
  slots: (slot) => ({
    group: slot({
      state: (state) => state,
      attrs: (state) => groupAttrs(state),
      // Presses on the group's own text and icons focus the field, like a label would.
      press: ({ api, el }, event) => focusFromSurroundings(event, el, api.control()),
      on: { keydown: (event, { api }) => api.internal.escapeKey(event) },
      bind: (el, { store, api }) => {
        let field2;
        let fieldsetDisabled = false;
        let cleanups = [];
        let active = true;
        const update = () => {
          if (!field2) {
            return;
          }
          store.set({
            filled: field2.value !== "",
            disabled: field2.disabled || fieldsetDisabled,
            readOnly: field2.readOnly
          });
        };
        const find = () => {
          if (!active) {
            return;
          }
          const next = api.control();
          if (next === field2) {
            return;
          }
          cleanups.forEach((cleanup) => cleanup());
          cleanups = [];
          field2 = next;
          if (!field2) {
            return;
          }
          const observer = new MutationObserver(update);
          observer.observe(field2, { attributeFilter: ["disabled", "readonly"] });
          cleanups = [
            watchValue(field2, update),
            watchFieldsets(field2, (disabled) => {
              fieldsetDisabled = disabled;
              update();
            }),
            () => observer.disconnect()
          ];
          update();
        };
        find();
        queueMicrotask(find);
        const children = new MutationObserver(find);
        children.observe(el, { childList: true, subtree: true });
        return () => {
          active = false;
          children.disconnect();
          cleanups.forEach((cleanup) => cleanup());
        };
      }
    }),
    // Shown while the field has text it can clear.
    clear: slot({
      present: (state) => state.filled && !state.disabled && !state.readOnly,
      state: (state) => state,
      attrs: (state) => ({ type: "button", ...groupAttrs(state) }),
      press: ({ api }, event) => api.clear(event)
    })
  }),
  // The Input inside is the component an agent reads and clears.
  agent: { shown: () => false }
});
var inputGroup = inputGroupPrimitive;

// node_modules/@ui-sdk/react/dist/text-control.js
var ignore = () => {
};
function controlProps(props, field2) {
  return {
    disabled: props.disabled || field2?.disabled,
    readOnly: props.readOnly,
    required: props.required
  };
}
function elementProps(props, field2, value, defaultValue) {
  return {
    name: field2?.name,
    ...props,
    value,
    defaultValue,
    onChange: props.onChange ?? (value === void 0 ? void 0 : ignore)
  };
}

// node_modules/@ui-sdk/react/dist/input.js
function Input({
  value,
  defaultValue,
  onValueChange,
  controller,
  debug,
  render,
  ...props
}) {
  const field2 = useFieldControl();
  const input2 = usePrimitive(input, {
    value,
    defaultValue,
    onValueChange,
    controller,
    debug
  });
  const element = {
    ...elementProps(props, field2, value, defaultValue),
    render: controlRender(field2, "input", render)
  };
  return usePart(input2, "root", controlProps(props, field2), element, "input");
}
var parts = createParts(inputGroup, { clear: "button" });
var InputClear = parts.Clear;

// node_modules/@ui-sdk/react/dist/textarea.js
function Textarea({
  value,
  defaultValue,
  onValueChange,
  controller,
  debug,
  autoResize,
  onSubmit,
  submitShortcut,
  render,
  ...props
}) {
  const field2 = useFieldControl();
  const textarea2 = usePrimitive(textarea, {
    value,
    defaultValue,
    onValueChange,
    controller,
    debug,
    autoResize,
    onSubmit,
    submitShortcut
  });
  const element = {
    ...elementProps(props, field2, value, defaultValue),
    render: controlRender(field2, "textarea", render)
  };
  return usePart(
    textarea2,
    "root",
    controlProps(props, field2),
    element,
    "textarea"
  );
}

// node_modules/@maskito/react/index.esm.js
var import_react = __toESM(require_react());
function adaptReactControlledElement(element) {
  const valueSetter = Object.getOwnPropertyDescriptor(getPrototype(element), "value")?.set;
  if (!valueSetter) {
    return element;
  }
  const adapter = {
    set value(value) {
      valueSetter.call(element, value);
    }
  };
  return new Proxy(element, {
    get(target, prop) {
      const nativeProperty = target[prop];
      return typeof nativeProperty === "function" ? nativeProperty.bind(target) : nativeProperty;
    },
    set(target, prop, val, receiver) {
      return Reflect.set(prop in adapter ? adapter : target, prop, val, receiver);
    }
  });
}
function getPrototype(element) {
  switch (element.nodeName) {
    case "INPUT":
      return globalThis.HTMLInputElement.prototype;
    case "TEXTAREA":
      return globalThis.HTMLTextAreaElement.prototype;
    default:
      return null;
  }
}
var useIsomorphicLayoutEffect = typeof window === "undefined" ? import_react.useEffect : import_react.useLayoutEffect;
function isThenable(x) {
  return x && typeof x === "object" && "then" in x;
}
var useMaskito = ({ options = null, elementPredicate = MASKITO_DEFAULT_ELEMENT_PREDICATE } = {}) => {
  const [hostElement, setHostElement] = (0, import_react.useState)(null);
  const [element, setElement] = (0, import_react.useState)(null);
  const onRefChange = (0, import_react.useCallback)((node) => {
    setHostElement(node);
  }, []);
  const latestPredicateRef = (0, import_react.useRef)(elementPredicate);
  const latestOptionsRef = (0, import_react.useRef)(options);
  latestPredicateRef.current = elementPredicate;
  latestOptionsRef.current = options;
  useIsomorphicLayoutEffect(() => {
    if (!hostElement) {
      return;
    }
    const elementOrPromise = elementPredicate(hostElement);
    if (isThenable(elementOrPromise)) {
      void elementOrPromise.then((el) => {
        if (latestPredicateRef.current === elementPredicate && latestOptionsRef.current === options) {
          setElement(el);
        }
      });
    } else {
      setElement(elementOrPromise);
    }
    return () => {
      setElement(null);
    };
  }, [hostElement, elementPredicate, latestPredicateRef, options, latestOptionsRef]);
  useIsomorphicLayoutEffect(() => {
    if (!element || !options) {
      return;
    }
    const maskedElement = new Maskito(adaptReactControlledElement(element), options);
    return () => {
      maskedElement.destroy();
      setElement(null);
    };
  }, [options, element]);
  return onRefChange;
};

// src/desktop/componentes/Campo.tsx
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
function Campo({ rotulo, nome, erro, descricao, obrigatorio, complemento, desabilitado, className, children }) {
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    Field,
    {
      name: nome,
      disabled: desabilitado,
      invalid: erro ? true : void 0,
      className: cx("tw:flex tw:min-w-0 tw:flex-col tw:gap-0.5", className),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(FieldLabel, { className: "tw:text-cromado-rotulo tw:font-medium tw:text-muted tw:data-invalid:text-danger", children: [
          rotulo,
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { "aria-hidden": "true", className: cx("tw:text-danger", !obrigatorio && "tw:hidden tw:in-data-required:inline"), children: " *" })
        ] }),
        children,
        descricao && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(FieldDescription, { className: "tw:text-cromado-rotulo tw:text-muted", children: descricao }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(FieldError, { match: "valueMissing", className: "tw:text-cromado-rotulo tw:text-danger", children: "Preencha este campo." }),
        erro && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(FieldError, { match: true, className: "tw:text-cromado-rotulo tw:text-danger", children: erro }),
        complemento
      ]
    }
  );
}
function Entrada({ numero, mascara, formato, defaultValue, placeholder, className, ...resto }) {
  const comFormato = useMaskito({ options: mascara ? MASCARAS[mascara] : formato ?? null });
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
    Input,
    {
      autoComplete: "off",
      inputMode: numero ? "decimal" : mascara && mascara !== "cnpj" ? "numeric" : void 0,
      ...resto,
      ref: comFormato,
      defaultValue: mascara && defaultValue ? comMascara(defaultValue, mascara) : defaultValue,
      placeholder: placeholder ?? (mascara ? EXEMPLOS[mascara] || void 0 : void 0),
      className: cx(CONTROLE, numero && "tw:text-right tw:tabular-nums", mascara && "tw:tabular-nums", className)
    }
  );
}
function AreaDeTexto({ className, ...resto }) {
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Textarea, { rows: 3, ...resto, className: cx(CONTROLE_SEM_ALTURA, "tw:resize-y tw:py-1", className) });
}

export {
  useFieldControl,
  ownDescription,
  controlRender,
  mascaraDeValor,
  Campo,
  Entrada,
  AreaDeTexto
};
