import Swal from 'sweetalert2';
const notify = (icon, title) => Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 4000 });
export default { notif_success: text => notify('success', text), notif_info: text => notify('info', text), notif_error: text => notify('error', text) };
