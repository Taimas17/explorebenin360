# Cloudinary Configuration Checklist (Staging)

A) Account & Auth
- Cloud name, API key, API secret (do NOT commit values)
- Restrict API credentials to staging usage if possible

B) Upload strategy
- Server-side signed uploads only for now (admin/content roles)
- Create base folder: `explorebenin360/staging` (subfolders: `brand`, `places`, `hebergements`, `guides`, `blog`)
- Use `MEDIA_MAX_SIZE_MB` (5 MB in the example environment, 15 MB by default)
- Allowed types = `jpg,jpeg,png,webp,avif,mp4`

C) Delivery & Transformations
- Use `https://res.cloudinary.com/<cloud_name>/` for delivery
- Default params: `f=auto, q=auto`
- Common widths: `400, 800, 1200, 1600`; DPR-aware (1x/2x)
- For hero/OG: PNG/JPEG fallback if AVIF not supported

D) Security & Governance
- No unsigned public presets for now (avoid client-side uploads)
- If an unsigned preset is needed later: restrict by whitelisted domains and size/type limits
- EXIF stripping enabled by default; sensitive metadata removed
- Naming convention: `eb360/{type}/{slug}/{filename}`
- Versioning/overwrite policy defined; purge old assets when replacing

E) Observability
- Monitor quota/usage on Cloudinary dashboard (bandwidth, transformations)
- Set alerts for thresholds (optional)

F) Testing
- Once env is set, validate with a simple backend upload (POST `/api/v1/media`) and a frontend render via `EBImage`

## Mise en service des panoramas

1. Choisir `MEDIA_PROVIDER=cloudinary`. Renseigner soit `CLOUDINARY_URL` au format `cloudinary://clé:secret@nom` avec les caractères spéciaux encodés, soit les trois variables séparées. La valeur de `CLOUDINARY_FOLDER_BASE` doit correspondre à l’environnement. Rafraîchir le cache de configuration Laravel après modification.
2. En local, choisir `MEDIA_PROVIDER=local`, lancer `php artisan storage:link` et régler `FRONTEND_URL` sur l’origine publique du site. Vite relaie `/storage` vers Laravel. En serveur partagé, exposer ce chemin sous cette même origine.
3. Depuis l’administration, ouvrir une destination existante en modification. Sélectionner un panorama équirectangulaire 2:1 dont les droits sont vérifiés. L’envoi est immédiat et distinct de la sauvegarde des champs de la fiche. Une photo ordinaire recadrée en 2:1 ne devient pas un panorama.
4. Le dernier panorama de destination publiée apparaît sur l’accueil. La fiche utilise uniquement son propre panorama. Le lecteur Pannellum est chargé au clic et propose la photo seule en cas d’échec. Le retrait logique du dernier média peut réafficher une version antérieure. Les fichiers restent sur le stockage.
5. Vérifier `GET /api/v1/panorama` et `GET /api/v1/panorama?place_id=ID`, puis le rendu sur téléphone. En l’absence de vue publiée, la réponse contient `data: null`.

Les tests automatisés utilisent un stockage local temporaire, une réponse Cloudinary simulée et une image de test dans Chromium. Une vérification du compte Cloudinary et de la diffusion réelle reste nécessaire avant publication.
