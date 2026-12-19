// GRÁFICOS DE LA PÁGINA DE INFORMES (Chart.js 4, https://www.chartjs.org)
// Los datos los prepara InformeController (app/Http/Controllers) y llegan en la constante DATOS_INFORMES (JSON).
// Cada gráfico se dibuja en un <canvas> con su id; si el canvas no existe (no hay datos), no se dibuja.

// ===================== ESTILO COMÚN =====================
// Colores del diseño de la app. Azul = entradas (y gráficos de una sola serie), naranja oscuro = salidas.
// Se eligieron comprobando que se distinguen bien también con daltonismo.
const AZUL = "#2563EB";
const NARANJA = "#D9730D";
const TEXTO = "#374151";
const TEXTO_SUAVE = "#6B7280";
const REJILLA = "#E3E7ED";
const EJE = "#C9CFD8";

Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = TEXTO_SUAVE;

// Formatos de número en español: 1.234 y 1.234,50 €
const formatoNumero = new Intl.NumberFormat("es-ES");
const formatoEuros = new Intl.NumberFormat("es-ES", { style: "currency", currency: "EUR" });

// Barras finas (como mucho 24px), con la punta redondeada y la base recta
const estiloBarra = {
    borderRadius: 4,
    maxBarThickness: 24
};

// Recuadro que sale al pasar el ratón por encima
const estiloTooltip = {
    backgroundColor: "#111827",
    padding: 10,
    cornerRadius: 8,
    boxPadding: 4,
    titleFont: { weight: "700" }
};

// Corta los textos largos de los ejes ("Cable unipolar 2,5mm rollo 100m" -> "Cable unipolar 2,5mm r…")
function recortar(texto, maximo) {
    return texto.length > maximo ? texto.slice(0, maximo - 1) + "…" : texto;
}

// PLUGIN: escribe el valor al final de cada barra horizontal (así no hace falta mirar el eje).
// Chart.js permite añadir código que se ejecuta después de dibujar las barras (afterDatasetsDraw)
function etiquetasAlFinal(formato) {
    return {
        id: "etiquetasAlFinal",
        afterDatasetsDraw(grafico) {
            const ctx = grafico.ctx;
            const barras = grafico.getDatasetMeta(0).data;
            const valores = grafico.data.datasets[0].data;
            ctx.save();
            ctx.font = "600 12px 'Plus Jakarta Sans', system-ui, sans-serif";
            ctx.fillStyle = TEXTO;
            ctx.textBaseline = "middle";
            barras.forEach(function (barra, i) {
                ctx.fillText(formato(valores[i]), barra.x + 8, barra.y);
            });
            ctx.restore();
        }
    };
}

// Gráfico de barras horizontales de una sola serie (los tres de abajo son iguales salvo los datos)
// - idCanvas: id del <canvas>      - datos: { etiquetas: [...], valores: [...] }
// - formato: cómo se escribe cada valor     - textoTooltip: lo que sale al pasar el ratón
function barrasHorizontales(idCanvas, datos, formato, textoTooltip) {
    const canvas = document.getElementById(idCanvas);
    if (!canvas) {
        return;
    }
    new Chart(canvas, {
        type: "bar",
        data: {
            labels: datos.etiquetas,
            datasets: [{ data: datos.valores, backgroundColor: AZUL, ...estiloBarra }]
        },
        options: {
            indexAxis: "y",                 // barras tumbadas: las etiquetas largas se leen mejor
            maintainAspectRatio: false,     // ocupa el alto de su caja (.grafico-caja)
            layout: { padding: { right: 90 } },   // hueco a la derecha para el número de la barra más larga
            interaction: { mode: "index", intersect: false },   // el tooltip sale en toda la fila, no solo encima de la barra
            plugins: {
                legend: { display: false },     // una sola serie: el título del panel ya dice qué es
                tooltip: {
                    ...estiloTooltip,
                    callbacks: {
                        label: function (item) {
                            return " " + textoTooltip(item.dataIndex);
                        }
                    }
                }
            },
            scales: {
                // Cada barra lleva su número al final, así que el eje de valores no hace falta
                x: { display: false, beginAtZero: true },
                y: {
                    grid: { display: false },
                    border: { color: EJE },
                    ticks: {
                        color: TEXTO,
                        // Como mucho 26 letras: Chart.js no deja que el eje ocupe más de la mitad del gráfico
                        // y, si el texto no cabe, lo corta por la izquierda
                        callback: function (valor) {
                            return recortar(this.getLabelForValue(valor), 26);
                        }
                    }
                }
            }
        },
        plugins: [etiquetasAlFinal(formato)]
    });
}

// ===================== LOS 4 GRÁFICOS =====================
// Se dibujan cuando ya ha cargado la letra de la página (Plus Jakarta Sans). Si se dibujan antes,
// Chart.js mide los textos con la letra de repuesto, que es más estrecha, y las etiquetas largas se cortan.
// Sin internet (letra no disponible) se dibujan igual, con la de repuesto.
document.fonts.load("12px 'Plus Jakarta Sans'").then(dibujarGraficos);

function dibujarGraficos() {
    // ===================== 1. ENTRADAS Y SALIDAS POR MES =====================
    const canvasMeses = document.getElementById("graficoMeses");
    if (canvasMeses) {
        new Chart(canvasMeses, {
            type: "bar",
            data: {
                labels: DATOS_INFORMES.meses.etiquetas,
                datasets: [
                    // barPercentage < 1 deja un hueco pequeño entre la barra de entradas y la de salidas
                    { label: "Entradas", data: DATOS_INFORMES.meses.entradas, backgroundColor: AZUL, ...estiloBarra, barPercentage: 0.85, categoryPercentage: 0.7 },
                    { label: "Salidas", data: DATOS_INFORMES.meses.salidas, backgroundColor: NARANJA, ...estiloBarra, barPercentage: 0.85, categoryPercentage: 0.7 }
                ]
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: "index", intersect: false },   // el tooltip enseña entradas y salidas del mes a la vez
                plugins: {
                    legend: {
                        position: "top",
                        align: "end",
                        labels: { color: TEXTO, boxWidth: 12, boxHeight: 12, useBorderRadius: true, borderRadius: 3 }
                    },
                    tooltip: {
                        ...estiloTooltip,
                        callbacks: {
                            // Título con el mes entero ("marzo 2026") en vez de la etiqueta corta del eje
                            title: function (items) {
                                return DATOS_INFORMES.meses.titulos[items[0].dataIndex];
                            },
                            label: function (item) {
                                return " " + item.dataset.label + ": " + formatoNumero.format(item.raw) + " uds.";
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { color: EJE },
                        ticks: { maxRotation: 0, autoSkip: false }   // etiquetas rectas (no inclinadas) y todas visibles
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },     // unidades: sin decimales en el eje
                        grid: { color: REJILLA },
                        border: { display: false }
                    }
                }
            }
        });
    }

    // ===================== 2. LOS PRODUCTOS QUE MÁS SALEN =====================
    barrasHorizontales(
        "graficoMasSalidas",
        DATOS_INFORMES.masSalidas,
        function (valor) { return formatoNumero.format(valor) + " uds."; },
        function (i) { return formatoNumero.format(DATOS_INFORMES.masSalidas.valores[i]) + " uds."; }
    );

    // ===================== 3. VALOR DEL STOCK POR CATEGORÍA =====================
    barrasHorizontales(
        "graficoCategorias",
        DATOS_INFORMES.categorias,
        function (valor) { return formatoEuros.format(valor); },
        function (i) { return formatoEuros.format(DATOS_INFORMES.categorias.valores[i]); }
    );

    // ===================== 4. PRESUPUESTOS POR ESTADO =====================
    barrasHorizontales(
        "graficoPresupuestos",
        DATOS_INFORMES.presupuestos,
        function (valor) { return formatoNumero.format(valor); },
        function (i) {
            const num = DATOS_INFORMES.presupuestos.valores[i];
            return num + (num == 1 ? " presupuesto · " : " presupuestos · ") + formatoEuros.format(DATOS_INFORMES.presupuestos.importes[i]);
        }
    );
}
