<?php

function altera_ext_webp($file) {
	if ($file) {
		return str_replace(['jpg', 'png', 'gif'], 'webp', $file);
	}else{
		return "invalid file";
	}
}


function altera_ext_jpg($file) {
	if ($file) {
		return str_replace(['webp', 'png', 'gif'], 'jpg', $file);
	}else{
		return "invalid file";
	}
}