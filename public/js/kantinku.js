const menus = new Map(window.menuData.map(m => [Number(m.id), m]));
const cart = new Map();
let category = 'all';

const money = n => 'Rp ' + Number(n).toLocaleString('id-ID');

function filter(){
    const search = document.getElementById('search').value.toLowerCase().trim();
    let visible = 0;

    document.querySelectorAll('.menu-card').forEach(card => {
        card.hidden = !(
            (category === 'all' || card.dataset.category === category)
            && card.dataset.name.includes(search)
        );
        if (!card.hidden) visible++;
    });

    document.getElementById('emptySearch').hidden = visible > 0;
}

document.getElementById('search').oninput = filter;

document.querySelectorAll('.category').forEach(button => {
    button.onclick = () => {
        document.querySelectorAll('.category').forEach(b => b.classList.remove('active'));
        button.classList.add('active');
        category = button.dataset.category;
        filter();
    };
});

function change(id, amount){
    const menu = menus.get(id);
    if (!menu) return;

    const qty = (cart.get(id) || 0) + amount;

    if(qty > Number(menu.stock)){
        alert('Jumlah melebihi stok tersedia.');
        return;
    }

    if(qty <= 0) cart.delete(id);
    else cart.set(id, qty);

    render();
}

document.querySelectorAll('.add').forEach(button => {
    button.onclick = () => change(Number(button.dataset.id), 1);
});

function render(){
    const container = document.getElementById('cartItems');
    container.replaceChildren();

    let total = 0;
    let count = 0;

    if(!cart.size){
        container.innerHTML = '<div class="empty">Keranjang masih kosong</div>';
    }

    cart.forEach((qty,id) => {
        const menu = menus.get(id);
        const subtotal = Number(menu.price) * qty;

        total += subtotal;
        count += qty;

        const item = document.createElement('div');
        item.className = 'cart-item';

        const name = document.createElement('strong');
        name.textContent = menu.name;

        const row = document.createElement('div');
        row.className = 'cart-row';

        const controls = document.createElement('div');
        controls.className = 'qty';

        const minus = document.createElement('button');
        minus.textContent = '-';
        minus.onclick = () => change(id,-1);

        const number = document.createElement('span');
        number.textContent = qty;

        const plus = document.createElement('button');
        plus.textContent = '+';
        plus.disabled = qty >= Number(menu.stock);
        plus.onclick = () => change(id,1);

        const price = document.createElement('strong');
        price.textContent = money(subtotal);

        controls.append(minus,number,plus);
        row.append(controls,price);
        item.append(name,row);
        container.append(item);
    });

    document.getElementById('count').textContent = count;
    document.getElementById('total').textContent = money(total);
    document.getElementById('checkout').disabled = count === 0;
}

document.getElementById('checkout').onclick = () => {
    alert('Keranjang siap. Checkout akan diaktifkan pada tahap berikutnya.');
};

render();
