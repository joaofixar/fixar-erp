'use strict';
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');
const source = fs.readFileSync(__dirname + '/../dashboard.js', 'utf8');
const pending = [], rendered = [], errors = [], handlers = {};
let filters = 'id=faturamento&f_visaoNegocio=todas&f_dataInicio=2026-08-01&f_dataFim=2026-11-19';
const state = { configuration: {}, selectedId: 'faturamento', loading: false, requestId: 0 };
const context = {
  state, window: {}, URLSearchParams, Promise,
  titleBulkSaving: false, titleEditing: null, indicatorLoadAbort: null,
  AbortController: class {
    constructor() { this.signal = { aborted: false }; }
    abort() { this.signal.aborted = true; }
  },
  selectedDefinition: () => ({}), indicatorParams: () => new URLSearchParams(filters),
  indicatorOpeningId: '', listPrintSelection: {},
  $: () => ({ addEventListener: (event, handler) => { handlers[event] = handler; } }),
  setExportAvailability() {}, renderLoading() {},
  completeLoadingProgress: () => Promise.resolve(),
  renderResult: data => rendered.push(data), renderError: error => errors.push(error),
  persistCurrentFilters: () => Promise.resolve(), showToast() {},
  request: (url, options) => new Promise((resolve, reject) => pending.push({ url, options, resolve, reject }))
};
vm.createContext(context);
vm.runInContext(source.slice(source.indexOf('  function loadIndicator('), source.indexOf('  function accessItems(')), context);
const submit = source.split('\n').find(line => line.includes("$('#indicatorFilters').addEventListener('submit'"));
assert(submit, 'Usa o mesmo evento de Aplicar do formulário real.');
vm.runInContext(submit, context);
const tick = () => new Promise(resolve => setImmediate(resolve));

(async () => {
  context.loadIndicator(true);
  assert.equal(pending.length, 1);
  filters = 'id=faturamento&f_visaoNegocio=servico&f_dataInicio=2026-11-05&f_dataFim=2026-11-10';
  handlers.submit({ preventDefault() {} });
  assert.equal(pending.length, 2, 'Aplicar outro período/visão durante uma carga inicia a consulta dos novos filtros.');
  assert.equal(pending[0].options.signal.aborted, true, 'Cancela a carga anterior.');
  const latest = new URLSearchParams(pending[1].url.split('?')[1]);
  assert.equal(latest.get('f_visaoNegocio'), 'servico');
  assert.equal(latest.get('f_dataInicio'), '2026-11-05');
  assert.equal(latest.get('f_dataFim'), '2026-11-10');
  const result = { calendario: { valor: 30, quantidade: 100 }, grafico: { valor: 30, quantidade: .1 } };
  pending[1].resolve(result);
  await tick();
  assert.deepStrictEqual(rendered, [result]);
  assert.equal(state.loading, false);
  assert.equal(new URLSearchParams(state.exportParams).get('f_dataInicio'), '2026-11-05');
  // Mesmo que o transporte entregue a resposta cancelada depois, ela não repinta a tela.
  pending[0].resolve({ calendario: { valor: 99999 }, grafico: { valor: 99999 } });
  await tick();
  assert.deepStrictEqual(rendered, [result]);
  assert.equal(state.loading, false);
  assert.deepStrictEqual(errors, []);
  console.log('OK: último período e visão aplicados prevalecem durante consulta, exportação acompanha e resposta antiga não sobrescreve totais.');
})().catch(error => { console.error(error); process.exit(1); });
