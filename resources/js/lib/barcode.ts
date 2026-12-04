/**
 * Generador universal de Código de Barras Code 128 (Subconjunto B) en SVG.
 * Admite todos los caracteres ASCII estándar (letras, números, guiones, puntos).
 */

// Patrones de 11 módulos de Code 128 (0 a 106)
// Cada número representa los anchos sucesivos de barra-espacio-barra-espacio-barra-espacio
const CODE128_PATTERNS = [
    '212222',
    '222122',
    '222221',
    '121223',
    '121322',
    '131222',
    '122213',
    '122312',
    '132212',
    '221213', // 0-9
    '221312',
    '231212',
    '112232',
    '122132',
    '122231',
    '113222',
    '123122',
    '123221',
    '223211',
    '221132', // 10-19
    '221231',
    '213212',
    '223112',
    '312131',
    '311222',
    '321122',
    '321221',
    '312212',
    '322112',
    '322211', // 20-29
    '212123',
    '212321',
    '232121',
    '111323',
    '131123',
    '131321',
    '112313',
    '132113',
    '132311',
    '211313', // 30-39
    '231113',
    '231311',
    '112133',
    '112331',
    '132131',
    '113123',
    '113321',
    '133121',
    '313121',
    '211331', // 40-49
    '231131',
    '213113',
    '213311',
    '213131',
    '311123',
    '311321',
    '331121',
    '312113',
    '312311',
    '332111', // 50-59
    '314111',
    '221411',
    '431111',
    '111224',
    '111422',
    '121124',
    '121421',
    '141122',
    '141221',
    '112214', // 60-69
    '112412',
    '122114',
    '122411',
    '142112',
    '142211',
    '241211',
    '221114',
    '413111',
    '241112',
    '134111', // 70-79
    '111242',
    '121142',
    '121241',
    '114212',
    '124112',
    '124211',
    '411212',
    '421112',
    '421211',
    '212141', // 80-89
    '214121',
    '412121',
    '111143',
    '111341',
    '131141',
    '114113',
    '114311',
    '411113',
    '411311',
    '113141', // 90-99
    '114131',
    '311141',
    '411131',
    '211412',
    '211214',
    '211232',
    '2331112', // 100-106 (104=StartB, 106=Stop)
];

const START_B = 104;
const STOP = 106;

/**
 * Convierte un texto en un array de rectángulos SVG (x, width) para renderizar
 * un código de barras Code 128 nítido y escalable.
 */
export function generateBarcodeBars(text: string): {
    width: number;
    bars: { x: number; w: number }[];
} {
    const cleanText = text.trim() || 'PROD';
    const values: number[] = [START_B];

    // Caracteres en Subconjunto B (ASCII 32 a 127)
    for (let i = 0; i < cleanText.length; i++) {
        const charCode = cleanText.charCodeAt(i);
        // Si el caracter está fuera del rango ASCII imprimible, se usa '?' (ASCII 63 -> 31)
        const val = charCode >= 32 && charCode <= 126 ? charCode - 32 : 31;
        values.push(val);
    }

    // Calcular checksum: (StartB + sum(pos * val)) % 103
    let checksum = START_B;

    for (let i = 1; i < values.length; i++) {
        checksum += i * values[i];
    }

    values.push(checksum % 103);
    values.push(STOP);

    // Convertir valores a módulos
    const bars: { x: number; w: number }[] = [];
    let currentX = 0;

    for (let v = 0; v < values.length; v++) {
        const pattern = CODE128_PATTERNS[values[v]];

        if (!pattern) {
            continue;
        }

        let isBar = true;

        for (let p = 0; p < pattern.length; p++) {
            const moduleWidth = parseInt(pattern[p], 10);

            if (isBar) {
                bars.push({ x: currentX, w: moduleWidth });
            }

            currentX += moduleWidth;
            isBar = !isBar;
        }
    }

    return {
        width: currentX,
        bars,
    };
}
