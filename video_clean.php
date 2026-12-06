<?php
// Video helpers for complaint uploads.
//
// If ffmpeg is installed on the server, long videos are cut down to the first
// VIDEO_MAX_SECONDS and hidden info (like the GPS location) is removed.
// If ffmpeg is NOT installed, the length is read from the file itself and a video
// that is too long is rejected instead of cut.

if (!defined('VIDEO_MAX_SECONDS')) {
	define('VIDEO_MAX_SECONDS', 20);
}
if (!defined('VIDEO_MAX_MB')) {
	define('VIDEO_MAX_MB', 30);
}
// On Windows (XAMPP) you can set the full path in dbconn.php, for example:
// define('FFMPEG_PATH', 'C:\\ffmpeg\\bin\\ffmpeg.exe');
if (!defined('FFMPEG_PATH')) {
	define('FFMPEG_PATH', 'ffmpeg');
}
if (!defined('FFPROBE_PATH')) {
	define('FFPROBE_PATH', 'ffprobe');
}

// true if the program can be run on this server
function video_tool_ok($tool)
{
	static $cache = [];
	if (isset($cache[$tool])) {
		return $cache[$tool];
	}

	$ok = false;
	$disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
	if (function_exists('exec') && !in_array('exec', $disabled)) {
		exec(escapeshellarg($tool) . ' -version 2>&1', $out, $code);
		$ok = ($code === 0);
	}
	return $cache[$tool] = $ok;
}

// reads the length from an mp4 / mov file (no ffmpeg needed)
function mp4_duration($file)
{
	$f = @fopen($file, 'rb');
	if (!$f) {
		return null;
	}

	$size = filesize($file);
	$pos = 0;
	$result = null;

	while ($pos + 8 <= $size) {
		fseek($f, $pos);
		$head = fread($f, 8);
		if (strlen($head) < 8) {
			break;
		}
		$len = unpack('N', substr($head, 0, 4))[1];
		$type = substr($head, 4, 4);
		$headerSize = 8;

		if ($len == 1) {
			$big = fread($f, 8);
			if (strlen($big) < 8) {
				break;
			}
			$len = unpack('N', substr($big, 0, 4))[1] * 4294967296 + unpack('N', substr($big, 4, 4))[1];
			$headerSize = 16;
		} elseif ($len == 0) {
			$len = $size - $pos;
		}
		if ($len < $headerSize) {
			break;
		}

		if ($type === 'moov') {
			$result = mp4_read_mvhd($f, $pos + $headerSize, $pos + $len);
			break;
		}
		$pos += $len;
	}

	fclose($f);
	return $result;
}

// looks for the "mvhd" box inside "moov" and returns seconds
function mp4_read_mvhd($f, $start, $end)
{
	$pos = $start;
	while ($pos + 8 <= $end) {
		fseek($f, $pos);
		$head = fread($f, 8);
		if (strlen($head) < 8) {
			return null;
		}
		$len = unpack('N', substr($head, 0, 4))[1];
		$type = substr($head, 4, 4);
		if ($len < 8) {
			return null;
		}

		if ($type === 'mvhd') {
			$version = ord(fread($f, 1));
			fread($f, 3); // flags
			if ($version == 1) {
				fread($f, 16); // created, modified
				$timescale = unpack('N', fread($f, 4))[1];
				$d = fread($f, 8);
				$duration = unpack('N', substr($d, 0, 4))[1] * 4294967296 + unpack('N', substr($d, 4, 4))[1];
			} else {
				fread($f, 8); // created, modified
				$timescale = unpack('N', fread($f, 4))[1];
				$duration = unpack('N', fread($f, 4))[1];
			}
			return $timescale > 0 ? $duration / $timescale : null;
		}
		$pos += $len;
	}
	return null;
}

// length in seconds, or null if it cannot be read
function video_duration($file, $ext)
{
	if (video_tool_ok(FFPROBE_PATH)) {
		$cmd = escapeshellarg(FFPROBE_PATH) . ' -v error -show_entries format=duration -of csv=p=0 ' . escapeshellarg($file) . ' 2>&1';
		exec($cmd, $out, $code);
		$value = trim($out[0] ?? '');
		if ($code === 0 && is_numeric($value)) {
			return (float) $value;
		}
	}

	if ($ext == 'mp4' || $ext == 'mov') {
		return mp4_duration($file);
	}
	return null;
}

// Saves a checked video. Returns true, or a message to show the resident.
function save_clean_video($tmp, $ext, $dest)
{
	$length = video_duration($tmp, $ext);
	if ($length === null) {
		return "We could not read the length of that video. Please try another one.";
	}

	if (video_tool_ok(FFMPEG_PATH)) {
		// keep the first seconds only, copy the video as it is (fast), drop hidden info
		$cmd = escapeshellarg(FFMPEG_PATH) . ' -y -i ' . escapeshellarg($tmp)
			. ' -t ' . (int) VIDEO_MAX_SECONDS
			. ' -map 0:v:0 -map 0:a:0? -map_metadata -1 -c copy -movflags +faststart '
			. escapeshellarg($dest) . ' 2>&1';
		exec($cmd, $out, $code);

		if ($code !== 0 || !is_file($dest) || filesize($dest) == 0) {
			if (is_file($dest)) {
				unlink($dest);
			}
			return "That video could not be processed. Please try another one.";
		}
		return true;
	}

	// no ffmpeg on this server: it cannot be cut, so a long video is refused
	if ($length > VIDEO_MAX_SECONDS + 0.5) {
		return "The video must be " . VIDEO_MAX_SECONDS . " seconds or shorter.";
	}
	if (!move_uploaded_file($tmp, $dest)) {
		return "That file could not be saved.";
	}
	return true;
}
