<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Scoped form chrome CSS — always injected with rendered markup.
 *
 * Colors follow VoodBuilder theme tokens (`--color-vp-*`) so public pages
 * and Filament Fill forms pick up the active brand instead of hardcoded sky.
 * On VoodBuilder hosts, {@see VoodbuilderThemeBridge} injects this chrome (and
 * a token bridge) from vforms — voodbuilder itself does not own form CSS.
 * This fallback keeps chrome visible when Tailwind utilities are missing
 * (e.g. Filament admin without FormTailwind in `@source`).
 *
 * Step/tab panels, messages, and nav buttons use the HTML `hidden` attribute.
 * Chrome rules set `display` on `.vforms-form-panel` / `.vforms-form-grid`,
 * which otherwise beat the UA `[hidden]{display:none}` on standalone view/embed
 * pages that lack Tailwind preflight (Filament admin includes it).
 *
 * Navigated steps put both `.vforms-form-panel` and `.vforms-form-grid` on the
 * same node — panel must not win with `display:block` over the grid.
 * View/embed also lack Tailwind utilities (`grid`, `gap-*`, `md:grid-cols-*`,
 * `hidden`); semantic classes plus scoped utility fallbacks cover that gap
 * without loading a remote Tailwind CDN.
 */
final class FormChromeCss
{
    public static function styleTag(): string
    {
        $css = str_replace(
            '/*__VFORMS_STEPS_CSS__*/',
            self::stepsCss(),
            <<<'CSS'
<style data-vforms-css>
.vforms-form{
  --vforms-brand:var(--color-vp-brand-2,var(--color-vp-brand-1,#3a5ccc));
  --vforms-brand-strong:var(--color-vp-brand-1,#3451b2);
  --vforms-brand-soft:var(--color-vp-brand-3,var(--color-vp-brand-2,#5672cd));
  --vforms-bg:var(--color-vp-bg-elv,var(--color-vp-bg,#fff));
  --vforms-bg-muted:var(--color-vp-bg-alt,#f6f6f7);
  --vforms-text:var(--color-vp-text-1,#3c3c43);
  --vforms-text-muted:var(--color-vp-text-2,#67676c);
  --vforms-text-soft:var(--color-vp-text-3,#929295);
  --vforms-divider:var(--color-vp-divider,#e2e2e3);
  --vforms-tint:color-mix(in srgb,var(--color-vp-brand-1,var(--vforms-brand-strong)) 10%,var(--color-vp-bg-elv,var(--vforms-bg)));
  --vforms-tint-strong:color-mix(in srgb,var(--color-vp-brand-1,var(--vforms-brand-strong)) 14%,var(--color-vp-bg-elv,var(--vforms-bg)));
  --vforms-tint-border:color-mix(in srgb,var(--color-vp-brand-1,var(--vforms-brand-strong)) 28%,var(--color-vp-divider,var(--vforms-divider)));
  --vforms-tint-border-strong:color-mix(in srgb,var(--color-vp-brand-1,var(--vforms-brand-strong)) 38%,var(--color-vp-divider,var(--vforms-divider)));
  color-scheme:light;
  display:block;width:100%;box-sizing:border-box;color:var(--vforms-text);
  font-family:inherit;font-size:inherit;line-height:inherit
}
.vforms-form *,.vforms-form *::before,.vforms-form *::after{box-sizing:border-box}
.vforms-form [hidden]{display:none!important}
.vforms-form-grid,.vforms-form .grid{display:grid;grid-template-columns:minmax(0,1fr);gap:1.25rem;margin:0;width:100%}
.vforms-form .grid-cols-1{grid-template-columns:minmax(0,1fr)}
.vforms-form .gap-0{gap:0}
.vforms-form .gap-1,.vforms-form .gap-y-1{gap:.25rem}
.vforms-form .gap-1\.5,.vforms-form .gap-y-1\.5{gap:.375rem}
.vforms-form .gap-2{gap:.5rem}
.vforms-form .gap-3,.vforms-form .gap-x-3{gap:.75rem}
.vforms-form .gap-4{gap:1rem}
.vforms-form .gap-5{gap:1.25rem}
.vforms-form .col-span-1{grid-column:span 1 / span 1}
@media (min-width:768px){
  .vforms-form-grid,.vforms-form .md\:grid-cols-6{grid-template-columns:repeat(6,minmax(0,1fr))}
  .vforms-form .md\:grid-cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}
  .vforms-form .md\:col-span-2{grid-column:span 2 / span 2}
  .vforms-form .md\:col-span-3{grid-column:span 3 / span 3}
  .vforms-form .md\:col-span-4{grid-column:span 4 / span 4}
  .vforms-form .md\:col-span-6{grid-column:span 6 / span 6}
}
.vforms-form-field{min-width:0;display:flex;flex-direction:column;align-items:stretch;gap:.5rem;width:100%}
/* After display:flex — keep visibility hides winning (Filament utilities can load later). */
.vforms-form .hidden,
.vforms-form .vforms-form-field.hidden,
.vforms-form .vforms-form-field.is-hidden,
.vforms-form .vforms-form-field--hidden,
.vforms-form-field.is-hidden,
.vforms-form-field--hidden{display:none!important}
.vforms-form-field--full{grid-column:1 / -1}
.vforms-form-field--half{grid-column:span 1 / span 1}
.vforms-form-field--third{grid-column:span 1 / span 1}
.vforms-form-field--two_thirds{grid-column:span 1 / span 1}
@media (min-width:768px){
  .vforms-form-field--half{grid-column:span 3 / span 3}
  .vforms-form-field--third{grid-column:span 2 / span 2}
  .vforms-form-field--two_thirds{grid-column:span 4 / span 4}
}
.vforms-form-label{display:block;width:100%;margin:0;font:inherit;font-weight:600;color:var(--vforms-text);line-height:1.35}
.vforms-form-req{color:#ef4444}
.vforms-form-control{display:block;width:100%;min-height:2.75em;border:1px solid var(--vforms-divider)!important;border-radius:.5rem!important;background-color:var(--vforms-bg)!important;padding:.55em .75em;font:inherit;color:var(--vforms-text)!important}
.vforms-form-control:focus{outline:2px solid color-mix(in srgb,var(--vforms-brand) 55%,transparent);outline-offset:1px;border-color:var(--vforms-brand)!important}
.vforms-form-control[readonly],.vforms-form-control:disabled,.vforms-calculated{border-color:var(--vforms-divider)!important;background-color:var(--vforms-bg)!important;color:var(--vforms-text)!important;font-weight:500;cursor:default}
.vforms-form-control--info{border-color:var(--vforms-tint-border-strong)!important;background-color:var(--vforms-tint-strong)!important;color:var(--vforms-brand-strong)!important;font-weight:600;resize:none;cursor:default;overflow:hidden;field-sizing:content;min-height:2.75em;height:auto;white-space:pre-wrap;overflow-wrap:anywhere}
.vforms-form-control--info:focus,.vforms-form-control[readonly]:focus,.vforms-calculated:focus{outline:none;border-color:var(--vforms-divider)!important}
.vforms-calculated{display:flex;align-items:center;width:100%;min-height:2.75em;border:1px solid var(--vforms-divider)!important;border-radius:.5rem!important;background-color:var(--vforms-bg)!important;padding:.55em .75em;font:inherit;line-height:1.35}
.vforms-calculated [data-vforms-calculated-display]{flex:1;min-width:0}
textarea.vforms-form-control--info{line-height:1.45}
/* Native <select>: background-color alone hides UA chevrons — paint an explicit indicator (light + dark). */
.vforms-form select.vforms-form-control,.vforms-form-control:is(select){
  -webkit-appearance:none!important;appearance:none!important;
  padding-right:2.35em!important;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='M6 8l4 4 4-4' stroke='%2367676c' stroke-width='1.75' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")!important;
  background-repeat:no-repeat!important;background-position:right .75em center!important;background-size:1.05em 1.05em!important;
  cursor:pointer;white-space:nowrap;text-overflow:ellipsis;overflow:hidden
}
.dark .vforms-form select.vforms-form-control,.dark .vforms-form-control:is(select),
[data-theme="dark"] .vforms-form select.vforms-form-control,[data-theme="dark"] .vforms-form-control:is(select),
html.dark .vforms-form select.vforms-form-control,html.dark .vforms-form-control:is(select){
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='M6 8l4 4 4-4' stroke='%23c0c0c4' stroke-width='1.75' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")!important
}
.vforms-form select.vforms-form-control:disabled,.vforms-form-control:is(select):disabled{cursor:default;opacity:.7}
/* Date / datetime: light picker chrome + visible calendar affordance (native indicator can vanish with dark scheme). */
.vforms-form input[type="date"].vforms-form-control,
.vforms-form input[type="datetime-local"].vforms-form-control,
.vforms-form-control:is(input[type="date"],input[type="datetime-local"]){
  color-scheme:light!important;
  position:relative;
  -webkit-appearance:none;appearance:none;
  padding-right:2.5em!important;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none'%3E%3Crect x='3.5' y='4.5' width='13' height='12' rx='1.5' stroke='%2367676c' stroke-width='1.5'/%3E%3Cpath d='M3.5 8h13M7 3v3M13 3v3' stroke='%2367676c' stroke-width='1.5' stroke-linecap='round'/%3E%3C/svg%3E")!important;
  background-repeat:no-repeat!important;background-position:right .7em center!important;background-size:1.15em 1.15em!important;
  background-color:var(--vforms-bg)!important;color:var(--vforms-text)!important
}
.vforms-form input[type="date"].vforms-form-control::-webkit-calendar-picker-indicator,
.vforms-form input[type="datetime-local"].vforms-form-control::-webkit-calendar-picker-indicator{
  opacity:0;position:absolute;right:0;width:2.5em;height:100%;cursor:pointer
}
.vforms-form-btn--primary{background-color:var(--vforms-brand)!important;border-color:var(--vforms-brand)!important;color:#fff!important}
.vforms-form-btn--primary:hover:not(:disabled){background-color:var(--vforms-brand-strong)!important;border-color:var(--vforms-brand-strong)!important}
.vforms-form-btn--ghost{background-color:var(--vforms-bg-muted)!important;border-color:var(--vforms-divider)!important;color:var(--vforms-text)!important}
.vforms-form-help,.vforms-form-editor-hint,.vforms-form-panel__desc,.vforms-form-verify-status,.vforms-form-field-error{display:block;width:100%;margin:0;font-size:.875em;line-height:1.45;color:var(--vforms-text-muted)}
.vforms-form-verify-status[data-state="ok"],.vforms-form-field-error[data-state="ok"]{color:#15803d}
.vforms-form-verify-status[data-state="error"],.vforms-form-field-error,.vforms-form-field-error[data-state="error"]{color:#b91c1c}
.vforms-form-intro,.vforms-form-outro{margin:0 0 1.25em;color:var(--vforms-text-muted);font:inherit;line-height:1.5}
.vforms-form-outro{margin:1.25em 0 0}
.vforms-form-heading{margin:0;font:inherit;font-size:1.1em;font-weight:700;color:var(--vforms-text)}
.vforms-form-actions{display:flex;flex-wrap:wrap;gap:.75em;margin-top:1.5em;align-items:center;width:100%}
.vforms-form-btn{appearance:none;border:1px solid transparent;border-radius:.5rem;padding:.6em 1.1em;font:inherit;font-weight:600;cursor:pointer;line-height:1.25}
.vforms-form-btn:disabled{opacity:.45;cursor:not-allowed}
.vforms-form-btn--ghost:hover:not(:disabled){background-color:color-mix(in srgb,var(--vforms-divider) 65%,var(--vforms-bg-muted))!important;border-color:var(--vforms-text-soft)!important}
.vforms-form-message,.vforms-form-message--box{margin:1em 0 0;padding:.9em 1.15em!important;border-radius:.65rem!important;border:1px solid transparent;font-size:.95em;line-height:1.45}
.vforms-form-message[data-state="ok"]{color:#166534;background:#f0fdf4;border-color:#bbf7d0;padding:.9em 1.15em!important}
.vforms-form-message[data-state="error"]{color:#991b1b;background:#fef2f2;border-color:#fecaca;padding:.9em 1.15em!important}
.vforms-form-message[data-state="blocked"]{color:#92400e;background:#fffbeb;border-color:#fde68a;padding:.9em 1.15em!important}
.vforms-form-message[data-state="info"]{color:#1e40af;background:#eff6ff;border-color:#bfdbfe;padding:.9em 1.15em!important}
.vforms-form-result{display:block;width:100%;margin:0;border:1px solid #bbf7d0;border-radius:.85rem;overflow:hidden;background:var(--vforms-bg,#fff);box-shadow:0 1px 2px color-mix(in srgb,var(--vforms-text) 8%,transparent)}
.vforms-form-result__header{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.7rem;padding:1.45rem 1.25rem 1.2rem;background:#f0fdf4;border-bottom:1px solid #bbf7d0;text-align:center}
.vforms-form-result__icon{width:3.35rem;height:3.35rem;border-radius:999px;background:#22c55e;color:#fff;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 0 0 .35rem color-mix(in srgb,#22c55e 18%,transparent)}
.vforms-form-result__icon svg{width:1.7rem;height:1.7rem;display:block}
.vforms-form-result__title{margin:0;font:inherit;font-size:1.05em;font-weight:600;color:var(--vforms-text);line-height:1.35}
.vforms-form-result__body{padding:1.25rem 1.35rem 1.45rem;display:flex;flex-direction:column;gap:.65rem;align-items:stretch}
.vforms-form-result__message{margin:0;font:inherit;font-size:1.08em;font-weight:700;color:#166534;line-height:1.4}
.vforms-form-result__meta{margin:0;font-size:.9em;color:var(--vforms-text-muted);line-height:1.45}
.vforms-form-result__locked{margin:0;font-size:.875em;color:var(--vforms-text-soft);line-height:1.45}
.vforms-form-result__actions{display:flex;flex-wrap:wrap;gap:.75em;margin-top:.4rem}
.vforms-form-result__again{display:inline-flex;align-items:center;gap:.5em}
.vforms-form-result__again svg{width:1.1em;height:1.1em;flex-shrink:0}
.vforms-form.is-submitted > .vforms-form-intro,
.vforms-form.is-submitted > .vforms-form-outro,
.vforms-form.is-submitted > .vforms-form-grid,
.vforms-form.is-submitted > .vforms-form-panel,
.vforms-form.is-submitted > .vforms-form-steps,
.vforms-form.is-submitted > .vforms-form-tabs,
.vforms-form.is-submitted > .vforms-form-actions,
.vforms-form.is-submitted > .vforms-form-message,
.vforms-form.is-submitted > [data-vforms-form-grid],
.vforms-form.is-submitted > [data-vforms-form-panel],
.vforms-form.is-submitted > [data-vforms-form-steps],
.vforms-form.is-submitted > [data-vforms-form-tabs],
.vforms-form.is-submitted > [data-vforms-form-actions],
.vforms-form.is-submitted > [data-vforms-form-message],
.vforms-form.is-submitted > [data-vforms-form-intro],
.vforms-form.is-submitted > [data-vforms-form-outro]{display:none!important}
.vforms-form.is-submitted > .vforms-form-result,
.vforms-form.is-submitted > [data-vforms-form-result]{display:block!important}
.vforms-form-honeypot{position:absolute!important;left:-9999px!important;height:1px;width:1px;overflow:hidden}
.vforms-form-tabs{display:flex;flex-wrap:wrap;gap:.5em;margin:0 0 1.25em;width:100%}
.vforms-form-tab{appearance:none;border:1px solid var(--vforms-divider);background:var(--vforms-bg);border-radius:999px;padding:.4em .9em;cursor:pointer;font:inherit;font-size:.95em;color:var(--vforms-text-muted)}
.vforms-form-tab.is-active,.vforms-form-tab[data-vforms-tab-active="1"]{background:var(--vforms-brand);border-color:var(--vforms-brand);color:#fff}
/*__VFORMS_STEPS_CSS__*/
.vforms-form-panel{display:block;width:100%}
.vforms-form-panel.vforms-form-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:1.25rem;margin:0;width:100%}
@media (min-width:768px){
  .vforms-form-panel.vforms-form-grid{grid-template-columns:repeat(6,minmax(0,1fr))}
}
.vforms-form-panel__desc{margin:0 0 0;padding-bottom:.15em;line-height:1.5}
.vforms-form-verify{display:flex;flex-wrap:nowrap;gap:.5rem;align-items:stretch;width:100%;min-width:0}
.vforms-form-verify .vforms-form-control{flex:1 1 auto;min-width:0}
.vforms-form-verify .vforms-form-btn{flex:0 0 auto;white-space:nowrap;max-width:40%}
.vforms-form-radios{display:flex;flex-direction:row;flex-wrap:nowrap;gap:.75rem 1.25rem;width:100%;overflow-x:auto;align-items:flex-start}
.vforms-check-row{position:relative;display:flex;column-gap:.75rem;row-gap:.25rem;align-items:flex-start;width:100%;max-width:100%}
.vforms-check-control{display:flex;height:1.5rem;flex-shrink:0;align-items:center}
.vforms-check-control input[type="checkbox"],.vforms-check-control input[type="radio"],.vforms-checkbox-input,.vforms-radio-input{
  -webkit-appearance:none;appearance:none;width:1.05rem;height:1.05rem;margin:0;flex-shrink:0;
  border:1.5px solid var(--vforms-divider);border-radius:.28rem;background-color:var(--vforms-bg)!important;
  color-scheme:light;accent-color:var(--vforms-brand);cursor:pointer;vertical-align:middle;
  box-shadow:inset 0 0 0 1px transparent
}
.vforms-check-control input[type="radio"],.vforms-radio-input{border-radius:999px}
.vforms-check-control input[type="checkbox"]:checked,.vforms-checkbox-input:checked,
.vforms-check-control input[type="radio"]:checked,.vforms-radio-input:checked{
  background-color:var(--vforms-brand)!important;border-color:var(--vforms-brand)!important;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='none'%3E%3Cpath d='M3.5 8.5l3 3 6-7' stroke='%23fff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")!important;
  background-size:78% 78%!important;background-position:center!important;background-repeat:no-repeat!important
}
.vforms-check-control input[type="radio"]:checked,.vforms-radio-input:checked{
  background-image:radial-gradient(circle at center, #fff 0 35%, transparent 38%)!important
}
.vforms-check-control input[type="checkbox"]:focus-visible,.vforms-checkbox-input:focus-visible,
.vforms-check-control input[type="radio"]:focus-visible,.vforms-radio-input:focus-visible{
  outline:2px solid color-mix(in srgb,var(--vforms-brand) 55%,transparent);outline-offset:2px
}
.vforms-check-copy{font-size:.875rem;line-height:1.5;min-width:0;flex:1}
.vforms-check-label{display:inline-block;font-weight:500;color:var(--vforms-text);cursor:pointer}
.vforms-check-description{margin:.15rem 0 0;color:var(--vforms-text-muted)}
.vforms-tags{display:flex;flex-direction:column;gap:.5rem;width:100%}
.vforms-tags__chips{display:flex;flex-wrap:wrap;gap:.35rem;min-height:0}
.vforms-tags__chip{display:inline-flex;align-items:center;gap:.35em;padding:.25em .55em;border-radius:.4rem;border:1px solid var(--vforms-tint-border);background:var(--color-vp-gray-soft,var(--vforms-tint-strong));color:var(--vforms-brand-strong);font-size:.9em;font-weight:500}
.vforms-tags__chip-remove{appearance:none;border:0;background:transparent;color:inherit;opacity:.75;cursor:pointer;font:inherit;line-height:1;padding:0}
.vforms-tags__chip-remove:hover{opacity:1}
.vforms-tags__values{display:none}
.vforms-typeahead{position:relative;width:100%}
.vforms-typeahead__list{position:absolute;z-index:40;left:0;right:0;top:calc(100% + .25rem);margin:0;padding:.25rem;list-style:none;max-height:16rem;overflow:auto;border:1px solid var(--vforms-divider);border-radius:.5rem;background-color:var(--vforms-bg);box-shadow:0 10px 25px color-mix(in srgb,var(--vforms-text) 12%,transparent)}
.vforms-typeahead__option{display:block;width:100%;text-align:left;border:0;background-color:transparent;border-radius:.35rem;padding:.45rem .6rem;font:inherit;color:inherit;cursor:pointer}
.vforms-typeahead__option:hover,.vforms-typeahead__option.is-active{background-color:var(--vforms-tint-strong);color:var(--vforms-brand-strong)}
.vforms-typeahead__empty{padding:.55em .6em;color:var(--vforms-text-muted);font-size:.875em}
.vforms-form-signature{display:flex;flex-direction:column;gap:.5rem;width:100%}
.vforms-form-signature__canvas{border:1px solid var(--vforms-divider);border-radius:.5rem;background-color:var(--vforms-bg);touch-action:none;max-width:100%}
.vforms-form-html{width:100%;font:inherit;color:var(--vforms-text-muted)}
.vforms-comparison-list{width:100%;overflow-x:auto;border:1px solid var(--vforms-divider);border-radius:.65rem;background:var(--vforms-bg);padding:.35rem}
.vforms-comparison-table{width:100%;border-collapse:collapse;text-align:left;font:inherit}
.vforms-comparison-thead{border-bottom:1px solid var(--vforms-divider);color:var(--vforms-text-muted);font-size:.8em;font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.vforms-comparison-th,.vforms-comparison-td{padding:.55em .75em;vertical-align:middle}
.vforms-comparison-td{color:var(--vforms-text)}
.vforms-comparison-row--pass{border-bottom:1px solid var(--vforms-divider);background:#f0fdf4}
.vforms-comparison-row--fail{border-bottom:1px solid var(--vforms-divider);background:#fef2f2}
.vforms-comparison-row--bypass{border-bottom:1px solid var(--vforms-divider);background:#fffbeb}
.vforms-comparison-result--pass{font-weight:600;color:#166534}
.vforms-comparison-result--fail{font-weight:600;color:#991b1b}
.vforms-comparison-result--bypass{font-weight:600;color:#92400e}
.vforms-comparison-empty{margin:0;padding:.85em 1em;border-radius:.5rem;border:1px solid #bfdbfe;background:#eff6ff;color:#1e40af;font:inherit;line-height:1.45}
.vforms-repeater{display:flex;flex-direction:column;gap:.75rem;width:100%}
.vforms-repeater__rows{display:flex;flex-direction:column;gap:.75rem;width:100%}
.vforms-repeater__row{display:flex;flex-direction:column;gap:.75rem;width:100%;border:1px solid var(--vforms-divider)!important;border-radius:.5rem!important;background-color:var(--vforms-bg)!important;padding:.75rem}
.vforms-repeater__row-head{display:flex;align-items:center;justify-content:space-between;gap:.5rem;width:100%}
.vforms-repeater__row-title{margin:0;font:inherit;font-size:.875em;font-weight:600;color:var(--vforms-text);line-height:1.35}
.vforms-repeater__subgrid{display:grid;grid-template-columns:minmax(0,1fr);gap:.75rem;width:100%}
@media (min-width:768px){
  .vforms-repeater__subgrid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
.vforms-repeater__subfield{display:flex;flex-direction:column;gap:.25rem;min-width:0;width:100%}
.vforms-repeater__add{align-self:flex-start}
.vforms-repeater__row-head .vforms-form-btn,.vforms-repeater__remove{padding:.4em .85em;font-size:.875em;line-height:1.25}
</style>
CSS
        );

        return $css;
    }

    /**
     * Raw stepper stylesheet (file contents). Used when publishing for the canvas.
     */
    public static function stepsCssRaw(): string
    {
        $path = dirname(__DIR__, 2) . '/resources/css/form-steps.css';
        if (! is_file($path)) {
            return '';
        }

        return trim((string) file_get_contents($path));
    }

    /**
     * Shared stepper layout (progress/circles/simple) for inline chrome.
     */
    public static function stepsCss(): string
    {
        $css = self::stepsCssRaw();
        if ($css === '') {
            return '';
        }

        // Drop file header comments for compact inline chrome.
        return trim(preg_replace('#/\*.*?\*/#s', '', $css, 1) ?? $css);
    }

    /**
     * Blocking stepper CSS for public layouts (Vite/dev can paint before theme CSS).
     */
    public static function stepsStyleTag(): string
    {
        $css = self::stepsCss();
        if ($css === '') {
            return '';
        }

        return '<style data-vforms-steps-css>' . $css . '</style>';
    }

    /**
     * Per-form CSS authored in Settings (after chrome). Strips style/script breakouts.
     */
    public static function sanitizeCustomCss(string $css): string
    {
        $css = trim($css);
        if ($css === '') {
            return '';
        }

        $css = preg_replace('/<\/style/i', '', $css) ?? '';
        $css = preg_replace('/<script/i', '', $css) ?? '';

        return trim($css);
    }

    public static function customStyleTag(string $css): string
    {
        $safe = self::sanitizeCustomCss($css);
        if ($safe === '') {
            return '';
        }

        return '<style data-vforms-custom-css>' . $safe . '</style>';
    }
}
