<?php

function get_size_in_byte($size) {
	$size = trim((string) $size);
	if ($size === '') {
		return 0;
	}

	if (!preg_match('/^([0-9]+(?:[\.,][0-9]+)?)\s*([kmgt]?b?)?$/i', $size, $matches)) {
		return (int) $size;
	}

	$value = (float) str_replace(',', '.', $matches[1]);
	$unit = strtoupper($matches[2] ?? 'B');

	$multiplier = 1;
	switch ($unit) {
		case 'KB':
		case 'K': $multiplier = 1024; break;
		case 'MB':
		case 'M': $multiplier = 1048576; break;
		case 'GB':
		case 'G': $multiplier = 1073741824; break;
	}

	return (int) round($value * $multiplier);
}

function upload($upload_name, $save_path, $max_file_size, $whitelist=[], $blacklist=[], $overwrite=false, $rename='md5') {
	$postMaxSizeBytes = get_size_in_byte(ini_get('post_max_size'));
	if ($postMaxSizeBytes > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $postMaxSizeBytes) {
		return ['false', 'POST exceeded maximum allowed size.'];
	}

	$max_file_size_in_bytes = get_size_in_byte($max_file_size);

	// Other variables
	$MAX_FILENAME_LENGTH = 260;
    
	$uploadErrors = [
        0=>'There is no error, the file uploaded with success',
        1=>'The uploaded file exceeds the upload_max_filesize directive in APP.ini',
        2=>'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
        3=>'The uploaded file was only partially uploaded',
        4=>'Upload not completed',
        6=>'Temporary folder not found'
	];

	// Validate the upload
	if (!isset($_FILES[$upload_name]))
		return ['false','No upload found in \$_FILES for ' . $upload_name];
	else if (isset($_FILES[$upload_name]['error']) && $_FILES[$upload_name]['error'] != 0)
		return ['false',$uploadErrors[$_FILES[$upload_name]['error']]];
	else if (!isset($_FILES[$upload_name]['tmp_name']) || !@is_uploaded_file($_FILES[$upload_name]['tmp_name']))
		return ['false','Upload inválido'];
	else if (!isset($_FILES[$upload_name]['name']))
		return ['false','Arquivo inválido (noname).'];

	$fileTmpName = $_FILES[$upload_name]['tmp_name'];
	$fileSize = @filesize($fileTmpName);
	if (!$fileSize || $fileSize > $max_file_size_in_bytes) {
		return ['false', 'Tamanho ultrapassado (' . strtoupper($max_file_size) . ')'];
	}
	if ($fileSize <= 0) {
		return ['false', 'Arquivo inválido (0 byte)'];
	}

	// Validate file name (for our purposes we'll just remove invalid characters)
	$file_name = strtolower(basename($_FILES[$upload_name]['name']));
	$file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

	// Rename the file to be save
	if ($rename) {
		switch($rename) {
			case 'md5':
				$info = pathinfo($file_name);
				$file_name = strtolower(md5($file_name. time()).'.'.$info['extension']);
			break;
			default:
			$info = pathinfo($file_name);
			$file_name = strtolower($rename.'.'.$info['extension']);
		}
		$file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
	}

	// Validate file name (for our purposes we'll just remove invalid characters)
	if (strlen($file_name) == 0 || strlen($file_name) > $MAX_FILENAME_LENGTH) return ['false','Nome inválido'];

	// Validate that we won't over-write an existing file
	if (!$overwrite && file_exists($save_path . $file_name)) {
		return ['false', 'Este nome já esta sendo usado'];
	}

	// Validate file extension
	if ($whitelist && !in_array($file_extension, $whitelist)) {
		return ['false', 'Extensão inválida'];
	}
	if ($blacklist && in_array($file_extension, $blacklist)) {
		return ['false', 'Extensão inválida'];
	}

	// Verify! Upload the file
	if (!move_uploaded_file($fileTmpName, $save_path . $file_name)) {
		return ['false', 'Não foi possível fazer o upload.'];
	}

	return ['true', $file_name, $fileSize];
}


if (!function_exists('upload_save_img_basic')) {
    function upload_save_img_basic($field, $new_name, $width, $height, $method = "fit", $quality = 80, $id = 0, $TABLE = null, $local = ROOT_UPLOADS_IMG)
    {
		global $db, $tables;

        require_once APP . 'Class/Class.imagem.php';

        $extensao = strtolower(pathinfo($_FILES[$field]["name"] ?? '', PATHINFO_EXTENSION));
			$tableName = $TABLE && isset($tables[$TABLE]) ? $tables[$TABLE] : $TABLE;

        if ($extensao != 'svg') {
            $upload_temp = upload($field, TEMP, MAX_SIZE);

            if ($upload_temp[0] == 'true') {
                if ($extensao == 'jpeg') {
                    $extensao = 'jpg';
                }

                $fileName = $upload_temp[1];
                $fileNewName = $new_name . '-' . rand(0, 9999);

                $image = new Image(TEMP . $fileName);
                $image->setPathToTempFiles(TEMP);
                $image->resize($width, $height, $method, 'c', 'c', $quality, 'webp');
                $image->save($local . $fileNewName, '', 'webp');

                $image->resize($width, $height, $method, 'c', 't', $quality, $extensao);
                $image->save($local . $fileNewName, '', $extensao);

                $fileNewName = $fileNewName . '.' . $extensao;

				if ($tableName && $id) {
					$db->update($tableName, [$field => $fileNewName], ['id' => $id]);
                }

                @unlink(TEMP . $fileName);
				return true;
            }

			return false;
        } else {
            $fileNewName = $new_name . '-' . rand(0, 9999);
            $upload_temp = upload($field, $local, MAX_SIZE, null, null, false, $fileNewName);

            $fileNewName = $fileNewName . '.' . $extensao;

			if ($tableName && $id) {
				$db->update($tableName, [$field => $fileNewName], ['id' => $id]);
            }

			return $upload_temp[0] === 'true';
        }
    }
}