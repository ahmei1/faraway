<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

require __DIR__ . '/connection.php';
$conn->set_charset('utf8mb4');
$owner = $_SESSION['username'];
$token = $_SESSION['checklist_token'] ??= bin2hex(random_bytes(32));
$error = '';
$itemName = '';

// Save the form, then redirect so refreshing will not submit it again.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);
    $submittedToken = $_POST['token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($token, $submittedToken)) {
        http_response_code(403);
        $error = 'Your form has expired. Reload the page and try again.';
    } elseif ($quantity === false || $quantity < 1 || $quantity > 999) {
        $error = 'Enter a whole quantity between 1 and 999.';
    } elseif ($action === 'add') {
        $itemName = is_string($_POST['item_name'] ?? null) ? trim($_POST['item_name']) : '';
        if ($itemName === '' || mb_strlen($itemName, 'UTF-8') > 100) {
            $error = 'Enter an item name between 1 and 100 characters.';
        } else {
            $stmt = $conn->prepare('INSERT INTO packing_items (username, item_name, quantity) VALUES (?, ?, ?)');
            $stmt->bind_param('ssi', $owner, $itemName, $quantity);
            $stmt->execute();
        }
    } elseif ($action === 'save') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            $error = 'Choose an item from your checklist.';
        } else {
            $packed = isset($_POST['packed']) ? 1 : 0;
            $stmt = $conn->prepare('UPDATE packing_items SET quantity = ?, packed = ? WHERE id = ? AND username = ?');
            $stmt->bind_param('iiis', $quantity, $packed, $id, $owner);
            $stmt->execute();
        }
    } else {
        $error = 'Choose Add item or Save.';
    }

    if ($error === '') {
        header('Location: dashboard.php', true, 303);
        exit();
    }
}

$stmt = $conn->prepare('SELECT id, item_name, quantity, packed FROM packing_items WHERE username = ? ORDER BY id');
$stmt->bind_param('s', $owner);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Checking a row packs every unit in that row.
$total = 0;
$packedTotal = 0;
foreach ($items as $item) {
    $total += $item['quantity'];
    if ($item['packed']) {
        $packedTotal += $item['quantity'];
    }
}
$percent = $total ? intdiv(100 * $packedTotal, $total) : 0;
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
        <form action="logout.php" method="post"><button>Log out</button></form>
    </header>

    <main class="packing-list">
        <header class="packing-heading">
            <p>Hello, <?= htmlspecialchars($owner) ?>!</p>
            <h1>My packing checklist</h1>
        </header>

        <section class="packing-progress" aria-label="Packing progress">
            <label for="progress"><?= $packedTotal ?> of <?= $total ?> packed (<?= $percent ?>%)</label>
            <progress id="progress" value="<?= $percent ?>" max="100"></progress>
        </section>

        <?php if ($error): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <form class="packing-form" method="post">
            <input type="hidden" name="token" value="<?= $token ?>">
            <input type="hidden" name="action" value="add">
            <label>Item name
                <input type="text" name="item_name" maxlength="100" placeholder="e.g. T-shirts" value="<?= htmlspecialchars($itemName) ?>" required>
            </label>
            <label>Quantity
                <input type="number" name="quantity" min="1" max="999" value="1" required>
            </label>
            <button>Add item</button>
        </form>

        <?php if (!$items): ?>
            <p>Your checklist is empty. Add your first item above.</p>
        <?php else: ?>
            <ul class="packing-rows">
                <?php foreach ($items as $item): ?>
                    <li>
                        <form class="packing-row" method="post" aria-label="<?= htmlspecialchars($item['item_name']) ?>">
                            <input type="hidden" name="token" value="<?= $token ?>">
                            <input type="hidden" name="action" value="save">
                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                            <strong><?= htmlspecialchars($item['item_name']) ?></strong>
                            <label>Quantity
                                <input type="number" name="quantity" min="1" max="999" value="<?= $item['quantity'] ?>" required>
                            </label>
                            <label><input type="checkbox" name="packed" value="1" <?= $item['packed'] ? 'checked' : '' ?>> Packed</label>
                            <button>Save</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
</body>
</html>
