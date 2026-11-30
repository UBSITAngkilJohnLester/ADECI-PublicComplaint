<?php
function jpeg_orientation(string $exif): int
{
	if (substr($exif, 0, 6) !== "Exif\0\0") {
		return 1;
	}
	$tiff = substr($exif, 6);
	if (strlen($tiff) < 8) {
		return 1;
	}

	$order = substr($tiff, 0, 2);
	if ($order === 'II') {
		$short = 'v';
		$long = 'V';
	} elseif ($order === 'MM') {
		$short = 'n';
		$long = 'N';
	} else {
		return 1;
	}

	$ifd = unpack($long . 'o', substr($tiff, 4, 4))['o'];
	if ($ifd + 2 > strlen($tiff)) {
		return 1;
	}

	$count = unpack($short . 'c', substr($tiff, $ifd, 2))['c'];
	for ($i = 0; $i < $count; $i++) {
		$entry = $ifd + 2 + $i * 12;
		if ($entry + 12 > strlen($tiff)) {
			return 1;
		}
		$tag = unpack($short . 't', substr($tiff, $entry, 2))['t'];
		if ($tag === 0x0112) {
			$value = unpack($short . 'v', substr($tiff, $entry + 8, 2))['v'];
			return ($value >= 1 && $value <= 8) ? $value : 1;
		}
	}
	return 1;
}

// a tiny EXIF block that holds only the rotation flag
function orientation_exif_segment(int $orientation): string
{
	$payload = "Exif\0\0"
		. "II*\0" . pack('V', 8)
		. pack('v', 1)
		. pack('v', 0x0112) . pack('v', 3) . pack('V', 1) . pack('v', $orientation) . "\0\0"
		. pack('V', 0);

	return "\xFF\xE1" . pack('n', strlen($payload) + 2) . $payload;
}

function strip_jpeg_metadata(string $tmp, string $dest): bool
{
	$data = @file_get_contents($tmp);
	if ($data === false || substr($data, 0, 2) !== "\xFF\xD8") {
		return false;
	}

	$orientation = 1;
	$body = '';
	$pos = 2;
	$len = strlen($data);

	while ($pos + 4 <= $len) {
		if ($data[$pos] !== "\xFF") {
			return false;                       // not a valid JPEG
		}
		$marker = ord($data[$pos + 1]);

		if ($marker === 0xFF) {                 // padding byte
			$pos++;
			continue;
		}
		if ($marker === 0xDA) {                 // start of the picture data: copy the rest as it is
			$body .= substr($data, $pos);
			break;
		}
		if ($marker === 0xD9) {                 // end of image
			$body .= "\xFF\xD9";
			break;
		}
		if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) {   // markers with no length
			$body .= substr($data, $pos, 2);
			$pos += 2;
			continue;
		}

		$segLen = unpack('n', substr($data, $pos + 2, 2))[1];
		$segment = substr($data, $pos, 2 + $segLen);
		if (strlen($segment) < 2 + $segLen) {
			return false;                       // cut-off file
		}

		if ($marker === 0xE1) {                 // EXIF / XMP: remember the rotation, drop the rest
			$found = jpeg_orientation(substr($segment, 4));
			if ($found > 1) {
				$orientation = $found;
			}
		} elseif ($marker === 0xED || $marker === 0xFE) {
			// IPTC and comments: dropped
		} else {
			$body .= $segment;                  // everything else (picture tables, colours) stays
		}

		$pos += 2 + $segLen;
	}

	if ($body === '') {
		return false;
	}

	$out = "\xFF\xD8" . ($orientation > 1 ? orientation_exif_segment($orientation) : '') . $body;
	return file_put_contents($dest, $out) !== false;
}

function save_clean_image(string $tmp, string $ext, string $dest): bool
{
	if ($ext === 'jpg' || $ext === 'jpeg') {
		return strip_jpeg_metadata($tmp, $dest);
	}

	// PNG and WEBP: saved as they are
	return move_uploaded_file($tmp, $dest);
}
?>