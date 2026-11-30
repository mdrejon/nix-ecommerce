import Swal from 'sweetalert2';

const toastMixin = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    },
});

export function useToast() {
    const fire = (icon, title) => {
        if (!title) {
            return;
        }
        return toastMixin.fire({ icon, title: String(title) });
    };

    return {
        success: (msg) => fire('success', msg),
        error: (msg) => fire('error', msg),
        info: (msg) => fire('info', msg),
        warning: (msg) => fire('warning', msg),
    };
}
