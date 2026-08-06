<?php
session_start();
require_once '../config/db_config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../controller/login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$message = "";
$message_type = "";

$upload_dir = __DIR__ . "/../upload/profile_pics/";
$upload_url = "../upload/profile_pics/";

$user_res = $conn->query("SELECT * FROM users WHERE id = $user_id");
$user = $user_res ? $user_res->fetch_assoc() : null;

if (!$user) {
    die("User not found!");
}



if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {

    $new_name = trim($_POST['name'] ?? '');
    $new_mobile = trim($_POST['mobile'] ?? '');

    $profile_pic_name = $user['profile_pic'] ?? null;

    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {

        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        $file_name = $_FILES['profile_pic']['name'];
        $file_tmp = $_FILES['profile_pic']['tmp_name'];
        $file_size = (int)$_FILES['profile_pic']['size'];

        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_ext)) {
            $message = "❌ Only JPG, JPEG, PNG, WEBP allowed!";
            $message_type = "error";
        } elseif ($file_size > 2 * 1024 * 1024) {
            $message = "❌ File size must be under 2MB!";
            $message_type = "error";
        } else {

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $new_file_name = "user_" . $user_id . "_" . time() . "." . $ext;
            $destination = $upload_dir . $new_file_name;

            if (move_uploaded_file($file_tmp, $destination)) {

                if (!empty($profile_pic_name) && file_exists($upload_dir . $profile_pic_name)) {
                    @unlink($upload_dir . $profile_pic_name);
                }

                $profile_pic_name = $new_file_name;

            } else {
                $message = "❌ Failed to upload image!";
                $message_type = "error";
            }
        }

    } elseif (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== 4) {
        $message = "❌ Image upload error!";
        $message_type = "error";
    }

    if ($message === "") {

        $stmt = $conn->prepare("
            UPDATE users
            SET name = ?, mobile = ?, profile_pic = ?
            WHERE id = ?
        ");

        $stmt->bind_param(
            "sssi",
            $new_name,
            $new_mobile,
            $profile_pic_name,
            $user_id
        );

        if ($stmt->execute()) {

            $message = "✅ Profile updated successfully!";
            $message_type = "success";

            $_SESSION['user_name'] = $new_name;

            $user_res = $conn->query("SELECT * FROM users WHERE id = $user_id");
            $user = $user_res->fetch_assoc();

        } else {
            $message = "❌ Error updating profile.";
            $message_type = "error";
        }
    }
}



if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (
        empty($current_password) ||
        empty($new_password) ||
        empty($confirm_password)
    ) {
        $message = "❌ Please fill in all password fields.";
        $message_type = "error";

    } elseif (!password_verify($current_password, $user['password'])) {

        $message = "❌ Current password is incorrect.";
        $message_type = "error";

    } elseif (strlen($new_password) < 6) {

        $message = "❌ New password must be at least 6 characters.";
        $message_type = "error";

    } elseif ($new_password !== $confirm_password) {

        $message = "❌ New passwords do not match.";
        $message_type = "error";

    } elseif (password_verify($new_password, $user['password'])) {

        $message = "❌ New password cannot be the same as current password.";
        $message_type = "error";

    } else {

        $hashed_password = password_hash(
            $new_password,
            PASSWORD_DEFAULT
        );

        $stmt = $conn->prepare("
            UPDATE users
            SET password = ?
            WHERE id = ?
        ");

        $stmt->bind_param(
            "si",
            $hashed_password,
            $user_id
        );

        if ($stmt->execute()) {

            $message = "✅ Password changed successfully!";
            $message_type = "success";

            $user['password'] = $hashed_password;

        } else {
            $message = "❌ Failed to change password.";
            $message_type = "error";
        }
    }
}


if (
    isset($_SESSION['user_role']) &&
    $_SESSION['user_role'] === 'manager'
) {
    include '../includes/manager_header.php';
} else {
    include '../includes/customer_header.php';
}
?>

<style>
.profile-card {
    max-width: 500px;
    margin: 40px auto;
    padding: 30px;
}

.profile-input {
    width: 100%;
    padding: 12px;
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.1);
    background: rgba(255,255,255,0.05);
    color: white;
    margin-top: 5px;
}

.profile-label {
    color: #aaa;
    font-size: 13px;
}

.password-section {
    margin-top: 35px;
    padding-top: 25px;
    border-top: 1px solid rgba(255,255,255,0.15);
}

.password-section h3 {
    color: white;
    margin-bottom: 20px;
}

.status-message {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
    font-size: 14px;
}

.status-success {
    background: rgba(46, 204, 113, 0.2);
    color: #2ecc71;
}

.status-error {
    background: rgba(231, 76, 60, 0.2);
    color: #ff6b6b;
}
</style>

<div class="glass-card profile-card">

    <div style="text-align:center; margin-bottom:25px;">

        <div style="
            width:80px;
            height:80px;
            border-radius:50%;
            margin:0 auto 15px;
            overflow:hidden;
            border:3px solid #2ecc71;
            display:flex;
            align-items:center;
            justify-content:center;
        ">

            <?php if (
                !empty($user['profile_pic']) &&
                file_exists($upload_dir . $user['profile_pic'])
            ): ?>

                <img
                    src="<?php echo $upload_url . htmlspecialchars($user['profile_pic']); ?>"
                    style="width:100%; height:100%; object-fit:cover;"
                    alt="Profile Picture"
                >

            <?php else: ?>

                <div style="
                    width:80px;
                    height:80px;
                    background:#2ecc71;
                    display:flex;
                    align-items:center;
                    justify-content:center;
                    font-size:30px;
                    color:white;
                    font-weight:bold;
                ">
                    <?php
                    echo strtoupper(
                        substr($user['name'], 0, 1)
                    );
                    ?>
                </div>

            <?php endif; ?>

        </div>

        <h2 style="color:white; margin-bottom:5px;">
            <?php echo htmlspecialchars($user['name']); ?>
        </h2>

        <span style="
            background:rgba(255,255,255,0.1);
            padding:4px 12px;
            border-radius:15px;
            font-size:12px;
            color:#2ecc71;
            font-weight:bold;
            text-transform:uppercase;
        ">
            <?php echo htmlspecialchars($user['role']); ?> Account
        </span>

    </div>

    <?php if ($message): ?>

        <div class="
            status-message
            <?php
            echo $message_type === 'success'
                ? 'status-success'
                : 'status-error';
            ?>
        ">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <!-- PROFILE UPDATE FORM -->
    <form method="POST" enctype="multipart/form-data">

        <div class="input-group">
            <label class="profile-label">
                Full Name
            </label>

            <input
                class="profile-input"
                type="text"
                name="name"
                value="<?php echo htmlspecialchars($user['name']); ?>"
                required
            >
        </div>

        <div class="input-group" style="margin-top:15px;">

            <label class="profile-label">
                Email Address (Cannot change)
            </label>

            <input
                type="email"
                value="<?php echo htmlspecialchars($user['email']); ?>"
                disabled
                style="
                    width:100%;
                    padding:12px;
                    border-radius:8px;
                    border:none;
                    background:rgba(255,255,255,0.05);
                    color:#777;
                    cursor:not-allowed;
                    margin-top:5px;
                "
            >

        </div>

        <div class="input-group" style="margin-top:15px;">

            <label class="profile-label">
                Mobile Number
            </label>

            <input
                class="profile-input"
                type="text"
                name="mobile"
                value="<?php echo htmlspecialchars($user['mobile'] ?? ''); ?>"
                placeholder="e.g. 017XXXXXXXX"
            >

        </div>

        <div class="input-group" style="margin-top:15px;">

            <label class="profile-label">
                Profile Picture
            </label>

            <input
                type="file"
                name="profile_pic"
                accept=".jpg,.jpeg,.png,.webp"
                style="
                    width:100%;
                    padding:10px;
                    border-radius:8px;
                    border:1px solid rgba(255,255,255,0.1);
                    background:rgba(255,255,255,0.05);
                    color:white;
                    margin-top:5px;
                "
            >

            <small style="
                color:#777;
                display:block;
                margin-top:6px;
            ">
                Allowed: JPG/JPEG/PNG/WEBP (Max 2MB)
            </small>

        </div>

        <button
            type="submit"
            name="update_profile"
            class="btn"
            style="
                margin-top:25px;
                background:#2ecc71;
                width:100%;
                font-weight:bold;
            "
        >
            Update Profile Info
        </button>

    </form>

    <!-- CHANGE PASSWORD SECTION -->
    <div class="password-section">

        <h3>
            🔐 Change Password
        </h3>

        <form method="POST">

            <div class="input-group">

                <label class="profile-label">
                    Current Password
                </label>

                <input
                    class="profile-input"
                    type="password"
                    name="current_password"
                    required
                >

            </div>

            <div class="input-group" style="margin-top:15px;">

                <label class="profile-label">
                    New Password
                </label>

                <input
                    class="profile-input"
                    type="password"
                    name="new_password"
                    minlength="6"
                    required
                >

            </div>

            <div class="input-group" style="margin-top:15px;">

                <label class="profile-label">
                    Confirm New Password
                </label>

                <input
                    class="profile-input"
                    type="password"
                    name="confirm_password"
                    minlength="6"
                    required
                >

            </div>

            <button
                type="submit"
                name="change_password"
                class="btn"
                style="
                    margin-top:25px;
                    background:#34495e;
                    width:100%;
                    font-weight:bold;
                "
            >
                Change Password
            </button>

        </form>

    </div>

    <div style="
        margin-top:25px;
        padding-top:20px;
        border-top:1px solid rgba(255,255,255,0.1);
        text-align:center;
    ">

        <p style="font-size:12px; color:#888;">
            Member since:
            <?php
            echo date(
                'M Y',
                strtotime($user['created_at'] ?? 'now')
            );
            ?>
        </p>

        <a
            href="../controller/logout.php"
            style="
                color:#e74c3c;
                text-decoration:none;
                font-size:13px;
                font-weight:bold;
                display:block;
                margin-top:10px;
            "
        >
            Logout Account
          
        </a>

          <?php include '../includes/footer.php'; ?>
    </div>

</div>

