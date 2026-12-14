// Depois do deploy, a tela nova tem de chegar sem Ctrl+F5. O navegador e a Cloudflare guardam
// por endereço, então o pacote das telas leva a versão que a página traz (meta fx-telas, a data
// dos arquivos na imagem). O desktop liga o shell e o tema do mesmo jeito.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";

const template = readFileSync(new URL("../src/hardness3/smarty/templates/index.tpl", import.meta.url), "utf8");

// O pacote em si (meta fx-telas no shell): testes/o-usuario-no-topo.mjs.
test("o desktop liga o shell, o tema e o pacote com a data do arquivo", () => {
  for (const arquivo of ["shell.css", "tema.css", "shell.js"]) {
    assert.match(template, new RegExp("/fx/" + arquivo.replace(".", "\\.") + "\\?v=\\{\\(\\$fx\\|cat:'" + arquivo.replace(".", "\\.") + "'\\)\\|@filemtime\\}"));
  }
  assert.match(template, /<meta name="fx-telas" content="\{\(\$fx\|cat:'telas\.js'\)\|@filemtime\}-\{\(\$fx\|cat:'telas\.css'\)\|@filemtime\}">/);
});
