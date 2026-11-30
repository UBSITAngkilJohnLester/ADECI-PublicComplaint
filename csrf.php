<?php 
function csrf_token(): string
{
	if (empty($_SESSION['csrf'])) {
		$_SESSION['csrf'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['csrf'];
}

function csrf_field(): string
{
	return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_check(): void
{
	$sent = $_POST['csrf'] ?? '';
	if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
		http_response_code(403);
		exit("Invalid request. Go back, refresh the page and try again.");
	}
}

?>