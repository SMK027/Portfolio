// Agrège les rapports Lighthouse (.lighthouseci/lhr-*.json) et axe (axe/*.json)
// puis envoie les scores au site : POST /api/v1/quality-audits.
// Variables : AUDIT_BASE_URL, AUDIT_API_TOKEN (facultatif : sans jeton, rien n'est envoyé),
// GITHUB_RUN_ID, GITHUB_SHA, LHCI_LINKS (JSON url => rapport public, facultatif).
import { readFileSync, readdirSync, existsSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const base = (process.env.AUDIT_BASE_URL || '').replace(/\/$/, '');
const normalize = (url) => url.replace(/\/$/, '') || url;
const results = new Map();
const entry = (url) => {
    const key = normalize(url);
    if (!results.has(key)) results.set(key, { url: key });
    return results.get(key);
};

// Lighthouse : plusieurs passages par URL, on garde la médiane de chaque catégorie.
const runs = new Map();
if (existsSync('.lighthouseci')) {
    for (const file of readdirSync('.lighthouseci').filter((f) => f.startsWith('lhr-') && f.endsWith('.json'))) {
        const lhr = JSON.parse(readFileSync(join('.lighthouseci', file), 'utf8'));
        const key = normalize(lhr.requestedUrl || lhr.finalUrl);
        if (!runs.has(key)) runs.set(key, []);
        runs.get(key).push(lhr.categories);
    }
}
const median = (values) => {
    const sorted = values.filter((v) => typeof v === 'number').sort((a, b) => a - b);
    return sorted.length ? Math.round(sorted[Math.floor(sorted.length / 2)] * 100) : null;
};
for (const [url, categories] of runs) {
    Object.assign(entry(url), {
        performance: median(categories.map((c) => c.performance?.score)),
        accessibility: median(categories.map((c) => c.accessibility?.score)),
        best_practices: median(categories.map((c) => c['best-practices']?.score)),
        seo: median(categories.map((c) => c.seo?.score)),
    });
}

// axe : un fichier JSON par URL (sortie de @axe-core/cli).
if (existsSync('axe')) {
    for (const file of readdirSync('axe').filter((f) => f.endsWith('.json'))) {
        for (const report of [].concat(JSON.parse(readFileSync(join('axe', file), 'utf8')))) {
            const violations = report.violations || [];
            Object.assign(entry(report.url), {
                axe_violations: violations.length,
                axe_details: violations.slice(0, 100).map((v) => ({ id: v.id, impact: v.impact, nodes: v.nodes?.length || 0, help: (v.help || '').slice(0, 300) })),
            });
        }
    }
}

const links = JSON.parse(process.env.LHCI_LINKS || '{}');
for (const [url, report] of Object.entries(links)) entry(url).report_url = report;

const payload = {
    run_id: process.env.GITHUB_RUN_ID ? `${process.env.GITHUB_RUN_ID}-${process.env.GITHUB_RUN_ATTEMPT || 1}` : `local-${Date.now()}`,
    commit: process.env.GITHUB_SHA || null,
    results: [...results.values()].filter((r) => !base || r.url.startsWith(base)),
};
writeFileSync('audit-summary.json', JSON.stringify(payload, null, 2));

// Résumé lisible dans l'onglet du workflow.
const lines = ['| Page | Perf. | Access. | Bonnes pratiques | SEO | axe |', '|---|---:|---:|---:|---:|---:|'];
for (const r of payload.results) lines.push(`| ${r.url.replace(base, '') || '/'} | ${r.performance ?? '—'} | ${r.accessibility ?? '—'} | ${r.best_practices ?? '—'} | ${r.seo ?? '—'} | ${r.axe_violations ?? '—'} |`);
if (process.env.GITHUB_STEP_SUMMARY) writeFileSync(process.env.GITHUB_STEP_SUMMARY, `## Audit qualité\n\n${lines.join('\n')}\n`, { flag: 'a' });
console.log(lines.join('\n'));

if (!process.env.AUDIT_API_TOKEN) {
    console.log('AUDIT_API_TOKEN absent : résultats non envoyés au site.');
    process.exit(0);
}
const response = await fetch(`${base}/api/v1/quality-audits`, {
    method: 'POST',
    headers: { Authorization: `Bearer ${process.env.AUDIT_API_TOKEN}`, 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify(payload),
});
console.log(`Envoi au site : HTTP ${response.status}`);
if (!response.ok) {
    console.error(await response.text());
    process.exit(1);
}
