STUDIP.ready(() => {
    document.querySelectorAll('[data-vue-plugin-app]:not(.vueified)').forEach(node => {
        node.classList.add('vueified');

        const appName = node.dataset.vuePluginApp;

        Promise.all([
            STUDIP.Vue.load(),
            import(`./apps/${appName}.js`)
        ]).then(([{createApp}, {default: App}]) => {
            let originalData = {};
            if (App.data !== undefined) {
                originalData = App.data instanceof Function ? App.data() : App.data;
            }

            createApp({
                ...App,
                data() {
                    return {
                        ...originalData,
                        ...JSON.parse(node.dataset.vuePluginAppData ?? '{}'),
                    };
                }
            }).$mount(node);
        })
    });

    document.addEventListener('click', (event) => {
        if (event.target.matches('.studip-dialog .cancel.button')) {
            event.preventDefault();
            STUDIP.Dialog.close();
        }
    }, true);
});
