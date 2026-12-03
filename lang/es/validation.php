<?php

// Solo las reglas que usa la tienda.
return [
    'required' => 'El campo :attribute es obligatorio.',
    'required_if' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'email' => 'El campo :attribute debe ser un email válido.',
    'lowercase' => 'El campo :attribute debe estar en minúsculas.',
    'unique' => 'Ese :attribute ya está en uso.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña actual no es correcta.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'string' => 'El campo :attribute no puede superar :max caracteres.',
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
    ],
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
        'numeric' => 'El campo :attribute debe ser como mínimo :min.',
    ],
    'attributes' => [
        'name' => 'nombre',
        'email' => 'email',
        'password' => 'contraseña',
        'current_password' => 'contraseña actual',
        'quantity' => 'cantidad',
        'shipping_name' => 'destinatario',
        'address' => 'dirección',
        'city' => 'ciudad',
        'postal_code' => 'código postal',
        'country' => 'país',
    ],
];
