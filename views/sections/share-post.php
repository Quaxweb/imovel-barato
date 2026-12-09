<div class="share-post animation_bottom">
	<!-- <a href="<?//=$URL_POST; ?>" onclick="copyToClipboard(event, this)" >
		<?//=getImg('icons/back.svg'); ?>
		Copiar link
	</a> -->

	<a target="_blank" href="https://www.linkedin.com/sharing/share-offsite/?url=<?=$URL_POST; ?>" title="Compartilhar no LinkedIn" rel="noopener noreferrer">
		<i class="fa fa-linkedin"></i> 
	</a>

	<a target="_blank" href="https://api.whatsapp.com/send?text=<?=urlencode($qBlog->titulo)?>+-+<?=$URL_POST; ?>" title="Compartilhar no WhatsApp" rel="noopener noreferrer">
		<i class="fa fa-whatsapp"></i>
	</a>

	<a target="_blank" href="https://www.facebook.com/sharer/sharer.php?u=<?=$URL_POST; ?>" title="Compartilhar no Facebook" rel="noopener noreferrer">
		<i class="fa fa-facebook"></i> 
	</a>

	<a target="_blank" href="https://x.com/intent/tweet?text=<?=urlencode($qBlog->titulo);?>&url=<?=$URL_POST; ?>" title="Compartilhar no X" rel="noopener noreferrer">
		<svg viewBox="0 0 24 24" width="21px" height="22px"><g><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path></g></svg>
	</a>
</div>


<!-- <script>
	function copyToClipboard(event, element) {
		event.preventDefault();
		const url = element.href;

		navigator.clipboard.writeText(url).then(function() {

			Swal.fire({
				toast: true,
				position: 'top-end',
				icon: 'success',
				title: 'Link copiado!',
				showConfirmButton: false,
				timer: 3000,
				timerProgressBar: true
			});

		}).catch(function(err) {
			msgAlert("Erro ao copiar o link: " + err);
		});
	}
</script> -->