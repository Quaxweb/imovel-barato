<?php

/*
|--------------------------------------------------------------------------
| SPECIFIC FUNCTIONS FOR 'BLOG'
|--------------------------------------------------------------------------
|
*/

function get_id_categoria_blog($cat)
{
	global $db, $tables;
	$id = $db->get_var("SELECT id FROM ".$tables['BLOG_CATEGORIAS']." WHERE permalink='{$cat}'");
	return $id;
}


function get_blog_cats_tag($selected=NULL)
{
	global $db, $tables;

	$_html = [];

	$query = $db->get_results("SELECT * FROM {$tables['BLOG_CATEGORIAS']} ORDER BY titulo ASC");

	$ids = explode('-', $selected ?? '');

	foreach($query as $rs) if( (in_array($rs->id, $ids)) ) $_html[] = '<div class="tag">'.$rs->titulo.'</div>';
	
	return implode("\n",$_html);
}


function get_categorias_blog_values($selected=NULL)
{
	global $db, $tables;

	$_html = [];

	$id = explode('-', $selected ?? '');
	$query = $db->get_results("SELECT id, titulo FROM ".$tables['BLOG_CATEGORIAS']);

	foreach($query AS $rs)
	{
		if( in_array($rs->id, $id) ) $_html[] = $rs->titulo;	
	}
	return implode(" - ",$_html);
}


function get_blog_imagens($id, $limit=5)
{
	global $db, $tables;

	if( empty($id) ) return false;

	$sql = "SELECT arquivo FROM {$tables['BLOG_IMG']} WHERE ativo=1 AND id_galeria='{$id}' ORDER BY ordem ASC";

	if( $limit == 1 ){
		$imagem = $db->get_var($sql);
		return $imagem;
	} 

	if( $limit > 1 ){
		$object = $db->get_results($sql." LIMIT {$limit}");
		return $object;
	}
}


function getPreviousNextBlog($id, $tipo)
{
	global $db, $tables;

	$chaveAtual = 0;
	$qProjetos 	= $db->get_results("SELECT id, permalink FROM {$tables['BLOG']} ORDER BY data DESC");

	if(count($qProjetos ?? []) > 0)
	{
		foreach ($qProjetos as $key => $projeto) {
			if ($projeto->id == $id) {
				$chaveAtual = $key;
				break;
			}
		}
	}

	if ($tipo == 'next')
	{
		if (count($qProjetos ?? []) == ($chaveAtual+1)) {
			return null;
		}
		return $qProjetos[($chaveAtual+1)]->permalink;

	} else {
		if (count($qProjetos ?? []) >= 2 && count($qProjetos ?? []) >= ($chaveAtual+1)) {
			return $qProjetos[($chaveAtual-1)]->permalink;
		}
		return null;
	}
}