jQuery(document).ready(function($)
{   

    // OPEN SHARE BOX

    $(document).on('click', '.bt-share', function(e) {
        e.preventDefault();
        e.stopPropagation();

        // Busca o box-share-float no mesmo container
        const $shareBox = $(this).closest('.is-relative').find('.box-share-float');
        
        if ($shareBox.length > 0) {
            $shareBox.addClass('is-active');
        } else {
            // Fallback: busca no parent direto
            $(this).parent().find('.box-share-float').addClass('is-active');
        }
    });


    // CLOSE SHARE BOX

    $(document).on('click', '.box-share-float .bt-close-share-card', function(e) {
        e.preventDefault();
        e.stopPropagation();

        $(this).closest('.box-share-float').removeClass('is-active');
    });


    // CLOSE SHARE BOX ON CLICK OUTSIDE

    $(document).on('click', function(e) {
        const $shareBoxes = $('.box-share-float.is-active');
        if ($shareBoxes.length > 0) {
            $shareBoxes.each(function() {
                const $box = $(this);
                if (!$box.is(e.target) && $box.has(e.target).length === 0) {
                    $box.removeClass('is-active');
                }
            });
        }
    });


    // CLICK IN BUTTON INSIDE SHARE BOX SHOULD NOT CLOSE IT

    $(document).on('click', '.box-share-float .bt-link', function(e) {
        e.preventDefault();
        e.stopPropagation();

        // OPEN NEW WINDOW WITH CURRENT URL
        window.open($(this).data('link'), '_blank');
    });


    // PREVENT CARD LINK FROM BEING TRIGGERED WHEN CLICKING SHARE/FAVORITE

    $(document).on('click', '.bt-share, .bt-favorite', function(e) {
        e.stopPropagation();
    });


    // COPY TO CLIPBOARD FUNCTION

    $(document).on('click', '.bt-copy-link', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const url = $(this).data('link');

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
    });

});