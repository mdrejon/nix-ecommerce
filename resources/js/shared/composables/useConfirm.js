import Swal from 'sweetalert2';
import { translate } from '@shared/plugins/i18n';

export function useConfirm() {
    async function confirm({
        title = null,
        text = null,
        confirmText = null,
        cancelText = null,
        danger = true,
    } = {}) {
        const result = await Swal.fire({
            title: title ?? translate('Are you sure?'),
            text: text ?? translate('This action cannot be undone.'),
            icon: danger ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonText: confirmText ?? translate('Confirm'),
            cancelButtonText: cancelText ?? translate('Cancel'),
            confirmButtonColor: danger ? '#dc3545' : '#04a9f5',
            reverseButtons: true,
        });

        return Boolean(result.isConfirmed);
    }

    return { confirm };
}
