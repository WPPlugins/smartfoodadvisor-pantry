/* SmartFoodAdvisor Pantry Check. Counts live only in this recipe card's DOM. */
(function () {
    'use strict';

    const selector = '.smartfoodadvisor-pantry';
    const attached = new WeakSet();
    let serial = 0;

    // Keep quantities as exact fractions. A range, an ambiguous thousands
    // separator or a descriptive amount must never be treated as an exact count.
    const fractions = {
        '¼': [1, 4], '½': [1, 2], '¾': [3, 4], '⅐': [1, 7], '⅑': [1, 9],
        '⅒': [1, 10], '⅓': [1, 3], '⅔': [2, 3], '⅕': [1, 5], '⅖': [2, 5],
        '⅗': [3, 5], '⅘': [4, 5], '⅙': [1, 6], '⅚': [5, 6], '⅛': [1, 8],
        '⅜': [3, 8], '⅝': [5, 8], '⅞': [7, 8]
    };

    function quantity(value) {
        const s = String(value).trim().replace(/\s+/g, ' ').replace(/⁄/g, '/');
        let m = /^(\d{1,7})?\s*([¼½¾⅐-⅞])$/.exec(s);
        if (m && fractions[m[2]]) {
            const [numerator, denominator] = fractions[m[2]];
            return [Number(m[1] || 0) * denominator + numerator, denominator];
        }
        m = /^(?:(\d{1,7}) )?(\d{1,6}) *\/ *(\d{1,6})$/.exec(s);
        if (m) {
            const denominator = Number(m[3]);
            if (!denominator || (m[1] && Number(m[2]) >= denominator)) {
                return null;
            }
            return [Number(m[1] || 0) * denominator + Number(m[2]), denominator];
        }
        m = /^(\d{0,7})(?:[,.](\d{1,6}))?$/.exec(s);
        if (!m || !s || (/^[1-9]\d{0,2}$/.test(m[1]) && (m[2] || '').length === 3)) {
            return null;
        }
        return [Number(m[1] + (m[2] || '')), Math.pow(10, (m[2] || '').length)];
    }

    function difference(need, available, decimal) {
        const a = need[0] * available[1];
        const b = available[0] * need[1];
        if (!Number.isSafeInteger(a) || !Number.isSafeInteger(b)) {
            return null;
        }
        if (a <= b) {
            return '';
        }
        let numerator = a - b;
        let denominator = need[1] * available[1];
        let x = numerator;
        let y = denominator;
        while (y) {
            [x, y] = [y, x % y];
        }
        numerator /= x;
        denominator /= x;
        const whole = Math.floor(numerator / denominator);
        let rest = numerator % denominator;
        if (!rest) {
            return String(whole);
        }
        // Display a terminating decimal or an exact mixed fraction. Never
        // round a small shortfall down to zero.
        let digits = '';
        while (rest && digits.length < 6) {
            rest *= 10;
            digits += Math.floor(rest / denominator);
            rest %= denominator;
        }
        if (!rest) {
            return whole + decimal + digits;
        }
        return (whole ? whole + ' ' : '') + (numerator % denominator) + '/' + denominator;
    }

    function el(tag, name, text) {
        const node = document.createElement(tag);
        node.className = 'sfa-pantry-' + name;
        if (text) {
            node.textContent = text;
        }
        return node;
    }

    function action(name, text) {
        const control = el('button', name, text);
        control.type = 'button';
        return control;
    }

    function present(words) {
        return words.filter(Boolean).join(' ');
    }

    function readData(root) {
        try {
            const recipe = JSON.parse(root.dataset.recipe);
            const labels = JSON.parse(root.dataset.labels);
            if (!recipe || !labels || !Array.isArray(recipe.ingredients) ||
                    !recipe.ingredients.length || recipe.ingredients.length > 50) {
                return null;
            }
            let count = 0;
            for (const group of recipe.ingredients) {
                if (!group || !Array.isArray(group.ingredients) ||
                    !group.ingredients.length || (count += group.ingredients.length) > 200 ||
                    group.ingredients.some(item => !item || typeof item.name !== 'string' || !item.name.trim())) {
                    return null;
                }
            }
            const keys = ['title', 'portions', 'hint', 'have', 'enough', 'missing', 'check',
                'invalid', 'list', 'ready', 'copy', 'copied', 'manual', 'reset', 'close'];
            if (keys.some(key => typeof labels[key] !== 'string' || !labels[key].trim())) {
                return null;
            }
            return {recipe, labels, count};
        } catch (error) {
            return null;
        }
    }

    function createCheck(panel, data, close) {
        const {recipe, labels, count} = data;
        const decimal = /^(de|fr|es|it)(-|_|$)/i.test(recipe.language || document.documentElement.lang) ? ',' : '.';
        const content = el('div', 'content');
        const header = el('div', 'header');
        const heading = el('strong', 'title', labels.title);
        const progress = el('span', 'progress');
        header.append(heading, progress);
        content.append(header);
        if (recipe.title) {
            content.append(el('div', 'recipe', recipe.title));
        }
        if (recipe.servings) {
            content.append(el('div', 'servings', present([recipe.servings, labels.portions])));
        }
        content.append(el('div', 'hint', labels.hint));

        const rows = [];
        const output = el('div', 'output');
        const summary = el('strong', 'summary');
        const list = el('ul', 'list');
        const copy = action('copy', labels.copy);
        const feedback = el('div', 'feedback');
        const manual = el('textarea', 'manual');
        const reset = action('reset', labels.reset);
        const finish = action('close', labels.close);
        const actions = el('div', 'actions');
        let revision = 0;
        summary.setAttribute('role', 'status');
        feedback.setAttribute('role', 'status');
        manual.setAttribute('aria-label', labels.manual);
        manual.setAttribute('form', panel.id);
        manual.readOnly = true;
        manual.rows = 4;
        manual.hidden = true;

        function update() {
            revision++;
            const outstanding = rows.filter(row => row.result);
            progress.textContent = (count - outstanding.length) + ' / ' + count;
            summary.textContent = outstanding.length ? labels.list + ' (' + outstanding.length + ')' : labels.ready;
            list.textContent = '';
            outstanding.forEach(row => list.append(el('li', 'item', row.result)));
            list.hidden = copy.hidden = !outstanding.length;
            feedback.textContent = manual.value = '';
            manual.hidden = true;
        }

        function addIngredient(item, section) {
            const row = el('div', 'row');
            const checkLabel = el('label', 'check');
            const checkbox = el('input', 'checkbox');
            const full = present([item.amount, item.unit, item.name]);
            const id = panel.id + '-item-' + rows.length;
            const need = quantity(item.amount);
            const numeric = need && need[0] > 0;
            const prefix = section ? section + ' — ' : '';
            const state = {result: ''};
            const input = numeric ? el('input', 'amount') : null;
            const inputLabel = numeric ? el('label', 'measure') : null;
            const status = el('div', 'state');
            status.id = id + '-result';
            checkbox.type = 'checkbox';
            checkbox.autocomplete = 'off';
            // Keep our controls out of any surrounding publisher form.
            checkbox.setAttribute('form', panel.id);
            checkbox.setAttribute('aria-label', labels.enough + ' — ' + prefix + full);
            checkLabel.append(checkbox, el('span', 'ingredient', full));
            row.append(checkLabel);
            if (input) {
                input.type = 'text';
                input.inputMode = 'decimal';
                input.maxLength = 24;
                input.autocomplete = 'off';
                input.placeholder = '0';
                input.setAttribute('form', panel.id);
                input.setAttribute('aria-label', labels.have + ' — ' + prefix + present([item.name, item.unit]));
                input.setAttribute('aria-describedby', status.id);
                inputLabel.append(el('span', 'have', labels.have), input);
                if (item.unit) {
                    inputLabel.append(el('span', 'unit', item.unit));
                }
                row.append(inputLabel);
                input.addEventListener('keydown', event => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                    }
                });
                input.addEventListener('input', refresh);
            }

            function calculate() {
                const amount = input ? input.value.trim() : '';
                const have = amount ? quantity(amount) : [0, 1];
                const balance = numeric && have ? difference(need, have, decimal) : null;
                const invalid = !checkbox.checked && numeric && balance === null;
                const enough = checkbox.checked || balance === '';
                if (input) {
                    inputLabel.hidden = input.disabled = checkbox.checked;
                    input.setAttribute('aria-invalid', invalid ? 'true' : 'false');
                }
                row.classList.toggle('is-sfa-covered', enough);
                row.classList.toggle('is-sfa-uncertain', !enough && balance === null);
                if (enough) {
                    status.textContent = labels.enough;
                    state.result = '';
                } else if (balance === null) {
                    status.textContent = invalid ? labels.invalid : labels.check;
                    state.result = prefix + full + ' — ' + labels.check;
                } else {
                    const remaining = present([balance, item.unit]);
                    status.textContent = present([labels.missing, remaining]);
                    state.result = prefix + present([remaining, item.name]);
                }
            }

            function refresh() {
                calculate();
                update();
            }

            state.clear = function () {
                checkbox.checked = false;
                if (input) {
                    input.value = '';
                }
                calculate();
            };
            checkbox.addEventListener('change', refresh);
            row.append(status);
            content.append(row);
            rows.push(state);
            state.clear();
        }

        recipe.ingredients.forEach(group => {
            if (group.name) {
                content.append(el('strong', 'group', group.name));
            }
            group.ingredients.forEach(item => addIngredient(item, group.name));
        });

        copy.addEventListener('click', async () => {
            const text = rows.map(row => row.result).filter(Boolean).join('\n');
            const current = revision;
            if (!text) {
                return;
            }
            try {
                await navigator.clipboard.writeText(text);
                if (current === revision) {
                    feedback.textContent = labels.copied;
                    manual.hidden = true;
                }
            } catch (error) {
                // Insecure contexts, denied clipboard access and older browsers.
                if (current === revision && !panel.hidden) {
                    feedback.textContent = labels.manual;
                    manual.value = text;
                    manual.hidden = false;
                    manual.focus();
                    manual.select();
                }
            }
        });
        reset.addEventListener('click', () => {
            rows.forEach(row => row.clear());
            update();
        });
        finish.addEventListener('click', close);
        output.append(summary, list, copy, feedback, manual);
        actions.append(reset, finish);
        content.append(output, actions);
        panel.prepend(content);
        update();
    }

    function attach(root) {
        if (attached.has(root)) {
            return;
        }
        const toggle = root.querySelector('.sfa-pantry-toggle');
        const panel = root.querySelector('.sfa-pantry-panel');
        if (!toggle || !panel) {
            return;
        }
        toggle.hidden = panel.hidden = true;
        // A cloned WPRM card should start fresh, including unique ARIA targets.
        const old = panel.querySelector('.sfa-pantry-content');
        if (old) {
            old.remove();
        }
        const data = readData(root);
        if (!data || toggle.disabled || toggle.getAttribute('aria-disabled') === 'true') {
            return;
        }
        attached.add(root);
        let id;
        do {
            id = 'sfa-pantry-panel-' + (++serial);
        } while (document.getElementById(id));
        panel.id = id;
        toggle.setAttribute('aria-controls', panel.id);
        toggle.setAttribute('aria-expanded', 'false');
        let built = false;
        function close() {
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();
        }
        toggle.addEventListener('click', () => {
            if (!panel.hidden) {
                close();
                return;
            }
            if (!built) {
                createCheck(panel, data, close);
                built = true;
            }
            panel.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
        });
        root.addEventListener('keydown', event => {
            if (!panel.hidden && event.key === 'Escape' && !event.defaultPrevented) {
                event.preventDefault();
                close();
            }
        });
        toggle.hidden = false;
    }

    function start() {
        document.querySelectorAll(selector).forEach(attach);
        if (typeof MutationObserver !== 'undefined') {
            const observer = new MutationObserver(changes => {
                changes.forEach(change => {
                    change.addedNodes.forEach(node => {
                        if (node.nodeType !== 1 || node.closest('.sfa-pantry-content')) {
                            return;
                        }
                        // Some themes assemble the wrapper one child at a time.
                        const root = node.closest(selector);
                        if (root) {
                            attach(root);
                        }
                        node.querySelectorAll(selector).forEach(attach);
                    });
                });
            });
            observer.observe(document.documentElement, {childList: true, subtree: true});
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, {once: true});
    } else {
        start();
    }
}());
