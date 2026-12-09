<?php

// FORMAT DATE
function formatDate($date, $format='reverse', $extra=false) {
	if($date != '0000-00-00') return ($format=='reverse'?implode('-',array_reverse(explode('/',$date))):implode('/',array_reverse(explode('-',$date))));
	elseif($extra) return $extra;
}

// FORMAT DATE BASIC
if (! function_exists('data')) {

	function data($date, $format = null){
		if( $date == '0000-00-00' || $date == '0000-00-00 00:00:00' || empty($date) ) {
			return '';
		}

		$defaultFormat = defined('DATETIME_FORMAT') ? DATETIME_FORMAT : 'd/m/Y';
		$formatToUse = (is_string($format) && trim($format) !== '') ? $format : $defaultFormat;

		return date($formatToUse, strtotime($date));
	}
}

function get_mes($selected=NULL, $rtn='value') {

	if ($selected !== NULL) {
		$selected = str_pad($selected, 2, '0', STR_PAD_LEFT);
	}
	
	$array = [
		'01' => 'Janeiro',
		'02' => 'Fevereiro', 
		'03' => 'Março',
		'04' => 'Abril',
		'05' => 'Maio',
		'06' => 'Junho',
		'07' => 'Julho',
		'08' => 'Agosto',
		'09' => 'Setembro',
		'10' => 'Outubro',
		'11' => 'Novembro',
		'12' => 'Dezembro'
	];

	$_html = [];

	if ($rtn == 'value') {
		foreach($array as $id => $txt) if($id==$selected) $_html[] = $txt;
	} else {
		foreach($array as $id => $txt) $_html[] = '<option value="'.$id.'" '.($id==$selected&&$selected!=NULL?'selected="selected"':false).'>'.$txt.'</option>';
	}
	return implode("\n",$_html);
}