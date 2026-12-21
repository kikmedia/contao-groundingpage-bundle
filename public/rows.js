(() => {
    'use strict';

    if (window.groundingPageRows) {
        return;
    }

    window.groundingPageRows = true;

    const rowsOf = (list) => Array.from(list.querySelectorAll('[data-gp-row]'));

    const fieldsOf = (row) => Array.from(row.querySelectorAll('[data-gp-key]'));

    const field = (row, key) => row.querySelector(`[data-gp-key="${key}"]`);

    const changed = (element) => element.dispatchEvent(new Event('change', { bubbles: true }));

    const renumber = (list) => {
        rowsOf(list).forEach((row, index) => {
            fieldsOf(row).forEach((element) => {
                element.name = `${list.dataset.gpName}[${index}][${element.dataset.gpKey}]`;
                element.id = `${list.id}_${index}_${element.dataset.gpKey}`;
            });

            row.querySelectorAll('[data-gp-for]').forEach((label) => {
                label.htmlFor = `${list.id}_${index}_${label.dataset.gpFor}`;
            });
        });
    };

    const copyOf = (row) => {
        const copy = row.cloneNode(true);
        const values = fieldsOf(row).map((element) => element.value);

        fieldsOf(copy).forEach((element, index) => {
            element.value = values[index];
        });

        copy.querySelectorAll('[data-original-title]').forEach((element) => {
            element.title = element.dataset.originalTitle;
            element.removeAttribute('data-original-title');
            element.removeAttribute('aria-describedby');
        });

        return copy;
    };

    const clear = (row) => {
        fieldsOf(row).forEach((element) => {
            if ('hidden' === element.type) {
                element.remove();
            } else {
                element.value = '';
            }
        });
    };

    const commands = {
        add(list) {
            const last = rowsOf(list).pop();
            const row = copyOf(last);

            clear(row);
            last.after(row);

            return field(row, 'label');
        },
        copy(list, row) {
            const copy = copyOf(row);

            const anchor = field(copy, 'anchor');

            if (anchor) {
                anchor.value = '';
            }

            row.after(copy);

            return field(copy, 'label');
        },
        delete(list, row) {
            const rows = rowsOf(list);

            if (1 === rows.length) {
                clear(row);

                return field(row, 'label');
            }

            const index = rows.indexOf(row);

            row.remove();

            return field(rows[index + 1] ?? rows[index - 1], 'label');
        },
        up(list, row, button) {
            const rows = rowsOf(list);
            const previous = rows[rows.indexOf(row) - 1];

            previous?.before(row);

            return button;
        },
        down(list, row, button) {
            const rows = rowsOf(list);
            const next = rows[rows.indexOf(row) + 1];

            next?.after(row);

            return button;
        },
    };

    const pick = (link) => {
        const input = field(link.closest('[data-gp-row]'), 'value');

        window.Backend.openModalSelector({
            id: 'tl_listing',
            title: link.dataset.gpTitle,
            url: `${link.href}&value=${encodeURIComponent(input.value)}`,
            callback: (table, value) => {
                input.value = value.join(',');
                changed(input);
            },
        });
    };

    document.addEventListener('click', (event) => {
        const list = event.target.closest?.('[data-gp-rows]');

        if (!list) {
            return;
        }

        const link = event.target.closest('[data-gp-picker]');

        if (link) {
            event.preventDefault();
            pick(link);

            return;
        }

        const button = event.target.closest('[data-gp-command]');

        if (!button) {
            return;
        }

        event.preventDefault();

        const focus = commands[button.dataset.gpCommand](list, button.closest('[data-gp-row]'), button);

        renumber(list);
        focus.focus();
        changed(list);
    });
})();
