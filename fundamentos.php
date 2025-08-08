<?php
// fundamentos.php

// 1. Condicional: ¿Par o impar?
$numero = 7;
if ($numero % 2 === 0) {
    echo "$numero es par\n";
} else {
    echo "$numero es impar\n";
}

// 2. Bucle: Imprimir números del 1 al 10
for ($i = 1; $i <= 10; $i++) {
    echo $i . " ";
}
echo "\n";

// 3. Función: Sumar los elementos de un array
function sumaArray($arr) {
    $suma = 0;
    foreach ($arr as $num) {
        $suma += $num;
    }
    return $suma;
}

$miArray = [2, 4, 6, 8];
echo "La suma es: " . sumaArray($miArray) . "\n";

// Puedes modificar los ejemplos y practicar con otros valores y estructuras.


// 4. Arrays multidimensionales
$matriz = [
    [1, 2, 3],
    [4, 5, 6],
    [7, 8, 9]
];
echo "Matriz:
";
foreach ($matriz as $fila) {
    foreach ($fila as $valor) {
        echo $valor . " ";
    }
    echo "\n";
}

// 5. Manejo de errores y excepciones
function dividir($a, $b) {
    if ($b === 0) {
        throw new Exception("No se puede dividir por cero");
    }
    return $a / $b;
}

try {
    echo "División: " . dividir(10, 2) . "\n";
    echo "División: " . dividir(5, 0) . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

//ejercicio pares y positivos
function paresypositivos ( $a){// Verifica si el número es par y positivo
    if($a % 2 ===0 && $a > 0){// Si es par y positivo
        echo "$a es par y positivo\n";// Imprime el mensaje
    } else {// Si no es par o no es positivo
        echo "$a no es par o no es positivo\n";// Imprime el mensaje
    }
}

//matrix multidimencional 3x3 con numeros aleatorios del 1 al 100

$matrix = [];// Inicializar la matriz
$sumaTotal = 0;// Inicializar la suma total
for ($i = 0; $i < 3; $i++) {// Crear cada fila
    $matrix[$i] = [];// Inicializar la fila
    for ($j = 0; $j < 3; $j++) {// Crear cada columna
        $matrix[$i][$j] = rand(1, 100);// Asignar un número aleatorio entre 1 y 100
        echo "suma fila $i: $sumaFila\n";  // Imprimir la suma de la fila
        $sumaTotal += $matrix[$i][$j]; // Sumar el valor a la suma total
    }
}
echo "Matriz 3x3 con números aleatorios:\n";// Imprimir la matriz

//manejo de errores, funcion que recibe un array y un indice, verifica si el indice existe y retorna el valor, si no existe lanza una excepcion

function obtenerValor($array, $indice) {// Verifica si el índice existe en el array
    if (!array_key_exists($indice, $array)) {// Si el índice no existe
        throw new Exception("Índice $indice no existe en el array");// Lanza una excepción
    }
    return $array[$indice];// Retorna el valor del índice
}

//bucles y condicionales, imprimir numeros del 1 al 50 que sean multiplos de 3 o 5

for ($i = 1; $i <= 50; $i++) {// Iterar del 1 al 50
    if ($i % 3 === 0 || $i % 5 === 0) {// Verifica si el número es múltiplo de 3 o 5
        echo "$i es múltiplo de 3 o 5\n";// Imprime el número
    }
}


// --- PILA (STACK) ---
$pila = [];// Inicializar la pila
array_push($pila, 10);// Apilar un elemento
array_push($pila, 20);// Apilar otro elemento
array_push($pila, 30);// Apilar otro elemento
echo "Elemento en la cima de la pila: " . end($pila) . "\n";// Mostrar el elemento en la cima
echo "Desapilando: " . array_pop($pila) . "\n";// Desapilar el elemento
echo "Pila actual: "; print_r($pila);// Mostrar la pila actual

// --- COLA (QUEUE) ---
$cola = [];// Inicializar la cola
array_push($cola, 'A');// Encolar un elemento
array_push($cola, 'B');// Encolar otro elemento
array_push($cola, 'C');// Encolar otro elemento
echo "Elemento al frente de la cola: " . $cola[0] . "\n";// Mostrar el elemento al frente
echo "Desencolando: " . array_shift($cola) . "\n";// Desencolar el elemento
echo "Cola actual: "; print_r($cola);// Mostrar la cola actual

// --- LISTA ENLAZADA SIMPLE ---
class Nodo {// Nodo de la lista enlazada
    public $valor;// Valor del nodo
    public $siguiente;// Siguiente nodo
    public function __construct($valor) {// Constructor del nodo
        $this->valor = $valor;// Asignar el valor
        $this->siguiente = null;// Inicializar el siguiente nodo
    }
}

class ListaEnlazada {// Lista enlazada simple
    public $cabeza;// Cabeza de la lista
    public function __construct() {// Constructor de la lista
        $this->cabeza = null;// Inicializar la cabeza
    }
    public function agregar($valor) {// Agregar un nuevo nodo al final de la lista
        $nuevo = new Nodo($valor);// Crear un nuevo nodo
        if ($this->cabeza === null) {// Si la lista está vacía
            $this->cabeza = $nuevo;// Asignar el nuevo nodo como cabeza
        } else {// Si la lista no está vacía
            $actual = $this->cabeza;// Inicializar el nodo actual
            while ($actual->siguiente !== null) {// Recorrer hasta el final de la lista
                $actual = $actual->siguiente;// Mover al siguiente nodo
            }
            $actual->siguiente = $nuevo;// Asignar el nuevo nodo al final de la lista
        }
    }
    public function imprimir() {// Imprimir los valores de la lista
        $actual = $this->cabeza;// Inicializar el nodo actual
        while ($actual !== null) {// Mientras haya nodos en la lista
            echo $actual->valor . " -> ";// Imprimir el valor del nodo actual
            $actual = $actual->siguiente;// Mover al siguiente nodo
        }
        echo "NULL\n";// Imprimir el final de la lista
    }
    // Eliminar el primer nodo con un valor dado
    public function eliminarNodo($valor) {
        if ($this->cabeza === null) {
            return;
        }
        if ($this->cabeza->valor === $valor) {
            $this->cabeza = $this->cabeza->siguiente;
            return;
        }
        $actual = $this->cabeza;
        while ($actual->siguiente !== null && $actual->siguiente->valor !== $valor) {
            $actual = $actual->siguiente;
        }
        if ($actual->siguiente !== null) {
            $actual->siguiente = $actual->siguiente->siguiente;
        }
    }
    // Contar los nodos en la lista enlazada
    public function contarNodos() {
        $contador = 0;
        $actual = $this->cabeza;
        while ($actual !== null) {
            $contador++;
            $actual = $actual->siguiente;
        }
        return $contador;
    }
}

$lista = new ListaEnlazada();// Crear una nueva lista enlazada
$lista->agregar(5);// Agregar un elemento a la lista
$lista->agregar(10);// Agregar otro elemento a la lista
$lista->agregar(15);// Agregar otro elemento a la lista
$lista->imprimir();// Imprimir la lista enlazada




//pilas stack, crear una funcion que reciba una pila y devuelva el numero de elementos

function contarElementosPila($pila) {// Contar los elementos en una pila
    return count($pila);// Retornar el conteo de elementos
}

function contarElementosCola($cola) {// Contar los elementos en una cola
    return count($cola);// Retornar el conteo de elementos
}

function contarElementosListaEnlazada($lista) {// Contar los elementos en una lista enlazada
    $contador = 0;// Inicializar el contador
    $actual = $lista->cabeza;// Inicializar el nodo actual
    while ($actual !== null) {// Mientras haya nodos en la lista
        $contador++;// Incrementar el contador
        $actual = $actual->siguiente;// Mover al siguiente nodo
    }
    return $contador;// Retornar el conteo de elementos
}

//implementar una funcion que invierta el orden de los elementos en una pila

function invertirPila(&$pila) {// Invertir el orden de los elementos en una pila
    $pilaInvertida = [];// Inicializar la pila invertida
    while (!empty($pila)) {// Mientras la pila original no esté vacía
        array_push($pilaInvertida, array_pop($pila));// Apilar el elemento desapilado en la pila invertida
    }
    $pila = $pilaInvertida;// Asignar la pila invertida a la pila original
}

//colas queue, crear una funcion que reciba una cola y devuelva el primer y ultimo elemento 

function obtenerPrimerYUltimoElementoCola($cola) {// Obtener el primer y último elemento de una cola
    if (empty($cola)) {// Si la cola está vacía
        return [null, null];// Retornar nulo para ambos elementos
    }
    $primerElemento = $cola[0];// Primer elemento de la cola
    $ultimoElemento = end($cola);// Último elemento de la cola
    return [$primerElemento, $ultimoElemento];// Retornar ambos elementos
}

//funcion que elimine todos los elementos de la cola que sean iguales a un valor dado
function eliminarElementosCola(&$cola, $valor) {// Eliminar todos los elementos iguales a un valor dado en una cola
    $cola = array_filter($cola, function($elemento) use ($valor) {// Filtrar la cola
        return $elemento !== $valor;// Retornar solo los elementos que no sean iguales al valor dado
    });
    $cola = array_values($cola);// Reindexar la cola
}

//agregar un metodo a la clase lista enlazada que elimine el primer nodo con valor dado

function eliminarNodo($valor) {// Eliminar el primer nodo con un valor dado
    if ($this->cabeza === null) {// Si la lista está vacía
        return;// No hacer nada
    }
    if ($this->cabeza->valor === $valor) {// Si el valor está en la cabeza
        $this->cabeza = $this->cabeza->siguiente;// Mover la cabeza al siguiente nodo
        return;// Salir de la función
    }
    $actual = $this->cabeza;// Inicializar el nodo actual
    while ($actual->siguiente !== null && $actual->siguiente->valor !== $valor) {// Recorrer la lista hasta encontrar el valor o llegar al final
        $actual = $actual->siguiente;// Mover al siguiente nodo
    }
    if ($actual->siguiente !== null) {// Si se encontró el valor
        $actual->siguiente = $actual->siguiente->siguiente;// Saltar el nodo con el valor dado
    }
}


//agregar un metodo que cuente cuantos nodos tiene la lista

function contarNodos() {// Contar los nodos en la lista enlazada
    $contador = 0;// Inicializar el contador
    $actual = $this->cabeza;// Inicializar el nodo actual
    while ($actual !== null) {// Mientras haya nodos en la lista
        $contador++;// Incrementar el contador
        $actual = $actual->siguiente;// Mover al siguiente nodo
    }
    return $contador;// Retornar el conteo de nodos
}


//funcion tres booleanos y devuelva true solo si exactamente dos son verdaderos

function exactamenteDosVerdaderos($a, $b, $c) {
    $contador = 0;
    if ($a) $contador++;
    if ($b) $contador++;
    if ($c) $contador++;
    return $contador === 2;

}

//funcion que reciba 2 numeros y devuelva true si uno es multiplo del otro y ambos son positivos

function sonMultiplosYPositivos($a, $b) {
    return ($a > 0 && $b > 0) && ($a % $b === 0 || $b % $a === 0);
}






?>
