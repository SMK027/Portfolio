#!/bin/sh
# Construit les défis CTF copiés dans le dossier de chaque nouveau compte (/etc/skel/ctf).
# Les drapeaux (FLAG{…}) se valident sur la page « Machine SSH » du portfolio, qui
# connaît leurs empreintes SHA-256 (app/Achievements/SandboxCtf.php — à garder identiques)
# et distribue les indices contre des points.
set -eu
SKEL=/etc/skel/ctf
mkdir -p "$SKEL"

cat > "$SKEL/LISEZMOI.txt" <<'TXT'
Défis CTF — chaque défi cache un drapeau de la forme FLAG{…}.
Soumettez-le sur la page « Machine SSH » du portfolio pour marquer des points.
Bloqué ? Des indices y sont proposés… contre une partie des points.

  1. 01-encodage       (100 pts)  Ce message n'est pas chiffré, juste encodé.
  2. 02-cesar          (100 pts)  Jules aimait décaler les lettres. De 13, ce jour-là.
  3. 03-historique     (150 pts)  Le développeur jure avoir supprimé le secret du dépôt.
  4. 04-matriochka     (150 pts)  Une poupée dans une poupée dans une poupée…
  5. 05-aiguille       (200 pts)  Un drapeau dans une botte de foin binaire.
  6. 06-horodatage     (200 pts)  Un seul fichier date du siècle dernier.

Pour recommencer : rm -rf ~/ctf && cp -r /etc/skel/ctf ~/ctf
TXT

# 1. Base64
mkdir -p "$SKEL/01-encodage"
printf '%s\n' "Message reçu : $(printf 'FLAG{b4se64_n3st_p4s_du_chiffr3m3nt}' | base64)" > "$SKEL/01-encodage/message.txt"

# 2. ROT13
mkdir -p "$SKEL/02-cesar"
printf '%s\n' 'FLAG{r0t13_c_3st_d3_l_h1st01r3}' | tr 'A-Za-z' 'N-ZA-Mn-za-m' > "$SKEL/02-cesar/parchemin.txt"

# 3. Historique git : le secret a été commité puis supprimé
REPO="$SKEL/03-historique/projet"
mkdir -p "$REPO"
(
    cd "$REPO"
    export GIT_AUTHOR_NAME=dev GIT_AUTHOR_EMAIL=dev@exemple.invalid GIT_COMMITTER_NAME=dev GIT_COMMITTER_EMAIL=dev@exemple.invalid
    export GIT_AUTHOR_DATE='2026-01-10T10:00:00' GIT_COMMITTER_DATE='2026-01-10T10:00:00'
    git init -q -b main .
    echo "# Mon projet" > README.md
    git add README.md && git commit -qm "Premier commit"
    printf 'API_KEY=FLAG{l_h1st0r1qu3_n_0ubl13_r13n}\n' > .env
    git add .env && git commit -qm "Configuration"
    git rm -q .env && echo ".env" > .gitignore && git add .gitignore && git commit -qm "Oups, secret supprimé"
)

# 4. Matriochka : texte → tar.gz → base64 → gzip (la commande « file » aide à s'y retrouver)
mkdir -p "$SKEL/04-matriochka" /tmp/ctf-m
printf '%s\n' 'FLAG{m4tr10chk4_d3_f0rm4ts}' > /tmp/ctf-m/drapeau.txt
tar -czf /tmp/ctf-m/poupee.tar.gz -C /tmp/ctf-m drapeau.txt
base64 /tmp/ctf-m/poupee.tar.gz | gzip -9 > "$SKEL/04-matriochka/mystere"
rm -rf /tmp/ctf-m

# 5. Aiguille : drapeau au milieu de 512 Kio d'octets aléatoires
mkdir -p "$SKEL/05-aiguille"
{
    head -c 262144 /dev/urandom
    printf 'FLAG{gr3p_4_tr4v3rs_l3s_b1n41r3s}'
    head -c 262144 /dev/urandom
} > "$SKEL/05-aiguille/botte_de_foin.bin"

# 6. Horodatage : 300 faux drapeaux, un seul fichier daté de 1999
mkdir -p "$SKEL/06-horodatage"
i=1
while [ $i -le 300 ]; do
    printf 'FLAG{%s}\n' "$(head -c 12 /dev/urandom | od -An -tx1 | tr -d ' \n')" > "$SKEL/06-horodatage/fichier-$i.txt"
    i=$((i + 1))
done
printf '%s\n' 'FLAG{f1nd_n3w3rmt_3t_l3_b0g_d3_l_4n_2000}' > "$SKEL/06-horodatage/fichier-187.txt"
touch -d '1999-12-31 23:59:00' "$SKEL/06-horodatage/fichier-187.txt"

chmod -R a+rX "$SKEL"
