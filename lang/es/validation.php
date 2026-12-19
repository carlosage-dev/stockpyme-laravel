<?php

// Mensajes de error de la validación en español.
// :attribute se cambia por el nombre del campo (ver "attributes" al final), :min, :max... por el valor de la regla.
return [
    'accepted' => 'Tienes que aceptar :attribute.',
    'after_or_equal' => ':Attribute debe ser una fecha igual o posterior a :date.',
    'before_or_equal' => ':Attribute debe ser una fecha igual o anterior a :date.',
    'between' => [
        'numeric' => ':Attribute debe estar entre :min y :max.',
        'string' => ':Attribute debe tener entre :min y :max caracteres.',
    ],
    'boolean' => ':Attribute debe ser sí o no.',
    'confirmed' => 'Las dos contraseñas no coinciden.',
    'date' => ':Attribute no es una fecha válida.',
    'date_format' => ':Attribute no es una fecha válida.',
    'decimal' => ':Attribute debe tener :decimal decimales.',
    'different' => ':Attribute y :other deben ser distintos.',
    'email' => ':Attribute no es un email válido.',
    'exists' => ':Attribute no existe.',
    'file' => ':Attribute debe ser un archivo.',
    'gt' => [
        'numeric' => ':Attribute debe ser mayor que :value.',
    ],
    'gte' => [
        'numeric' => ':Attribute debe ser mayor o igual que :value.',
    ],
    'image' => ':Attribute debe ser una imagen.',
    'in' => 'Elige un valor válido para :attribute.',
    'integer' => ':Attribute debe ser un número entero.',
    'max' => [
        'file' => ':Attribute no puede pesar más de :max KB.',
        'numeric' => ':Attribute no puede ser mayor que :max.',
        'string' => ':Attribute no puede tener más de :max caracteres.',
    ],
    'mimes' => ':Attribute debe ser un archivo de tipo: :values.',
    'min' => [
        'numeric' => ':Attribute debe ser al menos :min.',
        'string' => ':Attribute debe tener al menos :min caracteres.',
    ],
    'numeric' => ':Attribute debe ser un número.',
    'required' => ':Attribute es obligatorio.',
    'required_if' => ':Attribute es obligatorio cuando :other es :value.',
    'string' => ':Attribute debe ser un texto.',
    'unique' => ':Attribute ya está en uso.',
    'uploaded' => ':Attribute no se ha podido subir.',

    // Mensajes propios para un campo y una regla concretos
    'custom' => [
        'email' => [
            'unique' => 'Ya hay un usuario con ese email.',
        ],
        'codigo' => [
            'unique' => 'Ya existe un producto con ese código.',
        ],
        'foto' => [
            'image' => 'La foto tiene que ser una imagen JPG, PNG o WEBP.',
            'mimes' => 'La foto tiene que ser una imagen JPG, PNG o WEBP.',
            'max' => 'La foto pesa demasiado: como mucho 5 MB.',
            'uploaded' => 'La foto pesa más de lo que deja subir el servidor. Elige una más pequeña.',
        ],
        'archivo' => [
            'required' => 'No has elegido ningún archivo.',
            'extensions' => 'Solo se admiten archivos .xlsx, .xls o .csv.',
            'max' => 'El archivo no puede pasar de 2 MB.',
            'uploaded' => 'El archivo pesa más de lo que deja subir el servidor.',
        ],
        'cantidad' => [
            'min' => 'La cantidad debe ser un número entero mayor que 0.',
            'integer' => 'La cantidad debe ser un número entero mayor que 0.',
        ],
        'nif' => [
            'required_if' => 'El NIF/CIF es obligatorio para las empresas.',
            'unique' => 'Ya existe un cliente con ese NIF/CIF.',
        ],
        'telefono' => [
            'regex' => 'El teléfono solo puede tener números, espacios y un + al principio.',
        ],
        'cif' => [
            'unique' => 'Ya existe un proveedor con ese CIF/NIF.',
        ],
        'albaran' => [
            'max' => 'El número de albarán no puede tener más de 100 caracteres.',
        ],
        'cliente_nif' => [
            'required' => 'Escribe el NIF/CIF del cliente: en una factura es obligatorio.',
        ],
        'cliente_direccion' => [
            'required' => 'Escribe la dirección del cliente: en una factura es obligatoria.',
        ],
        'vencimiento' => [
            'after_or_equal' => 'El vencimiento no puede ser anterior a hoy, que es la fecha de la factura.',
            'before_or_equal' => 'El vencimiento no puede ser dentro de más de un año.',
        ],
        'fecha_cobro' => [
            'after_or_equal' => 'La fecha de cobro no puede ser anterior a la fecha de la factura.',
            'before_or_equal' => 'La fecha de cobro no puede ser posterior a hoy.',
        ],
    ],

    // Nombre de cada campo en los mensajes (en vez del name="..." del formulario)
    'attributes' => [
        'nombre' => 'el nombre',
        'email' => 'el email',
        'password' => 'la contraseña',
        'rol' => 'el rol',
        'codigo' => 'el código',
        'id_categoria' => 'la categoría',
        'id_proveedor' => 'el proveedor',
        'precio_compra' => 'el precio de compra',
        'precio_venta' => 'el precio de venta',
        'stock' => 'el stock',
        'stock_minimo' => 'el stock mínimo',
        'foto' => 'la foto',
        'producto' => 'el producto',
        'tipo' => 'el tipo',
        'cantidad' => 'la cantidad',
        'observaciones' => 'las observaciones',
        'archivo' => 'el archivo',
        'desde' => 'la fecha "desde"',
        'hasta' => 'la fecha "hasta"',
        'nif' => 'el NIF/CIF',
        'telefono' => 'el teléfono',
        'direccion' => 'la dirección',
        'cif' => 'el CIF/NIF',
        'contacto' => 'la persona de contacto',
        'cliente_nif' => 'el NIF/CIF del cliente',
        'cliente_direccion' => 'la dirección del cliente',
        'vencimiento' => 'el vencimiento',
        'forma_pago' => 'la forma de pago',
        'fecha_cobro' => 'la fecha de cobro',
    ],
];
