/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Data,
  Intervalo,
  Paginacao
} from "./telas-chunk-UWEJLPHS.js";
import {
  Abas,
  Janela,
  Procura,
  useJanela
} from "./telas-chunk-5AIJXUTJ.js";
import {
  ATALHOS,
  AreaDeTexto,
  Aviso,
  Botao,
  CONTROLE,
  Calculo,
  Campo,
  Conferencia,
  Entrada,
  Escolha,
  Formulario,
  GUARDADO,
  Grade,
  Gravacao,
  GravacaoDoArranjo,
  Icone,
  Lista,
  LugarDosAtalhosProvider,
  Opcoes,
  Tecla,
  Vazio,
  keepPreviousData,
  mascaraDeValor,
  mensagemDe,
  require_jsx_runtime,
  require_react,
  require_react_dom,
  useAtalho,
  useEscopoDaTela,
  useQuery,
  useQueryClient
} from "./telas-chunk-FE2YUVY5.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// node_modules/@tanstack/react-table/build/lib/index.mjs
var React = __toESM(require_react(), 1);

// node_modules/@tanstack/table-core/build/lib/index.mjs
function functionalUpdate(updater, input) {
  return typeof updater === "function" ? updater(input) : updater;
}
function makeStateUpdater(key, instance) {
  return (updater) => {
    instance.setState((old) => {
      return {
        ...old,
        [key]: functionalUpdate(updater, old[key])
      };
    });
  };
}
function isFunction(d) {
  return d instanceof Function;
}
function isNumberArray(d) {
  return Array.isArray(d) && d.every((val) => typeof val === "number");
}
function flattenBy(arr, getChildren) {
  const flat = [];
  const recurse = (subArr) => {
    subArr.forEach((item) => {
      flat.push(item);
      const children = getChildren(item);
      if (children != null && children.length) {
        recurse(children);
      }
    });
  };
  recurse(arr);
  return flat;
}
function memo(getDeps, fn, opts) {
  let deps = [];
  let result;
  return (depArgs) => {
    let depTime;
    if (opts.key && opts.debug) depTime = Date.now();
    const newDeps = getDeps(depArgs);
    const depsChanged = newDeps.length !== deps.length || newDeps.some((dep, index) => deps[index] !== dep);
    if (!depsChanged) {
      return result;
    }
    deps = newDeps;
    let resultTime;
    if (opts.key && opts.debug) resultTime = Date.now();
    result = fn(...newDeps);
    opts == null || opts.onChange == null || opts.onChange(result);
    if (opts.key && opts.debug) {
      if (opts != null && opts.debug()) {
        const depEndTime = Math.round((Date.now() - depTime) * 100) / 100;
        const resultEndTime = Math.round((Date.now() - resultTime) * 100) / 100;
        const resultFpsPercentage = resultEndTime / 16;
        const pad = (str, num) => {
          str = String(str);
          while (str.length < num) {
            str = " " + str;
          }
          return str;
        };
        console.info(`%c⏱ ${pad(resultEndTime, 5)} /${pad(depEndTime, 5)} ms`, `
            font-size: .6rem;
            font-weight: bold;
            color: hsl(${Math.max(0, Math.min(120 - 120 * resultFpsPercentage, 120))}deg 100% 31%);`, opts == null ? void 0 : opts.key);
      }
    }
    return result;
  };
}
function getMemoOptions(tableOptions, debugLevel, key, onChange) {
  return {
    debug: () => {
      var _tableOptions$debugAl;
      return (_tableOptions$debugAl = tableOptions == null ? void 0 : tableOptions.debugAll) != null ? _tableOptions$debugAl : tableOptions[debugLevel];
    },
    key: false,
    onChange
  };
}
function createCell(table, row, column, columnId) {
  const getRenderValue = () => {
    var _cell$getValue;
    return (_cell$getValue = cell.getValue()) != null ? _cell$getValue : table.options.renderFallbackValue;
  };
  const cell = {
    id: `${row.id}_${column.id}`,
    row,
    column,
    getValue: () => row.getValue(columnId),
    renderValue: getRenderValue,
    getContext: memo(() => [table, column, row, cell], (table2, column2, row2, cell2) => ({
      table: table2,
      column: column2,
      row: row2,
      cell: cell2,
      getValue: cell2.getValue,
      renderValue: cell2.renderValue
    }), getMemoOptions(table.options, "debugCells", "cell.getContext"))
  };
  table._features.forEach((feature) => {
    feature.createCell == null || feature.createCell(cell, column, row, table);
  }, {});
  return cell;
}
function createColumn(table, columnDef, depth, parent) {
  var _ref, _resolvedColumnDef$id;
  const defaultColumn = table._getDefaultColumnDef();
  const resolvedColumnDef = {
    ...defaultColumn,
    ...columnDef
  };
  const accessorKey = resolvedColumnDef.accessorKey;
  let id = (_ref = (_resolvedColumnDef$id = resolvedColumnDef.id) != null ? _resolvedColumnDef$id : accessorKey ? typeof String.prototype.replaceAll === "function" ? accessorKey.replaceAll(".", "_") : accessorKey.replace(/\./g, "_") : void 0) != null ? _ref : typeof resolvedColumnDef.header === "string" ? resolvedColumnDef.header : void 0;
  let accessorFn;
  if (resolvedColumnDef.accessorFn) {
    accessorFn = resolvedColumnDef.accessorFn;
  } else if (accessorKey) {
    if (accessorKey.includes(".")) {
      accessorFn = (originalRow) => {
        let result = originalRow;
        for (const key of accessorKey.split(".")) {
          var _result;
          result = (_result = result) == null ? void 0 : _result[key];
          if (false) {
            console.warn(`"${key}" in deeply nested key "${accessorKey}" returned undefined.`);
          }
        }
        return result;
      };
    } else {
      accessorFn = (originalRow) => originalRow[resolvedColumnDef.accessorKey];
    }
  }
  if (!id) {
    if (false) {
      throw new Error(resolvedColumnDef.accessorFn ? `Columns require an id when using an accessorFn` : `Columns require an id when using a non-string header`);
    }
    throw new Error();
  }
  let column = {
    id: `${String(id)}`,
    accessorFn,
    parent,
    depth,
    columnDef: resolvedColumnDef,
    columns: [],
    getFlatColumns: memo(() => [true], () => {
      var _column$columns;
      return [column, ...(_column$columns = column.columns) == null ? void 0 : _column$columns.flatMap((d) => d.getFlatColumns())];
    }, getMemoOptions(table.options, "debugColumns", "column.getFlatColumns")),
    getLeafColumns: memo(() => [table._getOrderColumnsFn()], (orderColumns2) => {
      var _column$columns2;
      if ((_column$columns2 = column.columns) != null && _column$columns2.length) {
        let leafColumns = column.columns.flatMap((column2) => column2.getLeafColumns());
        return orderColumns2(leafColumns);
      }
      return [column];
    }, getMemoOptions(table.options, "debugColumns", "column.getLeafColumns"))
  };
  for (const feature of table._features) {
    feature.createColumn == null || feature.createColumn(column, table);
  }
  return column;
}
var debug = "debugHeaders";
function createHeader(table, column, options) {
  var _options$id;
  const id = (_options$id = options.id) != null ? _options$id : column.id;
  let header = {
    id,
    column,
    index: options.index,
    isPlaceholder: !!options.isPlaceholder,
    placeholderId: options.placeholderId,
    depth: options.depth,
    subHeaders: [],
    colSpan: 0,
    rowSpan: 0,
    headerGroup: null,
    getLeafHeaders: () => {
      const leafHeaders = [];
      const recurseHeader = (h) => {
        if (h.subHeaders && h.subHeaders.length) {
          h.subHeaders.map(recurseHeader);
        }
        leafHeaders.push(h);
      };
      recurseHeader(header);
      return leafHeaders;
    },
    getContext: () => ({
      table,
      header,
      column
    })
  };
  table._features.forEach((feature) => {
    feature.createHeader == null || feature.createHeader(header, table);
  });
  return header;
}
var Headers = {
  createTable: (table) => {
    table.getHeaderGroups = memo(() => [table.getAllColumns(), table.getVisibleLeafColumns(), table.getState().columnPinning.left, table.getState().columnPinning.right], (allColumns, leafColumns, left, right) => {
      var _left$map$filter, _right$map$filter;
      const leftColumns = (_left$map$filter = left == null ? void 0 : left.map((columnId) => leafColumns.find((d) => d.id === columnId)).filter(Boolean)) != null ? _left$map$filter : [];
      const rightColumns = (_right$map$filter = right == null ? void 0 : right.map((columnId) => leafColumns.find((d) => d.id === columnId)).filter(Boolean)) != null ? _right$map$filter : [];
      const centerColumns = leafColumns.filter((column) => !(left != null && left.includes(column.id)) && !(right != null && right.includes(column.id)));
      const headerGroups = buildHeaderGroups(allColumns, [...leftColumns, ...centerColumns, ...rightColumns], table);
      return headerGroups;
    }, getMemoOptions(table.options, debug, "getHeaderGroups"));
    table.getCenterHeaderGroups = memo(() => [table.getAllColumns(), table.getVisibleLeafColumns(), table.getState().columnPinning.left, table.getState().columnPinning.right], (allColumns, leafColumns, left, right) => {
      leafColumns = leafColumns.filter((column) => !(left != null && left.includes(column.id)) && !(right != null && right.includes(column.id)));
      return buildHeaderGroups(allColumns, leafColumns, table, "center");
    }, getMemoOptions(table.options, debug, "getCenterHeaderGroups"));
    table.getLeftHeaderGroups = memo(() => [table.getAllColumns(), table.getVisibleLeafColumns(), table.getState().columnPinning.left], (allColumns, leafColumns, left) => {
      var _left$map$filter2;
      const orderedLeafColumns = (_left$map$filter2 = left == null ? void 0 : left.map((columnId) => leafColumns.find((d) => d.id === columnId)).filter(Boolean)) != null ? _left$map$filter2 : [];
      return buildHeaderGroups(allColumns, orderedLeafColumns, table, "left");
    }, getMemoOptions(table.options, debug, "getLeftHeaderGroups"));
    table.getRightHeaderGroups = memo(() => [table.getAllColumns(), table.getVisibleLeafColumns(), table.getState().columnPinning.right], (allColumns, leafColumns, right) => {
      var _right$map$filter2;
      const orderedLeafColumns = (_right$map$filter2 = right == null ? void 0 : right.map((columnId) => leafColumns.find((d) => d.id === columnId)).filter(Boolean)) != null ? _right$map$filter2 : [];
      return buildHeaderGroups(allColumns, orderedLeafColumns, table, "right");
    }, getMemoOptions(table.options, debug, "getRightHeaderGroups"));
    table.getFooterGroups = memo(() => [table.getHeaderGroups()], (headerGroups) => {
      return [...headerGroups].reverse();
    }, getMemoOptions(table.options, debug, "getFooterGroups"));
    table.getLeftFooterGroups = memo(() => [table.getLeftHeaderGroups()], (headerGroups) => {
      return [...headerGroups].reverse();
    }, getMemoOptions(table.options, debug, "getLeftFooterGroups"));
    table.getCenterFooterGroups = memo(() => [table.getCenterHeaderGroups()], (headerGroups) => {
      return [...headerGroups].reverse();
    }, getMemoOptions(table.options, debug, "getCenterFooterGroups"));
    table.getRightFooterGroups = memo(() => [table.getRightHeaderGroups()], (headerGroups) => {
      return [...headerGroups].reverse();
    }, getMemoOptions(table.options, debug, "getRightFooterGroups"));
    table.getFlatHeaders = memo(() => [table.getHeaderGroups()], (headerGroups) => {
      return headerGroups.map((headerGroup) => {
        return headerGroup.headers;
      }).flat();
    }, getMemoOptions(table.options, debug, "getFlatHeaders"));
    table.getLeftFlatHeaders = memo(() => [table.getLeftHeaderGroups()], (left) => {
      return left.map((headerGroup) => {
        return headerGroup.headers;
      }).flat();
    }, getMemoOptions(table.options, debug, "getLeftFlatHeaders"));
    table.getCenterFlatHeaders = memo(() => [table.getCenterHeaderGroups()], (left) => {
      return left.map((headerGroup) => {
        return headerGroup.headers;
      }).flat();
    }, getMemoOptions(table.options, debug, "getCenterFlatHeaders"));
    table.getRightFlatHeaders = memo(() => [table.getRightHeaderGroups()], (left) => {
      return left.map((headerGroup) => {
        return headerGroup.headers;
      }).flat();
    }, getMemoOptions(table.options, debug, "getRightFlatHeaders"));
    table.getCenterLeafHeaders = memo(() => [table.getCenterFlatHeaders()], (flatHeaders) => {
      return flatHeaders.filter((header) => {
        var _header$subHeaders;
        return !((_header$subHeaders = header.subHeaders) != null && _header$subHeaders.length);
      });
    }, getMemoOptions(table.options, debug, "getCenterLeafHeaders"));
    table.getLeftLeafHeaders = memo(() => [table.getLeftFlatHeaders()], (flatHeaders) => {
      return flatHeaders.filter((header) => {
        var _header$subHeaders2;
        return !((_header$subHeaders2 = header.subHeaders) != null && _header$subHeaders2.length);
      });
    }, getMemoOptions(table.options, debug, "getLeftLeafHeaders"));
    table.getRightLeafHeaders = memo(() => [table.getRightFlatHeaders()], (flatHeaders) => {
      return flatHeaders.filter((header) => {
        var _header$subHeaders3;
        return !((_header$subHeaders3 = header.subHeaders) != null && _header$subHeaders3.length);
      });
    }, getMemoOptions(table.options, debug, "getRightLeafHeaders"));
    table.getLeafHeaders = memo(() => [table.getLeftHeaderGroups(), table.getCenterHeaderGroups(), table.getRightHeaderGroups()], (left, center, right) => {
      var _left$0$headers, _left$, _center$0$headers, _center$, _right$0$headers, _right$;
      return [...(_left$0$headers = (_left$ = left[0]) == null ? void 0 : _left$.headers) != null ? _left$0$headers : [], ...(_center$0$headers = (_center$ = center[0]) == null ? void 0 : _center$.headers) != null ? _center$0$headers : [], ...(_right$0$headers = (_right$ = right[0]) == null ? void 0 : _right$.headers) != null ? _right$0$headers : []].map((header) => {
        return header.getLeafHeaders();
      }).flat();
    }, getMemoOptions(table.options, debug, "getLeafHeaders"));
  }
};
function buildHeaderGroups(allColumns, columnsToGroup, table, headerFamily) {
  var _headerGroups$0$heade, _headerGroups$;
  let maxDepth = 0;
  const findMaxDepth = function(columns, depth) {
    if (depth === void 0) {
      depth = 1;
    }
    maxDepth = Math.max(maxDepth, depth);
    columns.filter((column) => column.getIsVisible()).forEach((column) => {
      var _column$columns;
      if ((_column$columns = column.columns) != null && _column$columns.length) {
        findMaxDepth(column.columns, depth + 1);
      }
    }, 0);
  };
  findMaxDepth(allColumns);
  let headerGroups = [];
  const createHeaderGroup = (headersToGroup, depth) => {
    const headerGroup = {
      depth,
      id: [headerFamily, `${depth}`].filter(Boolean).join("_"),
      headers: []
    };
    const pendingParentHeaders = [];
    headersToGroup.forEach((headerToGroup) => {
      const latestPendingParentHeader = [...pendingParentHeaders].reverse()[0];
      const isLeafHeader = headerToGroup.column.depth === headerGroup.depth;
      let column;
      let isPlaceholder = false;
      if (isLeafHeader && headerToGroup.column.parent) {
        column = headerToGroup.column.parent;
      } else {
        column = headerToGroup.column;
        isPlaceholder = true;
      }
      if (latestPendingParentHeader && (latestPendingParentHeader == null ? void 0 : latestPendingParentHeader.column) === column) {
        latestPendingParentHeader.subHeaders.push(headerToGroup);
      } else {
        const header = createHeader(table, column, {
          id: [headerFamily, depth, column.id, headerToGroup == null ? void 0 : headerToGroup.id].filter(Boolean).join("_"),
          isPlaceholder,
          placeholderId: isPlaceholder ? `${pendingParentHeaders.filter((d) => d.column === column).length}` : void 0,
          depth,
          index: pendingParentHeaders.length
        });
        header.subHeaders.push(headerToGroup);
        pendingParentHeaders.push(header);
      }
      headerGroup.headers.push(headerToGroup);
      headerToGroup.headerGroup = headerGroup;
    });
    headerGroups.push(headerGroup);
    if (depth > 0) {
      createHeaderGroup(pendingParentHeaders, depth - 1);
    }
  };
  const bottomHeaders = columnsToGroup.map((column, index) => createHeader(table, column, {
    depth: maxDepth,
    index
  }));
  createHeaderGroup(bottomHeaders, maxDepth - 1);
  headerGroups.reverse();
  const recurseHeadersForSpans = (headers) => {
    const filteredHeaders = headers.filter((header) => header.column.getIsVisible());
    return filteredHeaders.map((header) => {
      let colSpan = 0;
      let rowSpan = 0;
      let childRowSpans = [0];
      if (header.subHeaders && header.subHeaders.length) {
        childRowSpans = [];
        recurseHeadersForSpans(header.subHeaders).forEach((_ref) => {
          let {
            colSpan: childColSpan,
            rowSpan: childRowSpan
          } = _ref;
          colSpan += childColSpan;
          childRowSpans.push(childRowSpan);
        });
      } else {
        colSpan = 1;
      }
      const minChildRowSpan = Math.min(...childRowSpans);
      rowSpan = rowSpan + minChildRowSpan;
      header.colSpan = colSpan;
      header.rowSpan = rowSpan;
      return {
        colSpan,
        rowSpan
      };
    });
  };
  recurseHeadersForSpans((_headerGroups$0$heade = (_headerGroups$ = headerGroups[0]) == null ? void 0 : _headerGroups$.headers) != null ? _headerGroups$0$heade : []);
  return headerGroups;
}
var createRow = (table, id, original, rowIndex, depth, subRows, parentId) => {
  let row = {
    id,
    index: rowIndex,
    original,
    depth,
    parentId,
    _valuesCache: {},
    _uniqueValuesCache: {},
    getValue: (columnId) => {
      if (row._valuesCache.hasOwnProperty(columnId)) {
        return row._valuesCache[columnId];
      }
      const column = table.getColumn(columnId);
      if (!(column != null && column.accessorFn)) {
        return void 0;
      }
      row._valuesCache[columnId] = column.accessorFn(row.original, rowIndex);
      return row._valuesCache[columnId];
    },
    getUniqueValues: (columnId) => {
      if (row._uniqueValuesCache.hasOwnProperty(columnId)) {
        return row._uniqueValuesCache[columnId];
      }
      const column = table.getColumn(columnId);
      if (!(column != null && column.accessorFn)) {
        return void 0;
      }
      if (!column.columnDef.getUniqueValues) {
        row._uniqueValuesCache[columnId] = [row.getValue(columnId)];
        return row._uniqueValuesCache[columnId];
      }
      row._uniqueValuesCache[columnId] = column.columnDef.getUniqueValues(row.original, rowIndex);
      return row._uniqueValuesCache[columnId];
    },
    renderValue: (columnId) => {
      var _row$getValue;
      return (_row$getValue = row.getValue(columnId)) != null ? _row$getValue : table.options.renderFallbackValue;
    },
    subRows: subRows != null ? subRows : [],
    getLeafRows: () => flattenBy(row.subRows, (d) => d.subRows),
    getParentRow: () => row.parentId ? table.getRow(row.parentId, true) : void 0,
    getParentRows: () => {
      let parentRows = [];
      let currentRow = row;
      while (true) {
        const parentRow = currentRow.getParentRow();
        if (!parentRow) break;
        parentRows.push(parentRow);
        currentRow = parentRow;
      }
      return parentRows.reverse();
    },
    getAllCells: memo(() => [table.getAllLeafColumns()], (leafColumns) => {
      return leafColumns.map((column) => {
        return createCell(table, row, column, column.id);
      });
    }, getMemoOptions(table.options, "debugRows", "getAllCells")),
    _getAllCellsByColumnId: memo(() => [row.getAllCells()], (allCells) => {
      return allCells.reduce((acc, cell) => {
        acc[cell.column.id] = cell;
        return acc;
      }, {});
    }, getMemoOptions(table.options, "debugRows", "getAllCellsByColumnId"))
  };
  for (let i = 0; i < table._features.length; i++) {
    const feature = table._features[i];
    feature == null || feature.createRow == null || feature.createRow(row, table);
  }
  return row;
};
var ColumnFaceting = {
  createColumn: (column, table) => {
    column._getFacetedRowModel = table.options.getFacetedRowModel && table.options.getFacetedRowModel(table, column.id);
    column.getFacetedRowModel = () => {
      if (!column._getFacetedRowModel) {
        return table.getPreFilteredRowModel();
      }
      return column._getFacetedRowModel();
    };
    column._getFacetedUniqueValues = table.options.getFacetedUniqueValues && table.options.getFacetedUniqueValues(table, column.id);
    column.getFacetedUniqueValues = () => {
      if (!column._getFacetedUniqueValues) {
        return /* @__PURE__ */ new Map();
      }
      return column._getFacetedUniqueValues();
    };
    column._getFacetedMinMaxValues = table.options.getFacetedMinMaxValues && table.options.getFacetedMinMaxValues(table, column.id);
    column.getFacetedMinMaxValues = () => {
      if (!column._getFacetedMinMaxValues) {
        return void 0;
      }
      return column._getFacetedMinMaxValues();
    };
  }
};
var includesString = (row, columnId, filterValue) => {
  var _filterValue$toString, _row$getValue;
  const search = filterValue == null || (_filterValue$toString = filterValue.toString()) == null ? void 0 : _filterValue$toString.toLowerCase();
  return Boolean((_row$getValue = row.getValue(columnId)) == null || (_row$getValue = _row$getValue.toString()) == null || (_row$getValue = _row$getValue.toLowerCase()) == null ? void 0 : _row$getValue.includes(search));
};
includesString.autoRemove = (val) => testFalsey(val);
var includesStringSensitive = (row, columnId, filterValue) => {
  var _row$getValue2;
  return Boolean((_row$getValue2 = row.getValue(columnId)) == null || (_row$getValue2 = _row$getValue2.toString()) == null ? void 0 : _row$getValue2.includes(filterValue));
};
includesStringSensitive.autoRemove = (val) => testFalsey(val);
var equalsString = (row, columnId, filterValue) => {
  var _row$getValue3;
  return ((_row$getValue3 = row.getValue(columnId)) == null || (_row$getValue3 = _row$getValue3.toString()) == null ? void 0 : _row$getValue3.toLowerCase()) === (filterValue == null ? void 0 : filterValue.toLowerCase());
};
equalsString.autoRemove = (val) => testFalsey(val);
var arrIncludes = (row, columnId, filterValue) => {
  var _row$getValue4;
  return (_row$getValue4 = row.getValue(columnId)) == null ? void 0 : _row$getValue4.includes(filterValue);
};
arrIncludes.autoRemove = (val) => testFalsey(val);
var arrIncludesAll = (row, columnId, filterValue) => {
  return !filterValue.some((val) => {
    var _row$getValue5;
    return !((_row$getValue5 = row.getValue(columnId)) != null && _row$getValue5.includes(val));
  });
};
arrIncludesAll.autoRemove = (val) => testFalsey(val) || !(val != null && val.length);
var arrIncludesSome = (row, columnId, filterValue) => {
  return filterValue.some((val) => {
    var _row$getValue6;
    return (_row$getValue6 = row.getValue(columnId)) == null ? void 0 : _row$getValue6.includes(val);
  });
};
arrIncludesSome.autoRemove = (val) => testFalsey(val) || !(val != null && val.length);
var equals = (row, columnId, filterValue) => {
  return row.getValue(columnId) === filterValue;
};
equals.autoRemove = (val) => testFalsey(val);
var weakEquals = (row, columnId, filterValue) => {
  return row.getValue(columnId) == filterValue;
};
weakEquals.autoRemove = (val) => testFalsey(val);
var inNumberRange = (row, columnId, filterValue) => {
  let [min2, max2] = filterValue;
  const rowValue = row.getValue(columnId);
  return rowValue >= min2 && rowValue <= max2;
};
inNumberRange.resolveFilterValue = (val) => {
  let [unsafeMin, unsafeMax] = val;
  let parsedMin = typeof unsafeMin !== "number" ? parseFloat(unsafeMin) : unsafeMin;
  let parsedMax = typeof unsafeMax !== "number" ? parseFloat(unsafeMax) : unsafeMax;
  let min2 = unsafeMin === null || Number.isNaN(parsedMin) ? -Infinity : parsedMin;
  let max2 = unsafeMax === null || Number.isNaN(parsedMax) ? Infinity : parsedMax;
  if (min2 > max2) {
    const temp = min2;
    min2 = max2;
    max2 = temp;
  }
  return [min2, max2];
};
inNumberRange.autoRemove = (val) => testFalsey(val) || testFalsey(val[0]) && testFalsey(val[1]);
var filterFns = {
  includesString,
  includesStringSensitive,
  equalsString,
  arrIncludes,
  arrIncludesAll,
  arrIncludesSome,
  equals,
  weakEquals,
  inNumberRange
};
function testFalsey(val) {
  return val === void 0 || val === null || val === "";
}
var ColumnFiltering = {
  getDefaultColumnDef: () => {
    return {
      filterFn: "auto"
    };
  },
  getInitialState: (state) => {
    return {
      columnFilters: [],
      ...state
    };
  },
  getDefaultOptions: (table) => {
    return {
      onColumnFiltersChange: makeStateUpdater("columnFilters", table),
      filterFromLeafRows: false,
      maxLeafRowFilterDepth: 100
    };
  },
  createColumn: (column, table) => {
    column.getAutoFilterFn = () => {
      const firstRow = table.getCoreRowModel().flatRows[0];
      const value = firstRow == null ? void 0 : firstRow.getValue(column.id);
      if (typeof value === "string") {
        return filterFns.includesString;
      }
      if (typeof value === "number") {
        return filterFns.inNumberRange;
      }
      if (typeof value === "boolean") {
        return filterFns.equals;
      }
      if (value !== null && typeof value === "object") {
        return filterFns.equals;
      }
      if (Array.isArray(value)) {
        return filterFns.arrIncludes;
      }
      return filterFns.weakEquals;
    };
    column.getFilterFn = () => {
      var _table$options$filter, _table$options$filter2;
      return isFunction(column.columnDef.filterFn) ? column.columnDef.filterFn : column.columnDef.filterFn === "auto" ? column.getAutoFilterFn() : (
        // @ts-ignore
        (_table$options$filter = (_table$options$filter2 = table.options.filterFns) == null ? void 0 : _table$options$filter2[column.columnDef.filterFn]) != null ? _table$options$filter : filterFns[column.columnDef.filterFn]
      );
    };
    column.getCanFilter = () => {
      var _column$columnDef$ena, _table$options$enable, _table$options$enable2;
      return ((_column$columnDef$ena = column.columnDef.enableColumnFilter) != null ? _column$columnDef$ena : true) && ((_table$options$enable = table.options.enableColumnFilters) != null ? _table$options$enable : true) && ((_table$options$enable2 = table.options.enableFilters) != null ? _table$options$enable2 : true) && !!column.accessorFn;
    };
    column.getIsFiltered = () => column.getFilterIndex() > -1;
    column.getFilterValue = () => {
      var _table$getState$colum;
      return (_table$getState$colum = table.getState().columnFilters) == null || (_table$getState$colum = _table$getState$colum.find((d) => d.id === column.id)) == null ? void 0 : _table$getState$colum.value;
    };
    column.getFilterIndex = () => {
      var _table$getState$colum2, _table$getState$colum3;
      return (_table$getState$colum2 = (_table$getState$colum3 = table.getState().columnFilters) == null ? void 0 : _table$getState$colum3.findIndex((d) => d.id === column.id)) != null ? _table$getState$colum2 : -1;
    };
    column.setFilterValue = (value) => {
      table.setColumnFilters((old) => {
        const filterFn = column.getFilterFn();
        const previousFilter = old == null ? void 0 : old.find((d) => d.id === column.id);
        const newFilter = functionalUpdate(value, previousFilter ? previousFilter.value : void 0);
        if (shouldAutoRemoveFilter(filterFn, newFilter, column)) {
          var _old$filter;
          return (_old$filter = old == null ? void 0 : old.filter((d) => d.id !== column.id)) != null ? _old$filter : [];
        }
        const newFilterObj = {
          id: column.id,
          value: newFilter
        };
        if (previousFilter) {
          var _old$map;
          return (_old$map = old == null ? void 0 : old.map((d) => {
            if (d.id === column.id) {
              return newFilterObj;
            }
            return d;
          })) != null ? _old$map : [];
        }
        if (old != null && old.length) {
          return [...old, newFilterObj];
        }
        return [newFilterObj];
      });
    };
  },
  createRow: (row, _table) => {
    row.columnFilters = {};
    row.columnFiltersMeta = {};
  },
  createTable: (table) => {
    table.setColumnFilters = (updater) => {
      const leafColumns = table.getAllLeafColumns();
      const updateFn = (old) => {
        var _functionalUpdate;
        return (_functionalUpdate = functionalUpdate(updater, old)) == null ? void 0 : _functionalUpdate.filter((filter) => {
          const column = leafColumns.find((d) => d.id === filter.id);
          if (column) {
            const filterFn = column.getFilterFn();
            if (shouldAutoRemoveFilter(filterFn, filter.value, column)) {
              return false;
            }
          }
          return true;
        });
      };
      table.options.onColumnFiltersChange == null || table.options.onColumnFiltersChange(updateFn);
    };
    table.resetColumnFilters = (defaultState) => {
      var _table$initialState$c, _table$initialState;
      table.setColumnFilters(defaultState ? [] : (_table$initialState$c = (_table$initialState = table.initialState) == null ? void 0 : _table$initialState.columnFilters) != null ? _table$initialState$c : []);
    };
    table.getPreFilteredRowModel = () => table.getCoreRowModel();
    table.getFilteredRowModel = () => {
      if (!table._getFilteredRowModel && table.options.getFilteredRowModel) {
        table._getFilteredRowModel = table.options.getFilteredRowModel(table);
      }
      if (table.options.manualFiltering || !table._getFilteredRowModel) {
        return table.getPreFilteredRowModel();
      }
      return table._getFilteredRowModel();
    };
  }
};
function shouldAutoRemoveFilter(filterFn, value, column) {
  return (filterFn && filterFn.autoRemove ? filterFn.autoRemove(value, column) : false) || typeof value === "undefined" || typeof value === "string" && !value;
}
var sum = (columnId, _leafRows, childRows) => {
  return childRows.reduce((sum2, next) => {
    const nextValue = next.getValue(columnId);
    return sum2 + (typeof nextValue === "number" ? nextValue : 0);
  }, 0);
};
var min = (columnId, _leafRows, childRows) => {
  let min2;
  childRows.forEach((row) => {
    const value = row.getValue(columnId);
    if (value != null && (min2 > value || min2 === void 0 && value >= value)) {
      min2 = value;
    }
  });
  return min2;
};
var max = (columnId, _leafRows, childRows) => {
  let max2;
  childRows.forEach((row) => {
    const value = row.getValue(columnId);
    if (value != null && (max2 < value || max2 === void 0 && value >= value)) {
      max2 = value;
    }
  });
  return max2;
};
var extent = (columnId, _leafRows, childRows) => {
  let min2;
  let max2;
  childRows.forEach((row) => {
    const value = row.getValue(columnId);
    if (value != null) {
      if (min2 === void 0) {
        if (value >= value) min2 = max2 = value;
      } else {
        if (min2 > value) min2 = value;
        if (max2 < value) max2 = value;
      }
    }
  });
  return [min2, max2];
};
var mean = (columnId, leafRows) => {
  let count2 = 0;
  let sum2 = 0;
  leafRows.forEach((row) => {
    let value = row.getValue(columnId);
    if (value != null && (value = +value) >= value) {
      ++count2, sum2 += value;
    }
  });
  if (count2) return sum2 / count2;
  return;
};
var median = (columnId, leafRows) => {
  if (!leafRows.length) {
    return;
  }
  const values = leafRows.map((row) => row.getValue(columnId));
  if (!isNumberArray(values)) {
    return;
  }
  if (values.length === 1) {
    return values[0];
  }
  const mid = Math.floor(values.length / 2);
  const nums = values.sort((a, b) => a - b);
  return values.length % 2 !== 0 ? nums[mid] : (nums[mid - 1] + nums[mid]) / 2;
};
var unique = (columnId, leafRows) => {
  return Array.from(new Set(leafRows.map((d) => d.getValue(columnId))).values());
};
var uniqueCount = (columnId, leafRows) => {
  return new Set(leafRows.map((d) => d.getValue(columnId))).size;
};
var count = (_columnId, leafRows) => {
  return leafRows.length;
};
var aggregationFns = {
  sum,
  min,
  max,
  extent,
  mean,
  median,
  unique,
  uniqueCount,
  count
};
var ColumnGrouping = {
  getDefaultColumnDef: () => {
    return {
      aggregatedCell: (props) => {
        var _toString, _props$getValue;
        return (_toString = (_props$getValue = props.getValue()) == null || _props$getValue.toString == null ? void 0 : _props$getValue.toString()) != null ? _toString : null;
      },
      aggregationFn: "auto"
    };
  },
  getInitialState: (state) => {
    return {
      grouping: [],
      ...state
    };
  },
  getDefaultOptions: (table) => {
    return {
      onGroupingChange: makeStateUpdater("grouping", table),
      groupedColumnMode: "reorder"
    };
  },
  createColumn: (column, table) => {
    column.toggleGrouping = () => {
      table.setGrouping((old) => {
        if (old != null && old.includes(column.id)) {
          return old.filter((d) => d !== column.id);
        }
        return [...old != null ? old : [], column.id];
      });
    };
    column.getCanGroup = () => {
      var _column$columnDef$ena, _table$options$enable;
      return ((_column$columnDef$ena = column.columnDef.enableGrouping) != null ? _column$columnDef$ena : true) && ((_table$options$enable = table.options.enableGrouping) != null ? _table$options$enable : true) && (!!column.accessorFn || !!column.columnDef.getGroupingValue);
    };
    column.getIsGrouped = () => {
      var _table$getState$group;
      return (_table$getState$group = table.getState().grouping) == null ? void 0 : _table$getState$group.includes(column.id);
    };
    column.getGroupedIndex = () => {
      var _table$getState$group2;
      return (_table$getState$group2 = table.getState().grouping) == null ? void 0 : _table$getState$group2.indexOf(column.id);
    };
    column.getToggleGroupingHandler = () => {
      const canGroup = column.getCanGroup();
      return () => {
        if (!canGroup) return;
        column.toggleGrouping();
      };
    };
    column.getAutoAggregationFn = () => {
      const firstRow = table.getCoreRowModel().flatRows[0];
      const value = firstRow == null ? void 0 : firstRow.getValue(column.id);
      if (typeof value === "number") {
        return aggregationFns.sum;
      }
      if (Object.prototype.toString.call(value) === "[object Date]") {
        return aggregationFns.extent;
      }
    };
    column.getAggregationFn = () => {
      var _table$options$aggreg, _table$options$aggreg2;
      if (!column) {
        throw new Error();
      }
      return isFunction(column.columnDef.aggregationFn) ? column.columnDef.aggregationFn : column.columnDef.aggregationFn === "auto" ? column.getAutoAggregationFn() : (_table$options$aggreg = (_table$options$aggreg2 = table.options.aggregationFns) == null ? void 0 : _table$options$aggreg2[column.columnDef.aggregationFn]) != null ? _table$options$aggreg : aggregationFns[column.columnDef.aggregationFn];
    };
  },
  createTable: (table) => {
    table.setGrouping = (updater) => table.options.onGroupingChange == null ? void 0 : table.options.onGroupingChange(updater);
    table.resetGrouping = (defaultState) => {
      var _table$initialState$g, _table$initialState;
      table.setGrouping(defaultState ? [] : (_table$initialState$g = (_table$initialState = table.initialState) == null ? void 0 : _table$initialState.grouping) != null ? _table$initialState$g : []);
    };
    table.getPreGroupedRowModel = () => table.getFilteredRowModel();
    table.getGroupedRowModel = () => {
      if (!table._getGroupedRowModel && table.options.getGroupedRowModel) {
        table._getGroupedRowModel = table.options.getGroupedRowModel(table);
      }
      if (table.options.manualGrouping || !table._getGroupedRowModel) {
        return table.getPreGroupedRowModel();
      }
      return table._getGroupedRowModel();
    };
  },
  createRow: (row, table) => {
    row.getIsGrouped = () => !!row.groupingColumnId;
    row.getGroupingValue = (columnId) => {
      if (row._groupingValuesCache.hasOwnProperty(columnId)) {
        return row._groupingValuesCache[columnId];
      }
      const column = table.getColumn(columnId);
      if (!(column != null && column.columnDef.getGroupingValue)) {
        return row.getValue(columnId);
      }
      row._groupingValuesCache[columnId] = column.columnDef.getGroupingValue(row.original);
      return row._groupingValuesCache[columnId];
    };
    row._groupingValuesCache = {};
  },
  createCell: (cell, column, row, table) => {
    cell.getIsGrouped = () => column.getIsGrouped() && column.id === row.groupingColumnId;
    cell.getIsPlaceholder = () => !cell.getIsGrouped() && column.getIsGrouped();
    cell.getIsAggregated = () => {
      var _row$subRows;
      return !cell.getIsGrouped() && !cell.getIsPlaceholder() && !!((_row$subRows = row.subRows) != null && _row$subRows.length);
    };
  }
};
function orderColumns(leafColumns, grouping, groupedColumnMode) {
  if (!(grouping != null && grouping.length) || !groupedColumnMode) {
    return leafColumns;
  }
  const nonGroupingColumns = leafColumns.filter((col) => !grouping.includes(col.id));
  if (groupedColumnMode === "remove") {
    return nonGroupingColumns;
  }
  const groupingColumns = grouping.map((g) => leafColumns.find((col) => col.id === g)).filter(Boolean);
  return [...groupingColumns, ...nonGroupingColumns];
}
var ColumnOrdering = {
  getInitialState: (state) => {
    return {
      columnOrder: [],
      ...state
    };
  },
  getDefaultOptions: (table) => {
    return {
      onColumnOrderChange: makeStateUpdater("columnOrder", table)
    };
  },
  createColumn: (column, table) => {
    column.getIndex = memo((position) => [_getVisibleLeafColumns(table, position)], (columns) => columns.findIndex((d) => d.id === column.id), getMemoOptions(table.options, "debugColumns", "getIndex"));
    column.getIsFirstColumn = (position) => {
      var _columns$;
      const columns = _getVisibleLeafColumns(table, position);
      return ((_columns$ = columns[0]) == null ? void 0 : _columns$.id) === column.id;
    };
    column.getIsLastColumn = (position) => {
      var _columns;
      const columns = _getVisibleLeafColumns(table, position);
      return ((_columns = columns[columns.length - 1]) == null ? void 0 : _columns.id) === column.id;
    };
  },
  createTable: (table) => {
    table.setColumnOrder = (updater) => table.options.onColumnOrderChange == null ? void 0 : table.options.onColumnOrderChange(updater);
    table.resetColumnOrder = (defaultState) => {
      var _table$initialState$c;
      table.setColumnOrder(defaultState ? [] : (_table$initialState$c = table.initialState.columnOrder) != null ? _table$initialState$c : []);
    };
    table._getOrderColumnsFn = memo(() => [table.getState().columnOrder, table.getState().grouping, table.options.groupedColumnMode], (columnOrder, grouping, groupedColumnMode) => (columns) => {
      let orderedColumns = [];
      if (!(columnOrder != null && columnOrder.length)) {
        orderedColumns = columns;
      } else {
        const columnOrderCopy = [...columnOrder];
        const columnsCopy = [...columns];
        while (columnsCopy.length && columnOrderCopy.length) {
          const targetColumnId = columnOrderCopy.shift();
          const foundIndex = columnsCopy.findIndex((d) => d.id === targetColumnId);
          if (foundIndex > -1) {
            orderedColumns.push(columnsCopy.splice(foundIndex, 1)[0]);
          }
        }
        orderedColumns = [...orderedColumns, ...columnsCopy];
      }
      return orderColumns(orderedColumns, grouping, groupedColumnMode);
    }, getMemoOptions(table.options, "debugTable", "_getOrderColumnsFn"));
  }
};
var getDefaultColumnPinningState = () => ({
  left: [],
  right: []
});
var ColumnPinning = {
  getInitialState: (state) => {
    return {
      columnPinning: getDefaultColumnPinningState(),
      ...state
    };
  },
  getDefaultOptions: (table) => {
    return {
      onColumnPinningChange: makeStateUpdater("columnPinning", table)
    };
  },
  createColumn: (column, table) => {
    column.pin = (position) => {
      const columnIds = column.getLeafColumns().map((d) => d.id).filter(Boolean);
      table.setColumnPinning((old) => {
        var _old$left3, _old$right3;
        if (position === "right") {
          var _old$left, _old$right;
          return {
            left: ((_old$left = old == null ? void 0 : old.left) != null ? _old$left : []).filter((d) => !(columnIds != null && columnIds.includes(d))),
            right: [...((_old$right = old == null ? void 0 : old.right) != null ? _old$right : []).filter((d) => !(columnIds != null && columnIds.includes(d))), ...columnIds]
          };
        }
        if (position === "left") {
          var _old$left2, _old$right2;
          return {
            left: [...((_old$left2 = old == null ? void 0 : old.left) != null ? _old$left2 : []).filter((d) => !(columnIds != null && columnIds.includes(d))), ...columnIds],
            right: ((_old$right2 = old == null ? void 0 : old.right) != null ? _old$right2 : []).filter((d) => !(columnIds != null && columnIds.includes(d)))
          };
        }
        return {
          left: ((_old$left3 = old == null ? void 0 : old.left) != null ? _old$left3 : []).filter((d) => !(columnIds != null && columnIds.includes(d))),
          right: ((_old$right3 = old == null ? void 0 : old.right) != null ? _old$right3 : []).filter((d) => !(columnIds != null && columnIds.includes(d)))
        };
      });
    };
    column.getCanPin = () => {
      const leafColumns = column.getLeafColumns();
      return leafColumns.some((d) => {
        var _d$columnDef$enablePi, _ref, _table$options$enable;
        return ((_d$columnDef$enablePi = d.columnDef.enablePinning) != null ? _d$columnDef$enablePi : true) && ((_ref = (_table$options$enable = table.options.enableColumnPinning) != null ? _table$options$enable : table.options.enablePinning) != null ? _ref : true);
      });
    };
    column.getIsPinned = () => {
      const leafColumnIds = column.getLeafColumns().map((d) => d.id);
      const {
        left,
        right
      } = table.getState().columnPinning;
      const isLeft = leafColumnIds.some((d) => left == null ? void 0 : left.includes(d));
      const isRight = leafColumnIds.some((d) => right == null ? void 0 : right.includes(d));
      return isLeft ? "left" : isRight ? "right" : false;
    };
    column.getPinnedIndex = () => {
      var _table$getState$colum, _table$getState$colum2;
      const position = column.getIsPinned();
      return position ? (_table$getState$colum = (_table$getState$colum2 = table.getState().columnPinning) == null || (_table$getState$colum2 = _table$getState$colum2[position]) == null ? void 0 : _table$getState$colum2.indexOf(column.id)) != null ? _table$getState$colum : -1 : 0;
    };
  },
  createRow: (row, table) => {
    row.getCenterVisibleCells = memo(() => [row._getAllVisibleCells(), table.getState().columnPinning.left, table.getState().columnPinning.right], (allCells, left, right) => {
      const leftAndRight = [...left != null ? left : [], ...right != null ? right : []];
      return allCells.filter((d) => !leftAndRight.includes(d.column.id));
    }, getMemoOptions(table.options, "debugRows", "getCenterVisibleCells"));
    row.getLeftVisibleCells = memo(() => [row._getAllVisibleCells(), table.getState().columnPinning.left], (allCells, left) => {
      const cells = (left != null ? left : []).map((columnId) => allCells.find((cell) => cell.column.id === columnId)).filter(Boolean).map((d) => ({
        ...d,
        position: "left"
      }));
      return cells;
    }, getMemoOptions(table.options, "debugRows", "getLeftVisibleCells"));
    row.getRightVisibleCells = memo(() => [row._getAllVisibleCells(), table.getState().columnPinning.right], (allCells, right) => {
      const cells = (right != null ? right : []).map((columnId) => allCells.find((cell) => cell.column.id === columnId)).filter(Boolean).map((d) => ({
        ...d,
        position: "right"
      }));
      return cells;
    }, getMemoOptions(table.options, "debugRows", "getRightVisibleCells"));
  },
  createTable: (table) => {
    table.setColumnPinning = (updater) => table.options.onColumnPinningChange == null ? void 0 : table.options.onColumnPinningChange(updater);
    table.resetColumnPinning = (defaultState) => {
      var _table$initialState$c, _table$initialState;
      return table.setColumnPinning(defaultState ? getDefaultColumnPinningState() : (_table$initialState$c = (_table$initialState = table.initialState) == null ? void 0 : _table$initialState.columnPinning) != null ? _table$initialState$c : getDefaultColumnPinningState());
    };
    table.getIsSomeColumnsPinned = (position) => {
      var _pinningState$positio;
      const pinningState = table.getState().columnPinning;
      if (!position) {
        var _pinningState$left, _pinningState$right;
        return Boolean(((_pinningState$left = pinningState.left) == null ? void 0 : _pinningState$left.length) || ((_pinningState$right = pinningState.right) == null ? void 0 : _pinningState$right.length));
      }
      return Boolean((_pinningState$positio = pinningState[position]) == null ? void 0 : _pinningState$positio.length);
    };
    table.getLeftLeafColumns = memo(() => [table.getAllLeafColumns(), table.getState().columnPinning.left], (allColumns, left) => {
      return (left != null ? left : []).map((columnId) => allColumns.find((column) => column.id === columnId)).filter(Boolean);
    }, getMemoOptions(table.options, "debugColumns", "getLeftLeafColumns"));
    table.getRightLeafColumns = memo(() => [table.getAllLeafColumns(), table.getState().columnPinning.right], (allColumns, right) => {
      return (right != null ? right : []).map((columnId) => allColumns.find((column) => column.id === columnId)).filter(Boolean);
    }, getMemoOptions(table.options, "debugColumns", "getRightLeafColumns"));
    table.getCenterLeafColumns = memo(() => [table.getAllLeafColumns(), table.getState().columnPinning.left, table.getState().columnPinning.right], (allColumns, left, right) => {
      const leftAndRight = [...left != null ? left : [], ...right != null ? right : []];
      return allColumns.filter((d) => !leftAndRight.includes(d.id));
    }, getMemoOptions(table.options, "debugColumns", "getCenterLeafColumns"));
  }
};
function safelyAccessDocument(_document) {
  return _document || (typeof document !== "undefined" ? document : null);
}
var defaultColumnSizing = {
  size: 150,
  minSize: 20,
  maxSize: Number.MAX_SAFE_INTEGER
};
var getDefaultColumnSizingInfoState = () => ({
  startOffset: null,
  startSize: null,
  deltaOffset: null,
  deltaPercentage: null,
  isResizingColumn: false,
  columnSizingStart: []
});
var ColumnSizing = {
  getDefaultColumnDef: () => {
    return defaultColumnSizing;
  },
  getInitialState: (state) => {
    return {
      columnSizing: {},
      columnSizingInfo: getDefaultColumnSizingInfoState(),
      ...state
    };
  },
  getDefaultOptions: (table) => {
    return {
      columnResizeMode: "onEnd",
      columnResizeDirection: "ltr",
      onColumnSizingChange: makeStateUpdater("columnSizing", table),
      onColumnSizingInfoChange: makeStateUpdater("columnSizingInfo", table)
    };
  },
  createColumn: (column, table) => {
    column.getSize = () => {
      var _column$columnDef$min, _ref, _column$columnDef$max;
      const columnSize = table.getState().columnSizing[column.id];
      return Math.min(Math.max((_column$columnDef$min = column.columnDef.minSize) != null ? _column$columnDef$min : defaultColumnSizing.minSize, (_ref = columnSize != null ? columnSize : column.columnDef.size) != null ? _ref : defaultColumnSizing.size), (_column$columnDef$max = column.columnDef.maxSize) != null ? _column$columnDef$max : defaultColumnSizing.maxSize);
    };
    column.getStart = memo((position) => [position, _getVisibleLeafColumns(table, position), table.getState().columnSizing], (position, columns) => columns.slice(0, column.getIndex(position)).reduce((sum2, column2) => sum2 + column2.getSize(), 0), getMemoOptions(table.options, "debugColumns", "getStart"));
    column.getAfter = memo((position) => [position, _getVisibleLeafColumns(table, position), table.getState().columnSizing], (position, columns) => columns.slice(column.getIndex(position) + 1).reduce((sum2, column2) => sum2 + column2.getSize(), 0), getMemoOptions(table.options, "debugColumns", "getAfter"));
    column.resetSize = () => {
      table.setColumnSizing((_ref2) => {
        let {
          [column.id]: _,
          ...rest
        } = _ref2;
        return rest;
      });
    };
    column.getCanResize = () => {
      var _column$columnDef$ena, _table$options$enable;
      return ((_column$columnDef$ena = column.columnDef.enableResizing) != null ? _column$columnDef$ena : true) && ((_table$options$enable = table.options.enableColumnResizing) != null ? _table$options$enable : true);
    };
    column.getIsResizing = () => {
      return table.getState().columnSizingInfo.isResizingColumn === column.id;
    };
  },
  createHeader: (header, table) => {
    header.getSize = () => {
      let sum2 = 0;
      const recurse = (header2) => {
        if (header2.subHeaders.length) {
          header2.subHeaders.forEach(recurse);
        } else {
          var _header$column$getSiz;
          sum2 += (_header$column$getSiz = header2.column.getSize()) != null ? _header$column$getSiz : 0;
        }
      };
      recurse(header);
      return sum2;
    };
    header.getStart = () => {
      if (header.index > 0) {
        const prevSiblingHeader = header.headerGroup.headers[header.index - 1];
        return prevSiblingHeader.getStart() + prevSiblingHeader.getSize();
      }
      return 0;
    };
    header.getResizeHandler = (_contextDocument) => {
      const column = table.getColumn(header.column.id);
      const canResize = column == null ? void 0 : column.getCanResize();
      return (e) => {
        if (!column || !canResize) {
          return;
        }
        e.persist == null || e.persist();
        if (isTouchStartEvent(e)) {
          if (e.touches && e.touches.length > 1) {
            return;
          }
        }
        const startSize = header.getSize();
        const columnSizingStart = header ? header.getLeafHeaders().map((d) => [d.column.id, d.column.getSize()]) : [[column.id, column.getSize()]];
        const clientX = isTouchStartEvent(e) ? Math.round(e.touches[0].clientX) : e.clientX;
        const newColumnSizing = {};
        const updateOffset = (eventType, clientXPos) => {
          if (typeof clientXPos !== "number") {
            return;
          }
          table.setColumnSizingInfo((old) => {
            var _old$startOffset, _old$startSize;
            const deltaDirection = table.options.columnResizeDirection === "rtl" ? -1 : 1;
            const deltaOffset = (clientXPos - ((_old$startOffset = old == null ? void 0 : old.startOffset) != null ? _old$startOffset : 0)) * deltaDirection;
            const deltaPercentage = Math.max(deltaOffset / ((_old$startSize = old == null ? void 0 : old.startSize) != null ? _old$startSize : 0), -0.999999);
            old.columnSizingStart.forEach((_ref3) => {
              let [columnId, headerSize] = _ref3;
              newColumnSizing[columnId] = Math.round(Math.max(headerSize + headerSize * deltaPercentage, 0) * 100) / 100;
            });
            return {
              ...old,
              deltaOffset,
              deltaPercentage
            };
          });
          if (table.options.columnResizeMode === "onChange" || eventType === "end") {
            table.setColumnSizing((old) => ({
              ...old,
              ...newColumnSizing
            }));
          }
        };
        const onMove = (clientXPos) => updateOffset("move", clientXPos);
        const onEnd = (clientXPos) => {
          updateOffset("end", clientXPos);
          table.setColumnSizingInfo((old) => ({
            ...old,
            isResizingColumn: false,
            startOffset: null,
            startSize: null,
            deltaOffset: null,
            deltaPercentage: null,
            columnSizingStart: []
          }));
        };
        const contextDocument = safelyAccessDocument(_contextDocument);
        const mouseEvents = {
          moveHandler: (e2) => onMove(e2.clientX),
          upHandler: (e2) => {
            contextDocument == null || contextDocument.removeEventListener("mousemove", mouseEvents.moveHandler);
            contextDocument == null || contextDocument.removeEventListener("mouseup", mouseEvents.upHandler);
            onEnd(e2.clientX);
          }
        };
        const touchEvents = {
          moveHandler: (e2) => {
            if (e2.cancelable) {
              e2.preventDefault();
              e2.stopPropagation();
            }
            onMove(e2.touches[0].clientX);
            return false;
          },
          upHandler: (e2) => {
            var _e$touches$;
            contextDocument == null || contextDocument.removeEventListener("touchmove", touchEvents.moveHandler);
            contextDocument == null || contextDocument.removeEventListener("touchend", touchEvents.upHandler);
            if (e2.cancelable) {
              e2.preventDefault();
              e2.stopPropagation();
            }
            onEnd((_e$touches$ = e2.touches[0]) == null ? void 0 : _e$touches$.clientX);
          }
        };
        const passiveIfSupported = passiveEventSupported() ? {
          passive: false
        } : false;
        if (isTouchStartEvent(e)) {
          contextDocument == null || contextDocument.addEventListener("touchmove", touchEvents.moveHandler, passiveIfSupported);
          contextDocument == null || contextDocument.addEventListener("touchend", touchEvents.upHandler, passiveIfSupported);
        } else {
          contextDocument == null || contextDocument.addEventListener("mousemove", mouseEvents.moveHandler, passiveIfSupported);
          contextDocument == null || contextDocument.addEventListener("mouseup", mouseEvents.upHandler, passiveIfSupported);
        }
        table.setColumnSizingInfo((old) => ({
          ...old,
          startOffset: clientX,
          startSize,
          deltaOffset: 0,
          deltaPercentage: 0,
          columnSizingStart,
          isResizingColumn: column.id
        }));
      };
    };
  },
  createTable: (table) => {
    table.setColumnSizing = (updater) => table.options.onColumnSizingChange == null ? void 0 : table.options.onColumnSizingChange(updater);
    table.setColumnSizingInfo = (updater) => table.options.onColumnSizingInfoChange == null ? void 0 : table.options.onColumnSizingInfoChange(updater);
    table.resetColumnSizing = (defaultState) => {
      var _table$initialState$c;
      table.setColumnSizing(defaultState ? {} : (_table$initialState$c = table.initialState.columnSizing) != null ? _table$initialState$c : {});
    };
    table.resetHeaderSizeInfo = (defaultState) => {
      var _table$initialState$c2;
      table.setColumnSizingInfo(defaultState ? getDefaultColumnSizingInfoState() : (_table$initialState$c2 = table.initialState.columnSizingInfo) != null ? _table$initialState$c2 : getDefaultColumnSizingInfoState());
    };
    table.getTotalSize = () => {
      var _table$getHeaderGroup, _table$getHeaderGroup2;
      return (_table$getHeaderGroup = (_table$getHeaderGroup2 = table.getHeaderGroups()[0]) == null ? void 0 : _table$getHeaderGroup2.headers.reduce((sum2, header) => {
        return sum2 + header.getSize();
      }, 0)) != null ? _table$getHeaderGroup : 0;
    };
    table.getLeftTotalSize = () => {
      var _table$getLeftHeaderG, _table$getLeftHeaderG2;
      return (_table$getLeftHeaderG = (_table$getLeftHeaderG2 = table.getLeftHeaderGroups()[0]) == null ? void 0 : _table$getLeftHeaderG2.headers.reduce((sum2, header) => {
        return sum2 + header.getSize();
      }, 0)) != null ? _table$getLeftHeaderG : 0;
    };
    table.getCenterTotalSize = () => {
      var _table$getCenterHeade, _table$getCenterHeade2;
      return (_table$getCenterHeade = (_table$getCenterHeade2 = table.getCenterHeaderGroups()[0]) == null ? void 0 : _table$getCenterHeade2.headers.reduce((sum2, header) => {
        return sum2 + header.getSize();
      }, 0)) != null ? _table$getCenterHeade : 0;
    };
    table.getRightTotalSize = () => {
      var _table$getRightHeader, _table$getRightHeader2;
      return (_table$getRightHeader = (_table$getRightHeader2 = table.getRightHeaderGroups()[0]) == null ? void 0 : _table$getRightHeader2.headers.reduce((sum2, header) => {
        return sum2 + header.getSize();
      }, 0)) != null ? _table$getRightHeader : 0;
    };
  }
};
var passiveSupported = null;
function passiveEventSupported() {
  if (typeof passiveSupported === "boolean") return passiveSupported;
  let supported = false;
  try {
    const options = {
      get passive() {
        supported = true;
        return false;
      }
    };
    const noop = () => {
    };
    window.addEventListener("test", noop, options);
    window.removeEventListener("test", noop);
  } catch (err) {
    supported = false;
  }
  passiveSupported = supported;
  return passiveSupported;
}
function isTouchStartEvent(e) {
  return e.type === "touchstart";
}
var ColumnVisibility = {
  getInitialState: (state) => {
    return {
      columnVisibility: {},
      ...state
    };
  },
  getDefaultOptions: (table) => {
    return {
      onColumnVisibilityChange: makeStateUpdater("columnVisibility", table)
    };
  },
  createColumn: (column, table) => {
    column.toggleVisibility = (value) => {
      if (column.getCanHide()) {
        table.setColumnVisibility((old) => ({
          ...old,
          [column.id]: value != null ? value : !column.getIsVisible()
        }));
      }
    };
    column.getIsVisible = () => {
      var _ref, _table$getState$colum;
      const childColumns = column.columns;
      return (_ref = childColumns.length ? childColumns.some((c) => c.getIsVisible()) : (_table$getState$colum = table.getState().columnVisibility) == null ? void 0 : _table$getState$colum[column.id]) != null ? _ref : true;
    };
    column.getCanHide = () => {
      var _column$columnDef$ena, _table$options$enable;
      return ((_column$columnDef$ena = column.columnDef.enableHiding) != null ? _column$columnDef$ena : true) && ((_table$options$enable = table.options.enableHiding) != null ? _table$options$enable : true);
    };
    column.getToggleVisibilityHandler = () => {
      return (e) => {
        column.toggleVisibility == null || column.toggleVisibility(e.target.checked);
      };
    };
  },
  createRow: (row, table) => {
    row._getAllVisibleCells = memo(() => [row.getAllCells(), table.getState().columnVisibility], (cells) => {
      return cells.filter((cell) => cell.column.getIsVisible());
    }, getMemoOptions(table.options, "debugRows", "_getAllVisibleCells"));
    row.getVisibleCells = memo(() => [row.getLeftVisibleCells(), row.getCenterVisibleCells(), row.getRightVisibleCells()], (left, center, right) => [...left, ...center, ...right], getMemoOptions(table.options, "debugRows", "getVisibleCells"));
  },
  createTable: (table) => {
    const makeVisibleColumnsMethod = (key, getColumns) => {
      return memo(() => [getColumns(), getColumns().filter((d) => d.getIsVisible()).map((d) => d.id).join("_")], (columns) => {
        return columns.filter((d) => d.getIsVisible == null ? void 0 : d.getIsVisible());
      }, getMemoOptions(table.options, "debugColumns", key));
    };
    table.getVisibleFlatColumns = makeVisibleColumnsMethod("getVisibleFlatColumns", () => table.getAllFlatColumns());
    table.getVisibleLeafColumns = makeVisibleColumnsMethod("getVisibleLeafColumns", () => table.getAllLeafColumns());
    table.getLeftVisibleLeafColumns = makeVisibleColumnsMethod("getLeftVisibleLeafColumns", () => table.getLeftLeafColumns());
    table.getRightVisibleLeafColumns = makeVisibleColumnsMethod("getRightVisibleLeafColumns", () => table.getRightLeafColumns());
    table.getCenterVisibleLeafColumns = makeVisibleColumnsMethod("getCenterVisibleLeafColumns", () => table.getCenterLeafColumns());
    table.setColumnVisibility = (updater) => table.options.onColumnVisibilityChange == null ? void 0 : table.options.onColumnVisibilityChange(updater);
    table.resetColumnVisibility = (defaultState) => {
      var _table$initialState$c;
      table.setColumnVisibility(defaultState ? {} : (_table$initialState$c = table.initialState.columnVisibility) != null ? _table$initialState$c : {});
    };
    table.toggleAllColumnsVisible = (value) => {
      var _value;
      value = (_value = value) != null ? _value : !table.getIsAllColumnsVisible();
      table.setColumnVisibility(table.getAllLeafColumns().reduce((obj, column) => ({
        ...obj,
        [column.id]: !value ? !(column.getCanHide != null && column.getCanHide()) : value
      }), {}));
    };
    table.getIsAllColumnsVisible = () => !table.getAllLeafColumns().some((column) => !(column.getIsVisible != null && column.getIsVisible()));
    table.getIsSomeColumnsVisible = () => table.getAllLeafColumns().some((column) => column.getIsVisible == null ? void 0 : column.getIsVisible());
    table.getToggleAllColumnsVisibilityHandler = () => {
      return (e) => {
        var _target;
        table.toggleAllColumnsVisible((_target = e.target) == null ? void 0 : _target.checked);
      };
    };
  }
};
function _getVisibleLeafColumns(table, position) {
  return !position ? table.getVisibleLeafColumns() : position === "center" ? table.getCenterVisibleLeafColumns() : position === "left" ? table.getLeftVisibleLeafColumns() : table.getRightVisibleLeafColumns();
}
var GlobalFaceting = {
  createTable: (table) => {
    table._getGlobalFacetedRowModel = table.options.getFacetedRowModel && table.options.getFacetedRowModel(table, "__global__");
    table.getGlobalFacetedRowModel = () => {
      if (table.options.manualFiltering || !table._getGlobalFacetedRowModel) {
        return table.getPreFilteredRowModel();
      }
      return table._getGlobalFacetedRowModel();
    };
    table._getGlobalFacetedUniqueValues = table.options.getFacetedUniqueValues && table.options.getFacetedUniqueValues(table, "__global__");
    table.getGlobalFacetedUniqueValues = () => {
      if (!table._getGlobalFacetedUniqueValues) {
        return /* @__PURE__ */ new Map();
      }
      return table._getGlobalFacetedUniqueValues();
    };
    table._getGlobalFacetedMinMaxValues = table.options.getFacetedMinMaxValues && table.options.getFacetedMinMaxValues(table, "__global__");
    table.getGlobalFacetedMinMaxValues = () => {
      if (!table._getGlobalFacetedMinMaxValues) {
        return;
      }
      return table._getGlobalFacetedMinMaxValues();
    };
  }
};
var GlobalFiltering = {
  getInitialState: (state) => {
    return {
      globalFilter: void 0,
      ...state
    };
  },
  getDefaultOptions: (table) => {
    return {
      onGlobalFilterChange: makeStateUpdater("globalFilter", table),
      globalFilterFn: "auto",
      getColumnCanGlobalFilter: (column) => {
        var _table$getCoreRowMode;
        const value = (_table$getCoreRowMode = table.getCoreRowModel().flatRows[0]) == null || (_table$getCoreRowMode = _table$getCoreRowMode._getAllCellsByColumnId()[column.id]) == null ? void 0 : _table$getCoreRowMode.getValue();
        return typeof value === "string" || typeof value === "number";
      }
    };
  },
  createColumn: (column, table) => {
    column.getCanGlobalFilter = () => {
      var _column$columnDef$ena, _table$options$enable, _table$options$enable2, _table$options$getCol;
      return ((_column$columnDef$ena = column.columnDef.enableGlobalFilter) != null ? _column$columnDef$ena : true) && ((_table$options$enable = table.options.enableGlobalFilter) != null ? _table$options$enable : true) && ((_table$options$enable2 = table.options.enableFilters) != null ? _table$options$enable2 : true) && ((_table$options$getCol = table.options.getColumnCanGlobalFilter == null ? void 0 : table.options.getColumnCanGlobalFilter(column)) != null ? _table$options$getCol : true) && !!column.accessorFn;
    };
  },
  createTable: (table) => {
    table.getGlobalAutoFilterFn = () => {
      return filterFns.includesString;
    };
    table.getGlobalFilterFn = () => {
      var _table$options$filter, _table$options$filter2;
      const {
        globalFilterFn
      } = table.options;
      return isFunction(globalFilterFn) ? globalFilterFn : globalFilterFn === "auto" ? table.getGlobalAutoFilterFn() : (_table$options$filter = (_table$options$filter2 = table.options.filterFns) == null ? void 0 : _table$options$filter2[globalFilterFn]) != null ? _table$options$filter : filterFns[globalFilterFn];
    };
    table.setGlobalFilter = (updater) => {
      table.options.onGlobalFilterChange == null || table.options.onGlobalFilterChange(updater);
    };
    table.resetGlobalFilter = (defaultState) => {
      table.setGlobalFilter(defaultState ? void 0 : table.initialState.globalFilter);
    };
  }
};
var RowExpanding = {
  getInitialState: (state) => {
    return {
      expanded: {},
      ...state
    };
  },
  getDefaultOptions: (table) => {
    return {
      onExpandedChange: makeStateUpdater("expanded", table),
      paginateExpandedRows: true
    };
  },
  createTable: (table) => {
    let registered = false;
    let queued = false;
    table._autoResetExpanded = () => {
      var _ref, _table$options$autoRe;
      if (!registered) {
        table._queue(() => {
          registered = true;
        });
        return;
      }
      if ((_ref = (_table$options$autoRe = table.options.autoResetAll) != null ? _table$options$autoRe : table.options.autoResetExpanded) != null ? _ref : !table.options.manualExpanding) {
        if (queued) return;
        queued = true;
        table._queue(() => {
          table.resetExpanded();
          queued = false;
        });
      }
    };
    table.setExpanded = (updater) => table.options.onExpandedChange == null ? void 0 : table.options.onExpandedChange(updater);
    table.toggleAllRowsExpanded = (expanded) => {
      if (expanded != null ? expanded : !table.getIsAllRowsExpanded()) {
        table.setExpanded(true);
      } else {
        table.setExpanded({});
      }
    };
    table.resetExpanded = (defaultState) => {
      var _table$initialState$e, _table$initialState;
      table.setExpanded(defaultState ? {} : (_table$initialState$e = (_table$initialState = table.initialState) == null ? void 0 : _table$initialState.expanded) != null ? _table$initialState$e : {});
    };
    table.getCanSomeRowsExpand = () => {
      return table.getPrePaginationRowModel().flatRows.some((row) => row.getCanExpand());
    };
    table.getToggleAllRowsExpandedHandler = () => {
      return (e) => {
        e.persist == null || e.persist();
        table.toggleAllRowsExpanded();
      };
    };
    table.getIsSomeRowsExpanded = () => {
      const expanded = table.getState().expanded;
      return expanded === true || Object.values(expanded).some(Boolean);
    };
    table.getIsAllRowsExpanded = () => {
      const expanded = table.getState().expanded;
      if (typeof expanded === "boolean") {
        return expanded === true;
      }
      if (!Object.keys(expanded).length) {
        return false;
      }
      if (table.getRowModel().flatRows.some((row) => !row.getIsExpanded())) {
        return false;
      }
      return true;
    };
    table.getExpandedDepth = () => {
      let maxDepth = 0;
      const rowIds = table.getState().expanded === true ? Object.keys(table.getRowModel().rowsById) : Object.keys(table.getState().expanded);
      rowIds.forEach((id) => {
        const splitId = id.split(".");
        maxDepth = Math.max(maxDepth, splitId.length);
      });
      return maxDepth;
    };
    table.getPreExpandedRowModel = () => table.getSortedRowModel();
    table.getExpandedRowModel = () => {
      if (!table._getExpandedRowModel && table.options.getExpandedRowModel) {
        table._getExpandedRowModel = table.options.getExpandedRowModel(table);
      }
      if (table.options.manualExpanding || !table._getExpandedRowModel) {
        return table.getPreExpandedRowModel();
      }
      return table._getExpandedRowModel();
    };
  },
  createRow: (row, table) => {
    row.toggleExpanded = (expanded) => {
      table.setExpanded((old) => {
        var _expanded;
        const exists = old === true ? true : !!(old != null && old[row.id]);
        let oldExpanded = {};
        if (old === true) {
          Object.keys(table.getRowModel().rowsById).forEach((rowId) => {
            oldExpanded[rowId] = true;
          });
        } else {
          oldExpanded = old;
        }
        expanded = (_expanded = expanded) != null ? _expanded : !exists;
        if (!exists && expanded) {
          return {
            ...oldExpanded,
            [row.id]: true
          };
        }
        if (exists && !expanded) {
          const {
            [row.id]: _,
            ...rest
          } = oldExpanded;
          return rest;
        }
        return old;
      });
    };
    row.getIsExpanded = () => {
      var _table$options$getIsR;
      const expanded = table.getState().expanded;
      return !!((_table$options$getIsR = table.options.getIsRowExpanded == null ? void 0 : table.options.getIsRowExpanded(row)) != null ? _table$options$getIsR : expanded === true || (expanded == null ? void 0 : expanded[row.id]));
    };
    row.getCanExpand = () => {
      var _table$options$getRow, _table$options$enable, _row$subRows;
      return (_table$options$getRow = table.options.getRowCanExpand == null ? void 0 : table.options.getRowCanExpand(row)) != null ? _table$options$getRow : ((_table$options$enable = table.options.enableExpanding) != null ? _table$options$enable : true) && !!((_row$subRows = row.subRows) != null && _row$subRows.length);
    };
    row.getIsAllParentsExpanded = () => {
      let isFullyExpanded = true;
      let currentRow = row;
      while (isFullyExpanded && currentRow.parentId) {
        currentRow = table.getRow(currentRow.parentId, true);
        isFullyExpanded = currentRow.getIsExpanded();
      }
      return isFullyExpanded;
    };
    row.getToggleExpandedHandler = () => {
      const canExpand = row.getCanExpand();
      return () => {
        if (!canExpand) return;
        row.toggleExpanded();
      };
    };
  }
};
var defaultPageIndex = 0;
var defaultPageSize = 10;
var getDefaultPaginationState = () => ({
  pageIndex: defaultPageIndex,
  pageSize: defaultPageSize
});
var RowPagination = {
  getInitialState: (state) => {
    return {
      ...state,
      pagination: {
        ...getDefaultPaginationState(),
        ...state == null ? void 0 : state.pagination
      }
    };
  },
  getDefaultOptions: (table) => {
    return {
      onPaginationChange: makeStateUpdater("pagination", table)
    };
  },
  createTable: (table) => {
    let registered = false;
    let queued = false;
    table._autoResetPageIndex = () => {
      var _ref, _table$options$autoRe;
      if (!registered) {
        table._queue(() => {
          registered = true;
        });
        return;
      }
      if ((_ref = (_table$options$autoRe = table.options.autoResetAll) != null ? _table$options$autoRe : table.options.autoResetPageIndex) != null ? _ref : !table.options.manualPagination) {
        if (queued) return;
        queued = true;
        table._queue(() => {
          table.resetPageIndex();
          queued = false;
        });
      }
    };
    table.setPagination = (updater) => {
      const safeUpdater = (old) => {
        let newState = functionalUpdate(updater, old);
        return newState;
      };
      return table.options.onPaginationChange == null ? void 0 : table.options.onPaginationChange(safeUpdater);
    };
    table.resetPagination = (defaultState) => {
      var _table$initialState$p;
      table.setPagination(defaultState ? getDefaultPaginationState() : (_table$initialState$p = table.initialState.pagination) != null ? _table$initialState$p : getDefaultPaginationState());
    };
    table.setPageIndex = (updater) => {
      table.setPagination((old) => {
        let pageIndex = functionalUpdate(updater, old.pageIndex);
        const maxPageIndex = typeof table.options.pageCount === "undefined" || table.options.pageCount === -1 ? Number.MAX_SAFE_INTEGER : table.options.pageCount - 1;
        pageIndex = Math.max(0, Math.min(pageIndex, maxPageIndex));
        return {
          ...old,
          pageIndex
        };
      });
    };
    table.resetPageIndex = (defaultState) => {
      var _table$initialState$p2, _table$initialState;
      table.setPageIndex(defaultState ? defaultPageIndex : (_table$initialState$p2 = (_table$initialState = table.initialState) == null || (_table$initialState = _table$initialState.pagination) == null ? void 0 : _table$initialState.pageIndex) != null ? _table$initialState$p2 : defaultPageIndex);
    };
    table.resetPageSize = (defaultState) => {
      var _table$initialState$p3, _table$initialState2;
      table.setPageSize(defaultState ? defaultPageSize : (_table$initialState$p3 = (_table$initialState2 = table.initialState) == null || (_table$initialState2 = _table$initialState2.pagination) == null ? void 0 : _table$initialState2.pageSize) != null ? _table$initialState$p3 : defaultPageSize);
    };
    table.setPageSize = (updater) => {
      table.setPagination((old) => {
        const pageSize = Math.max(1, functionalUpdate(updater, old.pageSize));
        const topRowIndex = old.pageSize * old.pageIndex;
        const pageIndex = Math.floor(topRowIndex / pageSize);
        return {
          ...old,
          pageIndex,
          pageSize
        };
      });
    };
    table.setPageCount = (updater) => table.setPagination((old) => {
      var _table$options$pageCo;
      let newPageCount = functionalUpdate(updater, (_table$options$pageCo = table.options.pageCount) != null ? _table$options$pageCo : -1);
      if (typeof newPageCount === "number") {
        newPageCount = Math.max(-1, newPageCount);
      }
      return {
        ...old,
        pageCount: newPageCount
      };
    });
    table.getPageOptions = memo(() => [table.getPageCount()], (pageCount) => {
      let pageOptions = [];
      if (pageCount && pageCount > 0) {
        pageOptions = [...new Array(pageCount)].fill(null).map((_, i) => i);
      }
      return pageOptions;
    }, getMemoOptions(table.options, "debugTable", "getPageOptions"));
    table.getCanPreviousPage = () => table.getState().pagination.pageIndex > 0;
    table.getCanNextPage = () => {
      const {
        pageIndex
      } = table.getState().pagination;
      const pageCount = table.getPageCount();
      if (pageCount === -1) {
        return true;
      }
      if (pageCount === 0) {
        return false;
      }
      return pageIndex < pageCount - 1;
    };
    table.previousPage = () => {
      return table.setPageIndex((old) => old - 1);
    };
    table.nextPage = () => {
      return table.setPageIndex((old) => {
        return old + 1;
      });
    };
    table.firstPage = () => {
      return table.setPageIndex(0);
    };
    table.lastPage = () => {
      return table.setPageIndex(table.getPageCount() - 1);
    };
    table.getPrePaginationRowModel = () => table.getExpandedRowModel();
    table.getPaginationRowModel = () => {
      if (!table._getPaginationRowModel && table.options.getPaginationRowModel) {
        table._getPaginationRowModel = table.options.getPaginationRowModel(table);
      }
      if (table.options.manualPagination || !table._getPaginationRowModel) {
        return table.getPrePaginationRowModel();
      }
      return table._getPaginationRowModel();
    };
    table.getPageCount = () => {
      var _table$options$pageCo2;
      return (_table$options$pageCo2 = table.options.pageCount) != null ? _table$options$pageCo2 : Math.ceil(table.getRowCount() / table.getState().pagination.pageSize);
    };
    table.getRowCount = () => {
      var _table$options$rowCou;
      return (_table$options$rowCou = table.options.rowCount) != null ? _table$options$rowCou : table.getPrePaginationRowModel().rows.length;
    };
  }
};
var getDefaultRowPinningState = () => ({
  top: [],
  bottom: []
});
var RowPinning = {
  getInitialState: (state) => {
    return {
      rowPinning: getDefaultRowPinningState(),
      ...state
    };
  },
  getDefaultOptions: (table) => {
    return {
      onRowPinningChange: makeStateUpdater("rowPinning", table)
    };
  },
  createRow: (row, table) => {
    row.pin = (position, includeLeafRows, includeParentRows) => {
      const leafRowIds = includeLeafRows ? row.getLeafRows().map((_ref) => {
        let {
          id
        } = _ref;
        return id;
      }) : [];
      const parentRowIds = includeParentRows ? row.getParentRows().map((_ref2) => {
        let {
          id
        } = _ref2;
        return id;
      }) : [];
      const rowIds = /* @__PURE__ */ new Set([...parentRowIds, row.id, ...leafRowIds]);
      table.setRowPinning((old) => {
        var _old$top3, _old$bottom3;
        if (position === "bottom") {
          var _old$top, _old$bottom;
          return {
            top: ((_old$top = old == null ? void 0 : old.top) != null ? _old$top : []).filter((d) => !(rowIds != null && rowIds.has(d))),
            bottom: [...((_old$bottom = old == null ? void 0 : old.bottom) != null ? _old$bottom : []).filter((d) => !(rowIds != null && rowIds.has(d))), ...Array.from(rowIds)]
          };
        }
        if (position === "top") {
          var _old$top2, _old$bottom2;
          return {
            top: [...((_old$top2 = old == null ? void 0 : old.top) != null ? _old$top2 : []).filter((d) => !(rowIds != null && rowIds.has(d))), ...Array.from(rowIds)],
            bottom: ((_old$bottom2 = old == null ? void 0 : old.bottom) != null ? _old$bottom2 : []).filter((d) => !(rowIds != null && rowIds.has(d)))
          };
        }
        return {
          top: ((_old$top3 = old == null ? void 0 : old.top) != null ? _old$top3 : []).filter((d) => !(rowIds != null && rowIds.has(d))),
          bottom: ((_old$bottom3 = old == null ? void 0 : old.bottom) != null ? _old$bottom3 : []).filter((d) => !(rowIds != null && rowIds.has(d)))
        };
      });
    };
    row.getCanPin = () => {
      var _ref3;
      const {
        enableRowPinning,
        enablePinning
      } = table.options;
      if (typeof enableRowPinning === "function") {
        return enableRowPinning(row);
      }
      return (_ref3 = enableRowPinning != null ? enableRowPinning : enablePinning) != null ? _ref3 : true;
    };
    row.getIsPinned = () => {
      const rowIds = [row.id];
      const {
        top,
        bottom
      } = table.getState().rowPinning;
      const isTop = rowIds.some((d) => top == null ? void 0 : top.includes(d));
      const isBottom = rowIds.some((d) => bottom == null ? void 0 : bottom.includes(d));
      return isTop ? "top" : isBottom ? "bottom" : false;
    };
    row.getPinnedIndex = () => {
      var _ref4, _visiblePinnedRowIds$;
      const position = row.getIsPinned();
      if (!position) return -1;
      const visiblePinnedRowIds = (_ref4 = position === "top" ? table.getTopRows() : table.getBottomRows()) == null ? void 0 : _ref4.map((_ref5) => {
        let {
          id
        } = _ref5;
        return id;
      });
      return (_visiblePinnedRowIds$ = visiblePinnedRowIds == null ? void 0 : visiblePinnedRowIds.indexOf(row.id)) != null ? _visiblePinnedRowIds$ : -1;
    };
  },
  createTable: (table) => {
    table.setRowPinning = (updater) => table.options.onRowPinningChange == null ? void 0 : table.options.onRowPinningChange(updater);
    table.resetRowPinning = (defaultState) => {
      var _table$initialState$r, _table$initialState;
      return table.setRowPinning(defaultState ? getDefaultRowPinningState() : (_table$initialState$r = (_table$initialState = table.initialState) == null ? void 0 : _table$initialState.rowPinning) != null ? _table$initialState$r : getDefaultRowPinningState());
    };
    table.getIsSomeRowsPinned = (position) => {
      var _pinningState$positio;
      const pinningState = table.getState().rowPinning;
      if (!position) {
        var _pinningState$top, _pinningState$bottom;
        return Boolean(((_pinningState$top = pinningState.top) == null ? void 0 : _pinningState$top.length) || ((_pinningState$bottom = pinningState.bottom) == null ? void 0 : _pinningState$bottom.length));
      }
      return Boolean((_pinningState$positio = pinningState[position]) == null ? void 0 : _pinningState$positio.length);
    };
    table._getPinnedRows = (visibleRows, pinnedRowIds, position) => {
      var _table$options$keepPi;
      const rows = ((_table$options$keepPi = table.options.keepPinnedRows) != null ? _table$options$keepPi : true) ? (
        //get all rows that are pinned even if they would not be otherwise visible
        //account for expanded parent rows, but not pagination or filtering
        (pinnedRowIds != null ? pinnedRowIds : []).map((rowId) => {
          const row = table.getRow(rowId, true);
          return row.getIsAllParentsExpanded() ? row : null;
        })
      ) : (
        //else get only visible rows that are pinned
        (pinnedRowIds != null ? pinnedRowIds : []).map((rowId) => visibleRows.find((row) => row.id === rowId))
      );
      return rows.filter(Boolean).map((d) => ({
        ...d,
        position
      }));
    };
    table.getTopRows = memo(() => [table.getRowModel().rows, table.getState().rowPinning.top], (allRows, topPinnedRowIds) => table._getPinnedRows(allRows, topPinnedRowIds, "top"), getMemoOptions(table.options, "debugRows", "getTopRows"));
    table.getBottomRows = memo(() => [table.getRowModel().rows, table.getState().rowPinning.bottom], (allRows, bottomPinnedRowIds) => table._getPinnedRows(allRows, bottomPinnedRowIds, "bottom"), getMemoOptions(table.options, "debugRows", "getBottomRows"));
    table.getCenterRows = memo(() => [table.getRowModel().rows, table.getState().rowPinning.top, table.getState().rowPinning.bottom], (allRows, top, bottom) => {
      const topAndBottom = /* @__PURE__ */ new Set([...top != null ? top : [], ...bottom != null ? bottom : []]);
      return allRows.filter((d) => !topAndBottom.has(d.id));
    }, getMemoOptions(table.options, "debugRows", "getCenterRows"));
  }
};
var RowSelection = {
  getInitialState: (state) => {
    return {
      rowSelection: {},
      ...state
    };
  },
  getDefaultOptions: (table) => {
    return {
      onRowSelectionChange: makeStateUpdater("rowSelection", table),
      enableRowSelection: true,
      enableMultiRowSelection: true,
      enableSubRowSelection: true
      // enableGroupingRowSelection: false,
      // isAdditiveSelectEvent: (e: unknown) => !!e.metaKey,
      // isInclusiveSelectEvent: (e: unknown) => !!e.shiftKey,
    };
  },
  createTable: (table) => {
    table.setRowSelection = (updater) => table.options.onRowSelectionChange == null ? void 0 : table.options.onRowSelectionChange(updater);
    table.resetRowSelection = (defaultState) => {
      var _table$initialState$r;
      return table.setRowSelection(defaultState ? {} : (_table$initialState$r = table.initialState.rowSelection) != null ? _table$initialState$r : {});
    };
    table.toggleAllRowsSelected = (value) => {
      table.setRowSelection((old) => {
        value = typeof value !== "undefined" ? value : !table.getIsAllRowsSelected();
        const rowSelection = {
          ...old
        };
        const preGroupedFlatRows = table.getPreGroupedRowModel().flatRows;
        if (value) {
          preGroupedFlatRows.forEach((row) => {
            if (!row.getCanSelect()) {
              return;
            }
            rowSelection[row.id] = true;
          });
        } else {
          preGroupedFlatRows.forEach((row) => {
            delete rowSelection[row.id];
          });
        }
        return rowSelection;
      });
    };
    table.toggleAllPageRowsSelected = (value) => table.setRowSelection((old) => {
      const resolvedValue = typeof value !== "undefined" ? value : !table.getIsAllPageRowsSelected();
      const rowSelection = {
        ...old
      };
      table.getRowModel().rows.forEach((row) => {
        mutateRowIsSelected(rowSelection, row.id, resolvedValue, true, table);
      });
      return rowSelection;
    });
    table.getPreSelectedRowModel = () => table.getCoreRowModel();
    table.getSelectedRowModel = memo(() => [table.getState().rowSelection, table.getCoreRowModel()], (rowSelection, rowModel) => {
      if (!Object.keys(rowSelection).length) {
        return {
          rows: [],
          flatRows: [],
          rowsById: {}
        };
      }
      return selectRowsFn(table, rowModel);
    }, getMemoOptions(table.options, "debugTable", "getSelectedRowModel"));
    table.getFilteredSelectedRowModel = memo(() => [table.getState().rowSelection, table.getFilteredRowModel()], (rowSelection, rowModel) => {
      if (!Object.keys(rowSelection).length) {
        return {
          rows: [],
          flatRows: [],
          rowsById: {}
        };
      }
      return selectRowsFn(table, rowModel);
    }, getMemoOptions(table.options, "debugTable", "getFilteredSelectedRowModel"));
    table.getGroupedSelectedRowModel = memo(() => [table.getState().rowSelection, table.getSortedRowModel()], (rowSelection, rowModel) => {
      if (!Object.keys(rowSelection).length) {
        return {
          rows: [],
          flatRows: [],
          rowsById: {}
        };
      }
      return selectRowsFn(table, rowModel);
    }, getMemoOptions(table.options, "debugTable", "getGroupedSelectedRowModel"));
    table.getIsAllRowsSelected = () => {
      const preGroupedFlatRows = table.getFilteredRowModel().flatRows;
      const {
        rowSelection
      } = table.getState();
      let isAllRowsSelected = Boolean(preGroupedFlatRows.length && Object.keys(rowSelection).length);
      if (isAllRowsSelected) {
        if (preGroupedFlatRows.some((row) => row.getCanSelect() && !rowSelection[row.id])) {
          isAllRowsSelected = false;
        }
      }
      return isAllRowsSelected;
    };
    table.getIsAllPageRowsSelected = () => {
      const paginationFlatRows = table.getPaginationRowModel().flatRows.filter((row) => row.getCanSelect());
      const {
        rowSelection
      } = table.getState();
      let isAllPageRowsSelected = !!paginationFlatRows.length;
      if (isAllPageRowsSelected && paginationFlatRows.some((row) => !rowSelection[row.id])) {
        isAllPageRowsSelected = false;
      }
      return isAllPageRowsSelected;
    };
    table.getIsSomeRowsSelected = () => {
      var _table$getState$rowSe;
      const totalSelected = Object.keys((_table$getState$rowSe = table.getState().rowSelection) != null ? _table$getState$rowSe : {}).length;
      return totalSelected > 0 && totalSelected < table.getFilteredRowModel().flatRows.length;
    };
    table.getIsSomePageRowsSelected = () => {
      const paginationFlatRows = table.getPaginationRowModel().flatRows;
      return table.getIsAllPageRowsSelected() ? false : paginationFlatRows.filter((row) => row.getCanSelect()).some((d) => d.getIsSelected() || d.getIsSomeSelected());
    };
    table.getToggleAllRowsSelectedHandler = () => {
      return (e) => {
        table.toggleAllRowsSelected(e.target.checked);
      };
    };
    table.getToggleAllPageRowsSelectedHandler = () => {
      return (e) => {
        table.toggleAllPageRowsSelected(e.target.checked);
      };
    };
  },
  createRow: (row, table) => {
    row.toggleSelected = (value, opts) => {
      const isSelected = row.getIsSelected();
      table.setRowSelection((old) => {
        var _opts$selectChildren;
        value = typeof value !== "undefined" ? value : !isSelected;
        if (row.getCanSelect() && isSelected === value) {
          return old;
        }
        const selectedRowIds = {
          ...old
        };
        mutateRowIsSelected(selectedRowIds, row.id, value, (_opts$selectChildren = opts == null ? void 0 : opts.selectChildren) != null ? _opts$selectChildren : true, table);
        return selectedRowIds;
      });
    };
    row.getIsSelected = () => {
      const {
        rowSelection
      } = table.getState();
      return isRowSelected(row, rowSelection);
    };
    row.getIsSomeSelected = () => {
      const {
        rowSelection
      } = table.getState();
      return isSubRowSelected(row, rowSelection) === "some";
    };
    row.getIsAllSubRowsSelected = () => {
      const {
        rowSelection
      } = table.getState();
      return isSubRowSelected(row, rowSelection) === "all";
    };
    row.getCanSelect = () => {
      var _table$options$enable;
      if (typeof table.options.enableRowSelection === "function") {
        return table.options.enableRowSelection(row);
      }
      return (_table$options$enable = table.options.enableRowSelection) != null ? _table$options$enable : true;
    };
    row.getCanSelectSubRows = () => {
      var _table$options$enable2;
      if (typeof table.options.enableSubRowSelection === "function") {
        return table.options.enableSubRowSelection(row);
      }
      return (_table$options$enable2 = table.options.enableSubRowSelection) != null ? _table$options$enable2 : true;
    };
    row.getCanMultiSelect = () => {
      var _table$options$enable3;
      if (typeof table.options.enableMultiRowSelection === "function") {
        return table.options.enableMultiRowSelection(row);
      }
      return (_table$options$enable3 = table.options.enableMultiRowSelection) != null ? _table$options$enable3 : true;
    };
    row.getToggleSelectedHandler = () => {
      const canSelect = row.getCanSelect();
      return (e) => {
        var _target;
        if (!canSelect) return;
        row.toggleSelected((_target = e.target) == null ? void 0 : _target.checked);
      };
    };
  }
};
var mutateRowIsSelected = (selectedRowIds, id, value, includeChildren, table) => {
  var _row$subRows;
  const row = table.getRow(id, true);
  if (value) {
    if (!row.getCanMultiSelect()) {
      Object.keys(selectedRowIds).forEach((key) => delete selectedRowIds[key]);
    }
    if (row.getCanSelect()) {
      selectedRowIds[id] = true;
    }
  } else {
    delete selectedRowIds[id];
  }
  if (includeChildren && (_row$subRows = row.subRows) != null && _row$subRows.length && row.getCanSelectSubRows()) {
    row.subRows.forEach((row2) => mutateRowIsSelected(selectedRowIds, row2.id, value, includeChildren, table));
  }
};
function selectRowsFn(table, rowModel) {
  const rowSelection = table.getState().rowSelection;
  const newSelectedFlatRows = [];
  const newSelectedRowsById = {};
  const recurseRows = function(rows, depth) {
    return rows.map((row) => {
      var _row$subRows2;
      const isSelected = isRowSelected(row, rowSelection);
      if (isSelected) {
        newSelectedFlatRows.push(row);
        newSelectedRowsById[row.id] = row;
      }
      if ((_row$subRows2 = row.subRows) != null && _row$subRows2.length) {
        row = {
          ...row,
          subRows: recurseRows(row.subRows)
        };
      }
      if (isSelected) {
        return row;
      }
    }).filter(Boolean);
  };
  return {
    rows: recurseRows(rowModel.rows),
    flatRows: newSelectedFlatRows,
    rowsById: newSelectedRowsById
  };
}
function isRowSelected(row, selection) {
  var _selection$row$id;
  return (_selection$row$id = selection[row.id]) != null ? _selection$row$id : false;
}
function isSubRowSelected(row, selection, table) {
  var _row$subRows3;
  if (!((_row$subRows3 = row.subRows) != null && _row$subRows3.length)) return false;
  let allChildrenSelected = true;
  let someSelected = false;
  row.subRows.forEach((subRow) => {
    if (someSelected && !allChildrenSelected) {
      return;
    }
    if (subRow.getCanSelect()) {
      if (isRowSelected(subRow, selection)) {
        someSelected = true;
      } else {
        allChildrenSelected = false;
      }
    }
    if (subRow.subRows && subRow.subRows.length) {
      const subRowChildrenSelected = isSubRowSelected(subRow, selection);
      if (subRowChildrenSelected === "all") {
        someSelected = true;
      } else if (subRowChildrenSelected === "some") {
        someSelected = true;
        allChildrenSelected = false;
      } else {
        allChildrenSelected = false;
      }
    }
  });
  return allChildrenSelected ? "all" : someSelected ? "some" : false;
}
var reSplitAlphaNumeric = /([0-9]+)/gm;
var alphanumeric = (rowA, rowB, columnId) => {
  return compareAlphanumeric(toString(rowA.getValue(columnId)).toLowerCase(), toString(rowB.getValue(columnId)).toLowerCase());
};
var alphanumericCaseSensitive = (rowA, rowB, columnId) => {
  return compareAlphanumeric(toString(rowA.getValue(columnId)), toString(rowB.getValue(columnId)));
};
var text = (rowA, rowB, columnId) => {
  return compareBasic(toString(rowA.getValue(columnId)).toLowerCase(), toString(rowB.getValue(columnId)).toLowerCase());
};
var textCaseSensitive = (rowA, rowB, columnId) => {
  return compareBasic(toString(rowA.getValue(columnId)), toString(rowB.getValue(columnId)));
};
var datetime = (rowA, rowB, columnId) => {
  const a = rowA.getValue(columnId);
  const b = rowB.getValue(columnId);
  return a > b ? 1 : a < b ? -1 : 0;
};
var basic = (rowA, rowB, columnId) => {
  return compareBasic(rowA.getValue(columnId), rowB.getValue(columnId));
};
function compareBasic(a, b) {
  return a === b ? 0 : a > b ? 1 : -1;
}
function toString(a) {
  if (typeof a === "number") {
    if (isNaN(a) || a === Infinity || a === -Infinity) {
      return "";
    }
    return String(a);
  }
  if (typeof a === "string") {
    return a;
  }
  return "";
}
function compareAlphanumeric(aStr, bStr) {
  const a = aStr.split(reSplitAlphaNumeric).filter(Boolean);
  const b = bStr.split(reSplitAlphaNumeric).filter(Boolean);
  while (a.length && b.length) {
    const aa = a.shift();
    const bb = b.shift();
    const an = parseInt(aa, 10);
    const bn = parseInt(bb, 10);
    const combo = [an, bn].sort();
    if (isNaN(combo[0])) {
      if (aa > bb) {
        return 1;
      }
      if (bb > aa) {
        return -1;
      }
      continue;
    }
    if (isNaN(combo[1])) {
      return isNaN(an) ? -1 : 1;
    }
    if (an > bn) {
      return 1;
    }
    if (bn > an) {
      return -1;
    }
  }
  return a.length - b.length;
}
var sortingFns = {
  alphanumeric,
  alphanumericCaseSensitive,
  text,
  textCaseSensitive,
  datetime,
  basic
};
var RowSorting = {
  getInitialState: (state) => {
    return {
      sorting: [],
      ...state
    };
  },
  getDefaultColumnDef: () => {
    return {
      sortingFn: "auto",
      sortUndefined: 1
    };
  },
  getDefaultOptions: (table) => {
    return {
      onSortingChange: makeStateUpdater("sorting", table),
      isMultiSortEvent: (e) => {
        return e.shiftKey;
      }
    };
  },
  createColumn: (column, table) => {
    column.getAutoSortingFn = () => {
      const firstRows = table.getFilteredRowModel().flatRows.slice(10);
      let isString = false;
      for (const row of firstRows) {
        const value = row == null ? void 0 : row.getValue(column.id);
        if (Object.prototype.toString.call(value) === "[object Date]") {
          return sortingFns.datetime;
        }
        if (typeof value === "string") {
          isString = true;
          if (value.split(reSplitAlphaNumeric).length > 1) {
            return sortingFns.alphanumeric;
          }
        }
      }
      if (isString) {
        return sortingFns.text;
      }
      return sortingFns.basic;
    };
    column.getAutoSortDir = () => {
      const firstRow = table.getFilteredRowModel().flatRows[0];
      const value = firstRow == null ? void 0 : firstRow.getValue(column.id);
      if (typeof value === "string") {
        return "asc";
      }
      return "desc";
    };
    column.getSortingFn = () => {
      var _table$options$sortin, _table$options$sortin2;
      if (!column) {
        throw new Error();
      }
      return isFunction(column.columnDef.sortingFn) ? column.columnDef.sortingFn : column.columnDef.sortingFn === "auto" ? column.getAutoSortingFn() : (_table$options$sortin = (_table$options$sortin2 = table.options.sortingFns) == null ? void 0 : _table$options$sortin2[column.columnDef.sortingFn]) != null ? _table$options$sortin : sortingFns[column.columnDef.sortingFn];
    };
    column.toggleSorting = (desc, multi) => {
      const nextSortingOrder = column.getNextSortingOrder();
      const hasManualValue = typeof desc !== "undefined" && desc !== null;
      table.setSorting((old) => {
        const existingSorting = old == null ? void 0 : old.find((d) => d.id === column.id);
        const existingIndex = old == null ? void 0 : old.findIndex((d) => d.id === column.id);
        let newSorting = [];
        let sortAction;
        let nextDesc = hasManualValue ? desc : nextSortingOrder === "desc";
        if (old != null && old.length && column.getCanMultiSort() && multi) {
          if (existingSorting) {
            sortAction = "toggle";
          } else {
            sortAction = "add";
          }
        } else {
          if (old != null && old.length && existingIndex !== old.length - 1) {
            sortAction = "replace";
          } else if (existingSorting) {
            sortAction = "toggle";
          } else {
            sortAction = "replace";
          }
        }
        if (sortAction === "toggle") {
          if (!hasManualValue) {
            if (!nextSortingOrder) {
              sortAction = "remove";
            }
          }
        }
        if (sortAction === "add") {
          var _table$options$maxMul;
          newSorting = [...old, {
            id: column.id,
            desc: nextDesc
          }];
          newSorting.splice(0, newSorting.length - ((_table$options$maxMul = table.options.maxMultiSortColCount) != null ? _table$options$maxMul : Number.MAX_SAFE_INTEGER));
        } else if (sortAction === "toggle") {
          newSorting = old.map((d) => {
            if (d.id === column.id) {
              return {
                ...d,
                desc: nextDesc
              };
            }
            return d;
          });
        } else if (sortAction === "remove") {
          newSorting = old.filter((d) => d.id !== column.id);
        } else {
          newSorting = [{
            id: column.id,
            desc: nextDesc
          }];
        }
        return newSorting;
      });
    };
    column.getFirstSortDir = () => {
      var _ref, _column$columnDef$sor;
      const sortDescFirst = (_ref = (_column$columnDef$sor = column.columnDef.sortDescFirst) != null ? _column$columnDef$sor : table.options.sortDescFirst) != null ? _ref : column.getAutoSortDir() === "desc";
      return sortDescFirst ? "desc" : "asc";
    };
    column.getNextSortingOrder = (multi) => {
      var _table$options$enable, _table$options$enable2;
      const firstSortDirection = column.getFirstSortDir();
      const isSorted = column.getIsSorted();
      if (!isSorted) {
        return firstSortDirection;
      }
      if (isSorted !== firstSortDirection && ((_table$options$enable = table.options.enableSortingRemoval) != null ? _table$options$enable : true) && // If enableSortRemove, enable in general
      (multi ? (_table$options$enable2 = table.options.enableMultiRemove) != null ? _table$options$enable2 : true : true)) {
        return false;
      }
      return isSorted === "desc" ? "asc" : "desc";
    };
    column.getCanSort = () => {
      var _column$columnDef$ena, _table$options$enable3;
      return ((_column$columnDef$ena = column.columnDef.enableSorting) != null ? _column$columnDef$ena : true) && ((_table$options$enable3 = table.options.enableSorting) != null ? _table$options$enable3 : true) && !!column.accessorFn;
    };
    column.getCanMultiSort = () => {
      var _ref2, _column$columnDef$ena2;
      return (_ref2 = (_column$columnDef$ena2 = column.columnDef.enableMultiSort) != null ? _column$columnDef$ena2 : table.options.enableMultiSort) != null ? _ref2 : !!column.accessorFn;
    };
    column.getIsSorted = () => {
      var _table$getState$sorti;
      const columnSort = (_table$getState$sorti = table.getState().sorting) == null ? void 0 : _table$getState$sorti.find((d) => d.id === column.id);
      return !columnSort ? false : columnSort.desc ? "desc" : "asc";
    };
    column.getSortIndex = () => {
      var _table$getState$sorti2, _table$getState$sorti3;
      return (_table$getState$sorti2 = (_table$getState$sorti3 = table.getState().sorting) == null ? void 0 : _table$getState$sorti3.findIndex((d) => d.id === column.id)) != null ? _table$getState$sorti2 : -1;
    };
    column.clearSorting = () => {
      table.setSorting((old) => old != null && old.length ? old.filter((d) => d.id !== column.id) : []);
    };
    column.getToggleSortingHandler = () => {
      const canSort = column.getCanSort();
      return (e) => {
        if (!canSort) return;
        e.persist == null || e.persist();
        column.toggleSorting == null || column.toggleSorting(void 0, column.getCanMultiSort() ? table.options.isMultiSortEvent == null ? void 0 : table.options.isMultiSortEvent(e) : false);
      };
    };
  },
  createTable: (table) => {
    table.setSorting = (updater) => table.options.onSortingChange == null ? void 0 : table.options.onSortingChange(updater);
    table.resetSorting = (defaultState) => {
      var _table$initialState$s, _table$initialState;
      table.setSorting(defaultState ? [] : (_table$initialState$s = (_table$initialState = table.initialState) == null ? void 0 : _table$initialState.sorting) != null ? _table$initialState$s : []);
    };
    table.getPreSortedRowModel = () => table.getGroupedRowModel();
    table.getSortedRowModel = () => {
      if (!table._getSortedRowModel && table.options.getSortedRowModel) {
        table._getSortedRowModel = table.options.getSortedRowModel(table);
      }
      if (table.options.manualSorting || !table._getSortedRowModel) {
        return table.getPreSortedRowModel();
      }
      return table._getSortedRowModel();
    };
  }
};
var builtInFeatures = [
  Headers,
  ColumnVisibility,
  ColumnOrdering,
  ColumnPinning,
  ColumnFaceting,
  ColumnFiltering,
  GlobalFaceting,
  //depends on ColumnFaceting
  GlobalFiltering,
  //depends on ColumnFiltering
  RowSorting,
  ColumnGrouping,
  //depends on RowSorting
  RowExpanding,
  RowPagination,
  RowPinning,
  RowSelection,
  ColumnSizing
];
function createTable(options) {
  var _options$_features, _options$initialState;
  if (false) {
    console.info("Creating Table Instance...");
  }
  const _features = [...builtInFeatures, ...(_options$_features = options._features) != null ? _options$_features : []];
  let table = {
    _features
  };
  const defaultOptions = table._features.reduce((obj, feature) => {
    return Object.assign(obj, feature.getDefaultOptions == null ? void 0 : feature.getDefaultOptions(table));
  }, {});
  const mergeOptions = (options2) => {
    if (table.options.mergeOptions) {
      return table.options.mergeOptions(defaultOptions, options2);
    }
    return {
      ...defaultOptions,
      ...options2
    };
  };
  const coreInitialState = {};
  let initialState = {
    ...coreInitialState,
    ...(_options$initialState = options.initialState) != null ? _options$initialState : {}
  };
  table._features.forEach((feature) => {
    var _feature$getInitialSt;
    initialState = (_feature$getInitialSt = feature.getInitialState == null ? void 0 : feature.getInitialState(initialState)) != null ? _feature$getInitialSt : initialState;
  });
  const queued = [];
  let queuedTimeout = false;
  const coreInstance = {
    _features,
    options: {
      ...defaultOptions,
      ...options
    },
    initialState,
    _queue: (cb) => {
      queued.push(cb);
      if (!queuedTimeout) {
        queuedTimeout = true;
        Promise.resolve().then(() => {
          while (queued.length) {
            queued.shift()();
          }
          queuedTimeout = false;
        }).catch((error) => setTimeout(() => {
          throw error;
        }));
      }
    },
    reset: () => {
      table.setState(table.initialState);
    },
    setOptions: (updater) => {
      const newOptions = functionalUpdate(updater, table.options);
      table.options = mergeOptions(newOptions);
    },
    getState: () => {
      return table.options.state;
    },
    setState: (updater) => {
      table.options.onStateChange == null || table.options.onStateChange(updater);
    },
    _getRowId: (row, index, parent) => {
      var _table$options$getRow;
      return (_table$options$getRow = table.options.getRowId == null ? void 0 : table.options.getRowId(row, index, parent)) != null ? _table$options$getRow : `${parent ? [parent.id, index].join(".") : index}`;
    },
    getCoreRowModel: () => {
      if (!table._getCoreRowModel) {
        table._getCoreRowModel = table.options.getCoreRowModel(table);
      }
      return table._getCoreRowModel();
    },
    // The final calls start at the bottom of the model,
    // expanded rows, which then work their way up
    getRowModel: () => {
      return table.getPaginationRowModel();
    },
    //in next version, we should just pass in the row model as the optional 2nd arg
    getRow: (id, searchAll) => {
      let row = (searchAll ? table.getPrePaginationRowModel() : table.getRowModel()).rowsById[id];
      if (!row) {
        row = table.getCoreRowModel().rowsById[id];
        if (!row) {
          if (false) {
            throw new Error(`getRow could not find row with ID: ${id}`);
          }
          throw new Error();
        }
      }
      return row;
    },
    _getDefaultColumnDef: memo(() => [table.options.defaultColumn], (defaultColumn) => {
      var _defaultColumn;
      defaultColumn = (_defaultColumn = defaultColumn) != null ? _defaultColumn : {};
      return {
        header: (props) => {
          const resolvedColumnDef = props.header.column.columnDef;
          if (resolvedColumnDef.accessorKey) {
            return resolvedColumnDef.accessorKey;
          }
          if (resolvedColumnDef.accessorFn) {
            return resolvedColumnDef.id;
          }
          return null;
        },
        // footer: props => props.header.column.id,
        cell: (props) => {
          var _props$renderValue$to, _props$renderValue;
          return (_props$renderValue$to = (_props$renderValue = props.renderValue()) == null || _props$renderValue.toString == null ? void 0 : _props$renderValue.toString()) != null ? _props$renderValue$to : null;
        },
        ...table._features.reduce((obj, feature) => {
          return Object.assign(obj, feature.getDefaultColumnDef == null ? void 0 : feature.getDefaultColumnDef());
        }, {}),
        ...defaultColumn
      };
    }, getMemoOptions(options, "debugColumns", "_getDefaultColumnDef")),
    _getColumnDefs: () => table.options.columns,
    getAllColumns: memo(() => [table._getColumnDefs()], (columnDefs) => {
      const recurseColumns = function(columnDefs2, parent, depth) {
        if (depth === void 0) {
          depth = 0;
        }
        return columnDefs2.map((columnDef) => {
          const column = createColumn(table, columnDef, depth, parent);
          const groupingColumnDef = columnDef;
          column.columns = groupingColumnDef.columns ? recurseColumns(groupingColumnDef.columns, column, depth + 1) : [];
          return column;
        });
      };
      return recurseColumns(columnDefs);
    }, getMemoOptions(options, "debugColumns", "getAllColumns")),
    getAllFlatColumns: memo(() => [table.getAllColumns()], (allColumns) => {
      return allColumns.flatMap((column) => {
        return column.getFlatColumns();
      });
    }, getMemoOptions(options, "debugColumns", "getAllFlatColumns")),
    _getAllFlatColumnsById: memo(() => [table.getAllFlatColumns()], (flatColumns) => {
      return flatColumns.reduce((acc, column) => {
        acc[column.id] = column;
        return acc;
      }, {});
    }, getMemoOptions(options, "debugColumns", "getAllFlatColumnsById")),
    getAllLeafColumns: memo(() => [table.getAllColumns(), table._getOrderColumnsFn()], (allColumns, orderColumns2) => {
      let leafColumns = allColumns.flatMap((column) => column.getLeafColumns());
      return orderColumns2(leafColumns);
    }, getMemoOptions(options, "debugColumns", "getAllLeafColumns")),
    getColumn: (columnId) => {
      const column = table._getAllFlatColumnsById()[columnId];
      if (false) {
        console.error(`[Table] Column with id '${columnId}' does not exist.`);
      }
      return column;
    }
  };
  Object.assign(table, coreInstance);
  for (let index = 0; index < table._features.length; index++) {
    const feature = table._features[index];
    feature == null || feature.createTable == null || feature.createTable(table);
  }
  return table;
}
function getCoreRowModel() {
  return (table) => memo(() => [table.options.data], (data) => {
    const rowModel = {
      rows: [],
      flatRows: [],
      rowsById: {}
    };
    const accessRows = function(originalRows, depth, parentRow) {
      if (depth === void 0) {
        depth = 0;
      }
      const rows = [];
      for (let i = 0; i < originalRows.length; i++) {
        const row = createRow(table, table._getRowId(originalRows[i], i, parentRow), originalRows[i], i, depth, void 0, parentRow == null ? void 0 : parentRow.id);
        rowModel.flatRows.push(row);
        rowModel.rowsById[row.id] = row;
        rows.push(row);
        if (table.options.getSubRows) {
          var _row$originalSubRows;
          row.originalSubRows = table.options.getSubRows(originalRows[i], i);
          if ((_row$originalSubRows = row.originalSubRows) != null && _row$originalSubRows.length) {
            row.subRows = accessRows(row.originalSubRows, depth + 1, row);
          }
        }
      }
      return rows;
    };
    rowModel.rows = accessRows(data);
    return rowModel;
  }, getMemoOptions(table.options, "debugTable", "getRowModel", () => table._autoResetPageIndex()));
}

// node_modules/@tanstack/react-table/build/lib/index.mjs
function useReactTable(options) {
  const resolvedOptions = {
    state: {},
    // Dummy state
    onStateChange: () => {
    },
    // noop
    renderFallbackValue: null,
    ...options
  };
  const [tableRef] = React.useState(() => ({
    current: createTable(resolvedOptions)
  }));
  const [state, setState] = React.useState(() => tableRef.current.initialState);
  tableRef.current.setOptions((prev) => ({
    ...prev,
    ...options,
    state: {
      ...state,
      ...options.state
    },
    // Similarly, we'll maintain both our internal state and any user-provided
    // state.
    onStateChange: (updater) => {
      setState(updater);
      options.onStateChange == null || options.onStateChange(updater);
    }
  }));
  return tableRef.current;
}

// src/desktop/tela/TelaDeLista.tsx
var React7 = __toESM(require_react(), 1);

// src/desktop/componentes/Barra.tsx
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
function Barra({ rotulo = "Ações", ladoDireito, children }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:shrink-0 tw:items-center tw:gap-2", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { role: "group", "aria-label": rotulo, className: "tw:flex tw:items-center tw:gap-1.5", children }),
    ladoDireito && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:ml-auto tw:flex tw:items-center tw:gap-2 tw:text-muted", children: ladoDireito })
  ] });
}

// src/desktop/livres/registro.ts
var TELAS_LIVRES = {
  "/fx/etc/auditoria/": () => import("./telas-auditoria-NQ3V7DP5.js")
};
var JANELAS_LIVRES = {
  "/fx/ven/crm/": () => import("./telas-crm-U4OEBYJV.js")
};

// src/desktop/tela/arranjo.ts
function arranjoInicial(lista) {
  if (lista.arranjo) {
    return {
      ordem: lista.arranjo.ordem ?? "",
      colunas: lista.arranjo.colunas,
      escondidas: lista.arranjo.escondidas,
      larguras: lista.arranjo.larguras ?? {},
      congelada: lista.arranjo.congelada ?? ""
    };
  }
  return { ordem: lista.ordem ?? "", colunas: lista.colunas.map((coluna) => coluna.id), escondidas: [], larguras: {}, congelada: "" };
}
function congelarColuna(arranjo, id) {
  if (arranjo.congelada === id || !arranjo.colunas.includes(id) || arranjo.escondidas.includes(id)) return null;
  return { ...arranjo, congelada: id };
}
function descongelarColuna(arranjo) {
  if (arranjo.congelada === "") return null;
  return { ...arranjo, congelada: "" };
}
function colunasQueRolam(arranjo) {
  return arranjo.colunas.filter((coluna) => !arranjo.escondidas.includes(coluna) && coluna !== arranjo.congelada);
}
function alternarOrdem(atual, id) {
  if (atual === id) return "-" + id;
  if (atual === "-" + id) return "";
  return id;
}
function esconderColuna(arranjo, id) {
  const visiveis = arranjo.colunas.filter((coluna) => !arranjo.escondidas.includes(coluna));
  if (visiveis.length <= 1 || !visiveis.includes(id)) return null;
  return { ...arranjo, escondidas: [...arranjo.escondidas, id] };
}
function mostrarColuna(arranjo, id) {
  return { ...arranjo, escondidas: arranjo.escondidas.filter((coluna) => coluna !== id) };
}
function moverColuna(arranjo, id, direcao) {
  if (id === arranjo.congelada) return null;
  const visiveis = colunasQueRolam(arranjo);
  const indice = visiveis.indexOf(id);
  const vizinho = indice + (direcao === "esquerda" ? -1 : 1);
  if (indice < 0 || vizinho < 0 || vizinho >= visiveis.length) return null;
  const colunas = arranjo.colunas.slice();
  const aqui = colunas.indexOf(id);
  const ali = colunas.indexOf(visiveis[vizinho] ?? "");
  const outra = visiveis[vizinho];
  if (aqui < 0 || ali < 0 || outra === void 0) return null;
  colunas[aqui] = outra;
  colunas[ali] = id;
  return { ...arranjo, colunas };
}
function soltarColuna(arranjo, id, indice) {
  const visiveis = colunasQueRolam(arranjo);
  const origem = visiveis.indexOf(id);
  if (origem < 0 || indice < 0 || indice >= visiveis.length || indice === origem) return null;
  const direcao = indice < origem ? "esquerda" : "direita";
  let atual = arranjo;
  for (let passo = 0; passo < Math.abs(indice - origem); passo++) {
    const proximo = moverColuna(atual, id, direcao);
    if (!proximo) return null;
    atual = proximo;
  }
  return atual;
}
function definirLargura(arranjo, id, pixels) {
  if (!Number.isInteger(pixels) || pixels < 1 || !arranjo.colunas.includes(id) || arranjo.larguras[id] === pixels) return null;
  return { ...arranjo, larguras: { ...arranjo.larguras, [id]: pixels } };
}
function larguraDaTela(arranjo, id) {
  if (arranjo.larguras[id] === void 0) return null;
  const larguras = { ...arranjo.larguras };
  delete larguras[id];
  return { ...arranjo, larguras };
}

// src/desktop/tela/http.ts
var SessaoTerminada = class extends Error {
};
var SEM_RESPOSTA = "Sem resposta do servidor. Confira a conexão e tente de novo.";
var FORA_DO_ACORDO = "A resposta do servidor não veio no formato esperado";
function mensagemDoServidor(dados, status) {
  if (typeof dados === "object" && dados !== null && "erro" in dados && typeof dados.erro === "string") {
    return dados.erro;
  }
  return "O servidor respondeu " + status + ".";
}
async function pedir(esquema, url, corpo) {
  let resposta;
  try {
    resposta = await fetch(url, {
      method: corpo ? "POST" : "GET",
      body: corpo,
      credentials: "same-origin",
      headers: { Accept: "application/json" }
    });
  } catch {
    throw new Error(SEM_RESPOSTA);
  }
  let dados = null;
  try {
    dados = await resposta.json();
  } catch {
    if (resposta.ok) throw new Error(FORA_DO_ACORDO + ".");
  }
  if (resposta.status === 401) throw new SessaoTerminada(mensagemDoServidor(dados, 401));
  if (!resposta.ok) throw new Error(mensagemDoServidor(dados, resposta.status));
  const lido = esquema.safeParse(dados);
  if (!lido.success) {
    const onde = lido.error.issues[0]?.path.join(".") ?? "";
    throw new Error(FORA_DO_ACORDO + (onde ? " (" + onde + ")." : "."));
  }
  return lido.data;
}
function consulta(valores) {
  const texto = new URLSearchParams(valores).toString();
  return texto ? "?" + texto : "";
}
function emTexto(dados) {
  const corpo = new URLSearchParams();
  for (const [nome, valor] of dados) {
    if (typeof valor === "string") corpo.append(nome, valor);
  }
  return corpo;
}
function fonteHttp(rota) {
  return {
    id: rota,
    // ordem ausente: vale a gravada. ordem vazia: esta leitura pede a ordem da tela.
    lista: (filtro, pagina, aba = "", ordem) => pedir(
      Lista,
      rota + (aba ? "lista/" + encodeURIComponent(aba) + "/" : "") + consulta({ ...filtro, pagina: String(pagina), ...ordem !== void 0 ? { ordem } : {} })
    ),
    gravarArranjo(aba, arranjo) {
      const corpo = new URLSearchParams();
      if ("restaurar" in arranjo) {
        corpo.set("restaurar", "1");
      } else {
        if (arranjo.ordem) corpo.set("ordem", arranjo.ordem);
        for (const id of arranjo.colunas) corpo.append("colunas[]", id);
        for (const id of arranjo.escondidas) corpo.append("escondidas[]", id);
        for (const [id, px] of Object.entries(arranjo.larguras ?? {})) corpo.append(`larguras[${id}]`, String(px));
        if (arranjo.congelada) corpo.set("congelada", arranjo.congelada);
      }
      return pedir(GravacaoDoArranjo, rota + (aba ? "lista/" + encodeURIComponent(aba) + "/" : ""), corpo);
    },
    formulario: (chave) => pedir(Formulario, rota + "form/" + consulta(chave ? { acaoId: chave } : {})),
    gravar(chave, dados) {
      const corpo = emTexto(dados);
      if (chave) corpo.set("acaoId", chave);
      return pedir(Gravacao, rota + "form/", corpo);
    },
    opcoes: async (campo, valor) => (await pedir(Opcoes, rota + "form/opcoes/" + consulta({ campo, valor }))).opcoes,
    consultar: (nome, dados, esquema) => pedir(esquema, rota + "consulta/" + encodeURIComponent(nome) + "/" + consulta(dados)),
    conferir: (nome, dados) => pedir(Conferencia, rota + "consulta/" + encodeURIComponent(nome) + "/" + consulta(dados)),
    calcular(campo, valores, chave) {
      const corpo = new URLSearchParams({ ...valores, campo });
      if (chave) corpo.set("acaoId", chave);
      return pedir(Calculo, rota + "form/calcular/", corpo);
    },
    comando(nome, chave, dados = {}, chaves = []) {
      const corpo = new URLSearchParams({ ...dados, chave });
      for (const marcada of chaves) corpo.append("chaves[]", marcada);
      return pedir(Gravacao, rota + "comando/" + encodeURIComponent(nome) + "/", corpo);
    }
  };
}

// src/desktop/tela/Lupa.tsx
var React2 = __toESM(require_react(), 1);
var import_react_dom = __toESM(require_react_dom(), 1);
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
function Lupa({ nome, rotulo, valor, texto, rota, fonte: fontePronta, somenteLeitura, aoMudar }) {
  const [chave, setChave] = React2.useState(valor);
  const [titulo, setTitulo] = React2.useState(texto);
  const [aberta, setAberta] = React2.useState(false);
  const pelaRede = React2.useMemo(() => rota ? fonteHttp(rota) : null, [rota]);
  const fonte = fontePronta ?? pelaRede;
  const [Lista2, setLista] = React2.useState(null);
  React2.useEffect(() => {
    if (!aberta || Lista2) return;
    void import("./telas-TelaDeLista-Z5P4FF53.js").then((mod) => setLista(() => mod.TelaDeLista));
  }, [aberta, Lista2]);
  function escolher(registro) {
    const textoEscolhido = registro.titulo || registro.chave;
    setChave(registro.chave);
    setTitulo(textoEscolhido);
    setAberta(false);
    aoMudar?.(registro.chave);
  }
  function esvaziar() {
    setChave("");
    setTitulo("");
    aoMudar?.("");
  }
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { "data-fx-lupa": "", className: "tw:flex tw:min-w-0 tw:items-center tw:gap-1", children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      "input",
      {
        "data-fx-busca-titulo": "",
        readOnly: true,
        value: titulo,
        "aria-label": rotulo,
        className: CONTROLE + " tw:min-w-0 tw:flex-1 tw:data-readonly:bg-readonly",
        "data-readonly": ""
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("input", { "data-fx-busca-chave": "", type: "hidden", name: nome, value: chave, readOnly: true }),
    !somenteLeitura && /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
        Botao,
        {
          type: "button",
          variante: "discreto",
          "aria-label": "Escolher " + rotulo,
          disabled: !rota,
          motivo: "Não há lista para escolher.",
          onClick: () => setAberta(true),
          children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Icone, { nome: "lupa" })
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { type: "button", variante: "discreto", disabled: !chave, motivo: "Nenhum registro escolhido.", onClick: esvaziar, children: "Limpar" })
    ] }),
    fonte && aberta && (0, import_react_dom.createPortal)(
      // Fora do formulário e da janela de edição: os dois cortam o que nasce dentro deles.
      // A faixa do shell fica em 9999; a paleta, em 200000.
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "tw:fixed tw:inset-0 tw:z-[100000]", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Janela, { aberta: true, titulo: rotulo, largura: 880, alta: true, aoFechar: () => setAberta(false), children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "tw:-m-3 tw:h-[calc(100%+1.5rem)] tw:min-h-0", children: Lista2 ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Lista2, { fonte, tomarFoco: true, escolha: escolher }) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("p", { role: "status", className: "tw:p-3 tw:text-muted", children: "Carregando…" }) }) }) }),
      document.body
    )
  ] });
}

// src/desktop/tela/TelaLivre.tsx
var React3 = __toESM(require_react(), 1);
var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
var SEM_DESENHO = "Esta tela ainda não tem desenho no desktop novo.";
var FALHA_DE_CARGA = "Não foi possível carregar a tela. Atualize a página (F5) e abra de novo.";
var carregadas = /* @__PURE__ */ new Map();
function Falha({ texto }) {
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("div", { "data-fx-react": "", className: "tw:h-full tw:bg-paper tw:p-3", children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Aviso, { tom: "erro", children: texto }) });
}
var Barreira = class extends React3.Component {
  constructor() {
    super(...arguments);
    this.state = { falhou: false };
  }
  static getDerivedStateFromError() {
    return { falhou: true };
  }
  render() {
    return this.state.falhou ? /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Falha, { texto: FALHA_DE_CARGA }) : this.props.children;
  }
};
function TelaLivre({ rota, fonte, hospede, telas = TELAS_LIVRES }) {
  const carga = telas[rota];
  if (!carga) return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Falha, { texto: SEM_DESENHO });
  let Desenho = carregadas.get(carga);
  if (!Desenho) {
    Desenho = React3.lazy(carga);
    carregadas.set(carga, Desenho);
  }
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Barreira, { children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
    React3.Suspense,
    {
      fallback: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("p", { role: "status", className: "tw:p-3 tw:text-muted", children: "Carregando…" }),
      children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Desenho, { fonte, hospede })
    }
  ) });
}

// src/desktop/tela/JanelaDoComando.tsx
var React4 = __toESM(require_react(), 1);

// src/desktop/tela/ControleDoCampo.tsx
var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
var MASCARA_DO_TIPO = {
  cep: "cep",
  cnpj: "cnpj",
  cpf: "cpf",
  telefone: "telefone",
  dataHora: "dataHora",
  tempo: "tempo",
  inteiro: "inteiro"
};
var LISTA_LONGA = 30;
function ControleDoCampo({ campo, opcoes = campo.opcoes ?? [], exigir = true, placeholder, aoMudar, aoSair }) {
  const obrigatorio = exigir && campo.obrigatorio;
  if (campo.tipo === "busca") {
    return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
      Lupa,
      {
        nome: campo.id,
        rotulo: campo.rotulo,
        valor: campo.valor,
        texto: campo.texto ?? "",
        rota: campo.busca?.rota ?? "",
        somenteLeitura: campo.somenteLeitura,
        aoMudar
      }
    );
  }
  if (campo.tipo === "escolha") {
    const Lista2 = campo.dependeDe || opcoes.length > LISTA_LONGA ? Procura : Escolha;
    return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
      Lista2,
      {
        opcoes,
        defaultValue: campo.valor,
        required: obrigatorio,
        readOnly: campo.somenteLeitura,
        placeholder,
        aoMudar
      }
    );
  }
  if (campo.tipo === "data") {
    return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
      Data,
      {
        valor: campo.valor,
        required: obrigatorio,
        readOnly: campo.somenteLeitura,
        aoMudar,
        aoSair
      }
    );
  }
  if (campo.tipo === "area") {
    return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
      AreaDeTexto,
      {
        defaultValue: campo.valor,
        required: obrigatorio,
        readOnly: campo.somenteLeitura,
        maxLength: campo.maximo,
        className: campo.maiusculas ? "tw:uppercase" : void 0,
        onValueChange: (valor) => aoMudar(valor)
      }
    );
  }
  return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
    Entrada,
    {
      defaultValue: campo.valor,
      numero: campo.tipo === "numero" || campo.tipo === "valor",
      mascara: MASCARA_DO_TIPO[campo.tipo],
      formato: campo.tipo === "valor" ? mascaraDeValor(campo.casas ?? 2) : void 0,
      placeholder: placeholder ?? (campo.tipo === "valor" ? "0," + "0".repeat(campo.casas ?? 2) : void 0),
      required: obrigatorio,
      readOnly: campo.somenteLeitura,
      maxLength: campo.maximo,
      className: campo.maiusculas ? "tw:uppercase" : void 0,
      onValueChange: (valor) => aoMudar(valor),
      onBlur: aoSair && ((evento) => aoSair(evento.currentTarget.value))
    }
  );
}

// src/desktop/tela/JanelaDoComando.tsx
var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);
function Cancelar() {
  const janela = useJanela();
  return /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Botao, { onClick: janela.pedirFechamento, children: "Cancelar" });
}
function JanelaDoComando({ fonte, chave, chaves, aba, comando, aoFechar, aoConcluir }) {
  const idDoFormulario = React4.useId();
  const [erros, setErros] = React4.useState({});
  const [geral, setGeral] = React4.useState("");
  const [pergunta, setPergunta] = React4.useState("");
  const [enviando, setEnviando] = React4.useState(false);
  const enviado = React4.useRef({});
  async function enviar(dados) {
    if (!comando || !fonte.comando || enviando) return;
    setEnviando(true);
    setGeral("");
    try {
      const resultado = await fonte.comando(comando.nome, chave, aba ? { ...dados, aba } : dados, chaves);
      if (resultado.ok) {
        if (resultado.arquivo) {
          const abriu = window.open(resultado.arquivo.rota, "_blank");
          if (!abriu) {
            setGeral("O navegador bloqueou o arquivo. Permita a abertura e peça de novo.");
            setEnviando(false);
            return;
          }
        }
        aoConcluir(resultado.chave);
        return;
      }
      enviado.current = dados;
      setErros(resultado.erros ?? {});
      setGeral(resultado.geral ?? "");
      setPergunta(resultado.confirmar ?? "");
    } catch (erro) {
      setGeral(mensagemDe(erro));
    }
    setEnviando(false);
  }
  React4.useEffect(() => {
    setErros({});
    setGeral("");
    setPergunta("");
    setEnviando(false);
    if (comando && !comando.campos?.length) void enviar({});
  }, [comando]);
  function submeter(evento) {
    evento.preventDefault();
    const dados = {};
    for (const [nome, valor] of new FormData(evento.currentTarget)) {
      if (typeof valor === "string") dados[nome] = valor;
    }
    void enviar(dados);
  }
  return /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(
    Janela,
    {
      aberta: comando !== null,
      titulo: comando?.rotulo ?? "",
      aoFechar,
      rodape: /* @__PURE__ */ (0, import_jsx_runtime5.jsxs)(import_jsx_runtime5.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Cancelar, {}),
        pergunta ? /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(
          Botao,
          {
            autoFocus: true,
            variante: "perigo",
            disabled: enviando,
            "aria-busy": enviando || void 0,
            onClick: () => void enviar({ ...enviado.current, confirmado: "S" }),
            children: "Confirmar"
          }
        ) : (
          // Sem campos não há o que continuar: o envio já saiu ao abrir.
          comando?.campos?.length ? /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Botao, { type: "submit", form: idDoFormulario, variante: "primario", disabled: enviando, "aria-busy": enviando || void 0, children: "Continuar" }) : null
        )
      ] }),
      children: /* @__PURE__ */ (0, import_jsx_runtime5.jsxs)("form", { id: idDoFormulario, onSubmit: submeter, className: "tw:flex tw:flex-col tw:gap-3", children: [
        geral && /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Aviso, { tom: "erro", children: geral }),
        pergunta ? /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Aviso, { tom: "atencao", children: pergunta }) : comando?.campos?.map((campo) => /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Campo, { nome: campo.id, rotulo: campo.rotulo, erro: erros[campo.id], children: /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(
          ControleDoCampo,
          {
            campo,
            aoMudar: () => setErros(({ [campo.id]: _corrigido, ...outros }) => outros)
          }
        ) }, campo.id)),
        enviando && !comando?.campos?.length && !pergunta && /* @__PURE__ */ (0, import_jsx_runtime5.jsx)("p", { className: "tw:text-muted", children: "Conferindo…" })
      ] })
    }
  );
}

// src/desktop/tela/JanelaDoFormulario.tsx
var React5 = __toESM(require_react(), 1);
var import_jsx_runtime6 = __toESM(require_jsx_runtime(), 1);
function Cancelar2() {
  const janela = useJanela();
  return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(Botao, { onClick: janela.pedirFechamento, children: "Cancelar" });
}
function JanelaDoFormulario({ fonte, aberta, chave, titulo, largura, aoFechar, aoGravar }) {
  const idDoFormulario = React5.useId();
  const [dados, setDados] = React5.useState(null);
  const [falha, setFalha] = React5.useState("");
  const [erros, setErros] = React5.useState({});
  const [geral, setGeral] = React5.useState("");
  const [gravando, setGravando] = React5.useState(false);
  const [suja, setSuja] = React5.useState(false);
  React5.useEffect(() => {
    if (!aberta) return;
    let vivo = true;
    setDados(null);
    setFalha("");
    setErros({});
    setGeral("");
    setGravando(false);
    setSuja(false);
    fonte.formulario(chave).then(
      (lidos) => vivo && setDados(lidos),
      (erro) => vivo && setFalha(mensagemDe(erro))
    );
    return () => {
      vivo = false;
    };
  }, [fonte, aberta, chave]);
  const formulario = React5.useRef(null);
  React5.useEffect(() => {
    if (!dados) return;
    formulario.current?.querySelector(
      "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly]), [data-slot='select-trigger']:not([data-readonly])"
    )?.focus();
  }, [dados]);
  async function gravar(evento) {
    evento.preventDefault();
    if (!dados || gravando) return;
    setGravando(true);
    setGeral("");
    try {
      const resultado = await fonte.gravar(dados.chave, new FormData(evento.currentTarget));
      if (resultado.ok) {
        aoGravar(resultado.chave);
        return;
      }
      setErros(resultado.erros ?? {});
      setGeral(resultado.geral ?? "");
    } catch (erro) {
      setGeral(mensagemDe(erro));
    }
    setGravando(false);
  }
  function mudou(id) {
    setSuja(true);
    setErros((atuais) => {
      if (!(id in atuais)) return atuais;
      const { [id]: _corrigido, ...outros } = atuais;
      return outros;
    });
  }
  const podeGravar = dados?.gravar.permitido ?? false;
  return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
    Janela,
    {
      aberta,
      titulo,
      largura,
      suja,
      aoFechar,
      rodape: /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(import_jsx_runtime6.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(Cancelar2, {}),
        /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
          Botao,
          {
            type: "submit",
            form: idDoFormulario,
            variante: "primario",
            atalho: ATALHOS.gravar,
            disabled: !dados || gravando || !podeGravar,
            motivo: dados && !podeGravar ? dados.gravar.motivo : void 0,
            "aria-busy": gravando || void 0,
            children: "Gravar"
          }
        )
      ] }),
      children: falha ? /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(Aviso, { tom: "erro", children: falha }) : !dados ? /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("p", { "aria-busy": "true", className: "tw:text-muted", children: "Carregando…" }) : /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)("form", { ref: formulario, id: idDoFormulario, onSubmit: gravar, className: "tw:flex tw:flex-col tw:gap-3", children: [
        geral && /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(Aviso, { tom: "erro", children: geral }),
        /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("div", { className: "tw:grid tw:grid-cols-2 tw:gap-x-3 tw:gap-y-2", children: dados.campos.map(
          (campo) => campo.tipo === "oculto" ? /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("input", { type: "hidden", name: campo.id, defaultValue: campo.valor }, campo.id) : /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
            Campo,
            {
              nome: campo.id,
              rotulo: campo.rotulo,
              erro: erros[campo.id],
              descricao: campo.descricao,
              className: campo.tipo === "texto" || campo.tipo === "area" ? "tw:col-span-2" : void 0,
              children: /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(ControleDoCampo, { campo, aoMudar: () => mudou(campo.id) })
            },
            campo.id
          )
        ) })
      ] })
    }
  );
}

// src/desktop/tela/JanelaLivre.tsx
var React6 = __toESM(require_react(), 1);
var import_jsx_runtime7 = __toESM(require_jsx_runtime(), 1);
var carregadas2 = /* @__PURE__ */ new Map();
function JanelaDeAviso({ titulo, texto, aoFechar }) {
  return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Janela, { aberta: true, titulo, aoFechar, rodape: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Botao, { onClick: aoFechar, children: "Fechar" }), children: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Aviso, { tom: "erro", children: texto }) });
}
var Barreira2 = class extends React6.Component {
  constructor() {
    super(...arguments);
    this.state = { falhou: false };
  }
  static getDerivedStateFromError() {
    return { falhou: true };
  }
  render() {
    return this.state.falhou ? this.props.falha : this.props.children;
  }
};
function JanelaLivre({ rota, fonte, chave, aba, titulo, aoFechar, janelas = JANELAS_LIVRES }) {
  const carga = janelas[rota];
  if (!carga) return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(JanelaDeAviso, { titulo, texto: SEM_DESENHO, aoFechar });
  let Desenho = carregadas2.get(carga);
  if (!Desenho) {
    Desenho = React6.lazy(carga);
    carregadas2.set(carga, Desenho);
  }
  return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Barreira2, { falha: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(JanelaDeAviso, { titulo, texto: FALHA_DE_CARGA, aoFechar }), children: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(
    React6.Suspense,
    {
      fallback: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Janela, { aberta: true, titulo, aoFechar, children: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)("p", { role: "status", className: "tw:text-muted", children: "Carregando…" }) }),
      children: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Desenho, { fonte, chave, aba, aoFechar })
    }
  ) });
}

// src/desktop/tela/TelaDeLista.tsx
var import_jsx_runtime8 = __toESM(require_jsx_runtime(), 1);
function colunaDaGrade(coluna) {
  return {
    id: coluna.id,
    rotulo: coluna.rotulo,
    alinhar: coluna.tipo === "numero" ? "direita" : "esquerda",
    estreita: coluna.estreita
  };
}
function contagem(total) {
  return total === 1 ? "1 registro" : total.toLocaleString("pt-BR") + " registros";
}
function vazioDaLista(pedeFiltro, filtrado, limpar) {
  if (pedeFiltro && !filtrado) {
    return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Vazio, { titulo: "Utilize o filtro", texto: "Preencha um campo do filtro e clique em Filtrar para ver os registros." });
  }
  if (filtrado) {
    return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Vazio, { titulo: "Nenhum registro com este filtro", texto: "Mude o filtro ou limpe para ver todos.", children: /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Botao, { onClick: limpar, children: "Limpar filtro" }) });
  }
  return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Vazio, { titulo: "Nenhum registro", texto: "O primeiro aparece aqui depois de incluído." });
}
function ControleDoFiltro({ campo, valor, fontes }) {
  if (campo.tipo === "busca") {
    const rota = campo.busca?.rota ?? "";
    return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Lupa, { nome: campo.id, rotulo: campo.rotulo, valor, texto: "", rota, fonte: fontes?.[rota] });
  }
  if (campo.tipo === "escolha") return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Escolha, { opcoes: campo.opcoes ?? [], defaultValue: valor });
  if (campo.tipo === "data") return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Intervalo, { nome: campo.id });
  return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Entrada, { defaultValue: valor, numero: campo.tipo === "numero" });
}
function AtalhoDoFiltro({ filtro }) {
  useAtalho(
    ATALHOS.filtro,
    () => filtro.current?.querySelector("input, [data-slot='select-trigger']")?.focus(),
    "Ir para o filtro"
  );
  return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Tecla, { atalho: ATALHOS.filtro });
}
function TelaDeLista(props) {
  if (props.escolha) return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(ListaDaAba, { ...props, aba: "" });
  return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(FaixaDaLista, { ...props });
}
function FaixaDaLista(props) {
  const { fonte } = props;
  const principal = useQuery({
    queryKey: [...GUARDADO.lista(fonte), "", {}, 1, "", 0],
    queryFn: () => fonte.lista({}, 1, "")
  });
  const abas = principal.data?.abas ?? [];
  const [atual, setAtual] = React7.useState("");
  const [abertas, setAbertas] = React7.useState([""]);
  function escolher(id) {
    setAtual(id);
    setAbertas((antes) => antes.includes(id) ? antes : [...antes, id]);
  }
  if (abas.length < 2) return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(ListaDaAba, { ...props, aba: "" });
  return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)("div", { "data-fx-react": "", className: "tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper tw:px-2 tw:pt-2", children: /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
    Abas,
    {
      rotulo: "Listas da tela",
      valor: "aba:" + atual,
      manterMontadas: true,
      aoMudar: (id) => escolher(id.slice(4)),
      abas: abas.map((aba) => ({
        id: "aba:" + aba.id,
        rotulo: aba.rotulo,
        conteudo: abertas.includes(aba.id) ? aba.rota ? /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(TelaMontada, { rota: aba.rota, fontes: props.fontes, hospede: props.hospede, janelas: props.janelas, tomarFoco: aba.id === atual }) : /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(ListaDaAba, { ...props, aba: aba.id, naAba: true, aoEscolherAba: escolher, tomarFoco: aba.id !== "" || props.tomarFoco }) : null
      }))
    }
  ) });
}
function TelaMontada({ rota, fontes, hospede, janelas, tomarFoco }) {
  const pelaRede = React7.useMemo(() => fonteHttp(rota), [rota]);
  const fonte = fontes?.[rota] ?? pelaRede;
  if (TELAS_LIVRES[rota]) return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(TelaLivre, { rota, fonte, hospede });
  return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(TelaDeLista, { fonte, fontes, hospede, janelas, tomarFoco });
}
var versaoDaLista = /* @__PURE__ */ new Map();
function versaoAtual(fonte, aba) {
  return versaoDaLista.get(fonte.id + "\0" + aba) ?? 0;
}
function avancarVersao(fonte, aba) {
  versaoDaLista.set(fonte.id + "\0" + aba, versaoAtual(fonte, aba) + 1);
}
var CHAVE_DA_ORDEM_DA_TELA = "ordem-da-tela";
function chaveDaOrdem(ordem) {
  if (ordem === void 0) return "";
  if (ordem === "") return CHAVE_DA_ORDEM_DA_TELA;
  return ordem;
}
function mesmasLarguras(um, outro) {
  const chaves = Object.keys(um);
  return chaves.length === Object.keys(outro).length && chaves.every((chave) => um[chave] === outro[chave]);
}
function mesmoArranjo(um, outro) {
  return um !== null && um.ordem === outro.ordem && um.colunas.join("\0") === outro.colunas.join("\0") && um.escondidas.join("\0") === outro.escondidas.join("\0") && mesmasLarguras(um.larguras, outro.larguras) && um.congelada === outro.congelada;
}
function enderecoDaExportacao(fonte, aba, tipo, filtro, ordem) {
  const valores = { ...filtro };
  if (ordem !== void 0) valores.ordem = ordem;
  const consulta2 = new URLSearchParams(valores).toString();
  const caminho = fonte.id + (aba ? "lista/" + encodeURIComponent(aba) + "/" : "") + tipo + "/";
  return consulta2 ? caminho + "?" + consulta2 : caminho;
}
async function textoDaFalha(resposta) {
  const tipo = resposta.headers.get("content-type") ?? "";
  if (tipo.includes("json")) {
    const dados = await resposta.json().catch(() => null);
    if (typeof dados === "object" && dados !== null && "erro" in dados && typeof dados.erro === "string") return dados.erro;
  }
  const texto = await resposta.text().catch(() => "");
  return texto.trim() || "O servidor respondeu " + resposta.status + ".";
}
function nomeDoArquivo(resposta, reserva) {
  const disposicao = resposta.headers.get("content-disposition") ?? "";
  const estrela = /filename\*=UTF-8''([^;]+)/i.exec(disposicao);
  if (estrela?.[1]) return decodeURIComponent(estrela[1]);
  const simples = /filename="([^"]+)"/.exec(disposicao);
  return simples?.[1] || reserva;
}
function baixar(blob, nome) {
  const url = URL.createObjectURL(blob);
  const ancora = document.createElement("a");
  ancora.href = url;
  ancora.download = nome;
  ancora.click();
  URL.revokeObjectURL(url);
}
function ListaDaAba({ fonte, aba = "", naAba = false, selo, tomarFoco = true, hospede, janelas, fontes, escolha, aoEscolherAba }) {
  const raiz = React7.useRef(null);
  const { lugar, aoFocar, aoDesfocar } = useEscopoDaTela(raiz);
  const formularioDoFiltro = React7.useRef(null);
  const grade = React7.useRef(null);
  const focoAoChegar = React7.useRef(tomarFoco ? "filtro" : null);
  const [filtro, setFiltro] = React7.useState({});
  const [pagina, setPagina] = React7.useState(1);
  const [ordemPedida, setOrdemPedida] = React7.useState(void 0);
  const [versao, setVersao] = React7.useState(() => versaoAtual(fonte, aba));
  const [arranjo, setArranjo] = React7.useState(null);
  const [erroDoArranjo, setErroDoArranjo] = React7.useState("");
  const filaDoArranjo = React7.useRef(Promise.resolve());
  const mexeu = React7.useRef(false);
  const geracao = React7.useRef(0);
  const [limpezas, setLimpezas] = React7.useState(0);
  const [janela, setJanela] = React7.useState(null);
  const [aberta, setAberta] = React7.useState(false);
  const [marcadas, setMarcadas] = React7.useState(/* @__PURE__ */ new Set());
  const [comandoAberto, setComandoAberto] = React7.useState(null);
  const [errosDaExportacao, setErrosDaExportacao] = React7.useState({});
  const guardado = useQueryClient();
  React7.useEffect(() => setMarcadas(/* @__PURE__ */ new Set()), [filtro, pagina, ordemPedida, arranjo?.ordem]);
  function marcar(chaves, marcar2) {
    setMarcadas((antes) => {
      const depois = new Set(antes);
      for (const chave of chaves) {
        if (marcar2) depois.add(chave);
        else depois.delete(chave);
      }
      return depois;
    });
  }
  const consulta2 = useQuery({
    queryKey: [...GUARDADO.lista(fonte), aba, filtro, pagina, chaveDaOrdem(ordemPedida), versao],
    queryFn: () => fonte.lista(filtro, pagina, aba, ordemPedida),
    // Enquanto a página nova não chega, a anterior continua na tela.
    placeholderData: keepPreviousData
  });
  const lista = consulta2.data ?? null;
  if (lista && !mexeu.current) {
    const proximo = arranjoInicial(lista);
    if (!mesmoArranjo(arranjo, proximo)) setArranjo(proximo);
  }
  const vigente = arranjo ?? (lista ? arranjoInicial(lista) : null);
  const ordemEmUso = mexeu.current ? vigente?.ordem ?? "" : ordemPedida ?? (vigente?.ordem || lista?.ordem || "");
  const carregando = consulta2.isFetching;
  const falha = consulta2.error ? mensagemDe(consulta2.error) : "";
  const atualizar = () => void consulta2.refetch();
  const [retomadas, setRetomadas] = React7.useState(0);
  React7.useEffect(() => {
    if (carregando || !lista) return;
    const destino = focoAoChegar.current;
    focoAoChegar.current = null;
    if (destino === "grade" && lista.linhas.length > 0) grade.current?.focar();
    else if (destino) formularioDoFiltro.current?.querySelector("input, [data-slot='select-trigger']")?.focus();
  }, [carregando, lista, retomadas]);
  React7.useEffect(
    () => hospede?.aoRetomar(() => {
      focoAoChegar.current = "grade";
      setRetomadas((quantas) => quantas + 1);
    }),
    [hospede]
  );
  function aplicarFiltro(raiz2) {
    if (!raiz2) return;
    const valores = {};
    for (const campo of raiz2.querySelectorAll("input, select, textarea")) {
      if (!(campo instanceof HTMLInputElement || campo instanceof HTMLSelectElement || campo instanceof HTMLTextAreaElement)) continue;
      if (!campo.name || campo.disabled) continue;
      if (campo instanceof HTMLInputElement && (!campo.checked && (campo.type === "checkbox" || campo.type === "radio"))) continue;
      if (campo instanceof HTMLInputElement && (campo.type === "submit" || campo.type === "button" || campo.type === "file")) continue;
      const valor = campo.value.trim();
      if (valor !== "") valores[campo.name] = valor;
    }
    focoAoChegar.current = "grade";
    if (pagina === 1 && JSON.stringify(valores) === JSON.stringify(filtro)) atualizar();
    setFiltro(valores);
    setPagina(1);
  }
  function limpar() {
    focoAoChegar.current = "filtro";
    setFiltro({});
    setPagina(1);
    setLimpezas((quantas) => quantas + 1);
  }
  function abrir(chave) {
    if (!lista || escolha) return;
    const titulo = chave ? lista.janela.editar + " " + chave : lista.janela.incluir;
    if (lista.edicao === "ficha" && hospede) {
      const nome = lista.linhas.find((linha) => (linha.abre ?? linha.chave) === chave)?.titulo;
      hospede.abrirFicha(chave, nome || titulo, fonte.id);
      return;
    }
    setJanela({ chave, titulo });
    setAberta(true);
  }
  function exportar(tipo) {
    if (!lista) return;
    if (lista.pedeFiltro && Object.keys(filtro).length === 0) return;
    const janela2 = tipo === "pdf" ? window.open("", "_blank") : null;
    if (tipo === "pdf" && !janela2) {
      setErrosDaExportacao((antes) => ({ ...antes, pdf: "O navegador bloqueou a abertura do PDF." }));
      return;
    }
    setErrosDaExportacao((antes) => ({ ...antes, [tipo]: void 0 }));
    const ordem = ordemPedida !== void 0 ? ordemPedida : ordemEmUso || void 0;
    return fetch(enderecoDaExportacao(fonte, aba, tipo, filtro, ordem), { credentials: "same-origin" }).then(async (resposta) => {
      if (!resposta.ok) throw new Error(await textoDaFalha(resposta));
      const blob = await resposta.blob();
      if (tipo === "pdf" && janela2) {
        const url = URL.createObjectURL(blob);
        janela2.location.href = url;
        window.setTimeout(() => URL.revokeObjectURL(url), 6e4);
        return;
      }
      baixar(blob, nomeDoArquivo(resposta, lista.titulo + "." + tipo));
    }).catch((erro) => {
      janela2?.close();
      setErrosDaExportacao((antes) => ({ ...antes, [tipo]: mensagemDe(erro) }));
    });
  }
  function lembrar(corpo) {
    guardado.setQueriesData({ queryKey: [...GUARDADO.lista(fonte), aba] }, (atual) => {
      if (!atual) return atual;
      if ("restaurar" in corpo) {
        const copia = { ...atual };
        delete copia.arranjo;
        delete copia.ordem;
        return copia;
      }
      return {
        ...atual,
        ordem: corpo.ordem || void 0,
        arranjo: {
          colunas: corpo.colunas,
          escondidas: corpo.escondidas,
          ...corpo.ordem ? { ordem: corpo.ordem } : {},
          ...Object.keys(corpo.larguras).length > 0 ? { larguras: corpo.larguras } : {},
          ...corpo.congelada ? { congelada: corpo.congelada } : {}
        }
      };
    });
  }
  function gravar(corpo, buscarDeNovo = false) {
    const pedido = fonte.gravarArranjo;
    const execucao = filaDoArranjo.current.then(async () => {
      if (!pedido) {
        if (buscarDeNovo) avancarVersao(fonte, aba);
        return true;
      }
      try {
        const resposta = await pedido(aba, corpo);
        if (!resposta.ok) {
          setErroDoArranjo(resposta.geral ?? "Não foi possível gravar o arranjo.");
          return false;
        }
        setErroDoArranjo("");
        lembrar(corpo);
        if (buscarDeNovo) avancarVersao(fonte, aba);
        return true;
      } catch (erro) {
        setErroDoArranjo(mensagemDe(erro));
        return false;
      }
    });
    filaDoArranjo.current = execucao.then(
      () => void 0,
      () => void 0
    );
    return execucao;
  }
  function aplicar(proximo) {
    if (!proximo) return;
    mexeu.current = true;
    geracao.current += 1;
    setArranjo(proximo);
    void gravar(proximo);
  }
  function ordenar(id) {
    if (!vigente || !lista?.colunas.some((coluna) => coluna.id === id && coluna.ordenavel)) return;
    const proximo = { ...vigente, ordem: alternarOrdem(ordemEmUso, id) };
    mexeu.current = true;
    geracao.current += 1;
    setArranjo(proximo);
    setOrdemPedida(proximo.ordem);
    setPagina(1);
    focoAoChegar.current = "grade";
    void gravar(proximo, true);
  }
  async function restaurar() {
    if (!lista) return;
    const esta = ++geracao.current;
    mexeu.current = true;
    setArranjo({ ordem: "", colunas: lista.colunas.map((coluna) => coluna.id), escondidas: [], larguras: {}, congelada: "" });
    focoAoChegar.current = "grade";
    const ok = await gravar({ restaurar: true }, true);
    if (!ok || geracao.current !== esta) return;
    setOrdemPedida(void 0);
    setPagina(1);
    setVersao(versaoAtual(fonte, aba));
  }
  const definicoes = React7.useMemo(
    () => (lista?.colunas ?? []).map((coluna, indice) => ({
      id: coluna.id,
      accessorFn: (linha) => linha.celulas[indice] ?? ""
    })),
    [lista]
  );
  const visibilidade = React7.useMemo(() => {
    const mapa = {};
    for (const id of vigente?.colunas ?? []) mapa[id] = !vigente?.escondidas.includes(id);
    return mapa;
  }, [vigente]);
  const ordenacao = React7.useMemo(
    () => ordemEmUso ? [{ id: ordemEmUso.replace(/^-/, ""), desc: ordemEmUso.startsWith("-") }] : [],
    [ordemEmUso]
  );
  const dimensionamento = React7.useMemo(() => vigente?.larguras ?? {}, [vigente]);
  const tabela = useReactTable({
    data: lista?.linhas ?? [],
    columns: definicoes,
    state: { columnOrder: vigente?.colunas ?? [], columnVisibility: visibilidade, sorting: ordenacao, columnSizing: dimensionamento },
    manualSorting: true,
    getCoreRowModel: getCoreRowModel()
  });
  if (!lista || !vigente) {
    return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)("div", { "data-fx-react": "", "aria-busy": carregando, className: "tw:flex tw:h-full tw:flex-col tw:gap-2 tw:bg-paper tw:p-3", children: falha ? /* @__PURE__ */ (0, import_jsx_runtime8.jsxs)(import_jsx_runtime8.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Aviso, { tom: "erro", children: falha }),
      /* @__PURE__ */ (0, import_jsx_runtime8.jsx)("div", { children: consulta2.error instanceof SessaoTerminada ? /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Botao, { variante: "primario", onClick: () => window.location.assign("/login"), children: "Entrar de novo" }) : /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Botao, { onClick: atualizar, children: "Tentar de novo" }) })
    ] }) : /* @__PURE__ */ (0, import_jsx_runtime8.jsx)("p", { className: "tw:text-muted", children: "Carregando…" }) });
  }
  const filtrado = Object.keys(filtro).length > 0;
  const folhas = tabela.getVisibleLeafColumns();
  const idsVisiveis = folhas.map((folha) => folha.id);
  const rolando = idsVisiveis.filter((id) => id !== vigente.congelada);
  const ordemVisual = idsVisiveis.includes(vigente.congelada) ? [vigente.congelada, ...rolando] : idsVisiveis;
  const porFolha = new Map(folhas.map((folha) => [folha.id, folha]));
  const folhasVisuais = ordemVisual.flatMap((id) => {
    const folha = porFolha.get(id);
    return folha ? [folha] : [];
  });
  const colunasDoPainel = vigente.colunas.flatMap((id) => {
    const coluna = lista.colunas.find((item) => item.id === id);
    return coluna ? [{ id, rotulo: coluna.rotulo, visivel: !vigente.escondidas.includes(id) }] : [];
  });
  const colunasDaGrade = folhasVisuais.flatMap((folha) => {
    const coluna = lista.colunas.find((item) => item.id === folha.id);
    if (!coluna) return [];
    const indice = rolando.indexOf(folha.id);
    const sentido = ordenacao.find((item) => item.id === folha.id);
    const acoes = {
      ordenavel: coluna.ordenavel === true,
      ordenada: sentido ? sentido.desc ? "desc" : "asc" : void 0,
      aoOrdenar: () => ordenar(folha.id),
      podeEsconder: idsVisiveis.length > 1,
      aoEsconder: () => aplicar(esconderColuna(vigente, folha.id)),
      colunas: colunasDoPainel,
      aoAlternar: (id, visivel) => aplicar(visivel ? mostrarColuna(vigente, id) : esconderColuna(vigente, id)),
      podeMoverEsquerda: indice > 0,
      podeMoverDireita: indice >= 0 && indice < rolando.length - 1,
      aoMover: (direcao) => aplicar(moverColuna(vigente, folha.id, direcao)),
      aoCongelar: () => aplicar(congelarColuna(vigente, folha.id)),
      aoDescongelar: () => aplicar(descongelarColuna(vigente)),
      aoRestaurar: () => void restaurar(),
      aoAjustarLargura: (pixels) => aplicar(pixels === null ? larguraDaTela(vigente, folha.id) : definirLargura(vigente, folha.id, pixels))
    };
    return [{ ...colunaDaGrade(coluna), total: coluna.total, largura: vigente.larguras[folha.id], congelada: folha.id === vigente.congelada, acoes }];
  });
  const linhasDaGrade = tabela.getRowModel().rows.map((row) => ({
    chave: row.original.chave,
    celulas: folhasVisuais.map((folha) => String(row.getValue(folha.id) ?? ""))
  }));
  const comandos = lista.comandos ?? [];
  const marca = comandos.some((comando) => comando.onde === "selecao");
  const marcadasAVista = lista.linhas.filter((linha) => marcadas.has(linha.chave)).map((linha) => linha.chave);
  return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(LugarDosAtalhosProvider, { value: lugar, children: /* @__PURE__ */ (0, import_jsx_runtime8.jsxs)(
    "div",
    {
      ref: raiz,
      "data-fx-react": "",
      "data-fx-tela-de-lista": "",
      "aria-label": lista.titulo,
      role: "region",
      onFocus: aoFocar,
      onBlur: aoDesfocar,
      className: "tw:relative tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:gap-2 tw:bg-paper " + (naAba ? "tw:pb-1" : "tw:p-3"),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime8.jsxs)(Barra, { ladoDireito: selo && /* @__PURE__ */ (0, import_jsx_runtime8.jsx)("span", { className: "tw:rounded-sm tw:bg-accent-soft tw:px-1.5 tw:text-cromado-rotulo tw:text-accent", children: selo }), children: [
          !escolha && /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
            Botao,
            {
              variante: "primario",
              atalho: ATALHOS.incluir,
              disabled: !lista.incluir.permitido,
              motivo: lista.incluir.motivo,
              onClick: () => abrir(""),
              children: "Incluir"
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Botao, { atalho: ATALHOS.atualizar, onClick: atualizar, children: "Atualizar" }),
          !escolha && /* @__PURE__ */ (0, import_jsx_runtime8.jsxs)(import_jsx_runtime8.Fragment, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
              Botao,
              {
                atalho: ATALHOS.csv,
                pendingAnnouncement: "Exportando",
                disabled: lista.pedeFiltro && !filtrado,
                motivo: lista.pedeFiltro && !filtrado ? "Preencha um campo do filtro e filtre para exportar." : void 0,
                onClick: () => exportar("csv"),
                children: "CSV"
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
              Botao,
              {
                atalho: ATALHOS.pdf,
                pendingAnnouncement: "Exportando",
                disabled: lista.pedeFiltro && !filtrado,
                motivo: lista.pedeFiltro && !filtrado ? "Preencha um campo do filtro e filtre para exportar." : void 0,
                onClick: () => exportar("pdf"),
                children: "PDF"
              }
            )
          ] }),
          !escolha && comandos.map((comando) => {
            const naSelecao = comando.onde === "selecao";
            const semLinha = naSelecao && marcadasAVista.length === 0;
            return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
              Botao,
              {
                variante: comando.perigo ? "perigo" : "padrao",
                disabled: !comando.permitido.permitido || semLinha,
                motivo: !comando.permitido.permitido ? comando.permitido.motivo : "Marque as linhas na grade (Espaço).",
                onClick: () => {
                  if (comando.aba !== void 0 && aoEscolherAba) {
                    aoEscolherAba(comando.aba);
                    return;
                  }
                  setComandoAberto(comando);
                },
                children: comando.rotulo + (naSelecao && marcadasAVista.length > 0 ? " (" + marcadasAVista.length + ")" : "")
              },
              comando.nome
            );
          })
        ] }),
        lista.filtros.length > 0 && /* @__PURE__ */ (0, import_jsx_runtime8.jsxs)(
          "div",
          {
            ref: formularioDoFiltro,
            role: "form",
            "aria-label": "Filtro",
            onKeyDown: (evento) => {
              if (evento.key !== "Enter") return;
              evento.preventDefault();
              evento.stopPropagation();
              aplicarFiltro(formularioDoFiltro.current);
            },
            className: "tw:flex tw:shrink-0 tw:flex-wrap tw:items-end tw:gap-x-3 tw:gap-y-2 tw:rounded-lg tw:border tw:border-line tw:bg-header tw:px-2.5 tw:py-2",
            children: [
              lista.filtros.map((campo) => /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Campo, { nome: campo.id, rotulo: campo.rotulo, className: campo.tipo === "data" ? "tw:w-auto" : campo.tipo === "busca" ? "tw:w-80" : "tw:w-52", children: /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(ControleDoFiltro, { campo, valor: filtro[campo.id] ?? "", fontes }) }, campo.id)),
              /* @__PURE__ */ (0, import_jsx_runtime8.jsxs)("div", { className: "tw:ml-auto tw:flex tw:items-center tw:gap-1.5", children: [
                /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(AtalhoDoFiltro, { filtro: formularioDoFiltro }),
                /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Botao, { type: "button", onClick: () => aplicarFiltro(formularioDoFiltro.current), children: "Filtrar" }),
                /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Botao, { type: "button", onClick: limpar, disabled: !filtrado, motivo: "Nenhum filtro aplicado.", children: "Limpar" })
              ] })
            ]
          },
          limpezas
        ),
        falha && /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Aviso, { tom: "erro", children: falha }),
        erroDoArranjo && /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Aviso, { tom: "erro", children: erroDoArranjo }),
        errosDaExportacao.csv && /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Aviso, { tom: "erro", children: "CSV: " + errosDaExportacao.csv }),
        errosDaExportacao.pdf && /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(Aviso, { tom: "erro", children: "PDF: " + errosDaExportacao.pdf }),
        /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
          Grade,
          {
            controle: grade,
            rotulo: lista.titulo,
            colunas: colunasDaGrade,
            linhas: linhasDaGrade,
            total: lista.total,
            primeira: (lista.pagina - 1) * lista.porPagina,
            ocupada: carregando,
            aoAbrir: (linha) => {
              if (escolha) {
                const original = lista.linhas.find((lida) => lida.chave === linha.chave);
                escolha({ chave: linha.chave, titulo: original?.titulo || linha.chave });
                return;
              }
              abrir(lista.linhas.find((lida) => lida.chave === linha.chave)?.abre ?? linha.chave);
            },
            marcadas: marca ? marcadas : void 0,
            aoMarcar: marca ? marcar : void 0,
            aoSoltar: (id, indice) => aplicar(soltarColuna(vigente, id, indice)),
            vazio: vazioDaLista(lista.pedeFiltro, filtrado, limpar)
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime8.jsxs)("div", { className: "tw:flex tw:min-h-(--fx-campo) tw:shrink-0 tw:items-center tw:justify-between tw:gap-3", children: [
          /* @__PURE__ */ (0, import_jsx_runtime8.jsx)("span", { role: "status", className: "tw:tabular-nums tw:text-muted", children: contagem(lista.total) }),
          lista.total > lista.porPagina && /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
            Paginacao,
            {
              total: lista.total,
              porPagina: lista.porPagina,
              pagina,
              aoMudar: setPagina
            }
          )
        ] }),
        !escolha && /* @__PURE__ */ (0, import_jsx_runtime8.jsxs)(import_jsx_runtime8.Fragment, { children: [
          /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
            JanelaDoComando,
            {
              fonte,
              chave: "",
              chaves: comandoAberto?.onde === "selecao" ? marcadasAVista : void 0,
              aba,
              comando: comandoAberto,
              aoFechar: () => setComandoAberto(null),
              aoConcluir: () => {
                setComandoAberto(null);
                setMarcadas(/* @__PURE__ */ new Set());
                focoAoChegar.current = "grade";
                void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
              }
            }
          ),
          lista.edicao === "livre" ? (
            // A janela livre monta a própria Janela, então só entra na página enquanto está aberta.
            aberta && janela && /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
              JanelaLivre,
              {
                rota: fonte.id,
                fonte,
                chave: janela.chave,
                aba,
                titulo: janela.titulo,
                aoFechar: () => setAberta(false),
                janelas
              }
            )
          ) : /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
            JanelaDoFormulario,
            {
              fonte,
              aberta,
              chave: janela?.chave ?? "",
              titulo: janela?.titulo ?? "",
              largura: lista.janela.largura,
              aoFechar: () => setAberta(false),
              aoGravar: () => {
                setAberta(false);
                atualizar();
              }
            }
          )
        ] })
      ]
    }
  ) });
}

export {
  SessaoTerminada,
  fonteHttp,
  TelaLivre,
  JanelaDoComando,
  TelaDeLista,
  ControleDoCampo
};
