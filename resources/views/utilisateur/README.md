# Interface utilisateur (rôle non-admin)

Tout le front des utilisateurs est ici. L'admin garde ses anciennes vues
(`exports-choix`, `exports/index`, `admin/…`). Pas de Tailwind : CSS pur, un
fichier par élément, piloté par les tokens.

```
utilisateur/
├── layouts/app.blade.php          squelette HTML commun (fond, barre, footer, @vite)
├── pages/                         une page = un fichier
│   ├── accueil.blade.php          choix de la société + stats
│   ├── dashboard.blade.php        dashboard d'une société
│   └── hero.css                   en-tête des pages
├── components/                    <x-u::dossier.nom />
│   ├── card/                      card.css (bases + couleurs par type), stat-card, societe-card, total-card, quality-card
│   ├── chart/                     evolution-chart (canvas), sparkline (SVG), series.js (couleurs)
│   ├── input/                     period-picker, segmented, select
│   ├── navigation/                topbar
│   └── feedback/                  alert
├── ui/                            <x-ui::dossier.nom />
│   ├── theme/                     tokens.css (TOUTE la charte), base.css
│   ├── animation/                 backdrop (grille interactive), reveal, count-up, word-reveal, motion.js, reduced-motion
│   ├── microinteraction/          ripple, spotlight (halo + tilt), live-dot, press
│   └── text/                      page-title, section-title, kicker, badge, money, format.js
├── utilisateur.css                entrée Vite : importe tous les .css
└── utilisateur.js                 entrée Vite : branche tous les init*()
```

## Règles
- **Changer le design global** → `ui/theme/tokens.css` (couleurs, typo, rayons, ombres, durées).
- **Changer un élément** → son dossier : `.blade.php` (HTML), `.css` (style), `.js` (comportement).
- **Nouveau composant** → créer les fichiers à côté, puis ajouter l'import dans `utilisateur.css` / `utilisateur.js`.
- Classes préfixées `u-` (BEM : `u-bloc__element`, état `is-…`). Hooks JS en `data-u-…`, jamais sur les classes.
- Les vues ne calculent rien : les données viennent de `app/Services/Utilisateur/*`.
- Les composants communiquent par événements DOM : `u:period-change`, `u:segmented-change`, `u:revealed`.
