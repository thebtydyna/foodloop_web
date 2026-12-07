/* =========================================================================
   FoodLoop - script.js
   Un seul fichier JavaScript pour tout le projet.
   Les champs de saisie, les contraintes et les conditions sont gérés ici :
   les pages HTML/PHP ne contiennent AUCUN attribut de validation HTML5
   (required, pattern, min, max, minlength, maxlength, step, type=email/number/tel...).
   ========================================================================= */
'use strict';

/* -------------------------------------------------------------------------
   1. EXPRESSIONS RÉGULIÈRES
   ------------------------------------------------------------------------- */
const REGEX = {
    email: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/,
    telephone: /^\+?[0-9 ()-]{8,20}$/,
    nom: /^[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ' .-]*$/,
    reference: /^CMD-\d{1,9}$/i,
    decimal: /^\d+([.,]\d{1,2})?$/,
    majuscule: /[A-Z]/,
    minuscule: /[a-z]/,
    chiffre: /[0-9]/
};

/* -------------------------------------------------------------------------
   2. RÈGLES DE CHAQUE FORMULAIRE
   Clé = id du formulaire ; sous-clé = attribut name du champ.
   type      : texte | nom | email | telephone | decimal | select | motdepasse | confirmation | reference
   requis    : champ obligatoire
   requisSi  : fonction(valeurs) -> booléen (condition d'obligation)
   min / max : longueur minimale / maximale (texte)
   minVal / maxVal : valeur minimale / maximale (decimal)
   ------------------------------------------------------------------------- */
const REGLES = {
    formLogin: {
        email: { label: 'Email', type: 'email', requis: true, max: 120, placeholder: 'nom@exemple.com' },
        password: { label: 'Mot de passe', type: 'texte', requis: true, max: 60, placeholder: 'Votre mot de passe' }
    },

    formRestaurant: {
        nom: { label: 'Nom', type: 'texte', requis: true, min: 2, max: 80, placeholder: 'Nom du restaurant' },
        email: { label: 'Email', type: 'email', max: 120, placeholder: 'restaurant@exemple.com' },
        telephone: { label: 'Téléphone', type: 'telephone', requis: true, max: 20, placeholder: '+216 ...' },
        adresse: { label: 'Adresse', type: 'texte', requis: true, min: 5, max: 160, placeholder: 'Adresse du restaurant' },
        description: { label: 'Description', type: 'texte', max: 300, placeholder: 'Présentation du restaurant' }
    },

    formPlat: {
        restaurant_id: { label: 'Restaurant', type: 'select', requis: true },
        nom: { label: 'Nom du plat', type: 'texte', requis: true, min: 2, max: 80, placeholder: 'Nom du plat' },
        categorie: { label: 'Catégorie', type: 'select', requis: true },
        prix: { label: 'Prix', type: 'decimal', requis: true, minVal: 0.01, maxVal: 9999.99, placeholder: '0.00' },
        description: { label: 'Description', type: 'texte', max: 250, placeholder: 'Ingrédients, taille, etc.' },
        disponibilite: { label: 'Disponibilité', type: 'select', requis: true }
    },

    formCommande: {
        restaurant_id: { label: 'Restaurant', type: 'select', requis: true },
        client: { label: 'Client', type: 'nom', requis: true, min: 2, max: 80, placeholder: 'Nom du client' },
        montant: { label: 'Montant', type: 'decimal', requis: true, minVal: 0.01, maxVal: 99999.99, placeholder: '0.00' },
        statut: { label: 'Statut', type: 'select', requis: true }
    },

    formLivraison: {
        commande_id: { label: 'Commande', type: 'select', requis: true },
        livreur_id: {
            label: 'Livreur', type: 'select',
            // Condition : un livreur est obligatoire dès que la livraison n'est plus "À assigner"
            requisSi: (v) => v.statut !== '' && v.statut !== 'À assigner'
        },
        adresse: { label: 'Adresse de livraison', type: 'texte', requis: true, min: 5, max: 160, placeholder: 'Rue, ville' },
        statut: { label: 'Statut', type: 'select', requis: true }
    },

    formUtilisateur: {
        nom: { label: 'Nom', type: 'nom', requis: true, min: 2, max: 80, placeholder: 'Nom complet' },
        email: { label: 'Email', type: 'email', requis: true, max: 120, placeholder: 'nom@exemple.com' },
        // Condition : mot de passe obligatoire à la création, facultatif à la modification
        mot_de_passe: {
            label: 'Mot de passe', type: 'motdepasse', max: 60, placeholder: '8 caractères minimum',
            requisSi: (v) => v.mode === 'ajout'
        },
        confirmation: {
            label: 'Confirmation', type: 'confirmation', de: 'mot_de_passe', max: 60, placeholder: 'Retapez le mot de passe',
            requisSi: (v) => v.mot_de_passe !== ''
        },
        role: { label: 'Rôle', type: 'select', requis: true }
    },

    // Front office : commande passée par un client
    formCommandeClient: {
        restaurant_id: { label: 'Restaurant', type: 'select', requis: true },
        client: { label: 'Votre nom', type: 'nom', requis: true, min: 2, max: 80, placeholder: 'Nom et prénom' },
        adresse: { label: 'Adresse de livraison', type: 'texte', requis: true, min: 5, max: 160, placeholder: 'Rue, ville' },
        montant: { label: 'Montant', type: 'decimal', requis: true, minVal: 0.01, maxVal: 9999.99, placeholder: '0.00' }
    },

    // Front office : suivi d'une commande
    formSuivi: {
        reference: { label: 'Référence', type: 'reference', requis: true, max: 13, placeholder: 'CMD-000001' }
    }
};

/* Champs dont la valeur ne doit pas être "nettoyée" avec trim() */
const TYPES_SANS_TRIM = ['motdepasse', 'confirmation'];

/* -------------------------------------------------------------------------
   3. OUTILS
   ------------------------------------------------------------------------- */
function el(id) {
    return document.getElementById(id);
}

/* Affiche un message dans la zone #message (présente dans chaque page) */
function message(texte, type) {
    const zone = el('message');
    if (!zone) return;
    zone.textContent = texte;
    zone.className = 'alert ' + (type || 'error');
    masquerMessageApres(zone);
}

function masquerMessageApres(zone) {
    clearTimeout(zone._minuteur);
    zone._minuteur = setTimeout(() => zone.classList.add('hidden'), 5000);
}

/* -------------------------------------------------------------------------
   4. VALIDATION D'UNE VALEUR
   Retourne un message d'erreur ou '' si la valeur est correcte.
   ------------------------------------------------------------------------- */
function validerValeur(regle, valeur, champ, valeurs) {
    const requis = typeof regle.requisSi === 'function' ? regle.requisSi(valeurs) : !!regle.requis;
    const nom = regle.label;

    if (valeur === '') {
        return requis ? nom + ' est obligatoire.' : '';
    }

    /* Listes déroulantes : la valeur doit exister dans la liste */
    if (regle.type === 'select') {
        const existe = Array.from(champ.options).some((o) => o.value === valeur);
        return existe ? '' : nom + ' : choix invalide.';
    }

    /* Nombres décimaux */
    if (regle.type === 'decimal') {
        if (!REGEX.decimal.test(valeur)) {
            return nom + ' doit être un nombre positif (2 décimales maximum).';
        }
        const nombre = Number(valeur.replace(',', '.'));
        const minVal = regle.minVal !== undefined ? regle.minVal : 0.01;
        const maxVal = regle.maxVal !== undefined ? regle.maxVal : 99999.99;
        if (nombre < minVal) return nom + ' doit être supérieur ou égal à ' + minVal.toFixed(2) + '.';
        if (nombre > maxVal) return nom + ' ne doit pas dépasser ' + maxVal.toFixed(2) + '.';
        return '';
    }

    /* Longueurs */
    if (regle.min && valeur.length < regle.min) {
        return nom + ' doit contenir au moins ' + regle.min + ' caractères.';
    }
    if (regle.max && valeur.length > regle.max) {
        return nom + ' ne doit pas dépasser ' + regle.max + ' caractères.';
    }

    /* Formats */
    switch (regle.type) {
        case 'nom':
            if (!REGEX.nom.test(valeur)) return nom + ' ne doit contenir que des lettres, espaces, apostrophes, points et tirets.';
            break;
        case 'email':
            if (!REGEX.email.test(valeur)) return 'Veuillez saisir une adresse email valide.';
            break;
        case 'telephone':
            if (!REGEX.telephone.test(valeur) || valeur.replace(/\D/g, '').length < 8) {
                return nom + ' invalide (8 chiffres minimum ; chiffres, +, espaces, ( ) et - autorisés).';
            }
            break;
        case 'reference':
            if (!REGEX.reference.test(valeur)) return 'La référence doit ressembler à CMD-000001.';
            break;
        case 'motdepasse':
            if (valeur.length < 8) return 'Le mot de passe doit contenir au moins 8 caractères.';
            if (!REGEX.majuscule.test(valeur) || !REGEX.minuscule.test(valeur) || !REGEX.chiffre.test(valeur)) {
                return 'Le mot de passe doit contenir une majuscule, une minuscule et un chiffre.';
            }
            break;
        case 'confirmation':
            if (valeur !== valeurs[regle.de]) return 'La confirmation ne correspond pas au mot de passe.';
            break;
    }
    return '';
}

/* -------------------------------------------------------------------------
   5. AFFICHAGE DES ERREURS SOUS LES CHAMPS
   ------------------------------------------------------------------------- */
function afficherErreur(champ, texte) {
    const bloc = champ.closest('.champ');
    if (!bloc) return;
    let zone = bloc.querySelector('.erreur');
    if (!zone) {
        zone = document.createElement('span');
        zone.className = 'erreur';
        bloc.appendChild(zone);
    }
    zone.textContent = texte;
    bloc.classList.toggle('invalide', texte !== '');
}

/* -------------------------------------------------------------------------
   6. SAISIE : filtrage des caractères et longueur maximale
   (remplace maxlength / type=number / type=tel de HTML5)
   ------------------------------------------------------------------------- */
function controlerSaisie(champ, regle) {
    let valeur = champ.value;
    if (regle.type === 'decimal') valeur = valeur.replace(/[^0-9.,]/g, '');
    if (regle.type === 'telephone') valeur = valeur.replace(/[^0-9+ ()-]/g, '');
    if (regle.max && valeur.length > regle.max) valeur = valeur.slice(0, regle.max);
    if (valeur !== champ.value) champ.value = valeur;
}

/* -------------------------------------------------------------------------
   7. INITIALISATION D'UN FORMULAIRE
   ------------------------------------------------------------------------- */
function lireValeurs(form, regles) {
    const valeurs = {};
    Object.keys(regles).forEach((nom) => {
        const champ = form.elements[nom];
        if (!champ) return;
        valeurs[nom] = TYPES_SANS_TRIM.includes(regles[nom].type) ? champ.value : champ.value.trim();
    });
    /* champs cachés utiles aux conditions (ex : mode = ajout / modification) */
    Array.from(form.elements).forEach((c) => {
        if (c.type === 'hidden' && c.name && !(c.name in valeurs)) valeurs[c.name] = c.value;
    });
    return valeurs;
}

function validerFormulaire(form, regles) {
    const valeurs = lireValeurs(form, regles);
    const erreurs = {};
    Object.keys(regles).forEach((nom) => {
        const champ = form.elements[nom];
        if (!champ) return;
        const texte = validerValeur(regles[nom], valeurs[nom], champ, valeurs);
        afficherErreur(champ, texte);
        if (texte) erreurs[nom] = texte;
    });
    return { valeurs, erreurs };
}

function initFormulaire(form) {
    const regles = REGLES[form.id];
    if (!regles) return;
    form.noValidate = true; /* la validation du navigateur est désactivée : tout passe par ce script */

    Object.keys(regles).forEach((nom) => {
        const champ = form.elements[nom];
        if (!champ) return;
        const regle = regles[nom];

        if (regle.placeholder) champ.setAttribute('placeholder', regle.placeholder);

        champ.addEventListener('input', () => {
            controlerSaisie(champ, regle);
            afficherErreur(champ, '');
        });

        /* Quand un champ change, les champs qui en dépendent sont revérifiés */
        champ.addEventListener('change', () => {
            const valeurs = lireValeurs(form, regles);
            Object.keys(regles).forEach((autre) => {
                const dependant = form.elements[autre];
                if (!dependant || autre === nom) return;
                if (dependant.closest('.champ') && dependant.closest('.champ').classList.contains('invalide')) {
                    afficherErreur(dependant, validerValeur(regles[autre], valeurs[autre], dependant, valeurs));
                }
            });
        });

        champ.addEventListener('blur', () => {
            const valeurs = lireValeurs(form, regles);
            afficherErreur(champ, validerValeur(regle, valeurs[nom], champ, valeurs));
        });
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const { valeurs, erreurs } = validerFormulaire(form, regles);
        const noms = Object.keys(erreurs);

        if (noms.length > 0) {
            message('Veuillez corriger ' + (noms.length > 1 ? 'les ' + noms.length + ' champs en erreur.' : 'le champ en erreur.'), 'error');
            form.elements[noms[0]].focus();
            return;
        }

        /* Valeurs nettoyées avant l'envoi au serveur */
        Object.keys(regles).forEach((nom) => {
            const champ = form.elements[nom];
            if (!champ) return;
            champ.value = regles[nom].type === 'decimal' ? valeurs[nom].replace(',', '.') : valeurs[nom];
        });

        const bouton = form.querySelector('button[type="submit"]');
        if (bouton) { bouton.disabled = true; bouton.classList.add('charge'); } /* évite le double envoi */
        form.submit();
    });
}

/* -------------------------------------------------------------------------
   8. CONFIRMATION DES SUPPRESSIONS (formulaires portant data-confirm)
   ------------------------------------------------------------------------- */
function initConfirmations() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });
}

/* -------------------------------------------------------------------------
   9. RECHERCHE : filtre les lignes de tableau et les cartes de la page
   ------------------------------------------------------------------------- */
function initRecherche() {
    const champ = document.querySelector('input.search');
    if (!champ) return;
    champ.setAttribute('placeholder', 'Rechercher...');
    champ.addEventListener('input', () => {
        const terme = champ.value.trim().toLowerCase();
        document.querySelectorAll('tbody tr, .filtrable').forEach((element) => {
            element.classList.toggle('hidden', terme !== '' && !element.textContent.toLowerCase().includes(terme));
        });
    });
}

/* -------------------------------------------------------------------------
   10. INTERFACE : menu mobile, mot de passe visible, compteurs, animations
   ------------------------------------------------------------------------- */
function initMenuMobile() {
    const bouton = document.querySelector('.menu-toggle');
    if (!bouton) return;
    const basculer = (ouvert) => {
        document.body.classList.toggle('menu-ouvert', ouvert);
        bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
    };
    bouton.addEventListener('click', () => basculer(!document.body.classList.contains('menu-ouvert')));
    document.querySelectorAll('[data-menu-fermer]').forEach((zone) => zone.addEventListener('click', () => basculer(false)));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') basculer(false); });
}

/* Petit bouton pour afficher / masquer un mot de passe */
function initOeilMotDePasse() {
    document.querySelectorAll('input[type="password"]').forEach((champ) => {
        const bloc = champ.closest('.champ');
        if (!bloc || bloc.querySelector('.oeil')) return;
        bloc.classList.add('avec-oeil');
        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'oeil';
        bouton.textContent = '👁';
        bouton.setAttribute('aria-label', 'Afficher le mot de passe');
        bouton.addEventListener('click', () => {
            const visible = champ.type === 'text';
            champ.type = visible ? 'password' : 'text';
            bouton.textContent = visible ? '👁' : '🙈';
            bouton.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
        });
        champ.insertAdjacentElement('afterend', bouton);
    });
}

/* Les chiffres du tableau de bord montent jusqu'à leur valeur */
function initCompteurs() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('[data-compteur]').forEach((zone) => {
        const cible = parseInt(zone.getAttribute('data-compteur'), 10);
        if (isNaN(cible) || cible <= 0) return;
        const duree = 900;
        const debut = performance.now();
        const pas = (maintenant) => {
            const t = Math.min(1, (maintenant - debut) / duree);
            zone.textContent = Math.round(cible * (1 - Math.pow(1 - t, 3)));
            if (t < 1) requestAnimationFrame(pas);
        };
        requestAnimationFrame(pas);
    });
}

/* Les cartes apparaissent en douceur quand elles entrent à l'écran */
function initApparition() {
    const elements = document.querySelectorAll('.card, .plat, .steps > *');
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const observateur = new IntersectionObserver((entrees) => {
        entrees.forEach((entree) => {
            if (entree.isIntersecting) {
                entree.target.classList.add('visible');
                /* le délai d'entrée ne doit pas ralentir les survols ensuite */
                setTimeout(() => entree.target.style.setProperty('--delai', '0ms'), 1200);
                observateur.unobserve(entree.target);
            }
        });
    }, { threshold: 0.08 });
    elements.forEach((element, i) => {
        element.classList.add('apparait');
        element.style.setProperty('--delai', Math.min(i, 8) * 60 + 'ms');
        observateur.observe(element);
    });
}

/* Les messages se ferment au clic et disparaissent tout seuls */
function initAlertes() {
    document.querySelectorAll('.alert').forEach((zone) => {
        zone.addEventListener('click', () => zone.classList.add('hidden'));
    });
    const zone = el('message');
    if (zone && !zone.classList.contains('hidden')) masquerMessageApres(zone);
}

/* -------------------------------------------------------------------------
   11. DÉMARRAGE
   ------------------------------------------------------------------------- */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form').forEach(initFormulaire);
    initConfirmations();
    initRecherche();
    initMenuMobile();
    initOeilMotDePasse();
    initCompteurs();
    initApparition();
    initAlertes();

    /* retour arrière du navigateur : les boutons d'envoi redeviennent utilisables */
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('button.charge').forEach((b) => { b.disabled = false; b.classList.remove('charge'); });
    });
});
