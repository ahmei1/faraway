
<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

require 'connection.php';

$username = $_SESSION['username'];
$error = '';

// Add or update items
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $action = $_POST['action'];
    $quantity = $_POST['quantity'];

    if ($quantity < 1 || $quantity > 999) {
        $error = "Quantity must be between 1 and 999.";
    }

    // Add new item
    elseif ($action == 'add') {

        $itemName = trim($_POST['item_name']);

        if (empty($itemName)) {
            $error = "Please enter an item name.";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO packing_items (username, item_name, quantity)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param("ssi", $username, $itemName, $quantity);
            $stmt->execute();
        }
    }

    // Update existing item
    elseif ($action == 'save') {

        $id = $_POST['id'];
        $packed = isset($_POST['packed']) ? 1 : 0;

        $stmt = $conn->prepare(
            "UPDATE packing_items
             SET quantity = ?, packed = ?
             WHERE id = ? AND username = ?"
        );

        $stmt->bind_param("iiis", $quantity, $packed, $id, $username);
        $stmt->execute();
    }

    // Reload dashboard after successful action
    if (empty($error)) {
        header("Location: dashboard.php");
        exit();
    }
}

// Get user's packing items
$stmt = $conn->prepare(
    "SELECT * FROM packing_items WHERE username = ?"
);

$stmt->bind_param("s", $username);
$stmt->execute();

$items = $stmt->get_result();

// Calculate packing progress
$total = 0;
$packed = 0;

while ($item = $items->fetch_assoc()) {
    $total += $item['quantity'];

    if ($item['packed'] == 1) {
        $packed += $item['quantity'];
    }

    $packingItems[] = $item;
}

$percent = ($total > 0) ? ($packed / $total) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Far Away</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="inner-page dashboard">

<header class="dashboard-bar">
    <a href="index.html" class="site-name">🔹Far Away 🔹</a>

    <form action="logout.php" method="post">
        <button>Log out</button>
    </form>
</header>

<main class="packing-list">

    <h1>Hello, <?= htmlspecialchars($username) ?>!</h1>
    <h2>My packing checklist</h2>

    <section class="packing-progress">
        <p><?= $packed ?> of <?= $total ?> packed (<?= round($percent) ?>%)</p>
        <progress value="<?= $percent ?>" max="100"></progress>
    </section>

    <?php if (!empty($error)): ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <!-- Add item form -->
    <form class="packing-form" method="post">

        <input type="hidden" name="action" value="add">

        <label>Item name</label>
        <input type="text" name="item_name" required>

        <label>Quantity</label>
        <input type="number" name="quantity" min="1" max="999" value="1" required>

        <button type="submit">Add item</button>

    </form>

    <!-- Display items -->
    <?php if (empty($packingItems)): ?>

        <p>Your checklist is empty. Add your first item above.</p>

    <?php else: ?>

        <ul class="packing-rows">

            <?php foreach ($packingItems as $item): ?>

                <li>

                    <form class="packing-row" method="post">

                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= $item['id'] ?>">

                        <strong><?= htmlspecialchars($item['item_name']) ?></strong>

                        <label>
                            Quantity
                            <input type="number" name="quantity"
                                   value="<?= $item['quantity'] ?>"
                                   min="1" max="999" required>
                        </label>

                        <label>
                            <input type="checkbox" name="packed"
                                   <?= $item['packed'] ? 'checked' : '' ?>>
                            Packed
                        </label>

                        <button type="submit">Save</button>

                    </form>

                </li>

            <?php endforeach; ?>

        </ul>

    <?php endif; ?>

</main>

</body>
</html>
