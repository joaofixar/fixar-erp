/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */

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
  hiddenAttrs,
  supportsHiddenUntilFound,
  bindFindable
};
