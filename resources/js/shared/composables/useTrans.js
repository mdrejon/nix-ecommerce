import { translate } from '@shared/plugins/i18n';

export function useTrans() {
    return {
        t: translate,
    };
}
