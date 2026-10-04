import $ from "jquery";

const tables = new WeakMap();

export function mountPageTable(page, element, options) {
    if (!element || tables.has(page)) return null;
    // DataTables delays its automatic-width resize handler. A route can unmount
    // before that handler is registered, leaving it bound to a removed table.
    const table = $(element).DataTable({ autoWidth: false, ...options });
    tables.set(page, { element, table });
    return $(element);
}

export function reloadPageTable(page) {
    const entry = tables.get(page);
    if (entry && $.fn.DataTable.isDataTable(entry.element))
        entry.table.ajax.reload();
}

export function unmountPageTable(page) {
    const entry = tables.get(page);
    if (!entry) return;
    tables.delete(page);
    $(entry.element).off(".blinkitTable");
    entry.table.settings()[0]?.jqXHR?.abort();
    if ($.fn.DataTable.isDataTable(entry.element)) entry.table.destroy();
}
