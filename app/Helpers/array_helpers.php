<?php

if (! function_exists('validElement')) {

	function validElement($element) {
	    return strlen($element) > 0;
	}
}

if (! function_exists('removeBlankElement')) {

	function removeBlankElement($array) {
		return array_values(array_filter($array, "validElement"));
	}
}