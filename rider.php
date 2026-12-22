<?php
session_start();
if (!isset($_SESSION['rider_id'])) {
  header("Location: rider-login.php");
  exit;
}

include "DatabaseConnection.php";
include "helpers.php";

$rider_id = intval($_SESSION['rider_id']);

$database = new DatabaseConnection();
$connection = $database->openConnection();

$page = "new";
if (isset($_GET['page']) && ($_GET['page'] == "mine" || $_GET['page'] == "done")) {
  $page = $_GET['page'];
}

if ($page == "new") {
  $where = "status = 'Pending'";
  $title = "New Orders";
  $emptyText = "No new orders right now.";
} else if ($page == "mine") {
  $where = "rider_id = " . $rider_id . " AND status != 'Delivered'";
  $title = "My Deliveries";
  $emptyText = "You have no active deliveries. Accept an order from New Orders.";
} else {
  $where = "rider_id = " . $rider_id . " AND status = 'Delivered'";
  $title = "Completed";
  $emptyText = "You have not completed any delivery yet.";
}

$orders = $database->getOrders($connection, $where);

$newCount = $database->countOrders($connection, "status = 'Pending'");
$progressCount = $database->countOrders($connection, "rider_id = " . $rider_id . " AND status != 'Delivered'");
$doneCount = $database->countOrders($connection, "rider_id = " . $rider_id . " AND status = 'Delivered'");

$message = "";
if (isset($_SESSION['message'])) {
  $message = $_SESSION['message'];
  unset($_SESSION['message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rider Panel</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <div class="layout">

    <aside class="sidebar">
      <h2 class="logo">Rider Panel</h2>
      <nav>
        <a href="rider.php?page=new" <?php if ($page == "new") { echo 'class="active"'; } ?>>New Orders</a>
        <a href="rider.php?page=mine" <?php if ($page == "mine") { echo 'class="active"'; } ?>>My Deliveries</a>
        <a href="rider.php?page=done" <?php if ($page == "done") { echo 'class="active"'; } ?>>Completed</a>
      </nav>
    </aside>

    <div class="main">
      <header class="topbar">
        <h3><?php echo $title; ?></h3>
        <div>
          <span style="margin-right: 15px;">Hi, <?php echo safe($_SESSION['rider_name']); ?></span>
          <a href="rider-logout.php" class="btn btn-small">Logout</a>
        </div>
      </header>

      <main class="content">

        <?php if ($message != "") { ?>
          <p class="error"><?php echo $message; ?></p>
        <?php } ?>

        <div class="cards">
          <div class="card"><h4>New Orders</h4><p class="number"><?php echo $newCount; ?></p></div>
          <div class="card"><h4>In Progress</h4><p class="number"><?php echo $progressCount; ?></p></div>
          <div class="card"><h4>Completed</h4><p class="number"><?php echo $doneCount; ?></p></div>
        </div>

        <?php if ($orders->num_rows == 0) { ?>

          <div class="table-box"><p><?php echo $emptyText; ?></p></div>

        <?php } else { ?>

          <div class="order-list">
            <?php while ($o = $orders->fetch_assoc()) { ?>
              <div class="order-card">
                <div class="order-head">
                  <b><?php echo orderCode($o['id']); ?></b>
                  <span class="badge <?php echo statusClass($o['status']); ?>"><?php echo $o['status']; ?></span>
                </div>
                <p><small><?php echo $o['order_date']; ?></small></p>
                <p><b><?php echo safe($o['customer_name']); ?></b> - <a href="tel:<?php echo safe($o['phone']); ?>"><?php echo safe($o['phone']); ?></a></p>
                <p><?php echo safe($o['address']); ?></p>

                <?php if ($o['note'] != "") { ?>
                  <p><b>Note:</b> <?php echo safe($o['note']); ?></p>
                <?php } ?>

                <div class="order-items"><?php echo nl2br(safe($o['items'])); ?></div>
                <p><b>Total: ৳<?php echo $o['total']; ?></b> (<?php echo safe($o['payment']); ?>)</p>

                <?php if ($o['status'] != "Pending") { ?>
                  <div class="steps">
                    <span class="step done">Accepted</span>
                    <span class="step <?php if ($o['status'] == "Picked Up" || $o['status'] == "Delivered") { echo "done"; } ?>">Picked Up</span>
                    <span class="step <?php if ($o['status'] == "Delivered") { echo "done"; } ?>">Delivered</span>
                  </div>
                <?php } ?>

                <?php if ($o['status'] != "Delivered") { ?>
                  <form method="post" action="rider-action.php">
                    <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                    <?php if ($o['status'] == "Pending") { ?>
                      <button type="submit" name="action" value="accept" class="btn">Accept Order</button>
                    <?php } else if ($o['status'] == "Accepted") { ?>
                      <button type="submit" name="action" value="pickup" class="btn">Mark as Picked Up</button>
                    <?php } else { ?>
                      <button type="submit" name="action" value="deliver" class="btn">Mark as Delivered</button>
                    <?php } ?>
                  </form>
                <?php } ?>
              </div>
            <?php } ?>
          </div>

        <?php } ?>

      </main>
    </div>

  </div>
</body>
</html>
