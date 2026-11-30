<?php

namespace App\Achievements;

/**
 * Défis CTF de la machine SSH (sandbox/ssh/ctf/build.sh). Les empreintes SHA-256
 * des drapeaux doivent rester identiques à ceux du script. Chaque indice dévoilé
 * retire HINT_PENALTY % des points du défi.
 */
final class SandboxCtf
{
    public const HINT_PENALTY = 25;

    /** numéro => [titre, points, empreinte du drapeau, indices] */
    public const ALL = [
        1 => ['Encodage', 100, 'f24eaaf57d58a97277cff556d83ec1fc124104229a8ef6a775be1cf75e46086a', [
            'Les caractères « = » en fin de chaîne trahissent un encodage très courant sur le Web.',
            'Isolez la chaîne et passez-la à « base64 -d ».',
        ]],
        2 => ['César', 100, '4a52a7261d059d9ddfa7a7e91cd90c0d83ee36ea9b405828882fab49adf98951', [
            'Un décalage de 13 lettres appliqué deux fois redonne le texte d\'origine : c\'est le ROT13.',
            'La commande « tr » remplace des plages de lettres : tr \'A-Za-z\' \'N-ZA-Mn-za-m\'.',
        ]],
        3 => ['Historique', 150, 'ff070eec0e2aafad3d631785a070b86dbe5fcb77056b612260f181a29be93bca', [
            'Supprimer un fichier dans un commit ne l\'efface pas des commits précédents.',
            'Affichez les modifications de chaque commit : git log -p.',
        ]],
        4 => ['Matriochka', 150, '3a17008f2f7a5efd5af1ae3b709c58bbd2d32fdae927d91244847766f541507b', [
            'La commande « file » identifie un format sans se fier à l\'extension. Répétez-la à chaque couche.',
            'gzip, puis base64, puis une archive tar compressée : gunzip -c mystere | base64 -d | tar -xzO.',
        ]],
        5 => ['Aiguille', 200, '1dfb8e17d60130ab8c726116253613cc2e14b43bb486f67aa7ce12dacdec872d', [
            'Un fichier binaire contient surtout des octets illisibles : ne gardez que les caractères imprimables.',
            'tr -c \'[:print:]\' \'\\n\' < botte_de_foin.bin | grep FLAG',
        ]],
        6 => ['Horodatage', 200, '6944af595e416e4a3941e8c388bc5f01ffc57d43dfc4c18af4b8869a26a4c73d', [
            'Les fichiers ont tous un contenu semblable, mais pas la même date de modification.',
            'Triez par date (ls -ltr) ou cherchez les fichiers de plus de 10 ans : find . -mtime +3650.',
        ]],
    ];

    public static function check(int $number, string $flag): bool
    {
        return isset(self::ALL[$number]) && hash_equals(self::ALL[$number][2], hash('sha256', trim($flag)));
    }

    /** Points obtenus selon le nombre d'indices dévoilés. */
    public static function points(int $number, int $hints): int
    {
        $base = self::ALL[$number][1];

        return (int) round($base * max(0, 100 - self::HINT_PENALTY * $hints) / 100);
    }

    public static function maxScore(): int
    {
        return array_sum(array_column(self::ALL, 1));
    }
}
