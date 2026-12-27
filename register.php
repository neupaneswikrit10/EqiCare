<?php
session_start();
require_once "db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (empty($_SESSION["register_token"])) {
    $_SESSION["register_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$success = "";
$uploadedFiles = [];

function clean($value) {
    return trim($value ?? "");
}

function saveDocument($fieldName, $label) {
    global $errors, $uploadedFiles;

    if (
        !isset($_FILES[$fieldName]) ||
        $_FILES[$fieldName]["error"] !== UPLOAD_ERR_OK
    ) {
        $errors[] = $label . " upload garnu parcha.";
        return null;
    }

    $file = $_FILES[$fieldName];

    if ($file["size"] > 2 * 1024 * 1024) {
        $errors[] = $label . " ko size 2MB bhanda kam hunuparcha.";
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file["tmp_name"]);

    $allowed = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($allowed[$mime])) {
        $errors[] = $label . " JPG, PNG wa WEBP format ma hunuparcha.";
        return null;
    }

    $folder = __DIR__ . "/private_uploads/";

    if (!is_dir($folder)) {
        $errors[] = "Private upload folder vetiyena.";
        return null;
    }

    $filename = bin2hex(random_bytes(16)) . "." . $allowed[$mime];
    $destination = $folder . $filename;

    if (!move_uploaded_file($file["tmp_name"], $destination)) {
        $errors[] = $label . " save garna sakiyena.";
        return null;
    }

    $relativePath = "private_uploads/" . $filename;
    $uploadedFiles[] = $destination;

    return $relativePath;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["register_token"]) ||
        !hash_equals($_SESSION["register_token"], $_POST["register_token"])
    ) {
        $errors[] = "Invalid request. Page refresh garera feri try garnuhos.";
    }

    $full_name = clean($_POST["full_name"] ?? "");
    $email = clean($_POST["email"] ?? "");
    $phone = clean($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $role = clean($_POST["role"] ?? "");
    $address = clean(
    $_POST["role"] === "donor"
        ? ($_POST["address_donor"] ?? "")
        : ($_POST["address"] ?? "")
);

    $applicant_type = clean($_POST["applicant_type"] ?? "");
    $disability_type = clean($_POST["disability_type"] ?? "");
    $date_of_birth = clean($_POST["date_of_birth"] ?? "");
    $child_full_name = clean($_POST["child_full_name"] ?? "");
    $child_date_of_birth = clean($_POST["child_date_of_birth"] ?? "");
    $guardian_relationship = clean($_POST["guardian_relationship"] ?? "");

    // Basic validation
    if ($full_name === "") {
        $errors[] = "Full name required cha.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email address halnuhos.";
    }

    if ($phone === "") {
        $errors[] = "Phone number required cha.";
    }

    if (strlen($password) < 8) {
        $errors[] = "Password kamtima 8 characters ko hunuparcha.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Password ra Confirm Password milena.";
    }

    if (!in_array($role, ["recipient", "donor"], true)) {
        $errors[] = "Registration type select garnuhos.";
    }

    if ($address === "") {
        $errors[] = "Address required cha.";
    }

    if ($role === "recipient") {
        if (!in_array($applicant_type, ["self", "guardian"], true)) {
            $errors[] = "Applicant type select garnuhos.";
        }

        if ($disability_type === "") {
            $errors[] = "Disability type select garnuhos.";
        }

        if ($applicant_type === "guardian") {
            if ($child_full_name === "") {
                $errors[] = "Child/person ko full name required cha.";
            }

            if ($child_date_of_birth === "") {
                $errors[] = "Child/person ko date of birth required cha.";
            }

            if ($guardian_relationship === "") {
                $errors[] = "Relationship required cha.";
            }
        }
    }

    // Check duplicate email
    if (empty($errors)) {
        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $errors[] = "Yo email pahilai register bhaisakeko cha.";
        }

        $check->close();
    }

    // Upload documents
    $disabilityCardPath = null;
    $guardianCitizenshipPath = null;
    $donorCitizenshipPath = null;

    if (empty($errors) && $role === "recipient") {
        $disabilityCardPath = saveDocument(
            "disability_card",
            "Disability Card"
        );

        if ($applicant_type === "guardian" && empty($errors)) {
            $guardianCitizenshipPath = saveDocument(
                "guardian_citizenship",
                "Guardian Citizenship Card"
            );
        }
    }

    if (empty($errors) && $role === "donor") {
        $donorCitizenshipPath = saveDocument(
            "donor_citizenship",
            "Donor Citizenship Card"
        );
    }

    // Save account and details
    if (empty($errors)) {
        try {
            $conn->begin_transaction();

            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $account_status = "pending";

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, email, phone, password_hash, role, account_status)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssss",
                $full_name,
                $email,
                $phone,
                $password_hash,
                $role,
                $account_status
            );

            $stmt->execute();
            $user_id = $conn->insert_id;
            $stmt->close();

            if ($role === "recipient") {

                $selfDOB = $applicant_type === "self" && $date_of_birth !== ""
                    ? $date_of_birth : null;

                $childName = $applicant_type === "guardian"
                    ? $child_full_name : null;

                $childDOB = $applicant_type === "guardian"
                    ? $child_date_of_birth : null;

                $relationship = $applicant_type === "guardian"
                    ? $guardian_relationship : null;

                $stmt = $conn->prepare(
                    "INSERT INTO recipient_details
                    (
                        user_id,
                        date_of_birth,
                        disability_type,
                        address,
                        document_path,
                        applicant_type,
                        child_full_name,
                        child_date_of_birth,
                        guardian_relationship,
                        guardian_citizenship_document_path
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "isssssssss",
                    $user_id,
                    $selfDOB,
                    $disability_type,
                    $address,
                    $disabilityCardPath,
                    $applicant_type,
                    $childName,
                    $childDOB,
                    $relationship,
                    $guardianCitizenshipPath
                );

                $stmt->execute();
                $stmt->close();

            } elseif ($role === "donor") {

                $donor_type = "individual";

                $stmt = $conn->prepare(
                    "INSERT INTO donor_details
                    (user_id, donor_type, address, citizenship_document_path)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "isss",
                    $user_id,
                    $donor_type,
                    $address,
                    $donorCitizenshipPath
                );

                $stmt->execute();
                $stmt->close();
            }

            $conn->commit();

            $_SESSION["register_token"] = bin2hex(random_bytes(32));

            $success = "Registration successful! Tapai ko account Admin verification ko lagi pending ma cha. Admin le approve garepachi matra login garna milcha.";

        } catch (Throwable $e) {

            $conn->rollback();

            foreach ($uploadedFiles as $filePath) {
                if (is_file($filePath)) {
                    unlink($filePath);
                }
            }

            error_log($e->getMessage());
            $errors[] = "Registration save garna samasya aayo. Database structure check garnuhos.";
        }
    }

    if (!empty($errors)) {
        foreach ($uploadedFiles as $filePath) {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | EqiCare</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px 15px;
            font-family: Arial, sans-serif;
            background: #f1f6fc;
            color: #263449;
        }

        .container {
            max-width: 650px;
            margin: 25px auto;
            padding: 30px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        h1 {
            text-align: center;
            color: #1769aa;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #667085;
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: bold;
            margin: 15px 0 7px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd5e0;
            border-radius: 7px;
            font-size: 15px;
            background: white;
        }

        textarea {
            min-height: 85px;
            resize: vertical;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #1769aa;
        }

        .section {
            border: 1px solid #dce5ef;
            border-radius: 9px;
            padding: 17px;
            margin-top: 20px;
        }

        .section h3 {
            margin-top: 0;
            color: #1769aa;
        }

        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 7px;
            background: #1769aa;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 22px;
        }

        button:hover {
            background: #105487;
        }

        .message {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .error {
            background: #fff0f0;
            color: #a32323;
        }

        .success {
            background: #eaf8ef;
            color: #176b36;
        }

        .note {
            color: #667085;
            font-size: 13px;
            margin-top: 6px;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        .login-link a {
            color: #1769aa;
            text-decoration: none;
            font-weight: bold;
        }

        @media (max-width: 500px) {
            .container {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Create EqiCare Account</h1>
    <p class="subtitle">Join EqiCare and help make healthcare accessible.</p>

    <?php if (!empty($errors)): ?>
        <div class="message error">
            <?php foreach ($errors as $error): ?>
                <div><?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="message success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php else: ?>

    <form method="POST" enctype="multipart/form-data">

        <input type="hidden" name="register_token"
               value="<?php echo htmlspecialchars($_SESSION["register_token"]); ?>">

        <label>Registration Type</label>
        <select name="role" id="role" required>
            <option value="">Select registration type</option>
            <option value="recipient">Recipient</option>
            <option value="donor">Donor</option>
        </select>

        <label>Full Name</label>
        <input type="text" name="full_name" required
               value="<?php echo htmlspecialchars($_POST["full_name"] ?? ""); ?>"
               placeholder="Enter your full name">

        <label>Email Address</label>
        <input type="email" name="email" required
               value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
               placeholder="Enter your email">

        <label>Phone Number</label>
        <input type="tel" name="phone" required
               value="<?php echo htmlspecialchars($_POST["phone"] ?? ""); ?>"
               placeholder="Enter your phone number">

        <div id="recipientFields" class="section" hidden>
            <h3>Recipient Information</h3>

            <label>Applicant Type</label>
            <select name="applicant_type" id="applicant_type">
                <option value="">Select applicant type</option>
                <option value="self">Person with Disability (Self)</option>
                <option value="guardian">Parent / Guardian</option>
            </select>

            <div id="selfFields">
                <label>Date of Birth</label>
                <input type="date" name="date_of_birth">
            </div>

            <div id="guardianFields" hidden>
                <label>Child / Person's Full Name</label>
                <input type="text" name="child_full_name">

                <label>Child / Person's Date of Birth</label>
                <input type="date" name="child_date_of_birth">

                <label>Relationship with the Person</label>
                <select name="guardian_relationship">
                    <option value="">Select relationship</option>
                    <option value="Father">Father</option>
                    <option value="Mother">Mother</option>
                    <option value="Brother">Brother</option>
                    <option value="Sister">Sister</option>
                    <option value="Legal Guardian">Legal Guardian</option>
                    <option value="Other Caregiver">Other Caregiver</option>
                </select>

                <label>Guardian Citizenship Card</label>
                <input type="file" name="guardian_citizenship"
                       accept=".jpg,.jpeg,.png,.webp">
                <p class="note">JPG, PNG or WEBP. Maximum size: 2MB.</p>
            </div>

            <label>Disability Type</label>
            <select name="disability_type">
                <option value="">Select disability type</option>
                <option value="Physical Disability">Physical Disability</option>
                <option value="Visual Disability">Visual Disability</option>
                <option value="Hearing Disability">Hearing Disability</option>
                <option value="Deafblind Disability">Deafblind Disability</option>
                <option value="Speech Disability">Speech Disability</option>
                <option value="Intellectual Disability">Intellectual Disability</option>
                <option value="Psychosocial Disability">Psychosocial Disability</option>
                <option value="Multiple Disability">Multiple Disability</option>
                <option value="Autism">Autism</option>
                <option value="Haemophilia">Haemophilia Disability</option>
                <option value="Other">Other</option>
            </select>

            <label>Disability Card / Birth Certificate of Child</label>
            <input type="file" name="disability_card"
                   accept=".jpg,.jpeg,.png,.webp">
            <p class="note">JPG, PNG or WEBP. Maximum size: 2MB.</p>

            <label>Address</label>
            <textarea name="address" placeholder="Enter your address"></textarea>
        </div>

        <div id="donorFields" class="section" hidden>
            <h3>Donor Information</h3>

            <label>Address</label>
            <textarea name="address_donor"
                      placeholder="Enter your address"></textarea>

            <label>Citizenship Card</label>
            <input type="file" name="donor_citizenship"
                   accept=".jpg,.jpeg,.png,.webp">
            <p class="note">JPG, PNG or WEBP. Maximum size: 2MB.</p>
        </div>

        <label>Password</label>
        <input type="password" name="password" required
               minlength="8" placeholder="Create a password">

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" required
               minlength="8" placeholder="Confirm your password">

        <p class="note">
            Your account will remain pending until an EqiCare administrator verifies your documents.
        </p>

        <button type="submit">Create Account</button>

    </form>
    <?php endif; ?>

    <div class="login-link">
        Already have an account? <a href="login.php">Login</a>
    </div>

</div>

<script>
const roleSelect = document.getElementById("role");
const applicantSelect = document.getElementById("applicant_type");

const recipientFields = document.getElementById("recipientFields");
const donorFields = document.getElementById("donorFields");
const guardianFields = document.getElementById("guardianFields");
const selfFields = document.getElementById("selfFields");

function setSectionEnabled(section, enabled) {
    section.querySelectorAll("input, select, textarea").forEach(field => {
        field.disabled = !enabled;
    });
}

function updateRoleFields() {
    const role = roleSelect.value;

    recipientFields.hidden = role !== "recipient";
    donorFields.hidden = role !== "donor";

    setSectionEnabled(recipientFields, role === "recipient");
    setSectionEnabled(donorFields, role === "donor");

    updateApplicantFields();
}

function updateApplicantFields() {
    const isGuardian = applicantSelect.value === "guardian";

    guardianFields.hidden = !isGuardian;
    selfFields.hidden = isGuardian;

    setSectionEnabled(guardianFields, isGuardian);
    setSectionEnabled(selfFields, !isGuardian);
}

roleSelect.addEventListener("change", updateRoleFields);
applicantSelect.addEventListener("change", updateApplicantFields);

updateRoleFields();
</script>

</body>
</html>