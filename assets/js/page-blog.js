document.addEventListener('DOMContentLoaded', () => {
    const dropdown = document.querySelector('.dropdown');

    // Abre/fecha ao clicar no botão
    dropdown.addEventListener('click', (e) => {
        e.stopPropagation(); // Impede o clique de subir
        dropdown.classList.toggle('is-active');
    });

    // Fecha ao clicar fora do dropdown
    document.addEventListener('click', (e) => {
        if (dropdown.classList.contains('is-active')) {
            dropdown.classList.remove('is-active');
        }
    });
});
