<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST')
{
	if ( !empty($_POST['id']) && is_numeric($_POST['id']) && !empty($_POST['table']) && is_numeric($_POST['value']) )
	{
		$ID 		= $_POST['id'];
		$__TABLE__ 	= $_POST['table'];
		$VALUE 	    = $_POST['value'];

        $update = $db->query("UPDATE {$tables[$__TABLE__]} SET status={$VALUE} WHERE id={$ID}");

        echo json_encode(['error'=> $update ? 'false' : 'true', 'value'=>$VALUE]);

	} else echo json_encode(['error'=>'true']);

} else echo json_encode(['error'=>'true']);