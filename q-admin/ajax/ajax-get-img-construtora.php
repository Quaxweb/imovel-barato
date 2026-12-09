<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST')
{
	if ( !empty($_POST['id']) && is_numeric($_POST['id']) )
	{
		$ID	= $_POST['id'];

        $IMG = $db->get_var("SELECT logotipo FROM {$tables['CONSTRUTORAS']} WHERE id='{$ID}'");

        echo json_encode(['error'=> 'false', 'img'=>$IMG]);

	} else echo json_encode(['error'=>'true']);

} else echo json_encode(['error'=>'true']);