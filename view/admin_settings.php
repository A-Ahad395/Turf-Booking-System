<?php
session_start();
require_once '../config/db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'manager') {
    header("Location: ../controller/login.php");
    exit();
}

$message = isset($_GET['message']) ? $_GET['message'] : "";
$error = isset($_GET['error']) ? $_GET['error'] : "";

$admins = $conn->query("
    SELECT id, name, email, created_at
    FROM managers
    ORDER BY id DESC
");

include '../includes/manager_header.php';
?>

<style>
    .admin-settings-card {
        padding: 25px;
        color: white;
        background: rgba(0, 0, 0, 0.68);
        border-radius: 15px;
    }

    .admin-settings-card label {
        color: white;
        font-weight: 600;
    }

    .admin-settings-card input {
        width: 100%;
        box-sizing: border-box;
        color: #222;
        background: white;
    }

    .admin-settings-card table {
        width: 100%;
        border-collapse: collapse;
        color: white;
    }

    .admin-settings-card th {
        padding: 12px;
        background: rgba(0, 0, 0, 0.65);
        color: white;
    }

    .admin-settings-card td {
        padding: 12px;
        color: white;
    }

    .admin-settings-card tr {
        border-bottom: 1px solid rgba(255,255,255,0.15);
    }

    .admin-settings-card .section-title {
        color: white;
        margin-bottom: 20px;
    }

    .success-message {
        background: rgba(46, 204, 113, 0.2);
        color: #2ecc71;
        padding: 10px 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }

    .error-message {
        background: rgba(231, 76, 60, 0.2);
        color: #ff6b6b;
        padding: 10px 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }

    .current-admin {
        color: #2ecc71;
        font-weight: bold;
    }

    .delete-admin {
        color: #ff6b6b;
        text-decoration: none;
        font-weight: bold;
    }

    .delete-admin:hover {
        color: #ff3b3b;
    }
</style>

<div class="glass-card admin-settings-card">

    <h2 style="color:#2ecc71; margin-bottom:10px;">
        ⚙️ Admin Settings
    </h2>

    <p style="color:white; opacity:0.85; margin-bottom:25px;">
        Add or remove administrator accounts.
    </p>

    <?php if ($message): ?>
        <div class="success-message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div style="margin-bottom:40px;">

        <h3 class="section-title">
            ➕ Add New Admin
        </h3>

        <form method="POST" action="../controller/add_admin.php">

            <div class="input-group">
                <label>Name</label>
                <input type="text" name="name" required>
            </div>

            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>

            <div class="input-group">
                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    minlength="6"
                    required
                >
            </div>

            <div class="input-group">
                <label>Confirm Password</label>
                <input
                    type="password"
                    name="confirm_password"
                    minlength="6"
                    required
                >
            </div>

            <button type="submit" class="btn">
                Add Admin
            </button>

        </form>

    </div>

    <hr style="
        opacity:0.3;
        margin-bottom:30px;
        border-color:rgba(255,255,255,0.3);
    ">

    <h3 class="section-title">
        👥 Admin Accounts
    </h3>

    <div style="overflow-x:auto;">

        <table>

            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Created</th>
                <th>Action</th>
            </tr>

            <?php if ($admins && $admins->num_rows > 0): ?>

                <?php while ($admin = $admins->fetch_assoc()): ?>

                    <tr style="text-align:center;">

                        <td>
                            <?php echo (int) $admin['id']; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($admin['name']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($admin['email']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($admin['created_at']); ?>
                        </td>

                        <td>

                            <?php if ((int)$admin['id'] === (int)$_SESSION['user_id']): ?>

                                <span class="current-admin">
                                    Current Admin
                                </span>

                            <?php else: ?>

                                <a
                                    class="delete-admin"
                                    href="../controller/delete_admin.php?id=<?php echo (int)$admin['id']; ?>"
                                    onclick="return confirm('Are you sure you want to delete this admin?');"
                                >
                                    🗑️ Delete
                                </a>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" style="text-align:center; padding:20px;">
                        No admin accounts found.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

<?php include '../includes/footer.php'; ?>