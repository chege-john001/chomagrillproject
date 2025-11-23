<?php
session_start();
include 'db_connect.php';

// Check session
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['table_number'])) {
    header("Location: table_number.php");
    exit;
}

$table_number = $_SESSION['table_number'];

// Handle logout / finish order and release table
if (isset($_POST['finish_order'])) {
    $stmt = $conn->prepare("UPDATE `tables` SET status='available' WHERE table_number=?");
    $stmt->bind_param("i", $table_number);
    $stmt->execute();

    session_destroy();
    header("Location: login.php");
    exit;
}

// Menu items by category
$menu_categories = [
    'Chicken' => [
        'Grilled Full Chicken' => 600, 'Grilled Half Chicken' => 300, 'Grilled Quarter Chicken' => 150,
        'Chicken Wings (6 pcs)' => 350, 'Chicken Drumsticks (4 pcs)' => 400, 'BBQ Chicken Pieces' => 450
    ],
    'Beef' => [
        'Beef Choma 1kg' => 900, 'Beef Choma 1/2kg' => 450, 'Beef Choma 1/4kg' => 200,
        'Beef Ribs (500g)' => 500, 'Beef Skewers (4 pcs)' => 400
    ],
    'Pork' => [
        'Pork Choma 1kg' => 850, 'Pork Choma 1/2kg' => 450, 'Pork Chops (2 pcs)' => 400, 'Pork Ribs (500g)' => 450
    ],
    'Fish' => [
        'Fried Fish' => 400, 'Grilled Tilapia' => 500, 'Grilled Kingfish' => 600, 'Fish Fillet (per plate)' => 450
    ],
    'Vegetables & Sides' => [
        'Sukuma Wiki' => 150, 'French Fries' => 200, 'Chapati' => 100, 'Vegetable Salad' => 250,
        'Ugali' => 120, 'Rice' => 150, 'Kachumbari' => 100
    ],
    'Combos' => [
        'Full Chicken + Ugali + Sukuma' => 850, 'Half Chicken + French Fries' => 450,
        'Beef Choma 1/2kg + Rice + Salad' => 650, 'Pork Choma 1/2kg + Ugali + Veg' => 600,
        'Grilled Fish + Ugali + Kachumbari' => 700
    ]
];

// Flatten menu
$menu_flat = [];
foreach ($menu_categories as $cat => $items) {
    foreach ($items as $item => $price) {
        $menu_flat[$item] = $price;
    }
}

// Handle comment AJAX
$raw_input = file_get_contents('php://input');
if ($raw_input) {
    $data = json_decode($raw_input, true);
    if (isset($data['comment'])) {
        if (!isset($_SESSION['table_number']) || $_SESSION['role'] !== 'customer') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $comment = trim($data['comment']);
        if (!$comment) {
            echo json_encode(['success' => false, 'message' => 'Comment cannot be empty']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO customer_comments (table_number, comment, created_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("is", $table_number, $comment);

        echo $stmt->execute()
            ? json_encode(['success' => true, 'message' => 'Comment submitted successfully'])
            : json_encode(['success' => false, 'message' => 'Failed to save comment']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Choma Grill - Table <?php echo $table_number; ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>
<style>
body {
    background: linear-gradient(135deg,#2C1810,#4E342E,#FFD700);
    color: #FFF8DC;
    font-family: Arial, sans-serif;
    padding: 20px;
}
h2, h3 { color: #FFD700; text-align: center; }
.card {
    background-color: rgba(13,27,42,0.95);
    border: 2px solid #FFD700;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
}
.table th, .table td { text-align: center; vertical-align: middle; }
.back-btn { text-align: center; margin-bottom: 20px; }
.back-btn button { color:#fff; background-color:#ff6600; padding:10px 20px; border-radius:8px; border:none; font-weight:bold; cursor:pointer;}
.back-btn button:hover {opacity:0.85;}
.list-group-item { cursor: pointer; z-index:2000; position:relative;}
.category-title { font-weight: bold; background: #FFD700; color: #000; }
#payment_info {
    display:none;
    background:#000;
    color:#FFD700;
    border:2px solid #FFD700;
    padding:15px;
    border-radius:10px;
    font-size:1.2rem;
    margin-top:20px;
    text-align:center;
}
#payment_info canvas { margin-top:10px; border-radius:10px; }
</style>
</head>
<body>

<div class="back-btn">
    <form method="POST">
        <button type="submit" name="finish_order">🚪 Finish / Logout</button>
    </form>
</div>

<h2>🍽️ Choma Grill - Table <?php echo $table_number; ?></h2>

<div class="card">
<h3>Place Your Order</h3>
<div class="row g-3 justify-content-center mb-2">
<div class="col-md-5 position-relative">
    <input type="text" id="item_input" class="form-control" placeholder="Enter Item Name" autocomplete="off">
    <div id="suggestions" class="list-group position-absolute w-100"></div>
</div>
<div class="col-md-3">
    <input type="number" id="qty_input" class="form-control" placeholder="Qty" min="1" value="1">
</div>
<div class="col-md-4 text-center">
    <button id="add_cart" class="btn btn-warning w-100">Add to Cart</button>
</div>
</div>

<h4>🛒 Your Cart</h4>
<table class="table table-bordered table-hover text-light" id="cart_table">
<thead class="table-dark">
<tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th><th>Action</th></tr>
</thead>
<tbody></tbody>
<tfoot>
<tr><th colspan="3">Total</th><th id="cart_total">0</th><th></th></tr>
</tfoot>
</table>

<div class="text-center">
<button id="submit_cart" class="btn btn-success" style="display:none;">Submit All Orders</button>
</div>
</div>

<div class="card">
<h3>📋 Your Orders</h3>
<table class="table table-bordered table-hover text-light" id="orders_table">
<thead class="table-dark">
<tr>
<th>ID</th><th>Item</th><th>Qty</th><th>Price</th><th>Waiter</th><th>Status</th><th>Time</th>
</tr>
</thead>
<tbody></tbody>
</table>

<!-- PAYMENT SECTION -->
<div id="payment_info">
    <h4>💳 Payment Instructions</h4>
    <p>To complete payment, please send money to:</p>
    <p style="font-size:1.5rem; font-weight:bold;">📱 M-Pesa Number: <span id="mpesa_number">0790338035</span></p>
    <p>Or scan the QR below:</p>
    <canvas id="mpesa_qr" width="200" height="200"></canvas>
    <p>Thank you for dining with us!</p>
</div>
</div>

<div class="card">
<h3>📢 Submit a Comment</h3>
<div class="row g-3">
<div class="col-md-9">
    <input type="text" id="report_message" class="form-control" placeholder="Write your comment...">
</div>
<div class="col-md-3">
    <button id="submit_report" class="btn btn-danger w-100">Submit</button>
</div>
</div>
<p id="report_status"></p>
</div>

<script>
let menu_flat = <?php echo json_encode($menu_flat); ?>;
let menu_categories = <?php echo json_encode($menu_categories); ?>;
let cart = {};

// Render cart
function render_cart() {
    let tbody = document.querySelector('#cart_table tbody');
    tbody.innerHTML = '';
    let total = 0;
    for(let item in cart){
        let price = menu_flat[item];
        let qty = cart[item];
        let row_total = price*qty;
        total += row_total;
        let tr = document.createElement('tr');
        tr.innerHTML = `<td>${item}</td><td>${qty}</td><td>${price}</td><td>${row_total}</td>
                        <td><button class="btn btn-danger btn-sm remove_item" data-item="${item}">Remove</button></td>`;
        tbody.appendChild(tr);
    }
    document.getElementById('cart_total').innerText = total;
    document.getElementById('submit_cart').style.display = Object.keys(cart).length?'inline-block':'none';
}

// Autocomplete
const itemInput = document.getElementById('item_input');
const suggestions = document.getElementById('suggestions');
itemInput.addEventListener('input', ()=>{
    let val = itemInput.value.toLowerCase();
    suggestions.innerHTML='';
    if(!val) return;
    for(let cat in menu_categories){
        let matches = Object.keys(menu_categories[cat]).filter(item=>item.toLowerCase().includes(val));
        if(matches.length){
            let catDiv = document.createElement('div');
            catDiv.classList.add('list-group-item','category-title');
            catDiv.innerText = cat;
            suggestions.appendChild(catDiv);
            matches.forEach(item=>{
                let div = document.createElement('div');
                div.classList.add('list-group-item','list-group-item-action');
                div.innerText = `${item} - KES ${menu_categories[cat][item]}`;
                div.onclick = ()=>{itemInput.value=item; suggestions.innerHTML='';};
                suggestions.appendChild(div);
            });
        }
    }
});

// Add to cart
document.getElementById('add_cart').onclick = ()=>{
    let item = itemInput.value.trim();
    let qty = parseInt(document.getElementById('qty_input').value);
    if(!menu_flat[item]) return alert('Item not in menu');
    cart[item] = (cart[item]||0)+qty;
    render_cart();
    itemInput.value=''; document.getElementById('qty_input').value=1;
};

// Remove item
document.addEventListener('click', e=>{
    if(e.target.classList.contains('remove_item')){
        delete cart[e.target.dataset.item];
        render_cart();
    }
});

// Submit cart
document.getElementById('submit_cart').onclick = ()=>{
    if(Object.keys(cart).length===0) return alert('Cart empty');
    fetch('customer_order_submit.php',{
        method:'POST',
        body: JSON.stringify(cart)
    })
    .then(res=>res.json())
    .then(data=>{
        if(!data.success) return alert(data.message);
        cart={};
        render_cart();
        load_orders();

        // Generate QR code dynamically
        let total = 0;
        data.orders.forEach(o=>total+=parseFloat(o.price));
        let mpesaNumber=document.getElementById('mpesa_number').innerText;
        QRCode.toCanvas(document.getElementById('mpesa_qr'), `C2B|${mpesaNumber}|${total}|Choma Grill Order`, function (error) {
            if(error) console.error(error);
        });

        // Show payment info
        document.getElementById('payment_info').style.display='block';
    });
};

// Load orders
function load_orders(){
    fetch('fetch_orders.php')
    .then(res=>res.json())
    .then(data=>{
        let tbody=document.querySelector('#orders_table tbody');
        tbody.innerHTML='';
        if(!data.length) return;
        data.forEach(o=>{
            tbody.innerHTML+=`<tr>
                <td>${o.order_id}</td>
                <td>${o.items}</td>
                <td>${o.quantity}</td>
                <td>${o.price}</td>
                <td>${o.staff_name}</td>
                <td>${o.status}</td>
                <td>${o.order_time}</td>
            </tr>`;
        });
    });
}
setInterval(load_orders,3000);
load_orders();

// Submit comment
document.getElementById('submit_report').onclick = ()=>{
    let msg = document.getElementById('report_message').value.trim();
    if(!msg) return alert('Enter a message');
    fetch('customer_order.php',{
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({comment:msg})
    })
    .then(res=>res.json())
    .then(data=>{
        document.getElementById('report_status').innerText=data.success?'✔ '+data.message:'❌ '+data.message;
        document.getElementById('report_message').value='';
    });
};
</script>
</body>
</html>


