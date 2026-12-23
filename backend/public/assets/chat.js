// The chat window. The server holds the transcript; every action returns the
// whole state, which is drawn again. Text is only ever set as text, never HTML.
(() => {
    const { urls, opening } = window.chat;
    let state = window.chat.state;
    let busy = false;

    const $ = (id) => document.getElementById(id);

    function el(tag, props = {}, ...children) {
        const node = document.createElement(tag);
        Object.entries(props).forEach(([key, value]) => {
            if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
            else if (value !== false && value !== null && value !== undefined) node[key] = value;
        });
        node.append(...children.flat(Infinity).filter((child) => child !== null && child !== undefined && child !== false));
        return node;
    }

    function formData(fields, data = new FormData(), prefix = '') {
        Object.entries(fields).forEach(([key, value]) => {
            const name = prefix ? `${prefix}[${key}]` : key;
            if (value instanceof File) data.append(name, value);
            else if (value !== null && typeof value === 'object') formData(value, data, name);
            else if (value !== null && value !== undefined) data.append(name, value);
        });
        return data;
    }

    async function call(url, fields = {}) {
        if (busy) return false;
        busy = true;
        $('fail').hidden = true;
        $('busy').hidden = false;
        document.querySelectorAll('button').forEach((button) => { button.disabled = true; });

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: formData(fields),
            });
            const body = await response.json().catch(() => null);
            if (!response.ok || !body) throw new Error(body?.message || `Request failed (${response.status}).`);
            state = body;
            return true;
        } catch (error) {
            $('fail').textContent = error.message;
            $('fail').hidden = false;
            return false;
        } finally {
            busy = false;
            $('busy').hidden = true;
            document.querySelectorAll('button').forEach((button) => { button.disabled = false; });
            render();
        }
    }

    function entry(item, isLast) {
        const box = el('div', { className: `msg ${item.role}` });
        box.append(el('small', {}, [item.role === 'flow' ? item.step : item.role, item.at].join(' · ')));
        if (item.text) box.append(el('p', {}, item.text));
        if (item.notice) box.append(el('p', { className: 'notice' }, `${item.notice.title}: ${item.notice.body}`));
        if (item.end_state) box.append(el('span', { className: 'pill' }, item.end_state.replaceAll('_', ' ')));
        if (isLast && item.approvals?.length) box.append(approvals(item.approvals));
        if (isLast && item.picker) {
            box.append(el('div', { className: 'choices' }, item.picker.orders.map((order) => el('button', {
                type: 'button',
                onclick: () => call(urls.pick, { flow: item.picker.flow, order_number: order.order_number }),
            }, order.label))));
        }
        if (item.raw) box.append(el('details', {}, el('summary', {}, 'Raw response'), el('pre', {}, JSON.stringify(item.raw, null, 2))));
        return box;
    }

    // Several pending calls are answered together, once each has a decision.
    function approvals(list) {
        const decisions = {};
        const labels = {};

        return el('div', {}, list.map((approval) => {
            const row = el('div', { className: 'choices' });
            const button = (action, label) => el('button', {
                type: 'button',
                onclick: (event) => {
                    decisions[approval.id] = { action };
                    labels[approval.id] = label;
                    row.querySelectorAll('button').forEach((other) => other.classList.remove('picked'));
                    event.target.classList.add('picked');
                    if (Object.keys(decisions).length === list.length) {
                        call(urls.message, { decisions, label: Object.values(labels).join(', ') });
                    }
                },
            }, label);

            row.append(
                button('approve', approval.approve_label || 'Approve'),
                button('reject', approval.reject_label || 'Reject'),
            );
            return el('div', {}, approval.reason ? el('p', {}, approval.reason) : null, row);
        }));
    }

    // The controls for the open flow step, one kind per node type.
    function panel(session) {
        if (!session || session.end_state) return null;

        const node = session.node || {};
        const choices = node.choices || [];
        const items = node.items || [];
        const advance = (fields, label) => call(urls.advance, { ...fields, label });
        const box = el('div', { className: 'card stack' },
            el('small', {}, `Open step ${session.flow_key.toUpperCase()} · ${session.current_node} (${node.type})`));

        // A form with its fields above a submit button.
        const form = (label, fields, build) => el('form', {
            className: 'stack',
            onsubmit: (event) => {
                event.preventDefault();
                advance(...build(new FormData(event.target)));
            },
        }, fields, el('button', { type: 'submit' }, label));
        const select = (name, options, selected) => el('select', { name, required: true },
            options.map((option) => el('option', { value: option.id, selected: option.id === selected }, option.label)));
        const file = (name) => el('input', { type: 'file', name, accept: 'image/*', multiple: true, required: true });

        if (node.type === 'choice' || (node.type === 'status' && choices.length)) {
            box.append(el('div', { className: 'choices' }, choices.map((choice) => el('button', {
                type: 'button',
                className: node.preselected === choice.id ? 'picked' : '',
                onclick: () => advance({ choice: choice.id }, choice.label),
            }, choice.label))));

            if (node.per_item_label) {
                box.append(el('details', {}, el('summary', {}, node.per_item_label), form(
                    'Continue',
                    items.map((item) => el('label', {}, item.name, select(item.id, choices, node.preselected))),
                    (data) => [{ reasons: Object.fromEntries(items.map((item) => [item.id, data.get(item.id)])) }, node.per_item_label],
                )));
            }
        } else if (node.type === 'status' && node.self_service) {
            box.append(el('button', { type: 'button', onclick: () => advance({}, 'Done') }, 'Done'));
        } else if (node.type === 'form') {
            const fields = node.fields || [];

            box.append(form('Continue', [
                items.map((item) => el('label', { className: 'pick' },
                    el('input', { type: 'checkbox', name: `pick_${item.id}`, disabled: !!item.locked }),
                    el('span', {}, item.locked ? `${item.name} (request open)` : item.name),
                    item.quantity > 1 ? el('input', { type: 'number', name: `qty_${item.id}`, min: 1, max: item.quantity, value: 1 }) : null)),
                fields.map((field) => el('label', {}, field.label,
                    field.type === 'textarea'
                        ? el('textarea', { name: field.name, required: !!field.required })
                        : el('input', { type: field.type === 'checkbox' ? 'checkbox' : 'text', name: field.name, required: !!field.required }))),
            ], (data) => {
                const picked = items
                    .filter((item) => data.has(`pick_${item.id}`))
                    .map((item) => ({ id: item.id, name: item.name, quantity: data.get(`qty_${item.id}`) || 1 }));
                const values = Object.fromEntries(fields.map((field) => [
                    field.name,
                    field.type === 'checkbox' ? (data.has(field.name) ? 1 : 0) : data.get(field.name),
                ]));

                return [
                    { ...values, ...(items.length ? { items: picked.map(({ id, quantity }) => ({ id, quantity })) } : {}) },
                    items.length ? `Selected ${picked.map((p) => `${p.quantity}× ${p.name}`).join(', ')}` : 'Sent the form',
                ];
            }));
        } else if (node.type === 'upload' && node.per_item) {
            box.append(form('Continue', items.map((item) => el('fieldset', {}, el('legend', {}, item.name),
                item.needs === 'photos' ? file(`photos_${item.id}`) : [
                    el('p', {}, node.sealed_question),
                    el('label', { className: 'pick' }, el('input', { type: 'radio', name: `sealed_${item.id}`, value: '1', required: true }), node.sealed_yes),
                    el('label', { className: 'pick' }, el('input', { type: 'radio', name: `sealed_${item.id}`, value: '0' }), node.sealed_no),
                    el('label', {}, node.note_label, el('textarea', { name: `note_${item.id}` })),
                ])), (data) => {
                const photos = {};
                const sealed = {};
                const notes = {};

                items.forEach((item) => {
                    if (item.needs === 'photos') {
                        photos[item.id] = { ...data.getAll(`photos_${item.id}`) };
                        return;
                    }
                    sealed[item.id] = data.get(`sealed_${item.id}`);
                    if (data.get(`note_${item.id}`)) notes[item.id] = data.get(`note_${item.id}`);
                });

                return [{ photos, sealed, notes }, 'Sent item details'];
            }));
        } else if (node.type === 'upload') {
            box.append(form('Upload', file('photos'), (data) => [{ photos: { ...data.getAll('photos') } }, 'Uploaded photos']));
        }

        if (session.can_go_back) {
            box.append(el('button', { type: 'button', className: 'link', onclick: () => advance({ action: 'back' }, 'Back') }, 'Back'));
        }
        if (session.awaiting) {
            box.append(el('button', { type: 'button', className: 'link', onclick: () => call(urls.refresh) },
                `Waiting for ${session.awaiting}: check again`));
        }

        return box;
    }

    function render() {
        $('log').replaceChildren(...state.entries.map((item, index) => {
            // A reply's buttons stay usable while only its own flow step follows it.
            const isLast = state.entries.slice(index + 1).every((later) => later.role === 'flow');
            return entry(item, isLast);
        }));
        const open = panel(state.support);
        $('panel').replaceChildren(...(open ? [open] : []));
        $('limit').textContent = state.limit
            ? `${state.limit.messages_remaining} of ${state.limit.max_messages} messages left`
            : '';
        window.scrollTo(0, document.body.scrollHeight);
    }

    $('composer').addEventListener('submit', async (event) => {
        event.preventDefault();
        const input = $('message');
        const message = input.value.trim();
        if (message && await call(urls.message, { message })) input.value = '';
    });

    render();
    if (state.entries.length === 0) call(urls.message, { message: opening });
})();
