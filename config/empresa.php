<?php

// =====================================================================
// DATOS DE LA EMPRESA que salen en la cabecera de los PDF.
// Se leen en cualquier sitio con config('empresa.nombre'), config('empresa.nif')...
//
// Es una empresa FICTICIA de ejemplo: cambia estos datos por los tuyos.
// No son secretos, así que van aquí (y no en el .env): quien clone el
// proyecto puede generar los PDF sin tocar nada.
// =====================================================================
return [
    'nombre' => 'Suministros Eléctricos Demo S.L.',
    'nif' => 'B00000000',
    'direccion' => 'C/ Ejemplo 12, 28001 Madrid',
    'telefono' => '910 000 000',
    'email' => 'ventas@example.com',
    'iban' => 'ES00 0000 0000 0000 0000 0000',     // cuenta donde te pagan las facturas por transferencia
    'logo' => public_path('img/logo.png'),          // PNG o JPG
];
