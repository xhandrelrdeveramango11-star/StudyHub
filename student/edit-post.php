<?php
// Editing reuses the create form: create-post.php reads $edit_id.
$edit_id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if (!$edit_id) { header('Location: my-posts.php'); exit; }
require __DIR__ . '/create-post.php';
