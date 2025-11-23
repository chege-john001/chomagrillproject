<?php
session_start();
include 'db_connect.php';

// Only chief/kitchen
if(!isset($_SESSION['username']) || $_SESSION['role']!=='kitchen'){
    header("Location: login.php");
    exit;
}

// Handle AJAX updates (status changes)
if(isset($_POST['ajax_order_id'], $_POST['ajax_action'])){
    $order_id = intval($_POST['ajax_order_id']);
    $action = $_POST['ajax_action'];
    $valid_status = ['Pending','In Progress','Ready','Delivered'];

    if(in_array($action, $valid_status)){
        $stmt = $conn->prepare("UPDATE orders SET status=? WHERE order_id=?");
        $stmt->bind_param("si",$action,$order_id);
        $stmt->execute();
        echo json_encode(['success'=>true,'new_status'=>$action]);
        exit;
    }
}

// Fetch orders for AJAX polling
if(isset($_GET['fetch_orders'])){
    $orders = ['new'=>[], 'ready'=>[], 'delivered'=>[]];

    // New Orders = Pending/In Progress
    $stmt1 = $conn->prepare("
        SELECT order_id, table_number, items, quantity, staff_name, order_time, status 
        FROM orders 
        WHERE status IN ('Pending','In Progress') 
        ORDER BY order_time DESC
    ");
    $stmt1->execute(); $res1=$stmt1->get_result();
    while($o=$res1->fetch_assoc()) $orders['new'][]=$o;

    // Ready Orders
    $stmt2 = $conn->prepare("
        SELECT order_id, table_number, items, quantity, staff_name, order_time, status 
        FROM orders 
        WHERE status='Ready' 
        ORDER BY order_time ASC
    ");
    $stmt2->execute(); $res2=$stmt2->get_result();
    while($o=$res2->fetch_assoc()) $orders['ready'][]=$o;

    // Delivered Orders
    $stmt3 = $conn->prepare("
        SELECT order_id, table_number, items, quantity, staff_name, order_time, status 
        FROM orders 
        WHERE status='Delivered' 
        ORDER BY order_time ASC
    ");
    $stmt3->execute(); $res3=$stmt3->get_result();
    while($o=$res3->fetch_assoc()) $orders['delivered'][]=$o;

    echo json_encode($orders);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kitchen Dashboard - Choma Grill</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body { background:#4E342E; color:#FFD700; font-family:Arial,sans-serif; padding:20px; }
.card { background-color: rgba(13,27,42,0.95); border-radius:20px; padding:20px; margin-bottom:20px; }
h2,h3,h4 { color:#FFD700; }
.table th { background-color:#1e90ff; color:#fff; text-align:center; }
.table td { background-color:#fff; color:#000; text-align:center; vertical-align:middle; }
.status-badge { padding:5px 12px; border-radius:12px; font-weight:bold; font-size:0.9rem; }
.status-Pending { background-color:#ff9800; color:#000; }
.status-In-Progress { background-color:#03a9f4; color:#fff; }
.status-Ready { background-color:#4caf50; color:#fff; }
.status-Delivered { background-color:#6c757d; color:#fff; }
.btn-status { margin:2px; font-weight:bold; border:none; border-radius:5px; padding:5px 10px; color:#fff; cursor:pointer; }
.btn-status-start { background-color:#28a745; }
.btn-status-ready { background-color:#dc3545; }
.logout-btn { margin-bottom:20px; float:right; }
.divider { border-top: 2px dashed #FFD700; margin:20px 0; }
.new-order-highlight { animation: highlight-new 2s ease-in-out 2 forwards; }
@keyframes highlight-new { 0% { background-color: #fff3cd; } 50% { background-color: #ffeeba; } 100% { background-color: #fff3cd; } }
</style>
</head>
<body>

<form method="POST" action="logout.php">
    <button type="submit" class="btn btn-danger logout-btn">Logout</button>
</form>

<div class="card">
<h2>Kitchen Dashboard</h2>

<h3>New Orders</h3>
<div id="new-orders-section"></div>

<div class="divider"></div>

<h3>Ready Orders</h3>
<div id="ready-orders-section"></div>

<div class="divider"></div>

<h3>Delivered Orders</h3>
<div id="delivered-orders-section"></div>
</div>

<script>
let previousNewIds = new Set();

function renderOrders(data){
    const newSection = document.getElementById('new-orders-section');
    const readySection = document.getElementById('ready-orders-section');
    const deliveredSection = document.getElementById('delivered-orders-section');

    newSection.innerHTML=''; readySection.innerHTML=''; deliveredSection.innerHTML='';

    function renderTable(ordersArray, showAction=true){
        let tables={};
        ordersArray.forEach(o=>{
            if(!tables[o.table_number]) tables[o.table_number]=[];
            tables[o.table_number].push(o);
        });
        let htmlAll='';
        for(let table in tables){
            let html=`<h4>Table ${table}</h4><div class="table-responsive"><table class="table table-bordered table-hover"><thead><tr>
            <th>Order ID</th><th>Item</th><th>Qty</th><th>Waiter</th><th>Status</th>`;
            if(showAction) html+='<th>Action</th>';
            html+='</tr></thead><tbody>';
            tables[table].forEach(o=>{
                let cls=o.status.replace(' ','-');
                let highlightClass='';
                if(!previousNewIds.has(o.order_id)) highlightClass='new-order-highlight';
                html+=`<tr id="order-${o.order_id}" class="${highlightClass}">
                    <td>${o.order_id}</td>
                    <td>${o.items}</td>
                    <td>${o.quantity}</td>
                    <td>${o.staff_name ?? '-'}</td>
                    <td><span class="status-badge status-${cls}">${o.status}</span></td>`;
                if(showAction){
                    let next='';
                    if(o.status==='Pending') next='In Progress';
                    else if(o.status==='In Progress') next='Ready';
                    if(next){
                        let btnClass=(next==='Ready')?'btn-status-ready':'btn-status-start';
                        html+=`<td><button class="btn-status ${btnClass}" onclick="updateStatus(${o.order_id},'${next}',this)">${next}</button></td>`;
                    } else {
                        html+=`<td><span class="status-badge status-Ready">✔ Ready</span></td>`;
                    }
                }
                html+='</tr>';
                previousNewIds.add(o.order_id);
            });
            html+='</tbody></table></div>';
            htmlAll+=html;
        }
        return htmlAll;
    }

    newSection.innerHTML = renderTable(data.new,true);
    readySection.innerHTML = renderTable(data.ready,false);
    deliveredSection.innerHTML = renderTable(data.delivered,false);
}

function updateStatus(orderId,nextStatus,btn){
    fetch('kitchen_dashboard.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`ajax_order_id=${orderId}&ajax_action=${encodeURIComponent(nextStatus)}`
    }).then(res=>res.json()).then(data=>{
        if(data.success) startPolling('kitchen_dashboard.php?fetch_orders=1', renderOrders, 5000);
        else alert('Update failed');
    });
}

// Reusable polling function
function startPolling(fetchUrl, renderCallback, interval){
    async function poll(){
        const res = await fetch(fetchUrl);
        const data = await res.json();
        renderCallback(data);
    }
    poll(); // initial fetch
    setInterval(poll,interval);
}

// Start polling for real-time updates
startPolling('kitchen_dashboard.php?fetch_orders=1', renderOrders, 5000);
</script>

</body>
</html>






