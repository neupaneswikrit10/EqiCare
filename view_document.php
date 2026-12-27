<?php
session_start();
require_once dirname(__DIR__) . "/db.php";

if (
    empty($_SESSION["admin_logged_in"]) ||
    empty($_SESSION["admin_id"])
) {
    http_response_code(403);
    exit("Access denied.");
}

$userId = filter_input(INPUT_GET, "user_id", FILTER_VALIDATE_INT);
$type = $_GET["type"] ?? "";

if (!$userId || !in_array($type, [
    "disability",
    "guardian_citizenship",
    "donor_citizenship"
], true)) {
    http_response_code(400);
    exit("Invalid document request.");
}

if ($type === "disability") {
    $sql = "SELECT r.document_path AS document_path
            FROM recipient_details r
            JOIN users u ON u.user_id = r.user_id
            WHERE r.user_id = ? AND u.role = 'recipient'";

} elseif ($type === "guardian_citizenship") {
    $sql = "SELECT r.guardian_citizenship_document_path AS document_path
            FROM recipient_details r
            JOIN users u ON u.user_id = r.user_id
            WHERE r.user_id = ? AND u.role = 'recipient'";

} else {
    $sql = "SELECT d.citizenship_document_path AS document_path
            FROM donor_details d
            JOIN users u ON u.user_id = d.user_id
            WHERE d.user_id = ? AND u.role = 'donor'";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (empty($row["document_path"])) {
    http_response_code(404);
    exit("Document not found.");
}

$privateFolder = realpath(dirname(__DIR__) . "/private_uploads");
$filePath = realpath(dirname(__DIR__) . "/" . $row["document_path"]);

if (
    !$privateFolder ||
    !$filePath ||
    strpos($filePath, $privateFolder . DIRECTORY_SEPARATOR) !== 0 ||
    !is_file($filePath)
) {
    http_response_code(404);
    exit("Document unavailable.");
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($filePath);

$allowed = ["image/jpeg", "image/png", "image/webp"];

if (!in_array($mime, $allowed, true)) {
    http_response_code(415);
    exit("Unsupported document format.");
}

header("Content-Type: " . $mime);
header("Content-Length: " . filesize($filePath));
header("Content-Disposition: inline");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store, private");

readfile($filePath);
exit;