<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;

/**
 * Lector mínimo de archivos .xlsx que NO usa la extensión zip (ZipArchive).
 *
 * Existe porque el PHP de Wasmer Edge no incluye ZipArchive y PhpSpreadsheet
 * lo necesita para LEER libros. Solo requiere las funciones gzinflate (zlib)
 * y la extensión dom, que ya usa dompdf.
 *
 * Alcance: lee la hoja «Dispositivos» (o la primera si no existe) y devuelve
 * los valores como texto. No evalúa fórmulas ni aplica estilos.
 */
class LectorXlsx
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const NS_PKG_REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    /** Tope de descompresión por parte, contra archivos maliciosos (20 MB). */
    private const MAX_PARTE = 20 * 1024 * 1024;

    /** @var array<string, array{metodo:int, comp:int, desc:int, offset:int}> */
    private array $entradas = [];

    private string $bin = '';

    /**
     * Devuelve las filas de la hoja como lista de listas de texto o null.
     * El índice 0 de la lista externa es la fila 1 de Excel.
     *
     * @return array<int, array<int, string|null>>
     */
    public static function leer(string $ruta, string $hoja = 'Dispositivos'): array
    {
        return (new self())->abrir($ruta)->filas($hoja);
    }

    public function abrir(string $ruta): self
    {
        if (!function_exists('gzinflate')) {
            throw new InvalidArgumentException('El servidor no puede leer archivos Excel porque falta la extensión zlib de PHP. Guarda la plantilla como CSV o contacta al administrador.');
        }
        if (!is_file($ruta) || !is_readable($ruta)) {
            throw new InvalidArgumentException('No se pudo abrir el archivo subido.');
        }

        $bin = file_get_contents($ruta);
        if ($bin === false || strlen($bin) < 22 || substr($bin, 0, 2) !== 'PK') {
            throw new InvalidArgumentException('El archivo no es un Excel .xlsx válido.');
        }
        $this->bin = $bin;
        $this->leerDirectorioCentral();

        if (!isset($this->entradas['xl/workbook.xml'])) {
            throw new InvalidArgumentException('El archivo no parece un libro de Excel (.xlsx) válido.');
        }

        return $this;
    }

    /** @return array<int, array<int, string|null>> */
    public function filas(string $nombreHoja = 'Dispositivos'): array
    {
        $rutaHoja = $this->rutaDeLaHoja($nombreHoja);
        $compartidas = $this->textosCompartidos();

        $dom = $this->xml($this->parte($rutaHoja));
        $xp = $this->xpath($dom);

        $filas = [];
        $maxFila = 0;
        $maxCol = 0;

        foreach ($xp->query('//m:sheetData/m:row') as $fila) {
            /** @var DOMElement $fila */
            $nFila = (int) $fila->getAttribute('r');
            if ($nFila <= 0) {
                $nFila = $maxFila + 1;
            }
            $maxFila = max($maxFila, $nFila);
            $siguienteCol = 0;

            foreach ($xp->query('m:c', $fila) as $celda) {
                /** @var DOMElement $celda */
                $ref = $celda->getAttribute('r');
                $col = $ref !== '' ? $this->indiceColumna($ref) : $siguienteCol;
                $siguienteCol = $col + 1;

                $valor = $this->valorDeCelda($celda, $xp, $compartidas);
                if ($valor !== null) {
                    $filas[$nFila][$col] = $valor;
                    $maxCol = max($maxCol, $col);
                }
            }
        }

        // Matriz rectangular y consecutiva, igual que toArray() de PhpSpreadsheet.
        $salida = [];
        for ($f = 1; $f <= $maxFila; $f++) {
            $fila = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $fila[$c] = $filas[$f][$c] ?? null;
            }
            $salida[] = $fila;
        }

        return $salida;
    }

    // ------------------------------------------------------------------ ZIP

    private function leerDirectorioCentral(): void
    {
        $bin = $this->bin;
        $largo = strlen($bin);
        $desde = max(0, $largo - 65557);
        $cola = substr($bin, $desde);
        $pos = strrpos($cola, "PK\x05\x06");
        if ($pos === false) {
            throw new InvalidArgumentException('El archivo está dañado o no es un .xlsx válido.');
        }
        $eocd = unpack('vdisco/vdiscoCd/vnumDisco/vtotal/VtamCd/VoffCd/vcom', substr($cola, $pos + 4, 18));
        $off = $eocd['offCd'];
        $total = $eocd['total'];

        if ($off >= $largo || $total === 0xFFFF) {
            throw new InvalidArgumentException('El archivo .xlsx tiene un formato no compatible.');
        }

        for ($i = 0; $i < $total; $i++) {
            if (substr($bin, $off, 4) !== "PK\x01\x02") {
                throw new InvalidArgumentException('El archivo está dañado o no es un .xlsx válido.');
            }
            $c = unpack('vver/vmin/vflag/vmetodo/vhora/vfecha/Vcrc/Vcomp/Vdesc/vnomLen/vextraLen/vcomLen/vdisco/vattrInt/VattrExt/VoffLocal', substr($bin, $off + 4, 42));
            $nombre = substr($bin, $off + 46, $c['nomLen']);
            $this->entradas[$nombre] = [
                'metodo' => $c['metodo'],
                'comp' => $c['comp'],
                'desc' => $c['desc'],
                'offset' => $c['offLocal'],
            ];
            $off += 46 + $c['nomLen'] + $c['extraLen'] + $c['comLen'];
        }
    }

    private function parte(string $nombre): string
    {
        if (!isset($this->entradas[$nombre])) {
            throw new InvalidArgumentException("Al archivo Excel le falta la parte «{$nombre}».");
        }
        $e = $this->entradas[$nombre];
        $bin = $this->bin;

        if (substr($bin, $e['offset'], 4) !== "PK\x03\x04") {
            throw new InvalidArgumentException('El archivo está dañado o no es un .xlsx válido.');
        }
        $h = unpack('vnomLen/vextraLen', substr($bin, $e['offset'] + 26, 4));
        $ini = $e['offset'] + 30 + $h['nomLen'] + $h['extraLen'];
        $datos = substr($bin, $ini, $e['comp']);

        if ($e['desc'] > self::MAX_PARTE) {
            throw new InvalidArgumentException('El archivo Excel es demasiado grande para procesarlo.');
        }

        if ($e['metodo'] === 0) {
            return $datos;
        }
        if ($e['metodo'] === 8) {
            $out = @gzinflate($datos, self::MAX_PARTE);
            if ($out === false) {
                throw new InvalidArgumentException('No se pudo descomprimir el archivo Excel. Puede estar dañado.');
            }
            return $out;
        }

        throw new InvalidArgumentException('El archivo Excel usa una compresión no compatible.');
    }

    // ------------------------------------------------------------------ XML

    private function xml(string $contenido): DOMDocument
    {
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($contenido, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) {
            throw new InvalidArgumentException('El archivo Excel contiene datos que no se pueden leer.');
        }
        return $dom;
    }

    private function xpath(DOMDocument $dom): DOMXPath
    {
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('m', self::NS_MAIN);
        $xp->registerNamespace('r', self::NS_REL);
        $xp->registerNamespace('p', self::NS_PKG_REL);
        return $xp;
    }

    private function rutaDeLaHoja(string $nombreHoja): string
    {
        $wb = $this->xpath($this->xml($this->parte('xl/workbook.xml')));

        $hojas = $wb->query('//m:sheets/m:sheet');
        if ($hojas->length === 0) {
            throw new InvalidArgumentException('El libro de Excel no tiene hojas.');
        }

        $elegida = null;
        foreach ($hojas as $h) {
            /** @var DOMElement $h */
            if (strcasecmp(trim($h->getAttribute('name')), $nombreHoja) === 0) {
                $elegida = $h;
                break;
            }
        }
        $elegida ??= $hojas->item(0);
        $rid = $elegida->getAttributeNS(self::NS_REL, 'id');

        $rels = $this->xpath($this->xml($this->parte('xl/_rels/workbook.xml.rels')));
        foreach ($rels->query('//p:Relationship') as $rel) {
            /** @var DOMElement $rel */
            if ($rel->getAttribute('Id') === $rid) {
                $destino = $rel->getAttribute('Target');
                $destino = ltrim($destino, '/');
                return str_starts_with($destino, 'xl/') ? $destino : 'xl/' . $destino;
            }
        }

        throw new InvalidArgumentException('No se encontró la hoja de datos en el archivo Excel.');
    }

    /** @return array<int, string> */
    private function textosCompartidos(): array
    {
        if (!isset($this->entradas['xl/sharedStrings.xml'])) {
            return [];
        }
        $xp = $this->xpath($this->xml($this->parte('xl/sharedStrings.xml')));
        $textos = [];
        foreach ($xp->query('//m:si') as $si) {
            $textos[] = $this->textoDe($xp, $si);
        }
        return $textos;
    }

    /** Une todos los <t> de un nodo (texto simple o con formato enriquecido). */
    private function textoDe(DOMXPath $xp, \DOMNode $nodo): string
    {
        $texto = '';
        // Se ignoran los <t> dentro de <rPh> (lectura fonética).
        foreach ($xp->query('.//m:t[not(ancestor::m:rPh)]', $nodo) as $t) {
            $texto .= $t->textContent;
        }
        return $texto;
    }

    private function valorDeCelda(DOMElement $celda, DOMXPath $xp, array $compartidas): ?string
    {
        $tipo = $celda->getAttribute('t');

        if ($tipo === 'inlineStr') {
            $is = $xp->query('m:is', $celda)->item(0);
            return $is ? $this->nulaSiVacia($this->textoDe($xp, $is)) : null;
        }

        $v = $xp->query('m:v', $celda)->item(0);
        if ($v === null) {
            return null;
        }
        $crudo = $v->textContent;

        return match ($tipo) {
            's' => $this->nulaSiVacia($compartidas[(int) $crudo] ?? ''),
            'b' => $crudo === '1' ? '1' : '0',
            'e' => null, // celda con error de Excel (#N/A, #REF!, ...)
            default => $this->nulaSiVacia($this->normalizarNumero($crudo)),
        };
    }

    /** Evita notaciones como 1.0E+15 en códigos numéricos largos. */
    private function normalizarNumero(string $crudo): string
    {
        $crudo = trim($crudo);
        if ($crudo === '' || !is_numeric($crudo)) {
            return $crudo;
        }
        if (preg_match('/^-?\d+$/', $crudo)) {
            return $crudo;
        }
        $f = (float) $crudo;
        if (abs($f) < 1e15 && floor($f) === $f) {
            return (string) (int) $f;
        }
        return rtrim(rtrim(sprintf('%.15F', $f), '0'), '.');
    }

    private function nulaSiVacia(string $s): ?string
    {
        return $s === '' ? null : $s;
    }

    /** "AB12" -> 27 (indice de columna base 0). */
    private function indiceColumna(string $ref): int
    {
        preg_match('/^([A-Za-z]+)/', $ref, $m);
        $letras = strtoupper($m[1] ?? 'A');
        $n = 0;
        for ($i = 0, $l = strlen($letras); $i < $l; $i++) {
            $n = $n * 26 + (ord($letras[$i]) - 64);
        }
        return $n - 1;
    }
}
