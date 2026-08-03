<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Scoped form chrome CSS — always injected with rendered markup.
 *
 * Public pages usually also get Tailwind utilities via VoodBuilder `@source`
 * of {@see FormTailwind}. Filament admin themes do not scan those classes, so
 * verify/action buttons and checkbox gaps would be invisible or cramped without
 * this fallback (semantic `.vforms-*` hooks).
 */
final class FormChromeCss
{
    public static function styleTag(): string
    {
        return <<<'CSS'
<style data-vforms-css>
.vforms-form{display:block;width:100%;box-sizing:border-box;color:#0f172a;font-size:14px;line-height:1.45}
.vforms-form *,.vforms-form *::before,.vforms-form *::after{box-sizing:border-box}
.vforms-form-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:1rem;margin:0;width:100%}
@media (min-width:768px){
  .vforms-form-grid{grid-template-columns:repeat(6,minmax(0,1fr))}
}
.vforms-form-field{min-width:0;display:flex;flex-direction:column;align-items:stretch;width:100%}
.vforms-form-field--full{grid-column:1 / -1}
.vforms-form-field--half{grid-column:span 1 / span 1}
.vforms-form-field--third{grid-column:span 1 / span 1}
.vforms-form-field--two_thirds{grid-column:span 1 / span 1}
@media (min-width:768px){
  .vforms-form-field--half{grid-column:span 3 / span 3}
  .vforms-form-field--third{grid-column:span 2 / span 2}
  .vforms-form-field--two_thirds{grid-column:span 4 / span 4}
}
.vforms-form-field.is-hidden,.vforms-form-field--hidden{display:none!important}
.vforms-form-label{display:block;width:100%;margin:0 0 .35rem;font-weight:600;color:#0f172a}
.vforms-form-req{color:#ef4444}
.vforms-form-control{display:block;width:100%;border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;padding:.55rem .75rem;font:inherit;color:inherit}
.vforms-form-control:focus{outline:2px solid #38bdf8;outline-offset:1px}
.vforms-form-help,.vforms-form-editor-hint,.vforms-form-panel__desc,.vforms-form-verify-status,.vforms-form-field-error{display:block;width:100%;margin:.35rem 0 0;font-size:12px;color:#64748b}
.vforms-form-verify-status[data-state="ok"],.vforms-form-field-error[data-state="ok"]{color:#15803d}
.vforms-form-verify-status[data-state="error"],.vforms-form-field-error,.vforms-form-field-error[data-state="error"]{color:#b91c1c}
.vforms-form-intro,.vforms-form-outro{margin:0 0 1rem;color:#475569}
.vforms-form-outro{margin:1rem 0 0}
.vforms-form-heading{margin:0;font-size:1.1rem;font-weight:700;color:#0f172a}
.vforms-form-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem;align-items:center;width:100%}
.vforms-form-btn{appearance:none;border:1px solid transparent;border-radius:.5rem;padding:.6rem 1.1rem;font:inherit;font-weight:600;cursor:pointer;line-height:1.25}
.vforms-form-btn:disabled{opacity:.45;cursor:not-allowed}
.vforms-form-btn--primary{background:#0284c7;border-color:#0284c7;color:#fff}
.vforms-form-btn--primary:hover:not(:disabled){background:#0369a1;border-color:#0369a1}
.vforms-form-btn--ghost{background:#e2e8f0;border-color:#cbd5e1;color:#0f172a}
.vforms-form-btn--ghost:hover:not(:disabled){background:#cbd5e1;border-color:#94a3b8}
.vforms-form-message{margin-top:.75rem;font-size:13px}
.vforms-form-message[data-state="ok"]{color:#15803d}
.vforms-form-message[data-state="error"],.vforms-form-message[data-state="blocked"]{color:#b91c1c}
.vforms-form-honeypot{position:absolute!important;left:-9999px!important;height:1px;width:1px;overflow:hidden}
.vforms-form-tabs{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 1rem;width:100%}
.vforms-form-tab{appearance:none;border:1px solid #cbd5e1;background:#fff;border-radius:999px;padding:.4rem .9rem;cursor:pointer;font:inherit;font-size:14px;color:#334155}
.vforms-form-tab.is-active,.vforms-form-tab[data-vforms-tab-active="1"]{background:#0284c7;border-color:#0284c7;color:#fff}
.vforms-form-steps{display:flex;flex-wrap:wrap;gap:.75rem;list-style:none;margin:0 0 1rem;padding:0;width:100%}
.vforms-form-step{display:flex;align-items:center;gap:.4rem;color:#64748b;font-size:13px}
.vforms-form-step.is-active,.vforms-form-step[data-vforms-step-active="1"]{color:#0284c7;font-weight:600}
.vforms-form-step__index{display:inline-flex;width:1.4rem;height:1.4rem;align-items:center;justify-content:center;border-radius:999px;background:#e2e8f0;font-size:12px;color:#334155}
.vforms-form-step.is-active .vforms-form-step__index,.vforms-form-step[data-vforms-step-active="1"] .vforms-form-step__index{background:#0284c7;color:#fff}
.vforms-form-panel{display:block;width:100%}
.vforms-form-radios{display:flex;flex-direction:column;gap:.4rem;width:100%}
.vforms-form-verify{display:flex;gap:.5rem;align-items:stretch;width:100%}
.vforms-form-verify .vforms-form-control{flex:1;min-width:0}
.vforms-form-verify .vforms-form-btn{flex-shrink:0;white-space:nowrap}
.vforms-check-row{position:relative;display:flex;column-gap:.75rem;row-gap:.25rem;align-items:flex-start;width:100%;max-width:100%}
.vforms-check-control{display:flex;height:1.5rem;flex-shrink:0;align-items:center}
.vforms-check-control input[type="checkbox"],.vforms-check-control input[type="radio"],.vforms-checkbox-input,.vforms-radio-input{width:1rem;height:1rem;margin:0;flex-shrink:0;accent-color:#0284c7}
.vforms-check-copy{font-size:.875rem;line-height:1.5;min-width:0;flex:1}
.vforms-check-label{display:inline-block;font-weight:500;color:#0f172a;cursor:pointer}
.vforms-check-description{margin:.15rem 0 0;color:#64748b}
.vforms-tags{display:flex;flex-direction:column;gap:.5rem;width:100%}
.vforms-tags__chips{display:flex;flex-wrap:wrap;gap:.35rem;min-height:0}
.vforms-tags__chip{display:inline-flex;align-items:center;gap:.35rem;padding:.25rem .55rem;border-radius:.4rem;background:#e0f2fe;color:#0c4a6e;font-size:13px}
.vforms-tags__chip-remove{appearance:none;border:0;background:transparent;color:inherit;cursor:pointer;font:inherit;line-height:1;padding:0}
.vforms-tags__values{display:none}
.vforms-typeahead{position:relative;width:100%}
.vforms-typeahead__list{position:absolute;z-index:40;left:0;right:0;top:calc(100% + .25rem);margin:0;padding:.25rem;list-style:none;max-height:16rem;overflow:auto;border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;box-shadow:0 10px 25px rgba(15,23,42,.12)}
.vforms-typeahead__option{display:block;width:100%;text-align:left;border:0;background:transparent;border-radius:.35rem;padding:.45rem .6rem;font:inherit;color:inherit;cursor:pointer}
.vforms-typeahead__option:hover,.vforms-typeahead__option.is-active{background:#e0f2fe;color:#0c4a6e}
.vforms-typeahead__empty{padding:.55rem .6rem;color:#64748b;font-size:12px}
.vforms-form-signature{display:flex;flex-direction:column;gap:.5rem;width:100%}
.vforms-form-signature__canvas{border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;touch-action:none;max-width:100%}
.vforms-form-html{width:100%;font-size:14px;color:#334155}
.vforms-comparison-list{width:100%;margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:.5rem}
.vforms-comparison-row{display:flex;gap:.75rem;align-items:flex-start;border-radius:.5rem;border:1px solid #cbd5e1;padding:.55rem .75rem;font-size:14px}
.vforms-comparison-row--pass{border-color:#bbf7d0;background:#f0fdf4;color:#14532d}
.vforms-comparison-row--fail{border-color:#fecaca;background:#fef2f2;color:#7f1d1d}
.vforms-comparison-empty{margin:0;font-size:14px;color:#64748b}
</style>
CSS;
    }
}
