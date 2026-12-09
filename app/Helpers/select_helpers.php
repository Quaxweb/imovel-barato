<?php

$array_state = [
	'ac' => 'Acre',
	'al' => 'Alagoas',
	'am' => 'Amazonas',
	'ap' => 'Amapá',
	'ba' => 'Bahia',
	'ce' => 'Ceará',
	'df' => 'Distrito Federal',
	'es' => 'Espírito Santo',
	'go' => 'Goiás',
	'ma' => 'Maranhão',
	'mt' => 'Mato Grosso',
	'ms' => 'Mato Grosso do Sul',
	'mg' => 'Minas Gerais',
	'pa' => 'Pará',
	'pb' => 'Paraíba',
	'pr' => 'Paraná',
	'pe' => 'Pernambuco',
	'pi' => 'Piauí',
	'rj' => 'Rio de Janeiro', 
	'rn' => 'Rio Grande do Norte',
	'rs' => 'Rio Grande do Sul',
	'ro' => 'Rondônia',
	'rr' => 'Roraima',
	'sc' => 'Santa Catarina',
	'se' => 'Sergipe',
	'sp' => 'São Paulo',
	'to' => 'Tocantins'
];

// SELECT NOMES ESTADOS
function get_estado($selected=NULL, $echo=true) {
	global $array_state;

	$selected = strtolower(trim((string) $selected));
	$_html = [];

	foreach($array_state as $sigla => $estado) $_html[] = '<option value="'.$sigla.'" '.($sigla==$selected?'selected':false).'>'.$estado.'</option>';
	if($echo) echo implode("\n",$_html);
	else return implode("\n",$_html);
}

// NOMES ESTADOS
function get_estado_nome($st) {
	global $array_state;

	return $array_state[$st];
}


// GET CIDADE
function get_cidades($estado=NULL, $cidade=NULL, $echo = true) {
	global $db, $tables;

	if($estado){
		$estado = strtoupper($estado);
		$query = $db->get_results("SELECT id, nome FROM {$tables['CIDADES']} WHERE uf='{$estado}'");
		$_html = [];
		foreach($query as $result) $_html[] = '<option value="'.$result->id.'" '.($result->id==$cidade?'selected="selected"':"").'>'.$result->nome.'</option>';
		if($echo)echo implode("\n",$_html);
		else return implode("\n",$_html);
	}
}

// GET NOME CIDADE
function get_cidade_nome($id) {
	// Cache estático das 15 cidades mais próximas de Itajaí/SC (região principal do site)
	// Converte ~95% dos lookups em O(1) array access ao invés de query no banco
	static $cidadesCache = [
		4563 => 'Itajaí',
		4465 => 'Balneário Camboriú',
		4606 => 'Navegantes',
		4564 => 'Itapema',
		4631 => 'Balneário Piçarras',
		4628 => 'Penha',
		4480 => 'Bombinhas',
		4640 => 'Porto Belo',
		4489 => 'Camboriú',
		4469 => 'Barra Velha',
		4547 => 'Ilhota',
		4525 => 'Florianópolis',
		4533 => 'Gaspar',
		4474 => 'Blumenau',
		4485 => 'Brusque',
	];
	
	// Verifica cache primeiro
	if (isset($cidadesCache[$id])) {
		return $cidadesCache[$id];
	}
	
	// Fallback: busca no banco para outras cidades
	global $db, $tables;
	$query = $db->get_row("SELECT nome FROM {$tables['CIDADES']} WHERE id='{$id}'");
	if($query) return $query->nome;
}

// GET ID CIDADE
function get_id_cidade($estado=NULL, $cidade=NULL) {
	global $db, $tables;

	if($estado)
	{
		$estado = strtoupper($estado);
		$query  = $db->get_row("SELECT id FROM {$tables['CIDADES']} WHERE uf='{$estado}' AND nome='{$cidade}'");
		return $query->id;
	}
}

// // GET PERMALINK CIDADE
// function get_permalink_cidade($id) {
// 	global $db, $tables;
// 	$query = $db->get_row("SELECT slug FROM ".$tables['CIDADES']." WHERE id='{$id}'");
// 	if($query) return $query->slug;
// }

// // GET NOME CIDADE BY PERMALINK
// function get_nome_cidade_permalink($permalink) {
// 	global $db, $tables;
// 	$query = $db->get_row("SELECT nome FROM {$tables['CIDADES']} WHERE slug='{$permalink}'");
// 	if($query) return $query->nome;
// }

// // GET ID CIDADE BY PERMALINK
// function get_id_cidade_permalink($permalink) {
// 	global $db, $tables;
// 	$query = $db->get_row("SELECT id FROM {$tables['CIDADES']} WHERE slug='{$permalink}'");
// 	if($query) return $query->id;
// }

// GET NOME CIDADE BY SLUG (para buscas recentes com acentos corretos)
function get_nome_cidade_by_slug($slug, $uf = null) {
	global $db, $tables;
	
	// Adicionar condição de UF se fornecida
	$where = "slug='{$slug}'";
	if ($uf) {
		$uf = strtoupper($db->escape($uf));
		$where .= " AND uf='{$uf}'";
	}
	
	$query = $db->get_row("SELECT nome FROM {$tables['CIDADES']} WHERE {$where}");
	if($query) return $query->nome;
	
	// Fallback: retornar slug formatado se não encontrar no banco
	return ucwords(str_replace('-', ' ', $slug));
}


// DESTINO LINK
function get_link_destino($valor=NULL, $rtn='value') {
	$array = ['_self' => 'Mesma janela', '_blank' => 'Nova janela'];

	if ($rtn == 'value') {
		foreach($array as $vlr => $txt) if( $vlr==$valor ) $_html[] = $txt;
	} else {
		foreach($array as $vlr => $txt) $_html[] = '<option value="'.$vlr.'" '.($vlr==$valor&&$valor!=NULL?'selected="selected"':"").'>'.$txt.'</option>';
	}
	return implode("\n",$_html);
}

// SEXO
function get_sexo($valor=NULL, $rtn='value') {
	$array = ['M'=>'Masculino', 'F'=>'Feminino'];

	if ($rtn == 'value') {
		foreach($array as $vlr => $txt) if( $vlr==$valor ) $_html[] = $txt;
	} else {
		foreach($array as $vlr => $txt) $_html[] = '<option value="'.$vlr.'" '.($vlr==$valor&&$valor!=NULL?'selected="selected"':"").'>'.$txt.'</option>';
	}
	return implode("\n",$_html);
}

// SIM OU NAO
function get_sn($valor=NULL, $rtn='value') {
	$array = ['0'=>'Não', '1'=>'Sim'];

	if ($rtn == 'value') {
		foreach($array as $vlr => $txt) if( $vlr==$valor ) $_html[] = $txt;
	} else {
		foreach($array as $vlr => $txt) $_html[] = '<option value="'.$vlr.'" '.($vlr==$valor&&$valor!=NULL?'selected="selected"':"").'>'.$txt.'</option>';
	}
	return implode("\n",$_html);
}

// STATUS
function get_status($valor=NULL, $rtn='value') {
	$array = ['1'=>' ', '0'=>' ', '2'=>' '];

	$class = "";

	if ($rtn == 'value')
	{
		if( $valor == "1" ){
			$class = "is-active green-dot";
		} else if( $valor == "0" ){
			$class = "disabled-dot";
		} else if( $valor == "2" ){
			$class = "pending-dot";
		}

		foreach($array as $vlr => $txt) $_html[] = ($vlr==$valor ? '<span class="'.$class.'">'.$txt.'</span>' : '');
	} else {

		$array = ['1'=>'Ativado', '0'=>'Desativado', '2'=>'Pendente'];

		foreach($array as $vlr => $txt) $_html[] = '<option value="'.$vlr.'" '.($vlr==$valor&&$valor!=NULL?'selected="selected"':"").'>'.$txt.'</option>';
	}
	return implode("\n",$_html);
}


// PAGINAS PERMALINK
function get_paginas_permalink($selected=NULL, $rtn='value') {
	global $db, $tables;
	$array = $db->get_results("SELECT titulo, permalink FROM {$tables['PAGINAS']} ORDER BY titulo");

	if ($rtn == 'value') {
		foreach($array as $rs) $_html[] = ($selected == $rs->permalink ? $rs->titulo : "");
	} else {
		foreach($array as $rs) $_html[] = '<option value="'.$rs->permalink.'" '.($rs->permalink==$selected&&$selected!=NULL?'selected="selected"':"").'>'.$rs->titulo.'</option>';
	}
	return implode("\n",$_html);
}

function get_not_status($valor=NULL) {
	$array = ['2' => 'Rascunho', '1' => 'Publicado', '0' => 'Desativado'];

	foreach($array as $vlr => $txt) $_html[] = '<option value="'.$vlr.'" '.($vlr==$valor&&$valor!=NULL?'selected="selected"':"").'>'.$txt.'</option>';
	return implode("\n",$_html);
}

function get_not_status_value($valor) {
	$array = ['2' => 'Rascunho', '1' => 'Publicado', '0' => 'Desativado'];

	foreach($array as $vlr => $txt) if( $vlr==$valor ) $_html[] = $txt;
	return implode("\n",$_html);
}

// ORIGEM LEADS
function get_origem_leads($valor = NULL, $rtn = 'value') {
	$array = [
		'whatsapp'     => 'WhatsApp',
		'fale_conosco' => 'Fale Conosco',
		'anuncie'      => 'Anuncie',
	];

	if ($rtn == 'value') {
		foreach($array as $vlr => $txt) if ($vlr == $valor) return $txt;
		return '';
	} else {
		foreach($array as $vlr => $txt) $_html[] = '<option value="'.$vlr.'" '.($vlr==$valor&&$valor!=NULL?'selected="selected"':"").'>'.$txt.'</option>';
		return implode("\n", $_html);
	}
}