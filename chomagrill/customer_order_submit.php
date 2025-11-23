<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

// Verify customer session
if(!isset($_SESSION['table_number']) || $_SESSION['role'] !== 'customer'){
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$table_number = $_SESSION['table_number'];
$session_id = session_id(); // unique per customer
$waiters = ['Paul','Mary','Ben','Sara','James','Sharon'];

// Menu with prices
$menu = [
    'Grilled Full Chicken'=>600,'Grilled Half Chicken'=>300,'Grilled Quarter Chicken'=>150,
    'Chicken Wings (6 pcs)'=>350,'Chicken Drumsticks (4 pcs)'=>400,'BBQ Chicken Pieces'=>450,
    'Beef Choma 1kg'=>900,'Beef Choma 1/2kg'=>450,'Beef Choma 1/4kg'=>200,
    'Beef Ribs (500g)'=>500,'Beef Skewers (4 pcs)'=>400,
    'Pork Choma 1kg'=>850,'Pork Choma 1/2kg'=>450,'Pork Chops (2 pcs)'=>400,'Pork Ribs (500g)'=>450,
    'Fried Fish'=>400,'Grilled Tilapia'=>500,'Grilled Kingfish'=>600,'Fish Fillet (per plate)'=>450,
    'Sukuma Wiki'=>150,'French Fries'=>200,'Chapati'=>100,'Vegetable Salad'=>250,'Ugali'=>120,'Rice'=>150,'Kachumbari'=>100
];

$input = json_decode(file_get_contents('php://input'), true);

if(!$input || !is_array($input)){
    echo json_encode(['success'=>false,'message'=>'Invalid data']);
    exit;
}

$orders_added = [];

foreach($input as $item=>$qty){
    $item = trim($item);
    $qty = intval($qty);
    if(!isset($menu[$item]) || $qty < 1) continue;

    $staff = $waiters[array_rand($waiters)];
    $price = $menu[$item] * $qty;

    $stmt = $conn->prepare("
        INSERT INTO orders (table_number, session_id, items, quantity, price, status, staff_name, order_time)
        VALUES (?, ?, ?, ?, ?, 'Pending', ?, NOW())
    ");
    $stmt->bind_param("issids", $table_number, $session_id, $item, $qty, $price, $staff);
    $stmt->execute();

    $orders_added[] = [
        'order_id' => $stmt->insert_id,
        'item' => $item,
        'quantity' => $qty,
        'price' => $price,
        'waiter_name' => $staff,
        'status' => 'Pending',
        'order_time' => date('Y-m-d H:i:s')
    ];
}

echo json_encode(['success'=>true,'message'=>'Orders submitted','orders'=>$orders_added]);
?>




