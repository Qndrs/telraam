/* Only loaded on the Telraam settings page. */
(function () {
    'use strict';

    document.querySelectorAll('.qndrs-telraam-admin__example').forEach(function (item) {
        const button = item.querySelector('button');
        const code = item.querySelector('code');
        const status = item.querySelector('[role="status"]');
        const label = button.textContent;
        let reset;

        button.hidden = false;
        button.addEventListener('click', async function () {
            window.clearTimeout(reset);
            button.textContent = label;
            status.textContent = '';

            try {
                await navigator.clipboard.writeText(code.textContent);
                button.textContent = button.dataset.copied;
                status.classList.add('screen-reader-text');
                status.textContent = button.dataset.copied;
            } catch (error) {
                // Insecure contexts or a denied clipboard permission.
                const range = document.createRange();
                range.selectNodeContents(code);
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
                status.classList.remove('screen-reader-text');
                status.textContent = button.dataset.manual;
            }

            reset = window.setTimeout(function () {
                button.textContent = label;
                status.textContent = '';
            }, 3500);
        });
    });
}());
