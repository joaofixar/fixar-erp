// @ts-nocheck
// Ajuda da tela.

function wikiAjuda(_0xa8c4d0, _0x55cae1, _0x278507, _0x436f0d, _0x40704c) {
  $(".colunaAcoes").remove();
  $(".list-options-form").remove();
  $elem = $("#" + _0xa8c4d0);
  $janela = $elem.closest(".ui-dialog-content");
  titulo = $elem.data("titleTab");
  if (!titulo) {
    titulo = $elem.closest(".ui-tabs-panel").data("titleTab");
  }
  if (!titulo) {
    titulo = "?";
  }
  var _0x1934bb =
    "&janelaTipo=JANELA" +
    "&janelaHref=" +
    encodeURIComponent($janela.data("janelaHref")) +
    "&janelaTitulo=" +
    encodeURIComponent($janela.data("janelaTituloWin"));
  if (_0x55cae1) {
    _0x1934bb +=
      "&itemTipo=" +
      encodeURIComponent(_0x55cae1) +
      "&itemHref=" +
      encodeURIComponent($elem.data("href")) +
      "&itemTitulo=" +
      encodeURIComponent(titulo);
  }
  if (_0x278507) {
    _0x1934bb +=
      "&subitemTipo=" +
      encodeURIComponent(_0x278507) +
      "&subitemHref=" +
      encodeURIComponent(_0x436f0d) +
      "&subitemTitulo=" +
      encodeURIComponent(_0x40704c);
  }
  const _0xf0f5f = $elem.data("divIdRoot") ? $elem.data("divIdRoot") : divIdRootAberto();
  abrirJanela(
    false,
    _0xf0f5f,
    _0xa8c4d0,
    unique(),
    "",
    "Ajuda",
    "/etc/etc019/outro/etc019OutroAjuda/",
    _0x1934bb,
  );
}
