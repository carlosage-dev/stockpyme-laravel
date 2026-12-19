// =====================================================================
// VISOR DE FOTOS de la página de productos
// Al pulsar un botón con la cámara (class="boton-foto"), la foto se abre
// encima de la página en un <dialog> y el fondo se oscurece.
// Se cierra con la X, con la tecla Esc o pulsando fuera de la foto.
// =====================================================================
const visor = document.getElementById("visor-foto");
const imagen = document.getElementById("visor-imagen");
const titulo = document.getElementById("visor-titulo");

if (visor) {
    // 1. ABRIR: cada botón lleva en data-foto la dirección de la imagen y en data-titulo su texto
    document.querySelectorAll(".boton-foto").forEach(function (boton) {
        boton.addEventListener("click", function () {
            imagen.src = boton.dataset.foto;
            imagen.alt = "Foto de " + boton.dataset.titulo;
            titulo.textContent = boton.dataset.titulo;
            visor.showModal();      // modal: queda encima de todo y el fondo no se puede tocar
        });
    });

    // 2. CERRAR con la X
    visor.querySelector(".visor-cerrar").addEventListener("click", function () {
        visor.close();
    });

    // 3. CERRAR pulsando fuera de la foto: el clic en el fondo oscuro llega al propio <dialog>
    visor.addEventListener("click", function (evento) {
        if (evento.target === visor) {
            visor.close();
        }
    });

    // 4. Al cerrarse (también con Esc) se vacía la imagen, para que al abrir otra no se vea un momento la anterior
    visor.addEventListener("close", function () {
        imagen.removeAttribute("src");
    });
}
