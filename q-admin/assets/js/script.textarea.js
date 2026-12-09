(function($){
	

	let MODE_SKIN, CONTENT_STYLE;

	if (localStorage.theme == "dark"){
		MODE_SKIN = "dark";
		CONTENT_STYLE = "blockquote { background-color: #1e2538; padding: 20px 25px; border-left: 5px solid #9d9b93; color: #b0b5c0; margin: 20px 0; border-radius: 0 6px 6px 0; } blockquote p { margin-bottom: 0; }";
	}
	else
	{
		MODE_SKIN = "lightgray";
		CONTENT_STYLE = "blockquote { background-color: #f1f2f0; padding: 20px 25px; border-left: 5px solid #9d9b93; color: #555; margin: 20px 0; border-radius: 0 6px 6px 0; } blockquote p { margin-bottom: 0; }";
	}



	$(window).on('load', function () {
		// TEXTAREA
		$('textarea.tinymce').tinymce({
			script_url : HTTP_GESTOR + 'tinymce/tinymce.min.js',
			language: "pt_BR",
			skin: MODE_SKIN,
			height: 550,
			image_advtab: true,
			relative_urls: false,
			nonbreaking_force_tab: true,
			paste_data_images: true,
			paste_as_text: true,
			content_style: CONTENT_STYLE,
			menu: {
				//file	: {title : 'File'  , items : 'newdocument'},
				edit	: {title : 'Edit'  , items : 'undo redo | cut copy paste pastetext | selectall'},
				insert 	: {title : 'Insert', items : 'link media | template hr'},
				view	: {title : 'View'  , items : 'visualaid'},
				format 	: {title : 'Format', items : 'bold italic underline strikethrough superscript subscript | formats | removeformat'},
				table	: {title : 'Table' , items : 'inserttable tableprops deletetable | cell row column'},
				tools	: {title : 'Tools' , items : 'spellchecker code'}
			},
			plugins: [ "advlist autolink link image code table media nonbreaking paste searchreplace responsivefilemanager" ],
			toolbar1: "undo redo | styleselect | bold italic | alignleft aligncenter alignright | bullist numlist blockquote | link image media code table | responsivefilemanager",

			external_filemanager_path: HTTP_GESTOR+"filemanager/",
			filemanager_crossdomain: true,
			filemanager_title:"Inserir Mídias" ,
			external_plugins: { "filemanager" : HTTP_GESTOR+"filemanager/plugin.min.js"}
		});


		$('textarea.tinymce-small').tinymce({
			script_url : HTTP_GESTOR + 'tinymce/tinymce.min.js',
			language: "pt_BR",
			skin: MODE_SKIN,
			height: 300,
			image_advtab: true,
			relative_urls: false,
			nonbreaking_force_tab: true,
			paste_data_images: true,
			paste_as_text: true,
			content_style: CONTENT_STYLE,
			menu: {
				//file	: {title : 'File'  , items : 'newdocument'},
				edit	: {title : 'Edit'  , items : 'undo redo | cut copy paste pastetext | selectall'},
				insert 	: {title : 'Insert', items : 'link media | template hr'},
				view	: {title : 'View'  , items : 'visualaid'},
				format 	: {title : 'Format', items : 'bold italic underline strikethrough superscript subscript | formats | removeformat'},
				table	: {title : 'Table' , items : 'inserttable tableprops deletetable | cell row column'},
				tools	: {title : 'Tools' , items : 'spellchecker code'}
			},
			plugins: [ "advlist autolink link image code table media nonbreaking paste searchreplace responsivefilemanager" ],
			toolbar1: "undo redo | styleselect | bold italic | alignleft aligncenter alignright | bullist numlist blockquote | link image media code table | responsivefilemanager",

			external_filemanager_path: HTTP_GESTOR+"filemanager/",
			filemanager_crossdomain: true,
			filemanager_title:"Inserir Mídias" ,
			external_plugins: { "filemanager" : HTTP_GESTOR+"filemanager/plugin.min.js"}
		});


		$('textarea.tinymce-basic').tinymce({
			script_url : HTTP_GESTOR + 'tinymce/tinymce.min.js',
			language: "pt_BR",
			skin: MODE_SKIN,
			height: 200,
			image_advtab: true,
			relative_urls: false,
			nonbreaking_force_tab: true,
			paste_data_images: true,
			paste_as_text: true,
			content_style: CONTENT_STYLE,
			menu: {
				format 	: {title : 'Format', items : 'bold italic underline strikethrough superscript subscript | formats | removeformat'},
				tools	: {title : 'Tools' , items : 'spellchecker code'}
			},
			plugins: [ "advlist autolink link image code table media nonbreaking paste searchreplace responsivefilemanager" ],
			toolbar1: "styleselect | bold italic | alignleft aligncenter alignright | blockquote",
		});
	});
})(window.jQuery);