// Formats d'affichage partagés (montants en euros, version compacte, pourcentages).
const money = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const compact = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 });
const percent = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const signedPercent = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1, signDisplay: 'always' });

export const formatMoney = (n) => money.format(Number.isFinite(n) ? n : 0);

/** 98 781 → « 98,8 k€ » ; 1 059 514 → « 1,1 M€ » ; 80 000 → « 80 k€ ». */
export function formatCompact(n) {
    const a = Math.abs(n);
    if (a >= 1_000_000) return `${compact.format(n / 1_000_000)} M€`;
    if (a >= 1_000) return `${compact.format(n / 1_000)} k€`;
    return `${Math.round(n)} €`;
}

export const formatPercent = (n) => percent.format(Number.isFinite(n) ? n : 0);
export const formatSignedPercent = (n) => signedPercent.format(Number.isFinite(n) ? n : 0);
export const monthLabel = (i) => `M${String(i + 1).padStart(2, '0')}`;
