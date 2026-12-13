# Héberger les photos et vidéos de la RDSA

Écrit pour : l'équipe RDSA, qui gère le contenu du site.

## Règle simple

- **Vidéos** : ne jamais les mettre dans le projet ni sur GitHub. Les publier sur **YouTube** ou **Vimeo** en mode *non répertorié* (gratuit), puis coller le lien dans l'administration (champ `video_url`). Le site les affiche déjà en intégré, avec TikTok, Facebook et Instagram.
- **Photos** : elles pèsent peu (environ 21 Mo, 146 fichiers). Les garder dans `public/images/gallery/` suffit pour l'instant, GitHub les accepte sans problème.
- **Photos lourdes ou nombreuses** : les héberger sur **Cloudflare R2** (10 Go gratuits, sans frais de sortie) ou sur **Backblaze B2** (10 Go gratuits), puis coller l'URL publique dans l'administration (type « lien externe »).

## Ce qui ne doit jamais aller sur GitHub

- Les vidéos brutes (`.mp4`, `.mov`) : déjà ignorées par `.gitignore` (dossier `public/images/videos/`).
- Les sauvegardes et justificatifs : `storage/app/rdsa/` (ignoré).
- Le fichier `.env` (ignoré).

## Ajouter une photo ou une vidéo

1. Photo : connexion admin → Médias → ajouter une image (jpg, png, webp, 10 Mo max), ou un lien https externe. L'admin refuse l'upload direct de vidéo : les vidéos passent uniquement par un lien.
2. Vidéo : publier sur YouTube/Vimeo (non répertorié), copier le lien, le coller dans le champ vidéo de l'admin.

## Si on veut vraiment héberger les photos hors du site (plus tard)

Le projet a déjà un disque S3 configuré dans `config/filesystems.php`, compatible Cloudflare R2. Il faudra :

1. Créer un compte Cloudflare, un bucket R2 et une clé API.
2. Renseigner `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_ENDPOINT` et `AWS_URL` dans `.env` (jamais dans GitHub).
3. Installer l'adaptateur : `composer require league/flysystem-aws-s3-v3`.
