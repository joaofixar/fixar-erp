/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  announce
} from "./telas-chunk-7CXIVOQO.js";
import {
  isAndroid,
  isBrowser,
  isIOS,
  isRTL,
  opposite,
  physicalSide
} from "./telas-chunk-PTGA4RXY.js";
import {
  AsleepPart,
  afterBind,
  animateEntering,
  animateIn,
  animateOutTogether,
  attrs,
  authorOwned,
  awake,
  checkControlled,
  checkEvent,
  checkPrevented,
  checkRoles,
  commit,
  createStore,
  dev,
  directNames,
  emit,
  enlist,
  expectControlled,
  exposeShortcuts,
  firstAsleep,
  forgetControlled,
  handlers,
  heardControlled,
  held,
  heldState,
  isAsleep,
  isMeasuring,
  liveAttrs,
  madeLabel,
  note,
  onProps,
  ordered,
  partState,
  partsOf,
  present,
  propsRendered,
  provisional,
  ref,
  references,
  renders,
  runBindWrites,
  sameSlotState,
  sameValue,
  select,
  selectedKeys,
  selects,
  standFor,
  subscribe,
  takeOwnId,
  warn,
  warnMissing,
  writeOpen,
  yieldToAuthor
} from "./telas-chunk-6KNMIWXB.js";
import {
  afterPaint,
  ahead,
  enforceHidden,
  entering,
  isComposing,
  on,
  registerUninherited,
  selectEvent,
  setStyle,
  writeStyle
} from "./telas-chunk-ANJ5UC2X.js";
import {
  __commonJS,
  __privateAdd,
  __privateGet,
  __privateMethod,
  __privateSet,
  __privateWrapper,
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// node_modules/react/cjs/react.production.js
var require_react_production = __commonJS({
  "node_modules/react/cjs/react.production.js"(exports) {
    "use strict";
    var REACT_ELEMENT_TYPE = /* @__PURE__ */ Symbol.for("react.transitional.element");
    var REACT_PORTAL_TYPE = /* @__PURE__ */ Symbol.for("react.portal");
    var REACT_FRAGMENT_TYPE = /* @__PURE__ */ Symbol.for("react.fragment");
    var REACT_STRICT_MODE_TYPE = /* @__PURE__ */ Symbol.for("react.strict_mode");
    var REACT_PROFILER_TYPE = /* @__PURE__ */ Symbol.for("react.profiler");
    var REACT_CONSUMER_TYPE = /* @__PURE__ */ Symbol.for("react.consumer");
    var REACT_CONTEXT_TYPE = /* @__PURE__ */ Symbol.for("react.context");
    var REACT_FORWARD_REF_TYPE = /* @__PURE__ */ Symbol.for("react.forward_ref");
    var REACT_SUSPENSE_TYPE = /* @__PURE__ */ Symbol.for("react.suspense");
    var REACT_MEMO_TYPE = /* @__PURE__ */ Symbol.for("react.memo");
    var REACT_LAZY_TYPE = /* @__PURE__ */ Symbol.for("react.lazy");
    var REACT_ACTIVITY_TYPE = /* @__PURE__ */ Symbol.for("react.activity");
    var REACT_VIEW_TRANSITION_TYPE = /* @__PURE__ */ Symbol.for("react.view_transition");
    var MAYBE_ITERATOR_SYMBOL = Symbol.iterator;
    function getIteratorFn(maybeIterable) {
      if (null === maybeIterable || "object" !== typeof maybeIterable) return null;
      maybeIterable = MAYBE_ITERATOR_SYMBOL && maybeIterable[MAYBE_ITERATOR_SYMBOL] || maybeIterable["@@iterator"];
      return "function" === typeof maybeIterable ? maybeIterable : null;
    }
    var ReactNoopUpdateQueue = {
      isMounted: function() {
        return false;
      },
      enqueueForceUpdate: function() {
      },
      enqueueReplaceState: function() {
      },
      enqueueSetState: function() {
      }
    };
    var assign = Object.assign;
    var emptyObject = {};
    function Component(props, context, updater) {
      this.props = props;
      this.context = context;
      this.refs = emptyObject;
      this.updater = updater || ReactNoopUpdateQueue;
    }
    Component.prototype.isReactComponent = {};
    Component.prototype.setState = function(partialState, callback) {
      if ("object" !== typeof partialState && "function" !== typeof partialState && null != partialState)
        throw Error(
          "takes an object of state variables to update or a function which returns an object of state variables."
        );
      this.updater.enqueueSetState(this, partialState, callback, "setState");
    };
    Component.prototype.forceUpdate = function(callback) {
      this.updater.enqueueForceUpdate(this, callback, "forceUpdate");
    };
    function ComponentDummy() {
    }
    ComponentDummy.prototype = Component.prototype;
    function PureComponent(props, context, updater) {
      this.props = props;
      this.context = context;
      this.refs = emptyObject;
      this.updater = updater || ReactNoopUpdateQueue;
    }
    var pureComponentPrototype = PureComponent.prototype = new ComponentDummy();
    pureComponentPrototype.constructor = PureComponent;
    assign(pureComponentPrototype, Component.prototype);
    pureComponentPrototype.isPureReactComponent = true;
    var isArrayImpl = Array.isArray;
    function noop3() {
    }
    var ReactSharedInternals = { H: null, A: null, T: null, S: null };
    var hasOwnProperty = Object.prototype.hasOwnProperty;
    function ReactElement(type, key, props) {
      var refProp = props.ref;
      return {
        $$typeof: REACT_ELEMENT_TYPE,
        type,
        key,
        ref: void 0 !== refProp ? refProp : null,
        props
      };
    }
    function cloneAndReplaceKey(oldElement, newKey) {
      return ReactElement(oldElement.type, newKey, oldElement.props);
    }
    function isValidElement3(object2) {
      return "object" === typeof object2 && null !== object2 && object2.$$typeof === REACT_ELEMENT_TYPE;
    }
    function escape(key) {
      var escaperLookup = { "=": "=0", ":": "=2" };
      return "$" + key.replace(/[=:]/g, function(match) {
        return escaperLookup[match];
      });
    }
    var userProvidedKeyEscapeRegex = /\/+/g;
    function getElementKey(element, index) {
      return "object" === typeof element && null !== element && null != element.key ? escape("" + element.key) : index.toString(36);
    }
    function resolveThenable(thenable) {
      switch (thenable.status) {
        case "fulfilled":
          return thenable.value;
        case "rejected":
          throw thenable.reason;
        default:
          switch ("string" === typeof thenable.status ? thenable.then(noop3, noop3) : (thenable.status = "pending", thenable.then(
            function(fulfilledValue) {
              "pending" === thenable.status && (thenable.status = "fulfilled", thenable.value = fulfilledValue);
            },
            function(error) {
              "pending" === thenable.status && (thenable.status = "rejected", thenable.reason = error);
            }
          )), thenable.status) {
            case "fulfilled":
              return thenable.value;
            case "rejected":
              throw thenable.reason;
          }
      }
      throw thenable;
    }
    function mapIntoArray(children, array2, escapedPrefix, nameSoFar, callback) {
      var type = typeof children;
      if ("undefined" === type || "boolean" === type) children = null;
      var invokeCallback = false;
      if (null === children) invokeCallback = true;
      else
        switch (type) {
          case "bigint":
          case "string":
          case "number":
            invokeCallback = true;
            break;
          case "object":
            switch (children.$$typeof) {
              case REACT_ELEMENT_TYPE:
              case REACT_PORTAL_TYPE:
                invokeCallback = true;
                break;
              case REACT_LAZY_TYPE:
                return invokeCallback = children._init, mapIntoArray(
                  invokeCallback(children._payload),
                  array2,
                  escapedPrefix,
                  nameSoFar,
                  callback
                );
            }
        }
      if (invokeCallback)
        return callback = callback(children), invokeCallback = "" === nameSoFar ? "." + getElementKey(children, 0) : nameSoFar, isArrayImpl(callback) ? (escapedPrefix = "", null != invokeCallback && (escapedPrefix = invokeCallback.replace(userProvidedKeyEscapeRegex, "$&/") + "/"), mapIntoArray(callback, array2, escapedPrefix, "", function(c) {
          return c;
        })) : null != callback && (isValidElement3(callback) && (callback = cloneAndReplaceKey(
          callback,
          escapedPrefix + (null == callback.key || children && children.key === callback.key ? "" : ("" + callback.key).replace(
            userProvidedKeyEscapeRegex,
            "$&/"
          ) + "/") + invokeCallback
        )), array2.push(callback)), 1;
      invokeCallback = 0;
      var nextNamePrefix = "" === nameSoFar ? "." : nameSoFar + ":";
      if (isArrayImpl(children))
        for (var i = 0; i < children.length; i++)
          nameSoFar = children[i], type = nextNamePrefix + getElementKey(nameSoFar, i), invokeCallback += mapIntoArray(
            nameSoFar,
            array2,
            escapedPrefix,
            type,
            callback
          );
      else if (i = getIteratorFn(children), "function" === typeof i)
        for (children = i.call(children), i = 0; !(nameSoFar = children.next()).done; )
          nameSoFar = nameSoFar.value, type = nextNamePrefix + getElementKey(nameSoFar, i++), invokeCallback += mapIntoArray(
            nameSoFar,
            array2,
            escapedPrefix,
            type,
            callback
          );
      else if ("object" === type) {
        if ("function" === typeof children.then)
          return mapIntoArray(
            resolveThenable(children),
            array2,
            escapedPrefix,
            nameSoFar,
            callback
          );
        array2 = String(children);
        throw Error(
          "Objects are not valid as a React child (found: " + ("[object Object]" === array2 ? "object with keys {" + Object.keys(children).join(", ") + "}" : array2) + "). If you meant to render a collection of children, use an array instead."
        );
      }
      return invokeCallback;
    }
    function mapChildren(children, func, context) {
      if (null == children) return children;
      var result = [], count = 0;
      mapIntoArray(children, result, "", "", function(child) {
        return func.call(context, child, count++);
      });
      return result;
    }
    function lazyInitializer(payload) {
      if (-1 === payload._status) {
        var ctor = payload._result, thenable = ctor();
        thenable.then(
          function(moduleObject) {
            if (0 === payload._status || -1 === payload._status)
              payload._status = 1, payload._result = moduleObject, void 0 === thenable.status && (thenable.status = "fulfilled", thenable.value = moduleObject);
          },
          function(error) {
            if (0 === payload._status || -1 === payload._status)
              payload._status = 2, payload._result = error, void 0 === thenable.status && (thenable.status = "rejected", thenable.reason = error);
          }
        );
        -1 === payload._status && (payload._status = 0, payload._result = thenable);
      }
      if (1 === payload._status) return payload._result.default;
      throw payload._result;
    }
    var reportGlobalError = "function" === typeof reportError ? reportError : function(error) {
      if ("object" === typeof window && "function" === typeof window.ErrorEvent) {
        var event = new window.ErrorEvent("error", {
          bubbles: true,
          cancelable: true,
          message: "object" === typeof error && null !== error && "string" === typeof error.message ? String(error.message) : String(error),
          error
        });
        if (!window.dispatchEvent(event)) return;
      } else if ("object" === typeof process && "function" === typeof process.emit) {
        process.emit("uncaughtException", error);
        return;
      }
      console.error(error);
    };
    function startTransition(scope) {
      var prevTransition = ReactSharedInternals.T, currentTransition = {};
      currentTransition.types = null !== prevTransition ? prevTransition.types : null;
      ReactSharedInternals.T = currentTransition;
      try {
        var returnValue = scope(), onStartTransitionFinish = ReactSharedInternals.S;
        null !== onStartTransitionFinish && onStartTransitionFinish(currentTransition, returnValue);
        "object" === typeof returnValue && null !== returnValue && "function" === typeof returnValue.then && returnValue.then(noop3, reportGlobalError);
      } catch (error) {
        reportGlobalError(error);
      } finally {
        null !== prevTransition && null !== currentTransition.types && (prevTransition.types = currentTransition.types), ReactSharedInternals.T = prevTransition;
      }
    }
    function addTransitionType(type) {
      var transition = ReactSharedInternals.T;
      if (null !== transition) {
        var transitionTypes = transition.types;
        null === transitionTypes ? transition.types = [type] : -1 === transitionTypes.indexOf(type) && transitionTypes.push(type);
      } else startTransition(addTransitionType.bind(null, type));
    }
    var Children = {
      map: mapChildren,
      forEach: function(children, forEachFunc, forEachContext) {
        mapChildren(
          children,
          function() {
            forEachFunc.apply(this, arguments);
          },
          forEachContext
        );
      },
      count: function(children) {
        var n = 0;
        mapChildren(children, function() {
          n++;
        });
        return n;
      },
      toArray: function(children) {
        return mapChildren(children, function(child) {
          return child;
        }) || [];
      },
      only: function(children) {
        if (!isValidElement3(children))
          throw Error(
            "React.Children.only expected to receive a single React element child."
          );
        return children;
      }
    };
    exports.Activity = REACT_ACTIVITY_TYPE;
    exports.Children = Children;
    exports.Component = Component;
    exports.Fragment = REACT_FRAGMENT_TYPE;
    exports.Profiler = REACT_PROFILER_TYPE;
    exports.PureComponent = PureComponent;
    exports.StrictMode = REACT_STRICT_MODE_TYPE;
    exports.Suspense = REACT_SUSPENSE_TYPE;
    exports.ViewTransition = REACT_VIEW_TRANSITION_TYPE;
    exports.__CLIENT_INTERNALS_DO_NOT_USE_OR_WARN_USERS_THEY_CANNOT_UPGRADE = ReactSharedInternals;
    exports.__COMPILER_RUNTIME = {
      __proto__: null,
      c: function(size) {
        return ReactSharedInternals.H.useMemoCache(size);
      }
    };
    exports.addTransitionType = addTransitionType;
    exports.cache = function(fn) {
      return function() {
        return fn.apply(null, arguments);
      };
    };
    exports.cacheSignal = function() {
      return null;
    };
    exports.cloneElement = function(element, config2, children) {
      if (null === element || void 0 === element)
        throw Error(
          "The argument must be a React element, but you passed " + element + "."
        );
      var props = assign({}, element.props), key = element.key;
      if (null != config2)
        for (propName in void 0 !== config2.key && (key = "" + config2.key), config2)
          !hasOwnProperty.call(config2, propName) || "key" === propName || "__self" === propName || "__source" === propName || "ref" === propName && void 0 === config2.ref || (props[propName] = config2[propName]);
      var propName = arguments.length - 2;
      if (1 === propName) props.children = children;
      else if (1 < propName) {
        for (var childArray = Array(propName), i = 0; i < propName; i++)
          childArray[i] = arguments[i + 2];
        props.children = childArray;
      }
      return ReactElement(element.type, key, props);
    };
    exports.createContext = function(defaultValue) {
      defaultValue = {
        $$typeof: REACT_CONTEXT_TYPE,
        _currentValue: defaultValue,
        _currentValue2: defaultValue,
        _threadCount: 0,
        Provider: null,
        Consumer: null
      };
      defaultValue.Provider = defaultValue;
      defaultValue.Consumer = {
        $$typeof: REACT_CONSUMER_TYPE,
        _context: defaultValue
      };
      return defaultValue;
    };
    exports.createElement = function(type, config2, children) {
      var propName, props = {}, key = null;
      if (null != config2)
        for (propName in void 0 !== config2.key && (key = "" + config2.key), config2)
          hasOwnProperty.call(config2, propName) && "key" !== propName && "__self" !== propName && "__source" !== propName && (props[propName] = config2[propName]);
      var childrenLength = arguments.length - 2;
      if (1 === childrenLength) props.children = children;
      else if (1 < childrenLength) {
        for (var childArray = Array(childrenLength), i = 0; i < childrenLength; i++)
          childArray[i] = arguments[i + 2];
        props.children = childArray;
      }
      if (type && type.defaultProps)
        for (propName in childrenLength = type.defaultProps, childrenLength)
          void 0 === props[propName] && (props[propName] = childrenLength[propName]);
      return ReactElement(type, key, props);
    };
    exports.createRef = function() {
      return { current: null };
    };
    exports.forwardRef = function(render) {
      return { $$typeof: REACT_FORWARD_REF_TYPE, render };
    };
    exports.isValidElement = isValidElement3;
    exports.lazy = function(ctor) {
      return {
        $$typeof: REACT_LAZY_TYPE,
        _payload: { _status: -1, _result: ctor },
        _init: lazyInitializer
      };
    };
    exports.memo = function(type, compare) {
      return {
        $$typeof: REACT_MEMO_TYPE,
        type,
        compare: void 0 === compare ? null : compare
      };
    };
    exports.startTransition = startTransition;
    exports.unstable_useCacheRefresh = function() {
      return ReactSharedInternals.H.useCacheRefresh();
    };
    exports.use = function(usable2) {
      return ReactSharedInternals.H.use(usable2);
    };
    exports.useActionState = function(action, initialState, permalink) {
      return ReactSharedInternals.H.useActionState(action, initialState, permalink);
    };
    exports.useCallback = function(callback, deps) {
      return ReactSharedInternals.H.useCallback(callback, deps);
    };
    exports.useContext = function(Context) {
      return ReactSharedInternals.H.useContext(Context);
    };
    exports.useDebugValue = function() {
    };
    exports.useDeferredValue = function(value, initialValue) {
      return ReactSharedInternals.H.useDeferredValue(value, initialValue);
    };
    exports.useEffect = function(create, deps) {
      return ReactSharedInternals.H.useEffect(create, deps);
    };
    exports.useEffectEvent = function(callback) {
      return ReactSharedInternals.H.useEffectEvent(callback);
    };
    exports.useId = function() {
      return ReactSharedInternals.H.useId();
    };
    exports.useImperativeHandle = function(ref2, create, deps) {
      return ReactSharedInternals.H.useImperativeHandle(ref2, create, deps);
    };
    exports.useInsertionEffect = function(create, deps) {
      return ReactSharedInternals.H.useInsertionEffect(create, deps);
    };
    exports.useLayoutEffect = function(create, deps) {
      return ReactSharedInternals.H.useLayoutEffect(create, deps);
    };
    exports.useMemo = function(create, deps) {
      return ReactSharedInternals.H.useMemo(create, deps);
    };
    exports.useOptimistic = function(passthrough, reducer) {
      return ReactSharedInternals.H.useOptimistic(passthrough, reducer);
    };
    exports.useReducer = function(reducer, initialArg, init) {
      return ReactSharedInternals.H.useReducer(reducer, initialArg, init);
    };
    exports.useRef = function(initialValue) {
      return ReactSharedInternals.H.useRef(initialValue);
    };
    exports.useState = function(initialState) {
      return ReactSharedInternals.H.useState(initialState);
    };
    exports.useSyncExternalStore = function(subscribe2, getSnapshot, getServerSnapshot) {
      return ReactSharedInternals.H.useSyncExternalStore(
        subscribe2,
        getSnapshot,
        getServerSnapshot
      );
    };
    exports.useTransition = function() {
      return ReactSharedInternals.H.useTransition();
    };
    exports.version = "19.3.1";
  }
});

// node_modules/react/index.js
var require_react = __commonJS({
  "node_modules/react/index.js"(exports, module) {
    "use strict";
    if (true) {
      module.exports = require_react_production();
    } else {
      module.exports = null;
    }
  }
});

// node_modules/react/cjs/react-jsx-runtime.production.js
var require_react_jsx_runtime_production = __commonJS({
  "node_modules/react/cjs/react-jsx-runtime.production.js"(exports) {
    "use strict";
    var REACT_ELEMENT_TYPE = /* @__PURE__ */ Symbol.for("react.transitional.element");
    var REACT_FRAGMENT_TYPE = /* @__PURE__ */ Symbol.for("react.fragment");
    function jsxProd(type, config2, maybeKey) {
      var key = null;
      void 0 !== maybeKey && (key = "" + maybeKey);
      void 0 !== config2.key && (key = "" + config2.key);
      if ("key" in config2) {
        maybeKey = {};
        for (var propName in config2)
          "key" !== propName && (maybeKey[propName] = config2[propName]);
      } else maybeKey = config2;
      config2 = maybeKey.ref;
      return {
        $$typeof: REACT_ELEMENT_TYPE,
        type,
        key,
        ref: void 0 !== config2 ? config2 : null,
        props: maybeKey
      };
    }
    exports.Fragment = REACT_FRAGMENT_TYPE;
    exports.jsx = jsxProd;
    exports.jsxs = jsxProd;
  }
});

// node_modules/react/jsx-runtime.js
var require_jsx_runtime = __commonJS({
  "node_modules/react/jsx-runtime.js"(exports, module) {
    "use strict";
    if (true) {
      module.exports = require_react_jsx_runtime_production();
    } else {
      module.exports = null;
    }
  }
});

// node_modules/react-dom/cjs/react-dom.production.js
var require_react_dom_production = __commonJS({
  "node_modules/react-dom/cjs/react-dom.production.js"(exports) {
    "use strict";
    var React17 = require_react();
    function formatProdErrorMessage(code) {
      var url = "https://react.dev/errors/" + code;
      if (1 < arguments.length) {
        url += "?args[]=" + encodeURIComponent(arguments[1]);
        for (var i = 2; i < arguments.length; i++)
          url += "&args[]=" + encodeURIComponent(arguments[i]);
      }
      return "Minified React error #" + code + "; visit " + url + " for the full message or use the non-minified dev environment for full errors and additional helpful warnings.";
    }
    function noop3() {
    }
    var Internals = {
      d: {
        f: noop3,
        r: function() {
          throw Error(formatProdErrorMessage(522));
        },
        D: noop3,
        C: noop3,
        L: noop3,
        m: noop3,
        X: noop3,
        S: noop3,
        M: noop3
      },
      p: 0,
      findDOMNode: null
    };
    var REACT_PORTAL_TYPE = /* @__PURE__ */ Symbol.for("react.portal");
    var REACT_RECOVERABLE_TYPE = /* @__PURE__ */ Symbol.for("react.recoverable");
    var REACT_OPTIMISTIC_KEY = /* @__PURE__ */ Symbol.for("react.optimistic_key");
    function createPortal$1(children, containerInfo, implementation) {
      var key = 3 < arguments.length && void 0 !== arguments[3] ? arguments[3] : null;
      return {
        $$typeof: REACT_PORTAL_TYPE,
        key: null == key ? null : key === REACT_OPTIMISTIC_KEY ? REACT_OPTIMISTIC_KEY : "" + key,
        children,
        containerInfo,
        implementation
      };
    }
    var ReactSharedInternals = React17.__CLIENT_INTERNALS_DO_NOT_USE_OR_WARN_USERS_THEY_CANNOT_UPGRADE;
    function getCrossOriginStringAs(as, input2) {
      if ("font" === as) return "";
      if ("string" === typeof input2)
        return "use-credentials" === input2 ? input2 : "";
    }
    exports.__DOM_INTERNALS_DO_NOT_USE_OR_WARN_USERS_THEY_CANNOT_UPGRADE = Internals;
    exports.browser = function(reason) {
      return { $$typeof: REACT_RECOVERABLE_TYPE, _reason: reason };
    };
    exports.createPortal = function(children, container) {
      var key = 2 < arguments.length && void 0 !== arguments[2] ? arguments[2] : null;
      if (!container || 1 !== container.nodeType && 9 !== container.nodeType && 11 !== container.nodeType)
        throw Error(formatProdErrorMessage(299));
      return createPortal$1(children, container, null, key);
    };
    exports.flushSync = function(fn) {
      var previousTransition = ReactSharedInternals.T, previousUpdatePriority = Internals.p;
      try {
        if (ReactSharedInternals.T = null, Internals.p = 2, fn) return fn();
      } finally {
        ReactSharedInternals.T = previousTransition, Internals.p = previousUpdatePriority, Internals.d.f();
      }
    };
    exports.preconnect = function(href, options) {
      "string" === typeof href && (options ? (options = options.crossOrigin, options = "string" === typeof options ? "use-credentials" === options ? options : "" : void 0) : options = null, Internals.d.C(href, options));
    };
    exports.prefetchDNS = function(href) {
      "string" === typeof href && Internals.d.D(href);
    };
    exports.preinit = function(href, options) {
      if ("string" === typeof href && options && "string" === typeof options.as) {
        var as = options.as, crossOrigin = getCrossOriginStringAs(as, options.crossOrigin), integrity = "string" === typeof options.integrity ? options.integrity : void 0, fetchPriority = "string" === typeof options.fetchPriority ? options.fetchPriority : void 0;
        "style" === as ? Internals.d.S(
          href,
          "string" === typeof options.precedence ? options.precedence : void 0,
          {
            crossOrigin,
            integrity,
            fetchPriority
          }
        ) : "script" === as && Internals.d.X(href, {
          crossOrigin,
          integrity,
          fetchPriority,
          nonce: "string" === typeof options.nonce ? options.nonce : void 0
        });
      }
    };
    exports.preinitModule = function(href, options) {
      if ("string" === typeof href)
        if ("object" === typeof options && null !== options) {
          if (null == options.as || "script" === options.as) {
            var crossOrigin = getCrossOriginStringAs(
              options.as,
              options.crossOrigin
            );
            Internals.d.M(href, {
              crossOrigin,
              integrity: "string" === typeof options.integrity ? options.integrity : void 0,
              nonce: "string" === typeof options.nonce ? options.nonce : void 0,
              fetchPriority: "string" === typeof options.fetchPriority ? options.fetchPriority : void 0
            });
          }
        } else null == options && Internals.d.M(href);
    };
    exports.preload = function(href, options) {
      if ("string" === typeof href && "object" === typeof options && null !== options && "string" === typeof options.as) {
        var as = options.as, crossOrigin = getCrossOriginStringAs(as, options.crossOrigin);
        Internals.d.L(href, as, {
          crossOrigin,
          integrity: "string" === typeof options.integrity ? options.integrity : void 0,
          nonce: "string" === typeof options.nonce ? options.nonce : void 0,
          type: "string" === typeof options.type ? options.type : void 0,
          fetchPriority: "string" === typeof options.fetchPriority ? options.fetchPriority : void 0,
          referrerPolicy: "string" === typeof options.referrerPolicy ? options.referrerPolicy : void 0,
          imageSrcSet: "string" === typeof options.imageSrcSet ? options.imageSrcSet : void 0,
          imageSizes: "string" === typeof options.imageSizes ? options.imageSizes : void 0,
          media: "string" === typeof options.media ? options.media : void 0
        });
      }
    };
    exports.preloadModule = function(href, options) {
      if ("string" === typeof href)
        if (options) {
          var crossOrigin = getCrossOriginStringAs(options.as, options.crossOrigin);
          Internals.d.m(href, {
            as: "string" === typeof options.as && "script" !== options.as ? options.as : void 0,
            crossOrigin,
            integrity: "string" === typeof options.integrity ? options.integrity : void 0,
            nonce: "string" === typeof options.nonce ? options.nonce : void 0,
            fetchPriority: "string" === typeof options.fetchPriority ? options.fetchPriority : void 0
          });
        } else Internals.d.m(href);
    };
    exports.requestFormReset = function(form) {
      Internals.d.r(form);
    };
    exports.unstable_batchedUpdates = function(fn, a) {
      return fn(a);
    };
    exports.useFormState = function(action, initialState, permalink) {
      return ReactSharedInternals.H.useFormState(action, initialState, permalink);
    };
    exports.useFormStatus = function() {
      return ReactSharedInternals.H.useHostTransitionStatus();
    };
    exports.version = "19.3.1";
  }
});

// node_modules/react-dom/index.js
var require_react_dom = __commonJS({
  "node_modules/react-dom/index.js"(exports, module) {
    "use strict";
    function checkDCE() {
      if (typeof __REACT_DEVTOOLS_GLOBAL_HOOK__ === "undefined" || typeof __REACT_DEVTOOLS_GLOBAL_HOOK__.checkDCE !== "function") {
        return;
      }
      if (false) {
        throw new Error("^_^");
      }
      try {
        __REACT_DEVTOOLS_GLOBAL_HOOK__.checkDCE(checkDCE);
      } catch (err) {
        console.error(err);
      }
    }
    if (true) {
      checkDCE();
      module.exports = require_react_dom_production();
    } else {
      module.exports = null;
    }
  }
});

// node_modules/@tanstack/react-query/build/modern/QueryClientProvider.js
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var QueryClientContext = React.createContext(void 0);
var useQueryClient = (queryClient) => {
  const client = React.useContext(QueryClientContext);
  if (queryClient) return queryClient;
  if (!client) throw new Error("No QueryClient set, use QueryClientProvider to set one");
  return client;
};
var QueryClientProvider = ({ client, children }) => {
  React.useEffect(() => {
    client.mount();
    return () => {
      client.unmount();
    };
  }, [client]);
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(QueryClientContext.Provider, {
    value: client,
    children
  });
};

// node_modules/@tanstack/query-core/build/modern/timeoutManager.js
var defaultTimeoutProvider = {
  setTimeout: (callback, delay) => setTimeout(callback, delay),
  clearTimeout: (timeoutId) => clearTimeout(timeoutId),
  setInterval: (callback, delay) => setInterval(callback, delay),
  clearInterval: (intervalId) => clearInterval(intervalId)
};
var _provider, _providerCalled, _a;
var TimeoutManager = (_a = class {
  constructor() {
    __privateAdd(this, _provider, defaultTimeoutProvider);
    __privateAdd(this, _providerCalled, false);
  }
  /**
  * `setTimeoutProvider` can be used to set a custom implementation of the
  * `setTimeout`, `clearTimeout`, `setInterval`, `clearInterval` functions,
  * called a `TimeoutProvider`.
  *
  * This may be useful if you notice event loop performance issues with
  * thousands of queries. A custom TimeoutProvider could also support timer
  * delays longer than the global `setTimeout` maximum delay value of about
  * 24 days.
  *
  * It is important to call `setTimeoutProvider` before creating a
  * QueryClient or queries, so that the same provider is used consistently
  * for all timers in the application, since different TimeoutProviders
  * cannot cancel each others' timers.
  * @param provider - The `TimeoutProvider` to use for all timers from now on.
  * @example
  * ```ts
  * import { timeoutManager, QueryClient } from '@tanstack/query-core'
  * import { CustomTimeoutProvider } from './CustomTimeoutProvider'
  *
  * timeoutManager.setTimeoutProvider(new CustomTimeoutProvider())
  *
  * export const queryClient = new QueryClient()
  * ```
  */
  setTimeoutProvider(provider) {
    if (false) {
      if (__privateGet(this, _providerCalled) && provider !== __privateGet(this, _provider)) console.error(`[timeoutManager]: Switching provider after calls to previous provider might result in unexpected behavior.`, {
        previous: __privateGet(this, _provider),
        provider
      });
    }
    __privateSet(this, _provider, provider);
    if (false) __privateSet(this, _providerCalled, false);
  }
  /**
  * `setTimeout` schedules a callback to run after approximately `delay`
  * milliseconds, like the global `setTimeout` function. The callback can be
  * canceled with `clearTimeout`.
  *
  * It returns a timer ID, which may be a number or an object that can be
  * coerced to a number via `Symbol.toPrimitive`.
  * @param callback - The function to call when the timeout elapses.
  * @param delay - The time to wait before calling `callback`, in milliseconds.
  * @returns The timer ID, to pass to {@link TimeoutManager#clearTimeout}.
  * @example
  * ```ts
  * import { timeoutManager } from '@tanstack/query-core'
  *
  * const timeoutId = timeoutManager.setTimeout(
  *   () => console.log('ran at:', new Date()),
  *   1000,
  * )
  *
  * const timeoutIdNumber: number = Number(timeoutId)
  * ```
  */
  setTimeout(callback, delay) {
    if (false) __privateSet(this, _providerCalled, true);
    return __privateGet(this, _provider).setTimeout(callback, delay);
  }
  /**
  * `clearTimeout` cancels a timeout callback scheduled with `setTimeout`,
  * like the global `clearTimeout` function. It should be called with a
  * timer ID returned by `setTimeout`.
  * @param timeoutId - The timer ID returned by `setTimeout`, or `undefined`.
  * @example
  * ```ts
  * import { timeoutManager } from '@tanstack/query-core'
  *
  * const timeoutId = timeoutManager.setTimeout(
  *   () => console.log('ran at:', new Date()),
  *   1000,
  * )
  *
  * timeoutManager.clearTimeout(timeoutId)
  * ```
  */
  clearTimeout(timeoutId) {
    __privateGet(this, _provider).clearTimeout(timeoutId);
  }
  /**
  * `setInterval` schedules a callback to be called approximately every
  * `delay` milliseconds, like the global `setInterval` function.
  *
  * Like `setTimeout`, it returns a timer ID, which may be a number or an
  * object that can be coerced to a number via `Symbol.toPrimitive`.
  * @param callback - The function to call on every interval.
  * @param delay - The time between calls, in milliseconds.
  * @returns The timer ID, to pass to {@link TimeoutManager#clearInterval}.
  * @example
  * ```ts
  * import { timeoutManager } from '@tanstack/query-core'
  *
  * const intervalId = timeoutManager.setInterval(
  *   () => console.log('ran at:', new Date()),
  *   1000,
  * )
  * ```
  */
  setInterval(callback, delay) {
    if (false) __privateSet(this, _providerCalled, true);
    return __privateGet(this, _provider).setInterval(callback, delay);
  }
  /**
  * `clearInterval` can be used to cancel an interval, like the global
  * `clearInterval` function. It should be called with an interval ID
  * returned by `setInterval`.
  * @param intervalId - The timer ID returned by `setInterval`, or `undefined`.
  * @example
  * ```ts
  * import { timeoutManager } from '@tanstack/query-core'
  *
  * const intervalId = timeoutManager.setInterval(
  *   () => console.log('ran at:', new Date()),
  *   1000,
  * )
  *
  * timeoutManager.clearInterval(intervalId)
  * ```
  */
  clearInterval(intervalId) {
    __privateGet(this, _provider).clearInterval(intervalId);
  }
}, _provider = new WeakMap(), _providerCalled = new WeakMap(), _a);
var timeoutManager = new TimeoutManager();
function systemSetTimeoutZero(callback) {
  setTimeout(callback, 0);
}

// node_modules/@tanstack/query-core/build/modern/utils.js
var isServer = typeof window === "undefined" || "Deno" in globalThis;
function noop() {
}
function functionalUpdate(updater, input2) {
  return typeof updater === "function" ? updater(input2) : updater;
}
function isValidTimeout(value) {
  return typeof value === "number" && value >= 0 && value !== Infinity;
}
function timeUntilStale(updatedAt, staleTime) {
  return Math.max(updatedAt + (staleTime || 0) - Date.now(), 0);
}
function resolveQueryValue(value, query) {
  return typeof value === "function" ? value(query) : value;
}
function matchQuery(filters, query) {
  const { type = "all", exact, fetchStatus, predicate, queryKey, stale } = filters;
  if (queryKey) {
    if (exact) {
      if (query.queryHash !== hashQueryKeyByOptions(queryKey, query.options)) return false;
    } else if (!partialMatchKey(query.queryKey, queryKey)) return false;
  }
  if (type !== "all") {
    const isActive = query.isActive();
    if (type === "active" && !isActive) return false;
    if (type === "inactive" && isActive) return false;
  }
  if (typeof stale === "boolean" && query.isStale() !== stale) return false;
  if (fetchStatus && fetchStatus !== query.state.fetchStatus) return false;
  if (predicate && !predicate(query)) return false;
  return true;
}
function matchMutation(filters, mutation) {
  const { exact, status, predicate, mutationKey } = filters;
  if (mutationKey) {
    if (!mutation.options.mutationKey) return false;
    if (exact) {
      if (hashKey(mutation.options.mutationKey) !== hashKey(mutationKey)) return false;
    } else if (!partialMatchKey(mutation.options.mutationKey, mutationKey)) return false;
  }
  if (status && mutation.state.status !== status) return false;
  if (predicate && !predicate(mutation)) return false;
  return true;
}
function hashQueryKeyByOptions(queryKey, options) {
  return (options?.queryKeyHashFn || hashKey)(queryKey);
}
function hashKey(queryKey) {
  return JSON.stringify(queryKey, (_, val) => isPlainObject(val) ? Object.keys(val).sort().reduce((result, key) => {
    result[key] = val[key];
    return result;
  }, {}) : val);
}
function partialMatchKey(a, b) {
  if (a === b) return true;
  if (typeof a !== typeof b) return false;
  if (a && b && typeof a === "object" && typeof b === "object") {
    if (Array.isArray(a) !== Array.isArray(b)) return false;
    if (Array.isArray(a) && Array.isArray(b)) {
      if (b.length > a.length) return false;
      for (let i = 0; i < b.length; i++) if (!partialMatchKey(a[i], b[i])) return false;
      return true;
    }
    const bKeys = Object.keys(b);
    for (const key of bKeys) if (!partialMatchKey(a[key], b[key])) return false;
    return true;
  }
  return false;
}
var hasOwn = Object.prototype.hasOwnProperty;
function replaceEqualDeep(a, b, depth = 0) {
  if (a === b) return a;
  if (depth > 500) return b;
  const array2 = isPlainArray(a) && isPlainArray(b);
  if (!array2 && !(isPlainObject(a) && isPlainObject(b))) return b;
  const aSize = (array2 ? a : Object.keys(a)).length;
  const bItems = array2 ? b : Object.keys(b);
  const bSize = bItems.length;
  const copy = array2 ? new Array(bSize) : {};
  let equalItems = 0;
  for (let i = 0; i < bSize; i++) {
    const key = array2 ? i : bItems[i];
    const aItem = a[key];
    const bItem = b[key];
    if (aItem === bItem) {
      copy[key] = aItem;
      if (array2 ? i < aSize : hasOwn.call(a, key)) equalItems++;
      continue;
    }
    if (aItem === null || bItem === null || typeof aItem !== "object" || typeof bItem !== "object") {
      copy[key] = bItem;
      continue;
    }
    const v = replaceEqualDeep(aItem, bItem, depth + 1);
    copy[key] = v;
    if (v === aItem) equalItems++;
  }
  return aSize === bSize && equalItems === aSize ? a : copy;
}
function shallowEqualObjects(a, b) {
  if (!b || Object.keys(a).length !== Object.keys(b).length) return false;
  for (const key of Object.keys(a)) if (!hasOwn.call(b, key) || a[key] !== b[key]) return false;
  return true;
}
function isPlainArray(value) {
  return Array.isArray(value) && value.length === Object.keys(value).length;
}
function isPlainObject(o) {
  if (!hasObjectPrototype(o)) return false;
  const objectPrototype = Object.getPrototypeOf(o);
  const ctor = objectPrototype?.constructor;
  if (ctor === void 0) return true;
  if (typeof ctor !== "function") return false;
  const prot = ctor.prototype;
  if (!hasObjectPrototype(prot)) return false;
  if (!prot.hasOwnProperty("isPrototypeOf")) return false;
  if (objectPrototype !== Object.prototype) return false;
  return true;
}
function hasObjectPrototype(o) {
  return Object.prototype.toString.call(o) === "[object Object]";
}
function sleep(timeout) {
  return new Promise((resolve) => {
    timeoutManager.setTimeout(resolve, timeout);
  });
}
function replaceData(prevData, data, options) {
  if (typeof options.structuralSharing === "function") return options.structuralSharing(prevData, data);
  else if (options.structuralSharing !== false) {
    if (false) try {
      return replaceEqualDeep(prevData, data);
    } catch (error) {
      console.error(`Structural sharing requires data to be JSON serializable. To fix this, turn off structuralSharing or return JSON-serializable data from your queryFn. [${options.queryHash}]: ${error}`);
      throw error;
    }
    return replaceEqualDeep(prevData, data);
  }
  return data;
}
function keepPreviousData(previousData) {
  return previousData;
}
function addToArray(items, item, max, prepend) {
  const newItems = prepend ? [item, ...items] : [...items, item];
  if (max && newItems.length > max) return prepend ? newItems.slice(0, max) : newItems.slice(-max);
  return newItems;
}
var skipToken = /* @__PURE__ */ Symbol();
function ensureQueryFn(options, fetchOptions) {
  if (false) {
    if (options.queryFn === skipToken) console.error(`Attempted to invoke queryFn when set to skipToken. This is likely a configuration error. Query hash: '${options.queryHash}'`);
  }
  if (!options.queryFn && fetchOptions?.initialPromise) return () => fetchOptions.initialPromise;
  if (!options.queryFn || options.queryFn === skipToken) return () => Promise.reject(/* @__PURE__ */ new Error(`Missing queryFn: '${options.queryHash}'`));
  return options.queryFn;
}
function shouldThrowError(throwOnError, params) {
  if (typeof throwOnError === "function") return throwOnError(...params);
  return !!throwOnError;
}
var fetchSignal = /* @__PURE__ */ Symbol();
function addConsumeAwareSignal(object2, getSignal, onCancelled, internalSignal) {
  let consumed = false;
  let signal;
  Object.defineProperties(object2, {
    [fetchSignal]: { value: internalSignal },
    signal: {
      enumerable: true,
      get: () => {
        signal ?? (signal = getSignal());
        if (consumed) return signal;
        consumed = true;
        if (signal.aborted) onCancelled();
        else signal.addEventListener("abort", onCancelled, { once: true });
        return signal;
      }
    }
  });
  return object2;
}

// node_modules/@tanstack/query-core/build/modern/subscribable.js
var Subscribable = class {
  constructor() {
    this.listeners = /* @__PURE__ */ new Set();
    this.subscribe = this.subscribe.bind(this);
  }
  /**
  * Registers a listener to be called on every update this object notifies about. Returns a function
  * that removes the listener again — call it to stop listening. The base class never drops a listener
  * on its own, though some subclasses clear all of theirs in `destroy()`.
  * @param listener - Called on each update, with whatever the subclass passes to its subscribers.
  * @returns A function that removes the listener.
  * @example
  * ```ts
  * const unsubscribe = subscribable.subscribe(() => {
  *   // react to the update
  * })
  *
  * unsubscribe()
  * ```
  */
  subscribe(listener) {
    this.listeners.add(listener);
    this.onSubscribe();
    return () => {
      this.listeners.delete(listener);
      this.onUnsubscribe();
    };
  }
  /**
  * Returns `true` while at least one listener is registered, `false` once they have all unsubscribed.
  * @returns `true` if at least one listener is registered.
  */
  hasListeners() {
    return this.listeners.size > 0;
  }
  /**
  * Called after a listener is added. Does nothing here; subclasses override it, e.g. to start
  * tracking what they observe once the first listener subscribes.
  */
  onSubscribe() {
  }
  /**
  * Called after a listener is removed. Does nothing here; subclasses override it, e.g. to clean up
  * once the last listener unsubscribes.
  */
  onUnsubscribe() {
  }
};

// node_modules/@tanstack/query-core/build/modern/focusManager.js
var _focused, _cleanup, _setup, _a2;
var FocusManager = (_a2 = class extends Subscribable {
  constructor() {
    super();
    __privateAdd(this, _focused);
    __privateAdd(this, _cleanup);
    __privateAdd(this, _setup);
    __privateSet(this, _setup, (onFocus) => {
      if (typeof window !== "undefined" && window.addEventListener) {
        const listener = () => onFocus();
        window.addEventListener("visibilitychange", listener, false);
        return () => {
          window.removeEventListener("visibilitychange", listener);
        };
      }
    });
  }
  onSubscribe() {
    if (!__privateGet(this, _cleanup)) this.setEventListener(__privateGet(this, _setup));
  }
  onUnsubscribe() {
    var _a18;
    if (!this.hasListeners()) {
      (_a18 = __privateGet(this, _cleanup)) == null ? void 0 : _a18.call(this);
      __privateSet(this, _cleanup, void 0);
    }
  }
  /**
  * `setEventListener` can be used to set a custom event listener that will
  * be used to determine the focus state. The provided `setup` function
  * receives a `setFocused` callback: call it with a `boolean` to manually
  * set the focus state, or with no arguments to re-evaluate the current
  * focus state and notify subscribers.
  * @param setup - Receives the `setFocused` callback, registers the event listener, and may return
  * a cleanup function that is called when the listener is replaced or no longer needed.
  * @example
  * ```ts
  * import { focusManager } from '@tanstack/query-core'
  *
  * focusManager.setEventListener((handleFocus) => {
  *   const listener = () => handleFocus()
  *   // Listen to visibilitychange
  *   if (typeof window !== 'undefined' && window.addEventListener) {
  *     window.addEventListener('visibilitychange', listener, false)
  *   }
  *
  *   return () => {
  *     // Be sure to unsubscribe if a new handler is set
  *     window.removeEventListener('visibilitychange', listener)
  *   }
  * })
  * ```
  */
  setEventListener(setup) {
    var _a18;
    __privateSet(this, _setup, setup);
    (_a18 = __privateGet(this, _cleanup)) == null ? void 0 : _a18.call(this);
    __privateSet(this, _cleanup, setup((focused) => {
      if (typeof focused === "boolean") this.setFocused(focused);
      else this.onFocus();
    }));
  }
  /**
  * `setFocused` can be used to manually set the focus state. Set `undefined`
  * to fall back to the default focus check.
  * @param focused - The focus state, or `undefined` to use the default focus check.
  * @example
  * ```ts
  * import { focusManager } from '@tanstack/query-core'
  *
  * // Set focused
  * focusManager.setFocused(true)
  *
  * // Set unfocused
  * focusManager.setFocused(false)
  *
  * // Fallback to the default focus check
  * focusManager.setFocused(undefined)
  * ```
  */
  setFocused(focused) {
    if (__privateGet(this, _focused) !== focused) {
      __privateSet(this, _focused, focused);
      this.onFocus();
    }
  }
  /**
  * `onFocus` notifies all subscribed listeners with the current focus state.
  */
  onFocus() {
    const isFocused = this.isFocused();
    this.listeners.forEach((listener) => {
      listener(isFocused);
    });
  }
  /**
  * `isFocused` can be used to get the current focus state.
  * @returns The focus state set with `setFocused`, or otherwise whether the document is visible.
  */
  isFocused() {
    if (typeof __privateGet(this, _focused) === "boolean") return __privateGet(this, _focused);
    return globalThis.document?.visibilityState !== "hidden";
  }
}, _focused = new WeakMap(), _cleanup = new WeakMap(), _setup = new WeakMap(), _a2);
var focusManager = new FocusManager();

// node_modules/@tanstack/query-core/build/modern/notifyManager.js
var defaultScheduler = systemSetTimeoutZero;
function createNotifyManager() {
  let queue = [];
  let transactions = 0;
  let notifyFn = (callback) => {
    callback();
  };
  let batchNotifyFn = (callback) => {
    callback();
  };
  let scheduleFn = defaultScheduler;
  const schedule = (callback) => {
    if (transactions) queue.push(callback);
    else scheduleFn(() => {
      notifyFn(callback);
    });
  };
  const flush = () => {
    const originalQueue = queue;
    queue = [];
    if (originalQueue.length) scheduleFn(() => {
      batchNotifyFn(() => {
        originalQueue.forEach((callback) => {
          notifyFn(callback);
        });
      });
    });
  };
  return {
    /**
    * Batches all updates scheduled inside the passed callback.
    * This is mainly used internally to optimize query client updating.
    * Batches can be nested; the queue is only flushed once the outermost `batch` call finishes.
    * The return value of `callback` is passed through.
    * @param callback - The function to run in the batch.
    * @returns The return value of `callback`.
    */
    batch: (callback) => {
      let result;
      transactions++;
      try {
        result = callback();
      } finally {
        transactions--;
        if (!transactions) flush();
      }
      return result;
    },
    /**
    * All calls to the wrapped function will be batched.
    * @param callback - The function to wrap.
    * @returns A function that schedules a call to `callback` with the given arguments.
    */
    batchCalls: (callback) => {
      return (...args) => {
        schedule(() => {
          callback(...args);
        });
      };
    },
    /**
    * Schedules a function to be run on the next batch.
    * By default, the batch is run with a `setTimeout`, but this can be configured via `setScheduler`.
    */
    schedule,
    /**
    * Use this method to set a custom notify function.
    * This can be used to for example wrap notifications with `React.act` while running tests.
    * @param fn - Receives each notification callback and must call it.
    */
    setNotifyFunction: (fn) => {
      notifyFn = fn;
    },
    /**
    * Use this method to set a custom function to batch notifications together into a single tick.
    * Framework adapters use this to plug in their own batching primitive, so that a single query
    * update only triggers one re-render instead of one per subscriber.
    * @param fn - Receives a function that runs a batch of notifications and must call it.
    * @example
    * ```ts
    * import { notifyManager } from '@tanstack/query-core'
    * import { batch } from 'solid-js'
    *
    * notifyManager.setBatchNotifyFunction(batch)
    * ```
    */
    setBatchNotifyFunction: (fn) => {
      batchNotifyFn = fn;
    },
    /**
    * Configures a custom callback that schedules when the next batch runs.
    * The default behavior is `setTimeout(callback, 0)`.
    * @param fn - Receives a callback that runs the next batch, and schedules it.
    * @example
    * ```ts
    * import { notifyManager } from '@tanstack/query-core'
    *
    * // Schedule batches in the next microtask
    * notifyManager.setScheduler(queueMicrotask)
    *
    * // Schedule batches before the next frame is rendered
    * notifyManager.setScheduler(requestAnimationFrame)
    *
    * // Schedule batches some time in the future
    * notifyManager.setScheduler((cb) => setTimeout(cb, 10))
    * ```
    */
    setScheduler: (fn) => {
      scheduleFn = fn;
    }
  };
}
var notifyManager = createNotifyManager();

// node_modules/@tanstack/query-core/build/modern/environmentManager.js
var isServerFn = () => isServer;
var isServer2 = () => isServerFn();

// node_modules/@tanstack/query-core/build/modern/removable.js
var _gcTimeout, _a3;
var Removable = (_a3 = class {
  constructor() {
    __privateAdd(this, _gcTimeout);
  }
  /**
  * Clears the pending garbage collection timeout, so the entry is no longer scheduled for removal.
  * A subclass may override this to release what it holds on to as well — `Query` also cancels any
  * in-flight fetch.
  */
  destroy() {
    this.clearGcTimeout();
  }
  /**
  * Schedules the entry to be removed from its cache after `gcTime`, replacing any timeout scheduled
  * before. Nothing is scheduled if `gcTime` is `Infinity`.
  */
  scheduleGc() {
    this.clearGcTimeout();
    if (isValidTimeout(this.gcTime)) __privateSet(this, _gcTimeout, timeoutManager.setTimeout(() => {
      this.optionalRemove();
    }, this.gcTime));
  }
  /**
  * Updates `gcTime`, keeping the longest one seen so far. Without a value, it defaults to 5 minutes
  * on the client and `Infinity` on the server.
  * @param newGcTime - The `gcTime` from the latest options, if any.
  */
  updateGcTime(newGcTime) {
    this.gcTime = Math.max(this.gcTime || 0, newGcTime ?? (isServer2() ? Infinity : 3e5));
  }
  /**
  * Cancels the scheduled removal, if there is one.
  */
  clearGcTimeout() {
    if (__privateGet(this, _gcTimeout) !== void 0) {
      timeoutManager.clearTimeout(__privateGet(this, _gcTimeout));
      __privateSet(this, _gcTimeout, void 0);
    }
  }
}, _gcTimeout = new WeakMap(), _a3);

// node_modules/@tanstack/query-core/build/modern/onlineManager.js
var _online, _cleanup2, _setup2, _a4;
var OnlineManager = (_a4 = class extends Subscribable {
  constructor() {
    super();
    __privateAdd(this, _online, true);
    __privateAdd(this, _cleanup2);
    __privateAdd(this, _setup2);
    __privateSet(this, _setup2, (onOnline) => {
      if (typeof window !== "undefined" && window.addEventListener) {
        const onlineListener = () => onOnline(true);
        const offlineListener = () => onOnline(false);
        window.addEventListener("online", onlineListener, false);
        window.addEventListener("offline", offlineListener, false);
        return () => {
          window.removeEventListener("online", onlineListener);
          window.removeEventListener("offline", offlineListener);
        };
      }
    });
  }
  onSubscribe() {
    if (!__privateGet(this, _cleanup2)) this.setEventListener(__privateGet(this, _setup2));
  }
  onUnsubscribe() {
    var _a18;
    if (!this.hasListeners()) {
      (_a18 = __privateGet(this, _cleanup2)) == null ? void 0 : _a18.call(this);
      __privateSet(this, _cleanup2, void 0);
    }
  }
  /**
  * `setEventListener` can be used to set a custom event listener that will
  * be used to determine the online state. The provided `setup` function
  * receives a `setOnline` callback that should be called with a `boolean`
  * whenever the online state changes.
  * @param setup - Receives the `setOnline` callback, registers the event listener, and may return
  * a cleanup function that is called when the listener is replaced or no longer needed.
  * @example
  * ```ts
  * import NetInfo from '@react-native-community/netinfo'
  * import { onlineManager } from '@tanstack/query-core'
  *
  * onlineManager.setEventListener((setOnline) => {
  *   return NetInfo.addEventListener((state) => {
  *     setOnline(!!state.isConnected)
  *   })
  * })
  * ```
  */
  setEventListener(setup) {
    var _a18;
    __privateSet(this, _setup2, setup);
    (_a18 = __privateGet(this, _cleanup2)) == null ? void 0 : _a18.call(this);
    __privateSet(this, _cleanup2, setup(this.setOnline.bind(this)));
  }
  /**
  * `setOnline` can be used to manually set the online state.
  * @param online - The online state.
  * @example
  * ```ts
  * import { onlineManager } from '@tanstack/query-core'
  *
  * // Set to online
  * onlineManager.setOnline(true)
  *
  * // Set to offline
  * onlineManager.setOnline(false)
  * ```
  */
  setOnline(online) {
    if (__privateGet(this, _online) !== online) {
      __privateSet(this, _online, online);
      this.listeners.forEach((listener) => {
        listener(online);
      });
    }
  }
  /**
  * `isOnline` can be used to get the current online state.
  * @returns `true` if online.
  */
  isOnline() {
    return __privateGet(this, _online);
  }
}, _online = new WeakMap(), _cleanup2 = new WeakMap(), _setup2 = new WeakMap(), _a4);
var onlineManager = new OnlineManager();

// node_modules/@tanstack/query-core/build/modern/retryer.js
function defaultRetryDelay(failureCount) {
  return Math.min(1e3 * 2 ** failureCount, 3e4);
}
function canFetch(networkMode) {
  return (networkMode ?? "online") === "online" ? onlineManager.isOnline() : true;
}
var CancelledError = class extends Error {
  constructor(options) {
    super("CancelledError");
    this.revert = options?.revert;
    this.silent = options?.silent;
  }
};
function createRetryer(config2) {
  let isRetryCancelled = false;
  let failureCount = 0;
  let continueFn;
  let status = "pending";
  let promiseResolve;
  let promiseReject;
  const promise = new Promise((resolve2, reject2) => {
    promiseResolve = resolve2;
    promiseReject = reject2;
  });
  promise.catch(noop);
  const isResolved = () => status !== "pending";
  const cancel = (cancelOptions) => {
    if (!isResolved()) {
      const error = new CancelledError(cancelOptions);
      reject(error);
      config2.onCancel?.(error);
    }
  };
  const cancelRetry = () => {
    isRetryCancelled = true;
  };
  const continueRetry = () => {
    isRetryCancelled = false;
  };
  const canContinue = () => focusManager.isFocused() && (config2.networkMode === "always" || onlineManager.isOnline()) && config2.canRun();
  const canStart = () => canFetch(config2.networkMode) && config2.canRun();
  const resolve = (value) => {
    if (!isResolved()) {
      continueFn?.();
      status = "resolved";
      promiseResolve(value);
    }
  };
  const reject = (value) => {
    if (!isResolved()) {
      continueFn?.();
      status = "rejected";
      promiseReject(value);
    }
  };
  const pause = (canResume) => {
    return new Promise((continueResolve) => {
      continueFn = (value) => {
        if (isResolved() || canResume()) continueResolve(value);
      };
      config2.onPause?.();
    }).then(() => {
      continueFn = void 0;
      if (!isResolved()) config2.onContinue?.();
    });
  };
  const run = () => {
    if (isResolved()) return;
    let promiseOrValue;
    const initialPromise = failureCount === 0 ? config2.initialPromise : void 0;
    try {
      promiseOrValue = initialPromise ?? config2.fn();
    } catch (error) {
      promiseOrValue = Promise.reject(error);
    }
    Promise.resolve(promiseOrValue).then(resolve).catch((error) => {
      if (isResolved()) return;
      const retry = config2.retry ?? (isServer2() ? 0 : 3);
      const retryDelay = config2.retryDelay ?? defaultRetryDelay;
      const delay = typeof retryDelay === "function" ? retryDelay(failureCount, error) : retryDelay;
      const shouldRetry = retry === true || typeof retry === "number" && failureCount < retry || typeof retry === "function" && retry(failureCount, error);
      if (isRetryCancelled || !shouldRetry) {
        reject(error);
        return;
      }
      failureCount++;
      config2.onFail?.(failureCount, error);
      sleep(delay).then(() => {
        return isResolved() || canContinue() ? void 0 : pause(canContinue);
      }).then(() => {
        if (isRetryCancelled) reject(error);
        else run();
      });
    });
  };
  return {
    promise,
    status: () => status,
    cancel,
    continue: () => {
      continueFn?.();
      return promise;
    },
    cancelRetry,
    continueRetry,
    canStart,
    start: () => {
      if (canStart()) run();
      else pause(canStart).then(run);
      return promise;
    }
  };
}

// node_modules/@tanstack/query-core/build/modern/mutation.js
var _client, _observers, _mutationCache, _retryer, _Mutation_instances, dispatch_fn, _a5;
var Mutation = (_a5 = class extends Removable {
  constructor(config2) {
    super();
    __privateAdd(this, _Mutation_instances);
    __privateAdd(this, _client);
    __privateAdd(this, _observers);
    __privateAdd(this, _mutationCache);
    __privateAdd(this, _retryer);
    __privateSet(this, _client, config2.client);
    this.mutationId = config2.mutationId;
    __privateSet(this, _mutationCache, config2.mutationCache);
    __privateSet(this, _observers, []);
    this.state = config2.state || getDefaultState();
    this.setOptions(config2.options);
    this.scheduleGc();
  }
  /**
  * Replaces the mutation's options and applies their `gcTime`.
  * @internal
  * @param options - The new mutation options.
  */
  setOptions(options) {
    this.options = options;
    this.updateGcTime(this.options.gcTime);
  }
  /**
  * The `meta` object passed in the mutation's options, if any.
  * @returns The mutation's `meta`, or `undefined` if none was set.
  */
  get meta() {
    return this.options.meta;
  }
  /**
  * Subscribes an observer to the mutation and stops its garbage collection.
  * @internal
  * @param observer - The observer to add. Adding an observer that is already subscribed does
  * nothing.
  */
  addObserver(observer) {
    if (!__privateGet(this, _observers).includes(observer)) {
      __privateGet(this, _observers).push(observer);
      this.clearGcTimeout();
      __privateGet(this, _mutationCache).notify({
        type: "observerAdded",
        mutation: this,
        observer
      });
    }
  }
  /**
  * Unsubscribes an observer from the mutation.
  * @internal
  * @param observer - The observer to remove. Schedules garbage collection if the mutation
  * is still in the cache.
  */
  removeObserver(observer) {
    __privateSet(this, _observers, __privateGet(this, _observers).filter((x) => x !== observer));
    if (__privateGet(this, _mutationCache).has(this)) this.scheduleGc();
    __privateGet(this, _mutationCache).notify({
      type: "observerRemoved",
      mutation: this,
      observer
    });
  }
  optionalRemove() {
    if (!__privateGet(this, _observers).length) {
      if (this.state.status === "pending") this.scheduleGc();
      else __privateGet(this, _mutationCache).remove(this);
    }
  }
  /**
  * Resumes a mutation that is currently paused or was restored from a
  * dehydrated, still-`pending` state.
  *
  * - If this mutation has an active retryer (it paused mid-attempt, e.g. due
  *   to the network mode or scope-based queuing), its retryer is resumed.
  * - Otherwise, if the mutation's status is still `pending` (e.g. it was
  *   dehydrated while an attempt was in flight and never got a retryer in
  *   this instance), `execute` is called again with the last known variables.
  * - Otherwise the mutation has already settled and this resolves immediately
  *   without running anything again.
  * @returns A promise that settles with the resumed mutation: it rejects if the mutation fails.
  * It resolves immediately if the mutation has already settled.
  * @see {@link Mutation#execute}
  * @example
  * ```ts
  * // typically driven by reconnect handling, e.g. queryClient.resumePausedMutations()
  * const mutation = mutationCache.find({ mutationKey: ['addPost'] })
  * await mutation?.continue()
  * ```
  */
  continue() {
    return __privateGet(this, _retryer)?.continue() ?? (this.state.status === "pending" ? this.execute(this.state.variables) : Promise.resolve());
  }
  /**
  * Runs the mutation function for the given variables through a retryer, and
  * drives the mutation's state and lifecycle callbacks through to settlement.
  *
  * If this mutation's state is already `pending` when `execute` is called
  * (i.e. it was restored, still in-flight, from a dehydrated state), the
  * `onMutate` step is skipped and a `continue` action is dispatched to
  * unpause it; otherwise a `pending` action is dispatched first, then the
  * mutation cache's `onMutate` and the mutation's own `onMutate` option are
  * awaited in that order, and the resulting context is stored.
  *
  * The mutation function is then run (subject to `retry`/`retryDelay`/
  * `networkMode`, and to the mutation cache's scope-based serialization).
  * On success, the cache's `onSuccess`/`onSettled` callbacks run before the
  * mutation's own `onSuccess`/`onSettled` options, a `success` action is
  * dispatched, and the resolved data is returned. On failure, the same
  * cache-then-option ordering is used for `onError`/`onSettled`, but each of
  * those four callbacks is individually caught so that a throwing callback
  * cannot mask the original error; an `error` action is then dispatched and
  * the original error is re-thrown.
  * @param variables - The variables passed to the `mutationFn`.
  * @returns A promise that resolves with the mutation's data, or rejects with its error.
  * @see {@link Mutation#continue}
  * @example
  * ```ts
  * // Called internally by `MutationObserver.mutate` and `Mutation.continue` —
  * // applications normally trigger mutations through those, not this method.
  * const data = await mutation.execute(variables)
  * ```
  */
  async execute(variables) {
    const onContinue = () => {
      __privateMethod(this, _Mutation_instances, dispatch_fn).call(this, { type: "continue" });
    };
    const mutationFnContext = {
      client: __privateGet(this, _client),
      meta: this.options.meta,
      mutationKey: this.options.mutationKey
    };
    const retryer = __privateSet(this, _retryer, createRetryer({
      fn: () => {
        if (!this.options.mutationFn) return Promise.reject(/* @__PURE__ */ new Error("No mutationFn found"));
        return this.options.mutationFn(variables, mutationFnContext);
      },
      onFail: (failureCount, error) => {
        __privateMethod(this, _Mutation_instances, dispatch_fn).call(this, {
          type: "failed",
          failureCount,
          error
        });
      },
      onPause: () => {
        __privateMethod(this, _Mutation_instances, dispatch_fn).call(this, { type: "pause" });
      },
      onContinue,
      retry: this.options.retry ?? 0,
      retryDelay: this.options.retryDelay,
      networkMode: this.options.networkMode,
      canRun: () => __privateGet(this, _mutationCache).canRun(this)
    }));
    const restored = this.state.status === "pending";
    const isPaused = !retryer.canStart();
    try {
      if (restored) onContinue();
      else {
        __privateMethod(this, _Mutation_instances, dispatch_fn).call(this, {
          type: "pending",
          variables,
          isPaused
        });
        if (__privateGet(this, _mutationCache).config.onMutate) await __privateGet(this, _mutationCache).config.onMutate(variables, this, mutationFnContext);
        const context = await this.options.onMutate?.(variables, mutationFnContext);
        if (context !== this.state.context) __privateMethod(this, _Mutation_instances, dispatch_fn).call(this, {
          type: "pending",
          context,
          variables,
          isPaused
        });
      }
      if (this.state.isPaused && retryer.canStart()) onContinue();
      const data = await retryer.start();
      await __privateGet(this, _mutationCache).config.onSuccess?.(data, variables, this.state.context, this, mutationFnContext);
      await this.options.onSuccess?.(data, variables, this.state.context, mutationFnContext);
      await __privateGet(this, _mutationCache).config.onSettled?.(data, null, this.state.variables, this.state.context, this, mutationFnContext);
      await this.options.onSettled?.(data, null, variables, this.state.context, mutationFnContext);
      __privateMethod(this, _Mutation_instances, dispatch_fn).call(this, {
        type: "success",
        data
      });
      return data;
    } catch (error) {
      try {
        await __privateGet(this, _mutationCache).config.onError?.(error, variables, this.state.context, this, mutationFnContext);
      } catch (e) {
        Promise.reject(e);
      }
      try {
        await this.options.onError?.(error, variables, this.state.context, mutationFnContext);
      } catch (e) {
        Promise.reject(e);
      }
      try {
        await __privateGet(this, _mutationCache).config.onSettled?.(void 0, error, this.state.variables, this.state.context, this, mutationFnContext);
      } catch (e) {
        Promise.reject(e);
      }
      try {
        await this.options.onSettled?.(void 0, error, variables, this.state.context, mutationFnContext);
      } catch (e) {
        Promise.reject(e);
      }
      __privateMethod(this, _Mutation_instances, dispatch_fn).call(this, {
        type: "error",
        error
      });
      throw error;
    } finally {
      if (__privateGet(this, _retryer) === retryer) __privateSet(this, _retryer, void 0);
      __privateGet(this, _mutationCache).runNext(this);
    }
  }
}, _client = new WeakMap(), _observers = new WeakMap(), _mutationCache = new WeakMap(), _retryer = new WeakMap(), _Mutation_instances = new WeakSet(), dispatch_fn = function(action) {
  const reducer = (state) => {
    switch (action.type) {
      case "failed":
        return {
          ...state,
          failureCount: action.failureCount,
          failureReason: action.error
        };
      case "pause":
        return {
          ...state,
          isPaused: true
        };
      case "continue":
        return {
          ...state,
          isPaused: false
        };
      case "pending":
        return {
          ...state,
          context: action.context,
          data: void 0,
          failureCount: 0,
          failureReason: null,
          error: null,
          isPaused: action.isPaused,
          status: "pending",
          variables: action.variables,
          submittedAt: Date.now()
        };
      case "success":
        return {
          ...state,
          data: action.data,
          failureCount: 0,
          failureReason: null,
          error: null,
          status: "success",
          isPaused: false
        };
      case "error":
        return {
          ...state,
          data: void 0,
          error: action.error,
          failureCount: state.failureCount + 1,
          failureReason: action.error,
          isPaused: false,
          status: "error"
        };
    }
  };
  this.state = reducer(this.state);
  notifyManager.batch(() => {
    __privateGet(this, _observers).forEach((observer) => {
      observer.onMutationUpdate(action);
    });
    __privateGet(this, _mutationCache).notify({
      mutation: this,
      type: "updated",
      action
    });
  });
}, _a5);
function getDefaultState() {
  return {
    context: void 0,
    data: void 0,
    error: null,
    failureCount: 0,
    failureReason: null,
    isPaused: false,
    status: "idle",
    variables: void 0,
    submittedAt: 0
  };
}

// node_modules/@tanstack/query-core/build/modern/mutationCache.js
var _mutations, _scopes, _mutationId, _a6;
var MutationCache = (_a6 = class extends Subscribable {
  constructor(config2 = {}) {
    super();
    __privateAdd(this, _mutations);
    __privateAdd(this, _scopes);
    __privateAdd(this, _mutationId);
    this.config = config2;
    __privateSet(this, _mutations, /* @__PURE__ */ new Set());
    __privateSet(this, _scopes, /* @__PURE__ */ new Map());
    __privateSet(this, _mutationId, 0);
  }
  /**
  * Creates a mutation and adds it to the cache.
  * @internal
  * @param client - The client the mutation belongs to, used to default its options.
  * @param options - The mutation options. They are defaulted with {@link
  * QueryClient#defaultMutationOptions}.
  * @param state - The initial state of the mutation, e.g. when restoring a dehydrated mutation.
  * @returns The new mutation, already added to the cache.
  */
  build(client, options, state) {
    const mutation = new Mutation({
      client,
      mutationCache: this,
      mutationId: ++__privateWrapper(this, _mutationId)._,
      options: client.defaultMutationOptions(options),
      state
    });
    this.add(mutation);
    return mutation;
  }
  /**
  * Adds a mutation to the cache.
  * @internal
  * @param mutation - The mutation to add. If it has a `scope`, it is queued in that scope.
  */
  add(mutation) {
    __privateGet(this, _mutations).add(mutation);
    const scope = scopeFor(mutation);
    if (typeof scope === "string") {
      const scopedMutations = __privateGet(this, _scopes).get(scope);
      if (scopedMutations) scopedMutations.push(mutation);
      else __privateGet(this, _scopes).set(scope, [mutation]);
    }
    this.notify({
      type: "added",
      mutation
    });
  }
  /**
  * Removes a mutation from the cache and clears its garbage collection timer.
  * @internal
  * @param mutation - The mutation to remove, also from its scope's queue.
  */
  remove(mutation) {
    if (__privateGet(this, _mutations).delete(mutation)) {
      mutation.destroy();
      const scope = scopeFor(mutation);
      if (typeof scope === "string") {
        const scopedMutations = __privateGet(this, _scopes).get(scope);
        if (scopedMutations) {
          if (scopedMutations.length > 1) {
            const index = scopedMutations.indexOf(mutation);
            if (index !== -1) scopedMutations.splice(index, 1);
          } else if (scopedMutations[0] === mutation) __privateGet(this, _scopes).delete(scope);
        }
      }
    }
    this.notify({
      type: "removed",
      mutation
    });
  }
  /**
  * Checks whether this cache still holds the given mutation.
  * @internal
  * @param mutation - The mutation to check.
  * @returns Whether the mutation is in the cache.
  */
  has(mutation) {
    return __privateGet(this, _mutations).has(mutation);
  }
  /**
  * Checks whether a mutation can run now, given the other mutations in its `scope`.
  * @internal
  * @param mutation - The mutation to check.
  * @returns `true` if the mutation has no `scope`, or no other mutation in its scope is pending
  * ahead of it.
  */
  canRun(mutation) {
    const scope = scopeFor(mutation);
    if (typeof scope === "string") {
      const firstPendingMutation = __privateGet(this, _scopes).get(scope)?.find((m) => m.state.status === "pending");
      return !firstPendingMutation || firstPendingMutation === mutation;
    } else return true;
  }
  /**
  * Continues the next paused mutation in the same `scope` after a mutation finishes.
  * @internal
  * @param mutation - The mutation that finished.
  * @returns A promise that resolves once the next paused mutation in the same scope has continued,
  * or immediately if there is none.
  */
  runNext(mutation) {
    const scope = scopeFor(mutation);
    if (typeof scope === "string") return __privateGet(this, _scopes).get(scope)?.find((m) => m !== mutation && m.state.isPaused)?.continue() ?? Promise.resolve();
    else return Promise.resolve();
  }
  /**
  * Removes all mutations and clears their garbage collection timers.
  * Mutations that are already running continue to execute.
  * @example
  * ```ts
  * const mutationCache = queryClient.getMutationCache()
  *
  * mutationCache.clear()
  * ```
  */
  clear() {
    notifyManager.batch(() => {
      const mutations = this.getAll();
      __privateGet(this, _mutations).clear();
      __privateGet(this, _scopes).clear();
      mutations.forEach((mutation) => mutation.destroy());
      mutations.forEach((mutation) => {
        this.notify({
          type: "removed",
          mutation
        });
      });
    });
  }
  /**
  * Returns all mutations within the cache.
  *
  * This is not typically needed for most applications, but can come in handy when needing more
  * information about a mutation in rare scenarios.
  * @returns Every mutation in the cache.
  * @example
  * ```ts
  * const mutationCache = queryClient.getMutationCache()
  *
  * const mutations = mutationCache.getAll()
  * ```
  */
  getAll() {
    return Array.from(__privateGet(this, _mutations));
  }
  /**
  * A slightly more advanced method that can be used to get an existing mutation instance from
  * the cache. If the mutation does not exist, `undefined` is returned.
  *
  * This is not typically needed for most applications, but can come in handy when needing more
  * information about a mutation in rare scenarios.
  * @param filters - The filters to match. `exact` defaults to `true`.
  * @returns The first matching mutation, or `undefined`.
  * @see {@link MutationCache#findAll}
  * @example
  * ```ts
  * const mutationCache = queryClient.getMutationCache()
  *
  * const mutation = mutationCache.find({ mutationKey: ['addPost'] })
  * ```
  */
  find(filters) {
    const defaultedFilters = {
      exact: true,
      ...filters
    };
    return this.getAll().find((mutation) => matchMutation(defaultedFilters, mutation));
  }
  /**
  * An even more advanced method that can be used to get existing mutation instances from the
  * cache that match the given filters. If no mutations match, an empty array is returned.
  *
  * This is not typically needed for most applications, but can come in handy when needing more
  * information about mutations in rare scenarios.
  * @param filters - The filters to match. Without filters, every mutation is returned.
  * @returns The matching mutations.
  * @see {@link MutationCache#find}
  * @example
  * ```ts
  * const mutationCache = queryClient.getMutationCache()
  *
  * const mutations = mutationCache.findAll({ mutationKey: ['addPost'] })
  * ```
  */
  findAll(filters = {}) {
    return this.getAll().filter((mutation) => matchMutation(filters, mutation));
  }
  /**
  * Notifies every cache listener of an event, in one batch.
  * @internal
  * @param event - The event passed to every listener.
  */
  notify(event) {
    notifyManager.batch(() => {
      this.listeners.forEach((listener) => {
        listener(event);
      });
    });
  }
  /**
  * Continues every paused mutation, e.g. when the app comes back online.
  * @internal
  * @returns A promise that resolves once every paused mutation has continued and settled.
  */
  resumePausedMutations() {
    const pausedMutations = this.getAll().filter((x) => x.state.isPaused);
    return notifyManager.batch(() => Promise.all(pausedMutations.map((mutation) => mutation.continue().catch(noop))));
  }
}, _mutations = new WeakMap(), _scopes = new WeakMap(), _mutationId = new WeakMap(), _a6);
function scopeFor(mutation) {
  return mutation.options.scope?.id;
}

// node_modules/@tanstack/query-core/build/modern/infiniteQueryBehavior.js
function infiniteQueryBehavior(pages) {
  return { onFetch: (context, query) => {
    const options = context.options;
    const direction = context.fetchOptions?.meta?.fetchMore?.direction;
    const oldPages = context.state.data?.pages || [];
    const oldPageParams = context.state.data?.pageParams || [];
    let result = {
      pages: [],
      pageParams: []
    };
    let currentPage = 0;
    const fetchFn = async () => {
      let cancelled = false;
      const signalContext = context;
      const addSignalProperty = (object2) => {
        addConsumeAwareSignal(object2, () => context.signal, () => cancelled = true, signalContext[fetchSignal]);
      };
      const queryFn = ensureQueryFn(context.options, context.fetchOptions);
      const fetchPage = async (data, param, previous) => {
        if (cancelled) return Promise.reject(context.signal.reason);
        if (param == null && data.pages.length) return Promise.resolve(data);
        const createQueryFnContext = () => {
          const queryFnContext2 = {
            client: context.client,
            queryKey: context.queryKey,
            pageParam: param,
            direction: previous ? "backward" : "forward",
            meta: context.options.meta
          };
          addSignalProperty(queryFnContext2);
          return queryFnContext2;
        };
        const queryFnContext = createQueryFnContext();
        const page = await queryFn(queryFnContext);
        const { maxPages } = context.options;
        return {
          pages: addToArray(data.pages, page, maxPages, previous),
          pageParams: addToArray(data.pageParams, param, maxPages, previous)
        };
      };
      if (direction && oldPages.length) {
        const previous = direction === "backward";
        const pageParamFn = previous ? getPreviousPageParam : getNextPageParam;
        const oldData = {
          pages: oldPages,
          pageParams: oldPageParams
        };
        result = await fetchPage(oldData, pageParamFn(options, oldData), previous);
      } else {
        const remainingPages = pages ?? oldPages.length;
        do {
          const param = currentPage === 0 ? oldPageParams[0] === void 0 ? options.initialPageParam : oldPageParams[0] : getNextPageParam(options, result);
          if (currentPage > 0 && param == null) break;
          result = await fetchPage(result, param);
          currentPage++;
        } while (currentPage < remainingPages);
      }
      return result;
    };
    if (context.options.persister) context.fetchFn = () => {
      return context.options.persister?.(fetchFn, {
        client: context.client,
        queryKey: context.queryKey,
        meta: context.options.meta,
        signal: context.signal
      }, query);
    };
    else context.fetchFn = fetchFn;
  } };
}
function getNextPageParam(options, { pages, pageParams }) {
  const lastIndex = pages.length - 1;
  return pages.length > 0 ? options.getNextPageParam(pages[lastIndex], pages, pageParams[lastIndex], pageParams) : void 0;
}
function getPreviousPageParam(options, { pages, pageParams }) {
  return pages.length > 0 ? options.getPreviousPageParam?.(pages[0], pages, pageParams[0], pageParams) : void 0;
}

// node_modules/@tanstack/query-core/build/modern/query.js
var _queryType, _initialState, _revertState, _cache, _client2, _retryer2, _fetchPromise, _defaultOptions, _abortSignalConsumed, _Query_instances, scheduleGcIfCached_fn, dispatch_fn2, _a7;
var Query = (_a7 = class extends Removable {
  constructor(config2) {
    super();
    __privateAdd(this, _Query_instances);
    __privateAdd(this, _queryType);
    __privateAdd(this, _initialState);
    __privateAdd(this, _revertState);
    __privateAdd(this, _cache);
    __privateAdd(this, _client2);
    __privateAdd(this, _retryer2);
    __privateAdd(this, _fetchPromise);
    __privateAdd(this, _defaultOptions);
    __privateAdd(this, _abortSignalConsumed);
    __privateSet(this, _abortSignalConsumed, false);
    __privateSet(this, _defaultOptions, config2.defaultOptions);
    this.setOptions(config2.options);
    this.observers = [];
    __privateSet(this, _client2, config2.client);
    __privateSet(this, _cache, __privateGet(this, _client2).getQueryCache());
    this.queryKey = config2.queryKey;
    this.queryHash = config2.queryHash;
    __privateSet(this, _initialState, getDefaultState2(this.options));
    this.state = config2.state ?? __privateGet(this, _initialState);
    this.scheduleGc();
  }
  /**
  * The `meta` object passed in the query's options, if any.
  * @returns The query's `meta`, or `undefined` if none was set.
  */
  get meta() {
    return this.options.meta;
  }
  /**
  * `'infinite'` for an infinite query, otherwise `undefined`.
  * @internal
  * @returns The type of the query, set from the `_type` option (e.g. `'infinite'`).
  */
  get queryType() {
    return __privateGet(this, _queryType);
  }
  /**
  * The promise for the currently in-flight fetch, if the query is fetching.
  * `undefined` when the query is not fetching.
  * @returns The promise of the in-flight fetch, or `undefined`.
  */
  get promise() {
    return __privateGet(this, _retryer2)?.promise;
  }
  /**
  * Replaces the query's options and applies their `gcTime`. If the query has no data yet, it gets
  * the `initialData` from the new options, if any.
  * @internal
  * @param options - The new query options, merged on top of the query's default options.
  */
  setOptions(options) {
    this.options = {
      ...__privateGet(this, _defaultOptions),
      ...options
    };
    if (options?._type) __privateSet(this, _queryType, options._type);
    this.updateGcTime(this.options.gcTime);
    if (this.state && this.state.data === void 0) {
      const defaultState = getDefaultState2(this.options);
      if (defaultState.data !== void 0) {
        this.setState(successState(defaultState.data, defaultState.dataUpdatedAt));
        __privateSet(this, _initialState, defaultState);
      }
    }
  }
  optionalRemove() {
    if (!this.observers.length && this.state.fetchStatus === "idle") __privateGet(this, _cache).remove(this);
  }
  /**
  * Writes new data to the query and marks it as successfully fetched.
  * @internal
  * @param newData - The data to write. Structural sharing with the current data is applied.
  * @param options - Set `updatedAt` to override the timestamp, and `manual` to mark the write as
  * manual (e.g. from `queryClient.setQueryData`).
  * @returns The data that was written.
  */
  setData(newData, options) {
    const data = replaceData(this.state.data, newData, this.options);
    __privateMethod(this, _Query_instances, dispatch_fn2).call(this, {
      data,
      type: "success",
      dataUpdatedAt: options?.updatedAt,
      manual: options?.manual
    });
    return data;
  }
  /**
  * Merges the given partial state directly into this query's state, notifying observers. Used
  * by persistence and broadcast plugins to restore a state snapshot, and by devtools to let a
  * user manually trigger a loading/error state or edit the cached data.
  * @param state - The partial state to merge into the query's state.
  */
  setState(state) {
    __privateMethod(this, _Query_instances, dispatch_fn2).call(this, {
      type: "setState",
      state
    });
  }
  /**
  * Cancels the query's currently in-flight fetch, if any.
  * - Returns a promise that resolves once the cancellation has settled.
  * - If no fetch is in progress, resolves immediately.
  * @param options - Set `revert` to restore the state from before the fetch started, and `silent`
  * to suppress the cancellation error when a new fetch replaces the cancelled one.
  * @returns A promise that resolves once the cancellation has settled.
  * @example
  * ```ts
  * await query.cancel()
  * ```
  */
  cancel(options) {
    const promise = __privateGet(this, _retryer2)?.promise;
    __privateGet(this, _retryer2)?.cancel(options);
    return promise ? promise.then(noop).catch(noop) : Promise.resolve();
  }
  /**
  * Silently cancels any in-flight fetch, then clears the query's garbage
  * collection timeout. Called by `QueryCache` when the query is removed from
  * the cache.
  * @see {@link Query#cancel}
  */
  destroy() {
    this.cancel({ silent: true });
    super.destroy();
  }
  /**
  * The state the query was created with.
  * @internal
  * @returns The state the query had when it was first created, used by {@link Query#reset}.
  */
  get resetState() {
    return __privateGet(this, _initialState);
  }
  /**
  * Resets the query back to its initial state (the state it had when it was
  * first created, e.g. any `initialData`), destroying it first to cancel any
  * in-flight fetch.
  */
  reset() {
    this.destroy();
    this.setState(this.resetState);
  }
  /**
  * Returns `true` if the query has at least one observer for which `enabled`
  * does not resolve to `false`.
  * @returns `true` if the query has an enabled observer.
  */
  isActive() {
    return this.observers.some((observer) => resolveQueryValue(observer.options.enabled, this) !== false);
  }
  /**
  * Returns `true` if the query is disabled, meaning it will not fetch
  * automatically.
  * - If the query has observers, it is disabled when none of them are active
  *   (see `isActive`).
  * - If the query has no observers, it is disabled when its `queryFn` is
  *   `skipToken` or it has never been fetched.
  * @returns `true` if the query is disabled.
  */
  isDisabled() {
    if (this.getObserversCount() > 0) return !this.isActive();
    return this.options.queryFn === skipToken || !this.isFetched();
  }
  /**
  * Returns `true` if the query has been fetched, i.e. it has resolved with
  * either data or an error at least once.
  * @returns `true` if the query has been fetched.
  */
  isFetched() {
    return this.state.dataUpdateCount + this.state.errorUpdateCount > 0;
  }
  /**
  * Returns `true` if the query has data and at least one observer configured with
  * `staleTime: 'static'`, meaning it is treated as never stale.
  * @returns `true` if the query is static.
  */
  isStatic() {
    if (this.state.data === void 0) return false;
    if (this.getObserversCount() > 0) return this.observers.some((observer) => resolveQueryValue(observer.options.staleTime, this) === "static");
    return false;
  }
  /**
  * Returns `true` if the query is stale.
  * - If the query has observers, defers to whether any observer's current
  *   result reports `isStale` (which accounts for each observer's own
  *   `staleTime` and `enabled` state).
  * - If the query has no observers, it is considered stale when it has no
  *   data or has been invalidated.
  * @returns `true` if the query is stale.
  * @see {@link Query#isStaleByTime}
  * @example
  * ```ts
  * if (query.isStale()) {
  *   // refetch or otherwise treat the cached data as outdated
  * }
  * ```
  */
  isStale() {
    if (this.getObserversCount() > 0) return this.observers.some((observer) => observer.getCurrentResult().isStale);
    return this.state.data === void 0 || this.state.isInvalidated;
  }
  /**
  * Returns `true` if the query's data is stale relative to the given
  * `staleTime` (defaults to `0`).
  * - A query with no data is always stale.
  * - `staleTime: 'static'` is never stale.
  * - An invalidated query is always stale.
  * - Otherwise, staleness is based on elapsed time since `dataUpdatedAt`.
  * @param staleTime - The time, in milliseconds, after which data is considered stale, or
  * `'static'` to never treat existing data as stale. A query without data is stale either way.
  * @returns `true` if the query's data is stale.
  * @see {@link Query#isStale}
  * @example
  * ```ts
  * const isStale = query.isStaleByTime(60 * 1000)
  * ```
  */
  isStaleByTime(staleTime = 0) {
    if (this.state.data === void 0) return true;
    if (staleTime === "static") return false;
    if (this.state.isInvalidated) return true;
    return !timeUntilStale(this.state.dataUpdatedAt, staleTime);
  }
  /**
  * Refetches the query when the window regains focus, if an observer wants that, and continues a
  * paused fetch.
  * @internal
  */
  onFocus() {
    this.observers.find((x) => x.shouldFetchOnWindowFocus())?.refetch({ cancelRefetch: false });
    __privateGet(this, _retryer2)?.continue();
  }
  /**
  * Refetches the query when the app reconnects, if an observer wants that, and continues a paused
  * fetch.
  * @internal
  */
  onOnline() {
    this.observers.find((x) => x.shouldFetchOnReconnect())?.refetch({ cancelRefetch: false });
    __privateGet(this, _retryer2)?.continue();
  }
  /**
  * Subscribes an observer to the query and stops its garbage collection.
  * @internal
  * @param observer - The observer to add. Adding an observer that is already subscribed does
  * nothing.
  */
  addObserver(observer) {
    if (!this.observers.includes(observer)) {
      this.observers.push(observer);
      this.clearGcTimeout();
      __privateGet(this, _cache).notify({
        type: "observerAdded",
        query: this,
        observer
      });
    }
  }
  /**
  * Unsubscribes an observer from the query.
  * @internal
  * @param observer - The observer to remove. When the last observer is removed, the in-flight
  * fetch is cancelled if its abort signal was consumed (otherwise only its retries are stopped),
  * and garbage collection is scheduled if the query is still in the cache.
  */
  removeObserver(observer) {
    const index = this.observers.indexOf(observer);
    if (index !== -1) {
      this.observers.splice(index, 1);
      if (!this.observers.length) {
        if (__privateGet(this, _retryer2)) {
          if (__privateGet(this, _abortSignalConsumed) || this.state.fetchStatus === "paused" && this.state.status === "pending") __privateGet(this, _retryer2).cancel({ revert: true });
          else __privateGet(this, _retryer2).cancelRetry();
        }
        __privateMethod(this, _Query_instances, scheduleGcIfCached_fn).call(this);
      }
      __privateGet(this, _cache).notify({
        type: "observerRemoved",
        query: this,
        observer
      });
    }
  }
  /**
  * Returns the number of observers currently subscribed to this query.
  * @returns The number of observers.
  * @example
  * ```ts
  * if (query.getObserversCount() === 0) {
  *   // no component is currently watching this query
  * }
  * ```
  */
  getObserversCount() {
    return this.observers.length;
  }
  /**
  * Marks the query as invalidated, unless it is already invalidated. This
  * updates `state.isInvalidated` and notifies observers, but does not by
  * itself trigger a refetch.
  * @example
  * ```ts
  * query.invalidate()
  * ```
  */
  invalidate() {
    if (!this.state.isInvalidated) __privateMethod(this, _Query_instances, dispatch_fn2).call(this, { type: "invalidate" });
  }
  /**
  * Fetches the query, i.e. runs its `queryFn` (through any configured
  * retryer/behavior) and updates the query's state with the result.
  * - If a fetch is already in flight, returns its promise instead of
  *   starting a new one, unless `fetchOptions.cancelRefetch` is set and the
  *   query already has data, in which case the current fetch is silently
  *   cancelled first.
  * - If `options` is passed, it replaces the query's current options
  *   before fetching.
  * @param options - Query options that replace the query's current options before fetching. They
  * are not applied when an in-flight fetch is reused.
  * @param fetchOptions - Set `cancelRefetch` to cancel an in-flight fetch first (only if the query
  * already has data), and `meta` to pass extra information to the query's behavior.
  * @returns A promise that resolves with the fetched data, or rejects with the fetch error. If the
  * fetch is cancelled with `revert` while the query has data, it resolves with the restored data
  * instead.
  */
  async fetch(options, fetchOptions) {
    if (this.state.fetchStatus !== "idle" && __privateGet(this, _retryer2)?.status() !== "rejected") {
      if (this.state.data !== void 0 && fetchOptions?.cancelRefetch) this.cancel({ silent: true });
      else if (__privateGet(this, _retryer2) && __privateGet(this, _fetchPromise)) {
        __privateGet(this, _retryer2).continueRetry();
        return __privateGet(this, _fetchPromise);
      }
    }
    if (options) this.setOptions(options);
    if (!this.options.queryFn) {
      const observer = this.observers.find((x) => x.options.queryFn);
      if (observer) this.setOptions(observer.options);
    }
    if (false) {
      if (!Array.isArray(this.options.queryKey)) console.error(`As of v4, queryKey needs to be an Array. If you are using a string like 'repoData', please change it to an Array, e.g. ['repoData']`);
    }
    const abortController = new AbortController();
    const addSignalProperty = (object2) => {
      Object.defineProperties(object2, {
        [fetchSignal]: {
          value: abortController.signal,
          enumerable: true
        },
        signal: {
          enumerable: true,
          get: () => {
            __privateSet(this, _abortSignalConsumed, true);
            return abortController.signal;
          }
        }
      });
    };
    const fetchFn = () => {
      const queryFn = ensureQueryFn(this.options, fetchOptions);
      const createQueryFnContext = () => {
        const queryFnContext2 = {
          client: __privateGet(this, _client2),
          queryKey: this.queryKey,
          meta: this.meta
        };
        addSignalProperty(queryFnContext2);
        return queryFnContext2;
      };
      const queryFnContext = createQueryFnContext();
      __privateSet(this, _abortSignalConsumed, false);
      if (this.options.persister) return this.options.persister(queryFn, queryFnContext, this);
      return queryFn(queryFnContext);
    };
    const createFetchContext = () => {
      const context2 = {
        fetchOptions,
        options: this.options,
        queryKey: this.queryKey,
        client: __privateGet(this, _client2),
        state: this.state,
        fetchFn
      };
      addSignalProperty(context2);
      return context2;
    };
    const context = createFetchContext();
    (__privateGet(this, _queryType) === "infinite" ? infiniteQueryBehavior(this.options.pages) : this.options.behavior)?.onFetch(context, this);
    __privateSet(this, _revertState, this.state);
    if (this.state.fetchStatus === "idle" || this.state.fetchMeta !== context.fetchOptions?.meta) __privateMethod(this, _Query_instances, dispatch_fn2).call(this, {
      type: "fetch",
      meta: context.fetchOptions?.meta
    });
    const retryer = __privateSet(this, _retryer2, createRetryer({
      initialPromise: fetchOptions?.initialPromise,
      fn: context.fetchFn,
      onCancel: (error) => {
        if (error instanceof CancelledError && error.revert) this.setState({
          ...__privateGet(this, _revertState),
          fetchStatus: "idle"
        });
        abortController.abort();
      },
      onFail: (failureCount, error) => {
        __privateMethod(this, _Query_instances, dispatch_fn2).call(this, {
          type: "failed",
          failureCount,
          error
        });
      },
      onPause: () => {
        __privateMethod(this, _Query_instances, dispatch_fn2).call(this, { type: "pause" });
      },
      onContinue: () => {
        __privateMethod(this, _Query_instances, dispatch_fn2).call(this, { type: "continue" });
      },
      retry: context.options.retry,
      retryDelay: context.options.retryDelay,
      networkMode: context.options.networkMode,
      canRun: () => true
    }));
    const fetchPromise = (async () => {
      try {
        const data = await retryer.promise;
        if (data === void 0) {
          if (false) console.error(`Query data cannot be undefined. Please make sure to return a value other than undefined from your query function. Affected query key: ${this.queryHash}`);
          throw new Error(`${this.queryHash} data is undefined`);
        }
        this.setData(data);
        __privateGet(this, _cache).config.onSuccess?.(data, this);
        __privateGet(this, _cache).config.onSettled?.(data, this.state.error, this);
        return data;
      } catch (error) {
        if (error instanceof CancelledError) {
          if (error.silent) {
            if (__privateGet(this, _retryer2) !== retryer && __privateGet(this, _fetchPromise)) return __privateGet(this, _fetchPromise);
            throw error;
          } else if (error.revert) {
            if (this.state.data === void 0) throw error;
            return this.state.data;
          }
        }
        __privateMethod(this, _Query_instances, dispatch_fn2).call(this, {
          type: "error",
          error
        });
        __privateGet(this, _cache).config.onError?.(error, this);
        __privateGet(this, _cache).config.onSettled?.(this.state.data, error, this);
        throw error;
      } finally {
        if (__privateGet(this, _retryer2) === retryer) {
          __privateSet(this, _retryer2, void 0);
          __privateSet(this, _fetchPromise, void 0);
        }
        __privateMethod(this, _Query_instances, scheduleGcIfCached_fn).call(this);
      }
    })();
    __privateSet(this, _fetchPromise, fetchPromise);
    retryer.start();
    return fetchPromise;
  }
}, _queryType = new WeakMap(), _initialState = new WeakMap(), _revertState = new WeakMap(), _cache = new WeakMap(), _client2 = new WeakMap(), _retryer2 = new WeakMap(), _fetchPromise = new WeakMap(), _defaultOptions = new WeakMap(), _abortSignalConsumed = new WeakMap(), _Query_instances = new WeakSet(), scheduleGcIfCached_fn = function() {
  if (__privateGet(this, _cache).get(this.queryHash) === this) this.scheduleGc();
}, dispatch_fn2 = function(action) {
  const reducer = (state) => {
    switch (action.type) {
      case "failed":
        return {
          ...state,
          fetchFailureCount: action.failureCount,
          fetchFailureReason: action.error
        };
      case "pause":
        return {
          ...state,
          fetchStatus: "paused"
        };
      case "continue":
        return {
          ...state,
          fetchStatus: "fetching"
        };
      case "fetch":
        return {
          ...state,
          ...fetchState(state.data, this.options),
          fetchMeta: action.meta ?? null
        };
      case "success": {
        const newState = {
          ...state,
          ...successState(action.data, action.dataUpdatedAt),
          dataUpdateCount: state.dataUpdateCount + 1,
          ...!action.manual && {
            fetchStatus: "idle",
            fetchFailureCount: 0,
            fetchFailureReason: null
          }
        };
        __privateSet(this, _revertState, action.manual ? newState : void 0);
        return newState;
      }
      case "error": {
        const error = action.error;
        return {
          ...state,
          error,
          errorUpdateCount: state.errorUpdateCount + 1,
          errorUpdatedAt: Date.now(),
          fetchFailureCount: state.fetchFailureCount + 1,
          fetchFailureReason: error,
          fetchStatus: "idle",
          status: "error",
          isInvalidated: true
        };
      }
      case "invalidate":
        return {
          ...state,
          isInvalidated: true
        };
      case "setState":
        return {
          ...state,
          ...action.state
        };
    }
  };
  this.state = reducer(this.state);
  notifyManager.batch(() => {
    this.observers.slice().forEach((observer) => {
      observer.onQueryUpdate();
    });
    __privateGet(this, _cache).notify({
      query: this,
      type: "updated",
      action
    });
  });
}, _a7);
function fetchState(data, options) {
  return {
    fetchFailureCount: 0,
    fetchFailureReason: null,
    fetchStatus: canFetch(options.networkMode) ? "fetching" : "paused",
    ...data === void 0 && {
      error: null,
      status: "pending"
    }
  };
}
function successState(data, dataUpdatedAt) {
  return {
    data,
    dataUpdatedAt: dataUpdatedAt ?? Date.now(),
    error: null,
    isInvalidated: false,
    status: "success"
  };
}
function getDefaultState2(options) {
  const data = typeof options.initialData === "function" ? options.initialData() : options.initialData;
  const hasData = data !== void 0;
  const initialDataUpdatedAt = hasData ? typeof options.initialDataUpdatedAt === "function" ? options.initialDataUpdatedAt() : options.initialDataUpdatedAt : 0;
  return {
    data,
    dataUpdateCount: 0,
    dataUpdatedAt: hasData ? initialDataUpdatedAt ?? Date.now() : 0,
    error: null,
    errorUpdateCount: 0,
    errorUpdatedAt: 0,
    fetchFailureCount: 0,
    fetchFailureReason: null,
    fetchMeta: null,
    isInvalidated: false,
    status: hasData ? "success" : "pending",
    fetchStatus: "idle"
  };
}

// node_modules/@tanstack/query-core/build/modern/queryCache.js
var _queries, _a8;
var QueryCache = (_a8 = class extends Subscribable {
  constructor(config2 = {}) {
    super();
    __privateAdd(this, _queries);
    this.config = config2;
    __privateSet(this, _queries, /* @__PURE__ */ new Map());
  }
  /**
  * Returns the existing `Query` instance for the given options' `queryKey`/`queryHash`, or
  * builds and adds a new one to the cache if none exists yet. Used by framework adapters and
  * plugins (e.g. broadcast/persistence) that need to get-or-create a `Query` directly, bypassing
  * the reactive `QueryObserver` machinery.
  * @param client - The client the query belongs to, used to default its options.
  * @param options - The query options, including the `queryKey`. A new query is created with the
  * options defaulted by {@link QueryClient#defaultQueryOptions}.
  * @param state - The initial state of a newly created query, e.g. when hydrating. Ignored if the
  * query already exists.
  * @returns The existing or newly created query.
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  *
  * const query = queryCache.build(queryClient, {
  *   queryKey: ['posts'],
  *   queryFn: fetchPosts,
  * })
  * ```
  */
  build(client, options, state) {
    const queryKey = options.queryKey;
    const queryHash = options.queryHash ?? hashQueryKeyByOptions(queryKey, options);
    let query = this.get(queryHash);
    if (!query) {
      query = new Query({
        client,
        queryKey,
        queryHash,
        options: client.defaultQueryOptions(options),
        state,
        defaultOptions: client.getQueryDefaults(queryKey)
      });
      this.add(query);
    }
    return query;
  }
  /**
  * Adds a query to the cache.
  * @internal
  * @param query - The query to add. If a query with the same hash is already cached, nothing
  * happens.
  */
  add(query) {
    if (!__privateGet(this, _queries).has(query.queryHash)) {
      __privateGet(this, _queries).set(query.queryHash, query);
      this.notify({
        type: "added",
        query
      });
    }
  }
  /**
  * Destroys the given `Query` and removes it from the cache, notifying subscribers with a
  * `'removed'` event. A no-op if the query is no longer the one currently stored under its hash
  * (e.g. it was already replaced). Used by plugins (e.g. the broadcast client) that mirror
  * removals across `QueryCache` instances.
  * @param query - The query to remove.
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  * const query = queryCache.find({ queryKey: ['posts'] })
  *
  * if (query) {
  *   queryCache.remove(query)
  * }
  * ```
  */
  remove(query) {
    if (__privateGet(this, _queries).get(query.queryHash) === query) {
      query.destroy();
      __privateGet(this, _queries).delete(query.queryHash);
      this.notify({
        type: "removed",
        query
      });
    }
  }
  /**
  * Removes all queries from the cache.
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  *
  * queryCache.clear()
  * ```
  */
  clear() {
    notifyManager.batch(() => {
      this.getAll().forEach((query) => {
        this.remove(query);
      });
    });
  }
  /**
  * Returns the `Query` instance stored under the given `queryHash`, or `undefined` if none
  * exists. Unlike {@link QueryCache#find}, this looks up by the already-computed hash rather
  * than by `QueryFilters`. Used by plugins (e.g. broadcast/hydration) that already have a hash
  * to look up directly.
  * @param queryHash - The hash of the query to look up.
  * @returns The query stored under the hash, or `undefined`.
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  * const queryHash = hashKey(['posts'])
  *
  * const query = queryCache.get(queryHash)
  * ```
  */
  get(queryHash) {
    return __privateGet(this, _queries).get(queryHash);
  }
  /**
  * Returns all queries within the cache.
  * @returns Every query in the cache.
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  *
  * const queries = queryCache.getAll()
  * ```
  */
  getAll() {
    return [...__privateGet(this, _queries).values()];
  }
  /**
  * A slightly more advanced method that can be used to get an existing query instance from the
  * cache. This instance not only contains all the state for the query, but all of the instances,
  * and underlying guts of the query as well. If the query does not exist, `undefined` is
  * returned.
  *
  * This is not typically needed for most applications, but can come in handy when needing more
  * information about a query in rare scenarios (e.g. looking at `query.state.dataUpdatedAt` to
  * decide whether a query is fresh enough to be used as an initial value).
  * @param filters - The filters to match, including the required `queryKey`. `exact` defaults to
  * `true`.
  * @returns The first matching query, or `undefined`.
  * @see {@link QueryCache#findAll}
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  *
  * const query = queryCache.find({ queryKey: ['posts'] })
  * ```
  */
  find(filters) {
    const defaultedFilters = {
      exact: true,
      ...filters
    };
    return this.getAll().find((query) => matchQuery(defaultedFilters, query));
  }
  /**
  * An even more advanced method that can be used to get existing query instances from the cache
  * that partially match a query key. If no queries match, an empty array is returned.
  *
  * This is not typically needed for most applications, but can come in handy when needing more
  * information about queries in rare scenarios.
  * @param filters - The filters to match. Without filters, every query is returned.
  * @returns The matching queries.
  * @see {@link QueryCache#find}
  * @example
  * ```ts
  * const queryCache = queryClient.getQueryCache()
  *
  * const queries = queryCache.findAll({ queryKey: ['posts'] })
  * ```
  */
  findAll(filters = {}) {
    const queries = this.getAll();
    return Object.keys(filters).length > 0 ? queries.filter((query) => matchQuery(filters, query)) : queries;
  }
  /**
  * Notifies every cache listener of an event, in one batch.
  * @internal
  * @param event - The event passed to every listener.
  */
  notify(event) {
    notifyManager.batch(() => {
      this.listeners.forEach((listener) => {
        listener(event);
      });
    });
  }
  /**
  * Calls {@link Query#onFocus} on every cached query, in one batch.
  * @internal
  */
  onFocus() {
    notifyManager.batch(() => {
      this.getAll().forEach((query) => {
        query.onFocus();
      });
    });
  }
  /**
  * Calls {@link Query#onOnline} on every cached query, in one batch.
  * @internal
  */
  onOnline() {
    notifyManager.batch(() => {
      this.getAll().forEach((query) => {
        query.onOnline();
      });
    });
  }
}, _queries = new WeakMap(), _a8);

// node_modules/@tanstack/query-core/build/modern/queryClient.js
var _queryCache, _mutationCache2, _defaultOptions2, _queryDefaults, _mutationDefaults, _mountCount, _unsubscribeFocus, _unsubscribeOnline, _a9;
var QueryClient = (_a9 = class {
  constructor(config2 = {}) {
    __privateAdd(this, _queryCache);
    __privateAdd(this, _mutationCache2);
    __privateAdd(this, _defaultOptions2);
    __privateAdd(this, _queryDefaults);
    __privateAdd(this, _mutationDefaults);
    __privateAdd(this, _mountCount);
    __privateAdd(this, _unsubscribeFocus);
    __privateAdd(this, _unsubscribeOnline);
    __privateSet(this, _queryCache, config2.queryCache || new QueryCache());
    __privateSet(this, _mutationCache2, config2.mutationCache || new MutationCache());
    __privateSet(this, _defaultOptions2, config2.defaultOptions || {});
    __privateSet(this, _queryDefaults, /* @__PURE__ */ new Map());
    __privateSet(this, _mutationDefaults, /* @__PURE__ */ new Map());
    __privateSet(this, _mountCount, 0);
  }
  /**
  * Called by a framework adapter's `QueryClientProvider`-equivalent when it mounts, to start
  * listening for focus/online events and resume paused mutations. Ref-counted via an internal
  * mount count, so nested or multiple providers sharing the same `QueryClient` don't tear down
  * the shared listeners until the last one unmounts.
  */
  mount() {
    __privateWrapper(this, _mountCount)._++;
    if (__privateGet(this, _mountCount) !== 1) return;
    __privateSet(this, _unsubscribeFocus, focusManager.subscribe(async (focused) => {
      if (focused) {
        await this.resumePausedMutations();
        __privateGet(this, _queryCache).onFocus();
      }
    }));
    __privateSet(this, _unsubscribeOnline, onlineManager.subscribe(async (online) => {
      if (online) {
        await this.resumePausedMutations();
        __privateGet(this, _queryCache).onOnline();
      }
    }));
  }
  /**
  * The inverse of {@link QueryClient#mount} — called by a framework adapter's
  * `QueryClientProvider`-equivalent when it unmounts. Only tears down the focus/online
  * listeners once the mount count returns to `0`.
  */
  unmount() {
    var _a18, _b;
    __privateWrapper(this, _mountCount)._--;
    if (__privateGet(this, _mountCount) !== 0) return;
    (_a18 = __privateGet(this, _unsubscribeFocus)) == null ? void 0 : _a18.call(this);
    __privateSet(this, _unsubscribeFocus, void 0);
    (_b = __privateGet(this, _unsubscribeOnline)) == null ? void 0 : _b.call(this);
    __privateSet(this, _unsubscribeOnline, void 0);
  }
  /**
  * Returns the number of queries in the cache that are currently fetching, optionally
  * matching a set of filters. This includes background-fetching, loading new pages, and
  * loading more infinite query results.
  * @param filters - Narrows down which fetching queries are counted. Without filters, every
  * fetching query is counted.
  * @returns The number of matching queries whose `fetchStatus` is `'fetching'`.
  * @example
  * ```ts
  * if (queryClient.isFetching()) {
  *   console.log('At least one query is fetching!')
  * }
  * ```
  */
  isFetching(filters) {
    return __privateGet(this, _queryCache).findAll({
      ...filters,
      fetchStatus: "fetching"
    }).length;
  }
  /**
  * Returns the number of mutations in the cache that are currently pending, optionally
  * matching a set of filters.
  * @param filters - Narrows down which pending mutations are counted. Without filters, every
  * pending mutation is counted.
  * @returns The number of matching mutations whose `status` is `'pending'`.
  * @example
  * ```ts
  * if (queryClient.isMutating()) {
  *   console.log('At least one mutation is pending!')
  * }
  * ```
  */
  isMutating(filters) {
    return __privateGet(this, _mutationCache2).findAll({
      ...filters,
      status: "pending"
    }).length;
  }
  /**
  * Imperative (non-reactive) way to retrieve data for a QueryKey.
  * Should only be used in callbacks or functions where reading the latest data is necessary, e.g. for optimistic updates.
  *
  * Hint: Do not use this function inside a component, because it won't receive updates.
  * Use `useQuery` to create a `QueryObserver` that subscribes to changes.
  * @param queryKey - The query key of the query to read.
  * @returns The cached data for the query, or `undefined` if no query with this key has been observed yet.
  * @see {@link QueryClient#getQueriesData}
  */
  getQueryData(queryKey) {
    const options = this.defaultQueryOptions({ queryKey });
    return __privateGet(this, _queryCache).get(options.queryHash)?.state.data;
  }
  /**
  * Returns the cached data of a query, or fetches it if there is none. With `revalidateIfStale`,
  * stale cached data is also refetched in the background.
  * @param options - The query options. If the query has no cached data yet, it is fetched with
  * these options.
  * @returns A promise that resolves to the cached data, or to the fetched data if nothing was
  * cached yet.
  * @deprecated Use queryClient.query({ ...options, staleTime: 'static' }) instead. This method will be removed in the next major version.
  */
  ensureQueryData(options) {
    const defaultedOptions = this.defaultQueryOptions(options);
    const query = __privateGet(this, _queryCache).build(this, defaultedOptions);
    const cachedData = query.state.data;
    if (cachedData === void 0) return this.fetchQuery(options);
    if (options.revalidateIfStale && query.isStaleByTime(resolveQueryValue(defaultedOptions.staleTime, query))) this.prefetchQuery(defaultedOptions);
    return Promise.resolve(cachedData);
  }
  /**
  * Imperative (non-reactive) way to retrieve the cached data of multiple queries at once.
  * Only queries matching the given filters are returned; if none match, an empty array is
  * returned.
  *
  * Because the matched queries can hold data of different shapes (e.g. a broad filter can match
  * queries with unrelated data types), the `TQueryFnData` generic defaults to `unknown` rather
  * than being inferred. Passing a more specific type is a convenience for call sites that know
  * every matched query holds the same shape — it is not checked against the actual cache
  * contents.
  * @param filters - The filters that select which queries to read.
  * @returns An array of query key and data pairs. The data is `undefined` for a query with no cached data.
  * @see {@link QueryClient#getQueryData}
  * @example
  * ```ts
  * const data = queryClient.getQueriesData({ queryKey: ['posts'] })
  * ```
  */
  getQueriesData(filters) {
    return __privateGet(this, _queryCache).findAll(filters).map(({ queryKey, state }) => {
      return [queryKey, state.data];
    });
  }
  /**
  * Synchronous way to immediately update a query's cached data. If the updater (or the value
  * passed) resolves to `undefined`, the cache is left untouched and no query is created;
  * otherwise, if the query does not exist yet, it will be created. To update multiple queries
  * at once by partially matching query keys, use {@link QueryClient#setQueriesData} instead.
  *
  * Updates must be performed immutably: do not mutate `oldData`, or data previously retrieved
  * via {@link QueryClient#getQueryData}, in place.
  * @param queryKey - The query key to set data for.
  * @param updater - Either the new data, or a function that receives the current data (which
  * may be `undefined`) and returns the new data.
  * @param options - Set `updatedAt` to override the timestamp the written data is recorded with.
  * @returns The data that was written, or `undefined` if the updater returned `undefined` — in that case
  * the write is skipped and the cache is left unchanged.
  * @example
  * ```ts
  * queryClient.setQueryData(['posts'], newPosts)
  *
  * // Or, using an updater function that receives the current data:
  * queryClient.setQueryData(['posts'], (oldPosts) => [...oldPosts, newPost])
  * ```
  */
  setQueryData(queryKey, updater, options) {
    const defaultedOptions = this.defaultQueryOptions({ queryKey });
    const prevData = __privateGet(this, _queryCache).get(defaultedOptions.queryHash)?.state.data;
    const data = functionalUpdate(updater, prevData);
    if (data === void 0) return;
    return __privateGet(this, _queryCache).build(this, defaultedOptions).setData(data, {
      ...options,
      manual: true
    });
  }
  /**
  * Synchronous way to immediately update the cached data of multiple queries at once, using
  * filters or partial query key matching. Only queries that already exist and match the given
  * filters are updated; no new cache entries are created. Internally this calls
  * {@link QueryClient#setQueryData} for each matching query.
  * @param filters - The filters that select which existing queries to update.
  * @param updater - Either the new data, or a function that receives each matched query's current
  * data (which may be `undefined`) and returns the new data.
  * @param options - Set `updatedAt` to override the timestamp the written data is recorded with.
  * @returns One `[queryKey, data]` tuple per matched query, in the same shape and with the same
  * `undefined` case as {@link QueryClient#setQueryData}.
  * @example
  * ```ts
  * queryClient.setQueriesData({ queryKey: ['posts'] }, (oldPosts) =>
  *   oldPosts ? oldPosts.filter((post) => post.id !== deletedId) : oldPosts,
  * )
  * ```
  */
  setQueriesData(filters, updater, options) {
    return notifyManager.batch(() => __privateGet(this, _queryCache).findAll(filters).map(({ queryKey }) => [queryKey, this.setQueryData(queryKey, updater, options)]));
  }
  /**
  * Imperative (non-reactive) way to retrieve an existing query's state. If the query does not
  * exist, `undefined` is returned.
  * @param queryKey - The query key of the query to read.
  * @returns The query's state, or `undefined` if no query with this key exists.
  * @example
  * ```ts
  * const state = queryClient.getQueryState(['posts'])
  * console.log(state?.dataUpdatedAt)
  * ```
  */
  getQueryState(queryKey) {
    const options = this.defaultQueryOptions({ queryKey });
    return __privateGet(this, _queryCache).get(options.queryHash)?.state;
  }
  /**
  * Removes queries from the cache that match the given filters. Unlike
  * {@link QueryClient#invalidateQueries} or {@link QueryClient#refetchQueries}, this removes
  * matching queries from the cache instead of refetching them. Without filters, every query in
  * the cache is removed.
  * @param filters - The filters that select which queries to remove. Without filters, every query
  * is removed.
  * @example
  * ```ts
  * queryClient.removeQueries({ queryKey: ['posts'], exact: true })
  * ```
  */
  removeQueries(filters) {
    const queryCache = __privateGet(this, _queryCache);
    notifyManager.batch(() => {
      queryCache.findAll(filters).forEach((query) => {
        queryCache.remove(query);
      });
    });
  }
  /**
  * Resets queries matching the given filters back to their initial state (e.g. any
  * `initialData`), notifying subscribers rather than removing them. Active queries among the
  * matched set are then refetched, and the returned promise resolves once that refetch settles.
  * @param filters - The filters that select which queries to reset. Without filters, every query
  * is reset.
  * @param options - Passed to the refetch of the active matched queries, e.g. `cancelRefetch` and
  * `throwOnError`.
  * @returns A promise that resolves once the refetch of the active matched queries settles.
  * @example
  * ```ts
  * await queryClient.resetQueries({ queryKey: ['posts'], exact: true })
  * ```
  */
  resetQueries(filters, options) {
    const queryCache = __privateGet(this, _queryCache);
    return notifyManager.batch(() => {
      const matched = queryCache.findAll(filters);
      const queriesToRefetch = new Set(matched);
      matched.forEach((query) => {
        query.reset();
      });
      return this.refetchQueries({
        type: "active",
        predicate: (query) => queriesToRefetch.has(query)
      }, options);
    });
  }
  /**
  * Cancels outgoing fetches for queries matching the given filters. Most useful when performing
  * optimistic updates, since any outgoing refetch that resolves afterwards would otherwise
  * overwrite the optimistic update. By default (`revert: true`), a cancelled query's data is
  * reverted to its state before the outgoing fetch started.
  *
  * The returned promise never rejects, even if individual cancellations fail.
  * @param filters - The filters that select which queries to cancel. Without filters, every query
  * is cancelled.
  * @param cancelOptions - Passed to each matched query's cancellation. `revert` defaults to
  * `true`.
  * @returns A promise that resolves once every cancellation has settled.
  * @example
  * ```ts
  * await queryClient.cancelQueries({ queryKey: ['posts'], exact: true })
  * ```
  */
  cancelQueries(filters, cancelOptions = {}) {
    const defaultedCancelOptions = {
      revert: true,
      ...cancelOptions
    };
    const promises = notifyManager.batch(() => __privateGet(this, _queryCache).findAll(filters).map((query) => query.cancel(defaultedCancelOptions)));
    return Promise.all(promises).then(noop).catch(noop);
  }
  /**
  * Marks queries matching the given filters as invalidated. Unlike
  * {@link QueryClient#removeQueries}, invalidated queries stay in the cache.
  *
  * Unless `filters.refetchType` is `'none'`, matching queries are then refetched via
  * {@link QueryClient#refetchQueries}, using `filters.refetchType` if set, otherwise
  * `filters.type`, otherwise `'active'`.
  * @param filters - The filters that select which queries to invalidate, plus `refetchType` to
  * control which of them to refetch afterwards. Without filters, every query is invalidated.
  * @param options - Passed to {@link QueryClient#refetchQueries}, e.g. `cancelRefetch` and
  * `throwOnError`.
  * @returns A promise that resolves once the refetch settles, or immediately if `refetchType` is
  * `'none'`.
  * @example
  * ```ts
  * await queryClient.invalidateQueries({ queryKey: ['posts'], refetchType: 'active' })
  * ```
  */
  invalidateQueries(filters, options = {}) {
    return notifyManager.batch(() => {
      __privateGet(this, _queryCache).findAll(filters).forEach((query) => {
        query.invalidate();
      });
      if (filters?.refetchType === "none") return Promise.resolve();
      return this.refetchQueries({
        ...filters,
        type: filters?.refetchType ?? filters?.type ?? "active"
      }, options);
    });
  }
  /**
  * Refetches queries matching the given filters, regardless of whether they are stale. Without
  * filters, every query in the cache is refetched. Queries that are disabled, or static (only
  * have observers with a static `staleTime`), are never refetched.
  *
  * By default (`cancelRefetch: true`), a currently running fetch is cancelled before the new
  * one starts. The returned promise does not reject on individual query failures unless
  * `throwOnError` is `true`.
  *
  * Initially paused fetches do not delay the returned promise. Their later errors are handled
  * even when `throwOnError` is `true`.
  * @param filters - The filters that select which queries to refetch. Without filters, every query
  * in the cache is included.
  * @param options - Set `cancelRefetch` to `false` to keep a running fetch instead of cancelling
  * it, and `throwOnError` to `true` to reject when a refetch that was not initially paused fails.
  * @returns A promise that resolves once all matching refetches that were not initially paused
  * have settled.
  * @example
  * ```ts
  * // refetch all active queries partially matching a query key:
  * await queryClient.refetchQueries({ queryKey: ['posts'], type: 'active' })
  * ```
  */
  refetchQueries(filters, options = {}) {
    const fetchOptions = {
      ...options,
      cancelRefetch: options.cancelRefetch ?? true
    };
    const promises = notifyManager.batch(() => __privateGet(this, _queryCache).findAll(filters).filter((query) => !query.isDisabled() && !query.isStatic()).map((query) => {
      let promise = query.fetch(void 0, fetchOptions);
      const isPaused = query.state.fetchStatus === "paused";
      if (!fetchOptions.throwOnError || isPaused) promise = promise.catch(noop);
      return isPaused ? Promise.resolve() : promise;
    }));
    return Promise.all(promises).then(noop);
  }
  /**
  * Asynchronous method to fetch and cache a query, resolving with the data or throwing with
  * the error.
  *
  * If the query already exists in the cache and its data is not stale (per the given
  * `staleTime`), the cached data is returned without fetching. Otherwise, the query is fetched
  * and the promise resolves once the fetch settles. If a `select` function is provided, it is
  * applied to the data in both cases (cached or freshly fetched) before it is returned.
  *
  * Unlike a reactive observer, retries are disabled by default here (`retry: false`) unless
  * explicitly configured, since there is no component to catch a thrown error and retry through
  * re-render.
  *
  * The accepted options are `QueryObserverOptions` minus the fields that only make sense for a
  * reactive observer — `enabled`, `refetchInterval`, `refetchIntervalInBackground`,
  * `refetchOnWindowFocus`, `refetchOnReconnect`, `refetchOnMount`, `retryOnMount`,
  * `notifyOnChangeProps`, `throwOnError`, `suspense`, and `placeholderData` are not part of this
  * method's options.
  *
  * This method replaces the deprecated `fetchQuery`, and — combined with
  * `{ staleTime: 'static' }` — the deprecated `ensureQueryData`.
  * @param options - The query options, including the `queryKey` and the `queryFn` used if the
  * query needs to fetch.
  * @returns A promise that resolves to the data, or to the result of `select` if provided. It
  * rejects with the error from the fetch or from `select`.
  * @example
  * ```ts
  * try {
  *   const data = await queryClient.query({ queryKey, queryFn, staleTime: 10000 })
  * } catch (error) {
  *   console.log(error)
  * }
  * ```
  */
  async query(options) {
    const defaultedOptions = this.defaultQueryOptions(options);
    if (defaultedOptions.retry === void 0) defaultedOptions.retry = false;
    const query = __privateGet(this, _queryCache).build(this, defaultedOptions);
    const queryData = query.isStaleByTime(resolveQueryValue(defaultedOptions.staleTime, query)) ? await query.fetch(defaultedOptions) : query.state.data;
    const select2 = defaultedOptions.select;
    if (select2) return select2(queryData);
    return queryData;
  }
  /**
  * Fetches and caches a query, or returns its cached data if it isn't stale. Unlike in observers,
  * the fetch isn't retried unless `retry` is set.
  * @param options - The query options, including the `queryKey` and the `queryFn` used if the
  * query needs to fetch.
  * @returns A promise that resolves to the cached or fetched data, or rejects with the fetch
  * error.
  * @deprecated Use queryClient.query(options) instead. This method will be removed in the next major version.
  */
  fetchQuery(options) {
    const defaultedOptions = this.defaultQueryOptions(options);
    if (defaultedOptions.retry === void 0) defaultedOptions.retry = false;
    const query = __privateGet(this, _queryCache).build(this, defaultedOptions);
    return query.isStaleByTime(resolveQueryValue(defaultedOptions.staleTime, query)) ? query.fetch(defaultedOptions) : Promise.resolve(query.state.data);
  }
  /**
  * Fetches and caches a query like {@link QueryClient#fetchQuery}, but ignores the result and any
  * error.
  * @param options - The query options, including the `queryKey` and the `queryFn` used if the
  * query needs to fetch.
  * @returns A promise that resolves once the fetch settles. It never rejects.
  * @deprecated Use queryClient.query(options) instead. You can swallow errors with `.catch(noop)`. This method will be removed in the next major version.
  */
  prefetchQuery(options) {
    return this.fetchQuery(options).then(noop).catch(noop);
  }
  /**
  * Asynchronous method to fetch and cache an infinite query, resolving with an
  * {@link InfiniteData} object or throwing with the error.
  *
  * Requires `initialPageParam` and `getNextPageParam`. Use `pages` to specify how many
  * pages to fetch. If you omit `pages`, the client fetches up to the number of cached
  * pages, or one page if the cache has no pages.
  *
  * This method replaces the deprecated `fetchInfiniteQuery`, and — combined with
  * `{ staleTime: 'static' }` — the deprecated `ensureInfiniteQueryData`.
  * @param options - The query to fetch and the options that control which pages to fetch.
  * @returns A promise that resolves to the {@link InfiniteData}, or to the result of `select` if
  * provided. It rejects with the error from the fetch or from `select`.
  * @example
  * ```ts
  * try {
  *   const data = await queryClient.infiniteQuery({
  *     queryKey,
  *     queryFn,
  *     initialPageParam: 0,
  *     getNextPageParam: (lastPage) => lastPage.nextCursor,
  *   })
  *   console.log(data.pages)
  * } catch (error) {
  *   console.log(error)
  * }
  * ```
  */
  infiniteQuery(options) {
    options._type = "infinite";
    return this.query(options);
  }
  /**
  * Fetches and caches an infinite query, or returns its cached data if it isn't stale.
  * @param options - The infinite query options, including `initialPageParam` and `getNextPageParam`.
  * @returns A promise that resolves to the cached or fetched {@link InfiniteData}, or rejects with
  * the fetch error.
  * @deprecated Use queryClient.infiniteQuery(options) instead. This method will be removed in the next major version.
  */
  fetchInfiniteQuery(options) {
    options._type = "infinite";
    return this.fetchQuery(options);
  }
  /**
  * Fetches and caches an infinite query like {@link QueryClient#fetchInfiniteQuery}, but ignores
  * the result and any error.
  * @param options - The infinite query options, including `initialPageParam` and `getNextPageParam`.
  * @returns A promise that resolves once the fetch settles. It never rejects.
  * @deprecated Use queryClient.infiniteQuery(options) instead. You can swallow errors with `.catch(noop)`. This method will be removed in the next major version.
  */
  prefetchInfiniteQuery(options) {
    return this.fetchInfiniteQuery(options).then(noop).catch(noop);
  }
  /**
  * Returns the cached data of an infinite query, or fetches it if there is none. With
  * `revalidateIfStale`, stale cached data is also refetched in the background.
  * @param options - The infinite query options, including `initialPageParam` and `getNextPageParam`.
  * @returns A promise that resolves to the cached {@link InfiniteData}, or to the fetched data if
  * nothing was cached yet.
  * @deprecated Use queryClient.infiniteQuery({ ...options, staleTime: 'static' }) instead. This method will be removed in the next major version.
  */
  ensureInfiniteQueryData(options) {
    options._type = "infinite";
    return this.ensureQueryData(options);
  }
  /**
  * Resumes mutations that were paused because there was no network connection. Does nothing
  * (resolving immediately) if the client is currently offline.
  * @returns A promise that resolves once the resumed mutations have settled.
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * await queryClient.resumePausedMutations()
  * ```
  */
  resumePausedMutations() {
    if (onlineManager.isOnline()) return __privateGet(this, _mutationCache2).resumePausedMutations();
    return Promise.resolve();
  }
  /**
  * Returns the query cache this client is connected to.
  * @returns The {@link QueryCache} instance.
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * const queryCache = queryClient.getQueryCache()
  * const queries = queryCache.findAll({ queryKey: ['posts'] })
  * ```
  */
  getQueryCache() {
    return __privateGet(this, _queryCache);
  }
  /**
  * Returns the mutation cache this client is connected to.
  * @returns The {@link MutationCache} instance.
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * const mutationCache = queryClient.getMutationCache()
  * const mutations = mutationCache.findAll({ status: 'pending' })
  * ```
  */
  getMutationCache() {
    return __privateGet(this, _mutationCache2);
  }
  /**
  * Returns the default options that were set when creating the client, or via
  * {@link QueryClient#setDefaultOptions}.
  * @returns The client's current default options.
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * const defaultOptions = queryClient.getDefaultOptions()
  * ```
  */
  getDefaultOptions() {
    return __privateGet(this, _defaultOptions2);
  }
  /**
  * Dynamically sets the default options for this client, overwriting any previously defined
  * default options.
  * @param options - The new default options for queries and mutations.
  * @see {@link QueryClient#getDefaultOptions}
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * queryClient.setDefaultOptions({
  *   queries: {
  *     staleTime: Infinity,
  *   },
  * })
  * ```
  */
  setDefaultOptions(options) {
    __privateSet(this, _defaultOptions2, options);
  }
  /**
  * Sets default options for queries whose query key partially matches the given `queryKey`.
  *
  * If several registered query defaults match a given query key, they are merged together in
  * registration order by {@link QueryClient#getQueryDefaults}, so register defaults from the
  * most generic key to the least generic one — more specific defaults should be registered
  * after more generic ones so they take precedence.
  * @param queryKey - The query key that query keys are partially matched against.
  * @param options - The default options applied to matching queries.
  * @example
  * ```ts
  * queryClient.setQueryDefaults(['posts'], { queryFn: fetchPosts })
  *
  * await queryClient.query({ queryKey: ['posts'] })
  * ```
  */
  setQueryDefaults(queryKey, options) {
    __privateGet(this, _queryDefaults).set(hashKey(queryKey), {
      queryKey,
      defaultOptions: options
    });
  }
  /**
  * Returns the default options registered for queries whose query key partially matches the
  * given `queryKey`, via {@link QueryClient#setQueryDefaults}. If multiple registered defaults
  * match, they are merged together in registration order.
  * @param queryKey - The query key to look up registered defaults for.
  * @returns The merged default options of every registration that matches, or an empty object if
  * none match.
  * @example
  * ```ts
  * const defaultOptions = queryClient.getQueryDefaults(['posts'])
  * ```
  */
  getQueryDefaults(queryKey) {
    const defaults = [...__privateGet(this, _queryDefaults).values()];
    const result = {};
    defaults.forEach((queryDefault) => {
      if (partialMatchKey(queryKey, queryDefault.queryKey)) Object.assign(result, queryDefault.defaultOptions);
    });
    return result;
  }
  /**
  * Sets default options for mutations whose mutation key partially matches the given
  * `mutationKey`. As with {@link QueryClient#setQueryDefaults}, the order of registration
  * matters when several registered defaults match the same mutation key.
  * @param mutationKey - The mutation key that mutation keys are partially matched against.
  * @param options - The default options applied to matching mutations.
  * @see {@link QueryClient#getMutationDefaults}
  * @example
  * ```ts
  * queryClient.setMutationDefaults(['addPost'], { mutationFn: addPost })
  * ```
  */
  setMutationDefaults(mutationKey, options) {
    __privateGet(this, _mutationDefaults).set(hashKey(mutationKey), {
      mutationKey,
      defaultOptions: options
    });
  }
  /**
  * Returns the default options registered for mutations whose mutation key partially matches
  * the given `mutationKey`, via {@link QueryClient#setMutationDefaults}. If multiple registered
  * defaults match, they are merged together in registration order.
  * @param mutationKey - The mutation key to look up registered defaults for.
  * @returns The merged default options of every registration that matches, or an empty object if
  * none match.
  * @example
  * ```ts
  * const defaultOptions = queryClient.getMutationDefaults(['addPost'])
  * ```
  */
  getMutationDefaults(mutationKey) {
    const defaults = [...__privateGet(this, _mutationDefaults).values()];
    const result = {};
    defaults.forEach((queryDefault) => {
      if (partialMatchKey(mutationKey, queryDefault.mutationKey)) Object.assign(result, queryDefault.defaultOptions);
    });
    return result;
  }
  /**
  * Called by framework adapters (e.g. inside `useQuery`) to resolve the options passed by the
  * caller into their final, defaulted form: merging the client's own `defaultOptions.queries`,
  * then `queryClient.setQueryDefaults` for the given `queryKey`, then the caller's options on
  * top. A no-op if the options are already defaulted (`_defaulted: true`).
  * @param options - The query options passed by the caller.
  * @returns The defaulted options, with `queryHash` and dependent defaults (e.g.
  * `refetchOnReconnect`) filled in.
  */
  defaultQueryOptions(options) {
    if (options._defaulted) return options;
    const defaultedOptions = {
      ...__privateGet(this, _defaultOptions2).queries,
      ...this.getQueryDefaults(options.queryKey),
      ...options,
      _defaulted: true
    };
    if (!defaultedOptions.queryHash) defaultedOptions.queryHash = hashQueryKeyByOptions(defaultedOptions.queryKey, defaultedOptions);
    if (defaultedOptions.refetchOnReconnect === void 0) defaultedOptions.refetchOnReconnect = defaultedOptions.networkMode !== "always";
    if (defaultedOptions.throwOnError === void 0) defaultedOptions.throwOnError = !!defaultedOptions.suspense;
    if (!defaultedOptions.networkMode && defaultedOptions.persister) defaultedOptions.networkMode = "offlineFirst";
    if (defaultedOptions.queryFn === skipToken) defaultedOptions.enabled = false;
    return defaultedOptions;
  }
  /**
  * The mutation counterpart of {@link QueryClient#defaultQueryOptions}. Called by framework
  * adapters (e.g. inside `useMutation`) to merge the client's `defaultOptions.mutations`, then
  * `queryClient.setMutationDefaults` for the given `mutationKey`, then the caller's options on
  * top. A no-op if the options are already defaulted (`_defaulted: true`).
  * @param options - The mutation options passed by the caller.
  * @returns The defaulted options.
  */
  defaultMutationOptions(options) {
    if (options?._defaulted) return options;
    return {
      ...__privateGet(this, _defaultOptions2).mutations,
      ...options?.mutationKey && this.getMutationDefaults(options.mutationKey),
      ...options,
      _defaulted: true
    };
  }
  /**
  * Clears both the query cache and the mutation cache this client is connected to.
  * This clears their garbage collection timers and cancels in-flight query fetches.
  * Running mutations continue to execute.
  * @example
  * ```ts
  * import { QueryClient } from '@tanstack/query-core'
  *
  * const queryClient = new QueryClient()
  * queryClient.clear()
  * ```
  */
  clear() {
    __privateGet(this, _queryCache).clear();
    __privateGet(this, _mutationCache2).clear();
  }
}, _queryCache = new WeakMap(), _mutationCache2 = new WeakMap(), _defaultOptions2 = new WeakMap(), _queryDefaults = new WeakMap(), _mutationDefaults = new WeakMap(), _mountCount = new WeakMap(), _unsubscribeFocus = new WeakMap(), _unsubscribeOnline = new WeakMap(), _a9);

// node_modules/@tanstack/query-core/build/modern/queryObserver.js
var _client3, _currentQuery, _currentQueryInitialState, _currentResult, _currentResultOptions, _selectError, _selectFn, _selectInput, _selectResult, _lastQueryWithDefinedData, _staleTimeoutId, _refetchIntervalId, _currentRefetchInterval, _trackedProps, _QueryObserver_instances, executeFetch_fn, shouldScheduleTimer_fn, updateStaleTimeout_fn, computeRefetchInterval_fn, updateRefetchInterval_fn, updateTimers_fn, clearStaleTimeout_fn, clearRefetchInterval_fn, updateQuery_fn, _a10;
var QueryObserver = (_a10 = class extends Subscribable {
  constructor(client, options) {
    super();
    __privateAdd(this, _QueryObserver_instances);
    __privateAdd(this, _client3);
    __privateAdd(this, _currentQuery);
    __privateAdd(this, _currentQueryInitialState);
    __privateAdd(this, _currentResult);
    __privateAdd(this, _currentResultOptions);
    __privateAdd(this, _selectError);
    __privateAdd(this, _selectFn);
    __privateAdd(this, _selectInput);
    __privateAdd(this, _selectResult);
    __privateAdd(this, _lastQueryWithDefinedData);
    __privateAdd(this, _staleTimeoutId);
    __privateAdd(this, _refetchIntervalId);
    __privateAdd(this, _currentRefetchInterval);
    __privateAdd(this, _trackedProps, /* @__PURE__ */ new Set());
    this.options = options;
    __privateSet(this, _client3, client);
    __privateSet(this, _selectError, null);
    this.bindMethods();
    this.setOptions(options);
  }
  /**
  * Binds the methods of the result (`refetch`) to the observer, so they keep working when destructured
  * from it. Subclasses override it to bind their own result methods as well.
  */
  bindMethods() {
    this.refetch = this.refetch.bind(this);
  }
  onSubscribe() {
    if (this.listeners.size === 1) {
      __privateGet(this, _currentQuery).addObserver(this);
      if (shouldFetchOnMount(__privateGet(this, _currentQuery), this.options)) __privateMethod(this, _QueryObserver_instances, executeFetch_fn).call(this);
      else this.updateResult();
      __privateMethod(this, _QueryObserver_instances, updateTimers_fn).call(this);
    }
  }
  onUnsubscribe() {
    if (!this.hasListeners()) this.destroy();
  }
  /**
  * Returns whether the observed query is currently stale and configured
  * (via the `refetchOnReconnect` option) to refetch when the network
  * reconnects.
  * @returns `true` if the observer should refetch the query on reconnect.
  */
  shouldFetchOnReconnect() {
    return shouldFetchOn(__privateGet(this, _currentQuery), this.options, this.options.refetchOnReconnect);
  }
  /**
  * Returns whether the observed query is currently stale and configured
  * (via the `refetchOnWindowFocus` option) to refetch when the window
  * regains focus.
  * @returns `true` if the observer should refetch the query on window focus.
  */
  shouldFetchOnWindowFocus() {
    return shouldFetchOn(__privateGet(this, _currentQuery), this.options, this.options.refetchOnWindowFocus);
  }
  /**
  * Stops observing the current query: clears all listeners, cancels the
  * stale and refetch-interval timers, and removes this observer from the
  * query it was observing.
  */
  destroy() {
    this.listeners = /* @__PURE__ */ new Set();
    __privateMethod(this, _QueryObserver_instances, clearStaleTimeout_fn).call(this);
    __privateMethod(this, _QueryObserver_instances, clearRefetchInterval_fn).call(this);
    __privateGet(this, _currentQuery).removeObserver(this);
  }
  /**
  * Updates the observer's options. This will re-resolve the query being
  * observed (switching to a different query if the `queryKey` changed),
  * trigger a fetch if the new options require one and the observer has
  * subscribers, recompute the current result, and reschedule the stale and
  * refetch-interval timers as needed.
  * @param options - The new observer options. They are defaulted with {@link
  * QueryClient#defaultQueryOptions} before being applied.
  * @throws {Error} If `enabled` is neither a boolean nor a function.
  * @example
  * ```ts
  * observer.setOptions({ queryKey: ['posts', 1], queryFn: () => fetchPost(1) })
  * // later: switch to a different query, reusing the same observer
  * observer.setOptions({ queryKey: ['posts', 2], queryFn: () => fetchPost(2) })
  * ```
  */
  setOptions(options) {
    const prevOptions = this.options;
    const prevQuery = __privateGet(this, _currentQuery);
    this.options = __privateGet(this, _client3).defaultQueryOptions(options);
    if (this.options.enabled !== void 0 && typeof this.options.enabled !== "boolean" && typeof this.options.enabled !== "function" && typeof resolveQueryValue(this.options.enabled, __privateGet(this, _currentQuery)) !== "boolean") throw new Error("Expected enabled to be a boolean or a callback that returns a boolean");
    __privateMethod(this, _QueryObserver_instances, updateQuery_fn).call(this);
    __privateGet(this, _currentQuery).setOptions(this.options);
    if (prevOptions._defaulted && !shallowEqualObjects(this.options, prevOptions)) __privateGet(this, _client3).getQueryCache().notify({
      type: "observerOptionsUpdated",
      query: __privateGet(this, _currentQuery),
      observer: this
    });
    const mounted = this.hasListeners();
    if (mounted && shouldFetchOptionally(__privateGet(this, _currentQuery), prevQuery, this.options, prevOptions)) __privateMethod(this, _QueryObserver_instances, executeFetch_fn).call(this);
    this.updateResult();
    if (mounted && (__privateGet(this, _currentQuery) !== prevQuery || resolveQueryValue(this.options.enabled, __privateGet(this, _currentQuery)) !== resolveQueryValue(prevOptions.enabled, __privateGet(this, _currentQuery)) || resolveQueryValue(this.options.staleTime, __privateGet(this, _currentQuery)) !== resolveQueryValue(prevOptions.staleTime, __privateGet(this, _currentQuery)))) __privateMethod(this, _QueryObserver_instances, updateStaleTimeout_fn).call(this);
    const nextRefetchInterval = __privateMethod(this, _QueryObserver_instances, computeRefetchInterval_fn).call(this);
    if (mounted && (__privateGet(this, _currentQuery) !== prevQuery || resolveQueryValue(this.options.enabled, __privateGet(this, _currentQuery)) !== resolveQueryValue(prevOptions.enabled, __privateGet(this, _currentQuery)) || nextRefetchInterval !== __privateGet(this, _currentRefetchInterval))) __privateMethod(this, _QueryObserver_instances, updateRefetchInterval_fn).call(this, nextRefetchInterval);
  }
  /**
  * Computes the result the observer would produce for the given (already-defaulted) options
  * right now, building the underlying `Query` if it doesn't exist yet, without waiting for a
  * subscription callback. Called by framework adapters on every render (e.g. `useQuery`) so the
  * returned value is available synchronously, ahead of `setOptions` triggering an actual fetch.
  * @param options - The defaulted observer options to compute the result for.
  * @returns The result for the given options.
  */
  getOptimisticResult(options) {
    const query = __privateGet(this, _client3).getQueryCache().build(__privateGet(this, _client3), options);
    const result = this.createResult(query, options);
    if (!shallowEqualObjects(this.getCurrentResult(), result)) {
      __privateSet(this, _currentResult, result);
      __privateSet(this, _currentResultOptions, options);
    }
    return result;
  }
  /**
  * Returns the most recently computed `QueryObserverResult` for the
  * observed query. This is a point-in-time read; to be notified of updates
  * as they happen, subscribe to the observer instead (its inherited
  * `subscribe` method).
  * @returns The observer's latest result.
  * @example
  * ```ts
  * const result = observer.getCurrentResult()
  * console.log(result.status, result.data)
  * ```
  */
  getCurrentResult() {
    return __privateGet(this, _currentResult);
  }
  /**
  * Wraps a `QueryObserverResult` in a `Proxy` that records which properties are read, via
  * {@link QueryObserver#trackProp} (and an optional `onPropTracked` callback). Used by framework
  * adapters when `notifyOnChangeProps` is not set, to implement its default "only re-render on
  * properties you actually read" behavior.
  * @param result - The result to wrap.
  * @param onPropTracked - Called with the name of each property that is read.
  * @returns A proxy of `result` that tracks property reads.
  */
  trackResult(result, onPropTracked) {
    return new Proxy(result, { get: (target, key) => {
      this.trackProp(key);
      onPropTracked?.(key);
      return Reflect.get(target, key);
    } });
  }
  /**
  * Records that the given `QueryObserverResult` property was read, so a subsequent update only
  * notifies this observer if a tracked property actually changed. Normally called indirectly via
  * {@link QueryObserver#trackResult}'s proxy; exposed directly for adapters that track property
  * access themselves (e.g. through their own reactivity system) instead of via the proxy.
  * @param key - The name of the property that was read.
  */
  trackProp(key) {
    __privateGet(this, _trackedProps).add(key);
  }
  /**
  * Returns the `Query` instance this observer is currently observing.
  * @returns The observed query.
  */
  getCurrentQuery() {
    return __privateGet(this, _currentQuery);
  }
  /**
  * Refetches the observed query and returns a promise that resolves with
  * the resulting `QueryObserverResult`.
  * @param options - Set `cancelRefetch` to `false` to keep a running fetch instead of cancelling
  * it, and `throwOnError` to `true` to reject when the refetch fails.
  * @returns A promise that resolves with the result after the refetch.
  * @example
  * ```ts
  * const result = await observer.refetch({ cancelRefetch: false })
  * console.log(result.data)
  * ```
  */
  refetch({ ...options } = {}) {
    return this.fetch({ ...options });
  }
  /**
  * Fetches a query defined by the given options without affecting this
  * observer's own tracked query or result, and returns a promise that
  * resolves with the `QueryObserverResult` for that fetch. This is useful
  * for prefetching data that another observer (e.g. a query about to be
  * navigated to) will need, ahead of time.
  * @param options - The observer options of the query to fetch.
  * @returns A promise that resolves with the result for the fetched query.
  * @example
  * ```ts
  * const result = await observer.fetchOptimistic({
  *   queryKey: ['posts', 2],
  *   queryFn: () => fetchPost(2),
  * })
  * console.log(result.data)
  * ```
  */
  fetchOptimistic(options) {
    const defaultedOptions = __privateGet(this, _client3).defaultQueryOptions(options);
    const query = __privateGet(this, _client3).getQueryCache().build(__privateGet(this, _client3), defaultedOptions);
    let unsubscribe = () => {
    };
    let resolveEarly;
    const cachePromise = new Promise((resolve) => {
      resolveEarly = resolve;
      unsubscribe = __privateGet(this, _client3).getQueryCache().subscribe((event) => {
        if (event.type === "updated" && event.query.queryHash === query.queryHash && query.state.data !== void 0) {
          unsubscribe();
          resolve(this.createResult(query, defaultedOptions));
        }
      });
    });
    return Promise.race([query.fetch(defaultedOptions).then(() => {
      const result = this.createResult(query, defaultedOptions);
      resolveEarly?.(result);
      return result;
    }).finally(() => {
      unsubscribe();
    }), cachePromise]);
  }
  /**
  * Fetches the observed query and updates the result once the fetch settles. Used by `refetch` and,
  * in `InfiniteQueryObserver`, to fetch more pages.
  * @param fetchOptions - Options for this fetch. `cancelRefetch` defaults to `true`.
  * @returns A promise that resolves with the updated result.
  */
  fetch(fetchOptions) {
    return __privateMethod(this, _QueryObserver_instances, executeFetch_fn).call(this, {
      ...fetchOptions,
      cancelRefetch: fetchOptions.cancelRefetch ?? true
    }).then(() => {
      this.updateResult();
      return __privateGet(this, _currentResult);
    });
  }
  /**
  * Computes the result for a query and options from the query's state, applying `select`,
  * `placeholderData`, and the derived flags. Subclasses override it to add their own fields.
  * @param query - The query to compute the result for.
  * @param options - The observer options to compute the result with.
  * @returns The computed result.
  */
  createResult(query, options) {
    const prevQuery = __privateGet(this, _currentQuery);
    const prevOptions = this.options;
    const prevResult = __privateGet(this, _currentResult);
    const prevResultOptions = __privateGet(this, _currentResultOptions);
    const queryInitialState = query !== prevQuery ? query.state : __privateGet(this, _currentQueryInitialState);
    const { state } = query;
    let newState = { ...state };
    let isPlaceholderData = false;
    let data;
    if (options._optimisticResults) {
      const mounted = this.hasListeners();
      const fetchOnMount = !mounted && shouldFetchOnMount(query, options);
      const fetchOptionally = mounted && shouldFetchOptionally(query, prevQuery, options, prevOptions);
      if (fetchOnMount || fetchOptionally) newState = {
        ...newState,
        ...fetchState(state.data, query.options)
      };
      if (options._optimisticResults === "isRestoring") newState.fetchStatus = "idle";
    }
    let { error, errorUpdatedAt, status } = newState;
    data = newState.data;
    let skipSelect = false;
    if (options.placeholderData !== void 0 && data === void 0 && status === "pending") {
      let placeholderData;
      const isMemoizedPlaceholder = prevResult?.isPlaceholderData && options.placeholderData === prevResultOptions?.placeholderData;
      if (isMemoizedPlaceholder) {
        placeholderData = prevResult.data;
        skipSelect = true;
      } else placeholderData = typeof options.placeholderData === "function" ? options.placeholderData(__privateGet(this, _lastQueryWithDefinedData)?.state.data, __privateGet(this, _lastQueryWithDefinedData)) : options.placeholderData;
      if (isMemoizedPlaceholder || placeholderData !== void 0) {
        status = "success";
        data = replaceData(options.select && !skipSelect ? __privateGet(this, _selectInput) : prevResult?.data, placeholderData, options);
        isPlaceholderData = true;
      }
    }
    if (options.select && data !== void 0 && !skipSelect) {
      if (data === __privateGet(this, _selectInput) && options.select === __privateGet(this, _selectFn)) data = __privateGet(this, _selectResult);
      else try {
        __privateSet(this, _selectFn, options.select);
        __privateSet(this, _selectInput, data);
        data = options.select(data);
        data = replaceData(prevResult?.data, data, options);
        __privateSet(this, _selectResult, data);
        __privateSet(this, _selectError, null);
      } catch (selectError) {
        __privateSet(this, _selectError, selectError);
      }
    } else if (data === void 0) {
      __privateSet(this, _selectInput, void 0);
      __privateSet(this, _selectError, null);
    }
    if (__privateGet(this, _selectError)) {
      error = __privateGet(this, _selectError);
      data = __privateGet(this, _selectResult);
      errorUpdatedAt = prevResult?.error === error ? prevResult.errorUpdatedAt : Date.now();
      status = "error";
      isPlaceholderData = false;
    }
    const isFetching = newState.fetchStatus === "fetching";
    const isPending = status === "pending";
    const isError = status === "error";
    const isLoading = isPending && isFetching;
    const hasData = data !== void 0;
    return {
      status,
      fetchStatus: newState.fetchStatus,
      isPending,
      isSuccess: status === "success",
      isError,
      isInitialLoading: isLoading,
      isLoading,
      data,
      dataUpdatedAt: newState.dataUpdatedAt,
      error,
      errorUpdatedAt,
      failureCount: newState.fetchFailureCount,
      failureReason: newState.fetchFailureReason,
      errorUpdateCount: newState.errorUpdateCount,
      isFetched: query.isFetched(),
      isFetchedAfterMount: newState.dataUpdateCount > queryInitialState.dataUpdateCount || newState.errorUpdateCount > queryInitialState.errorUpdateCount,
      isFetching,
      isRefetching: isFetching && !isPending,
      isLoadingError: isError && !hasData,
      isPaused: newState.fetchStatus === "paused",
      isPlaceholderData,
      isRefetchError: isError && hasData,
      isStale: isStale(query, options),
      refetch: this.refetch,
      isEnabled: resolveQueryValue(options.enabled, query) !== false
    };
  }
  /**
  * Recomputes and stores the current result from the current query/options, notifying listeners
  * if it changed. Framework adapters call this right after subscribing to make sure no query
  * update was missed in the gap between creating the observer and subscribing to it.
  */
  updateResult() {
    const prevResult = __privateGet(this, _currentResult);
    const nextResult = this.createResult(__privateGet(this, _currentQuery), this.options);
    __privateSet(this, _currentResultOptions, this.options);
    if (__privateGet(this, _currentQuery).state.data !== void 0) __privateSet(this, _lastQueryWithDefinedData, __privateGet(this, _currentQuery));
    if (shallowEqualObjects(nextResult, prevResult)) return;
    __privateSet(this, _currentResult, nextResult);
    const shouldNotifyListeners = () => {
      if (!prevResult) return true;
      const { notifyOnChangeProps } = this.options;
      const notifyOnChangePropsValue = typeof notifyOnChangeProps === "function" ? notifyOnChangeProps() : notifyOnChangeProps;
      if (notifyOnChangePropsValue === "all" || !notifyOnChangePropsValue && !__privateGet(this, _trackedProps).size) return true;
      if (this.options.throwOnError && __privateGet(this, _currentResult).error !== prevResult.error) return true;
      for (const key of notifyOnChangePropsValue ?? __privateGet(this, _trackedProps)) if (__privateGet(this, _currentResult)[key] !== prevResult[key]) return true;
      return false;
    };
    const notifyListeners = shouldNotifyListeners();
    notifyManager.batch(() => {
      if (notifyListeners) this.listeners.forEach((listener) => {
        listener(__privateGet(this, _currentResult));
      });
      __privateGet(this, _client3).getQueryCache().notify({
        query: __privateGet(this, _currentQuery),
        type: "observerResultsUpdated"
      });
    });
  }
  /**
  * Updates the observer's result when the observed query changes, and reschedules its timers if it
  * has listeners.
  * @internal
  */
  onQueryUpdate() {
    this.updateResult();
    if (this.hasListeners()) __privateMethod(this, _QueryObserver_instances, updateTimers_fn).call(this);
  }
}, _client3 = new WeakMap(), _currentQuery = new WeakMap(), _currentQueryInitialState = new WeakMap(), _currentResult = new WeakMap(), _currentResultOptions = new WeakMap(), _selectError = new WeakMap(), _selectFn = new WeakMap(), _selectInput = new WeakMap(), _selectResult = new WeakMap(), _lastQueryWithDefinedData = new WeakMap(), _staleTimeoutId = new WeakMap(), _refetchIntervalId = new WeakMap(), _currentRefetchInterval = new WeakMap(), _trackedProps = new WeakMap(), _QueryObserver_instances = new WeakSet(), executeFetch_fn = function(fetchOptions) {
  __privateMethod(this, _QueryObserver_instances, updateQuery_fn).call(this);
  let promise = __privateGet(this, _currentQuery).fetch(this.options, fetchOptions);
  if (!fetchOptions?.throwOnError) promise = promise.catch(noop);
  return promise;
}, shouldScheduleTimer_fn = function(timeout) {
  return !isServer2() && resolveQueryValue(this.options.enabled, __privateGet(this, _currentQuery)) !== false && isValidTimeout(timeout);
}, updateStaleTimeout_fn = function() {
  __privateMethod(this, _QueryObserver_instances, clearStaleTimeout_fn).call(this);
  const staleTime = resolveQueryValue(this.options.staleTime, __privateGet(this, _currentQuery));
  if (__privateGet(this, _currentResult).isStale || !__privateMethod(this, _QueryObserver_instances, shouldScheduleTimer_fn).call(this, staleTime)) return;
  const timeout = timeUntilStale(__privateGet(this, _currentResult).dataUpdatedAt, staleTime) + 1;
  __privateSet(this, _staleTimeoutId, timeoutManager.setTimeout(() => {
    if (!__privateGet(this, _currentResult).isStale) this.updateResult();
  }, timeout));
}, computeRefetchInterval_fn = function() {
  return resolveQueryValue(this.options.refetchInterval, __privateGet(this, _currentQuery)) ?? false;
}, updateRefetchInterval_fn = function(nextInterval) {
  __privateMethod(this, _QueryObserver_instances, clearRefetchInterval_fn).call(this);
  __privateSet(this, _currentRefetchInterval, nextInterval);
  if (__privateGet(this, _currentRefetchInterval) === 0 || !__privateMethod(this, _QueryObserver_instances, shouldScheduleTimer_fn).call(this, __privateGet(this, _currentRefetchInterval))) return;
  __privateSet(this, _refetchIntervalId, timeoutManager.setInterval(() => {
    if (this.options.refetchIntervalInBackground || focusManager.isFocused()) __privateMethod(this, _QueryObserver_instances, executeFetch_fn).call(this);
  }, __privateGet(this, _currentRefetchInterval)));
}, updateTimers_fn = function() {
  __privateMethod(this, _QueryObserver_instances, updateStaleTimeout_fn).call(this);
  __privateMethod(this, _QueryObserver_instances, updateRefetchInterval_fn).call(this, __privateMethod(this, _QueryObserver_instances, computeRefetchInterval_fn).call(this));
}, clearStaleTimeout_fn = function() {
  if (__privateGet(this, _staleTimeoutId) !== void 0) {
    timeoutManager.clearTimeout(__privateGet(this, _staleTimeoutId));
    __privateSet(this, _staleTimeoutId, void 0);
  }
}, clearRefetchInterval_fn = function() {
  if (__privateGet(this, _refetchIntervalId) !== void 0) {
    timeoutManager.clearInterval(__privateGet(this, _refetchIntervalId));
    __privateSet(this, _refetchIntervalId, void 0);
  }
}, updateQuery_fn = function() {
  const query = __privateGet(this, _client3).getQueryCache().build(__privateGet(this, _client3), this.options);
  if (query === __privateGet(this, _currentQuery)) return;
  const prevQuery = __privateGet(this, _currentQuery);
  __privateSet(this, _currentQuery, query);
  __privateSet(this, _currentQueryInitialState, query.state);
  if (this.hasListeners()) {
    prevQuery?.removeObserver(this);
    query.addObserver(this);
  }
}, _a10);
function shouldLoadOnMount(query, options) {
  return resolveQueryValue(options.enabled, query) !== false && query.state.data === void 0 && !(query.state.status === "error" && resolveQueryValue(options.retryOnMount, query) === false);
}
function shouldFetchOnMount(query, options) {
  return shouldLoadOnMount(query, options) || query.state.data !== void 0 && shouldFetchOn(query, options, options.refetchOnMount);
}
function shouldFetchOn(query, options, field2) {
  if (resolveQueryValue(options.enabled, query) !== false && resolveQueryValue(options.staleTime, query) !== "static") {
    const value = resolveQueryValue(field2, query);
    return value === "always" || value !== false && isStale(query, options);
  }
  return false;
}
function shouldFetchOptionally(query, prevQuery, options, prevOptions) {
  return (query !== prevQuery || resolveQueryValue(prevOptions.enabled, query) === false) && (!options.suspense || query.state.status !== "error") && isStale(query, options);
}
function isStale(query, options) {
  return resolveQueryValue(options.enabled, query) !== false && query.isStaleByTime(resolveQueryValue(options.staleTime, query));
}

// node_modules/@tanstack/query-core/build/modern/mutationObserver.js
var _client4, _currentResult2, _currentMutation, _mutateOptions, _MutationObserver_instances, updateResult_fn, notify_fn, _a11;
var MutationObserver2 = (_a11 = class extends Subscribable {
  constructor(client, options) {
    super();
    __privateAdd(this, _MutationObserver_instances);
    __privateAdd(this, _client4);
    __privateAdd(this, _currentResult2);
    __privateAdd(this, _currentMutation);
    __privateAdd(this, _mutateOptions);
    __privateSet(this, _client4, client);
    this.setOptions(options);
    this.bindMethods();
    __privateMethod(this, _MutationObserver_instances, updateResult_fn).call(this);
  }
  /**
  * Binds the methods of the result (`mutate` and `reset`) to the observer, so they keep working when
  * destructured from it.
  */
  bindMethods() {
    this.mutate = this.mutate.bind(this);
    this.reset = this.reset.bind(this);
  }
  /**
  * Updates the observer's options.
  *
  * If the new `mutationKey` differs from the previous one (and both were
  * defined), the observer is reset, detaching it from the mutation it was
  * observing. Otherwise, if the currently observed mutation is still
  * `pending`, its options are updated in place as well.
  * @param options - The new mutation observer options. They are defaulted with {@link
  * QueryClient#defaultMutationOptions} before being applied.
  * @example
  * ```ts
  * observer.setOptions({
  *   mutationFn: (variables: { title: string }) => addPost(variables),
  *   onSuccess: (data) => console.log(data),
  * })
  * ```
  */
  setOptions(options) {
    const prevOptions = this.options;
    this.options = __privateGet(this, _client4).defaultMutationOptions(options);
    if (!shallowEqualObjects(this.options, prevOptions)) __privateGet(this, _client4).getMutationCache().notify({
      type: "observerOptionsUpdated",
      mutation: __privateGet(this, _currentMutation),
      observer: this
    });
    if (prevOptions?.mutationKey && this.options.mutationKey && hashKey(prevOptions.mutationKey) !== hashKey(this.options.mutationKey)) this.reset();
    else if (__privateGet(this, _currentMutation)?.state.status === "pending") __privateGet(this, _currentMutation).setOptions(this.options);
  }
  onSubscribe() {
    if (this.listeners.size === 1 && __privateGet(this, _currentMutation)) {
      __privateGet(this, _currentMutation).addObserver(this);
      __privateMethod(this, _MutationObserver_instances, updateResult_fn).call(this);
    }
  }
  onUnsubscribe() {
    if (!this.hasListeners()) __privateGet(this, _currentMutation)?.removeObserver(this);
  }
  /**
  * Updates the observer's result when the observed mutation changes, and notifies its listeners.
  * @internal
  * @param action - The action that updated the observed mutation, passed on to the observer's
  * callbacks.
  */
  onMutationUpdate(action) {
    __privateMethod(this, _MutationObserver_instances, updateResult_fn).call(this);
    __privateMethod(this, _MutationObserver_instances, notify_fn).call(this, action);
  }
  /**
  * Returns the observer's current result, derived from the observed
  * mutation's state (or the default, `idle` state if no mutation has been
  * built yet, e.g. before the first `mutate()` call or after `reset()`).
  * @returns The observer's latest result.
  */
  getCurrentResult() {
    return __privateGet(this, _currentResult2);
  }
  /**
  * Detaches the observer from the mutation it is currently observing (if
  * any) and resets the observed result back to its default, `idle` state.
  *
  * This does not cancel an in-flight mutation; the mutation itself keeps
  * running to completion and its own callbacks still fire, but this
  * observer stops reflecting its state and a subsequent `mutate()` call
  * will build a brand new mutation.
  * @see {@link MutationObserver#mutate}
  * @example
  * ```ts
  * observer.reset()
  * ```
  */
  reset() {
    __privateGet(this, _currentMutation)?.removeObserver(this);
    __privateSet(this, _currentMutation, void 0);
    __privateMethod(this, _MutationObserver_instances, updateResult_fn).call(this);
    __privateMethod(this, _MutationObserver_instances, notify_fn).call(this);
  }
  /**
  * Builds a new `Mutation` in the `MutationCache` using the observer's
  * current options, detaches this observer from any previously observed
  * mutation, attaches it to the new one, and executes it with the given
  * variables.
  *
  * The optional per-call `options` (`onSuccess`/`onError`/`onSettled`) are
  * invoked once the mutation settles, in addition to any callbacks defined
  * on the observer's own options.
  * @param variables - The variables passed to the `mutationFn`.
  * @param options - Per-call `onSuccess`, `onError`, and `onSettled` callbacks.
  * @returns A promise that resolves with the mutation's data, or rejects with its error.
  * @example
  * ```ts
  * await observer.mutate(
  *   { title: 'New post' },
  *   { onSuccess: (data) => console.log(data) },
  * )
  * ```
  */
  mutate(variables, options) {
    __privateSet(this, _mutateOptions, options);
    __privateGet(this, _currentMutation)?.removeObserver(this);
    __privateSet(this, _currentMutation, __privateGet(this, _client4).getMutationCache().build(__privateGet(this, _client4), this.options));
    __privateGet(this, _currentMutation).addObserver(this);
    return __privateGet(this, _currentMutation).execute(variables);
  }
}, _client4 = new WeakMap(), _currentResult2 = new WeakMap(), _currentMutation = new WeakMap(), _mutateOptions = new WeakMap(), _MutationObserver_instances = new WeakSet(), updateResult_fn = function() {
  const state = __privateGet(this, _currentMutation)?.state ?? getDefaultState();
  __privateSet(this, _currentResult2, {
    ...state,
    isPending: state.status === "pending",
    isSuccess: state.status === "success",
    isError: state.status === "error",
    isIdle: state.status === "idle",
    mutate: this.mutate,
    reset: this.reset
  });
}, notify_fn = function(action) {
  notifyManager.batch(() => {
    const mutateOptions = __privateGet(this, _mutateOptions);
    if (mutateOptions && this.hasListeners()) {
      const variables = __privateGet(this, _currentResult2).variables;
      const onMutateResult = __privateGet(this, _currentResult2).context;
      const context = {
        client: __privateGet(this, _client4),
        meta: this.options.meta,
        mutationKey: this.options.mutationKey
      };
      if (action?.type === "success") {
        try {
          mutateOptions.onSuccess?.(action.data, variables, onMutateResult, context);
        } catch (e) {
          Promise.reject(e);
        }
        try {
          mutateOptions.onSettled?.(action.data, null, variables, onMutateResult, context);
        } catch (e) {
          Promise.reject(e);
        }
      } else if (action?.type === "error") {
        try {
          mutateOptions.onError?.(action.error, variables, onMutateResult, context);
        } catch (e) {
          Promise.reject(e);
        }
        try {
          mutateOptions.onSettled?.(void 0, action.error, variables, onMutateResult, context);
        } catch (e) {
          Promise.reject(e);
        }
      }
    }
    this.listeners.forEach((listener) => {
      listener(__privateGet(this, _currentResult2));
    });
  });
}, _a11);

// node_modules/@tanstack/react-query/build/modern/IsRestoringProvider.js
var React2 = __toESM(require_react(), 1);
var IsRestoringContext = React2.createContext(false);
var useIsRestoring = () => React2.useContext(IsRestoringContext);
var IsRestoringProvider = IsRestoringContext.Provider;

// node_modules/@tanstack/react-query/build/modern/QueryErrorResetBoundary.js
var React3 = __toESM(require_react(), 1);
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
function createValue() {
  let isReset = false;
  return {
    /**
    * Clears the reset state, so queries know not to try again until the boundary is reset again.
    */
    clearReset: () => {
      isReset = false;
    },
    /**
    * Resets any query errors within the boundary, so queries know they can try again.
    */
    reset: () => {
      isReset = true;
    },
    /**
    * Returns whether the boundary has been reset and not yet cleared.
    * @returns `true` if the boundary has been reset and not yet cleared.
    */
    isReset: () => {
      return isReset;
    }
  };
}
var QueryErrorResetBoundaryContext = React3.createContext(createValue());
var useQueryErrorResetBoundary = () => React3.useContext(QueryErrorResetBoundaryContext);

// node_modules/@tanstack/react-query/build/modern/errorBoundaryUtils.js
var React4 = __toESM(require_react(), 1);
var ensurePreventErrorBoundaryRetry = (options, errorResetBoundary, query) => {
  const throwOnError = query?.state.status === "error" && typeof options.throwOnError === "function" ? shouldThrowError(options.throwOnError, [query.state.error, query]) : options.throwOnError;
  if (options.suspense || throwOnError) {
    if (!errorResetBoundary.isReset()) options.retryOnMount = false;
  }
};
var useClearResetErrorBoundary = (errorResetBoundary) => {
  React4.useEffect(() => {
    errorResetBoundary.clearReset();
  }, [errorResetBoundary]);
};
var getHasError = ({ result, errorResetBoundary, throwOnError, query, suspense }) => {
  return result.isError && !errorResetBoundary.isReset() && !result.isFetching && query && (suspense && result.data === void 0 || shouldThrowError(throwOnError, [result.error, query]));
};

// node_modules/@tanstack/react-query/build/modern/suspense.js
var ensureSuspenseTimers = (defaultedOptions) => {
  if (defaultedOptions.suspense) {
    const MIN_SUSPENSE_TIME_MS = 1e3;
    const clamp2 = (value) => value === "static" ? value : Math.max(value ?? MIN_SUSPENSE_TIME_MS, MIN_SUSPENSE_TIME_MS);
    const originalStaleTime = defaultedOptions.staleTime;
    defaultedOptions.staleTime = typeof originalStaleTime === "function" ? (...args) => clamp2(originalStaleTime(...args)) : clamp2(originalStaleTime);
    if (typeof defaultedOptions.gcTime === "number") defaultedOptions.gcTime = Math.max(defaultedOptions.gcTime, MIN_SUSPENSE_TIME_MS);
  }
};
var shouldSuspend = (defaultedOptions, result) => defaultedOptions?.suspense && result.isPending;
var fetchOptimistic = (defaultedOptions, observer, errorResetBoundary) => observer.fetchOptimistic(defaultedOptions).catch(() => {
  errorResetBoundary.clearReset();
});

// node_modules/@tanstack/react-query/build/modern/useBaseQuery.js
var React5 = __toESM(require_react(), 1);
function useBaseQuery(options, Observer, queryClient) {
  if (false) {
    if (typeof options !== "object" || Array.isArray(options)) throw new Error('Bad argument type. Starting with v5, only the "Object" form is allowed when calling query related functions. Please use the error stack to find the culprit call. More info here: https://tanstack.com/query/latest/docs/react/guides/migrating-to-v5#supports-a-single-signature-one-object');
  }
  const isRestoring = useIsRestoring();
  const errorResetBoundary = useQueryErrorResetBoundary();
  const client = useQueryClient(queryClient);
  const defaultedOptions = client.defaultQueryOptions(options);
  const query = client.getQueryCache().get(defaultedOptions.queryHash);
  if (false) {
    if (!defaultedOptions.queryFn) console.error(`[${defaultedOptions.queryHash}]: No queryFn was passed as an option, and no default queryFn was found. The queryFn parameter is only optional when using a default queryFn. More info here: https://tanstack.com/query/latest/docs/framework/react/guides/default-query-function`);
  }
  const subscribed = options.subscribed !== false;
  defaultedOptions._optimisticResults = isRestoring ? "isRestoring" : subscribed ? "optimistic" : void 0;
  ensureSuspenseTimers(defaultedOptions);
  ensurePreventErrorBoundaryRetry(defaultedOptions, errorResetBoundary, query);
  useClearResetErrorBoundary(errorResetBoundary);
  const [observer] = React5.useState(() => new Observer(client, defaultedOptions));
  const result = observer.getOptimisticResult(defaultedOptions);
  React5.useEffect(() => {
    observer.setOptions(defaultedOptions);
  }, [defaultedOptions, observer]);
  const shouldSubscribe = !isRestoring && subscribed;
  React5.useSyncExternalStore(React5.useCallback((onStoreChange) => {
    const unsubscribe = shouldSubscribe ? observer.subscribe(notifyManager.batchCalls(onStoreChange)) : noop;
    observer.updateResult();
    return unsubscribe;
  }, [observer, shouldSubscribe]), () => observer.getCurrentResult(), () => observer.getCurrentResult());
  if (shouldSuspend(defaultedOptions, result)) throw fetchOptimistic(defaultedOptions, observer, errorResetBoundary);
  if (getHasError({
    result,
    errorResetBoundary,
    throwOnError: defaultedOptions.throwOnError,
    query,
    suspense: defaultedOptions.suspense
  })) throw result.error;
  return !defaultedOptions.notifyOnChangeProps ? observer.trackResult(result) : result;
}

// node_modules/@tanstack/react-query/build/modern/useQuery.js
function useQuery(options, queryClient) {
  return useBaseQuery(options, QueryObserver, queryClient);
}

// node_modules/@tanstack/react-query/build/modern/useMutation.js
var React6 = __toESM(require_react(), 1);
function useMutation(options, queryClient) {
  const client = useQueryClient(queryClient);
  const [observer] = React6.useState(() => new MutationObserver2(client, options));
  React6.useEffect(() => {
    observer.setOptions(options);
  }, [observer, options]);
  const result = React6.useSyncExternalStore(React6.useCallback((onStoreChange) => observer.subscribe(notifyManager.batchCalls(onStoreChange)), [observer]), () => observer.getCurrentResult(), () => observer.getCurrentResult());
  const mutate = React6.useCallback((...args) => {
    observer.mutate(args[0], args[1]).catch(noop);
  }, [observer]);
  if (result.error && shouldThrowError(observer.options.throwOnError, [result.error])) throw result.error;
  return {
    ...result,
    mutate,
    mutateAsync: result.mutate
  };
}

// node_modules/@ui-sdk/core/dist/foundation/lists/async-options.js
function createAsyncOptions(load2, {
  debounce = 200,
  query = "",
  immediate = false,
  minLength = 0
} = {}) {
  let state = {
    query,
    items: [],
    status: "idle",
    error: void 0,
    hasMore: false
  };
  const listeners = /* @__PURE__ */ new Set();
  let timer;
  let controller;
  let page = 0;
  function set(patch) {
    state = { ...state, ...patch };
    listeners.forEach((listener) => listener());
  }
  function cancel() {
    clearTimeout(timer);
    timer = void 0;
    controller?.abort();
    controller = void 0;
  }
  const tooShort = (text) => text.trim().length < minLength;
  function clear(text) {
    cancel();
    set({
      query: text,
      items: [],
      status: "idle",
      error: void 0,
      hasMore: false
    });
  }
  function run(next) {
    if (tooShort(state.query)) {
      clear(state.query);
      return;
    }
    controller?.abort();
    const current = new AbortController();
    controller = current;
    page = next - 1;
    set({ status: "loading", error: void 0 });
    load2(state.query, { signal: current.signal, page: next }).then(
      (result) => {
        if (current.signal.aborted) {
          return;
        }
        controller = void 0;
        page = next;
        const items = Array.isArray(result) ? result : result?.items ?? [];
        const hasMore = !Array.isArray(result) && !!result?.hasMore;
        set({
          items: next === 0 ? items : [...state.items, ...items],
          status: "idle",
          hasMore
        });
      },
      (error) => {
        if (current.signal.aborted) {
          return;
        }
        controller = void 0;
        set({ status: "error", error });
      }
    );
  }
  if (immediate) {
    run(0);
  }
  return {
    /** The current items, text and status. */
    getState: () => state,
    /** Runs `listener` after every change. Returns an unsubscribe. */
    subscribe(listener) {
      listeners.add(listener);
      return () => {
        listeners.delete(listener);
      };
    },
    /** Loads for new text once typing pauses, replacing any load still running. Text an input method is still composing, with `details.composing`, waits until it's committed. */
    setQuery(next, details) {
      if (details?.composing) {
        return;
      }
      if (next === state.query && (state.status === "loading" || timer !== void 0)) {
        return;
      }
      if (tooShort(next)) {
        clear(next);
        return;
      }
      cancel();
      set({ query: next, status: "loading", error: void 0 });
      timer = setTimeout(() => {
        timer = void 0;
        run(0);
      }, debounce);
    },
    /** Loads the current text again, now. */
    reload() {
      cancel();
      run(0);
    },
    /** Loads the next page and appends it, when `load` said there's more. */
    loadMore() {
      if (state.status === "loading" || !state.hasMore) {
        return;
      }
      run(page + 1);
    },
    /** Stops any pending or running load. */
    cancel() {
      cancel();
      if (state.status === "loading") {
        set({ status: "idle" });
      }
    }
  };
}

// node_modules/@ui-sdk/core/dist/foundation/platform/platform.js
function supportsTopLayer() {
  return isBrowser && typeof HTMLElement.prototype.showPopover === "function";
}
function portalTarget(container) {
  if (container) {
    return container;
  }
  if (isBrowser && !supportsTopLayer()) {
    return document.body;
  }
  return null;
}
function activeElement(doc = document) {
  let active2 = doc.activeElement;
  while (active2?.shadowRoot?.activeElement) {
    active2 = active2.shadowRoot.activeElement;
  }
  return active2;
}
function composedHops(node) {
  const hops = [node];
  let at = node;
  while (at) {
    const next = at.assignedSlot ?? at.parentNode ?? at.host;
    if (next && next !== at.parentNode) {
      hops.push(next);
    }
    at = next;
  }
  return hops;
}
function composedContains(container, node) {
  return composedHops(node).some((hop) => container.contains(hop));
}
function composedClosest(node, selector) {
  for (const hop of composedHops(node)) {
    const found2 = hop.closest?.(selector);
    if (found2) {
      return found2;
    }
  }
  return null;
}
var platformOverride;
var apple;
function isApple() {
  if (platformOverride) {
    return platformOverride === "apple";
  }
  return apple ?? (apple = isBrowser && /Mac|iPhone|iPad|iPod/.test(navigator.platform || navigator.userAgent));
}
function initialApple() {
  return platformOverride === "apple";
}
var keyNames = {
  alt: "Alt",
  option: "Alt",
  opt: "Alt",
  shift: "Shift",
  ctrl: "Control",
  control: "Control",
  cmd: "Meta",
  command: "Meta",
  meta: "Meta",
  backspace: "Backspace",
  delete: "Delete",
  del: "Delete",
  enter: "Enter",
  return: "Enter",
  escape: "Escape",
  esc: "Escape",
  tab: "Tab",
  space: "Space",
  up: "ArrowUp",
  down: "ArrowDown",
  left: "ArrowLeft",
  right: "ArrowRight",
  arrowup: "ArrowUp",
  arrowdown: "ArrowDown",
  arrowleft: "ArrowLeft",
  arrowright: "ArrowRight",
  home: "Home",
  end: "End",
  pageup: "PageUp",
  pagedown: "PageDown"
};
function ariaKeys(shortcut, apple2) {
  return shortcut.split("+").map((key) => {
    const lower = key.toLowerCase();
    if (lower === "mod") {
      return apple2 ? "Meta" : "Control";
    }
    if (keyNames[lower]) {
      return keyNames[lower];
    }
    return key.length > 1 ? key[0].toUpperCase() + key.slice(1) : key.toUpperCase();
  }).join("+");
}
function ariaKeyshortcuts(shortcut, apple2 = isApple()) {
  return eachShortcut(shortcut).map((one) => ariaKeys(one, apple2)).join(" ");
}
var appleGlyphs = {
  Meta: "⌘",
  Control: "⌃",
  Alt: "⌥",
  Shift: "⇧",
  Backspace: "⌫",
  Delete: "⌦",
  Enter: "↩",
  Escape: "⎋",
  Tab: "⇥",
  Space: "␣",
  ArrowUp: "↑",
  ArrowDown: "↓",
  ArrowLeft: "←",
  ArrowRight: "→",
  PageUp: "⇞",
  PageDown: "⇟",
  Home: "↖",
  End: "↘"
};
var appleModifiers = ["Control", "Alt", "Shift", "Meta"];
var appleRank = (key) => {
  const rank = appleModifiers.indexOf(key);
  return rank === -1 ? appleModifiers.length : rank;
};
var names = {
  Control: "Ctrl",
  Delete: "Del",
  Escape: "Esc",
  ArrowUp: "Up",
  ArrowDown: "Down",
  ArrowLeft: "Left",
  ArrowRight: "Right"
};
function formatShortcut(shortcut, apple2 = isApple()) {
  const aria = ariaKeys(eachShortcut(shortcut)[0] ?? "", apple2);
  if (!aria) {
    return "";
  }
  const keys = aria.split("+");
  const text = apple2 ? keys.sort((a, b) => appleRank(a) - appleRank(b)).map((key) => appleGlyphs[key] ?? key).join("") : keys.map((key) => names[key] ?? key).join("+");
  return `⁦${text}⁩`;
}
function matchesKey(event, key) {
  const typed = event.key.length === 1 ? event.key.toLowerCase() : event.key;
  if (key === "Space") {
    return typed === " ";
  }
  if (!/^[A-Z0-9]$/.test(key)) {
    return typed.toLowerCase() === key.toLowerCase();
  }
  if (typed === key.toLowerCase()) {
    return true;
  }
  if (/^[a-z0-9]$/.test(typed)) {
    return false;
  }
  return event.code === (/\d/.test(key) ? `Digit${key}` : `Key${key}`);
}
var parsed = [/* @__PURE__ */ new Map(), /* @__PURE__ */ new Map()];
var alternatives = /* @__PURE__ */ new Map();
function eachShortcut(shortcut) {
  return shortcut.split(/\s+/).filter(Boolean);
}
function matchesKeys(event, shortcut, apple2) {
  const cache = parsed[+apple2];
  let keys = cache.get(shortcut);
  if (!keys) {
    cache.set(shortcut, keys = ariaKeys(shortcut, apple2).split("+"));
  }
  const key = keys.at(-1);
  const shift = keys.includes("Shift");
  const symbol = !shift && key.length === 1 && !/\d/.test(key) && key.toLowerCase() === key.toUpperCase();
  return matchesKey(event, key) && event.metaKey === keys.includes("Meta") && event.ctrlKey === keys.includes("Control") && event.altKey === keys.includes("Alt") && (symbol || event.shiftKey === shift);
}
function matchedShortcut(event, shortcut, apple2 = isApple()) {
  if (typeof event.key !== "string") {
    return void 0;
  }
  let all = alternatives.get(shortcut);
  if (!all) {
    alternatives.set(shortcut, all = eachShortcut(shortcut));
  }
  return all.find((one) => matchesKeys(event, one, apple2));
}
function hasCommandModifier(keys) {
  return /(^|\+)(Meta|Control|Alt)(\+|$)/.test(ariaKeys(keys, true));
}

// node_modules/@ui-sdk/core/dist/foundation/text/locale.js
function toLocale(tag) {
  try {
    return Intl.getCanonicalLocales(
      tag ? tag.split(/[.@]/)[0].replaceAll("_", "-") : []
    )[0];
  } catch {
  }
}
function userLocale() {
  if (typeof navigator === "undefined") {
    return void 0;
  }
  return toLocale(navigator.languages?.[0] ?? navigator.language);
}
function pageLocale(el) {
  if (typeof document === "undefined") {
    return void 0;
  }
  const lang = (el ?? document.documentElement).closest("[lang]")?.getAttribute("lang");
  return toLocale(lang) ?? userLocale();
}
function bindPageLocale(el, set) {
  const read = () => set(pageLocale(el) ?? null);
  if (el.isConnected) {
    read();
  } else {
    queueMicrotask(read);
  }
}
var localeOf = (state) => state.locale ?? state.pageLocale ?? "en-US";

// node_modules/@ui-sdk/core/dist/foundation/text/match.js
var latinLetters = "abcdefghijklmnopqrstuvwxyz";
var diacritics = /\p{Diacritic}/gu;
var latin = /\p{Script=Latin}/u;
var ascii = /^[\u0000-\u007f]*$/;
var specialCase = /^(tr|az|lt)\b/i;
function createFolder(locale) {
  const collator = new Intl.Collator(locale, {
    sensitivity: "base",
    usage: "search"
  });
  const lower = specialCase.test(locale ?? "") ? (text) => text.toLocaleLowerCase(locale) : (text) => text.toLowerCase();
  const chars = /* @__PURE__ */ new Map();
  const texts = /* @__PURE__ */ new Map();
  function foldChar(char) {
    let folded = chars.get(char);
    if (folded !== void 0) {
      return folded;
    }
    const lowered = lower(char);
    if (char < "") {
      chars.set(char, lowered);
      return lowered;
    }
    const stripped = lower(char.normalize("NFD").replace(diacritics, ""));
    if (stripped.length === char.length && stripped !== lowered && collator.compare(char, stripped) === 0) {
      folded = stripped;
    } else if (latin.test(char)) {
      folded = [...latinLetters].find(
        (letter) => collator.compare(char, letter) === 0
      );
    }
    folded ?? (folded = lowered.length === char.length ? lowered : char);
    chars.set(char, folded);
    return folded;
  }
  function fold(text) {
    let folded = texts.get(text);
    if (folded !== void 0) {
      return folded;
    }
    if (ascii.test(text)) {
      folded = lower(text);
    } else {
      folded = "";
      for (const char of text) {
        folded += foldChar(char);
      }
    }
    if (texts.size > 5e4) {
      texts.clear();
    }
    texts.set(text, folded);
    return folded;
  }
  return { locale, fold };
}
var folder;
var folderVersion = 0;
var watching = false;
function userFolder() {
  if (folder) {
    return folder;
  }
  if (!watching && typeof window !== "undefined" && typeof window.addEventListener === "function") {
    watching = true;
    window.addEventListener("languagechange", () => {
      folderVersion++;
      folder = void 0;
    });
  }
  folderVersion++;
  return folder = createFolder(userLocale());
}
var foldText = (text) => (folder ?? userFolder()).fold(text);
function leadingSpaces(text) {
  let index = 0;
  while (index < text.length && text.charCodeAt(index) <= 32) {
    index++;
  }
  return index;
}
var separatorTable = /* @__PURE__ */ (() => {
  const table = new Uint8Array(128);
  for (const char of " -_/.:,()[]@#") {
    table[char.charCodeAt(0)] = 1;
  }
  return table;
})();
var startsWord = (text, index) => index === 0 || separatorTable[text.charCodeAt(index - 1)] === 1;
function matchRanges(text, query, mode) {
  const needle = foldText(query.trim());
  if (!needle) {
    return [];
  }
  const haystack = foldText(text);
  const index = haystack.indexOf(needle);
  if (mode === "startsWith") {
    const start = leadingSpaces(haystack);
    return haystack.startsWith(needle, start) ? [{ start, end: start + needle.length }] : [];
  }
  if (index !== -1) {
    const start = mode === "fuzzy" ? wordStart(haystack, needle, index) : index;
    return [{ start, end: start + needle.length }];
  }
  return mode === "fuzzy" ? letterRanges(haystack, needle) : [];
}
function wordStart(haystack, needle, first) {
  for (let index = first; index !== -1; index = haystack.indexOf(needle, index + 1)) {
    if (startsWord(haystack, index)) {
      return index;
    }
  }
  return first;
}
function letterRanges(haystack, needle) {
  const ranges = [];
  let position2 = 0;
  for (const char of needle) {
    if (char === " ") {
      continue;
    }
    const found2 = haystack.indexOf(char, position2);
    if (found2 === -1) {
      return [];
    }
    const last = ranges.at(-1);
    if (last && last.end === found2) {
      last.end = found2 + 1;
    } else {
      ranges.push({ start: found2, end: found2 + 1 });
    }
    position2 = found2 + 1;
  }
  return ranges;
}
function matchSegments(text, ranges) {
  if (!ranges.length) {
    return [{ text, match: false }];
  }
  const segments = [];
  let position2 = 0;
  for (const { start, end } of ranges) {
    if (start > position2) {
      segments.push({ text: text.slice(position2, start), match: false });
    }
    segments.push({ text: text.slice(start, end), match: true });
    position2 = end;
  }
  if (position2 < text.length) {
    segments.push({ text: text.slice(position2), match: false });
  }
  return segments;
}

// node_modules/@ui-sdk/core/dist/foundation/text/typeahead.js
function normalize(text) {
  const folded = foldText(text);
  const length = folded.length;
  if (!length) {
    return folded;
  }
  const first = folded.charCodeAt(0);
  const last = folded.charCodeAt(length - 1);
  if (first > 32 && first < 127 && last > 32 && last < 127) {
    return folded;
  }
  return folded.trim();
}
function isTypeaheadKey(event) {
  return event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey;
}
function collectText(node) {
  let text = "";
  for (let child = node.firstChild; child; child = child.nextSibling) {
    if (child.nodeType === 3) {
      text += child.nodeValue;
    } else if (child.nodeType === 1) {
      const element = child;
      if (element.hasAttribute("hidden") || element.hasAttribute("aria-hidden") && element.getAttribute("aria-hidden") === "true") {
        continue;
      }
      text += element.firstElementChild ? collectText(element) : element.textContent ?? "";
    }
  }
  return text;
}
function textOf(el) {
  if (el.hasAttribute("aria-hidden") && el.getAttribute("aria-hidden") === "true") {
    return "";
  }
  if (!el.firstElementChild) {
    return el.textContent ?? "";
  }
  return collectText(el);
}
function labelOf(el) {
  const text = textOf(el).replace(/\s+/g, " ").trim();
  return text || (el.getAttribute("aria-label") ?? "");
}
function searchStart(current, query) {
  return query.length === 1 ? current + 1 : Math.max(current, 0);
}
function createTypeahead(timeout = 500) {
  let query = "";
  let lastKey = "";
  let stepping = false;
  let timer;
  function reset() {
    query = "";
    lastKey = "";
    stepping = false;
    clearTimeout(timer);
  }
  function scan(labels3, prefix, start) {
    const count = labels3.length;
    for (let step = 0; step < count; step++) {
      const index = ((start + step) % count + count) % count;
      if (normalize(labels3[index]).startsWith(prefix)) {
        return index;
      }
    }
    return -1;
  }
  function search(key, labels3, current) {
    if (key.length !== 1 || key === " " && !query) {
      return -1;
    }
    clearTimeout(timer);
    timer = setTimeout(reset, timeout);
    const char = normalize(key) || key;
    stepping = char === lastKey && (stepping || query.length === 1);
    lastKey = char;
    query += char;
    if (stepping) {
      const whole = scan(labels3, query, Math.max(current, 0));
      return whole !== -1 ? whole : scan(labels3, char, searchStart(current, char));
    }
    return scan(labels3, query, searchStart(current, query));
  }
  return Object.assign(search, { reset, active: () => query.length > 0 });
}

// node_modules/@ui-sdk/core/dist/foundation/focus/collection.js
var orientationOf = (value, fallback) => value === "horizontal" || value === "vertical" ? value : fallback;
function stepFor(key, orientation, rtl) {
  if (orientation === "both") {
    return radioStep(key, rtl) ?? (key === "Home" ? "first" : key === "End" ? "last" : void 0);
  }
  const forward = orientation === "vertical" ? "ArrowDown" : rtl ? "ArrowLeft" : "ArrowRight";
  const backward = orientation === "vertical" ? "ArrowUp" : rtl ? "ArrowRight" : "ArrowLeft";
  if (key === forward) {
    return 1;
  }
  if (key === backward) {
    return -1;
  }
  if (key === "Home") {
    return "first";
  }
  if (key === "End") {
    return "last";
  }
}
function radioStep(key, rtl) {
  if (key === "ArrowDown" || key === (rtl ? "ArrowLeft" : "ArrowRight")) {
    return 1;
  }
  if (key === "ArrowUp" || key === (rtl ? "ArrowRight" : "ArrowLeft")) {
    return -1;
  }
}
function rovingStop(items, remembered = null) {
  let firstFocusable = null;
  let firstEnabled = null;
  let firstPreferred = null;
  for (let index = 0; index < items.length; index++) {
    const item = items[index];
    if (!item.focusable) {
      continue;
    }
    if (remembered !== null && item.key === remembered) {
      return remembered;
    }
    if (firstFocusable === null) {
      firstFocusable = item.key;
    }
    if (!item.disabled) {
      if (firstEnabled === null) {
        firstEnabled = item.key;
      }
      if (firstPreferred === null && item.preferred) {
        firstPreferred = item.key;
      }
    }
  }
  return firstPreferred ?? firstEnabled ?? firstFocusable;
}
function moveIndex(index, step, count, loop) {
  if (step === "first") {
    return 0;
  }
  if (step === "last") {
    return count - 1;
  }
  const next = index + step;
  if (loop) {
    return (next % count + count) % count;
  }
  return Math.max(0, Math.min(count - 1, next));
}
function scrollToShow(scroll, viewport, start, size, before = 0, after = 0) {
  if (start - before < scroll) {
    return Math.max(0, start - before);
  }
  if (start + size + after > scroll + viewport) {
    return Math.max(0, start + size + after - viewport);
  }
  return scroll;
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/item-key.js
function itemKey(value, itemToValue) {
  if (value === null || value === void 0) {
    return "";
  }
  if (itemToValue) {
    return itemToValue(value);
  }
  if (typeof value === "string") {
    return value;
  }
  if (typeof value === "object") {
    const own2 = value.value ?? value.id;
    if (own2 !== void 0 && own2 !== null && typeof own2 !== "object") {
      return String(own2);
    }
  }
  return String(value);
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/order.js
var following = 4;
var isAfter = (node, later2) => !!(node.compareDocumentPosition(later2) & following);
var documentOrder = (a, b) => isAfter(a, b) ? -1 : 1;
var walkFrom = 16;
var walkPerEntry = 32;
function inDocumentOrder(entries) {
  const count = entries.length;
  if (count <= 1) {
    return entries;
  }
  const firstParent = entries[0].el.parentNode;
  if (firstParent) {
    let sameParent = true;
    let contiguous = true;
    for (let index = 1; index < count; index++) {
      const el = entries[index].el;
      if (el.parentNode !== firstParent) {
        sameParent = false;
        break;
      }
      if (contiguous && entries[index - 1].el.nextElementSibling !== el) {
        contiguous = false;
      }
    }
    if (sameParent) {
      if (contiguous) {
        return entries;
      }
      if ("firstElementChild" in firstParent) {
        const byElement = /* @__PURE__ */ new Map();
        for (let index = 0; index < count; index++) {
          byElement.set(entries[index].el, entries[index]);
        }
        const sorted = [];
        let budget = count * walkPerEntry;
        for (let child = firstParent.firstElementChild; child && budget--; child = child.nextElementSibling) {
          const entry = byElement.get(child);
          if (entry && sorted.push(entry) === count) {
            return sorted;
          }
        }
      }
    }
  }
  let container = count < walkFrom ? null : firstParent;
  while (container) {
    let containsAll = true;
    for (let index = 0; index < count; index++) {
      if (!container.contains(entries[index].el)) {
        containsAll = false;
        break;
      }
    }
    if (containsAll) {
      break;
    }
    container = container.parentNode;
  }
  if (container) {
    const byElement = /* @__PURE__ */ new Map();
    for (let index = 0; index < count; index++) {
      byElement.set(entries[index].el, entries[index]);
    }
    const sorted = [];
    const walker = entries[0].el.ownerDocument.createTreeWalker(container, 1);
    let budget = count * walkPerEntry;
    for (let node = container; node && budget--; node = walker.nextNode()) {
      const entry = byElement.get(node);
      if (entry && sorted.push(entry) === count) {
        return sorted;
      }
    }
  }
  return entries.sort((a, b) => documentOrder(a.el, b.el));
}
function createOrder() {
  const entries = /* @__PURE__ */ new Map();
  let order;
  let joined = [];
  let left = false;
  let moves2;
  const watched = /* @__PURE__ */ new Set();
  const current = (entry) => entries.get(entry.key) === entry;
  function watch(added, list) {
    moves2 ?? (moves2 = new MutationObserver(() => order = void 0));
    const last = list[list.length - 1]?.el;
    for (const { el } of added) {
      for (let node = el.parentNode; node && !watched.has(node); node = node.parentNode) {
        watched.add(node);
        moves2.observe(node, { childList: true });
        if (node.contains(last)) {
          break;
        }
      }
    }
  }
  function sorted() {
    const connected = [];
    for (const entry of entries.values()) {
      if (entry.el.isConnected) {
        connected.push(entry);
      }
    }
    const list = inDocumentOrder(connected);
    if (list.length < entries.size) {
      return list;
    }
    if (typeof MutationObserver !== "undefined") {
      moves2?.disconnect();
      watched.clear();
      watch(list, list);
    }
    return order = list;
  }
  function updated(kept) {
    const added = joined.filter(current);
    if (added.some((entry) => !entry.el.isConnected)) {
      return;
    }
    const list = kept.filter(current);
    if (added.length * Math.log2(list.length + 2) > list.length) {
      return;
    }
    for (const entry of added) {
      let low = 0;
      let high = list.length;
      while (low < high) {
        const middle = low + high >> 1;
        if (isAfter(list[middle].el, entry.el)) {
          low = middle + 1;
        } else {
          high = middle;
        }
      }
      list.splice(low, 0, entry);
    }
    if (moves2) {
      watch(added, list);
    }
    return list;
  }
  return {
    /** The entries in the page, in document order. Shared until one is added, removed or moved. */
    list() {
      if (moves2?.takeRecords().length) {
        order = void 0;
      }
      if (order && (joined.length || left)) {
        order = updated(order);
      }
      joined = [];
      left = false;
      return order ?? sorted();
    },
    /** Adds an entry, or replaces the one with its key. Returns its removal. */
    add(entry) {
      if (order && entries.has(entry.key)) {
        left = true;
      }
      entries.set(entry.key, entry);
      if (order) {
        joined.push(entry);
      }
      return () => {
        if (!current(entry)) {
          return;
        }
        entries.delete(entry.key);
        left = true;
        if (!entries.size) {
          moves2?.disconnect();
          watched.clear();
          order = void 0;
        }
      };
    },
    get: (key) => entries.get(key),
    size: () => entries.size
  };
}

// node_modules/@ui-sdk/core/dist/foundation/lists/listbox-engine.js
function toListItem(entry) {
  return typeof entry === "string" ? { value: entry, label: entry } : entry;
}
var isGroup = (entry) => typeof entry === "object" && "type" in entry && entry.type === "group";
var isSeparator = (entry) => typeof entry === "object" && "type" in entry && entry.type === "separator";
function flattenData(data, toKey) {
  const entries = [];
  for (let index = 0; index < data.length; index++) {
    const entry = data[index];
    if (isSeparator(entry)) {
      continue;
    }
    if (isGroup(entry)) {
      const group = `group-${index}`;
      for (let childIndex = 0; childIndex < entry.items.length; childIndex++) {
        entries.push(entryOf(toListItem(entry.items[childIndex]), toKey, group));
      }
      continue;
    }
    entries.push(entryOf(toListItem(entry), toKey));
  }
  return entries;
}
function entryOf(item, toKey, group) {
  return {
    key: toKey(item.value),
    value: item.value,
    label: item.label,
    keywords: item.keywords,
    disabled: !!item.disabled,
    group
  };
}
function revealInList(el, stop) {
  for (let node = el.parentElement; node; node = node.parentElement) {
    const style = getComputedStyle(node);
    if (/(auto|scroll)/.test(style.overflowY) && node.scrollHeight > node.clientHeight) {
      const box = node.getBoundingClientRect();
      const layout = node.offsetHeight;
      const scale = layout > 0 && box.height > 0 && Math.abs(layout - box.height) > 0.5 ? layout / box.height : 1;
      const top = (el.getBoundingClientRect().top - box.top) * scale - node.clientTop + node.scrollTop;
      const before = parseFloat(style.scrollPaddingTop) || 0;
      const after = parseFloat(style.scrollPaddingBottom) || 0;
      const shown = scrollToShow(
        node.scrollTop,
        node.clientHeight,
        top,
        el.offsetHeight,
        before,
        after
      );
      const scrollTop = Math.min(shown, node.scrollHeight - node.clientHeight);
      if (scrollTop !== node.scrollTop) {
        node.scrollTop = scrollTop;
      }
      return;
    }
    if (node === stop) {
      return;
    }
  }
}
function createListboxEngine(config2, filtering2) {
  const { store } = config2;
  const focusMode = typeof config2.focus === "function" ? config2.focus : () => config2.focus;
  const registry2 = createOrder();
  const known = /* @__PURE__ */ new Map();
  const typeahead = createTypeahead();
  const pinned = /* @__PURE__ */ new Set();
  let dataMemo;
  let emptyMemo;
  let visibleMemo;
  let composedMemo;
  let labelsVersion = 0;
  let mountsVersion = 0;
  const toLiveEntry = (item, group) => {
    const key = config2.toKey(item.value);
    const baseDisabled = !!item.disabled;
    return {
      key,
      value: item.value,
      label: item.label,
      keywords: item.keywords,
      get disabled() {
        return baseDisabled || !!registry2.get(key)?.meta().disabled;
      },
      group
    };
  };
  function flatten(items) {
    const flat = [];
    for (let index = 0; index < items.length; index++) {
      const entry = items[index];
      if (isSeparator(entry)) {
        continue;
      }
      if (isGroup(entry)) {
        const group = `group-${index}`;
        for (let childIndex = 0; childIndex < entry.items.length; childIndex++) {
          flat.push(toLiveEntry(toListItem(entry.items[childIndex]), group));
        }
        continue;
      }
      flat.push(toLiveEntry(toListItem(entry)));
    }
    return flat;
  }
  const memoOf = (items, memo) => {
    if (memo?.data === items) {
      return memo;
    }
    const flat = flatten(items);
    const byKey = /* @__PURE__ */ new Map();
    for (let index = 0; index < flat.length; index++) {
      byKey.set(flat[index].key, flat[index]);
    }
    return {
      data: items,
      flat,
      byKey
    };
  };
  let indexedList;
  let indexedKeys;
  function indexOf(list, key) {
    if (indexedList !== list) {
      indexedList = list;
      indexedKeys = /* @__PURE__ */ new Map();
      for (let index = 0; index < list.length; index++) {
        const itemKey2 = list[index].key;
        if (!indexedKeys.has(itemKey2)) {
          indexedKeys.set(itemKey2, index);
        }
      }
    }
    return indexedKeys.get(key) ?? -1;
  }
  function data() {
    const items = config2.items();
    if (!items) {
      return void 0;
    }
    return dataMemo = memoOf(items, dataMemo);
  }
  function emptySource() {
    const items = config2.emptyItems?.();
    return items && (emptyMemo = memoOf(items, emptyMemo));
  }
  function emptyData() {
    if (!config2.items() || !(config2.showEmpty?.() ?? !config2.query().trim())) {
      return void 0;
    }
    return emptySource();
  }
  function dataEntry(key) {
    return data()?.byKey.get(key) ?? emptySource()?.byKey.get(key);
  }
  function visibleData() {
    const source = emptyData() ?? data();
    if (!source) {
      return void 0;
    }
    const query = config2.query();
    const filter = config2.filter();
    const rank = config2.rank?.() ?? false;
    if (visibleMemo?.data !== source.data || visibleMemo.query !== query || visibleMemo.filter !== filter || visibleMemo.rank !== rank) {
      const list = filtering2.data(source.data, query, filter, { rank });
      visibleMemo = {
        data: source.data,
        query,
        filter,
        rank,
        list,
        flat: list === source.data ? source.flat : flatten(list)
      };
    }
    return visibleMemo;
  }
  function matchingKeys() {
    const visible = config2.query().trim() ? visibleData() : void 0;
    return visible && (visible.keys ?? (visible.keys = new Set(visible.flat.map(({ key }) => key))));
  }
  const dataShows = (key, keys = matchingKeys()) => !keys || keys.has(key) || !dataEntry(key);
  function warnIfShared(key, el) {
    const other = registry2.get(key)?.el;
    if (!other || other === el || !other.isConnected) {
      return;
    }
    const slot = el.getAttribute("data-slot") ?? "";
    warn(
      `Two items have the value "${key}". Give each item its own value, or arrow keys skip one and choosing it picks the other.`,
      { component: slot.replace(/-item$/, "") || "listbox" }
    );
  }
  function liveLabel(key, registered) {
    const meta2 = registered.meta();
    const label = meta2.label ?? labelOf(registered.el);
    if (meta2.pinned) {
      return label;
    }
    const previous = known.get(key);
    if (previous?.label !== label) {
      known.set(key, { ...previous, label, value: meta2.value });
      labelsVersion++;
    }
    return label;
  }
  function registeredEntry(key, registered) {
    const meta2 = registered.meta();
    return {
      key,
      value: meta2.value,
      label: liveLabel(key, registered),
      keywords: meta2.keywords,
      // Read live, since the list is cached while an item's props change.
      get disabled() {
        return !!registered.meta().disabled;
      },
      group: meta2.group,
      pinned: meta2.pinned
    };
  }
  const asked = /* @__PURE__ */ new Map();
  const indexed = /* @__PURE__ */ new Set();
  const hid = /* @__PURE__ */ new Set();
  const shows = (key, meta2) => data() ? dataShows(key) : composedMatches(key, meta2);
  function matches2(key, meta2) {
    asked.set(key, meta2);
    if (meta2.index !== void 0) {
      indexed.add(key);
    } else if (indexed.size) {
      indexed.delete(key);
    }
    const shown2 = shows(key, meta2);
    if (!shown2) {
      hid.add(key);
    } else if (hid.size) {
      hid.delete(key);
    }
    return shown2;
  }
  function composedMatches(key, meta2) {
    const registered = registry2.get(key);
    const label = meta2.label ?? (registered ? liveLabel(key, registered) : known.get(key)?.label) ?? (typeof meta2.value === "string" ? meta2.value : "");
    return filtering2.matches(
      { value: meta2.value, label, keywords: meta2.keywords },
      config2.query(),
      config2.filter()
    );
  }
  function dataEntries(flat) {
    if (!pinned.size) {
      return flat;
    }
    const first = flat.length ? registry2.get(flat[0].key)?.el : void 0;
    const before = [];
    const after = [];
    for (const key of pinned) {
      const registered = registry2.get(key);
      if (!registered?.el.isConnected) {
        continue;
      }
      const precedes = !!first?.isConnected && isAfter(registered.el, first);
      (precedes ? before : after).push(registeredEntry(key, registered));
    }
    return before.length || after.length ? [...before, ...flat, ...after] : flat;
  }
  function composedEntries() {
    const list = registry2.list();
    const query = config2.query();
    const filter = config2.filter();
    if (composedMemo?.order === list && composedMemo.query === query && composedMemo.filter === filter && composedMemo.version === labelsVersion) {
      return composedMemo.list;
    }
    const activeFilter = filter !== false && filter !== void 0 && !!query.trim();
    const result = [];
    for (let index = 0; index < list.length; index++) {
      const registered = list[index];
      const entry = registeredEntry(registered.key, registered);
      if (!activeFilter || entry.pinned || filtering2.matches(
        { value: entry.value, label: entry.label, keywords: entry.keywords },
        query,
        filter
      )) {
        result.push(entry);
      }
    }
    composedMemo = {
      order: list,
      query,
      filter,
      version: labelsVersion,
      list: result
    };
    return result;
  }
  function entries() {
    const visible = visibleData();
    if (visible) {
      return dataEntries(visible.flat);
    }
    return composedEntries();
  }
  const disabled = (entry) => entry.disabled || !!config2.blocked?.(entry);
  function find(key) {
    if (key === null) {
      return void 0;
    }
    const fromData = dataEntry(key);
    if (fromData) {
      return fromData;
    }
    const registered = registry2.get(key);
    if (registered) {
      return registeredEntry(key, registered);
    }
    const remembered = known.get(key);
    if (remembered) {
      return {
        key,
        value: remembered.value,
        label: remembered.label,
        disabled: false
      };
    }
  }
  function reveal(el, focus) {
    if (focusMode() === "real" && focus && config2.active()) {
      el.focus({ preventScroll: true });
    }
    if (config2.keepInView?.() !== false) {
      revealInList(el, (config2.scrollRoot ?? config2.container)?.());
    }
  }
  let shown = null;
  function highlight(key, { focus = true, event } = {}) {
    store.set({ highlighted: key });
    if (config2.onHighlight || config2.onLastReached) {
      const list = entries();
      const index = key === null ? -1 : indexOf(list, key);
      config2.onHighlight?.(key, index, event);
      if (config2.onLastReached && index !== -1) {
        let last = list.length - 1;
        if (config2.skipDisabled) {
          while (last > 0 && list[last].disabled) {
            last--;
          }
        }
        if (index === last) {
          config2.onLastReached();
        }
      }
    }
    if (key === null) {
      return;
    }
    const el = registry2.get(key)?.el;
    if (el?.isConnected) {
      shown = key;
      reveal(el, focus);
    }
  }
  function stepKey(step, { loop = config2.loop() && Math.abs(Number(step)) === 1 } = {}) {
    const all = entries();
    const count = all.length;
    if (!count) {
      return void 0;
    }
    const current = store.get().highlighted;
    if (!config2.skipDisabled) {
      const index2 = current === null ? -1 : indexOf(all, current);
      if (index2 !== -1 || typeof step !== "number") {
        return all[moveIndex(index2, step, count, loop)].key;
      }
      return all[step > 0 ? 0 : count - 1].key;
    }
    if (step === "first") {
      for (let index2 = 0; index2 < count; index2++) {
        if (!all[index2].disabled) {
          return all[index2].key;
        }
      }
      return void 0;
    }
    if (step === "last") {
      for (let index2 = count - 1; index2 >= 0; index2--) {
        if (!all[index2].disabled) {
          return all[index2].key;
        }
      }
      return void 0;
    }
    const currentIndex = current === null ? -1 : indexOf(all, current);
    if (currentIndex === -1) {
      if (step > 0) {
        for (let index2 = 0; index2 < count; index2++) {
          if (!all[index2].disabled) {
            return all[index2].key;
          }
        }
      } else {
        for (let index2 = count - 1; index2 >= 0; index2--) {
          if (!all[index2].disabled) {
            return all[index2].key;
          }
        }
      }
      return void 0;
    }
    if (step === 1) {
      for (let index2 = currentIndex + 1; index2 < count; index2++) {
        if (!all[index2].disabled) {
          return all[index2].key;
        }
      }
      if (loop) {
        for (let index2 = 0; index2 <= currentIndex; index2++) {
          if (!all[index2].disabled) {
            return all[index2].key;
          }
        }
        return void 0;
      }
      if (!all[currentIndex].disabled) {
        return all[currentIndex].key;
      }
      for (let index2 = 0; index2 < currentIndex; index2++) {
        if (!all[index2].disabled) {
          return all[currentIndex].key;
        }
      }
      return void 0;
    }
    if (step === -1) {
      for (let index2 = currentIndex - 1; index2 >= 0; index2--) {
        if (!all[index2].disabled) {
          return all[index2].key;
        }
      }
      if (loop) {
        for (let index2 = count - 1; index2 >= currentIndex; index2--) {
          if (!all[index2].disabled) {
            return all[index2].key;
          }
        }
        return void 0;
      }
      if (!all[currentIndex].disabled) {
        return all[currentIndex].key;
      }
      for (let index2 = currentIndex + 1; index2 < count; index2++) {
        if (!all[index2].disabled) {
          return all[currentIndex].key;
        }
      }
      return void 0;
    }
    const list = [];
    let index = -1;
    let before = 0;
    for (let i = 0; i < count; i++) {
      if (!all[i].disabled) {
        if (i === currentIndex) {
          index = list.length;
        } else if (i < currentIndex) {
          before++;
        }
        list.push(all[i]);
      }
    }
    if (!list.length) {
      return void 0;
    }
    if (index !== -1) {
      return list[moveIndex(index, step, list.length, loop)].key;
    }
    if (!loop && before === (step > 0 ? list.length : 0)) {
      return all[currentIndex].key;
    }
    return list[moveIndex(step > 0 ? before - 1 : before, step, list.length, loop)].key;
  }
  function move(step, event) {
    const key = stepKey(step);
    if (key !== void 0) {
      highlight(key, { event });
    }
  }
  function search(char, from) {
    const list = entries().filter((entry) => !entry.pinned);
    const found2 = typeahead(
      char,
      list.map((entry) => disabled(entry) ? "" : entry.label),
      list.findIndex((entry) => entry.key === from)
    );
    return found2 === -1 ? void 0 : list[found2];
  }
  function focusLost(el) {
    const doc = el.ownerDocument;
    return !doc.activeElement || doc.activeElement === doc.body;
  }
  let moves2;
  let observedParents;
  function observeParent(parent) {
    if (typeof MutationObserver === "undefined") {
      return;
    }
    if (!moves2) {
      moves2 = new MutationObserver(moved);
    }
    if (!observedParents) {
      observedParents = /* @__PURE__ */ new WeakSet();
    }
    if (!observedParents.has(parent)) {
      observedParents.add(parent);
      moves2.observe(parent, { childList: true });
    }
  }
  function moved() {
    const key = store.get().highlighted;
    const el = key === null ? void 0 : registry2.get(key)?.el;
    if (el?.isConnected && focusLost(el)) {
      reveal(el, true);
    }
  }
  let pendingMounts;
  let pendingLeaves;
  function flushMounts() {
    const batch = pendingMounts;
    pendingMounts = void 0;
    if (!batch) {
      return;
    }
    for (let index = 0; index < batch.length; index++) {
      const entry = batch[index];
      if (registry2.get(entry.key) !== entry || !entry.el.isConnected) {
        continue;
      }
      liveLabel(entry.key, entry);
      if (store.get().highlighted === entry.key && shown !== entry.key) {
        shown = entry.key;
        reveal(entry.el, false);
      }
      if (entry.el.parentNode) {
        observeParent(entry.el.parentNode);
      }
    }
  }
  function flushLeaves() {
    const batch = pendingLeaves;
    pendingLeaves = void 0;
    if (!batch) {
      return;
    }
    for (let index = 0; index < batch.length; index++) {
      left(batch[index][0], batch[index][1]);
    }
  }
  function focusWhenMounted(key, el) {
    const shouldFocus = () => store.get().highlighted === key && config2.active();
    if (focusMode() !== "real" || !shouldFocus() || el.ownerDocument.activeElement === el) {
      return;
    }
    queueMicrotask(() => {
      if (shouldFocus() && el.isConnected) {
        reveal(el, true);
      }
    });
  }
  function register2(key, el, meta2) {
    mountsVersion++;
    if (dev) {
      warnIfShared(key, el);
    }
    const entry = { key, el, meta: meta2 };
    const remove = registry2.add(entry);
    const current = meta2();
    if (current.index !== void 0) {
      indexed.add(key);
    }
    if (current.pinned) {
      pinned.add(key);
    } else {
      const previous = known.get(key);
      if (current.label !== void 0 && previous?.label !== current.label) {
        labelsVersion++;
      }
      known.set(key, {
        ...previous,
        label: current.label ?? previous?.label ?? "",
        value: current.value,
        keywords: current.keywords,
        group: current.group
      });
    }
    if (!pendingMounts) {
      pendingMounts = [entry];
      queueMicrotask(flushMounts);
    } else {
      pendingMounts.push(entry);
    }
    config2.onRegister?.(key);
    focusWhenMounted(key, el);
    return () => {
      if (registry2.get(key) !== entry) {
        return;
      }
      remove();
      mountsVersion++;
      pinned.delete(key);
      if (!registry2.size()) {
        moves2?.disconnect();
        observedParents = void 0;
      }
      config2.onRegister?.(key);
      if (!pendingLeaves) {
        pendingLeaves = [[key, el]];
        queueMicrotask(flushLeaves);
      } else {
        pendingLeaves.push([key, el]);
      }
    };
  }
  function left(key, el) {
    if (registry2.get(key) || dataEntry(key) || store.get().highlighted !== key) {
      return;
    }
    store.set({ highlighted: null });
    config2.onHighlight?.(null, -1);
    if (focusMode() === "real" && config2.active() && focusLost(el)) {
      config2.container?.()?.focus({ preventScroll: true });
    }
  }
  return {
    entries,
    visibleData,
    // Every data item, whatever the query. Undefined for composed items.
    dataItems: () => data()?.flat,
    find,
    disabled,
    // Whether an item is disabled by itself, which keys and the pointer pass
    // over. A `blocked` item can't be chosen but stays reachable.
    isItemDisabled: (key) => !!find(key)?.disabled,
    highlight,
    move,
    stepKey,
    // The first item that can be chosen, for highlighting the best match.
    firstEnabled: () => entries().find((entry) => !entry.pinned && !disabled(entry))?.key,
    search,
    register: register2,
    typing: () => typeahead.active(),
    resetTyping: () => typeahead.reset(),
    // The label of an item, from data, a mounted item, or one that was mounted before.
    labelOf(key) {
      const fromData = dataEntry(key);
      if (fromData) {
        return fromData.label;
      }
      const registered = registry2.get(key);
      if (registered) {
        return liveLabel(key, registered);
      }
      return known.get(key)?.label;
    },
    valueOf(key) {
      const fromData = dataEntry(key);
      if (fromData) {
        return fromData.value;
      }
      return registry2.get(key)?.meta().value ?? known.get(key)?.value;
    },
    matches: matches2,
    // What each item shows from the list as a whole: "-" while hidden, the
    // list's size when placed by `index`, then `more` (like "s" when selected).
    // Empty entries are omitted so unchanged items stay absent.
    listing(more, selectedKeys2, previous) {
      const keys = data() ? matchingKeys() : void 0;
      const filtering22 = !!keys || !data() && !!config2.query().trim();
      if (!filtering22 && (!more || selectedKeys2 !== void 0)) {
        if (!indexed.size && (!selectedKeys2 || !selectedKeys2.length)) {
          return emptyListing;
        }
        const listing2 = {};
        if (indexed.size) {
          const size2 = String(entries().length);
          const selected = selectedKeys2?.length ? new Set(selectedKeys2) : void 0;
          for (const key of indexed) {
            const meta2 = asked.get(key) ?? registry2.get(key)?.meta();
            if (meta2?.index !== void 0) {
              listing2[key] = selected?.has(key) ? `${size2}s` : size2;
            } else {
              indexed.delete(key);
            }
          }
        }
        if (selectedKeys2) {
          for (let index = 0; index < selectedKeys2.length; index++) {
            const key = selectedKeys2[index];
            if (typeof listing2[key] !== "string") {
              listing2[key] = "s";
            }
          }
        }
        return listing2;
      }
      const listing = {};
      const seen = /* @__PURE__ */ new Set();
      let size;
      const shown2 = filtering22 && !keys ? new Set(composedEntries().map((entry) => entry.key)) : void 0;
      const add = (key, item, latest) => {
        if (seen.has(key)) {
          return;
        }
        seen.add(key);
        const registered = registry2.get(key);
        const meta2 = latest ? item : registered?.meta() ?? item;
        const matched = keys ? dataShows(key, keys) : !shown2 || shown2.has(key) || !registered?.el.isConnected && composedMatches(key, meta2);
        let entry = matched ? "" : "-";
        if (meta2.index !== void 0) {
          entry += size ?? (size = entries().length);
        }
        if (more) {
          entry += more(key, meta2.value);
        }
        if (entry || hid.size && hid.delete(key) && typeof previous?.[key] !== "string") {
          listing[key] = entry;
        }
      };
      for (const [key, item] of asked) {
        add(key, item, true);
      }
      for (const [key, item] of known) {
        add(key, item, false);
      }
      const items = data()?.flat;
      if (items) {
        for (let index = 0; index < items.length; index++) {
          const entry = items[index];
          add(entry.key, entry, false);
        }
      }
      const emptyItems = emptySource()?.flat;
      if (emptyItems) {
        for (let index = 0; index < emptyItems.length; index++) {
          const entry = emptyItems[index];
          add(entry.key, entry, false);
        }
      }
      return listing;
    },
    // Everything the listing depends on besides a component's own state, like
    // the selected value. The listing changes only when one of these does. A
    // data list's entries don't depend on which items are mounted or on their
    // labels, only on its pinned items, which count toward its size. So rows
    // scrolling into a virtualized list don't make it list every item again.
    listingInputs: () => [
      config2.items() ? pinned.size : mountsVersion,
      config2.items() ? 0 : labelsVersion,
      config2.query(),
      config2.filter(),
      config2.items(),
      config2.emptyItems?.(),
      config2.showEmpty?.(),
      config2.rank?.()
    ],
    // The keys of the items that match and can be chosen, in one group or in
    // all, leaving out pinned entries. For selecting all of them at once.
    selectable(group) {
      const keys = [];
      for (const entry of entries()) {
        if (entry.pinned || entry.disabled) {
          continue;
        }
        if (group !== void 0 && (registry2.get(entry.key)?.meta().group ?? entry.group) !== group) {
          continue;
        }
        keys.push(entry.key);
      }
      return keys;
    },
    // How many items match, leaving out pinned entries like a create option.
    count() {
      let count = 0;
      for (const entry of entries()) {
        if (!entry.pinned) {
          count++;
        }
      }
      return count;
    },
    // Whether any item of a composed group matches.
    groupMatches(group) {
      if (data() || !config2.query().trim()) {
        return true;
      }
      return registry2.list().some(
        (registered) => registered.meta().group === group && composedMatches(registered.key, registered.meta())
      );
    },
    element: (key) => registry2.get(key)?.el,
    // Counts every label change, so a part showing a label can re-render.
    labelsVersion: () => labelsVersion,
    // Remembers a label, like the one an item had when it was chosen.
    remember(key, label, value, keywords) {
      const current = known.get(key);
      const words = current?.keywords;
      const sameText = current?.label === label && (!keywords || words?.length === keywords.length && keywords.every((word, index) => word === words[index]));
      if (current && sameText) {
        if (current.value !== value) {
          known.set(key, { ...current, value });
        }
        return;
      }
      known.set(key, {
        ...current,
        label,
        value,
        ...keywords && { keywords }
      });
      labelsVersion++;
    }
  };
}
var emptyListing = Object.freeze({});
var highlightable = (listbox, key) => listbox.entries().find(
  (entry) => entry.key === key && !entry.pinned && !listbox.disabled(entry)
);
function highlightFromCode(listbox, key, current) {
  if (key === current || key !== null && !highlightable(listbox, key)) {
    return false;
  }
  listbox.highlight(key);
  return true;
}
function highlightedValue(listbox, key) {
  const entry = listbox.find(key);
  return entry && !entry.pinned ? entry.value ?? null : null;
}

// node_modules/@ui-sdk/core/dist/foundation/lists/listbox.js
function textMatchesNeedle(text, needle, mode) {
  const haystack = foldText(text);
  return mode === "startsWith" ? haystack.startsWith(needle, leadingSpaces(haystack)) : haystack.includes(needle);
}
function itemMatchesNeedle(item, needle, mode) {
  if (textMatchesNeedle(item.label, needle, mode)) {
    return true;
  }
  const keywords = item.keywords;
  if (keywords) {
    for (let index = 0; index < keywords.length; index++) {
      if (textMatchesNeedle(keywords[index], needle, mode)) {
        return true;
      }
    }
  }
  return false;
}
function itemScore(item, query, filter) {
  if (filter === false || filter === void 0 || !query.trim()) {
    return 1;
  }
  if (typeof filter === "function") {
    const result = filter(item, query);
    return typeof result === "number" ? Math.max(0, result) : result ? 1 : 0;
  }
  const needle = foldText(query.trim());
  return !needle || itemMatchesNeedle(item, needle, filter) ? 1 : 0;
}
function itemMatches(item, query, filter) {
  return itemScore(item, query, filter) > 0;
}
function filterData(data, query, filter, { rank = false } = {}) {
  if (filter === false || filter === void 0) {
    return data;
  }
  const trimmed = query.trim();
  if (!trimmed) {
    return data;
  }
  if (rank) {
    return rankData(data, query, trimmed, filter);
  }
  const needle = typeof filter === "function" ? "" : foldText(trimmed);
  if (typeof filter !== "function" && !needle) {
    return data;
  }
  const matchesEntry = (entry) => {
    if (typeof filter === "function") {
      const result2 = filter(toListItem(entry), query);
      return typeof result2 === "number" ? result2 > 0 : !!result2;
    }
    return typeof entry === "string" ? textMatchesNeedle(entry, needle, filter) : itemMatchesNeedle(entry, needle, filter);
  };
  const result = [];
  let separator;
  const keep2 = (entry) => {
    if (separator && result.length) {
      result.push(separator);
    }
    separator = void 0;
    result.push(entry);
  };
  for (let index = 0; index < data.length; index++) {
    const entry = data[index];
    if (isSeparator(entry)) {
      separator = entry;
      continue;
    }
    if (isGroup(entry)) {
      const items = [];
      for (let childIndex = 0; childIndex < entry.items.length; childIndex++) {
        const child = entry.items[childIndex];
        if (matchesEntry(child)) {
          items.push(child);
        }
      }
      if (items.length) {
        keep2({ ...entry, items });
      }
      continue;
    }
    if (matchesEntry(entry)) {
      keep2(entry);
    }
  }
  return result;
}
var byScore = (a, b) => b.score - a.score;
function rankData(data, query, trimmed, filter) {
  const needle = typeof filter === "function" ? "" : foldText(trimmed);
  const scoreEntry = (entry) => {
    if (typeof filter === "function") {
      const result2 = filter(toListItem(entry), query);
      return typeof result2 === "number" ? Math.max(0, result2) : result2 ? 1 : 0;
    }
    if (!needle) {
      return 1;
    }
    return (typeof entry === "string" ? textMatchesNeedle(entry, needle, filter) : itemMatchesNeedle(entry, needle, filter)) ? 1 : 0;
  };
  const ranked = [];
  let ordered2 = true;
  let previousScore = Infinity;
  let separator;
  const keep2 = (entry, score) => {
    if (score > previousScore) {
      ordered2 = false;
    }
    previousScore = score;
    ranked.push({
      entry,
      score,
      separator: ranked.length ? separator : void 0
    });
    separator = void 0;
  };
  for (let index = 0; index < data.length; index++) {
    const entry = data[index];
    if (isSeparator(entry)) {
      separator = entry;
      continue;
    }
    if (isGroup(entry)) {
      const items = [];
      let groupOrdered = true;
      let groupPrevious = Infinity;
      for (let childIndex = 0; childIndex < entry.items.length; childIndex++) {
        const child = entry.items[childIndex];
        const score2 = scoreEntry(child);
        if (score2 > 0) {
          if (score2 > groupPrevious) {
            groupOrdered = false;
          }
          groupPrevious = score2;
          items.push({ entry: child, score: score2 });
        }
      }
      if (!items.length) {
        continue;
      }
      if (!groupOrdered) {
        items.sort(byScore);
      }
      const entries = [];
      for (let itemIndex = 0; itemIndex < items.length; itemIndex++) {
        entries.push(items[itemIndex].entry);
      }
      keep2({ ...entry, items: entries }, items[0].score);
      continue;
    }
    const score = scoreEntry(entry);
    if (score > 0) {
      keep2(entry, score);
    }
  }
  if (!ordered2) {
    ranked.sort(byScore);
    const result2 = [];
    for (let index = 0; index < ranked.length; index++) {
      result2.push(ranked[index].entry);
    }
    return result2;
  }
  const result = [];
  for (let index = 0; index < ranked.length; index++) {
    const item = ranked[index];
    if (item.separator) {
      result.push(item.separator);
    }
    result.push(item.entry);
  }
  return result;
}
var filtering = { data: filterData, matches: itemMatches };
function createFilteredListbox(config2) {
  return createListboxEngine(config2, filtering);
}
function filterAttribute(modes, fallback) {
  return (attribute) => {
    if (attribute === null) {
      return void 0;
    }
    if (attribute === "false") {
      return false;
    }
    return modes.includes(attribute) ? attribute : fallback;
  };
}

// node_modules/@ui-sdk/core/dist/foundation/lists/listbox-keyboard.js
var PAGE = 10;
function listStep(event, { apple: apple2 }) {
  const { key } = event;
  if (key === "ArrowDown") {
    return event.metaKey ? "last" : 1;
  }
  if (key === "ArrowUp") {
    return event.metaKey ? "first" : -1;
  }
  if (key === "PageDown") {
    return PAGE;
  }
  if (key === "PageUp") {
    return -PAGE;
  }
  const emacs = apple2 && event.ctrlKey && !event.metaKey && !event.altKey && !event.shiftKey;
  if (emacs && key === "n") {
    return 1;
  }
  if (emacs && key === "p") {
    return -1;
  }
}
function listKeyDown(event, {
  listbox,
  highlighted,
  choose,
  focusInput
}) {
  const step = event.key === "Home" ? "first" : event.key === "End" ? "last" : listStep(event, { apple: isApple() });
  if (step !== void 0) {
    event.preventDefault();
    return listbox.move(step, event);
  }
  if (event.key === "Enter" || event.key === " ") {
    event.preventDefault();
    if (highlighted === null) {
      return;
    }
    const el = listbox.element(highlighted);
    if (event.key === "Enter" && el?.matches("a[href]")) {
      return el.click();
    }
    return choose(highlighted, event);
  }
  if (isTypeaheadKey(event)) {
    focusInput();
  }
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/attrs.js
function openAttrs(open) {
  return {
    "data-open": open ? "" : void 0,
    "data-closed": open ? void 0 : ""
  };
}
function checkedAttrs(checked2) {
  return {
    "data-checked": checked2 === true ? "" : void 0,
    "data-unchecked": checked2 === false ? "" : void 0,
    "data-indeterminate": checked2 === "indeterminate" ? "" : void 0
  };
}
var unsafeIdPart = /[\s%]/;
function idPart(value) {
  return unsafeIdPart.test(value) ? value.replace(/[\s%]/g, encodeURIComponent) : value;
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/keep.js
var lifecycles = /* @__PURE__ */ new WeakMap();
var making;
var deferring = false;
var destroying = 0;
function whileDestroying(run) {
  destroying++;
  try {
    run();
  } finally {
    destroying--;
  }
}
function withLifecycle(make) {
  const outer = making;
  const lifecycle = { starts: [] };
  making = lifecycle;
  let instance;
  try {
    instance = make();
  } finally {
    making = outer;
  }
  lifecycles.set(instance, lifecycle);
  if (outer) {
    outer.starts.push(() => {
      keep(instance);
      return () => release(instance);
    });
  } else if (!deferring && typeof document !== "undefined") {
    keep(instance);
  }
  return instance;
}
function unwatched(make) {
  const outer = deferring;
  deferring = true;
  try {
    return make();
  } finally {
    deferring = outer;
  }
}
function whenKept(start) {
  if (making) {
    making.starts.push(start);
  } else if (dev) {
    warn(
      "`whenKept` runs only while an instance is made, so this work never starts."
    );
  }
}
function extendLifecycle(instance, run) {
  const outer = making;
  const added = { starts: [] };
  making = added;
  try {
    run();
  } finally {
    making = outer;
  }
  const lifecycle = lifecycles.get(instance);
  if (!lifecycle) {
    return;
  }
  lifecycle.starts.push(...added.starts);
  for (const start of lifecycle.stops ? added.starts : []) {
    const stop = start();
    if (stop) {
      lifecycle.stops.push(stop);
    }
  }
}
function keep(instance) {
  const lifecycle = lifecycles.get(instance);
  if (!lifecycle || lifecycle.stops) {
    return;
  }
  const stops2 = lifecycle.stops = [];
  for (const start of lifecycle.starts) {
    const stop = start();
    if (stop) {
      stops2.push(stop);
    }
  }
}
function release(instance) {
  const lifecycle = lifecycles.get(instance);
  const stops2 = lifecycle?.stops;
  if (!stops2) {
    return;
  }
  lifecycle.stops = void 0;
  stops2.forEach((stop) => stop());
}
function discard(instance) {
  release(instance);
  lifecycles.delete(instance);
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/controller.js
var attach = /* @__PURE__ */ Symbol.for("ui-sdk.controller.attach");
var detach = /* @__PURE__ */ Symbol.for("ui-sdk.controller.detach");
function attachController(controller, api) {
  ;
  controller?.[attach]?.(api);
}
function detachController(controller, api) {
  ;
  controller?.[detach]?.(api);
}
function connectController(context, api) {
  let current = context.options().controller;
  let kept = false;
  whenKept(() => {
    kept = true;
    attachController(current, api);
    return () => {
      kept = false;
      detachController(current, api);
    };
  });
  context.onOptions(({ controller }) => {
    if (controller === current) {
      return;
    }
    detachController(current, api);
    current = controller;
    if (kept) {
      attachController(controller, api);
    }
  });
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/derive.js
var derivations = /* @__PURE__ */ new WeakMap();
function register(store, derivation) {
  let list = derivations.get(store);
  if (!list) {
    derivations.set(store, list = []);
  }
  list.push(derivation);
}
function deriveFromOptions(context, keys, derive) {
  register(context.store, {
    from: "options",
    keys,
    derive
  });
}
function deriveState(context, keys, derive, { live: live2 = true } = {}) {
  const { store } = context;
  register(store, {
    from: "state",
    keys,
    derive
  });
  store.subscribe((liveOnly) => {
    if (liveOnly && !live2) {
      return;
    }
    const patch = derive(store.get());
    if (patch) {
      store.set(patch);
    }
  });
}
function withDerived(store, options, synced, state) {
  const list = derivations.get(store);
  if (!list) {
    return synced;
  }
  let result = synced ?? {};
  let copied = !synced;
  let hasKeys = !!synced;
  for (let index = 0; index < list.length; index++) {
    const derivation = list[index];
    if (!synced && derivation.from === "state") {
      continue;
    }
    const next = hasKeys ? { ...state, ...result } : state;
    const derived = derivation.from === "state" ? store.view(next, () => derivation.derive(next)) : derivation.derive(result, state, options);
    if (!derived && derivation.from === "options") {
      continue;
    }
    if (!copied) {
      result = { ...result };
      copied = true;
    }
    for (let keyIndex = 0; keyIndex < derivation.keys.length; keyIndex++) {
      const key = derivation.keys[keyIndex];
      if (derived && key in derived) {
        result[key] = derived[key];
        hasKeys = true;
      } else if (derivation.from === "state") {
        result[key] = next[key];
        hasKeys = true;
      }
    }
  }
  return hasKeys ? result : void 0;
}
var derives = (store) => derivations.has(store);

// node_modules/@ui-sdk/core/dist/foundation/platform/scrollbar.js
function onScrollbar(point, box) {
  const { x, y } = point;
  const { borders } = box;
  const inBorders = x >= borders.left && x < box.width - borders.right && y >= borders.top && y < box.height - borders.bottom;
  const inPadding = x >= box.clientLeft && x < box.clientLeft + box.clientWidth && y >= box.clientTop && y < box.clientTop + box.clientHeight;
  return inBorders && !inPadding;
}
function pressedScrollbar(event, target) {
  if (!(target instanceof Element)) {
    return false;
  }
  const doc = target.ownerDocument;
  if (target === doc.documentElement) {
    return event.clientX >= target.clientWidth || event.clientY >= target.clientHeight;
  }
  if (target.clientWidth === 0 && target.clientHeight === 0) {
    return false;
  }
  const rect = target.getBoundingClientRect();
  const style = getComputedStyle(target);
  return onScrollbar(
    { x: event.clientX - rect.left, y: event.clientY - rect.top },
    {
      width: rect.width,
      height: rect.height,
      clientLeft: target.clientLeft,
      clientTop: target.clientTop,
      clientWidth: target.clientWidth,
      clientHeight: target.clientHeight,
      borders: {
        top: parseFloat(style.borderTopWidth) || 0,
        right: parseFloat(style.borderRightWidth) || 0,
        bottom: parseFloat(style.borderBottomWidth) || 0,
        left: parseFloat(style.borderLeftWidth) || 0
      }
    }
  );
}

// node_modules/@ui-sdk/core/dist/foundation/platform/layers.js
var _a12;
var realm = globalThis[_a12 = /* @__PURE__ */ Symbol.for("ui-sdk.layers@2")] ?? (globalThis[_a12] = {
  stack: [],
  listening: /* @__PURE__ */ new Map()
});
function persistent() {
  return realm.persistent ?? (realm.persistent = /* @__PURE__ */ new Set());
}
function inPersistentLayer(target) {
  for (const el of persistent()) {
    if (composedContains(el, target)) {
      return true;
    }
  }
  return false;
}
function persistentLayers() {
  return [...persistent()].filter((el) => el.isConnected);
}
function layerCount() {
  return realm.pushed ?? 0;
}
function openedSince(order) {
  return active().some((layer) => (layer.order ?? 0) > order);
}
function active() {
  return realm.stack.filter((layer) => layer.active());
}
function activeLayers() {
  return active();
}
function lastEscape() {
  return realm.escapeAt ?? -Infinity;
}
function insideTree(layer, target, event) {
  return insideTreeAt(layer, composedHops(target), event);
}
function insideTreeAt(layer, hops, event) {
  if (hops.some((hop) => layer.contains(hop, event))) {
    return true;
  }
  return active().some(
    (other) => other.parent === layer && (hops.some((hop) => other.covers?.(hop)) || insideTreeAt(other, hops, event))
  );
}
function listen(doc, win) {
  let swallowClick = false;
  let touch;
  let pending;
  function plan(event, target, point) {
    const dismissed = [];
    let consume = false;
    if (inPersistentLayer(target)) {
      return { dismissed, consume };
    }
    for (const layer of [...realm.stack].reverse()) {
      if (layer.active()) {
        if (insideTree(layer, target, event)) {
          break;
        }
        if (layer.modal !== false) {
          consume = true;
        }
        dismissed.push(layer);
        if (layer.shield) {
          break;
        }
      } else if (layer.exiting?.()) {
        if (insideTree(layer, target, event)) {
          break;
        }
        if (layer.modal === false) {
          continue;
        }
        if (layer.overBackdrop?.(point.x, point.y)) {
          consume = true;
        }
        break;
      }
    }
    return { dismissed, consume };
  }
  function dismiss(event, target, point) {
    const { dismissed, consume } = plan(event, target, point);
    for (const layer of dismissed) {
      layer.onOutsidePress?.(event);
    }
    return consume;
  }
  const offPointerDown = on(
    win,
    "pointerdown",
    (event) => {
      swallowClick = false;
      const target = event.composedPath()[0];
      if (event.pointerType === "touch") {
        touch = { x: event.clientX, y: event.clientY, target };
        return;
      }
      touch = void 0;
      pending = void 0;
      if (pressedScrollbar(event, target)) {
        return;
      }
      const point = { x: event.clientX, y: event.clientY };
      const { dismissed, consume } = plan(event, target, point);
      if (dismissed[0]?.outsidePress === "click") {
        if (event.button !== 0) {
          return;
        }
        pending = { layer: dismissed[0], target, point };
        if (consume) {
          event.preventDefault();
          swallowClick = true;
        }
        return;
      }
      if (consume) {
        event.preventDefault();
        swallowClick = true;
      }
      for (const layer of dismissed) {
        layer.onOutsidePress?.(event);
      }
    },
    { capture: true }
  );
  const offPointerUp = on(
    win,
    "pointerup",
    (event) => {
      const press2 = pending;
      pending = void 0;
      if (!press2 || !press2.layer.active()) {
        return;
      }
      if (insideTree(press2.layer, event.composedPath()[0], event)) {
        return;
      }
      dismiss(event, press2.target, press2.point);
    },
    { capture: true }
  );
  const offClick = on(
    win,
    "click",
    (event) => {
      if (swallowClick && event.detail) {
        swallowClick = false;
        event.preventDefault();
        event.stopPropagation();
        return;
      }
      swallowClick = false;
      if (!touch) {
        return;
      }
      const press2 = touch;
      touch = void 0;
      if (Math.hypot(event.clientX - press2.x, event.clientY - press2.y) > 10) {
        return;
      }
      if (dismiss(event, press2.target, { x: press2.x, y: press2.y })) {
        event.preventDefault();
        event.stopPropagation();
      }
    },
    { capture: true }
  );
  const offKey = on(doc, "keydown", (event) => escapeTop(doc, event));
  const offBlur = on(win, "blur", (event) => {
    for (const layer of active().reverse()) {
      layer.onBlur?.(event);
    }
  });
  return () => {
    offPointerDown();
    offPointerUp();
    offKey();
    offBlur();
    if (!swallowClick) {
      return offClick();
    }
    const off = () => (offClick(), offNext(), offSwallowed());
    const offNext = on(win, "pointerdown", off, { capture: true });
    const offSwallowed = on(win, "click", off, { capture: true });
  };
}
function layerContains(layer, target) {
  return insideTree(layer, target);
}
function findLayer(target) {
  const hops = composedHops(target);
  return active().reverse().find((layer) => hops.some((hop) => layer.contains(hop)));
}
function markClosed(target) {
  realm.closed = target;
  setTimeout(() => {
    if (realm.closed === target) {
      realm.closed = void 0;
    }
  });
}
function lastClosed() {
  return realm.closed;
}
function report() {
  if (!dev) {
    return;
  }
  emit({
    type: "layers",
    stack: realm.stack.map((layer) => ({
      component: layer.component ?? "popup",
      id: layer.id ?? "",
      modal: layer.modal,
      blocking: !!layer.blocking,
      el: layer.el
    }))
  });
}
function listenIn(doc) {
  const win = doc.defaultView;
  if (!win) {
    return () => {
    };
  }
  let entry = realm.listening.get(doc);
  if (!entry) {
    realm.listening.set(doc, entry = { layers: 0, stop: listen(doc, win) });
  }
  const current = entry;
  current.layers++;
  return () => {
    if (--current.layers > 0) {
      return;
    }
    realm.listening.delete(doc);
    current.stop();
  };
}
function documentOf(layer) {
  return layer.el?.ownerDocument ?? document;
}
function escapeTop(doc, event, from) {
  if (event.key !== "Escape" || event.defaultPrevented || isComposing(event)) {
    return;
  }
  const top = active().filter((layer) => documentOf(layer) === doc).at(-1);
  if (!top?.onEscape || top.takesEscape?.() === false || from && top !== from) {
    return;
  }
  realm.escapeAt = performance.now();
  top.onEscape(event);
}
function escapeLayer(layer, event) {
  escapeTop(documentOf(layer), event, layer);
}
function pushLayer(layer) {
  realm.pushed = (realm.pushed ?? 0) + 1;
  layer.order = realm.pushed;
  realm.stack.push(layer);
  const stopListening = listenIn(documentOf(layer));
  report();
  let popped = false;
  return () => {
    if (popped) {
      return;
    }
    popped = true;
    const index = realm.stack.indexOf(layer);
    if (index !== -1) {
      realm.stack.splice(index, 1);
    }
    stopListening();
    report();
  };
}

// node_modules/@ui-sdk/core/dist/foundation/popups/modal.js
var _a13;
var shared = globalThis[_a13 = /* @__PURE__ */ Symbol.for("ui-sdk.modal@2")] ?? (globalThis[_a13] = {
  holders: /* @__PURE__ */ new WeakMap(),
  thaw: /* @__PURE__ */ new WeakMap(),
  inert: /* @__PURE__ */ new WeakMap()
});
var watches = shared.watches ?? (shared.watches = /* @__PURE__ */ new WeakMap());
function lockScroll(doc = document, modal) {
  const token = {};
  let tokens = shared.holders.get(doc);
  if (!tokens) {
    shared.holders.set(doc, tokens = /* @__PURE__ */ new Set());
  }
  if (!tokens.size) {
    shared.thaw.set(doc, freezeScroller(doc));
  }
  tokens.add(token);
  const unguard = modal && isIOS() ? guardTouch(modal) : void 0;
  return () => {
    if (!tokens.delete(token)) {
      return;
    }
    unguard?.();
    if (tokens.size) {
      return;
    }
    shared.thaw.get(doc)?.();
    shared.thaw.delete(doc);
  };
}
function scrollLockStyles({
  scrollbar,
  gutter,
  padding
}) {
  const styles2 = {
    overflow: "hidden",
    // Smooth scrolling would animate when the lock lifts.
    "scroll-behavior": "auto"
  };
  if (scrollbar > 0) {
    if (gutter) {
      styles2["scrollbar-gutter"] = "stable";
    } else {
      styles2["padding-right"] = `${padding + scrollbar}px`;
    }
  }
  return styles2;
}
function freezeScroller(doc) {
  const { scroller, gutter, padding } = early.get(doc) ?? measureScroller(doc);
  const styles2 = scrollLockStyles({
    scrollbar: gutter,
    gutter: typeof CSS !== "undefined" && CSS.supports("scrollbar-gutter", "stable"),
    padding
  });
  const restores2 = Object.entries(styles2).map(
    ([name, value]) => setStyle(scroller, name, value)
  );
  if (gutter > 0) {
    restores2.push(
      setStyle(doc.documentElement, "--scrollbar-width", `${gutter}px`)
    );
  }
  return () => restores2.forEach((restore) => restore());
}
var early = /* @__PURE__ */ new WeakMap();
function measureScrollerEarly(doc) {
  if (early.has(doc)) {
    return;
  }
  early.set(doc, measureScroller(doc));
  setTimeout(() => early.delete(doc));
}
function measureScroller(doc) {
  const view = doc.defaultView ?? window;
  const scroller = documentScroller(doc, view);
  const computed = view.getComputedStyle(scroller);
  return {
    scroller,
    gutter: gutterWidth(scroller, doc, view, computed),
    padding: parseFloat(computed.paddingRight) || 0
  };
}
function documentScroller(doc, view) {
  const { body, documentElement: root } = doc;
  if (!body || view.getComputedStyle(root).overflowY === "visible") {
    return root;
  }
  return /auto|scroll/.test(view.getComputedStyle(body).overflowY) ? body : root;
}
function gutterWidth(scroller, doc, view, computed) {
  if (scroller === doc.documentElement) {
    return view.innerWidth - scroller.clientWidth;
  }
  const borders = (parseFloat(computed.borderLeftWidth) || 0) + (parseFloat(computed.borderRightWidth) || 0);
  return scroller.offsetWidth - scroller.clientWidth - borders;
}
function canScroll(el, view) {
  const style = view.getComputedStyle(el);
  const vertical = /auto|scroll/.test(style.overflowY) && el.scrollHeight > el.clientHeight;
  const horizontal = /auto|scroll/.test(style.overflowX) && el.scrollWidth > el.clientWidth;
  return vertical || horizontal;
}
function insideScroller(el, view) {
  const { body, documentElement } = el.ownerDocument;
  for (let node = el; node && node !== body && node !== documentElement; node = node.parentElement) {
    if (canScroll(node, view)) {
      return true;
    }
  }
  return false;
}
function touchOwner(start) {
  if (start.fingers > 1 || start.zoomed) {
    return "browser";
  }
  if (start.scroller || start.slider || start.selecting) {
    return "element";
  }
  return "page";
}
var guardRule = "@layer ui-sdk { [data-scroll-guard], [data-scroll-guard] * { overscroll-behavior: contain } }";
var tapSlop = 8;
function guardTouch(modal) {
  const doc = modal.ownerDocument;
  const view = doc.defaultView ?? window;
  writeStyle(doc, "ui-sdk-scroll-guard", guardRule);
  const marked = !modal.hasAttribute("data-scroll-guard");
  if (marked) {
    modal.setAttribute("data-scroll-guard", "");
  }
  let owner = "browser";
  let start = { x: 0, y: 0 };
  let stopped = false;
  let tap = true;
  const offStart = on(
    doc,
    "touchstart",
    (event) => {
      const target = event.target instanceof Element ? event.target : null;
      const touch = event.touches[0];
      start = { x: touch?.clientX ?? 0, y: touch?.clientY ?? 0 };
      stopped = false;
      tap = true;
      owner = touchOwner({
        fingers: event.touches.length,
        zoomed: (view.visualViewport?.scale ?? 1) !== 1,
        scroller: !!target && insideScroller(target, view),
        slider: !!target?.closest('input[type="range"]'),
        selecting: doc.getSelection()?.type === "Range"
      });
    },
    { capture: true, passive: true }
  );
  const offMove = on(
    doc,
    "touchmove",
    (event) => {
      const touch = event.touches[0];
      if (!touch || Math.hypot(touch.clientX - start.x, touch.clientY - start.y) > tapSlop) {
        tap = false;
      }
      if (owner === "page" && event.cancelable) {
        event.preventDefault();
        stopped = true;
      }
    },
    { passive: false }
  );
  const offEnd = on(
    doc,
    "touchend",
    (event) => {
      const target = event.target;
      if (event.defaultPrevented || !stopped || !tap || !event.cancelable || !(target instanceof view.Element)) {
        return;
      }
      event.preventDefault();
      target.closest("input, textarea, select, [contenteditable]")?.focus();
      if (target instanceof view.HTMLElement) {
        target.click();
      } else {
        target.dispatchEvent(
          new view.MouseEvent("click", {
            bubbles: true,
            cancelable: true,
            composed: true
          })
        );
      }
    },
    { passive: false }
  );
  return () => {
    offStart();
    offMove();
    offEnd();
    if (marked) {
      modal.removeAttribute("data-scroll-guard");
    }
  };
}
var liveRegions = '[aria-live]:not([aria-live="off"]):not([data-slot="carousel-content"]),[role="status"],[role="alert"],[role="log"],output';
function parentOf(node) {
  const parent = node.parentNode;
  return parent instanceof ShadowRoot ? parent.host : parent;
}
function applyInert(keep2) {
  const doc = keep2[0]?.ownerDocument ?? document;
  const all = [
    ...keep2,
    ...Array.from(doc.querySelectorAll(liveRegions)),
    ...persistentLayers()
  ];
  const targets = all.filter(
    (el) => !all.some((other) => other !== el && other.contains(el))
  );
  const keepSet = /* @__PURE__ */ new Set();
  for (const el of targets) {
    for (let node = el; node; node = parentOf(node)) {
      keepSet.add(node);
    }
  }
  const changed = [];
  for (const el of targets) {
    for (let node = el; node && node !== doc.body; node = parentOf(node)) {
      for (const sibling of Array.from(
        node.parentNode?.children ?? []
      )) {
        if (keepSet.has(sibling) || !(sibling instanceof HTMLElement)) {
          continue;
        }
        const count = shared.inert.get(sibling) ?? (sibling.inert ? Infinity : 0);
        if (count === Infinity) {
          continue;
        }
        if (count === 0) {
          watches.get(sibling)?.();
          watches.delete(sibling);
          sibling.inert = true;
        }
        if (!watches.has(sibling)) {
          watchInert(sibling);
        }
        shared.inert.set(sibling, count + 1);
        changed.push(sibling);
      }
    }
  }
  return () => {
    for (const el of changed) {
      const count = shared.inert.get(el);
      if (count === void 0) {
        continue;
      }
      if (count <= 1) {
        const wrote = watches.get(el)?.();
        watches.delete(el);
        if (!wrote) {
          el.inert = false;
        }
        shared.inert.delete(el);
      } else {
        shared.inert.set(el, count - 1);
      }
    }
  };
}
function watchInert(el) {
  const Observer = el.ownerDocument.defaultView?.MutationObserver;
  if (!Observer) {
    return;
  }
  let wrote = false;
  let removed = false;
  const note2 = (records) => {
    wrote || (wrote = records.length > 0);
    removed || (removed = records.some((record2) => record2.oldValue === null));
  };
  const observer = new Observer(note2);
  observer.observe(el, { attributeFilter: ["inert"], attributeOldValue: true });
  watches.set(el, () => {
    note2(observer.takeRecords());
    observer.disconnect();
    return wrote && !removed && el.hasAttribute("inert");
  });
}
function inertOutside(keep2) {
  let current = keep2;
  let release3 = applyInert(current);
  let done = false;
  const swap = (next) => {
    const previous = release3;
    current = next;
    release3 = applyInert(next);
    previous();
  };
  return Object.assign(
    () => {
      if (done) {
        return;
      }
      done = true;
      release3();
    },
    {
      keep(el) {
        if (done) {
          return () => {
          };
        }
        swap([...current, el]);
        return () => {
          if (!done) {
            swap(current.filter((node) => node !== el));
          }
        };
      }
    }
  );
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/trusted.js
var trusted = (event) => event.isTrusted;

// node_modules/@ui-sdk/core/dist/foundation/kernel/modality.js
var modality = "pointer";
var installed = false;
var scheduled = false;
var restoring = false;
var moving = false;
var windowLeft = false;
var lastPointer = "mouse";
var pointerPressed = false;
var forgetPointerPress = () => pointerPressed = false;
var keyTarget = null;
var forgetKeyTarget = () => keyTarget = null;
function noteKey(event) {
  if (event.key !== "Enter" && event.key !== " ") {
    return;
  }
  keyTarget = event.target;
  setTimeout(forgetKeyTarget);
}
function noteKeydown(event) {
  noteKey(event);
  windowLeft = false;
  const modifierOnly = event.metaKey || event.ctrlKey || event.altKey || /^(Meta|Control|Alt|Shift)$/.test(event.key);
  if (event.key === "Tab" || !modifierOnly) {
    modality = "keyboard";
  }
}
function notePress(event) {
  modality = "pointer";
  windowLeft = false;
  if (!("pointerType" in event)) {
    if (!pointerPressed) {
      lastPointer = "touch";
    }
    return;
  }
  pointerPressed = true;
  setTimeout(forgetPointerPress);
  const type = event.pointerType;
  lastPointer = isSyntheticPointer(event) ? "virtual" : type === "touch" || type === "pen" ? type : "mouse";
}
function install() {
  if (installed || typeof document === "undefined") {
    return;
  }
  installed = true;
  document.addEventListener("keydown", noteKeydown, true);
  document.addEventListener("keyup", noteKey, true);
  document.addEventListener("pointerdown", notePress, true);
  document.addEventListener("touchstart", notePress, {
    capture: true,
    passive: true
  });
  window.addEventListener("blur", (event) => {
    if (event.target === window) {
      windowLeft = true;
    }
  });
}
function trackInput() {
  if (installed || scheduled) {
    return;
  }
  scheduled = true;
  queueMicrotask(install);
}
function isSyntheticPointer(event) {
  if (event.type === "pointermove") {
    return false;
  }
  if (event.width === 0 && event.height === 0 && event.pressure === 0) {
    return true;
  }
  return event.pointerType === "mouse" && event.width === 1 && event.height === 1 && event.pressure === 0 && event.detail === 0;
}
function clickSource(event) {
  if (event.detail > 0) {
    return lastPointer;
  }
  const fromKey = !!keyTarget && keyTarget.contains(event.target);
  return fromKey ? "keyboard" : "virtual";
}
var currentSource = () => modality === "keyboard" ? "keyboard" : lastPointer;
function sourceOf(event) {
  install();
  if (!event) {
    return currentSource();
  }
  if (!trusted(event)) {
    return "programmatic";
  }
  if (event.type.startsWith("key")) {
    return "keyboard";
  }
  if (event.type.startsWith("touch")) {
    return "touch";
  }
  if (event.type === "click") {
    return clickSource(event);
  }
  const pointerType = event.pointerType;
  if (pointerType === "mouse" || pointerType === "touch" || pointerType === "pen") {
    return isSyntheticPointer(event) ? "virtual" : pointerType;
  }
  if ("button" in event) {
    return lastPointer;
  }
  return currentSource();
}
function isFocusFromKeyboard() {
  install();
  return modality === "keyboard" && !restoring && !moving && !windowLeft;
}
function restoreFocus(el) {
  install();
  restoring = true;
  try {
    el.focus({ preventScroll: true });
  } finally {
    restoring = false;
  }
}
function moveFocus(el) {
  install();
  moving = true;
  try {
    el.focus({ preventScroll: true });
  } finally {
    moving = false;
  }
}
var modalityOf = (opener) => opener === "pointer" || opener === "touch" ? "pointer" : "keyboard";
function trackModality(el, initial, keys = () => []) {
  let current = initial;
  let last;
  const write = (next) => {
    current = next;
    if (el.getAttribute("data-modality") !== next) {
      el.setAttribute("data-modality", next);
    }
  };
  write(initial);
  const onKey = (event) => {
    if (event.metaKey || event.ctrlKey || /^(Meta|Control|Alt|Shift)$/.test(event.key)) {
      return;
    }
    write("keyboard");
  };
  const onDown = () => write("pointer");
  const onMove = (event) => {
    const point = { x: event.clientX, y: event.clientY };
    const moved = last && Math.hypot(point.x - last.x, point.y - last.y) > 2;
    last = point;
    if (moved && current !== "pointer") {
      write("pointer");
    }
  };
  const targets = [
    el,
    ...keys().filter((target) => !!target)
  ];
  for (const target of targets) {
    target.addEventListener("keydown", onKey, true);
  }
  el.addEventListener("pointerdown", onDown, true);
  el.addEventListener("pointermove", onMove, true);
  return () => {
    for (const target of targets) {
      target.removeEventListener("keydown", onKey, true);
    }
    el.removeEventListener("pointerdown", onDown, true);
    el.removeEventListener("pointermove", onMove, true);
    el.removeAttribute("data-modality");
  };
}

// node_modules/@ui-sdk/core/dist/foundation/popups/popup-behavior.js
var plain = {
  tab: "close",
  blur: "always",
  outsidePress: "pointerdown",
  shield: false,
  keepTrigger: true,
  focusOnMount: false,
  dismissOnFocusLoss: true,
  closeWatcher: false,
  blocking: false,
  movesFocus: true
};
var trapOrFlow = (modal) => modal.trapFocus ? "trap" : "flow";
var popupPresets = {
  // Tab closes it, like a native menu, and so does the window losing focus.
  menu: plain,
  // Like a native select: Tab closes it and focus moves on from the trigger.
  select: plain,
  // Focus stays in the input while the list is open, so Tab is the browser's.
  // The combobox closes the list itself when focus leaves its input.
  combobox: { ...plain, tab: "native" },
  // Part of the page's Tab order unless modal, and it stays open while you
  // switch windows, so work in it can continue.
  popover: { ...plain, tab: trapOrFlow, blur: "iframe" },
  // Waits for the user whatever has focus. A modal one shields the layers
  // beneath, holds focus from the start, keeps its trigger inert, pauses the
  // page's shortcuts and closes on Android's back. Outside presses count once
  // released, so a text selection dragged out of a field doesn't close it.
  dialog: {
    ...plain,
    tab: trapOrFlow,
    blur: "never",
    outsidePress: "click",
    shield: true,
    keepTrigger: false,
    focusOnMount: true,
    dismissOnFocusLoss: false,
    closeWatcher: true,
    blocking: (modal) => modal.inertAndLock
  },
  // Never takes focus and has nothing to Tab to, so the browser moves focus
  // past it. Escape and an outside press close it, and so does leaving the window.
  tooltip: { ...plain, tab: "native", movesFocus: false },
  // Part of the page's Tab order after its trigger, like a non-modal popover,
  // and focus leaving closes it. It's a passing preview, so leaving the window does too.
  hoverCard: { ...plain, tab: "flow" },
  // Site navigation: Tab flows from a trigger into its panel and on to the
  // next item, focus leaving the navigation closes it, and switching windows
  // leaves it as it was.
  navigationMenu: { ...plain, tab: "flow", blur: "never" }
};
function resolveBehavior(preset, overrides) {
  const behavior = { ...popupPresets[preset] };
  for (const key of Object.keys(plain)) {
    const value = overrides[key];
    if (value !== void 0) {
      Object.assign(behavior, { [key]: value });
    }
  }
  return behavior;
}

// node_modules/@ui-sdk/core/dist/foundation/popups/popup-elements.js
var registry = () => {
  var _a18;
  return globalThis[_a18 = /* @__PURE__ */ Symbol.for("ui-sdk.popup-elements@1")] ?? (globalThis[_a18] = /* @__PURE__ */ new WeakMap());
};
function registerPopupElement(el) {
  const elements2 = registry();
  elements2.set(el, (elements2.get(el) ?? 0) + 1);
  let done = false;
  return () => {
    if (done) {
      return;
    }
    done = true;
    const count = (elements2.get(el) ?? 1) - 1;
    if (count > 0) {
      elements2.set(el, count);
    } else {
      elements2.delete(el);
    }
  };
}
function inPopupElement(target) {
  const elements2 = registry();
  for (let node = target; node; node = node.parentNode ?? node.host ?? null) {
    if (elements2.has(node)) {
      return true;
    }
  }
  return false;
}
function ownsEvent(el, event, same = `[data-slot="${el.getAttribute("data-slot")}"]`) {
  return event.target.closest(same) === el;
}

// node_modules/@ui-sdk/core/dist/foundation/focus/tabbable.js
var candidates = [
  "a[href]",
  "area[href]",
  "button",
  "input:not([type='hidden'])",
  "select",
  "textarea",
  "iframe",
  "summary",
  "audio[controls]",
  "video[controls]",
  "[contenteditable]:not([contenteditable='false'])",
  "[tabindex]"
].join(",");
function isTabbable(el) {
  if (!(el instanceof HTMLElement) || el.tabIndex < 0) {
    return false;
  }
  if (el.matches(":disabled") || el.closest("[inert]")) {
    return false;
  }
  const group = el.checked ? [] : radioGroup(el);
  if (group.some((radio) => radio.checked && isTabbable(radio))) {
    return false;
  }
  if (typeof el.checkVisibility === "function") {
    return el.checkVisibility({ visibilityProperty: true });
  }
  return el.getClientRects().length > 0 && getComputedStyle(el).visibility !== "hidden";
}
function radioGroup(el) {
  if (!(el instanceof HTMLInputElement) || el.type !== "radio" || !el.name) {
    return [];
  }
  const scope = el.form ? Array.from(el.form.elements) : Array.from(
    el.getRootNode().querySelectorAll(
      `input[name="${CSS.escape(el.name)}"]`
    )
  );
  return scope.filter(
    (radio) => radio instanceof HTMLInputElement && radio.type === "radio" && radio.name === el.name && radio.form === el.form
  );
}
function tabbables(root) {
  return Array.from(root.querySelectorAll(candidates)).filter(isTabbable);
}
function composedTabbables(root) {
  const ordered2 = (scope) => [
    ...scope.filter((entry) => entry.index > 0).sort((a, b) => a.index - b.index),
    ...scope.filter((entry) => entry.index <= 0)
  ].flatMap((entry) => entry.stops);
  const walk = (nodes, scope) => {
    for (const el of nodes) {
      const index = el.hasAttribute("tabindex") ? el.tabIndex : 0;
      if (el.hasAttribute("inert") || el.shadowRoot && index < 0) {
        continue;
      }
      const stops2 = el.matches(candidates) && !el.shadowRoot?.delegatesFocus && isTabbable(el) ? [el] : [];
      const slotted = el instanceof HTMLSlotElement ? el.assignedElements() : [];
      if (el.shadowRoot || slotted.length) {
        const inner = [];
        walk(el.shadowRoot?.children ?? slotted, inner);
        scope.push({ index, stops: [...stops2, ...ordered2(inner)] });
      } else {
        scope.push({ index, stops: stops2 });
        walk(el.children, scope);
      }
    }
  };
  const top = [];
  walk(root.children, top);
  return top.flatMap((entry) => entry.stops);
}
function positiveTabStops(stops2, root) {
  const slotted = (el) => {
    for (let node = el; node && node !== root; node = node.parentElement) {
      if (node.assignedSlot) {
        return true;
      }
    }
    return false;
  };
  return stops2.filter((el) => el.tabIndex > 0 && !slotted(el)).sort((a, b) => a.tabIndex - b.tabIndex);
}
function nextTabbable(node, skip) {
  const doc = node.ownerDocument ?? document;
  return tabbables(doc.body).find(
    (el) => !el.contains(node) && !skip?.contains(el) && isAfter(node, el)
  );
}
var focusables = 'a[href],button,input:not([type="hidden"]),select,textarea,iframe,summary,[contenteditable]:not([contenteditable="false"]),[tabindex]';
var ownTabStops = /* @__PURE__ */ new WeakSet();
function takesFocus(node, root) {
  const inert = node.closest("[inert]");
  return node.tabIndex >= 0 && !node.matches(":disabled") && !(inert !== root && root.contains(inert));
}
function holdsFocusableNode(node, root) {
  if (!(node instanceof Element)) {
    return false;
  }
  return node.matches(focusables) && takesFocus(node, root) || holdsFocusable(node, root);
}
function holdsFocusable(el, root = el) {
  return Array.from(el.querySelectorAll(focusables)).some(
    (node) => takesFocus(node, root)
  );
}
function bindTabStop(el, wanted, {
  skipWhenHolding = false,
  skipWhenUnwanted = false
} = {}) {
  const authored = el.hasAttribute("tabindex") && !ownTabStops.has(el);
  let holds2 = holdsFocusable(el);
  const check = () => {
    if (authored) {
      return;
    }
    const want = wanted();
    const stop = want && !holds2 ? "0" : skipWhenHolding || skipWhenUnwanted && !want ? "-1" : null;
    if (el.getAttribute("tabindex") === stop) {
      return;
    }
    if (stop === null) {
      el.removeAttribute("tabindex");
      ownTabStops.delete(el);
    } else {
      el.setAttribute("tabindex", stop);
      ownTabStops.add(el);
    }
  };
  check();
  if (typeof MutationObserver === "undefined") {
    return { check, stop: () => {
    } };
  }
  const observer = new MutationObserver((records) => {
    for (const record2 of records) {
      if (record2.target === el && record2.type === "attributes") {
        continue;
      }
      if (record2.type === "attributes" || holds2 && record2.removedNodes.length) {
        holds2 = holdsFocusable(el);
        break;
      }
      if (!holds2) {
        holds2 = Array.from(record2.addedNodes).some(
          (node) => holdsFocusableNode(node, el)
        );
      }
    }
    check();
  });
  observer.observe(el, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: [
      "tabindex",
      "disabled",
      "href",
      "contenteditable",
      "inert"
    ]
  });
  return { check, stop: () => observer.disconnect() };
}

// node_modules/@ui-sdk/core/dist/foundation/popups/frame-guards.js
var hidden = "position:fixed;width:1px;height:1px;opacity:0;pointer-events:none;outline:none";
function guardFrames(popup, trapping) {
  const doc = popup.ownerDocument;
  let frame;
  let guards = [];
  const remove = () => {
    guards.forEach((guard2) => guard2.remove());
    guards = [];
    frame = void 0;
  };
  const guard = () => {
    const el = doc.createElement("span");
    el.tabIndex = 0;
    el.setAttribute("aria-hidden", "true");
    el.style.cssText = hidden;
    return el;
  };
  const watch = () => {
    const active2 = doc.activeElement;
    if (guards.length || !trapping() || !(active2 instanceof HTMLIFrameElement) || !popup.contains(active2)) {
      return;
    }
    frame = active2;
    guards = [guard(), guard()];
    active2.before(guards[0]);
    active2.after(guards[1]);
  };
  const later2 = () => {
    watch();
    setTimeout(watch);
  };
  const offBlur = on(doc.defaultView ?? window, "blur", later2);
  const offFocusOut = on(doc, "focusout", later2);
  const offFocus = on(doc, "focusin", (event) => {
    const side = guards.indexOf(event.target);
    const from = frame;
    remove();
    if (side < 0 || !from) {
      return;
    }
    const stops2 = tabbables(popup);
    const step = side === 0 ? -1 : 1;
    const next = stops2.at((stops2.indexOf(from) + step) % stops2.length);
    (next ?? popup).focus({ preventScroll: true });
  });
  return () => {
    offBlur();
    offFocusOut();
    offFocus();
    remove();
  };
}

// node_modules/@ui-sdk/core/dist/foundation/popups/popup.js
function modalTriple(modal) {
  return {
    consumeOutsidePress: modal === true || modal === "pointer",
    trapFocus: modal === true || modal === "trap-focus",
    inertAndLock: modal === true
  };
}
var openerBySource = {
  mouse: "pointer",
  pen: "pointer",
  touch: "touch",
  keyboard: "keyboard",
  virtual: "keyboard",
  programmatic: "imperative",
  agent: "imperative"
};
var openerOf = (event) => event ? openerBySource[sourceOf(event)] : "imperative";
var looking = /* @__PURE__ */ new Set();
function initialFocusPlan(opener) {
  if (opener === "initial" || opener === "hover") {
    return "none";
  }
  if (opener === "touch") {
    return "popup";
  }
  return "auto";
}
function outsidePressFocus(press2) {
  if (press2.focusable && !press2.consumed) {
    return false;
  }
  return press2.type === "pointerdown" ? "later" : true;
}
var selectableTypes = /* @__PURE__ */ new Set([
  "text",
  "search",
  "url",
  "tel",
  "email",
  "password"
]);
function selectFilled(el) {
  if (el.localName === "input" && selectableTypes.has(el.type) && el.value && el.getAttribute("aria-expanded") !== "true") {
    ;
    el.select();
  }
}
function firstUsable(candidates2, usable2) {
  for (const candidate of candidates2) {
    const value = candidate();
    if (value && usable2(value)) {
      return value;
    }
  }
}
function deriveOpen(context, keys, derive) {
  deriveFromOptions(
    context,
    keys,
    (synced, state) => "open" in synced && synced.open !== state.open ? derive(!!synced.open, state) : void 0
  );
}
function popupTriggerAttrs(state, id, haspopup, key = "", first) {
  const active2 = state.trigger == null || state.trigger === key;
  const open = state.open && active2;
  const named2 = (state.trigger ?? first ?? key) === key;
  return {
    id: named2 ? `${id}-trigger` : void 0,
    "aria-haspopup": haspopup,
    "aria-expanded": String(open),
    "aria-controls": active2 && state.mounted ? `${id}-content` : void 0,
    ...openAttrs(open)
  };
}
function disabledTriggerAttrs(props) {
  const focusable = props.disabled && props.focusableWhenDisabled;
  return {
    disabled: props.disabled && !focusable ? "" : void 0,
    "aria-disabled": focusable ? "true" : void 0,
    "data-disabled": props.disabled ? "" : void 0
  };
}
function popupContentAttrs(state, id) {
  return {
    id: `${id}-content`,
    tabindex: "-1",
    hidden: state.mounted ? void 0 : "",
    ...openAttrs(state.open)
  };
}
var focusableSelector = "a[href],button,input,select,textarea,summary,[tabindex],[contenteditable]";
function resolveTarget(target, root) {
  if (typeof target === "function") {
    return target() ?? void 0;
  }
  if (typeof target === "string") {
    return root.querySelector(target) ?? void 0;
  }
  return target;
}
function usable(el) {
  return el.isConnected && !el.closest("[inert]");
}
function readCaret(selection) {
  const range = selection.getRangeAt(0).cloneRange();
  const backward = !range.collapsed && selection.anchorNode === range.endContainer && selection.anchorOffset === range.endOffset;
  return { range, backward };
}
function focusIsLost() {
  const active2 = activeElement();
  return !active2 || active2 === active2.ownerDocument.body || !usable(active2) || active2.checkVisibility?.() === false;
}
function outsideBox(point, rect) {
  return point.x < rect.left || point.x > rect.right || point.y < rect.top || point.y > rect.bottom;
}
function focusedFrom(el) {
  return el.getRootNode().activeElement;
}
var resets = () => {
  var _a18;
  return globalThis[_a18 = /* @__PURE__ */ Symbol.for("ui-sdk.popover-reset@2")] ?? (globalThis[_a18] = /* @__PURE__ */ new WeakMap());
};
function resetPopoverStyles(doc, selectors) {
  let reset = resets().get(doc);
  if (!reset) {
    resets().set(doc, reset = { selectors: /* @__PURE__ */ new Set(), css: "" });
  }
  const known = reset.selectors;
  if (!selectors.every((selector) => known.has(selector))) {
    selectors.forEach((selector) => known.add(selector));
    const list = (all) => all.map((selector) => `${selector}[popover]`).join(", ");
    const backdrops = [...known].filter(
      (selector) => selector.endsWith('-backdrop"]')
    );
    const cover = backdrops.length ? ` :where(${list(backdrops)}) { inset: 0 }` : "";
    reset.css = `@layer ui-sdk { :where(${list([...known])}) { inset: auto; width: auto; height: auto; max-width: none; max-height: none; margin: 0; padding: 0; border: 0; overflow: visible; color: inherit; background: none }${cover} }`;
  }
  if (reset.css) {
    writeStyle(doc, "ui-sdk-popover-reset", reset.css);
  }
}
var prepared = /* @__PURE__ */ new WeakSet();
function prepareReset(selectors) {
  if (!isBrowser || prepared.has(selectors)) {
    return;
  }
  prepared.add(selectors);
  ahead(() => {
    resetPopoverStyles(document, selectors);
    enforceHidden(document);
  });
}
function watchClose(close) {
  const Watcher = globalThis.CloseWatcher;
  if (!Watcher || !/Android/.test(navigator.userAgent)) {
    return;
  }
  let watcher;
  try {
    watcher = new Watcher();
  } catch {
    return;
  }
  watcher.addEventListener("close", (event) => {
    if (performance.now() - lastEscape() < 100) {
      return;
    }
    close(event);
  });
  return () => watcher?.destroy();
}
var layerParts = /* @__PURE__ */ new WeakMap();
var freezing = /* @__PURE__ */ new WeakSet();
var showsAgain = /* @__PURE__ */ new WeakMap();
function above(layer, modal) {
  for (let up = layer; up; up = up.parent) {
    if (up === modal || freezing.has(up) && (up.order ?? 0) > (modal.order ?? 0)) {
      return true;
    }
  }
  return false;
}
function createPopupLayer(options) {
  const behavior = resolveBehavior(options.preset, options);
  const tabMode = () => typeof behavior.tab === "function" ? behavior.tab(options.modal()) : behavior.tab;
  const { store } = options;
  let bound;
  let shown;
  let layer;
  let closedByPress = false;
  let stopExit;
  let releaseInert;
  let releaseWatcher;
  let opener = store.get().open ? "initial" : "imperative";
  let focusPending = behavior.focusOnMount && store.get().open;
  let enterPending = false;
  let openedOnPress = false;
  let openedByKey = false;
  let returnMode = true;
  let quiet = false;
  let before;
  let tabbing = false;
  let caret;
  let openedWithoutTrigger = store.get().open;
  let upstream = () => void 0;
  let path = [];
  const returnTrigger = options.returnTrigger ?? options.trigger;
  let place2;
  let checkPlacement;
  let remodal;
  let observer;
  const complete = (open, closed) => options.onOpenChangeComplete?.(open, closed);
  const mountedAs = (open) => open || !!shown?.el && isBrowser;
  deriveOpen(
    { store },
    ["mounted"],
    (open) => mountedAs(open) === open ? { mounted: open } : void 0
  );
  function openedFrom(focused) {
    before = focused;
    const selection = focused?.isContentEditable ? focused.ownerDocument.getSelection() : null;
    caret = selection?.rangeCount && focused.contains(selection.anchorNode) ? readCaret(selection) : void 0;
    const openerLayer = before && findLayer(before);
    const openerTarget = openerLayer ? void 0 : lastClosed();
    upstream = openerLayer?.returnTarget ?? (() => openerTarget);
  }
  let wasOpen = store.get().open;
  store.subscribe(() => {
    const { open } = store.get();
    if (open === wasOpen) {
      return;
    }
    wasOpen = open;
    if (open) {
      observer?.(true);
      options.onOpenChange?.(true);
      stopExit?.();
      stopExit = void 0;
      if (shown) {
        for (const part of [shown.el, shown.backdrop]) {
          if (part) {
            writeOpen(part, true);
          }
        }
      }
      const from2 = options.trigger();
      quiet = opener === "imperative" && !!from2 && looking.has(from2);
      focusPending = !quiet;
      enterPending = true;
      returnMode = true;
      const active22 = isBrowser ? activeElement() : null;
      openedFrom(
        active22 && active22 !== active22.ownerDocument.body ? active22 : void 0
      );
      const trigger2 = returnTrigger();
      openedWithoutTrigger = opener === "imperative" || openedByKey && !!before && !findLayer(before) && !lastClosed() && !(trigger2 && composedContains(trigger2, before));
      const exiting2 = !!shown;
      store.set({ mounted: true });
      if (bound) {
        if (exiting2) {
          hide4();
        }
        show();
      } else if (!isBrowser) {
        enterPending = false;
        complete(true);
      }
      return;
    }
    const mode = behavior.movesFocus && !quiet && returnMode;
    returnMode = true;
    focusPending = false;
    enterPending = false;
    opener = "imperative";
    openedByKey = false;
    const closed = observer?.(false);
    closedByPress = closed?.reason === "outside-press";
    const el = shown?.el;
    if (layer) {
      markClosed(returnTarget());
    }
    const from = upstream;
    const range = caret;
    caret = void 0;
    if (!el || !isBrowser) {
      options.onOpenChange?.(false, closed);
      store.set({ mounted: false });
      complete(false, closed);
      return;
    }
    const active2 = activeElement();
    const trigger = options.trigger();
    const hadFocus = !active2 || active2 === el.ownerDocument.body || composedContains(el, active2) || !!layer && layerContains(layer, active2) && !(trigger && composedContains(trigger, active2));
    options.onOpenChange?.(false, closed);
    bound?.config.onClose?.();
    const order = layerCount();
    const setting = options.finalFocus?.() ?? "trigger";
    const exiting = [el, ...shown?.backdrop ? [shown.backdrop] : []];
    exiting.forEach((target) => writeOpen(target, false));
    let ended = false;
    const stop = animateOutTogether(exiting, () => {
      ended = true;
      stopExit = void 0;
      store.set({ mounted: false });
      hide4();
      complete(false, closed);
    });
    if (!ended) {
      stopExit = stop;
    }
    releaseInert?.();
    releaseInert = void 0;
    releaseWatcher?.();
    releaseWatcher = void 0;
    if (!mode || !hadFocus) {
      return;
    }
    if (mode === true) {
      returnFocus(el, from, false, range, setting);
      const target = activeElement();
      setTimeout(() => {
        if (target && !target.isConnected && focusIsLost() && !openedSince(order)) {
          returnFocus(el, from, false, void 0, setting);
        }
      });
      return;
    }
    if (mode === "unless-moved") {
      queueMicrotask(() => {
        const now = activeElement();
        const moved = !!now && now !== el.ownerDocument.body && !composedContains(el, now);
        if (!moved && !openedSince(order)) {
          returnFocus(el, from, false, range, setting);
        }
      });
      return;
    }
    const settle = () => {
      off();
      clearTimeout(fallback);
      setTimeout(() => {
        const active22 = activeElement();
        if (!active22 || active22 === el.ownerDocument.body) {
          returnFocus(el, from, false, range, setting);
        }
      });
    };
    const off = on(window, "pointerup", settle, { capture: true });
    const fallback = setTimeout(settle, 1e3);
  });
  function returnChain(el, take, from = upstream, strict = false) {
    const inherited = () => from(take, strict);
    const nearby = () => neighbour(el, strict);
    return openedWithoutTrigger ? [() => before, inherited, returnTrigger, nearby, options.trigger] : [returnTrigger, () => before, inherited, nearby, options.trigger];
  }
  let resolving = false;
  function returnTarget(take = usable, strict = false) {
    if (resolving) {
      return;
    }
    resolving = true;
    try {
      return firstUsable(returnChain(shown?.el, take, upstream, strict), take);
    } finally {
      resolving = false;
    }
  }
  function neighbour(el, strict = false) {
    const trigger = path[0]?.node;
    if (trigger?.isConnected && !el?.contains(trigger)) {
      for (const node of [
        ...path.slice(1).map((step2) => step2.node),
        trigger.ownerDocument.body
      ]) {
        const list = tabbables(node).filter(
          (candidate) => !el?.contains(candidate)
        );
        const found2 = list.find(
          (candidate) => isAfter(trigger, candidate) && !trigger.contains(candidate)
        ) ?? list.filter((candidate) => isAfter(candidate, trigger)).pop();
        if (found2) {
          return found2;
        }
      }
      return;
    }
    const index = path.findIndex(
      (step2, i) => !step2.node.isConnected && path[i + 1]?.node.isConnected
    );
    if (index === -1) {
      return;
    }
    const step = path[index];
    const next = step.next?.deref();
    const previous = step.previous?.deref();
    const parent = path[index + 1].node;
    const inPlace = (sibling) => !!sibling?.isConnected && sibling.parentNode === parent;
    const closed = inPlace(next) ? next.previousElementSibling === (step.previous ? previous : null) : !step.next && (step.previous ? inPlace(previous) && !previous.nextElementSibling : !parent.firstElementChild);
    if (strict && !closed) {
      return;
    }
    const from = (node, candidate) => node.contains(candidate) || isAfter(node, candidate);
    const after = inPlace(next) ? (candidate) => from(next, candidate) : inPlace(previous) ? (candidate) => isAfter(previous, candidate) && !previous.contains(candidate) : (candidate) => from(parent, candidate);
    for (const { node } of path.slice(index + 1)) {
      const list = tabbables(node).filter(
        (candidate) => !el?.contains(candidate)
      );
      const prior = inPlace(previous) ? list.filter(
        (candidate) => !from(previous, candidate) || previous.contains(candidate)
      ).pop() : void 0;
      const found2 = list.find(after) ?? prior ?? list[0];
      if (found2) {
        return found2;
      }
    }
  }
  function returnFocus(el, from, strict = false, range, setting = options.finalFocus?.() ?? "trigger") {
    if (setting === "none") {
      return;
    }
    const take = (target) => {
      if (!usable(target) || el.contains(target)) {
        return false;
      }
      const selection = target.ownerDocument.getSelection();
      const kept = range && target === before ? selection?.rangeCount && target.contains(selection.anchorNode) ? readCaret(selection) : range : void 0;
      restoreFocus(target);
      if (activeElement() !== target) {
        return false;
      }
      if (kept && target.contains(kept.range.startContainer)) {
        const { startContainer, startOffset, endContainer, endOffset } = kept.range;
        if (kept.backward) {
          selection?.setBaseAndExtent(
            endContainer,
            endOffset,
            startContainer,
            startOffset
          );
        } else {
          selection?.setBaseAndExtent(
            startContainer,
            startOffset,
            endContainer,
            endOffset
          );
        }
      }
      return true;
    };
    const chain = returnChain(el, take, from, strict);
    if (setting !== "trigger") {
      chain.unshift(() => resolveTarget(setting, el.ownerDocument));
    }
    firstUsable(chain, take);
  }
  function initialFocus(resolve, chosen) {
    if (!focusPending || !shown || !store.get().open || !behavior.movesFocus) {
      return;
    }
    focusPending = false;
    const planned = initialFocusPlan(opener);
    const plan = opener === "initial" && behavior.focusOnMount || planned === "popup" && chosen?.() ? "auto" : planned;
    if (plan === "none") {
      return;
    }
    const run = () => {
      if (!shown || !store.get().open) {
        return;
      }
      const target = plan === "popup" ? shown.el : resolve?.();
      if (!target) {
        return;
      }
      moveFocus(target);
      if (!shown || !store.get().open) {
        return;
      }
      const active2 = activeElement();
      if (!active2 || !composedContains(target, active2) && !composedContains(shown.el, active2)) {
        moveFocus(shown.el);
        return;
      }
      selectFilled(target);
    };
    if (openedOnPress) {
      requestAnimationFrame(() => {
        const active2 = activeElement();
        if (!shown || !active2 || !composedContains(shown.el, active2)) {
          run();
        }
      });
    } else {
      run();
    }
  }
  function attach2(el, config2, binding) {
    const cleanups = [];
    const trigger = options.trigger();
    const host2 = config2.host?.() ?? el;
    if (opener === "initial" && !before) {
      const active2 = activeElement();
      openedFrom(
        active2 && active2 !== active2.ownerDocument.body && !composedContains(el, active2) ? active2 : void 0
      );
    }
    const wasHidden = el.hasAttribute("hidden");
    el.removeAttribute("hidden");
    host2.removeAttribute("hidden");
    const backdrop = shown?.backdrop;
    if (backdrop) {
      const stop = showBackdrop(backdrop, config2.inline);
      cleanups.push(() => {
        stop();
        hideBackdrop(backdrop);
      });
    }
    if (!config2.inline) {
      host2.setAttribute("popover", "manual");
      try {
        host2.showPopover();
      } catch {
      }
    }
    if (binding || wasHidden) {
      entering.add(el);
    }
    if (config2.position && options.position) {
      const placement2 = options.position(
        () => config2.anchor?.() ?? options.trigger(),
        el,
        config2.position,
        // Nothing shows the popup's place, but it would still take the next
        // Escape or outside press, and come back open with its anchor.
        () => options.close("anchor-hidden", { focus: false })
      );
      place2 = placement2.place;
      checkPlacement = placement2.follow;
      cleanups.push(placement2, () => place2 = checkPlacement = void 0);
      if (config2.rendered) {
        cleanups.push(config2.rendered(placement2.follow));
      }
    }
    if (!config2.inline && !supportsTopLayer() && !host2.style.zIndex) {
      host2.style.zIndex = "2147483000";
    }
    cleanups.push(
      animateIn(
        el,
        enterPending ? () => {
          enterPending = false;
          complete(true);
        } : void 0
      )
    );
    trackInput();
    let modal = quiet ? modalTriple(false) : options.modal();
    const blur = behavior.blur;
    const persistent2 = options.persistent?.() ?? [];
    const pressedBackdrop = (target, event) => target === el && !!event && "clientX" in event && outsideBox(
      { x: event.clientX, y: event.clientY },
      el.getBoundingClientRect()
    );
    const returnsTo = returnTrigger() ?? (!trigger && before?.isConnected ? before : void 0);
    if (returnsTo || !trigger) {
      path = [];
    }
    for (let node = returnsTo ?? null; node && node !== el.ownerDocument.body; node = node.parentElement) {
      const { nextElementSibling: next, previousElementSibling: previous } = node;
      path.push({
        node,
        next: next && new WeakRef(next),
        previous: previous && new WeakRef(previous)
      });
    }
    const own2 = {
      parent: options.parent?.() ?? (trigger && findLayer(trigger)),
      active: () => store.get().open,
      exiting: () => !store.get().open && store.get().mounted,
      modal: modal.consumeOutsidePress,
      blocking: typeof behavior.blocking === "function" ? behavior.blocking(modal) : behavior.blocking,
      outsidePress: behavior.outsidePress,
      shield: behavior.shield,
      component: options.owner?.component,
      id: options.owner?.id,
      el,
      covers: (target) => host2.contains(target),
      contains: (target, event) => el.contains(target) && !pressedBackdrop(target, event) || persistent2.some((node) => node.contains(target)) || (options.contains ? options.contains(target, event) : !!options.trigger()?.contains(target)),
      overBackdrop: (x, y) => closedByPress && !!shown?.backdrop && !outsideBox({ x, y }, shown.backdrop.getBoundingClientRect()) && outsideBox({ x, y }, el.getBoundingClientRect()),
      returnTarget,
      onOutsidePress: (event) => {
        const target = event.composedPath()[0];
        options.close("outside-press", {
          event,
          focus: outsidePressFocus({
            type: event.type,
            focusable: !!target?.closest?.(focusableSelector),
            consumed: modal.consumeOutsidePress
          })
        });
      },
      takesEscape: options.takesEscape,
      onEscape: (event) => {
        event.preventDefault();
        if (options.onEscape) {
          options.onEscape(event);
        } else {
          options.close("escape-key", { event, focus: true });
        }
      },
      onBlur: blur === "never" ? void 0 : blur === "always" ? (event) => options.close("window-blur", { event, focus: false }) : (
        // A click into an iframe never reaches the page.
        ((event) => setTimeout(() => {
          const active2 = focusedFrom(el) ?? el.ownerDocument.activeElement;
          if (active2?.tagName === "IFRAME" && !el.contains(active2)) {
            options.close("focus-out", { event, focus: false });
          }
        }))
      )
    };
    layer = own2;
    layerParts.set(own2, [el, ...backdrop ? [backdrop] : []]);
    cleanups.push(pushLayer(own2));
    showsAgain.set(own2, {
      inside: (outer) => outer.contains(el) || !!trigger && outer.contains(trigger),
      again: () => {
        const focused = activeElement();
        hide4();
        for (const part of [host2, backdrop]) {
          try {
            part?.hidePopover();
          } catch {
          }
        }
        show();
        if (focused && focused !== activeElement()) {
          ;
          focused.focus({ preventScroll: true });
        }
      }
    });
    if (modal.inertAndLock) {
      freezing.add(own2);
    }
    for (const onShow of [options.onShow, config2.onShow]) {
      const cleanup = onShow?.(own2);
      if (cleanup) {
        cleanups.push(cleanup);
      }
    }
    let releaseLock;
    let releaseOwnInert;
    let pendingFreeze;
    const freezePage = () => {
      const keep2 = [
        el,
        ...shown?.backdrop ? [shown.backdrop] : [],
        ...persistent2
      ];
      if (trigger && behavior.keepTrigger) {
        keep2.push(trigger);
      }
      for (const layer2 of activeLayers()) {
        if (layer2 !== own2 && above(layer2, own2)) {
          keep2.push(...layerParts.get(layer2) ?? []);
        }
      }
      releaseLock = lockScroll(el.ownerDocument, el);
      const inert = inertOutside(keep2);
      own2.keep = inert.keep;
      releaseInert = releaseOwnInert = inert;
    };
    const thawPage = () => {
      pendingFreeze?.();
      releaseOwnInert?.();
      releaseLock?.();
      if (releaseInert === releaseOwnInert) {
        releaseInert = void 0;
      }
      releaseOwnInert = releaseLock = own2.keep = void 0;
    };
    if (modal.inertAndLock) {
      pendingFreeze = afterPaint(() => {
        pendingFreeze = void 0;
        if (!store.get().open) {
          return;
        }
        const focused = activeElement();
        freezePage();
        if (tabMode() === "trap" && focused && !usable(focused)) {
          focusPending = true;
          initialFocus(config2.initialFocus, config2.chosenFocus);
        }
      });
    }
    remodal = () => {
      const next = quiet ? modalTriple(false) : options.modal();
      own2.modal = next.consumeOutsidePress;
      own2.blocking = typeof behavior.blocking === "function" ? behavior.blocking(next) : behavior.blocking;
      if (next.inertAndLock) {
        freezing.add(own2);
      } else {
        freezing.delete(own2);
      }
      if (next.inertAndLock && !modal.inertAndLock && store.get().open) {
        freezePage();
      } else if (!next.inertAndLock && modal.inertAndLock) {
        thawPage();
      }
      modal = next;
    };
    cleanups.push(thawPage, () => remodal = void 0);
    const beneath = new Set(activeLayers());
    for (let up = own2.parent; up; up = up.parent) {
      beneath.add(up);
    }
    beneath.delete(own2);
    for (const layer2 of beneath) {
      if (layer2.keep && above(own2, layer2)) {
        for (const part of [el, ...backdrop ? [backdrop] : []]) {
          cleanups.push(layer2.keep(part));
        }
      }
    }
    if (tabMode() === "flow" && behavior.dismissOnFocusLoss) {
      let press2;
      cleanups.push(
        on(
          el.ownerDocument,
          "mousedown",
          (event) => {
            press2 = event;
            tabbing = false;
            setTimeout(() => {
              if (press2 === event) {
                press2 = void 0;
              }
            });
          },
          { capture: true }
        ),
        on(el.ownerDocument, "focusin", (event) => {
          tabbing = false;
          const target = focusedFrom(el) ?? event.target;
          if (!store.get().open || layerContains(own2, target)) {
            return;
          }
          if (press2 && own2.contains(target, press2)) {
            return;
          }
          options.close("focus-out", { event, focus: false });
        }),
        // Tab out of the page lands on the body, which fires no focusin. Other
        // blurs to nothing, like a focused control going away, leave it open.
        on(el, "focusout", (event) => {
          if (!tabbing || event.relatedTarget) {
            return;
          }
          setTimeout(() => {
            const now = activeElement(el.ownerDocument);
            if (store.get().open && !(now && layerContains(own2, now))) {
              options.close("focus-out", { event, focus: false });
            }
          });
        })
      );
    }
    cleanups.push(guardFrames(el, () => tabMode() === "trap"));
    if (behavior.closeWatcher) {
      const stop = watchClose(
        (event) => options.close("back", { event, focus: true })
      );
      if (stop) {
        releaseWatcher = stop;
        cleanups.push(() => {
          stop();
          if (releaseWatcher === stop) {
            releaseWatcher = void 0;
          }
        });
      }
    }
    const onSubmit = (event) => {
      const form = event.target;
      const submitter = event.submitter;
      const method = submitter?.getAttribute("formmethod") ?? form.getAttribute("method");
      if (method?.toLowerCase() !== "dialog" || findLayer(form) !== own2) {
        return;
      }
      event.preventDefault();
      options.close("close-press", {
        event,
        focus: true,
        returnValue: submitter?.value || void 0
      });
    };
    el.addEventListener("submit", onSubmit);
    cleanups.push(() => el.removeEventListener("submit", onSubmit));
    if (store.get().open && !focusPending && tabMode() === "trap" && focusIsLost()) {
      focusPending = true;
    }
    const inside = activeLayers().filter(
      (other) => other !== own2 && showsAgain.get(other)?.inside(el)
    );
    for (const other of inside) {
      const shows = showsAgain.get(other);
      const nested = inside.some(
        (mid) => mid !== other && mid.el instanceof HTMLElement && shows.inside(mid.el)
      );
      if (!nested) {
        shows.again();
      }
    }
    queueMicrotask(() => initialFocus(config2.initialFocus, config2.chosenFocus));
    return () => {
      cleanups.forEach((cleanup) => cleanup());
      if (layer === own2) {
        layer = void 0;
      }
      if (!store.get().mounted && !config2.inline) {
        try {
          host2.hidePopover();
        } catch {
        }
      }
    };
  }
  function show(binding = false) {
    if (!bound || shown) {
      return;
    }
    const { el, config: config2 } = bound;
    shown = { el, cleanup: () => {
    }, backdrop: config2.backdrop?.() };
    shown.cleanup = attach2(el, config2, binding);
  }
  function showBackdrop(backdrop, inline = false) {
    backdrop.removeAttribute("hidden");
    if (inline) {
      return animateIn(backdrop);
    }
    backdrop.setAttribute("popover", "manual");
    try {
      backdrop.showPopover();
    } catch {
    }
    if (!supportsTopLayer() && !backdrop.style.zIndex) {
      backdrop.style.zIndex = "2147483000";
    }
    return animateIn(backdrop);
  }
  function hideBackdrop(backdrop) {
    if (!store.get().mounted) {
      try {
        backdrop.hidePopover();
      } catch {
      }
    }
  }
  function hide4() {
    if (!shown) {
      return;
    }
    const { cleanup } = shown;
    shown = void 0;
    cleanup();
  }
  function keydown(event) {
    tabbing = event.key === "Tab";
    if (event.key === "Escape" && layer) {
      return escapeLayer(layer, event);
    }
    const popup = shown?.el;
    if (event.key !== "Tab" || !popup) {
      return;
    }
    const mode = tabMode();
    if (mode === "native") {
      return;
    }
    if (mode === "close") {
      return options.close("focus-out", { event, focus: false });
    }
    const list = tabbables(popup);
    const stops2 = composedTabbables(popup);
    const first = stops2[0];
    const last = stops2.at(-1);
    const active2 = activeElement();
    const atStart = !first || active2 === first || active2 === popup;
    const atEnd = !last || active2 === last;
    const ahead2 = mode === "trap" ? positiveTabStops(list, popup) : [];
    if (ahead2.length) {
      const order = [...ahead2, ...list.filter((el) => !ahead2.includes(el))];
      const index = order.indexOf(active2);
      const next = active2 === popup ? order.at(event.shiftKey ? -1 : 0) : order.at((index + (event.shiftKey ? -1 : 1)) % order.length);
      const crossing = ahead2.includes(active2) || !!next && ahead2.includes(next);
      const shadow = active2?.shadowRoot;
      const entersShadow = !event.shiftKey && !!shadow && tabbables(shadow).length > 0;
      if (active2 !== popup && (index < 0 || !crossing || entersShadow)) {
        return;
      }
      event.preventDefault();
      next?.focus({ preventScroll: true });
      return;
    }
    if (mode === "trap") {
      if (event.shiftKey ? atStart : atEnd) {
        event.preventDefault();
        ((event.shiftKey ? last : first) ?? popup).focus({
          preventScroll: true
        });
        return;
      }
      const index = list.indexOf(active2);
      const next = index < 0 ? void 0 : list[index + (event.shiftKey ? -1 : 1)];
      const group = next && !next.checked ? radioGroup(next) : [];
      if (group.some((radio) => radio.checked) && !group.includes(active2)) {
        event.preventDefault();
        next?.focus({ preventScroll: true });
        return;
      }
      setTimeout(() => {
        const now = activeElement(popup.ownerDocument);
        if (shown?.el === popup && !(now && (composedContains(popup, now) || !!layer && layerContains(layer, now)))) {
          ;
          ((event.shiftKey ? last : first) ?? popup).focus({
            preventScroll: true
          });
        }
      });
      return;
    }
    const trigger = options.trigger() ?? (before?.isConnected ? before : void 0);
    if (!trigger) {
      return;
    }
    if (event.shiftKey && atStart) {
      event.preventDefault();
      trigger.focus({ preventScroll: true });
    } else if (!event.shiftKey && atEnd) {
      const next = nextTabbable(trigger, popup);
      if (!next) {
        return;
      }
      event.preventDefault();
      next.focus();
    }
  }
  return {
    // Call from the content slot's `bind`. Content kept mounted binds while
    // closed and shows when the popup opens. Vue sets refs on a client-only
    // mount before the app is in the document, and a disconnected popup can't
    // be shown, so it waits for that.
    bind(el, config2 = {}) {
      let cancelled = false;
      const unregister = registerPopupElement(el);
      const start = () => {
        bound = { el, config: config2 };
        if (store.get().mounted) {
          if (shown && shown.el !== el) {
            hide4();
          }
          show(true);
        }
      };
      if (el.isConnected) {
        start();
      } else {
        queueMicrotask(() => {
          if (!cancelled && el.isConnected) {
            start();
          }
        });
      }
      return () => {
        cancelled = true;
        const setting = options.finalFocus?.() ?? "trigger";
        unregister();
        if (bound?.el !== el) {
          return;
        }
        bound = void 0;
        if (shown?.el === el) {
          const active2 = activeElement();
          const held3 = store.get().open && behavior.movesFocus && !quiet && (!active2 || active2 === el.ownerDocument.body || composedContains(el, active2));
          const from = upstream;
          hide4();
          if (held3) {
            const range = caret;
            caret = void 0;
            queueMicrotask(() => {
              if (!bound && !el.isConnected && focusIsLost()) {
                returnFocus(el, from, true, range, setting);
              }
            });
          }
        }
      };
    },
    // Call from the content's keydown, for keys from this popup only.
    keydown,
    // Call from the trigger's keydown. Tab from the trigger enters an open
    // flowing popup, even when it renders somewhere else in the document.
    triggerKeydown(event) {
      const popup = shown?.el;
      if (event.key !== "Tab" || event.shiftKey || !popup || !store.get().open) {
        return;
      }
      if (tabMode() !== "flow") {
        return;
      }
      event.preventDefault();
      (composedTabbables(popup)[0] ?? popup).focus({ preventScroll: true });
    },
    // Call before opening, with how and from what event.
    opening(by, event) {
      opener = by;
      openedOnPress = event?.type === "pointerdown";
      openedByKey = event?.type === "keydown";
    },
    opener: () => opener,
    // For the popup's control only: hears every open and close first, from any
    // source, and returns why a close happened. A second call replaces the first.
    observe(listener) {
      observer = listener;
    },
    // Asks the component to close, returning focus, like a sheet swiped away.
    requestClose: (reason, event) => options.close(reason, { event, focus: true }),
    // Where focus goes on the next close. Reset after every close, and on open.
    returnFocus(mode) {
      returnMode = mode;
    },
    // Runs the component's initial focus now, like when a controller asks an open popup.
    initialFocus,
    // Places the shown popup again now, without animating, like once its size is known.
    place: () => place2?.(),
    // Checks the shown popup's placement without starting it over, like when
    // its arrow binds late, so an animation it runs goes on.
    checkPlacement: () => checkPlacement?.(),
    // Applies `modal` again while shown, after it changed, like a sheet
    // crossing the snap point above which it's modal. Focus doesn't move.
    updateModal: () => remodal?.(),
    layer: () => layer,
    element: () => shown?.el,
    // For a component whose state the layer reads through a lens, which
    // derives `mounted` with a controlled `open` itself.
    mountedAs,
    // Call from a backdrop's `bind`. A backdrop that binds after its popup
    // has shown goes into the top layer, and the popup goes back above it.
    // Returns a cleanup.
    backdrop(backdrop) {
      if (!shown || shown.backdrop === backdrop) {
        return () => {
        };
      }
      const { el } = shown;
      const host2 = bound?.config.host?.() ?? el;
      const inline = !!bound?.config.inline;
      shown.backdrop = backdrop;
      const stop = showBackdrop(backdrop, inline);
      const active2 = activeElement();
      if (!inline) {
        try {
          host2.hidePopover();
          host2.showPopover();
        } catch {
        }
      }
      if (active2 && active2 !== activeElement()) {
        active2.focus({ preventScroll: true });
      }
      const release3 = layer?.keep?.(backdrop);
      return () => {
        release3?.();
        stop();
        if (shown?.backdrop === backdrop) {
          shown.backdrop = void 0;
        }
        hideBackdrop(backdrop);
      };
    }
  };
}

// node_modules/@ui-sdk/core/dist/foundation/lists/listbox-value.js
var listFormats = /* @__PURE__ */ new Map();
function formatLabels(labels3, {
  maxLabels,
  getMoreLabel
} = {}, locale = "en-US") {
  if (maxLabels === void 0) {
    return labels3.join(", ");
  }
  const shown = labels3.length > maxLabels ? [
    ...labels3.slice(0, maxLabels),
    (getMoreLabel ?? ((count) => `${count} more`))(
      labels3.length - maxLabels
    )
  ] : labels3;
  if (typeof Intl.ListFormat !== "function") {
    return shown.join(", ");
  }
  const joined = getMoreLabel ? locale : "en-US";
  let format = listFormats.get(joined);
  if (!format) {
    listFormats.set(
      joined,
      format = new Intl.ListFormat(joined, { type: "conjunction" })
    );
  }
  return format.format(shown);
}
function listOf(value) {
  return Array.isArray(value) ? value : value === null || value === void 0 ? [] : [value];
}
var holds = (memo, value) => Array.isArray(value) ? sameValue(memo.values, value) : memo.value === value;
function createValueSelection(config2) {
  const { store, options, listbox, toKey, onDestroy } = config2;
  let keysMemo;
  let labelsQueued = false;
  let learned = false;
  let lastLabels = [];
  let restoring2;
  let stopWaiting;
  let filling = false;
  onDestroy(stopRestoring);
  deriveFromOptions(
    { store },
    ["value", "initial"],
    (synced, state, next) => {
      if (synced.multiple === void 0 || synced.multiple === state.multiple) {
        return;
      }
      const shaped = (value) => synced.multiple ? listOf(value) : Array.isArray(value) ? value[0] ?? null : value;
      return {
        initial: shaped(state.initial),
        ...next.value === void 0 && { value: shaped(state.value) }
      };
    }
  );
  function memoFor(value) {
    const given = options();
    const { itemToValue } = given;
    const waiting = restoring2?.value === value ? restoring2 : void 0;
    const memo = keysMemo?.restoring === waiting ? keysMemo : void 0;
    if (memo && memo.value === value && memo.options === given) {
      return memo;
    }
    if (memo && memo.itemToValue === itemToValue && holds(memo, value)) {
      memo.value = value;
      memo.options = given;
      return memo;
    }
    const values2 = [...listOf(value)];
    const keys2 = values2.map(
      (item, index) => waiting?.keys.get(index) ?? toKey(item)
    );
    return keysMemo = {
      value,
      options: given,
      itemToValue,
      values: values2,
      keys: keys2,
      set: new Set(keys2),
      restoring: waiting
    };
  }
  function stopRestoring() {
    stopWaiting?.();
    stopWaiting = restoring2 = void 0;
  }
  function fillArrived() {
    const current = restoring2;
    if (!current) {
      return;
    }
    if (store.get().value !== current.value) {
      return stopRestoring();
    }
    const values2 = [...listOf(current.value)];
    const keys2 = new Map(current.keys);
    for (const [index, key] of current.keys) {
      const value2 = listbox.valueOf(key);
      if (value2 === void 0) {
        continue;
      }
      values2[index] = value2;
      keys2.delete(index);
    }
    if (keys2.size === current.keys.size) {
      return;
    }
    const value = Array.isArray(current.value) ? values2 : values2[0];
    if (keys2.size) {
      restoring2 = { value, keys: keys2 };
    } else {
      stopRestoring();
    }
    filling = true;
    try {
      store.set({ value });
    } finally {
      filling = false;
    }
  }
  const values = () => memoFor(store.get().value).values;
  const keys = () => memoFor(store.get().value).keys;
  function isSelected(key, itemValue) {
    const equal = options().isItemEqualToValue;
    if (equal && itemValue !== void 0) {
      return values().some((value) => equal(itemValue, value));
    }
    return memoFor(store.get().value).set.has(key);
  }
  function labelOf2(value) {
    const itemToLabel = options().itemToLabel;
    if (itemToLabel) {
      return itemToLabel(value);
    }
    const label = listbox.labelOf(toKey(value));
    if (label !== void 0) {
      return label;
    }
    return typeof value === "string" ? value : toKey(value);
  }
  function queueLabels() {
    if (labelsQueued) {
      return;
    }
    labelsQueued = true;
    queueMicrotask(() => {
      labelsQueued = false;
      store.set({ labels: listbox.labelsVersion() });
    });
  }
  const unlabeled = () => keys().filter((key) => listbox.labelOf(key) === void 0);
  return {
    values,
    keys,
    // The keys of a value, for attributes that render from a state snapshot.
    keysOf: (value) => memoFor(value).keys,
    isSelected,
    labelOf: labelOf2,
    // Each value's label, the same list while nothing changed, so a part that reads it doesn't re-render.
    labels() {
      const next = values().map(labelOf2);
      if (next.length !== lastLabels.length || next.some((label, index) => label !== lastLabels[index])) {
        lastLabels = next;
      }
      return lastLabels;
    },
    queueLabels,
    // Learns the labels of values whose items aren't mounted, like on the
    // server or in a closed list, from the items among an adapter's children,
    // so a label that changes while closed still shows.
    learn(find) {
      if (options().itemToLabel) {
        return false;
      }
      const unmounted = new Set(keys().filter((key) => !listbox.element(key)));
      if (!unmounted.size) {
        return false;
      }
      const version2 = listbox.labelsVersion();
      for (const { value, label } of find(unmounted)) {
        listbox.remember(toKey(value), label, value);
      }
      const changed = listbox.labelsVersion() !== version2;
      if (changed && learned) {
        queueLabels();
      }
      learned = true;
      return changed;
    },
    // Whether a closed list must mount its items hidden for the value: for a
    // label only its item knows, or for a value icon in the page, which copies
    // its item's icon. Not for a label the root found among its children.
    needsItems: (hasValueIcon) => unlabeled().length > 0 || hasValueIcon && keys().length > 0,
    // The value with an item added, or removed when it's there, for `multiple`.
    toggled(key, itemValue) {
      if (!isSelected(key, itemValue)) {
        return [...values(), itemValue];
      }
      return values().filter((value) => toKey(value) !== key);
    },
    // The value without one item's key, for removing a chip.
    without: (key) => values().filter((value) => toKey(value) !== key),
    // What selecting nothing is: `null`, or an empty list with `multiple`.
    empty: () => store.get().multiple ? [] : null,
    // Sets the value a browser restored, from the keys it saved, through
    // `write`. Keys whose items haven't arrived hold their place until they
    // do, unless something sets the value first.
    restore(saved, write) {
      stopRestoring();
      let keys2 = [];
      try {
        const parsed2 = JSON.parse(saved);
        if (Array.isArray(parsed2)) {
          keys2 = parsed2;
        }
      } catch {
      }
      const { multiple } = store.get();
      if (!multiple) {
        keys2 = keys2.slice(0, 1);
      }
      const waiting = /* @__PURE__ */ new Map();
      const found2 = keys2.map((key, index) => {
        const value2 = listbox.valueOf(key);
        if (value2 === void 0) {
          waiting.set(index, key);
        }
        return value2 ?? key;
      });
      const value = multiple ? found2 : found2[0] ?? null;
      if (!waiting.size) {
        return write(value);
      }
      const request = { value, keys: waiting };
      restoring2 = request;
      write(value);
      if (restoring2 !== request) {
        return;
      }
      const held3 = store.get().value;
      if (!sameValue(held3, value)) {
        return stopRestoring();
      }
      restoring2 = { value: held3, keys: waiting };
      stopWaiting = store.subscribe(fillArrived);
    },
    stopRestoring,
    // Whether the value changing now is a restore's late items taking their slots.
    isFilling: () => filling
  };
}

// node_modules/@ui-sdk/core/dist/components/combobox/combobox-keyboard.js
function createComboboxKeyboard({
  store,
  listbox,
  selection,
  show,
  hide: hide4,
  choose,
  create,
  remove,
  itemLabelled,
  commitCustom,
  hasCreate,
  allowCustomValue,
  chips,
  inputElement,
  focusInput,
  highlightOnOpen
}) {
  function onInputKeyDown(event) {
    const { open } = store.get();
    const input2 = event.target;
    if (event.altKey && event.key === "ArrowDown" && !open) {
      event.preventDefault();
      show({ event, by: "keyboard" });
      return;
    }
    if (event.altKey && event.key === "ArrowUp") {
      event.preventDefault();
      hide4({ reason: "escape-key", event });
      return;
    }
    const step = listStep(event, { apple: isApple() });
    if (step !== void 0) {
      return moveHighlight(event, step, open);
    }
    switch (event.key) {
      case "Enter": {
        const { multiple, query } = store.get();
        const adds = multiple && allowCustomValue() && !!query.trim();
        if (open || adds && !isComposing(event)) {
          onEnter(event);
        }
        return;
      }
      case "Tab":
        if (open) {
          hide4({ reason: "focus-out", event });
        }
        return;
      case "Backspace":
        if (store.get().multiple && input2.value === "" && input2.selectionStart === 0 && selection.values().length) {
          event.preventDefault();
          remove(selection.values().at(-1), event);
        }
        return;
      case "ArrowLeft":
      case "ArrowRight":
        return focusLastChip(event, input2);
    }
  }
  function moveHighlight(event, step, open) {
    if (open) {
      event.preventDefault();
      return listbox.move(step, event);
    }
    if (step !== 1 && step !== -1) {
      return;
    }
    event.preventDefault();
    highlightOnOpen(step === -1 ? "last" : "first");
    show({ event, by: "keyboard" });
  }
  function onEnter(event) {
    const { highlighted, query, multiple, open } = store.get();
    event.preventDefault();
    if (open && highlighted !== null) {
      const el = listbox.element(highlighted);
      if (el?.matches("a[href]")) {
        return el.click();
      }
      return choose(highlighted, event);
    }
    const text = query.trim();
    const exact = text ? itemLabelled(text, listbox.entries()) : void 0;
    if (exact) {
      return choose(exact.key, event);
    }
    if (hasCreate()) {
      return create(event);
    }
    if (allowCustomValue() && commitCustom("input-change", event) && !multiple) {
      hide4({ reason: "item-press", event });
    }
  }
  function onListKeyDown(event) {
    if (!store.get().focusInList || event.target === inputElement()) {
      return;
    }
    listKeyDown(event, {
      listbox,
      highlighted: store.get().highlighted,
      choose,
      focusInput
    });
  }
  function focusLastChip(event, input2) {
    const back = event.key === "ArrowLeft" !== isRTL(input2);
    if (!back || input2.selectionStart !== 0 || input2.selectionEnd !== 0) {
      return;
    }
    const last = chips().at(-1);
    if (!last) {
      return;
    }
    event.preventDefault();
    last.focus();
  }
  function onChipKeyDown(event, el, value) {
    const list = chips();
    const index = list.indexOf(el);
    const input2 = inputElement();
    switch (event.key) {
      case "ArrowLeft":
      case "ArrowRight": {
        event.preventDefault();
        const previous = event.key === "ArrowLeft" !== isRTL(el);
        const next = list[index + (previous ? -1 : 1)];
        if (next) {
          next.focus();
        } else if (!previous) {
          input2?.focus();
        }
        return;
      }
      case "Backspace":
      case "Delete": {
        event.preventDefault();
        const neighbour = list[index - 1] ?? list[index + 1];
        remove(value, event);
        (neighbour ?? input2)?.focus();
        return;
      }
      case "Escape":
        event.preventDefault();
        input2?.focus();
        return;
    }
  }
  function onTriggerKeyDown(event) {
    if (store.get().open || event.key !== "ArrowDown" && event.key !== "ArrowUp") {
      return;
    }
    event.preventDefault();
    highlightOnOpen(event.key === "ArrowUp" ? "last" : "first");
    show({ event, by: "keyboard" });
  }
  return { onInputKeyDown, onListKeyDown, onChipKeyDown, onTriggerKeyDown };
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/bound-keys.js
var queued = /* @__PURE__ */ new WeakMap();
function later(store, edit) {
  const waiting = queued.get(store);
  if (waiting) {
    return void waiting.push(edit);
  }
  const edits = [edit];
  queued.set(store, edits);
  afterBind(() => {
    queued.delete(store);
    const draft = {};
    for (const run of edits) {
      run(draft);
    }
    store.set(draft);
  });
}
function keyWhileBound(store, field2, key) {
  const edit = (change) => later(store, (draft) => {
    draft[field2] = change(
      draft[field2] ?? store.get()[field2]
    );
  });
  let bound = true;
  let added = false;
  edit((keys) => {
    if (!bound) {
      return keys;
    }
    added = true;
    return [...keys, key];
  });
  return () => {
    bound = false;
    edit((keys) => {
      if (!added) {
        return keys;
      }
      const index = keys.indexOf(key);
      return index === -1 ? keys : keys.filter((_, at) => at !== index);
    });
  };
}
function flagWhileBound(store, key, { now = false } = {}) {
  const flag = (value) => now ? store.set({ [key]: value }) : later(store, (draft) => draft[key] = value);
  flag(true);
  return () => flag(false);
}
function settleFlag(store, key) {
  later(store, (draft) => {
    if (draft[key] === void 0 && store.get()[key] === null) {
      draft[key] = false;
    }
  });
}

// node_modules/@ui-sdk/core/dist/foundation/text/accessible-name.js
var implicitRoles = [
  ["button", "button"],
  ["a[href]", "link"],
  ["input[type=checkbox][switch]", "switch"],
  ["input[type=checkbox]", "checkbox"],
  ["input[type=radio]", "radio"],
  ["input[type=range]", "slider"],
  ["dialog", "dialog"],
  ["h1, h2, h3, h4, h5, h6", "heading"]
];
var namedByContent = /* @__PURE__ */ new Set([
  "button",
  "cell",
  "checkbox",
  "columnheader",
  "gridcell",
  "heading",
  "link",
  "menuitem",
  "menuitemcheckbox",
  "menuitemradio",
  "option",
  "radio",
  "row",
  "rowheader",
  "switch",
  "tab",
  "treeitem"
]);
function roleOf(el) {
  const explicit = el.getAttribute("role")?.trim().split(/\s+/)[0];
  if (explicit) {
    return explicit;
  }
  return implicitRoles.find(([selector]) => el.matches(selector))?.[1] ?? "";
}
function isHidden(el) {
  if (el.hasAttribute("hidden") || el.getAttribute("aria-hidden") === "true") {
    return true;
  }
  const style = el.ownerDocument.defaultView?.getComputedStyle(el);
  return style?.display === "none" || style?.visibility === "hidden";
}
function byId(el, id) {
  const root = el.getRootNode();
  return root.getElementById?.(id) ?? null;
}
function labelledByOf(el) {
  return (el.getAttribute("aria-labelledby") ?? "").split(/\s+/).map((id) => id && byId(el, id)).filter((label) => !!label).map((label) => label.getAttribute("aria-label") ?? contentOf(label, true)).join(" ");
}
function embeddedName(el) {
  if (el.localName === "img") {
    return el.getAttribute("alt") ?? "";
  }
  if (el.localName === "fieldset") {
    const legend = [...el.children].find(
      (child) => child.localName === "legend"
    );
    return legend ? contentOf(legend) : "";
  }
  if (el.localName !== "svg") {
    return "";
  }
  return [...el.children].find((child) => child.localName === "title")?.textContent ?? "";
}
function nameWithin(el, labelling, hidden3) {
  if (el.matches("input, select, textarea")) {
    return "";
  }
  const own2 = !labelling && labelledByOf(el) || el.getAttribute("aria-label")?.trim() || embeddedName(el);
  if (own2) {
    return ` ${own2} `;
  }
  if (el.localName === "svg") {
    return "";
  }
  const content = contentOf(el, labelling, hidden3);
  const title = el.getAttribute("title");
  return content || (title ? ` ${title} ` : "");
}
function contentOf(el, labelling = false, hidden3) {
  let text = "";
  for (const node of el.childNodes) {
    if (node.nodeType === Node.TEXT_NODE) {
      text += node.nodeValue;
    } else if (node.nodeType === Node.ELEMENT_NODE) {
      hidden3 ?? (hidden3 = isHidden(el));
      if (!hidden3 && isHidden(node)) {
        continue;
      }
      const name = nameWithin(node, labelling, hidden3);
      text += apart(node, name) ? ` ${name} ` : name;
    }
  }
  return text;
}
function apart(el, name) {
  const display = el.ownerDocument.defaultView?.getComputedStyle(el).display;
  return !!display && display !== "inline" && (!display.startsWith("inline") || !!name.trim());
}
var collapse = (text) => text.replace(/\s+/g, " ").trim();
function labelElements(el) {
  const labels3 = el.labels;
  return labels3 && typeof labels3.item === "function" ? [...labels3] : [];
}
var labelsOf = (el) => labelElements(el).map((label) => contentOf(label)).join(" ");
var nameSources = [
  labelledByOf,
  (el) => el.getAttribute("aria-label") ?? "",
  labelsOf,
  embeddedName,
  (el) => namedByContent.has(roleOf(el)) ? contentOf(el) : "",
  (el) => el.getAttribute("title") ?? ""
];
var labelsLast = [
  ...nameSources.filter((source) => source !== labelsOf),
  labelsOf
];
function firstName(el, sources) {
  for (const source of sources) {
    const name = collapse(source(el));
    if (name) {
      return name;
    }
  }
  return "";
}
function accessibleName(el) {
  return firstName(el, nameSources);
}

// node_modules/@ui-sdk/core/dist/foundation/lists/field-name.js
function fieldNameOf(el, id) {
  const labelledBy2 = el.getAttribute("aria-labelledby");
  if (labelledBy2 && labelledBy2 !== `${id}-label`) {
    return { labelledBy: labelledBy2 };
  }
  const labels3 = labelElements(el).map((label2) => label2.id).filter(Boolean);
  if (labels3.length) {
    return { labelledBy: labels3.join(" ") };
  }
  const label = el.getAttribute("aria-label");
  return label ? { label } : null;
}
function bindFieldName(el, store, id) {
  later(store, (draft) => {
    const next = fieldNameOf(el, id);
    if (JSON.stringify(next) !== JSON.stringify(store.get().fieldName)) {
      draft.fieldName = next;
    }
  });
}
function listName(state, id) {
  const named2 = state.labeled ? null : state.fieldName;
  return {
    "aria-labelledby": state.labeled ? `${id}-label` : named2 && "label" in named2 ? void 0 : named2?.labelledBy ?? `${id}-input`,
    "aria-label": named2 && "label" in named2 ? named2.label : void 0
  };
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/details.js
var dismissReasons = [
  "escape-key",
  "outside-press",
  "focus-out",
  "window-blur",
  "back",
  "swipe"
];
function isDismissal(reason) {
  return dismissReasons.includes(reason);
}
var programmaticReasons = /* @__PURE__ */ new Set([
  "image-load",
  "image-error",
  "imperative",
  "item-removed",
  "unmount",
  "reset",
  "restore",
  "timeout",
  "resize",
  "page-hide"
]);
var cause;
function resolveSource(reason, eventSource) {
  if (cause === "agent") {
    return cause;
  }
  if (programmaticReasons.has(reason)) {
    return "programmatic";
  }
  if (eventSource) {
    const source = eventSource();
    return source === "programmatic" && cause ? cause : source;
  }
  return cause ?? "programmatic";
}
function withSource(source, run) {
  const outer = cause;
  cause = source;
  try {
    return run();
  } finally {
    cause = outer;
  }
}
function createDetails(given, source, cancelable = true) {
  if (!cancelable) {
    return { ...given, source };
  }
  let canceled = false;
  return {
    ...given,
    source,
    cancel: () => {
      canceled = true;
    },
    get canceled() {
      return canceled;
    }
  };
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/option-names.js
var capitalized = (key) => `${key[0].toUpperCase()}${key.slice(1)}`;
var callbackName = (key, kind) => `on${capitalized(key)}${kind}`;

// node_modules/@ui-sdk/core/dist/foundation/kernel/watchers.js
var watchers = {};
var earlier = /* @__PURE__ */ new Set();
var watchLater = /* @__PURE__ */ new WeakMap();
function watchWhileKept(instance, parts3, definition, options) {
  whenKept(() => {
    let unwatch;
    let waiting;
    let entry;
    if (watchers.add) {
      unwatch = watchers.add(instance, parts3, definition, options);
    } else if (typeof document !== "undefined") {
      earlier.add(waiting = new WeakRef(instance));
      entry = { parts: parts3, definition, options };
      watchLater.set(instance, entry);
      if (earlier.size % 1e3 === 0) {
        for (const old of earlier) {
          if (!old.deref()) {
            earlier.delete(old);
          }
        }
      }
    }
    return () => {
      ;
      (unwatch ?? entry?.unwatch)?.();
      unwatch = void 0;
      if (entry) {
        entry.unwatch = void 0;
      }
      if (waiting) {
        earlier.delete(waiting);
        waiting = void 0;
      }
    };
  });
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/change.js
function debug(context, key, value, reason, source) {
  if (dev && context.options().debug) {
    console.debug(
      `[ui-sdk] ${context.label}#${context.id} ${key}: ${String(value)} (${reason}, ${source})`
    );
  }
}
function changeFrom(context, source) {
  const { store, options } = context;
  const requested = /* @__PURE__ */ new Map();
  const asked = /* @__PURE__ */ new Map();
  const changing = /* @__PURE__ */ new Map();
  context.onOptions((next, synced) => {
    if (dev) {
      heardControlled(requested, next);
    }
    if (!synced) {
      return;
    }
    let source2;
    for (const [key, entry] of requested) {
      if (!(key in synced)) {
        continue;
      }
      if (sameValue(synced[key], entry.value)) {
        source2 = entry.source;
      }
      requested.delete(key);
    }
    return source2;
  });
  if (dev) {
    context.onDestroy(() => forgetControlled(requested));
  }
  return (key, value, details) => {
    if (changing.has(key) && sameValue(changing.get(key), value)) {
      return false;
    }
    const ask = (asked.get(key) ?? 0) + 1;
    asked.set(key, ask);
    const previous = store.get()[key];
    if (sameValue(previous, value)) {
      return false;
    }
    const { reason, event } = details;
    const callbackDetails = createDetails(
      details,
      details.source ?? source(reason, event)
    );
    if (dev) {
      checkEvent(reason, event, { component: context.label, id: context.id });
    }
    debug(context, key, value, reason, callbackDetails.source);
    const current = options();
    const isControlled = current[key] !== void 0;
    const outer = changing.has(key);
    const outerValue = changing.get(key);
    changing.set(key, value);
    try {
      withSource(callbackDetails.source, () => {
        const name = callbackName(key, "Change");
        const callback = current[name];
        if (typeof callback === "function") {
          const prevented2 = dev && !!event?.defaultPrevented;
          callback(value, callbackDetails);
          if (dev) {
            checkPrevented(name, prevented2, callbackDetails, {
              component: context.label,
              id: context.id
            });
          }
        }
        const askedInside = asked.get(key) !== ask;
        if (!callbackDetails.canceled && !isControlled && !askedInside) {
          store.set({ [key]: value });
        }
      });
    } finally {
      if (outer) {
        changing.set(key, outerValue);
      } else {
        changing.delete(key);
      }
    }
    if (dev) {
      emit({
        type: "change",
        component: context.label,
        id: context.id,
        key,
        value,
        reason,
        source: callbackDetails.source,
        canceled: callbackDetails.canceled,
        controlled: isControlled
      });
    }
    if (callbackDetails.canceled) {
      watchers.cancel?.(context.id, key, callbackDetails.source);
      return false;
    }
    watchers.change?.(context.id, key, value, callbackDetails, previous);
    if (isControlled) {
      requested.set(key, { value, source: callbackDetails.source });
      if (dev) {
        expectControlled(
          requested,
          {
            component: context.label,
            id: context.id,
            key,
            value,
            reason,
            source: callbackDetails.source
          },
          () => options()[key]
        );
      }
    }
    return true;
  };
}
function log(context, key, value, details) {
  const source = details.source ?? resolveSource(details.reason);
  if (dev) {
    emit({
      type: "change",
      component: context.label,
      id: context.id,
      key,
      value,
      reason: details.reason,
      source,
      canceled: false,
      controlled: false
    });
  }
  debug(context, key, value, details.reason, source);
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/input-source.js
var changeSource = (reason, event) => resolveSource(reason, event && (() => sourceOf(event)));
function inputSource() {
  trackInput();
  return changeSource;
}
function createChange(context, source = inputSource()) {
  return changeFrom(context, source);
}
function dispatch(context, name, value, details) {
  const callbackDetails = createDetails(
    details,
    details.source ?? changeSource(details.reason, details.event)
  );
  const callback = context.options()[name];
  if (typeof callback === "function") {
    withSource(
      callbackDetails.source,
      () => callback(
        value,
        callbackDetails
      )
    );
  }
  return callbackDetails.canceled;
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/elements.js
function elements(context, slot) {
  const bound = [...context.parts()].filter(
    (part) => part.slot === slot && !!part.el?.isConnected
  );
  return inDocumentOrder(bound).map(({ el, key, props }) => ({
    el,
    key,
    props
  }));
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/action.js
var DEFAULT_PENDING_ANNOUNCEMENT = "Loading";
var PENDING_ANNOUNCE_DELAY = 1e3;
var popupResults = /* @__PURE__ */ new WeakSet();
var popupResult = (promise) => (popupResults.add(promise), promise);
var isPromise = (value) => !!value && typeof value.then === "function" && !popupResults.has(value);
var canceledAction = /* @__PURE__ */ Symbol("canceled action");
function runAction(action, source, handlers2) {
  const failed = (error) => {
    note(
      "an action failed. The error is in its part's `error` state.",
      void 0,
      error
    );
    handlers2.failed(error);
  };
  const done = () => withSource(source, handlers2.done);
  let result;
  try {
    result = action({ source });
  } catch (error) {
    return failed(error);
  }
  if (result === canceledAction) {
    return;
  }
  if (!isPromise(result)) {
    return done();
  }
  handlers2.pending(true);
  result.then(
    () => {
      handlers2.pending(false);
      done();
    },
    (error) => {
      handlers2.pending(false);
      failed(error);
    }
  );
}
function announcePending(context, isPending) {
  const say = () => {
    const text = context.options().pendingAnnouncement ?? DEFAULT_PENDING_ANNOUNCEMENT;
    import("./telas-announce-U3XDCCKK.js").then(
      ({ announce: announce2 }) => wasPending && announce2(text),
      () => {
      }
    );
  };
  let timer;
  let wasPending = false;
  const unsubscribe = context.store.subscribe(() => {
    const pending = isPending();
    if (pending === wasPending) {
      return;
    }
    wasPending = pending;
    clearTimeout(timer);
    if (pending) {
      timer = setTimeout(say, PENDING_ANNOUNCE_DELAY);
    }
  });
  context.onDestroy(() => {
    wasPending = false;
    clearTimeout(timer);
    unsubscribe();
  });
}

// node_modules/@ui-sdk/core/dist/foundation/popups/popup-steps.js
function unopened(reason, event) {
  return popupResult(
    Promise.resolve({
      reason,
      source: changeSource(reason, event)
    })
  );
}
function createOpenSteps(config2) {
  const { popup, store, rules = {} } = config2;
  const imperative = "imperative";
  const triggerPress = "trigger-press";
  let pending;
  let requested;
  let openAnchor;
  popup.observe((open) => {
    const closed = open ? void 0 : requested ?? { reason: imperative, source: "programmatic" };
    requested = void 0;
    if (!closed) {
      return;
    }
    pending?.resolve(closed);
    pending = void 0;
    return closed;
  });
  config2.onDestroy(() => {
    pending?.resolve({ reason: "unmount", source: "programmatic" });
    pending = void 0;
  });
  function result(signal) {
    if (!pending) {
      let resolve;
      const promise = popupResult(
        new Promise((done) => resolve = done)
      );
      pending = { promise, resolve };
    }
    if (signal && !signal.aborted) {
      const abort = () => popup.requestClose("imperative");
      signal.addEventListener("abort", abort, { once: true });
      pending.promise.then(() => signal.removeEventListener("abort", abort));
    }
    return pending.promise;
  }
  let changingTo;
  const change = (open, details) => {
    const before = changingTo;
    changingTo = open;
    try {
      return config2.change(open, details);
    } finally {
      changingTo = before;
    }
  };
  function show(request = {}, openReason) {
    return attempt(request, openReason).result;
  }
  function attempt(request, openReason) {
    const { event, signal } = request;
    if (signal?.aborted) {
      return { opened: false, result: unopened(imperative) };
    }
    const payloadReason = request.reason ?? (event ? triggerPress : imperative);
    const reason = openReason ?? payloadReason;
    const settled = { ...request, reason, payloadReason };
    let opened = false;
    const open = (by = request.by ?? "imperative") => {
      openAnchor = request.anchor;
      const restorePayload = config2.payload?.opening(
        request.trigger,
        request.payload,
        {
          reason: payloadReason,
          event
        }
      );
      popup.opening(by, event);
      opened = change(true, { reason, event });
      if (!opened) {
        restorePayload?.();
      }
      return opened;
    };
    if (store.get().open) {
      if (popup.opener() === "hover" && request.by !== "hover") {
        popup.opening(request.by ?? "imperative", event);
      }
      if (request.trigger === void 0 && config2.payload?.reopening(request, { reason: payloadReason }) && request.anchor) {
        openAnchor = request.anchor;
      }
      rules.reopen?.(settled, open);
      return { opened, result: result(signal) };
    }
    if (rules.open) {
      rules.open(settled, open);
    } else {
      open();
    }
    return {
      opened,
      result: opened ? result(signal) : unopened(reason, event)
    };
  }
  function hide4(request = {}) {
    if (!store.get().open) {
      return false;
    }
    const { event, returnValue } = request;
    const reason = request.reason ?? imperative;
    if (config2.dismissal && !config2.dismissal.allows(reason, event)) {
      return false;
    }
    let closed = false;
    const close = () => {
      requested = { reason, source: changeSource(reason, event), returnValue };
      popup.returnFocus(request.focus ?? config2.returnFocus ?? true);
      const changed = change(false, {
        reason,
        event,
        ...returnValue !== void 0 && { returnValue }
      });
      if (!changed) {
        popup.returnFocus(true);
        requested = void 0;
      }
      closed = changed;
      return changed;
    };
    if (rules.close) {
      rules.close({ ...request, reason }, close);
    } else {
      close();
    }
    return closed;
  }
  function takeOver({
    trigger,
    payload,
    anchor,
    reason,
    event
  }) {
    openAnchor = anchor;
    config2.payload?.handOver(trigger, payload, { reason, event });
  }
  const showFor = (reason, event) => attempt(
    { reason: imperative, event },
    reason
  ).opened;
  return {
    // The controller's methods. Components add `focus` and `getPayload` themselves, so lists don't expose a payload.
    api: {
      isOpen: () => store.get().open,
      setOpen: (open, { reason, event } = {}) => open !== (changingTo ?? store.get().open) && (open ? showFor(reason, event) : hide4({ reason, event })),
      // An app's event is no trigger's, so the reason stays "imperative" unless it names one.
      open: (options = {}) => show({ ...options, reason: options.reason ?? imperative }),
      close: ({
        reason,
        event,
        returnValue
      } = {}) => hide4({ reason, event, returnValue }),
      toggle: ({ reason, event } = {}) => store.get().open ? hide4({ reason, event }) : showFor(reason, event)
    },
    show,
    attempt,
    hide: hide4,
    takeOver,
    // The next close, for an `open()` that opened the popup its own way.
    result,
    // A controller's or a take-over's anchor. The component falls back to its own.
    anchor: () => openAnchor
  };
}

// node_modules/@ui-sdk/core/dist/foundation/popups/create-popup.js
function createPopup(primitiveContext, config2) {
  const context = primitiveContext;
  const { store, element, options } = context;
  const { preset } = config2;
  const contentSlot = config2.slot ?? "content";
  const triggerSlot = config2.trigger ?? "trigger";
  const change = createChange(context);
  const contentProps = (key) => key !== void 0 && context.props(contentSlot, key) || elements(context, contentSlot)[0]?.props || context.props(contentSlot) || {};
  const triggerElement2 = () => {
    if (rules?.trigger) {
      return rules.trigger();
    }
    const key = store.get().trigger;
    return key !== null && element(triggerSlot, key) || element(triggerSlot);
  };
  let goneAtOpen = null;
  let onlyTrigger;
  const openedFrom = () => {
    const key = store.get().trigger;
    if (rules?.trigger || key === null || key === goneAtOpen) {
      return triggerElement2();
    }
    const only = onlyTrigger ?? elements(context, triggerSlot).length <= 1;
    return element(triggerSlot, key) ?? (only ? element(triggerSlot) : void 0);
  };
  let wasOpen = store.get().open;
  store.subscribe(() => {
    const { open, trigger } = store.get();
    if (open === wasOpen) {
      return;
    }
    wasOpen = open;
    if (!open) {
      return;
    }
    goneAtOpen = trigger !== null && !element(triggerSlot, trigger) ? trigger : null;
    onlyTrigger = elements(context, triggerSlot).length <= 1;
  });
  function nextTrigger(except) {
    for (const part of context.parts()) {
      if (part.slot === triggerSlot && part.key !== except && part.el?.isConnected) {
        return part.key;
      }
    }
  }
  const core = {
    label: context.label,
    role: config2.role ?? preset.role,
    store,
    options,
    onOptions: context.onOptions,
    onDestroy: context.onDestroy,
    element,
    parts: context.parts,
    preset,
    // The layer and the steps are made last, since they call the features,
    // which reach them through these once something happens.
    get popup() {
      return popup;
    },
    get control() {
      return control;
    },
    triggerElement: triggerElement2,
    triggerSlot,
    nextTrigger,
    // Before any binds, like on a server, the first rendered.
    firstTrigger() {
      for (const part of context.parts()) {
        if (part.slot === triggerSlot) {
          return nextTrigger() ?? part.key;
        }
      }
    },
    triggerDisabled: (key) => !!context.props(triggerSlot, key)?.disabled,
    contentProps
  };
  const rules = core.rules = config2.rules?.(core);
  const dismissal = preset.dismissal?.(options, rules);
  const presentation = preset.presentation?.(core, dismissal);
  const press2 = preset.press?.(core);
  const group = preset.group?.(core);
  const hover = preset.hover?.(core, group);
  const focus = preset.focus?.(core);
  const triggerName2 = preset.triggerName?.(core);
  preset.resetStyles?.prepare(context.label, contentSlot);
  preset.placement?.prepare();
  function modalOf(arriving, state) {
    if (preset.modal === void 0) {
      return;
    }
    return {
      modal: arriving.modal ?? (state.presentation === "sheet" ? true : preset.modal)
    };
  }
  function updateModal() {
    const patch = modalOf(options(), store.get());
    if (patch) {
      store.set(patch);
    }
  }
  function dismiss(reason, details) {
    if (rules?.dismiss) {
      rules.dismiss(reason, details);
    } else {
      control.hide({ reason, ...details });
    }
  }
  const popup = createPopupLayer({
    ...config2.behavior,
    preset: preset.behavior,
    position: preset.placement?.position,
    owner: { component: context.label, id: context.id },
    store,
    trigger: triggerElement2,
    returnTrigger: openedFrom,
    contains: (target, event) => rules?.contains ? rules.contains(target, event) : !!triggerElement2()?.contains(target) || !!press2?.contains(target, event),
    close: dismiss,
    modal: () => rules?.modal?.() ?? modalTriple(store.get().modal),
    parent: () => rules?.parent?.(),
    persistent: () => rules?.persistent?.() ?? [],
    finalFocus: () => contentProps().finalFocus,
    takesEscape: rules?.takesEscape,
    onEscape: (event) => rules?.onEscape ? rules.onEscape(event) : dismiss("escape-key", { event, focus: true }),
    onShow: (layer) => rules?.onShow?.(layer),
    onOpenChange(open, closed) {
      rules?.onOpenChange?.(open, closed);
      group?.change(open);
      if (open) {
        presentation?.open();
        updateModal();
        return;
      }
      hover?.clear();
      focus?.clear();
    },
    onOpenChangeComplete(open, closed) {
      rules?.onOpenChangeComplete?.(open, closed);
      options().onOpenChangeComplete?.(open);
    }
  });
  const control = createOpenSteps({
    dismissal,
    popup,
    store,
    payload: preset.payload?.(
      store,
      (payload, details) => change("payload", payload, details)
    ),
    change: (open, details) => change("open", open, { ...details, ...rules?.details?.() }),
    onDestroy: context.onDestroy,
    // Read on every close, once the rules exist.
    get returnFocus() {
      return rules?.returnFocus;
    },
    rules: {
      // A pending hover open or close never fires once something else opens it.
      open(request, open) {
        hover?.clear();
        group?.opening(request.event);
        if (rules?.open) {
          rules.open(request, open);
        } else {
          open();
        }
      },
      // Another trigger that shares the open popup takes it over, with its payload.
      reopen(request) {
        hover?.clear();
        if (rules?.reopen) {
          return rules.reopen(request);
        }
        const { trigger, payload, payloadReason, event } = request;
        if (trigger !== void 0 && trigger !== store.get().trigger) {
          control.takeOver({ trigger, payload, reason: payloadReason, event });
        }
      },
      close: (request, close) => rules?.close ? rules.close(request, close) : close()
    }
  });
  updateModal();
  deriveFromOptions(
    context,
    ["modal"],
    (synced, state, arriving) => modalOf(arriving, { ...state, ...synced })
  );
  let modalShown = store.get().modal;
  store.subscribe(() => {
    const { modal } = store.get();
    if (modal === modalShown) {
      return;
    }
    modalShown = modal;
    popup.updateModal();
  });
  const features = {
    dismissal,
    presentation,
    press: press2,
    group,
    hover,
    focus,
    triggerName: triggerName2,
    rules
  };
  const controller = {
    ...control.api,
    getPayload: () => store.get().payload,
    focus: () => triggerElement2()?.focus()
  };
  return {
    ...controller,
    // Internal. Used by parts and adapters: the core the features share, with
    // them and what the parts call.
    internal: Object.assign(core, features)
  };
}
function popupState(options) {
  const open = options.open ?? options.defaultOpen ?? false;
  const state = {
    open,
    mounted: open,
    trigger: null,
    payload: void 0,
    titled: null,
    described: false,
    modal: false,
    presentation: "popover"
  };
  return state;
}

// node_modules/@ui-sdk/core/dist/foundation/popups/dismissal.js
function createDismissal(options, rules = {}) {
  const dismissible = () => options().dismissible !== false;
  const attempt = (reason, event) => options().onDismissAttempt?.({
    reason,
    event
  });
  return {
    allows(reason, event) {
      const refused = rules.refusal?.(reason) ?? (isDismissal(reason) && !dismissible() ? "attempt" : void 0);
      if (!refused) {
        return true;
      }
      if (refused === "attempt" && reason !== "focus-out" && reason !== "window-blur") {
        attempt(reason, event);
        rules.refused?.(reason);
      }
      return false;
    },
    sheet: {
      dismissible,
      onDismissAttempt: (event) => attempt("swipe", event)
    }
  };
}

// node_modules/@ui-sdk/core/dist/foundation/platform/anchoring.js
var supported;
function supportsAnchoring() {
  supported ?? (supported = typeof CSS !== "undefined" && typeof CSS.supports === "function" && [
    "position-anchor: --a",
    "position-try-fallbacks: flip-y",
    "position-visibility: always"
  ].every((declaration) => CSS.supports(declaration)));
  return supported;
}
var fillsLayoutViewport = (viewport) => {
  const root = document.documentElement;
  return !viewport.x && !viewport.y && Math.abs(viewport.width - root.clientWidth) < 1 && Math.abs(viewport.height - root.clientHeight) < 1;
};
function anchorable(anchor, shown, el, style, viewport) {
  if (!supportsAnchoring() || anchor.getRootNode() !== el.getRootNode() || !(shown.width || shown.height) || !fillsLayoutViewport(viewport)) {
    return false;
  }
  const moves2 = (durations) => durations.split(",").some((duration2) => parseFloat(duration2) > 0);
  return !moves2(style.transitionDuration) && (style.animationName === "none" || !moves2(style.animationDuration));
}
function anchorStyles(name, side, align, options, size) {
  const { sideOffset, alignOffset, collisionPadding: padding } = options;
  const vertical = side === "top" || side === "bottom";
  const [start, end] = vertical ? ["left", "right"] : ["top", "bottom"];
  const length = vertical ? size.width : size.height;
  const ideal = align === "start" ? `anchor(${start}) + ${alignOffset}px` : align === "end" ? `anchor(${end}) - ${length + alignOffset}px` : `anchor(center) - ${length / 2 - alignOffset}px`;
  const facing = opposite[side];
  return {
    // Whole pixels, so text inside renders the same each time.
    [facing]: `round(anchor(${side}), 1px)`,
    [side]: "auto",
    [`margin-${facing}`]: `${sideOffset}px`,
    [`margin-${side}`]: `${padding}px`,
    [start]: `round(min(max(${ideal}, min(${padding}px, anchor(${end}))), max(100% - ${length + padding}px, anchor(${start}) - ${length}px)), 1px)`,
    "position-anchor": name,
    "position-try-fallbacks": vertical ? "flip-y" : "flip-x",
    // Its initial value hides a popup whose anchor is scrolled out of view.
    "position-visibility": "always"
  };
}
var names2 = /* @__PURE__ */ new WeakMap();
var _a14;
var named = globalThis[_a14 = /* @__PURE__ */ Symbol.for("ui-sdk.anchor-names@1")] ?? (globalThis[_a14] = { count: 0 });
function nameAnchor(anchor) {
  let name = names2.get(anchor);
  if (!name) {
    name = `--ui-anchor-${++named.count}`;
    names2.set(anchor, name);
  }
  const own2 = anchor.style.getPropertyValue("anchor-name");
  if (!own2.split(",").some((part) => part.trim() === name)) {
    const current = getComputedStyle(anchor).getPropertyValue("anchor-name");
    anchor.style.setProperty(
      "anchor-name",
      current && current !== "none" ? `${current}, ${name}` : name
    );
  }
  return name;
}
function unnameAnchor(anchor) {
  const name = names2.get(anchor);
  const rest = anchor.style.getPropertyValue("anchor-name").split(",").map((part) => part.trim()).filter((part) => part && part !== name);
  if (rest.length) {
    anchor.style.setProperty("anchor-name", rest.join(", "));
  } else {
    anchor.style.removeProperty("anchor-name");
  }
  if (!anchor.getAttribute("style")) {
    anchor.removeAttribute("style");
  }
}

// node_modules/@ui-sdk/core/dist/foundation/platform/moves.js
var wakers = /* @__PURE__ */ new Map();
var idle = () => {
};
var unlisten = idle;
var wakeOutside = (event) => wakers.forEach(
  (popup, wake) => event.target instanceof Node && popup?.contains(event.target) || wake()
);
var wakeOnChanges = (records) => wakers.forEach(
  (popup, wake) => records.some(
    (record2) => record2.attributeName != "aria-activedescendant" && !popup?.contains(record2.target)
  ) && wake()
);
function listen2() {
  const listening = new AbortController();
  const options = { capture: true, passive: true, signal: listening.signal };
  const targets = [
    // Pointer moves and focus can change layout through `:hover` and `:focus`
    // styles, and typing through fields that grow with their text. A
    // transition starts after its delay.
    [
      document,
      [
        "scroll",
        "load",
        "input",
        "pointermove",
        "focusin",
        "transitionstart",
        "animationstart"
      ]
    ],
    [window, ["resize"]],
    // Pinch zoom moves the visual viewport without resizing the window.
    [window.visualViewport, ["resize", "scroll"]],
    [document.fonts, ["loadingdone"]]
  ];
  for (const [target, types] of targets) {
    for (const type of types) {
      target?.addEventListener(type, wakeOutside, options);
    }
  }
  const changes = new MutationObserver(wakeOnChanges);
  changes.observe(document, {
    subtree: true,
    childList: true,
    attributes: true,
    characterData: true
  });
  return () => {
    listening.abort();
    changes.disconnect();
  };
}
var roots = /* @__PURE__ */ new Map();
function listenIn2(root) {
  const listening = new AbortController();
  const options = { capture: true, passive: true, signal: listening.signal };
  for (const type of ["scroll", "load", "transitionstart", "animationstart"]) {
    root.addEventListener(type, wakeOutside, options);
  }
  const changes = new MutationObserver(wakeOnChanges);
  changes.observe(root, {
    subtree: true,
    childList: true,
    attributes: true,
    characterData: true
  });
  return () => {
    listening.abort();
    changes.disconnect();
  };
}
function shadowRootsAround(node) {
  const found2 = [];
  for (let at = node; at; ) {
    if (at.nodeType === 11 && "host" in at) {
      found2.push(at);
      at = at.host;
    } else {
      at = at.assignedSlot ?? at.parentNode;
    }
  }
  return found2;
}
function watchShadowRoots(shadowRoots) {
  const watched = [...shadowRoots];
  for (const root of watched) {
    const entry = roots.get(root) ?? { count: 0, stop: listenIn2(root) };
    entry.count++;
    roots.set(root, entry);
  }
  return () => {
    for (const root of watched.splice(0)) {
      const entry = roots.get(root);
      if (--entry.count) {
        continue;
      }
      entry.stop();
      roots.delete(root);
    }
  };
}
function watchMoves(wake, popup) {
  if (!wakers.size) {
    unlisten = listen2();
  }
  const sizes = typeof ResizeObserver == "function" ? new ResizeObserver(wake) : void 0;
  if (popup) {
    sizes?.observe(popup);
  }
  wakers.set(wake, sizes && popup);
  return () => {
    sizes?.disconnect();
    wakers.delete(wake);
    if (wakers.size) {
      return;
    }
    unlisten();
    unlisten = idle;
  };
}

// node_modules/@ui-sdk/core/dist/foundation/platform/position.js
function renderedRect(el) {
  let rendered2 = el;
  if (!el.getClientRects().length) {
    if (getComputedStyle(el).display !== "contents") {
      return void 0;
    }
    rendered2 = el.ownerDocument.createRange();
    rendered2.selectNodeContents(el);
    if (!rendered2.getClientRects().length) {
      return void 0;
    }
  }
  const { x, y, width, height } = rendered2.getBoundingClientRect();
  return { x, y, width, height };
}
function anchorRect(anchor) {
  const rect = "getBoundingClientRect" in anchor ? anchor.getBoundingClientRect() : { width: 0, height: 0, ...anchor };
  return {
    x: rect.x,
    y: rect.y,
    width: rect.width,
    height: rect.height,
    left: rect.x,
    top: rect.y,
    right: rect.x + rect.width,
    bottom: rect.y + rect.height
  };
}
var isVertical = (side) => side === "top" || side === "bottom";
function place(anchor, size, side, align, options) {
  const { sideOffset, alignOffset } = options;
  const vertical = side === "top" || side === "bottom";
  let x = 0;
  let y = 0;
  if (side === "bottom") {
    y = anchor.y + anchor.height + sideOffset;
  }
  if (side === "top") {
    y = anchor.y - size.height - sideOffset;
  }
  if (side === "right") {
    x = anchor.x + anchor.width + sideOffset;
  }
  if (side === "left") {
    x = anchor.x - size.width - sideOffset;
  }
  if (vertical) {
    if (align === "start") {
      x = anchor.x + alignOffset;
    }
    if (align === "center") {
      x = anchor.x + anchor.width / 2 - size.width / 2 + alignOffset;
    }
    if (align === "end") {
      x = anchor.x + anchor.width - size.width - alignOffset;
    }
  } else {
    if (align === "start") {
      y = anchor.y + alignOffset;
    }
    if (align === "center") {
      y = anchor.y + anchor.height / 2 - size.height / 2 + alignOffset;
    }
    if (align === "end") {
      y = anchor.y + anchor.height - size.height - alignOffset;
    }
  }
  return { x, y };
}
function overflow(side, point, size, viewport, padding) {
  if (side === "bottom") {
    return point.y + size.height - (viewport.y + viewport.height - padding);
  }
  if (side === "top") {
    return viewport.y + padding - point.y;
  }
  if (side === "right") {
    return point.x + size.width - (viewport.x + viewport.width - padding);
  }
  return viewport.x + padding - point.x;
}
function available(side, anchor, viewport, options) {
  const { sideOffset, collisionPadding: padding } = options;
  const height = side === "bottom" ? viewport.y + viewport.height - padding - (anchor.y + anchor.height + sideOffset) : side === "top" ? anchor.y - sideOffset - padding - viewport.y : viewport.height - padding * 2;
  const width = side === "right" ? viewport.x + viewport.width - padding - (anchor.x + anchor.width + sideOffset) : side === "left" ? anchor.x - sideOffset - padding - viewport.x : viewport.width - padding * 2;
  return { width: Math.max(0, width), height: Math.max(0, height) };
}
var physicalAlign = (side, align, rtl = false) => rtl && isVertical(side) && align !== "center" ? align === "start" ? "end" : "start" : align;
var clamp = (value, min, max) => Math.min(Math.max(value, min), Math.max(min, max));
function computePlacement(anchor, size, visible, placement2) {
  const viewport = { x: 0, y: 0, ...visible };
  const options = {
    ...placement2,
    side: physicalSide(placement2.side, placement2.rtl)
  };
  const align = physicalAlign(options.side, options.align, options.rtl);
  let side = options.side;
  let point = place(anchor, size, side, align, options);
  const over = overflow(side, point, size, viewport, options.collisionPadding);
  if (over > 0) {
    const other = opposite[side];
    const otherPoint = place(anchor, size, other, align, options);
    if (overflow(other, otherPoint, size, viewport, options.collisionPadding) < over) {
      side = other;
      point = otherPoint;
    }
  }
  const padding = options.collisionPadding;
  const room = available(side, anchor, viewport, options);
  let inside = false;
  if (overflow(side, point, size, viewport, padding) > 0) {
    if ((side === "top" || side === "bottom") && size.height && (anchor.height >= size.height || options.inside)) {
      inside = true;
      point.y = clamp(
        clamp(
          point.y,
          viewport.y + padding,
          viewport.y + viewport.height - size.height - padding
        ),
        anchor.y,
        anchor.y + anchor.height - size.height
      );
      room.height = Math.max(0, viewport.height - padding * 2);
    } else if ((side === "left" || side === "right") && size.width && (anchor.width >= size.width || options.inside)) {
      inside = true;
      point.x = clamp(
        clamp(
          point.x,
          viewport.x + padding,
          viewport.x + viewport.width - size.width - padding
        ),
        anchor.x,
        anchor.x + anchor.width - size.width
      );
      room.width = Math.max(0, viewport.width - padding * 2);
    }
  }
  if (side === "top" || side === "bottom") {
    const x = clamp(
      point.x,
      viewport.x + padding,
      viewport.x + viewport.width - size.width - padding
    );
    point.x = x === point.x ? x : clamp(x, anchor.x - size.width, anchor.x + anchor.width);
  } else {
    const y = clamp(
      point.y,
      viewport.y + padding,
      viewport.y + viewport.height - size.height - padding
    );
    point.y = y === point.y ? y : clamp(y, anchor.y - size.height, anchor.y + anchor.height);
  }
  return {
    ...point,
    side,
    align: options.align,
    available: room,
    inside
  };
}
var stillFrames = 3;
var slowCheck = 500;
var roomVariables = ["--available-height", "--available-width"];
var roomRegistered = false;
function preparePosition() {
  if (roomRegistered) {
    return;
  }
  roomRegistered = true;
  ahead(() => registerUninherited(roomVariables));
}
function createWriter(el) {
  const written = /* @__PURE__ */ new Map();
  const changed = (name, value) => {
    if (written.get(name) === value) {
      return false;
    }
    written.set(name, value);
    return true;
  };
  return {
    style(name, value) {
      if (changed(`style:${name}`, value)) {
        el.style.setProperty(name, value);
      }
    },
    attribute(name, value) {
      if (!changed(name, value)) {
        return;
      }
      if (value === null) {
        el.removeAttribute(name);
      } else {
        el.setAttribute(name, value);
      }
    },
    reset: () => written.clear()
  };
}
function visibleViewport() {
  const visual = window.visualViewport;
  return {
    x: visual?.offsetLeft ?? 0,
    y: visual?.offsetTop ?? 0,
    width: visual?.width ?? document.documentElement.clientWidth,
    height: visual?.height ?? document.documentElement.clientHeight
  };
}
function position(anchorOrGetter, el, optionsOrGetter = {}, onAnchorHidden) {
  const read = () => typeof optionsOrGetter === "function" ? optionsOrGetter() : optionsOrGetter;
  const anchorOf = () => typeof anchorOrGetter === "function" ? anchorOrGetter() : anchorOrGetter;
  const resolve = (options) => ({
    side: options.side ?? "bottom",
    align: options.align ?? "start",
    sideOffset: Number(options.sideOffset ?? 4),
    alignOffset: Number(options.alignOffset ?? 0),
    collisionPadding: Number(options.collisionPadding ?? 8)
  });
  registerUninherited(roomVariables);
  Object.assign(el.style, {
    position: "fixed",
    inset: "auto",
    margin: "0",
    left: "0",
    top: "0"
  });
  const popup = createWriter(el);
  const style = getComputedStyle(el);
  let arrowWriter;
  let last = "";
  let insideAt = "";
  let placed = false;
  let renderedAnchor;
  let unwatched2 = false;
  let stopped = false;
  let watchedRoots = [];
  let unwatchRoots = () => {
  };
  let decided = false;
  let anchoring;
  let anchoredAt = { left: "0", top: "0" };
  let lastAnchorBox;
  const anchoredStyles = /* @__PURE__ */ new Set();
  function unanchor(at = { left: "0", top: "0" }) {
    if (anchoring) {
      unnameAnchor(anchoring.anchor);
    }
    anchoring = void 0;
    for (const name of anchoredStyles) {
      popup.style(name, "");
    }
    anchoredStyles.clear();
    last = "";
    popup.style("inset", "auto");
    popup.style("margin", "0");
    popup.style("left", at.left);
    popup.style("top", at.top);
  }
  function update() {
    if (stopped) {
      return false;
    }
    const options = read();
    const resolved = resolve(options);
    const arrowPadding = Number(options.arrowPadding ?? 6);
    const anchor = anchorOf();
    if (!anchor) {
      return false;
    }
    const node = "nodeType" in anchor ? anchor : void 0;
    const shown = node && renderedRect(node);
    if (node && placed && (!node.isConnected || !shown)) {
      if (anchoring) {
        unanchor(anchoredAt);
      }
      if (node.isConnected && renderedAnchor === node) {
        renderedAnchor = void 0;
        onAnchorHidden?.();
      }
      return false;
    }
    renderedAnchor = shown ? node : void 0;
    const around = node ? shadowRootsAround(node) : [];
    if (around.length !== watchedRoots.length || around.some((root, index) => root !== watchedRoots[index])) {
      unwatchRoots();
      watchedRoots = around;
      unwatchRoots = watchShadowRoots(around);
    }
    unwatched2 = !node && "getBoundingClientRect" in anchor;
    const viewport = visibleViewport();
    if (anchoring && (node !== anchoring.anchor || !fillsLayoutViewport(viewport))) {
      unanchor();
    }
    if (!decided) {
      decided = true;
      if (node && shown && anchorable(node, shown, el, style, viewport)) {
        anchoring = { anchor: node, name: nameAnchor(node) };
      } else {
        for (const name of leftoverStyles) {
          if (el.style.getPropertyValue(name)) {
            el.style.removeProperty(name);
          }
        }
      }
    } else if (anchoring) {
      nameAnchor(anchoring.anchor);
    }
    const first = !placed;
    const settles = first && entering.has(el);
    const transition = el.style.transition;
    if (first && !settles) {
      el.style.transition = "none";
    }
    const a = anchorRect(shown ?? anchor);
    const offsets = { width: el.offsetWidth, height: el.offsetHeight };
    const arrow = arrowOf(options);
    const arrowSize = arrow ? { width: arrow.offsetWidth, height: arrow.offsetHeight } : void 0;
    const surroundings = `${a.x},${a.y},${a.width},${a.height},${viewport.x},${viewport.y},${viewport.width},${viewport.height},${resolved.side},${resolved.align},${resolved.sideOffset},${resolved.alignOffset},${resolved.collisionPadding}`;
    const key = `${surroundings},${offsets.width},${offsets.height},${arrowSize?.width ?? ""},${arrowSize?.height ?? ""},${arrowPadding}`;
    if (key === last && (!arrow || arrow === arrowWriter?.el)) {
      return false;
    }
    last = key;
    const inner = {
      left: el.clientLeft,
      top: el.clientTop,
      width: el.clientWidth,
      height: el.clientHeight
    };
    const rtl = style.direction === "rtl";
    const exact = exactSize(style, offsets);
    if (anchoring) {
      const side = physicalSide(resolved.side, rtl);
      const styles2 = anchorStyles(
        anchoring.name,
        side,
        physicalAlign(side, resolved.align, rtl),
        resolved,
        exact
      );
      for (const [name, value] of Object.entries(styles2)) {
        anchoredStyles.add(name);
        popup.style(name, value);
      }
    }
    const box = untransformed(el.getBoundingClientRect(), exact, style);
    const { scale } = box;
    const size = {
      width: exact.width * scale.x,
      height: exact.height * scale.y
    };
    const placement2 = {
      ...resolved,
      inside: insideAt === surroundings,
      sideOffset: resolved.sideOffset * (isVertical(resolved.side) ? scale.y : scale.x),
      alignOffset: resolved.alignOffset * (isVertical(resolved.side) ? scale.x : scale.y),
      rtl
    };
    const anchorBox = { x: a.x, y: a.y, width: a.width, height: a.height };
    const result = computePlacement(anchorBox, size, viewport, placement2);
    insideAt = result.inside ? surroundings : "";
    const previous = lastAnchorBox;
    lastAnchorBox = anchorBox;
    const near = (point) => Math.abs(box.x - point.x) <= 1 && Math.abs(box.y - point.y) <= 1;
    if (anchoring) {
      const caughtUp = near(result);
      const behind = !caughtUp && !!previous && near(computePlacement(previous, size, viewport, placement2));
      if (!caughtUp && !behind) {
        unanchor();
        if (!settles) {
          el.style.transition = transition;
        }
        return update();
      }
      if (behind) {
        last = "";
      }
      anchoredAt = {
        left: `${parseFloat(style.left) + parseFloat(style.marginLeft)}px`,
        top: `${parseFloat(style.top) + parseFloat(style.marginTop)}px`
      };
    } else {
      const origin = {
        x: box.x - (parseFloat(style.left) || 0) * scale.x,
        y: box.y - (parseFloat(style.top) || 0) * scale.y
      };
      const ratio = el.ownerDocument.defaultView?.devicePixelRatio || 1;
      const snap = (value) => Math.round(value * ratio) / ratio;
      popup.style("left", `${snap((result.x - origin.x) / scale.x)}px`);
      popup.style("top", `${snap((result.y - origin.y) / scale.y)}px`);
    }
    const across = isVertical(result.side) ? scale.x : scale.y;
    if (first) {
      placed = true;
      if (!settles) {
        void style.left;
        el.style.transition = transition;
      }
    }
    popup.attribute("data-side", result.side);
    popup.attribute("data-align", result.align);
    popup.style("--available-height", `${result.available.height / scale.y}px`);
    popup.style("--available-width", `${result.available.width / scale.x}px`);
    popup.style("--anchor-width", `${a.width / scale.x}px`);
    popup.style("--anchor-height", `${a.height / scale.y}px`);
    const [originX, originY] = transformOrigin(
      result.side,
      result.align,
      rtl,
      a,
      size,
      result
    );
    popup.style(
      "--transform-origin",
      `${Math.round(originX / scale.x)}px ${Math.round(originY / scale.y)}px`
    );
    const paddingBox = {
      x: result.x + inner.left * scale.x,
      y: result.y + inner.top * scale.y,
      width: inner.width * scale.x,
      height: inner.height * scale.y
    };
    const edge = arrowOffset(a, paddingBox, result.side, arrowPadding * across);
    popup.style("--arrow-offset", `${Math.round(edge / across)}px`);
    if (arrow && arrowSize) {
      const box2 = { ...paddingBox, ...size };
      const length = {
        width: arrowSize.width * scale.x,
        height: arrowSize.height * scale.y
      };
      const placed2 = computeArrow(
        a,
        box2,
        length,
        result.side,
        arrowPadding * across
      );
      const offset = Math.round(placed2.offset / across);
      if (arrowWriter?.el !== arrow) {
        arrowWriter = { el: arrow, write: createWriter(arrow) };
      }
      const { write } = arrowWriter;
      write.style("position", "absolute");
      write.style("left", isVertical(result.side) ? `${offset}px` : "");
      write.style("top", isVertical(result.side) ? "" : `${offset}px`);
      write.attribute("data-side", result.side);
      write.attribute("data-align", result.align);
      write.attribute("data-arrow-clamped", placed2.clamped ? "" : null);
    }
    return true;
  }
  let frame = 0;
  let still = 0;
  function loop() {
    frame = 0;
    still = update() ? 0 : still + 1;
    if (still < stillFrames || unwatched2) {
      frame = requestAnimationFrame(loop);
    }
  }
  function wake() {
    still = 0;
    frame || (frame = requestAnimationFrame(loop));
  }
  const unwatch = watchMoves(wake, el);
  const slow = setInterval(() => frame || update() && wake(), slowCheck);
  update();
  wake();
  const stop = () => {
    cancelAnimationFrame(frame);
    clearInterval(slow);
    unwatch();
    unwatchRoots();
    watchedRoots = [];
    stopped = true;
  };
  const initial = read();
  let asked = optionsKey(initial);
  let askedArrow = arrowOf(initial);
  function follow() {
    const options = read();
    const next = optionsKey(options);
    const arrow = arrowOf(options);
    if (next === asked && arrow === askedArrow) {
      return;
    }
    asked = next;
    askedArrow = arrow;
    wake();
  }
  return Object.assign(stop, {
    follow,
    place() {
      placed = false;
      last = "";
      popup.reset();
      arrowWriter?.write.reset();
      update();
    }
  });
}
var leftoverStyles = [
  "position-anchor",
  "position-try-fallbacks",
  "position-visibility"
];
var arrowOf = (options) => typeof options.arrow === "function" ? options.arrow() : options.arrow;
var optionsKey = (options) => [
  options.side,
  options.align,
  options.sideOffset,
  options.alignOffset,
  options.collisionPadding,
  options.arrowPadding
].join();
function exactSize(style, offsets) {
  const px = (name) => parseFloat(style.getPropertyValue(name)) || 0;
  const edges = (start, end) => style.boxSizing === "border-box" ? 0 : px(`padding-${start}`) + px(`padding-${end}`) + px(`border-${start}-width`) + px(`border-${end}-width`);
  const width = parseFloat(style.width) + edges("left", "right");
  const height = parseFloat(style.height) + edges("top", "bottom");
  const exact = {
    width: Math.abs(width - offsets.width) < 1,
    height: Math.abs(height - offsets.height) < 1
  };
  return {
    width: exact.width ? width : offsets.width,
    height: exact.height ? height : offsets.height,
    exact
  };
}
var angle = (value) => {
  const number3 = parseFloat(value) || 0;
  if (value.endsWith("turn")) {
    return number3 * 2 * Math.PI;
  }
  if (value.endsWith("grad")) {
    return number3 * Math.PI / 200;
  }
  if (value.endsWith("rad")) {
    return number3;
  }
  return number3 * Math.PI / 180;
};
var remainingScale = (shown, whole, exact = false) => whole > 0.01 && Math.abs(shown - whole) >= (exact ? 0.05 : 1) ? shown / whole : 1;
function untransformed(rect, size, style) {
  const hasTranslate = !!style.translate && style.translate !== "none";
  const hasRotate = !!style.rotate && style.rotate !== "none";
  const hasScale = !!style.scale && style.scale !== "none";
  const hasTransform = !!style.transform && style.transform !== "none";
  if (!hasTranslate && !hasRotate && !hasScale && !hasTransform) {
    return {
      x: rect.x,
      y: rect.y,
      scale: {
        x: remainingScale(rect.width, size.width, size.exact?.width),
        y: remainingScale(rect.height, size.height, size.exact?.height)
      }
    };
  }
  const [originX = 0, originY = 0] = style.transformOrigin.split(" ").map((part) => parseFloat(part) || 0);
  const length = (part, whole) => !part ? 0 : part.endsWith("%") ? parseFloat(part) / 100 * whole : parseFloat(part) || 0;
  const moves2 = hasTranslate ? style.translate.split(" ") : [];
  const moveX = length(moves2[0], size.width);
  const moveY = length(moves2[1], size.height);
  const turn = hasRotate ? style.rotate.split(" ") : [];
  const named2 = { x: [1, 0, 0], y: [0, 1, 0], z: [0, 0, 1] }[turn[0]];
  const [kx, ky, kz] = named2 ?? (turn.length === 4 ? turn.slice(0, 3).map(parseFloat) : [0, 0, 1]);
  const axis = Math.hypot(kx, ky, kz) || 1;
  const [ux, uy, uz] = [kx / axis, ky / axis, kz / axis];
  const radians = turn.length ? angle(turn[turn.length - 1]) : 0;
  const [cos, sin] = [Math.cos(radians), Math.sin(radians)];
  const r = [
    cos + (1 - cos) * ux * ux,
    (1 - cos) * ux * uy - sin * uz,
    (1 - cos) * ux * uy + sin * uz,
    cos + (1 - cos) * uy * uy
  ];
  const [scaleX = 1, scaleY = scaleX] = hasScale ? style.scale.split(" ").map(parseFloat) : [];
  const matrix = hasTransform ? /^matrix(3d)?\((.*)\)$/.exec(style.transform) : null;
  const m = matrix?.[2].split(",").map(parseFloat) ?? [];
  const [a, b, c, d, e, f, p, q, w] = !matrix ? [1, 0, 0, 1, 0, 0, 0, 0, 1] : matrix[1] ? [m[0], m[1], m[4], m[5], m[12], m[13], m[3], m[7], m[15]] : [...m, 0, 0, 1];
  const corner = (x, y) => {
    const [dx, dy] = [x - originX, y - originY];
    const depth = p * dx + q * dy + w || 1;
    const tx = scaleX * (a * dx + c * dy + e) / depth;
    const ty = scaleY * (b * dx + d * dy + f) / depth;
    return [
      originX + moveX + r[0] * tx + r[1] * ty,
      originY + moveY + r[2] * tx + r[3] * ty
    ];
  };
  const corners = [
    corner(0, 0),
    corner(size.width, 0),
    corner(0, size.height),
    corner(size.width, size.height)
  ];
  const xs = corners.map(([x]) => x);
  const ys = corners.map(([, y]) => y);
  const left = Math.min(...xs);
  const top = Math.min(...ys);
  const scale = {
    x: remainingScale(rect.width, Math.max(...xs) - left, size.exact?.width),
    y: remainingScale(rect.height, Math.max(...ys) - top, size.exact?.height)
  };
  return { x: rect.x - scale.x * left, y: rect.y - scale.y * top, scale };
}
function computeArrow(anchor, popup, arrow, side, padding) {
  const vertical = side === "top" || side === "bottom";
  const length = vertical ? arrow.width : arrow.height;
  const center = vertical ? anchor.x + anchor.width / 2 - popup.x : anchor.y + anchor.height / 2 - popup.y;
  const ideal = center - length / 2;
  const max = (vertical ? popup.width : popup.height) - length - padding;
  const offset = Math.max(padding, Math.min(ideal, max));
  return { offset: Math.round(offset), clamped: Math.abs(offset - ideal) > 0.5 };
}
function arrowOffset(anchor, box, side, padding) {
  const vertical = side === "top" || side === "bottom";
  const center = vertical ? anchor.x + anchor.width / 2 - box.x : anchor.y + anchor.height / 2 - box.y;
  const length = vertical ? box.width : box.height;
  return Math.round(
    Math.min(Math.max(center, padding), Math.max(padding, length - padding))
  );
}
function transformOrigin(side, align, rtl, a, size, point) {
  if (side === "top" || side === "bottom") {
    const start = rtl ? a.right - point.x : a.left - point.x;
    const end = rtl ? a.left - point.x : a.right - point.x;
    const x = align === "center" ? a.left + a.width / 2 - point.x : align === "start" ? start : end;
    return [x, side === "bottom" ? 0 : size.height];
  }
  const y = align === "center" ? a.top + a.height / 2 - point.y : align === "start" ? a.top - point.y : a.bottom - point.y;
  return [side === "right" ? 0 : size.width, y];
}

// node_modules/@ui-sdk/core/dist/foundation/focus/roving-focus.js
var stops = /* @__PURE__ */ new WeakMap();
function rovingStopOf(el) {
  return stops.get(el)?.();
}
function createClaim() {
  let claimed;
  return (key, eligible) => {
    if (claimed === void 0 && eligible) {
      claimed = key;
    }
    return claimed === key;
  };
}
function createRovingFocus(context, options) {
  const { store } = context;
  const key = options.key;
  const remember = options.remember ?? true;
  const order = createOrder();
  const claim2 = createClaim();
  let remembered = null;
  let moving2 = false;
  const setStop = (itemKey2) => {
    moving2 = true;
    store.set({ [key]: itemKey2 });
    moving2 = false;
  };
  let pending = null;
  let holder = null;
  const orientation = () => options.orientation?.() ?? "vertical";
  const isDisabled2 = (item) => options.disabled?.(item) ?? false;
  const isFocusable = (item) => options.focusable?.(item) ?? true;
  const isPreferred = (item) => options.preferred?.(item) ?? false;
  function stopFor(preferred = isPreferred) {
    const list = order.list();
    if (!list.length) {
      return;
    }
    if (pending && !list.some(({ part }) => part.key === pending.key && isFocusable(part))) {
      return;
    }
    const candidates2 = list.map(({ part }) => ({
      key: part.key,
      disabled: isDisabled2(part),
      focusable: isFocusable(part),
      preferred: preferred(part)
    }));
    const held3 = remember ? remembered : list.find(({ el }) => el === holder)?.part.key ?? null;
    return rovingStop(candidates2, held3);
  }
  function check() {
    const stop2 = stopFor();
    if (stop2 !== void 0) {
      setStop(stop2);
    }
  }
  let queued2 = false;
  let joined = false;
  function queue(joinedOrLeft) {
    joined || (joined = joinedOrLeft);
    if (queued2) {
      return;
    }
    queued2 = true;
    afterBind(() => {
      queued2 = false;
      check();
      focusPending();
      if (joined) {
        options.onItemsChange?.();
      }
      joined = false;
    });
  }
  function moveTo(itemKey2, from) {
    const move = pending = { key: itemKey2, from };
    const before = remembered;
    if (remember) {
      remembered = itemKey2;
    }
    setStop(itemKey2);
    setTimeout(() => {
      focusPending();
      if (pending !== move) {
        return;
      }
      pending = null;
      if (remembered === itemKey2) {
        remembered = before;
      }
      queue(false);
    });
  }
  const focusOn = (el) => {
    el.focus();
    return el.ownerDocument.activeElement === el;
  };
  function focusPending() {
    if (!pending) {
      return;
    }
    const item = order.list().find(({ part }) => part.key === pending.key);
    if (!item || !isFocusable(item.part)) {
      return;
    }
    const active2 = item.el.ownerDocument.activeElement;
    const untouched = active2 === pending.from || active2 === null || active2 === item.el.ownerDocument.body;
    if (!untouched || focusOn(item.el)) {
      pending = null;
    }
  }
  let stop = store.get()[key];
  context.onDestroy(
    store.subscribe(() => {
      const was = stop;
      stop = store.get()[key];
      if (stop === null && was !== null && !moving2) {
        remembered = null;
      }
      if (stop === was && order.size()) {
        queue(false);
      }
    })
  );
  function focusables2() {
    return order.list().filter(({ part }) => isFocusable(part)).map(({ part, el }) => ({ key: part.key, props: part.props, el }));
  }
  const roving = {
    /** Joins a bound part to the group. Call it from the item slot's `bind` and return its cleanup. */
    bind(el, part) {
      const leave = order.add({ key: part.key, el, part });
      if (pending?.left && pending.from === el) {
        const was = pending.key;
        pending.key = part.key;
        if (remembered === was) {
          remembered = part.key;
        }
        if (store.get()[key] === was) {
          setStop(part.key);
        }
        if (el.ownerDocument.activeElement === el) {
          holder = el;
        }
      }
      const focused = () => {
        holder = el;
        if (remember) {
          roving.remember(part.key);
        }
      };
      const blurred = () => {
        if (holder === el) {
          holder = null;
          if (!remember) {
            queue(false);
          }
        }
      };
      el.addEventListener("focus", focused);
      el.addEventListener("blur", blurred);
      stops.set(el, () => {
        const stop2 = stopFor() ?? store.get()[key];
        return order.list().find((item) => item.part.key === stop2)?.el;
      });
      let unwatch;
      if (options.disabled || options.preferred) {
        let wasDisabled = isDisabled2(part);
        let wasPreferred = isPreferred(part);
        unwatch = onProps(part, () => {
          const nextDisabled = isDisabled2(part);
          const nextPreferred = isPreferred(part);
          if (nextDisabled === wasDisabled && nextPreferred === wasPreferred) {
            return;
          }
          wasDisabled = nextDisabled;
          wasPreferred = nextPreferred;
          queue(false);
        });
      }
      queue(true);
      return () => {
        unwatch?.();
        el.removeEventListener("focus", focused);
        el.removeEventListener("blur", blurred);
        stops.delete(el);
        const doc = el.ownerDocument;
        const had = !!doc && (doc.activeElement === el || holder === el && doc.activeElement === doc.body);
        if (holder === el) {
          holder = null;
        }
        leave();
        if (had && !pending && store.get()[key] === part.key) {
          const wait2 = pending = { key: part.key, from: el, left: true };
          setTimeout(() => {
            if (pending !== wait2) {
              return;
            }
            pending = null;
            queue(false);
          });
        }
        queue(true);
      };
    },
    /** The item's `tabindex`: `"0"` for the item with the stop, `"-1"` for the rest. Pure, so `attrs` can call it. */
    tabIndex(state, part) {
      const stop2 = state[key] ?? null;
      if (stop2 !== null) {
        return stop2 === part.key ? "0" : "-1";
      }
      const eligible = options.claims ? options.claims(state, part) : !isDisabled2(part) && isFocusable(part);
      return claim2(part.key, eligible) ? "0" : "-1";
    },
    /**
     * Moves focus for a key pressed on an item's element. Returns the key it
     * moved to, the key it moved from and whether Shift was held, so the
     * caller can extend a selection, or `undefined` when the key isn't the
     * group's. At either end without `loop`, `key` is `from`.
     */
    keydown(event, el) {
      if (event.defaultPrevented || event.altKey) {
        return;
      }
      if (!options.move) {
        if (event.ctrlKey || event.metaKey) {
          return;
        }
        const eventKey = event.key;
        const dir = orientation();
        let step;
        if (eventKey === "Home") {
          step = "first";
        } else if (eventKey === "End") {
          step = "last";
        } else if (eventKey === "ArrowDown") {
          if (dir !== "horizontal") {
            step = 1;
          }
        } else if (eventKey === "ArrowUp") {
          if (dir !== "horizontal") {
            step = -1;
          }
        } else if (eventKey === "ArrowLeft" || eventKey === "ArrowRight") {
          if (dir !== "vertical") {
            step = stepFor(eventKey, dir, isRTL(el));
          }
        }
        if (step === void 0) {
          return;
        }
        const list2 = options.focusable ? focusables2() : order.list();
        let fromIndex = -1;
        for (let index = 0; index < list2.length; index++) {
          if (list2[index].el === el) {
            fromIndex = index;
            break;
          }
        }
        if (fromIndex === -1) {
          return;
        }
        const from2 = list2[fromIndex];
        const next2 = list2[moveIndex(fromIndex, step, list2.length, options.loop?.() ?? false)];
        if (!next2) {
          return;
        }
        event.preventDefault();
        if (next2 !== from2 && !focusOn(next2.el)) {
          moveTo(next2.key, el);
        }
        return { key: next2.key, from: from2.key, shift: event.shiftKey };
      }
      const list = focusables2();
      const from = list.find((item) => item.el === el);
      if (!from) {
        return;
      }
      const to = options.move(event, { from, items: list, rtl: isRTL(el) });
      if (to === void 0) {
        return;
      }
      event.preventDefault();
      const next = list.find((item) => item.key === to);
      if (!next || next !== from && !focusOn(next.el)) {
        moveTo(to, el);
      }
      return { key: to, from: from.key, shift: event.shiftKey };
    },
    /** The items that can take focus now, in document order, with their elements. */
    items: focusables2,
    /**
     * Focuses an item, or the one with the stop, or the first. An item that
     * isn't rendered or focusable yet takes the stop now and focus once it can.
     */
    focus(itemKey2) {
      if (itemKey2 !== void 0) {
        const item = order.list().find(({ part }) => part.key === itemKey2);
        if (item && isFocusable(item.part) && focusOn(item.el)) {
          return;
        }
        moveTo(
          itemKey2,
          typeof document === "undefined" ? null : document.activeElement
        );
        return;
      }
      const list = order.list();
      (list.find((item) => item.key === stop) ?? list[0])?.el.focus();
    },
    /**
     * Moves the stop to an item as if focus had landed on it, for an item
     * whose focus went elsewhere, like a menubar trigger whose menu took it.
     * A group that doesn't `remember` ignores it, since its stop follows the
     * preferred item.
     */
    remember(itemKey2) {
      if (!remember) {
        return;
      }
      remembered = itemKey2;
      setStop(itemKey2);
    },
    /** Moves the stop to where the group's rules put it now. It also runs on its own after items join or leave and after state changes. */
    check,
    /**
     * Where the group's rules would put the stop if `preferred` said which
     * items are preferred, like the tab a value from options selects, without
     * moving it. Undefined while the bound items can't decide it, like when
     * none is preferred yet: the item may be about to bind, as when its value
     * changed, and the group decides once it has.
     */
    stopFor: (preferred) => order.list().some(({ part }) => preferred(part)) ? stopFor(preferred) : void 0
  };
  return roving;
}

// node_modules/@ui-sdk/core/dist/foundation/popups/bridge.js
function bridgeBetween(trigger, popup, padding = 4) {
  const corners = [trigger, popup].flatMap((box) => [
    { x: box.left - padding, y: box.top - padding },
    { x: box.right + padding, y: box.top - padding },
    { x: box.right + padding, y: box.bottom + padding },
    { x: box.left - padding, y: box.bottom + padding }
  ]);
  const hull = convexHull(corners);
  return (x, y) => {
    for (let index = 0; index < hull.length; index++) {
      const from = hull[index];
      const to = hull[(index + 1) % hull.length];
      if ((to.x - from.x) * (y - from.y) - (to.y - from.y) * (x - from.x) < 0) {
        return false;
      }
    }
    return true;
  };
}
function cross(a, b, c) {
  return (b.x - a.x) * (c.y - a.y) - (b.y - a.y) * (c.x - a.x);
}
function convexHull(points) {
  const sorted = [...points].sort((a, b) => a.x - b.x || a.y - b.y);
  const half = (list) => {
    const chain = [];
    for (const point of list) {
      while (chain.length >= 2 && cross(chain[chain.length - 2], chain[chain.length - 1], point) <= 0) {
        chain.pop();
      }
      chain.push(point);
    }
    chain.pop();
    return chain;
  };
  return [...half(sorted), ...half(sorted.reverse())];
}

// node_modules/@ui-sdk/core/dist/foundation/popups/hover.js
function createHoverIntent(options) {
  let openTimer;
  let closeTimer;
  let stopBridge;
  function stopWatching() {
    stopBridge?.();
    stopBridge = void 0;
  }
  function clear() {
    clearTimeout(openTimer);
    clearTimeout(closeTimer);
    stopWatching();
  }
  function scheduleClose(event) {
    stopWatching();
    clearTimeout(closeTimer);
    closeTimer = setTimeout(() => options.close(event), options.closeDelay());
  }
  return {
    clear,
    // The pointer entered the trigger or the popup. Entering either keeps an
    // open popup open. From the trigger, `open` runs after `delay`, at once
    // for 0. Touch has no hover, so a tap never counts.
    enter(event, open, delay = 0) {
      if (event.pointerType === "touch") {
        return;
      }
      clearTimeout(closeTimer);
      stopWatching();
      if (!open) {
        return;
      }
      clearTimeout(openTimer);
      if (delay > 0) {
        openTimer = setTimeout(open, delay);
      } else {
        open();
      }
    },
    // The pointer left the trigger or the popup. A pending open is dropped.
    // On its way between the two, the popup stays open until the pointer
    // leaves the area that spans both.
    leave(event) {
      if (event.pointerType === "touch") {
        return;
      }
      clearTimeout(openTimer);
      if (!options.closesOnLeave()) {
        return;
      }
      const trigger = options.trigger();
      const popup = options.popup();
      if (!trigger || !popup) {
        return scheduleClose(event);
      }
      const inside = bridgeBetween(
        trigger.getBoundingClientRect(),
        popup.getBoundingClientRect()
      );
      if (!inside(event.clientX, event.clientY)) {
        return scheduleClose(event);
      }
      stopWatching();
      stopBridge = on(popup.ownerDocument, "pointermove", (move) => {
        if (!inside(move.clientX, move.clientY)) {
          scheduleClose(move);
        }
      });
    }
  };
}

// node_modules/@ui-sdk/core/dist/foundation/popups/popup-features.js
function contentAnchor(el, setting, fallback) {
  if (typeof setting !== "string") {
    return setting ?? fallback();
  }
  const root = el.getRootNode();
  const own2 = root === el.ownerDocument ? null : root.querySelector(setting);
  return own2 ?? el.ownerDocument.querySelector(setting);
}
function placementOptions(props, defaults, arrow) {
  return {
    side: props.side ?? defaults.side ?? "bottom",
    align: props.align ?? defaults.align,
    sideOffset: props.sideOffset ?? defaults.sideOffset ?? 4,
    alignOffset: props.alignOffset ?? defaults.alignOffset ?? 0,
    collisionPadding: props.collisionPadding,
    arrow,
    arrowPadding: props.arrowPadding
  };
}
var placement = {
  position,
  prepare: () => whenKept(preparePosition),
  anchor: contentAnchor,
  options: placementOptions
};
function pressOpening(core) {
  const { store, preset } = core;
  function press2(key, props, event) {
    if (props.disabled) {
      return;
    }
    const by = openerOf(event);
    if (!store.get().open) {
      return core.control.show({
        event,
        by,
        reason: "trigger-press",
        trigger: key,
        payload: props.payload
      });
    }
    const active2 = store.get().trigger;
    if (active2 !== null && active2 !== key) {
      return core.control.takeOver({
        trigger: key,
        payload: props.payload,
        reason: "trigger-press",
        event
      });
    }
    if (core.popup.opener() === "hover") {
      return core.control.show({ event, by });
    }
    core.control.hide({ reason: "trigger-press", event });
  }
  return {
    press: press2,
    // Elements other than buttons need Enter and Space wired up. Says whether it took the key.
    keydown(event, el, key, props) {
      if (el.tagName === "BUTTON" || event.key !== "Enter" && event.key !== " ") {
        return false;
      }
      event.preventDefault();
      press2(key, props, event);
      return true;
    },
    // A press on another trigger takes the popup over instead of closing and
    // reopening it. Focus moving there still leaves it.
    contains: (target, event) => !!event && elements(core, core.triggerSlot).some(
      ({ el, props }) => el.contains(target) && !props.disabled
    ),
    // Where focus goes on open: the content's `initialFocus`. `"auto"` picks
    // what the popup prefers, like a dialog's autofocused element, else the
    // first focusable element, else the content itself.
    initialFocus(content, setting = "auto", preferred) {
      if (setting === "none") {
        return;
      }
      if (setting === "content") {
        return content;
      }
      if (setting === "auto") {
        const first = composedTabbables(content)[0];
        const stop = first && rovingStopOf(first);
        return preferred?.() ?? (stop && composedContains(content, stop) ? stop : first) ?? content;
      }
      if (typeof setting === "function") {
        return setting() ?? content;
      }
      if (typeof setting === "string") {
        return content.querySelector(setting) ?? content;
      }
      return isBrowser && setting instanceof HTMLElement ? setting : content;
    },
    // Named by its title, else its own `aria-label`, else its trigger. Until
    // the content binds, as on the server, the trigger names it: a title may
    // not render, and a missing one would leave it with no name at all.
    contentAttrs: (state, id, role) => ({
      "aria-labelledby": role ? state.titled ? `${id}-title` : state.named ? void 0 : `${id}-trigger` : void 0,
      "aria-describedby": state.described ? `${id}-description` : void 0,
      "aria-modal": (role === "dialog" || role === "alertdialog") && state.modal === true ? "true" : void 0,
      "data-presentation": preset.presentation && state.presentation
    }),
    // A button that says what kind of popup it opens, and whether it's open.
    // Content without a role, like a navigation menu's panel, is no popup to name.
    triggerAttrs(state, id, key, props, role) {
      const haspopup = role === "menu" || role === "listbox" ? role : role && "dialog";
      return {
        ...popupTriggerAttrs(
          state,
          id,
          haspopup ?? "",
          key,
          core.firstTrigger()
        ),
        "aria-haspopup": haspopup,
        type: "button",
        ...disabledTriggerAttrs(props)
      };
    }
  };
}
var hoverOpened = /* @__PURE__ */ new Set();
function closeOtherHovered(core, trigger, event) {
  for (const other of hoverOpened) {
    const popup = other.popup.element();
    if (!other.store.get().open || other.popup.opener() !== "hover") {
      hoverOpened.delete(other);
    } else if (other !== core && !popup?.contains(trigger ?? null) && !popup?.contains(document.activeElement)) {
      other.control.hide({ reason: "trigger-hover", event, focus: false });
    }
  }
}
function hoverOpening(core, group) {
  const { store, options, preset } = core;
  core.onDestroy(() => hoverOpened.delete(core));
  const intent = createHoverIntent({
    trigger: core.triggerElement,
    popup: () => core.popup.element(),
    closesOnLeave: () => store.get().open && core.popup.opener() === "hover",
    closeDelay: () => options().closeDelay ?? preset.closeDelay ?? 0,
    close(event) {
      if (core.popup.element()?.contains(document.activeElement)) {
        return;
      }
      core.control.hide({ reason: "trigger-hover", event, focus: false });
    }
  });
  core.onDestroy(intent.clear);
  const opens = () => (!preset.press || !!options().openOnHover) && !options().disabled;
  const leave = (event) => opens() && intent.leave(event);
  return {
    clear: intent.clear,
    // The pointer entered a trigger, with its key, or the content, without one.
    enter(event, key, payload) {
      if (!opens()) {
        return;
      }
      if (key === void 0) {
        return intent.enter(event);
      }
      const open = () => {
        if (!opens() || core.triggerDisabled(key)) {
          return;
        }
        if (!group) {
          closeOtherHovered(core, core.element(core.triggerSlot, key), event);
          hoverOpened.add(core);
        }
        core.control.show({
          by: "hover",
          event,
          reason: "trigger-hover",
          trigger: key,
          payload
        });
      };
      if (store.get().open) {
        intent.enter(event);
        if (store.get().trigger !== key) {
          open();
        }
        return;
      }
      const delay = options().delay ?? preset.delay ?? 300;
      intent.enter(event, open, group ? group.delay(delay) : delay);
    },
    leave,
    // The pointer left the content, unless onto the trigger.
    leaveContent(event) {
      const target = event.relatedTarget;
      if (!target || !core.triggerElement()?.contains(target)) {
        leave(event);
      }
    }
  };
}
function focusOpening(core) {
  const { store, options, preset } = core;
  let timer;
  const clear = () => clearTimeout(timer);
  core.onDestroy(clear);
  return {
    clear,
    enter(key, payload, event) {
      if (options().disabled || !isFocusFromKeyboard()) {
        return;
      }
      const open = () => {
        if (!options().disabled && !core.triggerDisabled(key) && core.element(core.triggerSlot, key)?.contains(document.activeElement)) {
          core.control.show({
            by: "keyboard",
            event,
            reason: "trigger-focus",
            trigger: key,
            payload
          });
        }
      };
      const wait2 = preset.focusDelay ?? options().delay ?? preset.delay ?? 0;
      clear();
      if (store.get().open) {
        open();
        return;
      }
      if (wait2 > 0) {
        timer = setTimeout(open, wait2);
      } else {
        open();
      }
    },
    leave(event) {
      clear();
      if (!store.get().open || core.popup.opener() === "hover") {
        return;
      }
      const next = event.relatedTarget;
      if (next && (core.popup.element()?.contains(next) || [...core.parts()].some(
        (part) => part.slot === core.triggerSlot && part.el?.contains(next) && !core.triggerDisabled(part.key)
      ))) {
        return;
      }
      core.control.hide({ reason: "focus-out", event, focus: false });
    },
    // Tab from the trigger moves into open content only when it has something
    // to focus. Says whether it leaves Tab to the browser.
    keydown(event) {
      const content = core.popup.element();
      return event.key === "Tab" && !(content && composedTabbables(content).length);
    },
    triggerAttrs(state, id, key, props, role) {
      const active2 = state.trigger === null || state.trigger === key;
      return {
        ...openAttrs(state.open && active2),
        "aria-describedby": role === "tooltip" && active2 ? `${id}-content` : void 0,
        "data-disabled": props.disabled ? "" : void 0
      };
    }
  };
}
var nameOf = (el) => el && accessibleName(el) || void 0;
function triggerName(core) {
  return {
    // Only a dialog that makes the page inert is modal to assistive
    // technology. One that only traps focus leaves the page usable.
    contentAttrs: (state, id) => ({
      "aria-labelledby": state.titled !== false ? `${id}-title` : void 0,
      "aria-label": state.titled === false ? nameOf(core.triggerElement()) : void 0,
      "aria-modal": state.modal === true ? "true" : void 0
    })
  };
}
var warmFor = 400;
var warm = {
  close: void 0,
  closedAt: -Infinity
};
var isWarm = () => !!warm.close || performance.now() - warm.closedAt < warmFor;
function takeoverReason(event) {
  if (!event) {
    return "imperative";
  }
  if (event.type.startsWith("focus")) {
    return "focus-out";
  }
  if (event.type.startsWith("pointer")) {
    return "trigger-hover";
  }
  return "outside-press";
}
function warmGroup(core) {
  const closeForOther = (event) => core.control.hide({ reason: takeoverReason(event), event });
  function closeOthers(event) {
    if (warm.close !== closeForOther) {
      warm.close?.(event);
    }
  }
  let instant = false;
  core.onDestroy(() => {
    if (warm.close === closeForOther) {
      warm.close = void 0;
    }
  });
  return {
    delay: (delay) => isWarm() ? 0 : delay,
    // The one taking over closes the open one, the way the pointer or focus left it.
    opening: closeOthers,
    change(open) {
      if (open) {
        instant = isWarm();
        closeOthers();
        warm.close = closeForOther;
        return;
      }
      if (warm.close !== closeForOther) {
        return;
      }
      warm.close = void 0;
      warm.closedAt = performance.now();
    },
    // Whether the last open skipped its delay, because another was warm.
    instant: () => instant,
    // One open from the start is the open one too, once its content is in the
    // page. Not in `api`, which may run for an instance a framework discards.
    join() {
      if (core.store.get().open && !warm.close) {
        warm.close = closeForOther;
      }
    }
  };
}
var resetSelectors = /* @__PURE__ */ new Map();
function selectorsFor(name, contentSlot) {
  const key = `${name}-${contentSlot}`;
  let known = resetSelectors.get(key);
  if (!known) {
    known = [`[data-slot="${key}"]`, `[data-slot="${name}-backdrop"]`];
    resetSelectors.set(key, known);
  }
  return known;
}
var styleReset = {
  // Written ahead of the first open, once the instance is kept, so never on
  // a server, from the names the parts' `data-slot` has unless the primitive
  // has a `label`. Binding writes each part's own anyway.
  prepare(name, contentSlot) {
    const known = selectorsFor(name, contentSlot);
    whenKept(() => prepareReset(known));
  },
  prepareClient(name, contentSlot) {
    prepareReset(selectorsFor(name, contentSlot));
  },
  bind(el) {
    resetPopoverStyles(el.ownerDocument, [
      `[data-slot="${el.getAttribute("data-slot")}"]`
    ]);
  }
};

// node_modules/@ui-sdk/core/dist/foundation/popups/popup-payload.js
function createPopupPayload(store, change) {
  return {
    // Call before an open fires `onOpenChange`, so it reads the new payload.
    // Returns what puts the trigger and payload back, for an open that was canceled.
    opening(trigger, payload, details) {
      const previous = {
        trigger: store.get().trigger,
        payload: store.get().payload
      };
      if (trigger !== void 0) {
        store.set({ trigger });
      }
      change(payload, details);
      return () => store.set(previous);
    },
    // Another trigger takes the open popup over, with its own payload.
    handOver(trigger, payload, details) {
      store.set({ trigger });
      change(payload, details);
    },
    // A controller opens the popup while it's open. A payload it passes
    // replaces the current one, like a handover, and the trigger key stays, as
    // when a controller opens it closed. Without a payload nothing changes.
    // Returns whether the payload changed, so the caller can move its anchor too.
    reopening(openOptions, details) {
      return "payload" in openOptions && change(openOptions.payload, details);
    }
  };
}

// node_modules/@ui-sdk/core/dist/foundation/popups/presentation.js
var loading;
var load = () => loading ?? (loading = import("./telas-sheet-presentation-WFA33OLN.js"));
var matches = (query) => isBrowser && typeof matchMedia === "function" && matchMedia(query).matches;
function matchesSheet() {
  return matches("(max-width: 640px) and (pointer: coarse)");
}
function createPresentation(store, layer, setting, fallback, dismissal) {
  const resolve = () => {
    const value2 = setting();
    return value2 === "sheet" || value2 === "auto" && matchesSheet() ? "sheet" : fallback;
  };
  const open = () => store.set({ presentation: resolve() });
  const value = setting();
  if (value === "sheet") {
    open();
  }
  if (isBrowser && !loading && (value === "sheet" || value === "auto" && matches("(pointer: coarse)"))) {
    ;
    (window.requestIdleCallback ?? setTimeout)(
      () => load().then((sheet) => sheet.prepareVariables())
    );
  }
  return {
    open,
    /** How it would present if it opened now. */
    resolve,
    bind(el, config2) {
      const popup = layer();
      if (setting() === "auto" && popup.opener() === "initial" && store.get().open) {
        queueMicrotask(open);
      }
      if (store.get().presentation !== "sheet") {
        return popup.bind(el, config2);
      }
      let cleanup;
      let cancelled = false;
      const hide4 = () => el.hidden || (el.hidden = true);
      const hidden3 = new MutationObserver(hide4);
      const show = (present2) => {
        hidden3.disconnect();
        if (!cancelled) {
          cleanup = present2();
        }
      };
      load().then(
        ({ presentSheet }) => show(
          () => presentSheet(el, popup, { ...dismissal?.sheet, ...config2 })
        ),
        () => show(() => popup.bind(el, config2))
      );
      hide4();
      hidden3.observe(el, { attributeFilter: ["hidden"] });
      const unregister = registerPopupElement(el);
      return () => {
        cancelled = true;
        hidden3.disconnect();
        unregister();
        cleanup?.();
      };
    }
  };
}
var sheetModal = (presentation, setting, fallback) => setting ?? (presentation === "sheet" ? true : fallback);
var sheetSnapPoints = [0.5, 1];
function bindSheetInput(el, link) {
  const { store } = link;
  if (held2.get(store) && store.get().presentation === "sheet" && sourceOf() !== "touch") {
    queueMicrotask(() => el.isConnected && el.focus({ preventScroll: true }));
  }
  held2.delete(store);
  const offs = [
    on(
      el,
      "touchend",
      (event) => {
        if (store.get().open || !event.cancelable || link.presentation.resolve() !== "sheet") {
          return;
        }
        event.preventDefault();
        link.open(event);
      },
      { passive: false }
    ),
    on(el, "focus", () => held2.set(store, true)),
    on(el, "blur", (event) => event.relatedTarget && held2.set(store, false))
  ];
  return () => {
    offs.forEach((off) => off());
    if (el.ownerDocument.activeElement === el) {
      held2.set(store, true);
    }
  };
}
var held2 = /* @__PURE__ */ new WeakMap();

// node_modules/@ui-sdk/core/dist/foundation/popups/popup-presets.js
function sheetPresentation(core, dismissal) {
  const dialog = core.preset.behavior === "dialog";
  if (dialog) {
    core.store.set({ presentation: "dialog" });
  }
  return createPresentation(
    core.store,
    () => core.popup,
    () => core.rules?.presentation ? core.rules.presentation() : core.options().presentation,
    dialog ? "dialog" : "popover",
    dismissal
  );
}
var popoverPreset = {
  payload: createPopupPayload,
  behavior: "popover",
  role: "dialog",
  dismissal: createDismissal,
  modal: false,
  placement,
  presentation: sheetPresentation,
  press: pressOpening,
  hover: hoverOpening,
  resetStyles: styleReset
};
var dialogPreset = {
  payload: createPopupPayload,
  behavior: "dialog",
  role: "dialog",
  dismissal: createDismissal,
  modal: true,
  presentation: sheetPresentation,
  press: pressOpening,
  triggerName,
  resetStyles: styleReset
};
var alertDialogPreset = {
  payload: createPopupPayload,
  behavior: "dialog",
  role: "alertdialog",
  dismissal: createDismissal,
  press: pressOpening,
  triggerName,
  resetStyles: styleReset
};
var menuPreset = {
  payload: createPopupPayload,
  behavior: "menu",
  role: "menu",
  dismissal: createDismissal,
  placement,
  presentation: sheetPresentation
};
var selectPreset = {
  behavior: "select",
  modal: "pointer",
  dismissal: createDismissal,
  placement,
  presentation: sheetPresentation
};
var comboboxPreset = {
  behavior: "combobox",
  modal: false,
  dismissal: createDismissal,
  placement,
  presentation: sheetPresentation
};
var datePickerPreset = {
  behavior: "popover",
  dismissal: createDismissal,
  placement,
  presentation: sheetPresentation
};

// node_modules/@ui-sdk/core/dist/foundation/kernel/early-text.js
var early2;
function takeEarlyText(input2) {
  const text = early2?.get(input2);
  early2?.delete(input2);
  return text;
}

// node_modules/@ui-sdk/core/dist/foundation/forms/value.js
var watchers2 = /* @__PURE__ */ new WeakMap();
function prototypeValue(el) {
  return Object.getOwnPropertyDescriptor(Object.getPrototypeOf(el), "value");
}
function pageDocument(el) {
  const doc = el.ownerDocument;
  return doc.defaultView ? doc : globalThis.document ?? doc;
}
function afterReset(event, run) {
  setTimeout(() => {
    if (!event.defaultPrevented) {
      run();
    }
  });
}
var scriptWrites = /* @__PURE__ */ new Set();
function writingFromScript(el) {
  for (let node = el; node; node = node.parentElement) {
    if (scriptWrites.has(node)) {
      return true;
    }
  }
  return false;
}
function writeValue(el, value, options) {
  if (options?.asUser && !writingFromScript(el)) {
    prototypeValue(el).set.call(el, value);
    el.dispatchEvent(new Event("input", { bubbles: true, composed: true }));
  } else if (el.value !== value) {
    el.value = value;
  }
}
function notify(el, source) {
  watchers2.get(el)?.forEach((listener) => listener(source));
}
function watchValue(el, listener) {
  let listeners = watchers2.get(el);
  if (!listeners) {
    listeners = /* @__PURE__ */ new Set();
    watchers2.set(el, listeners);
    intercept(el);
  }
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
    if (listeners.size) {
      return;
    }
    watchers2.delete(el);
    release2(el);
  };
}
var restores = /* @__PURE__ */ new WeakMap();
var wrapped = /* @__PURE__ */ new WeakMap();
function intercept(el) {
  let layer = wrapped.get(el);
  if (!layer || !Object.getOwnPropertyDescriptor(el, "value")) {
    const own2 = Object.getOwnPropertyDescriptor(el, "value");
    const base = own2 ?? prototypeValue(el);
    const wrapper2 = {
      configurable: true,
      enumerable: base.enumerable,
      get() {
        return base.get.call(el);
      },
      set(value) {
        base.set.call(el, value);
        notify(el, "write");
      }
    };
    Object.defineProperty(el, "value", wrapper2);
    layer = {
      wrapper: wrapper2,
      unwrap: () => {
        if (own2) {
          Object.defineProperty(el, "value", own2);
        } else {
          delete el.value;
        }
      }
    };
    wrapped.set(el, layer);
  }
  const { wrapper, unwrap } = layer;
  const onInput = () => notify(el, "input");
  const onReset = (event) => {
    if (event.target === el.form) {
      afterReset(event, () => notify(el, "reset"));
    }
  };
  const doc = pageDocument(el);
  el.addEventListener("input", onInput);
  doc.addEventListener("reset", onReset, true);
  restores.set(el, () => {
    el.removeEventListener("input", onInput);
    doc.removeEventListener("reset", onReset, true);
    if (Object.getOwnPropertyDescriptor(el, "value")?.set === wrapper.set) {
      unwrap();
      wrapped.delete(el);
    }
  });
}
function release2(el) {
  restores.get(el)?.();
  restores.delete(el);
}
function keepsValueOnReset(value, defaultValue) {
  return value !== void 0 && defaultValue === void 0;
}

// node_modules/@ui-sdk/core/dist/foundation/forms/form.js
var internalsOf = /* @__PURE__ */ new WeakMap();
var focusOf = /* @__PURE__ */ new WeakMap();
function focusControl(el) {
  const focus = focusOf.get(el);
  if (focus) {
    focus();
  } else {
    el.focus();
  }
}
var focusing = /* @__PURE__ */ new WeakSet();
function claimInvalidFocus(el, form) {
  const owner = form ?? el.ownerDocument;
  if (focusing.has(owner)) {
    return;
  }
  focusing.add(owner);
  setTimeout(() => focusing.delete(owner));
  focusControl(el);
}
function invalidFocusClaimed(el, form) {
  return focusing.has(form ?? el.ownerDocument);
}
function formInternals(el) {
  return el ? internalsOf.get(el)?.internals : void 0;
}
var messages = /* @__PURE__ */ new Map();
function valueMissingMessage(type) {
  if (typeof document === "undefined") {
    return "";
  }
  if (!messages.has(type)) {
    const control = type === "select" ? document.createElement("select") : Object.assign(document.createElement("input"), { type });
    control.name = "message";
    control.required = true;
    messages.set(type, control.validationMessage);
  }
  return messages.get(type);
}
var validityListeners = /* @__PURE__ */ new Set();
function validityChanged(el) {
  validityListeners.forEach((listener) => listener(el));
}
function onValidityChange(listener) {
  validityListeners.add(listener);
  return () => {
    validityListeners.delete(listener);
  };
}
var heldMessages = /* @__PURE__ */ new WeakMap();
function setComponentValidity(el, message2, flag) {
  const held3 = heldMessages.get(el);
  if ((held3?.message ?? "") === message2 && held3?.flag === flag) {
    return;
  }
  if (message2) {
    if (held3) {
      held3.message = message2;
      held3.flag = flag;
    } else {
      heldMessages.set(el, {
        message: message2,
        app: el.validity.customError ? el.validationMessage : "",
        flag
      });
    }
    el.setCustomValidity(message2);
  } else {
    heldMessages.delete(el);
    if (!el.willValidate || el.validationMessage === held3.message) {
      el.setCustomValidity(held3.app);
    }
  }
  validityChanged(el);
}
function componentFlagOf(el) {
  const held3 = heldMessages.get(el);
  return held3 && el.validationMessage === held3.message ? held3.flag : void 0;
}
function dispatchChange(el, types = ["input", "change"]) {
  if (!el || writingFromScript(el)) {
    return;
  }
  queueMicrotask(() => {
    if (!el.isConnected) {
      return;
    }
    if (types.includes("input")) {
      el.dispatchEvent(new Event("input", { bubbles: true, composed: true }));
    }
    if (types.includes("change")) {
      el.dispatchEvent(new Event("change", { bubbles: true }));
    }
  });
}
var hiddenInputStyle = "position:absolute;width:1px;height:1px;margin:-1px;padding:0;border:0;overflow:hidden;clip-path:inset(50%);white-space:nowrap;opacity:0;pointer-events:none";
var documentResets = /* @__PURE__ */ new WeakMap();
function watchDocumentReset(input2, run) {
  const doc = pageDocument(input2);
  let watcher = documentResets.get(doc);
  if (!watcher) {
    const entries = /* @__PURE__ */ new Set();
    const listen3 = (event) => {
      for (const entry2 of entries) {
        if (event.target === entry2.input.form) {
          afterReset(event, entry2.run);
        }
      }
    };
    doc.addEventListener("reset", listen3, true);
    watcher = { entries, listen: listen3 };
    documentResets.set(doc, watcher);
  }
  const entry = { input: input2, run };
  watcher.entries.add(entry);
  return () => {
    watcher.entries.delete(entry);
    if (!watcher.entries.size) {
      doc.removeEventListener("reset", watcher.listen, true);
      documentResets.delete(doc);
    }
  };
}
function associate(input2, options) {
  const unwatchReset = watchDocumentReset(input2, () => {
    options.reset();
    options.write();
  });
  const onFocus = () => options.focus();
  input2.addEventListener("focus", onFocus);
  const unwatchFieldsets = watchFieldsets(input2, options.disabled);
  return () => {
    unwatchReset();
    input2.removeEventListener("focus", onFocus);
    unwatchFieldsets();
  };
}
var moves = /* @__PURE__ */ new WeakMap();
function watchFieldsets(el, onChange) {
  let disabled;
  let observer;
  let active2 = true;
  const check = () => {
    let lastFieldset = null;
    let now = false;
    for (let node = el.parentElement; node; node = node.parentElement) {
      if (node instanceof HTMLFieldSetElement) {
        lastFieldset = node;
        if (!now && node.disabled) {
          const legend = node.querySelector(":scope > legend");
          if (!legend?.contains(el)) {
            now = true;
          }
        }
      }
    }
    if (lastFieldset && typeof MutationObserver !== "undefined") {
      observer ?? (observer = new MutationObserver(check));
      observer.disconnect();
      for (let node = el.parentElement; node; node = node.parentElement) {
        observer.observe(node, {
          childList: true,
          attributeFilter: ["disabled"]
        });
        if (node === lastFieldset) {
          break;
        }
      }
    } else {
      observer?.disconnect();
    }
    if (now !== disabled) {
      onChange(disabled = now);
    }
  };
  const watch = () => {
    if (!active2) {
      return;
    }
    check();
    moves.set(el, check);
  };
  if (el.isConnected) {
    watch();
  } else {
    queueMicrotask(watch);
  }
  return () => {
    active2 = false;
    observer?.disconnect();
    moves.delete(el);
  };
}
var isDisabled = (state) => state.disabled || state.formDisabled;
var watchFormDisabled = (el, store) => watchFieldsets(el, (formDisabled) => store.set({ formDisabled }));
var isDisabledElement = (el) => el.matches(":disabled") || el.getAttribute("aria-disabled") === "true";
function bindValueInput(input2, options) {
  const write = () => writeValue(input2, options.value());
  write();
  const onChange = (event) => {
    if (!trusted(event) || input2.value === options.value()) {
      return;
    }
    options.autofill?.(input2.value);
    write();
  };
  input2.addEventListener("change", onChange);
  const cleanups = [
    options.subscribe(write),
    associate(input2, { ...options, write }),
    () => input2.removeEventListener("change", onChange)
  ];
  return () => cleanups.forEach((cleanup) => cleanup());
}
function bindInternals(el, options) {
  const attached = internalsOf.get(el);
  return attached ? attached.bind(el, attached.internals, options) : () => {
  };
}
var _a15;
var labelCount = globalThis[_a15 = /* @__PURE__ */ Symbol.for("ui-sdk.label-ids@1")] ?? (globalThis[_a15] = { count: 0 });
var fieldControlId = (fieldId) => `${fieldId}-control`;
function isLabelable(el) {
  return el instanceof HTMLButtonElement || el instanceof HTMLInputElement || el instanceof HTMLSelectElement || el instanceof HTMLTextAreaElement || el instanceof HTMLMeterElement || el instanceof HTMLOutputElement || el instanceof HTMLProgressElement || internalsOf.has(el);
}
function nameFromLabels(el, target = el) {
  return formInternals(el) ? labelledBy(target, () => labelsOf2(el), el) : () => {
  };
}
function labelsOf2(el) {
  const labels3 = [];
  const around = el.closest("label");
  if (around?.control === el) {
    labels3.push(around);
  }
  if (el.id) {
    const root = el.getRootNode();
    root.querySelectorAll(`label[for="${CSS.escape(el.id)}"]`).forEach((label) => {
      if (label !== around && label.control === el) {
        labels3.push(label);
      }
    });
  }
  return labels3.sort(documentOrder);
}
function labelledBy(el, findLabels, watch = el) {
  let written;
  const update = () => {
    const current = el.getAttribute("aria-labelledby");
    if (current !== null && current !== written) {
      return;
    }
    if (el.hasAttribute("aria-label")) {
      if (written !== void 0) {
        el.removeAttribute("aria-labelledby");
      }
      written = void 0;
      return;
    }
    const labels3 = findLabels();
    for (const label of labels3) {
      if (!label.id) {
        label.id = `ui-sdk-native-label-${++labelCount.count}`;
      }
    }
    const ids = labels3.map((label) => label.id).join(" ");
    if (!ids) {
      if (written !== void 0) {
        el.removeAttribute("aria-labelledby");
      }
      written = void 0;
      return;
    }
    written = ids;
    if (current !== ids) {
      el.setAttribute("aria-labelledby", ids);
    }
  };
  queueMicrotask(update);
  watch.addEventListener("focusin", update);
  return () => watch.removeEventListener("focusin", update);
}
function takeTypedText(input2, shown, take) {
  const typed = () => input2.value !== input2.defaultValue && !shown().includes(input2.value);
  const text = takeEarlyText(input2);
  if (typed()) {
    take();
    return;
  }
  if (text === void 0) {
    return;
  }
  queueMicrotask(() => {
    if (input2.isConnected && !typed()) {
      input2.value = text;
      if (typed()) {
        take();
      }
    }
  });
}

// node_modules/@ui-sdk/core/dist/foundation/lists/listbox-listing.js
var noListing = {};
function keepListing(store, listbox, selection) {
  let last;
  deriveState(
    { store },
    ["listing"],
    (state) => {
      const inputs = [
        ...listbox.listingInputs(),
        ...selection?.inputs() ?? []
      ];
      if (!last || !sameValue(inputs, last.inputs)) {
        const next = listbox.listing(
          selection?.entry,
          selection?.selectedKeys?.(),
          state.listing
        );
        last = {
          inputs,
          listing: sameEntries(state.listing, next) ? state.listing : next
        };
      }
      return { listing: last.listing };
    },
    { live: false }
  );
}
function sameEntries(a, b) {
  for (const key in a) {
    if (a[key] !== b[key]) {
      return false;
    }
  }
  for (const key in b) {
    if (typeof a[key] !== "string") {
      return false;
    }
  }
  return true;
}

// node_modules/@ui-sdk/core/dist/foundation/lists/listbox-parts.js
var noItems = [];
var listStepKeys = [
  "ArrowDown",
  "ArrowUp",
  "PageDown",
  "PageUp",
  "ctrl+n",
  "ctrl+p"
];
var isLocked = (state) => isDisabled(state) || state.readOnly;
var formAttrs = (state) => ({
  "data-disabled": isDisabled(state) ? "" : void 0,
  "data-readonly": state.readOnly ? "" : void 0,
  "data-required": state.required ? "" : void 0
});
function stashContent(el, shown, subscribe2) {
  const stash = el.ownerDocument.createDocumentFragment();
  const write = () => {
    if (shown() && stash.childNodes.length) {
      el.append(stash);
    } else if (!shown() && el.childNodes.length) {
      stash.append(...Array.from(el.childNodes));
    }
  };
  write();
  const unsubscribe = subscribe2(write);
  return () => {
    unsubscribe();
    if (stash.childNodes.length) {
      el.append(stash);
    }
  };
}
function warnIfUnnamed(el, message2, from, named2 = () => false) {
  if (!isBrowser) {
    return;
  }
  setTimeout(() => {
    if (!el.isConnected || named2() || el.getAttribute("aria-labelledby") || el.getAttribute("aria-label") || labelsOf2(el).length) {
      return;
    }
    warn(message2, from);
  }, 300);
}
function positionAttrs(index, listbox) {
  if (index === void 0) {
    return {};
  }
  return {
    "aria-posinset": String(index + 1),
    "aria-setsize": String(listbox.entries().length)
  };
}
function registerItem(el, {
  api,
  key,
  props
}) {
  return api.internal.listbox.register(key, el, () => {
    const latest = api.internal.itemProps(key) ?? props;
    return {
      value: latest.value,
      label: latest.label,
      keywords: latest.keywords,
      disabled: latest.disabled,
      group: latest.group,
      index: latest.index
    };
  });
}
function bindItem(el, { api, key, props }) {
  const unregister = registerItem(el, { api, key, props });
  if (api.internal.selection.isSelected(key, props.value)) {
    api.internal.selection.queueLabels();
  }
  return unregister;
}
function optionGroupPart() {
  return {
    // Its id is made for it, and names the group its items and label are in.
    props: { id: "id" },
    role: "group",
    attrs: (state, { id, key, api }) => ({
      "aria-labelledby": groupLabelledBy(state, id, key),
      hidden: api.internal.listbox.groupMatches(key) ? void 0 : ""
    })
  };
}
var groupLabelledBy = (state, id, group) => state.groupLabels.includes(group) ? `${id}-group-${idPart(group)}` : void 0;
function optionSeparatorPart() {
  return {
    role: "none",
    attrs: (state, { api }) => ({
      "aria-hidden": "true",
      hidden: api.internal.filterQuery() && !state.items ? "" : void 0
    })
  };
}
function emptyPart() {
  const isEmpty = (state, api) => api.internal.isEmpty(state);
  return {
    // Internal: passed by renderers.
    props: { stash: "boolean" },
    state: (state, { api }) => ({
      loading: state.status === "loading",
      empty: isEmpty(state, api),
      query: state.query
    }),
    role: "status",
    attrs: (state, { api }) => ({
      "aria-live": "polite",
      "aria-atomic": "true",
      "data-empty": isEmpty(state, api) ? "" : void 0,
      "data-loading": state.status === "loading" ? "" : void 0
    }),
    bind(el, { api, store, props }) {
      if (props.stash) {
        return stashContent(
          el,
          () => isEmpty(store.get(), api),
          store.subscribe
        );
      }
    }
  };
}
function statusPart() {
  return {
    state: (state, { api }) => ({
      status: state.status,
      loading: state.status === "loading",
      count: api.internal.itemCount()
    }),
    role: "status",
    attrs: (state) => ({
      "aria-live": "polite",
      "aria-atomic": "true",
      "data-loading": state.status === "loading" ? "" : void 0
    })
  };
}
function rootPart({
  focusOnSelfClick
}) {
  return {
    attrs: (state) => ({ ...formAttrs(state), ...openAttrs(state.open) }),
    bind: (el, context) => bindFormRoot(el, context, { focusOnSelfClick })
  };
}
function bindFormRoot(el, { api, store }, { focusOnSelfClick }) {
  const { selection } = api.internal;
  const unbind = bindInternals(el, {
    value: () => {
      const keys = selection.keys();
      return store.get().multiple ? keys : keys[0] ?? null;
    },
    name: () => store.get().name,
    state: () => JSON.stringify(selection.keys()),
    restore: api.internal.restore,
    valueMissing: () => store.get().required && selection.keys().length === 0,
    message: () => valueMissingMessage("select"),
    anchor: api.internal.controlElement,
    focus: api.focus,
    reset: api.internal.reset,
    disabled: api.internal.setFormDisabled,
    subscribe: store.subscribe
  });
  let unname = () => {
  };
  queueMicrotask(() => {
    const control = api.internal.controlElement();
    if (control) {
      unname = nameFromLabels(el, control);
    }
  });
  const onClick = (event) => {
    if (event.target === el) {
      api.focus();
    }
  };
  if (focusOnSelfClick) {
    el.addEventListener("click", onClick);
  }
  return () => {
    unbind();
    unname();
    el.removeEventListener("click", onClick);
  };
}
function hiddenInputPart(slot) {
  return {
    attrs: (state, { id, api }) => {
      const keys = api.internal.selection.keysOf(state.value);
      return {
        id: `${id}-${slot}`,
        name: state.multiple ? void 0 : state.name,
        value: state.multiple ? keys.join(",") : keys[0] ?? "",
        form: state.form,
        autocomplete: state.autoComplete,
        required: state.required ? "" : void 0,
        disabled: state.disabled ? "" : void 0,
        "aria-hidden": "true",
        tabindex: "-1",
        style: hiddenInputStyle
      };
    },
    bind: (el, { api, store }) => bindValueInput(el, {
      value: () => {
        const keys = api.internal.selection.keys();
        return store.get().multiple ? keys.join(",") : keys[0] ?? "";
      },
      subscribe: store.subscribe,
      focus: api.focus,
      autofill: api.internal.autofill,
      reset: api.internal.reset,
      disabled: api.internal.setFormDisabled
    })
  };
}
function valueInputPart() {
  return {
    props: { value: "string" },
    attrs: (state, { props }) => ({
      type: "hidden",
      name: state.name,
      value: props.value,
      form: state.form,
      disabled: isDisabled(state) ? "" : void 0
    })
  };
}
function itemIndicatorPart() {
  return {
    // Its id is made for it, and its item is the one it's inside, which every
    // renderer fills in, so `item` is set by the time it's read.
    props: {
      item: { kind: "string", from: "item.value", required: true },
      keepMounted: "boolean",
      id: "id"
    },
    present: (state, { props, api }) => !!props.keepMounted || api.internal.selection.isSelected(props.item),
    state: (state, { props, api }) => ({
      selected: api.internal.selection.isSelected(props.item)
    }),
    attrs: (state, { props, api }) => ({
      "aria-hidden": "true",
      "data-selected": api.internal.selection.isSelected(props.item) ? "" : void 0
    }),
    bind: (el, { api, props }) => api.internal.selection.isSelected(props.item) ? animateEntering(el) : void 0
  };
}
function groupLabelPart() {
  return {
    // Its group is the one it's inside, which every renderer fills in. The
    // group's id keys it too, so labels of two groups are two parts.
    props: {
      id: { kind: "string", from: "group.id", required: true },
      group: { kind: "string", from: "group.id", required: true }
    },
    attrs: (state, { id, props }) => ({
      id: `${id}-group-${idPart(props.group)}`
    }),
    bind: (el, { store, props }) => keyWhileBound(store, "groupLabels", props.group)
  };
}
function arrowPart() {
  return {
    state: (state) => ({ open: state.open }),
    attrs: (state) => ({ "aria-hidden": "true", ...openAttrs(state.open) }),
    // An arrow that binds after its list was placed points at the trigger at once.
    bind(_, { api }) {
      api.internal.popup.checkPlacement();
    }
  };
}

// node_modules/@ui-sdk/core/dist/foundation/lists/listbox-search.js
function describeList(change) {
  if (change.type === "removed") {
    return `${change.label} removed`;
  }
  if (change.loading) {
    return "Loading";
  }
  if (!change.count) {
    return "No results";
  }
  return change.count === 1 ? "1 result" : `${change.count} results`;
}
function matchMode(filter) {
  return filter === "contains" || filter === "startsWith" || filter === "fuzzy" ? filter : void 0;
}
var unmatched = (text) => ({
  segments: [{ text, match: false }],
  matched: false
});
function itemTextPart() {
  const memo = /* @__PURE__ */ new WeakMap();
  const stateOf = (api, key, text) => {
    const { matchQuery: matchQuery2, matchMode: mode } = api.internal;
    const query = mode() ? matchQuery2() : "";
    let cache = memo.get(api);
    if (!cache) {
      memo.set(api, cache = /* @__PURE__ */ new Map());
    }
    const last = cache.get(key);
    if (last && last.text === text && last.query === query) {
      return last.state;
    }
    const ranges = query.trim() ? matchRanges(text, query, mode()) : [];
    const state = ranges.length ? { segments: matchSegments(text, ranges), matched: true } : last && !last.state.matched && last.text === text ? last.state : unmatched(text);
    cache.set(key, { text, query, state });
    return state;
  };
  return {
    // Internal: passed by renderers. Its id is made for it.
    props: { text: "string", write: "boolean", id: "id" },
    state: (state, { api, key, props }) => stateOf(api, key, props.text),
    attrs: (state, { api, key, props }) => ({
      "data-matched": stateOf(api, key, props.text).matched ? "" : void 0
    }),
    bind(el, { api, key, props, store }) {
      if (!props.write) {
        return;
      }
      let written;
      const write = () => {
        const next = stateOf(api, key, props.text);
        if (next === written) {
          return;
        }
        written = next;
        el.replaceChildren(
          ...next.segments.map(({ text, match }) => {
            if (!match) {
              return text;
            }
            const mark2 = el.ownerDocument.createElement("mark");
            mark2.textContent = text;
            return mark2;
          })
        );
      };
      write();
      const unsubscribe = store.subscribe(write);
      return () => {
        unsubscribe();
        el.textContent = props.text;
      };
    }
  };
}
var opensIntoList = (event) => !!event && trusted(event) && sourceOf(event) === "virtual";
var ANNOUNCE_DELAY = 500;
function announceResults({
  store,
  query,
  count,
  loading: loading2,
  shown,
  silent,
  empty,
  announcement
}) {
  let timer;
  let previousQuery = query();
  let previousLoading = loading2();
  let waiting = false;
  const say = () => {
    timer = void 0;
    if (!shown() || silent() || !query().trim()) {
      return;
    }
    const change = {
      type: "results",
      count: count(),
      query: query(),
      loading: loading2()
    };
    if (!change.count && !change.loading && empty()) {
      waiting = false;
      return;
    }
    const message2 = (announcement() ?? describeList)(change);
    if (message2) {
      announce(message2);
    }
    waiting = change.loading;
  };
  store.subscribe(() => {
    const next = query();
    const nowLoading = loading2();
    const typed = next !== previousQuery;
    const arrived = previousLoading && !nowLoading && waiting;
    previousQuery = next;
    previousLoading = nowLoading;
    if (!typed && !arrived) {
      return;
    }
    clearTimeout(timer);
    timer = setTimeout(say, ANNOUNCE_DELAY);
  });
}
function createLoadMore({
  count,
  status,
  onLoadMore
}) {
  let requestedAt = -1;
  function reached() {
    const load2 = onLoadMore();
    const current = status();
    if (!load2 || current === "loading") {
      return;
    }
    if (count() === requestedAt && current !== "error") {
      return;
    }
    requestedAt = count();
    load2();
  }
  function bind2(el) {
    const onScroll = (event) => {
      const target = event.target;
      if (!(target instanceof HTMLElement)) {
        return;
      }
      if (target.scrollTop + target.clientHeight >= target.scrollHeight - 40) {
        reached();
      }
    };
    el.addEventListener("scroll", onScroll, { capture: true, passive: true });
    return () => el.removeEventListener("scroll", onScroll, { capture: true });
  }
  return { reached, bind: bind2 };
}

// node_modules/@ui-sdk/core/dist/foundation/lists/listbox-keys.js
var SELECT_ALL = "\0select-all";
var isSelectAll = (key) => key.startsWith(SELECT_ALL);
function optionId(id, key) {
  if (!key.startsWith("\0")) {
    return `${id}-option-${idPart(key)}`;
  }
  return `${id}-${key.slice(1).replace(/[^\w-]/g, "-")}`;
}

// node_modules/@ui-sdk/core/dist/foundation/text/name-check-stub.js
function nameFrom(_el, _names) {
  return () => {
  };
}
function checkName(_el, _part, _from) {
}

// node_modules/@ui-sdk/core/dist/foundation/lists/item-icon.js
var marks = /* @__PURE__ */ new WeakMap();
function mark(el, attribute) {
  let counts = marks.get(el);
  if (!counts) {
    marks.set(el, counts = {});
  }
  counts[attribute] = (counts[attribute] ?? 0) + 1;
  if (counts[attribute] === 1) {
    el.setAttribute(attribute, "");
  }
  return () => {
    counts[attribute]--;
    if (counts[attribute] === 0) {
      el.removeAttribute(attribute);
    }
  };
}
var mirrorRule = "@layer ui-sdk{:where([data-mirror][aria-hidden]){display:inline-block}:where([data-mirror][aria-hidden]:dir(rtl)){scale:-1 1}}";
function addMirrorRule(doc) {
  writeStyle(doc, "ui-sdk-mirror", mirrorRule);
}
function placeIcon(el, placement2, subscribe2, found2) {
  let unmarkItem;
  let unmarkList;
  let unsubscribe;
  let active2 = true;
  const place2 = () => {
    const item = el.parentElement?.closest(placement2.item);
    if (!item) {
      return false;
    }
    if (!unmarkItem) {
      unmarkItem = mark(item, "data-has-icon");
      found2(item);
    }
    if (!placement2.list) {
      return true;
    }
    const list = item.parentElement?.closest(placement2.list);
    if (list) {
      unmarkList = mark(list, "data-has-icons");
    }
    return !!list;
  };
  const placeOnChange = () => {
    if (!place2()) {
      return;
    }
    unsubscribe?.();
    unsubscribe = void 0;
  };
  if (!place2()) {
    queueMicrotask(() => {
      if (active2 && !place2()) {
        unsubscribe = subscribe2(placeOnChange);
      }
    });
  }
  return () => {
    active2 = false;
    unsubscribe?.();
    unmarkItem?.();
    unmarkList?.();
  };
}
function itemIconPart(placement2) {
  return {
    // An icon's id is made for it, and its item is the one it's inside.
    props: {
      mirror: "boolean",
      id: "id",
      item: { kind: "string", from: "item.value" }
    },
    state: (state, { props }) => ({ mirror: !!props.mirror }),
    attrs: (state, { props }) => ({
      "aria-hidden": "true",
      "data-mirror": props.mirror ? "" : void 0
    }),
    bind(el, { api, props, id, store }) {
      addMirrorRule(el.ownerDocument);
      const found2 = (item) => dev && queueMicrotask(() => {
        if (item.isConnected) {
          checkName(item, "An item with only an icon", {
            component: placement2.component,
            id
          });
        }
      });
      const other = placement2.subscribe?.(api);
      const subscribe2 = (listener) => {
        const offs = [store.subscribe(listener), other?.(listener)];
        return () => offs.forEach((off) => off?.());
      };
      const unplace = placeIcon(el, placement2, subscribe2, found2);
      const unregister = placement2.register?.(el, { api, props });
      return () => {
        unplace();
        unregister?.();
      };
    }
  };
}

// node_modules/@ui-sdk/core/dist/foundation/lists/composition.js
var hangul = /[\u1100-\u11ff\u3130-\u318f\uac00-\ud7af]/;
function composingInput(store, event, filterText) {
  const composing = !!event && isComposing(event) && !isAndroid() && !hangul.test(event.data ?? "");
  const held3 = store.get().composingFrom !== null;
  if (composing && !held3) {
    store.set({ composingFrom: filterText() });
  } else if (!composing && held3) {
    store.set({ composingFrom: null });
  }
  return composing;
}
function endComposition(context, store, key, value, event) {
  if (store.get().composingFrom === null) {
    return;
  }
  store.set({ composingFrom: null });
  const details = createDetails(
    { reason: "input-change", event, composing: false },
    changeSource("input-change", event)
  );
  log(context, key, value, details);
  const callback = context.options()[callbackName(key, "Change")];
  if (typeof callback === "function") {
    callback(value, details);
  }
  watchers.change?.(context.id, key, value, details, value);
}

// node_modules/@ui-sdk/core/dist/components/combobox/combobox-api.js
var CREATE = "\0create";
var controlSlots = ["input", "chips", "trigger", "clear", "label"];
function initialQuery(options, value, rendered2) {
  const first = listOf(value)[0];
  if (first === void 0 || options.multiple) {
    return "";
  }
  const toKey = (item) => itemKey(item, options.itemToValue);
  const key = toKey(first);
  return options.itemToLabel?.(first) ?? (options.items && flattenData(options.items, toKey).find((entry) => entry.key === key)?.label) ?? rendered2?.(key) ?? (typeof first === "string" ? first : key);
}
function initialComboboxState(options) {
  const empty = () => options.multiple ? [] : null;
  const value = options.value !== void 0 ? options.value : options.defaultValue ?? empty();
  return {
    open: options.defaultOpen ?? false,
    mounted: options.open ?? options.defaultOpen ?? false,
    value,
    initial: options.defaultValue ?? empty(),
    highlighted: null,
    trigger: null,
    query: options.query ?? options.defaultQuery ?? initialQuery(options, value),
    dirty: false,
    composingFrom: null,
    status: options.status ?? "idle",
    listed: false,
    labeled: false,
    fieldName: null,
    inlineInput: false,
    multiple: !!options.multiple,
    maxSelected: options.maxSelected,
    disabled: !!options.disabled,
    readOnly: !!options.readOnly,
    required: !!options.required,
    name: options.name,
    form: options.form,
    formDisabled: false,
    items: options.items,
    pending: false,
    error: void 0,
    labels: 0,
    icons: 0,
    pageLocale: null,
    mounts: 0,
    settled: false,
    presentation: "popover",
    prepared: false,
    focusInList: false,
    groupLabels: [],
    visibleChips: null,
    listing: noListing,
    payload: void 0,
    titled: false,
    described: false,
    modal: false
  };
}
function syncComboboxState(options) {
  return {
    multiple: !!options.multiple,
    maxSelected: options.maxSelected,
    disabled: !!options.disabled,
    readOnly: !!options.readOnly,
    required: !!options.required,
    name: options.name,
    form: options.form,
    status: options.status ?? "idle",
    items: options.items,
    ...options.defaultValue === void 0 ? {} : { initial: options.defaultValue },
    ...options.open === void 0 ? {} : { open: options.open },
    ...options.value === void 0 ? {} : { value: options.value },
    ...options.query === void 0 ? {} : { query: options.query }
  };
}
function announceRemoved(label, announcement) {
  const message2 = (announcement ?? describeList)({ type: "removed", label });
  if (message2) {
    announce(message2);
  }
}
function comboboxApiBody(context) {
  const { id, store, options, element } = context;
  announcePending(context, () => store.get().pending);
  deriveOpen(
    context,
    ["highlighted", "focusInList"],
    (open) => open ? void 0 : { highlighted: null, focusInList: false }
  );
  deriveFromOptions(context, ["query"], (synced, state, next) => {
    if (state.dirty || next.multiple || next.query !== void 0 || committing) {
      return;
    }
    if ("value" in synced && synced.value !== state.value) {
      const label = initialQuery(next, synced.value, listbox.labelOf);
      if (label === state.query) {
        return;
      }
      shownQuery = { from: state.query, to: label };
      return { query: label };
    }
    if (synced.items === state.items) {
      return;
    }
    const first = listOf(state.value)[0];
    if (first === void 0 || state.query !== itemKey(first, next.itemToValue)) {
      return;
    }
    return { query: initialQuery(next, first) };
  });
  const change = createChange(context);
  let mountsQueued = false;
  let openedBy = "imperative";
  let committing = false;
  let pendingHighlight = null;
  let placed = null;
  let settling = false;
  let shownQuery = null;
  let session = 0;
  let clearedValue = null;
  const toKey = (value) => itemKey(value, options().itemToValue);
  const inputElement = () => element("input");
  const anchorElement = () => element("chips") ?? element("input");
  const contentElement = () => popup.element() ?? element("content");
  const editable = () => {
    const state = store.get();
    return !isDisabled(state) && !state.readOnly;
  };
  const maxReached = () => {
    const { multiple, maxSelected } = store.get();
    return multiple && maxSelected !== void 0 && selection.values().length >= maxSelected;
  };
  let emptyBeforeComposition = false;
  const filterQuery = () => {
    const { query, dirty, multiple, composingFrom } = store.get();
    return composingFrom ?? (multiple || dirty ? query : "");
  };
  const loadMore = createLoadMore({
    count: () => listbox.count(),
    status: () => store.get().status,
    onLoadMore: () => options().onLoadMore
  });
  const listbox = createFilteredListbox({
    store,
    focus: () => store.get().focusInList ? "real" : "virtual",
    items: () => store.get().items,
    emptyItems: () => options().emptyItems,
    // While the input is empty, not while it shows the value's label.
    showEmpty: () => store.get().composingFrom === null ? !store.get().query.trim() : emptyBeforeComposition,
    toKey,
    filter: () => options().filter ?? "contains",
    rank: () => typeof options().filter === "function",
    query: filterQuery,
    loop: () => options().loop ?? true,
    skipDisabled: true,
    active: () => store.get().open,
    blocked: (entry) => !entry.pinned && maxReached() && !selection.isSelected(entry.key, entry.value),
    onHighlight: (key, index, event) => options().onHighlight?.(
      key === null || key.startsWith("\0") ? null : listbox.valueOf(key) ?? null,
      {
        index,
        event
      }
    ),
    onLastReached: loadMore.reached,
    container: () => element("list") ?? contentElement(),
    scrollRoot: contentElement,
    // Parts that depend on the list, like the empty message, groups and
    // aria-activedescendant, update once per batch of items mounting.
    onRegister() {
      if (mountsQueued) {
        return;
      }
      mountsQueued = true;
      afterBind(() => {
        mountsQueued = false;
        store.set({ mounts: store.get().mounts + 1 });
      });
    }
  });
  const selection = createValueSelection({
    store,
    options,
    listbox,
    toKey,
    onDestroy: context.onDestroy
  });
  keepListing(store, listbox, {
    entry: (key, value) => selection.isSelected(key, value) ? "s" : maxReached() ? "f" : "",
    selectedKeys: () => options().isItemEqualToValue || maxReached() ? void 0 : selection.keys(),
    inputs: () => [
      store.get().value,
      store.get().multiple,
      store.get().maxSelected
    ]
  });
  const hooks = {};
  function ownsElement(target) {
    return controlSlots.some(
      (slot) => elements(context, slot).some(({ el }) => el.contains(target))
    );
  }
  const kit = createPopup(context, {
    preset: comboboxPreset,
    rules: () => ({
      trigger: anchorElement,
      // Focus is in the input already.
      returnFocus: false,
      contains: (target) => ownsElement(target),
      onOpenChange(open, closed) {
        if (open) {
          return;
        }
        session++;
        pendingHighlight = placed = null;
        store.set({ highlighted: null, focusInList: false });
        if (closed) {
          revertQuery(closed.reason);
        }
      },
      onShow() {
        const el = element("content");
        if (el) {
          return trackModality(el, modalityOf(openedBy), () => [inputElement()]);
        }
      },
      open({ event, by }, open) {
        if (!editable()) {
          return;
        }
        openedBy = by === "touch" && presentation.resolve() !== "sheet" ? "pointer" : by ?? "imperative";
        store.set({
          focusInList: opensIntoList(event) && event?.target !== inputElement()
        });
        open(openedBy);
      },
      // Unless it left, or a screen reader moved it into the list, which hands it back to the input.
      close(_, close) {
        const inList = store.get().focusInList && !!contentElement()?.contains(document.activeElement);
        close();
        const input2 = inputElement();
        if (inList && input2 && !store.get().open) {
          restoreFocus(input2);
        }
      }
    })
  });
  const { control, popup } = kit.internal;
  const presentation = kit.internal.presentation;
  const { show, hide: hide4 } = control;
  function setQuery(query, {
    reason = "imperative",
    event,
    dirty = false,
    composing = false
  } = {}) {
    store.set({ dirty });
    return change("query", query, { reason, event, composing });
  }
  function reportQuery({ from, to }) {
    const details = createDetails(
      { reason: "imperative", composing: false },
      changeSource("imperative")
    );
    log(context, "query", to, details);
    options().onQueryChange?.(to, details);
    watchers.change?.(id, "query", to, details, from);
  }
  function commit2(value, reason, event) {
    committing = true;
    try {
      return setValue(value, { reason, event });
    } finally {
      committing = false;
    }
  }
  function selectedLabel() {
    const value = selection.values()[0];
    return value === void 0 ? "" : selection.labelOf(value);
  }
  function commitCustom(reason, event) {
    const query = store.get().query.trim();
    if (!query) {
      return false;
    }
    listbox.remember(toKey(query), query, query);
    if (store.get().multiple) {
      if (!selection.isSelected(toKey(query), query) && !maxReached()) {
        setValue([...selection.values(), query], {
          reason: "input-change",
          event
        });
      }
      if (!options().keepQuery) {
        setQuery("", { reason, event });
      }
      return true;
    }
    if (commit2(query, "input-change", event)) {
      store.set({ dirty: false });
    } else {
      setQuery(selectedLabel(), { reason, event });
    }
    return true;
  }
  function revertQuery(reason) {
    const cleared = clearedValue;
    clearedValue = null;
    const { dirty, multiple } = store.get();
    if (!multiple && dirty && options().allowCustomValue && commitCustom(reason)) {
      return;
    }
    if (multiple) {
      if (!options().keepQuery && store.get().query) {
        setQuery("", { reason });
      }
      return;
    }
    if (!dirty) {
      return;
    }
    if (cleared && reason === "escape-key" && !selection.values().length) {
      commit2(cleared.value, "escape-key");
    }
    setQuery(selectedLabel(), { reason });
  }
  const formElement = () => {
    const root = element("root");
    if (formInternals(root)) {
      return root;
    }
    return element("form-input");
  };
  function setValue(value, {
    reason = "imperative",
    event
  } = {}) {
    const state = store.get();
    if (reason !== "reset" && (isDisabled(state) || state.readOnly)) {
      return false;
    }
    selection.stopRestoring();
    const done = change("value", value, { reason, event });
    if (done && reason !== "reset" && reason !== "restore") {
      dispatchChange(formElement());
    }
    return done;
  }
  function autoTarget() {
    const mode = options().autoHighlight;
    const list = listbox.entries().filter((entry) => !isSelectAll(entry.key) && !entry.disabled);
    const items = list.filter((entry) => !entry.pinned);
    if (filterQuery()) {
      return mode ? (items[0] ?? list[0])?.key ?? null : void 0;
    }
    if (mode !== "always" && mode !== "selected") {
      return void 0;
    }
    const selected = items.find(
      (entry) => selection.isSelected(entry.key, entry.value)
    );
    if (mode === "selected") {
      return selected?.key;
    }
    return (selected ?? items[0])?.key ?? null;
  }
  function settleHighlight(fresh = true) {
    const current = store.get().highlighted;
    const kept = current !== null && listbox.entries().some((entry) => entry.key === current);
    const target = autoTarget();
    const follows = target !== void 0 && (fresh || !kept || current === placed);
    const next = follows ? target : kept ? current : null;
    settling = true;
    try {
      if (next !== current) {
        listbox.highlight(next);
      }
    } finally {
      settling = false;
    }
    if (follows) {
      placed = target;
    }
  }
  function choose(key, event) {
    if (key === CREATE) {
      return create(event);
    }
    if (isSelectAll(key)) {
      if (editable()) {
        hooks.choose?.(key, event);
      }
      return;
    }
    const entry = listbox.find(key);
    const state = store.get();
    if (!entry || listbox.disabled(entry) || !editable()) {
      return;
    }
    listbox.remember(key, entry.label, entry.value);
    if (state.multiple) {
      if (!setValue(selection.toggled(key, entry.value), {
        reason: "item-press",
        event
      })) {
        return;
      }
      if (!options().keepQuery && state.query) {
        setQuery("", { reason: "item-press", event });
      } else {
        store.set({ dirty: false });
      }
      return;
    }
    const chosen = commit2(entry.value, "item-press", event);
    setQuery(chosen ? entry.label : selectedLabel(), {
      reason: "item-press",
      event
    });
    hide4({ reason: "item-press", event });
  }
  function remove(value, event) {
    if (!editable()) {
      return;
    }
    if (setValue(selection.without(toKey(value)), {
      reason: "remove-press",
      event
    })) {
      announceRemoved(selection.labelOf(value), options().announcement);
    }
  }
  function itemLabelled(query, candidates2) {
    const needle = normalize(query);
    return candidates2.find(
      (entry) => !entry.pinned && normalize(entry.label) === needle
    );
  }
  function createProps() {
    return elements(context, "create")[0]?.props ?? context.props("create") ?? {};
  }
  function createShown(state, props) {
    const query = state.query.trim();
    if (isDisabled(state) || state.readOnly) {
      return false;
    }
    if (query.length < Math.max(1, props.minLength ?? 1)) {
      return false;
    }
    if (!state.multiple && !state.dirty) {
      return false;
    }
    return !itemLabelled(query, listbox.dataItems() ?? listbox.entries());
  }
  function create(event) {
    const state = store.get();
    if (state.pending) {
      return;
    }
    const props = createProps();
    if (!createShown(state, props)) {
      return;
    }
    const started = session;
    const result = props.onCreate?.(state.query.trim());
    const done = () => {
      if (!store.get().multiple) {
        if (started === session) {
          hide4({ reason: "item-press", event });
        }
      } else if (!options().keepQuery && store.get().query === state.query) {
        setQuery("", { reason: "item-press", event });
      }
    };
    if (!isPromise(result)) {
      store.set({ error: void 0 });
      return done();
    }
    store.set({ pending: true, error: void 0 });
    result.then(
      () => {
        store.set({ pending: false });
        done();
      },
      (error) => store.set({ pending: false, error })
    );
  }
  function typed(text, event, focused = true) {
    const state = store.get();
    if (!editable()) {
      return;
    }
    const input2 = inputElement();
    if (store.get().composingFrom === null) {
      emptyBeforeComposition = !store.get().query.trim();
    }
    const composing = composingInput(store, event, filterQuery);
    if (!setQuery(text, {
      reason: "input-change",
      event,
      dirty: true,
      composing
    }) && input2 && input2.value !== store.get().query) {
      input2.value = store.get().query;
    }
    const selected = selection.values()[0];
    if (!state.multiple && text === "" && selected !== void 0 && setValue(null, { reason: "input-change", event })) {
      clearedValue = { value: selected };
    }
    if (!focused) {
      revertQuery("focus-out");
    } else if (!store.get().open) {
      if (options().autoHighlight && text) {
        pendingHighlight = "first";
      }
      show({ event, by: "keyboard", reason: "input-change" });
    }
    settleHighlight();
  }
  const keyboard = createComboboxKeyboard({
    store,
    listbox,
    selection,
    show,
    hide: hide4,
    choose,
    create,
    remove,
    itemLabelled,
    commitCustom,
    hasCreate: () => elements(context, "create").length > 0,
    focusInput: () => {
      store.set({ focusInList: false });
      inputElement()?.focus({ preventScroll: true });
    },
    allowCustomValue: () => !!options().allowCustomValue,
    // Chips collapsed into an overflow part can't be reached.
    chips: () => elements(context, "chip").flatMap(({ el }) => el.hidden ? [] : [el]),
    inputElement,
    highlightOnOpen: (target) => pendingHighlight = target
  });
  announceResults({
    store,
    query: filterQuery,
    count: () => listbox.count(),
    loading: () => store.get().status === "loading",
    shown: () => store.get().open,
    silent: () => elements(context, "status").length > 0,
    empty: () => elements(context, "empty").length > 0,
    announcement: () => options().announcement
  });
  const api = {
    id,
    ...kit,
    getValue: () => store.get().value,
    setValue: (value, { reason, event } = {}) => setValue(value, { reason, event }),
    clear: ({
      reason = "imperative",
      event
    } = {}) => {
      if (!editable()) {
        return false;
      }
      const selected = listOf(store.get().value).length > 0;
      if (selected && !setValue(selection.empty(), { reason, event })) {
        return false;
      }
      clearedValue = null;
      const emptied = setQuery("", {
        reason: reason === "clear-press" ? "clear-press" : "imperative",
        event
      });
      return selected || emptied;
    },
    getQuery: () => store.get().query,
    setQuery: (query, {
      reason = "imperative",
      event
    } = {}) => {
      const changed = setQuery(query, { reason, event, dirty: true });
      settleHighlight();
      return changed;
    },
    getHighlighted: () => highlightedValue(listbox, store.get().highlighted),
    highlight: (value) => store.get().open && highlightFromCode(
      listbox,
      value === null ? null : toKey(value),
      store.get().highlighted
    ),
    focus: () => inputElement()?.focus(),
    // Internal. Used by slots and adapters.
    internal: {
      options,
      // Read by the agent bridge, which takes text that isn't an item only with it.
      allowCustomValue: () => !!options().allowCustomValue,
      listbox,
      selection,
      hooks,
      store,
      // The icons of items, once an item icon part registers them.
      get icons() {
        return hooks.icons;
      },
      changeValue: setValue,
      presentation,
      contentElement,
      // Whether a value icon rendered, which copies the selected item's icon.
      hasValueIcon: () => context.props("value-icon") !== void 0,
      // Renders the items hidden once, so a value learns its label and icon from its item.
      prepare: () => store.get().prepared || store.set({ prepared: true }),
      popup,
      show,
      hide: hide4,
      choose,
      remove,
      create,
      createShown: (state, props = createProps()) => createShown(state, props),
      maxReached,
      typed,
      onInput: (event) => typed(event.target.value, event),
      onCompositionEnd: (event) => {
        const text = event.target.value;
        if (text === store.get().query) {
          endComposition(context, store, "query", text, event);
          settleHighlight();
        } else {
          typed(text, event);
        }
      },
      onInputKeyDown: keyboard.onInputKeyDown,
      onListKeyDown: keyboard.onListKeyDown,
      onChipKeyDown: keyboard.onChipKeyDown,
      onTriggerKeyDown: keyboard.onTriggerKeyDown,
      loadMore,
      limit: () => store.get().multiple ? store.get().maxSelected : void 0,
      matchQuery: filterQuery,
      matchMode: () => matchMode(options().filter ?? "contains"),
      // The pointer highlights what it moves onto. Touch never does, since a finger scrolling past isn't choosing.
      hover(key, event) {
        if (event.pointerType === "touch" || !store.get().open || listbox.isItemDisabled(key)) {
          return;
        }
        if (store.get().highlighted !== key) {
          listbox.highlight(key, { event });
        }
      },
      chipsElement: () => element("chips"),
      // The chips in the page, in order.
      chipElements: () => elements(context, "chip").map(({ el }) => el),
      setVisibleChips: (visibleChips) => store.get().visibleChips !== visibleChips && store.set({ visibleChips }),
      ownsElement,
      inputElement,
      controlElement: inputElement,
      anchorElement,
      arrowElement: () => element("arrow"),
      filterQuery,
      keyOf: toKey,
      isSelected: selection.isSelected,
      labelOf: selection.labelOf,
      labels: selection.labels,
      queueLabels: selection.queueLabels,
      // Before the items mount, like on the server, the adapter finds the
      // value's labels among its children, and the input shows the label.
      learnLabels(find) {
        if (selection.learn(find)) {
          showArrivedLabel();
        }
      },
      serialized: selection.keys,
      // Where focus goes once the list opens: it stays in the input, unless a
      // screen reader's tap moved it into the list, to the selected item or the first.
      initialFocus() {
        const target = pendingHighlight;
        pendingHighlight = null;
        if (!store.get().focusInList) {
          const mode = options().autoHighlight;
          if (mode === "always" || mode === "selected" && autoTarget() !== void 0) {
            settleHighlight(false);
          } else if (target === "first" && options().autoHighlight && filterQuery()) {
            settleHighlight();
          } else if (target) {
            listbox.move(target);
          }
          return store.get().presentation === "sheet" ? inputElement() : void 0;
        }
        const list = listbox.entries().filter((entry) => !entry.pinned && !entry.disabled);
        const item = list.find((entry) => selection.isSelected(entry.key, entry.value)) ?? list[0];
        if (!item) {
          return contentElement();
        }
        listbox.highlight(item.key, { focus: false });
        return listbox.element(item.key) ?? contentElement();
      },
      // Whether no item matches. Composed items register once the content binds, so until then it's not known.
      isEmpty: (state) => (!!state.items || state.settled) && listbox.count() === 0,
      // How many items match, leaving out the create and select-all options.
      itemCount: () => listbox.count(),
      itemProps: (key) => context.props("item", key),
      contentProps: (key) => kit.internal.contentProps(key),
      // The id aria-activedescendant points at, once that element is in the page.
      // None while real focus is in the list.
      activeDescendant(state) {
        const { highlighted: highlighted2 } = state;
        if (!state.open || state.focusInList || highlighted2 === null) {
          return void 0;
        }
        if (!listbox.element(highlighted2)?.isConnected) {
          return void 0;
        }
        return optionId(id, highlighted2);
      },
      // Web components read `default-value` as keys when items come later. Once
      // they arrive, a value that still names them takes their values, with no
      // change: it's still the default.
      adoptValue: (value) => store.set({ value }),
      reset() {
        if (keepsValueOnReset(options().value, options().defaultValue)) {
          return;
        }
        const initial = store.get().initial;
        setValue(initial, { reason: "reset" });
        const first = listOf(initial)[0];
        setQuery(
          store.get().multiple || first === void 0 ? "" : selection.labelOf(first),
          {
            reason: "reset"
          }
        );
      },
      setFormDisabled(formDisabled) {
        store.set({ formDisabled });
      },
      // The browser restores a disabled or read-only control too, as a native one.
      restore(saved) {
        selection.restore(
          saved,
          (value) => change("value", value, { reason: "restore" })
        );
      }
    }
  };
  function showArrivedLabel() {
    const { value, multiple, dirty, query } = store.get();
    const first = listOf(value)[0];
    if (multiple || dirty || first === void 0 || options().query !== void 0) {
      return;
    }
    const label = selection.labelOf(first);
    if (query === toKey(first) && label !== query) {
      store.set({ query: label });
    }
  }
  let highlighted = store.get().highlighted;
  store.subscribe(() => {
    if (store.get().highlighted === highlighted) {
      return;
    }
    highlighted = store.get().highlighted;
    if (!settling) {
      placed = null;
    }
  });
  let autoMode = options().autoHighlight;
  context.onOptions((next) => {
    if (next.autoHighlight === autoMode) {
      return;
    }
    autoMode = next.autoHighlight;
    queueMicrotask(() => {
      if (store.get().open) {
        settleHighlight(false);
      }
    });
  });
  let listed = {
    items: store.get().items,
    mounts: store.get().mounts,
    query: store.get().query
  };
  store.subscribe(() => {
    const { items, mounts, query } = store.get();
    if (items === listed.items && mounts === listed.mounts && query === listed.query) {
      return;
    }
    listed = { items, mounts, query };
    queueMicrotask(() => {
      if (store.get().open) {
        settleHighlight(false);
      }
    });
  });
  let previousValue = store.get().value;
  let previousLabels = store.get().labels;
  store.subscribe(() => {
    const { value, multiple, dirty, labels: labels3 } = store.get();
    if (labels3 !== previousLabels) {
      previousLabels = labels3;
      showArrivedLabel();
    }
    if (value === previousValue) {
      return;
    }
    previousValue = value;
    if (selection.needsItems(false) && !store.get().items && !options().itemToLabel && !store.get().prepared) {
      store.set({ prepared: true });
    }
    const shown = shownQuery;
    shownQuery = null;
    if (shown && store.get().query === shown.to) {
      return reportQuery(shown);
    }
    if (multiple || dirty || committing) {
      return;
    }
    const first = listOf(value)[0];
    const label = first === void 0 ? "" : selection.labelOf(first);
    if (store.get().query === label) {
      return;
    }
    if (selection.isFilling() && options().query === void 0) {
      store.set({ query: label, dirty: false });
    } else {
      setQuery(label, { reason: "imperative" });
    }
  });
  return api;
}
var comboboxApi = comboboxApiBody;

// node_modules/@ui-sdk/core/dist/foundation/focus/press-keeps-focus.js
var fields = 'input, textarea, select, [contenteditable]:not([contenteditable="false"])';
function holdFocus(event, { el }) {
  const field2 = event.target.closest(fields);
  if (field2 && !field2.contains(el ?? null)) {
    return;
  }
  event.preventDefault();
}
var pressKeepsFocus = { pointerdown: holdFocus, mousedown: holdFocus };

// node_modules/@ui-sdk/core/dist/foundation/lists/listbox-popup.js
var inputState = (state) => ({
  open: state.open,
  disabled: isDisabled(state),
  readOnly: state.readOnly,
  required: state.required
});
var listId = (state, id) => `${id}-${state.listed ? "list" : "content"}`;
var unnamed = { "aria-labelledby": void 0, "aria-label": void 0 };
function listContentPart() {
  return {
    props: {
      side: "string",
      align: "string",
      sideOffset: "number",
      alignOffset: "number",
      collisionPadding: "number",
      arrowPadding: "number",
      container: "value",
      anchor: "string",
      keepMounted: "boolean"
    },
    connect: registerPopupElement,
    present: (state, { props }) => state.mounted || !!props.keepMounted || !!state.prepared,
    role: (state) => state.listed ? "presentation" : "listbox",
    roles: ["presentation", "listbox"],
    // Only while a screen reader moved real focus into the list. Otherwise the field's input takes them.
    keys: [...listStepKeys, "Home", "End", "Enter", " ", "typeahead"],
    attrs: (state, { id }) => ({
      ...popupContentAttrs(state, id),
      "aria-multiselectable": !state.listed && state.multiple ? "true" : void 0,
      ...state.listed ? unnamed : listName(state, id),
      "aria-busy": !state.listed && state.status === "loading" ? "true" : void 0,
      "data-presentation": state.presentation
    }),
    on: {
      ...pressKeepsFocus,
      keydown: (event, { api }) => api.internal.onListKeyDown(event)
    },
    bind: (el, part) => bindListContent(el, part.key, part.store, part.api.internal, {
      part,
      anchor: part.api.internal.anchorElement,
      // A sheet opens at half the screen at most, and grows for the keyboard.
      snapPoints: sheetSnapPoints
    })
  };
}
function bindListContent(el, key, flags, internal, config2) {
  const { aligned } = config2;
  let active2 = true;
  afterBind(() => active2 && flags.set({ settled: true }));
  const unloading = internal.loadMore.bind(el);
  const unbind = internal.presentation.bind(el, {
    snapPoints: config2.snapPoints,
    anchor: () => contentAnchor(
      el,
      internal.contentProps(key).anchor,
      () => aligned?.() || config2.anchor()
    ),
    position: () => {
      const props = internal.contentProps(key);
      const over = aligned?.() ? { ...props, side: "bottom", align: "start", sideOffset: 0 } : props;
      return placementOptions(over, { align: "start" }, internal.arrowElement());
    },
    rendered: (listener) => onProps(config2.part, listener),
    // Focus stays in the field, unless a screen reader's tap moved it into
    // the list. An arrow key that opened the list highlights now.
    initialFocus: internal.initialFocus
  });
  return () => {
    active2 = false;
    unloading();
    unbind();
    flags.set({ settled: false });
  };
}
function listPart() {
  return {
    role: "listbox",
    keys: {
      none: "The field's input handles them, or the content around the list once focus is in it."
    },
    attrs: (state, { id }) => ({
      id: `${id}-list`,
      "aria-multiselectable": state.multiple ? "true" : void 0,
      ...listName(state, id),
      "aria-busy": state.status === "loading" ? "true" : void 0
    }),
    bind: (el, { store }) => flagWhileBound(store, "listed")
  };
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/live.js
function live(read) {
  return {
    read,
    /**
     * Writes the attributes to `el` now and on every change the part hears.
     * Returns the cleanup, which removes them again.
     */
    attach(part, el) {
      const channel = `live:${part.id}`;
      const write = () => applyAttrs(el, liveAttrs(part), channel);
      write();
      const unsubscribe = subscribe(part, write);
      return () => {
        unsubscribe();
        applyAttrs(el, {}, channel);
      };
    }
  };
}
function direct(names3) {
  const written = /* @__PURE__ */ new WeakMap();
  return {
    names: names3,
    /** Keeps the attributes current on `el` on every change the part hears. Returns the cleanup. */
    attach: (part, el) => {
      let last = attrs(part);
      let own2 = written.get(el);
      if (own2) {
        for (const [name, value] of own2) {
          if (last[name] === void 0 && el.getAttribute(name) === value) {
            el.removeAttribute(name);
          }
        }
        own2.clear();
      }
      const sync = (values) => {
        for (let index = 0; index < names3.length; index++) {
          const name = names3[index];
          const value = values[name];
          if (value === void 0) {
            if (last[name] !== void 0 && el.getAttribute(name) === last[name]) {
              el.removeAttribute(name);
            }
            continue;
          }
          const current = el.getAttribute(name);
          if (current === value) {
            continue;
          }
          if (authorOwned.has(name) && current !== null && current !== last[name]) {
            continue;
          }
          el.setAttribute(name, value);
          if (!own2) {
            written.set(el, own2 = /* @__PURE__ */ new Map());
          }
          own2.set(name, value);
        }
        last = values;
      };
      sync(last);
      return subscribe(part, () => sync(attrs(part)));
    }
  };
}
var applied = /* @__PURE__ */ new WeakMap();
var found = /* @__PURE__ */ new WeakMap();
var writing;
function applyAttrs(el, attrs2, channel = "render") {
  writeAttrs(el, attrs2, channel, false);
}
function writeAttrs(el, attrs2, channel, release3) {
  const outer = writing;
  writing = el;
  try {
    writeChannel(el, attrs2, channel, release3);
  } finally {
    writing = outer;
  }
}
function writeChannel(el, attrs2, channel, release3) {
  const channels = applied.get(el);
  if (!channels && !release3) {
    writeFirst(el, attrs2, channel);
    return;
  }
  writeAgain(el, attrs2, channel, release3, channels);
}
function writeFirst(el, attrs2, channel) {
  const written = /* @__PURE__ */ new Map();
  if (attrs2.style !== void 0) {
    for (const [property, value] of styleDeclarations(attrs2.style)) {
      written.set(`style:${property}`, value);
      if (el.style.getPropertyValue(property) !== value) {
        el.style.setProperty(property, value);
      }
    }
  }
  for (const [name, value] of Object.entries(attrs2)) {
    if (value === void 0 || name === "style") {
      continue;
    }
    const current = el.getAttribute(name);
    if (name === "id" && keepsId(current, {}, channel)) {
      continue;
    }
    if (current !== null && current !== value && authorOwned.has(name) && !(name === "aria-labelledby" && madeLabel(current))) {
      continue;
    }
    written.set(name, value);
    if (current !== null) {
      keepFound(el, channel, name, current);
    }
    if (current === value) {
      continue;
    }
    if (name === "value" && isTextField(el) && el.value !== value) {
      el.value = value;
    }
    el.setAttribute(name, value);
  }
  applied.set(el, { [channel]: written });
}
function writeAgain(el, attrs2, channel, release3, channels) {
  const previous = channels?.[channel];
  let hasDefined = false;
  let hasAuthorOwned = false;
  for (const name in attrs2) {
    if (attrs2[name] !== void 0) {
      hasDefined = true;
      if (authorOwned.has(name)) {
        hasAuthorOwned = true;
      }
    }
  }
  if (!previous && !hasDefined) {
    if (release3) {
      delete found.get(el)?.[channel];
    }
    return;
  }
  if (!channels) {
    applied.set(el, channels = {});
  }
  const written = /* @__PURE__ */ new Map();
  const styles2 = attrs2.style === void 0 ? void 0 : styleDeclarations(attrs2.style);
  if (styles2) {
    for (let index = 0; index < styles2.length; index++) {
      written.set(`style:${styles2[index][0]}`, styles2[index][1]);
    }
  }
  for (const name in attrs2) {
    const value = attrs2[name];
    if (value !== void 0 && name !== "style") {
      written.set(name, value);
    }
  }
  const id = written.has("id") || previous?.has("id") ? el.getAttribute("id") : null;
  const keeps = keepsId(id, channels, channel);
  if (keeps) {
    written.delete("id");
  }
  if (!hasAuthorOwned && previous) {
    for (const name of previous.keys()) {
      if (authorOwned.has(name)) {
        hasAuthorOwned = true;
        break;
      }
    }
  }
  let authors;
  let read;
  if (hasAuthorOwned) {
    authors = /* @__PURE__ */ new Set();
    read = /* @__PURE__ */ new Map();
    const checkAuthor = (name) => {
      if (!authorOwned.has(name) || read.has(name)) {
        return;
      }
      const current = el.getAttribute(name);
      read.set(name, current);
      if (current === null || current === written.get(name) || name === "aria-labelledby" && madeLabel(current)) {
        return;
      }
      for (const key in channels) {
        if (channels[key].get(name) === current) {
          return;
        }
      }
      authors.add(name);
    };
    for (const name of written.keys()) {
      checkAuthor(name);
    }
    if (previous) {
      for (const name of previous.keys()) {
        checkAuthor(name);
      }
    }
    for (const name of authors) {
      written.delete(name);
    }
  }
  if (previous) {
    for (const name of previous.keys()) {
      if (written.has(name) || authors?.has(name) || name === "id" && keeps) {
        continue;
      }
      if (name.startsWith("style:")) {
        el.style.removeProperty(name.slice(6));
        continue;
      }
      if (!release3) {
        el.removeAttribute(name);
        keepFound(el, channel, name, null);
        continue;
      }
      const current = el.getAttribute(name);
      if (current !== previous.get(name)) {
        continue;
      }
      const original = found.get(el)?.[channel]?.get(name);
      if (original === void 0) {
        el.removeAttribute(name);
      } else if (current !== original) {
        el.setAttribute(name, original);
      }
    }
  }
  if (styles2) {
    for (let index = 0; index < styles2.length; index++) {
      const [property, value] = styles2[index];
      if (el.style.getPropertyValue(property) !== value) {
        el.style.setProperty(property, value);
      }
    }
  }
  for (const name in attrs2) {
    const value = attrs2[name];
    if (value === void 0 || !written.has(name)) {
      continue;
    }
    const current = name === "id" ? id : read?.has(name) ? read.get(name) : el.getAttribute(name);
    if (current !== (previous?.get(name) ?? null)) {
      keepFound(el, channel, name, current);
    }
    if (current === value) {
      continue;
    }
    if (name === "value" && isTextField(el) && el.value !== value) {
      el.value = value;
    }
    el.setAttribute(name, value);
  }
  if (written.size) {
    channels[channel] = written;
  } else {
    delete channels[channel];
  }
  if (release3) {
    delete found.get(el)?.[channel];
  }
}
function keepFound(el, channel, name, value) {
  const kept = value == null || name === "id" ? void 0 : references.includes(name) ? authoredIds(value) : value;
  if (kept === void 0) {
    return void found.get(el)?.[channel]?.delete(name);
  }
  let channels = found.get(el);
  if (!channels) {
    found.set(el, channels = {});
  }
  ;
  (channels[channel] ?? (channels[channel] = /* @__PURE__ */ new Map())).set(name, kept);
}
var authoredIds = (ids) => ids.split(/\s+/).filter((id) => id && !id.startsWith("ui-sdk-")).join(" ") || void 0;
function keepsId(id, channels, channel) {
  if (id === null || id === channels[channel]?.get("id")) {
    return false;
  }
  if (!id.startsWith("ui-sdk-")) {
    return true;
  }
  for (const key in channels) {
    if (channels[key].get("id") === id) {
      return true;
    }
  }
  return false;
}
var isTextField = (el) => el.localName === "textarea" || el.localName === "input" && el.type !== "file";
function styleDeclarations(css2) {
  const declarations = [];
  for (const declaration of css2.split(";")) {
    const index = declaration.indexOf(":");
    if (index > 0) {
      declarations.push([
        declaration.slice(0, index).trim(),
        declaration.slice(index + 1).trim()
      ]);
    }
  }
  return declarations;
}

// node_modules/@ui-sdk/core/dist/components/combobox/combobox-parts.js
function itemState(state, key, props, api) {
  const selected = api.internal.selection.isSelected(key, props.value);
  const maxReached = !selected && api.internal.maxReached();
  return {
    highlighted: state.highlighted === key,
    selected,
    disabled: !!props.disabled || maxReached,
    maxReached
  };
}
var unreadByItems = {
  open: [],
  mounted: [],
  value: [],
  initial: [],
  trigger: [],
  query: [],
  dirty: [],
  composingFrom: [],
  status: [],
  listed: [],
  labeled: [],
  inlineInput: [],
  multiple: [],
  maxSelected: [],
  disabled: [],
  readOnly: [],
  required: [],
  name: [],
  form: [],
  formDisabled: [],
  items: [],
  pending: [],
  error: [],
  labels: [],
  icons: [],
  pageLocale: [],
  mounts: [],
  settled: [],
  presentation: [],
  prepared: [],
  groupLabels: [],
  fieldName: [],
  visibleChips: [],
  payload: [],
  titled: [],
  named: [],
  described: [],
  modal: []
};
function contentState(state, { api }) {
  return {
    open: state.open,
    presentation: state.presentation,
    multiple: state.multiple,
    status: state.status,
    items: api.internal.listbox.visibleData()?.list ?? noItems
  };
}
var labelClicked = /* @__PURE__ */ new WeakSet();
var comboboxSlots = (slot) => ({
  root: slot(rootPart({ focusOnSelfClick: false })),
  label: slot({
    attrs: (state, { id }) => ({
      id: `${id}-label`,
      for: `${id}-input`,
      ...formAttrs(state)
    }),
    // A label that isn't a native one for the input, like a custom element, focuses it all the same.
    press({ api, el }) {
      if (el instanceof HTMLLabelElement && el.control) {
        return;
      }
      api.focus();
    },
    bind: (el, { store }) => flagWhileBound(store, "labeled")
  }),
  input: slot({
    role: "combobox",
    focus: "native",
    // Escape closes the list through its layer, not here.
    keys: (state) => [
      ...listStepKeys,
      "Enter",
      "Tab",
      ...state.multiple ? ["Backspace", "ArrowLeft", "ArrowRight"] : []
    ],
    state: inputState,
    attrs: (state, { id }) => ({
      id: `${id}-input`,
      type: "text",
      value: state.query,
      autocomplete: "off",
      autocapitalize: "none",
      spellcheck: "false",
      "aria-autocomplete": "list",
      "aria-expanded": String(state.open),
      "aria-controls": state.mounted ? listId(state, id) : void 0,
      "aria-labelledby": state.labeled ? `${id}-label` : void 0,
      "aria-required": state.required ? "true" : void 0,
      readonly: state.readOnly ? "" : void 0,
      disabled: isDisabled(state) ? "" : void 0,
      ...openAttrs(state.open),
      ...formAttrs(state)
    }),
    live: live((state, { api }) => ({
      "aria-activedescendant": api.internal.activeDescendant(state)
    })),
    on: {
      input: (event, { api }) => api.internal.onInput(event),
      // Browsers differ on whether an `input` follows the end of a composition.
      compositionend: (event, { api }) => api.internal.onCompositionEnd(event),
      keydown: (event, { api }) => api.internal.onInputKeyDown(event),
      focusout(event, { api, store }) {
        const next = event.relatedTarget;
        if (!store.get().open) {
          return;
        }
        if (!next && store.get().presentation === "sheet") {
          return;
        }
        if (next && (api.internal.ownsElement(next) || api.internal.popup.element()?.contains(next))) {
          return;
        }
        if (!next && !document.hasFocus()) {
          return;
        }
        api.internal.hide({ reason: "focus-out", event });
      }
    },
    press({ api, el, store }, event) {
      if (store.get().open || el && labelClicked.has(el)) {
        return;
      }
      api.internal.show({ event, by: openerOf(event), reason: "trigger-press" });
    },
    bind(el, { api, id, store }) {
      bindPageLocale(el, (pageLocale2) => store.set({ pageLocale: pageLocale2 }));
      bindFieldName(el, store, id);
      const { items, itemToLabel } = api.internal.options();
      if (!items && !itemToLabel) {
        queueMicrotask(
          () => api.internal.selection.needsItems(api.internal.hasValueIcon()) && api.internal.prepare()
        );
      }
      const input2 = el;
      let shown;
      const write = () => {
        const { query } = store.get();
        if (query === shown) {
          return;
        }
        shown = query;
        if (input2.value !== query) {
          input2.value = query;
        }
      };
      takeTypedText(
        input2,
        () => [store.get().query],
        () => api.internal.typed(input2.value, void 0, input2.matches(":focus"))
      );
      write();
      if (dev) {
        warnIfUnnamed(
          el,
          "The input has no accessible name. Add a ComboboxLabel, a Field label or an aria-label.",
          { component: "combobox", id }
        );
      }
      const off = store.subscribe(write);
      let bound = true;
      let inline = false;
      later(store, (draft) => {
        inline = bound && !el.closest('[data-slot="combobox-content"]');
        if (inline) {
          draft.inlineInput = true;
        }
      });
      const offInline = () => {
        bound = false;
        later(store, (draft) => {
          if (inline) {
            draft.inlineInput = false;
          }
        });
      };
      const offSheet = bindSheetInput(el, {
        store,
        presentation: api.internal.presentation,
        open: (event) => api.internal.show({ event, by: "touch", reason: "trigger-press" })
      });
      const offLabel = on(
        el.ownerDocument,
        "click",
        (event) => {
          const target = event.composedPath()[0];
          if (target !== el && target.closest?.("label")?.control === el) {
            labelClicked.add(el);
            setTimeout(() => labelClicked.delete(el));
          }
        },
        { capture: true }
      );
      return () => {
        off();
        offInline();
        offSheet();
        offLabel();
      };
    }
  }),
  // A button that opens and closes the list. Out of the tab order beside an
  // input, since the input already does it, and in it when the input is in the popup.
  trigger: slot({
    state: inputState,
    attrs: (state, { id }) => ({
      type: "button",
      tabindex: state.inlineInput ? "-1" : void 0,
      "aria-expanded": String(state.open),
      "aria-controls": state.mounted ? listId(state, id) : void 0,
      disabled: isDisabled(state) ? "" : void 0,
      ...openAttrs(state.open),
      ...formAttrs(state)
    }),
    on: {
      ...pressKeepsFocus,
      keydown: (event, { api }) => api.internal.onTriggerKeyDown(event)
    },
    // An input inside the popup binds only when it opens, so the trigger reads the page's language too.
    bind(el, { store }) {
      bindPageLocale(el, (pageLocale2) => store.set({ pageLocale: pageLocale2 }));
    },
    press({ api, store }, event) {
      api.internal.inputElement()?.focus({ preventScroll: true });
      if (store.get().open) {
        return api.internal.hide({ reason: "trigger-press", event });
      }
      const by = openerOf(event);
      api.internal.show({ event, by, reason: "trigger-press" });
    }
  }),
  content: slot({
    ...listContentPart(),
    state: contentState
  }),
  // The full-screen element a list presented as a sheet sits in, and the
  // header at the top of the content that the input moves into while the
  // sheet is open. The adapters render both, inside the content's.
  viewport: slot({ present: (state) => state.presentation === "sheet" }),
  header: slot({
    present: (state) => state.presentation === "sheet" && state.open
  }),
  list: slot({
    ...listPart(),
    state: contentState
  }),
  item: slot({
    role: "option",
    focus: "active-descendant",
    props: {
      label: "string",
      keywords: "list",
      disabled: "boolean",
      index: "number",
      value: "key",
      // Internal: passed by renderers, from the group it's inside.
      group: { kind: "string", from: "group.id" }
    },
    selects: selects({
      highlighted: ({ key }) => [key],
      listing: ({ key }) => [key],
      ...unreadByItems
    }),
    state: (state, { key, props, api }) => itemState(state, key, props, api),
    attrs: (state, { id, key, props, api }) => {
      const { selected, disabled } = itemState(state, key, props, api);
      const shown = api.internal.listbox.matches(key, props);
      return {
        id: `${id}-option-${idPart(key)}`,
        // Real focus reaches items only after a screen reader's tap moved it into the list.
        tabindex: state.focusInList ? "-1" : void 0,
        "aria-selected": String(selected),
        "aria-disabled": disabled ? "true" : void 0,
        ...positionAttrs(props.index, api.internal.listbox),
        hidden: shown ? void 0 : "",
        "data-selected": selected ? "" : void 0,
        "data-disabled": disabled ? "" : void 0
      };
    },
    // Typing hides options without rendering them.
    direct: direct(["hidden"]),
    live: live((state, { key }) => ({
      "data-highlighted": state.highlighted === key ? "" : void 0
    })),
    on: {
      ...pressKeepsFocus,
      pointermove: (event, { api, key }) => api.internal.hover(key, event)
    },
    press: ({ api, key }, event) => api.internal.choose(key, event),
    bind(el, context) {
      return bindItem(el, context);
    }
  }),
  // The item's text, with what the input's text matched in `<mark>`.
  "item-text": slot(
    itemTextPart()
  ),
  "item-indicator": slot(
    itemIndicatorPart()
  ),
  group: slot(optionGroupPart()),
  "group-label": slot(groupLabelPart()),
  separator: slot(optionSeparatorPart()),
  empty: slot(emptyPart()),
  status: slot(statusPart()),
  clear: slot({
    props: { keepMounted: "boolean" },
    present: (state, { props }) => !!props.keepMounted || (listOf(state.value).length > 0 || state.query !== "") && !isLocked(state),
    state: (state) => ({ disabled: isLocked(state) }),
    attrs: (state) => ({
      type: "button",
      disabled: isDisabled(state) ? "" : void 0,
      "data-disabled": isLocked(state) ? "" : void 0
    }),
    on: pressKeepsFocus,
    press({ api }) {
      api.clear({ reason: "clear-press" });
      api.internal.inputElement()?.focus({ preventScroll: true });
    }
  }),
  // The selected value, for rendering chips or a summary. Renders no element of its own.
  value: slot({
    props: { maxLabels: "number", getMoreLabel: "value" },
    state: (state, { api, props }) => {
      const labels3 = api.internal.selection.labels();
      return {
        value: state.value,
        labels: labels3,
        label: formatLabels(labels3, props, localeOf(state))
      };
    }
  }),
  arrow: slot(arrowPart()),
  "form-input": slot(hiddenInputPart("form-input")),
  "value-input": slot(valueInputPart())
});

// node_modules/@ui-sdk/core/dist/foundation/platform/button.js
function buttonElement(el) {
  if (el.tagName === "BUTTON") {
    return "button";
  }
  if (el.matches("a[href]")) {
    return "link";
  }
  return "other";
}
function buttonRole(elementOf) {
  return {
    role: (state, context) => elementOf(state, context) === "other" ? "button" : void 0,
    roles: ["button"]
  };
}
function buttonElementAttrs(element, options) {
  const native = element === "button";
  const unknown = element === "unknown";
  const mayBeNative = native || unknown;
  const unfocusable = options.disabled && !options.focusable;
  const leavesTabOrder = unfocusable && !mayBeNative;
  const defaultTabindex = leavesTabOrder ? "-1" : element === "other" ? "0" : void 0;
  return {
    type: mayBeNative ? options.type : void 0,
    disabled: mayBeNative && unfocusable ? "" : void 0,
    "aria-disabled": options.disabled && (unknown || !(native && unfocusable)) ? "true" : void 0,
    tabindex: options.tabindex ?? defaultTabindex
  };
}
function keyClick(event, el) {
  const click = () => typeof el.click === "function" ? el.click() : el.dispatchEvent(
    new MouseEvent("click", { bubbles: true, cancelable: true })
  );
  if (trusted(event)) {
    withSource("keyboard", click);
  } else {
    click();
  }
}
function buttonKeydown(event, el) {
  if (event.target !== el || buttonElement(el) !== "other") {
    return;
  }
  if (event.key === "Enter") {
    event.preventDefault();
    if (!event.repeat) {
      keyClick(event, el);
    }
  } else if (event.key === " ") {
    event.preventDefault();
  }
}
function buttonKeyup(event, el) {
  if (event.target === el && event.key === " " && buttonElement(el) === "other") {
    keyClick(event, el);
  }
}
function opensElsewhere(event, el) {
  if (!event || !el || !(event instanceof MouseEvent) || !el.matches("a[href]")) {
    return false;
  }
  const target = el.getAttribute("target");
  return event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0 || el.hasAttribute("download") || !!target && target !== "_self";
}

// node_modules/@ui-sdk/core/dist/foundation/shortcuts/shortcut-order.js
function shortcutOrder(layer, find, persistent2 = () => false, inPopup = () => false) {
  if (!layer) {
    return 0;
  }
  const el = typeof layer === "function" ? layer() : layer;
  if (!el || !el.isConnected) {
    return null;
  }
  if (persistent2(el)) {
    return Infinity;
  }
  const open = find(el);
  if (open) {
    return open.order ?? 0;
  }
  return inPopup(el) ? null : 0;
}
function isShortcutAllowed(order, blocking) {
  if (order === null) {
    return false;
  }
  return blocking === void 0 || order >= blocking;
}
function isTypingIn(target) {
  if (!target || !target.tagName) {
    return false;
  }
  const el = target;
  if (el.isContentEditable) {
    return true;
  }
  if (el.tagName === "TEXTAREA" || el.tagName === "SELECT") {
    return true;
  }
  if (el.tagName !== "INPUT") {
    return false;
  }
  const type = el.type;
  return !/^(button|checkbox|radio|submit|reset|range|color|file|image)$/.test(
    type
  );
}

// node_modules/@ui-sdk/core/dist/foundation/shortcuts/create-shortcuts.js
var keysOf = (entry) => (typeof entry.keys === "function" ? entry.keys() : entry.keys) || void 0;
function escapesLayerAbove(order) {
  const top = activeLayers().filter((layer) => (layer.el?.ownerDocument ?? document) === document).at(-1);
  return !!top?.onEscape && top.takesEscape?.() !== false && (top.order ?? 0) > order;
}
function normalize2(keys) {
  return ariaKeyshortcuts(keys, true).split(" ").map((one) => one.split("+").sort().join("+"));
}
function createShortcuts() {
  const entries = [];
  const scopes2 = /* @__PURE__ */ new Set();
  let next = 0;
  let off;
  function topBlocking() {
    return activeLayers().filter((layer) => layer.blocking).at(-1)?.order;
  }
  function runnable(entry, blocking) {
    const { scope, when, layer } = entry.options;
    if (scope !== void 0 && !scopes2.has(scope)) {
      return null;
    }
    if (when && !when()) {
      return null;
    }
    const order = shortcutOrder(
      layer,
      findLayer,
      inPersistentLayer,
      inPopupElement
    );
    return isShortcutAllowed(order, blocking) ? order : null;
  }
  function onKeydown(event) {
    if (event.defaultPrevented || isComposing(event)) {
      return;
    }
    let context;
    let best;
    const apple2 = isApple();
    for (const entry of entries) {
      const keys = keysOf(entry);
      const matched = keys && matchedShortcut(event, keys, apple2);
      if (!matched) {
        continue;
      }
      context ?? (context = {
        typing: isTypingIn(event.composedPath()[0]),
        blocking: topBlocking()
      });
      const allow = entry.options.allowInInput ?? "modifier";
      if (context.typing && !(allow === "modifier" ? hasCommandModifier(matched) : allow)) {
        continue;
      }
      const order = runnable(entry, context.blocking);
      if (order === null) {
        continue;
      }
      if (!best || order > best.order || order === best.order && entry.id > best.entry.id) {
        best = { entry, order };
      }
    }
    if (!best || event.repeat && !best.entry.options.repeat || event.key === "Escape" && escapesLayerAbove(best.order)) {
      return;
    }
    event.preventDefault();
    best.entry.handler(event);
  }
  function listen3() {
    if (off || !isBrowser) {
      return;
    }
    off = on(document, "keydown", onKeydown);
  }
  return {
    /**
     * Registers a shortcut, like `register("mod+k", openSearch)`. Keys are
     * `+`-separated: `mod` is Command on Apple platforms and Control elsewhere.
     * Returns a function that unregisters it.
     */
    register(keys, handler, options = {}) {
      const taken2 = dev && typeof keys === "string" && !options.when ? normalize2(keys).find(
        (key) => entries.some(
          (entry2) => typeof entry2.keys === "string" && normalize2(entry2.keys).includes(key) && entry2.options.scope === options.scope && entry2.options.layer === options.layer && !entry2.options.when
        )
      ) : void 0;
      if (taken2) {
        warn(
          `The shortcut "${keys}" is registered twice in the same scope. The newest one wins.`
        );
      }
      const entry = { keys, handler, options, id: next++ };
      entries.push(entry);
      listen3();
      return () => {
        const index = entries.indexOf(entry);
        if (index !== -1) {
          entries.splice(index, 1);
        }
        if (!entries.length) {
          off?.();
          off = void 0;
        }
      };
    },
    /** The shortcuts that would run now, oldest first, formatted for this platform. For a help screen. */
    list() {
      const blocking = isBrowser ? topBlocking() : void 0;
      const apple2 = isApple();
      return entries.filter(
        (entry) => !!keysOf(entry) && runnable(entry, blocking) !== null
      ).map((entry) => ({
        keys: keysOf(entry),
        hint: formatShortcut(keysOf(entry), apple2),
        ariaKeyshortcuts: ariaKeyshortcuts(keysOf(entry), apple2),
        description: entry.options.description,
        scope: entry.options.scope
      }));
    },
    /** Turns a named scope on or off. Shortcuts registered with that `scope` run only while it's on. */
    setScope(name, active2) {
      if (active2) {
        scopes2.add(name);
      } else {
        scopes2.delete(name);
      }
    },
    /** Whether a named scope is on. */
    isScopeActive: (name) => scopes2.has(name),
    /** Unregisters every shortcut and stops listening. */
    destroy() {
      entries.length = 0;
      scopes2.clear();
      off?.();
      off = void 0;
    }
  };
}

// node_modules/@ui-sdk/core/dist/foundation/shortcuts/shortcuts.js
var _a16;
var shortcuts = globalThis[_a16 = /* @__PURE__ */ Symbol.for("ui-sdk.shortcuts@1")] ?? (globalThis[_a16] = createShortcuts());
exposeShortcuts(() => shortcuts.list());

// node_modules/@ui-sdk/core/dist/foundation/shortcuts/shortcut-slot.js
function shortcutText(shortcut, apple2) {
  return shortcut ? formatShortcut(shortcut, apple2) : "";
}
function adoptPlatform(store) {
  queueMicrotask(
    () => store.get().apple !== isApple() && store.set({ apple: isApple() })
  );
}
function bindPartShortcut(keys, handler, options, onProps2, store) {
  let current;
  let off;
  const update = () => {
    const next = keys() || void 0;
    if (next === current) {
      return;
    }
    off?.();
    current = next;
    if (next) {
      if (store) {
        adoptPlatform(store);
      }
      off = shortcuts.register(next, handler, options);
    } else {
      off = void 0;
    }
  };
  update();
  const unwatch = onProps2(update);
  return () => {
    unwatch();
    off?.();
  };
}
function shortcutOf(context, slot, el, { beside = false } = {}) {
  const parts3 = "parts" in context ? context : { parts: () => partsOf(context) };
  const owner = elements(parts3, slot).find(
    (entry) => entry.el.contains(el) || beside && !!el.parentElement?.contains(entry.el)
  );
  return owner?.props?.shortcut;
}
function shortcutSlot(slot, inherited) {
  return slot({
    props: { shortcut: "string" },
    state: (state, part) => ({
      text: shortcutText(part.props.shortcut ?? inherited(state), state.apple)
    }),
    attrs: () => ({ "aria-hidden": "true", translate: "no" }),
    asleep(el, part) {
      const { store, props } = part;
      adoptPlatform(store);
      if (el.childNodes.length) {
        return;
      }
      const write = () => {
        const state = store.get();
        el.textContent = shortcutText(
          props.shortcut ?? inherited(state, el, part),
          state.apple
        );
      };
      write();
      const off = store.subscribe(write);
      return () => {
        off();
        el.textContent = "";
      };
    }
  });
}

// node_modules/@ui-sdk/core/dist/foundation/popups/safe-area.js
function createSafeArea({ restTimeout = 300 } = {}) {
  let apex;
  let popup;
  let axis = "x";
  let last;
  let restTimer;
  let expired = false;
  return {
    // Call when the pointer leaves the trigger. `along` is the axis the popup
    // sits on from its trigger: "x" beside it, "y" above or below.
    start(point, target, along = "x") {
      apex = point;
      last = point;
      popup = target;
      axis = along;
      expired = false;
    },
    stop() {
      apex = popup = last = void 0;
      clearTimeout(restTimer);
    },
    active: () => !!apex && !expired,
    // True when the move should be ignored.
    // `onRest` runs if the pointer stops inside the area.
    contains(point, onRest) {
      if (!apex || !popup || expired) {
        return false;
      }
      const rect = popup.getBoundingClientRect();
      const near = axis === "x" ? rect.left >= apex.x ? rect.left : rect.right : rect.top >= apex.y ? rect.top : rect.bottom;
      const inside = axis === "x" ? inTriangle(
        point,
        apex,
        { x: near, y: rect.top - 8 },
        { x: near, y: rect.bottom + 8 }
      ) : inTriangle(
        point,
        apex,
        { x: rect.left - 8, y: near },
        { x: rect.right + 8, y: near }
      );
      const progressing = !last || Math.abs(near - point[axis]) <= Math.abs(near - last[axis]) + 1;
      last = point;
      clearTimeout(restTimer);
      if (!inside || !progressing) {
        return false;
      }
      restTimer = setTimeout(() => {
        expired = true;
        onRest();
      }, restTimeout);
      return true;
    }
  };
}
function inTriangle(p, a, b, c) {
  const sign = (p1, p2, p3) => (p1.x - p3.x) * (p2.y - p3.y) - (p2.x - p3.x) * (p1.y - p3.y);
  const d1 = sign(p, a, b);
  const d2 = sign(p, b, c);
  const d3 = sign(p, c, a);
  const negative = d1 < 0 || d2 < 0 || d3 < 0;
  const positive = d1 > 0 || d2 > 0 || d3 > 0;
  return !(negative && positive);
}

// node_modules/@ui-sdk/core/dist/components/menu/menu-api.js
var itemSelector = '[role="menuitem"],[role="menuitemcheckbox"],[role="menuitemradio"]';
function eachShortcut2(items, run) {
  for (const item of items) {
    if (typeof item === "string") {
      continue;
    }
    if ((item.type ?? "item") === "item" && "shortcut" in item && item.shortcut && !item.disabled) {
      run(item.value, item.shortcut);
    }
    if (item.type === "group" || item.type === "submenu" && !item.disabled) {
      eachShortcut2(item.items, run);
    }
  }
}
function wait(store, key, pending, done) {
  store.set({ pending: [...store.get().pending, key] });
  const settled = () => store.get().pending.filter((other) => other !== key);
  pending.then(
    () => {
      store.set({ pending: settled() });
      done();
    },
    (reason) => store.set({ pending: settled(), error: { key, reason } })
  );
}
function bindItemShortcuts(store, layer, run) {
  let bound;
  let offs;
  const sync = () => {
    const { shortcutItems } = store.get();
    if (shortcutItems === bound) {
      return;
    }
    bound = shortcutItems;
    if (offs) {
      offs.forEach((off) => off());
      offs = void 0;
    }
    if (!shortcutItems) {
      return;
    }
    const runShortcut = (value) => {
      const key = `shortcut:${value}`;
      if (store.get().pending.includes(key)) {
        return;
      }
      if (store.get().error?.key === key) {
        store.set({ error: null });
      }
      const result = run(value);
      if (isPromise(result)) {
        wait(store, key, result, () => {
        });
      }
    };
    const registered = [];
    eachShortcut2(
      shortcutItems,
      (value, shortcut) => registered.push(
        shortcuts.register(shortcut, () => runShortcut(value), { layer })
      )
    );
    if (registered.length) {
      offs = registered;
    }
  };
  sync();
  const unsubscribe = store.subscribe(sync);
  return () => {
    unsubscribe();
    offs?.forEach((off) => off());
  };
}
function menuApiBody(context) {
  const { id, store, options, element, props } = context;
  deriveOpen(
    context,
    ["highlighted"],
    (open) => open ? void 0 : { highlighted: null }
  );
  const parent = options().parent;
  const entries = createOrder();
  const byElement = /* @__PURE__ */ new WeakMap();
  const children = /* @__PURE__ */ new Set();
  const typeahead = createTypeahead();
  const safeArea = createSafeArea();
  let pendingFocus = "none";
  announcePending(
    { ...context, options: () => root().options() },
    () => store.get().pending.length > 0
  );
  let hoverTimer;
  let session = 0;
  let pointerX = NaN;
  let pointerY = NaN;
  const menubarOf = parent ? void 0 : options().menubar;
  const bar = () => menubarOf?.();
  function activeTrigger() {
    const key = store.get().trigger;
    if (key === null) {
      return {
        el: element("trigger") ?? element("context-trigger"),
        context: false
      };
    }
    const button2 = element("trigger", key);
    if (button2) {
      return { el: button2, context: false };
    }
    return { el: element("context-trigger", key), context: true };
  }
  const triggerElement2 = () => activeTrigger().el;
  const pressesTrigger = (target) => elements(context, "trigger").some(
    ({ el, props: props2 }) => el.contains(target) && !triggerDisabled(store.get(), props2)
  );
  const kit = createPopup(
    context,
    {
      preset: menuPreset,
      // The root closes the whole tree when the window loses focus.
      behavior: { blur: parent ? "never" : "always" },
      rules: () => ({
        trigger: triggerElement2,
        dismiss(reason, { event, focus, returnValue }) {
          if (reason === "focus-out") {
            root().focusTrigger();
            return root().hide({ reason, event, focus: false });
          }
          hide4({
            reason,
            event,
            focus: reason === "outside-press" ? false : focus === true,
            returnValue
          });
        },
        // A context area counts as inside only for the secondary button, which
        // moves the open menu instead of closing it.
        contains(target, event) {
          if ([...children].some((child) => child.treeContains(target))) {
            return true;
          }
          if (bar()?.internal.onTrigger(target)) {
            return true;
          }
          if (event && pressesTrigger(target)) {
            return true;
          }
          const { el, context: context2 } = activeTrigger();
          if (!el?.contains(target)) {
            return false;
          }
          return !context2 || event?.button === 2;
        },
        // Submenus share their root's modality, and only the root hides the page.
        modal: () => ({
          ...modalTriple(root().modalSetting()),
          ...parent && { inertAndLock: false }
        }),
        // A modal menu in a menubar leaves the menubar usable, so another menu can take over.
        persistent: () => {
          const barElement = bar()?.internal.element();
          return barElement && root().modalSetting() === true ? [barElement] : [];
        },
        parent: parent && (() => parent.internal.layer()),
        // Submenus present like their root. A context menu and a menubar's menus stay popovers.
        presentation: () => parent ? parent.presentation() : bar() || activeTrigger().context ? "popover" : options().presentation,
        onOpenChange(open) {
          parent?.internal.childOpenChanged(id, open);
          bar()?.internal.openChanged(id, open);
          if (open) {
            return;
          }
          session++;
          clearTimeout(hoverTimer);
          safeArea.stop();
          typeahead.reset();
          children.forEach(
            (child) => child.hide({ reason: "parent-close", focus: false })
          );
          store.set({ highlighted: null });
        },
        // A submenu closes one level and focuses the item that opened it.
        onEscape: parent ? (event) => {
          hide4({ reason: "escape-key", event, focus: false });
          focusTriggerItem();
        } : void 0,
        // A sibling, or another menu of the menubar, that refuses to close stays the open one.
        open(request, open) {
          const { event } = request;
          const siblings = parent ? [...parent.internal.children] : [];
          if (!siblings.every(
            (sibling) => sibling === api || closes(sibling, "submenu-switch")
          )) {
            return;
          }
          if (bar()?.internal.opening(id, event) === false) {
            return;
          }
          pendingFocus = request.focus ?? "first";
          openedByHover = request.reason === "trigger-hover";
          open(request.by ?? openerOf(event));
        },
        // Another trigger takes the menu over where it's pressed, so an open
        // again only moves focus.
        reopen(request) {
          pendingFocus = request.focus ?? "first";
          runPendingFocus()?.focus({ preventScroll: true });
        },
        // Submenus close first, so one that refuses keeps its parent open. One
        // closing with its parent moves focus to its trigger item: a portalled
        // submenu isn't inside the parent, which then wouldn't return focus.
        close({ reason, event }, close) {
          const child = openChild();
          if (child && !withSource(
            changeSource(reason, event),
            () => closes(child, "parent-close")
          )) {
            return;
          }
          const el = popup.element();
          const active2 = el && activeElement(el.ownerDocument);
          const held3 = reason === "parent-close" && !!active2 && composedContains(el, active2);
          if (close() && held3) {
            focusTriggerItem();
          }
        }
      })
    }
  );
  const popup = kit.internal.popup;
  const presentation = kit.internal.presentation;
  const control = kit.internal.control;
  const { show, hide: hide4 } = control;
  function root() {
    return parent ? parent.root() : api;
  }
  function entryFor(key) {
    const entry = key === null ? void 0 : entries.get(key);
    return entry?.el.isConnected ? entry : void 0;
  }
  const entryOf2 = (el) => byElement.get(el);
  function highlight(key, { focus = true, scroll = false } = {}) {
    const found2 = entryFor(key);
    const child = openChild();
    if (child && found2?.el !== child.triggerElement() && key !== null && !closes(child, "submenu-switch")) {
      return;
    }
    store.set({ highlighted: key });
    if (!focus) {
      return;
    }
    if (found2) {
      found2.el.focus({ preventScroll: true });
      if (scroll) {
        found2.el.scrollIntoView({ block: "nearest" });
      }
    } else {
      popup.element()?.focus({ preventScroll: true });
    }
  }
  function openChild() {
    return [...children].find((child) => child.isOpen());
  }
  function closes(menu, reason, event) {
    return !menu.isOpen() || menu.hide({ reason, event, focus: false });
  }
  function focusTrigger() {
    triggerElement2()?.focus({ preventScroll: true });
  }
  let lastHighlighted;
  store.subscribe(() => {
    const next = entryFor(store.get().highlighted)?.el;
    if (next === lastHighlighted) {
      return;
    }
    lastHighlighted?.removeAttribute("data-highlighted");
    next?.setAttribute("data-highlighted", "");
    lastHighlighted = next;
  });
  function focusTriggerItem() {
    const trigger = element("trigger");
    const key = trigger && parent?.internal.entryOf(trigger)?.key;
    if (key !== void 0 && parent) {
      parent.internal.highlight(key);
    }
  }
  function checkboxValue(itemProps) {
    return itemProps.checked ?? store.get().values[itemProps.value] ?? itemProps.defaultChecked ?? false;
  }
  const places = /* @__PURE__ */ new Map();
  store.subscribe(() => {
    const content = props("content");
    if (places.size && !store.get().mounted && !content?.keepMounted) {
      places.clear();
    }
  });
  function placeKey(group, groupProps) {
    if (!groupProps?.unnamed || !store.get().mounted) {
      return;
    }
    let place2 = places.get(group);
    if (place2 === void 0) {
      place2 = places.size;
      places.set(group, place2);
    }
    return `radio@${place2}`;
  }
  function forgetOtherPlace(group) {
    const place2 = placeKey(
      group,
      props("radio-group", group)
    );
    const { values } = store.get();
    const kept = place2 && values[place2];
    if (place2 && kept !== void 0 && values[`radio:${group}`] === void 0 && !entries.get(`${group}:${kept}`)) {
      const { [place2]: _, ...rest } = values;
      store.set({ values: rest });
    }
  }
  function radioValue(group) {
    const groupProps = props("radio-group", group);
    const place2 = placeKey(group, groupProps);
    if (groupProps?.value !== void 0) {
      return groupProps.value;
    }
    const { values } = store.get();
    const own2 = values[`radio:${group}`] ?? (place2 && values[place2]);
    return own2 ?? groupProps?.defaultValue ?? null;
  }
  function setCheckbox(itemProps, event, reason = "item-press") {
    const next = !checkboxValue(itemProps);
    const details = createDetails(
      { reason, event },
      changeSource(reason, event)
    );
    itemProps.onCheckedChange?.(next, details);
    if (details.canceled) {
      return false;
    }
    const shared2 = createDetails(
      { reason, event, value: itemProps.value },
      changeSource(reason, event)
    );
    root().options().onCheckedChange?.(next, shared2);
    if (shared2.canceled) {
      return false;
    }
    if (itemProps.checked === void 0) {
      store.set({ values: { ...store.get().values, [itemProps.value]: next } });
    }
    return true;
  }
  function setRadio(group, value, event, reason = "item-press") {
    const groupProps = props("radio-group", group);
    if (radioValue(group) === value) {
      return false;
    }
    const details = createDetails(
      { reason, event },
      changeSource(reason, event)
    );
    groupProps?.onValueChange?.(value, details);
    if (details.canceled) {
      return false;
    }
    const shared2 = createDetails(
      { reason, event, group },
      changeSource(reason, event)
    );
    root().options().onValueChange?.(value, shared2);
    if (shared2.canceled) {
      return false;
    }
    if (groupProps?.value === void 0) {
      const place2 = placeKey(group, groupProps);
      store.set({
        values: {
          ...store.get().values,
          [`radio:${group}`]: value,
          ...place2 && { [place2]: value }
        }
      });
    }
    return true;
  }
  const api = {
    ...control.api,
    id,
    options,
    getPayload: () => store.get().payload,
    focus: () => focusTrigger(),
    show,
    hide: hide4,
    parentMenu: () => parent,
    popupElement: () => popup.element(),
    itemProps: (slot, key) => props(slot, key),
    triggerElement: triggerElement2,
    focusTriggerItem,
    checkboxValue,
    radioValue,
    forgetOtherPlace,
    setCheckbox,
    setRadio,
    root,
    treeContains,
    isMounted: () => store.get().mounted,
    // A sheet is modal unless the app says otherwise.
    modalSetting: () => sheetModal(
      store.get().presentation,
      options().modal ?? bar()?.internal.modal(),
      "pointer"
    ),
    menubar: bar,
    presentation: () => store.get().presentation,
    anchor: (el, setting) => control.anchor() ?? (el ? contentAnchor(el, setting, triggerElement2) : triggerElement2()),
    // Runs a plain item and closes the whole tree. Focus returns to the root
    // trigger, unless the item opened something that took it, like a dialog.
    action(value, event) {
      const top = root();
      if (value !== void 0) {
        top.runAction(value, event);
      }
      top.hide({ reason: "item-press", event, focus: "unless-moved" });
    },
    runAction: (value, event) => options().onAction?.(value, { event }),
    wait(key, pending, done) {
      const started = session;
      wait(store, key, pending, () => started === session && done());
    },
    isPending: (key) => store.get().pending.includes(key),
    clearError(key) {
      if (store.get().error?.key === key) {
        store.set({ error: null });
      }
    },
    focusTrigger,
    // Internal. Used by submenus and slots.
    internal: {
      findEntry,
      entryOf: entryOf2,
      children,
      safeArea,
      subscribe: store.subscribe,
      register(el, item) {
        const entry = { ...item, el };
        const remove = entries.add(entry);
        byElement.set(el, entry);
        return () => {
          remove();
          if (byElement.get(el) === entry) {
            byElement.delete(el);
          }
        };
      },
      highlight,
      childOpenChanged(childId, open) {
        if (open) {
          clearTimeout(hoverTimer);
          store.set({ openChild: childId });
        } else if (store.get().openChild === childId) {
          store.set({ openChild: null });
        }
      },
      hoverItem(el, event) {
        if (event.pointerType === "touch") {
          return;
        }
        const moved = pointerX !== event.clientX || pointerY !== event.clientY;
        pointerX = event.clientX;
        pointerY = event.clientY;
        if (!moved && store.get().highlighted !== null) {
          return;
        }
        hover(el, event);
      },
      cancelHoverOpen: () => clearTimeout(hoverTimer),
      trackPointer(event) {
        if (event.pointerType === "touch") {
          return;
        }
        pointerX = event.clientX;
        pointerY = event.clientY;
      },
      popup,
      presentation,
      firstTrigger: kit.internal.firstTrigger,
      layer: () => popup.layer(),
      barArrow,
      barKeydown,
      runPendingFocus,
      onKeyDown,
      pointerPress,
      takeOver: control.takeOver,
      contextOpen,
      consumePressClick() {
        const pressed = pressClick;
        pressClick = false;
        return pressed;
      }
    }
  };
  function hover(el, event) {
    const entry = entryOf2(el);
    if (!entry) {
      return;
    }
    const child = openChild();
    if (child && child.triggerElement() !== el) {
      if (safeArea.contains(
        { x: event.clientX, y: event.clientY },
        () => hover(el, event)
      )) {
        return;
      }
      safeArea.stop();
      if (!closes(child, "submenu-switch", event)) {
        return;
      }
    }
    if (store.get().highlighted !== entry.key || document.activeElement !== el) {
      highlight(entry.key);
    }
    clearTimeout(hoverTimer);
    if (entry.openSubmenu && !entry.disabled() && store.get().presentation !== "sheet") {
      hoverTimer = setTimeout(
        () => !entry.disabled() && entry.openSubmenu("none", "trigger-hover", event),
        options().delay ?? 100
      );
    }
  }
  let pressClick = false;
  let openedByHover = false;
  function barArrow(by, event) {
    const result = bar()?.internal.menuArrow(id, by, event);
    if (result === "close") {
      hide4({ reason: "escape-key", event });
    }
    return !!result;
  }
  function barKeydown(event, el, key, props2) {
    const focus = bar().internal.triggerKeydown(
      event,
      id,
      el,
      triggerDisabled(store.get(), props2)
    );
    if (focus) {
      show({ focus, event, trigger: key, payload: props2.payload });
    }
  }
  function pointerPress(trigger, event, key, payload) {
    pressClick = true;
    const { open, trigger: active2 } = store.get();
    const opening = !open || active2 !== null && active2 !== key;
    if (!open) {
      show({ focus: "popup", event, trigger: key, payload });
    } else if (opening) {
      control.takeOver({
        trigger: key,
        payload,
        reason: "trigger-press",
        event
      });
    } else if (!openedByHover) {
      hide4({ reason: "trigger-press", event });
    } else {
      requestAnimationFrame(() => {
        const active22 = activeElement(trigger.ownerDocument);
        if (store.get().open && active22 && composedContains(trigger, active22)) {
          highlight(store.get().highlighted);
        }
      });
    }
    openedByHover = false;
    const start = { x: event.clientX, y: event.clientY };
    const off = on(window, "pointerup", (up) => {
      off();
      const target = up.composedPath()[0];
      if (!composedContains(trigger, target)) {
        pressClick = false;
      }
      if (!opening) {
        return;
      }
      const held3 = up.timeStamp - event.timeStamp >= 200;
      const moved = Math.hypot(up.clientX - start.x, up.clientY - start.y) > 4;
      if (!held3 || !moved && composedContains(trigger, target)) {
        return;
      }
      const item = composedClosest(target, itemSelector);
      const entry = item && findEntry(item);
      if (entry && !entry.entry.disabled() && !entry.entry.openSubmenu) {
        entry.entry.activate(up);
      } else if (!item && !composedContains(trigger, target) && !root().treeContains(target)) {
        hide4({ reason: "trigger-release", event: up, focus: false });
      }
    });
  }
  function contextOpen(at, {
    event,
    by,
    key,
    payload
  }) {
    if (store.get().open) {
      control.takeOver({
        trigger: key,
        payload,
        anchor: at,
        reason: "trigger-press",
        event
      });
      if (by === "keyboard") {
        show({ focus: "first", event });
      }
      return;
    }
    show({
      focus: by === "keyboard" ? "first" : "popup",
      event,
      by,
      anchor: at,
      trigger: key,
      payload
    });
  }
  function findEntry(el) {
    const entry = entryOf2(el);
    if (entry) {
      return { entry };
    }
    for (const child of children) {
      const found2 = child.internal.findEntry(el);
      if (found2) {
        return found2;
      }
    }
  }
  function treeContains(target) {
    const el = popup.element() ?? element("content");
    if (el && composedContains(el, target)) {
      return true;
    }
    return [...children].some((child) => child.treeContains(target));
  }
  function shownEntries() {
    const list = entries.list();
    const el = popup.element();
    return el && rendered(el) ? list.filter((entry) => rendered(entry.el)) : list;
  }
  function runPendingFocus() {
    const focus = pendingFocus;
    pendingFocus = "none";
    const list = shownEntries();
    if (focus === "first" && list.length) {
      highlight(list[0].key, { scroll: true });
    } else if (focus === "last" && list.length) {
      highlight(list.at(-1).key, { scroll: true });
    } else if (focus === "popup") {
      return popup.element();
    }
  }
  function onKeyDown(event) {
    const target = event.target;
    if (target.closest('[role="menu"]') !== popup.element()) {
      return;
    }
    const list = shownEntries();
    const focused = entryOf2(document.activeElement);
    const currentKey = focused?.key ?? store.get().highlighted;
    const index = list.findIndex((entry) => entry.key === currentKey);
    const current = list[index];
    const loop = options().loop ?? true;
    const move = (next) => {
      event.preventDefault();
      if (!list.length) {
        return;
      }
      const clamped = loop ? (next + list.length) % list.length : Math.max(0, Math.min(list.length - 1, next));
      highlight(list[clamped].key, { scroll: true });
    };
    const rtl = isRTL(popup.element());
    const key = rtl && event.key === "ArrowRight" ? "ArrowLeft" : rtl && event.key === "ArrowLeft" ? "ArrowRight" : event.key;
    switch (key) {
      case "ArrowDown":
        return move(index === -1 ? 0 : index + 1);
      case "ArrowUp":
        return move(index === -1 ? list.length - 1 : index - 1);
      case "Home":
      case "PageUp":
        return move(0);
      case "End":
      case "PageDown":
        return move(list.length - 1);
      case "ArrowRight":
        if (current?.openSubmenu && !current.disabled()) {
          event.preventDefault();
          current.openSubmenu("first", "trigger-press", event);
        } else if (root().internal.barArrow(1, event)) {
          event.preventDefault();
        }
        return;
      case "ArrowLeft":
        if (parent) {
          event.preventDefault();
          hide4({ reason: "escape-key", event, focus: false });
          focusTriggerItem();
        } else if (barArrow(-1, event)) {
          event.preventDefault();
        }
        return;
      case "Escape": {
        event.preventDefault();
        const child = openChild();
        if (child) {
          child.hide({ reason: "escape-key", event, focus: false });
          return;
        }
        if (parent) {
          hide4({ reason: "escape-key", event, focus: false });
          focusTriggerItem();
        } else {
          hide4({ reason: "escape-key", event });
        }
        return;
      }
      case "Tab":
        return popup.keydown(event);
      case "Enter":
      case " ": {
        if (event.key === " " && typeahead.active()) {
          const found2 = typeahead(
            " ",
            list.map((entry) => entry.label()),
            index
          );
          if (found2 !== -1) {
            event.preventDefault();
            highlight(list[found2].key, { scroll: true });
            return;
          }
          typeahead.reset();
        }
        if (!current || current.disabled() || current.openSubmenu || current.el.matches("a[href]")) {
          event.preventDefault();
          if (!current || current.disabled()) {
            return;
          }
          const el = current.el;
          if (current.openSubmenu) {
            current.openSubmenu("first", "trigger-press", event);
          } else {
            withSource(sourceOf(event), () => el.click());
          }
          return;
        }
        current.activate(event);
        event.preventDefault();
        return;
      }
    }
    if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
      const found2 = typeahead(
        event.key,
        list.map((entry) => entry.label()),
        index
      );
      if (found2 !== -1) {
        event.preventDefault();
        highlight(list[found2].key, { scroll: true });
      }
    }
  }
  return api;
}
var rendered = (el) => !el.closest("[inert]") && (el.checkVisibility?.({ visibilityProperty: true }) ?? !el.closest("[hidden]"));
var menuApi = menuApiBody;
var triggerDisabled = (state, props) => !!props.disabled || state.barDisabled;

// node_modules/@ui-sdk/core/dist/components/menu/menu-parts.js
var menuGroupLabelledBy = (state, id, group) => state.groupLabels.includes(group) ? `${id}-label-${idPart(group)}` : void 0;
var inMenubar = (state, part) => state.barred ? part.api.menubar() : void 0;
var firstTrigger = (state, part) => state.trigger === null ? firstAsleep(part, "trigger") ?? part.api.internal.firstTrigger() : void 0;
var namedByTrigger = (state, nested) => !state.named && (nested || (state.trigger === null ? state.triggers.length > 0 : state.triggers.includes(state.trigger)));
var triggerElement = (state, key) => state.triggerElements[key] ?? "button";
var unreadByItems2 = {
  open: [],
  mounted: [],
  presentation: [],
  openChild: [],
  trigger: [],
  payload: [],
  barStop: [],
  barDisabled: [],
  groupLabels: [],
  triggers: [],
  triggerElements: [],
  shortcutItems: [],
  named: []
};
var menuKeys = Object.keys({
  nested: 0,
  barred: 0,
  open: 0,
  mounted: 0,
  highlighted: 0,
  values: 0,
  presentation: 0,
  openChild: 0,
  apple: 0,
  trigger: 0,
  payload: 0,
  barStop: 0,
  barDisabled: 0,
  groupLabels: 0,
  triggers: 0,
  triggerElements: 0,
  shortcutItems: 0,
  pending: 0,
  error: 0,
  named: 0
});
var unreadBesides = (...read) => Object.fromEntries(
  menuKeys.filter((key) => !read.includes(key)).map((key) => [key, []])
);
var menuSlots = (slot) => ({
  trigger: slot({
    props: {
      id: "id",
      disabled: "boolean",
      focusableWhenDisabled: "boolean",
      payload: "value",
      shortcut: "string"
    },
    selects: selects({
      values: [],
      presentation: [],
      openChild: [],
      payload: [],
      groupLabels: [],
      triggers: [],
      shortcutItems: [],
      apple: ({ props }) => props.shortcut ? [true, false] : [],
      triggerElements: ({ key }) => [key]
    }),
    // A submenu's trigger is an item of its parent menu, and a menubar's an item
    // of the menubar. Any other is a button, whatever it's rendered as.
    role: (state, part) => {
      if (state.nested || inMenubar(state, part)) {
        return "menuitem";
      }
      return triggerElement(state, part.key) === "other" ? "button" : void 0;
    },
    roles: ["menuitem", "button"],
    focus: "roving",
    state: (state, { key, props }) => ({
      open: state.open && (state.nested || state.trigger === null || state.trigger === key),
      disabled: triggerDisabled(state, props)
    }),
    attrs: (state, part) => {
      const { id, key, props } = part;
      if (state.nested) {
        return {
          ...popupTriggerAttrs({ ...state, trigger: null }, id, "menu"),
          tabindex: "-1",
          "aria-disabled": props.disabled ? "true" : void 0,
          "data-disabled": props.disabled ? "" : void 0
        };
      }
      const menubar = inMenubar(state, part);
      if (menubar) {
        const disabled = triggerDisabled(state, props);
        const stop = state.barStop ?? menubar.internal.isStop(id, !disabled);
        return {
          ...popupTriggerAttrs(
            state,
            id,
            "menu",
            key,
            firstTrigger(state, part)
          ),
          type: "button",
          tabindex: stop ? "0" : "-1",
          "aria-disabled": disabled ? "true" : void 0,
          "data-disabled": disabled ? "" : void 0,
          "aria-keyshortcuts": props.shortcut ? ariaKeyshortcuts(props.shortcut, state.apple) : void 0
        };
      }
      return {
        ...popupTriggerAttrs(state, id, "menu", key, firstTrigger(state, part)),
        ...buttonElementAttrs(triggerElement(state, key), {
          type: "button",
          disabled: !!props.disabled,
          focusable: !!props.focusableWhenDisabled
        }),
        "data-disabled": props.disabled ? "" : void 0,
        "aria-keyshortcuts": props.shortcut ? ariaKeyshortcuts(props.shortcut, state.apple) : void 0
      };
    },
    on: {
      keydown(event, { api, el, key, props }) {
        if (api.root() !== api) {
          return;
        }
        if (api.menubar()) {
          return api.internal.barKeydown(event, el, key, props);
        }
        if (props.disabled) {
          return;
        }
        const native = el.tagName === "BUTTON";
        const payload = props.payload;
        if (event.key === "ArrowDown" || !native && (event.key === "Enter" || event.key === " ")) {
          event.preventDefault();
          api.show({ focus: "first", event, trigger: key, payload });
        } else if (event.key === "ArrowUp") {
          event.preventDefault();
          api.show({ focus: "last", event, trigger: key, payload });
        }
      },
      pointerdown(event, { api, el, key, props, store }) {
        if (api.root() !== api || event.button !== 0 || event.pointerType === "touch") {
          return;
        }
        if (triggerDisabled(store.get(), props)) {
          return;
        }
        api.internal.pointerPress(el, event, key, props.payload);
      },
      pointermove(event, context) {
        if (isAsleep(context)) {
          return;
        }
        const { api, el, id } = context;
        api.parentMenu()?.internal.hoverItem(el, event);
        api.menubar()?.internal.hoverMove(id, event);
      },
      pointerenter(event, context) {
        if (isAsleep(context)) {
          return;
        }
        context.api.menubar()?.internal.hover(context.id, event);
      },
      pointerleave(event, context) {
        if (isAsleep(context) || event.pointerType === "touch") {
          return;
        }
        const { api, id } = context;
        const popup = api.popupElement();
        api.menubar()?.internal.leave(id, event, popup);
        if (api.isOpen() && popup) {
          api.parentMenu()?.internal.safeArea.start(
            { x: event.clientX, y: event.clientY },
            popup
          );
        } else {
          api.parentMenu()?.internal.cancelHoverOpen();
        }
      }
    },
    press({ api, key, props, el, store }, event) {
      if (api.root() !== api) {
        if (props.disabled || el?.getAttribute("aria-disabled") === "true") {
          return;
        }
        if (!api.isOpen()) {
          api.show({
            focus: event?.detail === 0 ? "first" : "none",
            event,
            reason: "trigger-press"
          });
          return;
        }
        if (api.presentation() !== "sheet") {
          return;
        }
        api.hide({ reason: "trigger-press", event, focus: false });
        api.focusTriggerItem();
        return;
      }
      if (triggerDisabled(store.get(), props) || api.internal.consumePressClick()) {
        return;
      }
      const active2 = store.get().trigger;
      if (api.isOpen() && active2 !== null && active2 !== key) {
        return api.internal.takeOver({
          trigger: key,
          payload: props.payload,
          reason: "trigger-press",
          event
        });
      }
      if (api.isOpen()) {
        api.hide({ reason: "trigger-press", event });
      } else {
        api.show({
          focus: "first",
          event,
          reason: "trigger-press",
          trigger: key,
          payload: props.payload
        });
      }
    },
    // A root trigger's own state and shortcuts are in place while its menu sleeps.
    asleep(el, part) {
      const { store, key, id } = part;
      checkName(el, "The trigger", { component: "menu", id });
      trackInput();
      const state = store.get();
      if (state.nested) {
        return;
      }
      const change = {};
      if (state.trigger === null) {
        change.trigger = key;
      }
      const element = buttonElement(el);
      if (!inMenubar(state, part) && triggerElement(state, key) !== element) {
        change.triggerElements = { ...state.triggerElements, [key]: element };
      }
      if (change.trigger !== void 0 || change.triggerElements) {
        store.set(change);
      }
      if (store.get().trigger === key && !el.hasAttribute("id")) {
        el.id = `${id}-trigger`;
      }
      const cleanups = [
        keyWhileBound(store, "triggers", key),
        // A root trigger's shortcut opens the menu with its first item focused, or closes it.
        bindPartShortcut(
          () => part.props.shortcut,
          (event) => {
            if (triggerDisabled(store.get(), part.props)) {
              return;
            }
            const api = awake(part);
            if (api.isOpen()) {
              api.hide({ reason: "shortcut", event });
            } else {
              api.show({
                focus: "first",
                event,
                trigger: key,
                payload: part.props.payload,
                reason: "shortcut"
              });
            }
          },
          { layer: el },
          (listener) => onProps(part, listener),
          store
        ),
        // Data menus run their items' shortcuts while closed.
        bindItemShortcuts(
          store,
          el,
          (value, event) => awake(part).runAction(value, event)
        ),
        () => {
          if (store.get().trigger === key && !store.get().open) {
            store.set({ trigger: null });
          }
          setTimeout(() => {
            const api = part.api;
            if (store.get().trigger === key && api?.isOpen() && api.popupElement() && !api.triggerElement()) {
              api.hide({ reason: "imperative" });
            }
          });
        }
      ];
      return () => cleanups.forEach((cleanup) => cleanup());
    },
    bind(el, { api, store, key, id }) {
      const parentMenu = api.parentMenu();
      if (parentMenu) {
        return parentMenu.internal.register(el, {
          key: el.id,
          kind: "submenu",
          label: () => labelOf(el),
          disabled: () => !!api.itemProps("trigger", key)?.disabled || el.getAttribute("aria-disabled") === "true",
          activate: (event) => api.show({ focus: "first", event, reason: "trigger-press" }),
          openSubmenu: (focus, reason, event) => api.show({ focus, reason, event })
        });
      }
      const menubar = api.menubar();
      if (!menubar) {
        return;
      }
      const latest = () => api.itemProps("trigger", key) ?? {};
      const follow = () => {
        const stop = menubar.internal.stop();
        store.set({
          barStop: stop === null ? store.get().barStop : stop === id,
          barDisabled: menubar.internal.disabled()
        });
      };
      const cleanups = [
        menubar.internal.join(id, el, {
          isOpen: api.isOpen,
          disabled: () => triggerDisabled(store.get(), latest()),
          open: (options) => api.show({ ...options, trigger: key, payload: latest().payload }),
          close: (options) => api.hide(options)
        }),
        menubar.internal.subscribe(follow)
      ];
      follow();
      return () => cleanups.forEach((cleanup) => cleanup());
    }
  }),
  // An area that opens the menu at the pointer on a right-click or a long
  // press, and at the focused element on Shift+F10 or the context menu key.
  content: slot({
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
    selects: selects(
      unreadBesides(
        "open",
        "mounted",
        "nested",
        "presentation",
        "payload",
        "trigger",
        "triggers",
        "named"
      )
    ),
    connect: registerPopupElement,
    role: "menu",
    keys: [
      "ArrowDown",
      "ArrowUp",
      "ArrowRight",
      "ArrowLeft",
      "Home",
      "End",
      "PageUp",
      "PageDown",
      "Enter",
      " ",
      "Escape",
      "Tab",
      "typeahead"
    ],
    state: (state, part) => ({
      open: state.open,
      nested: state.nested,
      presentation: state.presentation,
      // Submenus show the payload their root menu opened with.
      payload: state.nested ? part.api.root().getPayload() : state.payload
    }),
    present: (state, { props }) => state.mounted || !!props.keepMounted,
    attrs: (state, { id }) => ({
      ...popupContentAttrs(state, id),
      "aria-labelledby": namedByTrigger(state, state.nested) ? `${id}-trigger` : void 0,
      "data-presentation": state.presentation,
      "data-nested": state.nested ? "" : void 0
    }),
    on: {
      keydown: (event, { api }) => api.internal.onKeyDown(event),
      focusin(event, { api, store }) {
        const entry = api.internal.entryOf(event.target);
        if (entry && store.get().highlighted !== entry.key) {
          store.set({ highlighted: entry.key });
        }
      },
      // Moves over separators and gaps count, so coming back to the same item reads as a move.
      pointermove: (event, { api }) => api.internal.trackPointer(event),
      pointerenter(event, { api }) {
        api.parentMenu()?.internal.safeArea.stop();
        api.menubar()?.internal.enterMenu();
      },
      pointerleave(event, { api, store, el }) {
        if (event.pointerType === "touch") {
          return;
        }
        const target = event.relatedTarget;
        if (target && el.contains(target)) {
          return;
        }
        if (api.internal.children.size && [...api.internal.children].some((child) => child.isOpen())) {
          return;
        }
        if (store.get().highlighted !== null) {
          api.internal.highlight(null);
        }
      }
    },
    bind(el, part) {
      const { api, key, props: initial, store } = part;
      adoptPlatform(store);
      const parentMenu = api.parentMenu();
      const props = () => api.itemProps("content", key) ?? initial;
      let firstItem;
      const name = () => {
        const named2 = el.hasAttribute("aria-label");
        if (named2 !== !!store.get().named) {
          later(store, (draft) => {
            draft.named = named2;
          });
        }
      };
      name();
      const observer = new MutationObserver(name);
      observer.observe(el, { attributeFilter: ["aria-label"] });
      const unbind = api.internal.presentation.bind(el, {
        anchor: () => api.anchor(el, props().anchor),
        position: () => {
          const trigger = api.triggerElement();
          firstItem ?? (firstItem = parentMenu ? firstItemOffset(el) : 0);
          const latest = props();
          return placementOptions(latest, {
            // Submenus and the menus of a vertical menubar open to the side.
            side: latest.side ?? (parentMenu || api.menubar()?.internal.orientation() === "vertical" ? isRTL(trigger) ? "left" : "right" : "bottom"),
            align: "start",
            sideOffset: parentMenu ? 0 : 4,
            alignOffset: -firstItem
          });
        },
        rendered: (listener) => onProps(part, listener),
        initialFocus: api.internal.runPendingFocus,
        // In a sheet, a submenu shows in its parent's place, under its trigger.
        drillIn: parentMenu && (() => [parentMenu.popupElement(), api.triggerElement()])
      });
      return () => {
        observer.disconnect();
        unbind?.();
      };
    }
  }),
  // The full-screen element a root menu presented as a sheet sits in. The
  // adapters render it around the content, which they render only while present.
  viewport: slot({
    selects: selects(unreadBesides("presentation", "nested")),
    present: (state) => state.presentation === "sheet" && !state.nested
  }),
  item: slot({
    props: {
      id: "id",
      value: "string",
      label: "string",
      disabled: "boolean",
      destructive: "boolean",
      shortcut: "string",
      closeOnSelect: "boolean",
      onSelect: "action"
    },
    selects: selects({
      ...unreadByItems2,
      highlighted: ({ key }) => [key],
      pending: ({ key }) => [key],
      values: []
    }),
    role: "menuitem",
    focus: "roving",
    state: (state, { key, props }) => ({
      highlighted: state.highlighted === key,
      disabled: !!props.disabled,
      pending: state.pending.includes(key),
      error: state.error?.key === key ? state.error.reason : void 0
    }),
    attrs: (state, { id, key, props }) => ({
      id: `${id}-item-${idPart(key)}`,
      tabindex: "-1",
      "aria-disabled": props.disabled || state.pending.includes(key) ? "true" : void 0,
      "aria-busy": state.pending.includes(key) ? "true" : void 0,
      "data-disabled": props.disabled ? "" : void 0,
      "data-pending": state.pending.includes(key) ? "" : void 0,
      "data-destructive": props.destructive ? "" : void 0,
      "aria-keyshortcuts": props.shortcut ? ariaKeyshortcuts(props.shortcut, state.apple) : void 0
    }),
    on: {
      pointermove: (event, { api, el }) => api.internal.hoverItem(el, event)
    },
    press: ({ api, key, props }, event) => activateItem(api, key, props, event),
    bind(el, { api, key, props, id }) {
      if (dev && !props.label && !labelOf(el).trim()) {
        warn("An item has no text. Pass a label so typeahead can find it.", {
          component: "menu",
          id
        });
      }
      const current = () => api.itemProps("item", key) ?? props;
      const cleanups = [
        on(el, "click", (event) => linkClick(api, key, current, el, event)),
        api.internal.register(el, {
          key,
          kind: "item",
          label: () => current().label ?? labelOf(el),
          disabled: () => el.getAttribute("aria-disabled") === "true",
          activate: (event) => activateItem(api, key, current(), event)
        })
      ];
      return () => cleanups.forEach((cleanup) => cleanup());
    }
  }),
  group: slot({
    props: { id: "id" },
    selects: selects(unreadBesides("groupLabels")),
    role: "group",
    attrs: (state, { id, key }) => ({
      "aria-labelledby": menuGroupLabelledBy(state, id, key)
    })
  }),
  // `group` is the id of the group or the name of the radio group it labels.
  "group-label": slot({
    // Internal: passed by renderers, the group's `id` or the radio group's `name`.
    props: { group: "string" },
    selects: selects(unreadBesides()),
    attrs: (state, { id, props }) => ({
      id: `${id}-label-${idPart(props.group ?? "")}`
    }),
    bind: (el, { store, props }) => keyWhileBound(store, "groupLabels", props.group)
  }),
  separator: slot({
    selects: selects(unreadBesides()),
    role: "separator",
    attrs: () => ({ "aria-orientation": "horizontal" })
  }),
  shortcut: slot({
    selects: selects({ values: [] }),
    attrs: () => ({ "aria-hidden": "true", translate: "no" })
  })
});
var menuSlot = (definition) => definition;
var menuCheckable = /* @__PURE__ */ (() => ({
  slots: {
    "checkbox-item": menuSlot({
      props: {
        value: "string",
        label: "string",
        disabled: "boolean",
        checked: "boolean",
        defaultChecked: "boolean",
        onCheckedChange: "callback",
        closeOnSelect: "boolean"
      },
      selects: selects({
        ...unreadByItems2,
        highlighted: ({ key }) => [key],
        values: ({ props }) => [props.value]
      }),
      role: "menuitemcheckbox",
      focus: "roving",
      state: (state, { key, props, api }) => ({
        highlighted: state.highlighted === key,
        disabled: !!props.disabled,
        checked: api.checkboxValue(props)
      }),
      attrs: (state, { id, key, props, api }) => {
        const checked2 = api.checkboxValue(props);
        return {
          id: `${id}-item-${idPart(key)}`,
          tabindex: "-1",
          "aria-checked": String(checked2),
          "aria-disabled": props.disabled ? "true" : void 0,
          "data-disabled": props.disabled ? "" : void 0,
          ...checkedAttrs(checked2)
        };
      },
      on: {
        pointermove: (event, { api, el }) => api.internal.hoverItem(el, event)
      },
      press: ({ api, props }, event) => toggleCheckbox(api, props, event),
      bind(el, { api, key, props }) {
        return api.internal.register(el, {
          key,
          kind: "checkbox",
          label: () => (api.itemProps("checkbox-item", key) ?? props).label ?? labelOf(el),
          disabled: () => el.getAttribute("aria-disabled") === "true",
          activate: (event) => toggleCheckbox(
            api,
            api.itemProps("checkbox-item", key) ?? props,
            event
          )
        });
      }
    }),
    "radio-group": menuSlot({
      props: {
        name: "id",
        unnamed: "boolean",
        value: "string",
        defaultValue: "string",
        onValueChange: "callback"
      },
      selects: selects({
        ...unreadBesides("groupLabels"),
        values: ({ props }) => [`radio:${props.name}`]
      }),
      role: "group",
      state: (state, { props, api }) => ({ value: api.radioValue(props.name) }),
      attrs: (state, { id, props }) => ({
        "aria-labelledby": menuGroupLabelledBy(state, id, props.name)
      }),
      // After the group's items bind.
      bind(el, { api, props }) {
        queueMicrotask(() => api.forgetOtherPlace(props.name));
      }
    }),
    "radio-item": menuSlot({
      props: {
        // The radio group's `name`. Renderers fill it from the group around the item.
        group: { kind: "string", from: "radio-group.name" },
        value: "string",
        label: "string",
        disabled: "boolean",
        closeOnSelect: "boolean"
      },
      // Registered under its group too, since radio groups may share values.
      selects: selects({
        ...unreadByItems2,
        highlighted: ({ key, props }) => [`${props.group}:${key}`],
        values: ({ props }) => [`radio:${props.group}`]
      }),
      role: "menuitemradio",
      focus: "roving",
      state: (state, { key, props, api }) => ({
        highlighted: state.highlighted === `${props.group}:${key}`,
        disabled: !!props.disabled,
        checked: api.radioValue(props.group) === props.value
      }),
      attrs: (state, { id, key, props, api }) => {
        const checked2 = api.radioValue(props.group) === props.value;
        return {
          id: `${id}-item-${idPart(props.group ?? "")}-${idPart(key)}`,
          tabindex: "-1",
          "aria-checked": String(checked2),
          "aria-disabled": props.disabled ? "true" : void 0,
          "data-disabled": props.disabled ? "" : void 0,
          ...checkedAttrs(checked2)
        };
      },
      on: {
        pointermove: (event, { api, el }) => api.internal.hoverItem(el, event)
      },
      press: ({ api, props }, event) => selectRadio(api, props, event),
      bind(el, { api, key, props }) {
        return api.internal.register(el, {
          key: `${props.group}:${key}`,
          kind: "radio",
          label: () => (api.itemProps("radio-item", key) ?? props).label ?? labelOf(el),
          disabled: () => el.getAttribute("aria-disabled") === "true",
          activate: (event) => selectRadio(
            api,
            api.itemProps("radio-item", key) ?? props,
            event
          )
        });
      }
    }),
    // The check or dot inside a checkbox or radio item.
    "item-indicator": menuSlot({
      props: {
        id: "id",
        // Internal: passed by renderers, from the checkbox or radio item it's in.
        item: "string",
        itemKey: "string",
        group: "string",
        keepMounted: "boolean"
      },
      selects: selects({
        ...unreadBesides(),
        values: ({ props, api }) => [indicatorEntry(api, props)]
      }),
      present: (state, { props, api }) => !!props.keepMounted || indicatorState(api, props).checked,
      state: (state, { props, api }) => indicatorState(api, props),
      attrs: (state, { props, api }) => {
        const { checked: checked2, disabled } = indicatorState(api, props);
        return {
          "aria-hidden": "true",
          ...checkedAttrs(checked2),
          "data-disabled": disabled ? "" : void 0
        };
      },
      // Animates in when its item becomes checked.
      bind: (el, { api, props }) => indicatorState(api, props).checked ? animateEntering(el) : void 0
    })
  }
}))();
function indicatorEntry(api, props) {
  if (props.item === "checkbox-item") {
    return props.itemKey;
  }
  const item = api.itemProps(props.item, props.itemKey);
  return `radio:${props.group ?? item?.group}`;
}
function indicatorState(api, props) {
  const item = api.itemProps(props.item, props.itemKey);
  if (!item) {
    return { checked: false, disabled: false };
  }
  const checked2 = props.item === "checkbox-item" ? api.checkboxValue(item) : api.radioValue(props.group ?? item.group) === item.value;
  return { checked: checked2, disabled: !!item.disabled };
}
function firstItemOffset(el) {
  const style = getComputedStyle(el);
  return (parseFloat(style.paddingTop) || 0) + (parseFloat(style.borderTopWidth) || 0);
}
var taken = /* @__PURE__ */ new WeakSet();
function activateItem(api, key, props, event, selection = event ?? selectEvent()) {
  if (props.disabled || api.isPending(key)) {
    return;
  }
  if (event) {
    taken.add(event);
  }
  api.clearError(key);
  const results = [props.onSelect?.(selection)];
  const prevented2 = selection.defaultPrevented;
  if (!prevented2 && props.value !== void 0) {
    results.push(api.root().runAction(props.value, event));
  }
  const closes = !prevented2 && props.closeOnSelect !== false;
  const pending = results.filter(isPromise);
  if (pending.length) {
    api.wait(
      key,
      Promise.all(pending),
      () => closes && api.action(void 0, event)
    );
  } else if (closes) {
    api.action(void 0, event);
  }
}
function linkClick(api, key, props, el, event) {
  if (!el.matches("a[href]") || opensElsewhere(event, el)) {
    return;
  }
  const done = (last) => {
    if (last === event && event.defaultPrevented && !taken.has(event)) {
      activateItem(api, key, props(), event, selectEvent());
    }
  };
  el.ownerDocument.defaultView?.addEventListener("click", done, { once: true });
}
function toggleCheckbox(api, props, event) {
  if (props.disabled) {
    return;
  }
  if (api.setCheckbox(props, event) && props.closeOnSelect) {
    api.action(void 0, event);
  }
}
function selectRadio(api, props, event) {
  if (props.disabled) {
    return;
  }
  const group = props.group;
  const chosen = api.radioValue(group) === props.value || api.setRadio(group, props.value, event);
  if (chosen && props.closeOnSelect) {
    api.action(void 0, event);
  }
}

// node_modules/@ui-sdk/core/dist/components/select/select-keyboard.js
var HOLD_MS = 200;
var DRAG_PX = 4;
function createSelectKeyboard({
  store,
  listbox,
  selection,
  show,
  hide: hide4,
  choose,
  setValue,
  prepare,
  searchElement,
  popupKeyDown
}) {
  let pressClick = false;
  function triggerTypeahead(event) {
    const state = store.get();
    if (state.multiple || state.readOnly || isDisabled(state)) {
      return false;
    }
    const found2 = listbox.search(event.key, selection.keys()[0] ?? null);
    if (!found2) {
      return event.key !== " ";
    }
    const entry = listbox.find(found2.key) ?? found2;
    listbox.remember(entry.key, entry.label, entry.value);
    setValue(entry.value, { reason: "list-navigation", event });
    return true;
  }
  function onTriggerKeyDown(event, trigger) {
    const { open, virtualFocus, searchable, focusInList } = store.get();
    if (open) {
      if (virtualFocus && !searchable && !focusInList) {
        onListKeyDown(event, trigger);
      }
      return;
    }
    if (event.key === " " && listbox.typing()) {
      event.preventDefault();
      if (triggerTypeahead(event)) {
        return;
      }
    }
    const focus = initialHighlightFor(event.key);
    if (focus) {
      event.preventDefault();
      show({ event, by: "keyboard", focus });
      return;
    }
    const nativeButton = trigger?.tagName === "BUTTON";
    if (!nativeButton && (event.key === "Enter" || event.key === " ")) {
      event.preventDefault();
      show({ event, by: "keyboard" });
      return;
    }
    if (isTypeaheadKey(event) && event.key !== " ") {
      prepare();
      if (triggerTypeahead(event)) {
        event.preventDefault();
      }
    }
  }
  function onContentKeyDown(event) {
    if (event.target === searchElement()) {
      return onSearchKeyDown(event);
    }
    onListKeyDown(event);
  }
  function onListKeyDown(event, trigger) {
    const { highlighted } = store.get();
    if (event.altKey && event.key === "ArrowDown") {
      return;
    }
    if (event.altKey && event.key === "ArrowUp") {
      return chooseAndClose(event);
    }
    const step = selectStep(event, { field: false });
    if (step !== void 0) {
      return moveHighlight(event, step);
    }
    switch (event.key) {
      case "Tab":
        if (trigger) {
          return hide4({ reason: "focus-out", event, focus: false });
        }
        return popupKeyDown(event);
      case "Escape":
        return popupKeyDown(event);
      case "Enter":
      case " ":
        return activate(event, highlighted);
    }
    if (isTypeaheadKey(event)) {
      highlightTyped(event, highlighted);
    }
  }
  function onSearchKeyDown(event) {
    if (isComposing(event)) {
      return;
    }
    const { highlighted } = store.get();
    if (event.altKey && event.key === "ArrowUp") {
      return chooseAndClose(event);
    }
    const step = selectStep(event, { field: true });
    if (step !== void 0) {
      return moveHighlight(event, step);
    }
    switch (event.key) {
      case "Tab":
      case "Escape":
        return popupKeyDown(event);
      case "Enter":
        event.preventDefault();
        if (highlighted === null) {
          return;
        }
        if (listbox.element(highlighted)?.matches("a[href]")) {
          return listbox.element(highlighted)?.click();
        }
        return choose(highlighted, event);
    }
  }
  function moveHighlight(event, step) {
    event.preventDefault();
    listbox.move(step, event);
  }
  function chooseAndClose(event) {
    const { highlighted, multiple } = store.get();
    event.preventDefault();
    if (highlighted !== null && !multiple) {
      choose(highlighted, event);
    } else {
      hide4({ reason: "item-press", event });
    }
  }
  function activate(event, highlighted) {
    if (event.key === " " && listbox.typing()) {
      if (highlightTyped(event, highlighted)) {
        return;
      }
      listbox.resetTyping();
    }
    event.preventDefault();
    if (highlighted === null) {
      return;
    }
    const el = listbox.element(highlighted);
    if (el?.matches("a[href]")) {
      return el.click();
    }
    choose(highlighted, event);
  }
  function highlightTyped(event, highlighted) {
    const found2 = listbox.search(event.key, highlighted);
    if (!found2) {
      return false;
    }
    event.preventDefault();
    listbox.highlight(found2.key, { event });
    return true;
  }
  function pointerPress(trigger, event) {
    pressClick = true;
    const opening = !store.get().open;
    if (opening) {
      show({ event, by: "pointer" });
    } else {
      hide4({ reason: "trigger-press", event });
    }
    const start = { x: event.clientX, y: event.clientY };
    const off = on(window, "pointerup", (up) => {
      off();
      const target = up.composedPath()[0];
      if (!composedContains(trigger, target)) {
        pressClick = false;
      }
      if (!opening) {
        return;
      }
      const held3 = up.timeStamp - event.timeStamp >= HOLD_MS;
      const moved = Math.hypot(up.clientX - start.x, up.clientY - start.y) > DRAG_PX;
      if (!held3 && !moved || composedContains(trigger, target)) {
        return;
      }
      const option = composedClosest(target, '[role="option"]');
      const entry = option && listbox.entries().find((entry2) => listbox.element(entry2.key) === option);
      if (entry) {
        choose(entry.key, up);
      }
    });
  }
  return {
    onTriggerKeyDown,
    onContentKeyDown,
    pointerPress,
    // Whether the click that just happened follows a press that already opened or closed the list.
    consumePressClick() {
      const pressed = pressClick;
      pressClick = false;
      return pressed;
    }
  };
}
function selectStep(event, { field: field2 }) {
  if (event.key === "PageUp" || !field2 && event.key === "Home") {
    return "first";
  }
  if (event.key === "PageDown" || !field2 && event.key === "End") {
    return "last";
  }
  return listStep(event, { apple: isApple() });
}
function initialHighlightFor(key) {
  if (key === "ArrowDown" || key === "ArrowUp") {
    return "selected";
  }
  if (key === "Home") {
    return "first";
  }
  if (key === "End") {
    return "last";
  }
}

// node_modules/@ui-sdk/core/dist/components/select/select-api.js
var virtual = (state) => (state.searchable || state.virtualFocus) && !state.focusInList;
function initialSelectState(options) {
  const empty = () => options.multiple ? [] : null;
  return {
    open: options.defaultOpen ?? false,
    mounted: options.open ?? options.defaultOpen ?? false,
    payload: void 0,
    titled: false,
    described: false,
    modal: false,
    value: options.value !== void 0 ? options.value : options.defaultValue ?? empty(),
    initial: options.defaultValue ?? empty(),
    highlighted: null,
    trigger: null,
    prepared: false,
    listed: false,
    labeled: null,
    multiple: !!options.multiple,
    disabled: !!options.disabled,
    readOnly: !!options.readOnly,
    required: !!options.required,
    name: options.name,
    form: options.form,
    autoComplete: options.autoComplete,
    formDisabled: false,
    placeholder: options.placeholder,
    items: options.items,
    labels: 0,
    icons: 0,
    pageLocale: null,
    query: options.query ?? options.defaultQuery ?? "",
    composingFrom: null,
    searchable: false,
    focusInList: false,
    virtualFocus: !!options.virtualFocus,
    status: options.status ?? "idle",
    mounts: 0,
    settled: false,
    presentation: "popover",
    groupLabels: [],
    listing: noListing
  };
}
function syncSelectState(options) {
  return {
    multiple: !!options.multiple,
    disabled: !!options.disabled,
    readOnly: !!options.readOnly,
    required: !!options.required,
    virtualFocus: !!options.virtualFocus,
    name: options.name,
    form: options.form,
    autoComplete: options.autoComplete,
    placeholder: options.placeholder,
    items: options.items,
    status: options.status ?? "idle",
    // Like a native select's default, changing it changes what a reset returns to.
    ...options.defaultValue === void 0 ? {} : { initial: options.defaultValue },
    ...options.open === void 0 ? {} : { open: options.open },
    ...options.value === void 0 ? {} : { value: options.value },
    ...options.query === void 0 ? {} : { query: options.query }
  };
}
function selectApiBody(context) {
  const { id, store, options, element } = context;
  deriveOpen(
    context,
    ["highlighted", "prepared"],
    (open) => open ? void 0 : { highlighted: null, prepared: true }
  );
  const change = createChange(context);
  let pendingFocus = "selected";
  let alignOffset;
  let openedBy = "imperative";
  let mountsQueued = false;
  const toKey = (value) => itemKey(value, options().itemToValue);
  const triggerElement2 = () => element("trigger");
  const focusTrigger = (options2) => triggerElement2()?.focus(options2);
  const contentElement = () => popup.element() ?? element("content");
  const searchElement = () => element("input");
  const searching2 = () => virtual(store.get());
  const filterQuery = () => {
    const { searchable, mounted, query, composingFrom } = store.get();
    return searchable && mounted ? composingFrom ?? query : "";
  };
  const loadMore = createLoadMore({
    count: () => listbox.count(),
    status: () => store.get().status,
    onLoadMore: () => options().onLoadMore
  });
  let pointerX = NaN;
  let pointerY = NaN;
  const listbox = createFilteredListbox({
    store,
    focus: () => searching2() ? "virtual" : "real",
    items: () => store.get().items,
    emptyItems: () => options().emptyItems,
    // Typing on the closed trigger searches every item, so they show only while searching.
    showEmpty: () => store.get().searchable && store.get().mounted && !(store.get().composingFrom ?? store.get().query).trim(),
    toKey,
    filter: () => store.get().searchable ? options().filter ?? "contains" : void 0,
    rank: () => typeof options().filter === "function",
    query: filterQuery,
    loop: () => options().loop ?? true,
    skipDisabled: true,
    active: () => store.get().open,
    onHighlight: (key, index, event) => options().onHighlight?.(
      key === null || isSelectAll(key) ? null : listbox.valueOf(key) ?? null,
      {
        index,
        event
      }
    ),
    onLastReached: loadMore.reached,
    container: () => element("list") ?? contentElement(),
    scrollRoot: contentElement,
    // Parts that depend on the list, like the empty message and groups, update once per batch of items mounting.
    onRegister() {
      if (mountsQueued) {
        return;
      }
      mountsQueued = true;
      afterBind(() => {
        mountsQueued = false;
        store.set({ mounts: store.get().mounts + 1 });
      });
    }
  });
  const selection = createValueSelection({
    store,
    options,
    listbox,
    toKey,
    onDestroy: context.onDestroy
  });
  keepListing(store, listbox, {
    entry: (key, value) => selection.isSelected(key, value) ? "s" : "",
    selectedKeys: () => options().isItemEqualToValue ? void 0 : selection.keys(),
    inputs: () => [store.get().value]
  });
  const hooks = {};
  const kit = createPopup(context, {
    preset: selectPreset,
    rules: () => ({
      dismiss(reason, { event, focus }) {
        if (reason === "focus-out") {
          triggerElement2()?.focus({ preventScroll: true });
          return hide4({ reason, event, focus: false });
        }
        hide4({ reason, event, focus });
      },
      onOpenChange(open) {
        if (open) {
          return;
        }
        alignOffset = void 0;
        listbox.resetTyping();
        store.set({ highlighted: null });
      },
      onOpenChangeComplete(open, closed) {
        if (!closed) {
          return;
        }
        store.set({ focusInList: false });
        if (store.get().query) {
          setQuery("", closed.reason);
        }
      },
      onShow() {
        if (store.get().presentation === "sheet") {
          queueMicrotask(revealSelected);
        }
        const el = element("content");
        if (el) {
          return trackModality(
            el,
            modalityOf(openedBy),
            () => store.get().virtualFocus ? [triggerElement2()] : []
          );
        }
      },
      open(request, open) {
        const { event, by } = request;
        if (isDisabled(store.get())) {
          return;
        }
        pendingFocus = request.focus ?? "selected";
        const intoList = opensIntoList(event);
        store.set({ focusInList: intoList });
        openedBy = intoList ? "keyboard" : by ?? openerOf(event);
        open(openedBy);
      }
    })
  });
  const { control, popup } = kit.internal;
  const presentation = kit.internal.presentation;
  const { show, hide: hide4 } = control;
  function revealSelected() {
    const selected = listbox.entries().find((entry) => selection.isSelected(entry.key, entry.value));
    const el = selected && listbox.element(selected.key);
    if (el) {
      revealInList(el, contentElement());
    }
  }
  function initialFocus() {
    const list = listbox.entries().filter((entry) => !entry.pinned && !listbox.disabled(entry));
    const selected = list.find(
      (entry) => selection.isSelected(entry.key, entry.value)
    );
    const target = pendingFocus === "last" ? list.at(-1) : pendingFocus === "first" ? list[0] : selected ?? list[0];
    pendingFocus = "selected";
    if (target) {
      listbox.highlight(target.key, { focus: false });
    }
    if (searching2()) {
      return searchElement() ?? (store.get().virtualFocus ? triggerElement2() : void 0) ?? contentElement();
    }
    if (!target) {
      return contentElement();
    }
    return listbox.element(target.key) ?? contentElement();
  }
  function setQuery(query, reason, event, composing = false) {
    if (!change("query", query, { reason, event, composing })) {
      return false;
    }
    highlightFirst(event);
    return true;
  }
  function highlightFirst(event) {
    if (!store.get().open) {
      return;
    }
    const first = listbox.firstEnabled() ?? null;
    settling = true;
    try {
      if (store.get().highlighted !== first) {
        listbox.highlight(first, { focus: false, event });
      }
    } finally {
      settling = false;
    }
    placed = first;
  }
  let placed;
  let settling = false;
  let highlighted = store.get().highlighted;
  let listed = { items: store.get().items, mounts: store.get().mounts };
  store.subscribe(() => {
    const state = store.get();
    if (!state.open || state.highlighted !== highlighted && state.highlighted && !settling) {
      placed = void 0;
    }
    highlighted = state.highlighted;
    if (state.items === listed.items && state.mounts === listed.mounts) {
      return;
    }
    listed = { items: state.items, mounts: state.mounts };
    queueMicrotask(() => {
      const { open, searchable, highlighted: highlighted2 } = store.get();
      if (!open || !searchable) {
        return;
      }
      const kept = highlighted2 !== null && listbox.entries().some((entry) => entry.key === highlighted2);
      if (highlighted2 === null ? placed !== void 0 : !kept || highlighted2 === placed) {
        highlightFirst();
      }
    });
  });
  const formElement = () => {
    const root = element("root");
    if (formInternals(root)) {
      return root;
    }
    return element("form-input");
  };
  function setValue(value, {
    reason = "imperative",
    event
  } = {}) {
    const state = store.get();
    if (reason !== "reset" && (isDisabled(state) || state.readOnly)) {
      return false;
    }
    selection.stopRestoring();
    const done = change("value", value, { reason, event });
    if (done && reason !== "reset" && reason !== "restore") {
      dispatchChange(formElement());
    }
    return done;
  }
  function choose(key, event) {
    const state = store.get();
    if (isSelectAll(key)) {
      if (!isDisabled(state) && !state.readOnly) {
        hooks.choose?.(key, event);
      }
      return;
    }
    const entry = listbox.find(key);
    if (!entry || listbox.disabled(entry) || isDisabled(state) || state.readOnly) {
      return;
    }
    listbox.remember(key, entry.label, entry.value);
    if (state.multiple) {
      setValue(selection.toggled(key, entry.value), {
        reason: "item-press",
        event
      });
      return;
    }
    setValue(entry.value, { reason: "item-press", event });
    hide4({ reason: "item-press", event });
  }
  function prepare() {
    if (!store.get().prepared) {
      store.set({ prepared: true });
    }
  }
  const keyboard = createSelectKeyboard({
    store,
    listbox,
    selection,
    show,
    hide: hide4,
    choose,
    setValue,
    prepare,
    searchElement,
    popupKeyDown: (event) => popup.keydown(event)
  });
  announceResults({
    store,
    query: filterQuery,
    count: () => listbox.count(),
    loading: () => store.get().status === "loading",
    shown: () => store.get().open && store.get().searchable,
    silent: () => elements(context, "status").length > 0,
    empty: () => elements(context, "empty").length > 0,
    announcement: () => options().announcement
  });
  function alignedAnchor(content) {
    const trigger = triggerElement2();
    if (!trigger || popup.opener() === "touch") {
      return null;
    }
    const selected = listbox.entries().find((entry) => selection.isSelected(entry.key, entry.value));
    const item = selected && listbox.element(selected.key);
    if (!item) {
      return null;
    }
    const triggerRect = trigger.getBoundingClientRect();
    const contentRect = content.getBoundingClientRect();
    const itemRect = item.getBoundingClientRect();
    alignOffset ?? (alignOffset = itemRect.top - contentRect.top + itemRect.height / 2);
    const top = triggerRect.top + triggerRect.height / 2 - alignOffset;
    const view = content.ownerDocument.documentElement;
    if (top < 8 || top + contentRect.height > view.clientHeight - 8) {
      return null;
    }
    return {
      getBoundingClientRect: () => ({
        x: triggerRect.x,
        y: top,
        width: triggerRect.width,
        height: 0
      })
    };
  }
  const hasValueIcon = () => context.props("value-icon") !== void 0;
  const needsList = () => store.get().items || options().itemToLabel ? hasValueIcon() && selection.keys().length > 0 : selection.needsItems(hasValueIcon());
  let previousValue = store.get().value;
  store.subscribe(() => {
    const { value, prepared: prepared2 } = store.get();
    if (value === previousValue) {
      return;
    }
    previousValue = value;
    if (!prepared2 && needsList()) {
      store.set({ prepared: true });
    }
  });
  const api = {
    id,
    ...kit,
    getValue: () => store.get().value,
    setValue: (value, { reason, event } = {}) => setValue(value, { reason, event }),
    clear: ({
      reason,
      event
    } = {}) => setValue(selection.empty(), { reason, event }),
    getQuery: () => store.get().query,
    setQuery: (query, {
      reason = "imperative",
      event
    } = {}) => setQuery(query, reason, event),
    focus: () => focusTrigger(),
    // Internal. Used by slots and adapters.
    internal: {
      focusTrigger,
      options,
      listbox,
      selection,
      hooks,
      store,
      // The icons of items, once an item icon part registers them.
      get icons() {
        return hooks.icons;
      },
      changeValue: setValue,
      popup,
      presentation,
      show,
      hide: hide4,
      choose,
      // Whether a value icon rendered, which copies the selected item's icon.
      hasValueIcon,
      needsList,
      prepare,
      initialFocus,
      loadMore,
      searchElement,
      filterQuery,
      matchQuery: filterQuery,
      matchMode: () => matchMode(options().filter ?? "contains"),
      typed: (event) => setQuery(
        event.target.value,
        "input-change",
        event,
        composingInput(store, event, filterQuery)
      ),
      onCompositionEnd: (event) => {
        const text = event.target.value;
        if (text === store.get().query) {
          endComposition(context, store, "query", text, event);
          highlightFirst(event);
        } else {
          setQuery(text, "input-change", event);
        }
      },
      // The pointer highlights what it moves onto, focusing it unless focus stays in the search field.
      hover(key, event) {
        const { open, highlighted: highlighted2 } = store.get();
        if (event.pointerType === "touch") {
          return;
        }
        const moved = pointerX !== event.clientX || pointerY !== event.clientY;
        pointerX = event.clientX;
        pointerY = event.clientY;
        if (!open || listbox.isItemDisabled(key) || !moved && highlighted2 !== null) {
          return;
        }
        const el = listbox.element(key);
        const focused = searching2() || el?.ownerDocument.activeElement === el;
        if (highlighted2 !== key || !focused) {
          listbox.highlight(key, { event });
        }
      },
      // Whether no item matches. Composed items register once the content binds.
      isEmpty: (state) => (!!state.items || state.settled) && listbox.count() === 0,
      itemCount: () => listbox.count(),
      // The id aria-activedescendant points at while focus stays in the search field or on the trigger.
      activeDescendant(state) {
        const { highlighted: highlighted2 } = state;
        if (!state.open || state.focusInList || highlighted2 === null) {
          return void 0;
        }
        if (!listbox.element(highlighted2)?.isConnected) {
          return void 0;
        }
        return optionId(id, highlighted2);
      },
      alignedAnchor,
      triggerElement: triggerElement2,
      controlElement: triggerElement2,
      formElement,
      onContentKeyDown: keyboard.onContentKeyDown,
      onTriggerKeyDown: keyboard.onTriggerKeyDown,
      pointerPress: keyboard.pointerPress,
      consumePressClick: keyboard.consumePressClick,
      keyOf: toKey,
      isSelected: selection.isSelected,
      labels: selection.labels,
      queueLabels: selection.queueLabels,
      // Before the items mount, like on the server, the adapter finds the value's labels among its children.
      learnLabels: selection.learn,
      serialized: selection.keys,
      arrowElement: () => element("arrow"),
      scrollElement: () => element("list") ?? contentElement(),
      // The props an item last rendered with, read live by its registration.
      itemProps: (key) => context.props("item", key),
      contentProps: (key) => kit.internal.contentProps(key),
      // Web components read `default-value` as keys when items come later. Once
      // they arrive, a value that still names them takes their values, with no
      // change: it's still the default.
      adoptValue: (value) => store.set({ value }),
      reset() {
        if (keepsValueOnReset(options().value, options().defaultValue)) {
          return;
        }
        setValue(store.get().initial, { reason: "reset" });
      },
      setFormDisabled(formDisabled) {
        store.set({ formDisabled });
      },
      // Picks the item a browser's autofill wrote, by its value or its label.
      autofill(text) {
        const lower = text.toLowerCase();
        const entry = listbox.entries().find(
          (entry2) => entry2.key.toLowerCase() === lower || entry2.label.toLowerCase() === lower
        );
        if (entry && !store.get().multiple) {
          setValue(entry.value, { reason: "item-press" });
        }
      },
      // The browser restores a disabled or read-only control too, as a native one.
      restore(saved) {
        selection.restore(
          saved,
          (value) => change("value", value, { reason: "restore" })
        );
      }
    }
  };
  return api;
}
var selectApi = selectApiBody;

// node_modules/@ui-sdk/core/dist/components/select/select-scroll-arrow.js
var speed = 0.5;
function bindScrollArrow(el, by, scroller) {
  const win = el.ownerDocument.defaultView;
  let frame = 0;
  let last = 0;
  const stop = () => {
    win.cancelAnimationFrame(frame);
    frame = 0;
  };
  const update = () => {
    const room = by < 0 ? scroller.scrollTop : scroller.scrollHeight - scroller.clientHeight - scroller.scrollTop;
    const hidden3 = room < 1;
    if (el.hidden !== hidden3) {
      el.hidden = hidden3;
    }
    if (hidden3) {
      stop();
    }
  };
  const step = (time2) => {
    scroller.scrollTop += by * speed * (last ? time2 - last : 16);
    last = time2;
    frame = win.requestAnimationFrame(step);
  };
  const start = (event) => {
    if (event.pointerType !== "touch" && !frame) {
      last = 0;
      frame = win.requestAnimationFrame(step);
    }
  };
  update();
  const resized = typeof ResizeObserver === "undefined" ? void 0 : new ResizeObserver(update);
  resized?.observe(scroller);
  const changed = new MutationObserver(update);
  changed.observe(scroller, {
    childList: true,
    subtree: true,
    attributeFilter: ["hidden"]
  });
  scroller.addEventListener("scroll", update, { passive: true });
  el.addEventListener("pointerenter", start);
  el.addEventListener("pointerleave", stop);
  return () => {
    stop();
    resized?.disconnect();
    changed.disconnect();
    scroller.removeEventListener("scroll", update);
    el.removeEventListener("pointerenter", start);
    el.removeEventListener("pointerleave", stop);
  };
}
function scrollArrowPart(by) {
  return {
    attrs: () => ({ "aria-hidden": "true" }),
    // The list may bind after an arrow placed before it.
    bind(el, { api }) {
      let stop;
      let bound = true;
      queueMicrotask(() => {
        const scroller = api.internal.scrollElement();
        if (bound && scroller) {
          stop = bindScrollArrow(el, by, scroller);
        }
      });
      return () => {
        bound = false;
        stop?.();
      };
    }
  };
}

// node_modules/@ui-sdk/core/dist/components/select/select-parts.js
var hasValue = (state) => listOf(state.value).length > 0;
function triggerState(state, props) {
  return {
    open: state.open,
    disabled: isDisabled(state) || !!props.disabled,
    readOnly: state.readOnly,
    required: state.required,
    placeholder: !hasValue(state)
  };
}
function itemState2(state, key, props, api) {
  return {
    highlighted: state.highlighted === key,
    selected: api.internal.selection.isSelected(key, props.value),
    disabled: !!props.disabled
  };
}
function contentState2(state, { api }) {
  return {
    open: state.open,
    presentation: state.presentation,
    multiple: state.multiple,
    items: api.internal.listbox.visibleData()?.list ?? noItems,
    status: state.status
  };
}
function listName2(state, id, api) {
  if (state.labeled) {
    return { "aria-labelledby": `${id}-label` };
  }
  const trigger = state.open && state.labeled === false ? api.internal.triggerElement() : void 0;
  const name = trigger && accessibleName(trigger) || void 0;
  return {
    "aria-labelledby": name ? void 0 : `${id}-trigger`,
    "aria-label": name
  };
}
var unreadByItems3 = {
  open: [],
  mounted: [],
  value: [],
  initial: [],
  trigger: [],
  prepared: [],
  listed: [],
  labeled: [],
  multiple: [],
  disabled: [],
  readOnly: [],
  required: [],
  name: [],
  form: [],
  autoComplete: [],
  formDisabled: [],
  placeholder: [],
  items: [],
  labels: [],
  icons: [],
  pageLocale: [],
  query: [],
  composingFrom: [],
  searchable: [],
  focusInList: [],
  virtualFocus: [],
  status: [],
  mounts: [],
  settled: [],
  presentation: [],
  groupLabels: [],
  payload: [],
  titled: [],
  named: [],
  described: [],
  modal: []
};
var searching = (state) => state.searchable && !state.focusInList;
var selectSlots = (slot) => ({
  root: slot(rootPart({ focusOnSelfClick: true })),
  label: slot({
    attrs: (state, { id }) => ({ id: `${id}-label`, ...formAttrs(state) }),
    // Pressing the label focuses the trigger without opening the list, like a native select's label.
    press: ({ api }) => api.focus(),
    bind: (el, { store }) => flagWhileBound(store, "labeled")
  }),
  trigger: slot({
    role: "combobox",
    focus: "native",
    // With `virtualFocus`, the open list's keys too, since focus stays here.
    keys: (state) => state.virtualFocus ? [...listStepKeys, "Home", "End", "Enter", " ", "Tab", "typeahead"] : ["ArrowDown", "ArrowUp", "Home", "End", "Enter", " ", "typeahead"],
    props: {
      disabled: "boolean",
      // Internal: passed by renderers. Select has no `field` slot, so no element attribute either.
      named: { kind: "boolean", from: "field" }
    },
    state: (state, { props }) => triggerState(state, props),
    attrs: (state, { id, props }) => {
      const { disabled, placeholder } = triggerState(state, props);
      return {
        id: `${id}-trigger`,
        type: "button",
        "aria-haspopup": "listbox",
        "aria-expanded": String(state.open),
        "aria-controls": state.mounted ? `${id}-${state.listed ? "list" : "content"}` : void 0,
        // Until a SelectLabel is known to be missing, it names the trigger, unless something else does.
        "aria-labelledby": state.labeled || state.labeled === null && !props.named ? `${id}-label` : void 0,
        "aria-readonly": state.readOnly ? "true" : void 0,
        "aria-required": state.required ? "true" : void 0,
        disabled: disabled ? "" : void 0,
        "data-placeholder": placeholder ? "" : void 0,
        ...openAttrs(state.open),
        ...formAttrs(state),
        "data-disabled": disabled ? "" : void 0
      };
    },
    // Settling that there's no label drops the reference without rendering the trigger again.
    direct: direct(["aria-labelledby"]),
    live: live((state, { api }) => ({
      "aria-activedescendant": state.virtualFocus && !state.searchable ? api.internal.activeDescendant(state) : void 0
    })),
    on: {
      keydown: (event, { api, el }) => api.internal.onTriggerKeyDown(event, el),
      pointerdown(event, { api, el, props, store }) {
        if (event.button !== 0 || event.pointerType === "touch" || props.disabled) {
          return;
        }
        if (isDisabled(store.get())) {
          return;
        }
        api.internal.pointerPress(el, event);
      },
      pointerenter: (event, { api }) => api.internal.prepare(),
      focusin: (event, { api }) => api.internal.prepare()
    },
    press({ api, props, store }, event) {
      if (props.disabled || api.internal.consumePressClick()) {
        return;
      }
      if (store.get().open) {
        api.internal.hide({ reason: "trigger-press", event });
      } else {
        api.internal.show({ event, reason: "trigger-press" });
      }
    },
    bind(el, { api, id, store }) {
      settleFlag(store, "labeled");
      bindPageLocale(el, (pageLocale2) => store.set({ pageLocale: pageLocale2 }));
      queueMicrotask(() => api.internal.needsList() && api.internal.prepare());
      if (dev) {
        warnIfUnnamed(
          el,
          "The trigger has no accessible name. Add a SelectLabel, a Field label or an aria-label.",
          { component: "select", id },
          () => !!store.get().labeled
        );
      }
    }
  }),
  value: slot({
    // `text` is internal: passed by renderers.
    props: {
      placeholder: "string",
      maxLabels: "number",
      getMoreLabel: "value",
      text: "boolean"
    },
    state: (state, { api, props }) => {
      const labels3 = api.internal.selection.labels();
      return {
        value: state.value,
        label: formatLabels(labels3, props, localeOf(state)),
        labels: labels3,
        placeholder: labels3.length === 0
      };
    },
    attrs: (state, { id }) => ({
      id: `${id}-value`,
      "data-placeholder": hasValue(state) ? void 0 : ""
    }),
    bind(el, { api, store, props }) {
      if (!props.text) {
        return;
      }
      const write = () => {
        const labels3 = api.internal.selection.labels();
        const text = labels3.length ? formatLabels(labels3, props, localeOf(store.get())) : props.placeholder ?? store.get().placeholder ?? "";
        if (el.textContent !== text) {
          el.textContent = text;
        }
      };
      write();
      return store.subscribe(write);
    }
  }),
  content: slot({
    props: {
      side: "string",
      align: "string",
      sideOffset: "number",
      alignOffset: "number",
      collisionPadding: "number",
      arrowPadding: "number",
      container: "value",
      anchor: "string",
      alignItemWithTrigger: "boolean",
      keepMounted: "boolean"
    },
    connect: registerPopupElement,
    state: contentState2,
    present: (state, { props }) => state.mounted || !!props.keepMounted || state.prepared,
    role: (state) => state.listed ? void 0 : "listbox",
    roles: ["listbox"],
    // The search field keeps Home, End, Space and typed text for its own editing.
    keys: (state) => searching(state) ? [...listStepKeys, "Enter", "Tab"] : [...listStepKeys, "Home", "End", "Enter", " ", "Tab", "typeahead"],
    attrs: (state, { id, api }) => ({
      ...popupContentAttrs(state, id),
      "aria-multiselectable": !state.listed && state.multiple ? "true" : void 0,
      ...state.listed ? void 0 : listName2(state, id, api),
      "aria-busy": !state.listed && state.status === "loading" ? "true" : void 0,
      "data-presentation": state.presentation
    }),
    on: {
      keydown(event, { api, el }) {
        if (ownsEvent(el, event)) {
          api.internal.onContentKeyDown(event);
        }
      }
    },
    bind(el, part) {
      const { internal } = part.api;
      return bindListContent(el, part.key, part.store, internal, {
        part,
        anchor: internal.triggerElement,
        // The selected item over the trigger, when the content asks and it fits.
        aligned: () => !!internal.contentProps(part.key).alignItemWithTrigger && internal.alignedAnchor(el)
      });
    }
  }),
  // The full-screen element a list presented as a sheet sits in. The
  // adapters render it around the content, which they render only while present.
  viewport: slot({ present: (state) => state.presentation === "sheet" }),
  list: slot({
    role: "listbox",
    keys: { none: "The content around it handles them." },
    state: contentState2,
    attrs: (state, { id, api }) => ({
      id: `${id}-list`,
      "aria-multiselectable": state.multiple ? "true" : void 0,
      ...listName2(state, id, api),
      "aria-busy": state.status === "loading" ? "true" : void 0
    }),
    bind: (el, { store }) => flagWhileBound(store, "listed")
  }),
  // A search field inside the list: a combobox that filters it while focus
  // stays in it, as the APG's select-only combobox with a search box asks. The
  // trigger stays the select's button, holding one value.
  input: slot({
    role: "combobox",
    focus: "native",
    keys: {
      none: "The content around it handles them as they bubble from the field."
    },
    state: (state) => ({ open: state.open, disabled: isDisabled(state) }),
    attrs: (state, { id }) => ({
      id: `${id}-input`,
      type: "text",
      value: state.query,
      autocomplete: "off",
      autocapitalize: "none",
      spellcheck: "false",
      "aria-autocomplete": "list",
      "aria-expanded": String(state.open),
      "aria-controls": `${id}-list`,
      disabled: isDisabled(state) ? "" : void 0
    }),
    live: live((state, { api }) => ({
      "aria-activedescendant": api.internal.activeDescendant(state)
    })),
    on: {
      input: (event, { api }) => api.internal.typed(event),
      // Browsers differ on whether an `input` follows the end of a composition.
      compositionend: (event, { api }) => api.internal.onCompositionEnd(event)
    },
    bind(el, { api, id, store }) {
      store.set({ searchable: true });
      const input2 = el;
      let typing = false;
      const write = () => {
        if (!typing && input2.value !== store.get().query) {
          input2.value = store.get().query;
        }
      };
      const onInput = () => {
        typing = true;
        setTimeout(() => {
          typing = false;
        });
      };
      input2.addEventListener("input", onInput, { capture: true });
      write();
      if (dev) {
        warnIfUnnamed(
          el,
          "The search field has no accessible name. Add an aria-label.",
          {
            component: "select",
            id
          }
        );
      }
      const unsubscribe = store.subscribe(write);
      return () => {
        unsubscribe();
        input2.removeEventListener("input", onInput, { capture: true });
        queueMicrotask(
          () => !api.internal.searchElement() && store.set({ searchable: false })
        );
      };
    }
  }),
  item: slot({
    role: "option",
    focus: (state) => virtual(state) ? "active-descendant" : "roving",
    props: {
      label: "string",
      disabled: "boolean",
      index: "number",
      value: "key",
      // Internal: passed by renderers, from the group it's inside.
      group: { kind: "string", from: "group.id" }
    },
    selects: selects({
      highlighted: ({ key }) => [key],
      listing: ({ key }) => [key],
      ...unreadByItems3
    }),
    state: (state, { key, props, api }) => itemState2(state, key, props, api),
    attrs: (state, { id, key, props, api }) => {
      const { selected, disabled } = itemState2(state, key, props, api);
      return {
        id: `${id}-option-${idPart(key)}`,
        tabindex: "-1",
        "aria-selected": String(selected),
        "aria-disabled": disabled ? "true" : void 0,
        ...positionAttrs(props.index, api.internal.listbox),
        hidden: api.internal.listbox.matches(key, props) ? void 0 : "",
        "data-selected": selected ? "" : void 0,
        "data-disabled": disabled ? "" : void 0
      };
    },
    // Typing hides options without rendering them.
    direct: direct(["hidden"]),
    live: live((state, { key }) => ({
      "data-highlighted": state.highlighted === key ? "" : void 0
    })),
    on: {
      pointermove: (event, { api, key }) => api.internal.hover(key, event),
      // Presses keep focus in the search field or on the trigger.
      pointerdown: (event, context) => virtual(context.store.get()) && holdFocus(event, context),
      mousedown: (event, context) => virtual(context.store.get()) && holdFocus(event, context)
    },
    press: ({ api, key }, event) => api.internal.choose(key, event),
    bind(el, context) {
      return bindItem(el, context);
    }
  }),
  // The item's text, with what the search matched in `<mark>`.
  "item-text": slot(
    itemTextPart()
  ),
  "item-indicator": slot(
    itemIndicatorPart()
  ),
  group: slot(optionGroupPart()),
  "group-label": slot(groupLabelPart()),
  separator: slot(optionSeparatorPart()),
  empty: slot(emptyPart()),
  status: slot(statusPart()),
  clear: slot({
    props: { keepMounted: "boolean" },
    present: (state, { props }) => !!props.keepMounted || hasValue(state) && !isLocked(state),
    state: (state) => ({ disabled: isLocked(state) }),
    attrs: (state) => ({
      type: "button",
      disabled: isDisabled(state) ? "" : void 0,
      "data-disabled": isLocked(state) ? "" : void 0
    }),
    press({ api }) {
      api.internal.focusTrigger({ preventScroll: true });
      api.clear({ reason: "clear-press" });
    }
  }),
  arrow: slot(arrowPart()),
  "scroll-up-arrow": slot(scrollArrowPart(-1)),
  "scroll-down-arrow": slot(scrollArrowPart(1)),
  "form-input": slot(hiddenInputPart("form-input")),
  "value-input": slot(valueInputPart())
});

// node_modules/@ui-sdk/core/dist/components/field/field-outside.js
var fieldOutsideState = {
  disabled: false,
  required: false,
  focused: false,
  invalid: false,
  valid: false,
  message: ""
};
var fieldOutsideAttrs = (slot) => ({
  "data-slot": `field-${slot}`
});
var fieldOutsideErrorShown = (props) => props.match === true;
var labelWait = 1e3;
var checked = /* @__PURE__ */ new WeakSet();
var labels = (el) => el instanceof HTMLLabelElement ? !!el.control || el.htmlFor !== "" : false;
var quote = (el) => {
  const text = (el.textContent ?? "").replace(/\s+/g, " ").trim();
  return text.length > 40 ? `${text.slice(0, 40)}…` : text;
};
function watchLabel(el, fix) {
  const observer = new MutationObserver(() => {
    if (labels(el)) {
      done();
    }
  });
  observer.observe(el, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ["for"]
  });
  let timer;
  const done = () => {
    observer.disconnect();
    clearTimeout(timer);
  };
  let waits = 0;
  const wait2 = () => {
    timer = setTimeout(() => {
      if (labels(el)) {
        return done();
      }
      if (!el.isConnected) {
        return ++waits < 10 ? wait2() : done();
      }
      done();
      warn(
        `A FieldLabel outside a Field labels nothing ("${quote(el)}"). ${fix}`,
        { component: "field" }
      );
    }, labelWait);
  };
  wait2();
}
function checkFieldOutside(el, slot, fix = "Put the control inside it, or point its `for` at the control.") {
  if (!dev || !el || checked.has(el) || typeof MutationObserver === "undefined") {
    return;
  }
  checked.add(el);
  if (slot === "control") {
    return checkName(el, "A FieldControl outside a Field", {
      component: "field"
    });
  }
  if (slot === "label" && !labels(el)) {
    watchLabel(el, fix);
  }
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/primitive.js
function definePrimitive(definition) {
  const slots = definition.slots((slot) => slot);
  const keyed = Object.values(slots).some(
    (slot) => Object.values(
      slot.props ?? {}
    ).some((spec) => (typeof spec === "object" ? spec.kind : spec) === "key")
  );
  const name = definition.name;
  const label = definition.label ?? name;
  const slotNames = {};
  for (const slot in slots) {
    slotNames[slot] = slot === "root" ? name : `${name}-${slot}`;
  }
  if (dev) {
    checkRoles(slots, { component: label });
  }
  const make = (initialOptions2) => {
    let options = initialOptions2;
    const id = initialOptions2.id;
    const base = definition.state(options);
    const initialSynced = definition.sync?.(options);
    const initial = initialSynced ? { ...base, ...initialSynced } : base;
    const store = createStore(initial, definition.live ?? noLive);
    let destroys;
    let optionsListeners;
    const from = dev ? { component: label, id } : void 0;
    const controlled2 = dev ? (definition.controlled ?? ["open", "value", "checked"]).filter(
      (key) => key in store.get()
    ) : noControlled;
    const paired = dev && definition.options && "form" in definition.options ? controlled2.filter((key) => key === "value" || key === "checked") : noControlled;
    if (dev) {
      checkControlled(from, controlled2, options, paired);
    }
    const baseSlots = dev ? warnMissing(slots, from) : slots;
    let used;
    function use(feature) {
      if (used?.has(feature)) {
        return;
      }
      if (!used) {
        used = /* @__PURE__ */ new Set();
        owner.slots = Object.create(baseSlots);
      }
      used.add(feature);
      Object.assign(owner.slots, feature.slots);
      wake();
      feature.extend?.(api);
    }
    const owner = {
      name,
      label,
      slots: baseSlots,
      slotNames,
      parts: /* @__PURE__ */ new Map(),
      keyed: /* @__PURE__ */ new Map(),
      rank: 0
    };
    const { parts: parts3 } = owner;
    function keyOf(props = {}) {
      return props.id ?? (props.value == null ? "" : String(props.value));
    }
    let viewedParts;
    function part(slot, props = {}, rendering = false) {
      const key = keyOf(props);
      const entry = owner.keyed.get(slot);
      let found2 = entry instanceof Map ? entry.get(key) : entry?.key === key ? entry : void 0;
      if (!found2) {
        const mapKey = `${slot}:${key}`;
        found2 = owner.sleeping ? new AsleepPart(slot, key, mapKey, id, store, props, owner) : {
          slot,
          key,
          mapKey,
          id,
          api,
          store,
          props,
          el: void 0,
          owner,
          leases: 0
        };
        enlist(found2);
        if (rendering) {
          provisional(found2);
        }
      } else if (rendering) {
        return found2;
      }
      found2.props = props;
      propsRendered(found2);
      return found2;
    }
    function element(slot, key) {
      if (key === void 0) {
        for (const part2 of ordered(owner).values()) {
          if (part2.slot === slot && part2.el?.isConnected) {
            return part2.el;
          }
        }
        return;
      }
      const el = parts3.get(`${slot}:${key}`)?.el;
      return el?.isConnected ? el : void 0;
    }
    const context = {
      id,
      label,
      store,
      options: () => options,
      onOptions: (listener) => {
        ;
        (optionsListeners ?? (optionsListeners = [])).push(listener);
      },
      onDestroy: (cleanup) => {
        ;
        (destroys ?? (destroys = [])).push(cleanup);
      },
      parts: () => ordered(owner).values(),
      element,
      props: (slot, key = "") => {
        const shown = viewedParts?.[slot];
        return shown && keyOf(shown) === key ? shown : parts3.get(`${slot}:${key}`)?.props;
      }
    };
    let api = void 0;
    function build() {
      api = definition.api(context);
      if (keyed) {
        const internal = api.internal ?? (api.internal = {});
        internal.keyOf ?? (internal.keyOf = (value) => itemKey(value));
      }
      owner.api = api;
      connectController(context, api);
      if (dev) {
        for (const action of definition.agent?.actions ?? []) {
          if (typeof api[action] !== "function") {
            warn(
              `lists \`${action}\` in \`agent.actions\`, but its api has no such method.`,
              from
            );
          }
        }
      }
    }
    let waking = false;
    function wake() {
      const { sleeping } = owner;
      if (!sleeping || waking) {
        return;
      }
      waking = true;
      extendLifecycle(instance, build);
      owner.sleeping = void 0;
      for (const bind2 of [...sleeping.binds]) {
        bind2();
      }
    }
    if (definition.asleep?.(options)) {
      owner.sleeping = { wake, binds: /* @__PURE__ */ new Set() };
    } else {
      build();
    }
    let handing2 = false;
    let following2 = false;
    let destroyed = false;
    const syncFrom = (options2, state) => withDerived(store, options2, definition.sync?.(options2), state);
    const instance = {
      // Type-only. Lets adapters read slot props, state and api types.
      types: void 0,
      name,
      id,
      get: store.get,
      subscribe: store.subscribe,
      get api() {
        wake();
        return api;
      },
      part,
      use,
      // The state `next` would make, or undefined when it makes none new, so
      // a framework can render a controlled value before it commits it.
      preview(next) {
        const synced = syncFrom({ ...next, id }, store.get());
        const current = store.get();
        for (const key in synced) {
          if (!sameValue(current[key], synced[key])) {
            return { ...current, ...synced };
          }
        }
      },
      get derives() {
        return derives(store);
      },
      // Runs `read` with `get()` returning `state`, and the api reading the
      // parts in `around` with the props given there, so a framework that
      // renders a preview reads the api, like a list's items or a radio
      // group's value, from it too.
      view(state, read, around) {
        const outer = viewedParts;
        viewedParts = around;
        try {
          return store.view(state, read);
        } finally {
          viewedParts = outer;
        }
      },
      setOptions(next) {
        const held3 = heldState(store);
        const arriving = next.id === id ? next : { ...next, id };
        const shown = dev && following2 ? syncFrom(arriving, held3) : void 0;
        options = arriving;
        if (dev) {
          checkControlled(from, controlled2, options, paired);
        }
        if (owner.sleeping && !definition.asleep(options)) {
          wake();
        }
        const synced = syncFrom(options, held3);
        if (dev && shown) {
          const torn = tornKeys(shown, synced, held3);
          if (torn.length) {
            emit({ type: "relay", ...from, keys: torn });
          }
        }
        let source;
        handing2 = true;
        try {
          if (optionsListeners) {
            for (const listener of optionsListeners) {
              source = listener(options, synced) ?? source;
            }
          }
          const landing = heldState(store) === held3 ? synced : syncFrom(options, heldState(store));
          if (landing) {
            withSource(source, () => store.set(landing, true));
          }
        } finally {
          handing2 = false;
        }
      },
      // The state a new instance with `next` would start at. The web adapter
      // reads a form reset's defaults from it when properties set before
      // connecting started an element elsewhere.
      startState: (next) => definition.state({ ...next, id }),
      // Reads the keys `sync` makes from `current`, a framework's props, from
      // now on: state has them the moment the props change, before
      // `setOptions` hands them over from an effect, and parts the framework
      // renders read them through it rather than hear the store. Pass the same
      // object while the props stay the same. Returns a read of what `sync`
      // makes of them. Given the options an earlier read had as `before`, it
      // reads what those make of the same state, so a framework tells what
      // the props changed from what state did.
      follow(current) {
        following2 = true;
        let last;
        let synced;
        const read = (state = heldState(store), before) => {
          if (before) {
            return syncFrom({ ...before, id }, state);
          }
          if (destroyed) {
            return synced;
          }
          const options2 = current();
          if (last?.options !== options2 || last.state !== state) {
            last = { options: options2, state };
            synced = syncFrom({ ...options2, id }, state);
          }
          return synced;
        };
        store.follow(read);
        if (dev) {
          store.subscribe((_, delivered, keys) => {
            if (handing2 && !delivered && !isMeasuring()) {
              emit({ type: "relay", ...from, keys: [...keys] });
            }
          });
        }
        return read;
      },
      // The instance left the page. Stops what it started outside itself for
      // good, then runs its `onDestroy` callbacks, which settle what waits on
      // it, like a popup's pending `open()`. Adapters call it once the
      // component unmounts, and a second call does nothing.
      destroy() {
        if (destroyed) {
          return;
        }
        destroyed = true;
        discard(instance);
        if (destroys) {
          whileDestroying(() => {
            for (let index = 0; index < destroys.length; index++) {
              destroys[index]();
            }
          });
        }
        if (dev) {
          emit({ type: "instance", action: "destroy", ...from, controlled: controlled2 });
        }
      }
    };
    standFor(instance, store);
    watchWhileKept(instance, parts3, definition, context.options);
    if (dev) {
      emit({ type: "instance", action: "create", ...from, controlled: controlled2 });
    }
    return instance;
  };
  const create = (initialOptions2) => withLifecycle(() => make(initialOptions2));
  Object.defineProperty(create, "name", { value: name });
  return Object.assign(create, {
    options: definition.options,
    slots
  });
}
function tornKeys(shown, landed, held3) {
  const before = shown;
  const after = landed ?? {};
  const base = held3;
  const keys = /* @__PURE__ */ new Set([...Object.keys(before), ...Object.keys(after)]);
  return [...keys].filter(
    (key) => !sameValue(
      key in before ? before[key] : base[key],
      key in after ? after[key] : base[key]
    )
  );
}
var noLive = [];
var noControlled = [];
var schemas = /* @__PURE__ */ new WeakMap();
function schemaOf(primitive) {
  let schema = schemas.get(primitive);
  if (!schema) {
    const { options, slots = {} } = primitive;
    schema = {
      options: { debug: "boolean", ...options },
      slots: Object.fromEntries(
        Object.entries(slots).map(([slot, def]) => [
          slot,
          def.props ?? {}
        ])
      )
    };
    schemas.set(primitive, schema);
  }
  return schema;
}
var renderVersion = (instance) => renders(instance);

// node_modules/@ui-sdk/react/dist/shortcuts.js
var React7 = __toESM(require_react(), 1);
function useShortcut(keys, handler, options = {}) {
  const latest = React7.useRef({ handler, options });
  React7.useLayoutEffect(() => {
    latest.current = { handler, options };
  });
  const { scope, allowInInput, repeat, description } = options;
  const conditional2 = !!options.when;
  const layered = !!options.layer;
  React7.useEffect(() => {
    if (!keys) {
      return;
    }
    return shortcuts.register(keys, (event) => latest.current.handler(event), {
      scope,
      allowInInput,
      repeat,
      description,
      when: conditional2 ? () => latest.current.options.when?.() ?? true : void 0,
      layer: layered ? () => {
        const layer = latest.current.options.layer;
        if (!layer) {
          return null;
        }
        if (typeof layer === "function") {
          return layer();
        }
        return "current" in layer ? layer.current : layer;
      } : void 0
    });
  }, [keys, scope, allowInInput, repeat, description, layered, conditional2]);
}
function useShortcutHint(keys) {
  const [apple2, setApple] = React7.useState(initialApple);
  React7.useEffect(() => setApple(isApple()), []);
  return {
    text: formatShortcut(keys, apple2),
    ariaKeyshortcuts: ariaKeyshortcuts(keys, apple2)
  };
}

// src/desktop/atalhos.ts
var React8 = __toESM(require_react(), 1);
var ATALHOS = {
  incluir: "alt+i",
  // A busca rápida da lista; com Ctrl, a linha de filtro embaixo dos títulos (ADR 0059).
  filtro: "f3",
  linhaDeFiltro: "ctrl+f3",
  atualizar: "alt+f5",
  gravar: "mod+s",
  // O próximo passo do documento (Gerar pedido, Liberar para expedição), como no modelo F.
  proximoPasso: "f9",
  // Alt sozinho abre o menu do Chrome. O par com Shift fica na página.
  csv: "alt+shift+c",
  pdf: "alt+shift+p"
};
function responde(lugar) {
  if (!lugar.raiz) return true;
  const raiz = lugar.raiz.current;
  if (!raiz || raiz.getClientRects().length === 0) return false;
  return lugar.camada !== void 0 || raiz.querySelector("[role='dialog']") === null;
}
var LugarDosAtalhos = React8.createContext({});
var LugarDosAtalhosProvider = LugarDosAtalhos.Provider;
function useLugarDosAtalhos() {
  return React8.useContext(LugarDosAtalhos);
}
function useAtalho(teclas, aoApertar, descricao) {
  const lugar = useLugarDosAtalhos();
  useShortcut(teclas, aoApertar, {
    scope: lugar.escopo,
    layer: lugar.camada,
    when: () => responde(lugar),
    allowInInput: true,
    description: descricao
  });
}
var emUso = null;
function usar(escopo) {
  if (emUso === escopo) return;
  if (emUso) shortcuts.setScope(emUso, false);
  emUso = escopo;
  if (escopo) shortcuts.setScope(escopo, true);
}
var registradas = /* @__PURE__ */ new Map();
function visivel(no) {
  return !!no && no.isConnected && no.getClientRects().length > 0;
}
function escolherPelaTecla() {
  const ativo = document.activeElement;
  let dona = null;
  for (const [escopo, { raiz }] of registradas) {
    const no = raiz.current;
    if (!no || !ativo || !no.contains(ativo)) continue;
    if (!dona || dona[1].contains(no)) dona = [escopo, no];
  }
  if (dona) {
    usar(dona[0]);
    return;
  }
  if (emUso && visivel(registradas.get(emUso)?.raiz.current)) return;
  for (const [escopo, { raiz, semFoco }] of registradas) {
    if (!semFoco || !visivel(raiz.current)) continue;
    usar(escopo);
    return;
  }
}
if (typeof document !== "undefined") document.addEventListener("keydown", escolherPelaTecla, true);
function useEscopoDaTela(raiz, semFoco = false) {
  const escopo = "fx-tela-" + React8.useId();
  React8.useEffect(() => {
    registradas.set(escopo, { raiz, semFoco });
    return () => {
      registradas.delete(escopo);
      if (emUso === escopo) usar(null);
    };
  }, [escopo, raiz, semFoco]);
  const lugar = React8.useMemo(() => ({ escopo, raiz }), [escopo, raiz]);
  return {
    lugar,
    aoFocar: () => usar(escopo),
    aoDesfocar: (evento) => {
      const destino = evento.relatedTarget;
      if (!(destino instanceof Node) || evento.currentTarget.contains(destino)) return;
      if (emUso === escopo) usar(null);
    }
  };
}

// src/desktop/classes.ts
function cx(...partes) {
  return partes.filter(Boolean).join(" ");
}
var CONTROLE_SEM_ALTURA = "tw:w-full tw:min-w-0 tw:rounded-sm tw:border tw:border-line-strong tw:bg-paper tw:px-2 tw:text-passo tw:text-ink tw:outline-none tw:placeholder:text-muted tw:focus-visible:border-accent tw:focus-visible:shadow-foco tw:data-invalid:border-danger tw:data-readonly:bg-readonly tw:data-disabled:bg-readonly tw:data-disabled:text-muted";
var CONTROLE = "tw:h-campo " + CONTROLE_SEM_ALTURA;

// node_modules/lucide-react/dist/esm/createLucideIcon.mjs
var import_react3 = __toESM(require_react(), 1);

// node_modules/lucide-react/dist/esm/shared/src/utils/toKebabCase.mjs
var toKebabCase = (value) => (value.match(/\d+[xX]\d+|[A-Z]?[a-z]+|[A-Z]|\d+/g) ?? []).join("-").toLowerCase();

// node_modules/lucide-react/dist/esm/shared/src/utils/toLucideIconData.mjs
function toLucideIconData(iconName, iconNode, aliases = []) {
  if (iconNode == null) {
    throw new Error("[lucide]: iconNode is required when icon name is used");
  }
  return {
    name: toKebabCase(iconName),
    size: 24,
    node: iconNode,
    ...aliases.length > 0 ? { aliases } : {}
  };
}

// node_modules/lucide-react/dist/esm/shared/src/utils/toCamelCase.mjs
var toCamelCase = (string3) => {
  let out = "";
  let upperNext = false;
  for (const ch of string3) {
    if (ch === "-" || ch === "_" || ch <= " ") {
      upperNext = out.length > 0;
      continue;
    }
    if (out.length === 0) {
      out += ch.toLowerCase();
    } else {
      out += upperNext ? ch.toUpperCase() : ch;
    }
    upperNext = false;
  }
  return out;
};

// node_modules/lucide-react/dist/esm/shared/src/utils/toPascalCase.mjs
var toPascalCase = (string3) => {
  const camelCase2 = toCamelCase(string3);
  return camelCase2.charAt(0).toUpperCase() + camelCase2.slice(1);
};

// node_modules/lucide-react/dist/esm/Icon.mjs
var import_react2 = __toESM(require_react(), 1);

// node_modules/lucide-react/dist/esm/shared/src/utils/mergeClasses.mjs
var mergeClasses = (...classes) => {
  const tokens = /* @__PURE__ */ new Set();
  for (const cls of classes) {
    if (typeof cls !== "string") continue;
    for (const token of cls.split(/\s+/)) {
      if (token) tokens.add(token);
    }
  }
  return [...tokens].join(" ");
};

// node_modules/lucide-react/dist/esm/shared/src/build/defaultAttributes.mjs
var defaultAttributes = {
  xmlns: "http://www.w3.org/2000/svg",
  width: 24,
  height: 24,
  viewBox: "0 0 24 24",
  fill: "none",
  stroke: "currentColor",
  "stroke-width": 2,
  "stroke-linecap": "round",
  "stroke-linejoin": "round"
};

// node_modules/lucide-react/dist/esm/shared/src/build/buildLucideIconNode.mjs
function isDefined(value) {
  return value !== null && value !== void 0;
}
function buildLucideIconNode(icon, params = {}) {
  const attributeNames = params.attributeNames ?? {};
  const getAttributeName = (attributeName) => attributeNames[attributeName] ?? attributeName;
  const viewBoxWidth = icon.size ?? icon.width ?? defaultAttributes["width"];
  const viewBoxHeight = icon.size ?? icon.height ?? defaultAttributes["height"];
  const aliasClassNames = icon.aliases?.filter((alias) => typeof alias === "string" && alias.trim() !== "").map((alias) => `lucide-${alias}`) ?? [];
  const iconClassNames = [...icon.name ? [`lucide-${icon.name}`] : [], ...aliasClassNames];
  const classNamesFromClassName = params.className?.split(" ").filter(Boolean) ?? [];
  const className = params.includeDefaultClasses === false ? mergeClasses(...classNamesFromClassName) : mergeClasses("lucide", ...iconClassNames, ...classNamesFromClassName);
  let calculatedStrokeWidth = params.strokeWidth ?? defaultAttributes["stroke-width"];
  if (params.absoluteStrokeWidth) {
    const scaled = Number(calculatedStrokeWidth) * Number(icon.size ?? icon.width ?? defaultAttributes["width"]) / Number(params.size ?? params.width ?? defaultAttributes["width"]);
    if (Number.isFinite(scaled)) calculatedStrokeWidth = scaled;
  }
  const attributes = {
    ...Object.entries(defaultAttributes).reduce((attrs2, [attrName, value]) => {
      attrs2[getAttributeName(attrName)] = value;
      return attrs2;
    }, {}),
    ..."color" in params && params.color && {
      [getAttributeName("stroke")]: params.color
    },
    ..."size" in params && isDefined(params.size) && {
      [getAttributeName("width")]: params.size,
      [getAttributeName("height")]: params.size
    },
    ..."width" in params && isDefined(params.width) && {
      [getAttributeName("width")]: params.width
    },
    ..."height" in params && isDefined(params.height) && {
      [getAttributeName("height")]: params.height
    },
    [getAttributeName("stroke-width")]: calculatedStrokeWidth,
    ...className && {
      [getAttributeName("class")]: className
    },
    [getAttributeName("viewBox")]: `0 0 ${viewBoxWidth} ${viewBoxHeight}`,
    ...params.hasA11yProp === false ? {
      [getAttributeName("aria-hidden")]: "true"
    } : {},
    ..."attributes" in params && params.attributes
  };
  return [
    "svg",
    attributes,
    icon.node.map((child) => {
      const [name, attrs2, children] = child;
      const nextAttrs = params.nonScalingStroke ? { [getAttributeName("vector-effect")]: "non-scaling-stroke", ...attrs2 } : attrs2;
      return children ? [name, nextAttrs, children] : [name, nextAttrs];
    })
  ];
}

// node_modules/lucide-react/dist/esm/shared/src/build/buildLucideIconForReact.mjs
function buildLucideIconForReact(icon, params = {}) {
  return buildLucideIconNode(icon, {
    ...params,
    attributeNames: {
      ...params.attributeNames,
      class: "className",
      "stroke-width": "strokeWidth",
      "stroke-linecap": "strokeLinecap",
      "stroke-linejoin": "strokeLinejoin",
      "vector-effect": "vectorEffect"
    }
  });
}

// node_modules/lucide-react/dist/esm/shared/src/utils/hasA11yProp.mjs
var hasA11yProp = (props) => {
  if (props == null || typeof props !== "object") {
    return false;
  }
  for (const prop in props) {
    if (Object.prototype.hasOwnProperty.call(props, prop) && (prop.startsWith("aria-") || prop === "role" || prop === "title") && props[prop] != null) {
      return true;
    }
  }
  return false;
};

// node_modules/lucide-react/dist/esm/context.mjs
var import_react = __toESM(require_react(), 1);
var LucideContext = (0, import_react.createContext)({});
var useLucideContext = () => (0, import_react.useContext)(LucideContext);

// node_modules/lucide-react/dist/esm/Icon.mjs
var Icon = (0, import_react2.forwardRef)(
  ({
    color,
    size,
    width,
    height,
    strokeWidth,
    absoluteStrokeWidth,
    nonScalingStroke,
    className = "",
    children,
    iconNode = [],
    icon = {
      node: iconNode,
      aliases: [],
      size: 24
    },
    ...rest
  }, ref2) => {
    const {
      size: contextSize = 24,
      strokeWidth: contextStrokeWidth = 2,
      absoluteStrokeWidth: contextAbsoluteStrokeWidth = false,
      nonScalingStroke: contextNonScalingStroke = false,
      color: contextColor = "currentColor",
      className: contextClass = ""
    } = useLucideContext() ?? {};
    const hasAccessibleProp = hasA11yProp(rest);
    const [name, svgAttributes, builtIconNode = []] = buildLucideIconForReact(icon, {
      color: color ?? contextColor,
      width: width ?? size ?? contextSize,
      height: height ?? size ?? contextSize,
      strokeWidth: strokeWidth ?? contextStrokeWidth,
      absoluteStrokeWidth: absoluteStrokeWidth ?? contextAbsoluteStrokeWidth,
      nonScalingStroke: nonScalingStroke ?? contextNonScalingStroke,
      className: mergeClasses(contextClass, className),
      hasA11yProp: hasAccessibleProp,
      attributes: rest
    });
    return (0, import_react2.createElement)(
      name,
      {
        ref: ref2,
        ...svgAttributes
      },
      [
        ...builtIconNode.map(([tag, attrs2]) => (0, import_react2.createElement)(tag, attrs2)),
        ...Array.isArray(children) ? children : [children]
      ]
    );
  }
);

// node_modules/lucide-react/dist/esm/createLucideIcon.mjs
function createLucideIcon(iconDataOrName, iconNode = [], aliases = []) {
  const iconData = typeof iconDataOrName === "string" ? toLucideIconData(iconDataOrName, iconNode, aliases) : iconDataOrName;
  const Component = (0, import_react3.forwardRef)(
    ({ className, ...props }, ref2) => (0, import_react3.createElement)(Icon, {
      ref: ref2,
      icon: iconData,
      className,
      ...props
    })
  );
  if (iconData.name) {
    Component.displayName = toPascalCase(iconData.name);
  }
  return Component;
}

// node_modules/lucide-react/dist/esm/icons/arrow-down-to-line.mjs
var __iconData = {
  name: "arrow-down-to-line",
  size: 24,
  node: [
    ["path", { d: "M12 17V3", key: "1cwfxf" }],
    ["path", { d: "m6 11 6 6 6-6", key: "12ii2o" }],
    ["path", { d: "M19 21H5", key: "150jfl" }]
  ]
};
__iconData.node;
var ArrowDownToLine = createLucideIcon(__iconData);

// node_modules/lucide-react/dist/esm/icons/arrow-down.mjs
var __iconData2 = {
  name: "arrow-down",
  size: 24,
  node: [
    ["path", { d: "M12 5v14", key: "s699le" }],
    ["path", { d: "m19 12-7 7-7-7", key: "1idqje" }]
  ]
};
__iconData2.node;
var ArrowDown = createLucideIcon(__iconData2);

// node_modules/lucide-react/dist/esm/icons/arrow-up.mjs
var __iconData3 = {
  name: "arrow-up",
  size: 24,
  node: [
    ["path", { d: "m5 12 7-7 7 7", key: "hav0vg" }],
    ["path", { d: "M12 19V5", key: "x0mq9r" }]
  ]
};
__iconData3.node;
var ArrowUp = createLucideIcon(__iconData3);

// node_modules/lucide-react/dist/esm/icons/ban.mjs
var __iconData4 = {
  name: "ban",
  size: 24,
  node: [
    ["circle", { cx: "12", cy: "12", r: "10", key: "1mglay" }],
    ["path", { d: "M4.929 4.929 19.07 19.071", key: "196cmz" }]
  ]
};
__iconData4.node;
var Ban = createLucideIcon(__iconData4);

// node_modules/lucide-react/dist/esm/icons/bookmark.mjs
var __iconData5 = {
  name: "bookmark",
  size: 24,
  node: [
    [
      "path",
      {
        d: "M17 3a2 2 0 0 1 2 2v15a1 1 0 0 1-1.496.868l-4.512-2.578a2 2 0 0 0-1.984 0l-4.512 2.578A1 1 0 0 1 5 20V5a2 2 0 0 1 2-2z",
        key: "oz39mx"
      }
    ]
  ]
};
__iconData5.node;
var Bookmark = createLucideIcon(__iconData5);

// node_modules/lucide-react/dist/esm/icons/calendar.mjs
var __iconData6 = {
  name: "calendar",
  size: 24,
  node: [
    ["path", { d: "M8 2v3", key: "1ioesn" }],
    ["path", { d: "M16 2v3", key: "otl347" }],
    ["rect", { x: "3", y: "3", width: "18", height: "18", rx: "2", key: "h1oib" }],
    ["path", { d: "M3 9h18", key: "1pudct" }]
  ]
};
__iconData6.node;
var Calendar = createLucideIcon(__iconData6);

// node_modules/lucide-react/dist/esm/icons/check.mjs
var __iconData7 = {
  name: "check",
  size: 24,
  node: [["path", { d: "M20 6 9 17l-5-5", key: "1gmf2c" }]]
};
__iconData7.node;
var Check = createLucideIcon(__iconData7);

// node_modules/lucide-react/dist/esm/icons/chevron-down.mjs
var __iconData8 = {
  name: "chevron-down",
  size: 24,
  node: [["path", { d: "m6 9 6 6 6-6", key: "qrunsl" }]]
};
__iconData8.node;
var ChevronDown = createLucideIcon(__iconData8);

// node_modules/lucide-react/dist/esm/icons/circle-check.mjs
var __iconData9 = {
  name: "circle-check",
  size: 24,
  node: [
    ["circle", { cx: "12", cy: "12", r: "10", key: "1mglay" }],
    ["path", { d: "m16 9-5.5 5.5L8 12", key: "xofnsj" }]
  ],
  aliases: ["check-circle-2"]
};
__iconData9.node;
var CircleCheck = createLucideIcon(__iconData9);

// node_modules/lucide-react/dist/esm/icons/circle-exclamation-point.mjs
var __iconData10 = {
  name: "circle-exclamation-point",
  size: 24,
  node: [
    ["circle", { cx: "12", cy: "12", r: "10", key: "1mglay" }],
    ["line", { x1: "12", x2: "12", y1: "8", y2: "12", key: "1pkeuh" }],
    ["line", { x1: "12", x2: "12.01", y1: "16", y2: "16", key: "4dfq90" }]
  ],
  aliases: ["alert-circle", "circle-alert"]
};
__iconData10.node;
var CircleExclamationPoint = createLucideIcon(__iconData10);

// node_modules/lucide-react/dist/esm/icons/columns-3.mjs
var __iconData11 = {
  name: "columns-3",
  size: 24,
  node: [
    ["rect", { width: "18", height: "18", x: "3", y: "3", rx: "2", key: "afitv7" }],
    ["path", { d: "M9 3v18", key: "fh3hqa" }],
    ["path", { d: "M15 3v18", key: "14nvp0" }]
  ],
  aliases: ["panels-left-right"]
};
__iconData11.node;
var Columns3 = createLucideIcon(__iconData11);

// node_modules/lucide-react/dist/esm/icons/copy.mjs
var __iconData12 = {
  name: "copy",
  size: 24,
  node: [
    ["rect", { width: "14", height: "14", x: "8", y: "8", rx: "2", ry: "2", key: "17jyea" }],
    ["path", { d: "M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2", key: "zix9uf" }]
  ]
};
__iconData12.node;
var Copy = createLucideIcon(__iconData12);

// node_modules/lucide-react/dist/esm/icons/download.mjs
var __iconData13 = {
  name: "download",
  size: 24,
  node: [
    ["path", { d: "M12 15V3", key: "m9g1x1" }],
    ["path", { d: "M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4", key: "ih7n3h" }],
    ["path", { d: "m7 10 5 5 5-5", key: "brsn70" }]
  ]
};
__iconData13.node;
var Download = createLucideIcon(__iconData13);

// node_modules/lucide-react/dist/esm/icons/eye-off.mjs
var __iconData14 = {
  name: "eye-off",
  size: 24,
  node: [
    [
      "path",
      {
        d: "M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.8 10.8 0 0 1-1.444 2.49",
        key: "sschsj"
      }
    ],
    ["path", { d: "M14.084 14.158a3 3 0 0 1-4.242-4.242", key: "151rxh" }],
    [
      "path",
      {
        d: "M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143",
        key: "13bj9a"
      }
    ],
    ["path", { d: "m2 2 20 20", key: "1ooewy" }]
  ]
};
__iconData14.node;
var EyeOff = createLucideIcon(__iconData14);

// node_modules/lucide-react/dist/esm/icons/eye.mjs
var __iconData15 = {
  name: "eye",
  size: 24,
  node: [
    [
      "path",
      {
        d: "M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0",
        key: "1nclc0"
      }
    ],
    ["circle", { cx: "12", cy: "12", r: "3", key: "1v7zrd" }]
  ]
};
__iconData15.node;
var Eye = createLucideIcon(__iconData15);

// node_modules/lucide-react/dist/esm/icons/file-text.mjs
var __iconData16 = {
  name: "file-text",
  size: 24,
  node: [
    [
      "path",
      {
        d: "M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z",
        key: "1oefj6"
      }
    ],
    ["path", { d: "M14 2v5a1 1 0 0 0 1 1h5", key: "wfsgrz" }],
    ["path", { d: "M10 9H8", key: "b1mrlr" }],
    ["path", { d: "M16 13H8", key: "t4e002" }],
    ["path", { d: "M16 17H8", key: "z1uh3a" }]
  ]
};
__iconData16.node;
var FileText = createLucideIcon(__iconData16);

// node_modules/lucide-react/dist/esm/icons/funnel.mjs
var __iconData17 = {
  name: "funnel",
  size: 24,
  node: [
    [
      "path",
      {
        d: "M10 20a1 1 0 0 0 .553.895l2 1A1 1 0 0 0 14 21v-7a2 2 0 0 1 .517-1.341L21.74 4.67A1 1 0 0 0 21 3H3a1 1 0 0 0-.742 1.67l7.225 7.989A2 2 0 0 1 10 14z",
        key: "sc7q7i"
      }
    ]
  ],
  aliases: ["filter"]
};
__iconData17.node;
var Funnel = createLucideIcon(__iconData17);

// node_modules/lucide-react/dist/esm/icons/image-plus.mjs
var __iconData18 = {
  name: "image-plus",
  size: 24,
  node: [
    ["path", { d: "M16 5h6", key: "1vod17" }],
    ["path", { d: "M19 2v6", key: "4bpg5p" }],
    ["path", { d: "M21 11.5V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7.5", key: "1ue2ih" }],
    ["path", { d: "m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21", key: "1xmnt7" }],
    ["circle", { cx: "9", cy: "9", r: "2", key: "af1f0g" }]
  ]
};
__iconData18.node;
var ImagePlus = createLucideIcon(__iconData18);

// node_modules/lucide-react/dist/esm/icons/info.mjs
var __iconData19 = {
  name: "info",
  size: 24,
  node: [
    ["circle", { cx: "12", cy: "12", r: "10", key: "1mglay" }],
    ["path", { d: "M12 16v-4", key: "1dtifu" }],
    ["path", { d: "M12 8h.01", key: "e9boi3" }]
  ]
};
__iconData19.node;
var Info = createLucideIcon(__iconData19);

// node_modules/lucide-react/dist/esm/icons/loader-circle.mjs
var __iconData20 = {
  name: "loader-circle",
  size: 24,
  node: [["path", { d: "M21 12a9 9 0 1 1-6.219-8.56", key: "13zald" }]],
  aliases: ["loader-2"]
};
__iconData20.node;
var LoaderCircle = createLucideIcon(__iconData20);

// node_modules/lucide-react/dist/esm/icons/maximize-2.mjs
var __iconData21 = {
  name: "maximize-2",
  size: 24,
  node: [
    ["path", { d: "M15 3h6v6", key: "1q9fwt" }],
    ["path", { d: "m21 3-7 7", key: "1l2asr" }],
    ["path", { d: "m3 21 7-7", key: "tjx5ai" }],
    ["path", { d: "M9 21H3v-6", key: "wtvkvv" }]
  ]
};
__iconData21.node;
var Maximize2 = createLucideIcon(__iconData21);

// node_modules/lucide-react/dist/esm/icons/pencil.mjs
var __iconData22 = {
  name: "pencil",
  size: 24,
  node: [
    [
      "path",
      {
        d: "M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z",
        key: "1a8usu"
      }
    ],
    ["path", { d: "m15 5 4 4", key: "1mk7zo" }]
  ]
};
__iconData22.node;
var Pencil = createLucideIcon(__iconData22);

// node_modules/lucide-react/dist/esm/icons/play.mjs
var __iconData23 = {
  name: "play",
  size: 24,
  node: [
    [
      "path",
      {
        d: "M5 5a2 2 0 0 1 3.008-1.728l11.997 6.998a2 2 0 0 1 .003 3.458l-12 7A2 2 0 0 1 5 19z",
        key: "10ikf1"
      }
    ]
  ]
};
__iconData23.node;
var Play = createLucideIcon(__iconData23);

// node_modules/lucide-react/dist/esm/icons/plus.mjs
var __iconData24 = {
  name: "plus",
  size: 24,
  node: [
    ["path", { d: "M5 12h14", key: "1ays0h" }],
    ["path", { d: "M12 5v14", key: "s699le" }]
  ]
};
__iconData24.node;
var Plus = createLucideIcon(__iconData24);

// node_modules/lucide-react/dist/esm/icons/printer.mjs
var __iconData25 = {
  name: "printer",
  size: 24,
  node: [
    [
      "path",
      {
        d: "M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2",
        key: "143wyd"
      }
    ],
    ["path", { d: "M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6", key: "1itne7" }],
    ["rect", { x: "6", y: "14", width: "12", height: "8", rx: "1", key: "1ue0tg" }]
  ]
};
__iconData25.node;
var Printer = createLucideIcon(__iconData25);

// node_modules/lucide-react/dist/esm/icons/rotate-cw.mjs
var __iconData26 = {
  name: "rotate-cw",
  size: 24,
  node: [
    ["path", { d: "M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8", key: "1p45f6" }],
    ["path", { d: "M21 3v5h-5", key: "1q7to0" }]
  ]
};
__iconData26.node;
var RotateCw = createLucideIcon(__iconData26);

// node_modules/lucide-react/dist/esm/icons/save.mjs
var __iconData27 = {
  name: "save",
  size: 24,
  node: [
    [
      "path",
      {
        d: "M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z",
        key: "1c8476"
      }
    ],
    ["path", { d: "M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7", key: "1ydtos" }],
    ["path", { d: "M7 3v4a1 1 0 0 0 1 1h7", key: "t51u73" }]
  ]
};
__iconData27.node;
var Save = createLucideIcon(__iconData27);

// node_modules/lucide-react/dist/esm/icons/search.mjs
var __iconData28 = {
  name: "search",
  size: 24,
  node: [
    ["path", { d: "m21 21-4.34-4.34", key: "14j7rj" }],
    ["circle", { cx: "11", cy: "11", r: "8", key: "4ej97u" }]
  ]
};
__iconData28.node;
var Search = createLucideIcon(__iconData28);

// node_modules/lucide-react/dist/esm/icons/trash.mjs
var __iconData29 = {
  name: "trash",
  size: 24,
  node: [
    ["path", { d: "M10 11v6", key: "nco0om" }],
    ["path", { d: "M14 11v6", key: "outv1u" }],
    ["path", { d: "M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6", key: "miytrc" }],
    ["path", { d: "M3 6h18", key: "d0wm0j" }],
    ["path", { d: "M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2", key: "e791ji" }]
  ],
  aliases: ["trash-2"]
};
__iconData29.node;
var Trash = createLucideIcon(__iconData29);

// node_modules/lucide-react/dist/esm/icons/triangle-exclamation-point.mjs
var __iconData30 = {
  name: "triangle-exclamation-point",
  size: 24,
  node: [
    [
      "path",
      {
        d: "m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3",
        key: "wmoenq"
      }
    ],
    ["path", { d: "M12 9v4", key: "juzpu7" }],
    ["path", { d: "M12 17h.01", key: "p32p05" }]
  ],
  aliases: ["alert-triangle", "triangle-alert"]
};
__iconData30.node;
var TriangleExclamationPoint = createLucideIcon(__iconData30);

// node_modules/lucide-react/dist/esm/icons/undo-2.mjs
var __iconData31 = {
  name: "undo-2",
  size: 24,
  node: [
    ["path", { d: "M9 14 4 9l5-5", key: "102s5s" }],
    ["path", { d: "M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5 5.5 5.5 0 0 1-5.5 5.5H11", key: "1hiwst" }]
  ]
};
__iconData31.node;
var Undo2 = createLucideIcon(__iconData31);

// node_modules/lucide-react/dist/esm/icons/x.mjs
var __iconData32 = {
  name: "x",
  size: 24,
  node: [
    ["path", { d: "M18 6 6 18", key: "1bl5f8" }],
    ["path", { d: "m6 6 12 12", key: "d8bk6v" }]
  ]
};
__iconData32.node;
var X = createLucideIcon(__iconData32);

// src/desktop/icones.tsx
var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
var ICONES = {
  seta: ChevronDown,
  crescente: ArrowUp,
  decrescente: ArrowDown,
  calendario: Calendar,
  lupa: Search,
  erro: CircleExclamationPoint,
  atencao: TriangleExclamationPoint,
  sucesso: CircleCheck,
  info: Info,
  olho: Eye,
  "olho-fechado": EyeOff,
  fechar: X,
  expandir: Maximize2,
  carregando: LoaderCircle,
  baixa: ArrowDownToLine,
  estorno: Undo2,
  documento: FileText,
  incluir: Plus,
  atualizar: RotateCw,
  filtro: Funnel,
  visoes: Bookmark,
  exportar: Download,
  imprimir: Printer,
  gravar: Save,
  copiar: Copy,
  excluir: Trash,
  cancelar: Ban,
  confirmar: Check,
  editar: Pencil,
  executar: Play,
  colunas: Columns3,
  foto: ImagePlus
};
var DESENHO = "tw:size-icone tw:shrink-0 tw:fill-none tw:stroke-current tw:stroke-2 tw:[stroke-linecap:round] tw:[stroke-linejoin:round]";
function Icone({ nome, rotulo, className }) {
  const Desenho = ICONES[nome];
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
    Desenho,
    {
      "aria-hidden": rotulo ? void 0 : true,
      "aria-label": rotulo,
      role: rotulo ? "img" : void 0,
      className: cx(DESENHO, className)
    }
  );
}
function iconeDoComando(nome, rotulo) {
  const texto = (nome + " " + rotulo).toLowerCase();
  if (/baix|receb|pag(ar|o)\b/.test(texto)) return "baixa";
  if (/estorn|devolv/.test(texto)) return "estorno";
  if (/cancel|negar|n[aã]o liberar/.test(texto)) return "cancelar";
  if (/exclu|remov|inativ/.test(texto)) return "excluir";
  if (/renegoc|duplic|copi/.test(texto)) return "copiar";
  if (/imprim|pdf/.test(texto)) return "imprimir";
  if (/aprov|liber|confer|separ/.test(texto)) return "confirmar";
  if (/inclu|novo|lan[cç]/.test(texto)) return "incluir";
  if (/alter|edit|defin/.test(texto)) return "editar";
  if (/arquivo|gerar|export/.test(texto)) return "documento";
  if (/^\s*fechar\b/.test(texto.trim())) return "fechar";
  if (/gravar/.test(texto)) return "gravar";
  if (/atualiz/.test(texto)) return "atualizar";
  return void 0;
}

// src/desktop/componentes/Aviso.tsx
var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
var TONS = {
  erro: "tw:border-danger-line tw:bg-danger-soft tw:text-danger",
  atencao: "tw:border-line tw:bg-header tw:text-atencao",
  sucesso: "tw:border-success-line tw:bg-success-soft tw:text-success",
  info: "tw:border-line tw:bg-accent-soft tw:text-accent"
};
function Aviso({ tom = "info", children }) {
  return /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)(
    "div",
    {
      role: tom === "erro" ? "alert" : "status",
      "data-tom": tom,
      className: cx("tw:flex tw:items-start tw:gap-2 tw:rounded-md tw:border tw:px-2.5 tw:py-1.5 tw:text-passo", TONS[tom]),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Icone, { nome: tom, className: "tw:mt-[0.15em]" }),
        /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("div", { className: "tw:min-w-0 tw:flex-1", children })
      ]
    }
  );
}

// src/desktop/componentes/Tecla.tsx
var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);
function Tecla({ atalho, sobreAcento }) {
  const dica = useShortcutHint(atalho);
  return /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(
    "kbd",
    {
      "aria-hidden": "true",
      className: cx(
        "tw:inline-block tw:rounded-sm tw:border tw:px-1 tw:text-cromado-rotulo tw:font-medium tw:whitespace-nowrap",
        sobreAcento ? "tw:border-on-accent/40 tw:text-on-accent/85" : "tw:border-line tw:bg-paper tw:text-muted"
      ),
      children: dica.text
    }
  );
}

// node_modules/@ui-sdk/core/dist/components/button/button.js
function buttonApiBody(context) {
  const { store, options } = context;
  const changeSource2 = inputSource();
  const write = (key, value, source) => {
    if (sameValue(store.get()[key], value)) {
      return;
    }
    store.set({ [key]: value });
    log(context, key, value, { reason: "action", source });
  };
  announcePending(context, () => store.get().pending);
  return {
    internal: {
      // A press runs the action, unless the button is disabled or still pending,
      // when the press is refused: preventing the click stops a second submit
      // and a disabled link from navigating. A returned Promise makes the
      // button pending until it settles. Adapters whose framework hands the
      // handler its own event, like React, pass `action` themselves.
      press(event, action = (details) => options().action?.(event, details)) {
        const state = store.get();
        if (isDisabled(state) || state.pending) {
          return event?.preventDefault();
        }
        const source = changeSource2("action", event);
        write("error", void 0, source);
        runAction(action, source, {
          pending: (pending) => write("pending", pending, source),
          done: () => {
          },
          failed: (error) => write("error", error, source)
        });
      }
    }
  };
}
var buttonApi = buttonApiBody;
var buttonPrimitive = /* @__PURE__ */ definePrimitive({
  name: "button",
  options: {
    disabled: "boolean",
    focusableWhenDisabled: "boolean",
    type: "string",
    pendingAnnouncement: "string",
    // Internal: passed by renderers.
    action: "action"
  },
  state: (options) => ({
    disabled: !!options.disabled,
    formDisabled: false,
    focusableWhenDisabled: !!options.focusableWhenDisabled,
    type: options.type ?? "button",
    element: "unknown",
    pending: false,
    error: void 0
  }),
  sync: (options) => ({
    disabled: !!options.disabled,
    focusableWhenDisabled: !!options.focusableWhenDisabled,
    type: options.type ?? "button"
  }),
  api: (context) => buttonApi(context),
  slots: (slot) => ({
    root: slot({
      ...buttonRole((state) => state.element),
      focus: "tab-stop",
      state: (state) => ({
        disabled: isDisabled(state),
        pending: state.pending,
        error: state.error
      }),
      attrs: (state) => ({
        ...buttonElementAttrs(state.element, {
          type: state.type,
          disabled: isDisabled(state),
          focusable: state.focusableWhenDisabled
        }),
        // Presses do nothing while it's pending, so screen readers hear it's
        // unavailable. Not the native attribute, which would drop focus.
        ...state.pending && !isDisabled(state) && { "aria-disabled": "true" },
        "aria-busy": state.pending ? "true" : void 0,
        "data-disabled": isDisabled(state) ? "" : void 0,
        "data-pending": state.pending ? "" : void 0
      }),
      press: ({ api }, event) => api.internal.press(event),
      on: {
        keydown: (event, { el }) => buttonKeydown(event, el),
        keyup: (event, { el }) => buttonKeyup(event, el)
      },
      bind(el, { store }) {
        store.set({ element: buttonElement(el) });
        return watchFormDisabled(el, store);
      }
    })
  })
});
var button = buttonPrimitive;

// node_modules/@ui-sdk/react/dist/use-primitive.js
var React10 = __toESM(require_react(), 1);

// node_modules/@ui-sdk/react/dist/render-element.js
var React9 = __toESM(require_react(), 1);
function prevented(event) {
  const handled = event;
  return !!(handled?.isDefaultPrevented?.() ?? handled?.defaultPrevented);
}
function mergeProps(...sources) {
  const result = {};
  for (const source of sources) {
    for (const key in source) {
      const value = source[key];
      if (value === void 0) {
        continue;
      }
      const earlier2 = result[key];
      if (earlier2 === void 0) {
        result[key] = value;
      } else if (key === "className" && earlier2) {
        result.className = `${earlier2} ${value}`;
      } else if (key === "style" && earlier2) {
        result.style = mergeStyles(earlier2, value);
      } else if (key === "ref" && earlier2) {
        result.ref = mergeRefs(earlier2, value);
      } else if (/^on[A-Z]/.test(key) && typeof earlier2 === "function" && typeof value === "function") {
        result[key] = (...args) => {
          const returned = value(...args);
          if (!prevented(args[0])) {
            earlier2(...args);
          }
          return returned;
        };
      } else {
        result[key] = value;
      }
    }
  }
  return result;
}
function mergeStyles(earlier2, later2) {
  if (typeof earlier2 !== "function" && typeof later2 !== "function") {
    return { ...earlier2, ...later2 };
  }
  const resolve = (style, state) => typeof style === "function" ? style(state) : style;
  return (state) => ({
    ...resolve(earlier2, state),
    ...resolve(later2, state)
  });
}
var mergedRefs = /* @__PURE__ */ new WeakMap();
function setRef(ref2, el) {
  if (typeof ref2 === "function") {
    return ref2(el);
  }
  if (ref2) {
    ;
    ref2.current = el;
  }
}
function mergeRefs(a, b) {
  if (!a || !b) {
    return a ?? b;
  }
  let inner = mergedRefs.get(a);
  if (!inner) {
    mergedRefs.set(a, inner = /* @__PURE__ */ new WeakMap());
  }
  let merged = inner.get(b);
  if (!merged) {
    merged = (el) => {
      const cleanups = [setRef(a, el), setRef(b, el)];
      return () => cleanups.forEach(
        (cleanup, index) => typeof cleanup === "function" ? cleanup() : setRef(index ? b : a, null)
      );
    };
    inner.set(b, merged);
  }
  return merged;
}
function resolveLazy(render) {
  let value = render;
  let lazy = value;
  while (lazy?.$$typeof === /* @__PURE__ */ Symbol.for("react.lazy")) {
    value = lazy._init(lazy._payload);
    lazy = value;
  }
  return value;
}
function renderElement(tag, props, render, state = {}) {
  if (typeof props.className === "function") {
    props = { ...props, className: props.className(state) };
  }
  if (typeof props.style === "function") {
    props = { ...props, style: props.style(state) };
  }
  if (typeof props.children === "function") {
    props = { ...props, children: props.children(state) };
  }
  if (typeof render === "function") {
    return render(props, state);
  }
  const element = resolveLazy(render);
  if (element) {
    return React9.cloneElement(
      element,
      mergeProps(props, element.props)
    );
  }
  return React9.createElement(tag, props);
}

// node_modules/@ui-sdk/react/dist/use-primitive.js
var import_jsx_runtime6 = __toESM(require_jsx_runtime(), 1);
var camelCase = (names3, prefix = "") => Object.fromEntries(
  names3.split(" ").map((name) => [name.toLowerCase(), prefix + name])
);
var propNames = {
  class: "className",
  for: "htmlFor",
  checked: "defaultChecked",
  .../* @__PURE__ */ camelCase(
    "tabIndex readOnly inputMode enterKeyHint autoComplete autoCapitalize autoCorrect spellCheck contentEditable maxLength minLength"
  )
};
var booleans = /* @__PURE__ */ new Set([
  "hidden",
  "disabled",
  "readonly",
  "required",
  "inert",
  "checked",
  "multiple"
]);
var styles = /* @__PURE__ */ new Map();
function styleObject(css2) {
  let style = styles.get(css2);
  if (style) {
    return style;
  }
  style = {};
  for (const declaration of css2.split(";")) {
    const index = declaration.indexOf(":");
    if (index === -1) {
      continue;
    }
    const name = declaration.slice(0, index).trim();
    style[name.startsWith("--") ? name : name.replace(/-(\w)/g, (_, char) => char.toUpperCase())] = declaration.slice(index + 1).trim();
  }
  if (styles.size >= 500) {
    styles.clear();
  }
  styles.set(css2, style);
  return style;
}
var eventProps = /* @__PURE__ */ Object.assign(
  /* @__PURE__ */ camelCase(
    "Click KeyDown KeyUp ContextMenu PointerDown MouseDown PointerUp PointerMove",
    "on"
  ),
  {
    dblclick: "onDoubleClick",
    focusin: "onFocus",
    focusout: "onBlur",
    input: "onChange",
    submit: "onSubmit"
  }
);
var host = {
  by: "framework",
  attaches: /* @__PURE__ */ Object.keys(eventProps)
};
var initialOptions = /* @__PURE__ */ new WeakMap();
function usePrimitive(primitive, options) {
  const id = `ui-sdk-${React10.useId()}`;
  const create = (from = {}) => unwatched(
    () => primitive({
      ...options,
      ...from,
      controller: void 0,
      id
    })
  );
  const [instance, setInstance] = React10.useState(() => {
    const made = create();
    if (!made.derives || !made.preview({ ...options, id })) {
      initialOptions.set(made, options);
    }
    return made;
  });
  React10.useLayoutEffect(() => keep(instance), [instance]);
  const outers = outersOf(options);
  const sameInitial = initialOptions.get(instance) === options && !outers;
  let next;
  let preview;
  if (!sameInitial) {
    const nextOptions = { ...options, id };
    next = nextOptions;
    const base = instance.get();
    const state = within(outers, () => instance.preview(nextOptions));
    if (state) {
      preview = {
        options: nextOptions,
        outers,
        base,
        state,
        handed: false,
        pending: /* @__PURE__ */ new Set()
      };
    }
  }
  React10.useLayoutEffect(() => {
    initialOptions.delete(instance);
    if (sameInitial && options.controller === void 0) {
      return;
    }
    handOver(instance, next ?? { ...options, id }, preview, outers);
  });
  const life = React10.useRef({ mounted: 0, destroyed: false });
  React10.useEffect(() => {
    const own2 = life.current;
    own2.mounted++;
    hidden2.delete(instance);
    owners?.unregister(own2);
    if (own2.destroyed) {
      own2.destroyed = false;
      setInstance(create(carried(primitive, instance, options)));
    }
    return () => {
      own2.mounted--;
      queueMicrotask(() => {
        if (own2.mounted || own2.destroyed) {
          return;
        }
        release(instance);
        const leave = () => {
          own2.destroyed = true;
          instance.destroy();
        };
        if (!anchors.has(instance)) {
          owners?.register(own2, instance, own2);
        } else if (inPage(instance)) {
          hide(instance, leave);
        } else {
          leave();
        }
      });
    };
  }, [instance]);
  React10.useEffect(() => runBindWrites());
  const stable = React10.useMemo(() => {
    const handle = {
      primitive,
      instance,
      get state() {
        return stateIn(this);
      },
      // Read when used, since reading it wakes an asleep instance.
      get api() {
        return instance.api;
      }
    };
    return handle;
  }, [instance]);
  if (!preview) {
    return stable;
  }
  const previewing = extendHandle(stable, {});
  previews.set(previewing, preview);
  return previewing;
}
var previews = /* @__PURE__ */ new WeakMap();
var handing;
function handOver(instance, options, preview, outers) {
  if (preview) {
    preview.handed = true;
  }
  const outer = handing;
  handing = preview;
  try {
    within(outers, () => instance.setOptions(options));
  } finally {
    handing = outer;
  }
}
var readers = /* @__PURE__ */ new WeakMap();
function reading(handle, read) {
  readers.set(read, handle);
  return read;
}
function outersOf(options) {
  let outers;
  for (const key in options) {
    const outer = readers.get(options[key]);
    if (outer) {
      ;
      (outers ?? (outers = [])).push(outer);
    }
  }
  return outers;
}
function within(outers, read) {
  if (!outers) {
    return read();
  }
  let run = read;
  for (const outer of outers) {
    const inner = run;
    run = () => readIn(outer, inner);
  }
  return run();
}
function extendHandle(handle, extra) {
  const copy = Object.defineProperties({}, {
    ...Object.getOwnPropertyDescriptors(handle),
    ...Object.getOwnPropertyDescriptors(extra),
    state: { get: () => stateIn(copy), enumerable: true }
  });
  const preview = previews.get(handle);
  if (preview) {
    previews.set(copy, preview);
  }
  return copy;
}
function presentIn(handle, name, props) {
  const part = handle.instance.part(name, props);
  return readIn(handle, (showing) => present(part, part.props, showing));
}
function slotIn(handle, name, props, user = {}) {
  const part = handle.instance.part(name, props);
  return readIn(
    handle,
    (showing) => elementProps(part, part.props, user, showing)
  );
}
function stateIn(handle) {
  const { instance } = handle;
  const current = instance.get();
  const preview = previews.get(handle);
  if (!preview || preview.handed) {
    return current;
  }
  if (preview.base !== current) {
    preview.base = current;
    preview.state = within(
      preview.outers,
      () => instance.preview(preview.options)
    );
  }
  return preview.state ?? current;
}
function readIn(handle, read, around) {
  const state = stateIn(handle);
  if (state === handle.instance.get() && !around) {
    return read(state);
  }
  return handle.instance.view(state, () => read(state), around);
}
var anchors = /* @__PURE__ */ new WeakMap();
var inPage = (instance) => !!anchors.get(instance)?.isConnected;
var owners = typeof FinalizationRegistry === "undefined" ? void 0 : new FinalizationRegistry(
  (instance) => instance.destroy()
);
var hidden2 = /* @__PURE__ */ new Map();
var sweeping;
function hide(instance, leave) {
  hidden2.set(instance, leave);
  sweeping ?? (sweeping = setInterval(() => {
    for (const [instance2, leave2] of hidden2) {
      if (inPage(instance2)) {
        continue;
      }
      hidden2.delete(instance2);
      leave2();
    }
    if (hidden2.size) {
      return;
    }
    clearInterval(sweeping);
    sweeping = void 0;
  }, 1e3));
}
function carried(primitive, instance, options) {
  const schema = schemaOf(primitive).options;
  const state = instance.get();
  const defaults = {};
  for (const key in state) {
    const fallback = `default${key[0].toUpperCase()}${key.slice(1)}`;
    if (fallback in schema && options[key] === void 0) {
      defaults[fallback] = state[key];
    }
  }
  return defaults;
}
var heldRefs = /* @__PURE__ */ new WeakMap();
var renderedProps = /* @__PURE__ */ new WeakMap();
var propsBeforeBind = /* @__PURE__ */ new WeakMap();
function heldRef(part) {
  let held3 = heldRefs.get(part);
  if (held3) {
    return held3;
  }
  const bindTo = ref(part, host);
  let releasing = false;
  held3 = (el) => {
    releasing = !el;
    if (el) {
      const props = renderedProps.get(part);
      if (props !== void 0 && props !== part.props) {
        if (!propsBeforeBind.has(part)) {
          propsBeforeBind.set(part, part.props);
        }
        commit(part, props);
      }
      return bindTo(el);
    }
    queueMicrotask(() => {
      if (releasing) {
        bindTo(null);
      }
    });
  };
  heldRefs.set(part, held3);
  return held3;
}
var cachedReactHandlers = /* @__PURE__ */ new WeakMap();
function reactHandlersOf(part) {
  const partEvents = handlers(part);
  const cached2 = cachedReactHandlers.get(part);
  if (cached2 && cached2.source === partEvents) {
    return cached2.handlers;
  }
  let handlers2 = null;
  for (const type in partEvents) {
    const prop = eventProps[type];
    if (!prop) {
      continue;
    }
    const handler = partEvents[type];
    (handlers2 ?? (handlers2 = {}))[prop] = (event) => {
      handler(event.nativeEvent);
      if (event.nativeEvent.defaultPrevented && !event.isDefaultPrevented()) {
        event.preventDefault();
      }
    };
  }
  cachedReactHandlers.set(part, { source: partEvents, handlers: handlers2 });
  return handlers2;
}
function elementPropsFromAttrs(part, slotAttrs, user, userId, skipRender = false) {
  const result = {};
  const handlers2 = reactHandlersOf(part);
  if (handlers2) {
    for (const key in handlers2) {
      result[key] = handlers2[key];
    }
  }
  for (const key in user) {
    if (skipRender && key === "render") {
      continue;
    }
    const value = user[key];
    if (value === void 0) {
      continue;
    }
    const earlier2 = result[key];
    if (earlier2 !== void 0 && typeof earlier2 === "function" && typeof value === "function") {
      result[key] = (...args) => {
        value(...args);
        if (!prevented(args[0])) {
          earlier2(...args);
        }
      };
    } else {
      result[key] = value;
    }
  }
  const own2 = yieldToAuthor(
    slotAttrs,
    (name) => user[propNames[name] ?? name] != null
  );
  for (const name in own2) {
    const raw = own2[name];
    if (raw === void 0) {
      continue;
    }
    const prop = propNames[name] ?? name;
    const value = booleans.has(name) ? true : name === "style" ? styleObject(raw) : raw;
    const earlier2 = result[prop];
    if (earlier2 === void 0) {
      result[prop] = value;
    } else if (prop === "className" && earlier2) {
      result.className = `${earlier2} ${value}`;
    } else if (prop === "style" && earlier2) {
      result.style = mergeStyles(earlier2, value);
    } else {
      result[prop] = value;
    }
  }
  if (userId !== void 0) {
    result.id = userId;
  }
  const slotRef = heldRef(part);
  result.ref = result.ref ? mergeRefs(result.ref, slotRef) : slotRef;
  return result;
}
function elementProps(part, props, user, state) {
  takeOwnId(part, user.id);
  return elementPropsFromAttrs(
    part,
    attrs(part, props, state),
    user,
    user.id
  );
}
function sameAttrs(a, b, skip) {
  let aCount = 0;
  for (const key in a) {
    aCount++;
    if ((a[key] !== b[key] || !(key in b)) && !skip?.includes(key)) {
      return false;
    }
  }
  let bCount = 0;
  for (const _ in b) {
    bCount++;
  }
  return aCount === bCount;
}
var rechecks = /* @__PURE__ */ new WeakMap();
function changesValues(before, after) {
  for (const key in before) {
    if (typeof before[key] === "function" && typeof after[key] === "function") {
      continue;
    }
    if (!sameValue(before[key], after[key])) {
      return true;
    }
  }
  for (const key in after) {
    if (key in before) {
      continue;
    }
    if (!sameValue(void 0, after[key])) {
      return true;
    }
  }
  return false;
}
var emptySnapshot = {};
var emptyAttrs = {};
function usePartState(handle, name, props, around, needsState, render, restId) {
  const { instance } = handle;
  const [, rerender] = React10.useReducer((count) => count + 1, 0);
  const part = instance.part(name, props, true);
  const rendered2 = readIn(
    handle,
    (showing) => {
      const shows = present(part, props, showing);
      let userId = restId;
      if (shows) {
        if (render !== void 0) {
          const resolved = resolveLazy(render);
          if (React10.isValidElement(resolved) && resolved.props.id !== void 0) {
            userId = resolved.props.id;
          }
        }
        takeOwnId(part, userId);
      }
      return {
        handle,
        around,
        props,
        userId,
        state: showing,
        snapshot: shows && needsState ? partState(part, props, showing) : emptySnapshot,
        // The keys this render read, filled in as it reads them.
        read: void 0,
        attrs: shows ? attrs(part, props, showing) : emptyAttrs,
        present: shows,
        version: renderVersion(instance)
      };
    },
    around
  );
  const state = rendered2.present && needsState ? new Proxy(rendered2.snapshot, {
    get(target, key) {
      if (typeof key === "string") {
        ;
        (rendered2.read ?? (rendered2.read = /* @__PURE__ */ new Set())).add(key);
      }
      return target[key];
    }
  }) : emptySnapshot;
  const last = React10.useRef(rendered2);
  const preview = previews.get(handle);
  if (preview && !preview.handed) {
    preview.pending.add(last);
  }
  const check = React10.useCallback(
    (full, props2 = false) => {
      const shown = last.current;
      const outdated = readIn(
        shown.handle,
        (now) => {
          if (shown.read?.size) {
            const next = partState(
              part,
              shown.props,
              now
            );
            for (const key of shown.read) {
              if (sameSlotState(next[key], shown.snapshot[key])) {
                continue;
              }
              shown.snapshot = next;
              return true;
            }
          }
          const shows = present(part, shown.props, now);
          if (shows !== shown.present) {
            return true;
          }
          if (renderVersion(instance) === shown.version && !props2) {
            return false;
          }
          shown.version = renderVersion(instance);
          return shows && !sameAttrs(
            attrs(part, shown.props, now),
            shown.attrs,
            full ? void 0 : directNames(part)
          );
        },
        shown.around
      );
      if (outdated) {
        rerender();
      }
    },
    [instance, part]
  );
  React10.useLayoutEffect(() => {
    const before = propsBeforeBind.has(part) ? propsBeforeBind.get(part) : part.props;
    propsBeforeBind.delete(part);
    const changed = before !== props && changesValues(before, props);
    commit(part, props);
    preview?.pending.delete(last);
    if (part.el && !inPage(instance)) {
      anchors.set(instance, part.el);
    }
    last.current = rendered2;
    if (rendered2.state !== instance.get() || rendered2.version !== renderVersion(instance) || rendered2.around !== void 0 || preview !== void 0) {
      check(true);
    }
    if (changed) {
      rechecks.get(instance)?.forEach((recheck) => recheck());
    }
  });
  const selected = selectedKeys(part, props);
  React10.useLayoutEffect(() => {
    const recheck = () => check(true, true);
    let all = rechecks.get(instance);
    if (!all) {
      rechecks.set(instance, all = /* @__PURE__ */ new Set());
    }
    all.add(recheck);
    const unsubscribe = subscribe(
      part,
      () => {
        if (!handing?.pending.has(last)) {
          check(false);
        }
      },
      last.current.props
    );
    return () => {
      all.delete(recheck);
      unsubscribe();
    };
  }, [part, selected, check]);
  return { part, rendered: rendered2, state };
}
var kindOf = (spec) => typeof spec === "object" ? spec.kind : spec;
var fromOf = (spec, key) => {
  if (typeof spec !== "object") {
    return void 0;
  }
  const [slot, prop = key] = spec.from.split(".");
  return { slot, prop };
};
var pascal = (name) => name.replace(/(^|-)(\w)/g, (_, _dash, char) => char.toUpperCase());
function split(props, schema) {
  const named2 = {};
  const rest = {};
  for (const key in props) {
    ;
    (key in schema ? named2 : rest)[key] = props[key];
  }
  return [named2, rest];
}
var scopes = /* @__PURE__ */ new WeakMap();
function scopeOf(primitive) {
  let scope = scopes.get(primitive);
  if (!scope) {
    scopes.set(
      primitive,
      scope = {
        context: React10.createContext(null),
        provides: /* @__PURE__ */ new Set(),
        keyed: /* @__PURE__ */ new Set()
      }
    );
  }
  return scope;
}
function HandleScope({
  handle,
  children
}) {
  const { context } = scopeOf(handle.primitive);
  const scope = React10.useMemo(() => ({ handle, around: {} }), [handle]);
  return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(context.Provider, { value: scope, children });
}
function useNearest(primitive) {
  return React10.useContext(scopeOf(primitive).context)?.handle;
}
function useHandle(primitive) {
  const handle = useNearest(primitive);
  if (!handle) {
    throw new Error(
      `The ${primitive.name} parts must be used inside their root.`
    );
  }
  return handle;
}
var reused = /* @__PURE__ */ new WeakMap();
var baseScopes = /* @__PURE__ */ new WeakMap();
function baseScopeOf(owner) {
  let scope = baseScopes.get(owner);
  if (!scope) {
    scope = { handle: owner, around: {} };
    baseScopes.set(owner, scope);
  }
  return scope;
}
var emptySlotProps = Object.freeze({});
function usePart(handle, slot, slotProps, props = {}, tag = "div") {
  const primitive = typeof handle === "function" ? handle : handle.primitive;
  const { context, provides, keyed } = scopeOf(primitive);
  const scope = React10.useContext(context);
  const owner = typeof handle === "function" ? scope?.handle : handle;
  if (!owner) {
    throw new Error(
      `The ${primitive.name} ${slot} part must be used inside its root.`
    );
  }
  const render = props.render;
  const inside = scope?.handle === owner ? scope : baseScopeOf(owner);
  const provided = provides.has(slot) ? {
    handle: owner,
    around: {
      ...inside.around,
      [slot]: keyed.has(slot) ? { ...slotProps, value: slotProps.id } : slotProps
    },
    shown: { ...inside.shown, [slot]: slotProps }
  } : inside;
  const needsState = typeof render === "function" || typeof props.className === "function" || typeof props.style === "function" || typeof props.children === "function";
  const { part, rendered: rendered2, state } = usePartState(
    owner,
    slot,
    slotProps,
    provided.shown,
    needsState,
    render,
    props.id
  );
  React10.useLayoutEffect(
    () => () => {
      if (part.el) {
        ref(part, host)(null);
      }
    },
    [part]
  );
  React10.useInsertionEffect(() => {
    if (part.props !== slotProps) {
      renderedProps.set(part, slotProps);
    }
  });
  React10.useLayoutEffect(() => {
    const kept2 = reused.get(part);
    if (kept2?.shows.has(rendered2)) {
      kept2.committed = rendered2;
    }
  });
  const kept = reused.get(part);
  if (kept?.committed && kept.tag === tag && rendered2.present && typeof render !== "function" && typeof props.children !== "function" && sameAttrs(kept.props, props) && sameAttrs(kept.slotProps, slotProps) && sameAttrs(kept.attrs, rendered2.attrs) && [...kept.read].every(
    (key) => sameSlotState(rendered2.snapshot[key], kept.snapshot[key])
  )) {
    for (const key of kept.read) {
      void state[key];
    }
    kept.shows.add(rendered2);
    return provided === scope ? kept.element : /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(context.Provider, { value: provided, children: kept.element });
  }
  const merged = rendered2.present ? elementPropsFromAttrs(
    part,
    rendered2.attrs,
    props,
    rendered2.userId,
    true
  ) : void 0;
  const element = merged ? renderElement(tag, merged, render, state) : null;
  if (merged) {
    reused.set(part, {
      shows: new WeakSet([rendered2]),
      tag,
      props,
      slotProps,
      attrs: rendered2.attrs,
      snapshot: rendered2.snapshot,
      read: new Set(rendered2.read),
      element
    });
  } else {
    reused.delete(part);
  }
  if (provided === scope) {
    return element;
  }
  return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(context.Provider, { value: provided, children: element });
}
function createParts(primitive, tags) {
  const schema = schemaOf(primitive);
  const { context, provides, keyed } = scopeOf(primitive);
  for (const [slot, props] of Object.entries(schema.slots)) {
    for (const key in props) {
      const from = fromOf(props[key], key);
      if (from) {
        provides.add(from.slot);
      }
      if (kindOf(props[key]) === "key") {
        keyed.add(slot);
      }
    }
  }
  const name = pascal(primitive.name ?? "");
  const parts3 = {};
  const rootOwn = schema.slots.root ?? {};
  const hasRootOwn = Object.keys(rootOwn).length > 0;
  function Root(props) {
    const [options, rest] = split(props, schema.options);
    const handle = usePrimitive(
      primitive,
      options
    );
    if (tags.root) {
      const [slotProps, elementRest] = hasRootOwn ? split(rest, rootOwn) : [emptySlotProps, rest];
      return usePart(handle, "root", slotProps, elementRest, tags.root);
    }
    return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(HandleScope, { handle, children: props.children });
  }
  Root.displayName = name;
  parts3.Root = Root;
  for (const [slot, tag] of Object.entries(tags)) {
    if (slot === "root") {
      continue;
    }
    const own2 = schema.slots[slot] ?? {};
    const ownKeys = Object.keys(own2);
    const ids = ownKeys.filter((key2) => kindOf(own2[key2]) === "id");
    const key = ownKeys.find((key2) => kindOf(own2[key2]) === "key");
    const froms = [];
    for (const prop of ownKeys) {
      const spec = own2[prop];
      const from = fromOf(spec, prop);
      if (from) {
        froms.push({
          prop,
          slot: from.slot,
          fromProp: from.prop,
          required: !!spec.required
        });
      }
    }
    const hasOwn2 = ownKeys.length > 0;
    const needsScope = key !== void 0 || froms.length > 0;
    const Part = !hasOwn2 ? (props) => usePart(
      primitive,
      slot,
      emptySlotProps,
      props,
      tag
    ) : (props) => {
      const [slotProps, rest] = split(props, own2);
      if (props.id !== void 0) {
        rest.id = props.id;
      }
      for (const idKey of ids) {
        const id = React10.useId();
        slotProps[idKey] ?? (slotProps[idKey] = id);
      }
      if (needsScope) {
        const scope = React10.useContext(context);
        if (key) {
          slotProps.id ?? (slotProps.id = scope?.handle.api?.internal.keyOf(slotProps[key]));
        }
        for (const entry of froms) {
          if (slotProps[entry.prop] !== void 0) {
            continue;
          }
          const around = scope?.around[entry.slot];
          if (!around && entry.required) {
            throw new Error(
              `<${Part.displayName}> must be used inside <${name}${pascal(entry.slot)}>.`
            );
          }
          slotProps[entry.prop] = around?.[entry.fromProp];
        }
      }
      return usePart(
        primitive,
        slot,
        slotProps,
        rest,
        tag
      );
    };
    Part.displayName = name + pascal(slot);
    parts3[pascal(slot)] = Part;
  }
  return parts3;
}
function useAround(primitive, slot) {
  return React10.useContext(scopeOf(primitive).context)?.around[slot];
}
function sharesProps(primitive, slot) {
  scopeOf(primitive).provides.add(slot);
}

// node_modules/@ui-sdk/react/dist/button.js
function Button({
  disabled,
  focusableWhenDisabled,
  type,
  pendingAnnouncement,
  debug: debug2,
  onClick,
  render,
  ...props
}) {
  const button2 = usePrimitive(button, {
    disabled,
    focusableWhenDisabled,
    type,
    pendingAnnouncement,
    debug: debug2
  });
  const press2 = (event) => {
    button2.api.internal.press(
      event.nativeEvent,
      (details) => onClick?.(event, details)
    );
    if (event.nativeEvent.defaultPrevented && !event.isDefaultPrevented()) {
      event.preventDefault();
    }
  };
  return usePart(
    button2,
    "root",
    {},
    {
      ...props,
      render: (root, state) => renderElement("button", { ...root, onClick: press2 }, render, state)
    },
    "button"
  );
}

// node_modules/@ui-sdk/core/dist/foundation/popups/popup-hover-presets.js
var tooltipPreset = {
  payload: createPopupPayload,
  behavior: "tooltip",
  role: "tooltip",
  side: "top",
  delay: 600,
  closeDelay: 0,
  focusDelay: 0,
  placement,
  hover: hoverOpening,
  focus: focusOpening,
  group: warmGroup,
  resetStyles: styleReset
};

// node_modules/@ui-sdk/core/dist/foundation/popups/popup-slots.js
function triggerKeydown(internal, event, el, key, props) {
  if (internal.press?.keydown(event, el, key, props) || internal.focus?.keydown(event)) {
    return;
  }
  internal.popup.triggerKeydown(event);
}
function contentKeydown(internal, event, el) {
  if (ownsEvent(el, event)) {
    internal.popup.keydown(event);
  }
}
function bindPopupContent(el, internal, key, part) {
  const {
    preset,
    control,
    contentProps,
    triggerElement: triggerElement2,
    element,
    popup,
    press: press2,
    rules,
    presentation
  } = internal;
  const { placement: placement2 } = preset;
  preset.resetStyles?.bind(el);
  const inline = !!contentProps(key).inline;
  return (presentation ?? popup).bind(el, {
    inline,
    // What it's placed against: a controller's anchor, the content's, or the trigger.
    anchor: () => control.anchor() ?? placement2?.anchor(el, contentProps().anchor, triggerElement2),
    // Props are read on every check, so a new side applies while open.
    position: placement2 && !inline ? () => placement2.options(
      contentProps(key),
      { side: preset.side, align: "center" },
      element("arrow")
    ) : void 0,
    rendered: part && ((listener) => onProps(part, listener)),
    // Where focus goes once the popup and its children have bound. Hover content takes none.
    initialFocus: press2 && (() => press2.initialFocus(
      popup.element(),
      contentProps().initialFocus,
      rules?.preferredFocus
    )),
    chosenFocus: press2 && (() => (contentProps().initialFocus ?? "auto") !== "auto"),
    backdrop: () => element("backdrop"),
    ...rules?.bind?.()
  });
}
function bindTrigger(store, key, next) {
  if (store.get().trigger === null) {
    store.set({ trigger: key });
  }
  return () => {
    if (store.get().trigger === key && !store.get().open) {
      store.set({ trigger: next?.(key) ?? null });
    }
  };
}
function popupTrigger(slot) {
  return slot({
    props: {
      id: "id",
      disabled: "boolean",
      focusableWhenDisabled: "boolean",
      payload: "value"
    },
    state: (state, { key, props }) => ({
      open: state.open && (state.trigger === null || state.trigger === key),
      disabled: !!props.disabled
    }),
    // What the trigger says it opens comes from the feature that opens it: a
    // press's button, or a hover's link that a tooltip describes.
    attrs: (state, { id, key, props, api }) => {
      const { press: press2, focus, role } = api.internal;
      return (press2 ?? focus)?.triggerAttrs(state, id, key, props, role) ?? {};
    },
    on: {
      pointerenter: (event, { api, key, props }) => !props.disabled && api.internal.hover?.enter(event, key, props.payload),
      pointerleave: (event, { api }) => api.internal.hover?.leave(event),
      focusin: (event, { api, key, props }) => !props.disabled && api.internal.focus?.enter(key, props.payload, event),
      focusout: (event, { api }) => api.internal.focus?.leave(event),
      keydown: (event, { api, el, key, props }) => el && triggerKeydown(api.internal, event, el, key, props)
    },
    press: ({ api, key, props }, event) => api.internal.press?.press(key, props, event),
    bind(el, { api, key, id, store }) {
      if (dev) {
        checkName(el, "The trigger", { component: api.internal.label, id });
      }
      const unbind = bindTrigger(store, key, api.internal.nextTrigger);
      if (store.get().trigger === key && !el.hasAttribute("id")) {
        el.id = `${id}-trigger`;
      }
      return unbind;
    }
  });
}
function popupContent(slot) {
  return slot({
    props: {
      side: "string",
      align: "string",
      sideOffset: "number",
      alignOffset: "number",
      collisionPadding: "number",
      container: "value",
      arrowPadding: "number",
      anchor: "string",
      initialFocus: "string",
      finalFocus: "string",
      keepMounted: "boolean"
    },
    connect: registerPopupElement,
    role: (state, { api }) => api.internal.role,
    roles: ["dialog", "alertdialog", "menu", "tooltip"],
    // Only Tab: a menu built on these parts brings its own arrow keys.
    keys: ["Tab"],
    state: (state) => ({
      open: state.open,
      modal: state.modal,
      presentation: state.presentation,
      payload: state.payload
    }),
    present: (state, { props, api }) => state.mounted || !!props.keepMounted || api.internal.role === "tooltip",
    attrs: (state, { id, api }) => {
      const { role, press: press2, triggerName: triggerName2 } = api.internal;
      return {
        ...popupContentAttrs(state, id),
        // A tooltip never takes focus, so it needs no tabindex.
        tabindex: role === "tooltip" ? void 0 : "-1",
        ...press2?.contentAttrs(state, id, role),
        ...triggerName2?.contentAttrs(state, id)
      };
    },
    on: {
      keydown: (event, { api, el }) => el && contentKeydown(api.internal, event, el),
      pointerenter: (event, { api }) => api.internal.hover?.enter(event),
      pointerleave: (event, { api }) => api.internal.hover?.leaveContent(event)
    },
    bind(el, part) {
      settleFlag(part.store, "titled");
      const name = () => {
        const named2 = el.hasAttribute("aria-label");
        if (named2 !== !!part.store.get().named) {
          later(part.store, (draft) => {
            draft.named = named2;
          });
        }
      };
      name();
      const observer = new MutationObserver(name);
      observer.observe(el, { attributeFilter: ["aria-label"] });
      const unbind = bindPopupContent(el, part.api.internal, part.key, part);
      return () => {
        observer.disconnect();
        unbind?.();
      };
    }
  });
}
function popupViewport(slot) {
  return slot({ present: (state) => state.presentation === "sheet" });
}
function popupTitle(slot) {
  return slot({
    attrs: (state, { id }) => ({ id: `${id}-title` }),
    bind: (el, { store }) => flagWhileBound(store, "titled", { now: true })
  });
}
function popupDescription(slot) {
  return slot({
    attrs: (state, { id }) => ({ id: `${id}-description` }),
    bind: (el, { store }) => flagWhileBound(store, "described", { now: true })
  });
}
function popupClose(slot) {
  return slot({
    attrs: () => ({ type: "button" }),
    press: ({ api }, event) => api.internal.control.hide({ reason: "close-press", event })
  });
}
function popupArrow(slot) {
  return slot({
    state: (state) => ({ open: state.open }),
    attrs: (state) => ({ "aria-hidden": "true", ...openAttrs(state.open) }),
    // An arrow that binds after its popup was placed, like one Svelte binds
    // after the content, points at the trigger at once.
    bind(_, { api }) {
      api.internal.popup.checkPlacement();
    }
  });
}

// node_modules/@ui-sdk/core/dist/components/tooltip/tooltip.js
var labels2 = (state) => (state.type ?? (state.unnamed ? "label" : "description")) === "label";
function hasOwnName(el, contentId) {
  const labelledby = el.getAttribute("aria-labelledby");
  return !!el.getAttribute("aria-label")?.trim() || !!labelledby && labelledby !== contentId || !!el.getAttribute("title")?.trim() || !!textOf(el).trim() || !!el.querySelector("img[alt]:not([alt=''])");
}
function readText(el, spoken) {
  let text = "";
  for (const node of el.childNodes) {
    if (node.nodeType === Node.TEXT_NODE) {
      text += node.nodeValue;
    } else if (node.nodeType === Node.ELEMENT_NODE && !(spoken && isHiddenPart(node))) {
      const inner = readText(node, spoken);
      text += inner.trim() && apart(node, inner) ? ` ${inner} ` : inner;
    }
  }
  return text;
}
var isHiddenPart = (el) => el.hasAttribute("hidden") || el.getAttribute("aria-hidden") === "true";
var collapse2 = (text) => text.replace(/\s+/g, " ").trim();
var spokenText = (content) => collapse2(readText(content, true));
function labelContent(el) {
  let written = null;
  const write = () => {
    const current = el.getAttribute("aria-label");
    if (current !== null && current !== written) {
      return;
    }
    const spoken = spokenText(el);
    const label = spoken === collapse2(readText(el, false)) ? null : spoken;
    if (label === written) {
      return;
    }
    written = label;
    if (label === null) {
      el.removeAttribute("aria-label");
    } else {
      el.setAttribute("aria-label", label);
    }
  };
  write();
  const observer = new MutationObserver(write);
  observer.observe(el, {
    subtree: true,
    childList: true,
    characterData: true,
    attributeFilter: ["aria-hidden", "hidden"]
  });
  return () => {
    observer.disconnect();
    if (written !== null && el.getAttribute("aria-label") === written) {
      el.removeAttribute("aria-label");
    }
  };
}
function tooltipApiBody(context) {
  const { store, options } = context;
  const popup = createPopup(context, { preset: tooltipPreset });
  const { control, hover, group } = popup.internal;
  let pressed = false;
  let announcing = false;
  let wasOpen = store.get().open;
  store.subscribe(() => {
    const { open } = store.get();
    if (open === wasOpen) {
      return;
    }
    wasOpen = open;
    if (open) {
      store.set({ instant: !!group?.instant() });
    }
    if (open && announcing) {
      queueMicrotask(() => {
        const content = popup.internal.popup.element();
        if (content) {
          announce(spokenText(content), { doc: content.ownerDocument });
        }
      });
    }
    announcing = false;
  });
  function press2(key, payload, event, el) {
    const by = openerOf(event);
    if (options().toggleable) {
      if (store.get().open && popup.internal.popup.opener() !== "hover") {
        return control.hide({ reason: "trigger-press", event });
      }
      if (options().disabled) {
        return;
      }
      announcing = !store.get().open;
      control.show({
        event,
        by,
        reason: "trigger-press",
        trigger: key,
        payload
      });
      return;
    }
    if (options().closeOnPress === false || el?.getAttribute("aria-disabled") === "true") {
      return;
    }
    hover?.clear();
    pressed = !!event && by !== "keyboard";
    control.hide({ reason: "trigger-press", event });
  }
  return {
    ...popup,
    internal: Object.assign(popup.internal, {
      tooltipPress: press2,
      enter(event, key, payload) {
        if (!pressed) {
          hover?.enter(event, key, payload);
        }
      },
      leave(event) {
        pressed = false;
        hover?.leave(event);
      }
    })
  };
}
var tooltipApi = tooltipApiBody;
var tooltipPrimitive = /* @__PURE__ */ definePrimitive({
  name: "tooltip",
  options: {
    container: "value",
    open: "boolean",
    defaultOpen: "boolean",
    onOpenChange: "callback",
    onOpenChangeComplete: "callback",
    onPayloadChange: "callback",
    delay: "number",
    closeDelay: "number",
    disabled: "boolean",
    toggleable: "boolean",
    closeOnPress: "boolean",
    type: "string",
    shortcut: "string",
    controller: "value"
  },
  state: (options) => ({
    ...popupState(options),
    instant: false,
    unnamed: false,
    type: options.type,
    shortcut: options.shortcut,
    apple: initialApple()
  }),
  // Closed and on its own, it waits for its trigger to be hovered or focused.
  asleep: (options) => options.open === void 0 && !options.defaultOpen && !options.controller,
  sync: (options) => ({
    ...options.open !== void 0 && { open: options.open },
    type: options.type,
    shortcut: options.shortcut
  }),
  api: tooltipApi,
  slots: (slot) => {
    const trigger = popupTrigger(slot);
    const content = popupContent(slot);
    return {
      // A popup trigger that the tooltip names or describes, with its own
      // presses. No open attributes: the trigger is often another component's
      // trigger too, like a menu's, and those are its own.
      trigger: slot({
        ...trigger,
        props: { id: "id", payload: "value" },
        state: (state, { key }) => ({
          open: state.open && (state.trigger === null || state.trigger === key)
        }),
        attrs: (state, { id, key }) => {
          const active2 = state.trigger === null || state.trigger === key;
          const label = labels2(state);
          return {
            type: "button",
            "aria-labelledby": label ? `${id}-content` : void 0,
            "aria-describedby": !label && active2 ? `${id}-content` : void 0,
            "aria-keyshortcuts": state.shortcut ? ariaKeyshortcuts(state.shortcut, state.apple) : void 0
          };
        },
        on: {
          ...trigger.on,
          pointerenter: (event, { api, key, props }) => api.internal.enter(event, key, props.payload),
          pointerleave: (event, { api }) => api.internal.leave(event)
        },
        press: ({ api, key, props, el }, event) => api.internal.tooltipPress(key, props.payload, event, el),
        // Asleep too, since the trigger is named or described before it's hovered or focused.
        bind: void 0,
        asleep(el, { key, store, id }) {
          if (dev) {
            checkName(el, "The trigger", { component: "tooltip", id });
          }
          const unbind = bindTrigger(store, key);
          trackInput();
          let bound = true;
          let unwatch;
          queueMicrotask(() => {
            const state = store.get();
            const change = {};
            if (state.trigger === key) {
              change.unnamed = !hasOwnName(el, `${id}-content`);
            }
            if (state.apple !== isApple()) {
              if (state.shortcut) {
                change.apple = isApple();
              } else if (bound) {
                unwatch = store.subscribe(() => {
                  if (store.get().shortcut) {
                    unwatch();
                    adoptPlatform(store);
                  }
                });
              }
            }
            if (change.unnamed !== void 0 || change.apple !== void 0) {
              store.set(change);
            }
          });
          const unname = dev ? nameFrom(el, () => labels2(store.get())) : void 0;
          if (el.matches(":disabled")) {
            warn(
              "The trigger is a disabled button, which keyboard users can't reach, so they never see its tooltip. Use aria-disabled and ignore its presses instead, as the Tooltip docs show under Disabled buttons.",
              { component: "tooltip", id }
            );
          }
          return () => {
            bound = false;
            unwatch?.();
            unname?.();
            unbind();
          };
        }
      }),
      // `createPopup`'s content, always in the page so its trigger is named or
      // described before focus reaches it, which says when it opened at once.
      content: slot({
        ...content,
        props: {
          side: "string",
          align: "string",
          sideOffset: "number",
          alignOffset: "number",
          collisionPadding: "number",
          container: "value",
          arrowPadding: "number",
          anchor: "string"
        },
        state: (state) => ({
          open: state.open,
          instant: state.instant,
          payload: state.payload
        }),
        // Read without the api, which an asleep tooltip doesn't have yet.
        role: "tooltip",
        present: () => true,
        attrs: (state, { id }) => ({
          ...popupContentAttrs(state, id),
          tabindex: void 0,
          "data-instant": state.instant ? "" : void 0
        }),
        asleep: (el) => labelContent(el),
        bind(el, part) {
          part.api.internal.group?.join();
          return content.bind(el, part);
        }
      }),
      arrow: popupArrow(slot),
      // Without keys of its own, it shows the tooltip's shortcut, which names its
      // trigger before the tooltip wakes, and so writes its keys asleep too.
      shortcut: shortcutSlot(slot, (state) => state.shortcut)
    };
  },
  agent: { actions: ["setOpen"] }
});
var tooltip = tooltipPrimitive;

// node_modules/@ui-sdk/react/dist/tooltip.js
var React13 = __toESM(require_react(), 1);

// node_modules/@ui-sdk/react/dist/popup.js
var React12 = __toESM(require_react(), 1);
var import_react_dom = __toESM(require_react_dom(), 1);

// node_modules/@ui-sdk/react/dist/controller-target.js
var React11 = __toESM(require_react(), 1);
var controlled = /* @__PURE__ */ new WeakMap();
function controlledEntry(controller) {
  let entry = controlled.get(controller);
  if (!entry) {
    controlled.set(
      controller,
      entry = { value: void 0, listeners: /* @__PURE__ */ new Set() }
    );
  }
  return entry;
}
var noController = () => () => {
};
function useControllerTarget(controller, nearest) {
  const subscribe2 = React11.useCallback(
    (listener) => {
      if (!controller) {
        return () => {
        };
      }
      const { listeners } = controlledEntry(controller);
      listeners.add(listener);
      return () => {
        listeners.delete(listener);
      };
    },
    [controller]
  );
  const read = () => controller ? controlled.get(controller)?.value : void 0;
  return React11.useSyncExternalStore(
    controller ? subscribe2 : noController,
    read,
    () => void 0
  ) ?? nearest;
}
function useControllerEntry(controller, value) {
  React11.useLayoutEffect(() => {
    if (!controller) {
      return;
    }
    const entry = controlledEntry(controller);
    entry.value = value;
    entry.listeners.forEach((listener) => listener());
    return () => {
      if (entry.value !== value) {
        return;
      }
      entry.value = void 0;
      entry.listeners.forEach((listener) => listener());
    };
  }, [controller, value]);
}

// node_modules/@ui-sdk/react/dist/popup.js
var import_jsx_runtime7 = __toESM(require_jsx_runtime(), 1);
var InheritedContainer = React12.createContext(void 0);
function usePopupContainer(own2) {
  const inherited = React12.useContext(InheritedContainer);
  return own2 ?? inherited;
}
function useOwnContainer(own2, root) {
  const fromRoot = React12.useContext(root);
  return own2 ?? fromRoot;
}
function renderPopup(element, container) {
  return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Popup, { element, container });
}
function Popup({
  element,
  container
}) {
  const target = portalTarget(container);
  const [tree] = React12.useState(followTree);
  React12.useInsertionEffect(() => {
    if (target) {
      tree.placed(target);
    }
  }, [tree, target]);
  const part = element;
  const tracked = React12.cloneElement(part, {
    ref: mergeRefs(part.props.ref ?? null, tree.track)
  });
  const content = container ? /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(InheritedContainer.Provider, { value: container, children: tracked }) : tracked;
  return /* @__PURE__ */ (0, import_jsx_runtime7.jsxs)(import_jsx_runtime7.Fragment, { children: [
    /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(TreeEffect, { tree, target }),
    target ? (0, import_react_dom.createPortal)(content, target) : content
  ] });
}
function followTree() {
  let els = [];
  let isShown = false;
  let show;
  let lastBefore = null;
  const hideLater = () => queueMicrotask(() => {
    els = els.filter((el) => el.isConnected);
    if (isShown || show) {
      return;
    }
    const shows = els.map(hide2);
    if (shows.length) {
      show = () => shows.forEach((run) => run());
    }
  });
  const track = (next) => {
    if (next instanceof HTMLElement && !els.includes(next)) {
      els = [...els.filter((el) => el.isConnected), next];
    }
  };
  return {
    // The ref for the popup's element. React lets go of it while the tree is hidden, so it's kept.
    track,
    // Notes the container's last node before the portal appends the popup to it.
    placing(target) {
      lastBefore = target.lastChild;
    },
    // The nodes the portal appended after that one, if the popup rendered
    // any. A render that waits a commit to render an element adds none, and
    // the last node then belongs to someone else. They hide unless the tree shows.
    placed(target) {
      if (target.lastChild === lastBefore) {
        return;
      }
      const first = !lastBefore ? target.firstChild : lastBefore.parentNode === target ? lastBefore.nextSibling : target.lastChild;
      for (let node = first; node; node = node.nextSibling) {
        track(node);
      }
      if (!isShown) {
        hideLater();
      }
    },
    shown() {
      isShown = true;
      show?.();
      show = void 0;
    },
    hidden() {
      isShown = false;
      hideLater();
    }
  };
}
function TreeEffect({
  tree,
  target
}) {
  React12.useInsertionEffect(() => {
    if (target) {
      tree.placing(target);
    }
  }, [tree, target]);
  React12.useLayoutEffect(() => {
    tree.shown();
    return tree.hidden;
  }, [tree]);
  return null;
}
function hide2(el) {
  const doc = el.ownerDocument;
  if (el.contains(doc.activeElement)) {
    ;
    doc.activeElement.blur();
  }
  for (const popover of [
    el,
    ...el.querySelectorAll("[popover]")
  ]) {
    try {
      popover.hidePopover();
    } catch {
    }
  }
  const { style } = el;
  if (style.display === "none") {
    return () => {
    };
  }
  const value = style.getPropertyValue("display");
  const priority = style.getPropertyPriority("display");
  style.setProperty("display", "none", "important");
  return () => style.setProperty("display", value, priority);
}
function sheetViewport(popup, render) {
  return (props, state) => {
    const element = renderElement("div", props, render, state);
    return presentIn(popup, "viewport") ? /* @__PURE__ */ (0, import_jsx_runtime7.jsx)("div", { ...slotIn(popup, "viewport", {}), children: element }) : element;
  };
}
var SheetHeaderContext = /* @__PURE__ */ React12.createContext([null, () => {
}]);
function sheetHeader(popup, setHeader) {
  return presentIn(popup, "header") ? /* @__PURE__ */ (0, import_jsx_runtime7.jsx)("div", { ...slotIn(popup, "header", {}, { ref: setHeader }) }) : null;
}
function inSheetHeader(element, header) {
  return header ? (0, import_react_dom.createPortal)(element, header) : element;
}
function Connected({
  primitive,
  controller,
  fallback,
  children
}) {
  const nearest = useNearest(primitive);
  const handle = useControllerTarget(controller, nearest);
  if (!handle) {
    return fallback();
  }
  return controller ? /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(HandleScope, { handle, children }) : children;
}

// node_modules/@ui-sdk/react/dist/tooltip.js
var import_jsx_runtime8 = __toESM(require_jsx_runtime(), 1);
var parts = createParts(tooltip, { trigger: "button", arrow: "div" });
var ContainerContext = React13.createContext(void 0);
var InTriggerContext = React13.createContext(false);
function Tooltip({ children, container, ...options }) {
  const handle = usePrimitive(tooltip, options);
  useControllerEntry(options.controller, handle);
  return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(HandleScope, { handle, children: /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(ContainerContext.Provider, { value: container, children }) });
}
function TooltipTrigger({ controller, ...props }) {
  const { payload: _, render, ...rest } = props;
  const unconnected = () => renderElement("button", { type: "button", ...rest }, render, {
    open: false
  });
  return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(InTriggerContext.Provider, { value: true, children: /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
    Connected,
    {
      primitive: tooltip,
      controller,
      fallback: unconnected,
      children: /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(parts.Trigger, { ...props })
    }
  ) });
}
function TooltipContent({
  side,
  align,
  sideOffset,
  alignOffset,
  collisionPadding,
  arrowPadding,
  anchor,
  container,
  ...props
}) {
  const target = usePopupContainer(useOwnContainer(container, ContainerContext));
  const content = {
    side,
    align,
    sideOffset,
    alignOffset,
    collisionPadding,
    arrowPadding,
    anchor
  };
  const element = usePart(
    tooltip,
    "content",
    content,
    props
  );
  return element && renderPopup(element, target);
}
var TooltipArrow = parts.Arrow;

// src/desktop/componentes/Botao.tsx
var React14 = __toESM(require_react(), 1);
var import_jsx_runtime9 = __toESM(require_jsx_runtime(), 1);
var BASE = "tw:inline-flex tw:h-campo tw:shrink-0 tw:items-center tw:justify-center tw:gap-1.5 tw:rounded-md tw:border tw:px-2.5 tw:text-passo tw:font-medium tw:whitespace-nowrap tw:outline-none tw:select-none tw:focus-visible:shadow-foco tw:data-disabled:opacity-55 tw:data-pending:opacity-70";
var VARIANTES = {
  primario: "tw:border-accent tw:bg-accent tw:text-on-accent tw:hover:bg-accent-strong tw:focus-visible:border-accent-strong",
  padrao: "tw:border-line-strong tw:bg-paper tw:text-ink tw:hover:bg-hover tw:focus-visible:border-accent",
  perigo: "tw:border-danger-line tw:bg-paper tw:text-danger tw:hover:bg-danger-soft tw:focus-visible:border-danger",
  discreto: "tw:border-transparent tw:text-ink tw:hover:bg-hover tw:focus-visible:border-accent",
  comando: "tw:h-7 tw:rounded-sm tw:border-transparent tw:px-2 tw:text-ink tw:hover:bg-hover tw:focus-visible:border-accent",
  comandoPrimario: "tw:h-7 tw:rounded-sm tw:border-accent tw:bg-accent tw:px-2 tw:text-on-accent tw:hover:bg-accent-strong tw:focus-visible:border-accent-strong",
  comandoPerigo: "tw:h-7 tw:rounded-sm tw:border-transparent tw:px-2 tw:text-danger tw:hover:bg-danger-soft tw:focus-visible:border-danger"
};
var NaBarra = React14.createContext(false);
var NaBarraDeComandos = NaBarra.Provider;
var NA_BARRA = {
  primario: "comandoPrimario",
  padrao: "comando",
  discreto: "comando",
  perigo: "comandoPerigo"
};
function classesDoBotao(variante = "padrao") {
  return cx(BASE, VARIANTES[variante]);
}
var DICA = "tw:max-w-64 tw:rounded-md tw:bg-side tw:px-2 tw:py-1 tw:text-cromado-rotulo tw:text-side-ink tw:shadow-flutuante";
function Botao({ variante: pedida = "padrao", icone: proprio, atalho, teclaOculta, motivo, className, children, disabled, ...resto }) {
  const naBarra = React14.useContext(NaBarra);
  const variante = naBarra ? NA_BARRA[pedida] ?? pedida : pedida;
  const icone = proprio ?? (naBarra && typeof children === "string" ? iconeDoComando("", children) : void 0);
  const botao = React14.useRef(null);
  const dica = useShortcutHint(atalho ?? "");
  useAtalho(atalho, () => botao.current?.click(), typeof children === "string" ? children : void 0);
  const pronto = /* @__PURE__ */ (0, import_jsx_runtime9.jsxs)(
    Button,
    {
      ...resto,
      ref: botao,
      disabled,
      focusableWhenDisabled: true,
      "aria-keyshortcuts": atalho ? dica.ariaKeyshortcuts : void 0,
      "data-variante": variante,
      title: teclaOculta && atalho ? (typeof children === "string" ? children : resto["aria-label"] ?? "") + " (" + dica.text + ")" : resto.title,
      className: cx(BASE, VARIANTES[variante], naBarra && variante === "comandoPrimario" && "tw:order-first", className),
      children: [
        icone && /* @__PURE__ */ (0, import_jsx_runtime9.jsx)(Icone, { nome: icone }),
        children,
        atalho && !teclaOculta && /* @__PURE__ */ (0, import_jsx_runtime9.jsx)(Tecla, { atalho, sobreAcento: variante === "primario" || variante === "comandoPrimario" })
      ]
    }
  );
  if (!disabled || !motivo) return pronto;
  return /* @__PURE__ */ (0, import_jsx_runtime9.jsxs)(Tooltip, { children: [
    /* @__PURE__ */ (0, import_jsx_runtime9.jsx)(TooltipTrigger, { render: pronto }),
    /* @__PURE__ */ (0, import_jsx_runtime9.jsx)(TooltipContent, { side: "bottom", align: "start", sideOffset: 4, className: DICA, children: motivo })
  ] });
}

// node_modules/@maskito/core/index.esm.js
function getContentEditableSelection(element) {
  const { anchorOffset = 0, focusOffset = 0 } = element.ownerDocument.getSelection() || {};
  const from = Math.min(anchorOffset, focusOffset);
  const to = Math.max(anchorOffset, focusOffset);
  return [from, to];
}
function setContentEditableSelection(element, [from, to]) {
  const document2 = element.ownerDocument;
  const range = document2.createRange();
  range.setStart(element.firstChild || element, Math.min(from, element.textContent?.length ?? 0));
  range.setEnd(element.lastChild || element, Math.min(to, element.textContent?.length ?? 0));
  const selection = document2.getSelection();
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
    const [leadingSpaces2] = valueAfterSelectionStart.match(LEADING_SPACES_REG) || [
      ""
    ];
    const nearestWordEndIndex = valueAfterSelectionStart.trimStart().search(SPACE_REG);
    return [
      from,
      nearestWordEndIndex === -1 ? value.length : from + leadingSpaces2.length + nearestWordEndIndex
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
var roots2 = /* @__PURE__ */ new WeakSet();
function holdRoot(el) {
  roots2.add(el);
  return () => roots2.delete(el);
}
function fieldOf(el) {
  const slotted = el.closest('[data-slot="field"]');
  for (let node = el; node && node !== slotted; node = node.parentElement) {
    if (roots2.has(node)) {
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
  const { disabled, required: required2, focused, invalid, valid: valid2 } = fieldState(state, api);
  return {
    "data-disabled": disabled ? "" : void 0,
    "data-required": required2 ? "" : void 0,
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
function references2(state, api) {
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
  const { labels: labels3, descriptions, errors } = references2(state, api);
  const described = [props.describedBy, ...descriptions, ...errors].filter(
    Boolean
  );
  const id = props.id ?? fallback;
  const named2 = state.namedByContent && labels3.length ? [...labels3, id] : labels3;
  return {
    id,
    // Also set beside a native <label for>, so labels that aren't one, and
    // controls a <label> can't point at, are named too.
    "aria-labelledby": named2.length ? named2.join(" ") : void 0,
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
    const { id: _id, ...attrs2 } = controlAttrs(
      state,
      api,
      { id: control.id, describedBy },
      fieldControlId(api.id)
    );
    const { descriptions, errors } = references2(state, api);
    added = /* @__PURE__ */ new Set([...descriptions, ...errors]);
    const next = /* @__PURE__ */ new Map();
    for (const [name2, value] of Object.entries(attrs2)) {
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
    const named2 = submitterOf(control, root);
    const own2 = named2?.getAttribute("name");
    if (!named2 || own2 != null && (gave?.el !== named2 || own2 !== gave.name)) {
      return;
    }
    if (name) {
      named2.setAttribute("name", name);
    } else if (own2 != null) {
      named2.removeAttribute("name");
    }
    gave = { el: named2, name };
  };
  const release3 = (control) => {
    for (const [name, value] of written) {
      const now = control.getAttribute(name);
      if (name === "aria-describedby") {
        const own2 = (now ?? "").split(/\s+/).filter((id) => id && !added.has(id)).join(" ");
        if (own2) {
          control.setAttribute(name, own2);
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
    if (current && records.some((record2) => record2.attributeName === "id")) {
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
      release3(current);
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
function descriptionId(parts3, id, key) {
  const first = [...parts3].find((part) => part.slot === "description")?.key;
  return !key || first === key ? `${id}-description` : `${id}-description-${key}`;
}

// node_modules/@ui-sdk/core/dist/components/field/field-set.js
function registerById(el, register2) {
  let id = el.id;
  let unregister = register2(id);
  if (typeof MutationObserver === "undefined") {
    return () => unregister();
  }
  const observer = new MutationObserver(() => {
    if (el.id === id) {
      return;
    }
    id = el.id;
    unregister();
    unregister = register2(id);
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
  const { id, store, element, parts: parts3 } = context;
  let root;
  const shown = () => store.get().external ?? store.get().revealed;
  const disabled = () => store.get().disabled || store.get().formDisabled;
  const invalid = () => store.get().external ?? !store.get().validity.valid;
  const errorInPage = () => {
    const state = store.get();
    for (const part of parts3()) {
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
    const first = holder ?? [...parts3()].find(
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
    const required2 = controls.some(isRequired);
    if (required2 !== store.get().required) {
      store.set({ required: required2 });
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
      descriptionId: (key) => descriptionId(parts3(), id, key),
      bindRoot(el) {
        root = el;
        const release3 = holdRoot(el);
        const cleanup = bindRoot(el);
        return () => {
          release3();
          cleanup();
        };
      },
      // A microtask after binding, since Vue binds mid-hydration. Each takes out
      // only its own entry, so two parts sharing an id don't drop each other.
      register(list, partId) {
        let active2 = true;
        let added = false;
        afterBind(() => {
          if (active2) {
            added = true;
            store.set({ [list]: [...store.get()[list], partId] });
          }
        });
        return () => {
          active2 = false;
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
        const textOf2 = () => el.textContent?.replace(/\s+/g, " ").trim() ?? "";
        let silent = quiet;
        let said = "";
        const say = () => {
          const text = textOf2();
          if (!text || text === said) {
            return;
          }
          said = text;
          if (silent) {
            return;
          }
          import("./telas-announce-U3XDCCKK.js").then(
            ({ announce: announce2 }) => el.isConnected && announce2(text, { doc: el.ownerDocument }),
            () => {
            }
          );
        };
        const timer = setTimeout(() => {
          if (silent) {
            said = textOf2();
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
        const namedByContent2 = el instanceof HTMLButtonElement && !el.hasAttribute("role");
        afterBind(
          () => store.set({
            controlId: el.id || null,
            labelable: isLabelable(el) && !namedByContent2,
            namedByContent: namedByContent2
          })
        );
      }
    }
  };
  let queued2 = false;
  const check = () => {
    if (queued2) {
      return;
    }
    queued2 = true;
    queueMicrotask(() => {
      queued2 = false;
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
        if (left || records.some((record2) => record2.type === "attributes")) {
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
var React16 = __toESM(require_react(), 1);

// node_modules/@ui-sdk/react/dist/field-context.js
var React15 = __toESM(require_react(), 1);
var FieldContext = React15.createContext(null);
var noop2 = () => () => {
};
var zero = () => 0;
function useFieldControl(own2) {
  return useJoinField(React15.useContext(FieldContext), own2);
}
function useJoinField(field2, own2) {
  const version2 = field2 ? () => renderVersion(field2.instance) : zero;
  React15.useSyncExternalStore(
    field2 ? field2.instance.subscribe : noop2,
    version2,
    version2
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
        { id: (own2 ?? props).id, describedBy: props["aria-describedby"] },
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
  const rendered2 = resolveLazy(render);
  const own2 = React15.isValidElement(rendered2) ? rendered2.props["aria-describedby"] : void 0;
  if (own2 === void 0 || !React15.isValidElement(rendered2)) {
    return [props, rendered2];
  }
  const element = React15.cloneElement(rendered2, {
    "aria-describedby": void 0
  });
  return [{ ...props, "aria-describedby": own2 }, element];
}
function controlRender(field2, tag, render, after) {
  if (!field2 && !after) {
    return render;
  }
  return (props, state) => {
    const [own2, element] = field2 ? ownDescription(props, render) : [props, render];
    return React15.createElement(
      React15.Fragment,
      null,
      renderElement(tag, field2 ? field2.props(own2) : own2, element, state),
      after
    );
  };
}

// node_modules/@ui-sdk/react/dist/field.js
var import_jsx_runtime10 = __toESM(require_jsx_runtime(), 1);
var DescribedContext = React16.createContext(null);
var outsideRefs = {
  label: (el) => checkFieldOutside(
    el,
    "label",
    "Put the control inside it, or point its `htmlFor` at the control."
  ),
  control: (el) => checkFieldOutside(el, "control")
};
function outside(slot, tag, { render, ...props }) {
  const ref2 = outsideRefs[slot];
  return renderElement(
    tag,
    mergeProps(fieldOutsideAttrs(slot), props, { ref: ref2 }),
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
  debug: debug2,
  ...props
}) {
  const field2 = usePrimitive(field, { name, disabled, invalid, debug: debug2 });
  const context = React16.useMemo(
    () => extendHandle(field2, { name, disabled }),
    [field2, name, disabled]
  );
  return /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(FieldContext.Provider, { value: context, children: /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(DescribedContext.Provider, { value: field2, children: usePart(field2, "root", {}, props, "div") }) });
}
function FieldLabel(props) {
  const field2 = React16.useContext(FieldContext);
  if (!field2) {
    return outside("label", "label", props);
  }
  return /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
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
  const described = React16.useContext(DescribedContext);
  const made = React16.useId();
  if (!described) {
    return outside("description", "p", props);
  }
  const owner = described;
  return /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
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
  const field2 = React16.useContext(FieldContext);
  const made = React16.useId();
  if (!field2) {
    return fieldOutsideErrorShown({ match }) ? outside("error", "div", { ...props, children }) : null;
  }
  return /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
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
  let writing2 = false;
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
    writing2 = true;
    writeValue(el, value, { asUser: true });
    writing2 = false;
    return true;
  }
  function typed(el, event) {
    if (writing2) {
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
        let active2 = true;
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
          if (!active2) {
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
          active2 = false;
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
function elementProps2(props, field2, value, defaultValue) {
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
  debug: debug2,
  render,
  ...props
}) {
  const field2 = useFieldControl();
  const input2 = usePrimitive(input, {
    value,
    defaultValue,
    onValueChange,
    controller,
    debug: debug2
  });
  const element = {
    ...elementProps2(props, field2, value, defaultValue),
    render: controlRender(field2, "input", render)
  };
  return usePart(input2, "root", controlProps(props, field2), element, "input");
}
var parts2 = createParts(inputGroup, { clear: "button" });
var InputClear = parts2.Clear;

// node_modules/@ui-sdk/react/dist/textarea.js
function Textarea({
  value,
  defaultValue,
  onValueChange,
  controller,
  debug: debug2,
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
    debug: debug2,
    autoResize,
    onSubmit,
    submitShortcut
  });
  const element = {
    ...elementProps2(props, field2, value, defaultValue),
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
var import_react4 = __toESM(require_react());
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
var useIsomorphicLayoutEffect = typeof window === "undefined" ? import_react4.useEffect : import_react4.useLayoutEffect;
function isThenable(x) {
  return x && typeof x === "object" && "then" in x;
}
var useMaskito = ({ options = null, elementPredicate = MASKITO_DEFAULT_ELEMENT_PREDICATE } = {}) => {
  const [hostElement, setHostElement] = (0, import_react4.useState)(null);
  const [element, setElement] = (0, import_react4.useState)(null);
  const onRefChange = (0, import_react4.useCallback)((node) => {
    setHostElement(node);
  }, []);
  const latestPredicateRef = (0, import_react4.useRef)(elementPredicate);
  const latestOptionsRef = (0, import_react4.useRef)(options);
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
var import_jsx_runtime11 = __toESM(require_jsx_runtime(), 1);
function Campo({ rotulo, nome, erro, descricao, obrigatorio, complemento, desabilitado, aoLado = false, className, children }) {
  return /* @__PURE__ */ (0, import_jsx_runtime11.jsxs)(
    Field,
    {
      name: nome,
      disabled: desabilitado,
      invalid: erro ? true : void 0,
      className: cx(
        aoLado ? "tw:grid tw:min-w-0 tw:grid-cols-[7.5rem_minmax(0,1fr)] tw:items-center tw:gap-x-2 tw:gap-y-0.5 tw:*:not-first:col-start-2" : "tw:flex tw:min-w-0 tw:flex-col tw:gap-0.5",
        className
      ),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime11.jsxs)(FieldLabel, { className: cx("tw:font-medium tw:text-muted tw:data-invalid:text-danger", aoLado ? "tw:truncate tw:text-right" : "tw:text-cromado-rotulo"), children: [
          rotulo,
          /* @__PURE__ */ (0, import_jsx_runtime11.jsx)("span", { "aria-hidden": "true", className: cx("tw:text-danger", !obrigatorio && "tw:hidden tw:in-data-required:inline"), children: " *" })
        ] }),
        children,
        descricao && /* @__PURE__ */ (0, import_jsx_runtime11.jsx)(FieldDescription, { className: "tw:text-cromado-rotulo tw:text-muted", children: descricao }),
        /* @__PURE__ */ (0, import_jsx_runtime11.jsx)(FieldError, { match: "valueMissing", className: "tw:text-cromado-rotulo tw:text-danger", children: "Preencha este campo." }),
        erro && /* @__PURE__ */ (0, import_jsx_runtime11.jsx)(FieldError, { match: true, className: "tw:text-cromado-rotulo tw:text-danger", children: erro }),
        complemento
      ]
    }
  );
}
function Entrada({ numero, mascara, formato, defaultValue, placeholder, className, ...resto }) {
  const comFormato = useMaskito({ options: mascara ? MASCARAS[mascara] : formato ?? null });
  return /* @__PURE__ */ (0, import_jsx_runtime11.jsx)(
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
  return /* @__PURE__ */ (0, import_jsx_runtime11.jsx)(Textarea, { rows: 3, ...resto, className: cx(CONTROLE_SEM_ALTURA, "tw:resize-y tw:py-1", className) });
}

// node_modules/zod/v4/core/util.js
function getEnumValues(entries) {
  const numericValues = Object.values(entries).filter((v) => typeof v === "number");
  const values = Object.entries(entries).filter(([k, _]) => numericValues.indexOf(+k) === -1).map(([_, v]) => v);
  return values;
}
function jsonStringifyReplacer(_, value) {
  if (typeof value === "bigint")
    return value.toString();
  return value;
}
var Cached = class {
  constructor(getter) {
    this._getter = getter;
    this._value = void 0;
  }
  get value() {
    const getter = this._getter;
    if (getter !== void 0) {
      this._value = getter();
      this._getter = void 0;
    }
    return this._value;
  }
};
function cached(getter) {
  return new Cached(getter);
}
function cleanRegex(source) {
  const start = source.startsWith("^") ? 1 : 0;
  const end = source.endsWith("$") ? source.length - 1 : source.length;
  return source.slice(start, end);
}
function assignProp(target, prop, value) {
  Object.defineProperty(target, prop, {
    value,
    writable: true,
    enumerable: true,
    configurable: true
  });
}
function rawShape(def) {
  const desc = Object.getOwnPropertyDescriptor(def, "shape");
  return desc?.get ? desc.get.raw : desc?.value;
}
function sourceShape(schema) {
  return rawShape(schema._zod.def) ?? schema._zod.def.shape;
}
function deferProp(target, key, getter) {
  Object.defineProperty(target, key, {
    get() {
      const value = getter();
      assignProp(this, key, value);
      return value;
    },
    enumerable: true,
    configurable: true
  });
}
function putProp(target, key, value) {
  if (key in target)
    assignProp(target, key, value);
  else
    target[key] = value;
}
function mirrorShape(target, source, keys, wrap) {
  const raw = sourceShape(source);
  for (const key of keys) {
    const desc = Object.getOwnPropertyDescriptor(raw, key);
    if (!desc.enumerable)
      continue;
    if (desc.get) {
      deferProp(target, key, () => {
        const value = source._zod.def.shape[key];
        return wrap ? wrap(value, key) : value;
      });
    } else
      putProp(target, key, wrap ? wrap(desc.value, key) : desc.value);
  }
}
function mirrorProps(target, source) {
  for (const key of Reflect.ownKeys(source)) {
    const desc = Object.getOwnPropertyDescriptor(source, key);
    if (!desc.enumerable)
      continue;
    if (desc.get)
      deferProp(target, key, () => source[key]);
    else
      putProp(target, key, desc.value);
  }
}
function mergeDefs(...defs) {
  const mergedDescriptors = {};
  for (const def of defs) {
    const descriptors = Object.getOwnPropertyDescriptors(def);
    Object.assign(mergedDescriptors, descriptors);
  }
  return Object.defineProperties({}, mergedDescriptors);
}
var captureStackTrace = "captureStackTrace" in Error ? Error.captureStackTrace : (..._args) => {
};
function isObject(data) {
  return typeof data === "object" && data !== null && !Array.isArray(data);
}
function isPlainObject2(o) {
  if (isObject(o) === false)
    return false;
  const ctor = o.constructor;
  if (ctor === void 0)
    return true;
  if (typeof ctor !== "function")
    return true;
  const prot = ctor.prototype;
  if (isObject(prot) === false)
    return false;
  if (Object.prototype.hasOwnProperty.call(prot, "isPrototypeOf") === false) {
    return false;
  }
  return true;
}
var propertyKeyTypes = /* @__PURE__ */ new Set(["string", "number", "symbol"]);
function escapeRegex(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
}
function clone(inst, def, params) {
  const cl = new inst._zod.constr(def ?? inst._zod.def);
  if (!def || params?.parent)
    cl._zod.parent = inst;
  return cl;
}
function normalizeParams(_params) {
  const params = _params;
  if (!params)
    return {};
  if (typeof params === "string")
    return { error: () => params };
  if (params?.message !== void 0) {
    if (params?.error !== void 0)
      throw new Error("Cannot specify both `message` and `error` params");
    params.error = params.message;
  }
  delete params.message;
  if (typeof params.error === "string")
    return { ...params, error: () => params.error };
  return params;
}
function optionalKeys(shape) {
  return Object.keys(shape).filter((k) => {
    return shape[k]._zod.optin !== void 0 && shape[k]._zod.optout === "optional";
  });
}
var NUMBER_FORMAT_RANGES = /* @__PURE__ */ (() => ({
  safeint: [Number.MIN_SAFE_INTEGER, Number.MAX_SAFE_INTEGER],
  int32: [-2147483648, 2147483647],
  uint32: [0, 4294967295],
  float32: [-34028234663852886e22, 34028234663852886e22],
  float64: [-Number.MAX_VALUE, Number.MAX_VALUE]
}))();
function extend(schema, shape) {
  if (!isPlainObject2(shape)) {
    throw new Error("Invalid input to extend: expected a plain object");
  }
  const checks = schema._zod.def.checks;
  const hasChecks = checks && checks.length > 0;
  if (hasChecks) {
    const existingShape = sourceShape(schema);
    for (const key of Reflect.ownKeys(shape)) {
      if (Object.getOwnPropertyDescriptor(existingShape, key) !== void 0) {
        throw new Error("Cannot overwrite keys on object schemas containing refinements. Use `.safeExtend()` instead.");
      }
    }
  }
  return clone(schema, mergeDefs(schema._zod.def, { shape: extended(schema, shape) }));
}
function extended(schema, shape) {
  const newShape = {};
  mirrorShape(newShape, schema, Reflect.ownKeys(sourceShape(schema)));
  mirrorProps(newShape, shape);
  return newShape;
}
function aborted(x, startIndex = 0) {
  if (x.aborted === true)
    return true;
  for (let i = startIndex; i < x.issues.length; i++) {
    if (x.issues[i]?.continue !== true) {
      return true;
    }
  }
  return false;
}
function explicitlyAborted(x, startIndex = 0) {
  if (x.aborted === true)
    return true;
  for (let i = startIndex; i < x.issues.length; i++) {
    if (x.issues[i]?.continue === false) {
      return true;
    }
  }
  return false;
}
function prefixIssues(path, issues) {
  return issues.map((iss) => {
    var _a18;
    (_a18 = iss).path ?? (_a18.path = []);
    iss.path.unshift(path);
    return iss;
  });
}
function unwrapMessage(message2) {
  return typeof message2 === "string" ? message2 : message2?.message;
}
function sizeCaps(defChecks) {
  const caps = [];
  for (const ch of defChecks ?? []) {
    const d = ch._zod.def;
    if (!/_(length|size)$|_equals$/.test(d.check))
      break;
    const max = d.maximum ?? d.length ?? d.size;
    if (max >= 0)
      caps.push([max, ch]);
  }
  return caps;
}
function attachSchema(issues, start, inst) {
  var _a18;
  for (let i = start; i < issues.length; i++) {
    (_a18 = issues[i]).schema ?? (_a18.schema = inst);
  }
}
function finalizeIssue(iss, ctx, config2) {
  var _a18;
  const traits = iss.inst?._zod?.traits;
  if (traits?.has("$ZodType")) {
    if (traits.has("$ZodCheck"))
      (_a18 = iss).schema ?? (_a18.schema = iss.inst);
    else
      iss.schema = iss.inst;
  }
  const schemaError = iss.schema !== iss.inst ? iss.schema?._zod.def?.error : void 0;
  const message2 = iss.message ? iss.message : unwrapMessage(iss.inst?._zod.def?.error?.(iss)) ?? unwrapMessage(schemaError?.(iss)) ?? unwrapMessage(ctx?.error?.(iss)) ?? unwrapMessage(config2.customError?.(iss)) ?? unwrapMessage(config2.localeError?.(iss)) ?? "Invalid input";
  const full = {};
  for (const k of Object.keys(iss)) {
    if (k === "inst" || k === "schema" || k === "continue" || k === "input" || k === "__proto__")
      continue;
    full[k] = iss[k];
  }
  full.path ?? (full.path = []);
  full.message = message2;
  if (ctx?.reportInput) {
    full.input = iss.input;
  }
  return full;
}
function members(proto, table) {
  for (const key in table) {
    const desc = Object.getOwnPropertyDescriptor(table, key);
    if (desc.get)
      Object.defineProperty(proto, key, { ...desc, enumerable: false });
    else
      defineBound(proto, key, desc.value);
  }
}
function own(inst, key, value, enumerable = true) {
  Object.defineProperty(inst, key, { configurable: true, writable: true, enumerable, value });
  return value;
}
function hide3(inst, key, value) {
  return own(inst, key, value, false);
}
function defineBound(proto, key, fn) {
  Object.defineProperty(proto, key, {
    configurable: true,
    get() {
      return this == null ? fn : own(this, key, fn.bind(this));
    },
    set(value) {
      own(this, key, value);
    }
  });
}
function claim(inst, sentinel) {
  const proto = Object.getPrototypeOf(inst);
  return sentinel in proto ? void 0 : proto;
}
var installing;
var broke = false;
var breaker = {
  configurable: true,
  get() {
    broke = true;
    return void 0;
  }
};
function defineLazyInternal(inst, key, compute) {
  const proto = Object.getPrototypeOf(inst._zod);
  if (key in proto && installing !== inst._zod) {
    installing = void 0;
    return;
  }
  installing = inst._zod;
  Object.defineProperty(proto, key, {
    configurable: true,
    get() {
      Object.defineProperty(this, key, breaker);
      const outer = broke;
      broke = false;
      try {
        const value = compute(this);
        if (broke)
          delete this[key];
        else
          Object.defineProperty(this, key, { configurable: true, writable: true, value });
        broke = broke || outer;
        return value;
      } catch (err) {
        delete this[key];
        broke = broke || outer;
        throw err;
      }
    },
    set(value) {
      Object.defineProperty(this, key, { configurable: true, writable: true, value });
    }
  });
}
function installLazyProp(inst, key, make, enumerable) {
  const proto = claim(inst, key);
  if (!proto)
    return;
  Object.defineProperty(proto, key, {
    configurable: true,
    get() {
      const desc = { configurable: true, writable: true, enumerable, value: void 0 };
      Object.defineProperty(this, key, desc);
      desc.value = make(this);
      Object.defineProperty(this, key, desc);
      return desc.value;
    },
    set(value) {
      Object.defineProperty(this, key, { configurable: true, writable: true, enumerable, value });
    }
  });
}

// node_modules/zod/v4/core/core.js
var _a17;
var _zodDesc = { value: void 0, enumerable: false };
var _E = "captureStackTrace" in Error ? Error : null;
function newError(Definition) {
  const E = _E;
  if (E) {
    const saved = E.stackTraceLimit;
    if (typeof saved === "number") {
      try {
        E.stackTraceLimit = 0;
      } catch {
        _E = null;
        return new Definition();
      }
      try {
        return new Definition();
      } finally {
        E.stackTraceLimit = saved;
      }
    }
  }
  return new Definition();
}
// @__NO_SIDE_EFFECTS__
function $constructor(name, initializer2, proto, params) {
  const zodProto = {};
  function Internals(def) {
    this.def = def;
    this.constr = _;
    this.traits = /* @__PURE__ */ new Set();
  }
  Internals.prototype = zodProto;
  const protoMembers = proto;
  const initialized = protoMembers && /* @__PURE__ */ new WeakSet();
  function init(inst, def) {
    if (!inst._zod) {
      _zodDesc.value = new Internals(def);
      try {
        Object.defineProperty(inst, "_zod", _zodDesc);
      } finally {
        _zodDesc.value = void 0;
      }
    } else if (inst._zod.traits.has(name)) {
      return;
    }
    inst._zod.traits.add(name);
    initializer2(inst, def);
    if (initialized) {
      const own2 = Object.getPrototypeOf(inst);
      const ctorProto = inst._zod.constr.prototype;
      let up = own2;
      while (up && up !== ctorProto)
        up = Object.getPrototypeOf(up);
      const target = up ?? own2;
      if (!initialized.has(target)) {
        initialized.add(target);
        members(target, protoMembers);
      }
    }
    const proto2 = _.prototype;
    for (const k in proto2) {
      if (!Object.prototype.hasOwnProperty.call(proto2, k))
        continue;
      if (!(k in inst)) {
        inst[k] = proto2[k].bind(inst);
      }
    }
  }
  const Parent = params?.Parent ?? Object;
  class Definition extends Parent {
  }
  Object.defineProperty(Definition, "name", { value: name });
  function _(def) {
    const inst = params?.Parent ? newError(Definition) : this;
    init(inst, def);
    const deferred = inst._zod.deferred;
    if (deferred) {
      for (const fn of deferred) {
        fn();
      }
      inst._zod.deferred = void 0;
    }
    const pp = globalThis.__zod_globalConfig?.postProcessor;
    if (pp)
      pp(inst);
    return inst;
  }
  Object.defineProperty(_, "init", { value: init });
  Object.defineProperty(_, Symbol.hasInstance, {
    value: (inst) => {
      if (params?.Parent && inst instanceof params.Parent)
        return true;
      return inst?._zod?.traits?.has(name);
    }
  });
  Object.defineProperty(_, "name", { value: name });
  return _;
}
var $ZodAsyncError = class extends Error {
  constructor() {
    super(`Encountered Promise during synchronous parse. Use .parseAsync() instead.`);
  }
};
(_a17 = globalThis).__zod_globalConfig ?? (_a17.__zod_globalConfig = {});
var globalConfig = globalThis.__zod_globalConfig;
function config(newConfig) {
  if (newConfig)
    Object.assign(globalConfig, newConfig);
  return globalConfig;
}

// node_modules/zod/v4/core/errors.js
function _getMessage() {
  const internals = this._zod;
  internals.message ?? (internals.message = JSON.stringify(internals.def, jsonStringifyReplacer, 2));
  return internals.message;
}
function _setMessage(value) {
  this._zod.message = value;
}
var _messageDesc = {
  get: _getMessage,
  set: _setMessage,
  enumerable: true,
  configurable: true
};
var _issuesDesc = { value: void 0, enumerable: false };
var _installedToString = /* @__PURE__ */ new WeakSet([Object.prototype, Error.prototype]);
var initializer = (inst, def) => {
  inst.name = "$ZodError";
  _issuesDesc.value = def;
  Object.defineProperty(inst, "issues", _issuesDesc);
  _issuesDesc.value = void 0;
  Object.defineProperty(inst, "message", _messageDesc);
  const proto = Object.getPrototypeOf(inst);
  if (!_installedToString.has(proto)) {
    _installedToString.add(proto);
    Object.defineProperty(proto, "toString", {
      configurable: true,
      enumerable: false,
      get() {
        const value = () => this.message;
        Object.defineProperty(this, "toString", { value, configurable: true, writable: true });
        return value;
      },
      set(value) {
        Object.defineProperty(this, "toString", { value, configurable: true, writable: true });
      }
    });
  }
};
var $ZodError = $constructor("$ZodError", initializer);
var $ZodRealError = $constructor("$ZodError", initializer, void 0, {
  Parent: Error
});

// node_modules/zod/v4/core/parse.js
var _parse = (_Err) => {
  const fn = (schema, value, _ctx, _params) => {
    const ctx = _ctx ? { ..._ctx, async: false } : { async: false };
    const result = schema._zod.run({ value, issues: [] }, ctx);
    if (result instanceof Promise) {
      throw new $ZodAsyncError();
    }
    if (result.issues.length) {
      const e = new (_params?.Err ?? _Err)(result.issues.map((iss) => finalizeIssue(iss, ctx, config())));
      captureStackTrace(e, _params?.callee ?? fn);
      throw e;
    }
    return result.value;
  };
  return fn;
};
var parse = /* @__PURE__ */ _parse($ZodRealError);
var _parseAsync = (_Err) => {
  const fn = async (schema, value, _ctx, params) => {
    const ctx = _ctx ? { ..._ctx, async: true } : { async: true };
    let result = schema._zod.run({ value, issues: [] }, ctx);
    if (result instanceof Promise)
      result = await result;
    if (result.issues.length) {
      const e = new (params?.Err ?? _Err)(result.issues.map((iss) => finalizeIssue(iss, ctx, config())));
      captureStackTrace(e, params?.callee ?? fn);
      throw e;
    }
    return result.value;
  };
  return fn;
};
var parseAsync = /* @__PURE__ */ _parseAsync($ZodRealError);
var _safeParse = (_Err) => (schema, value, _ctx) => {
  const ctx = _ctx ? { ..._ctx, async: false } : { async: false };
  const result = schema._zod.run({ value, issues: [] }, ctx);
  if (result instanceof Promise) {
    throw new $ZodAsyncError();
  }
  return result.issues.length ? failure(_Err, result.issues, ctx) : { success: true, data: result.value };
};
var safeParse = /* @__PURE__ */ _safeParse($ZodRealError);
function failure(Err, issues, ctx) {
  let error;
  return {
    success: false,
    get error() {
      if (!error) {
        error = new Err(issues.map((iss) => finalizeIssue(iss, ctx, config())));
        issues = void 0;
        ctx = void 0;
      }
      return error;
    },
    set error(e) {
      error = e;
      issues = void 0;
      ctx = void 0;
    }
  };
}
var _safeParseAsync = (_Err) => async (schema, value, _ctx) => {
  const ctx = _ctx ? { ..._ctx, async: true } : { async: true };
  let result = schema._zod.run({ value, issues: [] }, ctx);
  if (result instanceof Promise)
    result = await result;
  return result.issues.length ? failure(_Err, result.issues, ctx) : { success: true, data: result.value };
};
var safeParseAsync = /* @__PURE__ */ _safeParseAsync($ZodRealError);

// node_modules/zod/v4/core/regexes.js
var anyString = /^[\s\S]{0,}$/;
var number = /^-?\d+(?:\.\d+)?$/;
var boolean = /^(?:true|false)$/i;

// node_modules/zod/v4/core/checks.js
var $ZodCheck = /* @__PURE__ */ $constructor("$ZodCheck", (inst, def) => {
  var _a18;
  inst._zod ?? (inst._zod = {});
  inst._zod.def = def;
  (_a18 = inst._zod).onattach ?? (_a18.onattach = []);
});
var numericOriginMap = {
  number: "number",
  bigint: "bigint",
  object: "date"
};
var $ZodCheckLessThan = /* @__PURE__ */ $constructor("$ZodCheckLessThan", (inst, def) => {
  $ZodCheck.init(inst, def);
  const origin = numericOriginMap[typeof def.value];
  inst._zod.check = (payload) => {
    if (def.inclusive ? payload.value <= def.value : payload.value < def.value) {
      return;
    }
    payload.issues.push({
      origin: numericOriginMap[typeof payload.value] ?? origin,
      code: "too_big",
      maximum: typeof def.value === "object" ? def.value.getTime() : def.value,
      input: payload.value,
      inclusive: def.inclusive,
      inst,
      continue: !def.abort
    });
  };
});
var $ZodCheckGreaterThan = /* @__PURE__ */ $constructor("$ZodCheckGreaterThan", (inst, def) => {
  $ZodCheck.init(inst, def);
  const origin = numericOriginMap[typeof def.value];
  inst._zod.check = (payload) => {
    if (def.inclusive ? payload.value >= def.value : payload.value > def.value) {
      return;
    }
    payload.issues.push({
      origin: numericOriginMap[typeof payload.value] ?? origin,
      code: "too_small",
      minimum: typeof def.value === "object" ? def.value.getTime() : def.value,
      input: payload.value,
      inclusive: def.inclusive,
      inst,
      continue: !def.abort
    });
  };
});
var $ZodCheckNumberFormat = /* @__PURE__ */ $constructor("$ZodCheckNumberFormat", (inst, def) => {
  $ZodCheck.init(inst, def);
  def.format = def.format || "float64";
  const isInt = def.format?.includes("int");
  const origin = isInt ? "int" : "number";
  const [minimum, maximum] = NUMBER_FORMAT_RANGES[def.format];
  inst._zod.check = (payload) => {
    const input2 = payload.value;
    if (isInt) {
      if (!Number.isInteger(input2)) {
        payload.issues.push({
          expected: origin,
          format: def.format,
          code: "invalid_type",
          continue: false,
          input: input2,
          inst
        });
        return;
      }
      if (!Number.isSafeInteger(input2)) {
        if (input2 > 0) {
          payload.issues.push({
            input: input2,
            code: "too_big",
            maximum: Number.MAX_SAFE_INTEGER,
            note: "Integers must be within the safe integer range.",
            inst,
            origin,
            inclusive: true,
            continue: !def.abort
          });
        } else {
          payload.issues.push({
            input: input2,
            code: "too_small",
            minimum: Number.MIN_SAFE_INTEGER,
            note: "Integers must be within the safe integer range.",
            inst,
            origin,
            inclusive: true,
            continue: !def.abort
          });
        }
        return;
      }
    }
    if (input2 < minimum) {
      payload.issues.push({
        origin: "number",
        input: input2,
        code: "too_small",
        minimum,
        inclusive: true,
        inst,
        continue: !def.abort
      });
    }
    if (input2 > maximum) {
      payload.issues.push({
        origin: "number",
        input: input2,
        code: "too_big",
        maximum,
        inclusive: true,
        inst,
        continue: !def.abort
      });
    }
  };
});

// node_modules/zod/v4/core/versions.js
var version = {
  major: 4,
  minor: 6,
  patch: 7
};

// node_modules/zod/v4/core/schemas.js
var $ZodType = /* @__PURE__ */ $constructor("$ZodType", (inst, def) => {
  var _a18;
  inst ?? (inst = {});
  inst._zod.def = def;
  inst._zod.bag = inst._zod.bag || {};
  inst._zod.version = version;
  const defChecks = inst._zod.def.checks;
  const checks = inst._zod.traits.has("$ZodCheck") ? [inst, ...defChecks ?? []] : defChecks?.length ? [...defChecks] : [];
  for (const ch of checks) {
    for (const fn of ch._zod.onattach) {
      fn(inst);
    }
  }
  if (checks.length === 0) {
    (_a18 = inst._zod).deferred ?? (_a18.deferred = []);
    inst._zod.deferred?.push(() => {
      inst._zod.run = inst._zod.parse;
    });
  } else {
    const runChecks = (payload, checks2, ctx) => {
      if (payload.memo)
        return payload;
      let isAborted = aborted(payload);
      let asyncResult;
      for (const ch of checks2) {
        if (ch._zod.def.when) {
          if (explicitlyAborted(payload))
            continue;
          const shouldRun = ch._zod.def.when(payload);
          if (!shouldRun)
            continue;
        } else if (isAborted) {
          continue;
        }
        const currLen = payload.issues.length;
        const _ = ch._zod.check(payload);
        if (_ instanceof Promise && ctx?.async === false) {
          throw new $ZodAsyncError();
        }
        if (asyncResult || _ instanceof Promise) {
          asyncResult = (asyncResult ?? Promise.resolve()).then(async () => {
            await _;
            const nextLen = payload.issues.length;
            if (nextLen === currLen)
              return;
            attachSchema(payload.issues, currLen, inst);
            if (!isAborted)
              isAborted = aborted(payload, currLen);
          });
        } else {
          const nextLen = payload.issues.length;
          if (nextLen === currLen)
            continue;
          attachSchema(payload.issues, currLen, inst);
          if (!isAborted)
            isAborted = aborted(payload, currLen);
        }
      }
      if (asyncResult) {
        return asyncResult.then(() => {
          return payload;
        });
      }
      return payload;
    };
    const handleCanaryResult = (canary, payload, ctx) => {
      if (aborted(canary)) {
        canary.aborted = true;
        return canary;
      }
      const checkResult = runChecks(payload, checks, ctx);
      if (checkResult instanceof Promise) {
        if (ctx.async === false)
          throw new $ZodAsyncError();
        return checkResult.then((checkResult2) => inst._zod.parse(checkResult2, ctx));
      }
      return inst._zod.parse(checkResult, ctx);
    };
    inst._zod.run = (payload, ctx) => {
      if (ctx.skipChecks) {
        return inst._zod.parse(payload, ctx);
      }
      if (ctx.direction === "backward") {
        const canary = inst._zod.parse({ value: payload.value, issues: [] }, { ...ctx, skipChecks: true });
        if (canary instanceof Promise) {
          return canary.then((canary2) => {
            return handleCanaryResult(canary2, payload, ctx);
          });
        }
        return handleCanaryResult(canary, payload, ctx);
      }
      const result = inst._zod.parse(payload, ctx);
      if (result instanceof Promise) {
        if (ctx.async === false)
          throw new $ZodAsyncError();
        return result.then((result2) => runChecks(result2, checks, ctx));
      }
      return runChecks(result, checks, ctx);
    };
  }
}, {
  // Wrappers extend this by installing a richer factory over it; reading it eagerly would defeat the laziness.
  get "~standard"() {
    return hide3(this, "~standard", standardProps(this));
  },
  set "~standard"(value) {
    own(this, "~standard", value);
  }
});
var toStandardResult = (r, ctx) => r.issues.length ? { issues: r.issues.map((iss) => finalizeIssue(iss, ctx, config())) } : { value: r.value };
async function validateAsync(inst, value) {
  const ctx = { async: true };
  return toStandardResult(await inst._zod.run({ value, issues: [] }, ctx), ctx);
}
function standardProps(inst) {
  return {
    validate: (value) => {
      const ctx = { async: false };
      try {
        const r = inst._zod.run({ value, issues: [] }, ctx);
        if (!(r instanceof Promise))
          return toStandardResult(r, ctx);
      } catch (_) {
      }
      return validateAsync(inst, value);
    },
    vendor: "zod",
    version: 1
  };
}
var $ZodString = /* @__PURE__ */ $constructor("$ZodString", (inst, def) => {
  $ZodType.init(inst, def);
  inst._zod.pattern = def.pattern ?? anyString;
  inst._zod.parse = (payload, _) => {
    if (def.coerce)
      try {
        payload.value = String(payload.value);
      } catch (_2) {
      }
    if (typeof payload.value === "string")
      return payload;
    payload.issues.push({
      expected: "string",
      code: "invalid_type",
      input: payload.value,
      inst
    });
    return payload;
  };
});
var $ZodNumber = /* @__PURE__ */ $constructor("$ZodNumber", (inst, def) => {
  $ZodType.init(inst, def);
  inst._zod.pattern = number;
  inst._zod.parse = (payload, _ctx) => {
    if (def.coerce)
      try {
        payload.value = Number(payload.value);
      } catch (_) {
      }
    const input2 = payload.value;
    if (typeof input2 === "number" && !Number.isNaN(input2) && Number.isFinite(input2)) {
      return payload;
    }
    const received = typeof input2 === "number" ? Number.isNaN(input2) ? "NaN" : !Number.isFinite(input2) ? String(input2) : void 0 : void 0;
    payload.issues.push({
      expected: "number",
      code: "invalid_type",
      input: input2,
      inst,
      ...received ? { received } : {}
    });
    return payload;
  };
});
var $ZodNumberFormat = /* @__PURE__ */ $constructor("$ZodNumberFormat", (inst, def) => {
  $ZodCheckNumberFormat.init(inst, def);
  $ZodNumber.init(inst, def);
});
var $ZodBoolean = /* @__PURE__ */ $constructor("$ZodBoolean", (inst, def) => {
  $ZodType.init(inst, def);
  inst._zod.pattern = boolean;
  inst._zod.parse = (payload, _ctx) => {
    if (def.coerce)
      try {
        payload.value = Boolean(payload.value);
      } catch (_) {
      }
    const input2 = payload.value;
    if (typeof input2 === "boolean")
      return payload;
    payload.issues.push({
      expected: "boolean",
      code: "invalid_type",
      input: input2,
      inst
    });
    return payload;
  };
});
function capSize(inst, size) {
  const caps = sizeCaps(inst._zod.def.checks);
  if (!caps.length)
    return;
  const cap = Math.min(...caps.map((c) => c[0]));
  const parse2 = inst._zod.parse;
  inst._zod.parse = (payload, ctx) => {
    const n = size(payload.value);
    if (n > cap && !ctx?.skipChecks && ctx?.direction !== "backward") {
      for (const [max, ch] of sizeCaps(inst._zod.def.checks)) {
        if (n > max && ch._zod.def.when(payload)) {
          const start = payload.issues.length;
          ch._zod.check(payload);
          payload.issues[start].continue = false;
          attachSchema(payload.issues, start, inst);
          return payload;
        }
      }
    }
    return parse2(payload, ctx);
  };
}
var arraySize = (input2) => Array.isArray(input2) ? input2.length : -1;
function handleArrayResult(result, final, index) {
  if (result.issues.length) {
    final.issues.push(...prefixIssues(index, result.issues));
  }
  final.value[index] = result.value;
}
var $ZodArray = /* @__PURE__ */ $constructor("$ZodArray", (inst, def) => {
  $ZodType.init(inst, def);
  const memo = globalConfig.memoizer;
  memo?.attach(inst);
  inst._zod.parse = (payload, ctx) => {
    const input2 = payload.value;
    if (!Array.isArray(input2)) {
      payload.issues.push({
        expected: "array",
        code: "invalid_type",
        input: input2,
        inst
      });
      return payload;
    }
    payload.value = memo ? memo.alloc(inst, payload, Array(input2.length), ctx) : Array(input2.length);
    const proms = [];
    const abortEarly = ctx?.abortEarly;
    for (let i = 0; i < input2.length; i++) {
      const item = input2[i];
      const result = def.element._zod.run({
        value: item,
        issues: []
      }, ctx);
      if (result instanceof Promise) {
        proms.push(result.then((result2) => handleArrayResult(result2, payload, i)));
      } else {
        handleArrayResult(result, payload, i);
        if (abortEarly && result.issues.length !== 0 && aborted(result))
          break;
      }
    }
    if (proms.length) {
      return Promise.all(proms).then(() => payload);
    }
    return payload;
  };
  capSize(inst, arraySize);
});
function handlePropertyResult(result, final, key, input2, optin, optout) {
  const isPresent = key in input2;
  const isOptionalOut = optout === "optional";
  if (!isPresent && isOptionalOut && optin === "optional") {
    return;
  }
  if (result.issues.length) {
    if (optin !== void 0 && isOptionalOut && !isPresent) {
      return;
    }
    final.issues.push(...prefixIssues(key, result.issues));
  }
  if (!isPresent && optin === void 0) {
    if (!result.issues.length) {
      final.issues.push({
        code: "invalid_type",
        expected: "nonoptional",
        input: void 0,
        path: [key]
      });
    }
    return;
  }
  if (result.value === void 0) {
    if (isPresent || optin === "defaulted" && !isOptionalOut) {
      final.value[key] = void 0;
    }
  } else {
    final.value[key] = result.value;
  }
}
var NO_SYMBOL_KEYS = [];
function normalizeDef(def) {
  const keys = Object.keys(def.shape);
  const ownSymbols = Object.getOwnPropertySymbols(def.shape);
  const symbolKeys = ownSymbols.length ? ownSymbols : NO_SYMBOL_KEYS;
  const allKeys = symbolKeys.length ? [...keys, ...symbolKeys] : keys;
  for (const k of allKeys) {
    if (!def.shape?.[k]?._zod?.traits?.has("$ZodType")) {
      throw new Error(`Invalid element at key "${String(k)}": expected a Zod schema`);
    }
  }
  const okeys = optionalKeys(def.shape);
  return {
    ...def,
    allKeys,
    symbolKeys,
    // string-only: handleCatchall matches it against `for...in`, which never yields a symbol
    keySet: new Set(keys),
    numKeys: keys.length,
    optionalKeys: new Set(okeys)
  };
}
function handleCatchall(proms, input2, payload, ctx, def, inst, abortEarly) {
  const unrecognized = [];
  const keySet = def.keySet;
  const _catchall = def.catchall._zod;
  const t = _catchall.def.type;
  const optin = _catchall.optin;
  const optout = _catchall.optout;
  let seen = 0;
  for (const key in input2) {
    if (abortEarly && payload.issues.length !== seen) {
      if (aborted(payload, seen))
        break;
      seen = payload.issues.length;
    }
    if (keySet.has(key))
      continue;
    if (key === "__proto__") {
      if (t === "never")
        unrecognized.push(key);
      continue;
    }
    if (t === "never") {
      unrecognized.push(key);
      continue;
    }
    const r = _catchall.run({ value: input2[key], issues: [] }, ctx);
    if (r instanceof Promise) {
      proms.push(r.then((r2) => handlePropertyResult(r2, payload, key, input2, optin, optout)));
    } else {
      handlePropertyResult(r, payload, key, input2, optin, optout);
    }
  }
  if (unrecognized.length) {
    payload.issues.push({
      code: "unrecognized_keys",
      keys: unrecognized,
      input: input2,
      inst,
      // Describes the shape of the input, not the validity of the parsed value, so it never aborts. The parse still fails; the schema's own checks just get to run first, and an enclosing intersection can reconcile the key against a sibling operand.
      continue: true
    });
  }
  if (!proms.length)
    return payload;
  return Promise.all(proms).then(() => {
    return payload;
  });
}
var $ZodObject = /* @__PURE__ */ $constructor("$ZodObject", (inst, def) => {
  $ZodType.init(inst, def);
  const desc = Object.getOwnPropertyDescriptor(def, "shape");
  const sh = desc?.get ? desc.get.raw : def.shape ?? {};
  if (sh) {
    const get = () => {
      const newSh = { ...sh };
      Object.defineProperty(def, "shape", { value: newSh });
      get.raw = newSh;
      return newSh;
    };
    get.raw = sh;
    Object.defineProperty(def, "shape", { get });
  }
  const _normalized = cached(() => normalizeDef(def));
  defineLazyInternal(inst, "propValues", (zod) => {
    const shape = zod.def.shape;
    const propValues = {};
    for (const key in shape) {
      const field2 = shape[key]._zod;
      if (field2.values) {
        if (!Object.prototype.hasOwnProperty.call(propValues, key)) {
          assignProp(propValues, key, /* @__PURE__ */ new Set());
        }
        for (const v of field2.values)
          propValues[key].add(v);
        if (field2.optin !== void 0)
          propValues[key].add(void 0);
      }
    }
    return propValues;
  });
  const isObject2 = isObject;
  const catchall = def.catchall;
  let value;
  const memo = globalConfig.memoizer;
  memo?.attach(inst);
  inst._zod.parse = (payload, ctx) => {
    value ?? (value = _normalized.value);
    const input2 = payload.value;
    if (!isObject2(input2)) {
      payload.issues.push({
        expected: "object",
        code: "invalid_type",
        input: input2,
        inst
      });
      return payload;
    }
    payload.value = memo ? memo.alloc(inst, payload, {}, ctx) : {};
    const proms = [];
    const shape = value.shape;
    const abortEarly = ctx?.abortEarly;
    let seen = payload.issues.length;
    for (const key of value.allKeys) {
      if (abortEarly && payload.issues.length !== seen) {
        if (aborted(payload, seen))
          break;
        seen = payload.issues.length;
      }
      if (key === "__proto__")
        continue;
      const el = shape[key];
      const optin = el._zod.optin;
      const optout = el._zod.optout;
      const r = el._zod.run({ value: input2[key], issues: [] }, ctx);
      if (r instanceof Promise) {
        proms.push(r.then((r2) => handlePropertyResult(r2, payload, key, input2, optin, optout)));
      } else {
        handlePropertyResult(r, payload, key, input2, optin, optout);
      }
    }
    if (!catchall) {
      return proms.length ? Promise.all(proms).then(() => payload) : payload;
    }
    return handleCatchall(proms, input2, payload, ctx, _normalized.value, inst, abortEarly === true);
  };
});
function handleUnionResults(results, final, inst, ctx) {
  for (const result of results) {
    if (result.issues.length === 0) {
      final.value = result.value;
      return final;
    }
  }
  const nonaborted = results.filter((r) => !aborted(r));
  if (nonaborted.length === 1) {
    final.value = nonaborted[0].value;
    return nonaborted[0];
  }
  final.issues.push({
    code: "invalid_union",
    input: final.value,
    inst,
    errors: results.map((result) => result.issues.map((iss) => finalizeIssue(iss, ctx, config())))
  });
  return final;
}
var $ZodUnion = /* @__PURE__ */ $constructor("$ZodUnion", (inst, def) => {
  $ZodType.init(inst, def);
  defineLazyInternal(inst, "optin", (zod) => zod.def.options.some((o) => o._zod.optin === "defaulted") ? "defaulted" : zod.def.options.some((o) => o._zod.optin !== void 0) ? "optional" : void 0);
  defineLazyInternal(inst, "optout", (zod) => zod.def.options.some((o) => o._zod.optout === "optional") ? "optional" : void 0);
  defineLazyInternal(inst, "values", (zod) => {
    if (zod.def.options.every((o) => o._zod.values)) {
      return new Set(zod.def.options.flatMap((option) => Array.from(option._zod.values)));
    }
    return void 0;
  });
  defineLazyInternal(inst, "pattern", (zod) => {
    if (zod.def.options.every((o) => o._zod.pattern)) {
      const patterns = zod.def.options.map((o) => o._zod.pattern);
      return new RegExp(`^(${patterns.map((p) => cleanRegex(p.source)).join("|")})$`);
    }
    return void 0;
  });
  const first = def.options.length === 1 ? def.options[0]._zod.run : null;
  inst._zod.parse = (payload, ctx) => {
    if (first) {
      return first(payload, ctx);
    }
    let async = false;
    const results = [];
    for (const option of def.options) {
      const result = option._zod.run({
        value: payload.value,
        issues: []
      }, ctx);
      if (result instanceof Promise) {
        results.push(result);
        async = true;
      } else {
        if (result.issues.length === 0)
          return result;
        results.push(result);
      }
    }
    if (!async)
      return handleUnionResults(results, payload, inst, ctx);
    return Promise.all(results).then((results2) => {
      return handleUnionResults(results2, payload, inst, ctx);
    });
  };
});
var $ZodRecord = /* @__PURE__ */ $constructor("$ZodRecord", (inst, def) => {
  $ZodType.init(inst, def);
  const memo = globalConfig.memoizer;
  memo?.attach(inst);
  inst._zod.parse = (payload, ctx) => {
    const input2 = payload.value;
    if (!isPlainObject2(input2)) {
      payload.issues.push({
        expected: "record",
        code: "invalid_type",
        input: input2,
        inst
      });
      return payload;
    }
    const proms = [];
    const values = def.keyType._zod.values;
    if (values && !def.partial) {
      payload.value = memo ? memo.alloc(inst, payload, {}, ctx) : {};
      const recordKeys = /* @__PURE__ */ new Set();
      for (const key of values) {
        if (typeof key === "string" || typeof key === "number" || typeof key === "symbol") {
          recordKeys.add(typeof key === "number" ? key.toString() : key);
          if (key === "__proto__")
            continue;
          const keyResult = def.keyType._zod.run({ value: key, issues: [] }, ctx);
          if (keyResult instanceof Promise) {
            throw new Error("Async schemas not supported in object keys currently");
          }
          if (keyResult.issues.length) {
            payload.issues.push({
              code: "invalid_key",
              origin: "record",
              issues: keyResult.issues.map((iss) => finalizeIssue(iss, ctx, config())),
              input: key,
              path: [key],
              inst
            });
            continue;
          }
          const outKey = keyResult.value;
          if (outKey === "__proto__")
            continue;
          const result = def.valueType._zod.run({ value: input2[key], issues: [] }, ctx);
          if (result instanceof Promise) {
            proms.push(result.then((result2) => {
              if (result2.issues.length) {
                payload.issues.push(...prefixIssues(key, result2.issues));
              }
              payload.value[outKey] = result2.value;
            }));
          } else {
            if (result.issues.length) {
              payload.issues.push(...prefixIssues(key, result.issues));
            }
            payload.value[outKey] = result.value;
          }
        }
      }
      let unrecognized;
      for (const key in input2) {
        if (!recordKeys.has(key)) {
          if (def.mode === "loose") {
            if (key === "__proto__")
              continue;
            payload.value[key] = input2[key];
          } else {
            unrecognized = unrecognized ?? [];
            unrecognized.push(key);
          }
        }
      }
      if (unrecognized && unrecognized.length > 0) {
        payload.issues.push({
          code: "unrecognized_keys",
          input: input2,
          inst,
          keys: unrecognized,
          continue: true
        });
      }
    } else {
      payload.value = memo ? memo.alloc(inst, payload, {}, ctx) : {};
      let unrecognized;
      for (const key of Reflect.ownKeys(input2)) {
        if (key === "__proto__")
          continue;
        if (!Object.prototype.propertyIsEnumerable.call(input2, key))
          continue;
        let keyResult = def.keyType._zod.run({ value: key, issues: [] }, ctx);
        if (keyResult instanceof Promise) {
          throw new Error("Async schemas not supported in object keys currently");
        }
        const checkNumericKey = typeof key === "string" && number.test(key) && keyResult.issues.length;
        if (checkNumericKey) {
          const retryResult = def.keyType._zod.run({ value: Number(key), issues: [] }, ctx);
          if (retryResult instanceof Promise) {
            throw new Error("Async schemas not supported in object keys currently");
          }
          if (retryResult.issues.length === 0) {
            keyResult = retryResult;
          }
        }
        if (keyResult.issues.length) {
          if (def.mode === "loose") {
            payload.value[key] = input2[key];
          } else if (values) {
            unrecognized = unrecognized ?? [];
            unrecognized.push(key);
          } else {
            payload.issues.push({
              code: "invalid_key",
              origin: "record",
              issues: keyResult.issues.map((iss) => finalizeIssue(iss, ctx, config())),
              input: key,
              path: [key],
              inst
            });
          }
          continue;
        }
        const outKey = keyResult.value;
        if (outKey === "__proto__")
          continue;
        const result = def.valueType._zod.run({ value: input2[key], issues: [] }, ctx);
        if (result instanceof Promise) {
          proms.push(result.then((result2) => {
            if (result2.issues.length) {
              payload.issues.push(...prefixIssues(key, result2.issues));
            }
            payload.value[outKey] = result2.value;
          }));
        } else {
          if (result.issues.length) {
            payload.issues.push(...prefixIssues(key, result.issues));
          }
          payload.value[outKey] = result.value;
        }
      }
      if (unrecognized && unrecognized.length > 0) {
        payload.issues.push({
          code: "unrecognized_keys",
          input: input2,
          inst,
          keys: unrecognized,
          continue: true
        });
      }
    }
    if (proms.length) {
      return Promise.all(proms).then(() => payload);
    }
    return payload;
  };
});
var $ZodEnum = /* @__PURE__ */ $constructor("$ZodEnum", (inst, def) => {
  $ZodType.init(inst, def);
  const values = getEnumValues(def.entries);
  const valuesSet = new Set(values);
  inst._zod.values = valuesSet;
  defineLazyInternal(inst, "pattern", (zod) => {
    const patternValues = getEnumValues(zod.def.entries).filter((k) => propertyKeyTypes.has(typeof k));
    return new RegExp(patternValues.length ? `^(${patternValues.map((o) => escapeRegex(o.toString())).join("|")})$` : "^[^\\s\\S]$");
  });
  inst._zod.parse = (payload, _ctx) => {
    const input2 = payload.value;
    if (valuesSet.has(input2)) {
      return payload;
    }
    payload.issues.push({
      code: "invalid_value",
      values,
      input: input2,
      inst
    });
    return payload;
  };
});
var $ZodLiteral = /* @__PURE__ */ $constructor("$ZodLiteral", (inst, def) => {
  $ZodType.init(inst, def);
  const values = new Set(def.values);
  inst._zod.values = values;
  defineLazyInternal(inst, "pattern", (zod) => {
    const vals = zod.def.values;
    return new RegExp(vals.length ? `^(${vals.map((o) => typeof o === "string" ? escapeRegex(o) : o ? escapeRegex(o.toString()) : String(o)).join("|")})$` : "^[^\\s\\S]$");
  });
  inst._zod.parse = (payload, _ctx) => {
    const input2 = payload.value;
    if (values.has(input2)) {
      return payload;
    }
    payload.issues.push({
      code: "invalid_value",
      values: def.values,
      input: input2,
      inst
    });
    return payload;
  };
});
function handleOptionalResult(payload, result) {
  payload.value = result.issues.length ? void 0 : result.value;
  return payload;
}
var $ZodOptional = /* @__PURE__ */ $constructor("$ZodOptional", (inst, def) => {
  $ZodType.init(inst, def);
  defineLazyInternal(inst, "optin", (zod) => zod.def.innerType._zod.optin === "defaulted" ? "defaulted" : "optional");
  inst._zod.optout = "optional";
  defineLazyInternal(inst, "values", (zod) => {
    const values = zod.def.innerType._zod.values;
    return values ? /* @__PURE__ */ new Set([...values, void 0]) : void 0;
  });
  defineLazyInternal(inst, "pattern", (zod) => {
    const pattern = zod.def.innerType._zod.pattern;
    return pattern ? new RegExp(`^(${cleanRegex(pattern.source)})?$`) : void 0;
  });
  inst._zod.parse = (payload, ctx) => {
    if (payload.value === void 0) {
      if (def.innerType._zod.optin !== "defaulted")
        return payload;
      const result = def.innerType._zod.run({ value: payload.value, issues: [] }, ctx);
      if (result instanceof Promise)
        return result.then((result2) => handleOptionalResult(payload, result2));
      return handleOptionalResult(payload, result);
    }
    return def.innerType._zod.run(payload, ctx);
  };
});
var $ZodNullable = /* @__PURE__ */ $constructor("$ZodNullable", (inst, def) => {
  $ZodType.init(inst, def);
  defineLazyInternal(inst, "optin", (zod) => zod.def.innerType._zod.optin);
  defineLazyInternal(inst, "optout", (zod) => zod.def.innerType._zod.optout);
  defineLazyInternal(inst, "pattern", (zod) => {
    const pattern = zod.def.innerType._zod.pattern;
    return pattern ? new RegExp(`^(${cleanRegex(pattern.source)}|null)$`) : void 0;
  });
  defineLazyInternal(inst, "values", (zod) => {
    return zod.def.innerType._zod.values ? /* @__PURE__ */ new Set([...zod.def.innerType._zod.values, null]) : void 0;
  });
  inst._zod.parse = (payload, ctx) => {
    if (payload.value === null)
      return payload;
    return def.innerType._zod.run(payload, ctx);
  };
});

// node_modules/zod/v4/core/api.js
function snapshotChecks(def) {
  if (def.checks)
    def.checks = [...def.checks];
  return def;
}
// @__NO_SIDE_EFFECTS__
function _string(Class, params) {
  return new Class(snapshotChecks({ type: "string", ...normalizeParams(params) }));
}
// @__NO_SIDE_EFFECTS__
function _number(Class, params) {
  return new Class(snapshotChecks({ type: "number", checks: [], ...normalizeParams(params) }));
}
// @__NO_SIDE_EFFECTS__
function _int(Class, params) {
  return new Class({
    type: "number",
    check: "number_format",
    abort: false,
    format: "safeint",
    ...normalizeParams(params)
  });
}
// @__NO_SIDE_EFFECTS__
function _boolean(Class, params) {
  return new Class({
    type: "boolean",
    ...normalizeParams(params)
  });
}
// @__NO_SIDE_EFFECTS__
function _lte(value, params) {
  return new $ZodCheckLessThan({
    check: "less_than",
    ...normalizeParams(params),
    value,
    inclusive: true
  });
}
// @__NO_SIDE_EFFECTS__
function _gte(value, params) {
  return new $ZodCheckGreaterThan({
    check: "greater_than",
    ...normalizeParams(params),
    value,
    inclusive: true
  });
}

// node_modules/zod/v4/mini/schemas.js
var ZodMiniType = /* @__PURE__ */ $constructor("ZodMiniType", (inst, def) => {
  if (!inst._zod)
    throw new Error("Uninitialized schema in ZodMiniType.");
  $ZodType.init(inst, def);
  inst.def = def;
  inst.type = def.type;
}, {
  // `with` is an alias for `check`: the same function object, not a wrapper.
  get with() {
    return this.check;
  },
  set with(value) {
    own(this, "with", value);
  },
  parse(data, params) {
    return parse(this, data, params, { callee: this.parse });
  },
  parseAsync(data, params) {
    return parseAsync(this, data, params, { callee: this.parseAsync });
  },
  safeParse(data, params) {
    return safeParse(this, data, params);
  },
  safeParseAsync(data, params) {
    return safeParseAsync(this, data, params);
  },
  check(...checks) {
    const def = this.def;
    return this.clone({
      ...def,
      checks: [
        ...def.checks ?? [],
        ...checks.map((ch) => typeof ch === "function" ? { _zod: { check: ch, def: { check: "custom" }, onattach: [] } } : ch)
      ]
    }, { parent: true });
  },
  clone(_def, params) {
    return clone(this, _def, params);
  },
  brand() {
    return this;
  },
  register(reg, meta2) {
    reg.add(this, meta2);
    return this;
  },
  apply(fn, ...args) {
    return args.length === 0 ? fn(this) : fn(this, ...args);
  }
});
var ZodMiniString = /* @__PURE__ */ $constructor("ZodMiniString", (inst, def) => {
  $ZodString.init(inst, def);
  ZodMiniType.init(inst, def);
});
// @__NO_SIDE_EFFECTS__
function string2(params) {
  return _string(ZodMiniString, params);
}
var ZodMiniNumber = /* @__PURE__ */ $constructor("ZodMiniNumber", (inst, def) => {
  $ZodNumber.init(inst, def);
  ZodMiniType.init(inst, def);
});
// @__NO_SIDE_EFFECTS__
function number2(params) {
  return _number(ZodMiniNumber, params);
}
var ZodMiniNumberFormat = /* @__PURE__ */ $constructor("ZodMiniNumberFormat", (inst, def) => {
  $ZodNumberFormat.init(inst, def);
  ZodMiniNumber.init(inst, def);
});
function int(params) {
  return _int(ZodMiniNumberFormat, params);
}
var ZodMiniBoolean = /* @__PURE__ */ $constructor("ZodMiniBoolean", (inst, def) => {
  $ZodBoolean.init(inst, def);
  ZodMiniType.init(inst, def);
});
// @__NO_SIDE_EFFECTS__
function boolean2(params) {
  return _boolean(ZodMiniBoolean, params);
}
var ZodMiniArray = /* @__PURE__ */ $constructor("ZodMiniArray", (inst, def) => {
  $ZodArray.init(inst, def);
  ZodMiniType.init(inst, def);
});
// @__NO_SIDE_EFFECTS__
function array(element, params) {
  return new ZodMiniArray({
    type: "array",
    element,
    ...normalizeParams(params)
  });
}
var ZodMiniObject = /* @__PURE__ */ $constructor("ZodMiniObject", (inst, def) => {
  $ZodObject.init(inst, def);
  ZodMiniType.init(inst, def);
  installLazyProp(inst, "shape", (self) => self._zod.def.shape, false);
});
// @__NO_SIDE_EFFECTS__
function object(shape, params) {
  const def = {
    type: "object",
    shape: shape ?? {},
    ...normalizeParams(params)
  };
  return new ZodMiniObject(def);
}
// @__NO_SIDE_EFFECTS__
function extend2(schema, shape) {
  return extend(schema, shape);
}
var ZodMiniUnion = /* @__PURE__ */ $constructor("ZodMiniUnion", (inst, def) => {
  $ZodUnion.init(inst, def);
  ZodMiniType.init(inst, def);
});
// @__NO_SIDE_EFFECTS__
function union(options, params) {
  return new ZodMiniUnion({
    type: "union",
    options,
    ...normalizeParams(params)
  });
}
var ZodMiniRecord = /* @__PURE__ */ $constructor("ZodMiniRecord", (inst, def) => {
  $ZodRecord.init(inst, def);
  ZodMiniType.init(inst, def);
});
// @__NO_SIDE_EFFECTS__
function record(keyType, valueType, params) {
  if (!valueType || !valueType._zod) {
    return new ZodMiniRecord({
      type: "record",
      keyType: /* @__PURE__ */ string2(),
      valueType: keyType,
      ...normalizeParams(valueType)
    });
  }
  return new ZodMiniRecord({
    type: "record",
    keyType,
    valueType,
    ...normalizeParams(params)
  });
}
var ZodMiniEnum = /* @__PURE__ */ $constructor("ZodMiniEnum", (inst, def) => {
  $ZodEnum.init(inst, def);
  ZodMiniType.init(inst, def);
  inst.options = [...inst._zod.values];
});
// @__NO_SIDE_EFFECTS__
function _enum(values, params) {
  const entries = Array.isArray(values) ? Object.fromEntries(values.map((v) => [v, v])) : values;
  return new ZodMiniEnum({
    type: "enum",
    entries,
    ...normalizeParams(params)
  });
}
var ZodMiniLiteral = /* @__PURE__ */ $constructor("ZodMiniLiteral", (inst, def) => {
  $ZodLiteral.init(inst, def);
  ZodMiniType.init(inst, def);
});
// @__NO_SIDE_EFFECTS__
function literal(value, params) {
  return new ZodMiniLiteral({
    type: "literal",
    values: Array.isArray(value) ? value : [value],
    ...normalizeParams(params)
  });
}
var ZodMiniOptional = /* @__PURE__ */ $constructor("ZodMiniOptional", (inst, def) => {
  $ZodOptional.init(inst, def);
  ZodMiniType.init(inst, def);
});
// @__NO_SIDE_EFFECTS__
function optional(innerType) {
  return new ZodMiniOptional({
    type: "optional",
    innerType
  });
}
var ZodMiniNullable = /* @__PURE__ */ $constructor("ZodMiniNullable", (inst, def) => {
  $ZodNullable.init(inst, def);
  ZodMiniType.init(inst, def);
});
// @__NO_SIDE_EFFECTS__
function nullable(innerType) {
  return new ZodMiniNullable({
    type: "nullable",
    innerType
  });
}

// src/desktop/tela/contrato.ts
var Opcao = object({ valor: string2(), rotulo: string2() });
var Permissao = object({ permitido: boolean2(), motivo: optional(string2()) });
var TipoDeCampo = _enum([
  "texto",
  "numero",
  "inteiro",
  "data",
  "escolha",
  "area",
  "oculto",
  "cep",
  "cnpj",
  "cpf",
  "telefone",
  "dataHora",
  "tempo",
  // Número com casas decimais, mostrado como 1.234,56 (o "moeda" do legado).
  "valor",
  // Lupa: escolhe um registro na lista de outra tela (busca.rota); grava a chave da linha e
  // mostra o título dela.
  "busca",
  // Só nos campos do comando: o arquivo vai em multipart/form-data, com o id do campo.
  "arquivo"
]);
var Coluna = object({
  // Estável: não muda quando o rótulo ou a consulta mudam.
  id: string2(),
  rotulo: string2(),
  tipo: _enum(["texto", "numero", "data"]),
  estreita: optional(boolean2()),
  // A lista aceita ordem={id} (ou -{id}, decrescente) por esta coluna.
  ordenavel: optional(boolean2()),
  // A soma da coluna com o filtro, em todas as páginas, para o rodapé ("1234.50").
  total: optional(string2()),
  // A célula é uma caixa S/N que grava ao marcar (Fonte.marcar): "S" marcada, o resto não.
  marcacao: optional(boolean2()),
  // O texto da célula, em minúsculas => o tom da etiqueta. "apagado" também esmaece a linha.
  tons: optional(record(string2(), _enum(["sucesso", "perigo", "atencao", "info", "neutro", "apagado", "andamento"]))),
  // Data que vence (validade, vencimento): a que já passou sai em vermelho.
  vence: optional(boolean2()),
  // A aba da lista cujos registros os números da célula abrem (a coluna Pedidos do orçamento).
  abreAba: optional(string2()),
  // A célula se edita na lista (ADR 0025), com o controle do campo da ficha. todos: a coluna
  // também tem o editar todos (ainda sem uso no desktop).
  editavel: optional(
    object({
      tipo: TipoDeCampo,
      opcoes: optional(array(Opcao)),
      casas: optional(number2()),
      maximo: optional(number2()),
      maiusculas: optional(boolean2()),
      todos: boolean2()
    })
  )
});
var CampoDoFiltro = object({
  id: string2(),
  rotulo: string2(),
  tipo: _enum(["texto", "numero", "escolha", "data", "busca"]),
  opcoes: optional(array(Opcao)),
  // Só na busca: a tela cuja lista se abre. O filtro manda a chave escolhida.
  busca: optional(object({ rota: string2() })),
  // A coluna da grade em que a caixa do filtro mora (ADR 0059). Sem ela, vai para Mais filtros.
  coluna: optional(string2()),
  // A busca rápida procura nele.
  rapida: optional(boolean2())
});
var Linha = object({
  // O que identifica o registro para abrir a edição.
  chave: string2(),
  // Como o registro se chama: o título da ficha dele.
  titulo: optional(string2()),
  // Uma célula por coluna, na ordem das colunas, já formatada para ler.
  celulas: array(string2()),
  // A linha é de outro registro (um contato) e abre a ficha deste, não a da chave.
  abre: optional(string2())
});
var CampoDoFormulario = object({
  id: string2(),
  rotulo: string2(),
  tipo: TipoDeCampo,
  valor: string2(),
  // Só na busca: a tela cuja lista se abre (/fx/{modulo}/{tela}/; vazia se não existe) e o nome
  // do registro gravado em valor.
  busca: optional(object({ rota: string2() })),
  texto: optional(string2()),
  opcoes: optional(array(Opcao)),
  obrigatorio: optional(boolean2()),
  somenteLeitura: optional(boolean2()),
  descricao: optional(string2()),
  // Quantos caracteres cabem.
  maximo: optional(number2()),
  // As casas decimais do valor.
  casas: optional(number2()),
  // O servidor grava em maiúsculas: o campo já mostra assim.
  maiusculas: optional(boolean2()),
  // Quantas das 12 colunas da grade do formulário o campo ocupa.
  largura: optional(int().check(_gte(1), _lte(12))),
  // O campo de que as opções deste dependem: mudou lá, as opções são pedidas de novo.
  dependeDe: optional(string2()),
  // O campo só aparece enquanto o outro tem um destes valores.
  quando: optional(object({ campo: string2(), valores: array(string2()) })),
  // A consulta que confere o valor quando a pessoa sai do campo.
  confere: optional(string2()),
  // Ao sair do campo, o servidor calcula outros a partir do que foi digitado (o func-js do legado).
  calcula: optional(boolean2()),
  // No arquivo: as extensões aceitas, sem o ponto (csv). Vazio: qualquer uma.
  extensoes: optional(array(string2())),
  // Senha ou token: o campo não mostra o que se digita e vem vazio. Na alteração, em branco,
  // o servidor mantém o gravado.
  segredo: optional(boolean2())
});
var Secao = object({
  id: string2(),
  rotulo: string2(),
  // Os campos da seção, por assunto. Grupo sem rótulo não ganha título.
  grupos: array(object({ rotulo: string2(), campos: array(string2()) }))
});
var Cabecalho = object({
  titulo: string2(),
  resumo: array(object({ rotulo: string2(), valor: string2() })),
  selos: array(string2())
});
var Comando = object({
  nome: string2(),
  rotulo: string2(),
  permitido: Permissao,
  // Apaga ou junta: o botão avisa pela cor.
  perigo: optional(boolean2()),
  onde: optional(_enum(["lista", "selecao"])),
  // Destino na faixa desta tela: o botão traz esse item ao painel, em vez de abrir o comando.
  aba: optional(string2()),
  // O texto que a janela do comando mostra acima dos campos (o layout esperado do CSV).
  descricao: optional(string2()),
  // Devolve arquivo: só este abre a aba no clique (o navegador barra a aberta depois da resposta).
  arquivo: optional(boolean2()),
  // Sem botão na barra: outra parte da tela o chama (o envio de foto pelo inspetor da ficha).
  escondido: optional(boolean2()),
  campos: optional(array(CampoDoFormulario))
});
var Arranjo = object({
  ordem: optional(string2()),
  colunas: array(string2()),
  escondidas: array(string2()),
  larguras: optional(record(string2(), int().check(_gte(1)))),
  congelada: optional(string2())
});
var GravacaoDoArranjo = union([
  object({ ok: literal(true) }),
  object({ ok: literal(false), geral: optional(string2()) })
]);
var Lista = object({
  // Como a tela se chama, no termo do GLOSSARY.md.
  titulo: string2(),
  colunas: array(Coluna),
  filtros: array(CampoDoFiltro),
  linhas: array(Linha),
  total: number2(),
  pagina: number2(),
  porPagina: number2(),
  incluir: Permissao,
  // Uma fila (as análises): a lista não mostra o botão Incluir.
  semIncluir: optional(boolean2()),
  // A faixa de indicadores da tela (modelo F, ADR 0053): toma o lugar da contagem por status.
  // aba: a lista que o clique abre.
  indicadores: optional(
    array(
      object({
        rotulo: string2(),
        quantidade: number2(),
        soma: optional(string2()),
        tom: optional(_enum(["sucesso", "perigo", "atencao", "info", "neutro", "apagado", "andamento"])),
        aba: optional(string2())
      })
    )
  ),
  // Quantos registros há em cada valor de um filtro de escolha, com o resto do filtro aplicado.
  // A barra acima da lista mostra um por valor; o clique filtra por ele.
  contagem: optional(
    object({
      filtro: string2(),
      valores: array(
        object({
          valor: string2(),
          rotulo: string2(),
          quantidade: number2(),
          // A soma de valor do grupo, já formatada ("58.230,75"): vira o número grande da faixa.
          soma: optional(string2()),
          tom: optional(_enum(["sucesso", "perigo", "atencao", "info", "neutro", "apagado", "andamento"]))
        })
      )
    })
  ),
  // Onde o registro abre: numa janela sobre a lista, numa ficha em aba própria, ou numa
  // janela com desenho próprio (livre), registrado pela rota em livres/registro.ts.
  edicao: optional(_enum(["janela", "ficha", "livre"])),
  // Títulos da inclusão e da edição, e a largura quando é janela.
  janela: object({ incluir: string2(), editar: string2(), largura: optional(number2()) }),
  // Só na principal: a faixa da lista. A primeira é a principal, com id vazio.
  // Sem rota, o item é outra lista desta tela. Com rota, monta essa tela no miolo.
  abas: optional(array(object({ id: string2(), rotulo: string2(), rota: optional(string2()) }))),
  // Os comandos da barra da lista: sem registro, ou sobre as linhas marcadas.
  comandos: optional(array(Comando)),
  // A ordem em que as linhas vieram, como foi pedida; sem ela, a ordem é a da tela.
  ordem: optional(string2()),
  // A escolha desta conta nesta lista. Sem ela, vale o padrão da tela. As colunas e as
  // células acima continuam na ordem da tela; a escondida continua aqui para voltar.
  arranjo: optional(Arranjo),
  // A lista só consulta com filtro. Sem ele, as linhas vêm vazias e o vazio é sempre o mesmo.
  pedeFiltro: optional(boolean2())
});
var FilhaDoRegistro = object({
  id: string2(),
  rotulo: string2(),
  rota: string2(),
  habilitada: boolean2(),
  edicao: _enum(["janela", "aoLado"])
});
var Formulario = object({
  // Vazia na inclusão.
  chave: string2(),
  campos: array(CampoDoFormulario),
  gravar: Permissao,
  // Sem seções, os campos vão na ordem em que vieram.
  secoes: optional(array(Secao)),
  cabecalho: optional(Cabecalho),
  comandos: optional(array(Comando)),
  // Listas de outra tela presas a este registro (Contatos do cliente). A rota responde como uma
  // tela inteira (lista, form/, comando/...), já recortada pelo registro. Na inclusão vêm
  // desabilitadas e sem rota: só existem depois de gravar. edicao: 'janela' abre o registro filho
  // numa janela; 'aoLado' põe o formulário ao lado da lista e o esvazia depois de gravar (itens).
  filhas: optional(array(FilhaDoRegistro))
});
var SecaoDoInspetor = object({
  titulo: string2(),
  linhas: array(
    object({
      rotulo: string2(),
      valor: string2(),
      tom: optional(_enum(["sucesso", "perigo", "atencao", "info", "neutro"])),
      destaque: optional(boolean2())
    })
  )
});
var Inspetor = object({
  chave: string2(),
  cabecalho: optional(Cabecalho),
  // Quando a tela manda as seções, elas tomam o lugar das células da linha.
  secoes: optional(array(SecaoDoInspetor)),
  // As tabelas do painel inferior (MOVIMENTOS, SIMULAÇÃO): só leitura, uma aba cada, antes das filhas.
  tabelas: optional(
    array(
      object({
        id: string2(),
        titulo: string2(),
        colunas: array(object({ rotulo: string2(), numero: optional(boolean2()) })),
        linhas: array(array(string2())),
        // A coluna cujo valor pinta a linha (a operação do histórico: E entrada, S saída).
        tons: optional(
          object({
            coluna: number2(),
            valores: record(string2(), _enum(["sucesso", "perigo", "atencao", "info", "neutro"]))
          })
        )
      })
    )
  ),
  // As fotos do registro (o produto): a primeira aparece grande no topo do inspetor.
  // id: a foto guardada no bucket do ERP, que a pessoa pode remover; sem id, a do legado.
  imagens: optional(array(object({ id: optional(string2()), url: string2(), titulo: string2() }))),
  // O envio de fotos pela ficha: os comandos e se a pessoa pode (motivo quando não pode).
  fotos: optional(
    object({ enviar: string2(), remover: string2(), permitido: boolean2(), motivo: optional(string2()) })
  ),
  filhas: optional(array(extend2(FilhaDoRegistro, { total: optional(number2()) })))
});
var Gravacao = union([
  // atualizarPai: gravou ou excluiu numa lista filha, e o pai mudou com isso (os totais do
  // pedido): a ficha do pai se recarrega.
  // arquivo: o comando gerou um arquivo (PDF, planilha). A rota o entrega uma vez só: o PDF abre
  // numa aba do navegador, o resto baixa (o servidor diz qual pelo Content-Disposition).
  object({
    ok: literal(true),
    chave: string2(),
    atualizarPai: optional(boolean2()),
    arquivo: optional(object({ nome: string2(), rota: string2() })),
    // continuar: o comando segue no navegador (livres/registro.ts, CONTINUACOES), com estas chaves.
    continuar: optional(object({ nome: string2(), chaves: array(string2()) }))
  }),
  // erros: uma mensagem por campo, pelo id. geral: o que não é de um campo só. confirmar: o
  // servidor conferiu e pergunta antes de gravar; quem confirma envia de novo com confirmado=S.
  object({
    ok: literal(false),
    erros: optional(record(string2(), string2())),
    geral: optional(string2()),
    confirmar: optional(string2()),
    // Na importação: um erro por linha do arquivo, para a janela listar e a pessoa copiar.
    linhas: optional(array(object({ linha: number2(), mensagem: string2() })))
  })
]);
var CelulaGravada = union([
  object({ ok: literal(true), chave: string2(), celula: string2() }),
  object({ ok: literal(false), erro: string2() })
]);
var Conferencia = object({
  tom: _enum(["ok", "erro", "atencao"]),
  mensagem: optional(string2()),
  registro: optional(object({ chave: string2(), titulo: string2() })),
  acao: optional(object({ comando: optional(string2()), rotulo: string2() }))
});
var Calculo = object({
  valores: record(string2(), string2()),
  aviso: optional(string2())
});
var Opcoes = object({ opcoes: array(Opcao) });
var GUARDADO = {
  lista: (fonte) => [fonte.id, "lista"],
  formulario: (fonte, chave) => [fonte.id, "formulario", chave],
  inspetor: (fonte, aba, chave) => [fonte.id, "inspetor", aba, chave]
};
function mensagemDe(erro) {
  return erro instanceof Error ? erro.message : String(erro);
}

// node_modules/@ui-sdk/core/dist/foundation/focus/focus-recovery.js
function createFocusRecovery(options) {
  const bound = /* @__PURE__ */ new WeakMap();
  let holder = null;
  const innermost = (node) => {
    for (let el = node instanceof Element ? node : null; el; el = el.parentElement) {
      if (bound.has(el)) {
        return el;
      }
    }
    return null;
  };
  return {
    /** Tracks a bound part. Call it from the slot's `bind` and return its cleanup. */
    bind(el, part) {
      bound.set(el, part);
      const focusin = (event) => {
        if (innermost(event.target) === el) {
          holder = el;
        }
      };
      const focusout = () => queueMicrotask(() => {
        if (holder === el && el.isConnected && !el.contains(document.activeElement)) {
          holder = null;
        }
      });
      el.addEventListener("focusin", focusin);
      el.addEventListener("focusout", focusout);
      return () => {
        el.removeEventListener("focusin", focusin);
        el.removeEventListener("focusout", focusout);
        bound.delete(el);
        const active2 = typeof document === "undefined" ? null : document.activeElement;
        const held3 = el.contains(active2) || holder === el && (!active2 || active2 === document.body);
        if (holder === el) {
          holder = null;
        }
        if (!held3) {
          return;
        }
        const lost = { key: part.key, props: part.props, el };
        queueMicrotask(() => {
          const now = document.activeElement;
          if (now && now !== document.body && now.isConnected && !el.contains(now)) {
            return;
          }
          const target = options.fallback(lost);
          if (target?.isConnected) {
            target.focus({ preventScroll: true });
          }
        });
      };
    }
  };
}

// node_modules/@ui-sdk/core/dist/foundation/popups/modal-attribute.js
function modalAttribute(attribute) {
  if (attribute === null) {
    return void 0;
  }
  if (attribute === "false") {
    return false;
  }
  if (attribute === "pointer" || attribute === "trap-focus") {
    return attribute;
  }
  return true;
}
function pointerModalAttribute(attribute) {
  if (attribute === null) {
    return void 0;
  }
  if (attribute === "false") {
    return false;
  }
  if (attribute === "pointer") {
    return "pointer";
  }
  return true;
}

// node_modules/@ui-sdk/core/dist/foundation/kernel/inline-style.js
function css(declarations) {
  let text = "";
  for (const property in declarations) {
    const value = declarations[property];
    if (value !== void 0) {
      text += `${text ? ";" : ""}${property}:${value}`;
    }
  }
  return text;
}

export {
  require_react,
  require_jsx_runtime,
  useQueryClient,
  QueryClientProvider,
  keepPreviousData,
  QueryClient,
  useQuery,
  useMutation,
  require_react_dom,
  createAsyncOptions,
  activeElement,
  initialApple,
  ariaKeyshortcuts,
  formatShortcut,
  pageLocale,
  bindPageLocale,
  localeOf,
  orientationOf,
  stepFor,
  moveIndex,
  scrollToShow,
  filterAttribute,
  openAttrs,
  idPart,
  deriveFromOptions,
  measureScrollerEarly,
  trackInput,
  registerPopupElement,
  ownsEvent,
  isTabbable,
  bindTabStop,
  openerOf,
  deriveOpen,
  popupTriggerAttrs,
  disabledTriggerAttrs,
  popupContentAttrs,
  keyWhileBound,
  flagWhileBound,
  settleFlag,
  isDismissal,
  resolveSource,
  changeFrom,
  log,
  changeSource,
  createChange,
  dispatch,
  elements,
  runAction,
  announcePending,
  createPopup,
  popupState,
  preparePosition,
  createRovingFocus,
  contentAnchor,
  placementOptions,
  styleReset,
  popoverPreset,
  dialogPreset,
  alertDialogPreset,
  datePickerPreset,
  afterReset,
  keepsValueOnReset,
  formInternals,
  setComponentValidity,
  isDisabled,
  bindValueInput,
  bindInternals,
  takeTypedText,
  checkName,
  itemIconPart,
  initialComboboxState,
  syncComboboxState,
  comboboxApi,
  live,
  direct,
  comboboxSlots,
  buttonElement,
  opensElsewhere,
  bindPartShortcut,
  shortcutOf,
  shortcutSlot,
  menuApi,
  menuSlots,
  menuCheckable,
  initialSelectState,
  syncSelectState,
  selectApi,
  selectSlots,
  definePrimitive,
  ATALHOS,
  LugarDosAtalhosProvider,
  useLugarDosAtalhos,
  useAtalho,
  useEscopoDaTela,
  cx,
  CONTROLE,
  renderElement,
  usePrimitive,
  reading,
  extendHandle,
  slotIn,
  readIn,
  HandleScope,
  useNearest,
  useHandle,
  usePart,
  createParts,
  useAround,
  sharesProps,
  Check,
  Icone,
  iconeDoComando,
  Aviso,
  Button,
  bindPopupContent,
  bindTrigger,
  popupTrigger,
  popupContent,
  popupViewport,
  popupTitle,
  popupDescription,
  popupClose,
  popupArrow,
  useControllerEntry,
  usePopupContainer,
  useOwnContainer,
  renderPopup,
  sheetViewport,
  SheetHeaderContext,
  sheetHeader,
  inSheetHeader,
  Connected,
  Tooltip,
  TooltipTrigger,
  TooltipContent,
  Tecla,
  NaBarraDeComandos,
  classesDoBotao,
  Botao,
  useFieldControl,
  ownDescription,
  controlRender,
  Input,
  mascaraDeValor,
  Campo,
  Entrada,
  AreaDeTexto,
  string2 as string,
  number2 as number,
  boolean2 as boolean,
  array,
  object,
  _enum,
  optional,
  nullable,
  Comando,
  GravacaoDoArranjo,
  Lista,
  Formulario,
  Inspetor,
  Gravacao,
  CelulaGravada,
  Conferencia,
  Calculo,
  Opcoes,
  GUARDADO,
  mensagemDe,
  createFocusRecovery,
  modalAttribute,
  pointerModalAttribute,
  css
};
