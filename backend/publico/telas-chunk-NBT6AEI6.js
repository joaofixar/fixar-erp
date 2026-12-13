/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */

// node_modules/@ui-sdk/core/dist/foundation/drag-and-drop/pointer.js
var followed = /* @__PURE__ */ new WeakSet();
var isDragPress = (event) => followed.has(event);
function swallowNextClick(doc, untilRelease = false, pointerId) {
  const view = doc.defaultView ?? window;
  const ours = (event) => pointerId === void 0 || !("pointerId" in event) || event.pointerId === pointerId;
  const swallow = (event) => {
    if (!ours(event)) {
      return;
    }
    event.preventDefault();
    event.stopPropagation();
    doc.removeEventListener("click", swallow, true);
    doc.removeEventListener("auxclick", swallow, true);
  };
  const forget = () => {
    doc.removeEventListener("click", swallow, true);
    doc.removeEventListener("auxclick", swallow, true);
    doc.removeEventListener("pointerdown", press, true);
    doc.removeEventListener("pointerup", release, true);
    doc.removeEventListener("pointercancel", release, true);
  };
  const press = (event) => ours(event) && forget();
  const release = (event) => ours(event) && view.setTimeout(forget);
  doc.addEventListener("click", swallow, true);
  doc.addEventListener("auxclick", swallow, true);
  doc.addEventListener("pointerdown", press, true);
  if (!untilRelease) {
    return view.setTimeout(forget);
  }
  doc.addEventListener("pointerup", release, true);
  doc.addEventListener("pointercancel", release, true);
}

export {
  isDragPress,
  swallowNextClick
};
