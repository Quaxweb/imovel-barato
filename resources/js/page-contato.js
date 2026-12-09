(function($){
	$(document).ready(function()
	{

		// SEND FORM
		$('#form-contato').submit(function(e) {
			e.preventDefault();
			sendForm(this, 'send-contato.php').catch(console.error);
		});

	});

})(window.jQuery);