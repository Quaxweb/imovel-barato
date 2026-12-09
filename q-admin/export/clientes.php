<?php
require __DIR__ . "/../config.php";

$data = date("d/m/Y");

header('Content-type: text; charset=utf-8');
header('Content-Disposition: attachment; filename=clientes-'.$data.'.csv');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');

$query = $db->get_results("SELECT nome, email FROM ".$tables['CLIENTES']." ORDER BY nome ASC");


if ( is_numeric($_GET['emp']) )
{
	$WHERE = ($_GET["emp"] ? "WHERE ci.imovel=".$_GET["emp"]:"");

	$query = $db->get_results("SELECT 
		c.nome,
		c.email,
		ci.imovel 
		FROM ".$tables['CLIENTES']." c LEFT JOIN ".$tables['CLIENTES_IMOVEIS']." ci
		ON c.id=ci.id_cliente $WHERE ORDER BY c.nome ASC");
}


// mb_convert_encoding($str, 'UTF-8', 'ISO-8859-1');

$list[0] = "NOME;EMAIL";
$i = 1;
foreach($query as $rs) {
	$list[$i] = utf8_decode($rs->nome)." ; ".utf8_decode($rs->email);
	$i++;
}
print implode("\r\n",$list);