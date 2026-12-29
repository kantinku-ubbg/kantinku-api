(() => {

    const config = window.guestCheckoutConfig;
    const dialog = document.getElementById('guestCheckout');
    const form = document.getElementById('guestOrderForm');
    const checkout = document.getElementById('checkout');
    const submit = document.getElementById('submitOrder');
    const message = document.getElementById('checkoutMessage');
    const type = document.getElementById('orderType');
    const table = document.getElementById('tableId');
    const tableGroup = document.getElementById('tableSelectGroup');

    let submitting = false;
    let saved = false;
    let checkoutKey = null;

    function updateType() {

        if (!table) return;

        const dineIn = type.value === 'dine_in';

        tableGroup.hidden = !dineIn;
        table.required = dineIn;
        table.disabled = !dineIn;
    }

    type.addEventListener('change', updateType);

    updateType();

    checkout.onclick = () => {

        if (!cart.size) return;

        if ([...cart.values()].some(qty => qty > 20)) {
            alert('Maksimal 20 porsi setiap menu.');
            return;
        }

        document.getElementById('checkoutTotal').textContent =
            document.getElementById('total').textContent;

        dialog.showModal();
    };

    document.getElementById('closeCheckout').onclick = () => {
        if (!submitting) dialog.close();
    };

    dialog.addEventListener('cancel', e => {
        if (submitting) e.preventDefault();
    });

    dialog.addEventListener('close', () => {
        if (saved) location.reload();
    });

    form.addEventListener('submit', async event => {

        event.preventDefault();

        if (submitting || saved || !cart.size) return;

        if (!checkoutKey) {
            checkoutKey = Array.from(
                crypto.getRandomValues(new Uint8Array(16)),
                b => b.toString(16).padStart(2, '0')
            ).join('');
        }

        const payload = {
            customer_name: document.getElementById('customerName').value.trim(),
            order_type: type.value,
            note: document.getElementById('orderNote').value,
            checkout_key: checkoutKey,
            items: Array.from(cart, ([id, quantity]) => ({
                menu_id: id,
                quantity: quantity
            }))
        };

        if (!config.fixedTable && type.value === 'dine_in') {

            if (!table.value) return;

            payload.dining_table_id = Number(table.value);
        }

        submitting = true;
        submit.disabled = true;
        submit.textContent = 'Memproses...';
        message.textContent = '';

        try {

            const response = await fetch(config.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': config.csrf
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();

            if (!response.ok) {

                const detail = result.errors
                    ? Object.values(result.errors).flat().join(' ')
                    : result.message;

                if (response.status === 422) {
                    checkoutKey = null;
                }

                throw new Error(detail || 'Pesanan gagal.');
            }

            saved = true;

            cart.clear();
            render();

            message.style.color = '#15803d';
            message.textContent =
                'Pesanan berhasil! Kode: ' + result.order_code +
                ' | Rp ' + Number(result.total_price)
                    .toLocaleString('id-ID');

            form.querySelectorAll('input,select,textarea')
                .forEach(el => el.disabled = true);

            submit.textContent = 'Pesanan Berhasil';

        } catch(error) {

            message.style.color = '#b91c1c';
            message.textContent = error.message;

            submit.textContent = 'Konfirmasi Pesanan';

        } finally {

            submitting = false;
            submit.disabled = saved;
        }
    });
})();