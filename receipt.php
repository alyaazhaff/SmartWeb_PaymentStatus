<?php
// Menampilkan file bukti pembayaran. Hanya admin yang sudah login yang bisa membukanya.
require "includes/init.php";

$id = (int)($_GET['id'] ?? 0);
$row = one(q($conn, "SELECT file_bukti FROM payments WHERE id = ?", "i", [$id]));
if (!$row || !$row['file_bukti']) { http_response_code(404); exit("Bukti tidak ditemukan."); }

$path = __DIR__ . "/uploads/" . basename($row['file_bukti']);
if (!is_file($path)) { http_response_code(404); exit("File bukti tidak ada di server."); }

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true)) { http_response_code(403); exit; }
header("Content-Type: " . $mime);
header("Content-Disposition: inline; filename=\"bukti-" . $id . "." . pathinfo($path, PATHINFO_EXTENSION) . "\"");
header("X-Content-Type-Options: nosniff");
readfile($path);
