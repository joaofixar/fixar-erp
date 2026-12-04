/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  enforceHidden,
  entering,
  isComposing,
  on
} from "./telas-chunk-BXD244GH.js";
import {
  __privateAdd,
  __privateGet,
  __privateSet,
  __publicField
} from "./telas-chunk-4KS7FWJK.js";

// node_modules/@ui-sdk/core/dist/foundation/kernel/after-bind.js
var pending = /* @__PURE__ */ new Set();
var scheduled = false;
function afterBind(write) {
  pending.add(write);
  if (!scheduled) {
    scheduled = true;
    queueMicrotask(runBindWrites);
  }
}
function runBindWrites() {
  scheduled = false;
  try {
    for (const write of pending) {
      pending.delete(write);
      write();
    }
  } finally {
    if (pending.size && !scheduled) {
      scheduled = true;
      queueMicrotask(runBindWrites);
    }
  }
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/dev-stub.js
var dev = false;
function emit(_event) {
}
function warn(_message, _from, _detail) {
}
function note(_message, _from, _detail) {
}
function warnMissing(slots, _from) {
  return slots;
}
function exposeShortcuts(_list) {
}
function checkRoles(_slots, _from) {
}
function checkRole(_definition, _slot, _own, _role, _from, _live) {
}
function checkFocus(_focus, _slot, _el, _from) {
}
function expectControlled(_instance, _info, _current) {
}
function forgetControlled(_instance) {
}
function heardControlled(_instance, _options) {
}
function measured(read) {
  read();
}
var isMeasuring = () => false;
function checkEvent(_reason, _event, _from) {
}
function checkPrevented(_name, _prevented, _details, _from) {
}
function checkControlled(_from, _keys, _options, _paired) {
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/store.js
var changedInPlace = /* @__PURE__ */ new WeakSet();
function sameValue(a, b) {
  if (Object.is(a, b)) {
    return true;
  }
  if (!Array.isArray(a) || !Array.isArray(b) || a.length !== b.length) {
    return false;
  }
  if (changedInPlace.has(a) || changedInPlace.has(b)) {
    return false;
  }
  return a.every((item, index) => Object.is(item, b[index]));
}
var isPlainObject = (value) => {
  if (typeof value !== "object" || value === null) {
    return false;
  }
  const prototype = Object.getPrototypeOf(value);
  return prototype === Object.prototype || prototype === null;
};
function sameSlotState(a, b) {
  return sameWithin(a, b, void 0);
}
function sameWithin(a, b, open) {
  if (Object.is(a, b)) {
    return true;
  }
  const arrays = Array.isArray(a) && Array.isArray(b);
  if (!arrays && !(isPlainObject(a) && isPlainObject(b))) {
    return false;
  }
  if (open) {
    for (let index = 0; index < open.length; index += 2) {
      if (open[index] === a && open[index + 1] === b) {
        return true;
      }
    }
  }
  const within = open ?? [];
  within.push(a, b);
  try {
    if (arrays) {
      const left2 = a;
      const right2 = b;
      if (left2.length !== right2.length || changedInPlace.has(left2) || changedInPlace.has(right2)) {
        return false;
      }
      for (let index = 0; index < left2.length; index++) {
        if (!sameWithin(left2[index], right2[index], within)) {
          return false;
        }
      }
      return true;
    }
    const left = a;
    const right = b;
    const keys = Object.keys(left);
    if (keys.length !== Object.keys(right).length) {
      return false;
    }
    for (const key of keys) {
      if (!(key in right) || !sameWithin(left[key], right[key], within)) {
        return false;
      }
    }
    return true;
  } finally {
    within.length -= 2;
  }
}
function createStore(initial, live) {
  let state = initial;
  let followed;
  let merged;
  let reading = false;
  let viewed2;
  const listeners = /* @__PURE__ */ new Set();
  const skipping = /* @__PURE__ */ new Map();
  let fanout;
  const meta = {
    state: initial,
    renders: 0,
    writes: 0,
    touch: () => notify([], state, false, false),
    skipping
  };
  const store = {
    get() {
      return viewed2 ?? withFollowed();
    },
    // `delivered` marks keys `follow` already delivers, which parts that read
    // them through the framework skip.
    set(patch, delivered = false) {
      if (followed && !delivered && !reading) {
        const over = withFollowed();
        if (over !== state) {
          const rest = { ...over };
          for (const key in patch) {
            delete rest[key];
          }
          store.set(rest, true);
        }
      }
      let changed;
      for (const key in patch) {
        if (!sameValue(state[key], patch[key])) {
          ;
          (changed ?? (changed = [])).push(key);
        }
      }
      if (!changed) {
        return;
      }
      const previous = state;
      state = { ...state, ...patch };
      meta.state = state;
      let liveOnly = live.length > 0;
      if (liveOnly) {
        for (let index = 0; index < changed.length; index++) {
          if (!live.includes(changed[index])) {
            liveOnly = false;
            break;
          }
        }
      }
      notify(changed, previous, liveOnly, delivered);
    },
    subscribe(listener) {
      listeners.add(listener);
      return () => {
        listeners.delete(listener);
      };
    },
    // The listeners of parts that select values, which `kernel/selects.ts` installs once.
    setFanout(next) {
      fanout = next;
    },
    // Keys `get()` reads from `read` from now on, ahead of `set`, like a
    // framework's props it hands over from an effect. `read` gets the state
    // the store holds.
    follow(read) {
      followed = read;
    },
    // Runs `read` with `get()` returning `next`, for state derived from state
    // the store doesn't hold yet, like what the framework is rendering.
    view(next, read) {
      const before = viewed2;
      viewed2 = next;
      try {
        return read();
      } finally {
        viewed2 = before;
      }
    }
  };
  function withFollowed() {
    if (!followed || reading) {
      return state;
    }
    reading = true;
    let over;
    try {
      over = followed(state);
    } finally {
      reading = false;
    }
    if (!over) {
      return state;
    }
    if (merged?.state === state && merged.over === over) {
      return merged.result;
    }
    let result = state;
    for (const key in over) {
      if (!sameValue(state[key], over[key])) {
        result = { ...state, ...over };
        break;
      }
    }
    merged = { state, over, result };
    return result;
  }
  function notify(changed, previous, liveOnly, delivered) {
    if (!liveOnly) {
      meta.renders++;
    }
    if (!delivered) {
      meta.writes++;
    }
    for (const listener of listeners) {
      listener(liveOnly, delivered, changed);
    }
    for (const [skip, group] of skipping) {
      let notifyGroup = !changed.length;
      if (!notifyGroup) {
        for (let index = 0; index < changed.length; index++) {
          if (!Object.hasOwn(skip, changed[index])) {
            notifyGroup = true;
            break;
          }
        }
      }
      if (notifyGroup) {
        for (const listener of group) {
          listener(liveOnly, delivered, changed);
        }
      }
    }
    fanout?.(changed, previous, liveOnly, delivered);
  }
  held.set(store, meta);
  return store;
}
var held = /* @__PURE__ */ new WeakMap();
function subscribeSkipping(store, skip, listener) {
  return join(held.get(store).skipping, skip, listener);
}
function join(groups, group, listener) {
  let members = groups.get(group);
  if (!members) {
    groups.set(group, members = /* @__PURE__ */ new Set());
  }
  members.add(listener);
  return () => {
    members.delete(listener);
    if (!members.size && groups.get(group) === members) {
      groups.delete(group);
    }
  };
}
var heldState = (store) => held.get(store).state;
var renders = (store) => held.get(store).renders;
var standFor = (owner, store) => {
  held.set(owner, held.get(store));
};
var touch = (store) => held.get(store).touch();

// node_modules/@ui-sdk/core/dist/foundation/kernel/selects.js
var isReader = (values) => typeof values === "object" && values !== null && !Array.isArray(values);
var narrowedStores = /* @__PURE__ */ new WeakMap();
function narrowedOf(store) {
  const found = narrowedStores.get(store);
  if (found) {
    return found;
  }
  const narrowed = {
    selectors: /* @__PURE__ */ new Map(),
    selecting: /* @__PURE__ */ new Map()
  };
  narrowedStores.set(store, narrowed);
  store.setFanout((changed, previous, liveOnly, delivered) => {
    const state = store.get();
    const keys = changed;
    let activeSelectors;
    const notify = (value) => {
      const selector = activeSelectors?.get(String(value));
      if (typeof selector === "function") {
        selector(liveOnly, delivered, keys);
      } else if (selector) {
        for (const listener of selector) {
          listener(liveOnly, delivered, keys);
        }
      }
    };
    for (let index = 0; index < changed.length; index++) {
      const key = changed[index];
      const movers = narrowed.selecting.get(key);
      if (!movers) {
        continue;
      }
      activeSelectors = narrowed.selectors.get(key);
      const before = previous[key];
      for (const [moved, { naming }] of movers) {
        if (moved(before, state[key], notify) === true) {
          for (const listener of naming) {
            listener(liveOnly, delivered, keys);
          }
        }
      }
    }
  });
  return narrowed;
}
function encodeSelected(value) {
  if (typeof value === "string") {
    return `s${value.length}:${value}`;
  }
  if (typeof value === "number") {
    return `n:${value}`;
  }
  if (typeof value === "boolean") {
    return value ? "t" : "f";
  }
  if (value === null) {
    return "0";
  }
  if (value === void 0) {
    return "u";
  }
  return `o:${String(value)}`;
}
function selects(reads) {
  const narrowing = Object.entries(reads).filter(
    ([, values]) => isReader(values) || typeof values === "function" || values.length > 0
  );
  const valuesOf = (values, partView) => isReader(values) ? values.values(partView) : typeof values === "function" ? values(partView) : values;
  const moverOf = (key) => {
    const reader = reads[key];
    return isReader(reader) ? reader.moved : eachMoved;
  };
  const formatValues = (values) => {
    let out = `${values.length}:`;
    for (let index = 0; index < values.length; index++) {
      if (index) {
        out += ",";
      }
      out += encodeSelected(values[index]);
    }
    return out;
  };
  const staticKey = !narrowing.length ? "" : narrowing.every(([, values]) => Array.isArray(values)) ? narrowing.map(
    ([key, values]) => `${String(key)}=${formatValues(values)}`
  ).join("|") : void 0;
  return {
    /**
     * The values a part reads `key` by, an empty list for a key it never
     * reads, or nothing for a key it reads whole: one it doesn't list, or one
     * read by name, since only its reader knows what a change reaches.
     */
    reading(part, props, key) {
      const values = Object.hasOwn(reads, key) ? reads[key] : void 0;
      if (values === void 0 || isReader(values)) {
        return void 0;
      }
      const list = typeof values === "function" ? values(view(part, props)) : values;
      return list;
    },
    /** The values a part selects on, which it subscribes again for when they change. */
    selection(part, props) {
      if (staticKey !== void 0) {
        return staticKey;
      }
      const partView = view(part, props);
      let out = "";
      for (let index = 0; index < narrowing.length; index++) {
        const [key, source] = narrowing[index];
        if (index) {
          out += "|";
        }
        out += `${String(key)}=${formatValues(valuesOf(source, partView))}`;
      }
      return out;
    },
    /**
     * Runs `listener` when a change can affect the part: a key it selects on
     * took or left one of its values, or any other key changed. Every part of
     * the slot skips the listed keys as one group.
     */
    subscribe(part, listener, props) {
      const { store } = part;
      const leaveSkipping = subscribeSkipping(store, reads, listener);
      if (!narrowing.length) {
        return leaveSkipping;
      }
      const narrowed = narrowedOf(store);
      const partView = view(part, props);
      const joined = [];
      for (let index = 0; index < narrowing.length; index++) {
        const [key, source] = narrowing[index];
        const values = valuesOf(source, partView);
        const moved = moverOf(key);
        joined.push([key, values, moved]);
        for (let i = 0; i < values.length; i++) {
          enter(narrowed, key, values[i], listener, moved);
        }
        if (moved !== eachMoved) {
          hold(narrowed, key, moved, listener);
        }
      }
      let subscribed = true;
      return () => {
        if (!subscribed) {
          return;
        }
        subscribed = false;
        leaveSkipping();
        for (let index = 0; index < joined.length; index++) {
          const [key, values, moved] = joined[index];
          for (let i = 0; i < values.length; i++) {
            leave(narrowed, key, values[i], listener, moved);
          }
          if (moved !== eachMoved) {
            release(narrowed, key, moved, listener);
          }
        }
      };
    }
  };
}
function select(store, key, value, listener) {
  const narrowed = narrowedOf(store);
  enter(narrowed, key, value, listener, eachMoved);
  let selecting = true;
  return () => {
    if (selecting) {
      selecting = false;
      leave(narrowed, key, value, listener, eachMoved);
    }
  };
}
function enter(narrowed, key, value, listener, moved) {
  hold(narrowed, key, moved);
  let selectors = narrowed.selectors.get(key);
  if (!selectors) {
    narrowed.selectors.set(key, selectors = /* @__PURE__ */ new Map());
  }
  const name = String(value);
  const selector = selectors.get(name);
  if (!selector) {
    selectors.set(name, listener);
  } else if (typeof selector === "function") {
    if (selector !== listener) {
      selectors.set(name, /* @__PURE__ */ new Set([selector, listener]));
    }
  } else {
    selector.add(listener);
  }
}
function leave(narrowed, key, value, listener, moved) {
  const selectors = narrowed.selectors.get(key);
  const name = String(value);
  const selector = selectors?.get(name);
  if (selector === listener) {
    selectors.delete(name);
  } else if (typeof selector === "object") {
    selector.delete(listener);
    if (!selector.size) {
      selectors.delete(name);
    }
  }
  if (selectors && !selectors.size) {
    narrowed.selectors.delete(key);
  }
  release(narrowed, key, moved);
}
function hold({ selecting }, key, moved, reader) {
  let movers = selecting.get(key);
  if (!movers) {
    selecting.set(key, movers = /* @__PURE__ */ new Map());
  }
  let mover = movers.get(moved);
  if (!mover) {
    movers.set(moved, mover = { held: 0, naming: /* @__PURE__ */ new Set() });
  }
  mover.held++;
  if (reader) {
    mover.naming.add(reader);
  }
}
function release({ selecting }, key, moved, reader) {
  const movers = selecting.get(key);
  const mover = movers?.get(moved);
  if (!movers || !mover) {
    return;
  }
  if (reader) {
    mover.naming.delete(reader);
  }
  if (--mover.held) {
    return;
  }
  movers.delete(moved);
  if (!movers.size) {
    selecting.delete(key);
  }
}
function eachMoved(before, after, notify) {
  if (before == null) {
    before = emptyLike(after, before);
  } else if (after == null) {
    after = emptyLike(before, after);
  }
  if (isRecord(before) && isRecord(after)) {
    for (const name in before) {
      if (!Object.hasOwn(after, name) || !Object.is(before[name], after[name])) {
        notify(name);
      }
    }
    for (const name in after) {
      if (!Object.hasOwn(before, name)) {
        notify(name);
      }
    }
    return;
  }
  if (!Array.isArray(before) || !Array.isArray(after)) {
    notify(before);
    notify(after);
    return;
  }
  let start = 0;
  let end = 0;
  while (start < before.length && before[start] === after[start]) {
    start++;
  }
  while (end < before.length - start && end < after.length - start && before[before.length - 1 - end] === after[after.length - 1 - end]) {
    end++;
  }
  for (let index = start; index < before.length - end; index++) {
    notify(before[index]);
  }
  for (let index = start; index < after.length - end; index++) {
    notify(after[index]);
  }
}
var isRecord = (value) => !!value && Object.getPrototypeOf(value) === Object.prototype;
var noItems = [];
var noEntries = {};
var emptyLike = (other, missing) => Array.isArray(other) ? noItems : isRecord(other) ? noEntries : missing;

// node_modules/@ui-sdk/core/dist/foundation/kernel/part.js
var emptyState = Object.freeze({});
var emptyAttrs = Object.freeze({});
var emptyHandlers = Object.freeze({});
var viewed = /* @__PURE__ */ Symbol();
var ownerOf = (part) => part.owner;
var definitionOf = (part) => ownerOf(part).slots[part.slot];
var AsleepPart = class {
  constructor(slot, key, mapKey, id, store, props, owner) {
    __publicField(this, "slot");
    __publicField(this, "key");
    __publicField(this, "mapKey");
    __publicField(this, "id");
    __publicField(this, "store");
    __publicField(this, "props");
    __publicField(this, "el");
    __publicField(this, "owner");
    __publicField(this, "leases", 0);
    this.slot = slot;
    this.key = key;
    this.mapKey = mapKey;
    this.id = id;
    this.store = store;
    this.props = props;
    this.owner = owner;
  }
  get api() {
    return this.owner.api;
  }
};
var _a;
var AsleepView = (_a = viewed, class {
  constructor(part, props) {
    __publicField(this, "id");
    __publicField(this, "key");
    __publicField(this, "props");
    __publicField(this, _a);
    this.id = part.id;
    this.key = part.key;
    this.props = props;
    this[viewed] = part;
  }
  get api() {
    return awake(this[viewed]);
  }
});
var _part, _a2;
var AsleepContext = (_a2 = class {
  constructor(part, props) {
    __publicField(this, "el");
    __publicField(this, "id");
    __publicField(this, "key");
    __publicField(this, "props");
    __publicField(this, "store");
    __privateAdd(this, _part);
    this.el = part.el;
    this.id = part.id;
    this.key = part.key;
    this.props = props;
    this.store = part.store;
    __privateSet(this, _part, part);
  }
  get api() {
    return awake(__privateGet(this, _part));
  }
}, _part = new WeakMap(), _a2);
function view(part, props) {
  const kept = part;
  if (kept.owner.sleeping) {
    return new AsleepView(kept, props);
  }
  const cached = kept.view;
  if (cached && cached.props === props && cached.api === part.api) {
    return cached;
  }
  const next = { id: part.id, key: part.key, props, api: part.api };
  if (props === part.props) {
    kept.view = next;
  }
  return next;
}
var context = (part, props = part.props) => ownerOf(part).sleeping ? new AsleepContext(part, props) : {
  el: part.el,
  id: part.id,
  key: part.key,
  props,
  store: part.store,
  api: part.api
};
function lease(part) {
  if (part.dropped && !part.owner.parts.has(part.mapKey)) {
    enlist(part);
    part.dropped = false;
  }
  part.leases++;
  let held22 = true;
  return () => {
    if (!held22) {
      return;
    }
    held22 = false;
    if (--part.leases) {
      return;
    }
    const { owner } = part;
    if (!owner.released) {
      owner.released = [part];
      queueMicrotask(() => sweep(owner));
    } else {
      owner.released.push(part);
    }
  };
}
function provisional(part) {
  const { owner } = part;
  if (!owner.released) {
    owner.released = [part];
    queueMicrotask(() => sweep(owner));
  } else {
    owner.released.push(part);
  }
}
function sweep(owner) {
  const released = owner.released;
  if (!released) {
    return;
  }
  owner.released = void 0;
  for (let index = 0; index < released.length; index++) {
    const part = released[index];
    if (!part.leases && owner.parts.get(part.mapKey) === part) {
      owner.parts.delete(part.mapKey);
      const slot = owner.keyed.get(part.slot);
      if (slot === part) {
        owner.keyed.delete(part.slot);
      } else if (slot instanceof Map && slot.get(part.key) === part) {
        slot.delete(part.key);
      }
      part.dropped = true;
    }
  }
}
function ordered(owner) {
  const { parts } = owner;
  if (owner.unordered) {
    owner.unordered = false;
    let last = 0;
    let sorted = true;
    for (const part of parts.values()) {
      if (part.rank < last) {
        sorted = false;
        break;
      }
      last = part.rank;
    }
    if (!sorted) {
      const all = [...parts.values()].sort((a, b) => a.rank - b.rank);
      parts.clear();
      for (const part of all) {
        parts.set(part.mapKey, part);
      }
    }
  }
  return parts;
}
function enlist(part) {
  const { owner } = part;
  const { parts, keyed } = owner;
  part.rank = ++owner.rank;
  parts.set(part.mapKey, part);
  const slot = keyed.get(part.slot);
  if (!slot) {
    keyed.set(part.slot, part);
  } else if (slot instanceof Map) {
    slot.set(part.key, part);
  } else if (slot.key === part.key) {
    keyed.set(part.slot, part);
  } else {
    const map = /* @__PURE__ */ new Map();
    map.set(slot.key, slot);
    map.set(part.key, part);
    keyed.set(part.slot, map);
  }
}
function attrs(part, props = part.props, state = part.store.get()) {
  const owner = ownerOf(part);
  const definition = owner.slots[part.slot];
  const declared = definition.role;
  const context2 = definition.attrs || typeof declared === "function" || dev && definition.live ? view(part, props) : void 0;
  const own = definition.attrs?.(state, context2);
  const role = typeof declared === "function" ? declared(state, context2) : declared;
  if (dev) {
    checkRole(
      definition,
      part.slot,
      own,
      role,
      { component: owner.label, id: part.id },
      definition.live?.read(state, context2)
    );
  }
  if (own) {
    const known = slotFlags.get(definition);
    if (known === void 0) {
      slotFlags.set(
        definition,
        ("hidden" in own ? canHide : 0) | ("id" in own ? canMakeId : 0)
      );
    } else if (!(known & canMakeId) && "id" in own) {
      slotFlags.set(definition, known | canMakeId);
    }
  }
  const authored = props.id;
  part.made = authored === void 0 || own?.id !== authored ? own?.id ?? null : void 0;
  const dataSlot = owner.slotNames[part.slot] ?? (owner.slotNames[part.slot] = part.slot === "root" ? owner.name : `${owner.name}-${part.slot}`);
  const result = declared === void 0 ? { "data-slot": dataSlot, ...own } : { "data-slot": dataSlot, role, ...own };
  if (declared !== void 0) {
    result.role = role;
  }
  return aliased(part, result);
}
var authorOwned = /* @__PURE__ */ new Set([
  "aria-label",
  "aria-labelledby",
  "aria-description",
  "title",
  "autocomplete",
  "autocapitalize",
  "autocorrect",
  "spellcheck",
  "inputmode",
  "enterkeyhint"
]);
function yieldToAuthor(attrs2, given) {
  let result;
  for (const name in attrs2) {
    if (attrs2[name] !== void 0 && authorOwned.has(name) && given(name)) {
      ;
      (result ?? (result = { ...attrs2 }))[name] = void 0;
    }
  }
  return result ?? attrs2;
}
var madeLabel = (value) => typeof value === "string" && value.split(/\s+/).every((id) => id.startsWith("ui-sdk-"));
function partState(part, props = part.props, state = part.store.get()) {
  const read = definitionOf(part).state;
  return read ? read(state, view(part, props)) : emptyState;
}
function present(part, props = part.props, state = part.store.get()) {
  const read = definitionOf(part).present;
  return read ? read(state, view(part, props)) : true;
}
var held2 = (part) => part.leases > 0;
function liveAttrs(part, props = part.props) {
  const read = definitionOf(part).live;
  return read ? aliased(
    part,
    read.read(part.store.get(), view(part, props))
  ) : emptyAttrs;
}
var directNames = (part) => definitionOf(part).direct?.names;
var selectedKeys = (part, props = part.props) => definitionOf(part).selects?.selection(part, props) ?? "";
var skipNone = {};
function subscribe(part, listener, props = part.props) {
  const narrowed = definitionOf(part).selects;
  const unlease = lease(part);
  const unsubscribe = narrowed ? narrowed.subscribe(part, listener, props) : subscribeSkipping(part.store, skipNone, listener);
  return () => {
    unlease();
    unsubscribe();
  };
}
function handlers(part) {
  const kept = part;
  const definition = definitionOf(part);
  if (kept.handlersFor === definition && kept.handlers) {
    return kept.handlers;
  }
  const { on: events, press: activate } = definition;
  if (!events && typeof activate !== "function") {
    kept.handlersFor = definition;
    return kept.handlers = emptyHandlers;
  }
  const result = {};
  for (const type in events) {
    const handler = events[type];
    result[type] = (event) => {
      if (event.defaultPrevented || ignoredKey(event)) {
        return;
      }
      handler(event, context(part));
    };
  }
  if (typeof activate === "function" && !result.click) {
    result.click = (event) => {
      if (!event.defaultPrevented) {
        kept.owner.sleeping?.wake();
        activate(context(part), event);
      }
    };
  }
  kept.handlersFor = definition;
  return kept.handlers = result;
}
function commit(part, props) {
  if (part.props === props) {
    return;
  }
  part.props = props;
  propsRendered(part);
}
function firstAsleep(view2, slot) {
  const part = view2[viewed];
  if (!part) {
    return void 0;
  }
  let first;
  for (const other of ordered(part.owner).values()) {
    if (other.slot === slot) {
      if (other.el?.isConnected) {
        return other.key;
      }
      first ?? (first = other.key);
    }
  }
  return first;
}
var partsOf = (part) => ordered(ownerOf(part)).values();
function nextAsleep(part, slot, except) {
  for (const other of ordered(ownerOf(part)).values()) {
    if (other.slot === slot && other.key !== except && other.el?.isConnected) {
      return other.key;
    }
  }
}
function propsAsleep(view2, slot) {
  const part = view2[viewed];
  if (!part) {
    return void 0;
  }
  let first;
  for (const other of ordered(part.owner).values()) {
    if (other.slot === slot) {
      if (other.el?.isConnected) {
        return other.props;
      }
      first ?? (first = other.props);
    }
  }
  return first ?? {};
}
function propsRendered(part) {
  part.propsListeners?.forEach((listener) => listener());
}
function awake(part) {
  ownerOf(part).sleeping?.wake();
  return part.api;
}
function onProps(part, listener) {
  const listeners = part.propsListeners ?? (part.propsListeners = /* @__PURE__ */ new Set());
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
  };
}
var canHide = 1;
var canMakeId = 2;
var slotFlags = /* @__PURE__ */ new WeakMap();
var attachedSets = /* @__PURE__ */ new WeakMap();
function attachedSet(list) {
  let set = attachedSets.get(list);
  if (!set) {
    set = new Set(list);
    attachedSets.set(list, set);
  }
  return set;
}
function flagsOf(part) {
  const definition = definitionOf(part);
  let flags = slotFlags.get(definition);
  if (flags === void 0) {
    const own = definition.attrs?.(part.store.get(), view(part, part.props));
    flags = own ? ("hidden" in own ? canHide : 0) | ("id" in own ? canMakeId : 0) : 0;
    slotFlags.set(definition, flags);
  }
  return flags;
}
function bind(part, el, host = { by: "core" }) {
  const kept = part;
  const { owner } = kept;
  const listed = part.el ? kept : owner.parts.get(kept.mapKey);
  if (!listed) {
    enlist(kept);
  } else if (!part.el && listed === kept && kept.rank !== owner.rank) {
    kept.rank = ++owner.rank;
    owner.unordered = true;
  }
  const definition = definitionOf(part);
  if (dev) {
    checkShared(part, part.el, el);
    const { focus } = definition;
    checkFocus(
      typeof focus === "function" ? focus(part.store.get(), view(part, part.props)) : focus,
      part.slot,
      el,
      {
        component: owner.label,
        id: part.id
      }
    );
  }
  const binding = {};
  part.el = el;
  kept.binding = binding;
  const cleanups = [lease(kept)];
  const flags = flagsOf(part);
  if (flags & canHide) {
    enforceHidden(el.ownerDocument);
  }
  if ((host.by === "core" || host.attaches !== "all") && (definition.on || typeof definition.press === "function")) {
    const attached = host.by === "framework" && host.attaches !== "all" ? attachedSet(host.attaches) : void 0;
    let needsAttach = host.by === "core";
    if (attached) {
      for (const type in definition.on) {
        if (!attached.has(type)) {
          needsAttach = true;
          break;
        }
      }
      if (!needsAttach && typeof definition.press === "function" && !attached.has("click")) {
        needsAttach = true;
      }
    }
    if (needsAttach) {
      const boundHandlers = handlers(part);
      for (const type in boundHandlers) {
        if (!attached || !attached.has(type)) {
          cleanups.push(
            on(
              el,
              type,
              boundHandlers[type]
            )
          );
        }
      }
    }
  }
  if (definition.live) {
    cleanups.push(definition.live.attach(part, el));
  }
  if (host.by === "framework" && definition.direct) {
    cleanups.push(definition.direct.attach(part, el));
  }
  const early = definition.asleep?.(el, part);
  if (early) {
    cleanups.push(early);
  }
  const { sleeping } = owner;
  if (sleeping && definition.bind) {
    const late = () => {
      const cleanup = definition.bind?.(el, part);
      if (cleanup) {
        cleanups.push(cleanup);
      }
    };
    sleeping.binds.add(late);
    cleanups.push(() => sleeping.binds.delete(late));
  } else if (definition.bind) {
    const cleanup = definition.bind(el, part);
    if (cleanup) {
      cleanups.push(cleanup);
    }
  }
  if (flags & canMakeId && typeof MutationObserver !== "undefined") {
    cleanups.push(followId(kept, el));
  }
  return () => {
    for (let index = 0; index < cleanups.length; index++) {
      cleanups[index]();
    }
    if (kept.binding !== binding) {
      return;
    }
    part.el = kept.binding = void 0;
    if (kept.own !== void 0) {
      readIdLater(kept);
    }
  };
}
function checkShared(part, bound, el) {
  if (!part.key || !bound || bound === el) {
    return;
  }
  queueMicrotask(() => {
    if (part.el !== el || !bound.isConnected || !el.isConnected) {
      return;
    }
    const { parts, label } = ownerOf(part);
    for (const other of parts.values()) {
      if (other.el === bound) {
        return;
      }
    }
    warn(
      `two "${part.slot}" parts share the key "${part.key}". Give each an id or a unique value.`,
      {
        component: label,
        id: part.id
      }
    );
  });
}
function ref(part, host) {
  const kept = part;
  if (kept.ref) {
    return kept.ref;
  }
  let current = null;
  let unbind = () => {
  };
  return kept.ref = (el) => {
    if (el === current) {
      return;
    }
    if (dev && el) {
      checkShared(part, current, el);
    }
    unbind();
    current = el;
    unbind = el ? bind(part, el, host) : () => {
    };
  };
}
var references = [
  "aria-activedescendant",
  "aria-controls",
  "aria-describedby",
  "aria-details",
  "aria-errormessage",
  "aria-flowto",
  "aria-labelledby",
  "aria-owns",
  "for",
  "headers"
];
var madeId = (part) => definitionOf(part).attrs?.(
  part.store.get(),
  view(part, { ...part.props, id: void 0 })
).id;
function aliased(part, attrs2) {
  const { owner } = part;
  if (!owner.named?.size || !references.some((name) => attrs2[name])) {
    return attrs2;
  }
  const aliases = aliasesOf(owner, part.store);
  if (!aliases.size) {
    return attrs2;
  }
  const result = { ...attrs2 };
  for (const name of references) {
    const ids = result[name];
    if (ids) {
      result[name] = ids.split(" ").map((id) => aliases.get(id) ?? id).join(" ");
    }
  }
  return result;
}
function aliasesOf(owner, store) {
  const version = renders(store);
  if (owner.aliases?.version === version) {
    return owner.aliases.map;
  }
  const map = /* @__PURE__ */ new Map();
  for (const part of owner.named) {
    const made = madeId(part);
    if (made !== void 0 && made !== part.own) {
      map.set(made, part.own);
    }
  }
  owner.aliases = { version, map };
  return map;
}
function followId(part, el) {
  const id = idOf(el);
  if (part.own !== void 0 || id && id !== part.made) {
    readIdLater(part);
  }
  const existing = idParts.get(el);
  if (!existing) {
    idParts.set(el, part);
    watchIds().observe(el, idWatchOptions);
  } else if (existing instanceof Set) {
    existing.add(part);
  } else if (existing !== part) {
    idParts.set(el, /* @__PURE__ */ new Set([existing, part]));
  }
  idBound++;
  let active = true;
  return () => {
    if (!active) {
      return;
    }
    active = false;
    const current = idParts.get(el);
    if (current === part) {
      idParts.delete(el);
    } else if (current instanceof Set) {
      current.delete(part);
      if (!current.size) {
        idParts.delete(el);
      }
    }
    if (!--idBound && idWatcher) {
      idWatcher.disconnect();
      idWatcher = void 0;
    }
  };
}
var idWatchOptions = { attributeFilter: ["id"] };
var idParts = /* @__PURE__ */ new WeakMap();
var idWatcher;
var idBound = 0;
function watchIds() {
  if (!idWatcher) {
    idWatcher = new MutationObserver((records) => {
      for (const { target } of records) {
        const entry = idParts.get(target);
        if (entry instanceof Set) {
          for (const part of entry) {
            readIdLater(part);
          }
        } else if (entry) {
          readIdLater(entry);
        }
      }
    });
  }
  return idWatcher;
}
function readIdLater(part) {
  const { owner } = part;
  if (!owner.unread) {
    owner.unread = /* @__PURE__ */ new Set();
    afterBind(() => readIds(owner, part.store));
  }
  owner.unread.add(part);
}
function readIds(owner, store) {
  const parts = owner.unread;
  owner.unread = void 0;
  let renamed = owner.renamed === true;
  owner.renamed = void 0;
  for (const part of parts) {
    renamed = rename(part, part.el && idOf(part.el)) || renamed;
  }
  if (renamed) {
    touch(store);
  }
}
function idOf(el) {
  const id = el.id;
  return id && typeof id === "object" ? el.getAttribute("id") : id;
}
function takeOwnId(part, id) {
  if (part.el || typeof id !== "string" || !definitionOf(part).attrs) {
    return;
  }
  if (rename(part, id)) {
    ownerOf(part).renamed = true;
  }
}
function rename(part, id) {
  const made = madeId(part);
  const own = id && id !== made ? id : void 0;
  if (own === part.own) {
    return false;
  }
  const { owner } = part;
  part.own = own;
  owner.named ?? (owner.named = /* @__PURE__ */ new Set());
  if (own === void 0) {
    owner.named.delete(part);
  } else {
    owner.named.add(part);
  }
  owner.aliases = void 0;
  return made !== void 0;
}
function ignoredKey(event) {
  return (event.type === "keydown" || event.type === "keyup") && (typeof event.key !== "string" || isComposing(event));
}

// node_modules/@ui-sdk/core/dist/foundation/motion/presence.js
var pendingResets = /* @__PURE__ */ new WeakMap();
function animateIn(el, done) {
  pendingResets.get(el)?.();
  const running = entering.delete(el) ? [] : el.getAnimations?.({ subtree: true }).filter(isTransition);
  const settled = running?.every((animation) => targetOf(animation) !== el);
  el.setAttribute("data-starting-style", "");
  if (running && settled) {
    for (const animation of el.getAnimations?.({ subtree: true }) ?? []) {
      if (isTransition(animation) && !running.some((moving) => continues(animation, moving))) {
        animation.finish();
      }
    }
  }
  let stopWaiting;
  let timer;
  const frame = requestAnimationFrame(
    () => timer = setTimeout(() => {
      el.removeAttribute("data-starting-style");
      if (done) {
        stopWaiting = whenFinished(el, done);
      }
    })
  );
  return () => {
    cancelAnimationFrame(frame);
    clearTimeout(timer);
    stopWaiting?.();
    el.removeAttribute("data-starting-style");
  };
}
function animateEntering(el, done) {
  entering.add(el);
  return animateIn(el, done);
}
var isTransition = (animation) => "transitionProperty" in animation;
var targetOf = (animation) => animation.effect?.target;
var continues = (animation, moving) => targetOf(animation) === targetOf(moving) && animation.transitionProperty === moving.transitionProperty;
function seconds(value) {
  return value.split(",").map((part) => {
    const number = parseFloat(part) || 0;
    return part.trim().endsWith("ms") ? number / 1e3 : number;
  });
}
function longest(el) {
  return Math.max(
    durationOf(getComputedStyle(el)),
    durationOf(getComputedStyle(el, "::backdrop"))
  );
}
function durationOf(style) {
  const pairs = (durations, delays, iterations = "1") => {
    const d = seconds(durations);
    const l = seconds(delays);
    const n = iterations.split(",").map((part) => part.trim() === "infinite" ? 1 : parseFloat(part) || 1);
    return d.map(
      (duration, index) => (duration * (n[index % n.length] ?? 1) + (l[index % l.length] ?? 0)) * 1e3
    );
  };
  return Math.max(
    0,
    ...pairs(style.transitionDuration, style.transitionDelay),
    ...pairs(
      style.animationDuration,
      style.animationDelay,
      style.animationIterationCount
    )
  );
}
function remaining(animations) {
  let longestLeft = 0;
  for (const animation of animations) {
    const timing = animation.effect?.getComputedTiming();
    const end = Number(timing?.endTime);
    if (!timing || !Number.isFinite(end)) {
      continue;
    }
    longestLeft = Math.max(longestLeft, end - (Number(timing.localTime) || 0));
  }
  return longestLeft;
}
var onClock = (animation) => !animation.timeline || !("source" in animation.timeline);
function whenFinished(el, done) {
  let finished = false;
  const animations = el.getAnimations({ subtree: true }).filter(onClock);
  const finish = () => {
    if (finished) {
      return;
    }
    finished = true;
    clearTimeout(timer);
    done();
  };
  const timer = animations.length ? setTimeout(finish, Math.max(longest(el), remaining(animations)) + 50) : void 0;
  if (!animations.length) {
    measured(finish);
  } else {
    Promise.allSettled(animations.map((animation) => animation.finished)).then(
      finish
    );
  }
  return () => {
    finished = true;
    clearTimeout(timer);
  };
}
function writeOpen(el, open) {
  el.toggleAttribute("data-open", open);
  el.toggleAttribute("data-closed", !open);
}
function animateOut(el, done) {
  return exit(el, (settle, animated) => {
    settle(animated);
    done();
  });
}
function animateOutTogether(els, done) {
  let left = els.length;
  let animated = false;
  const settles = [];
  const stops = els.map(
    (el) => exit(el, (settle, moved) => {
      settles.push(settle);
      animated || (animated = moved);
      if (--left > 0) {
        return;
      }
      settles.forEach((settle2) => settle2(animated));
      done();
    })
  );
  return () => stops.forEach((stop) => stop());
}
function exit(el, finished) {
  pendingResets.get(el)?.();
  el.removeAttribute("data-starting-style");
  el.setAttribute("data-ending-style", "");
  const wasInert = el.hasAttribute("inert");
  if (!wasInert) {
    el.setAttribute("inert", "");
  }
  const Observer = el.ownerDocument?.defaultView?.MutationObserver;
  let written = false;
  const owner = Observer && new Observer(() => written = true);
  owner?.observe(el, { attributeFilter: ["inert"] });
  let frame = 0;
  const reset = () => {
    cancelAnimationFrame(frame);
    pendingResets.delete(el);
    el.removeAttribute("data-ending-style");
    written || (written = !!owner?.takeRecords().length);
    owner?.disconnect();
    if (!written) {
      el.toggleAttribute("inert", wasInert);
    }
  };
  const settle = (animated) => {
    if (!animated) {
      return reset();
    }
    pendingResets.set(el, reset);
    frame = requestAnimationFrame(() => {
      frame = requestAnimationFrame(reset);
    });
  };
  let isAnimating = false;
  const stop = whenFinished(el, () => finished(settle, isAnimating));
  isAnimating = true;
  return () => {
    stop();
    reset();
  };
}

// node_modules/@ui-sdk/core/dist/foundation/motion/panel.js
function hiddenAttrs(shown, findable) {
  return { hidden: shown ? void 0 : findable ? "until-found" : "" };
}
function supportsHiddenUntilFound() {
  return typeof document !== "undefined" && "onbeforematch" in document.body;
}
function bindFindable(el, panel) {
  const keep = () => {
    if (panel.shown()) {
      return;
    }
    const hidden = el.getAttribute("hidden");
    if (panel.findable()) {
      if (hidden !== "until-found") {
        el.setAttribute("hidden", "until-found");
      }
    } else if (hidden === "until-found") {
      el.setAttribute("hidden", "");
    }
  };
  keep();
  const observer = typeof MutationObserver === "undefined" ? void 0 : new MutationObserver(keep);
  observer?.observe(el, { attributes: true, attributeFilter: ["hidden"] });
  el.addEventListener("beforematch", panel.reveal);
  return Object.assign(
    () => {
      observer?.disconnect();
      el.removeEventListener("beforematch", panel.reveal);
    },
    // Call when the panel's state changes.
    { check: keep }
  );
}

export {
  dev,
  emit,
  warn,
  note,
  warnMissing,
  exposeShortcuts,
  checkRoles,
  expectControlled,
  forgetControlled,
  heardControlled,
  isMeasuring,
  checkEvent,
  checkPrevented,
  checkControlled,
  afterBind,
  runBindWrites,
  animateIn,
  animateEntering,
  writeOpen,
  animateOut,
  animateOutTogether,
  sameValue,
  sameSlotState,
  createStore,
  heldState,
  renders,
  standFor,
  selects,
  select,
  AsleepPart,
  provisional,
  ordered,
  enlist,
  attrs,
  authorOwned,
  yieldToAuthor,
  madeLabel,
  partState,
  present,
  held2 as held,
  liveAttrs,
  directNames,
  selectedKeys,
  subscribe,
  handlers,
  commit,
  firstAsleep,
  partsOf,
  nextAsleep,
  propsAsleep,
  propsRendered,
  awake,
  onProps,
  ref,
  references,
  takeOwnId,
  hiddenAttrs,
  supportsHiddenUntilFound,
  bindFindable
};
