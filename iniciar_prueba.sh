#!/bin/bash
# ============================================================
# Script de inicio rápido - Entorno de prueba Facultad de Ingeniería
# Ejecutar: ./iniciar_prueba.sh
# ============================================================

echo "=== Facultad de Ingeniería - Entorno de Prueba ==="
echo ""

# Verificar si PHP está disponible
if ! command -v php &> /dev/null; then
    echo "ERROR: PHP no encontrado en el PATH."
    echo "Instale PHP 5.2+ o use un servidor con PHP."
    exit 1
fi

echo "PHP encontrado: $(php --version | head -1)"
echo ""

puerto=8000
url="http://localhost:$puerto"

echo "Levantando servidor PHP en $url ..."
echo ""

# Abrir navegador después de 2 segundos
(sleep 2 && xdg-open "$url/prueba_php.php" 2>/dev/null || open "$url/prueba_php.php" 2>/dev/null || true) &

# Iniciar servidor PHP embebido
php -S localhost:$puerto