if (document.querySelector(".slide-thumbs")) {
	var swiperCard = new Swiper(".slide-thumbs", {
		slidesPerView: 1,
		spaceBetween: 0,
		speed: 500,
		navigation: {
			nextEl: ".card-imovel .inner-next",
			prevEl: ".card-imovel .inner-prev",
		},
		nested: true
	});
}