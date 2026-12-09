$(document).ready(function(){	
	
    let $elm_ga = $(".g-analytics");

    $.ajax({
        type: "POST",
        url: HTTP_GESTOR + "ajax/ajax-get-analytics-api.php",

        beforeSend: function() {
            // $elm_ga.html('Carregando informações, aguarde...');
        },

        success: function(content) {
            $elm_ga.empty();
            $elm_ga.html(content);
        },

        error: function(txt) {
            $elm_ga.html('Não foi possível carregar as informações de acesso.');
        }
    });

});