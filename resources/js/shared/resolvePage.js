export function makeResolver({ pages, modulePages, layoutFor }) {
    return async (name) => {
        let loader;
        let inner = name;

        if (name.includes('::')) {
            const [mod, path] = name.split('::');
            inner = path;
            loader = modulePages[`../../../modules/${mod}/resources/js/Pages/${path}.vue`];
        } else if (name.startsWith('Modules/')) {
            const parts = name.slice('Modules/'.length).split('/');
            const mod = parts.shift();
            const path = parts.join('/');
            inner = path;
            loader = modulePages[`../../../modules/${mod}/resources/js/Pages/${path}.vue`];
        } else {
            loader = pages[`./Pages/${name}.vue`];
        }

        if (!loader) {
            throw new Error(`Inertia page not found: ${name}`);
        }

        const modResult = await loader();
        const page = modResult.default || modResult;

        if (page.layout === undefined && typeof layoutFor === 'function') {
            page.layout = layoutFor(inner);
        }

        return page;
    };
}
