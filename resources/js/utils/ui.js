import $ from 'jquery';
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap';
import 'datatables.net-bs5';
import 'datatables.net-bs5/css/dataTables.bootstrap5.min.css';
import 'datatables.net-buttons-bs5';
import 'datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css';
import '../../css/blinkit.css';
import { handleAuthFailure } from './http.js';

window.$ = window.jQuery = $;
$.ajaxSetup({ headers: { Accept: 'application/json' } });
$(document).ajaxError((event, xhr) => handleAuthFailure(xhr.status));
$.fn.dataTable.ext.errMode = (settings, note, message) => {
    const container = settings.nTable.closest('.table-responsive');
    if (container && !container.querySelector('.table-error')) {
        const alert = document.createElement('p');
        alert.className = 'alert alert-warning table-error';
        alert.setAttribute('role', 'alert');
        alert.textContent = 'Unable to load this table. Refresh the page to try again.';
        container.prepend(alert);
    }
};

